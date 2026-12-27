<?php
/**
 * Test helper (not a test): the few WordPress functions that the ledger classes
 * call, the REST classes, and a database object over an in-memory SQLite.
 *
 * ledger-sqlite-fixture.php uses it for the display classes, and
 * official-counts-runtime.php for the real builder of the counts.
 */

$GLOBALS['transients'] = array();
$GLOBALS['options'] = array();
$GLOBALS['object_cache'] = array();
$GLOBALS['hooks'] = array();
$GLOBALS['query_vars'] = array();
$GLOBALS['enqueued'] = array(); // Handle => address, and the addresses of all files.
$GLOBALS['files'] = array();

function add_action($hook, $callback, $priority = 10, $args = 1) { $GLOBALS['hooks'][$hook][] = $callback; }
function add_filter($hook, $callback, $priority = 10, $args = 1) { $GLOBALS['hooks'][$hook][] = $callback; }
function remove_filter($hook, $callback, $priority = 10) { $GLOBALS['hooks'][$hook] = array_values(array_filter($GLOBALS['hooks'][$hook] ?? array(), function ($one) use ($callback) { return $one !== $callback; })); }
function do_action($hook, ...$args) { foreach ($GLOBALS['hooks'][$hook] ?? array() as $callback) { call_user_func_array($callback, $args); } }
function apply_filters($hook, $value, ...$args) { return $value; }
function get_transient($key) { return $GLOBALS['transients'][$key] ?? false; }
function set_transient($key, $value, $ttl = 0) { $GLOBALS['transients'][$key] = $value; return true; }
function delete_transient($key) { unset($GLOBALS['transients'][$key]); return true; }
function wp_cache_get($key, $group = '') { return $GLOBALS['object_cache'][$group . ':' . $key] ?? false; }
function wp_cache_get_multiple($keys, $group = '') { return array_combine($keys, array_map(function ($key) use ($group) { return wp_cache_get($key, $group); }, $keys)); }
/** Notes which posts a page reads in one step. */
function _prime_post_caches($ids, $terms = true, $meta = true) { $GLOBALS['primed'][] = $ids; }
function wp_cache_set($key, $value, $group = '', $ttl = 0) { $GLOBALS['object_cache'][$group . ':' . $key] = $value; return true; }
function wp_cache_delete($key, $group = '') { unset($GLOBALS['object_cache'][$group . ':' . $key]); return true; }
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
function add_query_arg($args, $value = '', $url = '') { // As in WordPress: a list and an address, or a name, its value and an address. It does not encode a value.
    list($list, $url) = is_array($args) ? array($args, (string) $value) : array(array($args => $value), $url);
    return $url . (strpos($url, '?') === false ? '?' : '&') . implode('&', array_map(function ($name, $one) { return $name . '=' . $one; }, array_keys($list), $list));
}
function trailingslashit($text) { return rtrim((string) $text, '/') . '/'; }
function get_query_var($name, $default = '') { return $GLOBALS['query_vars'][$name] ?? $default; }
function get_bloginfo($show = '') { return 'Lunara Film'; }
function status_header($code) { $GLOBALS['status'] = $code; }
function is_admin() { return false; }
function wp_doing_cron() { return !empty($GLOBALS['cron']); }
function wp_enqueue_style($handle, $src = '', $deps = array(), $version = false) { $GLOBALS['enqueued'][$handle] = $src; $GLOBALS['files'][] = $src; }
function wp_enqueue_script($handle, $src = '', $deps = array(), $version = false, $footer = false) { $GLOBALS['enqueued'][$handle] = $src; $GLOBALS['files'][] = $src; }
function wp_script_add_data($handle, $key, $value) { return true; }
function add_rewrite_rule($regex, $query, $after = 'bottom') { $GLOBALS['rewrites'][$regex] = $query; }
function flush_rewrite_rules($hard = true) { $GLOBALS['flushes'] = ($GLOBALS['flushes'] ?? 0) + 1; }
function register_rest_route($namespace, $route, $args) { $GLOBALS['rest'][$namespace . $route] = $args; }
function is_wp_error($value) { return $value instanceof WP_Error; }
function rest_ensure_response($data) { return new WP_REST_Response($data); }
function wp_get_attachment_metadata($id) { return $GLOBALS['sizes'][$id] ?? array('width' => 780, 'height' => 1170); }
function wp_get_attachment_image_url($id, $size) { return $GLOBALS['attachments'][$id] ?? ($id > 0 ? 'https://example.test/media/' . (int) $id . '.jpg' : false); }
function wp_get_attachment_image($id, $size, $icon, $attributes) {
    $html = '<img src="' . esc_attr(wp_get_attachment_image_url($id, $size)) . '" width="200" height="300"';
    foreach ($attributes as $name => $value) {
        $html .= ' ' . $name . '="' . esc_attr($value) . '"';
    }
    return $html . '>';
}
function wp_attachment_is_image($id) { return $id > 0; }
function remove_accents($text) { return strtr((string) $text, array('À' => 'A', 'Á' => 'A', 'Â' => 'A', 'Å' => 'A', 'Ä' => 'A', 'Ç' => 'C', 'É' => 'E', 'Í' => 'I', 'Ó' => 'O', 'Ö' => 'O', 'Ø' => 'O', 'Ü' => 'U', 'Š' => 'S', 'Ž' => 'Z', 'à' => 'a', 'á' => 'a', 'â' => 'a', 'å' => 'a', 'ä' => 'a', 'ç' => 'c', 'è' => 'e', 'é' => 'e', 'ê' => 'e', 'ë' => 'e', 'í' => 'i', 'ñ' => 'n', 'ó' => 'o', 'ô' => 'o', 'ö' => 'o', 'ø' => 'o', 'ü' => 'u', 'š' => 's', 'ž' => 'z')); }
function get_permalink($id) { return 'https://example.test/reviews/' . (int) $id . '/'; }
function wpautop($text) { return '<p>' . preg_replace('/\n\s*\n/', "</p>\n<p>", trim((string) $text)) . '</p>'; }
function wp_kses_post($html) { return (string) $html; }
function nocache_headers() { $GLOBALS['nocache'] = true; }

