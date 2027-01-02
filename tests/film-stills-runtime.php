<?php
/**
 * A wide still for the top of the film pages and the talent pages: the one that TMDB names,
 * asked one time by the IMDb ID, or the file of the library (includes/class-aat-film-stills.php).
 * A still that was chosen by eye (data/film-stills.php) comes before both, and so does the film
 * that was chosen by eye for a person (data/people-films.php). A page that promises scenes asks
 * for a frame, and takes no other picture for it (data/film-frames.php).
 * The complete plugin works here over a small ledger and a stand-in for TMDB.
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

/* ---- The choices ----------------------------------------------------------- */

$chosen = require $root . '/data/film-stills.php';
$photos = preg_grep('/ photo$/', $chosen);
$no_frames = require $root . '/data/film-photos.php'; // The first 8 letters of other pictures that are no frame of their film.
$none = $bare = array_search('', $chosen, true); // A film of which nobody knows a good still.
$picked = array_key_first(array_filter(array_diff_key(array_filter($chosen), $photos), function ($still) use ($no_frames) { return !in_array(substr($still, 1, 8), $no_frames, true); })); // A film whose frame was chosen by eye.

/* ---- TMDB ------------------------------------------------------------------ */

$still = function ($path, $width) { return array('file_path' => $path, 'width' => $width, 'height' => (int) round($width * 9 / 16)); };
$tmdb = array(
    'movie/tt0000001' => array('backdrop_path' => '/main.jpg', 'images' => array('backdrops' => array($still('/most-votes.jpg', 1920), $still('/main.jpg', 3840)))),
    'movie/tt0000002' => array('backdrop_path' => '/with-its-title.jpg', 'images' => array('backdrops' => array($still('/small.jpg', 900), $still('/no-words.jpg', 1920)))),
    'movie/tt0000003' => array('backdrop_path' => '/with-its-title.jpg', 'images' => array('backdrops' => array())),
    'movie/tt0000004' => array('backdrop_path' => null, 'images' => array('backdrops' => array())),
    'find/tt0000005' => array('movie_results' => array(), 'tv_results' => array(array('id' => 77))), // A series.
    'tv/77' => array('backdrop_path' => '/series.jpg', 'images' => array('backdrops' => array($still('/series.jpg', 1920)))),
    'find/tt0000006' => array('movie_results' => array(), 'tv_results' => array()), // Nobody knows this film.
    'movie/tt0000007' => array('backdrop_path' => '/no-larger.jpg', 'images' => array('backdrops' => array($still('/no-larger.jpg', 1280)))),
    'movie/' . $picked => array('backdrop_path' => '/weak.jpg', 'images' => array('backdrops' => array($still('/weak.jpg', 3840)))),
    'movie/tt0000008' => array('backdrop_path' => '/larger.jpg', 'images' => array('backdrops' => array($still('/larger.jpg', 3840)))),
);
$silent = false;
$late = 'movie/tt0000009'; // The last one, and its first answer does not come.
function wp_remote_get($url, $args = array()) {
    global $tmdb, $asked, $silent, $late;
    preg_match('~^https://api\.themoviedb\.org/3/([\w/]+)\?(.+)&api_key=secret$~', $url, $question);
    $asked[] = $question[1];
    if ($question[2] !== (strpos($question[1], 'find/') === 0 ? 'external_source=imdb_id' : 'append_to_response=images&include_image_language=null')) {
        throw new Exception('A question that nobody expects: ' . $url);
    }
    if ($silent || $question[1] === $late) {
        $late = $silent ? $late : '';
        return array('code' => 429, 'body' => '{"status_code":25}');
    }
    return isset($tmdb[$question[1]]) ? array('code' => 200, 'body' => json_encode($tmdb[$question[1]])) : array('code' => 404, 'body' => '{"success":false,"status_code":34}');
}
function wp_remote_retrieve_body($response) { return $response['body']; }
function wp_remote_retrieve_response_code($response) { return $response['code']; }

/* ---- The ledger and the library -------------------------------------------- */

