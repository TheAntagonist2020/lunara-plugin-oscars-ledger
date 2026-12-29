<?php
/**
 * The Explorer as the server draws it over the bundled dataset: the wall, the records, the
 * comparison and the list. The numbers on the page are compared with the rows of the ledger.
 *
 * Run: php tests/explorer-page-runtime.php
 */
require __DIR__ . '/fixtures/ledger-info-pages.php';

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
$has = function ($class) { return 'contains(concat(" ", normalize-space(@class), " "), " ' . $class . ' ")'; };
$texts = function ($xpath, $query, $context = null) {
    return array_map(function ($node) { return trim(preg_replace('/\s+/u', ' ', $node->textContent)); }, iterator_to_array($xpath->query($query, $context)));
};
$number = function ($sql) { return (int) $GLOBALS['wpdb']->get_var($sql); };
$style = function ($node, $name) { return preg_match('/--' . $name . ':(\d+)/', $node->getAttribute('style'), $m) ? (int) $m[1] : 0; };
$rows = AAT_Explorer_Wall::ROWS;

/* ---- The places of the wall ----------------------------------------------- */

/** What is wrong with places of array(column, row, wide, high), and how many columns they take. */
$fit = function ($pieces) use ($rows) {
    $taken = array();
    $columns = 0;
    foreach ($pieces as $index => list($column, $row, $wide, $high)) {
        for ($x = $column; $x < $column + $wide; $x++) {
            for ($y = $row; $y < $row + $high; $y++) {
                if ($y > $rows || isset($taken["$x,$y"])) {
                    return array("picture $index meets another one or leaves the wall at column $x, row $y", 0);
                }
                $taken["$x,$y"] = true;
            }
        }
        $columns = max($columns, $column + $wide - 1);
    }
    return array(count($taken) === $columns * $rows ? '' : 'a place stays open', $columns);
};
for ($chosen = 0; $chosen <= 4; $chosen++) {
    for ($count = max(1, $chosen); $count <= 104; $count++) {
        $sizes = AAT_Explorer_Wall::sizes($count, $chosen);
        $check(count($sizes) === $count, "$count pictures with $chosen chosen: each one has a size");
        $others = $sorted = array_slice($sizes, $chosen);
        rsort($sorted);
        $check($others === $sorted, "$count pictures with $chosen chosen: a picture is never smaller than the next one");
        if ($count - $chosen >= AAT_Explorer_Wall::LONG) {
            $sizes = array_slice($sizes, 0, $count - array_sum(array_map(function ($size) { return $size * $size; }, $sizes)) % $rows);
        }
        $beside = $sizes; // The same wall with a scene after the chosen pictures.
        array_splice($beside, $chosen, 0, array(AAT_Explorer_Wall::SCENE));
        foreach (array('' => $sizes, ' and a scene' => $beside) as $with => $hung) {
            list($wrong) = $fit(array_map(function ($place) use ($rows) { return array($place[0], $place[1], $place[2], min($place[2], $rows)); }, AAT_Explorer_Wall::places($hung)));
            $check($wrong === '', "$count pictures with $chosen chosen$with: $wrong");
        }
    }
}

/* ---- The wall at different addresses --------------------------------------- */

