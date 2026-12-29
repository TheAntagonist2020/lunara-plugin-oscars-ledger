<?php
/**
 * Phase 3 AAT_Read_API behavioral runtime test over the full real bundled
 * data/oscars.csv dataset loaded into an in-memory SQLite database.
 *
 * Exercises F10/F12/F13 production SQL queries and API responses:
 *   - entity_summary() (tt\d{6,10}, missing, invalid, missing DB) + lunara_debrief_oscars_summary filter
 *   - search_data() & route_search() (ceremony ordinals/split-years/years, grouped buckets, flat fallback, cache keys)
 *   - route_groups() allowlisted sort=nominations + cache key separation
 *   - All 6 canonical SQL presets (most-wins-film, most-nominated-people, big-five, acting-sweeps, international-milestones, unwon)
 *   - Multi-entity comparison mode (compare=1 OR combined vs default AND shared + cache keys)
 *
 * Run: php tests/read-api-phase3-runtime.php
 */

if (!extension_loaded('pdo_sqlite')) {
    fwrite(STDERR, "pdo_sqlite extension is required for read-api-phase3-runtime.php\n");
    exit(1);
}

define('ABSPATH', __DIR__ . '/');
define('AAT_VERSION', 'test');
define('ARRAY_A', 'ARRAY_A');

$GLOBALS['cache'] = array();
$GLOBALS['transients'] = array();
$GLOBALS['filters'] = array();
$GLOBALS['actions'] = array();

function add_action($hook, $cb, $prio = 10, $args = 1) { $GLOBALS['actions'][$hook][] = $cb; }
function add_filter($hook, $cb, $prio = 10, $args = 1) { $GLOBALS['filters'][$hook][] = $cb; }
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
    public $url_params = array();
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
    public function get_dataset_stamp() { return 'phase3-csv-stamp'; }
    public function get_label_rules_state() { return 'l2'; }
    public function ordinal($n) {
        $n = (int) $n;
        $mod100 = $n % 100;
        if ($mod100 >= 11 && $mod100 <= 13) { return $n . 'th'; }
        $s = array(1 => 'st', 2 => 'nd', 3 => 'rd');
        return $n . ($s[$n % 10] ?? 'th');
    }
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

class SQLite_WPDB_Bridge {
    public $prefix = 'wp_';
    public $pdo;
    public $queries = 0;
    public $suppressed = false;
    public $last_error = '';
    public $fail_next_row = false;

    public function __construct(PDO $pdo) {
        $this->pdo = $pdo;
    }
    public function suppress_errors($suppress = true) {
        $prev = $this->suppressed;
        $this->suppressed = (bool) $suppress;
        return $prev;
    }
    public function esc_like($text) {
        return (string) $text;
    }
    public function prepare($sql, ...$args) {
        if (count($args) === 1 && is_array($args[0])) {
            $args = $args[0];
        }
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
        $this->queries++;
        $stmt = $this->pdo->query($sql);
        return $stmt ? $stmt->fetchAll(PDO::FETCH_ASSOC) : null;
    }
    public function get_row($sql, $output = ARRAY_A) {
        $this->queries++;
        if ($this->fail_next_row) {
            $this->fail_next_row = false;
            $this->last_error = 'Simulated transient DB failure';
            return null;
        }
        $stmt = $this->pdo->query($sql);
        if (!$stmt) { return null; }
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return is_array($row) ? $row : null;
    }
    public function get_var($sql) {
        $this->queries++;
        $stmt = $this->pdo->query($sql);
        if (!$stmt) { return null; }
        $val = $stmt->fetchColumn();
        return $val === false ? null : $val;
    }
}

// Build in-memory SQLite mirror of canonical Oscars reporting schema populated from data/oscars.csv.
$pdo = new PDO('sqlite::memory:');
$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
$pdo->sqliteCreateFunction('CONCAT', function (...$parts) {
    return implode('', array_map(static function ($v) { return (string) $v; }, $parts));
});
$pdo->sqliteCreateFunction('FLOOR', function ($v) {
    return (int) floor((float) $v);
}, 1);

