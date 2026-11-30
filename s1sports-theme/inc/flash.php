<?php
/**
 * "Flash" on the start page: a small card that slides in at the bottom right (at the bottom on
 * phones) shortly after the page opens, so news (a new event, a camp, an article) is seen right
 * away. It stays until the visitor closes it; mirror.js then remembers that in the visitor's
 * browser, until the heading or link changes. Editors fill it in on the Start page in the tab
 * "Flash" (label, heading, longer text, link, button text, image, last day) and switch it on with
 * "Visa flashen". After the last day it disappears by itself. Signed-in editors can look at it
 * before switching it on with ?s1_flash_preview=1 (it then shows every time).
 *
 * Meta: s1_flash_show, s1_flash_label, s1_flash_text, s1_flash_more, s1_flash_link (ACF link array),
 * s1_flash_button, s1_flash_image (attachment id, copied to the English page by WPML), s1_flash_until
 * (Ymd). The rest is per language: Start and Home have their own flash.
 */
defined('ABSPATH') || exit;

function s1_flash_is_home(array $entry): bool {
    return ($entry['slug'] ?? '') === 'home';
}

/** The flash to show on a page, or null: switched on (or previewed), has a heading and its last day has not passed. */
function s1_flash_data(int $post_id): ?array {
    $preview = isset($_GET['s1_flash_preview']) && current_user_can('edit_pages');
    if (get_post_meta($post_id, 's1_flash_show', true) !== '1' && !$preview) return null;
    $text = trim((string) get_post_meta($post_id, 's1_flash_text', true));
    if ($text === '') return null;
    $until = preg_replace('/\D/', '', (string) get_post_meta($post_id, 's1_flash_until', true));
    if (strlen($until) === 8 && $until < wp_date('Ymd') && !$preview) return null;
    $link = get_post_meta($post_id, 's1_flash_link', true);
    $image = (int) get_post_meta($post_id, 's1_flash_image', true);
    return [
        'preview' => $preview,
        'label' => trim((string) get_post_meta($post_id, 's1_flash_label', true)),
        'text' => $text,
        'more' => trim((string) get_post_meta($post_id, 's1_flash_more', true)),
        'url' => is_array($link) ? trim((string) ($link['url'] ?? '')) : '',
        'blank' => is_array($link) && ($link['target'] ?? '') === '_blank',
        'button' => trim((string) get_post_meta($post_id, 's1_flash_button', true)),
        'image' => $image ? (string) wp_get_attachment_image_url($image, 'large') : '',
        'image_alt' => $image ? (string) get_post_meta($image, '_wp_attachment_image_alt', true) : '',
    ];
}

/** The card: close button, image, label, heading, longer text and button. Hidden until mirror.js opens it. */
function s1_flash_html(array $flash): string {
    $en = s1_lang() === 'en';
    $key = substr(md5($flash['text'] . '|' . $flash['url']), 0, 10);
    $arrow = '<svg aria-hidden="true" width="16" height="16" viewBox="0 0 16 16" fill="none"><path d="M3 8h10M9 4l4 4-4 4" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"/></svg>';
    $html = '<aside class="s1-corner" aria-labelledby="s1-corner-title" hidden data-s1-flash="' . esc_attr($key) . '"' . ($flash['preview'] ? ' data-s1-flash-preview="1"' : '') . '><div class="s1-card">'
        . '<button type="button" class="s1-card__close" data-s1-flash-close aria-label="' . esc_attr($en ? 'Close' : 'Stäng') . '"><svg aria-hidden="true" width="18" height="18" viewBox="0 0 18 18" fill="none"><path d="M4 4l10 10M14 4L4 14" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/></svg></button>'
        . ($flash['image'] !== '' ? '<img class="s1-card__image" src="' . esc_url($flash['image']) . '" alt="' . esc_attr($flash['image_alt']) . '" loading="lazy">' : '')
        . '<div class="s1-card__body">'
        . ($flash['label'] !== '' ? '<span class="s1-card__label"><span class="s1-card__dot" aria-hidden="true"></span>' . esc_html($flash['label']) . '</span>' : '')
        . '<p class="s1-card__title" id="s1-corner-title">' . esc_html($flash['text']) . '</p>'
        . ($flash['more'] !== '' ? '<p class="s1-card__text">' . nl2br(esc_html($flash['more'])) . '</p>' : '');
    if ($flash['url'] !== '') {
        $button = $flash['button'] !== '' ? $flash['button'] : ($en ? 'Read more' : 'Läs mer');
        $target = $flash['blank'] ? ' target="_blank" rel="noopener"' : '';
        $html .= '<a class="s1-card__button" href="' . esc_url($flash['url']) . '"' . $target . '>' . esc_html($button) . $arrow . '</a>';
    }
    return $html . '</div></div></aside>';
}

