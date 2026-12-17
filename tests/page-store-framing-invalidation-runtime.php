<?php
/**
 * F27 behavioral runtime test for AAT_Page_Store editorial framing, crop, and
 * attachment metadata cache invalidation.
 *
 * Exercises the real AAT_Page_Store::init(), maybe_serve(), generation_for(),
 * on_framing_updated(), on_post_meta_changed(), and shutdown coalescing with
 * real action dispatchers (not no-op add_action stubs).
 *
 * Run: php tests/page-store-framing-invalidation-runtime.php
 */

if (getenv('AAT_STORE_CHILD') === '1') {
    require __DIR__ . '/page-store-stubs.inc';
    $GLOBALS['options']['aat_page_store_scope'] = getenv('AAT_TEST_SCOPE') ?: 'site';
    $GLOBALS['options']['aat_page_store_editorial_generation'] = getenv('AAT_TEST_EGEN') ?: '5';
    $GLOBALS['options']['aat_page_store_generation'] = '1';
    $GLOBALS['wpdb']->rows = unserialize(base64_decode(getenv('AAT_STORE_ROWS')));
    $_SERVER['REQUEST_URI'] = getenv('AAT_STORE_URI');
    AAT_Page_Store::maybe_serve();
    echo 'FELL-THROUGH';
    exit;
} elseif (getenv('AAT_GET_POST_ONLY_CHILD') === '1') {
    // Subprocess verifying get_post() fallback when get_post_type() and get_post_status() are undefined.
    define('ABSPATH', __DIR__ . '/');
    define('WP_CONTENT_DIR', __DIR__ . '/no-content');
    define('AAT_VERSION', 'test');
    define('AAT_BOOT_MS', 1.0);
    define('HOUR_IN_SECONDS', 3600);
    define('ARRAY_A', 'ARRAY_A');
    $GLOBALS['options'] = array('aat_page_store_scope' => 'site', 'aat_page_store_editorial_generation' => '0');
    $GLOBALS['actions'] = array();
    $GLOBALS['posts'] = array(
        701 => (object) array('ID' => 701, 'post_type' => 'review', 'post_status' => 'publish'),
        702 => (object) array('ID' => 702, 'post_type' => 'attachment', 'post_status' => 'inherit'),
        703 => (object) array('ID' => 703, 'post_type' => 'review', 'post_status' => 'draft'),
    );
    function get_option($k, $d = false) { return array_key_exists($k, $GLOBALS['options']) ? $GLOBALS['options'][$k] : $d; }
    function update_option($k, $v, $a = null) { $GLOBALS['options'][$k] = $v; return true; }
    function add_action($hook, $cb, $prio = 10, $args = 1) { $GLOBALS['actions'][$hook][] = array($cb, $args); }
    function get_post($id) { return $GLOBALS['posts'][(int) $id] ?? null; }
    require dirname(__DIR__) . '/includes/class-aat-page-store.php';
    AAT_Page_Store::init();

    $fire = function ($hook, ...$args) {
        foreach ($GLOBALS['actions'][$hook] ?? array() as $entry) {
            call_user_func_array($entry[0], array_slice($args, 0, $entry[1]));
        }
    };
    $fire('updated_post_meta', 1, 703, '_lunara_focal_x', 40);
    $fire('shutdown');
    if ($GLOBALS['options']['aat_page_store_editorial_generation'] !== '0') {
        fwrite(STDERR, "Draft post must not bump editorial generation in get_post() fallback.\n");
        exit(1);
    }
    $fire('updated_post_meta', 2, 701, '_lunara_focal_x', 45);
    $fire('shutdown');
    if ($GLOBALS['options']['aat_page_store_editorial_generation'] !== '1') {
        fwrite(STDERR, "Published review must bump editorial generation in get_post() fallback.\n");
        exit(1);
    }
    $fire('updated_post_meta', 3, 702, '_lunara_image_crops', array('16:9' => array()));
    $fire('shutdown');
    if ($GLOBALS['options']['aat_page_store_editorial_generation'] !== '2') {
        fwrite(STDERR, "Inherit attachment must bump editorial generation in get_post() fallback.\n");
        exit(1);
    }
    $fire('updated_post_meta', 4, 9999, '_lunara_focal_x', 50);
    $fire('shutdown');
    if ($GLOBALS['options']['aat_page_store_editorial_generation'] !== '2') {
        fwrite(STDERR, "Missing post must fail closed in get_post() fallback.\n");
        exit(1);
    }
    echo "GET-POST-FALLBACK-OK";
    exit;
} else {

define('ABSPATH', __DIR__ . '/');
define('WP_CONTENT_DIR', __DIR__ . '/no-content');
define('AAT_VERSION', '2.8.14');
define('AAT_BOOT_MS', 1.0);
define('HOUR_IN_SECONDS', 3600);
define('ARRAY_A', 'ARRAY_A');

$GLOBALS['options'] = array(
    'blog_public' => '1',
    'aat_dataset_stamp' => 'stamp-f27',
    'aat_label_rules_version' => 'l2',
    'stylesheet' => '',
    'aat_page_store_generation' => '1',
);
$GLOBALS['actions'] = array();
$GLOBALS['scheduled'] = array();
$GLOBALS['posts'] = array(
    101 => (object) array('ID' => 101, 'post_type' => 'review', 'post_status' => 'publish'),
    102 => (object) array('ID' => 102, 'post_type' => 'journal', 'post_status' => 'publish'),
    103 => (object) array('ID' => 103, 'post_type' => 'movie', 'post_status' => 'publish'),
    104 => (object) array('ID' => 104, 'post_type' => 'person', 'post_status' => 'publish'),
    105 => (object) array('ID' => 105, 'post_type' => 'post', 'post_status' => 'publish'),
    106 => (object) array('ID' => 106, 'post_type' => 'page', 'post_status' => 'publish'),
    107 => (object) array('ID' => 107, 'post_type' => 'attachment', 'post_status' => 'inherit'),
    108 => (object) array('ID' => 108, 'post_type' => 'attachment', 'post_status' => 'publish'),
    201 => (object) array('ID' => 201, 'post_type' => 'review', 'post_status' => 'draft'),
    202 => (object) array('ID' => 202, 'post_type' => 'journal', 'post_status' => 'pending'),
    203 => (object) array('ID' => 203, 'post_type' => 'movie', 'post_status' => 'private'),
    204 => (object) array('ID' => 204, 'post_type' => 'review', 'post_status' => 'auto-draft'),
    205 => (object) array('ID' => 205, 'post_type' => 'review', 'post_status' => 'trash'),
    206 => (object) array('ID' => 206, 'post_type' => 'attachment', 'post_status' => 'trash'),
    207 => (object) array('ID' => 207, 'post_type' => 'attachment', 'post_status' => 'auto-draft'),
    301 => (object) array('ID' => 301, 'post_type' => 'nav_menu_item', 'post_status' => 'publish'),
    302 => (object) array('ID' => 302, 'post_type' => 'wp_navigation', 'post_status' => 'publish'),
    303 => (object) array('ID' => 303, 'post_type' => 'revision', 'post_status' => 'inherit'),
    401 => (object) array('ID' => 401, 'post_type' => 'review', 'post_status' => 'publish', 'is_revision' => true),
    402 => (object) array('ID' => 402, 'post_type' => 'review', 'post_status' => 'publish', 'is_autosave' => true),
);

function get_option($k, $d = false) { return array_key_exists($k, $GLOBALS['options']) ? $GLOBALS['options'][$k] : $d; }
function update_option($k, $v, $a = null) { $GLOBALS['options'][$k] = $v; return true; }
function delete_option($k) { unset($GLOBALS['options'][$k]); return true; }
function is_admin() { return false; }
function status_header($c) {}
function get_transient($k) { return false; }
function set_transient($k, $v, $t) { return true; }
function wp_next_scheduled($h) { return $GLOBALS['scheduled'][$h] ?? false; }
function wp_schedule_single_event($t, $h) { $GLOBALS['scheduled'][$h] = $t; }
function wp_schedule_event($t, $r, $h) { $GLOBALS['scheduled'][$h] = $t; }
function add_action($hook, $cb, $prio = 10, $args = 1) {
    $GLOBALS['actions'][$hook][] = array('cb' => $cb, 'prio' => $prio, 'args' => $args);
}
function do_action($hook, ...$args) {
    foreach ($GLOBALS['actions'][$hook] ?? array() as $entry) {
        call_user_func_array($entry['cb'], array_slice($args, 0, $entry['args']));
    }
    if ($hook === 'shutdown') {
        $GLOBALS['actions']['shutdown'] = array();
    }
}
function get_post_type($id) { return $GLOBALS['posts'][(int) $id]->post_type ?? false; }
function get_post_status($id) { return $GLOBALS['posts'][(int) $id]->post_status ?? false; }
function get_post($id) { return $GLOBALS['posts'][(int) $id] ?? null; }
function wp_is_post_revision($id) { return !empty($GLOBALS['posts'][(int) $id]->is_revision); }
function wp_is_post_autosave($id) { return !empty($GLOBALS['posts'][(int) $id]->is_autosave); }

class Framing_Store_WPDB {
    public $prefix = 'wp_';
    public $rows = array();
    public function suppress_errors($s = true) { return false; }
    public function prepare($sql, ...$args) { return array($sql, $args); }
    public function get_row($q, $o = null) { return null; }
    public function replace($t, $row, $f) { $this->rows[$row['cache_key']] = $row; return 1; }
    public function query($q) { return true; }
    public function get_charset_collate() { return ''; }
}
$GLOBALS['wpdb'] = new Framing_Store_WPDB();
$_SERVER['HTTP_HOST'] = 'lunarafilm.test';
$_SERVER['REQUEST_METHOD'] = 'GET';

require dirname(__DIR__) . '/includes/class-aat-page-store.php';

function run_php_child($file, $env) {
    $pipes = array();
    $proc = proc_open(array(PHP_BINARY, $file), array(1 => array('pipe', 'w'), 2 => array('pipe', 'w')), $pipes, null, array_merge(getenv(), $env));
    if (!is_resource($proc)) {
        throw new RuntimeException('Failed to spawn child process.');
    }
    $out = stream_get_contents($pipes[1]);
    $err = stream_get_contents($pipes[2]);
    fclose($pipes[1]);
    fclose($pipes[2]);
    $code = proc_close($proc);
    if ($code !== 0) {
        throw new RuntimeException("Child failed ({$code}): {$err}");
    }
    return $out . $err;
}

$checks = 0;
$failures = array();
$assert = function ($cond, $msg) use (&$checks, &$failures) {
    $checks++;
    if (!$cond) {
        $failures[] = $msg;
    }
};

// 1. Hook registration via real AAT_Page_Store::init().
AAT_Page_Store::init();
foreach (array('lunara_image_framing_updated' => 3, 'added_post_meta' => 4, 'updated_post_meta' => 4, 'deleted_post_meta' => 4) as $hook => $expected_args) {
    $found = array_filter($GLOBALS['actions'][$hook] ?? array(), function ($e) use ($expected_args) {
        return is_array($e['cb']) && $e['cb'][0] === 'AAT_Page_Store' && $e['args'] === $expected_args;
    });
    $assert(!empty($found), "AAT_Page_Store::init() must hook {$hook} with {$expected_args} accepted args.");
}

// 2. Default 'oscars' scope: all framing/meta hooks are complete no-ops.
$og0 = AAT_Page_Store::generation();
$eg0 = AAT_Page_Store::generation_for('editorial');
do_action('lunara_image_framing_updated', 101, 107, 'hero_banner');
do_action('updated_post_meta', 1, 101, '_lunara_focal_x', 60);
do_action('added_post_meta', 2, 107, '_lunara_image_crops', array('16:9' => array()));
do_action('deleted_post_meta', array(3), 107, '_wp_attachment_metadata', '');
do_action('shutdown');
$assert(!isset($GLOBALS['options']['aat_page_store_editorial_generation']), 'With scope=oscars, framing and meta hooks must NOT create/bump editorial generation.');
$assert(AAT_Page_Store::generation() === $og0 && AAT_Page_Store::generation_for('editorial') === $eg0, 'With scope=oscars, neither Oscars nor editorial generation moves.');

// 3. Site scope: positive invalidation + deferred shutdown coalescing + Oscars isolation.
$GLOBALS['options']['aat_page_store_scope'] = 'site';
$GLOBALS['options']['aat_page_store_editorial_generation'] = '0';
$egen = function () {
    $r = new ReflectionProperty('AAT_Page_Store', 'editorial_generation_cache');
    $r->setAccessible(true);
    $r->setValue(null, null);
    return AAT_Page_Store::generation_for('editorial');
};

$e_start = $egen();
// Consecutive meta writes + framing update in one request coalesce into ONE bump on shutdown.
do_action('updated_post_meta', 10, 101, '_lunara_focal_x', 42);
do_action('updated_post_meta', 11, 101, '_lunara_focal_y', 28);
do_action('updated_post_meta', 12, 101, '_lunara_image_zoom', 115);
do_action('lunara_image_framing_updated', 101, 107, 'hero_banner');
$assert($GLOBALS['options']['aat_page_store_editorial_generation'] === '0' && $egen() === $e_start, 'Invalidation must defer until shutdown so rapid meta writes coalesce.');
do_action('shutdown');
$assert($GLOBALS['options']['aat_page_store_editorial_generation'] === '1' && $egen() !== $e_start, 'Shutdown must increment editorial generation exactly once across rapid framing saves.');
$assert(AAT_Page_Store::generation() === $og0, 'Editorial framing invalidation must never bump Oscars generation.');

// Every watched meta key x every meta hook x published editorial types + inherit attachment.
$watched_keys = array(
    '_lunara_focal_x',
    '_lunara_focal_y',
    '_lunara_image_zoom',
    '_lunara_image_fit',
    '_lunara_image_framing_slots',
    '_lunara_image_crops',
    '_wp_attachment_metadata',
);
$valid_targets = array(101, 102, 103, 104, 105, 106, 107, 108);
$expected_counter = 1;
foreach (array('added_post_meta', 'updated_post_meta', 'deleted_post_meta') as $hook) {
    foreach ($watched_keys as $idx => $key) {
        $target_id = $valid_targets[$idx % count($valid_targets)];
        $arg1 = $hook === 'deleted_post_meta' ? array(99) : 99;
        do_action($hook, $arg1, $target_id, $key, 'v');
        do_action('shutdown');
        $expected_counter++;
        $actual = (int) $GLOBALS['options']['aat_page_store_editorial_generation'];
        $assert($actual === $expected_counter, "{$hook} on {$key} for post {$target_id} ({$GLOBALS['posts'][$target_id]->post_type}:{$GLOBALS['posts'][$target_id]->post_status}) must bump editorial generation to {$expected_counter}, got {$actual}.");
    }
}

// Explicit check for inherit attachment (107) and lunara_image_framing_updated variants.
foreach (array(
    array(0, 0, ''),
    array(101, 0, 'card'),
    array(0, 107, 'journal_hero'),
    array(201, 107, 'card'), // draft post paired with live inherit attachment -> invalidates
) as $args) {
    do_action('lunara_image_framing_updated', $args[0], $args[1], $args[2]);
    do_action('shutdown');
    $expected_counter++;
    $assert((int) $GLOBALS['options']['aat_page_store_editorial_generation'] === $expected_counter, 'lunara_image_framing_updated(' . implode(',', $args) . ') must bump editorial generation.');
}

// 4. Negative / non-churn guards: zero bumps on revisions, autosaves, drafts, trash, unrelated CPTs, unrelated meta.
$before_neg = (int) $GLOBALS['options']['aat_page_store_editorial_generation'];
$neg_targets = array(201, 202, 203, 204, 205, 206, 207, 301, 302, 303, 401, 402, 0, -5, 99999);
foreach ($neg_targets as $bad_id) {
    do_action('updated_post_meta', 1, $bad_id, '_lunara_focal_x', 50);
    do_action('added_post_meta', 1, $bad_id, '_lunara_image_crops', array());
    do_action('deleted_post_meta', array(1), $bad_id, '_wp_attachment_metadata', array());
    if ($bad_id !== 0) {
        do_action('lunara_image_framing_updated', $bad_id, 0, 'hero_banner');
    }
}
foreach (array('_edit_lock', '_edit_last', '_encloseme', '_lunara_score', '', null) as $ignored_key) {
    do_action('updated_post_meta', 1, 101, $ignored_key, 'x');
    do_action('updated_post_meta', 1, 107, $ignored_key, 'x');
}
do_action('shutdown');
$assert((int) $GLOBALS['options']['aat_page_store_editorial_generation'] === $before_neg, 'Non-public statuses, revisions, autosaves, unrelated CPTs, and unrelated meta keys must produce ZERO editorial bumps.');
$assert(AAT_Page_Store::generation() === $og0, 'Oscars generation must stay completely untouched after all editorial framing events.');

// 5. Subprocess get_post() fallback verification (without get_post_type/get_post_status defined).
$assert(run_php_child(__FILE__, array('AAT_GET_POST_ONLY_CHILD' => '1')) === 'GET-POST-FALLBACK-OK', 'get_post() fallback must work cleanly without get_post_type()/get_post_status().');

// 6. End-to-end Page Store serve retirement across framing invalidation.
$GLOBALS['options']['aat_page_store_editorial_generation'] = '5';
$egen();
$_SERVER['REQUEST_URI'] = '/reviews/sample-film/';
$_SERVER['REQUEST_METHOD'] = 'GET';
$_COOKIE = array();
$req = AAT_Page_Store::eligible_request();
$html = '<!doctype html><html><body>' . str_repeat('Review frame ', 1200) . '</body></html>';
AAT_Page_Store::$test_headers = array('Content-Type: text/html');
AAT_Page_Store::$test_status = 200;
$store_method = new ReflectionMethod('AAT_Page_Store', 'store_if_clean');
$store_method->setAccessible(true);
$store_method->invoke(null, $req, $html);
AAT_Page_Store::$test_headers = null;
AAT_Page_Store::$test_status = null;

$rows_b64 = base64_encode(serialize($GLOBALS['wpdb']->rows));
$served_before = run_php_child(__FILE__, array('AAT_STORE_CHILD' => '1', 'AAT_STORE_URI' => '/reviews/sample-film/', 'AAT_STORE_ROWS' => $rows_b64, 'AAT_TEST_SCOPE' => 'site', 'AAT_TEST_EGEN' => '5', 'AAT_TEST_STAMP' => 'stamp-f27'));
$assert($served_before === $html, 'Stored editorial review must serve verbatim before framing invalidation.');

do_action('updated_post_meta', 88, 107, '_lunara_image_crops', array('16:9' => array('width' => 1280, 'height' => 720)));
do_action('shutdown');
$new_egen = (string) $GLOBALS['options']['aat_page_store_editorial_generation'];
$served_after = run_php_child(__FILE__, array('AAT_STORE_CHILD' => '1', 'AAT_STORE_URI' => '/reviews/sample-film/', 'AAT_STORE_ROWS' => $rows_b64, 'AAT_TEST_SCOPE' => 'site', 'AAT_TEST_EGEN' => $new_egen, 'AAT_TEST_STAMP' => 'stamp-f27'));
$assert($new_egen === '6' && $served_after === 'FELL-THROUGH', 'Updating attachment _lunara_image_crops must retire the cached editorial review (HIT -> FELL-THROUGH).');

if (!empty($failures)) {
    fwrite(STDERR, "page-store-framing-invalidation-runtime failed:\n- " . implode("\n- ", $failures) . "\n");
    exit(1);
}
echo "page-store-framing-invalidation-runtime passed: {$checks} checks.\n";
}
