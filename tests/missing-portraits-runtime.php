<?php
/**
 * The 14 people of the director and actor races who had no portrait get one, one time
 * (includes/class-aat-missing-portraits.php). The complete plugin works here over a
 * ledger of 14 rows, an empty media library and a stand-in for TMDB.
 */

$root = dirname(__DIR__);
require __DIR__ . '/fixtures/ledger-plugin.php';

$checks = 0;
function same($actual, $wanted, $message) {
    global $checks;
    $checks++;
    if ($actual !== $wanted) {
        fwrite(STDERR, "FAIL: $message\n  wanted " . json_encode($wanted) . "\n  got    " . json_encode($actual) . "\n");
        exit(1);
    }
}

/* ---- TMDB, and the media library ---------------------------------------- */

$tmdb = array('people' => array(), 'silent' => array(), 'breaks' => '');
/** TMDB answers to the IMDb ID. A search by name is an error here, because it can find another person. */
function wp_remote_get($url, $args = array()) {
    global $tmdb;
    if (!preg_match('~^https://api\.themoviedb\.org/3/find/(nm\d+)\?api_key=secret&external_source=imdb_id$~', $url, $asked)) {
        throw new Exception('An address that nobody expects: ' . $url);
    }
    if (($tmdb['silent'][$asked[1]] ?? 0) > 0) {
        $tmdb['silent'][$asked[1]]--;
        return new WP_Error('http_request_failed');
    }
    return array('body' => json_encode(array('movie_results' => array(), 'person_results' => array_slice(array($tmdb['people'][$asked[1]] ?? null), 0, isset($tmdb['people'][$asked[1]]) ? 1 : 0))));
}
function wp_remote_retrieve_body($response) { return $response['body']; }
function download_url($url, $seconds = 300) {
    if ($GLOBALS['tmdb']['breaks'] !== '' && strpos($url, $GLOBALS['tmdb']['breaks']) !== false) {
        throw new Exception('The server ended this run.');
    }
    $GLOBALS['downloads'][] = $url;
    return '/tmp/picture';
}
function media_handle_sideload($file, $post, $title) {
    global $wpdb;
    $id = 501 + (int) $wpdb->get_var('SELECT COUNT(*) FROM wp_posts');
    $wpdb->insert('wp_posts', array('ID' => $id, 'post_type' => 'attachment', 'post_mime_type' => 'image/jpeg', 'post_title' => $title, 'post_date' => '2026-12-26 00:00:00'));
    update_post_meta($id, '_wp_attached_file', '2026/12/' . $file['name']);
    return $id;
}
function wp_update_post($post) { $GLOBALS['wpdb']->query("UPDATE wp_posts SET post_title = '" . str_replace("'", "''", $post['post_title']) . "' WHERE ID = " . $post['ID']); }
function update_post_meta($id, $key, $value) { $GLOBALS['wpdb']->insert('wp_postmeta', array('post_id' => $id, 'meta_key' => $key, 'meta_value' => $value)); }
function get_post_meta($id, $key = '', $single = false) { return (string) $GLOBALS['wpdb']->get_var("SELECT meta_value FROM wp_postmeta WHERE post_id = $id AND meta_key = '$key'"); }
function sanitize_file_name($name) { return $name; }
function wp_get_attachment_image_src($id, $size = '') { return array(wp_get_attachment_image_url($id, $size), 200, 300, true); }

/* ---- The ledger ----------------------------------------------------------- */

require $root . '/academy-awards-table.php';
$plugin = Academy_Awards_Table::get_instance();
$people = AAT_Missing_Portraits::PEOPLE;
same(count(array_unique($people)), 14, 'The people');
foreach ($people as $n => $id) {
    $wpdb->insert('wp_academy_awards', array('ceremony' => 97, 'year' => '2024', 'class' => 'Acting', 'canonical_category' => 'ACTRESS IN A LEADING ROLE', 'category' => 'ACTRESS IN A LEADING ROLE', 'film' => 'Anora', 'film_id' => 'tt28607951', 'name' => "Person $n", 'nominees' => "Person $n", 'nominee_ids' => $id, 'winner' => 0));
    $tmdb['people'][$id] = array('id' => 9000 + $n, 'name' => "Person $n", 'profile_path' => "/face-$n.jpg");
}
$build = new ReflectionMethod($plugin, 'rebuild_reporting_tables');
$build->setAccessible(true);
$build->invoke($plugin);
update_option('aat_tmdb_api_key', 'secret');

/** One visit to the site plans the work, then the event runs. Answers with the number of pictures that it took. */
function next_run() {
    AAT_Missing_Portraits::plan();
    if (!wp_next_scheduled(AAT_Missing_Portraits::HOOK)) {
        return false;
    }
    unset($GLOBALS['planned'][AAT_Missing_Portraits::HOOK]);
    $GLOBALS['downloads'] = array();
    try {
        do_action(AAT_Missing_Portraits::HOOK);
    } catch (Exception $error) {
        return $error->getMessage();
    }
    return count($GLOBALS['downloads']);
}

/* ---- What can go wrong ------------------------------------------------------ */

$tmdb['silent'][$people[1]] = 1;                       // No answer the first time.
$tmdb['breaks'] = 'face-3.';                           // This picture ends the run each time.
unset($tmdb['people'][$people[6]]);                    // TMDB does not know this person.
$tmdb['people'][$people[7]]['profile_path'] = null;    // It has no picture of this one.
media_handle_sideload(array('name' => 'by-hand.jpg'), 0, 'By hand');
update_post_meta(501, '_aat_person_imdb_id', $people[8]); // An editor was faster.
update_post_meta(501, '_aat_person_portrait_source', 'manual-batch-upload');

$pages = AAT_Page_Store::generation();
same(next_run(), 'The server ended this run.', 'The first run breaks at the fourth person');
same($GLOBALS['downloads'], array('https://image.tmdb.org/t/p/h632/face-0.jpg', 'https://image.tmdb.org/t/p/h632/face-2.jpg'), 'The people before it have their portrait');
same(AAT_Page_Store::generation() !== $pages, true, 'The stored pages are built again');

$runs = 1;
while (($took = next_run()) !== false) {
    same(is_string($took) || $took <= 5, true, 'A run takes 5 pictures at most');
    same(++$runs < 12, true, 'The work comes to an end');
}
same(wp_next_scheduled(AAT_Missing_Portraits::HOOK), false, 'Nothing is planned after it');

/* ---- What the pages show ------------------------------------------------------ */

$faces = array();
foreach ($people as $n => $id) {
    $attachment = (int) $wpdb->get_var("SELECT MAX(post_id) FROM wp_postmeta WHERE meta_key = '_aat_person_imdb_id' AND meta_value = '$id'");
    $faces[$n] = $attachment ? array(get_post_meta($attachment, '_wp_attached_file'), get_post_meta($attachment, '_aat_tmdb_profile_path'), get_post_meta($attachment, '_wp_attachment_image_alt')) : null;
}
$wanted = array();
foreach ($people as $n => $id) {
    $wanted[$n] = array("2026/12/$id-profile.jpg", "/face-$n.jpg", "Person $n portrait");
}
$wanted[3] = $wanted[6] = $wanted[7] = null;
$wanted[8] = array('2026/12/by-hand.jpg', '', '');
same($faces, $wanted, 'Each person has the picture that TMDB shows for their own ID, and the picture of the editor stays');
same((int) $wpdb->get_var('SELECT COUNT(*) FROM wp_posts'), 11, 'Nobody has 2 pictures');

echo "Missing portraits: $checks checks passed.\n";
