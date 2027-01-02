<?php
/**
 * The picture of a film and of a person (includes/class-aat-ledger-media.php): the same answer when a
 * page asks for one of them and when it reads many at one time, and many need no more questions than few.
 * The complete plugin works here over a small media library.
 *
 * Run: php tests/ledger-media-runtime.php
 */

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
function get_post_meta($id, $key = '', $single = false) {
    global $wpdb;
    return (string) $wpdb->get_var($wpdb->prepare('SELECT meta_value FROM wp_postmeta WHERE post_id = %d AND meta_key = %s', $id, $key));
}
function get_posts($args) {
    global $wpdb;
    return $wpdb->get_col($wpdb->prepare("SELECT p.ID FROM wp_posts p INNER JOIN wp_postmeta m ON m.post_id = p.ID WHERE p.post_type = %s AND p.post_status = 'publish' AND m.meta_key = %s AND m.meta_value = %s", $args['post_type'], $args['meta_query'][0]['key'], $args['meta_query'][0]['value']));
}
function get_post_thumbnail_id($id) { return (int) get_post_meta($id, '_thumbnail_id'); }

require dirname(__DIR__) . '/academy-awards-table.php';
$plugin = Academy_Awards_Table::get_instance();
(new ReflectionMethod($plugin, 'rebuild_reporting_tables'))->invoke($plugin);

/** One post with its meta values. */
$post = function ($id, $type, $meta, $title = '') use ($wpdb) {
    $wpdb->insert('wp_posts', array('ID' => $id, 'post_type' => $type, 'post_status' => $type === 'attachment' ? 'inherit' : 'publish', 'post_mime_type' => $type === 'attachment' ? 'image/jpeg' : '', 'post_title' => $title, 'post_date' => '2026-01-01'));
    foreach ($meta as $key => $value) {
        $wpdb->insert('wp_postmeta', array('post_id' => $id, 'meta_key' => $key, 'meta_value' => (string) $value));
    }
};
$wanted = array();
for ($i = 1; $i <= 40; $i++) {
    $film = sprintf('tt%07d', $i);
    $person = sprintf('nm%07d', $i);
    if ($i % 4) {
        $plugin->set_poster_attachment_id($film, 100 + $i, 'test');
        $post(200 + $i, 'attachment', $i % 2 ? array('_aat_person_imdb_id' => $person, '_aat_person_portrait_source' => 'manual-batch-upload') : array('_wp_attached_file' => "2026/01/$person-profile.jpg"));
    }
    $wanted[$film] = $i % 4 ? array('attachment' => 100 + $i, 'url' => '', 'kind' => 'poster') : array();
    $wanted[$person] = $i % 4 ? array('attachment' => 200 + $i, 'url' => '', 'kind' => 'portrait') : array();
}
// The poster of a review comes first. A review without a poster changes nothing.
$post(301, 'review', array('_lunara_imdb_title_id' => 'tt0000001', '_thumbnail_id' => 901));
$post(302, 'review', array('_lunara_imdb_title_id' => 'tt0000002'));
$post(304, 'review', array('_lunara_imdb_title_id' => 'tt0000004', '_thumbnail_id' => 904));
$wanted['tt0000001']['attachment'] = 901;
$wanted['tt0000004'] = array('attachment' => 904, 'url' => '', 'kind' => 'poster');
// The image of a review can be a wide frame of the film. Then the poster comes before it, and a film without a poster keeps the frame.
$GLOBALS['metadata'] = array(901 => array('width' => 780, 'height' => 1170)) + array_fill_keys(array(903, 908), array('width' => 1920, 'height' => 1080));
$post(303, 'review', array('_lunara_imdb_title_id' => 'tt0000003', '_thumbnail_id' => 903));
$post(308, 'review', array('_lunara_imdb_title_id' => 'tt0000008', '_thumbnail_id' => 908));
$wanted['tt0000008'] = array('attachment' => 908, 'url' => '', 'kind' => 'poster');

