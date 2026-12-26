<?php
/**
 * Every person and film without a picture gets the real one, one time
 * (includes/class-aat-picture-import.php). The complete plugin works here over a small
 * ledger, a small media library and a stand-in for TMDB and OMDb.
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

/* ---- TMDB and OMDb, and the media library ---------------------------------- */

$tmdb = array('find' => array(), 'credits' => array(), 'silent' => array(), 'breaks' => '');
$omdb = array();
/** Both answer to an ID. A search by name is an error here, because it can find another person. */
function wp_remote_get($url, $args = array()) {
    global $tmdb, $omdb;
    if (preg_match('~^https://api\.themoviedb\.org/3/find/((?:nm|tt)\d+)\?external_source=imdb_id&language=en-US&api_key=secret$~', $url, $asked)) {
        $GLOBALS['asked'][] = $asked[1];
        if (($tmdb['silent'][$asked[1]] ?? 0) > 0) {
            $tmdb['silent'][$asked[1]]--;
            return array('code' => 429, 'body' => '{"status_code":25}');
        }
        return array('code' => 200, 'body' => json_encode(($tmdb['find'][$asked[1]] ?? array()) + array('movie_results' => array(), 'person_results' => array(), 'tv_results' => array(), 'tv_episode_results' => array())));
    }
    if (preg_match('~^https://api\.themoviedb\.org/3/person/(\d+)/combined_credits\?language=en-US&api_key=secret$~', $url, $asked)) {
        return array('code' => 200, 'body' => json_encode($tmdb['credits'][$asked[1]] ?? array('cast' => array(), 'crew' => array())));
    }
    if (preg_match('~^https://www\.omdbapi\.com/\?apikey=other&i=(tt\d+)&r=json&plot=short$~', $url, $asked)) {
        return array('code' => 200, 'body' => json_encode(isset($omdb[$asked[1]]) ? array('Response' => 'True', 'Title' => 'A film', 'Poster' => $omdb[$asked[1]]) : array('Response' => 'False', 'Error' => 'Not found')));
    }
    throw new Exception('An address that nobody expects: ' . $url);
}
function wp_remote_retrieve_body($response) { return $response['body']; }
function wp_remote_retrieve_response_code($response) { return $response['code']; }
function download_url($url, $seconds = 300) {
    if ($GLOBALS['tmdb']['breaks'] !== '' && strpos($url, $GLOBALS['tmdb']['breaks']) !== false) {
        throw new Exception('The server ended this run.');
    }
    $GLOBALS['downloads'][] = $url;
    return in_array($url, $GLOBALS['gone'], true) ? new WP_Error('http_404', 'Not Found') : '/tmp/picture';
}
function media_handle_sideload($file, $post, $title) {
    global $wpdb;
    $id = 501 + (int) $wpdb->get_var('SELECT COUNT(*) FROM wp_posts');
    $wpdb->insert('wp_posts', array('ID' => $id, 'post_type' => 'attachment', 'post_status' => 'inherit', 'post_mime_type' => 'image/jpeg', 'post_title' => $title, 'post_date' => '2026-12-26 00:00:00'));
    update_post_meta($id, '_wp_attached_file', '2026/12/' . $file['name']);
    // As in WordPress: the smaller files, unless a filter says that none are necessary.
    $small = in_array('__return_empty_array', $GLOBALS['hooks']['intermediate_image_sizes_advanced'] ?? array(), true) ? array() : array('medium' => array('file' => 'small.jpg', 'width' => 200, 'height' => 300));
    wp_update_attachment_metadata($id, array('file' => '2026/12/' . $file['name'], 'width' => 780, 'height' => 1170, 'sizes' => $small));
    return $id;
}
function wp_get_attachment_metadata($id, $raw = false) { return $GLOBALS['metadata'][$id] ?? false; }
function wp_update_attachment_metadata($id, $data) { $GLOBALS['metadata'][$id] = $data; return true; }
function get_post_mime_type($id) { return 'image/jpeg'; }
function wp_update_post($post) { $GLOBALS['wpdb']->query("UPDATE wp_posts SET post_title = '" . str_replace("'", "''", $post['post_title']) . "' WHERE ID = " . $post['ID']); }
function update_post_meta($id, $key, $value) {
    $GLOBALS['wpdb']->insert('wp_postmeta', array('post_id' => $id, 'meta_key' => $key, 'meta_value' => $value));
    do_action('added_post_meta', 1, $id, $key, $value);
}
function get_post_meta($id, $key = '', $single = false) { return (string) $GLOBALS['wpdb']->get_var("SELECT meta_value FROM wp_postmeta WHERE post_id = $id AND meta_key = '$key'"); }
function get_post($id) { return is_object($id) ? $id : (object) $GLOBALS['wpdb']->get_row("SELECT * FROM wp_posts WHERE ID = $id"); }
function get_post_type($id) { return get_post($id)->post_type; }
function post_type_exists($type) { return false; } // The builder of the film pages has its own test.
function sanitize_file_name($name) { return str_replace(' ', '-', $name); }
function wp_get_attachment_image_src($id, $size = '') { return array(wp_get_attachment_image_url($id, $size), 200, 300, true); }
function wp_get_upload_dir() { return array('baseurl' => 'https://example.test/media', 'basedir' => '/media'); }
function jetpack_photon_url($url, $args = array()) { return $url . '?' . http_build_query($args); }

