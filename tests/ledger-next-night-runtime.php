<?php
/**
 * The next Oscar night on the pages of the ledger. For weeks, between its nominations and the show,
 * a ceremony has nominees and no winner. On the night itself it has winners, and this plugin has no
 * scene for it yet. No page may show an empty place, a game without a question or a film as a loser.
 *
 * Each state is a program of its own, as each page of the site is a new request.
 *
 * Run: php tests/ledger-next-night-runtime.php
 */
require __DIR__ . '/fixtures/ledger-info-pages.php';
require dirname(__DIR__) . '/includes/class-aat-ceremony-page.php';

set_error_handler(function ($severity, $message, $file, $line) {
    throw new RuntimeException("$message at $file:$line");
});

$state = (string) ($argv[1] ?? '');
if ($state === '') {
    foreach (array('nominations', 'night') as $state) {
        passthru(escapeshellarg(PHP_BINARY) . ' ' . escapeshellarg(__FILE__) . ' ' . $state, $failed);
        if ($failed) {
            exit(1);
        }
    }
    exit(0);
}

$checks = 0;
$check = function ($ok, $message) use (&$checks, $state) {
    $checks++;
    if (!$ok) {
        fwrite(STDERR, "FAIL ($state): $message\n");
        exit(1);
    }
};
$has = function ($class) { return 'contains(concat(" ", normalize-space(@class), " "), " ' . $class . ' ")'; };
$texts = function ($xpath, $query) {
    return array_map(function ($node) { return trim(preg_replace('/\s+/u', ' ', $node->textContent)); }, iterator_to_array($xpath->query($query)));
};
/** A page of the game as WordPress asks for it: its status and its HTML. */
$play = function ($ceremony) {
    $GLOBALS['query_vars'] = array('aat_live' => 'play', 'aat_live_ceremony' => $ceremony);
    $GLOBALS['status'] = 0;
    $GLOBALS['wp_query'] = new class {
        public $is_404, $is_home, $is_page;
        public function set_404() {}
        public function set($name, $value) {}
    };
    AAT_Ledger_Live::template_redirect();
    return array($GLOBALS['status'], $GLOBALS['status'] === 200 ? aat_test_dom(AAT_Ledger_Live::render_page()) : null);
};
/** What the wall of the Explorer says about each film: ID => "2025. 16 nominations, no Oscar yet." */
$films = function ($query) {
    $said = array();
    foreach (aat_test_dom(aat_test_explorer($query)['regions']['wall'])->query('//li[starts-with(@data-id, "tt")]') as $piece) {
        $said[$piece->getAttribute('data-id')] = $piece->getElementsByTagName('a')->item(0)->getAttribute('data-say');
    }
    return $said;
};

$last = (int) $wpdb->get_var('SELECT MAX(ceremony) FROM wp_aat_ceremonies');
$next = aat_test_before_a_night();
$nominees = array_column($wpdb->get_results("SELECT DISTINCT film_entity_id AS id FROM wp_aat_award_facts WHERE ceremony = $next AND category_slug = 'best-picture' ORDER BY source_award_id"), 'id');
$best = $nominees[3];
if ($state === 'night') {
    $wpdb->exec("UPDATE wp_aat_award_facts SET winner = 1 WHERE ceremony = $next AND category_slug = 'best-picture' AND film_entity_id = '$best'");
    AAT_Atlas::invalidate();
}
$held = $state === 'night' ? $next : $last;
$check(AAT_Atlas::last_night() === $held, 'The last night is ' . AAT_Atlas::last_night());

/* ---- Beat the Academy -------------------------------------------------------- */

list($status, $page) = $play('');
$years = $page->query("//a[{$has('llv-years__item')}]");
$check(array_map(function ($link) { return basename($link->getAttribute('href')); }, iterator_to_array($years)) === array_map('strval', range($held, 1)), 'The game has each year with a winner, and no other one');
foreach ($years as $link) {
    $check($page->query('.//img', $link)->length === 1 && $page->query(".//*[{$has('llv-years__film')}]", $link)->length === 1, 'Each year has a scene and the name of its film: ' . $link->getAttribute('href'));
}
$check($play($next)[0] === ($state === 'night' ? 200 : 404), 'A year without a winner has no page in the game');
if ($state === 'night') {
    $scene = AAT_Scenes::of_year($next);
    $check(in_array($scene['film'], $nominees, true) && $scene['film'] !== $best, 'The scene of the new year does not tell who won: ' . json_encode($scene));
}

$GLOBALS['query_vars'] = array('aat_hub' => 'ceremony', 'aat_hub_id' => $next);
$game = aat_test_dom(AAT_Ceremony_Page::render())->query('//a[contains(@href, "/play/' . $next . '/")]')->length;
$check($game === ($state === 'night' ? 1 : 0), 'The page of the ceremony leads to the game when there is one');

/* ---- About the ledger -------------------------------------------------------- */

$page = aat_test_dom(aat_test_answer('about')['html']);
$check($texts($page, '//*[@data-about-go]/b')[0] === (string) $held, 'A ceremony counts from its night on: ' . $texts($page, '//*[@data-about-go]/b')[0]);
$told = json_decode($page->query('//script[@data-about-ledger]')->item(0)->textContent, true)['ceremonies'];
$cells = array_column($told, 3);
$check(count($told) === $next && end($cells) === $last - 1 && array_slice($cells, 0, -1) === range(0, $last - 1), 'Its nominations are pieces, and they lie on the scene of the year before: ' . json_encode(array_slice($told, -2)));

/* ---- The Explorer ------------------------------------------------------------ */

$new = $films("ceremony=$next");
$check(count($new) > 20, 'The wall shows the films of the new year');
foreach ($new as $id => $said) {
    $end = $state !== 'night' ? 'nominations?, no Oscar yet' : ($id === $best ? '1 Oscar from \d+ nominations' : 'nominations?, no Oscar');
    $check(preg_match("/$end\.$/", $said) === 1, "$id: $said");
}
$old = $films('ceremony=60');
$check(count(preg_grep('/, no Oscar\.$/', $old)) > 10 && !preg_grep('/yet/', $old), 'An old film stays without an Oscar: ' . json_encode($old));

echo "The next night passed ($state): $checks checks.\n";
