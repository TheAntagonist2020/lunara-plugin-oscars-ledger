<?php
/**
 * An Oscars page in a message has its own picture, name and address (includes/class-aat-share.php).
 * The complete plugin works here over a small ledger and a small media library.
 */

$root = dirname(__DIR__);
require __DIR__ . '/fixtures/ledger-plugin.php';

$checks = 0;
function same($actual, $wanted, $message) {
    global $checks;
    $checks++;
    if ($actual !== $wanted) {
        fwrite(STDERR, "FAIL: $message\n  wanted " . json_encode($wanted, JSON_UNESCAPED_SLASHES) . "\n  got    " . json_encode($actual, JSON_UNESCAPED_SLASHES) . "\n");
        exit(1);
    }
}
function wp_get_attachment_url($id) { return 'https://example.test/media/' . $id . '.jpg'; }
function get_post_meta($id, $key = '', $single = false) { return ''; }
function is_user_logged_in() { return false; }
function selected($one, $other, $print = true) { return ''; }
function checked($one, $other = true, $print = true) { return ''; }
function wp_get_upload_dir() { return array('baseurl' => 'https://example.test/media', 'basedir' => '/media'); }
$cdn = 'https://cdn.test/media/';

require $root . '/academy-awards-table.php';
$plugin = Academy_Awards_Table::get_instance();
$row = function ($ceremony, $category, $film, $film_id, $name, $id, $won = 0) use ($wpdb) {
    $wpdb->insert('wp_academy_awards', array('ceremony' => $ceremony, 'year' => (string) (1927 + $ceremony), 'class' => 'Production', 'canonical_category' => $category, 'category' => $category, 'film' => $film, 'film_id' => $film_id, 'name' => $name, 'nominees' => $name, 'nominee_ids' => $id, 'winner' => $won));
};
$row(96, 'BEST PICTURE', 'Last Year', 'tt0000001', 'Anna One', 'nm0000001', 1);
$row(97, 'CINEMATOGRAPHY', 'The Light', 'tt0000002', 'Ben Two', 'nm0000002', 1);
$row(97, 'BEST PICTURE', 'The Winner', 'tt0000003', 'A Studio', 'co0000001', 1);
$row(98, 'BEST PICTURE', 'Only Nominated', 'tt0000004', 'Anna One', 'nm0000001');
$row(98, 'SCIENTIFIC AND TECHNICAL AWARD', '', '', 'Cara Three', 'nm0000003', 1);
$row(96, 'SHORT FILM', 'The Short', 'tt0000005', 'Cara Three', 'nm0000003', 1);
$row(96, 'SHORT FILM', 'The Short', 'tt0000005', 'Anna One', 'nm0000001');
$row(96, 'SHORT FILM', 'The Other Short', 'tt0000006', 'Cara Three', 'nm0000003');
$row(95, 'SOUND', 'The Winner', 'tt0000003', 'Dan Four', 'nm0000004', 1);
$row(96, 'SOUND', 'The Light', 'tt0000002', 'Dan Four', 'nm0000004');
$build = new ReflectionMethod($plugin, 'rebuild_reporting_tables');
$build->setAccessible(true);
$build->invoke($plugin);
foreach (array(1, 2, 3, 4) as $film) {
    $plugin->set_poster_attachment_id('tt000000' . $film, 100 + $film, 'test');
}
$wpdb->insert('wp_posts', array('ID' => 201, 'post_type' => 'attachment', 'post_status' => 'inherit', 'post_mime_type' => 'image/jpeg', 'post_title' => 'Anna One', 'post_date' => '2026-01-01'));
$wpdb->insert('wp_postmeta', array('post_id' => 201, 'meta_key' => '_wp_attached_file', 'meta_value' => '2026/01/nm0000001-profile.jpg'));

/** What Jetpack hands over on every page of the ledger, and what the plugin makes of it. */
function shared($vars, $get = array()) {
    $GLOBALS['query_vars'] = $vars;
    $_GET = $get;
    foreach (array('state', 'page') as $kept) {
        $property = new ReflectionProperty('AAT_Explorer', $kept);
        $property->setAccessible(true);
        $property->setValue(null, null);
    }
    $tags = array('og:title' => 'Lunara Film', 'og:url' => 'https://example.test/', 'og:image' => 'logo.png', 'og:image:secure_url' => 'logo.png');
    foreach ($GLOBALS['hooks']['jetpack_open_graph_tags'] as $filter) {
        $tags = call_user_func($filter, $tags);
    }
    same(isset($tags['og:image:secure_url']), $tags['og:image'] === 'logo.png', 'The logo leaves both places');
    same($tags['twitter:image'] ?? 'logo.png', $tags['og:image'], 'Both kinds of tags name one picture');
    return array($tags['og:title'], $tags['og:url'], $tags['og:image'], $tags['og:image:alt'] ?? '');
}
$site = 'https://example.test/oscars/';

