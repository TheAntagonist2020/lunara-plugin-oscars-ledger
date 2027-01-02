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

$tmdb = array('find' => array(), 'credits' => array(), 'images' => array(), 'silent' => array(), 'breaks' => '');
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
    if (preg_match('~^https://api\.themoviedb\.org/3/(\w+/\d+)/images\?include_image_language=en&api_key=secret$~', $url, $asked)) {
        return array('code' => 200, 'body' => json_encode(array('id' => 1) + ($tmdb['images'][$asked[1]] ?? array())));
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
    if (isset($GLOBALS['widths'][$url])) { // The start of a PNG says how large it is.
        file_put_contents($file = tempnam(sys_get_temp_dir(), 'aat'), "\x89PNG\r\n\x1a\n" . pack('N', 13) . 'IHDR' . pack('N2', $GLOBALS['widths'][$url], 1000) . "\x08\x02\0\0\0");
        return $file;
    }
    return in_array($url, $GLOBALS['gone'], true) ? new WP_Error('http_404', 'Not Found') : '/tmp/picture';
}
function media_handle_sideload($file, $post, $title) {
    global $wpdb;
    if (is_file($file['tmp_name'] ?? '')) {
        unlink($file['tmp_name']); // WordPress moves it to the library.
    }
    $id = 501 + (int) $wpdb->get_var('SELECT COUNT(*) FROM wp_posts');
    $wpdb->insert('wp_posts', array('ID' => $id, 'post_type' => 'attachment', 'post_status' => 'inherit', 'post_mime_type' => 'image/jpeg', 'post_title' => $title, 'post_date' => '2026-12-26 00:00:00'));
    update_post_meta($id, '_wp_attached_file', '2026/12/' . $file['name']);
    // As in WordPress: the smaller files, unless a filter says that none are necessary.
    $small = in_array('__return_empty_array', $GLOBALS['hooks']['intermediate_image_sizes_advanced'] ?? array(), true) ? array() : array('medium' => array('file' => 'small.jpg', 'width' => 200, 'height' => 300));
    wp_update_attachment_metadata($id, array('width' => 780, 'height' => 1170, 'file' => '2026/12/' . $file['name'], 'sizes' => $small));
    return $id;
}
function wp_get_attachment_metadata($id, $raw = false) { return $GLOBALS['metadata'][$id] ?? false; }
function wp_update_attachment_metadata($id, $data) {
    $GLOBALS['metadata'][$id] = $data;
    delete_post_meta($id, '_wp_attachment_metadata');
    update_post_meta($id, '_wp_attachment_metadata', serialize($data));
    return true;
}
function get_post_mime_type($id) { return 'image/jpeg'; }
function get_post_thumbnail_id($id) { return $GLOBALS['thumbnails'][$id] ?? 0; }
function delete_post_thumbnail($id) { delete_post_meta($id, '_thumbnail_id'); }
function set_post_thumbnail($id, $picture) {
    delete_post_thumbnail($id);
    update_post_meta($id, '_thumbnail_id', $picture);
}
function delete_post_meta($id, $key) { $GLOBALS['wpdb']->query("DELETE FROM wp_postmeta WHERE post_id = $id AND meta_key = '$key'"); }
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

$lists = get_option('aat_explorer_snapshot_revision');
/** Whether the import made the stored pages old. */
function pages_are_old() {
    update_option('aat_page_store_changed', '0');
    AAT_Page_Store::flush();
    return get_option('aat_page_store_changed') !== '0';
}
next_run();
same($GLOBALS['asked'], array('nm0000001', 'nm0000006', 'tt0000002', 'nm0000002'), 'The most Oscars come first, and the run ends when TMDB does not answer');
same($GLOBALS['downloads'], array('https://image.tmdb.org/t/p/w780/anna.jpg', 'https://image.tmdb.org/t/p/w780/dalton.jpg', 'https://image.tmdb.org/t/p/w780/brave.jpg'), 'The pictures of TMDB');
same(pages_are_old(), true, 'The stored pages are drawn again');
same(get_option('aat_explorer_snapshot_revision'), $lists, 'One picture does not retire the stored lists');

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
same(pages_are_old(), true, 'At the end the stored pages are drawn again');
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

/* ---- A larger picture in place of a soft one ------------------------------------- */

