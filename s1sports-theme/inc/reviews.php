<?php
/**
 * Reviews ("Vad våra atleter säger") on College-rekrytering / College recruiting, right under
 * "Idrotta på college". Editors fill them in on the tab "Omdömen" of the page in wp-admin:
 * text, name, a short line under the name and a photo per review, up to S1_REVIEW_SLOTS.
 * A review without text is not shown; with no reviews the section is left out.
 * Two or more reviews sit in a row that scrolls sideways (arrows on the desktop, swipe on a phone);
 * a long text is cut at a fixed height with a "Läs mer"/"Read more" button (assets/mirror.js).
 *
 * Meta: s1_reviews_heading_b/_i, s1_review_<n>_show/_text/_name/_role/_image/_order (n = 1..6).
 * Order: reviews with a number in "Ordning" come first, lowest first; the rest follow in slot order.
 * Images are copied to the English page by WPML; the texts are per language.
 */
defined('ABSPATH') || exit;

const S1_REVIEW_SLOTS = 6;
const S1_REVIEW_PAGES = ['college-rekrytering', 'college-recruiting'];

function s1_reviews_page(array $entry): bool {
    return in_array($entry['slug'] ?? '', S1_REVIEW_PAGES, true);
}

function s1_review_meta(int $post_id, string $key): string {
    $value = get_post_meta($post_id, $key, true);
    return is_string($value) ? trim($value) : '';
}

/** The reviews to show: by "Ordning" (lowest first), then the ones without a number in slot order. */
function s1_reviews(int $post_id): array {
    $reviews = [];
    for ($n = 1; $n <= S1_REVIEW_SLOTS; $n++) {
        if (get_post_meta($post_id, 's1_review_' . $n . '_show', true) === '0') continue;
        $text = s1_review_meta($post_id, 's1_review_' . $n . '_text');
        if ($text === '') continue;
        $reviews[] = [
            'text' => $text,
            'name' => s1_review_meta($post_id, 's1_review_' . $n . '_name'),
            'role' => s1_review_meta($post_id, 's1_review_' . $n . '_role'),
            'image' => (int) get_post_meta($post_id, 's1_review_' . $n . '_image', true),
            'order' => is_numeric($order = s1_review_meta($post_id, 's1_review_' . $n . '_order')) ? (float) $order : PHP_INT_MAX,
            'slot' => $n,
        ];
    }
    usort($reviews, fn($a, $b) => [$a['order'], $a['slot']] <=> [$b['order'], $b['slot']]);
    return $reviews;
}

function s1_review_paragraphs(string $text): string {
    $text = trim((string) preg_replace('/^[\s"“”„«»]+|[\s"“”„«»]+$/u', '', $text));
    $out = '';
    foreach (preg_split('/\R{2,}/', $text) ?: [] as $paragraph) {
        if (trim($paragraph) !== '') $out .= '<p>' . nl2br(esc_html(trim($paragraph))) . '</p>';
    }
    return $out;
}

function s1_review_card(array $review): string {
    $url = $review['image'] > 0 ? wp_get_attachment_image_url($review['image'], 'large') : false;
    $alt = $review['name'];
    $photo = $url ? '<div class="s1-review__photo"><img src="' . esc_url($url) . '" alt="' . esc_attr($alt) . '" loading="lazy"></div>' : '';
    $cite = '';
    if ($review['name'] !== '' || $review['role'] !== '') {
        $cite = '<figcaption>'
            . ($review['name'] !== '' ? '<span class="s1-review__name">' . esc_html($review['name']) . '</span>' : '')
            . ($review['role'] !== '' ? '<span class="s1-review__role">' . esc_html($review['role']) . '</span>' : '')
            . '</figcaption>';
    }
    return '<figure class="s1-review' . ($url ? ' s1-review--photo' : '') . '">' . $photo
        . '<div class="s1-review__body"><span class="s1-review__mark" aria-hidden="true">&ldquo;</span>'
        . '<blockquote>' . s1_review_paragraphs($review['text']) . '</blockquote>'
        . '<button type="button" class="s1-review__more" aria-expanded="false" hidden data-less="' . esc_attr(s1_text('Visa mindre', 'Show less')) . '">'
        . esc_html(s1_text('Läs mer', 'Read more')) . '</button>' . $cite . '</div></figure>';
}