same(shared(array('aat_entity' => 'title', 'aat_entity_id' => 'tt0000002')), array('The Light at the Oscars', $site . 'title/tt0000002/', 'logo.png', ''), 'Without an image CDN the logo stays');
if (!function_exists('jetpack_photon_url')) { // From here on the site has one.
    function jetpack_photon_url($url, $args = array()) { return str_replace('example.test', 'cdn.test', $url) . '?' . urldecode(http_build_query($args)); }
}
$whole = '.jpg?lb=1200,630';

/* ---- A film, a person, a company ---------------------------------------------- */

same(shared(array('aat_entity' => 'title', 'aat_entity_id' => 'tt0000002')), array('The Light at the Oscars', $site . 'title/tt0000002/', $cdn . '102' . $whole, 'Poster of The Light'), 'A film has its poster');
same(shared(array('aat_entity' => 'name', 'aat_entity_id' => 'nm0000001')), array('Anna One at the Oscars', $site . 'name/nm0000001/', $cdn . '201' . $whole, 'Anna One'), 'A person has the portrait');
same(shared(array('aat_entity' => 'name', 'aat_entity_id' => 'nm0000002')), array('Ben Two at the Oscars', $site . 'name/nm0000002/', $cdn . '102' . $whole, 'Poster of The Light'), 'A person without a portrait has the poster of a film, and the words say so');
same(shared(array('aat_entity' => 'name', 'aat_entity_id' => 'nm0000003')), array('Cara Three at the Oscars', $site . 'name/nm0000003/', 'logo.png', ''), 'Without a film there is no picture');
same(shared(array('aat_entity' => 'company', 'aat_entity_id' => 'co0000001')), array('A Studio at the Oscars', $site . 'company/co0000001/', $cdn . '103' . $whole, 'Poster of The Winner'), 'A company has the poster of its film');

same(shared(array('aat_entity' => 'title', 'aat_entity_id' => 'tt0000005')), array('The Short at the Oscars', $site . 'title/tt0000005/', $cdn . '201' . $whole, 'Anna One'), 'A film without a poster has the portrait of a nominee, and the words say who that is');
same(shared(array('aat_entity' => 'title', 'aat_entity_id' => 'tt0000006')), array('The Other Short at the Oscars', $site . 'title/tt0000006/', 'logo.png', ''), 'Nobody nominated for this one has a portrait');
same(AAT_Ledger_Media::nominee('tt0000001'), array(), 'A film with a poster needs nobody');

/* ---- A ceremony, a category, the lists ------------------------------------------ */

same(array_slice(shared(array('aat_hub' => 'ceremony', 'aat_hub_id' => '97')), 1), array($site . 'ceremony/97/', $cdn . '103' . $whole, 'Poster of The Winner'), 'A ceremony has its Best Picture, not another winner');
same(array_slice(shared(array('aat_hub' => 'ceremony', 'aat_hub_id' => '98')), 2), array($cdn . '104' . $whole, 'Poster of Only Nominated'), 'Before the night a nominee stands there');
same(shared(array('aat_hub' => 'category', 'aat_hub_id' => 'cinematography')), array('CINEMATOGRAPHY at the Oscars', $site . 'category/cinematography/', $cdn . '102' . $whole, 'Poster of The Light'), 'A category has its newest winner');
$latest = array($cdn . '103' . $whole, 'Poster of The Winner'); // Not the nominee of the next ceremony.
same(shared(array('aat_hub' => 'category', 'aat_hub_id' => 'scientific-and-technical-award')), array_merge(array('SCIENTIFIC AND TECHNICAL AWARD at the Oscars', $site . 'category/scientific-and-technical-award/'), $latest), 'A category without films has the last Best Picture');
same(shared(array('aat_hub' => 'ceremonies')), array_merge(array('Oscar Ceremonies', $site . 'ceremonies/'), $latest), 'A list of ceremonies');
same(shared(array(AAT_Explorer::QUERY_VAR => 1), array('by' => 'film')), array_merge(array(AAT_Explorer::document_title(''), $site . 'explore/?by=film'), $latest), 'A list of the Explorer keeps its own address');
same(array_slice(shared(array(AAT_Ledger_Live::QUERY_VAR => 'wall')), 2), $latest, 'The Wall');

