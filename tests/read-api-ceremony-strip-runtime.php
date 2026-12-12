<?php
/**
 * Runtime test: AAT_Read_API::ceremony_strip(), the data of the theme's
 * ceremony strip (one bar for each ceremony).
 *
 * It proves the answer (rows, order, reader text), and the cache rule: a warm
 * call makes no database query, a new dataset stamp builds again, and an
 * unavailable Ledger answers an empty array that is not stored.
 *
 * Run: php tests/read-api-ceremony-strip-runtime.php
 */

define('ABSPATH', __DIR__ . '/');
define('ARRAY_A', 'ARRAY_A');
define('AAT_VERSION', 'test');

$checks = 0;
function cs_assert($ok, $message) {
    global $checks;
    ++$checks;
    if (!$ok) {
        fwrite(STDERR, "FAIL: $message\n");
        exit(1);
    }
}

// WordPress, as far as the method uses it.
class WP_Error {
    public $code;
    public function __construct($code = '', $message = '', $data = array()) { $this->code = $code; }
}
function is_wp_error($value) { return $value instanceof WP_Error; }
function add_action() {}
function wp_json_encode($value) { return json_encode($value); }
$GLOBALS['cs_options'] = array('aat_explorer_snapshot_revision' => '');
function get_option($name, $default = false) { return $GLOBALS['cs_options'][$name] ?? $default; }
$GLOBALS['cs_transients'] = array();
function get_transient($key) { return array_key_exists($key, $GLOBALS['cs_transients']) ? $GLOBALS['cs_transients'][$key] : false; }
function set_transient($key, $value, $ttl = 0) { $GLOBALS['cs_transients'][$key] = $value; return true; }

/** The database: answers the two queries of the strip and counts every query. */
final class CS_DB {
    public $prefix = 'wp_';
    public $queries = array();
    public $ceremonies = array();
    public $winners = array();
    public function get_results($sql, $output = null) {
        $this->queries[] = $sql;
        if (strpos($sql, 'wp_aat_ceremonies') !== false) {
            $rows = $this->ceremonies;
            if ($rows !== null && stripos($sql, 'ORDER BY ce.ceremony ASC') !== false) {
                usort($rows, function ($a, $b) { return $a['ceremony'] <=> $b['ceremony']; });
            }
            return $rows;
        }
        if (strpos($sql, 'wp_academy_awards') !== false) {
            return $this->winners;
        }
        return null;
    }
}
$GLOBALS['wpdb'] = new CS_DB();

/** The part of the plugin the method asks. */
final class Academy_Awards_Table {
    public $stamp = 'stamp-1';
    public static function get_instance() { static $one; return $one ?: ($one = new self()); }
    public function get_dataset_stamp() { return $this->stamp; }
    public function get_label_rules_state() { return 'rules-1'; }
    public function ordinal($n) { return $n . (in_array($n % 100, array(11, 12, 13), true) ? 'th' : (array(1 => 'st', 2 => 'nd', 3 => 'rd')[$n % 10] ?? 'th')); }
    public function get_ceremony_url($n) { return 'https://example.test/oscars/ceremony/' . (int) $n . '/'; }
    public function format_pipe_list($value) {
        $values = array_values(array_filter(array_map('trim', explode('|', (string) $value)), 'strlen'));
        return count($values) > 1 ? implode(', ', array_slice($values, 0, -1)) . ' and ' . end($values) : (string) ($values[0] ?? '');
    }
}

require dirname(__DIR__) . '/includes/class-aat-read-api.php';

$db = $GLOBALS['wpdb'];
$plugin = Academy_Awards_Table::get_instance();

// 1. No Ledger tables: an empty array, and nothing is stored.
$db->ceremonies = null;
cs_assert(AAT_Read_API::ceremony_strip() === array(), 'Without the Ledger tables the strip is an empty array.');
cs_assert($GLOBALS['cs_transients'] === array(), 'An unavailable answer is not stored.');
$db->ceremonies = array();
cs_assert(AAT_Read_API::ceremony_strip() === array() && $GLOBALS['cs_transients'] === array(), 'An empty ceremony table is not stored either.');

// 2. The rows: oldest first, the count, the winner as reader text, the link.
$db->ceremonies = array(
    array('ceremony' => '98', 'year_label' => '2025', 'nominations' => '144'),
    array('ceremony' => '1', 'year_label' => '1927/28', 'nominations' => '77'),
    array('ceremony' => '99', 'year_label' => '2026', 'nominations' => '0'),
    array('ceremony' => '2', 'year_label' => '1928/29', 'nominations' => '38'),
);
$db->winners = array(
    array('ceremony' => '98', 'film' => 'One Battle after Another'),
    array('ceremony' => '1', 'film' => 'Wings'),
    array('ceremony' => '1', 'film' => 'A second row for the same ceremony'),
    array('ceremony' => '2', 'film' => 'The Broadway Melody | A Second Film'),
);
$db->queries = array();
$strip = AAT_Read_API::ceremony_strip();
cs_assert(count($db->queries) === 2, 'A cold call makes two queries: the ceremonies and the Best Picture winners.');
cs_assert(array_column($strip, 'ceremony') === array(1, 2, 98, 99), 'The rows are in ceremony order, oldest first, with integer numbers.');
cs_assert($strip[0] === array(
    'ceremony' => 1,
    'name' => '1st Academy Awards',
    'year_label' => '1927/28',
    'nominations' => 77,
    'best_picture' => 'Wings',
    'url' => 'https://example.test/oscars/ceremony/1/',
), 'A row holds the number, the name, the year label, the nomination count, the Best Picture winner and the link.');
cs_assert($strip[1]['best_picture'] === 'The Broadway Melody and A Second Film', 'A winner with more than one film reads as prose.');
cs_assert($strip[2]['name'] === '98th Academy Awards' && $strip[2]['nominations'] === 144 && $strip[2]['best_picture'] === 'One Battle after Another', 'The newest decided ceremony carries its count and its winner.');
cs_assert($strip[3]['best_picture'] === '' && $strip[3]['nominations'] === 0, 'A ceremony with no winner on file has an empty winner and a count of 0.');

// 3. Warm: the same answer, and no query.
$db->queries = array();
cs_assert(AAT_Read_API::ceremony_strip() === $strip, 'A warm call gives the same rows.');
cs_assert($db->queries === array(), 'A warm call makes no database query.');
cs_assert(count($GLOBALS['cs_transients']) === 1, 'The strip is stored one time.');

// 4. A new dataset: the old answer stops, the new one is built and stored.
$plugin->stamp = 'stamp-2';
$db->ceremonies[] = array('ceremony' => '100', 'year_label' => '2027', 'nominations' => '5');
$db->queries = array();
$next = AAT_Read_API::ceremony_strip();
cs_assert(count($db->queries) === 2 && count($next) === 5 && end($next)['ceremony'] === 100, 'A new dataset stamp builds the strip again.');
$db->queries = array();
AAT_Read_API::ceremony_strip();
cs_assert($db->queries === array(), 'The new answer is warm on the next call.');

// 5. A repair that changes facts without a new stamp also stops the old answer.
$GLOBALS['cs_options']['aat_explorer_snapshot_revision'] = 'r2';
$db->queries = array();
AAT_Read_API::ceremony_strip();
cs_assert(count($db->queries) === 2, 'A new snapshot revision builds the strip again.');

echo "Read API ceremony strip runtime passed: $checks checks.\n";
