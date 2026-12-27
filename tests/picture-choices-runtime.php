<?php
/**
 * The site asks TMDB one time for the pictures of every film and person in
 * data/picture-choices.txt, and a REST route shows the answers
 * (includes/class-aat-picture-choices.php). TMDB is a stand-in here.
 */

$root = dirname(__DIR__);
require __DIR__ . '/fixtures/ledger-plugin.php';

$checks = 0;
function same($actual, $wanted, $message) {
    global $checks;
    $checks++;
    if ($actual !== $wanted) {
        fwrite(STDERR, "FAIL: $message\n  wanted " . json_encode($wanted) . "\n  got    " . json_encode($actual) . "\n");
        exit(1);
    }
}

/** Every number has a still and 1 with words, and every title belongs to 2 films. Heat is a different film first, and one answer is late. */
$asked = array();
$late = 'movie/1437981';
$stills = 1;
function wp_remote_get($url, $args = array()) {
    global $asked, $late, $stills;
    $path = str_replace('https://api.themoviedb.org/3/', '', strtok($url, '?'));
    parse_str((string) parse_url($url, PHP_URL_QUERY), $query);
    if ($path === $late) {
        $late = '';
        return array('code' => 429, 'body' => '{"status_code":25}');
    }
    $asked[] = $path . (isset($query['query']) ? ' ' . rawurldecode($query['query']) . ' ' . ($query['primary_release_year'] ?? $query['first_air_date_year']) : '');
    if (strpos($path, 'search/') === 0) {
        $title = rawurldecode($query['query']);
        $films = array('Heat' => array(array('id' => 1, 'title' => 'The Heat'), array('id' => 949, 'title' => 'Heat')), 'Locke' => array());
        return array('code' => 200, 'body' => json_encode(array('results' => $films[$title] ?? array(array('id' => 2, 'title' => $title)))));
    }
    if (strpos($path, 'person/') === 0) {
        return array('code' => 200, 'body' => json_encode(array('name' => 'A Person', 'birthday' => '1968-04-27', 'known_for_department' => 'Directing',
            'images' => array('profiles' => array(array('file_path' => '/face.jpg', 'width' => 1000, 'height' => 1500, 'vote_count' => 7, 'iso_639_1' => null))),
            'tagged_images' => array('results' => array(array('file_path' => '/in-a-film.jpg', 'width' => 1920, 'height' => 1080, 'vote_count' => 0, 'media' => array('title' => 'A Film')))))));
    }
    return array('code' => 200, 'body' => json_encode(array('title' => 'Film ' . $path, 'release_date' => '2026-05-20', 'overview' => 'What it is about.', 'images' => array(
        'backdrops' => array_merge(array(array('file_path' => '/words.jpg', 'width' => 3840, 'height' => 2160, 'vote_count' => 9, 'iso_639_1' => 'en')), array_fill(0, $stills, array('file_path' => '/still.jpg', 'width' => 1920, 'height' => 1080, 'vote_count' => 3, 'iso_639_1' => null))),
        'posters' => array(array('file_path' => '/poster.jpg', 'width' => 2000, 'height' => 3000, 'vote_count' => 1, 'iso_639_1' => 'en')),
    ))));
}
function wp_remote_retrieve_body($response) { return $response['body']; }
function wp_remote_retrieve_response_code($response) { return $response['code']; }

require $root . '/academy-awards-table.php';
update_option('aat_tmdb_api_key', 'secret');
update_option(AAT_Picture_Import::RESULTS, array('nm0000001' => 501, 'nm0000002' => 'none', 'nm0000003' => 'doubt: Jane Doe (77)'));

/** One visit to the site plans the work, then the event runs. */
function next_run() {
    AAT_Picture_Choices::plan();
    if (!wp_next_scheduled(AAT_Picture_Choices::HOOK)) {
        return false;
    }
    unset($GLOBALS['planned'][AAT_Picture_Choices::HOOK]);
    do_action(AAT_Picture_Choices::HOOK);
    return AAT_Picture_Choices::route()->get_data()['left'];
}

