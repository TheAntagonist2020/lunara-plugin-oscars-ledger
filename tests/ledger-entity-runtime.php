<?php
/**
 * The page of one film, person or company over the bundled dataset, for some hundred of them:
 * every row of the ledger is one slice of the strip with one address, the numbers agree with the
 * rows, all nominees of a race stand beside this one, a scene belongs to the film of its
 * nomination or the page names its film, and no picture is missing or empty.
 *
 * Run: php tests/ledger-entity-runtime.php
 * All 13,730 pages, a quarter of them at a time: php tests/ledger-entity-runtime.php 4 0 (then 4 1, 4 2 and 4 3)
 */
require __DIR__ . '/ledger-sqlite-fixture.php';
require dirname(__DIR__) . '/includes/class-aat-ledger-live.php';
require dirname(__DIR__) . '/includes/class-aat-entity-page.php';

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

$kinds = array('tt' => 'title', 'nm' => 'name', 'co' => 'company');
/** Asks for a page, as the address does. */
$ask = function ($id, $kind = null) use ($kinds) {
    $GLOBALS['query_vars'] = array('aat_entity' => $kind ?? $kinds[substr($id, 0, 2)] ?? 'title', 'aat_entity_id' => $id);
    $GLOBALS['status'] = 200;
    $GLOBALS['nocache'] = false;
};
/** Draws a page and returns array(html, DOMXPath). */
$draw = function ($id, $kind = null) use ($ask) {
    $ask($id, $kind);
    $html = AAT_Entity_Page::render();
    $document = new DOMDocument();
    $quiet = libxml_use_internal_errors(true);
    $document->loadHTML('<?xml encoding="utf-8"?><body>' . $html . '</body>');
    libxml_clear_errors();
    libxml_use_internal_errors($quiet);
    return array($html, new DOMXPath($document));
};
$has = function ($class) { return 'contains(concat(" ", normalize-space(@class), " "), " ' . $class . ' ")'; };
$texts = function ($xpath, $query, $context = null) {
    return array_map(function ($node) { return trim(str_replace("\u{AD}", '', preg_replace('/\s+/', ' ', $node->textContent))); }, iterator_to_array($xpath->query($query, $context)));
};
$flat = function ($text) { return mb_strtolower(preg_replace('/[^\p{L}\p{N}]+/u', '', html_entity_decode((string) $text, ENT_QUOTES | ENT_HTML5, 'UTF-8'))); };
$ids = function ($text) { return preg_split('/\s*[|,]\s*/', strtolower(trim((string) $text)), -1, PREG_SPLIT_NO_EMPTY); };

/* ---- What the site has ---------------------------------------------------- */

// 1 film in 9 has no poster, 1 in 11 no still, 1 in 13 only a photo that somebody took on the set, and 1 person in 6 no portrait.
$photos = array_flip((array) require AAT_PLUGIN_DIR . 'data/film-photos.php'); // The start of the name of each photo.
$entities = $GLOBALS['wpdb']->get_results('SELECT entity_id, entity_type, label FROM wp_aat_entities ORDER BY entity_id');
foreach ($entities as $index => $entity) {
    $id = $entity['entity_id'];
    if ($entity['entity_type'] === 'title') {
        Academy_Awards_Table::$posters += $index % 9 ? array($id => $index) : array();
        $GLOBALS['options'][AAT_Film_Stills::STILLS][$id] = $index % 11 ? '/' . ($index % 13 ? '' : key($photos)) . "$id.jpg 3840 2160" : '';
    } elseif ($entity['entity_type'] === 'name' && $index % 6) {
        Academy_Awards_Table::$portraits[$id] = $index;
    }
}
$scenes = (array) require AAT_PLUGIN_DIR . 'data/film-scenes.php';
$awards = (array) require AAT_PLUGIN_DIR . 'data/award-scenes.php'; // The scenes of the awards that name no film.
$has_scene = function ($film, $scene) use ($scenes) { // Is this the still of the film, or a scene that was chosen for one of its races?
    return $scene === $film || in_array($scene, array_map(function ($path) { return strtok($path, ' '); }, array_values($scenes[$film] ?? array())), true);
};
$colors = (array) require AAT_PLUGIN_DIR . 'data/still-colors.php';
$points = (array) require AAT_PLUGIN_DIR . 'data/scene-points.php';

// The rows of the ledger, as the file has them: by race, and by film, person and company.
$races = $rows = array();
foreach ($GLOBALS['wpdb']->get_results('SELECT f.category_slug AS slug, f.official, a.* FROM wp_aat_award_facts f INNER JOIN wp_academy_awards a ON a.id = f.source_award_id ORDER BY f.ceremony, a.id') as $row) {
    $row['films'] = preg_grep('/^tt/', $ids($row['film_id']));
    $row['people'] = $ids($row['nominee_ids']);
    $row['raced'] = !in_array($row['class'], array('Special', 'SciTech'), true) && !($row['slug'] === 'international-feature-film' && $row['ceremony'] < 29);
    $races[$row['ceremony'] . '/' . $row['slug']][] = $row;
    foreach (array_unique(array_merge($row['films'], $row['people'])) as $id) {
        $rows[$id][] = $row;
    }
}

/* ---- Every 40th page, and the ones with the most to show ------------------ */

