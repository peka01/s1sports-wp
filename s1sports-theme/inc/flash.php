<?php
/**
 * "Flash" on the start page: a short notice so news (a new event, a camp, an article) is seen right
 * away. Editors fill it in on the Start page in the tab "Flash överst" and pick one or more forms:
 * - bar: a green bar across the full width above the menu
 * - box: a green box just above the big heading
 * - popup: a window in the middle of the screen (optional image, longer text, button), once per visitor
 * - corner: a small card that slides in at the bottom right, until the visitor closes it
 * It is switched on with "Visa flashen" and disappears by itself after the last day. Signed-in
 * editors can look at it before switching it on with ?s1_flash_preview=1 (the popup and the corner
 * card then show every time).
 *
 * Meta: s1_flash_show, s1_flash_style (array of bar/box/popup/corner, default corner: Simon's choice), s1_flash_label,
 * s1_flash_text, s1_flash_link (ACF link array), s1_flash_until (Ymd), s1_flash_more, s1_flash_button,
 * s1_flash_image (attachment id, copied to the English page by WPML). The rest is per language:
 * Start and Home have their own flash.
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
    $styles = get_post_meta($post_id, 's1_flash_style', true);
    if ($styles === 'both') $styles = ['bar', 'box'];
    $styles = array_values(array_intersect(['bar', 'box', 'popup', 'corner'], (array) $styles));
    $image = (int) get_post_meta($post_id, 's1_flash_image', true);
    return [
        'styles' => $styles ?: ['corner'],
        'preview' => $preview,
        'more' => trim((string) get_post_meta($post_id, 's1_flash_more', true)),
        'button' => trim((string) get_post_meta($post_id, 's1_flash_button', true)),
        'image' => $image ? (string) wp_get_attachment_image_url($image, 'large') : '',
        'image_alt' => $image ? (string) get_post_meta($image, '_wp_attachment_image_alt', true) : '',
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

/**
 * The popup and the corner card: image, label, the text as heading, the longer text and a button.
 * mirror.js opens them after a short pause and remembers in the visitor's browser that this flash
 * (data-s1-flash, from its text and link) was closed, so it is not shown again.
 */
function s1_flash_card_html(array $flash, string $kind): string {
    $en = s1_lang() === 'en';
    $key = substr(md5($flash['text'] . '|' . $flash['url'] . '|' . $kind), 0, 10);
    $close_label = $en ? 'Close' : 'Stäng';
    $close = '<button type="button" class="s1-card__close" data-s1-flash-close aria-label="' . esc_attr($close_label) . '"><svg aria-hidden="true" width="18" height="18" viewBox="0 0 18 18" fill="none"><path d="M4 4l10 10M14 4L4 14" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/></svg></button>';
    $title_id = 's1-' . $kind . '-title';
    $body = ($flash['image'] !== '' ? '<img class="s1-card__image" src="' . esc_url($flash['image']) . '" alt="' . esc_attr($flash['image_alt']) . '" loading="lazy">' : '')
        . '<div class="s1-card__body">'
        . ($flash['label'] !== '' ? '<span class="s1-flash__label s1-card__label"><span class="s1-flash__dot" aria-hidden="true"></span>' . esc_html($flash['label']) . '</span>' : '')
        . '<p class="s1-card__title" id="' . $title_id . '">' . esc_html($flash['text']) . '</p>'
        . ($flash['more'] !== '' ? '<p class="s1-card__text">' . nl2br(esc_html($flash['more'])) . '</p>' : '');
    if ($flash['url'] !== '') {
        $button = $flash['button'] !== '' ? $flash['button'] : ($en ? 'Read more' : 'Läs mer');
        $target = $flash['blank'] ? ' target="_blank" rel="noopener"' : '';
        $body .= '<a class="s1-card__button" href="' . esc_url($flash['url']) . '"' . $target . '>' . esc_html($button)
            . '<svg aria-hidden="true" width="16" height="16" viewBox="0 0 16 16" fill="none"><path d="M3 8h10M9 4l4 4-4 4" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"/></svg></a>';
    }
    $body .= '</div>';
    $data = ' data-s1-flash="' . esc_attr($key) . '"' . ($flash['preview'] ? ' data-s1-flash-preview="1"' : '');
    if ($kind === 'popup') {
        return '<dialog class="s1-popup" aria-labelledby="' . $title_id . '"' . $data . '><div class="s1-card s1-card--popup" tabindex="-1" autofocus>' . $close . $body . '</div></dialog>';
    }
    return '<aside class="s1-corner" aria-labelledby="' . $title_id . '" hidden' . $data . '><div class="s1-card s1-card--corner">' . $close . $body . '</div></aside>';
}

