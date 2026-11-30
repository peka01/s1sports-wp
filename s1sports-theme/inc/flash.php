<?php
/**
 * "Flash": a small card that slides in at the bottom right (at the bottom on phones) shortly after
 * a page opens, so news (a new event, a camp, an article) is seen right away. It stays until the
 * visitor closes it; flash.js then remembers that in the visitor's browser, until the heading or
 * link changes.
 *
 * Editors fill it in on the Start page (Home for English) in the tab "Flash": the texts (label,
 * heading, longer text, button text), an image, where the button leads (a page, an event, the
 * contact form, another address or nowhere), on which pages the card shows (the start page, all
 * pages or chosen pages) and the last day. It is switched on with "Visa flashen" and disappears by
 * itself after the last day. Signed-in editors can look at it before switching it on with
 * ?s1_flash_preview=1 on any page (it then shows every time).
 *
 * The card is printed in wp_footer, so it works on every kind of page: the snapshot pages, the
 * Development pages and ordinary WordPress pages. assets/flash.css and assets/flash.js are only
 * loaded when it shows.
 *
 * Meta on the start page of each language: s1_flash_show, s1_flash_label, s1_flash_text,
 * s1_flash_more, s1_flash_button, s1_flash_image (copied to the English page by WPML),
 * s1_flash_target (page | event | form | url | none), s1_flash_page, s1_flash_event,
 * s1_flash_event_to (page | form), s1_flash_url, s1_flash_new_tab, s1_flash_where (home | all |
 * pages), s1_flash_pages, s1_flash_until (Ymd).
 */
defined('ABSPATH') || exit;

function s1_flash_is_home(array $entry): bool {
    return ($entry['slug'] ?? '') === 'home';
}

/** The start page of a language (default: the current one), where the flash is stored. */
function s1_flash_source_id(?string $lang = null): int {
    $lang = $lang ?? (s1_lang() === 'en' ? 'en' : 'sv');
    $front = (int) get_option('page_on_front');
    if (has_filter('wpml_object_id')) {
        $id = (int) apply_filters('wpml_object_id', $front, 'page', false, $lang);
        if ($id) return $id;
    }
    if ($lang !== 'en') return $front;
    $home = get_page_by_path('home');
    return $home ? (int) $home->ID : $front;
}

function s1_flash_meta(int $post_id, string $key): string {
    $value = get_post_meta($post_id, $key, true);
    return is_scalar($value) ? trim((string) $value) : '';
}

/** Where the button leads, as a URL ('' for no button). */
function s1_flash_link_url(int $post_id): string {
    $target = s1_flash_meta($post_id, 's1_flash_target');
    if ($target === 'page') {
        $page = (int) s1_flash_meta($post_id, 's1_flash_page');
        return $page && get_post_status($page) === 'publish' ? (string) get_permalink($page) : '';
    }
    if ($target === 'event') {
        $event = (int) s1_flash_meta($post_id, 's1_flash_event');
        if (!$event || get_post_type($event) !== 's1_event' || get_post_status($event) !== 'publish') return '';
        $sport = (string) get_post_meta($event, 's1_event_sport', true);
        $sport_name = function_exists('s1_dev_sports') ? (s1_dev_sports()[$sport] ?? '') : '';
        if (s1_flash_meta($post_id, 's1_flash_event_to') === 'form' && function_exists('s1_booking_url')) {
            $dates = function_exists('s1_event_date_label') ? s1_event_date_label((string) get_post_meta($event, 's1_event_start', true), (string) get_post_meta($event, 's1_event_end', true)) : '';
            return s1_booking_url(['s1_event' => get_the_title($event) . ($dates !== '' ? ' (' . $dates . ')' : ''), 's1_sport' => $sport_name]);
        }
        // The Development page of the event's sport; development.js opens the event's window from the #s1d-event-<id> anchor.
        foreach (function_exists('s1_development_pages') ? s1_development_pages() : [] as $page) {
            if ((string) get_post_meta($page->ID, 's1_dev_sport', true) === $sport) return get_permalink($page) . '#s1d-event-' . $event;
        }
        return '';
    }
    if ($target === 'form') return function_exists('s1_booking_url') ? s1_booking_url() : home_url('/');
    if ($target === 'url') return s1_flash_meta($post_id, 's1_flash_url');
    if ($target === 'none') return '';
    // Saved before the destination choice existed: the old ACF link field.
    $link = get_post_meta($post_id, 's1_flash_link', true);
    return is_array($link) ? trim((string) ($link['url'] ?? '')) : '';
}