$head = function () { ob_start(); AAT_Entity_Page::head(); return ob_get_clean(); };
$known = array(
    'tt0120338' => 'Titanic', 'tt0063227' => 'The Lion in Winter', 'tt0018578' => 'Wings', 'tt0018455' => 'Sunrise', 'tt0019429' => 'Street Angel', 'tt0025586' => 'Of Human Bondage', 'tt0114709' => 'Toy Story', 'tt0068646' => 'The Godfather',
    'nm0000658' => 'Meryl Streep', 'nm0002354' => 'John Williams', 'nm0000370' => 'Walt Disney', 'nm0000031' => 'Katharine Hepburn', 'nm0000012' => 'Bette Davis', 'nm0000040' => 'Stanley Kubrick', 'nm0000358' => 'Daniel Day-Lewis',
    'tt0042192' => 'All about Eve', 'tt0057877' => 'Becket', 'tt10293406' => 'The Power of the Dog', // More nominations than scenes.
    'co0007143' => 'Metro-Goldwyn-Mayer', 'nm0533371' => 'Michael MacKenzie', 'co0066582' => 'Bausch & Lomb Optical Company', // The Academy printed these 2 in capitals.
);
$step = max(1, (int) ($argv[1] ?? 40));
$start = (int) ($argv[2] ?? 0);
$sample = array_values(array_unique(array_merge(array_keys($known), array_column(array_filter($entities, function ($index) use ($step, $start) { return $index % $step === $start; }, ARRAY_FILTER_USE_KEY), 'entity_id'))));
$totals = array('pages' => 0, 'nominations' => 0, 'rivals' => 0, 'pictures' => 0, 'scenes' => 0, 'posters' => 0, 'bare' => 0, 'soft' => 0, 'colors' => 0, 'cards' => 0, 'awards' => 0, 'mixed' => 0, 'aside' => 0);
$together = array(); // The posters that the pages so far read in one step.
foreach ($sample as $id) {
    $mine = $rows[$id] ?? array();
    $check($mine !== array(), "$id stands in the ledger");
    $asked = $GLOBALS['wpdb']->queries;
    list($html, $page) = $draw($id);
    $asked = $GLOBALS['wpdb']->queries - $asked;
    $check($GLOBALS['status'] === 200 && !$GLOBALS['nocache'], "$id can be stored");
    $check($asked <= 24, "$id asks the database few questions: $asked");
    $check(strlen(gzencode($html)) < 60000, "$id is a light page: " . strlen(gzencode($html)));
    $film = $id[0] === 't';
    $totals['pages']++;

    // One title, whole links, no address two times, and no empty frame.
    $check($page->query('//h1')->length === 1 && $page->query('//a[@href="" or not(@href)]')->length === 0 && $page->query('//img[not(@alt)]')->length === 0, "$id: the title, the links and the pictures are complete");
    $addresses = $texts($page, '//@id');
    $check($addresses === array_unique($addresses), "$id: an address belongs to one place");
    $check($page->query("//*[{$has('llv-band__picture')} and not(.//img)] | //ul[not(li)] | //ol[not(li)]")->length === 0, "$id: no frame and no list is empty");
    foreach ($texts($page, '//p[not(@role="status")] | //h2 | //h3 | //summary') as $sentence) {
        $check($sentence !== '' && preg_match('/ [,;:]| \.(?!\.)|\(\)|&amp;|NOTE:|\||(?<!\.)\.\.(?!\.)|[!?]\./', $sentence) === 0, "$id: a sentence is not clean: $sentence");
    }

    // The numbers agree with the rows.
    $won = count(array_filter(array_column($mine, 'winner')));
    $official = count(array_filter(array_column($mine, 'official')));
    $given = count(array_filter($mine, function ($row) { return !$row['raced']; }));
    $tally = $texts($page, "//p[{$has('llv-show__tally')}]")[0];
    $number = function ($word) use ($tally) { return preg_match('/([\d,]+) ' . $word . 's?\b/', $tally, $found) ? (int) str_replace(',', '', $found[1]) : 0; };
    if ($given && $given >= $official) {
        $check($number('award') === $given, "$id: $given awards, the page says: $tally");
    } else {
        $check($number('Oscar') === $won && $number('nomination') === $official, "$id: $won wins and $official nominations, the page says: $tally");
    }

    // The description in the head says the same, and nominates nobody whom the Academy only considered.
    $said = preg_match('/name="description" content="([^"]*)"/', $head(), $found) ? html_entity_decode($found[1], ENT_QUOTES) : '';
    $check(strpos($said, $won ? '. Won: ' : ($official ? '. Nominated: ' : '. Considered: ')) !== false, "$id: $won wins and $official nominations, the description says: $said");
    $official_films = array_column(array_filter($mine, function ($row) { return $row['official']; }), 'film');
    foreach ($film || $won || !$official ? array() : array_diff(array_filter(array_column($mine, 'film')), $official_films) as $title) {
        $check(strpos($flat($said), $flat(strtok($title, '|'))) === false, "$id was only considered for $title, the description says: $said");
    }

    // Every row once, with its result, its race and the page of its night.
    $noms = iterator_to_array($page->query('//div[@data-llv-nom]'));
    $check(count($noms) === count($mine), "$id: " . count($noms) . ' parts for ' . count($mine) . ' rows');
    $totals['nominations'] += count($noms);
    $left = $mine;
    $places = array(); // The row of each part.
    foreach ($noms as $index => $nom) {
        $result = $texts($page, ".//p[{$has('llv-nom__result')}]", $nom)[0];
        $night = $texts($page, ".//div[{$has('llv-nom__words')}]//a[contains(@href, '/ceremony/')]/@href", $nom)[0] ?? '';
        $found = array_filter($left, function ($row) use ($night, $result) {
            return $night === "https://example.test/oscars/ceremony/{$row['ceremony']}/#ceremony-category-{$row['slug']}" && strpos($result, $row['winner'] ? 'Won' : ($row['official'] ? 'Nominated' : 'Not an official nominee')) === 0;
        });
        $words = $flat(implode(' ', $texts($page, "./div[{$has('llv-nom__words')}]", $nom)));
        foreach ($film ? array() : $found as $key => $row) { // Two rows of one race: the film tells which one it is.
            if ($row['film'] !== '' && strpos($words, $flat(strtok($row['film'], '|'))) === false) {
                unset($found[$key]);
            }
        }
        $check($found !== array(), "$id: part $index is a row of the ledger: $night, $result");
        $places[$index] = reset($found);
        unset($left[key($found)]);
        $row = $places[$index];
        foreach ($film ? array_slice($row['people'], 0, 1) : array() as $person) {
            $check(strpos($words, $flat(strtok($row['nominees'], '|,'))) !== false || $row['nominees'] === '', "$id: the words name who was nominated: {$row['nominees']}");
        }
        // A long citation is all there, and nobody reads the same words two times.
        $check(strpos($flat($nom->textContent), mb_substr($flat(AAT_Record_Page::note($row['citation'])), -20)) !== false, "$id, part $index: the end of the citation is missing: {$row['citation']}");
        $seen = array_filter(array_map($flat, $texts($page, './/p[not(ancestor::details)] | .//summary', $nom)), function ($text) { return mb_strlen($text) > 90; });
        foreach ($seen as $at => $text) {
            $again = array_filter($seen, function ($other) use ($text) { return strpos($other, mb_substr($text, 0, 90)) !== false; });
            $check(count($again) === 1, "$id, part $index: the same words stand there two times: $text");
        }
    }
    $check($left === array(), "$id: every row has its part");

    // The strip: one slice for each part, in the same order, and each leads to its part without the script too.
    $slices = iterator_to_array($page->query('//a[@data-llv-go]'));
    $check(count($slices) === (count($mine) > 1 ? count($mine) : 0), "$id: " . count($slices) . ' slices');
    foreach ($slices as $index => $slice) {
        $check($slice->getAttribute('href') === '#' . $noms[$index]->getAttribute('id') && strpos($slice->getAttribute('href'), '#oscar-') === 0 && (int) $slice->getAttribute('data-llv-go') === $index, "$id: slice $index leads to its nomination");
        $check(strpos($slice->parentNode->getAttribute('class'), $places[$index]['winner'] ? 'is-won' : 'is-lost') !== false, "$id: slice $index shows if it won");
    }
    $open = array_keys(array_filter($noms, function ($nom) { return !$nom->hasAttribute('hidden'); }));
    $check(count($open) === 1, "$id: one nomination is open");

    // The race: every nominee of that night once, this one first, and the winners marked.
    foreach ($noms as $index => $nom) {
        $race = $places[$index]['raced'] ? $races[$places[$index]['ceremony'] . '/' . $places[$index]['slug']] : array();
        $items = iterator_to_array($page->query("./div[{$has('llv-nom__race')}]//li", $nom));
        $check(count($items) === (count($race) > 1 ? count($race) : 0), "$id, part $index: " . count($items) . ' nominees of ' . count($race));
        if (!$items) {
            continue;
        }
        $totals['rivals'] += count($items);
        $check(count(array_filter($items, function ($item) { return strpos($item->getAttribute('class'), 'is-won') !== false; })) === count(array_filter(array_column($race, 'winner'))), "$id, part $index: the winners are marked");
        $check(count(array_filter($items, function ($item) { return strpos($item->getAttribute('class'), 'is-me') !== false; })) === 1, "$id, part $index: this one is marked");
        $said = $flat(implode(' ', array_map(function ($item) { return $item->textContent; }, $items)));
        foreach ($race as $row) {
            $name = $row['film'] !== '' ? strtok($row['film'], '|') : strtok($row['nominees'] ?: $row['name'], '|,');
            $check(strpos($said, $flat($name)) !== false, "$id, part $index: \"$name\" stands in the race");
        }
    }

    // Pictures: the script knows the address of each one that waits, and of no other.
    $data = json_decode($page->query('//script[@data-llv-pictures]')->item(0)->textContent, true);
    $posters = array_filter($data['scenes'], function ($scene) use ($data) { return $scene !== '' && !isset($data['stills'][$scene]); }); // Where no scene of a film is known.
    $faces = array_unique(array_merge($texts($page, '//img/@data-llv-picture'), $posters, array_map(function ($key) { return strtok($key, ' '); }, $posters))); // "tt0022835 poster" stands beside the frame of that film.
    $check(!array_diff($faces, array_keys($data['files'])) && !array_diff(array_keys($data['files']), $faces), "$id: the script knows every face, and no other");
    $stills = array_unique(array_merge($texts($page, '//img/@data-llv-still | //li/@data-llv-film'), array_filter(array_diff($data['scenes'], $posters))));
    $check(!array_diff($stills, array_keys($data['stills'])) && !array_diff(array_keys($data['stills']), $stills), "$id: the script knows every scene, and no other");
    $check($page->query('//div[@data-llv-nom]//img[@src]')->length === 0, "$id: a picture that waits does not load");
    $known = array(); // On a slow line a scene stands in its colors until its file is there. One nomination alone has no scene to wait for.
    foreach (count($data['scenes']) > 1 ? array_unique($data['scenes']) : array() as $scene) {
        $known[$scene] = $colors[substr(basename(strtok($data['stills'][$scene] ?? '', ' ')), 0, 8)] ?? '';
    }
    $check($data['colors'] === array_filter($known), "$id: the script knows the colors of each scene of the strip, and no others");
    $totals['pictures'] += count($faces);
    $together += array_flip(array_merge(array(), ...($GLOBALS['primed'] ?? array())));
    $GLOBALS['primed'] = array();
    foreach (array_intersect_key(Academy_Awards_Table::$posters, array_flip($faces)) as $title => $poster) {
        $check(isset($together[$poster]), "$id: the poster of $title did not come with the others");
    }

    // The scene is from the film of the nomination, or the page names its film.
    $check(count($data['scenes']) === count($mine), "$id: every nomination has its scene");
    $check(!array_filter($data['stills'], function ($still) use ($photos) { return isset($photos[substr(basename($still), 0, 8)]); }), "$id: only frames of the films, and no photo that somebody took on the set");
    $free = array(); // The races of a film without a scene of their own, but not Best Picture.
    $faces = array(); // The scenes that were chosen for a nominee of this film.
    $rank = array(); // 3: a scene of its own film, 2: only the frame of that film for an actor, 1: the poster of that film, 0: the scene of another film, or none.
    foreach ($data['scenes'] as $index => $scene) {
        $row = $places[$index];
        $from = $film ? array($id) : $row['films']; // One of the first nominations names 3 films, and the page of each film shows that film.
        $rank[$index] = 0;
        if ($scene === '') {
            $known = array_filter($from, function ($one) { return AAT_Film_Stills::frames(array($one)) || isset(Academy_Awards_Table::$posters[$one]); });
            $check(!$known, "$id, part $index: a picture of " . implode(', ', $known) . ' exists');
            continue;
        }
        if (isset($posters[$index])) {
            $scene = strtok($scene, ' ');
            $rank[$index] = 1;
            $totals['posters']++;
            $check(in_array($scene, $from, true) && (!AAT_Film_Stills::frames(array($scene)) || AAT_Film_Stills::poster_instead($scene, $row['slug'])), "$id, part $index: the poster of $scene stands for a film without a scene of this race");
            continue;
        }
        $totals['scenes']++;
        $own = array(); // The scenes that were chosen for this race. The page of a film can have another one than the race page.
        foreach ($from as $one) {
            foreach (array_merge(array(''), $row['people'], array(AAT_Film_Stills::song($row['detail']))) as $name) {
                $path = strtok(($film ? $scenes[$one][trim("{$row['slug']} own-page $name")] ?? '' : '') ?: ($scenes[$one][trim("{$row['slug']} $name")] ?? ''), ' ');
                $own += $path && !isset($photos[substr($path, 1, 8)]) ? array($path => $path) : array(); // The race of a winner without a frame has a photo.
            }
        }
        $act = strpos($row['slug'], 'act') === 0;
        $free[$index] = $film && !$own && $row['slug'] !== 'best-picture' ? ($act ? 'act' : 'free') : '';
        $faces += $film && $act ? array_fill_keys(array_map('basename', $own), true) : array();
        $lent = $texts($page, ".//p[{$has('llv-nom__note')}][starts-with(., 'The scene is from')]/a/@href", $noms[$index]);
        $chosen = array(); // The scene of an award that names no film. The page of this person shows the one of this person first.
        foreach ($row['films'] ? array() : array_unique(array_merge(array($id), $row['people'])) as $person) {
            $chosen[] = $awards["{$row['slug']} {$row['ceremony']} $person"] ?? '';
        }
        $chosen = explode(' ', current(array_filter($chosen)) ?: ' ');
        $lender = count($lent) === 1 ? basename($lent[0]) : '';
        $check(in_array($scene, $from, true) || in_array($scene, $own, true) || ($free[$index] && $has_scene($id, $scene)) || ($chosen[0] === '' ? $has_scene($lender, $scene) : $lender === $chosen[0] && strtok($data['stills'][$scene], ' ') === $chosen[1]), "$id, part $index: the scene $scene belongs to " . implode(', ', $from) . ", the page names $lender");
        $totals['awards'] += $chosen[0] !== '' ? 1 : 0;
        $check($own === array() || in_array($scene, $own, true), "$id, part $index: a scene that was chosen for the race comes first");
        $rank[$index] = $lent ? 0 : (!$film && !$own && strpos($row['slug'], 'act') === 0 ? 2 : 3);
    }
    // A race without a scene of its own never repeats the scene beside it, when the page has another one. The frame of the film and the scene of a race can be one file.
    // A race for acting has the frame of the film. Only beside that frame it takes another scene, and never the one of another nominee. The first scene stays.
    $file = array_map(function ($scene) use ($data) { return strtok($data['stills'][$scene] ?? '', ' '); }, $data['scenes']);
    foreach (array_keys(array_filter($free)) as $index) {
        $beside = array($file[$index - 1] ?? '', $file[$index + 1] ?? '');
        $other = $free[$index] === 'act' ? array_filter($file, function ($one) use ($faces) { return !isset($faces[basename($one)]); }) : $file;
        $check(!in_array($file[$index], $beside, true) || $index === $open[0] || !array_filter(array_diff($other, $beside)), "$id, part $index: {$file[$index]} stands beside itself"); // A poster is no scene.
        $check($free[$index] === 'free' || $data['scenes'][$index] === $id || (in_array($file[$index], $other, true) && $index !== $open[0]), "$id, part $index: a race for acting keeps the frame of the film, or takes a scene of no other nominee");
        $totals['mixed'] += $data['scenes'][$index] !== $id ? 1 : 0;
    }
    $screen = $page->query("//div[@data-llv-screen]/*")->length;
    $check(($screen === 0) === (strpos($page->query('//section[@data-ledger-show]')->item(0)->getAttribute('class'), 'is-bare') !== false), "$id: without a picture the stage says so");
    foreach ($page->query("//img[{$has('llv-show__still')} and not({$has('is-upright')})]") as $large) {
        $known = isset($colors[substr(basename($large->getAttribute('src')), 0, 8)]);
        $check($known === (strpos($large->getAttribute('style'), 'url(data:image/png;base64,') !== false), "$id: the first scene stands there out of focus until its file has arrived");
        $totals['soft'] += $known;
    }
    foreach ($page->query("//span[{$has('llv-reel__slice')}]") as $index => $slice) {
        $small = $page->query(".//img[not({$has('is-upright')})]/@src", $slice)->item(0);
        $known = $small && isset($colors[substr(basename($small->nodeValue), 0, 8)]);
        $check($known === (bool) preg_match('/^--color:#[0-9a-f]{6}(;|$)/', $slice->getAttribute('style')), "$id, slice $index has the color of its scene until the picture is there");
        $totals['colors'] += $known;
    }
    // The words cover the left of the stage. The page names the place of each main thing that stands there, and an actor on the own page comes nearer to the middle.
    $left = array();
    foreach ($data['scenes'] as $index => $scene) {
        $place = $scene !== '' && !isset($posters[$index]) ? $points[substr(basename(strtok($data['stills'][$scene], ' ')), 0, 8)] ?? 50 : 50;
        if ($place < 45) {
            $left[$scene] = max(1, min($left[$scene] ?? 50, strpos($id, 'nm') === 0 && strpos($places[$index]['slug'], 'act') === 0 ? $place - 8 : $place));
        }
    }
    $check($left == array_intersect_key($data['main'], array_flip($data['scenes'])), "$id: the page knows which main things stand behind the words");
    foreach ($page->query("//img[{$has('llv-show__still')}]") as $large) {
        $check((int) (preg_match('/--main:(\d+);/', $large->getAttribute('style'), $found) ? $found[1] : 0) === ($left[$data['scenes'][$open[0]]] ?? 0) && ($found === array()) === (strpos($large->getAttribute('class'), 'is-aside') === false), "$id: the first scene stands at its place before the script comes");
        $totals['aside'] += count($found) > 0 ? 1 : 0;
    }
    // A small card on a phone is a third as wide as its scene. The main thing of the scene stands inside, and not beside it.
    foreach ($page->query("//*[{$has('llv-reel__slice')} or {$has('llv-band__picture')} or {$has('llv-duel__picture')}]") as $card) {
        $img = $page->query('img', $card)->item(0);
        $key = $img ? $img->getAttribute('data-llv-still') ?: $page->evaluate('string(ancestor::li/@data-llv-film)', $card) : '';
        $file = $key !== '' ? (is_string($data['stills'][$key]) ? $data['stills'][$key] : '') : ($img && $img->getAttribute('class') === '' ? $img->getAttribute('src') : '');
        if ($file !== '') {
            $at = preg_match('/--at:(\d+)%/', $card->getAttribute('style') . $img->getAttribute('style'), $found) ? $found[1] / 100 : 0.5;
            $main = ($points[substr(basename($file), 0, 8)] ?? 50) / 100;
            $check($main >= 0.68 * $at && $main <= 0.68 * $at + 0.32, "$id: the main thing of $file stands at $main, and the card shows the part from " . 0.68 * $at);
            $totals['cards'] += $at !== 0.5 ? 1 : 0;
        }
    }
    $totals['bare'] += $screen === 0 ? 1 : 0;

    // It opens with Best Picture for a film, and with the first win for a person. The frame of a film can show another actor, so it comes after the scenes that were chosen.
    $first = $places[$open[0]];
    $main = $film ? array_search('best-picture', array_column($places, 'slug'), true) : false;
    if ($main !== false && $rank[$main] === max($rank)) {
        $check($first['slug'] === 'best-picture', "$id opens with Best Picture: {$first['slug']}");
    }
    if (!$film) {
        $best = array_keys($rank, max($rank), true);
        $wins = array_values(array_filter($best, function ($index) use ($places) { return (bool) $places[$index]['winner']; }));
        $check(in_array($open[0], $best, true) && (!$wins || $open[0] === $wins[0]), "$id opens with the first win that has a scene, or else a poster");
    }

    // The ways on.
    $check($page->query("//a[contains(@href, '/oscars/connect/?from=$id&to=') or contains(@href, '/oscars/connect/?from=$id&amp;to=')]")->length === 1, "$id: a chain leads from this page");
    $check($page->query("//a[@href='https://www.imdb.com/" . $kinds[substr($id, 0, 2)] . "/$id/']")->length === 1, "$id: the page of IMDb");
}
$check($totals['pages'] > 340 && $totals['nominations'] > 1000 && $totals['rivals'] > 5000 && $totals['pictures'] > 1000 && $totals['scenes'] > 800 && $totals['posters'] > 40 && $totals['bare'] > 0 && $totals['soft'] > 40 && $totals['colors'] > 300 && $totals['cards'] > 1000 && $totals['aside'] > 30, 'The pages hold what the ledger holds: ' . json_encode($totals));

