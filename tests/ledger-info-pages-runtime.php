<?php
/**
 * The page of all ceremonies and the about page, over the bundled dataset: each year has its
 * Best Picture, a scene of it and a link, the pictures that hold all scenes have a place for each
 * one, and every number and name agrees with the rows of the ledger.
 *
 * Run: php tests/ledger-info-pages-runtime.php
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
$plugin = Academy_Awards_Table::get_instance();

/* ---- The scenes ------------------------------------------------------------- */

$scenes = AAT_Scenes::all();
$winners = $wpdb->get_results("SELECT ceremony, film_entity_id AS id FROM wp_aat_award_facts WHERE category_slug = 'best-picture' AND winner = 1 ORDER BY ceremony, source_award_id");
$check(array_keys($scenes) === array_column($winners, 'id'), 'There is one scene for every Best Picture, in the order of the years');
foreach ($scenes as $film => $scene) {
    $check(preg_match('~^/\w+\.jpg$~', $scene['path']) && $scene['width'] >= 1280 && $scene['height'] >= 535, "$film: a wide picture");
    foreach (array('x', 'y', 'face') as $side) {
        $check($scene[$side] >= 0 && $scene[$side] <= 100, "$film: $side is a place in the picture");
    }
    $check(strpos(AAT_Scenes::srcset($scene), 'original' . $scene['path'] . '?w=') === false || $scene['width'] >= AAT_Scenes::LARGE[0], "$film: no size is larger than the picture");
}
$check(count(array_unique(array_column($scenes, 'path'))) === count($scenes), 'No scene stands for 2 films');
$rows = (int) ceil(count($scenes) / AAT_Scenes::SHEET_ACROSS);
foreach (array(
    AAT_Scenes::STRIP => array(count($scenes) * AAT_Scenes::STRIP_CUT[0], AAT_Scenes::STRIP_CUT[1]),
    AAT_Scenes::SHEET => array(AAT_Scenes::SHEET_ACROSS * AAT_Scenes::SHEET_CELL[0], $rows * AAT_Scenes::SHEET_CELL[1]),
    AAT_Scenes::SHEET_LARGE => array(AAT_Scenes::SHEET_ACROSS * AAT_Scenes::SHEET_CELL_LARGE[0], $rows * AAT_Scenes::SHEET_CELL_LARGE[1]),
    AAT_Scenes::SHEET_SMALL => array(AAT_Scenes::SHEET_ACROSS * AAT_Scenes::SHEET_CELL_SMALL[0], $rows * AAT_Scenes::SHEET_CELL_SMALL[1]),
) as $file => $size) {
    $check(array_slice(getimagesize(AAT_PLUGIN_DIR . $file), 0, 2) === $size, "$file has a place for each scene: " . implode('x', $size));
}
// The first picture of a page comes from this plugin, without a second host. Run tools/build-scenes.py after a new Best Picture.
$newest = end($scenes);
foreach (array(780, 1280, 1920) as $width) {
    $file = AAT_PLUGIN_DIR . substr(strtok(AAT_Scenes::src($newest, $width), '?'), strlen(AAT_PLUGIN_URL));
    $check(is_file($file) && getimagesize($file)[0] === $width, "The newest scene is a file of this plugin, $width pixels wide");
}
$check(strpos(AAT_Scenes::src(reset($scenes), 780), AAT_Scenes::TMDB . 'w780/') === 0, 'An older scene comes from TMDB');

/* ---- A scene for each year of Beat the Academy ------------------------------- */

$years = AAT_Scenes::years();
$check(array_keys($years) === array_map('intval', $wpdb->get_col('SELECT DISTINCT ceremony FROM wp_aat_award_facts ORDER BY ceremony')), 'Each ceremony has a scene for Beat the Academy (data/year-scenes.php)');
$check(count(array_unique(array_column($years, 'film'))) === count($years), 'No film stands for 2 years');
foreach ($years as $ceremony => $scene) {
    $check(preg_match('~^/\w+\.jpg$~', $scene['path']) === 1, "{$scene['film']}: a picture");
    $check($number($wpdb->prepare('SELECT COUNT(*) FROM wp_aat_award_facts WHERE ceremony = %d AND film_entity_id = %s', $ceremony, $scene['film'])) > 0, "{$scene['film']} was nominated at ceremony $ceremony");
    $check(!in_array($scene['film'], array_column($winners, 'id'), true), "{$scene['film']} is no Best Picture, so it does not tell the answer");
}

/* ---- The page of all ceremonies --------------------------------------------- */