/** Put the reviews section right after the "Idrotta på college" section. */
function s1_apply_page_reviews(string $html, int $post_id, array $entry): string {
    if (!s1_reviews_page($entry)) return $html;
    $reviews = s1_reviews($post_id);
    if (!$reviews) return $html;
    if (!preg_match('~<section id="Idrotta" class="bde-section-\d+-\d+ bde-section">~', $html, $start, PREG_OFFSET_CAPTURE)) return $html;
    $close = strpos($html, '</section>', (int) $start[0][1]);
    if ($close === false) return $html;
    $section = substr($html, (int) $start[0][1], $close - (int) $start[0][1]);
    $heading_class = preg_match('~<h2 class="(bde-dual-heading-\d+-\d+) bde-dual-heading">~', $section, $h) ? $h[1] . ' ' : '';

    $bold = s1_review_meta($post_id, 's1_reviews_heading_b') ?: s1_text('Vad våra atleter', 'What our athletes');
    $italic = s1_review_meta($post_id, 's1_reviews_heading_i') ?: s1_text('säger', 'say');
    $out = '<section class="bde-section s1-reviews" aria-label="' . esc_attr(trim($bold . ' ' . $italic)) . '"><div class="section-container"><div class="s1-reviews__head">'
        . '<h2 class="' . esc_attr($heading_class) . 'bde-dual-heading s1-reviews__heading"> <span data-style="primary" class="dual-heading--primary">' . esc_html($bold) . '</span> '
        . '<span data-style="secondary" class="dual-heading--secondary">' . esc_html($italic) . '</span> </h2>';
    $count = count($reviews);
    if ($count > 1) {
        $out .= '<div class="s1-reviews__nav" hidden>'
            . '<button type="button" class="s1-reviews__arrow" data-dir="-1" aria-label="' . esc_attr(s1_text('Föregående omdöme', 'Previous review')) . '">&#8249;</button>'
            . '<button type="button" class="s1-reviews__arrow" data-dir="1" aria-label="' . esc_attr(s1_text('Nästa omdöme', 'Next review')) . '">&#8250;</button></div>';
    }
    $out .= '</div>'
        . '<div class="s1-reviews__grid s1-reviews__grid--' . min($count, 3) . '"' . ($count > 1 ? ' tabindex="0"' : '') . '>' . implode('', array_map('s1_review_card', $reviews)) . '</div>'
        . '</div></section>';
    $after = $close + strlen('</section>');
    return substr_replace($html, $out, $after, 0);
}