// The color of a slice is the middle of the whole scene: the mean of its picture out of focus.
foreach (array_slice(array_keys($colors), 0, 60) as $name) {
    $still = array('film' => '', 'attachment' => 0, 'url' => "https://image.tmdb.org/t/p/original/$name.jpg", 'width' => 1920, 'height' => 1080);
    $file = base64_decode(explode(',', AAT_Film_Stills::soft($still))[1]);
    $at = strpos($file, 'IDAT');
    $mean = array(0, 0, 0);
    foreach (str_split(gzuncompress(substr($file, $at + 4, unpack('N', substr($file, $at - 4, 4))[1])), 48 * 3 + 1) as $line) {
        $pixel = array(0, 0, 0);
        foreach (array_slice(unpack('C*', $line), 1) as $x => $step) { // Each pixel is the difference from the one at its left.
            $pixel[$x % 3] = ($pixel[$x % 3] + $step) & 255;
            $mean[$x % 3] += $pixel[$x % 3] / 48 / 27;
        }
    }
    $away = max(array_map(function ($one, $other) { return abs($one - $other); }, $mean, sscanf(AAT_Film_Stills::color($still), '#%02x%02x%02x')));
    $check($away < 14, "$name: the color of its slice is $away of 255 away from the scene");
}

/* ---- What a page says ------------------------------------------------------- */

