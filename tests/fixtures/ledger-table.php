<?php
/**
 * The public table (templates/table-display.php) inside a page, drawn by the production template.
 *
 * Run: php tests/fixtures/ledger-table.php <the shortcode attributes as JSON, in base64>
 *
 * The methods for addresses, categories and picture sizes are the production ones, taken out of
 * academy-awards-table.php. Every PHP warning or notice throws, and nothing may write a transient or an option.
 */
set_error_handler(function ($severity, $message, $file, $line) {
    throw new RuntimeException("$message at $file:$line");
});

define('ABSPATH', __DIR__ . '/');
$root = dirname(__DIR__, 2);
define('AAT_PLUGIN_DIR', $root . '/');
define('AAT_PLUGIN_URL', 'https://example.test/wp-content/plugins/academy-awards-table/');
define('AAT_VERSION', 'fixture');
define('ARRAY_A', 'ARRAY_A');
define('MINUTE_IN_SECONDS', 60);
define('HOUR_IN_SECONDS', 3600);

function ledger_const_source($source, $name) {
    $start = strpos($source, '    const ' . $name . ' ');
    if ($start === false) { throw new RuntimeException('Missing production constant: ' . $name); }
    $out = ''; $depth = 0;
    foreach (token_get_all('<?php ' . substr($source, $start)) as $token) {
        if (is_array($token)) { if ($token[0] !== T_OPEN_TAG) $out .= $token[1]; continue; }
        $out .= $token;
        if ($token === '(' || $token === '[') { ++$depth; }
        if ($token === ')' || $token === ']') { --$depth; }
        if ($token === ';' && $depth === 0) { return $out . "\n"; }
    }
    throw new RuntimeException('Unclosed production constant: ' . $name);
}

function ledger_method_source($source, $name) {
    if (!preg_match('/\n\s*(?:public|private|protected) function ' . preg_quote($name, '/') . '\(/', $source, $match, PREG_OFFSET_CAPTURE)) {
        throw new RuntimeException('Missing production method: ' . $name);
    }
    $start = $match[0][1];
    $out = ''; $depth = 0; $opened = false;
    foreach (token_get_all('<?php ' . substr($source, $start)) as $token) {
        if (is_array($token)) { if ($token[0] !== T_OPEN_TAG) $out .= $token[1]; continue; }
        $out .= $token;
        if ($token === '{') { ++$depth; $opened = true; }
        if ($token === '}' && --$depth === 0 && $opened) return $out;
    }
    throw new RuntimeException('Unclosed production method: ' . $name);
}

