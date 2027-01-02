<?php
/**
 * The nominees of a new year, from the pasted list to the rows of the ledger. The list is the real one
 * of the 98th ceremony, pasted as the one of the 99th, over the real plugin and the real ledger. TMDB is
 * a stand-in that knows the same films and people, with the gaps and the doubles that the real one has.
 */

$root = dirname(__DIR__);
require __DIR__ . '/fixtures/ledger-plugin.php';
require __DIR__ . '/fixtures/press-list.php';
function add_option($key, $value = '') { return isset($GLOBALS['options'][$key]) ? false : update_option($key, $value); }
function get_page_by_path($path) { return null; }
function absint($value) { return abs((int) $value); }
function current_user_can($right) { return $GLOBALS['user'] === 'administrator' && $right === 'manage_options'; }
function get_temp_dir() { return sys_get_temp_dir(); }

$checks = 0;
function same($actual, $wanted, $message) {
    global $checks;
    $checks++;
    if ($actual !== $wanted) {
        fwrite(STDERR, "FAIL: $message\n  wanted " . json_encode($wanted, JSON_UNESCAPED_UNICODE) . "\n  got    " . json_encode($actual, JSON_UNESCAPED_UNICODE) . "\n");
        exit(1);
    }
}

/* ---- The ledger and TMDB -------------------------------------------------------- */

$file = fopen($root . '/data/oscars.csv', 'r');
$header = fgetcsv($file, 0, "\t", '"', '');
$pdo->beginTransaction();
while (($line = fgetcsv($file, 0, "\t", '"', '')) !== false) {
    $row = array_combine($header, array_pad($line, count($header), ''));
    $wpdb->insert('wp_academy_awards', array(
        'ceremony' => (int) $row['Ceremony'], 'year' => $row['Year'], 'class' => $row['Class'], 'canonical_category' => $row['CanonicalCategory'], 'category' => $row['Category'], 'film' => $row['Film'], 'film_id' => $row['FilmId'],
        'name' => $row['Name'], 'nominees' => $row['Nominees'], 'nominee_ids' => $row['NomineeIds'], 'winner' => strtoupper(trim($row['Winner'])) === 'TRUE' ? 1 : 0, 'detail' => $row['Detail'], 'note' => $row['Note'], 'citation' => $row['Citation'],
    ));
}
$pdo->commit();
fclose($file);

$user = 'administrator';
require $root . '/academy-awards-table.php';
$plugin = Academy_Awards_Table::get_instance();
$plugin->activate();
update_option('aat_tmdb_api_key', 'test');