// These have a picture in any case, because the checks below name them.
Academy_Awards_Table::$posters += array('tt0120338' => 900001, 'tt0052618' => 900002, 'tt0167260' => 900003);
Academy_Awards_Table::$portraits += array('nm0000031' => 900004, 'nm0000658' => 900005, 'nm0000370' => 900006);
$ids = array();
foreach (array('', 'decade=1970', 'ceremony=70', 'ceremony=1', 'winner=1', 'by=person', 'class=Acting', 'class=SciTech', 'category=actress-in-a-leading-role&decade=1990', 'category=writing-title-writing', 'entity=tt0120338', 'entity=nm0000658', 'entity=nm0000031%2Cnm0000658&compare=1', 'entity=nm0000370%2Ctt0120338%2Ctt0052618', 'preset=unwon&by=person&sort=nominations', 'preset=big-five&by=film') as $query) {
    $page = aat_test_explorer($query);
    $wall = aat_test_dom($page['regions']['wall']);
    $pieces = $places = array();
    foreach ($wall->query('//ol/li') as $piece) {
        $scene = $piece->getAttribute('class') === 'is-scene';
        $places[] = array($style($piece, 'c'), $style($piece, 'r'), $style($piece, 'k'), $scene ? $rows : $style($piece, 'k'));
        $link = $wall->query('a', $piece)->item(0);
        $image = $wall->query('a/img', $piece)->item(0);
        $id = $piece->getAttribute('data-id');
        $check($image && $image->getAttribute('src') !== '' && $image->getAttribute('alt') !== '', "$query: $id has a picture and its name");
        $check($link->getAttribute('href') === Academy_Awards_Table::get_instance()->build_entity_url_from_id($id), "$query: $id leads to its own page");
        $check($scene || strpos($image->getAttribute('src'), 'https://example.test/media/') === 0, "$query: $id shows its own picture");
        $pieces[] = array('id' => $id, 'scene' => $scene, 'size' => $style($piece, 'k'), 'src' => $image->getAttribute('src'), 'say' => $link->getAttribute('data-say'));
    }
    list($wrong, $columns) = $fit($places);
    $check($pieces && $wrong === '', "$query: $wrong");
    $scenes = array_filter(array_column($pieces, 'scene'));
    $chosen = preg_match('/entity=([^&]+)/', $query, $entities) ? count(explode('%2C', $entities[1])) : 0;
    $check(!$chosen || $scenes, "$query: what the reader chose has a scene");
    $ends = array_slice(array_keys($pieces), count($pieces) - count($scenes)); // At the end a scene reaches the edge of the screen. A wall that is full has the first one beside the chosen pictures.
    $check(array_keys($scenes) === ($chosen && $columns >= AAT_Explorer_Wall::FULL ? array_merge(array($chosen), array_slice($ends, 1)) : $ends), "$query: the places of the scenes are " . json_encode(array_keys($scenes)));
    $check($columns >= AAT_Explorer_Wall::SCREEN || !$scenes || count($scenes) === 1, "$query: $columns columns with " . count($scenes) . ' scenes');
    $check(count(array_unique(array_column($pieces, 'src'))) === count($pieces), "$query: no picture hangs there twice");
    $ids[$query] = $pieces;
    $check(count($texts($wall, '//*[@data-wall-title]')) === 1 && $texts($wall, '//*[@data-wall-line]')[0] !== '', "$query: the wall says what it shows");
}
$wins = array_column($wpdb->get_results('SELECT entity_id, wins FROM wp_aat_entity_stats'), 'wins', 'entity_id');
foreach (array('', 'by=person') as $query) {
    $last = PHP_INT_MAX;
    foreach (array_filter($ids[$query], function ($piece) { return !$piece['scene']; }) as $piece) {
        $check((int) $wins[$piece['id']] <= $last, "$query: the one with more Oscars hangs first");
        $last = (int) $wins[$piece['id']];
    }
}
$check($ids['entity=tt0120338'][0]['id'] === 'tt0120338' && $ids['entity=nm0000658'][0]['id'] === 'nm0000658', 'The one that the reader chose hangs first');
$check(array_column(array_slice($ids['entity=nm0000031%2Cnm0000658&compare=1'], 0, 2), 'id') === array('nm0000031', 'nm0000658'), 'Two people hang side by side');

