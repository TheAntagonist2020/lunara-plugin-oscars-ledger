<?php
/**
 * A small WordPress site for tests/page-store-runtime.php: options, posts, hooks, WP-Cron and locks in one SQLite
 * file, so that several processes share them as on a real site. The test includes it to edit posts and to run the
 * cron job. As the router of PHP's own web server it answers the pages, with the real AAT_Page_Store in front.
 *
 * AAT_SITE_DIR names the folder of the site, AAT_SITE_URL its address.
 */

define('AAT_SITE_DIR', getenv('AAT_SITE_DIR'));
define('ABSPATH', AAT_SITE_DIR . '/');
define('WP_CONTENT_DIR', AAT_SITE_DIR);
define('AAT_VERSION', 'test');
define('HOUR_IN_SECONDS', 3600);
define('ARRAY_A', 'ARRAY_A');

/* ---- Database ---- */

class Site_Database {
    public $prefix = 'wp_';
    public $options = 'wp_options';
    public $errors = array();
    private $quiet = false;
    private $pdo;

    public function __construct() {
        $this->pdo = new PDO('sqlite:' . AAT_SITE_DIR . '/site.sqlite');
        $this->pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $this->pdo->exec('PRAGMA busy_timeout = 5000');
        $this->pdo->exec('CREATE TABLE IF NOT EXISTS wp_options (option_name TEXT PRIMARY KEY, option_value TEXT)');
        $this->pdo->exec('CREATE TABLE IF NOT EXISTS wp_posts (ID INTEGER PRIMARY KEY, post_type TEXT, post_status TEXT, post_name TEXT, post_title TEXT, post_password TEXT)');
        $this->pdo->exec('CREATE TABLE IF NOT EXISTS locks (name TEXT PRIMARY KEY, value INTEGER, until INTEGER)');
        $this->pdo->exec('CREATE TABLE IF NOT EXISTS drawn (path TEXT PRIMARY KEY, times INTEGER)');
    }
    public function suppress_errors($quiet = true) { $before = $this->quiet; $this->quiet = $quiet; return $before; }
    public function get_charset_collate() { return ''; }
    public function prepare($sql, ...$values) {
        $values = count($values) === 1 && is_array($values[0]) ? $values[0] : $values;
        return preg_replace_callback('/%[sd]/', function ($mark) use (&$values) {
            $value = array_shift($values);
            return $mark[0] === '%d' ? (string) (int) $value : $this->pdo->quote((string) $value);
        }, $sql);
    }
    private function ask($sql, $values = array()) {
        // SQLite has no DELETE with a LIMIT.
        $sql = preg_replace('/^DELETE FROM (\S+)(.*) LIMIT (\d+)$/s', 'DELETE FROM $1 WHERE rowid IN (SELECT rowid FROM $1$2 LIMIT $3)', $sql);
        try {
            $answer = $this->pdo->prepare($sql);
            $answer->execute($values);
            return $answer;
        } catch (PDOException $error) {
            if (!$this->quiet) { $this->errors[] = $error->getMessage(); trigger_error($error->getMessage(), E_USER_WARNING); }
            return false;
        }
    }
    public function query($sql) { $answer = $this->ask($sql); return $answer ? $answer->rowCount() : false; }
    public function get_results($sql, $as = null) { $answer = $this->ask($sql); return $answer ? $answer->fetchAll(PDO::FETCH_ASSOC) : null; }
    public function get_row($sql, $as = null) { $rows = $this->get_results($sql); return $rows ? $rows[0] : null; }
    public function get_col($sql) { return strpos($sql, 'canonical_category') !== false ? array('BEST PICTURE', 'DIRECTING') : array_map('reset', (array) $this->get_results($sql)); }
    public function get_var($sql) { $row = $this->get_row($sql); return $row ? reset($row) : null; }
    public function replace($table, $row, $formats = null) {
        $answer = $this->ask('REPLACE INTO ' . $table . ' (' . implode(',', array_keys($row)) . ') VALUES (' . implode(',', array_fill(0, count($row), '?')) . ')', array_values($row));
        return $answer ? $answer->rowCount() : false;
    }
}
$GLOBALS['wpdb'] = new Site_Database();
if (!is_dir(ABSPATH . 'wp-admin/includes')) {
    mkdir(ABSPATH . 'wp-admin/includes', 0777, true);
    file_put_contents(ABSPATH . 'wp-admin/includes/upgrade.php', '<?php function dbDelta($sql) { $GLOBALS["wpdb"]->query("CREATE TABLE IF NOT EXISTS wp_aat_page_store (cache_key TEXT PRIMARY KEY, generation TEXT, path TEXT, html BLOB, bytes INTEGER, stored_at INTEGER)"); }');
    mkdir(AAT_SITE_DIR . '/themes/lunara', 0777, true);
    touch(AAT_SITE_DIR . '/themes/lunara/style.css', time() - 5000);
}

