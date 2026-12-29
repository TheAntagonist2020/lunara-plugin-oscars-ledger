<?php
/**
 * The page of one race, for all of them, over the bundled dataset: the record holds every
 * row of the ledger once, every year has one place and one address, a picture belongs to the
 * film or the person beside it, a scene belongs to the film that won or the page names its
 * film, a year without a frame of its film shows a whole poster, nothing that waits loads, and
 * what the lights say agrees with the rows.
 *
 * Run: php tests/ledger-category-runtime.php
 */
require __DIR__ . '/ledger-sqlite-fixture.php';
require dirname(__DIR__) . '/includes/class-aat-ledger-live.php';
require dirname(__DIR__) . '/includes/class-aat-category-page.php';

set_error_handler(function ($severity, $message, $file, $line) {
    throw new RuntimeException("$message at $file:$line");
});

$checks = 0;
$check = function ($ok, $message) use (&$checks) {
    $checks++;
    if (!$ok) {
        fwrite(STDERR, "FAIL: $message\n");
        exit(1);
    }
};

/** Draws a race and returns array(html, DOMXPath). */
$draw = function ($slug, $query = array()) {
    $GLOBALS['query_vars'] = array('aat_hub' => 'category', 'aat_hub_id' => $slug);
    $GLOBALS['status'] = 200;
    $GLOBALS['nocache'] = false;
    $_GET = $query;
    $html = AAT_Category_Page::render();
    $document = new DOMDocument();
    $quiet = libxml_use_internal_errors(true);
    $document->loadHTML('<?xml encoding="utf-8"?><body>' . $html . '</body>');
    libxml_clear_errors();
    libxml_use_internal_errors($quiet);
    return array($html, new DOMXPath($document));
};
$has = function ($class) { return 'contains(concat(" ", normalize-space(@class), " "), " ' . $class . ' ")'; };
$texts = function ($xpath, $query, $context = null) {
    return array_map(function ($node) { return trim(preg_replace('/\s+/', ' ', $node->textContent)); }, iterator_to_array($xpath->query($query, $context)));
};
$flat = function ($text) { return mb_strtolower(preg_replace('/[^\p{L}\p{N}]+/u', '', html_entity_decode((string) $text, ENT_QUOTES | ENT_HTML5, 'UTF-8'))); };
$ids = function ($text) { return preg_split('/\s*[|,]\s*/', strtolower(trim((string) $text)), -1, PREG_SPLIT_NO_EMPTY); };

/** Who was nominated: IDs, or the name of a country, which has no page. For the films of 1956 the producers stand behind it. */
$who = function ($row) use ($flat) { return $row['slug'] === 'international-feature-film' ? array($flat(strtok($row['name'], ';'))) : ($row['people'] ?: array($flat($row['name']))); };

/* ---- What the site has ---------------------------------------------------- */

// 1 film in 9 has no poster, 1 in 11 no still, and 1 person in 6 no portrait. 1 poster in 5 is a small file.
$known = $GLOBALS['sizes'] = array();
foreach ($GLOBALS['wpdb']->get_results('SELECT entity_id, entity_type FROM wp_aat_entities ORDER BY entity_id') as $index => $entity) {
    $id = $entity['entity_id'];
    $known[$id] = true;
    if ($entity['entity_type'] === 'title') {
        Academy_Awards_Table::$posters += $index % 9 ? array($id => $index) : array();
        $GLOBALS['sizes'] += $index % 5 ? array() : array($index => array('width' => 400, 'height' => 600));
        $GLOBALS['options'][AAT_Film_Stills::STILLS][$id] = $index % 11 ? "/$id.jpg 3840 2160" : '';
    } elseif ($entity['entity_type'] === 'name' && $index % 6) {
        Academy_Awards_Table::$portraits[$id] = $index;
    }
}

$chosen = require dirname(__DIR__) . '/data/film-stills.php';
$frames = require dirname(__DIR__) . '/data/film-frames.php'; // A frame in place of the still of a film, or '' for a film without any.
$of_races = (array) require AAT_PLUGIN_DIR . 'data/film-scenes.php';
$of_awards = require dirname(__DIR__) . '/data/award-scenes.php'; // "race ceremony person" => "film /path width", for the awards that name no film.
$mixed = require dirname(__DIR__) . '/data/still-colors.php';
$check(!preg_grep('/^[\w-]{58}$/', $mixed, PREG_GREP_INVERT), 'The code of a scene has 58 letters');
$held = require dirname(__DIR__) . '/data/scene-places.php'; // The first 8 letters of a scene => where a narrow box holds it, in percent from the left.
$check($held && !array_filter($held, function ($place) { return !is_int($place) || $place < 0 || $place > 100 || $place === 50; }), 'The place of a scene is a percent, and one in the middle needs no line');
$files = array_map(function ($still) { return substr($still, 1, 8); }, array_merge(array_map(function ($row) { return explode(' ', $row)[1]; }, array_values($of_awards)), ...array_map(function ($races) { return array_values(array_filter($races)); }, array_values($of_races))));
$photos = require dirname(__DIR__) . '/data/film-photos.php';
$is_photo = array_fill_keys($photos, true);
$file_of = function ($id) { return Academy_Awards_Table::$posters[$id] ?? Academy_Awards_Table::$portraits[$id] ?? 0; }; // The poster of a film or the portrait of a person.
$check(!array_diff($files, array_map('strval', array_keys($mixed))), 'A chosen scene has no colors yet. Run tests/tools/still-colors/mix.py: ' . implode(' ', array_slice(array_diff($files, array_map('strval', array_keys($mixed))), 0, 9)));

/** Where the scene of a film is at TMDB, for each of its winners that night: the one chosen for that person or for the race, else a frame of the film. A film can have none, and a photo from the set is none. */
$scenes_of = function ($film, $slug, $night) use ($chosen, $frames, $of_races, $is_photo) {
    $scene = function ($still) use ($is_photo) { return $still === '' || substr($still, -6) === ' photo' || isset($is_photo[substr($still, 1, 8)]) ? '' : explode(' ', $still)[0]; };
    $frame = $scene($frames[$film] ?? $chosen[$film] ?? $GLOBALS['options'][AAT_Film_Stills::STILLS][$film] ?? '');
    $won = array_filter($night, function ($row) use ($film) { return (int) $row['winner'] === 1 && in_array($film, $row['films'], true); });
    return array_filter(array_map(function ($row) use ($film, $slug, $frame, $of_races, $scene) {
        foreach (array_merge($row['people'], array('')) as $person) {
            $own = $scene($of_races[$film][trim("$slug $person")] ?? '');
            if ($own !== '') {
                return $own;
            }
        }
        return ($of_races[$film][$slug] ?? null) === '' ? '' : $frame; // No frame shows the actor who won: the poster.
    }, $won) ?: array($frame)); // The film of a person, or of another race of that night.
};