$page = aat_test_dom(AAT_Ceremonies_Page::render());
$data = json_decode($page->query('//script[@data-reel-nights]')->item(0)->textContent, true);
$nights = array_column($data['nights'], null, 'year');
$check(count($data['nights']) === $number('SELECT COUNT(*) FROM wp_aat_ceremonies') && array_column($data['nights'], 'id') === array_column($winners, 'id'), 'Each ceremony stands on the strip');
foreach ($data['nights'] as $index => $night) {
    $counts = $wpdb->get_row($wpdb->prepare("SELECT SUM(winner) AS wins, SUM(official) AS nominations FROM wp_aat_award_facts f INNER JOIN wp_aat_categories c ON c.category_slug = f.category_slug WHERE f.ceremony = %d AND f.film_entity_id = %s AND c.award_class NOT IN ('Special', 'SciTech')", $night['number'], $night['id']));
    $check($night['wins'] === (int) $counts['wins'] && strpos($night['line'], $plugin->ordinal($night['number']) . ' ceremony. ' . $counts['wins'] . ' Oscar') === 0 && strpos($night['line'], 'from ' . $counts['nominations'] . ' nomination') !== false, "{$night['film']}: {$night['line']}");
    $check($night['scene'][7] === $index, "{$night['film']}: its cut has its own place on the strip");
    $check(count($night['cast']) >= 1, "{$night['film']}: the night names a winner");
    foreach ($night['cast'] as list($role, $people)) {
        foreach ($people as list($name, $id, $picture)) {
            $check($name !== '' && $number($wpdb->prepare('SELECT COUNT(*) FROM wp_aat_award_nominees WHERE winner = 1 AND ceremony = %d AND entity_id = %s', $night['number'], $id)) > 0, "{$night['film']}: $name won that night as $role");
            $check(($picture !== '') === (bool) AAT_Ledger_Media::for_id($id), "{$night['film']}: $name has a picture where the ledger has one");
        }
    }
}
$cast = function ($year) use ($nights) {
    return array_combine(array_column($nights[$year]['cast'], 0), array_map(function ($role) { return array_column($role[1], 0); }, $nights[$year]['cast']));
};
$check($nights['1997']['film'] === 'Titanic' && $cast('1997') === array('Director' => array('James Cameron'), 'Actor' => array('Jack Nicholson'), 'Actress' => array('Helen Hunt'), 'Supporting Actor' => array('Robin Williams'), 'Supporting Actress' => array('Kim Basinger')), 'The night of Titanic: ' . json_encode($cast('1997')));
$check($cast('1968')['Actress'] === array('Katharine Hepburn', 'Barbra Streisand') && $cast('1927/28')['Director'] === array('Frank Borzage', 'Lewis Milestone'), 'Two winners of one race both have a place');
$check(count($cast('2007')['Director']) === 2 && count(array_intersect($cast('2007')['Director'], array('Joel Coen', 'Ethan Coen'))) === 2, 'The Coens have the names of their award: ' . json_encode($cast('2007')['Director']));
$check(strpos($nights['1972']['line'], 'Most Oscars that night: Cabaret, 8.') !== false && strpos($nights['1997']['line'], 'Most Oscars') === false, $nights['1972']['line']);

// Without a script the newest night stands open and a list leads to every ceremony.
$newest = end($data['nights']);
$check($texts($page, '//h1') === array('Every Oscar ceremony since 1927') && $texts($page, '//*[@data-reel-title]') === array($newest['film']) && $texts($page, '//*[@data-reel-line]') === array($newest['line']), 'The newest night stands there: ' . json_encode($texts($page, '//*[@data-reel-title]')));
$check($page->query("//ul[@data-reel-cast]/li[not({$has('is-door')})]")->length === count($newest['cast']), 'Its winners, too');
$links = array_map(function ($link) { return $link->getAttribute('href'); }, iterator_to_array($page->query("//details[{$has('llv-reel-list')}]//li/a")));
$check($links === array_map(function ($row) use ($plugin) { return $plugin->get_ceremony_url($row['ceremony']); }, array_reverse($winners)), 'The list has a link to each ceremony, the newest first');
$check($page->query("//details[{$has('llv-reel-list')}]//li/a/img")->length === count($scenes), 'Each one with its scene');
$check($page->query('//img[@fetchpriority="high"]')->length === 1 && $page->query('//img[not(@alt)]')->length === 0, 'One picture comes first, and each picture has a text or says that it needs none');
$note = aat_test_dom(AAT_Ceremonies_Page::render('<p>A word of the editor.</p>'));
$check($texts($note, "//*[{$has('llv-reel-note')}]") === array('A word of the editor.') && $page->query("//*[{$has('llv-reel-note')}]")->length === 0, 'The words of an editor stand on the page, and nothing without them');

/* ---- The about page ----------------------------------------------------------- */