// A film of which nobody knows a frame gets no scene. Other films of the same Oscar night stand after its people, so the wall has no empty side.
$frames = require AAT_PLUGIN_DIR . 'data/film-frames.php';
$stills = preg_grep('/^$| photo$/', require AAT_PLUGIN_DIR . 'data/film-stills.php', PREG_GREP_INVERT); // Most films have their frame there.
$frames = array_diff_key($frames, $stills) + array_diff_key($stills, $frames); // Which one a film with a row in both lists shows: film-stills-runtime.php (AAT_Film_Stills::boldest()).
$bare = array_search('', $frames, true);
$night = $number("SELECT last_ceremony FROM wp_aat_entity_stats WHERE entity_id = '$bare'");
Academy_Awards_Table::$posters += array($bare => 900007);
$wall = aat_test_dom(aat_test_explorer("entity=$bare")['regions']['wall']);
$hangs = $places = array();
foreach ($wall->query('//ol/li') as $piece) {
    $hangs[] = $piece->getAttribute('data-id');
    $places[] = array($style($piece, 'c'), $style($piece, 'r'), $style($piece, 'k'), $style($piece, 'k'));
}
list($wrong, $columns) = $fit($places);
$people = array_filter($hangs, function ($id) { return strpos($id, 'tt') !== 0; });
$check($wall->query("//ol/li[{$has('is-scene')}]")->length === 0 && $wrong === '' && $columns >= AAT_Explorer_Wall::SCREEN, "$bare without a scene: $columns columns. $wrong");
$check($hangs[0] === $bare && array_keys($people) === range(1, count($people)) && count($hangs) > count($people) + 1, "$bare: the film hangs first, then its people, then other films");
foreach (array_slice($hangs, count($people) + 1) as $id) {
    $check($number("SELECT COUNT(*) FROM wp_aat_award_facts WHERE official = 1 AND ceremony = $night AND film_entity_id = '$id'") > 0, "$bare: $id has a nomination of the same night");
}
$check(strpos($texts($wall, '//*[@data-wall-line]')[0], Academy_Awards_Table::get_instance()->ordinal($night)) !== false, "$bare: the line names the night of these films");
$wall = aat_test_dom(aat_test_explorer('category=irving-g-thalberg-memorial-award&decade=1950')['regions']['wall']);
$others = array_filter(array_map(function ($piece) { return $piece->getAttribute('data-id'); }, iterator_to_array($wall->query('//ol/li'))), function ($id) { return strpos($id, 'tt') === 0; });
$check($others && $number('SELECT COUNT(DISTINCT f.film_entity_id) FROM wp_aat_award_facts f JOIN wp_aat_ceremonies c ON c.ceremony = f.ceremony WHERE c.sort_year BETWEEN 1950 AND 1959 AND f.film_entity_id IN ("' . implode('","', $others) . '")') === count($others), 'An award without films: the wall takes them from a night of the same decade');
// A phone shows a third of a scene at first. The main thing of this one is not in the middle, and the wall says where it is.
$points = require dirname(__DIR__) . '/data/scene-points.php';
$framed = array_key_first(array_filter($frames, function ($row) use ($points) { return isset($points[substr($row, 1, 8)]); }));
$wall = aat_test_dom(aat_test_explorer("entity=$framed")['regions']['wall']);
$scene = $wall->query("//ol/li[{$has('is-scene')}]//img")->item(0);
$check(strpos($scene->getAttribute('src'), strtok($frames[$framed], ' ')) !== false, "$framed: the scene is the frame of the list");
$check($style($scene, 'main') === $points[substr($frames[$framed], 1, 8)], "$framed: the wall knows the main thing of the scene");
$check(min($points) > 0 && max($points) < 100 && array_filter(array_keys($points), function ($name) { return strlen($name) !== 8; }) === array(), 'Each point has the first 8 letters of a picture and a place inside it');

// A scene that hangs alone is wider than its picture and loses a quarter of its height. The wall says which part of this one stays.
$heights = require dirname(__DIR__) . '/data/scene-heights.php';
$part = function ($film) use ($has) {
    preg_match('/object-position:\d+% (\d+)%/', aat_test_dom(aat_test_explorer("entity=$film")['regions']['wall'])->query("//ol/li[{$has('is-scene')}]//img")->item(0)->getAttribute('style'), $found);
    return (int) $found[1];
};
$low = array_key_first(array_filter($frames, function ($row) use ($heights) { return ($heights[substr($row, 1, 8)] ?? 0) > 60; }));
$plain = array_key_first(array_filter($frames, function ($row) use ($heights) { return $row !== '' && !isset($heights[substr($row, 1, 8)]); }));
$check($part($low) === $heights[substr($frames[$low], 1, 8)] && $part($plain) === 30, "$low hangs at its own height, $plain at the usual one");
$check(min($heights) >= 0 && max($heights) <= 100 && array_filter(array_keys($heights), function ($name) { return strlen((string) $name) !== 8; }) === array(), 'Each height has the first 8 letters of a picture and lies between its edges');