$ledger = press_rows(98);
$tmdb = $people = array();
foreach ($ledger as $race => $rows) {
    foreach ($rows as $row) {
        $tm = (int) substr($row['FilmId'], 2);
        $tmdb[$tm] = $tmdb[$tm] ?? array('id' => $tm, 'title' => ucwords($row['Film']), 'release_date' => '2025-10-01', 'poster_path' => '/' . $tm . '.jpg', 'external_ids' => array('imdb_id' => $row['FilmId']), 'production_countries' => array(), 'credits' => array('cast' => array(), 'crew' => array()));
        if ($race === 'best-international-feature') {
            $tmdb[$tm]['production_countries'][] = array('name' => $row['Name']);
            continue;
        }
        foreach (array_combine(explode('|', $row['NomineeIds']), explode('|', $row['Nominees'])) as $nm => $name) {
            $people[(int) substr($nm, 2)] = array('id' => (int) substr($nm, 2), 'name' => $name, 'imdb' => $nm);
            $acting = AAT_Nominee_List::RACES[$race][1] === 'Acting';
            $tmdb[$tm]['credits'][$acting ? 'cast' : 'crew'][] = array('id' => (int) substr($nm, 2), 'name' => $name) + ($acting ? array('character' => $row['Detail'] . ' (voice)') : array('job' => $race === 'best-director' ? 'Director' : 'Producer'));
        }
    }
}
$number = function ($title) use ($ledger) { foreach ($ledger as $rows) { foreach ($rows as $row) { if ($row['Film'] === $title) { return (int) substr($row['FilmId'], 2); } } } };
/** Takes somebody out of the credits of a film. */
$without = function ($title, $name) use (&$tmdb, $number) {
    foreach (array('cast', 'crew') as $part) {
        $tmdb[$number($title)]['credits'][$part] = array_values(array_filter($tmdb[$number($title)]['credits'][$part], function ($one) use ($name) { return $one['name'] !== $name; }));
    }
};
$tmdb[$number('F1')]['title'] = 'F1 The Movie';
$tmdb[1] = array('id' => 1, 'title' => 'Sinners', 'release_date' => '2026-02-01', 'poster_path' => '/other.jpg', 'external_ids' => array('imdb_id' => 'tt0000001'));
$tmdb[2] = array('id' => 2, 'title' => 'The Secret Agent', 'release_date' => '', 'external_ids' => array('imdb_id' => 'tt0000002'), 'production_countries' => array(array('name' => 'Germany')));
$tmdb[3] = array('id' => 3, 'title' => 'Hamnet', 'release_date' => '1990-02-01', 'external_ids' => array('imdb_id' => 'tt0000003'), 'credits' => $tmdb[$number('Hamnet')]['credits']);
unset($tmdb[$number('Butterfly')]);                 // A short that TMDB does not have.
foreach ($tmdb[$number('Avatar: Fire and Ash')]['credits']['crew'] as &$one) { $one['name'] = str_replace('Joe Letteri', 'Joseph Letteri', $one['name']); }
unset($one);
$without('Frankenstein', 'Kate Hawley');            // Found by name, and the film is one of her works.
$people[1661457]['known_for'] = array(array('id' => $number('Frankenstein'), 'title' => 'Frankenstein'));
$without('Frankenstein', 'Dan Laustsen');           // The ledger and TMDB know somebody with the name.
$without('A Friend of Dorothy', 'James Dean');      // And here the name is the one of a famous actor.
$people[2] = array('id' => 2, 'name' => 'James Dean', 'imdb' => 'nm0000015', 'known_for_department' => 'Acting', 'known_for' => array(array('id' => 9, 'title' => 'Giant')), 'profile_path' => '/dean.jpg');

$asked = array();
$silent = false;
function wp_remote_get($url, $args = array()) {
    global $tmdb, $people, $asked, $silent;
    parse_str((string) parse_url($url, PHP_URL_QUERY), $ask);
    $path = substr((string) parse_url($url, PHP_URL_PATH), 3);
    $asked[] = $path . (isset($ask['query']) ? ' ' . $ask['query'] : '');
    if ($silent) {
        return new WP_Error('http_request_failed', 'Timed out');
    }
    $named = function ($all, $key) use ($ask) { return array('results' => array_values(array_filter($all, function ($one) use ($ask, $key) { return stripos($one[$key], $ask['query']) !== false; }))); };
    $answer = null;
    if ($path === 'search/movie') { $answer = $named($tmdb, 'title'); }
    if ($path === 'search/person') { $answer = $named($people, 'name'); }
    if (preg_match('~^movie/(\d+)$~', $path, $id)) { $answer = $tmdb[$id[1]] ?? null; }
    if (preg_match('~^person/(\d+)/external_ids$~', $path, $id)) { $answer = isset($people[$id[1]]) ? array('imdb_id' => $people[$id[1]]['imdb']) : null; }
    if (preg_match('~^find/(tt\d+)$~', $path, $id)) { $answer = array('movie_results' => array_values(array_filter($tmdb, function ($film) use ($id) { return $film['external_ids']['imdb_id'] === $id[1]; }))); }
    return array('code' => $answer === null ? 404 : 200, 'body' => json_encode($answer ?? array('status_message' => 'Not found')));
}
function wp_remote_retrieve_body($response) { return $response['body']; }
function wp_remote_retrieve_response_code($response) { return $response['code']; }

