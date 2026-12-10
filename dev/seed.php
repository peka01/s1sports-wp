<?php
/**
 * Sample content for the local WordPress Playground test site (dev/blueprint.json).
 * Only ever runs inside Playground; it never touches the live site.
 * Images are downloaded from the live site's public media library.
 */
if (!defined('ABSPATH')) exit;

require_once ABSPATH . 'wp-admin/includes/file.php';
require_once ABSPATH . 'wp-admin/includes/media.php';
require_once ABSPATH . 'wp-admin/includes/image.php';

update_option('blogname', 'S1');
update_option('timezone_string', 'Europe/Stockholm');
update_option('permalink_structure', '/%postname%/');

function s1dev_image(string $url): int {
    $tmp = download_url($url, 60);
    if (is_wp_error($tmp)) {
        error_log('s1dev: could not download ' . $url . ': ' . $tmp->get_error_message());
        return 0;
    }
    $id = media_handle_sideload(['name' => basename((string) parse_url($url, PHP_URL_PATH)), 'tmp_name' => $tmp], 0);
    return is_wp_error($id) ? 0 : (int) $id;
}

function s1dev_page(string $title, string $slug, array $extra = []): int {
    return (int) wp_insert_post(array_merge([
        'post_type' => 'page',
        'post_status' => 'publish',
        'post_title' => $title,
        'post_name' => $slug,
    ], $extra));
}

$uploads = 'https://s1sports.se/wp-content/uploads/';
$img = [
    'golf_hero' => s1dev_image($uploads . '2026/06/IMG_3959-1024x683.jpeg'),
    'golf_card' => s1dev_image($uploads . '2026/09/WhatsApp-Image-2025-05-12-at-19.28.53-1.jpeg'),
    'tennis_hero' => s1dev_image($uploads . '2026/08/WhatsApp-Image-2026-06-16-at-13.37.16.jpeg'),
    'tennis_card' => s1dev_image($uploads . '2026/06/andrew-heald-n9RZ0dCunpY-unsplash-scaled.jpg'),
    'cta' => s1dev_image($uploads . '2026/05/Rectangle-93.png'),
    'arena1' => s1dev_image($uploads . '2026/05/Rectangle-70.png'),
    'arena2' => s1dev_image($uploads . '2026/05/Rectangle-71.png'),
    'arena3' => s1dev_image($uploads . '2026/05/Rectangle-72-1.png'),
    'tennis1' => s1dev_image($uploads . '2026/09/WhatsApp-Image-2026-07-29-at-17.18.58.jpeg'),
    'tennis2' => s1dev_image($uploads . '2026/09/WhatsApp-Image-2026-06-29-at-16.25.44.jpeg'),
    'tennis3' => s1dev_image($uploads . '2026/09/WhatsApp-Image-2025-08-10-at-21.26.32-e1790786759722.jpeg'),
    'golf1' => s1dev_image($uploads . '2026/08/Oscar-Andreasson.jpg'),
];
if ($img['tennis1']) wp_update_post(['ID' => $img['tennis1'], 'post_excerpt' => 'Testbildtext: matchspel under turneringen.']);
$galleries = [
    'ITF Malmö' => [$img['arena1'], $img['arena2'], $img['arena3']],
    'ITF Helsingborg' => [$img['tennis1'], $img['tennis2'], $img['tennis3'], $img['tennis_card']],
    'Vårläger Falsterbo' => [$img['golf1'], $img['golf_card'], $img['golf_hero']],
    'S1 Golf Camp' => [$img['golf_hero']],
];

