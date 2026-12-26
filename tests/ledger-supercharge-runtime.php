<?php
/**
 * Oscars Ledger 2.11.0 Supercharge behavioral runtime test over the real bundled
 * data/oscars.csv dataset loaded into an in-memory SQLite mirror.
 *
 * Exercises:
 *   - GET /timeline (98 ceremonies, Best Picture, top film, decades rollup)
 *   - GET /connections/{id} (film alumni + rivals, person rivals + collaborators, 400 & 404 guards)
 *   - GET /duels (SQL-verified iconic head-to-head matchups)
 *   - Explorer 2.11.0 markup hooks (Timeline scrubber, Random Duel, Quick Peek, Tale-of-the-Tape bars & Span Axis)
 *
 * Run: php tests/ledger-supercharge-runtime.php
 */

if (!extension_loaded('pdo_sqlite')) {
    fwrite(STDERR, "pdo_sqlite extension is required for ledger-supercharge-runtime.php\n");
    exit(1);
}

define('ABSPATH', __DIR__ . '/');
define('AAT_VERSION', '2.11.0');
define('ARRAY_A', 'ARRAY_A');

$GLOBALS['cache'] = array();
$GLOBALS['transients'] = array();
$GLOBALS['filters'] = array();
$GLOBALS['actions'] = array();

function add_action($hook, $cb, $prio = 10, $args = 1) { $GLOBALS['actions'][$hook][] = $cb; }
function add_filter($hook, $cb, $prio = 10, $args = 1) { $GLOBALS['filters'][$hook][] = $cb; }
function apply_filters($hook, $value, ...$args) { return $value; }
function wp_cache_get($key, $group = '') { return $GLOBALS['cache'][$group . ':' . $key] ?? false; }
function wp_cache_set($key, $value, $group = '', $ttl = 0) { $GLOBALS['cache'][$group . ':' . $key] = $value; return true; }
function get_transient($key) { return $GLOBALS['transients'][$key] ?? false; }
function set_transient($key, $value, $ttl = 0) { $GLOBALS['transients'][$key] = $value; return true; }
function get_option($key, $default = false) { return $default; }
function wp_json_encode($value) { return json_encode($value); }
function wp_strip_all_tags($text) { return trim(strip_tags((string) $text)); }
function sanitize_title($title) {
    $title = strtolower(trim((string) $title));
    $title = preg_replace('/[^a-z0-9]+/', '-', $title);
    return trim((string) $title, '-');
}
function sanitize_text_field($text) { return trim((string) $text); }
function esc_html($text) { return htmlspecialchars((string) $text, ENT_QUOTES, 'UTF-8'); }
function esc_attr($text) { return htmlspecialchars((string) $text, ENT_QUOTES, 'UTF-8'); }
function esc_url($url) { return htmlspecialchars((string) $url, ENT_QUOTES, 'UTF-8'); }
function esc_html__($text, $domain = '') { return esc_html($text); }
function esc_attr__($text, $domain = '') { return esc_attr($text); }
function __($text, $domain = '') { return (string) $text; }
function _n($single, $plural, $number, $domain = '') { return ((int) $number === 1) ? $single : $plural; }
function number_format_i18n($number, $decimals = 0) { return number_format((float) $number, (int) $decimals); }
function wp_list_pluck($list, $field) {
    $out = array();
    foreach ((array) $list as $row) {
        if (is_array($row) && array_key_exists($field, $row)) {
            $out[] = $row[$field];
        }
    }
    return $out;
}
function home_url($path = '') { return 'https://example.test' . $path; }
function rest_url($path = '') { return 'https://example.test/wp-json/' . ltrim((string) $path, '/'); }
function add_query_arg($args, $url = '') {
    $q = http_build_query((array) $args);
    return $url . (strpos($url, '?') === false ? '?' : '&') . $q;
}

class WP_Error {
    public $code;
    public $message;
    public $data;
    public function __construct($code = '', $message = '', $data = array()) {
        $this->code = $code;
        $this->message = $message;
        $this->data = $data;
    }
}
function is_wp_error($value) { return $value instanceof WP_Error; }