/** The words of one part, as they stand there. */
$says = function ($id, $anchor) use ($draw, $texts, $has) {
    return array_values(array_filter($texts($draw($id)[1], "//div[@id='oscar-$anchor']/div[{$has('llv-nom__words')}]/*"), 'strlen'));
};
foreach (array(
    array('tt0120338', 'best-picture', array('Won', 'Best Picture', 'James Cameron and Jon Landau')),
    array('tt0120338', 'best-actress', array('Nominated', 'Best Actress', 'Kate Winslet as Rose DeWitt Bukater', 'The Oscar went to Helen Hunt for As Good as It Gets.')),
    array('tt0970179', 'film-editing', array('Nominated', 'Film Editing', 'Thelma Schoonmaker', 'The Oscar went to The Girl with the Dragon Tattoo.')),
    array('nm0000358', 'my-left-foot', array('Won, 1989', 'My Left Foot', 'Best Actor as Christy Brown')),
    array('nm0000040', 'dr-strangelove-or-how-i-learned-to-stop-worrying-and-love-the-bomb-3', array('Nominated, 1964', 'Dr. Strangelove or: How I Learned to Stop Worrying and Love the Bomb', 'Writing (Adapted Screenplay)', 'With Peter George and Terry Southern', 'The Oscar went to Becket.')),
    array('nm0000012', 'of-human-bondage', array('Not an official nominee, 1934', 'Of Human Bondage', 'Best Actress as Mildred', 'The Oscar went to Claudette Colbert for It Happened One Night.', 'Came in 3rd. This is not an official nomination. Write-in candidate.')),
    array('nm0000036', 'honorary-award', array('Won, 1959', 'Honorary Award', 'For his unique talents which brought immortal comedies to the screen.', 'The scene is from Ben-Hur, which won Visual Effects that night.')),
    array('nm0000370', 'special-award', array('Won, 1931/32', 'Special Award', 'For the creation of "Mickey Mouse."', "The scene is from Mickey's Orphans.")),
) as list($id, $anchor, $expected)) {
    $check($says($id, $anchor) === $expected, "$id, $anchor says: " . json_encode($says($id, $anchor), JSON_UNESCAPED_UNICODE));
}
// A race has the name of its year.
foreach (array('tt0970179' => 'art-direction', 'tt0443272' => 'production-design', 'tt8579674' => 'sound-mixing', 'tt5363618' => 'sound') as $id => $anchor) {
    $check(count($says($id, $anchor)) > 2, "$id has the part $anchor");
}