require $root . '/academy-awards-table.php';
$row = function ($film_id, $id, $won = 0, $ceremony = 97) use ($wpdb) {
    $wpdb->insert('wp_academy_awards', array('ceremony' => $ceremony, 'year' => (string) (1927 + $ceremony), 'class' => 'Production', 'canonical_category' => 'CINEMATOGRAPHY', 'category' => 'CINEMATOGRAPHY', 'film' => 'Film ' . $film_id, 'film_id' => $film_id, 'name' => 'Person ' . $id, 'nominees' => 'Person ' . $id, 'nominee_ids' => $id, 'winner' => $won));
};
$frames = require $root . '/data/film-frames.php';
$unsure = array_search('', array_diff_key($frames, $chosen), true); // A film whose still is no frame of the film.
$framed = array_key_first(array_filter($frames));
foreach (range(1, 9) as $number) {
    $row('tt000000' . $number, 'nm0000009');
}
$row($picked, 'nm0000004');
$row(key($photos), 'nm0000006', 0, 98); // Their newest film has only a photo of the set, and an older one has a frame.
$row($picked, 'nm0000006', 0, 80);
$row(key($photos), 'nm0000007', 1, 80); // It won for this person, and a newer film did not.
$row($picked, 'nm0000007');
$row($none, 'nm0000005');
$row('tt0000008', 'nm0000005', 0, 90);
$row('tt0000006', 'nm0000001', 1, 98); // The newest win is a film without a still.
$row('tt0000007', 'nm0000001', 1, 90);
$row('tt0000001', 'nm0000001', 0, 98);
$row('tt0000004', 'nm0000002');
$build = new ReflectionMethod('Academy_Awards_Table', 'rebuild_reporting_tables');
$build->setAccessible(true);
$build->invoke(Academy_Awards_Table::get_instance());
update_option('aat_tmdb_api_key', 'secret');
foreach (array(601 => '2026/03/tt0000007-backdrop.jpg', 602 => '2026/05/tt0000007-backdrop-1.jpg', 603 => '2026/03/tt0000008-backdrop.jpg', 604 => '2026/03/nm0000002-backdrop.jpg', 605 => "2026/03/$picked-backdrop.jpg", 606 => "2026/03/$bare-backdrop.jpg", 607 => "2026/03/$unsure-backdrop.jpg") as $id => $file) {
    $wpdb->insert('wp_postmeta', array('post_id' => $id, 'meta_key' => '_wp_attached_file', 'meta_value' => $file));
}
$file = function ($film, $picture) { return array('film' => $film, 'attachment' => $picture, 'url' => '', 'width' => 0, 'height' => 0); };
$at_tmdb = function ($film, $path, $width) { return array('film' => $film, 'attachment' => 0, 'url' => 'https://image.tmdb.org/t/p/original' . $path, 'width' => $width, 'height' => (int) round($width * 9 / 16)); };

same(AAT_Film_Stills::of('tt0000007'), $file('tt0000007', 602), 'The library has a still before anybody asks, and its newest file counts');
same(AAT_Film_Stills::of('tt0000001'), array(), 'A film without a still says so');

