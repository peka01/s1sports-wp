<?php
defined('ABSPATH') || exit;

/**
 * Country flags on the athlete cards. Each athlete has a "Land" field in wp-admin; the card shows
 * that country's flag in the top-left corner of the picture. No flag when the field is empty.
 * To offer another country, add it to s1_flag_countries() and draw it in s1_flag_svg().
 */
function s1_flag_countries(): array {
    return [
        'se' => ['Sverige', 'Sweden'],
        'no' => ['Norge', 'Norway'],
        'dk' => ['Danmark', 'Denmark'],
        'fi' => ['Finland', 'Finland'],
        'is' => ['Island', 'Iceland'],
        'ee' => ['Estland', 'Estonia'],
        'lv' => ['Lettland', 'Latvia'],
        'lt' => ['Litauen', 'Lithuania'],
        'de' => ['Tyskland', 'Germany'],
        'nl' => ['Nederländerna', 'Netherlands'],
        'pl' => ['Polen', 'Poland'],
        'at' => ['Österrike', 'Austria'],
        'ch' => ['Schweiz', 'Switzerland'],
        'fr' => ['Frankrike', 'France'],
        'it' => ['Italien', 'Italy'],
        'es' => ['Spanien', 'Spain'],
        'ua' => ['Ukraina', 'Ukraine'],
        'gb' => ['Storbritannien', 'United Kingdom'],
        'us' => ['USA', 'United States'],
    ];
}

function s1_flag_svg(string $code, int $height = 16): string {
    $h = static fn(array $colors): string => implode('', array_map(
        static fn($c, $i) => '<rect y="' . $i . '" width="' . 1.5 * count($colors) . '" height="1" fill="' . $c . '"/>', $colors, array_keys($colors)));
    $v = static fn(array $colors): string => implode('', array_map(
        static fn($c, $i) => '<rect x="' . $i . '" width="1" height="2" fill="' . $c . '"/>', $colors, array_keys($colors)));
    $cross = static fn(int $x, int $y, int $w, int $len_x, int $len_y, string $c): string =>
        '<rect x="' . $x . '" width="' . $w . '" height="' . $len_y . '" fill="' . $c . '"/><rect y="' . $y . '" width="' . $len_x . '" height="' . $w . '" fill="' . $c . '"/>';
    $us = '<rect width="190" height="100" fill="#b22234"/>';
    for ($i = 1; $i < 13; $i += 2) $us .= '<rect y="' . round($i * 100 / 13, 2) . '" width="190" height="' . round(100 / 13, 2) . '" fill="#fff"/>';
    $us .= '<rect width="76" height="' . round(700 / 13, 2) . '" fill="#3c3b6e"/>';

    // [viewBox width, viewBox height, shapes]
    $flags = [
        'se' => [16, 10, '<rect width="16" height="10" fill="#006aa7"/>' . $cross(5, 4, 2, 16, 10, '#fecc02')],
        'no' => [22, 16, '<rect width="22" height="16" fill="#ba0c2f"/>' . $cross(6, 6, 4, 22, 16, '#fff') . $cross(7, 7, 2, 22, 16, '#00205b')],
        'dk' => [37, 28, '<rect width="37" height="28" fill="#c8102e"/>' . $cross(12, 12, 4, 37, 28, '#fff')],
        'fi' => [18, 11, '<rect width="18" height="11" fill="#fff"/>' . $cross(5, 4, 3, 18, 11, '#002f6c')],
        'is' => [25, 18, '<rect width="25" height="18" fill="#02529c"/>' . $cross(7, 7, 4, 25, 18, '#fff') . $cross(8, 8, 2, 25, 18, '#dc1e35')],
        'ee' => [4.5, 3, $h(['#0072ce', '#000', '#fff'])],
        'lv' => [10, 5, '<rect width="10" height="5" fill="#9e3039"/><rect y="2" width="10" height="1" fill="#fff"/>'],
        'lt' => [4.5, 3, $h(['#fdb913', '#006a44', '#c1272d'])],
        'de' => [4.5, 3, $h(['#000', '#dd0000', '#ffce00'])],
        'nl' => [4.5, 3, $h(['#ae1c28', '#fff', '#21468b'])],
        'at' => [4.5, 3, $h(['#c8102e', '#fff', '#c8102e'])],
        'pl' => [3, 2, $h(['#fff', '#dc143c'])],
        'ua' => [3, 2, $h(['#0057b7', '#ffd700'])],
        'es' => [3, 2, '<rect width="3" height="2" fill="#aa151b"/><rect y=".5" width="3" height="1" fill="#f1bf00"/>'],
        'fr' => [3, 2, $v(['#002654', '#fff', '#ce1126'])],
        'it' => [3, 2, $v(['#009246', '#fff', '#ce2b37'])],
        'ch' => [32, 32, '<rect width="32" height="32" fill="#d52b1e"/><rect x="13" y="6" width="6" height="20" fill="#fff"/><rect x="6" y="13" width="20" height="6" fill="#fff"/>'],
        'gb' => [60, 30, '<rect width="60" height="30" fill="#012169"/><path d="M0 0l60 30M60 0L0 30" stroke="#fff" stroke-width="6"/><path d="M0 0l60 30M60 0L0 30" stroke="#c8102e" stroke-width="2"/><path d="M30 0v30M0 15h60" stroke="#fff" stroke-width="10"/><path d="M30 0v30M0 15h60" stroke="#c8102e" stroke-width="6"/>'],
        'us' => [190, 100, $us],
    ];
    if (!isset($flags[$code])) return '';
    [$vw, $vh, $shapes] = $flags[$code];
    $names = s1_flag_countries()[$code] ?? [$code, $code];
    $label = s1_text($names[0], $names[1]);
    $width = round($height * $vw / $vh, 1);
    return '<svg class="s1-flag" width="' . $width . '" height="' . $height . '" viewBox="0 0 ' . $vw . ' ' . $vh . '" preserveAspectRatio="none" role="img" aria-label="' . esc_attr($label) . '"><title>' . esc_html($label) . '</title>' . $shapes . '</svg>';
}

/** The athlete's country code. An English profile without one uses its Swedish original's. */
function s1_athlete_country(int $post_id): string {
    $code = strtolower(trim((string) s1_athlete_field('s1_country', $post_id)));
    if ($code === '' && has_filter('wpml_object_id')) {
        $source = (int) apply_filters('wpml_object_id', $post_id, 'atleter', true, apply_filters('wpml_default_language', null));
        if ($source && $source !== $post_id) $code = strtolower(trim((string) s1_athlete_field('s1_country', $source)));
    }
    return isset(s1_flag_countries()[$code]) ? $code : '';
}

add_action('acf/init', function () {
    if (!function_exists('acf_add_local_field_group')) return;
    $choices = [];
    foreach (s1_flag_countries() as $code => $names) $choices[$code] = $names[0];
    acf_add_local_field_group([
        'key' => 'group_s1_athlete_country',
        'title' => 'S1 Sports — Land',
        'fields' => [[
            'key' => 'field_s1_country',
            'label' => 'Land (flagga på bilden)',
            'name' => 's1_country',
            'type' => 'select',
            'instructions' => 'Flaggan visas i vänstra hörnet på idrottarens bild. Välj inget land för att dölja flaggan.',
            'choices' => $choices,
            'default_value' => 'se',
            'allow_null' => 1,
            'ui' => 0,
            'return_format' => 'value',
        ]],
        'location' => [[['param' => 'post_type', 'operator' => '==', 'value' => 'atleter']]],
        'position' => 'side',
        'show_in_rest' => 1,
        'style' => 'default',
        'active' => true,
    ]);
});