/** A picture of this width, for the film or the person that the name of the file says. */
$small = function ($file, $width, $source = '') use ($plugin, $wpdb) {
    $picture = media_handle_sideload(array('name' => $file), 0, 'An older picture');
    wp_update_attachment_metadata($picture, array('width' => $width) + $GLOBALS['metadata'][$picture]);
    $id = strtok($file, '-');
    if ($id[0] === 't') {
        $plugin->set_poster_attachment_id($id, $picture, 'older');
    } elseif ($source !== '') {
        update_post_meta($picture, '_aat_person_imdb_id', $id);
        update_post_meta($picture, '_aat_person_portrait_source', $source);
        update_post_meta($picture, '_aat_tmdb_profile_path', '/same.jpg');
    }
    AAT_Ledger_Media::forget($id);
    return $picture;
};
$offer = function ($id, $kind, $number, $main, $pictures) use (&$tmdb) { // The main picture of TMDB, and all of them with their widths.
    $of = $kind === 'person' ? 'profile' : 'poster';
    $tmdb['find'][$id] = array($kind . '_results' => array(array('id' => $number, 'name' => 'The Person', $of . '_path' => $main)));
    $tmdb['images']["$kind/$number"] = array($of . 's' => array_map(function ($path, $width) { return array('file_path' => $path, 'width' => $width); }, array_keys($pictures), $pictures));
};
foreach (array('tt0000011' => 'Main', 'tt0000012' => 'Next', 'tt0000013' => 'Little', 'tt0000014' => 'Named', 'tt0000015' => 'Small', 'tt0000016' => 'Reviewed', 'tt0035493' => 'In a Box', 'tt0040813' => 'In Another Box') as $id => $film) {
    $row($film, $id, 'The Person', 'nm0000011');
}
foreach (array('nm0000012', 'nm0000013', 'nm0000014') as $id) {
    $row('Main', 'tt0000011', 'The Person', $id);
}
$build->invoke($plugin);

$had = array(
    'tt0000011' => $small('tt0000011-poster.jpg', 200),
    'tt0000012' => $small('tt0000012-poster.jpg', 300),
    'tt0000013' => $small('tt0000013-poster.jpg', 444),
    'tt0000014' => $small('tt0000014-poster.jpg', 200),
    'tt0000015' => $small('tt0000015-poster.jpg', 200),
    'tt0000016' => $small('tt0000016-poster.jpg', 200),
    'tt0035493' => $small('tt0035493-poster.jpg', 206),
    'tt0040813' => $small('tt0040813-poster.jpg', 215),
    'nm0000011' => $small('nm0000011-profile.jpg', 421, 'tmdb-person-profile'),
    'nm0000012' => $small('nm0000012-manual-profile.jpg', 300, 'manual-batch-upload'),
    'nm0000013' => $small('nm0000013-profile.jpg', 133),
    'nm0000014' => $small('nm0000014-profile.jpg', 500),
);
$offer('tt0000011', 'movie', 11, '/main.jpg', array('/first.jpg' => 1000, '/main.jpg' => 2000));
$offer('tt0000012', 'movie', 12, '/little.jpg', array('/little.jpg' => 500, '/wide.jpg' => 1000)); // The main one is little.
$offer('tt0000013', 'movie', 13, '/hardly.jpg', array('/hardly.jpg' => 600));                      // Not much larger than ours.
$offer('nm0000011', 'person', 21, '/same.jpg', array('/other.jpg' => 1000, '/same.jpg' => 1200));  // The same photo that we have, larger.
$offer('nm0000013', 'person', 23, '/tiny.jpg', array('/tiny.jpg' => 320));
$GLOBALS['widths'] = array();
$tmdb['find']['tt0035493'] = array('movie_results' => array(array('id' => 35, 'poster_path' => null, 'backdrop_path' => '/band.jpg')));
foreach (array('tt0000014' => 780, 'tt0000015' => 300, 'tt0035493' => 780, 'tt0040813' => 780) as $id => $width) {
    $omdb[$id] = "https://m.media-amazon.com/images/M/$id._V1_SX300.jpg";
    $GLOBALS['widths']["https://m.media-amazon.com/images/M/$id._V1_SX780.jpg"] = $width;
}
$GLOBALS['thumbnails'][9016] = 503;
set_transient('aat_review_ids_tt0000016_1', array(9016));