list($path, $width, $height) = explode(' ', $chosen[$picked]);
$by_eye = array('film' => $picked, 'attachment' => 0, 'url' => 'https://image.tmdb.org/t/p/original' . $path, 'width' => (int) $width, 'height' => (int) $height);
same(AAT_Film_Stills::of($picked), $by_eye, 'A still that was chosen by eye comes before the file of the library');
same(AAT_Film_Stills::chosen($picked), $by_eye, 'Core asks for it alone, for the review of the film');
foreach (array_slice($photos, 0, 1) as $film => $choice) {
    same(AAT_Film_Stills::chosen($film), array(), 'A photo of the set is no scene of the film');
    same(array(AAT_Film_Stills::chosen($film, true)['url'], AAT_Film_Stills::of($film)['url']), array_fill(0, 2, 'https://image.tmdb.org/t/p/original' . strtok($choice, ' ')), 'But the page of that film shows it');
}
same(array(AAT_Film_Stills::none($bare), AAT_Film_Stills::of($bare), AAT_Film_Stills::chosen($bare)), array(true, array(), array()), 'An empty row: the file of the library is only the art of the poster, so the film has no still');
same(array(AAT_Film_Stills::none($picked), AAT_Film_Stills::none('tt0000007'), AAT_Film_Stills::none('nm0000005')), array(false, false, false), 'All others can have one');
same(AAT_Film_Stills::of('nm0000005'), $file('tt0000008', 603), 'A person stands beside the next film of theirs');
same(AAT_Film_Stills::of('nm0000006'), $by_eye, 'A frame of an older film comes before a photo of the set');
same(AAT_Film_Stills::of('nm0000007'), AAT_Film_Stills::of(key($photos)), 'But not before the film that won for them');
foreach (array('( photo)?' => array_filter($chosen), '( first)?' => array_filter($frames)) as $mark => $list) {
    foreach ($list as $film => $choice) {
        $sizes = preg_match('~^tt\d{7,9}$~', $film) && preg_match('~^/\w+\.jpg (\d+) (\d+)' . $mark . '$~', $choice, $size) ? array_map('intval', array_slice($size, 1, 2)) : array(0, 0);
        if ($sizes[0] < 1280 || $sizes[0] < 1.6 * $sizes[1] || $sizes[0] > 2.4 * $sizes[1]) {
            same($film . ' ' . $choice, 'an IMDb ID, a path and the size of a wide still', 'Each chosen still can stand at the top of a page');
        }
    }
}

same(array(AAT_Film_Stills::of($unsure), AAT_Film_Stills::frame($unsure)), array($file($unsure, 607), array()), 'Its still is no frame of the film, so a page that wants a scene gets nothing');
list($path, $width, $height) = explode(' ', $frames[$framed]);
same(AAT_Film_Stills::frame($framed), array('film' => $framed, 'attachment' => 0, 'url' => 'https://image.tmdb.org/t/p/original' . $path, 'width' => (int) $width, 'height' => (int) $height), 'The frame of the list');
same(AAT_Film_Stills::frame('tt0000007'), array(), 'The review of a new nominee brought a still that nobody has looked at, so its poster stands there');
update_option(AAT_Film_Stills::STILLS, array('tt0000007' => '') + get_option(AAT_Film_Stills::STILLS, array()));
same(AAT_Film_Stills::frame('tt0000007'), $file('tt0000007', 602), 'A film of the older list keeps its still');
foreach (array_slice(array_diff_key($photos, $frames), 0, 1) as $film => $choice) {
    same(AAT_Film_Stills::frame($film), array(), 'A photo of the set is no frame either, also when this list does not name the film');
}
same(AAT_Film_Stills::frame($none), array(), 'A film with an empty row has no frame either');
foreach (array_intersect_key($frames, $chosen) as $film => $choice) {
    if ($choice === $chosen[$film] || $choice === '' && preg_match('/^$| photo$/', $chosen[$film])) {
        same($film, 'a film with 1 row', 'film-stills.php knows this film, so film-frames.php needs no row that says the same');
    }
}

/* ---- A small card ------------------------------------------------------------ */

// A card on a phone shows a third of a scene, and one on a computer three fifths. The main thing stands in its middle part, or the card stands at the edge of the scene.
$beside = array();
foreach (require $root . '/data/scene-points.php' as $name => $main) {
    $at = AAT_Film_Stills::card($at_tmdb('tt0000001', "/{$name}ZZZ.jpg", 1920));
    foreach (array(0.32, 0.6) as $part) {
        $inside = ($main / 100 - (1 - $part) * $at / 100) / $part;
        if ($inside < 0 || $inside > 1 || (abs($inside - 0.5) > 0.2 && $at !== 0 && $at !== 100)) {
            $beside[] = "$name: the main thing at $main, the card at $at";
        }
    }
}
same($beside, array(), 'A small card shows the main thing of its scene, away from its edges');
same(AAT_Film_Stills::card($at_tmdb('tt0000001', '/in-no-list.jpg', 1920)), 50, 'A scene that is not in the list has its main thing in the middle');

