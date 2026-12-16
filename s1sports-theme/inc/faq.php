<?php
/**
 * "Vanliga frågor": one shared list of questions and answers per language, shown at the end of
 * every page, right above the footer. A click on a question opens its answer (<details>, no script).
 * Edited in wp-admin under "Vanliga frågor", Swedish and English separately
 * (options s1_faq_sv / s1_faq_en). With no questions the section is left out.
 *
 * Option: ['heading_b' => string, 'heading_i' => string, 'items' => [['q' => string, 'a' => string], ...],
 *          'hide' => [page slugs where the section is not shown]].
 */
defined('ABSPATH') || exit;

function s1_faq(string $lang): array {
    $lang = $lang === 'en' ? 'en' : 'sv';
    $saved = get_option('s1_faq_' . $lang);
    $saved = is_array($saved) ? $saved : [];
    return [
        'heading_b' => (string) (($saved['heading_b'] ?? '') ?: ($lang === 'en' ? 'Frequently asked' : 'Vanliga')),
        'heading_i' => (string) ($saved['heading_i'] ?? ($lang === 'en' ? 'questions' : 'frågor')),
        'items' => array_values(array_filter((array) ($saved['items'] ?? []), static fn($item): bool => is_array($item) && trim((string) ($item['q'] ?? '')) !== '' && trim((string) ($item['a'] ?? '')) !== '')),
        'hide' => array_values((array) ($saved['hide'] ?? [])),
    ];
}

/**
 * An answer as paragraphs: an empty line starts a new paragraph, [link text](https://…) becomes a
 * link with that text, and a bare web address becomes a link showing the address.
 */
function s1_faq_answer_html(string $text): string {
    $out = '';
    foreach (preg_split('/\R\s*\R/', trim($text)) ?: [] as $paragraph) {
        if (trim($paragraph) === '') continue;
        $html = esc_html(trim($paragraph));
        $html = preg_replace_callback('~\[([^\]\r\n]+)\]\(((?:https?://|/)[^\s()]+)\)~u', static function (array $m): string {
            return '<a href="' . esc_url(html_entity_decode($m[2], ENT_QUOTES)) . '">' . $m[1] . '</a>';
        }, $html) ?? $html;
        $out .= '<p>' . make_clickable(nl2br($html, false)) . '</p>';
    }
    return $out;
}

/** The class of the page's own two-part headings, so a new section's heading looks like the rest of the page. */
function s1_page_dual_heading_class(string $html): string {
    $from = strpos($html, '</header>');
    return preg_match('~<h2 class="(bde-dual-heading-\d+-\d+) bde-dual-heading">~', $html, $m, 0, $from === false ? 0 : $from) ? $m[1] . ' ' : '';
}

/** Put a piece of HTML right above the FAQ, or above the footer (and its box "Säkra ditt idrottsstipendium …") when there is no FAQ. */
function s1_insert_before_footer(string $html, string $section): string {
    if ($section === '') return $html;
    $faq = strpos($html, '<section class="bde-section s1-faq"');
    $at = $faq !== false ? $faq : s1_site_parts_footer_start($html);
    return $at === null ? $html : substr_replace($html, $section, $at, 0);
}

function s1_faq_section(string $lang, string $heading_class = '', string $slug = ''): string {
    $faq = s1_faq($lang);
    if (!$faq['items'] || ($slug !== '' && in_array($slug, $faq['hide'], true))) return '';
    $title = trim($faq['heading_b'] . ' ' . $faq['heading_i']);
    $out = '<section class="bde-section s1-faq" aria-label="' . esc_attr($title) . '"><div class="section-container">'
        . '<h2 class="' . esc_attr($heading_class) . 'bde-dual-heading s1-faq__heading"> <span data-style="primary" class="dual-heading--primary">' . esc_html($faq['heading_b']) . '</span> '
        . ($faq['heading_i'] !== '' ? '<span data-style="secondary" class="dual-heading--secondary">' . esc_html($faq['heading_i']) . '</span> ' : '') . '</h2>'
        . '<div class="s1-faq__list">';
    $schema = [];
    foreach ($faq['items'] as $item) {
        $answer = s1_faq_answer_html((string) $item['a']);
        $out .= '<details class="s1-faq__item"><summary class="s1-faq__q"><span>' . esc_html((string) $item['q']) . '</span>'
            . '<svg class="s1-faq__icon" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" aria-hidden="true" focusable="false"><path d="M12 5v14"/><path d="M5 12h14"/></svg></summary>'
            . '<div class="s1-faq__a">' . $answer . '</div></details>';
        $schema[] = ['@type' => 'Question', 'name' => (string) $item['q'], 'acceptedAnswer' => ['@type' => 'Answer', 'text' => wp_strip_all_tags($answer)]];
    }
    $out .= '</div></div>';
    $out .= '<script type="application/ld+json">' . wp_json_encode(['@context' => 'https://schema.org', '@type' => 'FAQPage', 'mainEntity' => $schema], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG) . '</script>';
    return $out . '</section>';
}