/* ---- The ledger ----------------------------------------------------------- */

require $root . '/academy-awards-table.php';
$plugin = Academy_Awards_Table::get_instance();
$row = function ($film, $film_id, $name, $id, $won = 0) use ($wpdb) {
    $wpdb->insert('wp_academy_awards', array('ceremony' => 97, 'year' => '2024', 'class' => 'Production', 'canonical_category' => 'CINEMATOGRAPHY', 'category' => 'CINEMATOGRAPHY', 'film' => $film, 'film_id' => $film_id, 'name' => $name, 'nominees' => $name, 'nominee_ids' => $id, 'winner' => $won));
};
$face = function ($id, $name, $path, $number = 9) { return array($id => array('person_results' => array(array('id' => $number, 'name' => $name, 'profile_path' => $path)))); };

$row('Has One', 'tt0000001', 'Anna One', 'nm0000001', 1);                   // The most Oscars come first.
$tmdb['find'] += $face('nm0000001', 'Anna One', '/anna.jpg');
$row('Has One', 'tt0000001', 'Ben Two', 'nm0000002');                       // No answer the first time.
$tmdb['find'] += $face('nm0000002', 'Benjamin Two', '/ben.jpg');
$tmdb['silent']['nm0000002'] = 1;
$row('Has One', 'tt0000001', 'Cara Three', 'nm0000003');                    // This picture ends the run each time.
$tmdb['find'] += $face('nm0000003', 'Cara Three', '/cara.jpg');
$tmdb['breaks'] = 'cara';
$row('Has One', 'tt0000001', 'Dan Four', 'nm0000004');                      // TMDB does not know this person.
$row('Has One', 'tt0000001', 'Eva Five', 'nm0000005');                      // It has no picture of this one.
$tmdb['find'] += $face('nm0000005', 'Eva Five', null);
$row('The Brave One', 'tt0000002', 'Robert Rich', 'nm0000006', 1);          // Another name, but the same film.
$tmdb['find'] += $face('nm0000006', 'Dalton Trumbo', '/dalton.jpg', 66);
$tmdb['credits'][66] = array('cast' => array(), 'crew' => array(array('title' => 'The Brave One')));
$row('Has One', 'tt0000001', 'John Smith', 'nm0000007');                    // Another name, and no film is the same.
$tmdb['find'] += $face('nm0000007', 'Jane Doe', '/jane.jpg', 77);
$tmdb['credits'][77] = array('cast' => array(array('title' => 'Another Film')), 'crew' => array());
$row('Has One', 'tt0000001', 'Bill Butler', 'nm0124832');                   // Another name, and we know the number of this person.
$tmdb['find'] += $face('nm0124832', 'Wilmer Butler', '/butler.jpg', 2287);
$row('Has One', 'tt0000001', 'Morton Da Costa', 'nm0196536');               // Here TMDB has another number.
$tmdb['find'] += $face('nm0196536', 'Morton DaCosta', '/other.jpg', 5);
$row('Has One', 'tt0000001', 'By Hand', 'nm0000008');                       // An editor was faster.
$row('Has One', 'tt0000001', 'Old File', 'nm0000009');                      // The file says who it is.
$tmdb['find']['tt0000002'] = array('movie_results' => array(array('poster_path' => '/brave.jpg', 'backdrop_path' => '/still.jpg')));
$row('Only OMDb', 'tt0000003', 'By Hand', 'nm0000008');
$tmdb['find']['tt0000003'] = array('movie_results' => array(array('poster_path' => null, 'backdrop_path' => '/other.jpg')));
$omdb['tt0000003'] = 'https://m.media-amazon.com/images/M/poster.jpg';
$row('Only a Still', 'tt0000004', 'By Hand', 'nm0000008');
$tmdb['find']['tt0000004'] = array('tv_episode_results' => array(array('still_path' => '/scene.jpg')));
$row('Nothing', 'tt0000005', 'By Hand', 'nm0000008');
$GLOBALS['gone'] = array();
foreach (array('tt0000006' => 'Named', 'tt0000007' => 'Lost', 'tt0000008' => 'Gone') as $id => $name) { // OMDb names their posters, and its poster service does not have them.
    $row($name, $id, 'By Hand', 'nm0000008');
    $omdb[$id] = "https://m.media-amazon.com/images/M/$name._V1_SX300.jpg";
    $GLOBALS['gone'][] = "https://img.omdbapi.com/?apikey=other&i=$id";
}
$tmdb['find']['tt0000007'] = array('movie_results' => array(array('poster_path' => null, 'backdrop_path' => '/instead.jpg')));
array_push($GLOBALS['gone'], 'https://m.media-amazon.com/images/M/Lost._V1_SX780.jpg', 'https://m.media-amazon.com/images/M/Gone._V1_SX780.jpg');
$row('', '', 'A Studio', 'co0000001');