$counts = AAT_About_Page::counts();
$page = aat_test_dom(AAT_About_Page::render());
$told = json_decode($page->query('//script[@data-about-ledger]')->item(0)->textContent, true);
$check($counts['ceremonies'] === count($scenes) && $counts['categories'] === $number('SELECT COUNT(DISTINCT category_slug) FROM wp_aat_award_facts WHERE official = 1'), json_encode($counts));
$check($counts['nominations'] === $number('SELECT SUM(official) FROM wp_aat_award_facts') && $counts['wins'] === $number('SELECT SUM(winner) FROM wp_aat_award_facts'), json_encode($counts));
$check($texts($page, '//*[@data-about-go]/b') === array_map('number_format', array($counts['ceremonies'], $counts['nominations'], $counts['wins'], $counts['categories'])), 'The page names the 4 numbers: ' . json_encode($texts($page, '//*[@data-about-go]/b')));
$check(array_column($told['chapters'], 'count') === array($counts['ceremonies'], $counts['nominations'], $counts['wins'], $counts['categories']), 'The script counts to the same numbers');
$check(strlen($told['race']) === strlen($told['won']) && strlen($told['race']) - count($told['unofficial']) === $counts['nominations'], 'There is one piece for each nomination');
$check(count($told['ceremonies']) === count($scenes) && array_column($told['ceremonies'], 3) === range(0, count($scenes) - 1), 'Each year finds its scene on the sheet');
foreach ($page->query('//*[@data-about-door] | //dl//a') as $link) {
    $check(strpos($link->getAttribute('href'), $plugin->get_entity_base_url()) === 0 && trim($link->textContent) !== '', 'A door has words and leads into the ledger: ' . $link->getAttribute('href'));
}
$check(array_unique(array_map(function ($chapter) { return $chapter['door'][1] !== ''; }, $told['chapters'])) === array(true) && in_array(AAT_Explorer::base_url(), array_map(function ($chapter) { return $chapter['door'][1]; }, $told['chapters']), true), 'Each number has a door, one of them to the Explorer');

// One record, opened: the ledger holds it, and it won.
$parts = array_combine($texts($page, '//dl//dt'), $texts($page, '//dl//dd'));
$check($parts === array('The night' => '90th ceremony, 2017', 'The category' => 'Cinematography', 'The film' => 'Blade Runner 2049', 'The nominee' => $parts['The nominee'], 'The result' => 'Won') && strpos($parts['The nominee'], 'Deakins') !== false, 'The opened record: ' . json_encode($parts));

// Who made the ledger, and how.
$words = implode(' ', $texts($page, "//section[{$has('llv-about-made')}]"));
foreach (array('Dalton Johnson', 'Lunara Film', 'by hand', 'independent', 'Academy of Motion Picture Arts and Sciences', 'from the 1st to the 98th') as $said) {
    $check(strpos($words, $said) !== false, "The page says who made the ledger: $said");
}
$made = array_map(function ($link) { return $link->getAttribute('href'); }, iterator_to_array($page->query("//section[{$has('llv-about-made')}]//a")));
$check($made === array_map(function ($one) use ($plugin) { return $plugin->build_entity_url_from_id($one['film']); }, AAT_About_Page::MADE), 'Each statement stands on a scene and names its film: ' . json_encode($made));
$check(count($texts($page, '//h1')) === 1 && $page->query('//img[not(@alt)]')->length === 0, 'One main heading, and each picture has a text or says that it needs none');

// The words of the editor: a short line is the title of that part, a longer text stands at its end.
$short = aat_test_dom(AAT_About_Page::render('<p>Every single Oscars</p>'));
$long = aat_test_dom(AAT_About_Page::render('<p>' . str_repeat('A longer text of the editor. ', 4) . '</p>'));
$check($texts($short, "//h2[{$has('llv-about-made__title')}]") === array('Every single Oscars') && $short->query("//*[{$has('llv-about-made__note')}]")->length === 0, 'A short line is a title');
$check($long->query("//h2[{$has('llv-about-made__title')}]")->length === 0 && strpos($texts($long, "//*[{$has('llv-about-made__note')}]")[0], 'A longer text of the editor.') === 0, 'A longer text stands at the end');

/* ---- The next night ---------------------------------------------------------- */

// A ceremony joins on its night, not with its nominations. Its film has no scene yet and no place in the files.
$read = new ReflectionMethod('AAT_Ceremonies_Page', 'read');
$read->setAccessible(true);
$next = aat_test_nominations();
$check(count($read->invoke(null)) === count($scenes), 'Before its night a ceremony is not on the page');
$known = (require AAT_PLUGIN_DIR . 'data/film-stills.php') + (require AAT_PLUGIN_DIR . 'data/film-scenes.php');
$film = current(array_diff(array_column($wpdb->get_results("SELECT film_entity_id AS id FROM wp_aat_award_facts WHERE film_entity_id LIKE 'tt%' ORDER BY ceremony, source_award_id"), 'id'), array_keys($known))); // A film without a known scene wins.
update_option('aat_film_stills', array());
$wpdb->exec("UPDATE wp_aat_award_facts SET winner = 1, film_entity_id = '$film' WHERE source_award_id = (SELECT MIN(source_award_id) FROM wp_aat_award_facts WHERE ceremony = $next AND category_slug = 'best-picture')");
$later = $read->invoke(null);
$check(count($later) === count($scenes) + 1 && end($later)['id'] === $film && end($later)['scene'] === array(), 'After it the film stands at the end');
$reel = new ReflectionMethod('AAT_Ceremonies_Page', 'reel');
$reel->setAccessible(true);
$late = aat_test_dom($reel->invoke(null, $later));
$check($late->query("//img[{$has('llv-reel__scene')}]")->length === 0 && json_decode($late->query('//script[@data-reel-nights]')->item(0)->textContent, true)['nights'][count($scenes)]['scene'] === null, 'Without a scene there is no empty picture');

echo "Information pages passed: $checks checks.\n";
