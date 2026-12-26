<?php
/**
 * The record of the Academy holds names that were never official nominees: write-in
 * candidates, names that a board only considered, nominations that it took back. The
 * record shows them, and no count holds them.
 *
 * This test builds the tables with the real builder of the plugin, from the bundled
 * ledger with the rows as the live site has them. It takes each count directly from the
 * source a second time and compares the two, then reads the public answers.
 */

$root = dirname(__DIR__);
$scratch = sys_get_temp_dir() . '/aat-official-counts-' . getmypid() . '/';
mkdir($scratch . 'wp-admin/includes', 0700, true);
file_put_contents($scratch . 'wp-admin/includes/upgrade.php', '<?php');
register_shutdown_function(function () use ($scratch) {
    unlink($scratch . 'wp-admin/includes/upgrade.php');
    rmdir($scratch . 'wp-admin/includes');
    rmdir($scratch . 'wp-admin');
    rmdir($scratch);
});
define('ABSPATH', $scratch);
define('ARRAY_A', 'ARRAY_A');
define('MINUTE_IN_SECONDS', 60);
define('HOUR_IN_SECONDS', 3600);
define('DAY_IN_SECONDS', 86400);

require __DIR__ . '/fixtures/ledger-wordpress.php';
function plugin_dir_path($file) { return dirname($file) . '/'; }
function plugin_dir_url($file) { return 'https://example.test/plugin/'; }
function plugin_basename($file) { return basename(dirname($file)) . '/' . basename($file); }
function register_activation_hook($file, $callback) {}
function register_deactivation_hook($file, $callback) {}
function add_shortcode($tag, $callback) {}
function wp_next_scheduled($hook) { return false; }
function wp_schedule_event($time, $recurrence, $hook) { return true; }
function wp_schedule_single_event($time, $hook) { return true; }
function wp_parse_args($args, $defaults = array()) { return array_merge($defaults, $args); }
function delete_option($key) { unset($GLOBALS['options'][$key]); return true; }
function current_time($type) { return '2026-01-01 00:00:00'; }
function __($text, $domain = '') { return $text; }
function _n($one, $many, $count, $domain = '') { return $count === 1 ? $one : $many; }
function wp_check_invalid_utf8($text, $strip = false) { return $text; }
function sanitize_textarea_field($text) { return trim(strip_tags((string) $text)); }
function get_posts($args) { return array(); } // No reviews.
function wp_send_json($data) { $GLOBALS['sent'] = $data; }

/** What dbDelta does with a new table: the columns and the keys that the plugin asks for. */
function dbDelta($sql) {
    preg_match('/CREATE TABLE (\S+) \((.*)\)/s', $sql, $table);
    $columns = $keys = array();
    foreach (array_filter(array_map('trim', explode("\n", $table[2]))) as $line) {
        if (preg_match('/^(PRIMARY|UNIQUE)? ?KEY *\w* *\((.*)\),?$/', $line, $key)) {
            $keys[] = array($key[1] !== '' ? 'UNIQUE' : '', preg_replace('/\(\d+\)/', '', $key[2]));
            continue;
        }
        list($name, $type) = explode(' ', rtrim($line, ','), 2);
        $default = preg_match("/DEFAULT ('[^']*'|\d+|CURRENT_TIMESTAMP)/", $type, $value) ? ' DEFAULT ' . $value[1] : '';
        $columns[] = $name . (strpos($type, 'AUTO_INCREMENT') !== false ? ' INTEGER PRIMARY KEY AUTOINCREMENT' : (strpos($type, 'int(') !== false ? ' INTEGER' : ' TEXT') . $default);
    }
    $GLOBALS['wpdb']->exec('CREATE TABLE IF NOT EXISTS ' . $table[1] . ' (' . implode(', ', $columns) . ')');
    foreach ($keys as $at => $key) {
        $GLOBALS['wpdb']->exec('CREATE ' . $key[0] . ' INDEX IF NOT EXISTS ' . $table[1] . '_' . $at . ' ON ' . $table[1] . ' (' . $key[1] . ')');
    }
}