/* ---- A film with a wide still ----------------------------------------------------- */

update_option(AAT_Film_Stills::STILLS, array('tt0000001' => '/last-year.jpg 1920 1080', 'tt0000002' => '/light.jpg 3840 2160'));
$light = array('https://image.tmdb.org/t/p/w1280/light.jpg?resize=1200,630', 'Still from The Light');
same(array_slice(shared(array('aat_entity' => 'title', 'aat_entity_id' => 'tt0000002')), 2), $light, 'The still fills the picture of its film');
same(array_slice(shared(array('aat_entity' => 'name', 'aat_entity_id' => 'nm0000002')), 2), $light, 'A person without a portrait has the still of that film');
same(array_slice(shared(array('aat_entity' => 'name', 'aat_entity_id' => 'nm0000004')), 2), $light, 'It is the still from the top of their page, also when it is of another film than the poster beside their name');
same(array_slice(shared(array('aat_entity' => 'name', 'aat_entity_id' => 'nm0000001')), 2), array($cdn . '201' . $whole, 'Anna One'), 'A portrait comes before the still of a film');
same(array_slice(shared(array('aat_hub' => 'ceremony', 'aat_hub_id' => '97')), 2), $latest, 'A film without a still keeps its poster');

/* ---- A film with chosen scenes, and one of which there are only photos -------------- */

$scenes = require $root . '/data/film-scenes.php';
$frames = (require $root . '/data/film-frames.php') + preg_grep('/^$| photo$/', require $root . '/data/film-stills.php', PREG_GREP_INVERT); // Most films have their frame in the second list.
$frame = function ($film) use ($frames) { return strtok($frames[$film] ?? '', ' '); };
$chosen = array_filter($scenes, function ($of) use ($frame) { return isset($of['best-picture'], $of['cinematography']); });
$chosen = key(array_filter($chosen, function ($of, $film) use ($frame) { return count(array_unique(array(strtok($of['best-picture'], ' '), strtok($of['cinematography'], ' '), $frame($film), ''))) === 4; }, ARRAY_FILTER_USE_BOTH));
$bare = key(array_filter(preg_grep('/ photo$/', require $root . '/data/film-stills.php'), function ($still, $film) use ($frames) { return ($frames[$film] ?? '') === ''; }, ARRAY_FILTER_USE_BOTH));
$row(99, 'BEST PICTURE', 'The Chosen', $chosen, 'A Studio', 'co0000001', 1);
$row(99, 'CINEMATOGRAPHY', 'The Chosen', $chosen, 'Ben Two', 'nm0000002', 1);
$row(100, 'BEST PICTURE', 'The Bare', $bare, 'A Studio', 'co0000001', 1);
$build->invoke($plugin);
$plugin->set_poster_attachment_id($bare, 105, 'test');
$still_of = function ($path) { return array('https://image.tmdb.org/t/p/w1280' . $path . '?resize=1200,630', 'Still from The Chosen'); };
same(array_slice(shared(array('aat_hub' => 'category', 'aat_hub_id' => 'cinematography')), 2), $still_of(strtok($scenes[$chosen]['cinematography'], ' ')), 'A race has the scene that its page opens with');
same(array_slice(shared(array('aat_hub' => 'ceremony', 'aat_hub_id' => '99')), 2), $still_of(strtok($scenes[$chosen]['best-picture'], ' ')), 'A ceremony has the scene of its Best Picture');
same(array_slice(shared(array('aat_entity' => 'title', 'aat_entity_id' => $chosen)), 2), $still_of($frame($chosen)), 'A film has the frame that stands for all of it');
$poster = array($cdn . '105' . $whole, 'Poster of The Bare');
same(array_slice(shared(array('aat_entity' => 'title', 'aat_entity_id' => $bare)), 2), $poster, 'A photo from the set is no scene, so the whole poster stands there');
same(array_slice(shared(array('aat_hub' => 'ceremony', 'aat_hub_id' => '100')), 2), $poster, 'On the page of its ceremony, too');

/* ---- The rest of the site ------------------------------------------------------- */

same(shared(array()), array('Lunara Film', 'https://example.test/', 'logo.png', ''), 'Another page of the site keeps what it has');
same(AAT_Share::tags(null), null, 'No tags stay no tags');

echo "share-runtime: $checks checks passed\n";
