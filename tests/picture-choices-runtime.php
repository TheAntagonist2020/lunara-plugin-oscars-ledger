<?php
/**
 * The site asks TMDB for the pictures of every film and person in data/picture-choices.txt, and a
 * REST route shows the answers in parts (includes/class-aat-picture-choices.php). TMDB is a stand-in
 * here.
 */

$root = dirname(__DIR__);
require __DIR__ . '/fixtures/ledger-plugin.php';
require __DIR__ . '/fixtures/requests.php';

$checks = 0;
function same($actual, $wanted, $message) {
    global $checks;
    $checks++;
    if ($actual !== $wanted) {
        fwrite(STDERR, "FAIL: $message\n  wanted " . json_encode($wanted) . "\n  got    " . json_encode($actual) . "\n");
        exit(1);
    }
}

/** Every number has a still and 1 with words. The first film for the title Heat is another one. One film gets the answer "too many questions", and the line of another one fails. */
$asked = array();
$late = array('movie/1437981' => array(429, '{"status_code":25}'), 'movie/tt0060086' => null);
$stills = 1;
function tmdb($url) {
    global $asked, $late, $stills;
    $path = str_replace('https://api.themoviedb.org/3/', '', strtok($url, '?'));
    parse_str((string) parse_url($url, PHP_URL_QUERY), $query);
    if (array_key_exists($path, $late)) {
        $answer = $late[$path];
        unset($late[$path]);
        return $answer;
    }
    $asked[] = $path . (isset($query['query']) ? ' ' . rawurldecode($query['query']) . ' ' . ($query['primary_release_year'] ?? $query['first_air_date_year']) : '');
    if (strpos($path, 'search/') === 0) {
        $title = rawurldecode($query['query']);
        $films = array('Heat' => array(array('id' => 1, 'title' => 'The Heat'), array('id' => 949, 'title' => 'Heat')), 'Locke' => array());
        return array(200, json_encode(array('results' => $films[$title] ?? array(array('id' => 2, 'title' => $title)))));
    }
    if (strpos($path, 'person/') === 0) {
        return array(200, json_encode(array('name' => 'A Person', 'birthday' => '1968-04-27', 'known_for_department' => 'Directing',
            'images' => array('profiles' => array(array('file_path' => '/face.jpg', 'width' => 1000, 'height' => 1500, 'vote_count' => 7, 'iso_639_1' => null))),
            'tagged_images' => array('results' => array(array('file_path' => '/in-a-film.jpg', 'width' => 1920, 'height' => 1080, 'vote_count' => 0, 'media' => array('title' => 'A Film')))))));
    }
    return array(200, json_encode(array('title' => 'Film ' . $path, 'release_date' => '2026-05-20', 'overview' => 'What it is about.', 'images' => array(
        'backdrops' => array_merge(array(array('file_path' => '/words.jpg', 'width' => 3840, 'height' => 2160, 'vote_count' => 9, 'iso_639_1' => 'en')), array_fill(0, $stills, array('file_path' => '/still.jpg', 'width' => 1920, 'height' => 1080, 'vote_count' => 3, 'iso_639_1' => null))),
        'posters' => array_fill(0, $path === 'movie/949' ? 50 : 1, array('file_path' => '/poster.jpg', 'width' => 2000, 'height' => 3000, 'vote_count' => 1, 'iso_639_1' => 'en')),
    ))));
}

require $root . '/academy-awards-table.php';
$tables = new ReflectionMethod('Academy_Awards_Table', 'maybe_create_reporting_tables');
$tables->setAccessible(true);
$tables->invoke(Academy_Awards_Table::get_instance());
update_option('aat_tmdb_api_key', 'secret');
update_option(AAT_Picture_Import::RESULTS, array('nm0000001' => 501, 'nm0000002' => 'none', 'nm0000003' => 'doubt: Jane Doe (77)'));

$lines = file($root . '/data/picture-choices.txt', FILE_IGNORE_NEW_LINES);
$parts = array_chunk($lines, 100);

/** One visit to the site plans the work, then the event runs. @return int|false How many parts are complete then. */
function next_run() {
    AAT_Picture_Choices::plan();
    if (!wp_next_scheduled(AAT_Picture_Choices::HOOK)) {
        return false;
    }
    unset($GLOBALS['planned'][AAT_Picture_Choices::HOOK]);
    do_action(AAT_Picture_Choices::HOOK);
    return part(0)['full'];
}
function part($part) {
    return AAT_Picture_Choices::route(array('part' => $part))->get_data();
}
/** The answer for one line, from its part. */
function answer($line) {
    return part(intdiv(array_search($line, $GLOBALS['lines'], true), 100))['pictures'][$line];
}
/** What the site asks for a line: its number, or a search first. */
function questions($line) {
    preg_match('~^(movie|tv|person)/(\S+) (.+?)(?: \((\d{4})\))?$~', $line, $of);
    return $of[2] === '?' ? "search/$of[1] $of[3] $of[4]" : "$of[1]/$of[2]";
}

same(count(array_unique($lines)), count($lines), 'The list names each film and person one time');
same(next_run(), 0, 'A run ends when TMDB does not answer');
same(array_intersect(array('movie/1401459 Fjord (2026)', 'person/20657 Cristian Mungiu', 'movie/1437981 Coward (2026)'), array_keys(part(0)['pictures'])), array('movie/1401459 Fjord (2026)', 'person/20657 Cristian Mungiu'), 'And it keeps the answers that came at the same time');
same(next_run(), intdiv(array_search('movie/tt0060086 Alfie (1966)', $lines, true), 100), 'The next run asks for the rest, until a line fails');
same(next_run(), count($parts), 'And the third run asks for the rest');
same(next_run(), false, 'Then nothing is planned');
same(array_diff(array_map('questions', $lines), $asked), array(), 'It asks for each line');
same(count(array_filter($asked, function ($path) { return $path === 'movie/1401459'; })), 1, 'It asks for no film 2 times');
same(\WpOrg\Requests\Requests::$most, 10, 'It asks up to 10 questions at the same time');