$film_page = function ($id, $film, $picture) use ($wpdb) {
    $wpdb->insert('wp_posts', array('ID' => $id, 'post_type' => 'movie', 'post_status' => 'publish', 'post_title' => $film));
    update_post_meta($id, '_lunara_entity_id', $film);
    set_post_thumbnail($id, $picture);
};
$film_page(911, 'tt0000011', $had['tt0000011']);
$film_page(912, 'tt0000012', $results['tt0000002']); // An editor chose another picture, and it is large.
$film_page(913, 'tt0000013', $had['tt0000013']);
$own = media_handle_sideload(array('name' => 'own.jpg'), 0, 'The picture of this page');
wp_update_attachment_metadata($own, array('width' => 400) + $GLOBALS['metadata'][$own]);
$film_page(914, 'tt0000015', $own); // Soft, but the one of the ledger is smaller.

update_option(AAT_Picture_Import::STATE, array('round' => 2, 'done' => 1));
next_run();
sort($GLOBALS['asked']);
same($GLOBALS['asked'], array('nm0000007', 'nm0000011', 'nm0000013', 'nm0196536', 'tt0000011', 'tt0000012', 'tt0000013', 'tt0000014', 'tt0000015', 'tt0035493', 'tt0040813'), 'It asks for each soft picture that a page shows. A portrait that an editor supplied stays');
same($GLOBALS['downloads'], array(
    'https://image.tmdb.org/t/p/w780/main.jpg',
    'https://image.tmdb.org/t/p/w780/wide.jpg',
    'https://m.media-amazon.com/images/M/tt0000014._V1_SX780.jpg', 'https://m.media-amazon.com/images/M/tt0000014._V1_SX780.jpg', // One time to see its width.
    'https://m.media-amazon.com/images/M/tt0000015._V1_SX780.jpg',
    'https://image.tmdb.org/t/p/w780/band.jpg', // OMDb has only the wrong picture of this film.
    'https://image.tmdb.org/t/p/w780/same.jpg',
), 'The main picture of TMDB comes when it is large, else the next one that is, else the one that OMDb names');
$now = array_map(function ($id) { return AAT_Ledger_Media::for_id($id)['attachment'] ?? 0; }, array_combine(array_keys($had), array_keys($had)));
same(array_keys(array_diff_assoc($now, $had)), array('tt0000011', 'tt0000012', 'tt0000014', 'tt0000016', 'tt0035493', 'tt0040813', 'nm0000011'), 'Each of them shows at once, and a picture without a larger one stays');
same($now['tt0000016'], 503, 'The picture of a review stays first');
same($now['tt0040813'], 0, 'A wrong picture goes, also when nothing comes in its place');
same(array_intersect_key(get_option(AAT_Picture_Import::RESULTS), $had), array('tt0000011' => $now['tt0000011'], 'tt0000012' => $now['tt0000012'], 'tt0000013' => 'none larger', 'tt0000014' => $now['tt0000014'], 'tt0000015' => 'none larger', 'tt0000016' => 'has one', 'tt0035493' => $now['tt0035493'], 'tt0040813' => 'none', 'nm0000011' => $now['nm0000011'], 'nm0000013' => 'none larger'), 'The report says what came');
same(array_map(function ($id) { return (int) get_post_meta($id, '_thumbnail_id', true); }, array(911, 912, 913, 914)), array($now['tt0000011'], $results['tt0000002'], $had['tt0000013'], $own), 'The page of a film gets the larger poster too. It keeps a large one of its own, and a soft one when nothing is larger');
same(next_run(), false, 'Nothing is planned after it');

/* ---- A poster that somebody chose ----------------------------------------------- */