$start = s1dev_page('Start', 'start');
update_option('show_on_front', 'page');
update_option('page_on_front', $start);
// Every page that has a snapshot, so all 18 can be checked locally (English is picked by slug without WPML).
foreach ([
    'junior-utveckling' => 'Juniorutveckling', 'boka-mote' => 'Boka möte', 'kontakt' => 'Kontakt',
    'vara-tjanster' => 'Våra tjänster', 'vara-idrottare' => 'Våra idrottare', 'om-oss' => 'Om oss',
    'professionell-radgivning' => 'Professionell rådgivning', 'college-rekrytering' => 'Collegerekrytering',
    'home' => 'Home', 'junior-development' => 'Junior development', 'about-us' => 'About us',
    'pro-consulting' => 'Professional guidance', 'our-services' => 'Our services', 'our-athletes' => 'Our athletes',
    'contact' => 'Contact', 'college-recruiting' => 'College recruiting', 'book-a-meeting' => 'Book a meeting',
] as $slug => $title) {
    $page = s1dev_page($title, $slug);
    // Reviews under "Idrotta på college": one with a photo on the Swedish page, two on the English page.
    if ($slug === 'college-rekrytering') {
        update_post_meta($page, 's1_review_1_text', 'Att ta hjälp av Simon och S1 är det bästa beslutet vi kunnat ta inför collegeresan. Från dag ett har Simon funnits där med tydliga svar, stort engagemang och en otrolig fingertoppskänsla, inte minst när han organiserade vårt besök i USA in i minsta detalj. Nu är kontraktet signerat med University of Tulsa, och jag rekommenderar S1 varmt till alla idrottare som vill förverkliga sin collegedröm!');
        update_post_meta($page, 's1_review_1_name', 'Testnamn Testsson');
        update_post_meta($page, 's1_review_1_role', 'Golf · University of Tulsa');
        update_post_meta($page, 's1_review_1_image', $img['golf1']);
        // Coach reviews, shown below the athletes' reviews.
        update_post_meta($page, 's1_coach_review_1_text', 'Spelarna vi har fått via S1 kommer väl förberedda, både på banan och i klassrummet. Simon vet vad vi letar efter och skickar bara spelare som passar vårt program.');
        update_post_meta($page, 's1_coach_review_1_name', 'Testcoach Testsson');
        update_post_meta($page, 's1_coach_review_1_role', 'Head Coach · University of Tulsa');
        update_post_meta($page, 's1_coach_review_1_image', $img['tennis_hero']);
        update_post_meta($page, 's1_coach_review_2_text', 'Ett andra testomdöme från en coach, utan foto.');
        update_post_meta($page, 's1_coach_review_2_name', 'Andra Coachen');
        update_post_meta($page, 's1_coach_review_2_role', 'Assistant Coach · Wake Forest University');
        // Fill all six slots in both groups, to see how many reviews lay out.
        $extra = [
            ['Ella Testdotter', 'Tennis · University of Georgia', 'tennis1', "S1 hjälpte mig hitta en skola där jag både kan satsa på tennisen och plugga det jag vill. Allt gick smidigt.\n\nVi började med ett möte där vi gick igenom mina resultat, mina betyg och vad jag ville plugga. Sedan gjorde S1 en profil och en film som skickades till tränare i hela USA. Efter några veckor hade jag samtal med fem skolor.\n\nNär jag skulle välja hjälpte Simon mig att jämföra stipendier, lag och utbildningar. Jag hade aldrig klarat det själv. Nu har jag gått mitt första år och trivs jättebra, både på banan och i skolan."],
            ['Pappa Testsson', 'Förälder', '', 'Som förälder kändes det tryggt att ha någon som kunde svara på alla frågor om visum, betyg och stipendier.'],
            ['Oskar Testberg', 'Fotboll · Keiser University', 'golf_hero', 'Jag fick flera erbjudanden och hjälp att jämföra dem. Utan S1 hade jag aldrig vetat vilka frågor jag skulle ställa. Simon förklarade skillnaden mellan divisionerna, vad ett fullt stipendium betyder och vad som händer om man skadar sig. Han var med på alla samtal med tränarna och hjälpte till med visum, SAT och allt pappersarbete. Det kändes tryggt för hela familjen.'],
            ['Maja Testlund', 'Friidrott · Bakersfield College', 'tennis3', 'Från första mötet till flygplatsen fanns S1 med. Nu tränar jag på heltid och trivs jättebra.'],
        ];
        foreach ($extra as $i => [$name, $role, $image, $text]) {
            $n = $i + 3;
            update_post_meta($page, 's1_review_' . $n . '_text', $text);
            update_post_meta($page, 's1_review_' . $n . '_name', $name);
            update_post_meta($page, 's1_review_' . $n . '_role', $role);
            if ($image) update_post_meta($page, 's1_review_' . $n . '_image', $img[$image]);
        }
        update_post_meta($page, 's1_review_2_text', 'Ett andra testomdöme från en atlet, utan foto.');
        update_post_meta($page, 's1_review_2_name', 'Andra Atleten');
        update_post_meta($page, 's1_review_2_role', 'Golf · Wake Forest University');
        $coaches = [
            ['Coach Testman', 'Head Coach · University of Georgia', 'tennis2', "Svenska spelare från S1 är disciplinerade och redo från dag ett. Vi tar gärna emot fler.\n\nDet som skiljer S1 från andra byråer är att de känner sina spelare. När Simon säger att en spelare passar vårt program så stämmer det, både sportsligt och akademiskt. Vi har tagit in fyra spelare via S1 de senaste åren och alla har tagit examen.\n\nKommunikationen är snabb, filmerna är bra och betygen är kontrollerade innan vi får dem. Det sparar oss mycket tid."],
            ['Coach Exempel', 'Head Coach · Keiser University', '', 'Profilerna vi får är kompletta och ärliga. Det sparar oss mycket tid i rekryteringen.'],
            ['Coach Prov', 'Assistant Coach · Bakersfield College', 'golf_card', 'Kommunikationen med S1 är snabb och tydlig, och spelarna kommer väl förberedda.'],
            ['Coach Test', 'Head Coach · Wake Forest University', 'tennis_card', 'S1 förstår både idrotten och det akademiska. Det märks på spelarna de skickar.'],
        ];
        foreach ($coaches as $i => [$name, $role, $image, $text]) {
            $n = $i + 3;
            update_post_meta($page, 's1_coach_review_' . $n . '_text', $text);
            update_post_meta($page, 's1_coach_review_' . $n . '_name', $name);
            update_post_meta($page, 's1_coach_review_' . $n . '_role', $role);
            if ($image) update_post_meta($page, 's1_coach_review_' . $n . '_image', $img[$image]);
        }
    }
    if ($slug === 'college-recruiting') {
        update_post_meta($page, 's1_review_1_text', 'Choosing Simon and S1 was the best decision we could have made for the college journey. From day one Simon was there with clear answers, great commitment and an incredible touch, not least when he organised our visit to the US down to the smallest detail. The contract with the University of Tulsa is now signed, and I warmly recommend S1 to every athlete who wants to make their college dream come true!');
        update_post_meta($page, 's1_review_1_name', 'Test Name');
        update_post_meta($page, 's1_review_1_role', 'Golf · University of Tulsa');
        update_post_meta($page, 's1_review_1_image', $img['golf1']);
        update_post_meta($page, 's1_review_2_text', "A second test review without a photo.

It has two paragraphs.");
        update_post_meta($page, 's1_review_2_name', 'Second Tester');
    }
}

$golf = s1dev_page('Development Golf', 'development-golf', [
    'menu_order' => 1,
    'page_template' => 'template-development.php',
    'meta_input' => [
        's1_dev_sport' => 'golf',
        's1_dev_hero_image' => $img['golf_hero'],
        's1_dev_intro' => 'Träningsläger, tävlingar och college showcases för juniorer som vill ta nästa steg, med S1-coach på plats.',
        's1_dev_heading_bold' => 'Development',
        's1_dev_heading_italic' => 'Golf',
        's1_card_image' => $img['golf_card'],
        's1_card_text' => 'Träningsläger, tävlingar och college showcases med S1-coach.',
        's1_dev_cta_image' => $img['cta'],
    ],
]);
$tennis = s1dev_page('Development Tennis', 'development-tennis', [
    'menu_order' => 2,
    'page_template' => 'template-development.php',
    'meta_input' => [
        's1_dev_sport' => 'tennis',
        's1_dev_hero_image' => $img['tennis_hero'],
        's1_dev_intro' => 'Vi reser med våra juniorer till utvalda ITF-turneringar och arrangerar egna läger, med S1-coach på plats hela vägen.',
        's1_dev_heading_bold' => 'Development',
        's1_dev_heading_italic' => 'Tennis',
        's1_card_image' => $img['tennis_card'],
        's1_card_text' => 'ITF-turneringar, läger och tävlingsresor med S1-coach.',
        's1_dev_cta_image' => $img['cta'],
    ],
]);

$events = [
    ['tennis', 'ITF Malmö', 'ITF Junior · U18', '20270309', '20270315', 'Malmö, Sverige', '450 kr/dag + coachkostnader', 'U18', '15 februari',
        'Turnering på hemmaplan med S1-coach på plats under hela veckan.',
        "Vi hjälper till med anmälan, planering och matchförberedelser.\n\nCoachen följer spelarna genom kval och huvudturnering.",
        "Coach på plats under hela turneringen\nHjälp med anmälan och planering\nMatchförberedelser och analys efter match", ''],
    ['tennis', 'ITF Athens', 'ITF Junior · U18', '20270405', '20270411', 'Aten, Grekland', '550 kr/dag + coachkostnader', 'U18', '1 mars',
        'Tävlingsresa där gruppen reser och bor tillsammans under turneringen.', 'Vi reser tillsammans och bor nära anläggningen.',
        "Coach på plats under hela resan\nHjälp med resa och boende", ''],
    ['tennis', 'S1 Tennis Camp', 'Träningsläger · U14–U18', '20270621', '20270625', 'Båstad', '', 'U14–U18', '',
        'Intensiva träningsdagar med fokus på teknik, matchspel och fysträning.', '', '', ''],
    ['tennis', 'ITF Helsingborg', 'ITF Junior · U18', '20261005', '20261011', 'Helsingborg, Sverige', '', 'U18', '',
        'Vecka med kval och huvudturnering.', 'Testbeskrivning av en genomförd turnering.', '', 'Två spelare gick vidare från kvalet och en nådde kvartsfinal.'],
    ['golf', 'S1 Golf Camp', 'Träningsläger · U16–U21', '20270510', '20270514', 'Halmstad', '6 500 kr', 'U16–U21', '15 april',
        'Träningsdagar med fokus på närspel, banstrategi och mental träning.', 'Testbeskrivning av lägret.',
        "Träning på range, närspel och bana\nBanstrategi och mental träning", ''],
    ['golf', 'College Showcase Stockholm', 'College Showcase · U18–U21', '20270612', '', 'Stockholm', '', 'U18–U21', '20 maj',
        'Visa upp ditt spel för collegetränare.', '', '', ''],
    ['golf', 'Vårläger Falsterbo', 'Träningsläger', '20260420', '20260424', 'Falsterbo', '', 'U16–U21', '',
        'Fem dagar med fokus på säsongsstarten.', '', '', 'Bra start på säsongen för hela gruppen.'],
];
foreach ($events as [$sport, $title, $series, $start_date, $end_date, $place, $fee, $age, $deadline, $summary, $about, $includes, $result]) {
    wp_insert_post([
        'post_type' => 's1_event',
        'post_status' => 'publish',
        'post_title' => $title,
        'meta_input' => [
            's1_event_gallery' => implode(',', array_filter($galleries[$title] ?? [])),
            's1_event_gallery_title' => $title === 'ITF Malmö' ? 'Om arenan' : '',
            's1_event_sport' => $sport, 's1_event_series' => $series,
            's1_event_start' => $start_date, 's1_event_end' => $end_date,
            's1_event_place' => $place, 's1_event_fee' => $fee,
            's1_event_age' => $age, 's1_event_deadline' => $deadline,
            's1_event_summary' => $summary, 's1_event_about' => $about,
            's1_event_includes' => $includes, 's1_event_result' => $result,
        ],
    ]);
}
// Athletes for the Våra idrottare filter (sport + year to the USA / signed with a school).
foreach ([
    ['Elton Test', 'golf', 'College Recruit 2027', 'golf1'], ['Theo Test', 'golf', 'Bakersfield College', 'golf_card'],
    ['Lisa Test', 'tennis', 'College Recruit 2028', 'tennis1'], ['Linea Test', 'tennis', 'University of Georgia', 'tennis_hero'],
    ['Love Test', 'tennis', 'College Recruit 2027', 'tennis2'], ['Isa Test', 'friidrott', 'College Recruit 2028', 'tennis3'],
    ['Oscar Test', 'fotboll', 'Keiser University', 'golf_hero'], ['Annie Test', 'ovrigt', 'Wake Forest University', 'tennis_card'],
] as $i => [$name, $sport, $school, $image]) {
    $country = ['se', 'br', 'se', 'jp', 'is', 'gb-sct', 'gb', ''][$i];
    $athlete = wp_insert_post(['post_type' => 'atleter', 'post_status' => 'publish', 'post_title' => $name,
        'meta_input' => ['namn' => $name, 'sport' => $sport, 'skola' => $school, 's1_display_order' => $i + 1, 's1_country' => $country]]);
    if ($img[$image] ?? 0) set_post_thumbnail($athlete, $img[$image]);
}
// Articles ("Senaste nytt") with categories, and the page Artiklar that lists them.
s1dev_page('Artiklar', 'artiklar');
$cats = [];
foreach (['Fotboll', 'College', 'Tennis'] as $cat_name) {
    $term = term_exists($cat_name, 'category') ?: wp_insert_term($cat_name, 'category');
    $cats[$cat_name] = is_array($term) ? (int) $term['term_id'] : 0;
}
foreach ([
    ['Allt om NCAA, NAIA & NJCAA', 'Fotboll', 'Vad är egentligen skillnaden på de olika nivåerna? Vi går igenom divisionerna och vad de betyder för dig.', 'golf_hero', 3],
    ['Ny regel inom NCAA Tennis', 'Tennis', 'Häromveckan introducerade NCAA nya spelregler som påverkar både dubbel och singel.', 'tennis1', 2],
    ['Har jag rätt till CSN?', 'College', 'Har du rätt till CSN? Svaret är JA! Genom att ansöka till rätt skola kan du få studiemedel.', 'arena1', 1],
    ['Så går en collegerekrytering till', 'College', 'Från första kontakten till signerat stipendium: stegen i en rekrytering.', 'arena2', 0],
] as [$title, $cat_name, $excerpt, $image, $days_ago]) {
    $body = "<!-- wp:paragraph -->\n<p>" . $excerpt . "</p>\n<!-- /wp:paragraph -->\n\n<!-- wp:heading -->\n<h2>Det här behöver du veta</h2>\n<!-- /wp:heading -->\n\n<!-- wp:paragraph -->\n<p>Testtext med en <a href=\"/college-rekrytering/\">länk till Collegerekrytering</a> och <strong>fet text</strong>.</p>\n<!-- /wp:paragraph -->\n\n<!-- wp:heading {\"level\":3} -->\n<h3>En underrubrik</h3>\n<!-- /wp:heading -->\n\n<!-- wp:list -->\n<ul><li>Punkt ett</li><li>Punkt två</li></ul>\n<!-- /wp:list -->";
    $article = wp_insert_post(['post_type' => 'post', 'post_status' => 'publish', 'post_title' => $title, 'post_excerpt' => $excerpt,
        'post_content' => $body, 'post_category' => [$cats[$cat_name]], 'post_date' => gmdate('Y-m-d H:i:s', time() - $days_ago * DAY_IN_SECONDS)]);
    if ($img[$image] ?? 0) set_post_thumbnail($article, $img[$image]);
}
// The shared FAQ ("Vanliga frågor") above the footer.
update_option('s1_faq_sv', ['heading_b' => 'Vanliga', 'heading_i' => 'frågor', 'hide' => [], 'items' => [
    ['q' => 'Vad kostar det att bli rekryterad?', 'a' => "Det beror på vilket paket du väljer.\n\nBoka ett möte så går vi igenom det: https://s1sports.se/boka-mote/"],
    ['q' => 'När ska jag börja processen?', 'a' => 'Gärna två år innan du vill åka.'],
    ['q' => 'Kan jag få CSN?', 'a' => 'Ja, på de flesta skolor.'],
]]);
flush_rewrite_rules();