$first = part(0);
same(array($first['parts'], array_map('count', array($first['pictures'], part(count($parts) - 1)['pictures'], part(count($parts))['pictures']))), array(count($parts), array(100, count(end($parts)), 0)), 'The route shows the answers in parts of 100');
same(answer('movie/1437981 Coward (2026)'), array(
    'number' => '1437981', 'name' => 'Film movie/1437981', 'date' => '2026-05-20', 'about' => 'What it is about.', 'most' => 120,
    'wide' => array('/still.jpg 1920 1080 3 -', '/words.jpg 3840 2160 9 en'), 'tall' => array('/poster.jpg 2000 3000 1 en'), 'face' => array(), 'seen' => array(),
), 'A film: its stills without words come first');
same(answer('movie/tt0060086 Alfie (1966)')['wide'], array('/still.jpg 1920 1080 3 -', '/words.jpg 3840 2160 9 en'), 'And a film that the list names by its IMDb ID');
same(answer('person/20657 Cristian Mungiu'), array(
    'number' => '20657', 'name' => 'A Person', 'date' => '1968-04-27', 'about' => 'Directing', 'most' => 120,
    'wide' => array(), 'tall' => array(), 'face' => array('/face.jpg 1000 1500 7 -'), 'seen' => array('/in-a-film.jpg 1920 1080 0 - A Film'),
), 'A person: the portraits, and the stills that show this person');
same(array(in_array('search/movie Heat 1995', $asked, true), in_array('search/tv Lost 2004', $asked, true)), array(true, true), 'It looks for a film or a series without a number by its title and its year');
same(answer('movie/? Heat (1995)')['number'], 949, 'And it takes the film with the same title');
same(count(answer('movie/? Heat (1995)')['tall']), 40, 'A film with many posters shows the first 40, because the first ones are often later covers');
same(answer('movie/? Locke (2014)'), array(), 'TMDB does not know this film');
same($first['import'], array('done' => 0, 'pictures' => 1, 'others' => array('nm0000002' => 'none', 'nm0000003' => 'doubt: Jane Doe (77)')), 'The route also says what came of the import');

same($first['before_the_night'], array('picture' => array(), 'frame' => array()), 'And what an editor still has to do before an Oscar night');

/* The live site has the answers of the first 3 lists, with at most 24 or 60 stills of a film, and it does not know which rows are complete. */
$newest = array_slice($lines, array_search('movie/tt37798645 All the Empty Rooms (2025)', $lines, true));
$heat = array_merge(answer('movie/? Heat (1995)'), array('wide' => array_fill(0, 60, '/still.jpg 1920 1080 3 -')));
$alfie = array_merge(answer('movie/tt0060086 Alfie (1966)'), array('wide' => array_fill(0, 24, '/still.jpg 1920 1080 3 -')));
$known = array('movie/? Heat (1995)' => $heat, 'movie/tt0060086 Alfie (1966)' => $alfie);
foreach ($parts as $part => $of) {
    foreach (part($part)['pictures'] as $line => $answer) {
        $known[$line] = $known[$line] ?? $answer;
    }
}
foreach ($parts as $part => $of) {
    update_option(AAT_Picture_Choices::ANSWERS . '_' . $part, array_map(function ($answer) {
        return array_diff_key($answer, array('most' => 0));
    }, array_diff_key(array_intersect_key($known, array_flip($of)), array_flip($newest))));
}
delete_option(AAT_Picture_Choices::FULL);
update_option(AAT_Picture_Choices::RUNS, 180); // As its last run left it.
$asked = array();
$stills = 130;
same(next_run(), count($parts), 'One run');
$again = array_filter(array('movie/tt0060086', 'movie/949'), function ($path) use ($asked) { return in_array($path, $asked, true); });
$searches = preg_grep('~/\?~', $newest); // 2 questions each.
same(array(count($again), count($asked)), array(2, count($newest) + count($searches) + 2), 'It asks for each film of the newest list, and again for the 2 films whose stills ended after 24 and after 60');
same(array_diff(array_map('questions', $newest), $asked), array(), 'For each film of the newest list');
same(array(count(answer('movie/? Heat (1995)')['wide']), count(answer($newest[0])['wide'])), array(120, 120), 'A film that has more stills shows the first 120');
same(next_run(), false, 'Then that work ends too');

/* A release adds films to the last row, and that row was complete. */
$added = array_slice($lines, array_search('movie/tt27419420 Street Fighter (2026)', $lines, true));
foreach ($parts as $part => $of) {
    update_option(AAT_Picture_Choices::ANSWERS . '_' . $part, array_diff_key(part($part)['pictures'], array_flip($added)));
}
update_option(AAT_Picture_Choices::RUNS, 320); // As its last run left it.
update_option(AAT_Picture_Choices::FULL, (int) ceil((count($lines) - count($added)) / AAT_Picture_Choices::ROW));
$asked = array();
same(next_run(), count($parts), 'One run');
same($asked, array_map('questions', $added), 'It asks for the new films, and for no other film again');
same(next_run(), false, 'Then that work ends too');

echo "Picture choices: $checks checks passed.\n";