/** Add the card at the end of the start page. */
function s1_apply_page_flash(string $html, int $post_id, array $entry): string {
    if (!s1_flash_is_home($entry)) return $html;
    $flash = s1_flash_data($post_id);
    return $flash ? $html . s1_flash_html($flash) : $html;
}

/** The tab "Flash" on the Start / Home page in wp-admin. */
function s1_flash_fields(array $entry, string $prefix, int $post_id): array {
    if (!s1_flash_is_home($entry)) return [];
    $en = $entry['locale'] === 'en';
    $preview = $post_id ? add_query_arg('s1_flash_preview', '1', get_permalink($post_id)) : '';
    return [
        ['key' => $prefix . 'tab_flash', 'label' => 'Flash', 'type' => 'tab', 'placement' => 'top'],
        ['key' => $prefix . 'flash_help', 'label' => '', 'type' => 'message',
            'message' => 'Ett litet kort som glider in nere till höger på startsidan (längst ner på mobilen), för något besökarna ska se direkt: ett nytt event, ett läger, en artikel. Det ligger kvar tills besökaren stänger det.'
                . ($preview ? ' <a href="' . esc_url($preview) . '" target="_blank" rel="noopener">Förhandsgranska flashen</a> (bara du som är inloggad ser den innan den är påslagen; klicka på Uppdatera först).' : '')],
        ['key' => $prefix . 's1_flash_show', 'name' => 's1_flash_show', 'label' => 'Visa flashen på startsidan', 'type' => 'true_false',
            'ui' => 1, 'ui_on_text' => 'Ja', 'ui_off_text' => 'Nej', 'default_value' => 0, 'wpml_cf_preferences' => 2,
            'instructions' => $en ? 'Gäller den engelska startsidan (s1sports.co).' : 'Gäller den svenska startsidan. Den engelska har en egen flash på sidan Home.'],
        ['key' => $prefix . 's1_flash_label', 'name' => 's1_flash_label', 'label' => 'Liten etikett', 'type' => 'text',
            'default_value' => $en ? 'New' : 'Nytt', 'maxlength' => 20, 'wrapper' => ['width' => '25'], 'wpml_cf_preferences' => 2,
            'instructions' => 'Till exempel Nytt, Event eller Anmälan öppen. Kan lämnas tom.'],
        ['key' => $prefix . 's1_flash_text', 'name' => 's1_flash_text', 'label' => 'Rubrik', 'type' => 'text',
            'maxlength' => 90, 'wrapper' => ['width' => '75'], 'wpml_cf_preferences' => 2,
            'placeholder' => $en ? 'Golf camp in Florida in March: registration is open' : 'Golfläger i Florida i mars: anmälan är öppen',
            'instructions' => 'Kort, gärna högst två rader i kortet. Högst 90 tecken.'],
        ['key' => $prefix . 's1_flash_more', 'name' => 's1_flash_more', 'label' => 'Längre text', 'type' => 'textarea', 'rows' => 3, 'maxlength' => 300,
            'new_lines' => '', 'wpml_cf_preferences' => 2,
            'instructions' => 'Några meningar under rubriken. Kan lämnas tom.'],
        ['key' => $prefix . 's1_flash_link', 'name' => 's1_flash_link', 'label' => 'Länk', 'type' => 'link',
            'return_format' => 'array', 'wrapper' => ['width' => '50'], 'wpml_cf_preferences' => 2,
            'instructions' => 'Dit knappen leder. Välj en sida på sajten eller klistra in en adress. Länktexten behövs inte. Utan länk får kortet ingen knapp.'],
        ['key' => $prefix . 's1_flash_button', 'name' => 's1_flash_button', 'label' => 'Knapptext', 'type' => 'text', 'maxlength' => 30,
            'placeholder' => $en ? 'Read more' : 'Läs mer', 'wrapper' => ['width' => '50'], 'wpml_cf_preferences' => 2,
            'instructions' => 'Tomt ger ' . ($en ? 'Read more' : 'Läs mer') . '.'],
        ['key' => $prefix . 's1_flash_image', 'name' => 's1_flash_image', 'label' => 'Bild', 'type' => 'image', 'return_format' => 'id',
            'preview_size' => 'medium', 'library' => 'all', 'wrapper' => ['width' => '50'], 'wpml_cf_preferences' => 1,
            'instructions' => 'Visas överst i kortet. Liggande bilder passar bäst. Kan lämnas tom.'],
        ['key' => $prefix . 's1_flash_until', 'name' => 's1_flash_until', 'label' => 'Visa till och med', 'type' => 'date_picker',
            'display_format' => 'Y-m-d', 'return_format' => 'Ymd', 'first_day' => 1, 'wrapper' => ['width' => '50'], 'wpml_cf_preferences' => 2,
            'instructions' => 'Sista dagen kortet syns. Dagen efter försvinner det av sig själv. Lämna tomt för att visa det tills du stänger av det.'],
    ];
}