$rows = array();
foreach ($GLOBALS['wpdb']->get_results('SELECT f.category_slug AS slug, f.official, a.* FROM wp_aat_award_facts f INNER JOIN wp_academy_awards a ON a.id = f.source_award_id ORDER BY f.ceremony DESC, a.id') as $row) {
    $row['films'] = preg_grep('/^tt/', $ids($row['film_id']));
    $row['people'] = $ids($row['nominee_ids']);
    $rows[$row['slug']][(int) $row['ceremony']][] = $row;
}
$check(count($rows) > 60, 'The ledger holds every race');

// The films of a person, each with the first night that names both.
$works = array();
foreach ($rows as $nights) {
    foreach ($nights as $ceremony => $records) {
        foreach ($records as $row) {
            foreach ($row['people'] as $person) {
                foreach ($row['films'] as $film) {
                    $works[$person][$film] = min($works[$person][$film] ?? $ceremony, $ceremony);
                }
            }
        }
    }
}

// Who won which craft, whatever the race was called that year.
$group = function ($slug, $class) { return AAT_Atlas::place($slug, $class)[0]; };
$crafts = array();
foreach ($rows as $slug => $nights) {
    foreach (array_merge(...array_values($nights)) as $row) {
        $crafts[$group($slug, $row['class'])] = ($crafts[$group($slug, $row['class'])] ?? array()) + ($row['winner'] ? array_fill_keys($who($row), true) : array());
    }
}

/* ---- Every race ----------------------------------------------------------- */

