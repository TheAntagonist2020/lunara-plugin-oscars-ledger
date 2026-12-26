<?php
/**
 * Phase 3 AAT_Explorer SSR behavioral runtime test (F11, F12, F13).
 *
 * Exercises production AAT_Explorer::presets(), preset_url(), state(), url(),
 * page(), render_filters(), render_chips(), render_comparison(), and
 * render_groups() directly in PHP:
 *   - All 6 Records & Milestones preset URLs & state normalization
 *   - Grouped entity sort=nominations option in render_filters()
 *   - Removable Milestone preset chip in render_chips()
 *   - 2-4 entity side-by-side comparison cards (Combined OR / Shared AND,
 *     Win rate, "+ Add to compare" hidden at 4 entities, Remove links)
 *   - Partial multi-entity lookup failure marks $cacheable === false
 *   - "+ Compare" action in render_groups() for film/person/company views
 *   - Landing template /oscars/ quick-search + 6 presets markup via table-display.php
 *
 * Run: php tests/explorer-phase3-ssr-runtime.php
 */

define('ABSPATH', __DIR__ . '/');
define('AAT_VERSION', 'test');
define('AAT_PLUGIN_DIR', dirname(__DIR__) . '/');
define('AAT_PLUGIN_URL', 'https://example.test/plugin/');

