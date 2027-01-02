<?php
/**
 * The page of one ceremony, for all of them, over the bundled dataset: the page holds
 * every nomination of the ledger once, the stage holds every race that has a picture, no two
 * pictures share a place, no frame is empty, and what the sentences say agrees with the rows.
 *
 * Run: php tests/ledger-ceremony-runtime.php
 */
require __DIR__ . '/ledger-sqlite-fixture.php';
require dirname(__DIR__) . '/includes/class-aat-ledger-live.php';
require dirname(__DIR__) . '/includes/class-aat-ceremony-page.php';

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

/** Draws a ceremony and returns array(html, DOMXPath). */
$draw = function ($number, $query = array()) {
    $GLOBALS['query_vars'] = array('aat_hub' => 'ceremony', 'aat_hub_id' => (string) $number);
    $GLOBALS['status'] = 200;
    $GLOBALS['nocache'] = false;
    $_GET = $query;
    $html = AAT_Ceremony_Page::render();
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
$style = function ($node, $name) { return preg_match('/--' . $name . ':(-?[\d.]+)/', $node->getAttribute('style'), $m) ? (float) $m[1] : null; };

/* ---- Every ceremony ------------------------------------------------------- */

// Every film has a poster, but Swan Song (1992) and these of 1998: a nominee, a winner, and all the animated short films.
$bare = array('tt0105506', 'tt0189186', 'tt0176018', 'tt0179011', 'tt0188478', 'tt0188723', 'tt0188913', 'tt0189205');
foreach ($GLOBALS['wpdb']->get_results("SELECT entity_id FROM wp_aat_entities WHERE entity_type = 'title'") as $index => $film) {
    Academy_Awards_Table::$posters += in_array($film['entity_id'], $bare, true) ? array() : array($film['entity_id'] => $index + 1);
}
// These people have a portrait: the first 3 were nominated for no film, and the last one directed Swan Song, which has no poster.
Academy_Awards_Table::$portraits = array('nm0267868' => 1, 'nm0547938' => 2, 'nm0059106' => 3, 'nm0000110' => 4);

// On the site the first awards for a film in another language name the film in the row of names too.
$GLOBALS['wpdb']->exec("UPDATE wp_academy_awards SET name = film, nominees = film, nominee_ids = film_id WHERE ceremony < 29 AND film <> '' AND canonical_category IN ('INTERNATIONAL FEATURE FILM', 'SPECIAL FOREIGN LANGUAGE FILM AWARD')");
$rows = array();
foreach ($GLOBALS['wpdb']->get_results('SELECT f.ceremony, f.category_slug, f.winner, c.award_class FROM wp_aat_award_facts f INNER JOIN wp_aat_categories c ON c.category_slug = f.category_slug ORDER BY f.id') as $row) {
    $rows[(int) $row['ceremony']][] = $row;
}
$last = Academy_Awards_Table::get_instance()->get_max_ceremony();
$check($last >= 98 && count($rows) === $last, 'The ledger holds every ceremony');
$ties = $open = 0;
// A row that is no nomination: an honor, a write-in candidate, a title that was withdrawn, a list from before the vote.
$counted = "class NOT IN ('Special', 'SciTech') AND NOT (canonical_category = 'INTERNATIONAL FEATURE FILM' AND ceremony < 29) AND (winner = 1 OR note NOT LIKE '%NOT AN OFFICIAL NOMINATION%')";
$tally = array();
foreach ($GLOBALS['wpdb']->get_results("SELECT ceremony, film_id, winner FROM wp_academy_awards WHERE $counted") as $row) {
    foreach (preg_split('/\s*[|,]\s*/', trim($row['film_id']), -1, PREG_SPLIT_NO_EMPTY) as $id) {
        $count = $tally[(int) $row['ceremony']][$id] ?? array(0, 0);
        $tally[(int) $row['ceremony']][$id] = array($count[0] + 1, $count[1] + (int) $row['winner']);
    }
}
$facts = array();
foreach ($GLOBALS['wpdb']->get_results("SELECT ceremony, detail, citation FROM wp_academy_awards WHERE class <> 'Acting' AND (detail <> '' OR citation <> '')") as $row) {
    $facts[(int) $row['ceremony']][] = $row;
}
$flat = function ($text) { return preg_replace('/[^\p{L}\p{N}]+/u', '', html_entity_decode((string) $text, ENT_QUOTES | ENT_HTML5, 'UTF-8')); };
foreach ($rows as $number => $records) {
    $queries = $GLOBALS['wpdb']->queries;
    list($html, $page) = $draw($number);
    $check($GLOBALS['status'] === 200 && !$GLOBALS['nocache'], "Ceremony $number can be stored");
    $check($GLOBALS['wpdb']->queries - $queries <= 30, "Ceremony $number asks the database few questions: " . ($GLOBALS['wpdb']->queries - $queries));
    $check(strlen(gzencode($html)) < 40000, "Ceremony $number is a light page");

    // The record: every row of the ledger once, every winner marked.
    $races = '//div[@data-llv-part="races"]';
    $check($page->query("$races//li[{$has('llv-entry')}]")->length === count($records), "Ceremony $number: every nomination and every honor stands in the record once");
    $won = array_filter($records, function ($row) { return $row['winner']; });
    $check($page->query("$races//li[{$has('llv-entry')} and {$has('is-won')}]")->length === count($won), "Ceremony $number: every winner is marked");
    $ids = $texts($page, '//@id');
    $check($ids === array_unique($ids), "Ceremony $number: an address belongs to one place");
    // The pages of films and people link to every category of the ledger by its name.
    foreach (array_unique(array_column($records, 'category_slug')) as $slug) {
        $check(in_array('ceremony-category-' . $slug, $ids, true), "Ceremony $number: the address of $slug exists");
    }

    // The line below a name says something new.
    foreach ($page->query("//*[{$has('llv-night__second')} or {$has('llv-fold__second')} or {$has('llv-entry__second')}]") as $second) {
        $name = implode('', $texts($page, "preceding-sibling::*[1]//text()[not(parent::*[{$has('llv-entry__mark')}])]", $second));
        $check($flat($name) !== '' && $flat($name) !== $flat($second->textContent), "Ceremony $number: a line says its name again: $name");
    }

    // By film: the same nominations a second time.
    $films = array_sum(array_map(function ($film) use ($page, $has) { return $page->query(".//span[{$has('llv-film__marks')}]/i", $film)->length; }, iterator_to_array($page->query("//a[{$has('llv-film')}]"))));
    $films += $page->query("//ul[{$has('llv-singles')}]/li")->length;
    $night = AAT_Ceremony_Page::night($number);
    $check($films > 0 && $films === array_sum(array_column($night['films'], 'nominations')), "Ceremony $number: the films hold all their nominations");
    foreach ($tally[$number] as $id => $count) {
        $film = $night['films'][$id] ?? null;
        $check($film !== null && array($film['nominations'], $film['wins']) === $count, "Ceremony $number: $id has the nominations that the Academy counts");
    }

    // The record leaves out nothing that the ledger knows about a row, and every award leads to its page.
    $record = $flat(implode(' ', $texts($page, $races)));
    foreach ($facts[$number] ?? array() as $row) {
        foreach (array_filter(array_merge(explode('|', $row['detail']), array($row['citation']))) as $fact) {
            $check(strpos($record, $flat($fact)) !== false, "Ceremony $number: the record holds \"$fact\"");
        }
    }
    foreach (array('ceremony-honorary', 'ceremony-science') as $line) {
        foreach ($page->query("//details[@id='$line']//li") as $honor) {
            $check($page->query('.//a[contains(@href, "/category/")]', $honor)->length === 1, "Ceremony $number: an honor leads to the page of its award: " . trim($honor->textContent));
        }
    }

    // The stage: one scene for each race that has a picture, and one place for each picture.
    $steps = $page->query('//*[@data-llv-step]');
    $folds = array_filter($ids, function ($id) use ($page, $has) { return strpos($id, 'ceremony-category-') === 0 && $page->query("//details[@id=\"$id\"]")->length === 1; });
    $check($steps->length === count($folds) - ($number === 71 ? 1 : 0) && $page->query('//template')->length === $steps->length, "Ceremony $number: every race of the record is on the stage");
    $check($page->query("//span[{$has('llv-plate')} and not(img)] | //li[{$has('llv-cast__tile')} and not(.//img)]")->length === 0, "Ceremony $number: no frame is empty");
    foreach ($steps as $index => $step) {
        $scene = $page->query('../template', $step)->item(0);
        $where = "Ceremony $number, " . $step->getAttribute('title');
        $tiles = iterator_to_array($page->query(".//li[{$has('llv-cast__tile')}]", $scene));
        $winners = array_filter($tiles, function ($tile) use ($has, $page) { return strpos($tile->getAttribute('class'), 'is-won') !== false; });
        $check(array_keys($winners) === array_keys(array_values($winners)), "$where: the winner comes first");
        $check($page->query("./ol[{$has('is-open')}]", $scene)->length === ($winners ? 0 : 1), "$where: the nominees stay side by side when no picture can come forward");
        $open += $winners ? 0 : 1;
        $ties += count($winners) > 1 ? 1 : 0;
        $places = array_map(function ($tile) use ($style) {
            return $style($tile, 'side') === null ? 'middle ' . $style($tile, 'at') . ' ' . $style($tile, 'line') : implode(' ', array($style($tile, 'side'), $style($tile, 'column'), $style($tile, 'row')));
        }, $tiles);
        $check($places === array_unique($places), "$where: every picture has a place of its own");
        $orders = array_map(function ($tile) use ($style) { return (int) $style($tile, 'order'); }, $tiles);
        sort($orders);
        $check($orders === range(0, count($tiles) - 1), "$where: the nominees can stand side by side");
        $keys = array_map(function ($tile) { return $tile->getAttribute('data-llv-tile'); }, $tiles);
        $check(!in_array('', $keys, true) && $keys === array_unique($keys), "$where: the script can tell the pictures apart");
        $check($page->query('.//img[@src or @srcset]', $scene)->length === 0, "$where: a scene that waits loads nothing");
        $check($texts($page, ".//p[{$has('llv-night__winner')}]", $scene)[0] !== '', "$where: the winner has a name");
        $check($page->query('.//a[@href=""]', $scene)->length === 0, "$where: no link is empty");
    }
    $check($page->query('//*[@data-llv-scene]//img[not(@src)]')->length === 0, "Ceremony $number: the first scene shows its pictures without the script");

    // Every year stands in the row, and this one is marked.
    $check($page->query('//ol[@data-llv-time]//a')->length === $last && $texts($page, '//ol[@data-llv-time]//a[@aria-current="page"]') === array(AAT_Ceremony_Page::night($number)['year']), "Ceremony $number: the row of years stands at this year");
    $check($page->query("//a[{$has('llv-exit')}]")->length === ($number === 1 || $number === $last ? 1 : 2), "Ceremony $number: the years beside it are one step away");
    foreach ($texts($page, '//p') as $sentence) {
        $check(preg_match('/ [,;:]| \.(?!\.)|\(\)|&amp;|NOTE:|\|/', $sentence) === 0, "Ceremony $number: a sentence is not clean: $sentence");
    }
}
$check($ties === 9, "The ledger holds 9 shared wins, the stage shows $ties");
$check($open === 1, "1 winner has no picture, but $open races stay without a winner in the middle");

/* ---- What it says --------------------------------------------------------- */

$say = function ($number, $race = 0) use ($draw, $texts, $has) {
    list(, $page) = $draw($number);
    $scene = $page->query('//template')->item($race);
    if (!$scene) {
        return null;
    }
    return array(
        'dek' => $texts($page, "//p[{$has('llv-dek')}]")[0],
        'race' => $texts($page, ".//h2[{$has('llv-night__race')}]", $scene)[0],
        'winner' => $texts($page, ".//p[{$has('llv-night__winner')}]", $scene)[0],
        'second' => $texts($page, ".//p[{$has('llv-night__second')}]", $scene)[0] ?? '',
        'fact' => $texts($page, ".//p[{$has('llv-night__fact')}]", $scene)[0] ?? '',
        'others' => $texts($page, ".//p[{$has('llv-night__others')}]", $scene)[0] ?? '',
        'tiles' => $page->query(".//li[{$has('llv-cast__tile')}]", $scene)->length,
        'pictures' => array_map(function ($img) { return $img->getAttribute('data-llv-picture'); }, iterator_to_array($page->query('.//img', $scene))),
        'below' => $texts($page, ".//span[{$has('llv-cast__film')}]", $scene),
    );
};
$titanic = $say(70);
$check($titanic['dek'] === 'The films of 1997. Titanic led with 14 nominations and 11 wins.', $titanic['dek']);
$check($titanic['race'] === 'Best Picture' && $titanic['winner'] === 'Titanic' && $titanic['fact'] === '11 wins from 14 nominations.', json_encode($titanic));
$check(strpos($titanic['others'], 'Also nominated: ') === 0 && $titanic['tiles'] === 5, $titanic['others']);
$nicholson = $say(70, 2);
$check($nicholson['winner'] === 'Jack Nicholson' && $nicholson['second'] === 'As Good as It Gets, as Melvin Udall' && $nicholson['fact'] === '2 earlier wins from 10 earlier nominations.', json_encode($nicholson));
$shared = array_values(array_filter(array_map(function ($race) use ($say) { return $say(41, $race); }, range(0, 6)), function ($scene) { return $scene['race'] === 'Best Actress'; }))[0];
$check($shared['fact'] === 'A tie.' && strpos($shared['winner'], ' and ') !== false && $shared['others'] !== '', json_encode($shared));
/** The scene of a race by its name, or null when the stage does not hold it. */
$scene = function ($number, $name) use ($say) {
    for ($race = 0; ($found = $say($number, $race)) !== null && strcasecmp($found['race'], $name) !== 0; $race++);
    return $found;
};
// Without a picture there is no frame: the words hold the name. Without any picture the race stands in the record only.
$victor = $scene(71, 'Short Film (Live Action)');
$check($victor['tiles'] === 4 && strpos($victor['others'], 'Also nominated: Victor, ') === 0, json_encode($victor));
$swan = $scene(65, 'Short Film (Live Action)');
$check(in_array('nm0000110', $swan['pictures'], true) && $swan['below'] === array('Kenneth Branagh'), 'A film without a poster has the portrait of its nominee, with the name, and never the poster of another film: ' . json_encode($swan));
$personals = $scene(71, 'Documentary (Short Subject)');
$check($personals['tiles'] === 2 && strpos($personals['winner'], 'The Personals') === 0, json_encode($personals));
$check($scene(71, 'Short Film (Animated)') === null && strpos(implode(' ', $texts($draw(71)[1], '//details[@id="ceremony-category-short-film-animated"]')), 'Bunny') !== false, 'A race without pictures stands in the record');
// 14 nominees of the first years were nominated for no film. A film that they worked on stands there, and W. J. Reiter made none that the ledger knows.
$assistants = $scene(6, 'Assistant Director');
$check($assistants['tiles'] === 17 && in_array('tt0034248', $assistants['pictures'], true) && strpos($assistants['others'], 'Also nominated: W. J. Reiter, ') === 0, json_encode($assistants));
$check(in_array('tt0021549', $scene(4, 'Sound Recording')['pictures'], true) && in_array('tt0018037', $scene(1, 'Visual Effects')['pictures'], true), 'Nugent Slaughter has The Jazz Singer, and a company without a number Whoopee!');
// What the Academy counts. The Godfather lost its 11th nomination, and Bette Davis was a write-in candidate in 1934.
$check($say(45)['dek'] === 'The films of 1972. Cabaret and The Godfather led with 10 nominations each. Cabaret won the most Oscars: 8.', $say(45)['dek']);
$check($scene(8, 'Best Actress')['winner'] === 'Bette Davis' && $scene(8, 'Best Actress')['fact'] === 'Nominated for the first time.', json_encode($scene(8, 'Best Actress')));
$check($scene(8, 'Cinematography')['fact'] === 'Won as a write-in candidate.', json_encode($scene(8, 'Cinematography')));
$check($say(2)['fact'] === 'Only the winners were announced that year.' && strpos($say(2)['others'], 'Not official nominees: ') === 0, json_encode($say(2)));
$check($say(2)['dek'] === 'The films of 1928/29. No film won more than 1 Oscar.', $say(2)['dek']);
$check($scene(6, 'Best Director')['fact'] === '1 earlier win.', json_encode($scene(6, 'Best Director')));
// A Special Achievement Award is an Oscar, and no nomination.
$check(strpos($say(54)['dek'], 'Raiders of the Lost Ark won the most Oscars: 5.') !== false, $say(54)['dek']);
$check(in_array('4 wins from 8 nominations, and a Special Achievement Award', $texts($draw(54)[1], "//span[{$has('llv-film__count')}]"), true), 'By film the special award stands beside the nominations');
// The words name what the Oscar was for, and everybody who was nominated.
$check($scene(73, 'Best Director')['second'] === 'Traffic', json_encode($scene(73, 'Best Director')));
$check($scene(15, 'Music (Original Song)')['second'] === 'Irving Berlin, for Holiday Inn', json_encode($scene(15, 'Music (Original Song)')));
$check(strpos($scene(51, 'Best Director')['others'], 'Buck Henry') !== false, json_encode($scene(51, 'Best Director')));
// An honorary award had no nominees. A film that comes back a year later has another nomination, but not that night.
$check($scene(24, 'International Feature Film')['fact'] === 'An honorary award, without nominees.', json_encode($scene(24, 'International Feature Film')));
$check($scene(34, 'International Feature Film')['fact'] === 'Its only nomination that night.', json_encode($scene(34, 'International Feature Film')));
$lines = $texts($draw(6)[1], "//details[@id='ceremony-category-assistant-director']/summary//span[{$has('llv-fold__second')}]");
$check($lines === array('7 winners'), json_encode($lines));
// In 1939 the Thalberg award had 7 nominees, and 1 of them holds it.
$lines = $texts($draw(11)[1], "//details[@id='ceremony-honorary']/summary//span[{$has('llv-fold__lead')} or {$has('llv-fold__second')}]");
$check($lines[0] === '7 awards' && strpos($lines[1], 'Hal B. Wallis') !== false && strpos($lines[1], 'Zanuck') === false, json_encode($lines));

$first = $say(1);
$check(strpos($first['dek'], 'The films of 1927/28.') === 0, $first['dek']);
$check(strpos(implode(' ', $texts($draw(1)[1], "//span[{$has('llv-fold__lead')}]")), 'Paramount Famous Lasky') === false, 'A company has the name that the Academy printed');

// A write-in candidate had votes and no nomination: the Academy says so, and so does the page.
$written = array_values(array_filter(array_map(function ($race) use ($say) { return $say(7, $race); }, range(0, 6)), function ($scene) { return $scene['race'] === 'Best Actress'; }))[0];
$check($written['winner'] === 'Claudette Colbert' && strpos($written['others'], 'Bette Davis') === false && $written['tiles'] === 4, json_encode($written));
list(, $page) = $draw(7);
$davis = $texts($page, "//details[@id='ceremony-category-actress-in-a-leading-role']//li[contains(., 'Bette Davis')]//p[{$has('llv-entry__note')}]");
$check($davis === array('Came in 3rd. This is not an official nomination. Write-in candidate.'), json_encode($davis));

/* ---- The honors ----------------------------------------------------------- */

list($html, $page) = $draw(70);
$science = count(array_filter($rows[70], function ($row) { return $row['award_class'] === 'SciTech'; }));
$check($science > 9 && $texts($page, '//details[@id="ceremony-science"]/summary') === array("$science scientific and technical awards"), 'The scientific awards are one line');
$honor = $page->query('//li[@id="ceremony-category-honorary-award"]')->item(0);
$check($honor && $page->query('ancestor::details[@id="ceremony-honorary"]', $honor)->length === 1 && $texts($page, ".//span[{$has('llv-entry__mark')}]", $honor) === array(), 'An honorary award stands in its line and did not win a race');

/* ---- The request ---------------------------------------------------------- */

list($html, $page) = $draw(98, array('ledger' => 'full'));
$check($page->query('//div[@data-llv-part="races"]//details[not(@open)]')->length === 0 && $page->query('//div[@data-llv-part="races"]//details')->length > 20, '?ledger=full opens every race');
$check($draw(98)[1]->query('//details[@open]')->length === 0, 'Without it every race is closed');
ob_start();
AAT_Ceremony_Page::head();
$head = ob_get_clean();
$check(strpos($head, '<link rel="canonical" href="https://example.test/oscars/ceremony/98/" />') !== false && preg_match('/<meta name="description" content="The films of 2025\. [^"]{20,180}" \/>/', $head) === 1, $head);
$check(strpos($draw(98)[0], 'data-ceremony=') === false && strpos($draw(98, array('view' => 'table'))[0], '<table data-ceremony="98">') !== false, '?view=table adds the sortable table');
$check(preg_match('~href="[^"]*/oscars/ceremony/98/\?view=table#ceremony-table">Open as a table<~', $draw(98)[0]) === 1, 'The page has a link to its sortable table');
foreach (array('0', (string) ($last + 1), '999', 'abc') as $unknown) {
    list($html, $page) = $draw($unknown);
    $check($GLOBALS['status'] === 404 && $GLOBALS['nocache'] && strpos($html, 'This ceremony is not in the ledger') !== false && strpos($html, 'llv-night') === false, "Ceremony $unknown is a 404 that nothing stores");
    $check($page->query("//a[{$has('llv-button')} and not(span)]")->length === 0, 'The words of a gold button stand in a span: the theme makes the text of a link gold');
    $nights = array_map(function ($link) { return (int) preg_replace('~^https://example\.test/oscars/ceremony/(\d+)/$~', '$1', $link->getAttribute('href')); }, iterator_to_array($page->query("//li[{$has('llv-shelf__item')}]/a[.//img]")));
    $check($nights === range($last, $last - 11), "Ceremony $unknown leads on to the last 12 nights, with a poster of each: " . implode(', ', $nights));
}
ob_start();
AAT_Ceremony_Page::head();
$check(ob_get_clean() === '', 'An unknown ceremony has no canonical address');
Academy_Awards_Table::$last = 0;
$check(strpos($draw(98)[0], 'llv-night') !== false && $GLOBALS['status'] === 200, 'A database that cannot name the last ceremony makes no page a 404');
Academy_Awards_Table::$last = null;
$tags = array('og:title' => 'x');
$draw(97);
$check(AAT_Ceremony_Page::share_tags($tags)['og:title'] === '97th Academy Awards (2024)', 'A shared link names the ceremony');
$GLOBALS['query_vars'] = array('aat_hub' => 'category', 'aat_hub_id' => 'best-picture');
$check(AAT_Ceremony_Page::share_tags($tags) === $tags, 'Another page keeps its own words');

/* ---- What the site adds --------------------------------------------------- */

$check(strpos($draw(97)[0], 'llv-guide') === false && strpos($draw(97)[0], 'llv-shelf') === false, 'Without a text and without reviews nothing stands there');
Academy_Awards_Table::$guides[97] = array('headline' => 'The night of <Anora>', 'dek' => 'A short night.', 'body' => "One.\n\nTwo & three.", 'source_notes' => 'SECRET NOTE', 'source_hash' => 'SECRET HASH', 'reviewed_by' => 'SECRET USER');
Academy_Awards_Table::$reviews['tt28607951'] = 4711;
list($html, $page) = $draw(97);
$check($texts($page, "//section[{$has('llv-guide')}]//p") === array('A short night.', 'One.', 'Two & three.') && strpos($html, 'The night of &lt;Anora&gt;') !== false, 'An approved text stands on the page');
$check(strpos($html, 'SECRET') === false, 'The notes behind an approved text stay private');
Academy_Awards_Table::$guides[97]['headline'] = '97th Academy Awards: a short night.';
$check($texts($draw(97)[1], "//section[{$has('llv-guide')}]//p") === array('One.', 'Two & three.'), 'A line that the headline already holds does not stand below it again');
$check($texts($page, "//ul[{$has('llv-shelf')}]//a/@href") === array('https://example.test/reviews/4711/'), 'A film with a review leads to it');

/* ---- The weeks before the night ------------------------------------------- */

$next = aat_test_nominations();
list($html, $page) = $draw($next);
$check($page->query("//*[{$has('is-won')}]")->length === 0 && strpos($html, 'No winner yet') !== false, 'Before the night nobody has won');
$check($texts($page, "//p[{$has('llv-dek')}]") === array('The films of 2026. Sinners led with 16 nominations.'), json_encode($texts($page, "//p[{$has('llv-dek')}]")));
$check($page->query("//*[@data-llv-scene]/ol[{$has('is-open')}]/li")->length === 10, 'The nominees stand side by side, also without the script');
$check(strpos($say($next)['others'], 'Nominated: ') === 0 && $say($next)['fact'] === '', json_encode($say($next)));
$check($page->query('//*[@data-llv-step][contains(@title, ": no winner yet")]')->length === $page->query('//*[@data-llv-step]')->length, 'The row of pictures says it too');
$check($page->query('//*[@data-llv-steps]/li/a//img')->length === $page->query('//*[@data-llv-step]')->length, 'Each race has the picture of a nominee there');
$night = AAT_Ceremony_Page::night($next);
foreach ($night['races'] as &$race) {
    foreach ($race['nominees'] as &$nominee) {
        $nominee['picture'] = '';
    }
    unset($nominee);
}
unset($race);
$stage = new ReflectionMethod('AAT_Ceremony_Page', 'stage');
$stage->setAccessible(true);
$check($stage->invoke(null, $night) === '', 'While nobody has a picture there is no stage');

echo "Ceremony pages passed: $checks checks.\n";