$pdo->exec("
CREATE TABLE wp_academy_awards (
    id INTEGER PRIMARY KEY,
    ceremony INTEGER,
    year TEXT,
    class TEXT,
    canonical_category TEXT,
    category TEXT,
    film TEXT,
    film_id TEXT,
    name TEXT,
    nominees TEXT,
    nominee_ids TEXT,
    winner INTEGER,
    detail TEXT,
    note TEXT,
    citation TEXT
);
CREATE TABLE wp_aat_ceremonies (
    ceremony INTEGER PRIMARY KEY,
    year_label TEXT,
    ceremony_label TEXT,
    sort_year INTEGER
);
CREATE TABLE wp_aat_categories (
    category_slug TEXT PRIMARY KEY,
    canonical_category TEXT,
    display_category TEXT,
    award_class TEXT
);
CREATE TABLE wp_aat_entities (
    entity_id TEXT PRIMARY KEY,
    entity_type TEXT,
    label TEXT,
    sort_label TEXT
);
CREATE TABLE wp_aat_award_facts (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    source_award_id INTEGER UNIQUE,
    ceremony INTEGER,
    year_label TEXT,
    category_slug TEXT,
    winner INTEGER,
    official INTEGER NOT NULL DEFAULT 1,
    film_entity_id TEXT,
    primary_entity_id TEXT,
    primary_label TEXT
);
CREATE TABLE wp_aat_award_nominees (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    source_award_id INTEGER,
    ceremony INTEGER,
    category_slug TEXT,
    entity_id TEXT,
    entity_type TEXT,
    entity_label TEXT,
    nominee_ordinal INTEGER,
    is_primary INTEGER,
    winner INTEGER
);
CREATE TABLE wp_aat_ceremony_stats (
    ceremony INTEGER PRIMARY KEY,
    year_label TEXT,
    nominations INTEGER,
    wins INTEGER,
    categories_total INTEGER
);
CREATE TABLE wp_aat_category_stats (
    category_slug TEXT PRIMARY KEY,
    canonical_category TEXT,
    nominations INTEGER,
    wins INTEGER,
    ceremonies INTEGER,
    first_ceremony INTEGER,
    last_ceremony INTEGER
);
CREATE TABLE wp_aat_entity_stats (
    entity_id TEXT PRIMARY KEY,
    entity_type TEXT,
    label TEXT,
    nominations INTEGER,
    wins INTEGER,
    ceremonies INTEGER,
    first_ceremony INTEGER,
    last_ceremony INTEGER
);
CREATE INDEX idx_facts_cat ON wp_aat_award_facts(category_slug);
CREATE INDEX idx_facts_film ON wp_aat_award_facts(film_entity_id);
CREATE INDEX idx_facts_ceremony ON wp_aat_award_facts(ceremony);
CREATE INDEX idx_nom_award ON wp_aat_award_nominees(source_award_id, entity_id);
CREATE INDEX idx_nom_type ON wp_aat_award_nominees(entity_type, entity_id);
CREATE INDEX idx_ent_type ON wp_aat_entities(entity_type, sort_label);
");

function aat_test_sort_label($label) {
    $v = strtolower((string) $label);
    $v = str_replace('&', ' and ', $v);
    $v = preg_replace('/[^a-z0-9]+/', ' ', $v);
    return trim((string) preg_replace('/\s+/', ' ', (string) $v));
}

$csv_path = dirname(__DIR__) . '/data/oscars.csv';
$fh = fopen($csv_path, 'r');
if (!$fh) {
    fwrite(STDERR, "Could not open data/oscars.csv\n");
    exit(1);
}
$header = fgetcsv($fh, 0, "\t", '"', '');

$pdo->beginTransaction();
$ins_master = $pdo->prepare('INSERT INTO wp_academy_awards VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)');
$ins_fact = $pdo->prepare('INSERT INTO wp_aat_award_facts (source_award_id, ceremony, year_label, category_slug, winner, official, film_entity_id, primary_entity_id, primary_label) VALUES (?,?,?,?,?,?,?,?,?)');
$ins_nom = $pdo->prepare('INSERT INTO wp_aat_award_nominees (source_award_id, ceremony, category_slug, entity_id, entity_type, entity_label, nominee_ordinal, is_primary, winner) VALUES (?,?,?,?,?,?,?,?,?)');

$ceremonies = array();
$categories = array();
$entities = array();
$entity_awards = array();
$ceremony_stats = array();
$category_stats = array();

$row_id = 0;
while (($cols = fgetcsv($fh, 0, "\t", '"', '')) !== false) {
    if (count($cols) < 11) { continue; }
    $row_id++;
    $ceremony = (int) $cols[0];
    $year = trim((string) $cols[1]);
    $class = trim((string) $cols[2]);
    $canon = trim((string) $cols[3]);
    $cat = trim((string) $cols[4]);
    $film = trim((string) $cols[5]);
    $film_id_raw = trim((string) $cols[6]);
    $name = trim((string) $cols[7]);
    $nominees = trim((string) $cols[8]);
    $nominee_ids = trim((string) $cols[9]);
    $winner = strtolower(trim((string) $cols[10])) === 'true' ? 1 : 0;
    $detail = trim((string) ($cols[11] ?? ''));
    $note = trim((string) ($cols[12] ?? ''));
    $citation = trim((string) ($cols[13] ?? ''));
    $official = $winner || strpos($note, 'THIS IS NOT AN OFFICIAL NOMINATION') === false ? 1 : 0;

    $slug = sanitize_title($canon !== '' ? $canon : $cat);
    $sort_year = preg_match('/(\d{4})/', $year, $ym) ? (int) $ym[1] : 0;

    if (!isset($ceremonies[$ceremony])) {
        $ceremonies[$ceremony] = array($ceremony, $year, $ceremony . 'th', $sort_year);
        $ceremony_stats[$ceremony] = array('year' => $year, 'n' => 0, 'w' => 0, 'cats' => array());
    }
    $ceremony_stats[$ceremony]['n'] += $official;
    $ceremony_stats[$ceremony]['w'] += $winner;
    $ceremony_stats[$ceremony]['cats'][$slug] = true;

    if (!isset($categories[$slug])) {
        $categories[$slug] = array($slug, $canon, $canon, $class);
        $category_stats[$slug] = array('canon' => $canon, 'n' => 0, 'w' => 0, 'ceremonies' => array());
    }
    $category_stats[$slug]['n'] += $official;
    $category_stats[$slug]['w'] += $winner;
    $category_stats[$slug]['ceremonies'][$ceremony] = true;

    $film_ids = array();
    $film_labels = $film !== '' ? array_map('trim', explode('|', $film)) : array();
    foreach (array_filter(array_map('trim', explode('|', $film_id_raw)), 'strlen') as $idx => $fid) {
        $fid = strtolower($fid);
        if (preg_match('/^tt\d{6,10}$/', $fid)) {
            $film_ids[] = $fid;
            $flabel = $film_labels[$idx] ?? ($film_labels[0] ?? $film);
            if (!isset($entities[$fid]) && $flabel !== '') {
                $entities[$fid] = array('type' => 'title', 'label' => $flabel);
            }
            $entity_awards[$fid][$row_id] = array('n' => $official, 'w' => $winner, 'c' => $ceremony);
        }
    }
    $primary_film_id = $film_ids[0] ?? '';

    $ins_master->execute(array($row_id, $ceremony, $year, $class, $canon, $cat, $film, $film_id_raw, $name, $nominees, $nominee_ids, $winner, $detail, $note, $citation));
    $ins_fact->execute(array($row_id, $ceremony, $year, $slug, $winner, $official, $primary_film_id, $primary_film_id, $film));

    $nom_labels = $nominees !== '' ? array_map('trim', explode('|', $nominees)) : array();
    $nom_slots = $nominee_ids !== '' ? array_map('trim', explode('|', $nominee_ids)) : array();
    $ord = 0;
    $seen_nom_on_row = array();
    foreach ($nom_slots as $idx => $slot) {
        $slot_label = $nom_labels[$idx] ?? ($nom_labels[0] ?? $name);
        foreach (explode(',', $slot) as $tok) {
            $tok = strtolower(trim($tok));
            if (!preg_match('/^(nm|co)\d{6,10}$/', $tok) || isset($seen_nom_on_row[$tok])) {
                continue;
            }
            $seen_nom_on_row[$tok] = true;
            $etype = strpos($tok, 'co') === 0 ? 'company' : 'name';
            if (!isset($entities[$tok]) && $slot_label !== '') {
                $entities[$tok] = array('type' => $etype, 'label' => $slot_label);
            }
            $entity_awards[$tok][$row_id] = array('n' => $official, 'w' => $winner, 'c' => $ceremony);
            $ins_nom->execute(array($row_id, $ceremony, $slug, $tok, $etype, $entities[$tok]['label'] ?? $slot_label, $ord, $ord === 0 ? 1 : 0, $winner));
            $ord++;
        }
    }
}
fclose($fh);

$ins_cer = $pdo->prepare('INSERT INTO wp_aat_ceremonies VALUES (?,?,?,?)');
foreach ($ceremonies as $c) { $ins_cer->execute($c); }
$ins_cstats = $pdo->prepare('INSERT INTO wp_aat_ceremony_stats VALUES (?,?,?,?,?)');
foreach ($ceremony_stats as $c => $st) { $ins_cstats->execute(array($c, $st['year'], $st['n'], $st['w'], count($st['cats']))); }

$ins_cat = $pdo->prepare('INSERT INTO wp_aat_categories VALUES (?,?,?,?)');
foreach ($categories as $cat) { $ins_cat->execute($cat); }
$ins_catstats = $pdo->prepare('INSERT INTO wp_aat_category_stats VALUES (?,?,?,?,?,?,?)');
foreach ($category_stats as $slug => $st) {
    $cnums = array_keys($st['ceremonies']);
    $ins_catstats->execute(array($slug, $st['canon'], $st['n'], $st['w'], count($cnums), min($cnums), max($cnums)));
}

$ins_ent = $pdo->prepare('INSERT INTO wp_aat_entities VALUES (?,?,?,?)');
$ins_estats = $pdo->prepare('INSERT INTO wp_aat_entity_stats VALUES (?,?,?,?,?,?,?,?)');
foreach ($entities as $eid => $info) {
    $awards = $entity_awards[$eid] ?? array();
    $n = array_sum(array_column($awards, 'n'));
    $w = 0;
    $cset = array();
    foreach ($awards as $aw) {
        $w += $aw['w'];
        $cset[$aw['c']] = true;
    }
    $cnums = $cset ? array_keys($cset) : array(0);
    $ins_ent->execute(array($eid, $info['type'], $info['label'], aat_test_sort_label($info['label'])));
    $ins_estats->execute(array($eid, $info['type'], $info['label'], $n, $w, count($cset), min($cnums), max($cnums)));
}

// Add synthetic 6-digit and 10-digit title entities strictly to verify widened tt\d{6,10} acceptance in entity_summary().
$ins_ent->execute(array('tt012345', 'title', 'Six Digit Classic', 'six digit classic'));
$ins_estats->execute(array('tt012345', 'title', 'Six Digit Classic', 2, 1, 1, 5, 5));
$ins_ent->execute(array('tt1234567890', 'title', 'Ten Digit Future', 'ten digit future'));
$ins_estats->execute(array('tt1234567890', 'title', 'Ten Digit Future', 3, 2, 1, 98, 98));
$pdo->commit();

$wpdb = new SQLite_WPDB_Bridge($pdo);
require dirname(__DIR__) . '/includes/class-aat-read-api.php';

$checks = 0;
$failures = array();
$assert = function ($cond, $msg) use (&$checks, &$failures) {
    $checks++;
    if (!$cond) { $failures[] = $msg; }
};

// 1. Schema version & init filter registration.
$assert(AAT_Read_API::RESPONSE_SCHEMA >= 2, 'RESPONSE_SCHEMA must be bumped to 2 or higher.');
AAT_Read_API::init();
$assert(!empty($GLOBALS['filters']['lunara_debrief_oscars_summary']), 'init() must register lunara_debrief_oscars_summary filter.');

// 2. entity_summary() & filter_debrief_oscars_summary().
$titanic = AAT_Read_API::entity_summary('TT0120338');
$assert($titanic === array('available' => true, 'nominations' => 14, 'wins' => 11, 'ceremonies' => 1, 'url' => 'https://example.test/oscars/title/tt0120338/'), 'Titanic entity_summary must match canonical counts: ' . json_encode($titanic));

$six = AAT_Read_API::entity_summary('tt012345');
$assert($six['available'] === true && $six['nominations'] === 2 && $six['wins'] === 1, '6-digit IMDb title ID must be accepted by entity_summary().');
$ten = AAT_Read_API::entity_summary('tt1234567890');
$assert($ten['available'] === true && $ten['nominations'] === 3 && $ten['wins'] === 2, '10-digit IMDb title ID must be accepted by entity_summary().');

foreach (array('tt9999999', 'nm0000658', 'tt12345', 'bad-id', '') as $bad) {
    $res = AAT_Read_API::entity_summary($bad);
    $assert($res === array('available' => false, 'nominations' => 0, 'wins' => 0, 'ceremonies' => 0, 'url' => ''), "Invalid/missing ID {$bad} must return empty fallback.");
}
$via_filter = AAT_Read_API::filter_debrief_oscars_summary(null, 'tt0120338');
$assert($via_filter['available'] === true && $via_filter['wins'] === 11, 'filter_debrief_oscars_summary resolves null input via entity_summary().');
$passthrough = array('available' => false, 'nominations' => 0, 'wins' => 0, 'ceremonies' => 0, 'url' => '');
$assert(AAT_Read_API::filter_debrief_oscars_summary($passthrough, 'tt0120338') === $passthrough, 'filter_debrief_oscars_summary passes through an already-resolved summary.');

// Unavailable $wpdb safety.
$saved_wpdb = $wpdb;
$wpdb = null;
$assert(AAT_Read_API::entity_summary('tt0120338')['available'] === false, 'entity_summary() must safely return unavailable when $wpdb is null.');
$assert(AAT_Read_API::search_data('Titanic')['results'] === array(), 'search_data() must safely return empty array when $wpdb is null.');
$wpdb = $saved_wpdb;

// 3. search_data() & route_search(): ceremony ordinals, split-years, years, grouped buckets, cache keys.
foreach (array('96th' => '96', '96th Academy Awards' => '96', 'The 96th Oscars' => '96', 'Oscars 96' => '96', '96' => '96', '1st' => '1', '1927/28' => '1', '1996' => '69') as $query => $expected_c) {
    $sd = AAT_Read_API::search_data($query, 10, true);
    $ceremonies_found = array_column($sd['groups']['ceremonies'] ?? array(), 'id');
    $assert(in_array($expected_c, $ceremonies_found, true), "search_data('{$query}') must match ceremony {$expected_c}; got " . json_encode($ceremonies_found));
    $first_c = $sd['groups']['ceremonies'][0] ?? array();
    $assert(isset($first_c['nominations'], $first_c['wins'], $first_c['url'], $first_c['image'], $first_c['explore']) && $first_c['nominations'] > 0, "Ceremony search item for '{$query}' must carry uniform stats & links.");
}
$film1917 = AAT_Read_API::search_data('1917', 10, true);
$assert(empty($film1917['groups']['ceremonies']), "Query '1917' must not falsely match a ceremony.");
$assert(!empty($film1917['groups']['films']), "Query '1917' must match the film in groups.films.");

$warner = AAT_Read_API::search_data('Warner', 10, true);
$assert(!empty($warner['groups']['studios']), "Query 'Warner' must return company matches under groups.studios without starvation.");
$assert(($warner['groups']['studios'][0]['type'] ?? '') === 'company', "Studios bucket items must retain canonical type 'company'.");
$assert(!empty($warner['results']), "Grouped search must keep backward-compatible flat results.");

$cat_search = AAT_Read_API::search_data('Cinematography', 10, true);
$assert(($cat_search['groups']['categories'][0]['id'] ?? '') === 'cinematography', 'Prefix category match must rank first.');

$short_search = AAT_Read_API::search_data('a', 10, true);
$assert($short_search['results'] === array() && isset($short_search['groups']), 'search_data() on <2 chars must return safe empty structure, never WP_Error.');

$req_g1 = AAT_Read_API::route_search(new WP_REST_Request(array('q' => 'Warner', 'limit' => '8', 'grouped' => '1')))->get_data();
$req_g0 = AAT_Read_API::route_search(new WP_REST_Request(array('q' => 'Warner', 'limit' => '8', 'grouped' => '0')))->get_data();
$assert(isset($req_g1['groups']) && !isset($req_g0['groups']), 'route_search grouped=1 vs grouped=0 must differentiate response shape and cache key.');
$assert(is_wp_error(AAT_Read_API::route_search(new WP_REST_Request(array('q' => 'Warner', 'grouped' => 'maybe')))), 'Invalid grouped param must return 400 WP_Error.');

// 4. Allowlisted sort=nominations on /groups + cache key separation.
$by_wins = AAT_Read_API::route_groups(new WP_REST_Request(array('by' => 'person', 'sort' => 'wins', 'per_page' => '5')))->get_data();
$by_noms = AAT_Read_API::route_groups(new WP_REST_Request(array('by' => 'person', 'sort' => 'nominations', 'per_page' => '5')))->get_data();
$assert($by_wins['sort'] === 'wins' && $by_noms['sort'] === 'nominations', '/groups must echo effective sort.');
$assert(($by_noms['items'][0]['value'] ?? '') === 'nm0000370' && ($by_noms['items'][1]['value'] ?? '') === 'nm0002354', 'sort=nominations must rank Walt Disney (64N) #1 and John Williams (54N) #2; got ' . json_encode(array_slice($by_noms['items'], 0, 2)));
$assert(($by_wins['items'][1]['value'] ?? '') !== 'nm0002354', 'sort=wins must rank by wins first (distinct from sort=nominations cache key).');
$assert(is_wp_error(AAT_Read_API::route_groups(new WP_REST_Request(array('by' => 'person', 'sort' => 'random')))), 'Disallowed sort on /groups must return 400 WP_Error.');

// 4b. The groups without their number, and the number without the groups.
$groups = function ($params) { return AAT_Read_API::route_groups(new WP_REST_Request($params))->get_data(); };
foreach (array(
    array('by' => 'film'), array('by' => 'person', 'decade' => '1970'), array('by' => 'company', 'winner' => '1'), array('by' => 'category', 'class' => 'Acting'), array('by' => 'ceremony', 'entity' => 'nm0000658'),
    array('by' => 'film', 'preset' => 'big-five'), array('by' => 'person', 'preset' => 'unwon'), array('by' => 'category', 'preset' => 'unwon'), array('by' => 'film', 'decade' => '1970', 'winner' => '1', 'category' => 'directing'),
) as $list) {
    $named = json_encode($list);
    $whole = $groups($list);
    $assert($whole['total'] > 0 && count($whole['items']) === min(25, $whole['total']), "$named: the whole answer has a number and groups.");
    $total = $groups($list + array('only' => 'total'));
    $assert($total['total'] === $whole['total'] && $total['items'] === array(), "$named: only=total gives the same number, and no groups.");
    $items = $groups($list + array('only' => 'items', 'per_page' => '10'));
    $assert($items['items'] === array_slice($whole['items'], 0, 10) && $items['total'] === ($whole['total'] < 10 ? $whole['total'] : null), "$named: only=items gives the same groups, and a number only when the list ends there.");
    // Pages of another length cut the same list, also the last page and the one after it.
    $assert($groups($list + array('per_page' => '10', 'page' => '3'))['items'] === array_slice($groups($list + array('per_page' => '100'))['items'], 20, 10), "$named: a short page is a part of the long one.");
    $end = $groups($list + array('per_page' => '7', 'page' => (string) ceil($whole['total'] / 7)));
    $assert($end['total'] === $whole['total'] && count($end['items']) === ($whole['total'] % 7 ?: 7), "$named: the last page knows the number of the whole list.");
    $after = $groups($list + array('per_page' => '7', 'page' => (string) (ceil($whole['total'] / 7) + 1)));
    $assert($after['total'] === $whole['total'] && $after['items'] === array(), "$named: a page after the last one is empty, and the number stays.");
}
$assert(is_wp_error(AAT_Read_API::route_groups(new WP_REST_Request(array('by' => 'film', 'only' => 'pages')))), 'Another word for only= is an error.');

// 5. All 6 canonical SQL presets verified over real data/oscars.csv.
// Preset 1: most-wins-film
$mwf = AAT_Read_API::route_groups(new WP_REST_Request(array('preset' => 'most-wins-film', 'by' => 'film', 'per_page' => '5')))->get_data();
$top3_mwf = array_column(array_slice($mwf['items'], 0, 3), 'wins');
$assert($top3_mwf === array(11, 11, 11), 'most-wins-film top 3 must have 11 wins each (Titanic, Ben-Hur, Return of the King).');
$titanic_item = null;
foreach ($mwf['items'] as $it) { if ($it['value'] === 'tt0120338') { $titanic_item = $it; } }
$assert($titanic_item !== null && $titanic_item['nominations'] === 14 && $titanic_item['wins'] === 11, 'most-wins-film must preserve true total nominations (Titanic 14N/11W, not 11N/11W).');
$assert($mwf['total'] < 2000 && $mwf['total'] > 1000, 'most-wins-film total must count only winning films (' . $mwf['total'] . ').');

// Preset 2: most-nominated-people
$mnp = AAT_Read_API::route_groups(new WP_REST_Request(array('preset' => 'most-nominated-people', 'by' => 'person', 'per_page' => '5')))->get_data();
$assert($mnp['sort'] === 'nominations' && ($mnp['items'][0]['value'] ?? '') === 'nm0000370', 'most-nominated-people must default to nominations sort with Walt Disney #1.');

// Preset 3: big-five (exact 3 films, zero hardcoded IDs!)
$bf = AAT_Read_API::route_groups(new WP_REST_Request(array('preset' => 'big-five', 'by' => 'film', 'per_page' => '25')))->get_data();
$bf_ids = array_column($bf['items'], 'value');
sort($bf_ids);
$assert($bf['total'] === 3 && $bf_ids === array('tt0025316', 'tt0073486', 'tt0102926'), 'big-five SQL preset must return exact 3 Big Five winners: got ' . json_encode($bf_ids));

// Preset 4: acting-sweeps (exact 16 films, top 3 have 3 acting wins each)
$as = AAT_Read_API::route_groups(new WP_REST_Request(array('preset' => 'acting-sweeps', 'by' => 'film', 'per_page' => '25')))->get_data();
$assert($as['total'] === 16, 'acting-sweeps SQL preset must return exact 16 films; got ' . $as['total']);
$as_top3_wins = array_column(array_slice($as['items'], 0, 3), 'wins');
$assert($as_top3_wins === array(3, 3, 3), 'acting-sweeps top 3 must be the 3-acting-win films (Network, Streetcar, EEAAO); got ' . json_encode(array_slice($as['items'], 0, 3)));

// Preset 5: international-milestones
$intl_wins = AAT_Read_API::route_nominations(new WP_REST_Request(array('preset' => 'international-milestones', 'winner' => '1', 'per_page' => '5')))->get_data();
$intl_all = AAT_Read_API::route_nominations(new WP_REST_Request(array('preset' => 'international-milestones', 'per_page' => '5')))->get_data();
$assert($intl_wins['total'] === 77 && $intl_all['total'] === 357, 'international-milestones must return 77 wins / 357 nominations across Ceremonies 21-98; got ' . $intl_wins['total'] . '/' . $intl_all['total']);

// Preset 6: unwon (by=person, by=film, and nominations view)
$unwon_people = AAT_Read_API::route_groups(new WP_REST_Request(array('preset' => 'unwon', 'by' => 'person', 'per_page' => '25')))->get_data();
$assert($unwon_people['sort'] === 'nominations', 'unwon must default to nominations sort.');
$assert(($unwon_people['items'][0]['value'] ?? '') === 'nm0751169' && ($unwon_people['items'][0]['nominations'] ?? 0) === 16 && ($unwon_people['items'][0]['wins'] ?? -1) === 0, 'unwon by=person #1 must be Greg P. Russell (16N/0W); got ' . json_encode($unwon_people['items'][0] ?? null));
foreach ($unwon_people['items'] as $up) {
    $assert($up['wins'] === 0, 'Every unwon person must have 0 wins: ' . ($up['value'] ?? ''));
    $assert(!in_array($up['value'], array('nm0000658', 'nm0002354', 'nm0000370'), true), 'Winners like Meryl Streep/John Williams/Walt Disney must NEVER appear in unwon.');
}
$unwon_films = AAT_Read_API::route_groups(new WP_REST_Request(array('preset' => 'unwon', 'by' => 'film', 'per_page' => '10')))->get_data();
$assert(($unwon_films['items'][0]['nominations'] ?? 0) === 11 && ($unwon_films['items'][0]['wins'] ?? -1) === 0, 'unwon by=film top entry must have 11N/0W (The Color Purple / The Turning Point).');
$unwon_noms = AAT_Read_API::route_nominations(new WP_REST_Request(array('preset' => 'unwon', 'per_page' => '25')))->get_data();
$assert($unwon_noms['total'] > 0 && $unwon_noms['wins'] === 0, 'unwon nominations view must return only nominations of 0-win films.');

$assert(is_wp_error(AAT_Read_API::route_groups(new WP_REST_Request(array('preset' => 'not-a-preset', 'by' => 'film')))), 'Unknown preset must return 400 WP_Error.');

// 6. Multi-entity comparison mode (compare=1 OR vs default AND + cache key differentiation).
$shared = AAT_Read_API::route_nominations(new WP_REST_Request(array('entity' => 'nm0000658,nm0000370')))->get_data();
$combined = AAT_Read_API::route_nominations(new WP_REST_Request(array('entity' => 'nm0000658,nm0000370', 'compare' => '1')))->get_data();
$assert($shared['total'] === 0 && !isset($shared['filters']->compare), 'Default entity=a,b must preserve AND intersection semantics (0 shared between Streep & Disney).');
$assert($combined['total'] === 85 && ($combined['filters']->compare ?? 0) === 1, 'compare=1 must use OR union semantics (21 + 64 = 85 combined for Streep + Disney); got ' . $combined['total']);
$single_cmp = AAT_Read_API::route_nominations(new WP_REST_Request(array('entity' => 'nm0000658', 'compare' => '1')))->get_data();
$assert(!isset($single_cmp['filters']->compare), 'compare=1 with <2 entities must canonicalize to false and omit compare from public_filters.');
$assert(is_wp_error(AAT_Read_API::route_nominations(new WP_REST_Request(array('entity' => 'nm0000658,nm0000370', 'compare' => 'invalid')))), 'Invalid compare value must return 400 WP_Error.');

// 7. Regression: preset=unwon enforces career-wide 0 wins under secondary filters & /nominations?entity=...
$unwon_2020_people = AAT_Read_API::route_groups(new WP_REST_Request(array('preset' => 'unwon', 'by' => 'person', 'decade' => '2020', 'per_page' => '50')))->get_data();
foreach ($unwon_2020_people['items'] as $u20) {
    $assert(!in_array($u20['value'], array('nm0000658', 'nm0002354', 'nm0000370'), true), 'Career winners must NEVER leak into preset=unwon&decade=2020: ' . ($u20['value'] ?? ''));
}
$unwon_streep_noms = AAT_Read_API::route_nominations(new WP_REST_Request(array('preset' => 'unwon', 'entity' => 'nm0000658')))->get_data();
$assert($unwon_streep_noms['total'] === 0, 'preset=unwon&entity=nm0000658 must return 0 nominations for career winner Meryl Streep.');
$unwon_russell_noms = AAT_Read_API::route_nominations(new WP_REST_Request(array('preset' => 'unwon', 'entity' => 'nm0751169')))->get_data();
$assert($unwon_russell_noms['total'] === 16, 'preset=unwon&entity=nm0751169 must preserve Greg P. Russell nominations even across winning films.');

// 8. Regression: entity_summary DB error must not poison cache for subsequent healthy reads.
$wpdb->fail_next_row = true;
$bad_summary = AAT_Read_API::entity_summary('tt0073486');
$good_summary = AAT_Read_API::entity_summary('tt0073486');
$assert($bad_summary['available'] === false && $good_summary['available'] === true && $good_summary['nominations'] === 9 && $good_summary['wins'] === 5, 'entity_summary transient DB failure must not cache poisoned empty result.');

if (!empty($failures)) {
    fwrite(STDERR, "Read API Phase 3 runtime failed:\n- " . implode("\n- ", $failures) . "\n");
    exit(1);
}
echo "Read API Phase 3 runtime passed: {$checks} checks over {$row_id} real Oscars rows.\n";