/** Whether the card belongs on the page being shown, by the "Var ska kortet synas?" choice. */
function s1_flash_shows_here(int $source): bool {
    $current = (int) get_queried_object_id();
    $where = s1_flash_meta($source, 's1_flash_where');
    if ($where === 'all') return true;
    if ($where === 'pages') {
        $pages = array_map('intval', (array) get_post_meta($source, 's1_flash_pages', true));
        return $current && in_array($current, $pages, true);
    }
    return is_front_page() || ($current && $current === $source);
}

/** The flash to show on the current page, or null. */
function s1_flash_current(): ?array {
    static $flash = false;
    if ($flash !== false) return $flash;
    $flash = null;
    if (is_admin() || is_feed() || wp_doing_ajax()) return null;
    $source = s1_flash_source_id();
    if (!$source) return null;
    $preview = isset($_GET['s1_flash_preview']) && current_user_can('edit_pages');
    if (s1_flash_meta($source, 's1_flash_show') !== '1' && !$preview) return null;
    $text = s1_flash_meta($source, 's1_flash_text');
    if ($text === '') return null;
    $until = preg_replace('/\D/', '', s1_flash_meta($source, 's1_flash_until'));
    if (strlen($until) === 8 && $until < wp_date('Ymd') && !$preview) return null;
    if (!s1_flash_shows_here($source) && !$preview) return null;
    $url = s1_flash_link_url($source);
    // Not on the page the button leads to: the visitor is already there.
    if ($url !== '' && !$preview) {
        $path = static fn(string $u): string => '/' . trim((string) parse_url($u, PHP_URL_PATH), '/');
        $same_site = (string) parse_url($url, PHP_URL_HOST) === (string) parse_url(home_url('/'), PHP_URL_HOST);
        if ($same_site && $path($url) === $path((string) ($_SERVER['REQUEST_URI'] ?? '/'))) return null;
    }
    $image = (int) s1_flash_meta($source, 's1_flash_image');
    $new_tab = s1_flash_meta($source, 's1_flash_new_tab') === '1';
    if (s1_flash_meta($source, 's1_flash_target') === '') {
        $link = get_post_meta($source, 's1_flash_link', true);
        $new_tab = is_array($link) && ($link['target'] ?? '') === '_blank';
    }
    return $flash = [
        'preview' => $preview,
        'label' => s1_flash_meta($source, 's1_flash_label'),
        'text' => $text,
        'more' => s1_flash_meta($source, 's1_flash_more'),
        'button' => s1_flash_meta($source, 's1_flash_button'),
        'url' => $url,
        'blank' => $new_tab,
        'image' => $image ? (string) wp_get_attachment_image_url($image, 'large') : '',
        'image_alt' => $image ? (string) get_post_meta($image, '_wp_attachment_image_alt', true) : '',
    ];
}

/** The card: close button, image, label, heading, longer text and button. Hidden until flash.js opens it. */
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

add_action('wp_enqueue_scripts', function (): void {
    if (!s1_flash_current()) return;
    $version = (string) wp_get_theme(get_template())->get('Version');
    wp_enqueue_style('s1-flash', get_template_directory_uri() . '/assets/flash.css', [], $version);
    wp_enqueue_script('s1-flash', get_template_directory_uri() . '/assets/flash.js', [], $version, true);
});

add_action('wp_footer', function (): void {
    $flash = s1_flash_current();
    if ($flash) echo s1_flash_html($flash);
}, 5);

/* ---------------------------------------------------------------- wp-admin */

