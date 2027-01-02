<?php
/**
 * The live ledger over the bundled dataset: the atlas file holds every nomination
 * exactly once and in the documented format, its address changes when the ledger
 * does, and the Wall, Connect, The Race and Beat the Academy render as real pages
 * with links that work before any script runs.
 *
 * Run: php tests/ledger-live-runtime.php
 */

require __DIR__ . '/ledger-sqlite-fixture.php';
require dirname(__DIR__) . '/includes/class-aat-scenes.php';
require dirname(__DIR__) . '/includes/class-aat-ledger-live.php';

class AAT_Test_Query {
    public $is_404 = true; public $is_home = true; public $is_page = false;
    public function set_404() { $this->is_404 = true; $this->is_page = false; }
    public function set($name, $value) { $GLOBALS['query_vars'][$name] = $value; }
}

$checks = 0;
$failures = array();
$check = function ($ok, $message) use (&$checks, &$failures) {
    $checks++;
    if (!$ok) { $failures[] = $message; }
};
global $wpdb;

/* ---- The atlas holds the ledger ---------------------------------------- */

$atlas = AAT_Atlas::data();
$rows = $wpdb->get_results(
    'SELECT f.source_award_id AS id, f.ceremony, f.category_slug, f.winner, f.official, f.film_entity_id AS film FROM wp_aat_award_facts f ORDER BY f.source_award_id'
);
$people = array();
foreach ($wpdb->get_results('SELECT source_award_id AS id, entity_id FROM wp_aat_award_nominees ORDER BY source_award_id, nominee_ordinal') as $credit) {
    $people[$credit['id']][] = $credit['entity_id'];
}
$written = array();
foreach ($rows as $row) {
    $credits = array_values(array_unique($people[$row['id']] ?? array()));
    $written[] = implode(' ', array($row['ceremony'], $row['category_slug'], (int) $row['winner'], (int) $row['official'], $row['film'], implode(',', $credits)));
}

$unpack = function ($packed, $prefix) {
    return array_map(function ($id) use ($prefix) {
        if ($id[0] === '=') { return substr($id, 1); }
        $company = strpos($id, 'c.') === 0;
        return ($company ? 'co' : $prefix) . str_pad(base_convert($company ? substr($id, 2) : $id, 36, 10), 7, '0', STR_PAD_LEFT);
    }, explode('|', $packed));
};
$films = $unpack($atlas['films']['ids'], 'tt');
$names = $unpack($atlas['names']['ids'], 'nm');
$read = array();
$ceremony_of = array();
foreach ($atlas['ceremonies'] as $ceremony) {
    $ceremony_of = array_merge($ceremony_of, array_fill(0, $ceremony[3], $ceremony[0]));
}
$next_film = $next_name = 0;
foreach (explode(';', $atlas['credits']) as $index => $line) {
    $tokens = explode(',', $line);
    $film = array_shift($tokens);
    $film = $film === '' ? '' : $films[$film === '*' ? $next_film++ : (int) base_convert($film, 36, 10)];
    $credits = array();
    foreach ($tokens as $token) { $credits[] = $names[$token === '*' ? $next_name++ : (int) base_convert($token, 36, 10)]; }
    $race = $atlas['races'][ord($atlas['race'][$index]) - AAT_Atlas::RACE_BASE];
    $read[] = implode(' ', array($ceremony_of[$index], $race[0], $atlas['won'][$index], (int) !in_array($index, $atlas['unofficial'], true), $film, implode(',', $credits)));
}
sort($written);
sort($read);
$check(count($written) > 12000 && $read === $written, 'The atlas must decode to exactly the rows of the ledger, each with its film, its nominees, its result and whether it counts as a nomination.');
$check(count($films) === count(explode('|', $atlas['films']['names'])) && count($names) === count(explode('|', $atlas['names']['names'])), 'Every ID in the atlas needs its name.');
$details = 0;
for ($i = 0; $i < strlen($atlas['race']); $i++) { $details += $atlas['races'][ord($atlas['race'][$i]) - AAT_Atlas::RACE_BASE][3]; }
$check($details === count(explode('|', $atlas['details'])), 'Each row of a race with details needs one detail.');