/* The scenes that were chosen by eye: the dress for Costume Design, the ship for Visual Effects. */
list($html, $page) = $draw('tt0120338');
$data = json_decode($page->query('//script[@data-llv-pictures]')->item(0)->textContent, true);
$slugs = array_map(function ($part) { return substr($part, 6); }, $texts($page, '//div[@data-llv-nom]/@id'));
foreach (array('costume-design', 'visual-effects', 'best-picture') as $race) {
    $path = strtok($scenes['tt0120338'][$race], ' ');
    $at = array_search($race, $slugs, true);
    $check($data['scenes'][$at] === $path && $data['stills'][$path] === $path . ' ' . explode(' ', $scenes['tt0120338'][$race])[1], "Titanic, $race: the scene $path");
}
$check(count(array_unique($data['scenes'])) > 10 && strpos($html, 'class="llv-show__still"') !== false && strpos($page->query("//img[{$has('llv-show__still')}]")->item(0)->getAttribute('src'), strtok($scenes['tt0120338']['best-picture'], ' ')) !== false, 'Titanic opens with its own scene, and nearly every race has another one');

// The race page has the best scene of the film. On the page of the film it can stand for another race, so a second one was chosen for some races.
$here = 0;
foreach ($scenes as $film => $list) {
    $second = preg_grep('~ own-page~', array_keys($list));
    if ($second && ($here += count($second)) < 40) {
        list(, $page) = $draw($film);
        $data = json_decode($page->query('//script[@data-llv-pictures]')->item(0)->textContent, true);
        foreach ($second as $key) {
            $check(in_array(strtok($list[$key], ' '), $data['scenes'], true), "$film: $key stands on its page");
        }
    }
}
$check($here > 20, "$here races have a second scene for the page of the film");

// The page of a person keeps the scene of the race page: only the page of the film itself knows the second one.
$kept = 0;
foreach ($races as $race) {
    foreach ($race as $row) {
        foreach ($row['people'] ? $row['films'] : array() as $film) {
            $first = strtok($scenes[$film][$row['slug']] ?? '', ' ');
            $second = strtok($scenes[$film][$row['slug'] . ' own-page'] ?? '', ' ');
            if ($first && $second && $kept < 12 && count(preg_grep('~^' . preg_quote($second, '~') . ' ~', $scenes[$film])) === 1) {
                list(, $page) = $draw(reset($row['people']));
                $pictures = json_decode($page->query('//script[@data-llv-pictures]')->item(0)->textContent, true)['scenes'];
                $check(in_array($first, $pictures, true) && !in_array($second, $pictures, true), "$film: the people of {$row['slug']} have the scene of the race page");
                $kept++;
            }
        }
    }
}
$check($kept === 12, "$kept pages of people were compared with the race page");