$totals = array('years' => 0, 'pictures' => 0, 'scenes' => 0, 'chosen' => 0, 'of a night' => 0, 'whole' => 0, 'bare' => 0, 'opens with a poster' => 0, 'lights' => 0, 'posters' => 0, 'doors' => 0);
foreach ($rows as $slug => $nights) {
    $asked = $GLOBALS['wpdb']->queries;
    list($html, $page) = $draw($slug);
    $asked = $GLOBALS['wpdb']->queries - $asked;
    $check($GLOBALS['status'] === 200 && !$GLOBALS['nocache'], "$slug can be stored");
    $check($asked <= 20, "$slug asks the database few questions: $asked");
    $check(strlen(gzencode($html)) < 82000, "$slug is a light page: " . strlen(gzencode($html)));
    $class = $nights[array_key_first($nights)][0]['class'];

    // One place and one address for each year.
    $addresses = $texts($page, '//@id');
    $check($addresses === array_unique($addresses), "$slug: an address belongs to one place");
    $years = array();
    $record = $page->query("//div[{$has('llv-decade__record')}]/div[{$has('llv-year')}]");
    if (!$record->length) { // The stage shows the only year of a race.
        $check(count($nights) === 1 && $page->query('//*[@data-llv-go]')->length === 0, "$slug: without a record the page has 1 year");
        $years[array_key_first($nights)][1] = $page->query("//div[@data-llv-scene]/div[{$has('llv-year')}]")->item(0);
    }
    foreach ($record as $index => $year) {
        $check(preg_match('/^ceremony-(\d+)(?:-(\d+))?$/', $year->getAttribute('id'), $address) === 1, "$slug: year $index has an address");
        $check((int) $year->getAttribute('data-llv-year') === $index, "$slug: the years are counted from the newest one");
        $years[(int) $address[1]][(int) ($address[2] ?? 1)] = $year;
        $totals['years']++;
    }
    $steps = iterator_to_array($page->query('//a[@data-llv-go]'));
    $count = array_sum(array_map('count', $years));
    if ($steps) {
        $hashes = array_map(function ($step) { return $step->getAttribute('data-llv-hash'); }, $steps);
        $check(count($steps) === $count && $hashes === array_unique($hashes), "$slug: every year has a step and a short address");
        foreach ($steps as $index => $step) {
            $target = $page->query('//*[@id="' . substr($step->getAttribute('href'), 1) . '"]')->item(0);
            $check($target && (int) $target->getAttribute('data-llv-year') === $index && (int) $step->getAttribute('data-llv-go') === $index, "$slug: step $index leads to its year, also without the script");
            $check(strpos($step->getAttribute('title'), $texts($page, ".//span[{$has('llv-year__digits')}]", $target)[0] . ': ') === 0, "$slug: step $index names its year");
            $check($page->query('.//img[@src]', $step)->length === 1 || $page->query('.//img', $step)->length === 0, "$slug: step $index has a picture or none, and no empty frame");
        }
    }

    // Every row of the ledger once: the winners in the words, the others beside them.
    foreach ($nights as $ceremony => $records) {
        $check(isset($years[$ceremony]), "$slug: ceremony $ceremony stands in the record");
        $won = array_values(array_filter($records, function ($row) { return $row['winner']; }));
        $lost = array_values(array_filter($records, function ($row) { return !$row['winner']; }));
        $others = $words = '';
        $beside = 0;
        foreach ($years[$ceremony] as $year) {
            $beside += $page->query("./ol[{$has('llv-year__others')}]/li", $year)->length;
            $others .= $flat(implode(' ', $texts($page, "./ol[{$has('llv-year__others')}]", $year)));
            $words .= $flat(implode(' ', $texts($page, "./div[{$has('llv-year__words')}]", $year)));
        }
        $check($beside === count($lost), "$slug, ceremony $ceremony: every other nominee stands there once: $beside of " . count($lost));
        foreach (array(array($won, $words), array($lost, $others)) as list($list, $text)) {
            foreach ($list as $row) {
                $roles = $row['class'] === 'Acting' && !$row['winner']; // Who they played stands on the page of the ceremony.
                foreach (array_filter(array_merge(explode('|', $row['film']), explode('|', $row['nominees'] ?: $row['name']), $roles ? array() : explode('|', $row['detail']), array($row['citation']))) as $said) {
                    $check(strpos($text, $flat($said)) !== false, "$slug, ceremony $ceremony: \"$said\" stands there");
                }
            }
        }
    }

    // Pictures: only of the films and the people of that year, each with an address for the script, and nothing loads before its turn.
    $data = json_decode($page->query('//script[@data-llv-pictures]')->item(0)->textContent ?? '{}', true);
    $used = $texts($page, '//img/@data-llv-picture | //div/@data-llv-poster');
    $check(!array_diff($used, array_keys($data['files'] ?? array())) && !array_diff(array_keys($data['files'] ?? array()), $used), "$slug: the script knows the address of every picture, and of no other");
    $check($page->query("//div[{$has('llv-decade__record')}]//img[@src or @srcset]")->length === 0, "$slug: a record that waits loads nothing");
    $first = $page->query("//img[{$has('llv-stage__still')}]")->item(0);
    $colors = $first ? $data['colors'][$page->query("//div[@data-llv-scene]/div[{$has('llv-year')}]")->item(0)->getAttribute('data-llv-still')] ?? '' : '';
    $check(!$first || (strpos($first->getAttribute('style'), 'url(data:image/png;base64,') !== false) === ($colors !== ''), "$slug: the first scene has its colors behind it, until its file is there");
    $place = $first ? $data['places'][$page->query("//div[@data-llv-scene]/div[{$has('llv-year')}]")->item(0)->getAttribute('data-llv-still')] ?? 50 : 50;
    $check(!$first || (strpos($first->getAttribute('style'), "--from:$place%;") !== false) === ($place !== 50), "$slug: the first scene stands at its main point before the script comes");
    $check($page->query("//*[{$has('llv-plate')} and not(.//img)]")->length === 0, "$slug: no frame is empty");

    // The page opens with a scene. Without one a poster stands there on its own colors: the picture in front itself, or beside a face the poster of the film.
    $opens = $page->query("//div[@data-llv-scene]/div[{$has('llv-year')}]")->item(0);
    if ($opens) {
        $poster = $opens->getAttribute('data-llv-poster');
        $bare = $page->query("self::*[{$has('is-bare')}]", $opens)->length;
        $check($page->query("//div[@data-llv-screen]/img[{$has('llv-stage__still')}]")->length === ($opens->getAttribute('data-llv-still') === '' ? 0 : 1), "$slug: the stage has the scene of its first year");
        $grounds = $texts($page, "//div[@data-llv-screen]/span[{$has('llv-stage__poster')}]/img[{$has('llv-stage__ground')}]/@src");
        $whole = $texts($page, "//div[@data-llv-screen]/span[{$has('llv-stage__poster')}]/img[{$has('llv-stage__whole')}]/@src");
        $check(count($grounds) === ($poster === '' ? 0 : 1) && count($whole) === ($poster === '' || $bare ? 0 : 1) && (!$grounds || strpos($grounds[0], '/' . $file_of($poster) . '.') !== false), "$slug: the stage has the poster of its first year: " . json_encode(array($poster, $grounds, $whole)));
        $check(!$bare || $poster === '' || $texts($page, "./ol[{$has('llv-year__front')}]//img/@sizes", $opens)[0] === AAT_Category_Page::POSTER_SIZES, "$slug: a picture in the place of a scene comes in a large file");
        $totals['opens with a poster'] += $poster === '' ? 0 : 1;
    }
    $order = array();
    $together = array_flip(array_merge(array(), ...($GLOBALS['primed'] ?? array()))); // What the page read in one step.
    foreach ($years as $ceremony => $parts) {
        $mine = array_merge(...array_column($nights[$ceremony], 'films'), ...array_column($nights[$ceremony], 'people'));
        $won = array_merge(array(), ...array_column(array_filter($nights[$ceremony], function ($row) { return $row['winner']; }), 'films'));
        foreach ($parts as $part => $year) {
            $order[(int) $year->getAttribute('data-llv-year')] = array($ceremony, $year);
            foreach ($page->query(".//li[.//img[@data-llv-picture]]", $year) as $tile) {
                $picture = $page->query('.//img', $tile)->item(0)->getAttribute('data-llv-picture');
                $totals['pictures']++;
                $check(!isset(Academy_Awards_Table::$posters[$picture]) || !in_array($picture, $mine, true) || isset($together[Academy_Awards_Table::$posters[$picture]]), "$slug, ceremony $ceremony: the poster of $picture did not come with the others");
                if (!in_array($picture, $mine, true)) { // An award that names no film shows a film of that person.
                    $people = array_merge(...array_column(array_filter($nights[$ceremony], function ($row) { return !$row['films']; }), 'people'));
                    $check(in_array($picture, array_merge(array(), ...array_values(AAT_Ledger_Media::films_of($people))), true) || in_array($picture, AAT_Ledger_Media::KNOWN_FILMS, true) || $picture === explode('-', $year->getAttribute('data-llv-still'))[0], "$slug, ceremony $ceremony: $picture belongs to nobody there");
                }
            }
            // The scene is from the film that won, or the page names its film.
            $key = $year->getAttribute('data-llv-still'); // The film. Where one film has 2 scenes on a page, the second one is "film-2".
            $still = explode('-', $key)[0];
            if ($still !== '') {
                $totals['scenes']++;
                $check(isset($data['stills'][$key]), "$slug, ceremony $ceremony: the scene has an address");
                $file = strtok((string) (is_string($data['stills'][$key]) ? $data['stills'][$key] : ''), ' ');
                $check(($data['colors'][$key] ?? '') === ($mixed[substr($file, 1, 8)] ?? ''), "$slug, ceremony $ceremony: until the scene is there, its own colors stand in its place");
                $check(isset($mixed[substr($file, 1, 8)]) || !in_array($file, array(strtok($frames[$still] ?? '', ' '), strtok($chosen[$still] ?? '', ' ')), true), "$slug, ceremony $ceremony: the scene $file has no colors yet. Run tests/tools/still-colors/mix.py");
                $check(($data['places'][$key] ?? 50) === ($held[substr($file, 1, 8)] ?? 50), "$slug, ceremony $ceremony: the stage holds the scene at its main point");
                $credit = $texts($page, ".//p[{$has('llv-year__scene')}]", $year);
                $check($credit || in_array($file, $scenes_of($still, $slug, $nights[$ceremony]), true), "$slug, ceremony $ceremony: the stage shows $file, not the scene of this winner");
                $own = count($parts) > 1 ? $page->query("./div[{$has('llv-year__words')}]/p[not({$has('llv-year__scene')})]//a[contains(@href, '$still')]", $year)->length > 0 : in_array($still, $won, true);
                $check($own ? $class === 'SciTech' || !$credit : count($credit) === 1, "$slug, ceremony $ceremony: the scene is from $still, and the page says: " . json_encode($credit));
                $check(!$credit || $page->query(".//p[{$has('llv-year__scene')}]/a[contains(@href, '$still')]", $year)->length === 1, "$slug, ceremony $ceremony: the film of the scene is a link");
                $check(!isset($is_photo[substr($file, 1, 8)]), "$slug, ceremony $ceremony: the scene is a photo from the set, $file");
                if ($credit && $class !== 'SciTech') { // The film of a scene that belongs to the person, or to the night.
                    $front = $texts($page, "./ol[{$has('llv-year__front')}]//img/@data-llv-picture", $year)[0] ?? '';
                    $check(strpos($front, 'tt') !== 0 || $front === $still || !isset(Academy_Awards_Table::$posters[$still]), "$slug, ceremony $ceremony: the poster of $front stands beside a scene from $still");
                    $people = array_merge(...array_column(array_filter($nights[$ceremony], function ($row) { return $row['winner'] && !$row['films']; }), 'people'));
                    $picked = array_filter($people, function ($person) use ($of_awards, $slug, $ceremony, $still, $file) { return strpos($of_awards["$slug $ceremony $person"] ?? '', "$still $file ") === 0; });
                    $theirs = array_filter($people, function ($person) use ($works, $still, $ceremony) { return ($works[$person][$still] ?? 999) <= $ceremony || (AAT_Ledger_Media::KNOWN_FILMS[$person] ?? '') === $still; });
                    $race = preg_match('/, which won (.+) that night\.$/', $credit[0], $named) ? array_search($named[1], AAT_Record_Page::SCENES_OF_A_NIGHT, true) : '';
                    $winners = array_filter($rows[$race][$ceremony] ?? array(), function ($row) use ($still) { return $row['winner'] && in_array($still, $row['films'], true); });
                    $check($race === '' ? $picked || $theirs : (bool) $winners, "$slug, ceremony $ceremony: $still has nothing to do with this award: {$credit[0]}");
                    $totals['chosen'] += $picked ? 1 : 0;
                    $totals['of a night'] += $race === '' ? 0 : 1;
                }
            } elseif ($class !== 'SciTech') {
                // Only a year without any frame of its film has no scene. A poster stands there whole.
                $frame = count($parts) > 1 ? array() : array_merge(array(), ...array_map(function ($film) use ($scenes_of, $slug, $nights, $ceremony) { return $scenes_of($film, $slug, $nights[$ceremony]); }, $won));
                $check(!$frame, "$slug, ceremony $ceremony: there is a frame, and the page does not show it: " . implode(' ', $frame));
                $poster = $year->getAttribute('data-llv-poster');
                $front = $texts($page, "./ol[{$has('llv-year__front')}]//img/@data-llv-picture", $year)[0] ?? '';
                $bare = $page->query("self::*[{$has('is-bare')}]", $year)->length === 1;
                $of_film = array_filter($won, function ($film) { return isset(Academy_Awards_Table::$posters[$film]); });
                $check($bare ? $poster === $front && (strpos($front, 'nm') !== 0 || !$of_film || count($parts) > 1) : strpos($front, 'nm') === 0 && in_array($poster, $of_film, true), "$slug, ceremony $ceremony: beside a face stands the poster of the film, not $poster beside $front");
                $check(strpos($year->getAttribute('style'), '--file:400px') === ($bare && isset(Academy_Awards_Table::$posters[$poster]) && Academy_Awards_Table::$posters[$poster] % 5 === 0 ? 0 : false), "$slug, ceremony $ceremony: a small file never stands larger than it is");
                $totals[$bare ? 'bare' : 'whole'] += $poster === '' ? 0 : 1;
            }
            $check($still === '' ? $class !== 'SciTech' : $year->getAttribute('data-llv-poster') === '', "$slug, ceremony $ceremony: a year has a scene or a poster, and a technical award has no poster");
        }
    }
    ksort($order);

    // The wall: one scene for each year, in the same order, and each leads to the race of that night.
    $scenes = iterator_to_array($page->query("//ol[{$has('llv-decade__scenes')}]//a"));
    $check(count($scenes) === ($record->length ? $count : 0), "$slug: every year stands on the wall once");
    $tall = $page->query("//section[{$has('is-tall')}]")->length === 1;
    $posters = 0;
    foreach ($scenes as $index => $scene) {
        list($ceremony, $year) = $order[$index];
        $check($scene->getAttribute('href') === "https://example.test/oscars/ceremony/$ceremony/#ceremony-category-$slug" && (int) $scene->getAttribute('data-llv-scene') === $index, "$slug: scene $index leads to its ceremony");
        $still = $year->getAttribute('data-llv-still');
        $source = $page->query('.//img/@src', $scene)->item(0)->nodeValue ?? '';
        $upright = strpos($scene->parentNode->getAttribute('class'), 'is-upright') !== false;
        $whole = $tall || strpos($scene->parentNode->getAttribute('class'), 'is-whole') !== false;
        $poster = $year->getAttribute('data-llv-poster');
        $check($poster === '' || ($upright && $whole && strpos($source, '/' . $file_of($poster) . '.') !== false), "$slug: scene $index has the picture of its stage, as a whole and not cut like a scene: $source");
        $check($still === '' || ($upright && $tall) || $source === 'https://image.tmdb.org/t/p/w300' . strtok($data['stills'][$still], ' '), "$slug: scene $index shows the still of its year: $source");
        $posters += $upright ? 1 : 0;
    }
    $check(!$tall || $posters * 2 > count($scenes), "$slug: a wall of posters has mostly posters: $posters of " . count($scenes));

    // The lights: what they count is what the rows say.
    $said = array('wins' => array(), 'nominations' => array());
    foreach ($nights as $ceremony => $records) {
        foreach ($records as $row) {
            foreach ($row['winner'] || $row['official'] ? array_unique($who($row)) : array() as $person) {
                $said['nominations'][$person] = ($said['nominations'][$person] ?? 0) + 1;
                $said['wins'][$person] = ($said['wins'][$person] ?? 0) + (int) $row['winner'];
            }
        }
    }
    $best = array('wins' => 0, 'nominations' => 0);
    foreach ($page->query('//button[@data-llv-light]') as $light) {
        $totals['lights']++;
        $label = $texts($page, ".//span[{$has('llv-light__label')}]", $light)[0];
        $number = $texts($page, ".//span[{$has('llv-light__count')}]", $light)[0];
        $on = array_map('intval', preg_split('/ /', $light->getAttribute('data-llv-light'), -1, PREG_SPLIT_NO_EMPTY));
        $check(!array_diff($on, array_keys($order)), "$slug: $label lights years that exist");
        $cards = $page->query('./template//li', $light);
        if ($cards->length === 0) {
            $check(count($on) === (int) $number && count($on) < $count, "$slug: $label counts its years, and never all of them");
            continue;
        }
        $person = preg_match('~/([a-z]{2}\d+)/~', $page->query('./template/a/@href', $light)->item(0)->nodeValue ?? '', $found) ? $found[1] : $flat($label);
        list($number, $unit) = explode(' ', $number);
        $check((int) $number === ($said[$unit][$person] ?? 0), "$slug: $label has $number $unit, the ledger says " . ($said[$unit][$person] ?? 0));
        $check($cards->length === (int) $number, "$slug: $label brings a scene for each of the $number $unit");
        $check($unit === 'wins' || !isset($crafts[$group($slug, $class)][$person]), "$slug: $label never won this craft, also not for color, for black and white or for a longer film");
        $check($unit === 'wins' ? count($on) > 0 : !$on && $said['wins'][$person] === 0 && $page->query('./template//a[@data-llv-lost]', $light)->length === (int) $number, "$slug: $label lights the years of a winner, and none for somebody who never won");
        foreach ($cards as $card) {
            $at = (int) $page->query('.//a/@data-llv-scene', $card)->item(0)->nodeValue;
            $check(isset($order[$at]) && in_array($person, array_merge(...array_map($who, $nights[$order[$at][0]])), true), "$slug: a scene of $label belongs to them");
            // Of a film that lost, a photo from the set is no scene: then its whole poster stands there.
            $picture = basename($page->query('.//img/@src', $card)->item(0)->nodeValue ?? '');
            $whole = strpos($card->getAttribute('class'), 'is-whole') !== false;
            $check($page->query('.//a[@data-llv-lost]', $card)->length === 0 || !in_array(substr($picture, 0, 8), $photos, true), "$slug: a card of $label shows a photo from the set, $picture");
            $theirs = array_filter($nights[$order[$at][0]], function ($row) use ($who, $person) { return in_array($person, $who($row), true); });
            $of_films = array_filter(array_map(function ($film) { return Academy_Awards_Table::$posters[$film] ?? 0; }, array_merge(array(), ...array_column($theirs, 'films'))));
            $check(!$whole || in_array((int) $picture, $of_films ?: array_map($file_of, array_merge(array(), ...array_map($who, $theirs))), true), "$slug: the poster in a card of $label is from their film, $picture");
            $totals['posters'] += $whole ? 1 : 0;
        }
        $check($best[$unit] === 0 || (int) $number <= $best[$unit], "$slug: the most $unit come first");
        $best[$unit] = (int) $number;
    }

    // Other races: each leads to one, with a scene that stands nowhere else on the page.
    $doors = $texts($page, "//a[{$has('llv-onward__link')}]/@href");
    $check(count($doors) > 7 && count($doors) <= 14 && $doors === array_unique($doors), "$slug: " . count($doors) . ' other races');
    $views = $texts($page, "//img[{$has('llv-onward__img')}]/@src");
    foreach ($doors as $at => $door) {
        $check(preg_match('~^https://example\.test/oscars/category/([a-z0-9-]+)/$~', $door, $other) === 1 && $other[1] !== $slug && isset($rows[$other[1]]), "$slug: $door is another race");
        $totals['doors']++;
        $actors = array();
        foreach (strpos($other[1], 'act') === 0 ? array_slice($rows[$other[1]], 0, 3) : array() as $night) {
            $actors = array_merge($actors, ...array_map(function ($row) use ($scenes_of, $other, $night) { return $scenes_of($row['films'][0], $other[1], $night); }, $night));
        }
        $check(!$actors || in_array('/' . basename($views[$at]), $actors, true), "$slug: the way to $other[1] shows its actor");
    }
    $above = array_map('basename', $texts($page, "//img[not({$has('llv-onward__img')})]/@src"));
    $check(count($views) === count($doors) && $views === array_unique($views) && !array_intersect(array_map('basename', $views), $above), "$slug: no scene comes twice at the end of the page");

    // Every sentence is clean, and no link is empty.
    $check($page->query('//a[@href="" or not(@href)]')->length === 0 && $page->query('//h1')->length === 1 && $page->query('//img[not(@alt)]')->length === 0, "$slug: links, the title and the pictures are complete");
    foreach ($texts($page, '//p[not(@role="status")]') as $sentence) {
        $check($sentence !== '' && preg_match('/ [,;:]| \.(?!\.)|\(\)|&amp;|NOTE:|\||(?<!\.)\.\.(?!\.)/', $sentence) === 0, "$slug: a sentence is not clean: $sentence");
    }
}
$soft = base64_decode(substr(AAT_Film_Stills::soft(array('url' => 'https://image.tmdb.org/t/p/original' . strtok($chosen['tt0031381'], ' '), 'film' => 'tt0031381')), 22));
$check(getimagesizefromstring($soft)[3] === 'width="48" height="27"', 'The colors of a scene are a small picture');
$check(AAT_Film_Stills::soft(array('url' => 'https://image.tmdb.org/t/p/original/notknown.jpg', 'film' => 'tt0031381')) === '', 'A scene that nobody mixed has no colors');