// The words and numbers of the wall.
$wall = aat_test_dom(aat_test_explorer('')['regions']['wall']);
$check($texts($wall, '//*[@data-wall-title]') === array('All 98 years'), json_encode($texts($wall, '//*[@data-wall-title]')));
$counts = array();
foreach ($wall->query('//*[@data-wall-kind]//*[@data-wall-count]') as $count) {
    $counts[] = (int) $count->getAttribute('data-wall-count');
}
$check($counts === array($number("SELECT COUNT(*) FROM wp_aat_entity_stats WHERE entity_type = 'title'"), $number("SELECT COUNT(*) FROM wp_aat_entity_stats WHERE entity_type = 'name'")), 'The films and people of the ledger: ' . json_encode($counts));
$wall = aat_test_dom(aat_test_explorer('ceremony=70')['regions']['wall']);
$check($texts($wall, '//*[@data-wall-title]') === array('70th Academy Awards') && strpos($texts($wall, '//*[@data-wall-line]')[0], 'Titanic has the most Oscars: 11.') === 0, json_encode($texts($wall, '//*[@data-wall-line]')));
$years = $texts($wall, "//*[@data-wall-when]/a[{$has('is-year')}]");
$check($years === array('1990', '1991', '1992', '1993', '1994', '1995', '1996', '1997', '1998', '1999') && $texts($wall, '//*[@data-wall-when]/a[@aria-current]') === array('1997'), 'The years of that decade stand open: ' . json_encode($years));
$check($number('SELECT COUNT(*) FROM wp_aat_ceremonies') === 98 && count($texts($wall, "//*[@data-wall-when]/a[{$has('is-decade')}]")) === 12, 'All decades stand in the row, and the way back to all years');

/* ---- The records ----------------------------------------------------------- */

foreach (AAT_Explorer::presets() as $slug => $preset) {
    $url = AAT_Explorer::preset_url($slug);
    aat_test_explorer($url);
    $check(AAT_Explorer::state()['preset'] === $slug && AAT_Explorer::url(AAT_Explorer::state()) === $url, "$slug: its address gives the same view again, not " . AAT_Explorer::url(AAT_Explorer::state()));
}
$page = aat_test_explorer(AAT_Explorer::preset_url('unwon'));
$check($page['cacheable'] === true, 'A page of a record can be kept');
$doors = aat_test_dom(AAT_Explorer_Wall::doors('unwon'));
$check($doors->query('//a[@data-lle-preset]')->length === count(AAT_Explorer::presets()) && $doors->query('//a[@aria-current="true"]')->item(0)->getAttribute('data-lle-preset') === 'unwon', 'Each record has a door, and the open one is marked');
$check($doors->query('//a[@data-lle-preset]//img')->length === count(AAT_Explorer::presets()), 'Each door has a picture');
$list = aat_test_dom($page['regions']['results']);
$first = $number("SELECT MAX(nominations) FROM wp_aat_entity_stats WHERE entity_type = 'name' AND wins = 0");
$check(strpos($texts($doors, '//a[@data-lle-preset="unwon"]')[0], ", $first nominations") !== false && $texts($list, "(//li[{$has('lle-group')}])[1]//strong") === array("$first nominations"), "Nobody has more than $first nominations without an Oscar");
$check($list->query("//li[{$has('lle-group')}]")->length === AAT_Explorer::PER_PAGE && !array_diff($texts($list, "//li[{$has('lle-group')}]//span[{$has('lle-group__counts')}]/span"), array('0 Oscars')), 'Nobody in this list has an Oscar');
$check($list->query('//a[@data-lle-compare-start]')->length === AAT_Explorer::PER_PAGE, 'A comparison starts at each person');
$chips = aat_test_dom($page['regions']['chips']);
$check(strpos($texts($chips, "//*[{$has('lle-chip')}]")[0], 'Most Nominated Without a Win') !== false && strpos($chips->query("//*[{$has('lle-chip')}]/a")->item(0)->getAttribute('href'), 'preset') === false, 'The reader can leave the record');
$sorted = aat_test_explorer('preset=unwon&by=person&sort=wins');
$check(aat_test_dom($sorted['regions']['filters'])->query('//select[@name="sort"]/option[@selected]')->item(0)->getAttribute('value') === 'wins' && strpos($sorted['url'], 'sort=wins') !== false, 'The order that the reader chose stays');

