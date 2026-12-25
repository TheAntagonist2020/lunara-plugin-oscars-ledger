<?php
/**
 * The page of one ceremony, for all of them, over the bundled dataset: the page holds
 * every nomination of the ledger once, the stage holds every race, no two pictures share
 * a place, and what the sentences say agrees with the rows.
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

$rows = array();
foreach ($GLOBALS['wpdb']->get_results('SELECT f.ceremony, f.category_slug, f.winner, c.award_class FROM wp_aat_award_facts f INNER JOIN wp_aat_categories c ON c.category_slug = f.category_slug ORDER BY f.id') as $row) {
    $rows[(int) $row['ceremony']][] = $row;
}
$last = Academy_Awards_Table::get_instance()->get_max_ceremony();
$check($last >= 98 && count($rows) === $last, 'The ledger holds every ceremony');
$ties = 0;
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

    // By film: the same nominations a second time.
    $films = array_sum(array_map(function ($film) use ($page, $has) { return $page->query(".//span[{$has('llv-film__marks')}]/i", $film)->length; }, iterator_to_array($page->query("//a[{$has('llv-film')}]"))));
    $films += $page->query("//ul[{$has('llv-singles')}]/li")->length;
    $check($films > 0 && $films === array_sum(array_column(AAT_Ceremony_Page::night($number)['films'], 'nominations')), "Ceremony $number: the films hold all their nominations");

    // The stage: one scene for each race, and one place for each picture.
    $steps = $page->query('//*[@data-llv-step]');
    $folds = array_filter($ids, function ($id) use ($page, $has) { return strpos($id, 'ceremony-category-') === 0 && $page->query("//details[@id=\"$id\"]")->length === 1; });
    $check($steps->length === count($folds) && $page->query('//template')->length === $steps->length, "Ceremony $number: every race of the record is on the stage");
    foreach ($steps as $index => $step) {
        $scene = $page->query('../template', $step)->item(0);
        $where = "Ceremony $number, " . $step->getAttribute('title');
        $tiles = iterator_to_array($page->query(".//li[{$has('llv-cast__tile')}]", $scene));
        $winners = array_filter($tiles, function ($tile) use ($has, $page) { return strpos($tile->getAttribute('class'), 'is-won') !== false; });
        $check(count($winners) >= 1 && array_keys($winners) === range(0, count($winners) - 1), "$where: the winner comes first");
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

/* ---- What it says --------------------------------------------------------- */

$say = function ($number, $race = 0) use ($draw, $texts, $has) {
    list(, $page) = $draw($number);
    $scene = $page->query('//template')->item($race);
    return array(
        'dek' => $texts($page, "//p[{$has('llv-dek')}]")[0],
        'race' => $texts($page, ".//h2[{$has('llv-night__race')}]", $scene)[0],
        'winner' => $texts($page, ".//p[{$has('llv-night__winner')}]", $scene)[0],
        'second' => $texts($page, ".//p[{$has('llv-night__second')}]", $scene)[0] ?? '',
        'fact' => $texts($page, ".//p[{$has('llv-night__fact')}]", $scene)[0] ?? '',
        'others' => $texts($page, ".//p[{$has('llv-night__others')}]", $scene)[0] ?? '',
        'tiles' => $page->query(".//li[{$has('llv-cast__tile')}]", $scene)->length,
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
foreach (array('0', (string) ($last + 1), '999', 'abc') as $unknown) {
    $html = $draw($unknown)[0];
    $check($GLOBALS['status'] === 404 && $GLOBALS['nocache'] && strpos($html, 'This ceremony is not in the ledger') !== false && strpos($html, 'llv-night') === false, "Ceremony $unknown is a 404 that nothing stores");
}
ob_start();
AAT_Ceremony_Page::head();
$check(ob_get_clean() === '', 'An unknown ceremony has no canonical address');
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
$check($texts($page, "//ul[{$has('llv-shelf')}]//a/@href") === array('https://example.test/reviews/4711/'), 'A film with a review leads to it');

echo "Ceremony pages passed: $checks checks.\n";