/** The tab "Flash" on the Start / Home page in wp-admin. */
function s1_flash_fields(array $entry, string $prefix, int $post_id): array {
    if (!s1_flash_is_home($entry)) return [];
    $en = $entry['locale'] === 'en';
    $preview = $post_id ? add_query_arg('s1_flash_preview', '1', get_permalink($post_id)) : '';
    $when = static fn(string $field, string $value): array => [[['field' => $prefix . $field, 'operator' => '==', 'value' => $value]]];
    $has_link = [[['field' => $prefix . 's1_flash_target', 'operator' => '!=', 'value' => 'none']]];
    $heading = static fn(string $key, string $label, string $text = ''): array => ['key' => $prefix . $key, 'label' => $label, 'type' => 'message', 'message' => $text];
    return [
        ['key' => $prefix . 'tab_flash', 'label' => 'Flash', 'type' => 'tab', 'placement' => 'top'],
        ['key' => $prefix . 'flash_help', 'label' => '', 'type' => 'message',
            'message' => 'Ett litet kort som glider in nere till höger (längst ner på mobilen), för något besökarna ska se direkt: ett nytt event, ett läger, en artikel. Det ligger kvar tills besökaren stänger det. Alla texter i kortet skriver du här. Snabbast: öppna eventet, sidan eller atleten och klicka på <strong>Gör en flash av …</strong> i rutan Flash, så fylls allt i här.'
                . ($preview ? ' <a href="' . esc_url($preview) . '" target="_blank" rel="noopener">Förhandsgranska flashen</a> (bara du som är inloggad ser den innan den är påslagen; klicka på Uppdatera först).' : '')],
        ['key' => $prefix . 's1_flash_show', 'name' => 's1_flash_show', 'label' => 'Visa flashen', 'type' => 'true_false',
            'ui' => 1, 'ui_on_text' => 'Ja', 'ui_off_text' => 'Nej', 'default_value' => 0, 'wpml_cf_preferences' => 2,
            'instructions' => $en ? 'Gäller den engelska sajten (s1sports.co).' : 'Gäller den svenska sajten. Den engelska har en egen flash på sidan Home.'],

        $heading('flash_h_text', 'Texter i kortet'),
        ['key' => $prefix . 's1_flash_label', 'name' => 's1_flash_label', 'label' => 'Liten etikett', 'type' => 'text',
            'default_value' => $en ? 'New' : 'Nytt', 'maxlength' => 20, 'wrapper' => ['width' => '25'], 'wpml_cf_preferences' => 2,
            'instructions' => 'Den gröna etiketten överst, till exempel Nytt, Event eller Anmälan öppen. Kan lämnas tom.'],
        ['key' => $prefix . 's1_flash_text', 'name' => 's1_flash_text', 'label' => 'Rubrik', 'type' => 'text',
            'maxlength' => 90, 'wrapper' => ['width' => '75'], 'wpml_cf_preferences' => 2,
            'placeholder' => $en ? 'Golf camp in Florida in March: registration is open' : 'Golfläger i Florida i mars: anmälan är öppen',
            'instructions' => 'Kort, gärna högst två rader i kortet. Högst 90 tecken. Utan rubrik visas inget kort.'],
        ['key' => $prefix . 's1_flash_more', 'name' => 's1_flash_more', 'label' => 'Längre text', 'type' => 'textarea', 'rows' => 3, 'maxlength' => 300,
            'new_lines' => '', 'wpml_cf_preferences' => 2,
            'instructions' => 'Några meningar under rubriken. Kan lämnas tom.'],
        ['key' => $prefix . 's1_flash_button', 'name' => 's1_flash_button', 'label' => 'Knapptext', 'type' => 'text', 'maxlength' => 30,
            'placeholder' => $en ? 'Read more' : 'Läs mer', 'wrapper' => ['width' => '50'], 'conditional_logic' => $has_link, 'wpml_cf_preferences' => 2,
            'instructions' => 'Texten på den gröna knappen. Tomt ger ' . ($en ? 'Read more' : 'Läs mer') . '.'],
        ['key' => $prefix . 's1_flash_image', 'name' => 's1_flash_image', 'label' => 'Bild', 'type' => 'image', 'return_format' => 'id',
            'preview_size' => 'medium', 'library' => 'all', 'wrapper' => ['width' => '50'], 'wpml_cf_preferences' => 1,
            'instructions' => 'Visas överst i kortet. Liggande bilder passar bäst. Kan lämnas tom.'],

        $heading('flash_h_link', 'Vart knappen leder'),
        ['key' => $prefix . 's1_flash_target', 'name' => 's1_flash_target', 'label' => 'Knappen leder till', 'type' => 'radio',
            'choices' => [
                'page' => 'En sida på sajten',
                'event' => 'Ett event',
                'form' => 'Kontaktformuläret',
                'url' => 'En annan adress',
                'none' => 'Ingen knapp',
            ],
            'default_value' => 'page', 'layout' => 'horizontal', 'return_format' => 'value', 'wpml_cf_preferences' => 2],
        ['key' => $prefix . 's1_flash_page', 'name' => 's1_flash_page', 'label' => 'Sida', 'type' => 'post_object', 'post_type' => ['page', 'post'],
            'return_format' => 'id', 'ui' => 1, 'allow_null' => 1, 'multiple' => 0, 'conditional_logic' => $when('s1_flash_target', 'page'), 'wpml_cf_preferences' => 2,
            'instructions' => 'Sök på sidans eller artikelns namn, till exempel Development Golf.' . ($en ? ' Välj den engelska sidan.' : '')],
        ['key' => $prefix . 's1_flash_event', 'name' => 's1_flash_event', 'label' => 'Event', 'type' => 'post_object', 'post_type' => ['s1_event'],
            'return_format' => 'id', 'ui' => 1, 'allow_null' => 1, 'multiple' => 0, 'wrapper' => ['width' => '50'], 'conditional_logic' => $when('s1_flash_target', 'event'), 'wpml_cf_preferences' => 2,
            'instructions' => 'Sök på eventets namn.' . ($en ? ' Välj det engelska eventet.' : '')],
        ['key' => $prefix . 's1_flash_event_to', 'name' => 's1_flash_event_to', 'label' => 'Till', 'type' => 'radio',
            'choices' => ['page' => 'Eventet på Development-sidan (eventets ruta öppnas direkt)', 'form' => 'Intresseanmälan (kontaktformuläret, ifyllt med eventet)'],
            'default_value' => 'page', 'layout' => 'vertical', 'return_format' => 'value', 'wrapper' => ['width' => '50'], 'conditional_logic' => $when('s1_flash_target', 'event'), 'wpml_cf_preferences' => 2],
        ['key' => $prefix . 's1_flash_url', 'name' => 's1_flash_url', 'label' => 'Adress', 'type' => 'url', 'placeholder' => 'https://',
            'conditional_logic' => $when('s1_flash_target', 'url'), 'wpml_cf_preferences' => 2,
            'instructions' => 'Hela adressen, till exempel en artikel, ett anmälningsformulär eller Instagram.'],
        ['key' => $prefix . 's1_flash_new_tab', 'name' => 's1_flash_new_tab', 'label' => 'Öppna i en ny flik', 'type' => 'true_false',
            'ui' => 1, 'ui_on_text' => 'Ja', 'ui_off_text' => 'Nej', 'default_value' => 0, 'conditional_logic' => $has_link, 'wpml_cf_preferences' => 2,
            'instructions' => 'Bra för adresser utanför sajten, så att besökaren inte lämnar S1 Sports.'],

        $heading('flash_h_where', 'Var och hur länge'),
        ['key' => $prefix . 's1_flash_where', 'name' => 's1_flash_where', 'label' => 'Var ska kortet synas?', 'type' => 'radio',
            'choices' => ['home' => 'Bara på startsidan', 'all' => 'På alla sidor', 'pages' => 'På sidor jag väljer'],
            'default_value' => 'home', 'layout' => 'horizontal', 'return_format' => 'value', 'wpml_cf_preferences' => 2,
            'instructions' => 'Kortet visas aldrig på sidan som knappen leder till.'],
        ['key' => $prefix . 's1_flash_pages', 'name' => 's1_flash_pages', 'label' => 'Sidor', 'type' => 'post_object', 'post_type' => ['page'],
            'return_format' => 'id', 'ui' => 1, 'allow_null' => 1, 'multiple' => 1, 'conditional_logic' => $when('s1_flash_where', 'pages'), 'wpml_cf_preferences' => 2,
            'instructions' => 'Välj en eller flera sidor. Startsidan räknas bara om du väljer den här.' . ($en ? ' Välj de engelska sidorna.' : '')],
        ['key' => $prefix . 's1_flash_until', 'name' => 's1_flash_until', 'label' => 'Visa till och med', 'type' => 'date_picker',
            'display_format' => 'Y-m-d', 'return_format' => 'Ymd', 'first_day' => 1, 'wrapper' => ['width' => '50'], 'wpml_cf_preferences' => 2,
            'instructions' => 'Sista dagen kortet syns. Dagen efter försvinner det av sig själv. Lämna tomt för att visa det tills du stänger av det.'],
    ];
}