class WP_REST_Request {
    private $params;
    public function __construct($params = array()) { $this->params = $params; }
    public function get_param($key) { return $this->params[$key] ?? null; }
}
class WP_REST_Response {
    public $data;
    public $headers = array();
    public function __construct($data) { $this->data = $data; }
    public function header($name, $value) { $this->headers[$name] = $value; }
    public function get_data() { return $this->data; }
}
function rest_ensure_response($data) { return new WP_REST_Response($data); }

class Academy_Awards_Table {
    public static function get_instance() { static $i; return $i ??= new self(); }
    public function get_dataset_stamp() { return 'supercharge-csv-stamp'; }
    public function get_label_rules_state() { return 'l2'; }
    public function ordinal($n) {
        $n = (int) $n;
        $mod100 = $n % 100;
        if ($mod100 >= 11 && $mod100 <= 13) { return $n . 'th'; }
        $s = array(1 => 'st', 2 => 'nd', 3 => 'rd');
        return $n . ($s[$n % 10] ?? 'th');
    }
    public function get_entity_base_url() { return 'https://example.test/oscars/'; }
    public function get_ceremony_url($n) { return 'https://example.test/oscars/ceremony/' . (int) $n . '/'; }
    public function get_category_url($canonical) { return 'https://example.test/oscars/category/' . sanitize_title($canonical) . '/'; }
    public function build_entity_url_from_id($id) {
        $id = strtolower(trim((string) $id));
        if (strpos($id, 'tt') === 0) { return 'https://example.test/oscars/title/' . $id . '/'; }
        if (strpos($id, 'nm') === 0) { return 'https://example.test/oscars/name/' . $id . '/'; }
        return 'https://example.test/oscars/company/' . $id . '/';
    }
    public function format_category_display($canonical, $ceremony = 0) { return (string) $canonical; }
}

class AAT_Ledger_Media {
    public static function for_id($id) { return array(); }
    public static function shown($id) { return array(); }
    public static function first($ids) { return array(); }
    public static function img($media, $class = '', $sizes = '') { return ''; }
    public static function url($media) { return ''; }
    public static function initials($label) { return strtoupper(substr(trim((string) $label), 0, 2)); }
}

class SQLite_Supercharge_WPDB {
    public $prefix = 'wp_';
    public $pdo;
    public $last_error = '';
    public function __construct(PDO $pdo) { $this->pdo = $pdo; }
    public function suppress_errors($suppress = true) { return false; }
    public function esc_like($text) { return (string) $text; }
    public function prepare($sql, ...$args) {
        if (count($args) === 1 && is_array($args[0])) { $args = $args[0]; }
        $i = 0;
        $pdo = $this->pdo;
        return preg_replace_callback('/%(?:s|d|f)/', function ($m) use ($args, &$i, $pdo) {
            $val = $args[$i++] ?? '';
            if ($m[0] === '%d') { return (string) (int) $val; }
            if ($m[0] === '%f') { return (string) (float) $val; }
            return $pdo->quote((string) $val);
        }, $sql);
    }
    public function get_results($sql, $output = ARRAY_A) {
        $stmt = $this->pdo->query($sql);
        return $stmt ? $stmt->fetchAll(PDO::FETCH_ASSOC) : null;
    }
    public function get_row($sql, $output = ARRAY_A) {
        $stmt = $this->pdo->query($sql);
        if (!$stmt) { return null; }
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return is_array($row) ? $row : null;
    }
    public function get_var($sql) {
        $stmt = $this->pdo->query($sql);
        if (!$stmt) { return null; }
        $val = $stmt->fetchColumn();
        return $val === false ? null : $val;
    }
}

$pdo = new PDO('sqlite::memory:');
$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
$pdo->sqliteCreateFunction('CONCAT', function (...$parts) {
    return implode('', array_map(static function ($v) { return (string) $v; }, $parts));
});
$pdo->sqliteCreateFunction('FLOOR', function ($v) { return (int) floor((float) $v); }, 1);

