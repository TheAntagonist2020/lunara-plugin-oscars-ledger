<?php
/**
 * F26 behavioral runtime test for AAT_Read_API::homepage_showcase_data(),
 * AAT_Read_API::head_to_head_data(), GET /lunara-ledger/v1/showcase,
 * GET /lunara-ledger/v1/compare, AAT_Ledger_Media 6..10 digit parity,
 * POSTER_SIZES['home-strip'], get_person_visual_package() TMDB portrait bounds,
 * and Unison #1 / #3 / #4 enforcement.
 *
 * Run: php tests/read-api-showcase-compare-runtime.php
 */

if (!extension_loaded('pdo_sqlite')) {
    fwrite(STDERR, "pdo_sqlite extension is required for read-api-showcase-compare-runtime.php\n");
    exit(1);
}

$root = dirname(__DIR__);
$main_src = (string) file_get_contents($root . '/academy-awards-table.php');

function extract_const_src($source, $name) {
    $start = strpos($source, '    const ' . $name . ' ');
    if ($start === false) {
        throw new RuntimeException('Missing const ' . $name);
    }
    $out = '';
    $depth = 0;
    foreach (token_get_all('<?php ' . substr($source, $start)) as $token) {
        if (is_array($token)) {
            if ($token[0] !== T_OPEN_TAG) {
                $out .= $token[1];
            }
            continue;
        }
        $out .= $token;
        if ($token === '(' || $token === '[') {
            ++$depth;
        }
        if ($token === ')' || $token === ']') {
            --$depth;
        }
        if ($token === ';' && $depth === 0) {
            return $out . "\n";
        }
    }
    throw new RuntimeException('Unclosed const ' . $name);
}

function extract_method_src($source, $name) {
    if (!preg_match('/\n\s*(?:public|private|protected) function ' . preg_quote($name, '/') . '\(/', $source, $m, PREG_OFFSET_CAPTURE)) {
        throw new RuntimeException('Missing method ' . $name);
    }
    $tokens = token_get_all('<?php ' . substr($source, $m[0][1]));
    $out = '';
    $depth = 0;
    $opened = false;
    foreach ($tokens as $token) {
        if (is_array($token)) {
            if ($token[0] !== T_OPEN_TAG) {
                $out .= $token[1];
            }
            continue;
        }
        $out .= $token;
        if ($token === '{') {
            ++$depth;
            $opened = true;
        }
        if ($token === '}' && --$depth === 0 && $opened) {
            return $out . "\n";
        }
    }
    throw new RuntimeException('Unclosed method ' . $name);
}

define('ABSPATH', __DIR__ . '/');
define('AAT_VERSION', 'test');
define('AAT_PLUGIN_DIR', $root . '/');
define('AAT_PLUGIN_URL', 'https://example.test/wp-content/plugins/academy-awards-table/');
define('ARRAY_A', 'ARRAY_A');
define('HOUR_IN_SECONDS', 3600);

$GLOBALS['cache'] = array();
$GLOBALS['transients'] = array();
$GLOBALS['filters'] = array();
$GLOBALS['actions'] = array();
$GLOBALS['rest_routes'] = array();
$GLOBALS['options'] = array('aat_explorer_snapshots' => 'off', 'aat_explorer_snapshot_revision' => 'rev-1');
$GLOBALS['attachment_meta'] = array();
$GLOBALS['attachment_urls'] = array();
$GLOBALS['tmdb_titles'] = array();
$GLOBALS['tmdb_people'] = array();
$GLOBALS['person_local_attachments'] = array();
$GLOBALS['enable_cdn'] = false;