$check($totals['years'] > 2000 && $totals['pictures'] > 9000 && $totals['scenes'] > 1500 && $totals['lights'] > 100 && $totals['doors'] > 800, 'The pages hold what the ledger holds: ' . json_encode($totals));

/* ---- What a page says ------------------------------------------------------- */

/** The lines about the winner of one year, as the record has them. */
$says = function ($slug, $address) use ($draw, $texts, $has) {
    return $texts($draw($slug)[1], "//div[{$has('llv-decade__record')}]/div[@id='ceremony-$address']/div[{$has('llv-year__words')}]/*");
};
foreach (array(
    array('directing', '98', array('Paul Thomas Anderson', 'One Battle after Another', 'First win, after 11 earlier nominations.')),
    array('directing', '97', array('Sean Baker', 'Anora', 'Nominated for the first time.')),
    array('directing', '80', array('Joel Coen and Ethan Coen', 'No Country for Old Men', 'The film: 4 wins from 8 nominations.')),
    array('directing', '2', array('Frank Lloyd', 'The Divine Lady', 'Only the winners were announced that year.')),
    array('actress-in-a-leading-role', '41', array('Katharine Hepburn', 'The Lion in Winter, as Queen Eleanor of Aquitaine', 'Barbra Streisand', 'Funny Girl, as Fanny Brice', 'A tie.')),
    array('actress-in-a-leading-role', '1', array('Janet Gaynor', '7th Heaven, Street Angel and Sunrise, as Diane, Angela and The Wife', 'Nominated for the first time.')),
    array('music-original-song', '15', array("\u{201C}White Christmas\u{201D}", 'Irving Berlin, for Holiday Inn', 'First win, after 5 earlier nominations.')),
    array('assistant-director', '6', array('William Tummel', 'Charles Dorian', 'Charles Barton', 'Dewey Starkey', 'Fred Fox', 'Scott Beal', 'Gordon Hollingshead', '7 winners.', 'The scene is from A Free Soul.')),
    array('international-feature-film', '52', array('The Tin Drum', 'Federal Republic of Germany', 'Its only nomination that night.')),
    array('international-feature-film', '29', array('La Strada', 'Italy (Dino De Laurentiis and Carlo Ponti)', '1 win from 2 nominations.')),
) as list($slug, $address, $expected)) {
    $check($says($slug, $address) === $expected, "$slug, ceremony $address says: " . json_encode($says($slug, $address), JSON_UNESCAPED_UNICODE));
}
foreach (array(
    'directing' => '97 winners, 1928/29 to 2025.', 'casting' => 'Given once so far, for the films of 2025.', 'honorary-award' => '138 awards, 1950 to 2025.',
) as $slug => $expected) {
    list($html, $page) = $draw($slug);
    $check($texts($page, "//p[{$has('llv-dek')}]") === array($expected), "$slug: " . json_encode($texts($page, "//p[{$has('llv-dek')}]")));
}
// The honors of one night each have a year of their own, and a scene that the page names.
$check(preg_match('/^The scene is from .+, which won Visual Effects that night\.$/', implode(' ', preg_grep('/scene/', $says('honorary-award', '98-2')))) === 1 || $says('honorary-award', '98-2')[0] !== $says('honorary-award', '98')[0], 'Each honor stands alone: ' . json_encode($says('honorary-award', '98-2')));
$light = function ($slug, $label) use ($draw, $texts, $has) {
    list(, $page) = $draw($slug);
    return $texts($page, "//button[@data-llv-light][.//span[{$has('llv-light__label')} and .='$label']]/template/text()[1] | //button[@data-llv-light][.//span[{$has('llv-light__label')} and .='$label']]/template/a[1] | //button[@data-llv-light][.//span[{$has('llv-light__label')} and .='$label']]/template/text()[2]");
};
$check(trim(implode(' ', $light('international-feature-film', 'Italy'))) === 'Italy won this race 11 times, from 30 nominations.', 'Italy, with the film of 1956: ' . json_encode($light('international-feature-film', 'Italy')));
$check($light('international-feature-film', 'West Germany') === array(), 'West Germany won with The Tin Drum, so it stands not below "Never won this race"');
$check(trim(implode(' ', $light('directing', 'Alfred Hitchcock'))) === 'Alfred Hitchcock had 5 nominations in this race and never won it.', json_encode($light('directing', 'Alfred Hitchcock')));