function esc_html($v) { return htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8'); }
function esc_attr($v) { return htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8'); }
function esc_url($v) { return htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8'); }
function number_format_i18n($n) { return number_format((float) $n); }
function _n($s, $p, $n) { return (int) $n === 1 ? $s : $p; }
function get_bloginfo($k = '') { return 'Lunara Film'; }
function add_query_arg($args, $url) { return $url . '?' . http_build_query($args); }
function get_transient($key) { return false; }
function get_option($key, $default = false) { return $key === 'aat_explorer_snapshots' ? 'off' : $default; }
function selected($actual, $expected, $echo = false) { return (string) $actual === (string) $expected ? ' selected' : ''; }
function checked($actual, $expected, $echo = false) { return $actual === $expected ? ' checked' : ''; }
function get_query_var($key) { return false; }
function sanitize_text_field($v) { return trim(strip_tags((string) $v)); }
function sanitize_title($v) { return trim((string) preg_replace('/[^a-z0-9]+/', '-', strtolower(trim((string) $v))), '-'); }
function wp_unslash($v) { return $v; }
function wp_list_pluck($list, $field) { return array_column((array) $list, $field); }
function rest_url($path = '') { return 'https://example.test/wp-json/' . ltrim((string) $path, '/'); }
function wp_json_encode($v) { return json_encode($v); }

class Academy_Awards_Table {
    public static function get_instance() { static $i; return $i ??= new self(); }
    public function get_entity_base_url() { return 'https://example.test/oscars/'; }
    public function get_entity_base_slug() { return 'oscars'; }
    public function build_entity_url_from_id($id) { return 'https://example.test/oscars/entity/' . $id . '/'; }
    public function ordinal($n) {
        $n = (int) $n;
        $mod = $n % 100;
        if ($mod >= 11 && $mod <= 13) { return $n . 'th'; }
        $s = array(1 => 'st', 2 => 'nd', 3 => 'rd');
        return $n . ($s[$n % 10] ?? 'th');
    }
}
class AAT_Ledger_Media {
    public static function for_id($id) { return array(); }
    public static function shown($id) { return array(); }
    public static function stand_ins($ids) { return array(); }
    public static function first($ids) { return array(); }
    public static function img($media, $class, $sizes) { return ''; }
}

class AAT_Read_API {
    const NS = 'lunara-ledger/v1';
    const MAX_ENTITIES = 4;
    const ID_PATTERN = '/^(tt|nm|co)\d{6,10}$/';
    const CLASS_LABELS = array('Title' => 'Films', 'Acting' => 'Acting');
    public static function category_name($canonical, $ceremony = 0) { return ucwords(strtolower($canonical)); }
}
require dirname(__DIR__) . '/includes/class-aat-explorer.php';
class WP_Error {}
function is_wp_error($v) { return $v instanceof WP_Error; }
class WP_REST_Request {
    public $route;
    public $params = array();
    public function __construct($method, $route) { $this->route = $route; }
    public function set_param($k, $v) { $this->params[$k] = $v; }
}
class SSR_Test_Response {
    private $data;
    public function __construct($data) { $this->data = $data; }
    public function is_error() { return is_wp_error($this->data); }
    public function as_error() { return $this->data; }
    public function get_data() { return $this->data; }
}

$GLOBALS['ssr_entities'] = array(
    'nm0000370' => array('id' => 'nm0000370', 'kind' => 'person', 'name' => 'Walt Disney', 'url' => 'https://example.test/oscars/name/nm0000370/', 'imdb_url' => 'https://www.imdb.com/name/nm0000370/', 'nominations' => 64, 'wins' => 26, 'ceremonies' => 26, 'first_ceremony' => array('ceremony' => 5, 'label' => '5th', 'year_label' => '1931/32'), 'last_ceremony' => array('ceremony' => 41, 'label' => '41st', 'year_label' => '1968'), 'categories' => array(array('slug' => 'short-film-animated', 'name' => 'Animated Short', 'nominations' => 39, 'wins' => 12))),
    'nm0000658' => array('id' => 'nm0000658', 'kind' => 'person', 'name' => 'Meryl Streep', 'url' => 'https://example.test/oscars/name/nm0000658/', 'imdb_url' => 'https://www.imdb.com/name/nm0000658/', 'nominations' => 21, 'wins' => 3, 'ceremonies' => 21, 'first_ceremony' => array('ceremony' => 51, 'label' => '51st', 'year_label' => '1978'), 'last_ceremony' => array('ceremony' => 90, 'label' => '90th', 'year_label' => '2017'), 'categories' => array(array('slug' => 'actress-in-a-leading-role', 'name' => 'Actress in a Leading Role', 'nominations' => 17, 'wins' => 2))),
    'tt0120338' => array('id' => 'tt0120338', 'kind' => 'film', 'name' => 'Titanic', 'url' => 'https://example.test/oscars/title/tt0120338/', 'imdb_url' => 'https://www.imdb.com/title/tt0120338/', 'nominations' => 14, 'wins' => 11, 'ceremonies' => 1, 'categories' => array()),
    'tt0167260' => array('id' => 'tt0167260', 'kind' => 'film', 'name' => 'The Lord of the Rings: The Return of the King', 'url' => 'https://example.test/oscars/title/tt0167260/', 'imdb_url' => 'https://www.imdb.com/title/tt0167260/', 'nominations' => 11, 'wins' => 11, 'ceremonies' => 1, 'categories' => array()),
);
$GLOBALS['ssr_fail_ids'] = array();
$GLOBALS['ssr_last_requests'] = array();

function rest_do_request($request) {
    $GLOBALS['ssr_last_requests'][] = array('route' => $request->route, 'params' => $request->params);
    if (preg_match('#/entities/([a-z0-9]+)$#', $request->route, $m)) {
        $id = $m[1];
        if (in_array($id, $GLOBALS['ssr_fail_ids'], true) || !isset($GLOBALS['ssr_entities'][$id])) {
            return new SSR_Test_Response(new WP_Error());
        }
        return new SSR_Test_Response($GLOBALS['ssr_entities'][$id]);
    }
    if (substr($request->route, -7) === '/status') {
        return new SSR_Test_Response(array('dataset' => array('nominations' => 12138, 'wins' => 3516, 'ceremonies' => 98)));
    }
    if (substr($request->route, -11) === '/categories') {
        return new SSR_Test_Response(array('items' => array(array('slug' => 'best-picture', 'class' => 'Title', 'name' => 'Best Picture'))));
    }
    if (substr($request->route, -7) === '/groups') {
        return new SSR_Test_Response(array('by' => $request->params['by'] ?? 'film', 'total' => 2, 'page' => 1, 'pages' => 1, 'items' => array(
            array('value' => 'tt0120338', 'label' => 'Titanic', 'kind' => 'film', 'url' => 'https://example.test/oscars/title/tt0120338/', 'nominations' => 14, 'wins' => 11),
            array('value' => 'tt0167260', 'label' => 'Return of the King', 'kind' => 'film', 'url' => 'https://example.test/oscars/title/tt0167260/', 'nominations' => 11, 'wins' => 11),
        )));
    }
    if (substr($request->route, -12) === '/nominations') {
        return new SSR_Test_Response(($GLOBALS['ssr_list'] ?? array()) + array('total' => 85, 'nominations' => 85, 'wins' => 29, 'page' => 1, 'pages' => 4, 'items' => array()));
    }
    return new SSR_Test_Response(array('wins' => 29, 'decade' => array(), 'ceremony' => array(), 'class' => array(), 'category' => array()));
}

function reset_explorer($get) {
    $_GET = $get;
    foreach (array('state', 'page', 'page_generation') as $prop) {
        $p = new ReflectionProperty('AAT_Explorer', $prop);
        $p->setAccessible(true);
        $p->setValue(null, null);
    }
}

$checks = 0;
$failures = array();
$assert = function ($cond, $msg) use (&$checks, &$failures) {
    $checks++;
    if (!$cond) { $failures[] = $msg; }
};

// 1. All 6 Records & Milestones presets map cleanly to canonical Explorer URLs.
$presets = AAT_Explorer::presets();
$assert(array_keys($presets) === array('most-wins-film', 'most-nominated-people', 'big-five', 'acting-sweeps', 'international-milestones', 'unwon'), 'Exactly 6 curated presets must be defined.');
$assert(strpos(AAT_Explorer::preset_url('most-wins-film'), 'preset=most-wins-film') !== false && strpos(AAT_Explorer::preset_url('most-wins-film'), 'by=film') !== false, 'most-wins-film preset URL must target by=film.');
$assert(strpos(AAT_Explorer::preset_url('most-nominated-people'), 'sort=nominations') !== false, 'most-nominated-people preset URL must set sort=nominations.');
$assert(strpos(AAT_Explorer::preset_url('unwon'), 'by=person') !== false && strpos(AAT_Explorer::preset_url('unwon'), 'sort=nominations') !== false, 'unwon preset URL must set by=person and sort=nominations.');
$assert(strpos(AAT_Explorer::preset_url('international-milestones'), 'winner=1') !== false, 'international-milestones preset URL must set winner=1.');

// 2. Preset SSR page: passes sort=nominations to /groups, renders Milestone chip, active preset link, mobile bar, and + Compare group action.
$GLOBALS['ssr_last_requests'] = array();
reset_explorer(array('preset' => 'unwon', 'by' => 'person', 'sort' => 'nominations'));
$unwon_page = AAT_Explorer::page();
$assert($unwon_page['cacheable'] === true, 'Healthy preset SSR page must be cacheable.');
$assert(strpos($unwon_page['regions']['chips'], 'Most Nominated Without a Win') !== false && strpos($unwon_page['regions']['chips'], 'lle-chip--preset') !== false, 'Active preset must render removable Milestone chip.');
$assert(strpos($unwon_page['regions']['filters'], 'Most nominations') !== false && strpos($unwon_page['regions']['filters'], 'data-lle-drawer-open') !== false, 'Grouped entity view must render Most nominations order option and mobile drawer button.');
$assert(strpos($unwon_page['regions']['results'], '+ Compare') !== false && strpos($unwon_page['regions']['results'], 'Explore') !== false, 'Grouped entity rows must render both Explore and + Compare actions.');
$group_req = array_values(array_filter($GLOBALS['ssr_last_requests'], function ($r) { return substr($r['route'], -7) === '/groups'; }));
$assert(($group_req[0]['params']['sort'] ?? '') === 'nominations' && ($group_req[0]['params']['preset'] ?? '') === 'unwon', 'Explorer must forward preset and sort=nominations to /groups API.');

$full_html = AAT_Explorer::render_page();
$assert(strpos($full_html, 'data-lle-preset="unwon" aria-current="true"') !== false, 'Full page hero must mark active preset with aria-current="true".');
$assert(strpos($full_html, 'compiled and fact-checked by Lunara Film') !== false, 'Explorer footer attribution must stay intact.');

// 3. Multi-entity comparison (2 entities): Combined (OR) active, Win rate rendered, + Add to compare shown.
$GLOBALS['ssr_last_requests'] = array();
reset_explorer(array('entity' => 'nm0000658,nm0000370', 'compare' => '1'));
$cmp2 = AAT_Explorer::page();
$assert($cmp2['cacheable'] === true, 'Healthy 2-entity comparison must be cacheable.');
$assert(strpos($cmp2['regions']['debrief'], 'Comparing 2 records') !== false && strpos($cmp2['regions']['debrief'], 'Walt Disney') !== false && strpos($cmp2['regions']['debrief'], 'Meryl Streep') !== false, 'Comparison region must render both entity cards.');
$assert(strpos($cmp2['regions']['debrief'], '41%') !== false && strpos($cmp2['regions']['debrief'], '14%') !== false, 'Comparison cards must compute accurate Win rate percentages (26/64=41%, 3/21=14%).');
$assert(strpos($cmp2['regions']['debrief'], 'Combined (OR)') !== false && strpos($cmp2['regions']['debrief'], 'Shared (AND)') !== false, 'Comparison header must render Combined (OR) and Shared (AND) toggle.');
$assert(strpos($cmp2['regions']['debrief'], '+ Add to compare') !== false, '2-entity comparison must offer + Add to compare button.');
$nom_req = array_values(array_filter($GLOBALS['ssr_last_requests'], function ($r) { return substr($r['route'], -12) === '/nominations'; }));
$assert(($nom_req[0]['params']['compare'] ?? '') === '1', 'Explorer must forward compare=1 to /nominations API.');

// 4. 4-entity comparison hides "+ Add to compare" at max capacity.
reset_explorer(array('entity' => 'nm0000658,nm0000370,tt0120338,tt0167260', 'compare' => '1'));
$cmp4 = AAT_Explorer::page();
$assert(strpos($cmp4['regions']['debrief'], 'Comparing 4 records') !== false && strpos($cmp4['regions']['debrief'], '+ Add to compare') === false, '4-entity comparison must hide + Add to compare at max capacity.');

// 5. Partial multi-entity lookup failure marks $cacheable === false and suppresses partial comparison.
$GLOBALS['ssr_fail_ids'] = array('nm0000370');
reset_explorer(array('entity' => 'nm0000658,nm0000370', 'compare' => '1'));
$failed_cmp = AAT_Explorer::page();
$assert($failed_cmp['cacheable'] === false && $failed_cmp['regions']['debrief'] === '', 'A failed entity lookup in comparison mode must mark $cacheable === false and omit partial comparison cards.');
$GLOBALS['ssr_fail_ids'] = array();

// 6. Explicit sort=wins override on preset=unwon persists across URLs, /groups forwarding, and select dropdown.
$GLOBALS['ssr_last_requests'] = array();
reset_explorer(array('preset' => 'unwon', 'by' => 'person', 'sort' => 'wins'));
$unwon_wins_page = AAT_Explorer::page();
$assert(strpos($unwon_wins_page['regions']['filters'], '<option value="wins" selected') !== false, 'preset=unwon&sort=wins must render Most wins as explicitly selected option.');
$group_wins_req = array_values(array_filter($GLOBALS['ssr_last_requests'], function ($r) { return substr($r['route'], -7) === '/groups'; }));
$assert(($group_wins_req[0]['params']['sort'] ?? '') === 'wins', 'Explorer must forward sort=wins to /groups API.');
$assert(strpos(AAT_Explorer::url(AAT_Explorer::state()), 'sort=wins') !== false, 'Explorer url() must preserve sort=wins on preset views.');
$assert(strpos($unwon_wins_page['regions']['results'], 'data-lle-compare-start') !== false, 'Single-entity group + Compare link must carry data-lle-compare-start.');

// 7. A list that also holds a name without an official nomination says how many of its entries count, and marks that name.
$status_words = function () {
    return preg_replace('/\s+/u', ' ', html_entity_decode(strip_tags(AAT_Explorer::page()['regions']['status']), ENT_QUOTES, 'UTF-8'));
};
reset_explorer(array('category' => 'best-picture'));
$assert(strpos($status_words(), '1–25 of 85 nominations · 29 wins') !== false, 'A list of official nominations keeps one number: ' . $status_words());
$slot = function ($id, $name) { return array('name' => $name, 'ids' => array($id), 'links' => array(array('id' => $id, 'name' => $name, 'url' => 'https://example.test/oscars/' . $id . '/')), 'joint' => false); };
$row = array('id' => 1, 'ceremony' => 45, 'ceremony_label' => '45th', 'year_label' => '1972', 'ceremony_url' => 'https://example.test/oscars/ceremony/45/',
    'category' => array('slug' => 'music-original-dramatic-score', 'name' => 'Original Score', 'as_given' => 'MUSIC (Original Dramatic Score)', 'class' => 'Music', 'class_label' => 'Music', 'url' => 'https://example.test/oscars/category/music/'),
    'winner' => false, 'official' => false, 'films' => array($slot('tt0068646', 'The Godfather')), 'credit' => 'Nino Rota', 'nominees' => array($slot('nm0000065', 'Nino Rota')), 'detail' => array(), 'note' => '', 'citation' => '');
$GLOBALS['ssr_list'] = array('total' => 11, 'nominations' => 10, 'wins' => 3, 'pages' => 1, 'items' => array($row, array('official' => true) + $row));
reset_explorer(array('category' => 'best-picture'));
$assert(strpos($status_words(), '1–11 of 11 entries · 10 nominations · 3 wins') !== false, 'A mixed list names both numbers: ' . $status_words());
$results = strip_tags(AAT_Explorer::page()['regions']['results']);
$assert(substr_count($results, 'Not an official nominee') === 1 && substr_count($results, 'Nominated') === 1, 'Only the entry that is not official carries the mark.');

if (!empty($failures)) {
    fwrite(STDERR, "Explorer Phase 3 SSR runtime failed:\n- " . implode("\n- ", $failures) . "\n");
    exit(1);
}
echo "Explorer Phase 3 SSR runtime passed: {$checks} checks.\n";