/* ---- The strongest frame, for the Explorer ------------------------------------ */

$of_races = array_map(function ($races) { return preg_replace('/ .*/', '', $races); }, require $root . '/data/film-scenes.php');
$twice = array_filter($frames, function ($frame, $film) use ($chosen, $of_races) { return $frame !== '' && in_array(strtok($chosen[$film] ?? '', ' '), $of_races[$film] ?? array(), true); }, ARRAY_FILTER_USE_BOTH);
$first = array_filter($twice, function ($frame) { return substr($frame, -6) === ' first'; });
$url = function ($still) { return 'https://image.tmdb.org/t/p/original' . strtok($still, ' '); };
$film = key(array_diff_key($twice, $first));
same(array(AAT_Film_Stills::boldest($film)['url'], AAT_Film_Stills::frame($film)['url']), array($url($chosen[$film]), $url($frames[$film])), 'The page of the film has the strongest frame at a race, so the film has a second one there. The Explorer shows the strongest');
same(array(AAT_Film_Stills::boldest(key($first))['url'], count($first)), array($url(current($first)), 1), 'The word "first": this frame comes first in the Explorer, too');
same(array(AAT_Film_Stills::boldest($bare), AAT_Film_Stills::boldest(key($photos))), array(array(), array()), 'No frame, no scene');

/* ---- The scenes of the races ------------------------------------------------- */

same(array(AAT_Film_Stills::is_photo($at_tmdb('tt0000001', "/{$no_frames[0]}ZZZ.jpg", 1920)), AAT_Film_Stills::is_photo($by_eye), AAT_Film_Stills::is_photo($file('tt0000007', 602))), array(true, false, false), 'A picture in the list of photos is no frame, all others are');
update_option(AAT_Film_Stills::STILLS, array_diff_key(get_option(AAT_Film_Stills::STILLS), array('tt0000007' => '')));
list($path, $width) = explode(' ', reset($photos));
same(array_map(function ($path) use ($at_tmdb, $photos, $width) { return AAT_Film_Stills::is_photo($at_tmdb(key($photos), $path, (int) $width)); }, array($path, '/another.jpg')), array(true, false), 'The word "photo" beside a film means that picture, not every picture of the film');
$scenes = require $root . '/data/film-scenes.php';
$film = array_key_first($scenes);
$race = array_key_first($scenes[$film]);
list($path, $width) = explode(' ', $scenes[$film][$race]);
same(AAT_Film_Stills::for_race($film, $race), $at_tmdb($film, $path, (int) $width), 'The scene that was chosen for this race');
$film = key(array_filter($scenes, function ($of) { return isset($of['directing'], $of['directing own-page']); }));
same(array_map(function ($own_page) use ($film) { return parse_url(AAT_Film_Stills::of_race($film, 'directing', array('nm0000001'), $own_page)['url'], PHP_URL_PATH); }, array(false, true)),
    array('/t/p/original' . strtok($scenes[$film]['directing'], ' '), '/t/p/original' . strtok($scenes[$film]['directing own-page'], ' ')), 'The page of the film can have another scene than the race page');