/** What the screen asks. */
function desk($what, $data = array()) {
    $routes = $GLOBALS['rest'];
    $route = $routes[AAT_Read_API::NS . ($what === '' ? '/nominees' : '/nominees/(?P<what>read|look|fix|drop|publish|withdraw)')];
    if (!$route['permission_callback']()) {
        return 'no';
    }
    $answer = $route['callback'](new WP_REST_Request($data + array('what' => $what)));
    return is_wp_error($answer) ? $answer->get_error_code() : $answer;
}
function look() {
    for ($run = 0; $run < 20 && ($state = desk('look')) !== null; $run++) {
        if (!is_array($state) || $state['list']['left'] === 0) { return $state; }
    }
    return 'endless';
}
/** The questions that are open: name => the numbers to choose from. */
function open($state) {
    $open = array();
    foreach ($state['list']['races'] as $race) { foreach ($race['rows'] as $row) { foreach ($row['open'] as $one) { $open[$one['what_is'] . ' ' . $one['name']] = array_column($one['options'], 'id'); } } }
    return $open;
}

/* ---- The list ------------------------------------------------------------------- */

do_action('rest_api_init');
$user = 'author';
same(array(desk(''), desk('publish')), array('no', 'no'), 'Only an administrator sees the list and publishes it');
$user = 'administrator';
same(desk(''), array('list' => null, 'live' => false, 'ceremony' => 99), 'Before the day there is no list');
same(array(desk('read', array('text' => 'Hello')), desk('publish')), array('aat_no_race', 'aat_no_race'), 'A text without a race changes nothing');

$state = desk('read', array('text' => press_list(array_diff_key($ledger, array('best-casting' => 1)), true)));
same($state['list']['missing'], array('Best Casting'), 'The screen says which race the text does not have');
$state = desk('read', array('text' => press_list($ledger, true)));
same(array(count($state['list']['races']), $state['list']['missing'], $state['list']['live'], $state['list']['changed']), array(24, array(), false, true), 'All 24 races are there');
same($state['list']['left'] > 40, true, 'Each film waits for its look');

/* ---- Who and what the names are --------------------------------------------------- */

$silent = true;
same(desk('look'), 'aat_silent', 'TMDB does not answer');
same(desk('')['list']['left'], $state['list']['left'], 'Nothing is lost');
$silent = false;
$state = look();
same(open($state), array('film Butterfly' => array(), 'person Dan Laustsen' => array('nm0491565'), 'person James Dean' => array('nm1444721', 'nm0000015')), 'Only the doubts stay: a film that TMDB does not have, and 2 people who do not stand in the credits');
$first = $state['list']['races'][0];
same(array($first['name'], $first['count'], $first['rows'][0]['title'], $first['rows'][0]['line'], $first['rows'][0]['poster']), array('Best Actor', 5, 'Timothée Chalamet', 'Marty Supreme, as Marty Mauser', 'https://image.tmdb.org/t/p/w185/32916440.jpg'), 'An actor, the film and the role');
$dean = array_values(array_filter(array_merge(...array_column($state['list']['races'][14]['rows'], 'open')), function ($one) { return $one['name'] === 'James Dean'; }))[0];
same($dean['options'][1], array('id' => 'nm0000015', 'name' => 'James Dean', 'known' => '2 nominations, last at ceremony 29', 'picture' => 'https://image.tmdb.org/t/p/w185/dean.jpg'), 'The screen says who this James Dean is');
same(count(array_keys($asked, 'search/movie Sinners', true)), 1, 'One question for a film with 16 nominations');

same(desk('fix', array('what_is' => 'film', 'film' => 'Butterfly', 'name' => 'Butterfly', 'id' => 'https://www.imdb.com/name/nm0583939/')), 'aat_no_number', 'A person is no film');
$state = desk('fix', array('what_is' => 'film', 'film' => 'Butterfly', 'name' => 'Butterfly', 'id' => 'https://www.imdb.com/title/tt30970587/?ref_=nv'));
same($state['list']['left'], 2, 'The people of the film wait until the film is known');
$state = look();
same(open($state), array('person Florence Miailhe' => array('nm0583939'), 'person Ron Dyens' => array('nm1054433'), 'person Dan Laustsen' => array('nm0491565'), 'person James Dean' => array('nm1444721', 'nm0000015')), 'Without credits each of them is a question');
foreach (array(array('Butterfly', 'Florence Miailhe', 'nm0583939'), array('Butterfly', 'Ron Dyens', ''), array('Frankenstein', 'Dan Laustsen', 'nm0491565'), array('A Friend of Dorothy', 'James Dean', 'nm1444721')) as $fix) {
    $state = desk('fix', array('what_is' => 'person', 'film' => $fix[0], 'name' => $fix[1], 'id' => $fix[2]));
}
same(open($state), array(), 'The editor answered all');
$count = count($asked);
$state = desk('read', array('text' => press_list($ledger, false)));
same(array($state['list']['left'], open($state), count($asked)), array(0, array(), $count), 'The same list again asks nothing again, and keeps the answers of the editor');

