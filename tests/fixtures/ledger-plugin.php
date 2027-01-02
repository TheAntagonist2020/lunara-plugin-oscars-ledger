<?php
/**
 * Test helper (not a test): the complete plugin over an in-memory SQLite, with the
 * tables of WordPress, an empty media library and an empty ledger. The test loads
 * academy-awards-table.php after it.
 */

$scratch = sys_get_temp_dir() . '/aat-ledger-plugin-' . getmypid() . '/';
mkdir($scratch . 'wp-admin/includes', 0700, true);
foreach (array('upgrade', 'file', 'media', 'image') as $name) {
    file_put_contents($scratch . 'wp-admin/includes/' . $name . '.php', '<?php');
}
register_shutdown_function(function () use ($scratch) {
    array_map('unlink', glob($scratch . 'wp-admin/includes/*.php'));
    rmdir($scratch . 'wp-admin/includes');
    rmdir($scratch . 'wp-admin');
    rmdir($scratch);
});
define('ABSPATH', $scratch);
define('ARRAY_A', 'ARRAY_A');
define('MINUTE_IN_SECONDS', 60);
define('HOUR_IN_SECONDS', 3600);
define('DAY_IN_SECONDS', 86400);

require __DIR__ . '/ledger-wordpress.php';
function plugin_dir_path($file) { return dirname($file) . '/'; }
if (!function_exists('wp_get_attachment_metadata')) { // A test can have its own.
    function wp_get_attachment_metadata($id) { return $GLOBALS['metadata'][$id] ?? false; }
}
function plugin_dir_url($file) { return 'https://example.test/plugin/'; }
function plugin_basename($file) { return basename(dirname($file)) . '/' . basename($file); }
function register_activation_hook($file, $callback) {}
function register_deactivation_hook($file, $callback) {}
function add_shortcode($tag, $callback) {}
function wp_next_scheduled($hook) { return $GLOBALS['planned'][$hook] ?? false; }
function wp_schedule_event($time, $recurrence, $hook) { return true; }
function wp_schedule_single_event($time, $hook) { $GLOBALS['planned'][$hook] = $time; return true; }
function wp_parse_args($args, $defaults = array()) { return array_merge($defaults, $args); }
function delete_option($key) { unset($GLOBALS['options'][$key]); return true; }
function current_time($type) { return '2026-01-01 00:00:00'; }
function __($text, $domain = '') { return $text; }
function _n($one, $many, $count, $domain = '') { return $count === 1 ? $one : $many; }
function wp_check_invalid_utf8($text, $strip = false) { return $text; }
function sanitize_textarea_field($text) { return trim(strip_tags((string) $text)); }
if (!function_exists('get_posts')) { // No reviews, unless the test has some.
    function get_posts($args) { return array(); }
}
function get_post_type_archive_link($type) { return false; }
if (!function_exists('wp_parse_url')) {
    function wp_parse_url($url, $component = -1) { return parse_url((string) $url, $component); }
}
function wp_send_json($data) { $GLOBALS['sent'] = $data; }

/** What dbDelta does with a new table: the columns and the keys that the plugin asks for. */
function dbDelta($sql) {
    preg_match('/CREATE TABLE (\S+) \((.*)\)/s', $sql, $table);
    $columns = $keys = array();
    foreach (array_filter(array_map('trim', explode("\n", $table[2]))) as $line) {
        if (preg_match('/^(PRIMARY|UNIQUE)? ?KEY *\w* *\((.*)\),?$/', $line, $key)) {
            $keys[] = array($key[1] !== '' ? 'UNIQUE' : '', preg_replace('/\(\d+\)/', '', $key[2]));
            continue;
        }
        list($name, $type) = explode(' ', rtrim($line, ','), 2);
        $default = preg_match("/DEFAULT ('[^']*'|\d+|CURRENT_TIMESTAMP)/", $type, $value) ? ' DEFAULT ' . $value[1] : '';
        $columns[] = $name . (strpos($type, 'AUTO_INCREMENT') !== false ? ' INTEGER PRIMARY KEY AUTOINCREMENT' : (strpos($type, 'int(') !== false ? ' INTEGER' : ' TEXT') . $default);
    }
    $GLOBALS['wpdb']->exec('CREATE TABLE IF NOT EXISTS ' . $table[1] . ' (' . implode(', ', $columns) . ')');
    foreach ($keys as $at => $key) {
        $GLOBALS['wpdb']->exec('CREATE ' . $key[0] . ' INDEX IF NOT EXISTS ' . $table[1] . '_' . $at . ' ON ' . $table[1] . ' (' . $key[1] . ')');
    }
}

$pdo = new PDO('sqlite::memory:');
$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
$pdo->sqliteCreateFunction('CONCAT', function (...$parts) { return implode('', $parts); });
$pdo->sqliteCreateFunction('REGEXP', function ($pattern, $text) { return preg_match('~' . str_replace('~', '\~', $pattern) . '~', (string) $text); });
$pdo->sqliteCreateFunction('FIND_IN_SET', function ($item, $list) { return (int) array_search((string) $item, array_merge(array(null), explode(',', (string) $list)), true); });
$wpdb = $GLOBALS['wpdb'] = new AAT_SQLite_WPDB($pdo);
foreach (array('posts', 'postmeta', 'terms', 'term_taxonomy', 'term_relationships') as $name) {
    $wpdb->$name = 'wp_' . $name; // An empty media library.
}
$pdo->exec('CREATE TABLE wp_options (option_id INTEGER PRIMARY KEY, option_name TEXT, option_value TEXT, autoload TEXT);
    CREATE TABLE wp_academy_awards (id INTEGER PRIMARY KEY, ceremony INTEGER, year TEXT, class TEXT, canonical_category TEXT, category TEXT, film TEXT, film_id TEXT, name TEXT, nominees TEXT, nominee_ids TEXT, winner INTEGER, detail TEXT, note TEXT, citation TEXT);
    CREATE TABLE wp_aat_posters (imdb_id TEXT PRIMARY KEY, attachment_id INTEGER, source TEXT, updated_at TEXT);
    CREATE TABLE wp_posts (ID INTEGER PRIMARY KEY, post_type TEXT, post_status TEXT, post_title TEXT, post_name TEXT, post_mime_type TEXT, post_date TEXT); CREATE TABLE wp_postmeta (post_id INTEGER, meta_key TEXT, meta_value TEXT);
    CREATE TABLE wp_terms (term_id INTEGER, name TEXT); CREATE TABLE wp_term_taxonomy (term_id INTEGER, term_taxonomy_id INTEGER, taxonomy TEXT); CREATE TABLE wp_term_relationships (object_id INTEGER, term_taxonomy_id INTEGER)');