$chosen = AAT_Picture_Import::by_eye();
$posters = array_filter($chosen);
same(array_values(preg_grep('~^/\w+\.(jpg|png)$~', $posters, PREG_GREP_INVERT)), array(), 'Each row of the list is the path of a poster at TMDB, or empty');
same(array_values(preg_grep('/^tt\d{7,9}$/', array_keys($chosen), PREG_GREP_INVERT)), array(), 'Each row begins with an IMDb ID');
same(array_keys(array_filter(array_count_values($posters), function ($films) { return $films > 1; })), array(), 'No poster stands for 2 films');
list($wrong, $framed, $twice) = array_keys($posters);
$made_up = array_search('', $chosen, true);
$earlier = media_handle_sideload(array('name' => "$twice-poster.jpg"), 0, 'The picture of an earlier import');
$before = array();
foreach (array($wrong, $framed, $twice, $made_up) as $number => $id) {
    // The third one stands second in the row of a nomination for 2 films, as Garbo's Romance does. Such a film has no entity.
    $id === $twice ? $row('The First|Chosen 2', "tt0000001|$id", 'The Person', 'nm0000011') : $row('Chosen ' . $number, $id, 'The Person', 'nm0000011');
    $before[$id] = $small("$id-a-film-poster.jpg", 780);
    $film_page(921 + $number, $id, array($framed => 77, $twice => $earlier)[$id] ?? $before[$id]);
}
// 2 people have the photo of somebody else. For the second one an editor added the right photo.
list($stranger, $corrected) = array_keys(AAT_Ledger_Media::NOT_THEM);
foreach (AAT_Ledger_Media::NOT_THEM as $id => $picture) {
    $row('Has One', 'tt0000001', 'The Person', $id);
    $wpdb->insert('wp_posts', array('ID' => $picture, 'post_type' => 'attachment', 'post_status' => 'inherit', 'post_mime_type' => 'image/jpeg', 'post_title' => 'The Person portrait', 'post_date' => '2026-12-26 19:00:00'));
    foreach (array('_wp_attached_file' => "2026/12/$id-profile.jpg", '_aat_person_imdb_id' => $id, '_aat_person_portrait_source' => 'tmdb-person-profile') as $key => $value) {
        update_post_meta($picture, $key, $value);
    }
    set_transient('aat_person_profile_attachment_v2_' . $id, array('attachment_id' => $picture));
    $offer($id, 'person', $picture, "/$id.jpg", array("/$id.jpg" => 780)); // TMDB would send the same photo again.
}
$right = $small("$corrected-manual-profile.jpg", 780, 'manual-batch-upload');
$build->invoke($plugin);
update_option(AAT_Picture_Import::RESULTS, array($wrong => 'none larger', $made_up => $before[$made_up]) + get_option(AAT_Picture_Import::RESULTS));
update_option(AAT_Picture_Import::STATE, array('round' => AAT_Picture_Import::ROUND - 1, 'done' => 1));
next_run();
same($GLOBALS['downloads'], array_map(function ($id) use ($posters) { return AAT_Picture_Import::PICTURES . $posters[$id]; }, array($wrong, $framed, $twice)), 'A chosen poster comes, also where a large one is in its place and an earlier round had an answer');
same(array_intersect($GLOBALS['asked'], array_keys($before)), array(), 'Nobody asks TMDB which poster it has for them');
$came = array_map(function ($id) { return AAT_Ledger_Media::for_id($id)['attachment'] ?? 0; }, array_combine(array_keys($before), array_keys($before)));
same(array($came[$wrong] > $before[$made_up], $came[$framed] > $before[$made_up], $came[$twice] > $before[$made_up], $came[$made_up]), array(true, true, true, 0), 'It shows at once, and a poster that somebody made up goes');
same(array_map(function ($id) { return (int) get_post_meta($id, '_thumbnail_id', true); }, array(921, 922, 923, 924)), array($came[$wrong], 77, $came[$twice], 0), 'The film page changes with it, also when it shows an earlier import, but not a picture that an editor chose there');
same(array_intersect_key(get_option(AAT_Picture_Import::RESULTS), $before), array($wrong => $came[$wrong], $framed => $came[$framed], $made_up => 'none', $twice => $came[$twice]), 'The report says what came for them');
same(next_run(), false, 'Nothing is planned after it');

/* ---- The photo of somebody else ----------------------------------------------- */

$profile = new ReflectionMethod($plugin, 'resolve_profile_attachment_for_person');
$profile->setAccessible(true);
same(array($profile->invoke($plugin, $stranger)['attachment_id'], AAT_Ledger_Media::for_id($stranger)), array(0, array()), 'The photo of somebody else does not count, and the page forgets it at once');
same(AAT_Ledger_Media::shown($stranger)['film'], 'tt0000001', 'So a film of the person stands there');
same(array($profile->invoke($plugin, $corrected)['attachment_id'], AAT_Ledger_Media::for_id($corrected)['attachment']), array($right, $right), 'The right photo of an editor counts');