$shouting = array_filter(explode('|', $atlas['names']['names']), function ($name) { return preg_match('/\p{Lu}{4}/u', $name) && !preg_match('/\p{Ll}/u', $name) && strpos($name, ' ') !== false; });
$check(!array_intersect($shouting, array_map('strval', array_column($wpdb->get_results("SELECT label FROM wp_aat_entities WHERE entity_type = 'name'"), 'label'))), 'A person must not be printed in capitals: ' . implode(', ', array_slice($shouting, 0, 3)));
foreach (array(
    "JOHN O'BRIEN MCDONALD III" => "John O'Brien McDonald III",
    'CARLOS DeMATTOS' => 'Carlos DeMattos',
    'DR. C.R. DAILY' => 'Dr. C.R. Daily',
    'ANDRÉ De Winter' => 'André De Winter',
    'the 20TH CENTURY-FOX FILM CORP.' => 'the 20th Century-Fox Film Corp.',
    'RKO RADIO PICTURES INC.' => 'RKO Radio Pictures Inc.',
    'ROY C. STEWART AND SONS' => 'Roy C. Stewart and Sons',
) as $printed => $reads) {
    $check(AAT_Atlas::person($printed) === $reads, "$printed reads like everyone else: " . AAT_Atlas::person($printed));
}
foreach (array('JJ Abrams', 'Lonne Elder III', 'the RCA Manufacturing Company', 'BHP Inc.', 'EECO (Electronic Engineering Company of California)', 'Music and Lyric by DIXSON and Beyoncé Knowles-Carter') as $name) {
    $check(AAT_Atlas::person($name) === $name, "$name stays as it is: " . AAT_Atlas::person($name));
}

$wins = array();
foreach ($wpdb->get_results("SELECT n.entity_id, COUNT(DISTINCT n.source_award_id) AS wins FROM wp_aat_award_nominees n INNER JOIN wp_aat_categories c ON c.category_slug = n.category_slug WHERE n.winner = 1 AND n.entity_type = 'name' AND c.award_class NOT IN ('Special', 'SciTech') GROUP BY n.entity_id ORDER BY wins DESC LIMIT 10") as $row) { $wins[] = (int) $row['wins']; }
$check(array_column($atlas['leaders'], 2) === $wins && $wins[0] > 20, 'The leaders must be the ten people with the most competitive wins.');

/* ---- One address for each state of the ledger --------------------------- */

$key = AAT_Atlas::key();
$check($key === $atlas['key'] && strpos(AAT_Atlas::url(), 'v=' . $key) !== false, 'The address of the atlas must carry its key.');
$queries = $wpdb->queries;
AAT_Atlas::data();
$check(AAT_Atlas::grid()['race'] === $atlas['race'] && $wpdb->queries === $queries, 'A built atlas must answer without a query.');
$check(!isset(AAT_Atlas::grid()['credits']) && strlen((string) json_encode(AAT_Atlas::grid())) < 40000, 'The grid in the page must stay small.');
AAT_Atlas::init();
foreach (array('aat_after_data_import', 'aat_ledger_swapped', 'aat_reporting_tables_rebuilt') as $hook) {
    $before = AAT_Atlas::key();
    do_action($hook);
    $check(AAT_Atlas::key() !== $before, $hook . ' must retire the published atlas.');
}

AAT_Atlas::register_routes();
$current = AAT_Atlas::route_atlas(new WP_REST_Request(array('v' => AAT_Atlas::key())));
$old = AAT_Atlas::route_atlas(new WP_REST_Request(array('v' => $key)));
$check(strpos($current->headers['Cache-Control'], 'immutable') !== false, 'The current key can be kept for good.');
$check(strpos($old->headers['Cache-Control'], 'immutable') === false && $old->get_data()['key'] === AAT_Atlas::key(), 'A retired key must get the current answer for a short time only.');

/* ---- Pictures in batches ------------------------------------------------ */

Academy_Awards_Table::$posters = array('tt0120338' => 7, 'tt0034248' => 9);
Academy_Awards_Table::$portraits = array('nm0000658' => 8);
$faces = AAT_Atlas::route_faces(new WP_REST_Request(array('ids' => 'tt0120338, NM0000658,nm0000031,nm0823315')));
$faces = array_map('get_object_vars', $faces->get_data());
$check(array_keys($faces['faces']) === array('tt0120338', 'nm0000658', 'nm0823315'), 'The pictures the site holds come back, and for Dewey Starkey a film that the ledger does not name. The others are left out.');
$check(array_keys($faces['sets']) === array('tt0120338', 'nm0000658', 'nm0823315') && preg_match('/ 400w$/', $faces['sets']['tt0120338']) && strpos($faces['faces']['tt0120338'], 'resize=200') !== false, 'Each picture of the library names its larger widths too, so a poster in a large frame is sharp.');
foreach (array('', 'tt12', 'co0000001', 'tt0120338,<b>', implode(',', array_map(function ($n) { return 'nm00000' . (10 + $n); }, range(1, 25)))) as $bad) {
    $answer = AAT_Atlas::route_faces(new WP_REST_Request(array('ids' => $bad)));
    $check(is_wp_error($answer) && $answer->data['status'] === 400, 'A bad list of IDs must be refused: ' . substr($bad, 0, 20));
}

