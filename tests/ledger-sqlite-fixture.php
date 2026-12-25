<?php
/**
 * Test helper (not a test): the bundled data/oscars.csv in an in-memory SQLite
 * mirror of the awards table and the reporting tables, with the few WordPress
 * functions the ledger classes call. The nominee rows follow the plugin's own
 * rebuild: linked people and companies only, films on the fact row.
 *
 * require it, then use $GLOBALS['wpdb'], AAT_Read_API, AAT_Atlas and so on.
 */

if (!extension_loaded('pdo_sqlite')) {
    fwrite(STDERR, "The pdo_sqlite extension is required.\n");
    exit(1);
}

defined('ABSPATH') || define('ABSPATH', __DIR__ . '/');
defined('AAT_VERSION') || define('AAT_VERSION', 'test');
defined('AAT_PLUGIN_DIR') || define('AAT_PLUGIN_DIR', dirname(__DIR__) . '/');
defined('AAT_PLUGIN_URL') || define('AAT_PLUGIN_URL', 'https://example.test/plugin/');
defined('ARRAY_A') || define('ARRAY_A', 'ARRAY_A');
defined('HOUR_IN_SECONDS') || define('HOUR_IN_SECONDS', 3600);

$GLOBALS['transients'] = array();
$GLOBALS['options'] = array();
$GLOBALS['object_cache'] = array();
$GLOBALS['hooks'] = array();
$GLOBALS['query_vars'] = array();
$GLOBALS['enqueued'] = array();

function add_action($hook, $callback, $priority = 10, $args = 1) { $GLOBALS['hooks'][$hook][] = $callback; }
function add_filter($hook, $callback, $priority = 10, $args = 1) { $GLOBALS['hooks'][$hook][] = $callback; }
function do_action($hook, ...$args) { foreach ($GLOBALS['hooks'][$hook] ?? array() as $callback) { call_user_func_array($callback, $args); } }
function apply_filters($hook, $value, ...$args) { return $value; }
function get_transient($key) { return $GLOBALS['transients'][$key] ?? false; }
function set_transient($key, $value, $ttl = 0) { $GLOBALS['transients'][$key] = $value; return true; }
function delete_transient($key) { unset($GLOBALS['transients'][$key]); return true; }
function wp_cache_get($key, $group = '') { return $GLOBALS['object_cache'][$group . ':' . $key] ?? false; }
function wp_cache_set($key, $value, $group = '', $ttl = 0) { $GLOBALS['object_cache'][$group . ':' . $key] = $value; return true; }
function get_option($key, $default = false) { return $GLOBALS['options'][$key] ?? $default; }
function update_option($key, $value, $autoload = null) { $GLOBALS['options'][$key] = $value; return true; }
function wp_generate_uuid4() { return bin2hex(random_bytes(16)); }
function wp_json_encode($value, $flags = 0) { return json_encode($value, $flags); }
function wp_strip_all_tags($text) { return trim(strip_tags((string) $text)); }
function sanitize_title($title) { return trim((string) preg_replace('/[^a-z0-9]+/', '-', strtolower(trim((string) $title))), '-'); }
function sanitize_text_field($text) { return trim(strip_tags((string) $text)); }
function sanitize_key($key) { return preg_replace('/[^a-z0-9_\-]/', '', strtolower((string) $key)); }
function wp_unslash($value) { return is_string($value) ? stripslashes($value) : $value; }
function esc_html($text) { return htmlspecialchars((string) $text, ENT_QUOTES, 'UTF-8'); }
function esc_attr($text) { return htmlspecialchars((string) $text, ENT_QUOTES, 'UTF-8'); }
function esc_url($url) { return htmlspecialchars((string) $url, ENT_QUOTES, 'UTF-8'); }
function esc_url_raw($url) { return (string) $url; }
function number_format_i18n($number, $decimals = 0) { return number_format((float) $number, (int) $decimals); }
function home_url($path = '') { return 'https://example.test' . $path; }
function rest_url($path = '') { return 'https://example.test/wp-json/' . ltrim((string) $path, '/'); }
function add_query_arg($args, $value = '', $url = '') { // As in WordPress: a list and an address, or a name, its value and an address.
    list($list, $url) = is_array($args) ? array($args, (string) $value) : array(array($args => $value), $url);
    return $url . (strpos($url, '?') === false ? '?' : '&') . http_build_query($list);
}
function trailingslashit($text) { return rtrim((string) $text, '/') . '/'; }
function get_query_var($name, $default = '') { return $GLOBALS['query_vars'][$name] ?? $default; }
function get_bloginfo($show = '') { return 'Lunara Film'; }
function status_header($code) { $GLOBALS['status'] = $code; }
function is_admin() { return false; }
function wp_enqueue_style($handle, $src = '', $deps = array(), $version = false) { $GLOBALS['enqueued'][$handle] = $src; }
function wp_enqueue_script($handle, $src = '', $deps = array(), $version = false, $footer = false) { $GLOBALS['enqueued'][$handle] = $src; }
function wp_script_add_data($handle, $key, $value) { return true; }
function add_rewrite_rule($regex, $query, $after = 'bottom') { $GLOBALS['rewrites'][$regex] = $query; }
function flush_rewrite_rules($hard = true) { $GLOBALS['flushes'] = ($GLOBALS['flushes'] ?? 0) + 1; }
function register_rest_route($namespace, $route, $args) { $GLOBALS['rest'][$namespace . $route] = $args; }
function is_wp_error($value) { return $value instanceof WP_Error; }
function rest_ensure_response($data) { return new WP_REST_Response($data); }
function wp_get_attachment_image_url($id, $size) { return $GLOBALS['attachments'][$id] ?? ($id > 0 ? 'https://example.test/media/' . (int) $id . '.jpg' : false); }
function wp_attachment_is_image($id) { return $id > 0; }
function remove_accents($text) { return strtr((string) $text, array('À' => 'A', 'Á' => 'A', 'Â' => 'A', 'Å' => 'A', 'Ä' => 'A', 'Ç' => 'C', 'É' => 'E', 'Í' => 'I', 'Ó' => 'O', 'Ö' => 'O', 'Ø' => 'O', 'Ü' => 'U', 'Š' => 'S', 'Ž' => 'Z', 'à' => 'a', 'á' => 'a', 'â' => 'a', 'å' => 'a', 'ä' => 'a', 'ç' => 'c', 'è' => 'e', 'é' => 'e', 'ê' => 'e', 'ë' => 'e', 'í' => 'i', 'ñ' => 'n', 'ó' => 'o', 'ô' => 'o', 'ö' => 'o', 'ø' => 'o', 'ü' => 'u', 'š' => 's', 'ž' => 'z')); }
function get_permalink($id) { return 'https://example.test/reviews/' . (int) $id . '/'; }
function wpautop($text) { return '<p>' . preg_replace('/\n\s*\n/', "</p>\n<p>", trim((string) $text)) . '</p>'; }
function wp_kses_post($html) { return (string) $html; }
function nocache_headers() { $GLOBALS['nocache'] = true; }