/* ---- Into the ledger ----------------------------------------------------------------- */

same(AAT_Nominees::source(AAT_BUNDLED_CSV_PATH), AAT_BUNDLED_CSV_PATH, 'Before the editor publishes, the import reads the bundled file');
same(array(desk('publish')['live'], AAT_Nominees::live()), array(false, null), 'The nominees are not live before the import is complete');
$source = AAT_Nominees::source(AAT_BUNDLED_CSV_PATH);
same(array(strpos(basename($source), AAT_Nominees::FILES), AAT_Nominees::source(AAT_BUNDLED_CSV_PATH)), array(0, $source), 'The import reads a copy with the nominees, the same one for each part');
$read = function ($path) { $file = fopen($path, 'r'); $rows = array(); while (($line = fgetcsv($file, 0, "\t", '"', '\\')) !== false) { $rows[] = $line; } return $rows; };
$all = $read($source);
$bundled = $read(AAT_BUNDLED_CSV_PATH);
same(array_slice($all, 0, count($bundled)), $bundled, 'Each row of the bundled file is there as it was');
$new = array_map(function ($line) use ($header) { return array_combine($header, $line); }, array_slice($all, count($bundled)));
same(count($new), 125, 'And 125 nominations after them');
$wanted = array_merge(...array_values(array_map(function ($race) use ($ledger) { return $ledger[$race]; }, array_keys(AAT_Nominee_List::RACES))));
foreach ($wanted as $at => $row) {
    $row = array('Ceremony' => '99', 'Year' => '2026', 'Winner' => '', 'Note' => '') + $row; // A note of 2026 says who shared the award.
    $row['NomineeIds'] = str_replace('nm1054433', '?', $row['NomineeIds']); // Nobody, said the editor.
    ksort($row);
    ksort($new[$at]);
    same($new[$at], $row, $row['Category'] . ': ' . $row['Film'] . ' has the form of the ledger');
}
do_action('aat_ledger_swapped');
$live = AAT_Nominees::live();
same(array($live['ceremony'], $live['year'], count($live['races']), $live['races']['best-picture'][0]['tt'], $live['races']['best-picture'][0]['poster']), array(99, 2026, 24, 'tt12300742', '/12300742.jpg'), 'After the import the Theme can read them');
same(array(desk('')['list']['live'], desk('')['list']['changed']), array(true, false), 'And the screen says so');
$state = desk('fix', array('what_is' => 'person', 'film' => 'Butterfly', 'name' => 'Ron Dyens', 'id' => 'nm1054433'));
same(array($state['list']['live'], $state['list']['changed']), array(true, true), 'A later correction waits for its own publication');

/* ---- The bundled file of a later release ------------------------------------------------ */

$later = tempnam(sys_get_temp_dir(), 'aat');
copy(AAT_BUNDLED_CSV_PATH, $later);
file_put_contents($later, "99\t2026\tSpecial\tHONORARY AWARD\tHONORARY AWARD\t\t\t\tSomebody\tnm0000739\tTrue", FILE_APPEND);
$merged = AAT_Nominees::source($later);
same(count($read($merged)), count($bundled) + 126, 'An honorary award of the autumn does not hide the nominees, also in a file without a last line break');
file_put_contents($later, "\n99\t2026\tActing\tACTOR IN A LEADING ROLE\tACTOR IN A LEADING ROLE\tF1\ttt16311594\tSomebody\tSomebody\tnm0000739\n", FILE_APPEND);
same(AAT_Nominees::source($later), $later, 'As soon as the bundled file has the nominees, it is the source again');
desk('withdraw');
same(array(AAT_Nominees::live(), AAT_Nominees::source(AAT_BUNDLED_CSV_PATH)), array(null, AAT_BUNDLED_CSV_PATH), 'And the nominees can go back');
array_map('unlink', array($later, $merged, $source));

echo "The nominees of a new year: $checks checks passed.\n";
