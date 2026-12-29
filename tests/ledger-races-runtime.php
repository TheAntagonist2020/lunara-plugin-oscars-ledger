<?php
/**
 * The page of all races over the bundled dataset: every race has one link, every winner of a night
 * stands in the strips at its year with a picture of its own film, a winner that came after its strip
 * gets a small cut of its own, each cut leads to that year on the page of its race, and what the lights
 * say agrees with the ledger. Each state of the page is one process (tests/fixtures/ledger-races.php).
 *
 * Run: php tests/ledger-races-runtime.php
 */
require __DIR__ . '/ledger-sqlite-fixture.php';
require dirname(__DIR__) . '/includes/class-aat-ledger-live.php';
require dirname(__DIR__) . '/includes/class-aat-races-page.php';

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
    return array_map(function ($node) { return trim(preg_replace('/\s+/', ' ', $node->textContent)); }, iterator_to_array($xpath->query($query, $context)));
};

/** @return array html, head, nocache, queries, page => DOMXPath, data => what the script gets */
$draw = function ($state) use ($check) {
    $answer = json_decode((string) shell_exec(escapeshellarg(PHP_BINARY) . ' ' . escapeshellarg(__DIR__ . '/fixtures/ledger-races.php') . ' ' . escapeshellarg($state)), true);
    $check(is_array($answer), "The page draws: $state");
    $document = new DOMDocument();
    $quiet = libxml_use_internal_errors(true);
    $document->loadHTML('<?xml encoding="utf-8"?><body>' . $answer['html'] . '</body>');
    libxml_clear_errors();
    libxml_use_internal_errors($quiet);
    $answer['page'] = new DOMXPath($document);
    $data = $answer['page']->query('//script[@data-llv-data]')->item(0);
    $answer['data'] = $data ? json_decode($data->textContent, true) : array();
    return $answer;
};

/* ---- What the ledger says -------------------------------------------------- */

$wpdb = $GLOBALS['wpdb'];
$plugin = Academy_Awards_Table::get_instance();
$races = $won = $address = array();
foreach ($wpdb->get_results('SELECT category_slug AS slug, canonical_category AS canonical, award_class AS class FROM wp_aat_categories') as $race) {
    $races[$race['slug']] = $race;
    $address[$plugin->get_category_url($race['canonical'])] = $race['slug'];
}
$winners = $wpdb->get_results(
    'SELECT f.source_award_id AS award, f.ceremony, f.year_label AS year, f.category_slug AS race, f.film_entity_id AS film, e.label AS title, a.nominee_ids AS people, a.detail, a.name FROM wp_aat_award_facts f'
    . ' INNER JOIN wp_academy_awards a ON a.id = f.source_award_id LEFT JOIN wp_aat_entities e ON e.entity_id = f.film_entity_id WHERE f.winner = 1 ORDER BY f.ceremony DESC, f.source_award_id'
);
$years = array_column($winners, 'year', 'ceremony');
$of_a_night = function ($slug) use ($races) { return !in_array($races[$slug]['class'], array('Special', 'SciTech'), true); };
foreach ($winners as $winner) {
    $won[$winner['race']][(int) $winner['ceremony']][] = $winner;
}
$strips = require dirname(__DIR__) . '/data/race-strips.php';

/* ---- Every race and every winner ------------------------------------------- */

$today = $draw('');
$page = $today['page'];
$data = $today['data'];
$check($today['queries'] <= 8, 'The page asks the database few questions: ' . $today['queries']);
$check(strlen(gzencode($today['html'])) < 100000, 'The page is light: ' . strlen(gzencode($today['html'])));
$check(!$today['nocache'], 'The page can be stored');
$check(!preg_grep('~/owntt~', array_filter(array_column($data['films'], 2), 'is_string')), 'The script gets no still that no year shows');
$check($today['head'] === '<link rel="canonical" href="https://example.test/oscars/categories/" />' . "\n" . '<meta name="description" content="All 66 categories of the Academy Awards, with a scene of every winner since 1927." />' . "\n", $today['head']);
$check($page->query('//h1')->length === 1 && $page->query('//img[not(@alt)]')->length === 0 && $page->query('//a[@href="" or not(@href)]')->length === 0, 'The title, the pictures and the links are complete');

