<?php
/**
 * An update with new count rules corrects the tables that an older version built: one
 * time, in the background, and while visitors read them. The real plugin works here over
 * the 18 ceremonies of the bundled ledger with a name that was never an official nominee.
 *
 * The live site stores a database version ahead of the plugin's, so the rest of the
 * update never runs there. In 2.14.1 the new counts stayed away for that reason.
 * On a site without such a number the first request after an update does all of it.
 */

$root = dirname(__DIR__);
require __DIR__ . '/fixtures/ledger-plugin.php';
function load_plugin_textdomain($domain, $old = false, $folder = '') { return true; }
function get_page_by_path($path) { return null; }

$checks = 0;
function same($actual, $wanted, $message) {
    global $checks;
    $checks++;
    if ($actual !== $wanted) {
        fwrite(STDERR, "FAIL: $message\n  wanted " . json_encode($wanted) . "\n  got    " . json_encode($actual) . "\n");
        exit(1);
    }
}

/** Counts the writes, keeps the smallest ledger that a visitor could read, and can end a run or refuse a row. */
class Watched_WPDB extends AAT_SQLite_WPDB {
    public $writes = 0, $smallest = PHP_INT_MAX, $ends_after = PHP_INT_MAX, $refuses = 0;
    private function wrote($result) {
        $this->smallest = min($this->smallest, (int) $this->get_var('SELECT COUNT(*) FROM wp_aat_award_facts'), (int) $this->get_var('SELECT COUNT(*) FROM wp_aat_entity_stats'));
        if (++$this->writes >= $this->ends_after) {
            throw new Exception('The server ended this run.');
        }
        return $result;
    }
    public function query($sql) { return $this->wrote(parent::query($sql)); }
    public function insert($table, $data) {
        if ($this->refuses && $table === 'wp_aat_award_facts' && $data['source_award_id'] === $this->refuses) {
            $this->last_error = 'Data too long';
            return false;
        }
        return $this->wrote(parent::insert($table, $data));
    }
    public function update($table, $data, $where) { return $this->wrote(parent::update($table, $data, $where)); }
    public function delete($table, $where) { return $this->wrote(parent::delete($table, $where)); }
}

/* ---- The ledger, and its tables ------------------------------------------ */

$file = fopen($root . '/data/oscars.csv', 'r');
$header = array_map(function ($name) { return trim((string) preg_replace('/^\xEF\xBB\xBF/', '', (string) $name)); }, fgetcsv($file, 0, "\t", '"', ''));
$ledger = $considered = array();
while (($line = fgetcsv($file, 0, "\t", '"', '')) !== false) {
    $row = array_combine($header, array_pad($line, count($header), ''));
    $row = array(
        'ceremony' => (int) $row['Ceremony'], 'year' => $row['Year'], 'class' => $row['Class'], 'canonical_category' => $row['CanonicalCategory'], 'category' => $row['Category'], 'film' => $row['Film'], 'film_id' => $row['FilmId'],
        'name' => $row['Name'], 'nominees' => $row['Nominees'], 'nominee_ids' => $row['NomineeIds'], 'winner' => strtoupper(trim($row['Winner'])) === 'TRUE' ? 1 : 0, 'detail' => $row['Detail'], 'note' => $row['Note'], 'citation' => $row['Citation'],
    );
    $ledger[] = $row;
    if (!$row['winner'] && strpos($row['note'], 'THIS IS NOT AN OFFICIAL NOMINATION') !== false) {
        $considered[] = $row['ceremony'];
    }
}
fclose($file);
same(array(count($considered), count(array_unique($considered))), array(82, 18), 'Names that were never official nominees, and their ceremonies');
$ledger = array_filter($ledger, function ($row) use ($considered) { return in_array($row['ceremony'], $considered, true); });
$rows = count($ledger);
foreach ($ledger as $row) {
    $wpdb->insert('wp_academy_awards', $row);
}

$wpdb = $GLOBALS['wpdb'] = new Watched_WPDB($pdo);
foreach (array('posts', 'postmeta', 'terms', 'term_taxonomy', 'term_relationships') as $name) {
    $wpdb->$name = 'wp_' . $name;
}
require $root . '/academy-awards-table.php';
$plugin = Academy_Awards_Table::get_instance();
$build = new ReflectionMethod($plugin, 'rebuild_reporting_tables');
$build->setAccessible(true);