$lines = file($root . '/data/picture-choices.txt', FILE_IGNORE_NEW_LINES);
same(count(array_unique($lines)), count($lines), 'The list names each film and person one time');
same(next_run(), count($lines) - 2, 'A run ends when TMDB does not answer');
same(next_run(), 0, 'The next run asks for the rest');
same(next_run(), false, 'Then nothing is planned');
same(count(array_filter($asked, function ($path) { return $path === 'movie/1401459'; })), 1, 'It asks for no film 2 times');

$data = AAT_Picture_Choices::route()->get_data();
same($data['pictures']['movie/1437981 Coward (2026)'], array(
    'number' => '1437981', 'name' => 'Film movie/1437981', 'date' => '2026-05-20', 'about' => 'What it is about.',
    'wide' => array('/still.jpg 1920 1080 3 -', '/words.jpg 3840 2160 9 en'), 'tall' => array('/poster.jpg 2000 3000 1 en'), 'face' => array(), 'seen' => array(),
), 'A film: its stills without words come first');
same($data['pictures']['movie/tt0060086 Alfie (1966)']['wide'], array('/still.jpg 1920 1080 3 -', '/words.jpg 3840 2160 9 en'), 'And a film that the list names by its IMDb ID');
same($data['pictures']['person/20657 Cristian Mungiu'], array(
    'number' => '20657', 'name' => 'A Person', 'date' => '1968-04-27', 'about' => 'Directing',
    'wide' => array(), 'tall' => array(), 'face' => array('/face.jpg 1000 1500 7 -'), 'seen' => array('/in-a-film.jpg 1920 1080 0 - A Film'),
), 'A person: the portraits, and the stills that show this person');
same(array(in_array('search/movie Heat 1995', $asked, true), in_array('search/tv Lost 2004', $asked, true)), array(true, true), 'It looks for a film or a series without a number by its title and its year');
same($data['pictures']['movie/? Heat (1995)']['number'], 949, 'And it takes the film with the same title');
same($data['pictures']['movie/? Locke (2014)'], array(), 'TMDB does not know this film');
same($data['import'], array('done' => 0, 'pictures' => 1, 'others' => array('nm0000002' => 'none', 'nm0000003' => 'doubt: Jane Doe (77)')), 'The route also says what came of the import');

/* The live site has the answers of the first 3 lists, in rows of 100 (and of the first 2 lists also in the one old row). It asks only for the films of the newest list. */
$newest = array_slice($lines, array_search('movie/tt5294550 All the Money in the World (2017)', $lines, true));
$rows = array_map(function ($row) { return AAT_Picture_Choices::ANSWERS . '_' . $row; }, array_keys(array_chunk($lines, 100)));
same(array_sum(array_map('count', array_map('get_option', $rows))), count($lines), 'Each answer stands in one of the rows');
same(max(array_map('count', array_map('get_option', $rows))), 100, 'No row grows too large for the cache of a host');
array_map('delete_option', $rows);
foreach (array_chunk(array_diff($lines, $newest), 100) as $row => $known) {
    update_option(AAT_Picture_Choices::ANSWERS . '_' . $row, array_intersect_key($data['pictures'], array_flip($known)));
}
$first_two = array_slice($lines, 0, array_search('movie/tt28479262 Sing Sing (2024)', $lines, true));
update_option(AAT_Picture_Choices::ANSWERS, array_intersect_key($data['pictures'], array_flip($first_two)));
update_option(AAT_Picture_Choices::RUNS, 180); // As its last run left it.
$asked = array();
$stills = 100;
same(next_run(), 0, 'One run');
same($asked, array_merge(...array_map(function ($line) {
    return preg_match('~^tv/\? (.+) \((\d{4})\)$~', $line, $of) ? array("search/tv $of[1] $of[2]", 'tv/2') : array(strtok($line, ' '));
}, $newest)), 'It asks for each film of the newest list by its IMDb ID, for a series by its title and its year, and for nothing else');
$data = AAT_Picture_Choices::route()->get_data()['pictures'];
same(array(count($data), count($data[$newest[0]]['wide'])), array(count($lines), 60), 'The route shows the answers of all 4 lists, and the first 60 stills of a film that has more');
same(next_run(), false, 'Then that work ends too');

echo "Picture choices: $checks checks passed.\n";