// ---- WordPress ---------------------------------------------------------------------------
function sanitize_text_field($value) { return trim(strip_tags((string) $value)); }
function sanitize_title($value) { return trim(preg_replace('/[^a-z0-9]+/', '-', strtolower((string) $value)), '-'); }
function sanitize_key($value) { return preg_replace('/[^a-z0-9_-]/', '', strtolower((string) $value)); }
function esc_html($value) { return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8'); }
function esc_attr($value) { return esc_html($value); }
function esc_url($value) { return esc_attr($value); }
function esc_url_raw($value) { return (string) $value; }
function __($value, $domain = '') { return $value; }
function esc_html__($value, $domain = '') { return esc_html($value); }
function esc_attr__($value, $domain = '') { return esc_attr($value); }
function esc_html_e($value, $domain = '') { echo esc_html($value); }
function esc_attr_e($value, $domain = '') { echo esc_attr($value); }
function _n($one, $many, $count, $domain = '') { return (int) $count === 1 ? $one : $many; }
function wp_kses_post($value) { return $value; }
function wp_unslash($value) { return $value; }
function number_format_i18n($value) { return number_format((float) $value); }
function absint($value) { return abs((int) $value); }
function trailingslashit($value) { return rtrim((string) $value, '/') . '/'; }
function home_url($path = '') { return 'https://example.test' . $path; }
function add_query_arg(...$args) {
    if (is_array($args[0])) { return $args[1] . '?' . http_build_query($args[0]); }
    $url = $args[2] ?? home_url('/oscars/');
    return $url . (strpos($url, '?') === false ? '?' : '&') . rawurlencode($args[0]) . '=' . rawurlencode($args[1]);
}
function add_action(...$args) {}
function add_filter(...$args) {}
function apply_filters($hook, $value, ...$args) { return $value; }
function get_transient($key) { return $GLOBALS['cache'][$key] ?? false; }
function set_transient(...$args) { throw new RuntimeException('Rendering must not write transients: ' . $args[0]); }
function delete_transient(...$args) { throw new RuntimeException('Rendering must not invalidate caches: ' . $args[0]); }
function get_option($key, $default = false) { return $default; }
function update_option(...$args) { throw new RuntimeException('Rendering must not write settings: ' . $args[0]); }
function add_option(...$args) { throw new RuntimeException('Rendering must not write settings: ' . $args[0]); }

class Ledger_Table_WPDB {
    public $prefix = 'wp_';
    public function get_var($sql) {
        $values = array(
            'SELECT COUNT(DISTINCT ceremony) FROM wp_academy_awards' => 98,
            'SELECT MIN(ceremony) FROM wp_academy_awards' => 1,
            'SELECT MAX(ceremony) FROM wp_academy_awards' => 98,
            'SELECT COUNT(*) FROM wp_academy_awards' => 12480,
            'SELECT COUNT(*) FROM wp_academy_awards WHERE winner = 1' => 2914,
            "SELECT COUNT(DISTINCT canonical_category) FROM wp_academy_awards WHERE canonical_category != ''" => 66,
        );
        if (!array_key_exists($sql, $values)) { throw new RuntimeException('Unexpected scalar query: ' . $sql); }
        return $values[$sql];
    }
    public function prepare($sql, $value) {
        if ($sql !== 'SELECT DISTINCT ceremony FROM wp_academy_awards WHERE year = %s ORDER BY ceremony ASC') {
            throw new RuntimeException('Unexpected prepared query: ' . $sql);
        }
        return array('year' => $value);
    }
    public function get_col($prepared) {
        if (!is_array($prepared) || !isset($prepared['year'])) { throw new RuntimeException('Year query must be prepared'); }
        return array('2025' => array('98'), '1930' => array('3', '4'), 'unknown' => array())[$prepared['year']] ?? array();
    }
    public function __call($name, $args) { throw new RuntimeException('Unexpected $wpdb->' . $name . '()'); }
}
$wpdb = new Ledger_Table_WPDB();

// ---- Academy_Awards_Table: production formatting, fixture data ----------------------------
$source = file_get_contents($root . '/academy-awards-table.php');
$methods = ledger_const_source($source, 'POSTER_SIZES_DEFAULT') . ledger_const_source($source, 'POSTER_SIZES');
foreach (array('ordinal', 'resolve_category_slug', 'get_category_url', 'get_ceremony_url', 'get_ceremonies_index_url', 'get_categories_index_url', 'get_about_url', 'get_entity_base_url', 'get_entity_base_slug', 'poster_sizes_for') as $name) {
    $methods .= ledger_method_source($source, $name);
}
eval('class Academy_Awards_Table {' . $methods . '
    public static function get_instance() { static $instance; return $instance ??= new self(); }
    public function get_table_name() { return "wp_academy_awards"; }
    public function get_ceremony_year($ceremony) { return $ceremony <= 6 ? sprintf("%d/%02d", 1926 + $ceremony, (1927 + $ceremony) % 100) : (string) (1927 + $ceremony); }
    public function get_hub_page_stats() { return array("total_nominations" => 12398); }
}');

// ---- Render ------------------------------------------------------------------------------
$categories = array('BEST PICTURE', 'SOUND MIXING', 'MUSIC (Original Song)');
$GLOBALS['cache'] = array('aat_category_slug_map_v1' => array_combine(array_map('sanitize_title', $categories), $categories));
$before = $GLOBALS['cache'];
$_GET = array();
require $root . '/includes/class-aat-explorer.php';
function ledger_render($atts) { include AAT_PLUGIN_DIR . 'templates/table-display.php'; }
ledger_render(array_merge(array('layout' => 'embedded'), (array) json_decode(base64_decode((string) ($argv[1] ?? '')), true)));
if ($before !== $GLOBALS['cache']) { throw new RuntimeException('Rendering changed the warm cache'); }
