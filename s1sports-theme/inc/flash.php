<?php
/**
 * "Flash" on the start page: a short notice so news (a new event, a camp, an article) is seen right
 * away, as a green bar across the full width above the menu, a green box just above the big heading,
 * or both. Editors fill it in on the Start page in the tab "Flash överst" (where, label, text, link,
 * last day) and switch it on with "Visa flashen". After the
 * last day it disappears by itself. Signed-in editors can look at it before switching it on with
 * ?s1_flash_preview=1.
 *
 * Meta: s1_flash_show, s1_flash_style (bar | box | both, default bar), s1_flash_label, s1_flash_text, s1_flash_link (ACF link array),
 * s1_flash_until (Ymd). Everything is per language: Start and Home have their own flash.
 */
defined('ABSPATH') || exit;

function s1_flash_is_home(array $entry): bool {
    return ($entry['slug'] ?? '') === 'home';
}

/** The flash to show on a page, or null: switched on (or previewed), has a text and its last day has not passed. */
function s1_flash_data(int $post_id): ?array {
    $preview = isset($_GET['s1_flash_preview']) && current_user_can('edit_pages');
    if (get_post_meta($post_id, 's1_flash_show', true) !== '1' && !$preview) return null;
    $text = trim((string) get_post_meta($post_id, 's1_flash_text', true));
    if ($text === '') return null;
    $until = preg_replace('/\D/', '', (string) get_post_meta($post_id, 's1_flash_until', true));
    if (strlen($until) === 8 && $until < wp_date('Ymd') && !$preview) return null;
    $link = get_post_meta($post_id, 's1_flash_link', true);
    $url = is_array($link) ? trim((string) ($link['url'] ?? '')) : '';
    $style = (string) get_post_meta($post_id, 's1_flash_style', true);
    return [
        'style' => in_array($style, ['bar', 'box', 'both'], true) ? $style : 'bar',
        'label' => trim((string) get_post_meta($post_id, 's1_flash_label', true)),
        'text' => $text,
        'url' => $url,
        'blank' => is_array($link) && ($link['target'] ?? '') === '_blank',
    ];
}

/** The flash markup: 'box' is the pill above the heading, 'bar' the full-width bar above the menu. */
function s1_flash_html(array $flash, string $kind = 'box'): string {
    $class = $kind === 'bar' ? 's1-flash-bar' : 's1-flash';
    $dot = '<span class="s1-flash__dot" aria-hidden="true"></span>';
    $inner = ($flash['label'] !== '' ? '<span class="s1-flash__label">' . $dot . esc_html($flash['label']) . '</span>' : $dot)
        . '<span class="s1-flash__text">' . esc_html($flash['text']) . '</span>';
    if ($flash['url'] === '') {
        return $kind === 'bar' ? '<div class="' . $class . '"><p class="s1-flash-bar__inner">' . $inner . '</p></div>' : '<p class="' . $class . '">' . $inner . '</p>';
    }
    $inner .= '<svg class="s1-flash__arrow" aria-hidden="true" width="16" height="16" viewBox="0 0 16 16" fill="none"><path d="M3 8h10M9 4l4 4-4 4" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"/></svg>';
    if ($kind === 'bar') $inner = '<span class="s1-flash-bar__inner">' . $inner . '</span>';
    $target = $flash['blank'] ? ' target="_blank" rel="noopener"' : '';
    return '<a class="' . $class . '" href="' . esc_url($flash['url']) . '"' . $target . '>' . $inner . '</a>';
}

/** Put the flash on the start page: the bar before the header, the box right above the big heading. */
function s1_apply_page_flash(string $html, int $post_id, array $entry): string {
    if (!s1_flash_is_home($entry)) return $html;
    $flash = s1_flash_data($post_id);
    if (!$flash) return $html;
    if ($flash['style'] !== 'bar') {
        $start = strpos($html, '</header>');
        if ($start !== false && preg_match('/<h1 class="bde-dual-heading-/', $html, $m, PREG_OFFSET_CAPTURE, $start)) {
            $at = (int) $m[0][1];
            $html = substr($html, 0, $at) . s1_flash_html($flash, 'box') . substr($html, $at);
        }
    }
    if ($flash['style'] !== 'box' && preg_match('/<header\b/', $html, $m, PREG_OFFSET_CAPTURE)) {
        $at = (int) $m[0][1];
        $html = substr($html, 0, $at) . s1_flash_html($flash, 'bar') . substr($html, $at);
    }
    return $html;
}