$build = new ReflectionMethod($plugin, 'rebuild_reporting_tables');
$build->setAccessible(true);
$build->invoke($plugin);
update_option('aat_tmdb_api_key', 'secret');
update_option('aat_omdb_api_key', 'other');

media_handle_sideload(array('name' => 'by-hand.jpg'), 0, 'By hand');
update_post_meta(501, '_aat_person_imdb_id', 'nm0000008');
update_post_meta(501, '_aat_person_portrait_source', 'manual-batch-upload');
media_handle_sideload(array('name' => 'nm0000009-profile.jpg'), 0, 'Old file');
media_handle_sideload(array('name' => 'film.jpg'), 0, 'A film');
$plugin->set_poster_attachment_id('tt0000001', 503, 'by hand');

/* ---- One time, whatever goes wrong ------------------------------------------- */

$refreshed = 0;
add_action('aat_after_data_import', function ($mode) use (&$refreshed) { $refreshed += $mode === 'pictures' ? 1 : 0; });

/** One visit to the site plans the work, then the event runs. */
function next_run() {
    AAT_Picture_Import::plan();
    if (!wp_next_scheduled(AAT_Picture_Import::HOOK)) {
        return false;
    }
    unset($GLOBALS['planned'][AAT_Picture_Import::HOOK]);
    $GLOBALS['downloads'] = $GLOBALS['asked'] = array();
    try {
        do_action(AAT_Picture_Import::HOOK);
    } catch (Exception $error) {
        AAT_Page_Store::$hold = false; // The next run is a new process.
        update_option(AAT_Picture_Import::STATE, array('until' => 0) + get_option(AAT_Picture_Import::STATE));
        return $error->getMessage();
    }
    return true;
}

$pages = AAT_Page_Store::generation();
$lists = get_option('aat_explorer_snapshot_revision');
next_run();
same($GLOBALS['asked'], array('nm0000001', 'nm0000006', 'tt0000002', 'nm0000002'), 'The most Oscars come first, and the run ends when TMDB does not answer');
same($GLOBALS['downloads'], array('https://image.tmdb.org/t/p/w780/anna.jpg', 'https://image.tmdb.org/t/p/w780/dalton.jpg', 'https://image.tmdb.org/t/p/w780/brave.jpg'), 'The pictures of TMDB');
same(AAT_Page_Store::generation() !== $pages, true, 'The stored pages are built again');
same(get_option('aat_explorer_snapshot_revision'), $lists, 'One picture does not retire the stored lists');

$pages = AAT_Page_Store::generation();
same(array(next_run(), next_run(), next_run()), array_fill(0, 3, 'The server ended this run.'), 'One picture ends 3 runs');
next_run();
same($GLOBALS['downloads'], array(
    'https://image.tmdb.org/t/p/w780/butler.jpg',
    'https://img.omdbapi.com/?apikey=other&i=tt0000003',
    'https://image.tmdb.org/t/p/w780/scene.jpg',
    'https://img.omdbapi.com/?apikey=other&i=tt0000006', 'https://m.media-amazon.com/images/M/Named._V1_SX780.jpg',
    'https://img.omdbapi.com/?apikey=other&i=tt0000007', 'https://m.media-amazon.com/images/M/Lost._V1_SX780.jpg', 'https://image.tmdb.org/t/p/w780/instead.jpg',
    'https://img.omdbapi.com/?apikey=other&i=tt0000008', 'https://m.media-amazon.com/images/M/Gone._V1_SX780.jpg',
), 'Then the import goes on without it. For a film without a poster at TMDB it takes the one of the poster service of OMDb, else the one that OMDb names, else a still');
next_run();
next_run();
same($GLOBALS['asked'], array('tt0000008'), 'A film whose poster does not come has 3 tries');
same(AAT_Page_Store::generation() !== $pages, true, 'At the end the stored pages are built again');
same($refreshed, 1, 'At the end everything that keeps a copy reads the pictures again, one time');
same(next_run(), false, 'Nothing is planned after it');