/* ------------------------------------------------ "Gör en flash av …" (pre-filled) */

/** The language of a post: WPML's, or (without WPML) English for the English snapshot slugs. */
function s1_flash_post_lang(WP_Post $post): string {
    if (has_filter('wpml_element_language_code')) {
        $code = apply_filters('wpml_element_language_code', null, ['element_id' => $post->ID, 'element_type' => 'post_' . $post->post_type]);
        if (is_string($code) && $code !== '') return $code === 'en' ? 'en' : 'sv';
    }
    return in_array($post->post_name, ['home', 'junior-development', 'about-us', 'pro-consulting', 'our-services', 'our-athletes', 'contact', 'college-recruiting', 'book-a-meeting'], true) ? 'en' : 'sv';
}

function s1_flash_cut(string $text, int $max): string {
    $text = trim((string) preg_replace('/\s+/u', ' ', wp_strip_all_tags($text)));
    if (mb_strlen($text) <= $max) return $text;
    $cut = mb_substr($text, 0, $max - 1);
    $space = mb_strrpos($cut, ' ');
    return rtrim($space > $max * 0.6 ? mb_substr($cut, 0, $space) : $cut, " ,.;:–-") . '…';
}

/** Post types that can become a flash: what the thing is called in wp-admin. */
const S1_FLASH_FROM = ['s1_event' => 'eventet', 'page' => 'sidan', 'post' => 'artikeln', 'atleter' => 'atleten'];