/** The tab "Flash överst" on the Start / Home page in wp-admin. */
function s1_flash_fields(array $entry, string $prefix, int $post_id): array {
    if (!s1_flash_is_home($entry)) return [];
    $en = $entry['locale'] === 'en';
    $preview = $post_id ? add_query_arg('s1_flash_preview', '1', get_permalink($post_id)) : '';
    return [
        ['key' => $prefix . 'tab_flash', 'label' => 'Flash överst', 'type' => 'tab', 'placement' => 'top'],
        ['key' => $prefix . 'flash_help', 'label' => '', 'type' => 'message',
            'message' => 'En grön rad för något besökarna ska se direkt: ett nytt event, ett läger, en artikel. Hela raden blir en länk om du väljer en länk.'
                . ($preview ? ' <a href="' . esc_url($preview) . '" target="_blank" rel="noopener">Förhandsgranska flashen</a> (bara du som är inloggad ser den innan den är påslagen; klicka på Uppdatera först).' : '')],
        ['key' => $prefix . 's1_flash_show', 'name' => 's1_flash_show', 'label' => 'Visa flashen på startsidan', 'type' => 'true_false',
            'ui' => 1, 'ui_on_text' => 'Ja', 'ui_off_text' => 'Nej', 'default_value' => 0, 'wpml_cf_preferences' => 2,
            'instructions' => $en ? 'Gäller den engelska startsidan (s1sports.co).' : 'Gäller den svenska startsidan. Den engelska har en egen flash på sidan Home.'],
        ['key' => $prefix . 's1_flash_style', 'name' => 's1_flash_style', 'label' => 'Var ska flashen synas?', 'type' => 'radio',
            'choices' => ['bar' => 'Som en list över hela bredden, ovanför menyn', 'box' => 'Som en ruta ovanför den stora rubriken', 'both' => 'Båda'],
            'default_value' => 'bar', 'layout' => 'vertical', 'wpml_cf_preferences' => 2],
        ['key' => $prefix . 's1_flash_label', 'name' => 's1_flash_label', 'label' => 'Liten etikett', 'type' => 'text',
            'default_value' => $en ? 'New' : 'Nytt', 'maxlength' => 20, 'wrapper' => ['width' => '25'], 'wpml_cf_preferences' => 2,
            'instructions' => 'Till exempel Nytt, Event eller Anmälan öppen. Kan lämnas tom.'],
        ['key' => $prefix . 's1_flash_text', 'name' => 's1_flash_text', 'label' => 'Text', 'type' => 'text',
            'maxlength' => 90, 'wrapper' => ['width' => '75'], 'wpml_cf_preferences' => 2,
            'placeholder' => $en ? 'Golf camp in Florida in March: registration is open' : 'Golfläger i Florida i mars: anmälan är öppen',
            'instructions' => 'Kort, en rad på datorn. Högst 90 tecken.'],
        ['key' => $prefix . 's1_flash_link', 'name' => 's1_flash_link', 'label' => 'Länk', 'type' => 'link',
            'return_format' => 'array', 'wrapper' => ['width' => '50'], 'wpml_cf_preferences' => 2,
            'instructions' => 'Välj en sida på sajten eller klistra in en adress. Länktexten behövs inte. Lämna tomt om raden inte ska vara en länk.'],
        ['key' => $prefix . 's1_flash_until', 'name' => 's1_flash_until', 'label' => 'Visa till och med', 'type' => 'date_picker',
            'display_format' => 'Y-m-d', 'return_format' => 'Ymd', 'first_day' => 1, 'wrapper' => ['width' => '50'], 'wpml_cf_preferences' => 2,
            'instructions' => 'Sista dagen flashen syns. Dagen efter försvinner den av sig själv. Lämna tomt för att visa den tills du stänger av den.'],
    ];
}