$pdo->exec("
CREATE TABLE wp_academy_awards (
    id INTEGER PRIMARY KEY, ceremony INTEGER, year TEXT, class TEXT, canonical_category TEXT,
    category TEXT, film TEXT, film_id TEXT, name TEXT, nominees TEXT, nominee_ids TEXT,
    winner INTEGER, detail TEXT, note TEXT, citation TEXT
);
CREATE TABLE wp_aat_ceremonies (ceremony INTEGER PRIMARY KEY, year_label TEXT, ceremony_label TEXT, sort_year INTEGER);
CREATE TABLE wp_aat_ceremony_stats (
    ceremony INTEGER PRIMARY KEY, year_label TEXT, ceremony_label TEXT, sort_year INTEGER,
    nominations INTEGER, wins INTEGER, categories_total INTEGER,
    top_title_entity_id TEXT, top_title_label TEXT, top_title_mentions INTEGER, top_title_wins INTEGER
);
CREATE TABLE wp_aat_categories (category_slug TEXT PRIMARY KEY, canonical_category TEXT, display_category TEXT, award_class TEXT);
CREATE TABLE wp_aat_entities (entity_id TEXT PRIMARY KEY, entity_type TEXT, label TEXT, sort_label TEXT);
CREATE TABLE wp_aat_entity_stats (
    entity_id TEXT PRIMARY KEY, entity_type TEXT, label TEXT,
    nominations INTEGER, wins INTEGER, ceremonies INTEGER, first_ceremony INTEGER, last_ceremony INTEGER
);
CREATE TABLE wp_aat_award_facts (
    id INTEGER PRIMARY KEY AUTOINCREMENT, source_award_id INTEGER UNIQUE, ceremony INTEGER,
    year_label TEXT, category_slug TEXT, winner INTEGER, official INTEGER NOT NULL DEFAULT 1,
    film_entity_id TEXT, primary_entity_id TEXT, primary_label TEXT
);
CREATE TABLE wp_aat_award_nominees (
    id INTEGER PRIMARY KEY AUTOINCREMENT, source_award_id INTEGER, ceremony INTEGER,
    category_slug TEXT, entity_id TEXT, entity_type TEXT, entity_label TEXT,
    nominee_ordinal INTEGER, is_primary INTEGER, winner INTEGER
);
CREATE INDEX idx_nom_entity ON wp_aat_award_nominees (entity_id);
CREATE INDEX idx_nom_cer_cat ON wp_aat_award_nominees (ceremony, category_slug);
CREATE INDEX idx_facts_film ON wp_aat_award_facts (film_entity_id);
");

$csv_path = dirname(__DIR__) . '/data/oscars.csv';
if (!is_file($csv_path)) {
    fwrite(STDERR, "Missing bundled data/oscars.csv\n");
    exit(1);
}
$fh = fopen($csv_path, 'r');
$headers = fgetcsv($fh, 0, "\t", '"', '');
$hmap = array_flip(array_map(static function ($h) { return trim((string) preg_replace('/^\xEF\xBB\xBF/', '', (string) $h)); }, $headers));

$pdo->beginTransaction();
$ins_award = $pdo->prepare("INSERT INTO wp_academy_awards (id, ceremony, year, class, canonical_category, category, film, film_id, name, nominees, nominee_ids, winner, detail, note, citation) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)");
$ins_fact = $pdo->prepare("INSERT OR IGNORE INTO wp_aat_award_facts (source_award_id, ceremony, year_label, category_slug, winner, official, film_entity_id, primary_entity_id, primary_label) VALUES (?,?,?,?,?,?,?,?,?)");
$ins_nom = $pdo->prepare("INSERT INTO wp_aat_award_nominees (source_award_id, ceremony, category_slug, entity_id, entity_type, entity_label, nominee_ordinal, is_primary, winner) VALUES (?,?,?,?,?,?,?,?,?)");

$ceremonies = array();
$categories = array();
$entities = array();
$entity_rollup = array();
$cer_films = array();
$row_id = 0;

while (($r = fgetcsv($fh, 0, "\t", '"', '')) !== false) {
    $row_id++;
    $cer = (int) ($r[$hmap['Ceremony']] ?? 0);
    if ($cer <= 0) { continue; }
    $year_str = trim((string) ($r[$hmap['Year']] ?? ''));
    $sort_year = preg_match('/(\d{4})/', $year_str, $ym) ? (int) $ym[1] : 0;
    $class = trim((string) ($r[$hmap['Class']] ?? ''));
    $canon = trim((string) ($r[$hmap['CanonicalCategory']] ?? ($r[$hmap['Category']] ?? '')));
    $cat = trim((string) ($r[$hmap['Category']] ?? $canon));
    $cat_slug = sanitize_title($canon);
    $film = trim((string) ($r[$hmap['Film']] ?? ''));
    $film_id_raw = trim((string) ($r[$hmap['FilmId']] ?? ''));
    $name = trim((string) ($r[$hmap['Name']] ?? ''));
    $nominees = trim((string) ($r[$hmap['Nominees']] ?? ''));
    $nominee_ids_raw = trim((string) ($r[$hmap['NomineeIds']] ?? ''));
    $winner = strtoupper(trim((string) ($r[$hmap['Winner']] ?? ''))) === 'TRUE' ? 1 : 0;
    $detail = trim((string) ($r[$hmap['Detail']] ?? ''));
    $note = trim((string) ($r[$hmap['Note']] ?? ''));
    $citation = trim((string) ($r[$hmap['Citation']] ?? ''));
    $official = $winner || strpos($note, 'THIS IS NOT AN OFFICIAL NOMINATION') === false ? 1 : 0;

    $ins_award->execute(array($row_id, $cer, $year_str, $class, $canon, $cat, $film, $film_id_raw, $name, $nominees, $nominee_ids_raw, $winner, $detail, $note, $citation));

    if (!isset($ceremonies[$cer])) {
        $ceremonies[$cer] = array('year_label' => $year_str, 'sort_year' => $sort_year, 'noms' => 0, 'wins' => 0, 'cats' => array());
    }
    $ceremonies[$cer]['noms'] += $official;
    if ($winner) { $ceremonies[$cer]['wins']++; }
    $ceremonies[$cer]['cats'][$cat_slug] = true;

    if (!isset($categories[$cat_slug])) {
        $categories[$cat_slug] = array('canonical' => $canon, 'display' => $canon, 'class' => $class);
    }

    $film_ids = array_values(array_filter(array_map(static function ($x) { return strtolower(trim($x)); }, explode('|', $film_id_raw)), static function ($x) { return (bool) preg_match('/^tt\d{6,10}$/', $x); }));
    $film_names = array_values(array_filter(array_map('trim', explode('|', $film)), 'strlen'));
    $primary_film_id = $film_ids[0] ?? '';
    $primary_film_name = $film_names[0] ?? $film;

    $ins_fact->execute(array($row_id, $cer, $year_str, $cat_slug, $winner, $official, $primary_film_id, $primary_film_id, $primary_film_name));

    $ordinal = 0;
    foreach ($film_ids as $idx => $fid) {
        $ordinal++;
        $flabel = $film_names[$idx] ?? $primary_film_name;
        $ins_nom->execute(array($row_id, $cer, $cat_slug, $fid, 'title', $flabel, $ordinal, $idx === 0 ? 1 : 0, $winner));
        $entities[$fid] = array('type' => 'title', 'label' => $flabel);
        if (!isset($entity_rollup[$fid])) {
            $entity_rollup[$fid] = array('type' => 'title', 'label' => $flabel, 'noms' => 0, 'wins' => 0, 'cers' => array());
        }
        $entity_rollup[$fid]['noms'] += $official;
        if ($winner) { $entity_rollup[$fid]['wins']++; }
        $entity_rollup[$fid]['cers'][$cer] = true;

        if (!isset($cer_films[$cer][$fid])) {
            $cer_films[$cer][$fid] = array('id' => $fid, 'label' => $flabel, 'noms' => 0, 'wins' => 0);
        }
        $cer_films[$cer][$fid]['noms'] += $official;
        if ($winner) { $cer_films[$cer][$fid]['wins']++; }
    }

    $n_ids = array_values(array_filter(array_map(static function ($x) { return strtolower(trim($x)); }, explode('|', $nominee_ids_raw)), static function ($x) { return (bool) preg_match('/^(nm|co)\d{6,10}$/', $x); }));
    $n_names = array_values(array_filter(array_map('trim', explode('|', $nominees !== '' ? $nominees : $name)), 'strlen'));
    foreach ($n_ids as $idx => $nid) {
        $ordinal++;
        $ntype = strpos($nid, 'co') === 0 ? 'company' : 'name';
        $nlabel = $n_names[$idx] ?? ($n_names[0] ?? $name);
        $ins_nom->execute(array($row_id, $cer, $cat_slug, $nid, $ntype, $nlabel, $ordinal, $idx === 0 ? 1 : 0, $winner));
        $entities[$nid] = array('type' => $ntype, 'label' => $nlabel);
        if (!isset($entity_rollup[$nid])) {
            $entity_rollup[$nid] = array('type' => $ntype, 'label' => $nlabel, 'noms' => 0, 'wins' => 0, 'cers' => array());
        }
        $entity_rollup[$nid]['noms'] += $official;
        if ($winner) { $entity_rollup[$nid]['wins']++; }
        $entity_rollup[$nid]['cers'][$cer] = true;
    }
}
fclose($fh);

$ins_cer = $pdo->prepare("INSERT INTO wp_aat_ceremonies (ceremony, year_label, ceremony_label, sort_year) VALUES (?,?,?,?)");
$ins_cs = $pdo->prepare("INSERT INTO wp_aat_ceremony_stats (ceremony, year_label, ceremony_label, sort_year, nominations, wins, categories_total, top_title_entity_id, top_title_label, top_title_mentions, top_title_wins) VALUES (?,?,?,?,?,?,?,?,?,?,?)");
foreach ($ceremonies as $cnum => $cinfo) {
    $clabel = Academy_Awards_Table::get_instance()->ordinal($cnum) . ' Academy Awards';
    $ins_cer->execute(array($cnum, $cinfo['year_label'], $clabel, $cinfo['sort_year']));
    $top = array('id' => '', 'label' => '', 'noms' => 0, 'wins' => 0);
    if (!empty($cer_films[$cnum])) {
        $list = array_values($cer_films[$cnum]);
        usort($list, static function ($a, $b) {
            if ($a['noms'] !== $b['noms']) { return $b['noms'] <=> $a['noms']; }
            return $b['wins'] <=> $a['wins'];
        });
        $top = $list[0];
    }
    $ins_cs->execute(array($cnum, $cinfo['year_label'], $clabel, $cinfo['sort_year'], $cinfo['noms'], $cinfo['wins'], count($cinfo['cats']), $top['id'], $top['label'], $top['noms'], $top['wins']));
}
$ins_cat = $pdo->prepare("INSERT INTO wp_aat_categories (category_slug, canonical_category, display_category, award_class) VALUES (?,?,?,?)");
foreach ($categories as $slug => $cinfo) {
    $ins_cat->execute(array($slug, $cinfo['canonical'], $cinfo['display'], $cinfo['class']));
}
$ins_ent = $pdo->prepare("INSERT INTO wp_aat_entities (entity_id, entity_type, label, sort_label) VALUES (?,?,?,?)");
$ins_es = $pdo->prepare("INSERT INTO wp_aat_entity_stats (entity_id, entity_type, label, nominations, wins, ceremonies, first_ceremony, last_ceremony) VALUES (?,?,?,?,?,?,?,?)");
foreach ($entities as $eid => $einfo) {
    $ins_ent->execute(array($eid, $einfo['type'], $einfo['label'], strtolower($einfo['label'])));
    $roll = $entity_rollup[$eid];
    $cer_keys = array_keys($roll['cers']);
    $ins_es->execute(array($eid, $roll['type'], $roll['label'], $roll['noms'], $roll['wins'], count($cer_keys), min($cer_keys), max($cer_keys)));
}
$pdo->commit();

$GLOBALS['wpdb'] = new SQLite_Supercharge_WPDB($pdo);

require_once dirname(__DIR__) . '/includes/class-aat-read-api.php';
require_once dirname(__DIR__) . '/includes/class-aat-explorer.php';

$failures = array();
$checks = 0;
$assert = static function ($cond, $msg) use (&$failures, &$checks) {
    $checks++;
    if (!$cond) {
        $failures[] = $msg;
    }
};

// 1. /timeline endpoint
$tl_res = AAT_Read_API::route_timeline(new WP_REST_Request());
$assert($tl_res instanceof WP_REST_Response, 'route_timeline should return a WP_REST_Response.');
$assert(($tl_res->headers['Cache-Control'] ?? '') === 'public, max-age=300', 'route_timeline should send public 300s Cache-Control.');
$tl = $tl_res->get_data();
$assert(!empty($tl['available']), 'timeline should report available=true.');
$assert((int) ($tl['count'] ?? 0) >= 95, 'timeline should include all ceremonies (got ' . (int) ($tl['count'] ?? 0) . ').');
$assert(!empty($tl['decades']) && count($tl['decades']) >= 10, 'timeline should include 10+ decades.');
$first_cer = $tl['ceremonies'][0] ?? array();
$last_cer = $tl['ceremonies'][count($tl['ceremonies']) - 1] ?? array();
$assert((int) ($first_cer['ceremony'] ?? 0) === 1, 'timeline should start chronologically at ceremony 1.');
$assert((int) ($last_cer['ceremony'] ?? 0) >= 95, 'timeline should end at latest ceremony.');
$with_bp = array_filter($tl['ceremonies'], static function ($c) { return !empty($c['best_picture']['title']); });
$assert(count($with_bp) >= 90, 'timeline ceremonies should carry Best Picture winners.');
$with_top = array_filter($tl['ceremonies'], static function ($c) { return !empty($c['top_film']['title']); });
$assert(count($with_top) >= 90, 'timeline ceremonies should carry top-nominated films.');

// 2. /connections/{id} for a film (Titanic tt0120338)
$film_conn_res = AAT_Read_API::route_connections(new WP_REST_Request(array('id' => 'tt0120338')));
$assert($film_conn_res instanceof WP_REST_Response, 'route_connections for Titanic should return WP_REST_Response.');
$film_conn = $film_conn_res->get_data();
$assert(($film_conn['entity']['id'] ?? '') === 'tt0120338', 'film connections should identify tt0120338.');
$assert(($film_conn['collaborators_mode'] ?? '') === 'alumni', 'film connections should use alumni mode.');
$assert(!empty($film_conn['rivals']), 'Titanic should have Head-to-Head Category Rivals.');
$assert(!empty($film_conn['rivals'][0]['compare_url']), 'Each rival should carry a compare_url for instant duels.');
$assert(!empty($film_conn['collaborators']), 'Titanic should list Oscar-Decorated Alumni.');

// 3. /connections/{id} for a person (Meryl Streep nm0000658)
$person_conn_res = AAT_Read_API::route_connections(new WP_REST_Request(array('id' => 'nm0000658')));
$assert($person_conn_res instanceof WP_REST_Response, 'route_connections for Meryl Streep should return WP_REST_Response.');
$person_conn = $person_conn_res->get_data();
$assert(($person_conn['collaborators_mode'] ?? '') === 'collaborators', 'person connections should use collaborators mode.');
$assert(!empty($person_conn['rivals']), 'Meryl Streep should have direct category rivals.');
$assert(!empty($person_conn['collaborators']), 'Meryl Streep should have frequent Oscar collaborators.');

// 4. /connections/{id} validation & 404 guards
$bad_conn = AAT_Read_API::route_connections(new WP_REST_Request(array('id' => 'invalid-id')));
$assert(is_wp_error($bad_conn) && ($bad_conn->data['status'] ?? 0) === 400, 'Malformed entity ID should return 400 WP_Error.');
$missing_conn = AAT_Read_API::route_connections(new WP_REST_Request(array('id' => 'tt99999999')));
$assert(is_wp_error($missing_conn) && ($missing_conn->data['status'] ?? 0) === 404, 'Unknown entity ID should return 404 WP_Error.');

// 5. /duels endpoint
$duels_res = AAT_Read_API::route_duels(new WP_REST_Request());
$assert($duels_res instanceof WP_REST_Response, 'route_duels should return a WP_REST_Response.');
$duels = $duels_res->get_data();
$assert(!empty($duels['available']) && count($duels['duels']) >= 5, 'route_duels should return SQL-verified iconic matchups.');
$first_duel = $duels['duels'][0] ?? array();
$assert(!empty($first_duel['left']['name']) && !empty($first_duel['right']['name']), 'Each duel should hydrate left and right dossiers.');
$assert(strpos((string) ($first_duel['explore_url'] ?? ''), 'compare=1') !== false, 'Each duel should point to an Explorer comparison URL.');

// 6. Explorer 2.11.0 markup contracts (Duel Bars, Span Axis, Timeline Stage, Random Duel, Quick Peek)
$render_cmp = new ReflectionMethod('AAT_Explorer', 'render_comparison');
$render_cmp->setAccessible(true);
$compare_html = (string) $render_cmp->invoke(
    null,
    array(
        array(
            'id' => 'nm0000658', 'kind' => 'person', 'name' => 'Meryl Streep',
            'wins' => 3, 'nominations' => 21, 'ceremonies' => 21,
            'first_ceremony' => array('ceremony' => 51, 'label' => '51st', 'year_label' => '1978'),
            'last_ceremony' => array('ceremony' => 90, 'label' => '90th', 'year_label' => '2017'),
            'url' => 'https://example.test/oscars/name/nm0000658/',
        ),
        array(
            'id' => 'nm0000031', 'kind' => 'person', 'name' => 'Katharine Hepburn',
            'wins' => 4, 'nominations' => 12, 'ceremonies' => 12,
            'first_ceremony' => array('ceremony' => 6, 'label' => '6th', 'year_label' => '1932/33'),
            'last_ceremony' => array('ceremony' => 54, 'label' => '54th', 'year_label' => '1981'),
            'url' => 'https://example.test/oscars/name/nm0000031/',
        ),
    ),
    array('entity' => array('nm0000658', 'nm0000031'), 'compare' => true)
);
$assert(strpos($compare_html, 'lle-duel-bars') !== false, 'Explorer comparison should render Tale-of-the-Tape duel bars.');
$assert(strpos($compare_html, 'lle-span-axis') !== false, 'Explorer comparison should render Career Span Overlap Axis.');
$assert(strpos($compare_html, 'lle-duel-badge') !== false, 'Explorer comparison should award automatic Leader Badges.');

$explorer_source = (string) file_get_contents(dirname(__DIR__) . '/includes/class-aat-explorer.php');
$assert(strpos($explorer_source, 'data-lle-timeline-stage') !== false, 'Explorer page should include the 98-Ceremony Timeline stage.');
$assert(strpos($explorer_source, 'data-lle-random-duel') !== false, 'Explorer page should include the Random Iconic Duel launcher.');
$assert(strpos($explorer_source, 'data-lle-quick-peek') !== false, 'Explorer entity rows should include the Quick Peek trigger.');

if ($failures) {
    fwrite(STDERR, implode("\n", $failures) . "\n");
    exit(1);
}

echo "Oscars Ledger 2.11.0 supercharge runtime passed: {$checks} checks.\n";