$links = array_merge($texts($page, "//a[{$has('llv-line__name')}]/@href"), $texts($page, "//a[{$has('llv-onward__link')}]/@href"));
sort($links);
$all = array_keys($address);
sort($all);
$check($links === $all, 'Every race has one link: ' . count($links) . ' of ' . count($all));

$lines = iterator_to_array($page->query("//li[{$has('llv-line')}]"));
$check(count($lines) === count($data['lines']) && count($lines) === count(AAT_Races_Page::LINES), 'Each race of today is a line, also for the script: ' . count($lines));
$check($data['years'] === array_values($years) && count($years) === 98, 'The columns are the years, the newest first');

$totals = array('cells' => 0, 'together' => 0, 'own' => 0, 'shared' => 0);
$where = array(); // award => line.cell
$film_of = array();
$titles = array_column($winners, 'title', 'film');
foreach ($data['lines'] as $line => list($parts, $cells)) {
    $slugs = array_map(function ($race) use ($address) { return $address[$race[1]]; }, $parts);
    $today_slug = $slugs[0];
    $check($page->query("./a[{$has('llv-line__name')}]/@href", $lines[$line])->item(0)->nodeValue === $parts[0][1], "Line $line: its name leads to the race of today");
    foreach ($slugs as $place => $slug) {
        $check($of_a_night($slug) || strpos($slug, 'special-') === 0 || $slug === 'unique-and-artistic-picture', "$today_slug: $slug is a race of a night, or an honor that became one");
        $check($parts[$place][0] === AAT_Read_API::category_name($races[$slug]['canonical']), "$today_slug: {$parts[$place][0]}");
    }
    // Who won in each year of this line, whatever the race was called then.
    $expected = array();
    foreach ($slugs as $slug) {
        foreach ($won[$slug] as $ceremony => $of_year) {
            foreach ($of_year as $winner) {
                $expected[$ceremony][$winner['film']][] = $winner;
            }
        }
    }
    krsort($expected);
    $shown = array();
    foreach ($cells as $index => $cell) {
        $ceremony = 98 - $cell[0];
        $film = array_search($data['films'][$cell[2]][0], $titles, true);
        $candidates = array_filter($expected[$ceremony] ?? array(), function ($film) use ($data, $cell, $titles) { return html_entity_decode((string) $titles[$film], ENT_QUOTES | ENT_HTML5) === $data['films'][$cell[2]][0]; }, ARRAY_FILTER_USE_KEY);
        $check(count($candidates) === 1, "$today_slug, ceremony $ceremony: \"{$data['films'][$cell[2]][0]}\" won there");
        $film = array_key_first($candidates);
        $film_of["$line.$index"] = $film;
        $of_this_race = array_values(array_filter($candidates[$film], function ($winner) use ($slugs, $cell) { return $winner['race'] === $slugs[$cell[1]]; }));
        $check($of_this_race !== array(), "$today_slug, ceremony $ceremony: $film won {$slugs[$cell[1]]}");
        $where[(int) $of_this_race[0]['award']] = "$line.$index";
        $shown[$ceremony][] = $film;
        $totals['cells']++;
        // A race about a person says who, a song says its name, and the country stands beside its film.
        $who = $cell[3] ?? '';
        $check(!$data['lines'][$line][0][$cell[1]][2] || $who === '' || strpos(html_entity_decode($of_this_race[0]['name'] . $of_this_race[0]['detail'], ENT_QUOTES | ENT_HTML5), trim(explode("\u{201D}", $who)[0], "\u{201C}")) !== false, "$today_slug, ceremony $ceremony: $who won");
    }
    foreach ($expected as $ceremony => $films) {
        $check(count($shown[$ceremony] ?? array()) === min(count(array_diff_key($films, array('' => true))), AAT_Races_Page::TOGETHER), "$today_slug, ceremony $ceremony: " . json_encode($shown[$ceremony] ?? array()) . ' of ' . json_encode(array_keys($films)));
        $totals['together'] += count($shown[$ceremony] ?? array()) > 1 ? 1 : 0;
    }
    $order = array_keys($shown);
    $check($order === array_values(array_unique($order)) && $order[0] === max($order) && array_reverse($order) === array_values(array_filter(range(min($order), max($order)), function ($one) use ($shown) { return isset($shown[$one]); })), "$today_slug: the newest winner stands first");

    // The strip: a file in every width, and the place of each winner on the page is its place in the file.
    list($last, $first, $version, $marks) = $strips[$today_slug];
    $film = $page->query("./span//img[{$has('llv-line__film')}]", $lines[$line])->item(0);
    $count = $last - $first + 1;
    $check(count(explode(' ', $marks)) === $count && $film && $film->getAttribute('style') === '--at:' . (98 - $last) . ";--cuts:$count", "$today_slug: the strip stands at its years");
    $cuts = AAT_Races_Page::CUTS;
    foreach ($cuts as $cut) {
        list($width, $height) = getimagesize(dirname(__DIR__) . "/assets/races/$today_slug-$cut.webp");
        $check($width === $cut * $count && $height === $cut * 3 / 2, "$today_slug: the strip of $cut pixels has $count cuts: $width x $height");
        $check(strpos($film->getAttribute('srcset'), "/assets/races/$today_slug-$cut.webp?v=$version {$width}w") !== false, "$today_slug: the page offers the strip of $cut pixels");
    }
    // A long strip has a file with its first cuts, for the first look on a phone.
    $start = $page->query("./span/picture[{$has('llv-line__start')}]/source", $lines[$line])->item(0);
    $check(($start !== null) === ($count > AAT_Races_Page::START), "$today_slug: $count cuts");
    if ($start) {
        list($width, $height) = getimagesize(dirname(__DIR__) . "/assets/races/$today_slug-start.webp");
        $check($width === AAT_Races_Page::START * end($cuts) && $height === end($cuts) * 3 / 2, "$today_slug: the first cuts are as sharp as the whole strip: $width x $height");
        $check(strpos($start->getAttribute('srcset'), "/assets/races/$today_slug-start.webp?v=$version") !== false && $start->parentNode->getAttribute('style') === '--start:' . AAT_Races_Page::START, "$today_slug: the page offers the first cuts");
    }
    $check($version === substr(hash_file('sha256', dirname(__DIR__) . "/assets/races/$today_slug-$cut.webp"), 0, 8), "$today_slug: a strip that changed has a new address");
}
$check($totals['cells'] > 2100 && $totals['together'] > 40, 'The lines hold what the ledger holds: ' . json_encode($totals));