// A long note that many share stands once below them, and an unofficial name says so.
list($html, $page) = $draw('directing');
$early = $page->query("//div[{$has('llv-decade__record')}]/div[@id='ceremony-2']")->item(0);
$check(count($texts($page, ".//li//p[{$has('llv-year__note')}]", $early)) === $page->query("./ol[{$has('llv-year__others')}]/li", $early)->length && array_unique($texts($page, ".//li//p[{$has('llv-year__note')}]", $early)) === array('Not an official nominee.'), 'The names of the 2nd ceremony are not official: ' . json_encode($texts($page, ".//li//p[{$has('llv-year__note')}]", $early)));
$check(count($texts($page, "./p[{$has('is-shared')}]", $early)) === 1, 'Their long note stands there once');

/* ---- The address, the head and the ways in ---------------------------------- */

$head = function () { ob_start(); AAT_Category_Page::head(); return ob_get_clean(); };
$check(strpos($head(), '<link rel="canonical" href="https://example.test/oscars/category/directing/" />') !== false, $head());
$check(strpos($head(), 'content="Every winner and nominee of the Oscar for Best Director, 1928/29 to 2025, with scenes from the films. The latest: Paul Thomas Anderson, One Battle after Another."') !== false, $head());
$tags = array('og:title' => 'Best Director', 'og:description' => 'Words of the theme');
$check(AAT_Category_Page::share_tags($tags) === array('og:title' => 'Best Director', 'og:description' => 'Every winner and nominee of the Oscar for Best Director, 1928/29 to 2025, with scenes from the films. The latest: Paul Thomas Anderson, One Battle after Another.'), 'A shared link says what the page has');