class WP_Error {
    public $code; public $message; public $data;
    public function __construct($code = '', $message = '', $data = array()) { $this->code = $code; $this->message = $message; $this->data = $data; }
}
class WP_REST_Server { const READABLE = 'GET'; }
class WP_REST_Request {
    private $params;
    public function __construct($params = array()) { $this->params = $params; }
    public function get_param($key) { return $this->params[$key] ?? null; }
}
class WP_REST_Response {
    public $data; public $headers = array();
    public function __construct($data) { $this->data = $data; }
    public function header($name, $value) { $this->headers[$name] = $value; }
    public function get_data() { return $this->data; }
}

/** The public helpers of the main plugin class that the ledger classes call. */
class Academy_Awards_Table {
    public static $posters = array();
    public static $portraits = array();
    public static $reviews = array();
    public static $guides = array();
    /** Set to 0, it stands for a database that gives no answer. */
    public static $last = null;
    public static function get_instance() { static $instance; return $instance ??= new self(); }
    public function get_dataset_stamp() { return get_option('aat_dataset_stamp', 'fixture00000'); }
    public function get_label_rules_state() { return 'l2'; }
    public function get_entity_base_slug() { return 'oscars'; }
    public function get_entity_base_url() { return defined('AAT_TEST_BASE') ? AAT_TEST_BASE : 'https://example.test/oscars/'; }
    public function get_ceremony_url($n) { return $this->get_entity_base_url() . 'ceremony/' . (int) $n . '/'; }
    public function get_category_url($category) { return $this->get_entity_base_url() . 'category/' . sanitize_title($category) . '/'; }
    public function get_max_ceremony() { global $wpdb; return self::$last ?? (int) $wpdb->get_var('SELECT MAX(ceremony) FROM wp_aat_ceremonies'); }
    public function get_ceremony_year($n) { global $wpdb; return (string) $wpdb->get_var('SELECT year_label FROM wp_aat_ceremonies WHERE ceremony = ' . (int) $n); }
    public function ordinal($n) {
        $suffix = array('th', 'st', 'nd', 'rd');
        $v = ((int) $n) % 100;
        return ((int) $n) . ($suffix[($v - 20) % 10] ?? $suffix[$v] ?? $suffix[0]);
    }
    public function build_entity_url_from_id($id) {
        $type = array('tt' => 'title', 'nm' => 'name', 'co' => 'company')[substr((string) $id, 0, 2)] ?? '';
        return $type === '' ? '' : $this->get_entity_base_url() . $type . '/' . strtolower((string) $id) . '/';
    }
    public function get_poster_attachment_id_for_title($id) { return self::$posters[$id] ?? 0; }
    public function get_person_visual_package($id, $size = 'medium', $remote = false) {
        return isset(self::$portraits[$id]) ? array('portrait_attachment_id' => self::$portraits[$id], 'visual_source' => 'local-media-library') : array();
    }
    public function get_database_url() { return $this->get_entity_base_url(); }
    public function get_ceremonies_index_url() { return $this->get_entity_base_url() . 'ceremonies/'; }
    public function get_route_context() { return array('kind' => 'ceremony', 'id' => (int) get_query_var('aat_hub_id')); }
    public function get_review_ids_for_title_id($id, $limit = 5) { return isset(self::$reviews[$id]) ? array(self::$reviews[$id]) : array(); }
    public function get_approved_ceremony_writeup($n) { return self::$guides[(int) $n] ?? array(); }
    public function render_shortcode($attributes) { return '<table data-ceremony="' . (int) $attributes['ceremony'] . '"></table>'; }
    /** The image CDN gives every width of a picture. */
    public function get_attachment_crop_srcset($id, $frame_width, $frame_height, $widths = array(), $fallback = 0) {
        $url = strtok((string) wp_get_attachment_image_url($id, 'full'), '?');
        $at = function ($width) use ($url, $frame_width, $frame_height) { return $url . '?resize=' . $width . '%2C' . (int) round($width * $frame_height / $frame_width); };
        return array('src' => $at($fallback), 'srcset' => implode(', ', array_map(function ($width) use ($at) { return $at($width) . ' ' . $width . 'w'; }, $widths)));
    }
    public function format_category_display($category, $ceremony = 0) {
        $category = (string) $category;
        if ($category === 'ART DIRECTION' && ($ceremony === 0 || $ceremony >= 85)) { return 'Production Design'; }
        if ($category === 'SOUND MIXING' && ($ceremony === 0 || $ceremony >= 93)) { return 'Sound'; }
        $map = array(
            'ACTOR IN A LEADING ROLE' => 'Best Actor', 'ACTRESS IN A LEADING ROLE' => 'Best Actress',
            'ACTOR IN A SUPPORTING ROLE' => 'Best Supporting Actor', 'ACTRESS IN A SUPPORTING ROLE' => 'Best Supporting Actress',
            'BEST PICTURE' => 'Best Picture', 'DIRECTING' => 'Best Director',
        );
        return $map[$category] ?? $category;
    }
}