/* --------------------------------------------------------------- wp-admin */

add_action('admin_menu', function (): void {
    add_menu_page('Vanliga frågor', 'Vanliga frågor', 'edit_pages', 's1-faq', 's1_faq_screen', 'dashicons-editor-help', 22);
});

function s1_faq_screen(): void {
    if (!current_user_can('edit_pages')) return;
    $lang = (isset($_GET['s1_lang']) && $_GET['s1_lang'] === 'en') ? 'en' : 'sv';
    $faq = s1_faq($lang);
    $base = admin_url('admin.php?page=s1-faq');
    $site = $lang === 'en' ? 'https://s1sports.co/' : 'https://s1sports.se/';
    $row = static function (array $item): string {
        return '<div class="s1faq-row">'
            . '<div class="s1faq-fields">'
            . '<label>Fråga<input type="text" class="large-text" data-name="q" value="' . esc_attr((string) ($item['q'] ?? '')) . '"></label>'
            . '<label>Svar<textarea class="large-text" rows="4" data-name="a">' . esc_textarea((string) ($item['a'] ?? '')) . '</textarea></label>'
            . '</div>'
            . '<div class="s1faq-tools"><button type="button" class="button s1faq-up" aria-label="Flytta upp">↑</button> <button type="button" class="button s1faq-down" aria-label="Flytta ner">↓</button> <button type="button" class="button s1faq-remove" aria-label="Ta bort">✕</button></div>'
            . '</div>';
    };
    ?>
    <div class="wrap s1faq">
        <h1>Vanliga frågor</h1>
        <?php if (isset($_GET['s1_saved'])) echo '<div class="notice notice-success is-dismissible"><p>Sparat. Frågorna syns direkt på sajten.</p></div>'; ?>
        <p>Frågorna och svaren visas längst ner på alla sidor, ovanför sidfoten. Besökaren klickar på en fråga för att se svaret. Svenska och engelska ändras var för sig. Utan frågor visas ingen sådan del. En länk med egen text skriver du så här i svaret: <code>[Läs mer](https://s1sports.se/sida/)</code>. <a href="<?php echo esc_url(admin_url('admin.php?page=s1-guide#fragor')); ?>" target="_blank" rel="noopener">Instruktioner för vanliga frågor</a></p>
        <nav class="nav-tab-wrapper">
            <a class="nav-tab<?php echo $lang === 'sv' ? ' nav-tab-active' : ''; ?>" href="<?php echo esc_url($base); ?>">Svenska (s1sports.se)</a>
            <a class="nav-tab<?php echo $lang === 'en' ? ' nav-tab-active' : ''; ?>" href="<?php echo esc_url($base . '&s1_lang=en'); ?>">English (s1sports.co)</a>
        </nav>
        <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>" id="s1faq-form">
            <input type="hidden" name="action" value="s1_save_faq">
            <input type="hidden" name="s1_lang" value="<?php echo esc_attr($lang); ?>">
            <?php wp_nonce_field('s1_faq_' . $lang); ?>
            <table class="form-table" role="presentation">
                <tr><th scope="row">Rubrik</th><td>
                    <p><label>Fet del<br><input type="text" class="regular-text" name="heading_b" value="<?php echo esc_attr($faq['heading_b']); ?>"></label></p>
                    <p><label>Kursiv del<br><input type="text" class="regular-text" name="heading_i" value="<?php echo esc_attr($faq['heading_i']); ?>"></label></p>
                </td></tr>
            </table>
            <h2>Frågor och svar</h2>
            <p class="description">Frågorna visas i den här ordningen. Tom rad i ett svar ger nytt stycke. En webbadress (https://…) blir en länk.</p>
            <div class="s1faq-list"><?php foreach ($faq['items'] as $item) echo $row($item); ?></div>
            <template id="s1faq-template"><?php echo $row([]); ?></template>
            <p><button type="button" class="button s1faq-add">Lägg till fråga</button></p>
            <table class="form-table" role="presentation">
                <tr><th scope="row">Visa inte på</th><td><fieldset>
                    <input type="hidden" name="hide[]" value="">
                    <?php foreach (s1_site_parts_pages($lang) as $page_slug => $title): ?>
                        <label style="display:inline-block;margin:4px 16px 0 0"><input type="checkbox" name="hide[]" value="<?php echo esc_attr($page_slug); ?>"<?php checked(in_array($page_slug, $faq['hide'], true)); ?>> <?php echo esc_html($title); ?></label>
                    <?php endforeach; ?>
                </fieldset></td></tr>
            </table>
            <p class="submit">
                <button type="submit" class="button button-primary">Spara</button>
                <a class="button" href="<?php echo esc_url($site); ?>" target="_blank" rel="noopener">Visa sajten</a>
            </p>
        </form>
    </div>
    <style>
    .s1faq .s1faq-list{max-width:960px}
    .s1faq .s1faq-row{display:flex;gap:12px;align-items:flex-start;margin:0 0 12px;padding:12px 14px;background:#fff;border:1px solid #c3c4c7;border-radius:4px}
    .s1faq .s1faq-fields{flex:1 1 auto;display:grid;gap:8px}
    .s1faq .s1faq-fields label{display:grid;gap:4px;font-weight:600}
    .s1faq .s1faq-fields input,.s1faq .s1faq-fields textarea{font-weight:400}
    .s1faq .s1faq-tools{white-space:nowrap;padding-top:22px}
    </style>
    <script>
    (() => {
        const form = document.getElementById('s1faq-form');
        const list = form.querySelector('.s1faq-list');
        form.addEventListener('click', e => {
            const button = e.target.closest('button'); if (!button) return;
            const row = button.closest('.s1faq-row');
            if (button.classList.contains('s1faq-add')) {
                list.appendChild(document.getElementById('s1faq-template').content.firstElementChild.cloneNode(true));
                list.lastElementChild.querySelector('input').focus();
            } else if (row && button.classList.contains('s1faq-up') && row.previousElementSibling) list.insertBefore(row, row.previousElementSibling);
            else if (row && button.classList.contains('s1faq-down') && row.nextElementSibling) list.insertBefore(row.nextElementSibling, row);
            else if (row && button.classList.contains('s1faq-remove')) row.remove();
        });
        form.addEventListener('submit', () => {
            list.querySelectorAll('.s1faq-row').forEach((row, i) => row.querySelectorAll('[data-name]').forEach(field => { field.name = 'items[' + i + '][' + field.dataset.name + ']'; }));
        });
    })();
    </script>
    <?php
}

add_action('admin_post_s1_save_faq', function (): void {
    $lang = (isset($_POST['s1_lang']) && $_POST['s1_lang'] === 'en') ? 'en' : 'sv';
    if (!current_user_can('edit_pages') || !check_admin_referer('s1_faq_' . $lang)) wp_die('Du har inte behörighet att ändra de vanliga frågorna.');
    $post = wp_unslash($_POST);
    $items = [];
    foreach ((array) ($post['items'] ?? []) as $item) {
        $q = sanitize_text_field((string) ($item['q'] ?? ''));
        $a = sanitize_textarea_field((string) ($item['a'] ?? ''));
        if ($q === '' && $a === '') continue;
        $items[] = ['q' => $q, 'a' => $a];
    }
    update_option('s1_faq_' . $lang, [
        'heading_b' => sanitize_text_field((string) ($post['heading_b'] ?? '')),
        'heading_i' => sanitize_text_field((string) ($post['heading_i'] ?? '')),
        'items' => $items,
        'hide' => array_values(array_filter(array_map('sanitize_title', (array) ($post['hide'] ?? [])))),
    ], false);
    wp_safe_redirect(admin_url('admin.php?page=s1-faq' . ($lang === 'en' ? '&s1_lang=en' : '') . '&s1_saved=1'));
    exit;
});