/** The flash fields filled in from an event, a page, an article or an athlete. */
function s1_flash_prefill(WP_Post $post, string $lang): array {
    $en = $lang === 'en';
    $t = static fn(string $sv, string $english): string => $en ? $english : $sv;
    $meta = static fn(string $key): string => is_scalar($v = get_post_meta($post->ID, $key, true)) ? trim((string) $v) : '';
    $title = trim(html_entity_decode(get_the_title($post), ENT_QUOTES, 'UTF-8'));
    $fill = ['s1_flash_show' => 1, 's1_flash_new_tab' => 0];

    if ($post->post_type === 's1_event') {
        $start = $meta('s1_event_start');
        $end = $meta('s1_event_end');
        $switched = switch_to_locale($en ? 'en_US' : 'sv_SE');
        $dates = function_exists('s1_event_date_label') ? s1_event_date_label($start, $end) : '';
        if ($switched) restore_previous_locale();
        $last = preg_match('/^\d{8}$/', $end) ? $end : $start;
        $upcoming = preg_match('/^\d{8}$/', $last) && $last >= wp_date('Ymd');
        $more = $meta('s1_event_summary') !== '' ? $meta('s1_event_summary') : s1_flash_cut($meta('s1_event_about'), 200);
        $extra = array_filter([
            $meta('s1_event_place') !== '' ? $t('Plats: ', 'Place: ') . $meta('s1_event_place') . '.' : '',
            $upcoming && $meta('s1_event_deadline') !== '' ? $t('Sista anmälan: ', 'Register by: ') . $meta('s1_event_deadline') . '.' : '',
        ]);
        $more = trim($more . ' ' . implode(' ', $extra));
        $image = function_exists('s1_event_image_id') ? s1_event_image_id($post->ID) : 0;
        if (!$image && function_exists('s1_event_gallery_ids')) $image = s1_event_gallery_ids($post->ID)[0] ?? 0;
        return $fill + [
            's1_flash_label' => $upcoming ? ($meta('s1_event_deadline') !== '' ? $t('Anmälan öppen', 'Registration open') : $t('Kommande event', 'Upcoming event')) : 'Event',
            's1_flash_text' => s1_flash_cut($title . ($dates !== '' ? ', ' . $dates : ''), 90),
            's1_flash_more' => s1_flash_cut($more, 300),
            's1_flash_button' => $t('Se eventet', 'See the event'),
            's1_flash_image' => (int) $image,
            's1_flash_target' => 'event',
            's1_flash_event' => $post->ID,
            's1_flash_event_to' => 'page',
            's1_flash_until' => $upcoming ? $last : '',
        ];
    }

    if ($post->post_type === 'atleter') {
        $name = $meta('namn') !== '' ? $meta('namn') : $title;
        $school = $meta('skola');
        $athletes = get_page_by_path($en ? 'our-athletes' : 'vara-idrottare');
        return $fill + [
            's1_flash_label' => $t('Ny atlet', 'New athlete'),
            's1_flash_text' => s1_flash_cut($name . ($school !== '' ? ' – ' . $school : '') . ($meta('sport') !== '' ? ' (' . $meta('sport') . ')' : ''), 90),
            's1_flash_more' => s1_flash_cut($meta('bio') !== '' ? $meta('bio') : $meta('om_atleten'), 200),
            's1_flash_button' => $t('Se våra idrottare', 'See our athletes'),
            's1_flash_image' => (int) $meta('profilbild') ?: (int) get_post_thumbnail_id($post),
            's1_flash_target' => $athletes ? 'page' : 'none',
            's1_flash_page' => $athletes ? (int) $athletes->ID : '',
        ];
    }

    // A page or an article. Development pages have their own heading, intro and top image.
    $is_dev = $post->post_type === 'page' && get_page_template_slug($post) === 'template-development.php';
    $heading = $is_dev ? trim($meta('s1_dev_heading_bold') . ' ' . $meta('s1_dev_heading_italic')) : '';
    $more = $is_dev ? $meta('s1_dev_intro') : (has_excerpt($post) ? get_the_excerpt($post) : '');
    $image = $is_dev && function_exists('s1_dev_hero_id') ? s1_dev_hero_id($post->ID) : (int) get_post_thumbnail_id($post);
    return $fill + [
        's1_flash_label' => $post->post_type === 'post' ? $t('Ny artikel', 'New article') : $t('Nytt', 'New'),
        's1_flash_text' => s1_flash_cut($heading !== '' ? $heading : $title, 90),
        's1_flash_more' => s1_flash_cut($more, 300),
        's1_flash_button' => $post->post_type === 'post' ? $t('Läs artikeln', 'Read the article') : $t('Läs mer', 'Read more'),
        's1_flash_image' => (int) $image,
        's1_flash_target' => 'page',
        's1_flash_page' => $post->ID,
    ];
}