// Where no known frame shows the actor who won, the poster stands on the page of the film and on the page of the actor. The other races of the film keep its frame.
$empty = 0;
foreach ($races as $race) {
    foreach ($race as $row) {
        foreach ($row['films'] as $film) {
            if (AAT_Film_Stills::poster_instead($film, $row['slug'])) {
                Academy_Awards_Table::$posters[$film] = 1;
                foreach (array_merge(array($film), $row['people']) as $id) {
                    list(, $page) = $draw($id);
                    $data = json_decode($page->query('//script[@data-llv-pictures]')->item(0)->textContent, true);
                    $at = $page->query("//div[@data-llv-nom][.//div[{$has('llv-nom__words')}]//a[contains(@href, '/ceremony/{$row['ceremony']}/#ceremony-category-{$row['slug']}')]]/preceding-sibling::div[@data-llv-nom]")->length;
                    $check(strtok($data['scenes'][$at], ' ') === $film && isset($data['files'][$data['scenes'][$at]]) && !isset($data['stills'][$data['scenes'][$at]]), "$id: {$row['slug']} has the poster of $film: {$data['scenes'][$at]}");
                }
                $empty++;
            }
        }
    }
}
$check($empty === count(array_filter($scenes, function ($list) { return in_array('', $list, true); })), "$empty films have the poster for the actor who won");

// The first nomination of Angela Lansbury is "Gaslight", and its frame shows a street. Her page opens with a scene that she is in.
list(, $page) = $draw('nm0001450');
$check($texts($page, "//div[@data-llv-nom and not(@hidden)]//h2") === array('The Manchurian Candidate'), 'An actor opens with a scene that was chosen for the race: ' . json_encode($texts($page, "//div[@data-llv-nom and not(@hidden)]//h2")));

// Each song has the scene that was chosen for it, and each one in the list was nominated.
$songs = array();
foreach ($races as $race) {
    foreach ($race as $row) {
        foreach ($row['slug'] === 'music-original-song' ? $row['films'] : array() as $film) {
            $songs[$film][] = AAT_Film_Stills::song($row['detail']);
        }
    }
}
$sung = 0;
foreach ($scenes as $film => $list) {
    foreach (preg_grep('~^music-original-song (?!nm\d|own-page)~', array_keys($list)) as $key) {
        $sung++;
        $check(in_array(substr($key, 20), $songs[$film] ?? array(), true) && count($songs[$film]) > 1, "$film: $key was nominated beside another song of the film");
    }
}
$check($sung > 10, "$sung songs have a scene of their own");
list(, $page) = $draw('tt0110357');
$data = json_decode($page->query('//script[@data-llv-pictures]')->item(0)->textContent, true);
$shown = array();
foreach ($page->query('//div[@data-llv-nom]') as $index => $part) {
    $song = AAT_Film_Stills::song(implode('', $texts($page, ".//p[{$has('llv-nom__song')}]", $part)));
    if ($song !== '') {
        $shown[$song] = $data['scenes'][$index] === strtok($scenes['tt0110357']["music-original-song $song"] ?? $scenes['tt0110357']['music-original-song'], ' ');
    }
}
$check($shown === array('can-you-feel-the-love-tonight' => true, 'circle-of-life' => true, 'hakuna-matata' => true), 'The Lion King: 3 songs, 3 scenes ' . json_encode($shown));

// Two who met again and again, face to face, and the way the script finds them.
list(, $page) = $draw('nm0000658');
$faces = $page->query("//section[@data-ledger-duel]//a[@data-llv-rival]");
$check($faces->length > 3, 'Meryl Streep met many of the others more than once');
foreach ($faces as $index => $face) {
    $times = preg_match('/Met (\d+) times/', $face->textContent, $found) ? (int) $found[1] : 2;
    $check($page->query("//div[@data-llv-meet='$index']")->length === $times, "Rival $index: $times meetings, as the page says");
}
$check($page->query('//div[@data-llv-meet and not(@hidden)]')->length === 1, 'One meeting is open');
foreach ($texts($page, "//p[{$has('llv-duel__told')}]") as $told) {
    $check(preg_match('/^Best .+, \d{4} The Oscar went to .+[.?!]$/', $told) === 1, "A meeting tells who won: $told");
}

// A very long remark of the Academy opens with a tap, and nothing of it is lost.
$long = $GLOBALS['wpdb']->get_row("SELECT nominee_ids, note FROM wp_academy_awards WHERE LENGTH(note) > 900 AND nominee_ids LIKE 'nm%' ORDER BY id LIMIT 1");
list(, $page) = $draw(preg_split('/[|,]/', $long['nominee_ids'])[0]);
$check(strpos($flat(implode(' ', $texts($page, "//details[{$has('llv-nom__remark')}]"))), $flat(mb_substr(AAT_Record_Page::note($long['note']), 400, 200))) !== false, 'The whole remark stands on the page');

/* ---- The address, the head and the shared link ------------------------------ */

$tags = array('og:title' => 'Words of the theme', 'og:description' => 'Words of the theme', 'og:image' => 'https://example.test/still.jpg');
$ask('tt0120338');
$told = 'Titanic at the Oscars: 11 wins, 14 nominations at the 70th Academy Awards. Won: Best Picture, Best Director, Cinematography, Film Editing and 7 others.';
$check(strpos($head(), '<link rel="canonical" href="https://example.test/oscars/title/tt0120338/" />') !== false && strpos($head(), 'name="description" content="' . $told . '"') !== false, $head());
$check(AAT_Entity_Page::share_tags($tags) === array('og:title' => 'Titanic at the Oscars', 'og:description' => $told) + $tags, 'A shared link has the words of the page, and keeps its picture');
$check(AAT_Entity_Page::document_title('') === 'Titanic at the Oscars: 11 wins, 14 nominations - LUNARA FILM', AAT_Entity_Page::document_title(''));
$ask('nm0000358');
$check(strpos(AAT_Entity_Page::document_title(''), 'Daniel Day-Lewis at the Oscars: 3 wins, 6 nominations') === 0, 'The name as the Academy writes it most of the time: ' . AAT_Entity_Page::document_title(''));
$ask('nm0000036');
$check(strpos($head(), 'content="Buster Keaton at the Oscars: 1 award at the 32nd Academy Awards. Won: Honorary Award."') !== false, $head());

foreach (array(array('tt9999999999', 'title'), array('nm0000658', 'title'), array('tt0120338', 'name'), array('', 'title'), array('titanic', 'title'), array('co0007143', 'name')) as list($id, $kind)) {
    list($html, $page) = $draw($id, $kind);
    $check($GLOBALS['status'] === 404 && $GLOBALS['nocache'] && strpos($html, 'This page is not in the ledger') !== false && strpos($html, 'data-llv-nom') === false, "/$kind/$id/ is a 404 that nothing stores");
    $winners = $page->query("//section[{$has('is-winners')}]//li[{$has('is-won')}]/a");
    $names = array_map(function ($link) { return $link->getAttribute('href'); }, iterator_to_array($winners));
    $pictured = $page->query("//section[{$has('is-winners')}]//li[{$has('is-won')}]/a//img")->length;
    $check(count(array_unique($names)) === 12 && count(preg_grep('~^https://example\.test/oscars/' . ($kind === 'name' ? 'name/nm' : 'title/tt') . '~', $names)) === 12 && $pictured > 8, "/$kind/$id/ leads on to the last 12 winners, with their pictures: $pictured of " . count($names));
    $check($head() === '' && AAT_Entity_Page::share_tags($tags) === $tags && AAT_Entity_Page::document_title('As before') === 'As before', "/$kind/$id/ has no words of a page");
}
$check($draw('TT0120338')[1]->query('//div[@data-llv-nom]')->length === 14, 'An address in capitals is the same page');