/* ---- What stands in the strips, or over them -------------------------------- */

/** @return array "line.column.part" => address of the small cut there */
$own = function ($drawn) use ($has) {
    $cuts = array();
    foreach ($drawn['page']->query("//li[{$has('llv-line')}]") as $line => $row) {
        foreach ($drawn['page']->query("./span/img[{$has('llv-line__cut')}]", $row) as $cut) {
            $check = preg_match('/^--at:(\d+);--part:(\d);--parts:(\d)$/', $cut->getAttribute('style'), $place);
            $cuts[$line . '.' . $cut->getAttribute('data-llv-cut')] = $check && $place[1] . '.' . $place[2] === $cut->getAttribute('data-llv-cut') ? $cut->getAttribute('src') : 'at the wrong place';
        }
    }
    return $cuts;
};
$cuts = $own($today);
foreach ($data['lines'] as $line => list($parts, $cells)) {
    $slug = $address[$parts[0][1]];
    list($last, , , $marks) = $strips[$slug];
    $marks = explode(' ', $marks);
    $part = $before = -1;
    foreach ($cells as $cell) {
        $part = $cell[0] === $before ? $part + 1 : 0;
        $before = $cell[0];
        $film = $data['films'][$cell[2]];
        $scene = $cell[4] ?? '';
        $picture = $scene !== '' ? $scene : $film[2];
        $there = explode(',', $marks[$last - 98 + $cell[0]])[$part] ?? '';
        $cut = $cuts["$line.{$cell[0]}.$part"] ?? '';
        // "/name.jpg 3840" at TMDB, the addresses of a picture of the library, or the ID of a poster or a portrait.
        $kind = is_array($picture) ? 'a' : ($picture[0] === '/' ? strtok(substr($picture, 1), ' ') : '~');
        if ($cut !== '') {
            $check($cut !== 'at the wrong place' && (strlen($kind) === 1 || strpos($cut, $kind) !== false), "$slug: {$film[0]} has a small cut of its own picture $kind: $cut");
            $totals['own']++;
        } else {
            $check($there !== '' && strpos($kind, $there) === 0, "$slug: the strip shows {$film[0]} at {$data['years'][$cell[0]]}: $there, the page knows $kind");
            $totals['shared']++;
        }
    }
}
$check($totals['own'] === count($cuts) && $totals['shared'] > 2100, 'Nearly every winner stands in a strip: ' . json_encode($totals));
$check($page->query("//img[{$has('llv-line__cut')} and not(@loading='lazy')]")->length === 0, 'A small cut loads when it comes near');