/* ---- What came ---------------------------------------------------------------- */

$results = get_option(AAT_Picture_Import::RESULTS);
ksort($results);
same(array_map(function ($result) { return is_int($result) ? get_post_meta($result, '_wp_attached_file') . ', ' . get_post_meta($result, '_wp_attachment_image_alt') : $result; }, $results), array(
    'nm0000001' => '2026/12/nm0000001-profile.jpg, Anna One portrait',
    'nm0000002' => '2026/12/nm0000002-profile.jpg, Ben Two portrait',
    'nm0000003' => 'broke',
    'nm0000004' => 'none',
    'nm0000005' => 'none',
    'nm0000006' => '2026/12/nm0000006-profile.jpg, Robert Rich portrait',
    'nm0000007' => 'doubt: Jane Doe (77)',
    'nm0124832' => '2026/12/nm0124832-profile.jpg, Bill Butler portrait',
    'nm0196536' => 'doubt: Morton DaCosta (5)',
    'tt0000002' => '2026/12/tt0000002-The-Brave-One-poster.jpg, The Brave One poster',
    'tt0000003' => '2026/12/tt0000003-Only-OMDb-poster.jpg, Only OMDb poster',
    'tt0000004' => '2026/12/tt0000004-Only-a-Still-poster.jpg, Only a Still poster',
    'tt0000005' => 'none',
    'tt0000006' => '2026/12/tt0000006-Named-poster.jpg, Named poster',
    'tt0000007' => '2026/12/tt0000007-Lost-poster.jpg, Lost poster',
    'tt0000008' => 'problem: http_404',
), 'Each person and film has the picture of its own ID, and nobody has a doubtful one');
same((int) $wpdb->get_var("SELECT COUNT(*) FROM wp_posts WHERE post_type = 'attachment'"), 12, 'Nobody has 2 pictures');
same($GLOBALS['metadata'][$results['nm0000001']]['sizes']['medium'], array('file' => 'nm0000001-profile-200x300.jpg', 'width' => 200, 'height' => 300, 'mime-type' => 'image/jpeg', 'virtual' => true), 'The image CDN makes the small sizes, as for the older pictures');

/* ---- The next round ------------------------------------------------------------- */

update_option(AAT_Picture_Import::STATE, array('done' => 1, 'silent' => 0)); // As the first round left it on the live site.
$GLOBALS['gone'] = array();
next_run();
same($GLOBALS['asked'], array('nm0000007', 'nm0196536', 'tt0000008'), 'A new round asks again where there was a doubt or a problem, and only there');
$again = get_option(AAT_Picture_Import::RESULTS);
ksort($again);
same(array_diff_assoc($again, $results), array('tt0000008' => $again['tt0000008']), 'The other answers stay');
same(get_post_meta($again['tt0000008'], '_wp_attached_file'), '2026/12/tt0000008-Gone-poster.jpg', 'What came this time is in its place');
same(next_run(), false, 'Nothing is planned after it');

/* ---- What the pages show ------------------------------------------------------ */

same(AAT_Ledger_Media::for_id('nm0000002')['attachment'], $results['nm0000002'], 'A new portrait shows at once');
same(AAT_Ledger_Media::shown('nm0000007'), array('attachment' => 503, 'url' => '', 'kind' => 'poster', 'film' => 'tt0000001'), 'A person without a portrait shows the poster of their film');
same(AAT_Ledger_Media::shown('co0000001'), array(), 'A studio without a film has no picture');
same(parse_url(AAT_Ledger_Media::url(AAT_Ledger_Media::for_id('nm0000001')), PHP_URL_QUERY), 'resize=200%2C300', 'A small frame gets a small picture');

$page = function ($id, $type, $entity) use ($wpdb) {
    $wpdb->insert('wp_posts', array('ID' => $id, 'post_type' => $type, 'post_status' => 'publish', 'post_title' => $entity));
    update_post_meta($id, '_lunara_entity_id', $entity);
    return AAT_Ledger_Media::thumbnail(0, $id);
};
same(array($page(901, 'person', 'nm0000009'), $page(902, 'person', 'nm0000007'), $page(903, 'movie', 'tt0000002'), $page(904, 'review', 'tt0000002')), array(502, 0, $results['tt0000002'], 0), 'A talent page has the portrait of the library as its image, and a film page its poster');
same(AAT_Ledger_Media::thumbnail(77, 903), 77, 'The image that an editor chose stays');
$GLOBALS['cron'] = true;
same(AAT_Ledger_Media::thumbnail(0, 903), 0, 'The builder of the film pages sees that the page has no image of its own');

echo "Picture import: $checks checks passed.\n";