/* ---- Hooks ---- */

function add_action($hook, $callback, $priority = 10, $arguments = 1) { $GLOBALS['hooks'][$hook][$priority][] = array($callback, $arguments); }
function do_action($hook, ...$values) {
    $done = array();
    while ($left = array_diff_key($GLOBALS['hooks'][$hook] ?? array(), $done)) { // A callback can add one of a later priority.
        $priority = min(array_keys($left));
        foreach ($left[$priority] as list($callback, $arguments)) {
            $callback(...array_slice($values, 0, $arguments));
        }
        $done[$priority] = true;
    }
}

/* ---- Options, transients, locks, WP-Cron ---- */

/** As in WordPress, the table has plain text for a number or a text, and the serialized form for all else. */
function in_table($value) { return is_scalar($value) ? (string) $value : serialize($value); }
function get_option($name, $default = false) {
    global $wpdb;
    $value = $wpdb->get_var($wpdb->prepare('SELECT option_value FROM wp_options WHERE option_name = %s', $name));
    return $value === null ? $default : (preg_match('/^a:\d/', $value) ? unserialize($value) : $value);
}
function update_option($name, $value, $autoload = null) {
    global $wpdb;
    $before = get_option($name, null);
    if ($before !== null && in_table($before) === in_table($value)) { return false; }
    $wpdb->replace('wp_options', array('option_name' => $name, 'option_value' => in_table($value)));
    do_action($before === null ? 'added_option' : 'updated_option', $name, $before, $value);
    return true;
}
function delete_option($name) { global $wpdb; $wpdb->query($wpdb->prepare('DELETE FROM wp_options WHERE option_name = %s', $name)); do_action('deleted_option', $name); }
function get_transient($name) { return get_option('_transient_' . $name); }
function set_transient($name, $value, $seconds) { return update_option('_transient_' . $name, $value); }
function wp_cache_add($name, $value, $group = '', $seconds = 0) {
    global $wpdb;
    $wpdb->query($wpdb->prepare('DELETE FROM locks WHERE until <= %d', time()));
    return $wpdb->query($wpdb->prepare('INSERT OR IGNORE INTO locks (name, value, until) VALUES (%s, %d, %d)', $name, $value, time() + $seconds)) === 1;
}
function wp_cache_incr($name, $by = 1, $group = '') { global $wpdb; $wpdb->query($wpdb->prepare('UPDATE locks SET value = value + %d WHERE name = %s', $by, $name)); return $wpdb->get_var($wpdb->prepare('SELECT value FROM locks WHERE name = %s', $name)); }
function wp_cache_delete($name, $group = '') { global $wpdb; $wpdb->query($wpdb->prepare('DELETE FROM locks WHERE name = %s', $name)); }
function wp_next_scheduled($hook) { return get_option('cron', array())[$hook] ?? false; }
function wp_schedule_single_event($time, $hook) { update_option('cron', array($hook => $time) + get_option('cron', array())); }
function wp_schedule_event($time, $rhythm, $hook) { wp_schedule_single_event($time, $hook); }
function wp_clear_scheduled_hook($hook) { update_option('cron', array_diff_key(get_option('cron', array()), array($hook => 1))); }

/* ---- Posts ---- */