/* ---- The nominations of a new year ---------------------------------------------- */

$row('The Last Winner', 'tt0000021', 'Anna One', 'nm0000001', 1); // Best Picture of the year before is known.
$wpdb->query("UPDATE wp_academy_awards SET category = 'BEST PICTURE', canonical_category = 'BEST PICTURE', class = 'Title' WHERE film_id = 'tt0000021'");
$tmdb['find']['tt0000021'] = array('movie_results' => array(array('poster_path' => '/last.jpg')));
$build->invoke($plugin);
next_run();
same($GLOBALS['asked'], array('tt0000021'), 'A new row starts the import again, and it asks only for the new film');
same(next_run(), false, 'Without an open night nothing is planned after it');
same(AAT_Picture_Import::before_the_night(), array('picture' => array(), 'frame' => array()), 'And an editor has nothing to do');

$nominee = function ($film, $film_id, $name, $id) use ($wpdb) {
    $wpdb->insert('wp_academy_awards', array('ceremony' => 99, 'year' => '2026', 'class' => 'Title', 'canonical_category' => 'BEST PICTURE', 'category' => 'BEST PICTURE', 'film' => $film, 'film_id' => $film_id, 'name' => $name, 'nominees' => $name, 'nominee_ids' => $id, 'winner' => 0));
};
$nominee('The New Film', 'tt0000031', 'Nora New', 'nm0000031');
$nominee('The Short', 'tt0000032', 'Otto Open', 'nm0000032');
$nominee('Chosen by Eye', key(array_slice($posters, 5, 1)), 'Anna One', 'nm0000001');
$tmdb['find'] += $face('nm0000031', 'Nora New', '/nora.jpg') + array('tt0000031' => array('movie_results' => array(array('poster_path' => '/new.jpg'))));
$pictures = $refreshed;
$build->invoke($plugin);
same(get_option(AAT_Picture_Import::STATE)['quiet'], true, 'The nominees are in the ledger');
next_run();
same(array_values(array_diff($GLOBALS['asked'], array('tt0000031', 'tt0000032', 'nm0000031', 'nm0000032'))), array(), 'It asks for the nominees, and for nobody who has an answer');
same($GLOBALS['downloads'], array(AAT_Picture_Import::PICTURES . current(array_slice($posters, 5, 1)), 'https://image.tmdb.org/t/p/w780/nora.jpg', 'https://image.tmdb.org/t/p/w780/new.jpg'), 'Each one gets the poster or the portrait, and a chosen poster comes first');
same($refreshed, $pictures + 1, 'The pages read the pictures again');
same(AAT_Picture_Import::before_the_night(), array('picture' => array('tt0000032' => 'The Short', 'nm0000032' => 'Otto Open'), 'frame' => array('tt0000031' => 'The New Film', 'tt0000032' => 'The Short')), 'The route says who has no picture, and which film waits for a frame that somebody chose');

/** The next day, as the clock of the import sees it. */
$a_day_later = function () { update_option(AAT_Picture_Import::STATE, array('next' => time() - 1) + get_option(AAT_Picture_Import::STATE)); };
same(next_run(), false, 'On that day it does not ask again');
$a_day_later();
next_run();
sort($GLOBALS['asked']);
same($GLOBALS['asked'], array('nm0000032', 'tt0000032'), 'On the next day it asks for the 2 nominees without a picture, and not for the older people without one');
same($refreshed, $pictures + 1, 'Nothing came, so no page is drawn again');
$tmdb['find'] = $face('nm0000032', 'Otto Open', '/otto.jpg') + $tmdb['find']; // TMDB has the photo now.
$a_day_later();
next_run();
same(array($GLOBALS['downloads'], $refreshed), array(array('https://image.tmdb.org/t/p/w780/otto.jpg'), $pictures + 2), 'A photo that TMDB gets later comes, too');
same(array_keys(AAT_Picture_Import::before_the_night()['picture']), array('tt0000032'), 'One nominee is left');
$wpdb->query("UPDATE wp_academy_awards SET winner = 1 WHERE film_id = 'tt0000031'"); // The night.
$build->invoke($plugin);
next_run();
same(array($GLOBALS['asked'], next_run()), array(array(), false), 'After the night nobody asks any more');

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