same(array(AAT_Film_Stills::of_race($framed, 'a-race'), AAT_Film_Stills::for_race($framed, 'a-race')), array(array(), AAT_Film_Stills::frame($framed)), 'A race without a scene of its own shows the frame of the film');
same(array(AAT_Film_Stills::of_race($unsure, 'a-race'), AAT_Film_Stills::for_race($unsure, 'a-race')), array(array(), array()), 'And nothing for a film without a frame');
$others = array_filter($scenes, function ($races) { return in_array('', $races, true); });
$film = key($others);
$race = array_search('', $others[$film], true);
same(array(AAT_Film_Stills::poster_instead($film, $race), AAT_Film_Stills::for_race($film, $race, array('nm0000001'))), array(true, array()), 'An empty row: no frame is right for this race, so it has the poster');
same(array(AAT_Film_Stills::poster_instead($film, 'a-race'), AAT_Film_Stills::for_race($film, 'a-race')), array(false, AAT_Film_Stills::frame($film)), 'And all other races of that film keep its frame');
$awards = require $root . '/data/award-scenes.php';
list($film, $path, $width) = explode(' ', current($awards));
same(AAT_Film_Stills::of_award(...explode(' ', array_key_first($awards))), $at_tmdb($film, $path, (int) $width), 'An award that names no film has a scene of its own');
same(AAT_Film_Stills::of_award('honorary-award', 1, 'nm0000001'), array(), 'Or none');
$all = array_merge(array_values($frames), ...array_values(array_map('array_values', $scenes)));
foreach ($awards as $award => $scene) {
    if (!preg_match('~^[a-z-]+ \d{1,3} (nm|co)\d{7,8}$~', $award) || !preg_match('~^tt\d{7,8} /\w+\.jpg \d{4}$~', $scene)) {
        same("$award => $scene", 'a race, a ceremony and a person, then a film, a path and a width', 'Each scene of an award can be read');
    }
    $all[] = explode(' ', $scene, 2)[1];
}
$no_scene = array_merge($no_frames, array_map(function ($still) { return substr($still, 1, 8); }, array_values($photos)));
same(array_values(array_filter($all, function ($scene) use ($no_scene) { return in_array(substr($scene, 1, 8), $no_scene, true); })), array(), 'None of these lists names a photo');

/* ---- One question for each film -------------------------------------------- */

/** One visit to the site plans the work, then the event runs. */
function next_run() {
    AAT_Film_Stills::plan();
    if (!wp_next_scheduled(AAT_Film_Stills::HOOK)) {
        return false;
    }
    unset($GLOBALS['planned'][AAT_Film_Stills::HOOK]);
    $GLOBALS['asked'] = array();
    do_action(AAT_Film_Stills::HOOK);
    return AAT_Film_Stills::route()->get_data()['left'];
}

$silent = true;
same(next_run(), 12, 'TMDB does not answer');
same($asked, array('movie/tt0000006', 'movie/' . key($photos), 'movie/tt0000007'), 'The most Oscars come first, and 3 questions without an answer end the run');
$silent = false;
same(next_run(), 0, 'The next run asks for all of them');
$often = array_count_values($asked);
same(array($often['movie/tt0000001'], $often['movie/tt0000009']), array(1, 2), 'One question for each film, and a second one where the answer did not come');
same(next_run(), false, 'Then nothing is planned');

same(AAT_Film_Stills::of('tt0000001'), $at_tmdb('tt0000001', '/main.jpg', 3840), 'The main still of the film');
same(AAT_Film_Stills::chosen('tt0000001'), array(), 'A still that a program found is nobody\'s choice');
same(AAT_Film_Stills::of('tt0000002'), $at_tmdb('tt0000002', '/no-words.jpg', 1920), 'It has words on it, so the first large one without words takes its place');
same(AAT_Film_Stills::of('tt0000003'), $at_tmdb('tt0000003', '/with-its-title.jpg', 1280), 'With nothing else the still with the title is better than none');
same(array(AAT_Film_Stills::of('tt0000004'), AAT_Film_Stills::of('tt0000006'), AAT_Film_Stills::of('tt0000009')), array(array(), array(), array()), 'No still, and 2 films that TMDB does not know');
same(AAT_Film_Stills::of('tt0000005'), $at_tmdb('tt0000005', '/series.jpg', 1920), 'For TMDB this one is a series');
same(AAT_Film_Stills::of('tt0000007'), $file('tt0000007', 602), 'The file of the library stays when TMDB has none that is larger');
same(AAT_Film_Stills::of('TT0000008 '), $at_tmdb('tt0000008', '/larger.jpg', 3840), 'A larger one takes its place');

same(AAT_Film_Stills::of('nm0000001'), $file('tt0000007', 602), 'A person stands beside a film that won for them. The newest one has no still, so the next win counts, not a newer nomination');
same(array(AAT_Film_Stills::of('nm0000002'), AAT_Film_Stills::of('nm0000003'), AAT_Film_Stills::of('')), array(array(), array(), array()), 'A person whose films have no still, one whom the ledger does not know, and no ID');