/** The answers for these names in a new request, and the number of questions to the database. */
$read = function ($ids, $together, $cache = array()) use ($wpdb) {
    $GLOBALS['object_cache'] = $cache;
    $GLOBALS['transients'] = array();
    foreach (array('AAT_Ledger_Media' => array('memo' => array(), 'portraits' => null), 'Academy_Awards_Table' => array('poster_ids' => array())) as $class => $values) {
        foreach ($values as $name => $value) {
            (new ReflectionProperty($class, $name))->setValue($class === 'AAT_Ledger_Media' ? null : Academy_Awards_Table::get_instance(), $value);
        }
    }
    $before = $wpdb->queries;
    if ($together) {
        AAT_Ledger_Media::prime($ids);
    }
    $answers = array_combine($ids, array_map(array('AAT_Ledger_Media', 'for_id'), $ids));
    return array($answers, $wpdb->queries - $before);
};
$names = array_keys($wanted);
list($alone) = $read($names, false);
same($alone, $wanted, 'Each film has its own poster, each person the own portrait, or nothing');
list($together) = $read($names, true);
same($together, $wanted, 'The same pictures when a page reads all of them at one time');
same($read(array_merge($names, array('TT0000003', 'co0000001', 'tt1', '')), true)[0]['TT0000003'], $wanted['tt0000003'], 'Capital letters and wrong names change nothing');

// Films and people that have a picture and no review.
$pictured = array_values(array_filter($names, function ($id) { return (int) substr($id, 2) > 4 && (int) substr($id, 2) % 4; }));
$few = array_merge(array_slice($pictured, 0, 4));
same($read($few, true)[1], $read($pictured, true)[1], 'Many films and people need no more questions than few');
same($read($pictured, true)[1] < 5, true, 'And these are only a few questions');
$primed = array();
$read($pictured, true);
sort($primed[0]);
$attachments = array_column(array_intersect_key($wanted, array_flip($pictured)), 'attachment');
sort($attachments);
same($primed, array($attachments), 'WordPress reads all these pictures in one step');

// The next page takes the answers from the cache.
$read($pictured, true);
same($read($pictured, true, $GLOBALS['object_cache'])[1], 0, 'A kept answer needs no question');

// A picture that is new in the same request counts at once.
$read($names, true);
$plugin->set_poster_attachment_id('tt0000005', 777, 'test');
same(AAT_Ledger_Media::for_id('tt0000005')['attachment'], 777, 'A new poster shows at once');

// When the database does not answer, nothing wrong is kept.
$read(array(), false);
$wpdb->last_error = 'Lost connection';
same($plugin->prime_posters(array('tt0000006')), array(), 'Without an answer there is no poster');
$wpdb->last_error = '';
same($plugin->get_poster_attachment_id_for_title('tt0000006'), 106, 'And the next question finds it');

// While a release copies its files, the main file can be there before a new class file. All other pages still work.
$root = dirname(__DIR__) . '/';
$half = sys_get_temp_dir() . '/aat-half-release-' . getmypid() . '/';
mkdir($half . 'includes', 0700, true);
copy($root . 'academy-awards-table.php', $half . 'academy-awards-table.php');
symlink($root . 'data', $half . 'data');
foreach (array_diff(glob($root . 'includes/*.php'), array($root . 'includes/class-aat-entity-page.php')) as $file) {
    symlink($file, $half . 'includes/' . basename($file));
}
$code = 'require ' . var_export(__DIR__ . '/fixtures/ledger-plugin.php', true) . '; require ' . var_export($half . 'academy-awards-table.php', true) . '; echo json_encode(array_map("class_exists", array("Academy_Awards_Table", "AAT_Entity_Page")));';
exec(escapeshellarg(PHP_BINARY) . ' -r ' . escapeshellarg($code) . ' 2>&1', $answer);
array_map('unlink', array_merge(glob($half . 'includes/*.php'), array($half . 'data', $half . 'academy-awards-table.php')));
rmdir($half . 'includes');
rmdir($half);
same($answer, array('[true,false]'), 'The plugin starts without the new file');

echo "Pictures of films and people: $checks checks passed.\n";