/** The link that opens the right start page's Flash tab, filled in from $post. */
function s1_flash_from_url(WP_Post $post): string {
    $start = s1_flash_source_id(s1_flash_post_lang($post));
    return $start ? add_query_arg(['post' => $start, 'action' => 'edit', 's1_flash_from' => $post->ID], admin_url('post.php')) : '';
}

function s1_flash_from_allowed(WP_Post $post): bool {
    if (!isset(S1_FLASH_FROM[$post->post_type]) || $post->post_status !== 'publish') return false;
    return !in_array($post->ID, [s1_flash_source_id('sv'), s1_flash_source_id('en')], true);
}

/* The box "Flash" on events, pages, articles and athletes. */
add_action('add_meta_boxes', function (string $post_type, $post): void {
    if (!isset(S1_FLASH_FROM[$post_type]) || !$post instanceof WP_Post) return;
    if (in_array($post->ID, [s1_flash_source_id('sv'), s1_flash_source_id('en')], true)) return;
    add_meta_box('s1-flash-from', 'Flash', static function (WP_Post $post): void {
        if ($post->post_status !== 'publish') {
            echo '<p>Publicera först. Sedan kan du göra en flash av den här, kortet som glider in i hörnet på sajten.</p>';
            return;
        }
        $lang = s1_flash_post_lang($post);
        echo '<p>Gör ett kort i hörnet av sajten som pekar hit. Allt fylls i åt dig på ' . ($lang === 'en' ? 'Home (den engelska startsidan)' : 'Start') . ', fliken Flash. Inget visas förrän du kontrollerat och klickat på Uppdatera där.</p>';
        echo '<p><a class="button button-primary" href="' . esc_url(s1_flash_from_url($post)) . '">' . esc_html('Gör en flash av ' . S1_FLASH_FROM[$post->post_type]) . '</a></p>';
    }, $post_type, 'side', 'high');
}, 10, 2);