/* ---- Routes ------------------------------------------------------------- */

AAT_Ledger_Live::register_rewrites();
$route = function ($path) {
    foreach ($GLOBALS['rewrites'] as $regex => $query) {
        if (preg_match('#' . $regex . '#', $path, $matches)) {
            parse_str((string) preg_replace_callback('/\$matches\[(\d)\]/', function ($m) use ($matches) { return $matches[(int) $m[1]]; }, substr($query, strlen('index.php?'))), $vars);
            return $vars;
        }
    }
    return array();
};
/** Opens a path the way WordPress does and returns [status, page, title]. */
$open = function ($path) use ($route) {
    $parts = explode('?', $path, 2);
    $_GET = array();
    parse_str($parts[1] ?? '', $_GET);
    $GLOBALS['query_vars'] = $route($parts[0]);
    $GLOBALS['status'] = 0;
    $GLOBALS['wp_query'] = new AAT_Test_Query();
    AAT_Ledger_Live::template_redirect();
    ob_start();
    AAT_Ledger_Live::head();
    $head = ob_get_clean();
    return array('status' => $GLOBALS['status'], 'html' => AAT_Ledger_Live::view() === '' ? '' : AAT_Ledger_Live::render_page(), 'title' => AAT_Ledger_Live::document_title('none'), 'head' => $head, 'robots' => AAT_Ledger_Live::robots(array('index' => true)), 'share' => AAT_Ledger_Live::share_tags(array('og:title' => 'Lunara Film')));
};

$paths = array('oscars/wall/', 'oscars/connect/', 'oscars/race/', 'oscars/play/', 'oscars/play/97/');
$titles = array();
foreach ($paths as $path) {
    $page = $open($path);
    $titles[] = $page['title'];
    $document = new DOMDocument();
    $check(@$document->loadHTML('<?xml encoding="utf-8"?>' . $page['html']), $path . ' must be HTML.');
    $xpath = new DOMXPath($document);
    $check($page['status'] === 200 && !$GLOBALS['wp_query']->is_404, $path . ' must answer 200.');
    $check($xpath->query('//h1')->length === 1, $path . ' needs exactly one h1.');
    $check($xpath->query('//*[@style]|//style')->length === 0, $path . ' must leave the design to the stylesheet.');
    $check($xpath->query('//nav//a')->length === 5 && $xpath->query('//nav//a[@aria-current="page"]')->length === 1, $path . ' must lead to the other views and say which one is open.');
    $check(strpos($page['head'], 'rel="canonical" href="https://example.test/' . $path . '"') !== false && !isset($page['robots']['noindex']), $path . ' must be indexable under its own address.');
    $check($page['share']['og:title'] . ' - Lunara Film' === $page['title'], $path . ' must share its own title.');
    foreach ($xpath->query('//input|//canvas|//nav|//section') as $node) {
        $id = $node->getAttribute('id');
        $named = $node->getAttribute('aria-label') !== '' || $node->getAttribute('aria-labelledby') !== '' || ($id !== '' && $xpath->query('//label[@for="' . $id . '"]')->length === 1);
        $check($named, $path . ': <' . $node->nodeName . '> needs a name for a screen reader.');
    }
}
$check(count(array_unique($titles)) === count($paths), 'Every view needs its own title.');
$check($open('oscars/play/999/')['status'] === 404 && !empty($GLOBALS['nocache']), 'A ceremony that does not exist must answer 404.');
foreach (array('oscars/wallpaper/', 'oscars/play/97/extra/', 'oscars/title/tt0120338/') as $path) {
    $check($route($path) === array(), 'The live routes must not take ' . $path);
}

/* ---- Before any script -------------------------------------------------- */