class WP_Error {
    public $code; public $message; public $data;
    public function __construct($code = '', $message = '', $data = array()) { $this->code = $code; $this->message = $message; $this->data = $data; }
    public function get_error_code() { return $this->code; }
}
class WP_REST_Server { const READABLE = 'GET'; }
class WP_REST_Request implements ArrayAccess {
    private $params; private $route;
    /** Takes its values, or as in WordPress a method and a route. */
    public function __construct($params = array(), $route = '') { $this->params = is_array($params) ? $params : array(); $this->route = $route; }
    public function get_route() { return $this->route; }
    public function get_param($key) { return $this->params[$key] ?? null; }
    public function set_param($key, $value) { $this->params[$key] = $value; }
    public function offsetExists($key): bool { return isset($this->params[$key]); }
    public function offsetGet($key): mixed { return $this->get_param($key); }
    public function offsetSet($key, $value): void { $this->params[$key] = $value; }
    public function offsetUnset($key): void { unset($this->params[$key]); }
}
class WP_REST_Response {
    public $data; public $headers = array();
    public function __construct($data) { $this->data = $data; }
    public function header($name, $value) { $this->headers[$name] = $value; }
    public function get_data() { return $this->data; }
    public function is_error() { return is_wp_error($this->data); }
    public function as_error() { return $this->data; }
}
/** Answers with the route that the plugin registered. */
function rest_do_request($request) {
    foreach ($GLOBALS['rest'] ?? array() as $path => $args) {
        if (preg_match('~^/' . $path . '$~', $request->get_route(), $found)) {
            foreach (array_filter($found, 'is_string', ARRAY_FILTER_USE_KEY) as $key => $value) { $request->set_param($key, $value); }
            $data = call_user_func($args['callback'], $request);
            return $data instanceof WP_REST_Response ? $data : new WP_REST_Response($data);
        }
    }
    return new WP_REST_Response(new WP_Error('rest_no_route'));
}

#[AllowDynamicProperties]
class AAT_SQLite_WPDB {
    public $prefix = 'wp_';
    public $options = 'wp_options';
    public $posts = 'wp_posts';
    public $postmeta = 'wp_postmeta';
    public $last_error = '';
    public $queries = 0;
    private $pdo;
    private $inserts = array();
    public function __construct(PDO $pdo) { $this->pdo = $pdo; }
    public function suppress_errors($suppress = true) { return false; }
    public function esc_like($text) { return (string) $text; }
    public function prepare($sql, ...$args) {
        $args = count($args) === 1 && is_array($args[0]) ? array_values($args[0]) : $args;
        $i = 0;
        return preg_replace_callback('/%[sdf%]/', function ($m) use ($args, &$i) {
            if ($m[0] === '%%') { return '%'; }
            $value = $args[$i++] ?? '';
            return $m[0] === '%s' ? $this->pdo->quote((string) $value) : (string) ($m[0] === '%d' ? (int) $value : (float) $value);
        }, $sql);
    }
    private function run($sql) { $this->queries++; return $this->pdo->query($sql); }
    public function get_results($sql, $output = ARRAY_A) { return $this->run($sql)->fetchAll(PDO::FETCH_ASSOC); }
    public function get_row($sql, $output = ARRAY_A) { $row = $this->run($sql)->fetch(PDO::FETCH_ASSOC); return is_array($row) ? $row : null; }
    public function get_var($sql) {
        $sql = preg_replace('/^SHOW TABLES LIKE /', "SELECT name FROM sqlite_master WHERE type = 'table' AND name = ", $sql);
        $value = $this->run($sql)->fetchColumn();
        return $value === false ? null : $value;
    }
    public function get_col($sql) { return $this->run($sql)->fetchAll(PDO::FETCH_COLUMN); }
    public function exec($sql) { return $this->pdo->exec($sql); }
    public function get_charset_collate() { return ''; }
    /** The few statements that the plugin writes in the words of MySQL. */
    public function query($sql) { return $this->pdo->exec(preg_replace('/^\s*TRUNCATE TABLE/', 'DELETE FROM', $sql)); }
    public function insert($table, $data) {
        $key = $table . implode(',', array_keys($data));
        $this->inserts[$key] = $this->inserts[$key] ?? $this->pdo->prepare("INSERT INTO $table (" . implode(', ', array_keys($data)) . ') VALUES (' . implode(', ', array_fill(0, count($data), '?')) . ')');
        $this->inserts[$key]->execute(array_values($data));
        return 1;
    }
    public function update($table, $data, $where) { return $this->write("UPDATE $table SET " . $this->named($data, ', '), $where); }
    public function delete($table, $where) { return $this->write("DELETE FROM $table", $where); }
    private function write($sql, $where) { return $this->pdo->exec($sql . ' WHERE ' . $this->named($where, ' AND ')); }
    private function named($data, $between) { return implode($between, array_map(function ($field) use ($data) { return $field . ' = ' . $this->pdo->quote((string) $data[$field]); }, array_keys($data))); }
}