$draw('production-design');
$check($GLOBALS['status'] === 200 && strpos($head(), '/oscars/category/art-direction/"') !== false, 'Another name of a race leads to it, and the page names its one address');
foreach (array('no-such-race', '', '98') as $unknown) {
    list($html, $page) = $draw($unknown);
    $check($GLOBALS['status'] === 404 && $GLOBALS['nocache'] && strpos($html, 'This race is not in the ledger') !== false && strpos($html, 'llv-year') === false && $head() === '', "\"$unknown\" is a 404 that nothing stores");
    $check($page->query("//li[{$has('llv-onward__item')}]/a[starts-with(@href, 'https://example.test/oscars/category/')]//img")->length > 9 && strpos($html, 'llv-later') === false && strpos($html, 'Open as a table') === false, "\"$unknown\" shows a scene from each of the other races");
    $check($page->query("//a[{$has('llv-button')} and not(span)]")->length === 0, 'The words of a gold button stand in a span: the theme makes the text of a link gold');
}
$check(AAT_Category_Page::share_tags($tags) === $tags, 'Another page keeps its own words');

list($html, $page) = $draw('directing');
$check(strpos($html, '<table') === false && $page->query('//a[contains(@href, "view=table#category-table") and .="Open as a table"]')->length === 1, 'The page has a link to its sortable table');
$check(strpos($draw('directing', array('view' => 'table'))[0], '<table data-category="DIRECTING">') !== false, '?view=table adds the sortable table');
$closed = $page->query("//div[{$has('llv-decade__record')} and @hidden]")->length;
$check($closed > 8 && $page->query("//div[{$has('llv-decade__record')} and @hidden]")->length === $page->query('//button[@aria-expanded="false"]')->length, 'The records wait, and their buttons say so');
$check($draw('directing', array('history' => 'full'))[1]->query("//div[{$has('llv-decade__record')} and @hidden]")->length === 0, '?history=full opens them all');

// The only year of a race stands on the stage: no row, no player, no wall.
list($html, $page) = $draw('casting');
$check($page->query("//*[@data-llv-player or @data-llv-reel or {$has('llv-decade')}]")->length === 0 && $page->query("//div[@data-llv-scene]/div[{$has('llv-year')}]//ol[{$has('llv-year__others')}]/li")->length > 3, 'A race of one year shows it, and offers no way to another');