// No known frame shows these actors in the film that they won for. So its poster stands there, and a scene of its own for each other race that it won.
$scenes = array_filter((array) require dirname(__DIR__) . '/data/film-scenes.php', function ($scenes) { return in_array('', $scenes, true); });
foreach ($scenes as $film => $scenes_of) {
    list($line, $index) = explode('.', array_search($film, $film_of, true));
    $cell = $data['lines'][$line][1][$index];
    $check(!isset($cell[4]) && preg_match('/^(tt|nm)\d+$/', $data['films'][$cell[2]][2]) === 1, "{$titles[$film]}: its line shows " . json_encode($data['films'][$cell[2]][2]));
    $without = array_diff(array_column(array_filter($winners, function ($winner) use ($film) { return $winner['film'] === $film; }), 'race'), array_keys($scenes_of));
    $check(!$without, "{$titles[$film]} needs a scene for " . implode(', ', $without));
}
$check(count($scenes) > 0, 'There are such films');

// Another still since the strips were cut: a small cut of it lies over that place, in every line of that film.
$changed = $own($draw('changed'));
$new = preg_grep('~/newtt\d+\.jpg$~', $changed);
$check(count($new) > 2 && count(array_unique($new)) === 2 && array_diff_key($changed, $new) === array_diff_key($cuts, $new), 'Only the 2 changed films get cuts of their own: ' . json_encode($new));

// A night to come changes nothing here. When it is over, every strip moves by one year, and its winners get a cut of their own.
$next = $draw('next');
$check($next['html'] === $today['html'], 'Nominees without a winner change nothing');
$over = $draw('won');
$check(strpos($texts($page, "//img[{$has('llv-lens__img')}]/@style")[0] ?? '', 'url(data:image/png;base64,') !== false, 'The first scene has its colors behind it, until its file is there');
$check($over['data']['years'] === array_merge(array('2026'), $data['years']) && $over['page']->query('//section[contains(@style, "--columns:99;")]')->length === 1, 'After the night the page has one year more');
$places = $texts($over['page'], "//img[{$has('llv-line__film')}]/@style");
foreach ($texts($page, "//img[{$has('llv-line__film')}]/@style") as $line => $style) {
    $check(preg_match('/^--at:(\d+);--cuts:(\d+)$/', $style, $now) === 1 && $places[$line] === '--at:' . ($now[1] + 1) . ";--cuts:{$now[2]}", "Line $line moves by one year: $style, then {$places[$line]}");
}
$latest = array_filter($own($over), function ($place) { return explode('.', $place)[1] === '0'; }, ARRAY_FILTER_USE_KEY);
$of_today = array_keys(array_filter($data['lines'], function ($line) { return $line[1][0][0] === 0; })); // The Academy ended Sound Editing in 2020.
$check(count($of_today) === count($lines) - 1 && array_values(array_unique(array_map(function ($place) { return (int) explode('.', $place)[0]; }, array_keys($latest)))) === $of_today, 'Every race shows its newest winner: ' . count($latest));
$check(strpos($over['page']->query('//a[@data-llv-go]/@href')->item(0)->nodeValue, '/category/best-picture/#2026') !== false, 'The first scene is the newest one');