// The Theme can put the parts of the page in another order, or take one out.
$GLOBALS['filters']['aat_entity_route_sections'] = function ($parts, $route) use ($check) {
    $check($route === array('kind' => 'title', 'id' => 'tt0120338'), 'The Theme knows which page it gets: ' . json_encode($route));
    $check(array_keys($parts) === array('stage', 'people', 'duels', 'facts', 'together', 'stories', 'onward', 'pictures'), 'The Theme gets the parts by name: ' . implode(', ', array_keys($parts)));
    return array('onward' => $parts['onward'], 'stage' => $parts['stage']);
};
list($html, $page) = $draw('tt0120338');
$check($page->query("//section[{$has('is-people')}]")->length === 0 && strpos($html, 'llv-way') < strpos($html, 'data-llv-nom'), 'The page follows the Theme');
unset($GLOBALS['filters']);

/* ---- What this site wrote ----------------------------------------------------- */

$write = function ($id, $type, $title, $text = '', $fields = array(), $status = 'publish') {
    global $wpdb;
    $wpdb->exec($wpdb->prepare('INSERT INTO wp_posts (ID, post_type, post_status, post_title, post_excerpt, post_content, post_date) VALUES (%d, %s, %s, %s, %s, %s, %s)', $id, $type, $status, $title, '', $text, '2026-01-' . sprintf('%02d', $id % 28 + 1)));
    foreach ($fields as $name => $value) {
        $wpdb->exec($wpdb->prepare('INSERT INTO wp_postmeta VALUES (%d, %s, %s)', $id, $name, $value));
    }
};
$shown = function ($film) { return "img[contains(@src, '" . basename(AAT_Film_Stills::frames(array($film))[$film]['url']) . "')]"; };
$band = function ($page, $slug, $what = 'name') use ($texts, $has) { return $texts($page, "//section[{$has("is-$slug")}]//span[{$has("llv-band__$what")}]"); };
list($html, $page) = $draw('tt0120338');
$check($page->query("//section[{$has('is-stories')} or {$has('is-fact')}]")->length === 0, 'Without a review and a fact there is no such part');

// Reviews: of this film, or of the films of a person, with the score. A draft is not there.
$write(4711, 'review', 'Titanic', '', array('_lunara_imdb_title_id' => 'tt0120338'));
$write(4712, 'review', 'Sophie', '', array('_lunara_imdb_title_id' => 'tt0084707'));
$write(4713, 'review', 'Kramer', '', array('_lunara_imdb_title_id' => 'tt0079417'), 'draft');
Academy_Awards_Table::$scores = array(4711 => '4.5 / 5', 4712 => '5 / 5');
list(, $page) = $draw('tt0120338');
$check($band($page, 'stories') === array('The review') && $band($page, 'stories', 'more') === array('4.5 / 5') && $page->query("//section[{$has('is-stories')}]//a[@href='https://example.test/reviews/4711/']//" . $shown('tt0120338'))->length === 1, 'The review with its score and a scene: ' . json_encode($band($page, 'stories')));
list(, $page) = $draw('nm0000658');
$check($band($page, 'stories') === array("Sophie's Choice") && $band($page, 'stories', 'more') === array('5 / 5'), 'The reviews of the films of a person: ' . json_encode($band($page, 'stories')));

// A Debrief that names this film shows a scene of the film that it is about.
Academy_Awards_Table::$debriefs['tt0120338'] = array(array('review_id' => 4712, 'title' => 'The last dance', 'url' => 'https://example.test/reviews/4712/', 'role' => 'theme_echo', 'role_label' => 'Theme Echo', 'reason' => 'Two memories', 'date' => ''));
list(, $page) = $draw('tt0120338');
$check($band($page, 'stories') === array('The review', 'The last dance') && $band($page, 'stories', 'more')[1] === 'Debrief, Theme Echo' && $page->query("//section[{$has('is-stories')}]//a[@href='https://example.test/reviews/4712/']//" . $shown('tt0084707'))->length === 1, 'A Debrief: ' . json_encode($band($page, 'stories')));

// Facts: the whole sentence, and a picture of every film and person that it names, in its order.
$record = 'Ben-Hur (1959), Titanic (1997), and The Lord of the Rings: The Return of the King (2003) share the record for most wins by a single film with 11 Oscars each.';
$write(31338, 'oscar_fact', 'Ben-Hur (1959), Titanic (1997), and *The Lord of the Rings: The Return…', "<p>$record</p>");
$write(31308, 'oscar_fact', 'Katharine Hepburn holds the record…', "<p>Katharine Hepburn holds the record for the most acting wins with four Best Actress Oscars for Morning Glory, Guess Who\u{2019}s Coming to Dinner, The Lion in Winter, and On Golden Pond.</p>");
$write(31313, 'oscar_fact', 'Pierre Boulle won…', '<p>Pierre Boulle won Best Adapted Screenplay for <em>The Bridge on the River Kwai</em> (1957) despite the fact that he did not write the script.</p>');
$write(31332, 'oscar_fact', 'Rita Moreno…', '<p>Rita Moreno was the first Latina to win an Oscar, winning Best Supporting Actress for West Side Story in 1962.</p>');
$write(31353, 'oscar_fact', 'Grand Hotel…', '<p>Grand Hotel (1932) is the only film in Oscar history to win Best Picture without being nominated in any other category.</p>');
$write(31352, 'oscar_fact', 'Wings…', '<p>Wings (1927) is older than The Good Earthlings. She is no film here.</p>');
$write(31355, 'oscar_fact', 'Two films', '<p>West Side Story is the name of two films.</p>');
$write(31339, 'oscar_fact', 'A draft', '<p>Titanic (1997) is a draft.</p>', array(), 'draft');
$fact = function ($id) use ($draw, $texts, $band, $has) {
    $page = $draw($id)[1];
    return array($texts($page, "//section[{$has('is-fact')}]/h2"), $band($page, 'fact'));
};
$three = array('Ben-Hur', 'Titanic', 'The Lord of the Rings: The Return of the King');
foreach (array(
    'tt0120338' => array(array($record), $three), // Titanic of 1997, and not the one of 1953.
    'tt0046435' => array(array(), array()),
    'tt0052618' => array(array($record), $three),
    'tt0050212' => array(array('Pierre Boulle won Best Adapted Screenplay for The Bridge on the River Kwai (1957) despite the fact that he did not write the script.'), array('Pierre Boulle', 'The Bridge on the River Kwai')),
    'tt0052654' => array(array(), array()), // The Bridge
    'tt0089881' => array(array(), array()), // Ran, a part of "Grand Hotel"
    'tt0055614' => array(array('Rita Moreno was the first Latina to win an Oscar, winning Best Supporting Actress for West Side Story in 1962.'), array('Rita Moreno', 'West Side Story')),
    'tt3581652' => array(array(), array()), // West Side Story of 2021
    'tt0018578' => array(array('Wings (1927) is older than The Good Earthlings. She is no film here.'), array()), // Not "The Good Earth", and not "She".
    'tt0026983' => array(array(), array()), // She
    'tt0022958' => array(array('Grand Hotel (1932) is the only film in Oscar history to win Best Picture without being nominated in any other category.'), array()), // Its own scene stands on the stage already.
) as $id => $expected) {
    $found = $fact($id);
    $check($found[0] === $expected[0] && !array_diff($found[1], $expected[1]) && ($expected[1] === array() || count($found[1]) > 1), "$id has the facts that name it: " . json_encode($found, JSON_UNESCAPED_UNICODE));
}
list($said, $named) = $fact('nm0000031');
$check(count($said) === 1 && in_array("Guess Who's Coming to Dinner", $named, true) && in_array('On Golden Pond', $named, true), 'The films of a fact, also with the apostrophe of a book: ' . json_encode($named));