$race = $open('oscars/race/')['html'];
foreach ($atlas['leaders'] as $leader) {
    $check(strpos($race, '/name/' . $leader[0] . '/') !== false && strpos($race, esc_html($leader[1])) !== false, 'The Race must print its standings: ' . $leader[1]);
}
$document = new DOMDocument();
@$document->loadHTML('<?xml encoding="utf-8"?>' . $open('oscars/play/97/')['html']);
$play = new DOMXPath($document);
$years = $play->query('//a[contains(@class, "llv-years__item")]');
$check(array_map(function ($link) { return basename($link->getAttribute('href')); }, iterator_to_array($years)) === array_map('strval', array_reverse(array_column($atlas['ceremonies'], 0))), 'Beat the Academy must link every ceremony, the newest first.');
foreach ($years as $link) {
    $check(trim($play->query('.//*[@class="llv-years__film"]', $link)->item(0)->textContent) !== '' && $play->query('.//img', $link)->length === 1, 'Each year must have a scene and the name of its film.');
}
foreach ($play->query('//ul[@class="llv-years__row"]') as $row) {
    $check($play->query('./li', $row)->length >= 5 && $row->getAttribute('aria-label') !== '', 'A row of years must hold 5 pictures or more, and say which years.');
}
$check($play->query('//a[@aria-current="page" and contains(@class, "llv-years__item")]')->length === 1, 'The wall must mark the year of the page.');
$check(substr_count($open('oscars/wall/')['html'], 'data-llv-spot=') === count(AAT_Ledger_Live::SPOTLIGHTS), 'Every spotlight of the Wall must be in the ledger.');
$check(substr_count($open('oscars/connect/')['html'], 'data-llv-example=') === count(AAT_Ledger_Live::PAIRS), 'Every example of Connect must be in the ledger.');

$pair = $open('oscars/connect/?from=nm0000008&to=nm0000138');
$check(strpos($pair['title'], 'Marlon Brando to Leonardo DiCaprio') === 0 && strpos($pair['html'], 'value="Marlon Brando"') !== false, 'A shared pair must open with both names.');
$check(!empty($pair['robots']['noindex']) && !isset($pair['robots']['index']), 'A pair is one visitor\'s state, not a page to index.');
foreach (array('?from=nm0000008', '?from=nm0000008&to=nm0000008', '?from=nm0000008&to=nm9999999', '?from[]=nm0000008&to=nm0000138', '?from=%22%3E%3Cscript%3E&to=nm0000138') as $query) {
    $page = $open('oscars/connect/' . $query);
    $check($page['status'] === 200 && strpos($page['title'], 'Connect any two nominees') === 0 && strpos($page['html'], '<script>') === false, 'An incomplete or false pair must open the ordinary page: ' . $query);
}

/* ---- Components for the front page -------------------------------------- */

$wall = AAT_Ledger_Live::wall(array('heading' => 'A <b>heading</b>', 'level' => 2));
$check(strpos($wall, '<h1') === false && strpos($wall, 'A &lt;b&gt;heading&lt;/b&gt;') !== false, 'The Wall must take the heading and the level of the place it stands in.');
$doors = AAT_Ledger_Live::doors();
$check(preg_match_all('/<article class="llv-door is-(\w+)" data-llv-door="\1"/', $doors, $order) === 3 && $order[1] === array('play', 'connect', 'race'), 'The question with its posters comes first, over the whole width.');
$check(substr_count($doors, 'data-llv-door=') === 3 && strpos($doors, '<h1') === false && preg_match_all('#href="https://example\.test/oscars/(connect|race|play)/"#', $doors) === 3, 'The front page needs three previews that lead to their pages.');

foreach (array('wall' => array('atlas', 'wall'), 'connect' => array('atlas', 'engine', 'connect'), 'race' => array('atlas', 'engine', 'race'), 'play' => array('atlas', 'engine', 'play'), 'doors' => array('atlas', 'engine', 'race', 'doors'), 'nothing' => array()) as $view => $modules) {
    $GLOBALS['enqueued'] = array();
    AAT_Ledger_Live::enqueue_view($view);
    $expected = array_map(function ($module) { return 'aat-ledger-' . $module; }, $modules);
    $check(array_values(array_diff(array_keys($GLOBALS['enqueued']), array('aat-ledger-live'))) === $expected, $view . ' must load only the modules it uses.');
    foreach ($GLOBALS['enqueued'] as $handle => $source) {
        $check(is_file(AAT_PLUGIN_DIR . substr($source, strlen(AAT_PLUGIN_URL))), $handle . ' must point to a file.');
    }
}

if ($failures) {
    fwrite(STDERR, "Ledger live runtime failed:\n- " . implode("\n- ", $failures) . "\n");
    exit(1);
}
echo "Ledger live runtime passed: {$checks} checks over " . count($written) . " nominations.\n";