// A new race has no strip before its first night. It stands below the strips, with a scene of a nominee.
$new = $draw('new');
$card = $new['page']->query("//section[{$has('llv-onward')}][1]/ul/li");
$words = $texts($new['page'], "//section[{$has('llv-onward')}][1]//span");
$nominees = array_map(function ($film) { return "Scene from $film, 2026"; }, array_column($wpdb->get_results("SELECT e.label FROM wp_aat_award_facts f INNER JOIN wp_aat_entities e ON e.entity_id = f.film_entity_id WHERE f.category_slug = 'casting'"), 'label'));
$check(count($new['data']['lines']) === count($lines) - 1 && $texts($new['page'], "//section[{$has('llv-onward')}]/h2")[0] === 'New this year' && $card->length === 1, 'Casting stands below the strips: ' . count($new['data']['lines']));
$check(array_slice($words, 0, 2) === array('Casting', 'No winner yet') && in_array($words[2], $nominees, true) && $new['page']->query('.//a[contains(@href, "/category/casting/")]//img', $card->item(0))->length === 1, 'It says that nobody has won: ' . json_encode($words));

/* ---- The way to each year ---------------------------------------------------- */

foreach ($wpdb->get_results("SELECT entity_id FROM wp_aat_entities WHERE entity_type = 'title'") as $index => $film) {
    Academy_Awards_Table::$posters[$film['entity_id']] = $index + 1;
}
$of_a_line = array();
foreach ($data['lines'] as list($parts)) {
    foreach ($parts as $race) {
        $of_a_line[$address[$race[1]]] = true;
    }
}
$ends = 0;
foreach (array_intersect_key($won, $of_a_line) as $slug => $nights) {
    $GLOBALS['query_vars'] = array('aat_hub' => 'category', 'aat_hub_id' => $slug);
    preg_match_all('/data-llv-hash="([^"]+)"/', AAT_Category_Page::render(), $hashes);
    foreach (count($nights) > 1 ? array_keys($nights) : array() as $ceremony) { // The page of a race with 1 year shows it at once.
        $check(in_array(substr($years[$ceremony], 0, 4), $hashes[1], true), "$slug: the page of the race knows the address #" . substr($years[$ceremony], 0, 4));
        $ends++;
    }
}
$check($ends > 1900, "The lens leads to $ends years");
$lens = $page->query('//a[@data-llv-go]')->item(0);
$check($lens->getAttribute('href') === 'https://example.test/oscars/category/best-picture/#2025' && $texts($page, './/*[@data-llv-year or @data-llv-name or @data-llv-race or @data-llv-mark]', $lens) === array('2025', 'One Battle after Another', 'Best Picture', '6 Oscars that night'), 'The first scene, without the script: ' . $lens->textContent);

/* ---- The lights ------------------------------------------------------------- */