$failures = array();
$checks = 0;
function check($condition, $message) {
    global $failures, $checks;
    $checks++;
    if (!$condition) {
        $failures[] = $message;
    }
}
function same($actual, $wanted, $message) {
    check($actual === $wanted, $message . ': wanted ' . json_encode($wanted) . ', got ' . json_encode($actual));
}

/* ---- The ledger ------------------------------------------------------- */

$pdo = new PDO('sqlite::memory:');
$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
$pdo->sqliteCreateFunction('CONCAT', function (...$parts) { return implode('', $parts); });
$pdo->sqliteCreateFunction('REGEXP', function ($pattern, $text) { return preg_match('~' . str_replace('~', '\~', $pattern) . '~', (string) $text); });
$pdo->sqliteCreateFunction('FIND_IN_SET', function ($item, $list) { return (int) array_search((string) $item, array_merge(array(null), explode(',', (string) $list)), true); });
$wpdb = $GLOBALS['wpdb'] = new AAT_SQLite_WPDB($pdo);
foreach (array('posts', 'postmeta', 'terms', 'term_taxonomy', 'term_relationships') as $name) {
    $wpdb->$name = 'wp_' . $name; // An empty media library.
}
$pdo->exec('CREATE TABLE wp_options (option_id INTEGER PRIMARY KEY, option_name TEXT, option_value TEXT, autoload TEXT);
    CREATE TABLE wp_academy_awards (id INTEGER PRIMARY KEY, ceremony INTEGER, year TEXT, class TEXT, canonical_category TEXT, category TEXT, film TEXT, film_id TEXT, name TEXT, nominees TEXT, nominee_ids TEXT, winner INTEGER, detail TEXT, note TEXT, citation TEXT);
    CREATE TABLE wp_posts (ID INTEGER PRIMARY KEY, post_type TEXT, post_status TEXT, post_title TEXT, post_name TEXT, post_mime_type TEXT, post_date TEXT); CREATE TABLE wp_postmeta (post_id INTEGER, meta_key TEXT, meta_value TEXT);
    CREATE TABLE wp_terms (term_id INTEGER, name TEXT); CREATE TABLE wp_term_taxonomy (term_id INTEGER, term_taxonomy_id INTEGER, taxonomy TEXT); CREATE TABLE wp_term_relationships (object_id INTEGER, term_taxonomy_id INTEGER)');

$source = array();
$file = fopen($root . '/data/oscars.csv', 'r');
$header = array_map(function ($name) { return trim((string) preg_replace('/^\xEF\xBB\xBF/', '', (string) $name)); }, fgetcsv($file, 0, "\t", '"', ''));
$pdo->beginTransaction();
while (($line = fgetcsv($file, 0, "\t", '"', '')) !== false) {
    $row = array_combine($header, array_pad($line, count($header), ''));
    if (strpos($row['Category'], 'FOREIGN LANGUAGE FILM AWARD') !== false) {
        // On the live site the 7 films of these first awards stand in the fields of the nominee too.
        $row['Name'] = $row['Nominees'] = $row['Film'];
        $row['NomineeIds'] = $row['FilmId'];
    }
    $row = array(
        'id' => count($source) + 1, 'ceremony' => (int) $row['Ceremony'], 'year' => $row['Year'], 'class' => $row['Class'],
        'canonical_category' => $row['CanonicalCategory'], 'category' => $row['Category'], 'film' => $row['Film'], 'film_id' => $row['FilmId'],
        'name' => $row['Name'], 'nominees' => $row['Nominees'], 'nominee_ids' => $row['NomineeIds'],
        'winner' => strtoupper(trim($row['Winner'])) === 'TRUE' ? 1 : 0, 'detail' => $row['Detail'], 'note' => $row['Note'], 'citation' => $row['Citation'],
    );
    $source[] = $row;
    $wpdb->insert('wp_academy_awards', $row);
}
fclose($file);

/* ---- The same counts, taken directly from the source ------------------ */

$wanted = array('entity' => array(), 'category' => array(), 'ceremony' => array());
$total = 0;
foreach ($source as $row) {
    $official = $row['winner'] || strpos($row['note'], 'THIS IS NOT AN OFFICIAL NOMINATION') === false ? 1 : 0;
    $total += $official;
    preg_match('/tt\d+/', $row['film_id'], $film);
    preg_match_all('/(?:tt|nm|co)\d+/', strtolower($row['nominee_ids']), $people);
    $keys = array('entity' => array_unique(array_merge($film, $people[0])), 'category' => array(sanitize_title($row['canonical_category'])), 'ceremony' => array($row['ceremony']));
    foreach ($keys as $kind => $ids) {
        foreach ($ids as $id) {
            $wanted[$kind][$id] = $wanted[$kind][$id] ?? array(0, 0, array());
            $wanted[$kind][$id][0] += $official;
            $wanted[$kind][$id][1] += $row['winner'];
            $wanted[$kind][$id][2][$row['ceremony']] = true;
        }
    }
}
same(count($source) - $total, 82, 'Rows that are no nominations');

/* ---- The real builder -------------------------------------------------- */

require $root . '/academy-awards-table.php';
$plugin = Academy_Awards_Table::get_instance();
$build = new ReflectionMethod($plugin, 'rebuild_reporting_tables');
$build->setAccessible(true);
$built = $build->invoke($plugin);
same($built['insert_failures'], 0, 'Rows that the builder could not write');

foreach (array('entity' => 'entity_id', 'category' => 'category_slug', 'ceremony' => 'ceremony') as $kind => $key) {
    $stats = $wpdb->get_results("SELECT * FROM wp_aat_{$kind}_stats");
    same(count($stats), count($wanted[$kind]), "Number of $kind rows");
    $wrong = array();
    foreach ($stats as $row) {
        $count = $wanted[$kind][$row[$key]] ?? array(-1, -1, array());
        if ((int) $row['nominations'] !== $count[0] || (int) $row['wins'] !== $count[1] || (isset($row['ceremonies']) && (int) $row['ceremonies'] !== count($count[2]))) {
            $wrong[] = $row[$key] . ' ' . $row['nominations'] . '/' . $row['wins'] . ' for ' . $count[0] . '/' . $count[1];
        }
    }
    same(array_slice($wrong, 0, 8), array(), count($wrong) . " wrong counts of a $kind");
}
$pdo->commit();

/* ---- The public answers ------------------------------------------------- */

AAT_Read_API::register_routes();
function answer($route, $params = array()) {
    $request = new WP_REST_Request('GET', '/' . AAT_Read_API::NS . '/' . $route);
    foreach ($params as $key => $value) {
        $request->set_param($key, $value);
    }
    return rest_do_request($request)->get_data();
}
$count = function ($kind, $id) use ($wanted) { return array('nominations' => $wanted[$kind][$id][0], 'wins' => $wanted[$kind][$id][1]); };
$numbers = function ($data) { return array('nominations' => (int) ($data['nominations'] ?? -1), 'wins' => (int) ($data['wins'] ?? -1)); };

$status = answer('status');
same($numbers($status['dataset'] ?? array()), array('nominations' => $total, 'wins' => array_sum(array_column($source, 'winner'))), 'The whole ledger');
$hub = $plugin->get_hub_page_stats();
same(array($hub['total_records'], $hub['total_nominations']), array(count($source), $total), 'Rows and nominations of the front page');

// The Godfather: 10 nominations, and the score of Nino Rota that the Academy took back.
$godfather = 'tt0068646';
$list = answer('nominations', array('entity' => $godfather, 'per_page' => 50));
same(array($list['total'], $list['nominations'], $list['wins']), array(11, 10, 3), 'Rows, nominations and wins in the list of The Godfather');
$not_official = array_values(array_filter($list['items'], function ($record) { return !$record['official']; }));
same(array_column($not_official, 'credit'), array('Nino Rota'), 'What the list marks');
same($numbers(answer('entities/' . $godfather)), $count('entity', $godfather), 'The dossier of The Godfather');
same(AAT_Read_API::entity_summary($godfather)['nominations'], 10, 'The summary for a review of The Godfather');

// The Bicycle Thief stands 2 times in the row of its Oscar, and the Oscar counts 1 time.
same($numbers(answer('entities/tt0040522')), array('nominations' => 2, 'wins' => 1), 'The dossier of The Bicycle Thief');

// A name that the Academy only considered keeps its page and its place in the search, but leads no list.
$considered = array_keys(array_filter($wanted['entity'], function ($entry) { return $entry[0] === 0; }));
check(count($considered) > 50, 'The ledger has names without an official nomination');
$person = array_values(preg_grep('/^nm/', $considered))[0];
same($numbers(answer('entities/' . $person)), array('nominations' => 0, 'wins' => 0), 'The dossier of a name without an official nomination');
check(in_array($person, array_column(answer('search', array('q' => $wpdb->get_var("SELECT label FROM wp_aat_entities WHERE entity_id = '$person'")))['results'] ?? array(), 'id'), true), 'The search finds that name');
foreach (array('unwon', 'most-nominated-people') as $preset) {
    $groups = answer('groups', array('by' => 'person', 'preset' => $preset, 'per_page' => 50));
    $last = answer('groups', array('by' => 'person', 'preset' => $preset, 'per_page' => 50, 'page' => $groups['pages']));
    check(min(array_column($last['items'], 'nominations')) > 0, "Everybody in the list $preset has a nomination");
}

// The caches of the version before hold the old numbers.
$ceremonies = array_unique(array_column(array_filter($source, function ($row) { return !AAT_Read_API::is_nomination($row); }), 'ceremony'));
foreach ($ceremonies as $ceremony) {
    $GLOBALS['transients']['aat_ceremony_rollup_v3_' . $ceremony] = array('most_nominated' => array('nominations' => 99));
    $films = array();
    foreach ($source as $row) {
        if ($row['ceremony'] === $ceremony && AAT_Read_API::is_nomination($row) && preg_match('/tt\d+/', $row['film_id'], $film)) {
            $films[$film[0]] = ($films[$film[0]] ?? 0) + 1;
        }
    }
    same($plugin->get_ceremony_rollup($ceremony)['most_nominated']['nominations'] ?? 0, max($films), "Most nominations of one film at ceremony $ceremony");
}
$GLOBALS['transients']['aat_title_award_context_v1_' . $godfather] = $list['items'];
same($plugin->get_title_award_context($godfather)['nominations'], 10, 'The Godfather beside its review');
same($numbers($plugin->get_category_summary('ACTRESS IN A LEADING ROLE')), $count('category', 'actress-in-a-leading-role'), 'The summary of Best Actress');

// The list of a category names everybody, and its number holds the official nominees.
$GLOBALS['transients']['aat_category_decade_ledger_v2_' . md5('ACTRESS IN A LEADING ROLE')] = array('decades' => array(), 'decade_order' => array(), 'totals' => array('nominees' => 999));
$listed = $plugin->get_category_decade_ledger('ACTRESS IN A LEADING ROLE');
same($listed['totals']['winners'] + $listed['totals']['nominees'], $wanted['category']['actress-in-a-leading-role'][0], 'Winners and other nominees of Best Actress');
$seventh = array_values(array_filter($listed['decades']['1930s']['ceremonies'], function ($night) { return $night['ceremony'] === 7; }))[0];
same(array_column(array_filter($seventh['nominee_rows'], function ($row) { return !AAT_Read_API::is_nomination($row); }), 'name'), array('Bette Davis'), 'The write-in candidate of 1934 stays in the list');

// The complete table marks the same names.
$_POST = array('category' => 'ACTRESS IN A LEADING ROLE', 'ceremony' => '7');
$plugin->ajax_get_awards_datatable();
same(array_column(array_filter($GLOBALS['sent']['data'], function ($row) { return !$row['official']; }), 'name'), array('Bette Davis'), 'What the complete table marks');
same(count($GLOBALS['sent']['data']), 4, 'The complete table holds every row');

// The first 6 ceremonies cover 2 years each, and one of their rows can name 2 films.
same($plugin->get_title_context_for_imdb_id('tt0019257'), array('title' => 'The Patriot', 'year' => '1928'), 'The film of a ceremony of 2 years');
same($plugin->get_title_context_for_imdb_id('tt0019429')['title'], 'Street Angel', 'The second film of a row');
same($plugin->get_person_context_for_imdb_id('nm0580017')['latest_year'], (string) max(array_map('intval', array_column(array_filter($source, function ($row) { return strpos($row['nominee_ids'], 'nm0580017') !== false; }), 'year'))), 'The latest year of William Cameron Menzies');

// The records of the front page say what the list or the page behind them says.
$facts = array_column(AAT_Read_API::record_facts(), null, 'label');
$said = function ($label) use (&$facts) { return array($facts[$label]['value'] ?? '', $facts[$label]['context'] ?? '', $facts[$label]['url'] ?? ''); };
same(count($facts), 10, 'Records of the front page');
foreach (array('film' => 'Films in the Ledger', 'person' => 'People in the Ledger') as $by => $label) {
    same($said($label)[0], number_format_i18n(answer('groups', array('by' => $by))['total']), $label);
}
$first = answer('groups', array('by' => 'person', 'preset' => 'unwon', 'per_page' => 1))['items'][0];
same($said('Most Nominated Without a Win'), array($first['nominations'] . ' nominations', $first['label'], $first['url']), 'The first of the people without a win');
$wins = array_column(array_filter(answer('groups', array('by' => 'film', 'preset' => 'most-wins-film', 'per_page' => 10))['items'], function ($film) use (&$facts) { return (string) $film['wins'] === $facts['Most Wins by a Single Film']['value']; }), 'label');
check(count($wins) === 3 && array_diff($wins, preg_split('/, | and /', $said('Most Wins by a Single Film')[1])) === array(), 'Three films share the most wins, and the record names all of them: ' . $said('Most Wins by a Single Film')[1]);
check(strpos($said('Most Wins by a Single Film')[2], 'preset=most-wins-film') !== false, 'A shared record opens the list');
$first = answer('groups', array('by' => 'person', 'category' => 'directing', 'winner' => '1', 'per_page' => 1))['items'][0];
same($said('Most Best Director Wins'), array((string) $first['wins'], $first['label'], $first['url']), 'The first of the directors');
$careers = $nights = array();
foreach ($source as $row) {
    if (!AAT_Read_API::is_nomination($row) || in_array($row['class'], array('Special', 'SciTech'), true)) {
        continue;
    }
    $nights[$row['ceremony']] = array(($nights[$row['ceremony']][0] ?? 0) + 1, ($nights[$row['ceremony']][1] ?? 0) + $row['winner']);
    preg_match_all('/nm\d+/', $row['nominee_ids'], $people);
    foreach ($people[0] as $id) {
        $careers[$id] = $careers[$id] ?? array((int) $row['year'], 0);
        $careers[$id][1] = (int) $row['year'];
    }
}
uasort($careers, function ($a, $b) { return ($b[1] - $b[0]) <=> ($a[1] - $a[0]); });
$id = array_key_first($careers);
same($said('Longest Career Span'), array(($careers[$id][1] - $careers[$id][0]) . ' years', $wpdb->get_var("SELECT label FROM wp_aat_entities WHERE entity_id = '$id'") . ", {$careers[$id][0]} to {$careers[$id][1]}", $plugin->build_entity_url_from_id($id)), 'From the first to the last nomination of one person');
uasort($nights, function ($a, $b) { return $b[0] / $b[1] <=> $a[0] / $a[1]; });
same(array_slice($said('Most Competitive Ceremony'), 0, 2), array(implode(':', reset($nights)), $plugin->ordinal(array_key_first($nights)) . ' ceremony (nominees to winners)'), 'The ceremony with the most nominees for one award');

// The Wall and The Race read the map of the whole ledger.
$atlas = AAT_Atlas::data();
same(count($atlas['unofficial']), count($source) - $total, 'Seats that the Wall marks');

if ($failures) {
    fwrite(STDERR, implode("\n", $failures) . "\n" . count($failures) . " of $checks checks failed.\n");
    exit(1);
}
echo "Official counts passed: $checks checks over " . count($source) . " rows.\n";