// The reviews of this site: the films of this race that have one.
$check(strpos($draw('directing')[0], 'llv-reviews') === false, 'Without a review there is no shelf');
$GLOBALS['wpdb']->exec("INSERT INTO wp_posts (ID, post_type, post_status) VALUES (4711, 'review', 'publish'), (4712, 'review', 'draft'), (4713, 'review', 'publish')");
$GLOBALS['wpdb']->exec("INSERT INTO wp_postmeta VALUES (4711, '_lunara_imdb_title_id', 'tt28607951'), (4712, '_lunara_imdb_title_id', 'tt30144839'), (4713, '_lunara_imdb_title_id', 'tt0000001')");
list(, $page) = $draw('directing');
$check($texts($page, "//ul[{$has('llv-shelf')}]//a/@href") === array('https://example.test/reviews/4711/') && $texts($page, "//ul[{$has('llv-shelf')}]//span[{$has('llv-shelf__mark')}]") === array('Won'), 'A published review of a film of this race stands there, and a draft does not');

/* ---- The weeks before the night, and a race without any picture ------------- */

$next = aat_test_nominations(); // The nominees of the last night once more, and nobody has won.
$GLOBALS['options']['aat_dataset_stamp'] = 'nominations';
$past = array(); // What a person did until now in the races that have nominees: nominations and wins.
foreach ($rows as $slug => $nights) {
    foreach (array_merge(...array_values($nights)) as $row) {
        if ($row['official'] && !in_array($row['class'], array('Special', 'SciTech'), true)) {
            foreach (array_unique($row['people']) as $person) {
                $past[$person] = array(($past[$person][0] ?? 0) + 1, ($past[$person][1] ?? 0) + (int) $row['winner']);
            }
        }
    }
}
/** The row of the ledger that these words are about. */
$row_of = function ($text, $records) use ($flat) {
    $found = array_filter($records, function ($row) use ($text, $flat) {
        return !array_filter(array_filter(array_merge(explode('|', $row['film']), explode('|', $row['nominees'] ?: $row['name']))), function ($said) use ($text, $flat) { return strpos($flat($text), $flat($said)) === false; });
    });
    return count($found) === 1 ? key($found) : -1;
};
$races = 0;
foreach ($rows as $slug => $nights) {
    $records = $nights[$next - 1] ?? array();
    if (!$records || in_array($records[0]['class'], array('Special', 'SciTech'), true)) {
        continue;
    }
    $races++;
    list($html, $page) = $draw($slug);
    $many = count($records);
    $words = function ($year) use ($page, $texts, $has) { return $texts($page, "./div[{$has('llv-year__words')}]/*", $year); };
    $stills = json_decode($page->query('//script[@data-llv-pictures]')->item(0)->textContent, true)['stills'];
    $steps = iterator_to_array($page->query('//a[@data-llv-go]'));
    $turns = iterator_to_array($page->query("//template[@data-llv-turns]/div[{$has('llv-year')}]"));
    $front = array();
    foreach ($turns as $place => $turn) {
        $said = $words($turn);
        $front[$place] = $row_of(implode(' ', $said), $records);
        $row = $records[$front[$place]] ?? array('films' => array(), 'people' => array());
        $check($said[0] === 'Nominated. No winner yet.' && strpos($steps[$place]->getAttribute('title'), '2026: ' . $said[1]) === 0 && substr($steps[$place]->getAttribute('title'), -15) === '. No winner yet', "$slug: step $place says who stands in front: " . $steps[$place]->getAttribute('title'));
        $check((int) $steps[$place]->getAttribute('data-llv-go') === $place && $steps[$place]->getAttribute('href') === "#ceremony-$next", "$slug: step $place has its place, and without the script it leads to the record");
        $key = $turn->getAttribute('data-llv-still');
        $still = explode('-', $key)[0];
        $check($still === '' || in_array($still, $row['films'], true), "$slug: behind {$said[1]} stands a scene of their film, not of $still");
        $scenes = $still === '' ? array() : $scenes_of($still, $slug, array(array('winner' => 1) + $row));
        $check($still === '' || strpos((string) $stills[$key], (string) reset($scenes) . ' ') === 0, "$slug: behind {$said[1]} stands the scene that was chosen for them, not " . json_encode($stills[$key] ?? null));
        $poster = $turn->getAttribute('data-llv-poster');
        $check($still !== '' || $poster !== '' && (in_array($poster, $row['films'], true) || in_array($poster, $row['people'], true)), "$slug: without a scene the poster of their film stands behind {$said[1]}, not of $poster");
        $others = array_map(function ($text) use ($row_of, $records) { return $row_of($text, $records); }, $texts($page, "./ol[{$has('llv-year__others')}]/li", $turn));
        sort($others);
        $check($others === array_values(array_diff(array_keys($records), array($front[$place]))), "$slug: all others stand beside {$said[1]}");
        $check($page->query("./ol[{$has('llv-year__front')}]/li", $turn)->length === 0 || $page->query('.//img', $steps[$place])->length === 1, "$slug: {$said[1]} has a picture in the row too");
        if (count($row['people']) === 1 && strpos($row['people'][0], 'nm') === 0 && $slug !== 'best-picture') {
            list($nominations, $wins) = $past[$row['people'][0]];
            $counts = array(preg_match('/(\d+) earlier nomination/', implode(' ', $said), $found) ? (int) $found[1] : $wins, preg_match('/(\d+) earlier win/', implode(' ', $said), $found) ? (int) $found[1] : 0);
            $check($counts === array($nominations, $wins), "$slug: the ledger has $nominations nominations and $wins wins, and the page says: " . implode(' ', $said));
        }
    }
    sort($front);
    $check($front === array_keys($records), "$slug: each nominee stands in front once: " . json_encode($front));
    $check($page->query("//*[{$has('is-won')} and not(ancestor::div[{$has('llv-decade__record')}])]")->length === 0, "$slug: nobody has won");

    // The page opens with the first of them, and its scene is in the page.
    $stands = $page->query("//div[@data-llv-scene]/div[{$has('llv-year')}]")->item(0);
    $still = $turns[0]->getAttribute('data-llv-still');
    $check($words($stands) === $words($turns[0]) && $stands->getAttribute('data-llv-still') === $still && $still !== '', "$slug: the first nominee stands on the stage");
    $check($page->query("//img[{$has('llv-stage__still')}]")->length === 1, "$slug: the page opens with a scene");

    // The record has the night once. Behind it every year keeps its place: in the row, on the wall and in the lights.
    $record = iterator_to_array($page->query("//div[{$has('llv-decade__record')}]/div[{$has('llv-year')}]"));
    $check($words($record[0]) === array('No winner yet') && $page->query("./ol[{$has('llv-year__others')}]/li", $record[0])->length === $many, "$slug: the record has all nominees of the night");
    $check(count($steps) === $many + count($record) - 1, "$slug: a step for each nominee and for each year before");
    foreach (array_slice($record, 1) as $index => $year) {
        $check((int) $year->getAttribute('data-llv-year') === $many + $index && $steps[$many + $index]->getAttribute('href') === '#' . $year->getAttribute('id'), "$slug: year $index before the night keeps its place");
    }
    $check(array_map('intval', $texts($page, "//ol[{$has('llv-decade__scenes')}]//@data-llv-scene")) === range($many, count($steps) - 1), "$slug: the wall shows the winners only");
    $check(!array_filter($texts($page, '//@data-llv-light'), function ($on) use ($many) { return array_filter(explode(' ', $on), function ($place) use ($many) { return $place !== '' && (int) $place < $many; }); }), "$slug: a light shows winners only");
    foreach ($page->query('//button[@data-llv-light]/template//a[@data-llv-scene]') as $card) {
        $place = (int) $card->getAttribute('data-llv-scene');
        $name = $texts($page, ".//span[{$has('llv-scene__name')}]", $card)[0];
        $check($place >= $many || strpos(implode(' ', $words($turns[$place])), $name) !== false, "$slug: the scene \"$name\" leads to the nominee");
    }
}
$check($races > 20, "$races races stand before a night");
$turn = function ($slug, $place) use ($draw, $texts, $has) { return $texts($draw($slug)[1], "//template[@data-llv-turns]/div[$place]/div[{$has('llv-year__words')}]/*"); };
foreach (array(
    array('music-original-song', 5, array('Nominated. No winner yet.', "\u{201C}Dear Me\u{201D}", 'Diane Warren, for Diane Warren: Relentless', '17 earlier nominations, none of them won.')),
    array('directing', 1, array('Nominated. No winner yet.', "Chlo\u{E9} Zhao", 'Hamnet', '2 earlier wins from 6 earlier nominations.')),
    array('sound-mixing', 1, array('Nominated. No winner yet.', 'F1', 'Gareth John, Al Nelson, Gwendolyn Yates Whittle, Gary A. Rizzo and Juan Peralta', '4 nominations this year.')),
    array('documentary-feature', 1, array('Nominated. No winner yet.', 'Come See Me in the Good Light', 'Ryan White, Jessica Hargrave, Tig Notaro and Stef Willen')),
) as list($slug, $place, $expected)) {
    $check($turn($slug, $place) === $expected, "$slug, nominee $place: " . json_encode($turn($slug, $place), JSON_UNESCAPED_UNICODE));
}
list($html, $page) = $draw('directing');
$check($texts($page, "//p[{$has('llv-dek')}]") === array('97 winners, 1928/29 to 2025.'), 'The winners end with the last night: ' . json_encode($texts($page, "//p[{$has('llv-dek')}]")));
$check(strpos($head(), '1928/29 to 2026, with scenes from the films. The latest: Paul Thomas Anderson') !== false, $head());
foreach (array('casting' => 'The first winner', 'short-subject-color' => 'Both winners', 'directing' => 'All 97 winners') as $slug => $title) {
    $check($texts($draw($slug)[1], "//h2[@id='llv-scenes-title']") === array($title), "$slug: the wall says how many won: " . json_encode($texts($draw($slug)[1], "//h2[@id='llv-scenes-title']")));
}