class AAT_SQLite_WPDB {
    public $prefix = 'wp_';
    public $options = 'wp_options';
    public $last_error = '';
    public $queries = 0;
    private $pdo;
    public function __construct(PDO $pdo) { $this->pdo = $pdo; }
    public function suppress_errors($suppress = true) { return false; }
    public function esc_like($text) { return (string) $text; }
    public function prepare($sql, ...$args) {
        $args = count($args) === 1 && is_array($args[0]) ? array_values($args[0]) : $args;
        $i = 0;
        return preg_replace_callback('/%[sdf]/', function ($m) use ($args, &$i) {
            $value = $args[$i++] ?? '';
            return $m[0] === '%s' ? $this->pdo->quote((string) $value) : (string) ($m[0] === '%d' ? (int) $value : (float) $value);
        }, $sql);
    }
    private function run($sql) { $this->queries++; return $this->pdo->query($sql); }
    public function get_results($sql, $output = ARRAY_A) { return $this->run($sql)->fetchAll(PDO::FETCH_ASSOC); }
    public function get_row($sql, $output = ARRAY_A) { $row = $this->run($sql)->fetch(PDO::FETCH_ASSOC); return is_array($row) ? $row : null; }
    public function get_var($sql) { $value = $this->run($sql)->fetchColumn(); return $value === false ? null : $value; }
    public function exec($sql) { return $this->pdo->exec($sql); }
}