same(array(AAT_Film_Stills::of($picked), AAT_Film_Stills::of('nm0000004')), array($by_eye, $by_eye), 'And before the main still of TMDB, also beside a person who worked on that film');

/* ---- The film of a person that was chosen by eye --------------------------- */

$theirs = require $root . '/data/people-films.php';
list($star, $stranger) = array_keys(array_diff($theirs, array($picked)));
$row($picked, $star, 1, 98); // It won for this person, and the chosen film is an older one that did not.
$row($theirs[$star], $star, 0, 80);
$row($picked, $stranger); // The ledger does not know that this person worked on the chosen film.
$build->invoke(Academy_Awards_Table::get_instance());
same(AAT_Film_Stills::of($star), AAT_Film_Stills::chosen($theirs[$star]), 'A person stands beside the film that somebody chose for them, also when another one won');
same(AAT_Film_Stills::of($stranger), $by_eye, 'But never beside a film of somebody else');

$credits = array();
$file = fopen($root . '/data/oscars.csv', 'r');
$names = fgetcsv($file, 0, "\t", '"', '');
while ($values = fgetcsv($file, 0, "\t", '"', '')) {
    $award = array_combine($names, $values);
    foreach (preg_split('/[|,]\s*/', $award['NomineeIds']) as $nominee) {
        $credits[$nominee . ' ' . strtok($award['FilmId'], '|')] = true;
    }
}
same(array_filter($theirs, function ($film, $id) use ($credits) { return !AAT_Film_Stills::chosen($film) || !isset($credits["$id $film"]); }, ARRAY_FILTER_USE_BOTH), array(), 'Each chosen film has a real frame, and the person has a nomination for it');

same(count(AAT_Film_Stills::route()->get_data()['stills']), 7, 'The route names each still that came');

/* ---- Only frames of the film ----------------------------------------------- */

update_option('aat_film_stills', array('tt0000002' => "/{$no_frames[0]}ZZZ.jpg 1920 1080") + (array) get_option('aat_film_stills'));
same(AAT_Film_Stills::of('tt0000002'), $at_tmdb('tt0000002', "/{$no_frames[0]}ZZZ.jpg", 1920), 'The page of a film keeps the photo that it has');
same(AAT_Film_Stills::frames(array('tt0000001', 'tt0000002', 'tt0000004', $unsure)), array('tt0000001' => AAT_Film_Stills::of('tt0000001')), 'A page that promises scenes does not show it');
foreach ($scenes as $film => $races) {
    foreach ($races as $race => $scene) {
        if (!preg_match('~^tt\d{7,9}$~', $film) || !preg_match('~^([a-z-]+( own-page)?( nm\d{7,9})?|music-original-song( own-page)? [a-z0-9-]+)$~', $race) || !preg_match(strpos($race, ' ') === false ? '~^(/\w+\.jpg \d{4})?$~' : '~^/\w+\.jpg \d{4}$~', $scene)) {
            same("$film $race $scene", 'an IMDb ID, a race with or without a person or a song, a path and its width (or nothing, when no known frame is right for the race)', 'Each scene has its race');
        }
        $first = str_replace(' own-page', '', $race);
        if ($first !== $race && ($races[$first] ?? $scene) === $scene) {
            same("$film $race", 'a scene that differs from the one of the race page', 'A second scene stands beside the first one');
        }
    }
}
same(array_map(array('AAT_Film_Stills', 'song'), array("Let's Hear It For The Boy", 'Audition (The Fools Who Dream)', 'Belle', '')), array('let-s-hear-it-for-the-boy', 'audition-the-fools-who-dream', 'belle', ''), 'The name of a song in the list');

same(array(count($no_frames), preg_grep('~^(\w{8}|tt\d{7,9})$~', $no_frames, PREG_GREP_INVERT)), array(count(array_unique($no_frames)), array()), 'Each photo stands in the list one time, by the start of its name or by its film');

echo "Film stills: $checks checks passed.\n";