$oscars = $of_person = array();
foreach ($winners as $winner) {
    if ($of_a_night($winner['race'])) {
        $oscars[$winner['film']] = ($oscars[$winner['film']] ?? 0) + 1;
        foreach (array_unique(preg_split('/\s*[|,]\s*/', strtolower($winner['people']), -1, PREG_SPLIT_NO_EMPTY)) as $person) {
            $of_person[$person][] = (int) $winner['award'];
        }
    }
}
foreach ($data['films'] as list($title, $count)) {
    $check(in_array($count, array_intersect_key($oscars + array_fill_keys(array_keys($titles), 0), array_flip(array_keys(array_map('html_entity_decode', $titles), $title, true))), true), "$title: $count Oscars that night");
}
$lights = array();
foreach ($page->query('//button[@data-llv-light]') as $light) {
    $name = $texts($page, ".//span[{$has('llv-light__label')}]", $light)[0];
    $on = explode(' ', $light->getAttribute('data-llv-light'));
    $lights[$name] = array((int) $texts($page, ".//span[{$has('llv-light__count')}]", $light)[0], $on);
    $check($on === array_unique($on) && !array_diff($on, array_keys($film_of)), "$name lights winners that stand there");
    $check($page->query(".//span[{$has('llv-plate')} and not(.//img)]", $light)->length === 0, "$name has a picture, or words alone");
}
$check(count($lights) === 11, 'The lights: ' . json_encode(array_map('current', $lights)));
foreach (array('Titanic' => 'tt0120338', 'Ben-Hur' => 'tt0052618', 'The Lord of the Rings: The Return of the King' => 'tt0167260') as $name => $film) {
    $check($lights[$name][0] === 11 && $oscars[$film] === 11 && array_unique(array_map(function ($place) use ($film_of) { return $film_of[$place]; }, $lights[$name][1])) === array($film) && count($lights[$name][1]) === 11, "$name lights its 11 Oscars");
}
foreach (array('Walt Disney' => 'nm0000370', 'Alfred Newman' => 'nm0000055', 'Edith Head' => 'nm0372128', 'Billy Wilder' => 'nm0000697', 'John Ford' => 'nm0000406', 'Katharine Hepburn' => 'nm0000031') as $name => $person) {
    $expected = array_values(array_intersect_key($where, array_flip($of_person[$person])));
    $on = $lights[$name][1];
    sort($expected);
    sort($on);
    $check($lights[$name][0] === count($of_person[$person]) && $on === $expected && count($on) >= $lights[$name][0] - 4, "$name: " . json_encode($lights[$name]) . ', the ledger says ' . count($of_person[$person]));
}
$decades = array();
foreach ($lights['Most Oscars of each decade'][1] as $place) {
    list($line, $index) = array_map('intval', explode('.', $place));
    $decades[substr($data['years'][$data['lines'][$line][1][$index][0]], 0, 3)][$film_of[$place]] = true;
}
foreach ($decades as $decade => $films) {
    $most = max(array_map(function ($winner) use ($oscars) { return $oscars[$winner['film']] ?? 0; }, array_filter($winners, function ($winner) use ($decade) { return $winner['film'] !== '' && strpos($winner['year'], (string) $decade) === 0; })));
    $check(count($films) === 1 && $oscars[array_key_first($films)] === $most, "{$decade}0s: " . json_encode($films) . " won $most Oscars");
}
$check(count($decades) === 11 && $lights['Most Oscars of each decade'][0] === 11, 'Every decade has one film');
$reviewed = array_unique(array_map(function ($place) use ($film_of) { return $film_of[$place]; }, $lights['Reviewed on Lunara Film'][1]));
$check(count($reviewed) === $lights['Reviewed on Lunara Film'][0] && count($reviewed) > 10, 'The films with a review: ' . count($reviewed));

/* ---- The other awards --------------------------------------------------------- */

