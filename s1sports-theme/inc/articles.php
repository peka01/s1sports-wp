<?php
/**
 * Articles ("Senaste nytt" / "Latest news"): ordinary WordPress posts (Inlägg), written in the
 * WordPress editor with headings, links and images. The first category other than the default
 * one ("Okategoriserad") is the small label on the card, e.g. "Fotboll" or "College".
 *
 * - A row of article cards that scrolls sideways, with arrows, at the end of Start/Home and of
 *   College-rekrytering / College recruiting (above the FAQ and the footer). Left out when there
 *   are no articles.
 * - The page Artiklar / Articles shows all articles as a grid; a category address
 *   (/category/<slug>/) shows that category's articles the same way.
 * - An article has its own page in the site's design: category, date, title, image, the text,
 *   and more articles below.
 *
 * The pages are built like the Development pages: the header and footer come from the start page
 * snapshot of the language, the middle is written here (s1_output_snapshot_document()).
 */
defined('ABSPATH') || exit;

const S1_ARTICLE_LIST_PAGES = ['artiklar', 'articles'];
const S1_ARTICLE_CAROUSEL_PAGES = ['home', 'college-rekrytering', 'college-recruiting'];

/** Published articles in the current language, newest first. */
function s1_article_posts(int $limit = -1, int $exclude = 0, int $category = 0): array {
    $args = ['post_type' => 'post', 'post_status' => 'publish', 'numberposts' => $limit, 'suppress_filters' => false, 'orderby' => 'date', 'order' => 'DESC'];
    if ($exclude) $args['exclude'] = [$exclude];
    if ($category) $args['cat'] = $category;
    return get_posts($args);
}

/** The card label: the first category that is not the default "Okategoriserad". */
function s1_article_category(int $post_id): ?WP_Term {
    $default = (int) get_option('default_category');
    foreach (get_the_category($post_id) as $term) {
        if ((int) $term->term_id !== $default && !in_array($term->slug, ['okategoriserad', 'uncategorized'], true)) return $term;
    }
    return null;
}

function s1_article_list_url(): string {
    return home_url(s1_lang() === 'en' ? '/articles/' : '/artiklar/');
}

function s1_article_icon(string $name, int $size = 22): string {
    $paths = [
        'arrow-up-right' => '<path d="M7 17L17 7"/><path d="M8 7h9v9"/>',
        'arrow-left' => '<path d="M19 12H5"/><path d="M12 19l-7-7 7-7"/>',
        'arrow-right' => '<path d="M5 12h14"/><path d="M12 5l7 7-7 7"/>',
    ];
    return '<svg width="' . $size . '" height="' . $size . '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">' . ($paths[$name] ?? '') . '</svg>';
}

function s1_article_card(WP_Post $post): string {
    $image = get_the_post_thumbnail_url($post, 'large');
    $term = s1_article_category($post->ID);
    $excerpt = wp_trim_words(wp_strip_all_tags(get_the_excerpt($post)), 14, '…');
    return '<a class="s1-art-card' . ($image ? '' : ' s1-art-card--plain') . '" href="' . esc_url(get_permalink($post)) . '">'
        . ($image ? '<img class="s1-art-card__img" src="' . esc_url($image) . '" alt="" loading="lazy">' : '')
        . '<span class="s1-art-card__shade" aria-hidden="true"></span>'
        . '<span class="s1-art-card__body">'
        . ($term ? '<span class="s1-art-card__cat">' . esc_html($term->name) . '</span>' : '')
        . '<span class="s1-art-card__title">' . esc_html(get_the_title($post)) . '</span>'
        . ($excerpt !== '' ? '<span class="s1-art-card__text">' . esc_html($excerpt) . '</span>' : '')
        . '</span>'
        . '<span class="s1-art-card__arrow">' . s1_article_icon('arrow-up-right', 26) . '</span>'
        . '</a>';
}

/** The row of article cards with the "Senaste nytt" label, an arrow on each side and a link to all articles. */
function s1_article_carousel(array $posts, string $label, bool $all_link = true): string {
    if (!$posts) return '';
    $out = '<section class="bde-section s1-art-carousel" aria-label="' . esc_attr($label) . '"><div class="section-container">'
        . '<div class="s1-art-head"><h2 class="s1-art-pill">' . esc_html($label) . '</h2>';
    if ($all_link) $out .= '<a class="s1-art-all" href="' . esc_url(s1_article_list_url()) . '">' . esc_html(s1_text('Alla artiklar', 'All articles')) . s1_article_icon('arrow-right', 16) . '</a>';
    return $out . '</div>'
        . '<div class="s1-carousel-stage">' . s1_carousel_nav('s1-art-arrow', s1_text('Föregående artiklar', 'Previous articles'), s1_text('Nästa artiklar', 'Next articles'))
        . '<div class="s1-art-row" tabindex="0">' . implode('', array_map('s1_article_card', $posts)) . '</div></div>'
        . '</div></section>';
}

/**
 * The two arrows of a sideways row, on its left and right side, centred on the cards (used by the
 * articles and the reviews). Hidden until the script finds that the row scrolls (assets/mirror.js).
 */
function s1_carousel_nav(string $class, string $previous, string $next): string {
    return '<div class="s1-carousel-nav" hidden>'
        . '<button type="button" class="s1-carousel-arrow s1-carousel-arrow--prev ' . esc_attr($class) . '" data-dir="-1" aria-label="' . esc_attr($previous) . '">' . s1_article_icon('arrow-left', 18) . '</button>'
        . '<button type="button" class="s1-carousel-arrow s1-carousel-arrow--next ' . esc_attr($class) . '" data-dir="1" aria-label="' . esc_attr($next) . '">' . s1_article_icon('arrow-right', 18) . '</button>'
        . '</div>';
}