const TABLES = array('ceremonies' => 'ceremony', 'categories' => 'category_slug', 'entities' => 'entity_id', 'award_facts' => 'source_award_id', 'award_nominees' => 'source_award_id, entity_id, nominee_ordinal', 'ceremony_stats' => 'ceremony', 'category_stats' => 'category_slug', 'entity_stats' => 'entity_id');
/** Every table with all of its rows, but without the number and the time of a write. */
function tables() {
    $tables = array();
    foreach (TABLES as $name => $order) {
        $tables[$name] = array_map(function ($row) {
            return implode('|', array_diff_key($row, array('id' => 0, 'created_at' => 0, 'updated_at' => 0)));
        }, $GLOBALS['wpdb']->get_results("SELECT * FROM wp_aat_$name ORDER BY $order"));
    }
    return $tables;
}
/** The tables as the version before the count rules left them, and the counts that the pages keep. */
function older_tables() {
    global $pdo, $plugin, $wpdb;
    $pdo->exec("UPDATE wp_aat_entity_stats SET nominations = nominations + 1 WHERE entity_id IN (SELECT film_entity_id FROM wp_aat_award_facts WHERE official = 0 UNION SELECT primary_entity_id FROM wp_aat_award_facts WHERE official = 0)");
    $pdo->exec("UPDATE wp_aat_category_stats SET nominations = (SELECT COUNT(*) FROM wp_aat_award_facts f WHERE f.category_slug = wp_aat_category_stats.category_slug)");
    $pdo->exec("UPDATE wp_aat_ceremony_stats SET nominations = (SELECT COUNT(*) FROM wp_aat_award_facts f WHERE f.ceremony = wp_aat_ceremony_stats.ceremony)");
    $pdo->exec('UPDATE wp_aat_award_facts SET official = 1');
    $pdo->exec("UPDATE wp_aat_entities SET label = 'Broadway Melody of 1936|Folies Bergere' WHERE entity_id = 'tt0026144'");
    $pdo->exec("INSERT INTO wp_aat_entities (entity_id, entity_type, label) VALUES ('tt9999999', 'title', 'A film that left the ledger'); DELETE FROM wp_aat_award_nominees WHERE source_award_id = 40");
    $GLOBALS['transients'] = $GLOBALS['planned'] = array();
    unset($GLOBALS['options']['aat_count_rules_version']);
    update_option('aat_db_version', '99.0'); // As on the live site.
    $plugin->get_hub_page_stats();
    $plugin->get_category_summary('BEST PICTURE');
    list($wpdb->writes, $wpdb->smallest) = array(0, PHP_INT_MAX);
}
/** A request of a visitor plans the work, and the scheduled event does it. */
function visit() {
    do_action('plugins_loaded');
    return isset($GLOBALS['planned']['aat_recount']);
}
function run() {
    unset($GLOBALS['planned']['aat_recount']);
    do_action('aat_recount');
}

$pdo->beginTransaction();
same($build->invoke($plugin)['insert_failures'], 0, 'Rows that the builder could not write');
$right = tables();
same(array(count($right['award_facts']), (int) $wpdb->get_var('SELECT SUM(official) FROM wp_aat_award_facts')), array($rows, $rows - 82), 'Rows and nominations');
$best_picture = $plugin->get_category_summary('BEST PICTURE')['nominations'];

/* ---- One update ------------------------------------------------------------ */

older_tables();
same($plugin->get_hub_page_stats()['total_nominations'], $rows, 'The older tables count every row');
same($plugin->get_category_summary('BEST PICTURE')['nominations'], $best_picture + 4, 'And every row of a category');
same(visit(), true, 'The first request plans the rebuild, although the stored database version is ahead');
$announced = 0;
add_action('aat_reporting_tables_rebuilt', function () use (&$announced) { $announced++; });
run();
same(tables(), $right, 'The tables after the rebuild');
same($announced, 1, 'The caches hear about it');
same($wpdb->smallest, $rows, 'Rows that a visitor could read at every moment');
same($wpdb->writes < 600, true, "Only what differs is written ({$wpdb->writes} writes)");
same($plugin->get_hub_page_stats()['total_nominations'], $rows - 82, 'The total of the front page is new at once');
same($plugin->get_category_summary('BEST PICTURE')['nominations'], $best_picture, 'The count of a category too');
same(visit(), false, 'No later request plans it again');
$wpdb->writes = 0;
run();
same($wpdb->writes, 0, 'A second event writes nothing');

/* ---- A run that breaks ------------------------------------------------------- */

older_tables();
visit();
$wpdb->ends_after = 40;
try {
    run();
    same(true, false, 'The run ends early');
} catch (Exception $end) {
    $wpdb->ends_after = PHP_INT_MAX;
}
same($wpdb->smallest, $rows, 'The ledger stays complete');
same(visit(), false, 'Nobody starts a second run while the first can still work');
delete_transient('aat_recount_lock'); // It ends after 10 minutes.
same(visit(), true, 'Then the next request plans it again');
run();
same(tables(), $right, 'The second run ends the work');

/* ---- A row that the database refuses, and an empty ledger ---------------------- */

$pdo->exec('DELETE FROM wp_aat_award_facts WHERE source_award_id IN (7, 8)');
$wpdb->refuses = 7;
$built = $build->invoke($plugin);
same($built['insert_failures'], 1, 'The builder reports the row that is missing');
same(array_column(array_column(get_option('aat_reporting_insert_failures')['failures'], 'row'), 'source_award_id'), array(7), 'It names the row for the audit');
same((int) $wpdb->get_var('SELECT COUNT(*) FROM wp_aat_award_facts'), $rows - 1, 'And writes the others');
$wpdb->refuses = 0;
$build->invoke($plugin);
same(array(tables() === $right, get_option('aat_reporting_insert_failures')), array(true, false), 'The next rebuild writes it and clears the report');

/* ---- A database version behind the plugin's, as on a site without that number --- */

list($GLOBALS['rewrites'], $GLOBALS['flushes'], $GLOBALS['options']['aat_rewrite_version']) = array(array(), 0, '2.0.0');
update_option('aat_db_version', '2.0.0');
do_action('plugins_loaded');
same(array(get_option('aat_db_version'), $GLOBALS['rewrites'], $GLOBALS['flushes']), array(AAT_VERSION, array(), 0), 'The first request brings the tables up to date, and no address: WordPress has no list of addresses yet, so a rule would end the request');
same(tables(), $right, 'The tables are right');
$plugin->init();
same(array(count($GLOBALS['rewrites']) > 0, $GLOBALS['flushes'], get_option('aat_rewrite_version')), array(true, 1, AAT_VERSION), 'The addresses are new as soon as WordPress can take them');

$pdo->exec('DELETE FROM wp_academy_awards');
$build->invoke($plugin);
same(array_map('count', tables()), array_fill_keys(array_keys(TABLES), 0), 'An empty ledger leaves no row behind');
$pdo->rollBack();

echo "ok: $checks checks\n";