(function () {
    $pdo = new PDO('sqlite::memory:');
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->sqliteCreateFunction('CONCAT', function (...$parts) { return implode('', $parts); });
    $pdo->exec('
        CREATE TABLE wp_academy_awards (id INTEGER PRIMARY KEY, ceremony INTEGER, year TEXT, class TEXT, canonical_category TEXT, category TEXT, film TEXT, film_id TEXT, name TEXT, nominees TEXT, nominee_ids TEXT, winner INTEGER, detail TEXT, note TEXT, citation TEXT);
        CREATE TABLE wp_aat_ceremonies (ceremony INTEGER PRIMARY KEY, year_label TEXT, ceremony_label TEXT, sort_year INTEGER);
        CREATE TABLE wp_aat_categories (category_slug TEXT PRIMARY KEY, canonical_category TEXT, display_category TEXT, award_class TEXT);
        CREATE TABLE wp_aat_entities (entity_id TEXT PRIMARY KEY, entity_type TEXT, label TEXT, sort_label TEXT);
        CREATE TABLE wp_aat_entity_stats (entity_id TEXT PRIMARY KEY, entity_type TEXT, label TEXT, nominations INTEGER, wins INTEGER, ceremonies INTEGER, first_ceremony INTEGER, last_ceremony INTEGER);
        CREATE TABLE wp_aat_award_facts (id INTEGER PRIMARY KEY AUTOINCREMENT, source_award_id INTEGER UNIQUE, ceremony INTEGER, year_label TEXT, category_slug TEXT, winner INTEGER, film_entity_id TEXT, primary_entity_id TEXT, primary_label TEXT);
        CREATE TABLE wp_aat_award_nominees (id INTEGER PRIMARY KEY AUTOINCREMENT, source_award_id INTEGER, ceremony INTEGER, category_slug TEXT, entity_id TEXT, entity_type TEXT, entity_label TEXT, nominee_ordinal INTEGER, is_primary INTEGER, winner INTEGER);
    ');
    $handle = fopen(dirname(__DIR__) . '/data/oscars.csv', 'r');
    $header = array_map(function ($name) { return trim((string) preg_replace('/^\xEF\xBB\xBF/', '', (string) $name)); }, fgetcsv($handle, 0, "\t", '"', ''));
    $award = $pdo->prepare('INSERT INTO wp_academy_awards VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)');
    $fact = $pdo->prepare('INSERT INTO wp_aat_award_facts (source_award_id, ceremony, year_label, category_slug, winner, film_entity_id, primary_entity_id, primary_label) VALUES (?,?,?,?,?,?,?,?)');
    $credit = $pdo->prepare('INSERT INTO wp_aat_award_nominees (source_award_id, ceremony, category_slug, entity_id, entity_type, entity_label, nominee_ordinal, is_primary, winner) VALUES (?,?,?,?,?,?,?,?,?)');
    $split = function ($text) { $text = trim((string) $text); return $text === '' ? array() : array_map('trim', explode('|', $text)); };
    $ceremonies = $categories = $entities = array();
    $touch = function ($id, $type, $label, $ceremony, $winner) use (&$entities) {
        $entities[$id] = $entities[$id] ?? array('type' => $type, 'label' => $label, 'noms' => 0, 'wins' => 0, 'years' => array());
        $entities[$id]['noms']++;
        $entities[$id]['wins'] += $winner;
        $entities[$id]['years'][$ceremony] = true;
    };
    $pdo->beginTransaction();
    $id = 0;
    while (($line = fgetcsv($handle, 0, "\t", '"', '')) !== false) {
        $id++;
        $row = array_combine($header, array_pad($line, count($header), ''));
        $ceremony = (int) $row['Ceremony'];
        $winner = strtoupper(trim($row['Winner'])) === 'TRUE' ? 1 : 0;
        $slug = sanitize_title($row['CanonicalCategory']);
        $award->execute(array($id, $ceremony, $row['Year'], $row['Class'], $row['CanonicalCategory'], $row['Category'], $row['Film'], $row['FilmId'], $row['Name'], $row['Nominees'], $row['NomineeIds'], $winner, $row['Detail'], $row['Note'], $row['Citation']));
        $ceremonies[$ceremony] = array($row['Year'], preg_match('/\d{4}/', $row['Year'], $year) ? (int) $year[0] : 0);
        $categories[$slug] = array($row['CanonicalCategory'], $row['Class']);
        $film = '';
        $film_labels = $split($row['Film']);
        foreach ($split($row['FilmId']) as $slot => $candidate) {
            if (preg_match('/^tt\d+$/', $candidate)) {
                $film = $candidate;
                $touch($film, 'title', $film_labels[$slot] ?? $row['Film'], $ceremony, $winner);
                break;
            }
        }
        $labels = $split($row['Nominees']);
        $ordinal = 0;
        $primary = '';
        foreach ($split($row['NomineeIds']) as $slot => $group) {
            foreach (explode(',', $group) as $candidate) {
                $candidate = strtolower(trim($candidate));
                if (!preg_match('/^(nm|co)\d+$/', $candidate)) { continue; }
                $ordinal++;
                $primary = $primary === '' ? $candidate : $primary;
                $type = strpos($candidate, 'co') === 0 ? 'company' : 'name';
                $label = $labels[$slot] ?? $row['Name'];
                $credit->execute(array($id, $ceremony, $slug, $candidate, $type, $label, $ordinal, $ordinal === 1 ? 1 : 0, $winner));
                $touch($candidate, $type, $label, $ceremony, $winner);
            }
        }
        $fact->execute(array($id, $ceremony, $row['Year'], $slug, $winner, $film, $primary, $row['Name']));
    }
    fclose($handle);
    $plugin = Academy_Awards_Table::get_instance();
    $insert = $pdo->prepare('INSERT INTO wp_aat_ceremonies VALUES (?,?,?,?)');
    foreach ($ceremonies as $number => $info) { $insert->execute(array($number, $info[0], $plugin->ordinal($number), $info[1])); }
    $insert = $pdo->prepare('INSERT INTO wp_aat_categories VALUES (?,?,?,?)');
    foreach ($categories as $slug => $info) { $insert->execute(array($slug, $info[0], $info[0], $info[1])); }
    $insert = $pdo->prepare('INSERT INTO wp_aat_entities VALUES (?,?,?,?)');
    $stats = $pdo->prepare('INSERT INTO wp_aat_entity_stats VALUES (?,?,?,?,?,?,?,?)');
    foreach ($entities as $entity_id => $info) {
        $insert->execute(array($entity_id, $info['type'], $info['label'], strtolower($info['label'])));
        $stats->execute(array($entity_id, $info['type'], $info['label'], $info['noms'], $info['wins'], count($info['years']), min(array_keys($info['years'])), max(array_keys($info['years']))));
    }
    $pdo->commit();
    $GLOBALS['wpdb'] = new AAT_SQLite_WPDB($pdo);
})();

/** The weeks before a night: the last ceremony once more as the next one, with nominees and without a winner. Returns its number. */
function aat_test_nominations() {
    global $wpdb;
    $from = (int) $wpdb->get_var('SELECT MAX(ceremony) FROM wp_aat_ceremonies');
    $next = $from + 1;
    $races = "ceremony = $from AND source_award_id IN (SELECT id FROM wp_academy_awards WHERE class NOT IN ('Special', 'SciTech'))";
    $wpdb->exec("INSERT INTO wp_aat_award_nominees (source_award_id, ceremony, category_slug, entity_id, entity_type, entity_label, nominee_ordinal, is_primary, winner) SELECT source_award_id + 1000000, $next, category_slug, entity_id, entity_type, entity_label, nominee_ordinal, is_primary, 0 FROM wp_aat_award_nominees WHERE $races");
    $wpdb->exec("INSERT INTO wp_aat_award_facts (source_award_id, ceremony, year_label, category_slug, winner, film_entity_id, primary_entity_id, primary_label) SELECT source_award_id + 1000000, $next, '2026', category_slug, 0, film_entity_id, primary_entity_id, primary_label FROM wp_aat_award_facts WHERE $races");
    $wpdb->exec("INSERT INTO wp_academy_awards SELECT id + 1000000, $next, '2026', class, canonical_category, category, film, film_id, name, nominees, nominee_ids, 0, detail, note, citation FROM wp_academy_awards WHERE ceremony = $from AND class NOT IN ('Special', 'SciTech')");
    $wpdb->exec("INSERT INTO wp_aat_ceremonies VALUES ($next, '2026', '$next', 2026)");
    return $next;
}

require_once dirname(__DIR__) . '/includes/class-aat-ledger-media.php';
require_once dirname(__DIR__) . '/includes/class-aat-read-api.php';
require_once dirname(__DIR__) . '/includes/class-aat-atlas.php';