// Picks: of this film or this person, with the picture of the pick. An old film with the same name has none.
$write(31462, 'lunara_oscar_pick', 'Best Picture', '<p>A long text that praises Titanic (1997) and Meryl Streep.</p>', array('_lunara_pick_film' => 'One Battle after Another', '_lunara_pick_ceremony_year' => '2026', '_thumbnail_id' => '777'));
$write(31463, 'lunara_oscar_pick', 'Best Director', '', array('_lunara_pick_film' => 'Titanic', '_lunara_pick_person' => 'Paul Thomas Anderson', '_lunara_pick_ceremony_year' => '2027'));
$write(31464, 'lunara_oscar_pick', 'Best Actor', '', array('_lunara_pick_oscar_entity_url' => 'https://example.test/oscars/name/nm0000040/', '_lunara_pick_ceremony_year' => '2026'));
$picks = function ($id) use ($draw, $band) { $page = $draw($id)[1]; return array_values(array_intersect_key($band($page, 'stories'), preg_grep('/^Oscar pick$/', $band($page, 'stories', 'more')))); };
$check($picks('tt30144839') === array('Best Picture') && $draw('tt30144839')[1]->query("//section[{$has('is-stories')}]//img[contains(@src, '/media/777.jpg')]")->length === 1, 'The pick for a film, with its own picture: ' . json_encode($picks('tt30144839')));
$check($picks('tt0120338') === array(), 'The text of a pick and a new film with the same name do not count for an old film');
$check($picks('nm0000759') === array('Best Director') && $picks('nm0000658') === array('Best Picture') && $picks('nm0000040') === array('Best Actor'), 'A pick for a person: with the field, the text or the address');

/* ---- The parts of the page, for the theme ------------------------------------- */

$check(array_keys(AAT_Entity_Page::sections(AAT_Entity_Page::page('film', 'tt0120338'))) === array('stage', 'people', 'duels', 'facts', 'together', 'stories', 'onward', 'pictures'), 'The parts in their order');

/* ---- The weeks before the night, and a page without any picture --------------- */

$next = aat_test_nominations();
$GLOBALS['options']['aat_dataset_stamp'] = 'nominations';
list(, $page) = $draw('tt30144839');
$check($page->query('//div[@data-llv-nom]')->length === 2 * count($rows['tt30144839']), 'The new nominations stand beside those of the year before');
$open = $texts($page, "//div[@data-llv-nom][.//p[{$has('llv-nom__result')} and contains(., '2026')]]//p[{$has('llv-nom__fact')}]");
$check(count($open) > 5 && array_unique($open) === array('The winner is not known yet.'), 'An open race says so: ' . json_encode($open));
$due = $page->query("//li[{$has('is-due')}]")->length;
$check($due === count($open) && $page->query("//li[{$has('is-lost')}]")->length < count($rows['tt30144839']) && $page->query("//div[{$has('llv-nom__race')} and {$has('is-due')}]")->length === $due, "Nobody has lost an open race: $due of " . count($open));
// Leonardo DiCaprio won years ago. A visitor of these weeks wants to see the new nomination.
list(, $page) = $draw('nm0000138');
$check($texts($page, "//div[@data-llv-nom and not(@hidden)]//p[{$has('llv-nom__result')}]") === array('Nominated, 2026'), 'A person opens with the open race');
$tally = function ($id) use ($draw, $texts, $has) { return $texts($draw($id)[1], "//p[{$has('llv-show__tally')}]")[0]; };
$check(strpos($tally('nm3154303'), 'nominations, no Oscar yet') !== false, 'Timoth\u{E9}e Chalamet can still win: ' . $tally('nm3154303'));
foreach (array('wp_aat_award_nominees', 'wp_aat_award_facts', 'wp_academy_awards') as $table) {
    $GLOBALS['wpdb']->exec("UPDATE $table SET winner = 0 WHERE ceremony = $next - 1");
}
$GLOBALS['options']['aat_dataset_stamp'] = 'nominations only';
$check(strpos($tally('tt31193180'), 'nominations, the night is still to come') !== false, 'A film with open races alone: ' . $tally('tt31193180'));

Academy_Awards_Table::$posters = Academy_Awards_Table::$portraits = array();
$GLOBALS['options'][AAT_Film_Stills::STILLS] = array();
$GLOBALS['options']['aat_dataset_stamp'] = 'no pictures';
array_map(array('AAT_Ledger_Media', 'forget'), array_column($entities, 'entity_id'));
$chosen = $scenes + (array) require AAT_PLUGIN_DIR . 'data/film-stills.php';
$bare = function ($row) use ($races, $chosen) { // A race of 3 or more, and nobody chose a scene for one of its films.
    $films = array_merge(...array_column($races[$row['ceremony'] . '/' . $row['slug']], 'films'));
    return count($films) > 2 && !array_intersect_key($chosen, array_flip($films));
};
$plain = key(array_filter($rows, function ($mine, $id) use ($bare) { return $id[0] === 't' && array_filter($mine, $bare) === $mine; }, ARRAY_FILTER_USE_BOTH));
list(, $page) = $draw($plain);
$check($page->query('//img')->length === 0 && $page->query("//section[@data-ledger-show and {$has('is-bare')}]")->length === 1 && $page->query("//*[{$has('llv-band__picture')}]")->length === 0, "Without a picture $plain has words alone, and no empty frame");
$check($page->query("//ul[{$has('llv-band-also')}]/li")->length > 1, 'The nominees of the race stand there as words');

echo "Entity pages passed: $checks checks. " . json_encode($totals) . "\n";