// A new Oscar before its first night: its nominees stand on the stage, and nothing says that somebody won it.
aat_test_new_race('casting');
$GLOBALS['options']['aat_dataset_stamp'] = 'new race';
list(, $page) = $draw('casting');
$check($texts($page, "//p[{$has('llv-dek')}]") === array('A new Oscar. Its first nominees are from the films of 2026.') && strpos($head(), 'content="Every nominee of the first Oscar for Casting, 2026, with scenes from the films."') !== false, json_encode($texts($page, "//p[{$has('llv-dek')}]")) . $head());
$check($page->query('//a[@data-llv-go]')->length === count($rows['casting'][$next - 1]) && $page->query('//*[@data-ledger-scenes or @data-llv-all]')->length === 0, 'It has a step for each nominee, and no way to a record that is not there');

// Most of the short films have a poster and no scene: then the wall shows whole posters, also in place of the few scenes.
$shorts = array_values(array_unique(array_merge(...array_column(array_merge(...array_values($rows['short-subject-two-reel'])), 'films'))));
foreach ($shorts as $index => $film) {
    Academy_Awards_Table::$posters[$film] = 90000 + $index;
    $GLOBALS['options'][AAT_Film_Stills::STILLS][$film] = $index % 3 ? '' : "/$film.jpg 3840 2160";
    AAT_Ledger_Media::forget($film);
}
$GLOBALS['options']['aat_dataset_stamp'] = 'posters';
list(, $page) = $draw('short-subject-two-reel');
$tiles = $page->query("//section[{$has('is-tall')}]//ol[{$has('llv-decade__scenes')}]/li");
$check($tiles->length > 15 && $page->query("//ol[{$has('llv-decade__scenes')}]/li[{$has('is-upright')}]")->length === $tiles->length && $page->query("//ol[{$has('llv-decade__scenes')}]//img[contains(@src, 'image.tmdb.org')]")->length === 0, 'Every short film stands there with its whole poster');
$check($page->query("//div[@data-llv-year and @data-llv-still]")->length > 3, 'A year with a scene keeps it for the stage');
list(, $page) = $draw('directing');
$check($page->query("//section[{$has('is-tall')}]")->length === 0, 'Other races keep the wall of scenes');

Academy_Awards_Table::$posters = Academy_Awards_Table::$portraits = array();
$GLOBALS['options'][AAT_Film_Stills::STILLS] = array();
$GLOBALS['options']['aat_dataset_stamp'] = 'no pictures';
array_map(array('AAT_Ledger_Media', 'forget'), array_keys($known));
$dark = array_keys(array_filter($rows, function ($nights, $slug) use ($scenes_of) { // The races of films without a frame.
    foreach ($nights as $records) {
        foreach ($records as $row) {
            if (!$row['films'] || in_array($row['class'], array('Special', 'SciTech'), true) || $scenes_of($row['films'][0], $slug, $records)) {
                return false;
            }
        }
    }
    return true;
}, ARRAY_FILTER_USE_BOTH));
$check(count($dark) > 0, 'A race without any picture is there for this test');
list($html, $page) = $draw($dark[0]);
$check($page->query('//img')->length === count($texts($page, "//img[{$has('llv-onward__img')}]")) && $page->query('//div[@data-llv-scene] | //*[@data-llv-reel]')->length === 0, 'Without a picture there is no stage and no frame: ' . json_encode($texts($page, '//img/@src')));
$check($page->query("//div[{$has('llv-decade__record')} and @hidden]")->length === 0 && $page->query("//div[{$has('llv-decade__record')}]/div[{$has('llv-year')}]")->length === count($rows[$dark[0]]), 'Then the record stands open');

echo "Category pages passed: $checks checks. " . json_encode($totals) . "\n";