/** Start/Home and the College page: the latest articles above the FAQ and the footer. */
function s1_apply_page_articles(string $html, array $entry): string {
    if (!in_array($entry['slug'] ?? '', S1_ARTICLE_CAROUSEL_PAGES, true)) return $html;
    return s1_insert_before_footer($html, s1_article_carousel(s1_article_posts(9), s1_text('Senaste nytt', 'Latest news')));
}

/* ---------------------------------------------------------------- pages */

/** True on the pages this file draws: an article, Artiklar / Articles and the category pages. */
function s1_is_article_view(): bool {
    return is_singular('post') || is_category() || s1_is_article_list();
}

/**
 * Artiklar / Articles: the page itself, or the blog list when it is set as the posts page
 * (Inställningar → Läsa → Inläggssida, as on the live site; WordPress then shows it as the blog, not as a page).
 */
function s1_is_article_list(): bool {
    if (is_home() && !is_front_page()) return true;
    return is_page() && in_array((string) get_post_field('post_name', get_queried_object_id()), S1_ARTICLE_LIST_PAGES, true);
}

/** The start page snapshot of the language with $main between its header and its footer. */
function s1_output_article_document(string $main): bool {
    $locale = s1_lang() === 'en' ? 'en' : 'sv';
    $shell = s1_snapshot_entry($locale, 'home');
    if (!$shell) return false;
    $html = str_replace('{{THEME}}', get_template_directory_uri(), (string) file_get_contents($shell['file']));
    $header_end = strpos($html, '</header>');
    $footer = s1_site_parts_footer_start($html);
    if ($header_end === false || $footer === null) return false;
    $header_end += strlen('</header>');
    $html = substr($html, 0, $header_end) . '<!--S1_ARTICLE_MAIN-->' . substr($html, $footer);
    // The page body is put in after the snapshot clean-up, which removes every <script> (an article may hold an embed).
    $html = s1_prepare_snapshot_html($html, $locale);
    s1_output_snapshot_document(str_replace('<!--S1_ARTICLE_MAIN-->', $main, $html), $shell['css'], $locale);
    return true;
}

/** Artiklar / Articles and the category pages: all articles as a grid. */
function s1_render_articles_page(): bool {
    $category = is_category() ? get_queried_object() : null;
    if (!$category && !s1_is_article_list()) return false;
    $posts = s1_article_posts(-1, 0, $category instanceof WP_Term ? (int) $category->term_id : 0);
    $title = $category instanceof WP_Term ? $category->name : get_the_title(get_queried_object_id());
    $intro = $category instanceof WP_Term ? (string) $category->description : trim((string) get_post_field('post_content', get_queried_object_id()));
    $main = '<main class="s1-art-page"><div class="s1-art-wrap">'
        . ($category ? '<a class="s1-art-back" href="' . esc_url(s1_article_list_url()) . '">' . s1_article_icon('arrow-left', 16) . esc_html(s1_text('Alla artiklar', 'All articles')) . '</a>' : '')
        . '<h1 class="s1-art-h1">' . esc_html($title) . '</h1>'
        . ($intro !== '' ? '<div class="s1-art-lead">' . wpautop(esc_html(wp_strip_all_tags($intro))) . '</div>' : '');
    $main .= $posts
        ? '<div class="s1-art-grid">' . implode('', array_map('s1_article_card', $posts)) . '</div>'
        : '<p class="s1-art-empty">' . esc_html(s1_text('Inga artiklar publicerade ännu.', 'No articles published yet.')) . '</p>';
    return s1_output_article_document($main . '</div></main>');
}

/** One article in the site's design, with more articles below. */
function s1_render_article(): bool {
    if (!is_singular('post')) return false;
    $post = get_queried_object();
    if (!$post instanceof WP_Post) return false;
    setup_postdata($GLOBALS['post'] = $post);
    $term = s1_article_category($post->ID);
    $image = has_post_thumbnail($post) ? get_the_post_thumbnail($post, 'full', ['class' => 's1-art-hero__img', 'loading' => 'eager', 'sizes' => '(max-width: 900px) 100vw, 900px']) : '';
    $main = '<main class="s1-art-page"><article class="s1-art-wrap s1-art-article">'
        . '<a class="s1-art-back" href="' . esc_url(s1_article_list_url()) . '">' . s1_article_icon('arrow-left', 16) . esc_html(s1_text('Alla artiklar', 'All articles')) . '</a>'
        . '<div class="s1-art-meta">'
        . ($term ? '<a class="s1-art-meta__cat" href="' . esc_url(get_category_link($term)) . '">' . esc_html($term->name) . '</a>' : '')
        . '<time datetime="' . esc_attr(get_the_date('c', $post)) . '">' . esc_html(get_the_date('', $post)) . '</time></div>'
        . '<h1 class="s1-art-h1">' . esc_html(get_the_title($post)) . '</h1>'
        . ($image !== '' ? '<figure class="s1-art-hero">' . $image . '</figure>' : '')
        . '<div class="s1-art-content">' . apply_filters('the_content', $post->post_content) . '</div>'
        . '</article>';
    wp_reset_postdata();
    $more = s1_article_posts(9, $post->ID);
    if ($more) $main .= s1_article_carousel($more, s1_text('Fler artiklar', 'More articles'));
    return s1_output_article_document($main . '</main>');
}