/* ---- Two to four side by side ----------------------------------------------- */

/** The official nominations of a person or a film, the oldest first, that have a picture: the film for a person, a nominee for a film. */
$official = function ($id) use ($wpdb) {
    $rows = $wpdb->get_results($wpdb->prepare('SELECT source_award_id AS award, winner, film_entity_id AS film FROM wp_aat_award_facts WHERE official = 1 AND ' . (strpos($id, 'tt') === 0 ? 'film_entity_id = %s' : 'source_award_id IN (SELECT source_award_id FROM wp_aat_award_nominees WHERE entity_id = %s)') . ' ORDER BY ceremony, source_award_id', $id));
    return array_map(function ($row) { return (int) $row['winner'] === 1; }, array_values(array_filter($rows, function ($row) use ($id, $wpdb) {
        return (bool) array_filter(array_map(array('AAT_Ledger_Media', 'for_id'), strpos($id, 'tt') === 0 ? $wpdb->get_col('SELECT entity_id FROM wp_aat_award_nominees WHERE source_award_id = ' . (int) $row['award']) : array($row['film'])));
    })));
};
foreach (array(array('nm0000031', 'nm0000658'), array('nm0000370', 'tt0052618', 'tt0120338'), array('nm0000370', 'nm0000658', 'tt0120338', 'tt0167260')) as $group) {
    $page = aat_test_explorer('entity=' . implode('%2C', $group) . '&compare=1');
    $duel = aat_test_dom($page['regions']['debrief']);
    $strips = $duel->query("//ul[{$has('lle-duel__strip')}]");
    $check($page['cacheable'] === true && $strips->length === count($group), count($group) . ' side by side, each with a row of pictures');
    foreach ($group as $index => $id) {
        $marks = array_map(function ($mark) { return strpos($mark->getAttribute('class'), 'is-won') !== false; }, iterator_to_array($duel->query('li', $strips->item($index))));
        $check($marks === $official($id), "$id: a small picture for each nomination, a tall one for each Oscar");
    }
    $check($duel->query('//*[@data-lle-compare-add]')->length === (count($group) < 4 ? 1 : 0), 'One more has a place while there are fewer than 4');
}
$check(aat_test_dom(aat_test_explorer('entity=nm0001053%2Cnm0001054&compare=1')['regions']['debrief'])->query('//nav//a | //a[@data-lle-nav]')->length > 0, 'The Coens have nominations together, so the reader can ask for those only');

/* ---- When something is missing ---------------------------------------------- */

$page = aat_test_explorer('entity=nm0000658%2Cnm99999999&compare=1');
$check($page['cacheable'] === false && $page['regions']['debrief'] === '', 'A name that the ledger does not know gives no half comparison, and the page is not kept');
$page = aat_test_explorer('entity=nm99999999');
$check($page['cacheable'] === false && $page['regions']['debrief'] === '', 'The same for one name alone');
$status = '/' . AAT_Read_API::NS . '/status';
$route = array_values(array_filter(array_keys($GLOBALS['rest']), function ($path) use ($status) { return strpos('/' . ltrim($path, '/'), $status) === 0; }))[0];
$kept = $GLOBALS['rest'][$route];
unset($GLOBALS['rest'][$route]);
$page = aat_test_explorer('');
$check($page['cacheable'] === false && strpos($page['regions']['results'], 'lle-row') !== false, 'Without the state of the ledger the page still shows the list, and it is not kept');
$GLOBALS['rest'][$route] = $kept;

/* ---- The list ---------------------------------------------------------------- */