/** The fields of the tab "Omdömen" on the college page. */
function s1_review_fields(array $entry, string $prefix, int $post_id): array {
    if (!s1_reviews_page($entry)) return [];
    $en = ($entry['locale'] ?? 'sv') === 'en';
    $url = $post_id ? get_permalink($post_id) : '';
    $fields = [
        ['key' => $prefix . 'tab_reviews', 'label' => 'Omdömen', 'type' => 'tab', 'placement' => 'top'],
        ['key' => $prefix . 'reviews_help', 'label' => '', 'type' => 'message',
            'message' => 'Omdömena visas under <strong>Idrotta på college</strong>. Ett omdöme utan text visas inte, och utan omdömen syns inte avsnittet alls. '
                . 'Skriv texten utan citattecken, de läggs till automatiskt. Tom rad ger nytt stycke.'
                . '<br>Fotot visas bredvid texten på datorn och ovanför den på mobilen. Både stående och liggande foton fungerar; ansiktet bör vara mitt i bilden.'
                . '<br>Ändra ordningen med fältet <strong>Ordning</strong>: 1 visas först, 2 sedan och så vidare. Omdömen utan nummer visas efter dem, i platsordning.'
                . '<br>Fotot och ordningen följer med till den engelska sidan. Texten skrivs för sig på den engelska sidan.'
                . ($url ? ' <a href="' . esc_url($url) . '" target="_blank" rel="noopener">Visa sidan</a> ·' : '')
                . ' <a href="' . esc_url(admin_url('admin.php?page=s1-guide#omdomen')) . '" target="_blank" rel="noopener">Instruktioner för omdömen</a>'],
        ['key' => $prefix . 's1_reviews_heading_b', 'name' => 's1_reviews_heading_b', 'label' => 'Rubrik, fet del', 'type' => 'text',
            'placeholder' => $en ? 'What our athletes' : 'Vad våra atleter', 'wrapper' => ['width' => '50'], 'wpml_cf_preferences' => 2],
        ['key' => $prefix . 's1_reviews_heading_i', 'name' => 's1_reviews_heading_i', 'label' => 'Rubrik, kursiv del', 'type' => 'text',
            'placeholder' => $en ? 'say' : 'säger', 'wrapper' => ['width' => '50'], 'wpml_cf_preferences' => 2],
    ];
    for ($n = 1; $n <= S1_REVIEW_SLOTS; $n++) {
        $fields[] = ['key' => $prefix . 'review_title_' . $n, 'label' => '', 'type' => 'message',
            'message' => '<strong style="font-size:14px">Omdöme ' . $n . '</strong>'];
        $fields[] = ['key' => $prefix . 's1_review_' . $n . '_show', 'name' => 's1_review_' . $n . '_show', 'label' => 'Visa omdömet', 'type' => 'true_false',
            'ui' => 1, 'ui_on_text' => 'Ja', 'ui_off_text' => 'Nej', 'default_value' => 1, 'wrapper' => ['width' => '20'], 'wpml_cf_preferences' => 2];
        $fields[] = ['key' => $prefix . 's1_review_' . $n . '_order', 'name' => 's1_review_' . $n . '_order', 'label' => 'Ordning', 'type' => 'number',
            'min' => 1, 'step' => 1, 'placeholder' => (string) $n, 'wrapper' => ['width' => '20'], 'wpml_cf_preferences' => 1,
            'instructions' => '1 visas först. Tomt: efter de numrerade, i platsordning.'];
        $fields[] = ['key' => $prefix . 's1_review_' . $n . '_image', 'name' => 's1_review_' . $n . '_image', 'label' => 'Foto', 'type' => 'image',
            'return_format' => 'id', 'preview_size' => 'thumbnail', 'library' => 'all', 'wrapper' => ['width' => '60'], 'wpml_cf_preferences' => 1];
        $fields[] = ['key' => $prefix . 's1_review_' . $n . '_text', 'name' => 's1_review_' . $n . '_text', 'label' => 'Text', 'type' => 'textarea',
            'rows' => 5, 'new_lines' => '', 'wpml_cf_preferences' => 2];
        $fields[] = ['key' => $prefix . 's1_review_' . $n . '_name', 'name' => 's1_review_' . $n . '_name', 'label' => 'Namn', 'type' => 'text',
            'placeholder' => $en ? 'First and last name' : 'För- och efternamn', 'wrapper' => ['width' => '50'], 'wpml_cf_preferences' => 2];
        $fields[] = ['key' => $prefix . 's1_review_' . $n . '_role', 'name' => 's1_review_' . $n . '_role', 'label' => 'Rad under namnet', 'type' => 'text',
            'placeholder' => 'Golf · University of Tulsa', 'wrapper' => ['width' => '50'], 'wpml_cf_preferences' => 2];
    }
    return $fields;
}