class WP_Post {
    public $ID; public $post_type; public $post_status; public $post_name; public $post_title; public $post_password;
    public function __construct($row) { foreach ($row as $field => $value) { $this->$field = $field === 'ID' ? (int) $value : (string) $value; } }
}
function get_post($id) {
    global $wpdb;
    $row = $id instanceof WP_Post ? null : $wpdb->get_row($wpdb->prepare('SELECT * FROM wp_posts WHERE ID = %d', $id));
    return $id instanceof WP_Post ? $id : ($row ? new WP_Post($row) : null);
}
function get_post_type($id) { $post = get_post($id); return $post ? $post->post_type : false; }
function get_posts($query) {
    global $wpdb;
    return array_map(static function ($row) { return new WP_Post($row); }, $wpdb->get_results($wpdb->prepare("SELECT * FROM wp_posts WHERE post_type = %s AND post_status = %s AND post_password = '' ORDER BY ID DESC LIMIT %d", $query['post_type'], $query['post_status'], $query['posts_per_page'])));
}
const SITE_LISTS = array('review' => 'reviews', 'journal' => 'journal', 'movie' => 'film', 'page' => '');
function post_type_exists($type) { return isset(SITE_LISTS[$type]); }
function get_post_type_archive_link($type) { return empty(SITE_LISTS[$type]) ? false : home_url('/' . SITE_LISTS[$type] . '/'); }
function get_permalink($post) {
    $post = get_post($post);
    if (!$post || $post->post_status !== 'publish') { return $post ? home_url('/?p=' . $post->ID) : false; }
    return home_url('/' . ltrim((SITE_LISTS[$post->post_type] ?? $post->post_type) . '/' . $post->post_name . '/', '/'));
}
/** Saves a post as WordPress does, with its hooks. */
function save_post(array $fields) {
    global $wpdb;
    $before = get_post($fields['ID']);
    $wpdb->replace('wp_posts', array_merge(array('post_type' => 'review', 'post_status' => 'publish', 'post_name' => 'post-' . $fields['ID'], 'post_title' => 'Post ' . $fields['ID'], 'post_password' => ''), (array) $before, $fields));
    $after = get_post($fields['ID']);
    do_action('transition_post_status', $after->post_status, $before ? $before->post_status : 'new', $after);
    if ($before) { do_action('post_updated', $after->ID, $after, $before); }
}
function lunara_entity_movie_for_review($id) { return $id === 11 ? 31 : 0; }
$GLOBALS['comments'] = array();
function get_comment($id) { return $GLOBALS['comments'][$id] ?? null; }

/* ---- Addresses and requests ---- */

function home_url($path = '') { return getenv('AAT_SITE_URL') . $path; }
function wp_parse_url($url, $part) { return parse_url($url, $part); }
class WP_Error { public $code; public function __construct($code) { $this->code = $code; } public function get_error_code() { return $this->code; } }
function is_wp_error($thing) { return $thing instanceof WP_Error; }
function wp_remote_retrieve_response_code($response) { return $response['code']; }
function wp_remote_get($url, $arguments) {
    if (isset($GLOBALS['before_request'])) { $GLOBALS['before_request']($url); }
    $handle = curl_init($url);
    curl_setopt_array($handle, array(
        CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT_MS => $arguments['timeout'] * 1000,
        CURLOPT_COOKIE => http_build_query($arguments['cookies'], '', '; '), CURLOPT_USERAGENT => $arguments['user-agent'],
    ));
    curl_exec($handle);
    $code = curl_getinfo($handle, CURLINFO_RESPONSE_CODE);
    return $code || !$arguments['blocking'] ? array('code' => $arguments['blocking'] ? $code : '') : new WP_Error('http_request_failed');
}

/* ---- The ledger ---- */

class Academy_Awards_Table {
    public static function get_instance() { if (get_option('ledger_fails')) { throw new Error('Call to private method'); } return new self(); }
    public function get_ceremonies_index_url() { return home_url('/oscars/ceremonies-page/'); }
    public function get_categories_index_url() { return home_url('/oscars/categories/'); }
    public function get_max_ceremony() { return 3; }
    public function get_ceremony_url($n) { return home_url('/oscars/ceremony/' . $n . '/'); }
    public function get_table_name() { return 'awards'; }
    public function get_category_url($name) { return home_url('/oscars/category/' . strtolower(str_replace(' ', '-', $name)) . '/'); }
}

require dirname(__DIR__, 2) . '/includes/class-aat-page-store.php';