/* The same as a link in the lists (Event, Sidor, Inlägg, Atleter). */
$s1_flash_row_action = static function (array $actions, WP_Post $post): array {
    if (s1_flash_from_allowed($post) && current_user_can('edit_pages')) {
        $actions['s1_flash'] = '<a href="' . esc_url(s1_flash_from_url($post)) . '">Gör flash</a>';
    }
    return $actions;
};
add_filter('post_row_actions', $s1_flash_row_action, 10, 2);
add_filter('page_row_actions', $s1_flash_row_action, 10, 2);

/** The post the Flash tab is being filled in from (?s1_flash_from=<id> on the start page), or null. */
function s1_flash_from_post(): ?WP_Post {
    static $from = false;
    if ($from !== false) return $from;
    $from = null;
    if (!is_admin() || !isset($_GET['s1_flash_from'], $_GET['post'])) return null;
    $post = get_post(absint($_GET['s1_flash_from']));
    if (!$post || !s1_flash_from_allowed($post) || !current_user_can('edit_post', absint($_GET['post']))) return null;
    if (absint($_GET['post']) !== s1_flash_source_id(s1_flash_post_lang($post))) return null;
    return $from = $post;
}

/* Show the filled-in values in the form (only shown, nothing is saved until Uppdatera). */
add_filter('acf/load_value', function ($value, $post_id, $field) {
    $from = is_array($field) && strpos((string) ($field['name'] ?? ''), 's1_flash_') === 0 ? s1_flash_from_post() : null;
    if (!$from || (int) $post_id !== absint($_GET['post'])) return $value;
    static $fill = null;
    $fill ??= s1_flash_prefill($from, s1_flash_post_lang($from));
    return array_key_exists($field['name'], $fill) ? $fill[$field['name']] : $value;
}, 20, 3);

add_action('admin_notices', function (): void {
    $from = s1_flash_from_post();
    if (!$from) return;
    $what = S1_FLASH_FROM[$from->post_type] ?? 'sidan';
    echo '<div class="notice notice-info"><p><strong>Flashen är ifylld från ' . esc_html($what) . ' "' . esc_html(get_the_title($from)) . '".</strong> '
        . 'Kontrollera texterna och bilden i fliken Flash och klicka på <strong>Uppdatera</strong> för att visa kortet på sajten. '
        . 'Inget är sparat ännu: lämnar du sidan utan att uppdatera ändras ingenting. '
        . '<a href="' . esc_url(get_edit_post_link($from->ID)) . '">Tillbaka</a></p></div>';
});

/* Open the Flash tab directly. */
add_action('acf/input/admin_footer', function (): void {
    if (!s1_flash_from_post()) return;
    ?><script>
    (function () {
        const open = () => { const tab = [...document.querySelectorAll('#acf-group_s1_page_hero .acf-tab-button')].find(b => b.textContent.trim() === 'Flash'); if (tab) tab.click(); };
        if (window.acf) acf.addAction('ready', () => setTimeout(open, 0)); else document.addEventListener('DOMContentLoaded', open);
    })();
    </script><?php
});