$views = array();
$labels = array_column($wpdb->get_results('SELECT entity_id, label FROM wp_aat_entities'), 'label', 'entity_id');
foreach ($page->query("//li[{$has('llv-onward__item')}]") as $item) {
    $slug = $address[$page->query('.//a/@href', $item)->item(0)->nodeValue];
    $words = $texts($page, ".//span[{$has('llv-onward__film')}]", $item);
    $view = $page->query(".//img[{$has('llv-onward__img')}]/@src", $item)->item(0)->nodeValue ?? '';
    $faces = $page->query(".//img[{$has('llv-onward__face')}]", $item)->length;
    $check($texts($page, ".//span[{$has('llv-onward__race')}]", $item) === array(AAT_Read_API::category_name($races[$slug]['canonical'])), "$slug has its name");
    $check($view !== '' xor $faces > 0, "$slug has a scene or faces");
    if ($view !== '') {
        $views[$slug] = $view;
        $check(preg_match('/^(Scene from )?(.+), (\d{4}(?:\/\d\d)?)$/', end($words), $said) === 1 && ($said[1] !== '') === ($races[$slug]['class'] === 'SciTech'), "$slug says what it shows: " . json_encode($words));
        $of = array_filter(array_merge(...array_values($won[$said[1] === '' ? $slug : 'visual-effects'])), function ($winner) use ($said) { return html_entity_decode((string) $winner['title'], ENT_QUOTES | ENT_HTML5) === $said[2] && $winner['year'] === $said[3]; });
        $check(count($of) > 0 && ($said[1] === '' || isset($won[$slug][(int) reset($of)['ceremony']])), "$slug: {$said[2]} won there" . ($said[1] === '' ? '' : ', in a night of this award'));
    } else {
        $credits = array_merge(...array_values($won[$slug]));
        $ids = $credits[0]['film'] === '' ? preg_split('/\s*[|,]\s*/', strtolower(implode('|', array_column($credits, 'people'))), -1, PREG_SPLIT_NO_EMPTY) : array_column($credits, 'film');
        $names = array_map(function ($name) { return mb_strtolower(html_entity_decode($name, ENT_QUOTES | ENT_HTML5)); }, array_intersect_key($labels, array_flip($ids))); // The awards for science print names in capitals.
        $check($faces <= 3 && !array_diff(preg_split('/, | and /', mb_strtolower(end($words))), $names), "$slug: the people or the films of the pictures got it: " . end($words));
    }
}
$check(count($views) > 30 && count(array_unique($views)) >= count($views) - 1, 'Each scene stands there once: ' . json_encode(array_diff_assoc($views, array_unique($views))));
$check($texts($page, "//section[{$has('llv-onward')}]/h2") === array('Races that the Academy ended', 'Honors', 'Science and technology'), 'The other awards have 3 parts');

/* ---- The words of the editor, and a ledger without rows ------------------------ */

$check(strpos($draw('words')['html'], '<div class="llv llv-weave__words"><p>Words of the editor</p></div>') !== false, 'The words of the editor stand there');
preg_match('/    public function get_hub_page_note\(.*?\n    }\n/s', file_get_contents(AAT_PLUGIN_DIR . 'academy-awards-table.php'), $note);
class WP_Post { public $post_content = ''; }
eval('class Page_Of_An_Editor { public $post; public function get_hub_page_post($hub) { return $this->post; } ' . $note[0] . '}');
$editor = new Page_Of_An_Editor();
$check($editor->get_hub_page_note('categories') === '', 'No page, no words');
$editor->post = new WP_Post();
$editor->post->post_content = '<!-- wp:academy-awards/database {"a":1} /--><p>Words of the editor</p>[academy_awards]';
$check($editor->get_hub_page_note('categories') === '<p>Words of the editor</p>', 'No second ledger comes with them: ' . $editor->get_hub_page_note('categories'));
$empty = $draw('empty');
$check($empty['nocache'] && strpos($empty['html'], 'The ledger is being updated') !== false && $empty['page']->query('//img | //section[@data-ledger-weave]')->length === 0 && strpos($empty['head'], 'description') === false, 'Without rows the page says so, and nothing stores it');

echo "Page of all races passed: $checks checks. " . json_encode($totals) . "\n";