if (PHP_SAPI !== 'cli-server') {
    AAT_Page_Store::init();
    return;
}

/* ------------------------------------------------------------------
 * One request of a visitor
 * ------------------------------------------------------------------ */

function is_admin() { return false; }
function status_header($code) { http_response_code($code); }
function is_user_logged_in() { return (bool) preg_grep('/^wordpress_logged_in/', array_keys($_COOKIE)); }
function is_404() { return $GLOBALS['page']['kind'] === '404'; }
function is_search() { return $GLOBALS['page']['kind'] === 'search'; }
function is_singular() { return $GLOBALS['page']['kind'] === 'single'; }
function get_queried_object() { return $GLOBALS['page']['post'] ?? null; }
if (!getenv('AAT_SITE_WITHOUT_FPM')) {
    function fastcgi_finish_request() { while (ob_get_level()) { ob_end_flush(); } flush(); return true; }
}

define('AAT_BOOT_MS', 1);
AAT_Page_Store::maybe_serve();
AAT_Page_Store::init();
register_shutdown_function('do_action', 'shutdown');
add_action('shutdown', static function () { while (ob_get_level()) { ob_end_flush(); } }, 1);
// A plugin that changes the finished page, as Jetpack Boost does.
add_action('template_redirect', static function () { ob_start(static function ($html) { return str_replace('<!-- scripts -->', '<script defer src="/boost.js"></script>', $html); }); }, -999999);

foreach (array('plugins_loaded', 'after_setup_theme', 'init', 'wp_loaded') as $hook) { do_action($hook); }
$path = strtok($_SERVER['REQUEST_URI'], '?');
$kinds = array('/missing/' => '404', '/search/' => 'search');
$GLOBALS['page'] = array('kind' => $kinds[$path] ?? 'list');
foreach ($wpdb->get_results('SELECT * FROM wp_posts') as $row) {
    $post = new WP_Post($row);
    if (get_permalink($post) === home_url($path)) { $GLOBALS['page'] = array('kind' => 'single', 'post' => $post); }
}
do_action('wp');
if ($path === '/moved/') { do_action('template_redirect'); header('Location: ' . home_url('/about/'), true, 301); exit; }
if (is_404()) { status_header(404); }
if ($path === '/no-cache/') { header('Cache-Control: no-cache, must-revalidate, max-age=0'); }
if ($path === '/cookie/') { setcookie('seen', '1'); }
if ($path === '/noindex/') { header('X-Robots-Tag: noindex'); }
if ($path === '/busy/') { status_header(503); }
do_action('template_redirect');

$wpdb->query($wpdb->prepare('INSERT INTO drawn (path, times) VALUES (%s, 1) ON CONFLICT (path) DO UPDATE SET times = times + 1', $_SERVER['REQUEST_URI']));
echo '<!doctype html><html><head><title>', htmlspecialchars($_SERVER['REQUEST_URI']), '</title></head><body>', str_repeat('<p>Lunara Film</p>', 700);
if ($path === '/broken/') { exit; }
if ($path === '/fails/') { echo '<!DOCTYPE html><html><body><div class="wp-die-message">There has been a critical error on this website.</div></body></html>'; exit; }
if ($path === '/form/') { echo '<input type="hidden" name="_wpnonce" value="0a1b2c3d4e">'; }
if ($path === '/script/') { echo '<div data-settings="{&quot;nonce&quot;:&quot;0a1b2c3d4e&quot;}"></div>'; }
echo '<h1>', $GLOBALS['page']['post']->post_title ?? 'List', '</h1><ul>';
foreach ($GLOBALS['page']['kind'] === 'list' ? get_posts(array('post_type' => 'review', 'post_status' => 'publish', 'posts_per_page' => 50)) : array() as $post) { echo '<li>', $post->post_title, '</li>'; }
ob_flush(); // The page goes on in a second piece.
if ($path === '/overtaken/') { sleep(1); $wpdb->replace('wp_options', array('option_name' => AAT_Page_Store::CHANGED_OPTION, 'option_value' => (string) time())); }
echo '</ul><p>Drawing ', $wpdb->get_var($wpdb->prepare('SELECT times FROM drawn WHERE path = %s', $_SERVER['REQUEST_URI'])), '</p><!-- scripts --></body></html>';