$say = function ($page) use ($texts) { return $texts(aat_test_dom($page['regions']['status']), '//*[@id="lle-status"]')[0]; };
$check($say(aat_test_explorer('category=costume-design&decade=1990')) === '1–25 of 50 nominations · 10 wins', $say(aat_test_explorer('category=costume-design&decade=1990')));
// A film with a name on its list that was never an official nominee.
$mixed = $wpdb->get_row("SELECT film_entity_id AS id, COUNT(*) AS entries, SUM(official) AS nominations, SUM(winner) AS wins FROM wp_aat_award_facts WHERE film_entity_id <> '' GROUP BY film_entity_id HAVING SUM(official) > 1 AND SUM(official) < COUNT(*) AND COUNT(*) < 20 ORDER BY COUNT(*) DESC LIMIT 1");
$page = aat_test_explorer('entity=' . $mixed['id']);
$check(strpos($say($page), sprintf('%d entries · %d nominations', $mixed['entries'], $mixed['nominations'])) !== false, 'A mixed list names both numbers: ' . $say($page));
$list = aat_test_dom($page['regions']['results']);
$results = $texts($list, "//li[{$has('lle-row')}]//p[{$has('lle-row__result')}]");
$check(count($results) === (int) $mixed['entries'] && count(preg_grep('/Not an official nominee/', $results)) === $mixed['entries'] - $mixed['nominations'], 'Only the entry that is not official says so: ' . json_encode($results));
foreach (array('ceremony=70', 'category=best-picture', 'entity=nm0000658', 'winner=1&decade=1930') as $query) {
    $page = aat_test_explorer($query);
    $list = aat_test_dom($page['regions']['results']);
    $check($list->query("//li[{$has('lle-row')}]")->length > 0, "$query: the list has cards");
    foreach ($list->query("//li[{$has('lle-row')}]") as $row) {
        $boxes = $list->query(".//*[{$has('lle-media')}]", $row);
        $check($boxes->length === $list->query(".//*[{$has('lle-media')}]//img", $row)->length && ($boxes->length === 0) === (strpos($row->getAttribute('class'), 'is-bare') !== false), "$query: a card has a picture or no box for one");
        $check($list->query(".//p[{$has('lle-row__lead')}]//a", $row)->length > 0 || $boxes->length > 0 || trim($row->textContent) !== '', "$query: a card names somebody");
    }
    // The winner of a race stands first.
    foreach ($list->query("//ul[{$has('has-winner')}]") as $race) {
        $check(strpos($list->query('li', $race)->item(0)->getAttribute('class'), 'is-won') !== false, "$query: the winner stands first");
    }
}
$groups = aat_test_dom(aat_test_explorer('by=ceremony')['regions']['results']);
$check($groups->query("//li[{$has('lle-group')}]")->length === AAT_Explorer::PER_PAGE, 'The ceremonies as a list');
foreach ($groups->query("//li[{$has('lle-group')}]") as $group) {
    $check($groups->query(".//*[{$has('lle-media')}]//img", $group)->length === (strpos($group->getAttribute('class'), 'is-bare') !== false ? 0 : 1), 'A group has one picture, or no box for one');
}

/* ---- The whole page ------------------------------------------------------------ */

foreach (array('', 'preset=unwon&by=person&sort=nominations', 'entity=nm0000658') as $query) {
    $page = aat_test_explorer($query);
    $whole = aat_test_dom(AAT_Explorer::render_page());
    $check($texts($whole, '//h1') === array('Oscar Ledger Explorer'), "$query: one main heading");
    $all = array_map(function ($node) { return $node->value; }, iterator_to_array($whole->query('//@id')));
    $check(count($all) === count(array_unique($all)), "$query: no id stands there twice");
    foreach (array_keys(AAT_Explorer::fragment_data()['regions']) as $region) {
        $check($whole->query("//*[@data-lle-region='$region']")->length === 1, "$query: the page has a place for the part $region");
    }
    $check(strpos($texts($whole, '//footer')[0], 'compiled and fact-checked by Lunara Film') !== false, "$query: the page names who made the ledger");
}

echo "Explorer page passed: $checks checks.\n";