/** Put the flash on the start page: the bar before the header, the box right above the big heading, the popup and corner card at the end. */
function s1_apply_page_flash(string $html, int $post_id, array $entry): string {
    if (!s1_flash_is_home($entry)) return $html;
    $flash = s1_flash_data($post_id);
    if (!$flash) return $html;
    $styles = $flash['styles'];
    if (in_array('box', $styles, true)) {
        $start = strpos($html, '</header>');
        if ($start !== false && preg_match('/<h1 class="bde-dual-heading-/', $html, $m, PREG_OFFSET_CAPTURE, $start)) {
            $at = (int) $m[0][1];
            $html = substr($html, 0, $at) . s1_flash_html($flash, 'box') . substr($html, $at);
        }
    }
    if (in_array('bar', $styles, true) && preg_match('/<header\b/', $html, $m, PREG_OFFSET_CAPTURE)) {
        $at = (int) $m[0][1];
        $html = substr($html, 0, $at) . s1_flash_html($flash, 'bar') . substr($html, $at);
    }
    if (in_array('popup', $styles, true)) $html .= s1_flash_card_html($flash, 'popup');
    if (in_array('corner', $styles, true)) $html .= s1_flash_card_html($flash, 'corner');
    return $html;
}

/** The tab "Flash överst" on the Start / Home page in wp-admin. */
function s1_flash_fields(array $entry, string $prefix, int $post_id): array {
    if (!s1_flash_is_home($entry)) return [];
    $en = $entry['locale'] === 'en';
    $preview = $post_id ? add_query_arg('s1_flash_preview', '1', get_permalink($post_id)) : '';
    $style_key = $prefix . 's1_flash_style';
    $card_only = [
        [['field' => $style_key, 'operator' => '==', 'value' => 'popup']],
        [['field' => $style_key, 'operator' => '==', 'value' => 'corner']],
    ];
    return [
        ['key' => $prefix . 'tab_flash', 'label' => 'Flash överst', 'type' => 'tab', 'placement' => 'top'],
        ['key' => $prefix . 'flash_help', 'label' => '', 'type' => 'message',
            'message' => 'Något besökarna ska se direkt på startsidan: ett nytt event, ett läger, en artikel. Välj en eller flera former nedan.'
                . ($preview ? ' <a href="' . esc_url($preview) . '" target="_blank" rel="noopener">Förhandsgranska flashen</a> (bara du som är inloggad ser den innan den är påslagen; klicka på Uppdatera först).' : '')],
        ['key' => $prefix . 's1_flash_show', 'name' => 's1_flash_show', 'label' => 'Visa flashen på startsidan', 'type' => 'true_false',
            'ui' => 1, 'ui_on_text' => 'Ja', 'ui_off_text' => 'Nej', 'default_value' => 0, 'wpml_cf_preferences' => 2,
            'instructions' => $en ? 'Gäller den engelska startsidan (s1sports.co).' : 'Gäller den svenska startsidan. Den engelska har en egen flash på sidan Home.'],
        ['key' => $prefix . 's1_flash_style', 'name' => 's1_flash_style', 'label' => 'Hur ska flashen synas?', 'type' => 'checkbox',
            'choices' => [
                'corner' => 'Hörn: ett litet kort som glider in nere till höger (tills besökaren stänger det). Det här är det vanliga valet.',
                'bar' => 'List: en grön list över hela bredden, ovanför menyn',
                'box' => 'Ruta: en grön ruta ovanför den stora rubriken',
                'popup' => 'Popup: ett fönster mitt på skärmen när sidan öppnas (en gång per besökare)',
            ],
            'default_value' => ['corner'], 'layout' => 'vertical', 'return_format' => 'value', 'wpml_cf_preferences' => 2,
            'instructions' => 'Hörn är det vi har valt för startsidan. Du kan välja flera. Hörn och Popup kan också ha en bild, en längre text och en knapp, se längst ner.'],
        ['key' => $prefix . 's1_flash_label', 'name' => 's1_flash_label', 'label' => 'Liten etikett', 'type' => 'text',
            'default_value' => $en ? 'New' : 'Nytt', 'maxlength' => 20, 'wrapper' => ['width' => '25'], 'wpml_cf_preferences' => 2,
            'instructions' => 'Till exempel Nytt, Event eller Anmälan öppen. Kan lämnas tom.'],
        ['key' => $prefix . 's1_flash_text', 'name' => 's1_flash_text', 'label' => 'Text', 'type' => 'text',
            'maxlength' => 90, 'wrapper' => ['width' => '75'], 'wpml_cf_preferences' => 2,
            'placeholder' => $en ? 'Golf camp in Florida in March: registration is open' : 'Golfläger i Florida i mars: anmälan är öppen',
            'instructions' => 'Kort, en rad på datorn. Högst 90 tecken. I popupen och hörnet blir den rubrik.'],
        ['key' => $prefix . 's1_flash_link', 'name' => 's1_flash_link', 'label' => 'Länk', 'type' => 'link',
            'return_format' => 'array', 'wrapper' => ['width' => '50'], 'wpml_cf_preferences' => 2,
            'instructions' => 'Välj en sida på sajten eller klistra in en adress. Länktexten behövs inte. Lämna tomt om raden inte ska vara en länk.'],
        ['key' => $prefix . 's1_flash_until', 'name' => 's1_flash_until', 'label' => 'Visa till och med', 'type' => 'date_picker',
            'display_format' => 'Y-m-d', 'return_format' => 'Ymd', 'first_day' => 1, 'wrapper' => ['width' => '50'], 'wpml_cf_preferences' => 2,
            'instructions' => 'Sista dagen flashen syns. Dagen efter försvinner den av sig själv. Lämna tomt för att visa den tills du stänger av den.'],
        ['key' => $prefix . 'flash_card_help', 'label' => 'Popup och Hörn', 'type' => 'message', 'conditional_logic' => $card_only,
            'message' => 'Popupen och kortet i hörnet visar Text som rubrik. Här kan du lägga till mer.'],
        ['key' => $prefix . 's1_flash_more', 'name' => 's1_flash_more', 'label' => 'Längre text', 'type' => 'textarea', 'rows' => 3, 'maxlength' => 300,
            'new_lines' => '', 'conditional_logic' => $card_only, 'wpml_cf_preferences' => 2,
            'instructions' => 'Några meningar under rubriken. Kan lämnas tom.'],
        ['key' => $prefix . 's1_flash_button', 'name' => 's1_flash_button', 'label' => 'Knapptext', 'type' => 'text', 'maxlength' => 30,
            'placeholder' => $en ? 'Read more' : 'Läs mer', 'wrapper' => ['width' => '50'], 'conditional_logic' => $card_only, 'wpml_cf_preferences' => 2,
            'instructions' => 'Knappen leder till Länk. Tomt ger ' . ($en ? 'Read more' : 'Läs mer') . '.'],
        ['key' => $prefix . 's1_flash_image', 'name' => 's1_flash_image', 'label' => 'Bild', 'type' => 'image', 'return_format' => 'id',
            'preview_size' => 'medium', 'library' => 'all', 'wrapper' => ['width' => '50'], 'conditional_logic' => $card_only, 'wpml_cf_preferences' => 1,
            'instructions' => 'Visas överst i popupen och kortet. Liggande bilder passar bäst. Kan lämnas tom.'],
    ];
}