function add_action($hook, $cb, $prio = 10, $args = 1) { $GLOBALS['actions'][$hook][] = $cb; }
function add_filter($hook, $cb, $prio = 10, $args = 1) { $GLOBALS['filters'][$hook][$prio][] = array($cb, $args); return true; }
function remove_filter($hook, $cb, $prio = 10) {
    if (empty($GLOBALS['filters'][$hook][$prio])) {
        return false;
    }
    foreach ($GLOBALS['filters'][$hook][$prio] as $i => $entry) {
        if ($entry[0] === $cb) {
            unset($GLOBALS['filters'][$hook][$prio][$i]);
            return true;
        }
    }
    return false;
}
function apply_filters($hook, $value) {
    $args = func_get_args();
    array_shift($args);
    if (empty($GLOBALS['filters'][$hook])) {
        return $value;
    }
    ksort($GLOBALS['filters'][$hook]);
    foreach ($GLOBALS['filters'][$hook] as $entries) {
        foreach ($entries as $entry) {
            $args[0] = $value;
            $value = call_user_func_array($entry[0], array_slice($args, 0, $entry[1]));
        }
    }
    return $value;
}
function wp_cache_get($key, $group = '') { return $GLOBALS['cache'][$group . ':' . $key] ?? false; }
function wp_cache_set($key, $value, $group = '', $ttl = 0) { $GLOBALS['cache'][$group . ':' . $key] = $value; return true; }
function get_transient($key) { return $GLOBALS['transients'][$key] ?? false; }
function set_transient($key, $value, $ttl = 0) { $GLOBALS['transients'][$key] = $value; return true; }
function get_option($key, $default = false) { return array_key_exists($key, $GLOBALS['options']) ? $GLOBALS['options'][$key] : $default; }
function update_option($key, $value, $autoload = null) { $GLOBALS['options'][$key] = $value; return true; }
function wp_json_encode($value) { return json_encode($value); }
function wp_strip_all_tags($text) { return trim(strip_tags((string) $text)); }
function sanitize_text_field($v) { return trim(strip_tags((string) $v)); }
function sanitize_title($title) {
    $title = strtolower(trim((string) $title));
    $title = preg_replace('/[^a-z0-9]+/', '-', $title);
    return trim((string) $title, '-');
}
function wp_unslash($v) { return $v; }
function wp_list_pluck($list, $field) { return array_column((array) $list, $field); }
function home_url($path = '') { return 'https://example.test' . $path; }
function rest_url($path = '') { return 'https://example.test/wp-json/' . ltrim((string) $path, '/'); }
function trailingslashit($v) { return rtrim((string) $v, '/') . '/'; }
function esc_html($v) { return htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8'); }
function esc_attr($v) { return esc_html($v); }
function esc_url($v) { return esc_html($v); }
function __($v, $d = '') { return $v; }
function _n($s, $p, $n) { return (int) $n === 1 ? $s : $p; }
function number_format_i18n($n) { return number_format((float) $n); }
function get_query_var($k) { return false; }
function add_query_arg($args, $url) { return $url . '?' . http_build_query($args); }
function wp_get_upload_dir() { return array('baseurl' => 'https://example.test/wp-content/uploads'); }
function wp_attachment_is_image($aid) { return isset($GLOBALS['attachment_meta'][(int) $aid]); }
function wp_get_attachment_metadata($aid) { return $GLOBALS['attachment_meta'][(int) $aid] ?? false; }
function wp_get_attachment_image_url($aid, $size = 'medium') {
    $meta = $GLOBALS['attachment_meta'][(int) $aid] ?? null;
    if (!is_array($meta) || empty($meta['file'])) {
        return false;
    }
    return 'https://example.test/wp-content/uploads/' . ltrim((string) $meta['file'], '/');
}
function wp_get_attachment_image_src($aid, $size = 'medium') {
    $meta = $GLOBALS['attachment_meta'][(int) $aid] ?? null;
    if (!is_array($meta) || empty($meta['file'])) {
        return false;
    }
    $url = wp_get_attachment_image_url($aid, $size);
    $w = (int) ($meta['width'] ?? 0);
    $h = (int) ($meta['height'] ?? 0);
    if ($size === 'medium' && $w > 200) {
        $h = $w > 0 ? (int) round($h * 200 / $w) : 0;
        $w = 200;
    } elseif ($size === 'medium_large' && $w > 768) {
        $h = $w > 0 ? (int) round($h * 768 / $w) : 0;
        $w = 768;
    }
    return array($url, $w, $h, false);
}
function wp_get_attachment_image_srcset($aid, $size = 'medium', $meta = null) {
    $meta = is_array($meta) ? $meta : wp_get_attachment_metadata($aid);
    if (!is_array($meta) || empty($meta['file']) || empty($meta['width']) || empty($meta['height'])) {
        return false;
    }
    $full_w = (int) $meta['width'];
    $base = 'https://example.test/wp-content/uploads/';
    $sources = array(
        $full_w => array('url' => $base . ltrim((string) $meta['file'], '/'), 'descriptor' => 'w', 'value' => $full_w),
    );
    if (!empty($meta['sizes']) && is_array($meta['sizes'])) {
        foreach ($meta['sizes'] as $sdata) {
            $sw = (int) ($sdata['width'] ?? 0);
            if ($sw > 0 && $sw <= $full_w && !empty($sdata['file'])) {
                $sources[$sw] = array('url' => $base . $sdata['file'], 'descriptor' => 'w', 'value' => $sw);
            }
        }
    }
    $sources = apply_filters('wp_calculate_image_srcset', $sources, array($full_w, (int) $meta['height']), $base . $meta['file'], $meta, $aid);
    if (count($sources) < 2) {
        return false;
    }
    $out = array();
    foreach ($sources as $entry) {
        $out[] = $entry['url'] . ' ' . (int) $entry['value'] . ($entry['descriptor'] ?? 'w');
    }
    return implode(', ', $out);
}
function jetpack_photon_url($url, $args = array(), $scheme = null) {
    if (empty($GLOBALS['enable_cdn'])) {
        return $url;
    }
    $base = 'https://i0.wp.com/' . preg_replace('#^https?://#', '', strtok((string) $url, '?'));
    if (isset($args['resize'])) {
        return $base . '?resize=' . $args['resize'];
    }
    if (isset($args['w'])) {
        return $base . '?w=' . (int) $args['w'];
    }
    return $base;
}
function register_rest_route($ns, $route, $args) {
    $GLOBALS['rest_routes'][$ns . $route] = $args;
}

class WP_REST_Server {
    const READABLE = 'GET';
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
    public function get_error_code() { return $this->code; }
}
function is_wp_error($v) { return $v instanceof WP_Error; }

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

// Extract real media/sizes/person methods from academy-awards-table.php onto our runtime class.
$members = extract_const_src($main_src, 'POSTER_SIZES_DEFAULT')
    . extract_const_src($main_src, 'POSTER_SIZES')
    . extract_const_src($main_src, 'POSTER_SRCSET_WIDTHS')
    . extract_const_src($main_src, 'CARD_BACKDROP_WIDTH')
    . extract_method_src($main_src, 'poster_sizes_for')
    . extract_method_src($main_src, 'add_poster_srcset_widths')
    . extract_method_src($main_src, 'get_attachment_crop_srcset')
    . extract_method_src($main_src, 'get_card_backdrop_image_url')
    . extract_method_src($main_src, 'get_person_visual_package');

// Override image_cdn_callback cleanly so we can toggle CDN on/off mid-run.
$plugin_body = $members . '
    public static $stamp = "showcase-csv-stamp";
    public static $labels = "l2";
    public static function get_instance() { static $i; return $i ??= new self(); }
    public function get_dataset_stamp() { return self::$stamp; }
    public function get_label_rules_state() { return self::$labels; }
    public function get_entity_base_url() { return "https://example.test/oscars/"; }
    public function get_entity_base_slug() { return "oscars"; }
    public function get_ceremonies_index_url() { return "https://example.test/oscars/ceremonies/"; }
    public function get_categories_index_url() { return "https://example.test/oscars/categories/"; }
    public function ordinal($n) {
        $n = (int) $n;
        $mod100 = $n % 100;
        if ($mod100 >= 11 && $mod100 <= 13) { return $n . "th"; }
        $s = array(1 => "st", 2 => "nd", 3 => "rd");
        return $n . ($s[$n % 10] ?? "th");
    }
    public function get_ceremony_url($n) { return "https://example.test/oscars/ceremony/" . (int) $n . "/"; }
    public function get_category_url($canonical) { return "https://example.test/oscars/category/" . sanitize_title($canonical) . "/"; }
    public function build_entity_url_from_id($id) {
        $id = strtolower(trim((string) $id));
        if (strpos($id, "tt") === 0) { return "https://example.test/oscars/title/" . $id . "/"; }
        if (strpos($id, "nm") === 0) { return "https://example.test/oscars/name/" . $id . "/"; }
        return "https://example.test/oscars/company/" . $id . "/";
    }
    public function format_category_display($canonical, $ceremony = 0) { return (string) $canonical; }
    private function image_cdn_callback() {
        return !empty($GLOBALS["enable_cdn"]) ? "jetpack_photon_url" : null;
    }
    public function get_poster_attachment_id_for_title($tt) {
        global $wpdb;
        if (!is_object($wpdb)) { return 0; }
        $aid = $wpdb->get_var($wpdb->prepare("SELECT attachment_id FROM " . $wpdb->prefix . "aat_posters WHERE imdb_id = %s", $tt));
        return (int) $aid;
    }
    public function get_tmdb_data_for_imdb_id($tt, $allow_remote = false) {
        return $GLOBALS["tmdb_titles"][$tt] ?? array();
    }
    public function get_tmdb_person_data_for_imdb_id($nm, $allow_remote = false) {
        return $GLOBALS["tmdb_people"][$nm] ?? array();
    }
    private function get_person_context_for_imdb_id($nm) {
        return array("name" => "");
    }
    private function resolve_profile_attachment_for_person($nm_id, $person_name = "") {
        $aid = (int) ($GLOBALS["person_local_attachments"][$nm_id] ?? 0);
        return array("attachment_id" => $aid, "match_strategy" => $aid > 0 ? "aat-person-meta" : "", "attached_file" => "");
    }
';
eval('class Academy_Awards_Table {' . $plugin_body . '}');

class Showcase_WPDB_Bridge {
    public $prefix = 'wp_';
    public $posts = 'wp_posts';
    public $postmeta = 'wp_postmeta';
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
    public function esc_like($text) { return (string) $text; }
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

function build_sqlite_db_from_csv($csv_path) {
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
        CREATE TABLE wp_posts (ID INTEGER PRIMARY KEY, post_title TEXT, post_type TEXT, post_mime_type TEXT, post_date TEXT);
        CREATE TABLE wp_postmeta (post_id INTEGER, meta_key TEXT, meta_value TEXT);
        CREATE TABLE wp_aat_ceremonies (ceremony INTEGER PRIMARY KEY, year_label TEXT, ceremony_label TEXT, sort_year INTEGER);
        CREATE TABLE wp_aat_categories (category_slug TEXT PRIMARY KEY, canonical_category TEXT, display_category TEXT, award_class TEXT);
        CREATE TABLE wp_aat_entities (entity_id TEXT PRIMARY KEY, entity_type TEXT, label TEXT, sort_label TEXT);
        CREATE TABLE wp_aat_award_facts (id INTEGER PRIMARY KEY AUTOINCREMENT, source_award_id INTEGER UNIQUE, ceremony INTEGER, year_label TEXT, category_slug TEXT, winner INTEGER, official INTEGER NOT NULL DEFAULT 1, film_entity_id TEXT, primary_entity_id TEXT, primary_label TEXT);
        CREATE TABLE wp_aat_award_nominees (id INTEGER PRIMARY KEY AUTOINCREMENT, source_award_id INTEGER, ceremony INTEGER, category_slug TEXT, entity_id TEXT, entity_type TEXT, entity_label TEXT, nominee_ordinal INTEGER, is_primary INTEGER, winner INTEGER);
        CREATE TABLE wp_aat_ceremony_stats (ceremony INTEGER PRIMARY KEY, year_label TEXT, nominations INTEGER, wins INTEGER, categories_total INTEGER);
        CREATE TABLE wp_aat_category_stats (category_slug TEXT PRIMARY KEY, canonical_category TEXT, nominations INTEGER, wins INTEGER, ceremonies INTEGER, first_ceremony INTEGER, last_ceremony INTEGER);
        CREATE TABLE wp_aat_entity_stats (entity_id TEXT PRIMARY KEY, entity_type TEXT, label TEXT, nominations INTEGER, wins INTEGER, ceremonies INTEGER, first_ceremony INTEGER, last_ceremony INTEGER);
        CREATE TABLE wp_aat_posters (imdb_id TEXT PRIMARY KEY, attachment_id INTEGER);
        CREATE INDEX idx_facts_cat ON wp_aat_award_facts(category_slug);
        CREATE INDEX idx_facts_film ON wp_aat_award_facts(film_entity_id);
        CREATE INDEX idx_facts_ceremony ON wp_aat_award_facts(ceremony);
        CREATE INDEX idx_nom_award ON wp_aat_award_nominees(source_award_id, entity_id);
        CREATE INDEX idx_nom_type ON wp_aat_award_nominees(entity_type, entity_id);
    ");
    if ($csv_path === null) {
        return $pdo;
    }

    $fh = fopen($csv_path, 'r');
    fgetcsv($fh, 0, "\t", '"', '');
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
        $seen_nom = array();
        foreach ($nom_slots as $idx => $slot) {
            $slot_label = $nom_labels[$idx] ?? ($nom_labels[0] ?? $name);
            foreach (explode(',', $slot) as $tok) {
                $tok = strtolower(trim($tok));
                if (!preg_match('/^(nm|co)\d{6,10}$/', $tok) || isset($seen_nom[$tok])) {
                    continue;
                }
                $seen_nom[$tok] = true;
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
        $sort_label = trim((string) preg_replace('/\s+/', ' ', preg_replace('/[^a-z0-9]+/', ' ', str_replace('&', ' and ', strtolower($info['label'])))));
        $ins_ent->execute(array($eid, $info['type'], $info['label'], $sort_label));
        $ins_estats->execute(array($eid, $info['type'], $info['label'], $n, $w, count($cset), min($cnums), max($cnums)));
    }
    $pdo->commit();
    return $pdo;
}

$pdo = build_sqlite_db_from_csv($root . '/data/oscars.csv');

// Configure 5 distinct media shapes + 6-digit IDs in wp_aat_posters & TMDB caches.
$GLOBALS['attachment_meta'] = array(
    41 => array('width' => 780, 'height' => 1170, 'file' => '2026/03/tt0120338-poster.jpg', 'sizes' => array('medium' => array('width' => 200, 'height' => 300, 'file' => '2026/03/tt0120338-poster-200x300.jpg'))),
    42 => array('width' => 220, 'height' => 330, 'file' => '2026/03/tt0052618-small.jpg'),
    43 => array('width' => 768, 'height' => 432, 'file' => '2026/03/tt15398776-still.webp'),
    44 => array('file' => '2026/03/tt6710474-unmeasured.jpg'),
    45 => array('width' => 600, 'height' => 900, 'file' => '2026/03/tt012345-sixdigit.jpg'),
);
$pdo->exec("
    INSERT INTO wp_aat_posters VALUES ('tt0120338', 41);
    INSERT INTO wp_aat_posters VALUES ('tt0052618', 42);
    INSERT INTO wp_aat_posters VALUES ('tt15398776', 43);
    INSERT INTO wp_aat_posters VALUES ('tt6710474', 44);
    INSERT INTO wp_aat_posters VALUES ('tt012345', 45);
");
$GLOBALS['tmdb_titles'] = array(
    'tt0167260' => array('poster_full' => 'https://image.tmdb.org/t/p/w500/rotk-poster.jpg'),
    'tt30144839' => array('poster_full' => 'https://image.tmdb.org/t/p/w780/obaa-poster.jpg'),
    'tt1375666' => array('poster_full' => 'https://image.tmdb.org/t/p/w185/inception-small.jpg'),
);
$GLOBALS['tmdb_people'] = array(
    // Narrow 240x360 portrait: get_person_visual_package must step portrait_url down to w185 and srcset must be empty.
    'nm0000658' => array(
        'profile_path' => '/streep.jpg',
        'profile_full' => 'https://image.tmdb.org/t/p/w342/streep.jpg',
        'images' => array('profiles' => array(array('file_path' => '/streep.jpg', 'width' => 240, 'height' => 360))),
    ),
    // Unmeasured portrait (no images.profiles): srcset must be empty to prevent unverified upscaling.
    'nm0000031' => array(
        'profile_path' => '/hepburn.jpg',
        'profile_full' => 'https://image.tmdb.org/t/p/w342/hepburn.jpg',
    ),
    // High-res 450x675 portrait with w342 profile_full: allows 185w and 342w (never 500w!).
    'nm0000370' => array(
        'profile_path' => '/disney.jpg',
        'profile_full' => 'https://image.tmdb.org/t/p/w342/disney.jpg',
        'images' => array('profiles' => array(array('file_path' => '/disney.jpg', 'width' => 450, 'height' => 675))),
    ),
    // 6-digit person ID with measured portrait.
    'nm012345' => array(
        'profile_path' => '/sixdigit.jpg',
        'profile_full' => 'https://image.tmdb.org/t/p/w342/sixdigit.jpg',
        'images' => array('profiles' => array(array('file_path' => '/sixdigit.jpg', 'width' => 400, 'height' => 600))),
    ),
);

$wpdb = new Showcase_WPDB_Bridge($pdo);

require $root . '/includes/class-aat-ledger-media.php';
require $root . '/includes/class-aat-read-api.php';
require $root . '/includes/class-aat-explorer.php';

$checks = 0;
$failures = array();
$assert = function ($cond, $msg) use (&$checks, &$failures) {
    $checks++;
    if (!$cond) {
        $failures[] = $msg;
    }
};

// 1. Schema, POSTER_SIZES['home-strip'], route registration, and 6-digit media parity.
$assert(AAT_Read_API::RESPONSE_SCHEMA >= 3, 'RESPONSE_SCHEMA must be bumped to 3+ for new showcase/compare contracts.');
$strip_sizes = Academy_Awards_Table::get_instance()->poster_sizes_for('home-strip');
$assert($strip_sizes === '(max-width: 759px) min(31vw, 180px), (max-width: 999px) min(19vw, 180px), 168px', 'POSTER_SIZES[home-strip] must carry measured non-auto breakpoints.');
$assert(strpos($strip_sizes, 'auto') === false && strpos($strip_sizes, '100vw') === false, 'home-strip sizes must never emit auto or bare 100vw.');

AAT_Read_API::init();
foreach ($GLOBALS['actions']['rest_api_init'] ?? array() as $cb) {
    call_user_func($cb);
}
foreach (array('/showcase', '/compare') as $suffix) {
    $route = AAT_Read_API::NS . $suffix;
    $assert(isset($GLOBALS['rest_routes'][$route]), "Route {$route} must be registered on rest_api_init.");
    $assert(($GLOBALS['rest_routes'][$route]['methods'] ?? '') === WP_REST_Server::READABLE, "Route {$route} must be GET/READABLE.");
    $assert(($GLOBALS['rest_routes'][$route]['permission_callback'] ?? '') === '__return_true', "Route {$route} must stay public read-only (__return_true).");
}

$six_film_media = AAT_Ledger_Media::for_id('tt012345');
$six_person_media = AAT_Ledger_Media::for_id('nm012345');
$assert(($six_film_media['attachment'] ?? 0) === 45 && ($six_film_media['kind'] ?? '') === 'poster', 'AAT_Ledger_Media::for_id must accept 6-digit tt IDs.');
$assert(($six_person_media['kind'] ?? '') === 'portrait' && strpos((string) ($six_person_media['url'] ?? ''), 'w185/') !== false, 'AAT_Ledger_Media::for_id must accept 6-digit nm IDs.');

// Verify get_person_visual_package caps portrait_url when TMDB profile width < 342.
$streep_pkg = Academy_Awards_Table::get_instance()->get_person_visual_package('nm0000658', 'medium', false);
$assert((int) ($streep_pkg['portrait_width'] ?? 0) === 240 && strpos((string) ($streep_pkg['portrait_url'] ?? ''), '/t/p/w185/') !== false, 'get_person_visual_package must record actual portrait dimensions and step portrait_url down to w185 when portrait width < 342.');

// 2. Toggle CDN ON and test Unison #1/#3 across all 5 media shapes inside homepage_showcase_data & head_to_head_data.
$GLOBALS['enable_cdn'] = true;

$showcase_res = AAT_Read_API::route_showcase(new WP_REST_Request(array()));
$assert(!is_wp_error($showcase_res) && ($showcase_res->headers['Cache-Control'] ?? '') === 'public, max-age=300', 'GET /showcase must emit Cache-Control: public, max-age=300.');
$showcase = $showcase_res->get_data();

$assert((int) ($showcase['dataset']['ceremonies'] ?? 0) === 98, 'Showcase dataset must report 98 ceremonies.');
$assert((int) ($showcase['dataset']['min_ceremony'] ?? 0) === 1 && (int) ($showcase['dataset']['max_ceremony'] ?? 0) === 98, 'Showcase dataset min/max ceremonies must be 1..98.');
$assert(($showcase['dataset']['year_span'] ?? '') === '1927/28–2025', 'Showcase dataset year_span must be 1927/28–2025; got ' . ($showcase['dataset']['year_span'] ?? ''));
$assert((int) ($showcase['dataset']['nominations'] ?? 0) > 12000 && (int) ($showcase['dataset']['wins'] ?? 0) > 3000, 'Showcase dataset must compute live nominations and wins.');

// All 6 presets present with live counts matching Explorer definitions.
$preset_map = array();
foreach ($showcase['presets'] ?? array() as $p) {
    $preset_map[$p['slug']] = $p;
}
$assert(array_keys($preset_map) === AAT_Read_API::PRESETS, 'Showcase presets must include all 6 canonical presets in order.');
$assert($preset_map['big-five']['count'] === 3, 'Showcase big-five live SQL count must equal 3.');
$assert($preset_map['acting-sweeps']['count'] === 16, 'Showcase acting-sweeps live SQL count must equal 16.');
$assert($preset_map['international-milestones']['count'] === 77, 'Showcase international-milestones live SQL count must equal 77.');
$mwf_groups = AAT_Read_API::route_groups(new WP_REST_Request(array('preset' => 'most-wins-film', 'by' => 'film')))->get_data();
$mnp_groups = AAT_Read_API::route_groups(new WP_REST_Request(array('preset' => 'most-nominated-people', 'by' => 'person')))->get_data();
$unwon_groups = AAT_Read_API::route_groups(new WP_REST_Request(array('preset' => 'unwon', 'by' => 'person')))->get_data();
$assert($preset_map['most-wins-film']['count'] === (int) $mwf_groups['total'], 'Showcase most-wins-film count must match Explorer /groups total.');
$assert($preset_map['most-nominated-people']['count'] === (int) $mnp_groups['total'], 'Showcase most-nominated-people count must match Explorer /groups total.');
$assert($preset_map['unwon']['count'] === (int) $unwon_groups['total'], 'Showcase unwon count must match Explorer /groups total.');
foreach ($preset_map as $slug => $p) {
    $assert($p['label'] !== '' && $p['description'] !== '' && $p['url'] === AAT_Explorer::preset_url($slug), "Preset {$slug} URL must match AAT_Explorer::preset_url().");
}

// Matchups + media Unison #1 & #3 enforcement on matchups & filmstrip.
$assert(count($showcase['matchups'] ?? array()) === 4, 'Showcase on full CSV must validate all 4 curated matchups.');
$m0 = $showcase['matchups'][0];
$assert($m0['slug'] === 'record-sweeps' && $m0['left']['id'] === 'tt0120338' && $m0['right']['id'] === 'tt0052618', 'Primary matchup must be Titanic vs Ben-Hur.');
$assert($m0['comparison']['combined_nominations'] === 26 && $m0['comparison']['combined_wins'] === 22, 'Titanic + Ben-Hur combined metrics must be 26N / 22W.');
$assert($m0['comparison']['wins_leader_id'] === null && $m0['comparison']['nominations_leader_id'] === 'tt0120338', '11-11 wins tie yields null leader; 14 vs 12 nominations yields Titanic leader.');
$assert($m0['comparison']['category_overlap_count'] === count($m0['comparison']['shared_categories']) && $m0['comparison']['category_overlap_count'] >= 1, 'Titanic vs Ben-Hur must include overlapping categories.');
$assert(strpos($m0['comparison']['explore_url'], 'compare=1') !== false && strpos($m0['comparison']['shared_explore_url'], 'compare=1') === false, 'Matchup must emit both explore_url (compare=1) and shared_explore_url.');

// Inspect Titanic (780x1170) & Ben-Hur (220x330) poster objects.
$p_titanic = $m0['left']['poster'];
$p_benhur = $m0['right']['poster'];
$assert($p_titanic['attachment_id'] === 41 && $p_titanic['srcset'] !== '' && strpos($p_titanic['sizes'], 'auto') === false, '780x1170 attachment poster must have measured crop srcset and non-auto sizes.');
$assert(preg_match_all('/\s(\d+)w/', $p_titanic['srcset'], $tm) && max(array_map('intval', $tm[1])) <= 780, '780x1170 poster srcset must never exceed 780w.');
$assert($p_benhur['attachment_id'] === 42 && $p_benhur['srcset'] !== '', '220x330 attachment with 160w & 220w crops keeps <=220w candidates.');
$assert(preg_match_all('/resize=(\d+),(\d+)/', $p_benhur['srcset'], $bm) && max(array_map('intval', $bm[1])) <= 220 && max(array_map('intval', $bm[2])) <= 330, '220x330 poster CDN resize= must never upscale past 220x330.');

// Matchup 1: Meryl Streep (240x360 portrait) vs Katharine Hepburn (unmeasured portrait).
$m1 = $showcase['matchups'][1];
$assert($m1['left']['poster']['srcset'] === '' && strpos($m1['left']['poster']['url'], 'w185/') !== false, '240x360 portrait has <2 candidates (only 185w), so srcset must be empty.');
$assert($m1['right']['poster']['srcset'] === '' && strpos($m1['right']['poster']['url'], 'w185/') !== false, 'Unmeasured TMDB portrait must emit empty srcset (no unverified 342w/500w upscale).');

// Matchup 2: Oppenheimer (768x432 still -> max 2:3 crop width 288w) vs EEAAO (unmeasured attachment -> empty srcset, no resize=).
$m2 = $showcase['matchups'][2];
$p_opp = $m2['left']['poster'];
$p_eeaao = $m2['right']['poster'];
$assert(preg_match_all('/\s(\d+)w/', $p_opp['srcset'], $om) && max(array_map('intval', $om[1])) <= 288, '768x432 still cropped 2:3 must cap width at floor(432*2/3)=288w.');
$assert($p_eeaao['attachment_id'] === 44 && $p_eeaao['srcset'] === '' && strpos($p_eeaao['url'], 'resize=') === false, 'Unmeasured attachment must have empty srcset and no CDN resize= guess.');

// Matchup 3: Walt Disney (450x675 portrait with w342 profile_full) vs John Williams (no media).
$m3 = $showcase['matchups'][3];
$assert($m3['left']['poster']['srcset'] !== '' && strpos($m3['left']['poster']['srcset'], '342w') !== false && strpos($m3['left']['poster']['srcset'], '500w') === false, '450x675 portrait with w342 profile_full allows 185w & 342w, never 500w.');
$assert($m3['right']['poster'] === array('attachment_id' => 0, 'url' => '', 'width' => 0, 'height' => 0, 'srcset' => '', 'sizes' => '', 'alt' => ''), 'Missing media must return empty normalized poster shape.');

// Filmstrip checks: prioritizes poster-backed films, honors limit, carries valid URLs & non-auto sizes.
$assert(count($showcase['filmstrip']) === 8, 'Default showcase filmstrip returns 8 films.');
$with_posters = array_values(array_filter($showcase['filmstrip'], function ($f) { return !empty($f['has_poster']); }));
$assert(count($with_posters) >= 6, 'Filmstrip must prioritize the films with real posters.');
foreach ($showcase['filmstrip'] as $item) {
    $assert(!empty($item['id']) && !empty($item['title']) && strpos($item['url'], '/oscars/title/') !== false, 'Every filmstrip row requires id, title, and canonical URL.');
    if ($item['has_poster']) {
        $assert($item['poster']['url'] !== '' && strpos($item['poster']['sizes'], 'auto') === false, 'Poster-backed filmstrip item must carry URL and non-auto sizes.');
    }
}

$strip_limit_4 = AAT_Read_API::route_showcase(new WP_REST_Request(array('limit' => '4')))->get_data();
$assert(count($strip_limit_4['filmstrip']) === 4, 'GET /showcase?limit=4 must return 4 filmstrip entries.');
foreach (array('0', '-1', '17', 'bad') as $bad_lim) {
    $err = AAT_Read_API::route_showcase(new WP_REST_Request(array('limit' => $bad_lim)));
    $assert(is_wp_error($err) && ($err->data['status'] ?? 0) === 400, "GET /showcase?limit={$bad_lim} must return 400 WP_Error.");
}

// 3. Test CDN OFF path for local attachment (returns WP sizes without resize= and keeps Unison #1 caps).
$GLOBALS['enable_cdn'] = false;
$GLOBALS['options']['aat_explorer_snapshot_revision'] = 'rev-no-cdn';
$showcase_nocdn = AAT_Read_API::homepage_showcase_data(4);
$t_nocdn = $showcase_nocdn['matchups'][0]['left']['poster'];
$b_nocdn = $showcase_nocdn['matchups'][0]['right']['poster'];
$assert($t_nocdn['srcset'] !== '' && strpos($t_nocdn['srcset'], 'resize=') === false && strpos($t_nocdn['srcset'], '780w') !== false, 'Without CDN, 780x1170 poster with medium 200w uses WP registered sizes <= 780w.');
$assert($b_nocdn['srcset'] === '', 'Without CDN, 220x330 single-size poster has <2 candidates and emits empty srcset.');
$GLOBALS['enable_cdn'] = true;

// 4. Test TMDB w185-only film cap (tt1375666 Inception has poster_full=w185 -> must emit empty srcset & w185 URL).
$inc = AAT_Read_API::head_to_head_data(array('tt1375666', 'tt0167260'));
$assert($inc['available'] === true && $inc['left']['poster']['srcset'] === '' && strpos($inc['left']['poster']['url'], 'w185/') !== false, 'Film with TMDB poster_full=w185 must step down to w185 and emit empty srcset.');
$assert($inc['right']['poster']['width'] === 342 && strpos($inc['right']['poster']['srcset'], '500w') !== false && strpos($inc['right']['poster']['srcset'], '780w') === false, 'Film with TMDB poster_full=w500 emits w342 url and 185w/342w/500w srcset.');

// 5. Head-to-Head Compare: co-awarded film+person, company, 3/4 entities, normalization, error boundaries.
$cam = AAT_Read_API::route_compare(new WP_REST_Request(array('entities' => 'tt0120338,nm0000116')))->get_data();
$assert($cam['comparison']['shared_nominations'] === 3 && $cam['comparison']['shared_wins'] === 3 && $cam['comparison']['shared_ceremonies_count'] === 1, 'Titanic + James Cameron must share 3 nominations, 3 wins, 1 ceremony (70th).');

$cmp3 = AAT_Read_API::route_compare(new WP_REST_Request(array('entity' => 'TT0120338, tt0120338, nm0000658, co0002663')))->get_data();
$assert(count($cmp3['entities']) === 3 && $cmp3['left']['id'] === 'tt0120338' && $cmp3['entities'][2]['kind'] === 'company', 'Compare supports entity fallback param, deduplication, uppercase normalization, and mixed film/person/company.');
$cmp4 = AAT_Read_API::head_to_head_data(array('tt0120338', 'tt0052618', 'tt0167260', 'tt15398776'));
$assert($cmp4['available'] === true && $cmp4['comparison']['count'] === 4 && $cmp4['comparison']['combined_wins'] === 33 + 7, '4-entity comparison computes combined wins cleanly.');

// Default PHP head_to_head_data(array()) returns primary matchup; single-ID returns unavailable.
$def_h2h = AAT_Read_API::head_to_head_data();
$assert($def_h2h['available'] === true && $def_h2h['left']['id'] === 'tt0120338', 'head_to_head_data(array()) must default to primary showcase matchup.');
$single_h2h = AAT_Read_API::head_to_head_data(array('tt0120338'));
$assert($single_h2h['available'] === false && $single_h2h['entities'] === array(), 'head_to_head_data with <2 valid IDs must return unavailable.');

// Error boundaries BEFORE SQL: query count must NOT increment on 400 errors!
$q_before = $wpdb->queries;
foreach (array(
    array(),
    array('entities' => ''),
    array('entities' => 'tt0120338'),
    array('entities' => 'tt0120338,tt0120338'),
    array('entities' => 'tt0120338,tt0052618,tt0167260,tt15398776,tt6710474'),
    array('entities' => "tt0120338,' OR 1=1"),
    array('entities' => 'tt0120338,nm123'),
) as $bad_params) {
    $err = AAT_Read_API::route_compare(new WP_REST_Request($bad_params));
    $assert(is_wp_error($err) && ($err->data['status'] ?? 0) === 400, 'Invalid /compare params ' . json_encode($bad_params) . ' must return 400 WP_Error.');
}
$assert($wpdb->queries === $q_before, 'Invalid /compare requests must fail validation BEFORE touching SQL.');

// Unknown valid ID -> 404 WP_Error (and never cached).
$not_found = AAT_Read_API::route_compare(new WP_REST_Request(array('entities' => 'tt0120338,tt9999999')));
$assert(is_wp_error($not_found) && ($not_found->data['status'] ?? 0) === 404, 'Unknown valid ID on /compare must return 404 WP_Error.');

// DB failure -> 503 on REST, unavailable on PHP, never cached!
$wpdb->fail_next_row = true;
$db_err = AAT_Read_API::route_compare(new WP_REST_Request(array('entities' => 'tt0073486,tt0025316')));
$assert(is_wp_error($db_err) && ($db_err->data['status'] ?? 0) === 503, 'DB failure on /compare must return 503 WP_Error.');
$recovered = AAT_Read_API::route_compare(new WP_REST_Request(array('entities' => 'tt0073486,tt0025316')));
$assert(!is_wp_error($recovered) && ($recovered->get_data()['available'] ?? false) === true, 'DB failure must NOT poison cache for subsequent /compare call.');

// 6. Caching rules: /showcase uses transient; /compare uses object cache ONLY (no transient bloat!); revision invalidates.
$GLOBALS['transients'] = array();
$GLOBALS['cache'] = array();
$s1 = AAT_Read_API::homepage_showcase_data(5);
$q_after_s1 = $wpdb->queries;
$s2 = AAT_Read_API::homepage_showcase_data(5);
$assert($wpdb->queries === $q_after_s1 && $s1 === $s2 && count($GLOBALS['transients']) >= 1, 'homepage_showcase_data() must cache in transients with 0 SQL queries on hit.');

$t_count_before_cmp = count($GLOBALS['transients']);
$c1 = AAT_Read_API::route_compare(new WP_REST_Request(array('entities' => 'tt0102926,tt0073486')))->get_data();
$q_after_c1 = $wpdb->queries;
$c2 = AAT_Read_API::route_compare(new WP_REST_Request(array('entities' => 'TT0102926,tt0102926,tt0073486')))->get_data();
$assert($wpdb->queries === $q_after_c1 && $c1 === $c2, 'Normalized /compare request must hit object cache with 0 SQL queries.');
$assert(count($GLOBALS['transients']) === $t_count_before_cmp, '/compare must NEVER write transients to wp_options.');

// Revision mutation invalidates cache cleanly.
$GLOBALS['options']['aat_explorer_snapshot_revision'] = 'rev-2';
$s3 = AAT_Read_API::homepage_showcase_data(5);
$assert($wpdb->queries > $q_after_c1, 'Changing aat_explorer_snapshot_revision must invalidate showcase cache.');

// 7. Minimal DB fallback (no Titanic/Ben-Hur/Streep, zero posters) & Empty DB fallback & null $wpdb safety.
$GLOBALS['transients'] = array();
$GLOBALS['cache'] = array();
$tiny_pdo = build_sqlite_db_from_csv(null);
$tiny_pdo->exec("
    INSERT INTO wp_aat_ceremonies VALUES (90, '2017', '90th', 2017), (91, '2018', '91st', 2018);
    INSERT INTO wp_aat_categories VALUES ('best-picture', 'BEST PICTURE', 'Best Picture', 'Title'), ('directing', 'DIRECTING', 'Directing', 'Title');
    INSERT INTO wp_aat_entities VALUES ('tt9900001', 'title', 'Alpha Film', 'alpha film'), ('tt9900002', 'title', 'Beta Film', 'beta film'), ('tt9900003', 'title', 'Gamma Film', 'gamma film'), ('nm9900001', 'name', 'Ada Director', 'ada director'), ('nm9900002', 'name', 'Ben Writer', 'ben writer');
    INSERT INTO wp_aat_entity_stats VALUES ('tt9900001', 'title', 'Alpha Film', 5, 3, 1, 90, 90), ('tt9900002', 'title', 'Beta Film', 4, 2, 1, 91, 91), ('tt9900003', 'title', 'Gamma Film', 2, 1, 1, 91, 91), ('nm9900001', 'name', 'Ada Director', 3, 1, 1, 90, 90), ('nm9900002', 'name', 'Ben Writer', 2, 0, 1, 91, 91);
    INSERT INTO wp_academy_awards (id, ceremony, year, class, canonical_category, category, film, film_id, name, nominees, nominee_ids, winner, detail, note, citation) VALUES
        (1, 90, '2017', 'Title', 'BEST PICTURE', 'BEST PICTURE', 'Alpha Film', 'tt9900001', 'Alpha', 'Ada Director', 'nm9900001', 1, '', '', ''),
        (2, 91, '2018', 'Title', 'BEST PICTURE', 'BEST PICTURE', 'Beta Film', 'tt9900002', 'Beta', 'Ben Writer', 'nm9900002', 1, '', '', ''),
        (3, 91, '2018', 'Directing', 'DIRECTING', 'DIRECTING', 'Gamma Film', 'tt9900003', 'Gamma', 'Ada Director', 'nm9900001', 0, '', '', '');
    INSERT INTO wp_aat_award_facts (source_award_id, ceremony, year_label, category_slug, winner, film_entity_id, primary_entity_id, primary_label) VALUES
        (1, 90, '2017', 'best-picture', 1, 'tt9900001', 'tt9900001', 'Alpha Film'),
        (2, 91, '2018', 'best-picture', 1, 'tt9900002', 'tt9900002', 'Beta Film'),
        (3, 91, '2018', 'directing', 0, 'tt9900003', 'tt9900003', 'Gamma Film');
    INSERT INTO wp_aat_award_nominees (source_award_id, ceremony, category_slug, entity_id, entity_type, entity_label, nominee_ordinal, is_primary, winner) VALUES
        (1, 90, 'best-picture', 'nm9900001', 'name', 'Ada Director', 0, 1, 1),
        (2, 91, 'best-picture', 'nm9900002', 'name', 'Ben Writer', 0, 1, 1),
        (3, 91, 'directing', 'nm9900001', 'name', 'Ada Director', 0, 1, 0);
");
$wpdb = new Showcase_WPDB_Bridge($tiny_pdo);
$GLOBALS['options']['aat_explorer_snapshot_revision'] = 'rev-tiny';
$tiny_show = AAT_Read_API::homepage_showcase_data(5);
$assert(count($tiny_show['matchups']) >= 2, 'Small DB without curated IDs must dynamically build canonical matchups.');
$assert(count($tiny_show['filmstrip']) === 3 && $tiny_show['filmstrip'][0]['has_poster'] === false, 'Small posterless DB backfills canonical filmstrip items with an empty poster.');

// Empty DB returns matchups=[] and filmstrip=[] without errors.
$empty_pdo = build_sqlite_db_from_csv(null);
$wpdb = new Showcase_WPDB_Bridge($empty_pdo);
$GLOBALS['options']['aat_explorer_snapshot_revision'] = 'rev-empty';
$empty_show = AAT_Read_API::homepage_showcase_data();
$assert($empty_show['matchups'] === array() && $empty_show['filmstrip'] === array() && $empty_show['dataset']['nominations'] === 0, 'Empty DB must return matchups=[] and filmstrip=[] safely.');

// Null $wpdb safety for PHP helpers & 503 for REST routes.
$wpdb = null;
$null_show = AAT_Read_API::homepage_showcase_data();
$null_h2h = AAT_Read_API::head_to_head_data(array('tt0120338', 'tt0052618'));
$assert(is_array($null_show) && $null_show['filmstrip'] === array(), 'homepage_showcase_data() returns safe fallback when $wpdb is null.');
$assert($null_h2h['available'] === false && $null_h2h['entities'] === array(), 'head_to_head_data() returns unavailable fallback when $wpdb is null.');
$rest_err_show = AAT_Read_API::route_showcase(new WP_REST_Request(array()));
$rest_err_cmp = AAT_Read_API::route_compare(new WP_REST_Request(array('entities' => 'tt0120338,tt0052618')));
$assert(is_wp_error($rest_err_show) && ($rest_err_show->data['status'] ?? 0) === 503, 'route_showcase returns 503 when $wpdb is null.');
$assert(is_wp_error($rest_err_cmp) && ($rest_err_cmp->data['status'] ?? 0) === 503, 'route_compare returns 503 when $wpdb is null.');

if (!empty($failures)) {
    fwrite(STDERR, "read-api-showcase-compare-runtime failed:\n- " . implode("\n- ", $failures) . "\n");
    exit(1);
}
echo "read-api-showcase-compare-runtime passed: {$checks} checks.\n";
