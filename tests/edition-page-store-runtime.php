<?php
/**
 * Page store and editions: a stored page is the page that the saved edition
 * switch gives every anonymous visitor.
 *
 * Run: php tests/edition-page-store-runtime.php
 *
 * The real AAT_Page_Store and AAT_Edition, with WordPress and $wpdb stubbed
 * (tests/page-store-stubs.inc). The saved switch is the theme mod
 * lunara_edition in its raw option. The theme is reduced to its side of the
 * contract: the answer to aat_public_edition (the edition the request resolved
 * to before the theme router, the edition of the shell when the page is
 * finished) and the actions that report a failed edition shell.
 *
 * What must hold:
 *   1. With the saved switch "classic", missing or unknown, the generation is
 *      one and the same string: a stray value in the option retires no stored
 *      page.
 *   2. With the saved switch "2027" the generation is another string, so a
 *      classic row is never served to a 2027 site, and the other way round.
 *   3. A request is stored when the theme resolved it to the saved switch, or
 *      when the theme takes no part in editions. A route that stays classic on
 *      a 2027 site is stored. A preview, an edition forced by code and a page
 *      whose edition shell failed are not stored.
 */
function edition_store_setup() {
    $GLOBALS['options']['stylesheet'] = 'film-theme';
    $saved = getenv('AAT_EDITION_SAVED');
    if (is_string($saved) && $saved !== '') {
        $GLOBALS['options']['theme_mods_film-theme'] = array('lunara_edition' => $saved);
    }
}
// The theme side of the contract. 'listens' is false for a theme without edition code.
$GLOBALS['eps_theme'] = array('listens' => true, 'answer' => 'classic');
$GLOBALS['eps_did'] = array();
function apply_filters($hook, $value) { return ($hook === 'aat_public_edition' && $GLOBALS['eps_theme']['listens']) ? $GLOBALS['eps_theme']['answer'] : $value; }
function has_filter($hook) { return $hook === 'aat_public_edition' && $GLOBALS['eps_theme']['listens']; }
function did_action($hook) { return $GLOBALS['eps_did'][$hook] ?? 0; }

if (getenv('AAT_EDITION_CHILD') === '1') {
    // Child process: answer one request from a pre-filled store and exit.
    require __DIR__ . '/page-store-stubs.inc';
    edition_store_setup();
    $GLOBALS['wpdb']->rows = unserialize(base64_decode(getenv('AAT_STORE_ROWS')));
    $_SERVER['REQUEST_URI'] = getenv('AAT_STORE_URI');
    AAT_Page_Store::maybe_serve();
    echo 'FELL-THROUGH';
    exit;
}

require __DIR__ . '/page-store-stubs.inc';
edition_store_setup();
function is_user_logged_in() { return false; }
function is_404() { return false; }
// An editorial single (scope "site"): a published, unprotected film page.
function is_search() { return false; }
function is_paged() { return false; }
function is_preview() { return false; }
function is_singular($types = '') { return true; }
function get_post_status() { return 'publish'; }
function post_password_required() { return false; }

$checks = 0;
function eps_assert($ok, $message) {
    global $checks;
    ++$checks;
    if (!$ok) {
        fwrite(STDERR, "FAIL: $message\n");
        exit(1);
    }
}
function eps_reset($property) {
    $r = new ReflectionProperty('AAT_Page_Store', $property);
    $r->setAccessible(true);
    $r->setValue(null, $property === 'capturing' ? false : null);
}
function eps_generation($kind = 'oscars') {
    eps_reset('generation_cache');
    eps_reset('editorial_generation_cache');
    return AAT_Page_Store::generation_for($kind);
}
function eps_save($value) {
    if ($value === null) {
        unset($GLOBALS['options']['theme_mods_film-theme']);
    } else {
        $GLOBALS['options']['theme_mods_film-theme'] = $value;
    }
}

// ---- 1. Classic, missing and unknown values share one generation -----------------
// A site that never saved the switch: no theme mods option at all.
eps_save(null);
$never_saved = eps_generation();
$classic_values = array(
    'theme mods without the switch' => array('custom_logo' => 5),
    'the switch on classic' => array('lunara_edition' => 'classic'),
    'an edition this plugin does not know' => array('lunara_edition' => '2031'),
    'an empty switch' => array('lunara_edition' => ''),
    'a value in another letter case' => array('lunara_edition' => 'CLASSIC'),
    'a value with spaces' => array('lunara_edition' => ' 2027 '),
    'a list instead of a name' => array('lunara_edition' => array('2027')),
    'a boolean' => array('lunara_edition' => true),
    'a theme mods option that is not an array' => 'broken',
);
foreach ($classic_values as $label => $value) {
    eps_save($value);
    eps_assert(AAT_Edition::saved() === 'classic' && eps_generation() === $never_saved, 'The generation is the one of a site that never saved the switch: ' . $label . '.');
}
eps_save(null);
$GLOBALS['options']['theme_mods_another-theme'] = array('lunara_edition' => '2027');
eps_assert(eps_generation() === $never_saved, 'The switch of a theme that is not active does not count.');
unset($GLOBALS['options']['theme_mods_another-theme']);
$GLOBALS['options']['aat_page_store_generation'] = '7';
$bumped = eps_generation();
eps_save(array('lunara_edition' => 'classic'));
eps_assert($bumped !== $never_saved && eps_generation() === $bumped, 'A bump of the counter moves the generation, and the classic values still share it.');

// ---- 2. The saved edition 2027 is another generation ------------------------------
$classic_generation = eps_generation();
$classic_editorial = eps_generation('editorial');
eps_save(array('lunara_edition' => '2027'));
$edition_generation = eps_generation();
$edition_editorial = eps_generation('editorial');
eps_assert(AAT_Edition::saved() === '2027' && $edition_generation !== $classic_generation && strlen($edition_generation) === 16, 'With the saved edition 2027 the generation is a different string.');
eps_assert($edition_editorial !== $classic_editorial, 'The editorial rows follow: their generation moves with the saved edition too.');
eps_save(array('lunara_edition' => 2027));
eps_assert(eps_generation() === $edition_generation, 'A switch stored as a number reads as the same edition, as the theme reads it.');
eps_save(array('lunara_edition' => 'classic'));
eps_assert(eps_generation() === $classic_generation, 'Back on classic, the generation is the classic one again.');

// ---- 3. Which pages are stored ----------------------------------------------------
$_COOKIE = array();
$html = '<!doctype html><html><body>' . str_repeat('Titanic ', 3000) . '</body></html>';
AAT_Page_Store::$test_headers = array('Content-Type: text/html');
AAT_Page_Store::$test_status = 200;

/**
 * One anonymous request, end to end: template_redirect pins the request
 * (maybe_capture), the page renders, the output buffer stores at the end.
 * Returns the stored row, or null.
 *
 * $theme keys: 'listens' (false: a theme without edition code), 'resolved' (the
 * answer before the theme router; default: the saved switch), 'printed' (the
 * answer when the page is finished; default: the saved switch), 'actions'
 * (theme actions fired during the render), 'during' (something that happens
 * while the page renders).
 */
$capture = function ($saved, array $theme = array(), $uri = '/oscars/title/tt0120338/') use ($html) {
    $theme += array('listens' => true, 'resolved' => $saved, 'printed' => $saved, 'actions' => array(), 'during' => null);
    eps_save(array('lunara_edition' => $saved));
    eps_generation();
    eps_reset('capturing');
    $GLOBALS['wpdb']->rows = array();
    $GLOBALS['eps_did'] = array();
    $GLOBALS['eps_theme'] = array('listens' => $theme['listens'], 'answer' => $theme['resolved']);
    $_SERVER['REQUEST_URI'] = $uri;
    $key = AAT_Page_Store::eligible_request()['key'];
    ob_start();
    $level = ob_get_level();
    AAT_Page_Store::maybe_capture();
    echo $html;
    foreach ($theme['actions'] as $action) {
        $GLOBALS['eps_did'][$action] = 1;
    }
    if ($theme['during']) {
        $theme['during']();
    }
    $GLOBALS['eps_theme']['answer'] = $theme['printed'];
    while (ob_get_level() > $level) {
        ob_end_flush();
    }
    ob_end_clean();
    return $GLOBALS['wpdb']->rows[$key] ?? null;
};

// The page of the saved switch.
$row = $capture('classic');
eps_assert(is_array($row) && gzuncompress($row['html']) === $html && $row['generation'] === $classic_generation, 'The classic page on a classic site is stored whole, under the classic generation.');
$row = $capture('2027');
eps_assert(is_array($row) && gzuncompress($row['html']) === $html && $row['generation'] === $edition_generation, 'A 2027 page on a 2027 site is stored whole, under the 2027 generation.');

// A theme that takes no part in editions: every page is the classic page, whatever the switch says.
$row = $capture('classic', array('listens' => false));
eps_assert(is_array($row) && $row['generation'] === $classic_generation, 'With a theme that does not know editions the classic page is stored as before.');
$row = $capture('2027', array('listens' => false));
eps_assert(is_array($row) && $row['generation'] === $edition_generation, 'The saved switch alone stops nothing: with 2027 saved and a theme that does not answer (a theme rollback), the page is stored.');

// A route that stays classic on a 2027 site: the same page for every visitor.
$row = $capture('2027', array('printed' => 'classic'));
eps_assert(is_array($row) && $row['generation'] === $edition_generation, 'A route that the theme prints in its classic shell on a 2027 site (no edition template, no Ledger styles) is stored under the 2027 generation.');
$GLOBALS['options']['aat_page_store_scope'] = 'site';
$row = $capture('2027', array('printed' => 'classic'), '/film/titanic/');
eps_assert(is_array($row) && $row['generation'] === $edition_editorial, 'The same holds in the editorial scope: a film page without an edition template is stored on a 2027 site.');
$row = $capture('2027', array(), '/film/titanic/');
eps_assert(is_array($row) && $row['generation'] === $edition_editorial, 'An editorial page with an edition template is stored on a 2027 site too.');
unset($GLOBALS['options']['aat_page_store_scope']);

// A request the theme resolved to another edition than the saved one.
eps_assert($capture('classic', array('resolved' => '2027', 'printed' => '2027')) === null, 'An edition page on a classic site (a preview, an edition forced by code) is not stored.');
eps_assert($capture('classic', array('resolved' => '2027', 'printed' => 'classic')) === null, 'A request forced to an edition is not stored, also when its route stays classic.');
eps_assert($capture('2027', array('resolved' => 'classic', 'printed' => 'classic')) === null, 'A request forced to classic on a 2027 site is not stored.');
eps_assert($capture('classic', array('resolved' => '2031', 'printed' => '2031')) === null, 'A request forced to an edition the plugin has no styles for is not stored.');
eps_assert($capture('classic', array('resolved' => '2031', 'printed' => 'classic')) === null, 'That holds when its route stays classic, too.');

// A page whose edition shell failed.
eps_assert($capture('2027', array('printed' => 'classic', 'actions' => array('lunara_edition_fail_open'))) === null, 'A page that fell back to the classic design (the edition header or template failed) is not stored.');
eps_assert($capture('2027', array('actions' => array('lunara_edition_degraded'))) === null, 'A page that keeps the edition header and reports a failure (the footer of a plugin route) is not stored.');
$row = $capture('2027', array('actions' => array('lunara_edition_route_started')));
eps_assert(is_array($row) && $row['generation'] === $edition_generation, 'A theme action that reports no failure does not stop the store.');

// A page that ends in another edition than the one its request resolved to.
eps_assert($capture('classic', array('printed' => '2027')) === null, 'A page that turned into an edition page on a classic site is not stored.');
eps_assert($capture('classic', array('printed' => '2031')) === null, 'That holds for an edition the plugin has no styles for, too.');

// The decision is pinned before the render, with the generation.
$flip = function () {
    eps_save(array('lunara_edition' => '2027'));
    eps_generation();
};
$row = $capture('classic', array('during' => $flip));
eps_assert(is_array($row) && $row['generation'] === $classic_generation, 'The switch is saved while a classic page renders: the page lands under the classic generation it was pinned to.');
eps_assert($capture('classic', array('printed' => '2027', 'during' => $flip)) === null, 'A page that ends as a 2027 page never lands under a generation pinned as classic.');

// ---- Serve (child process, because a hit exits) ------------------------------------
$serve = function ($saved, $rows) {
    return ps_run_child(__FILE__, array(
        'AAT_EDITION_CHILD' => '1',
        'AAT_EDITION_SAVED' => $saved,
        'AAT_STORE_URI' => '/oscars/title/tt0120338/',
        'AAT_STORE_ROWS' => base64_encode(serialize($rows)),
        'AAT_TEST_GEN' => '7',
    ));
};
$_SERVER['REQUEST_URI'] = '/oscars/title/tt0120338/';
$key = AAT_Page_Store::eligible_request()['key'];
$classic_rows = array($key => $capture('classic'));
$edition_rows = array($key => $capture('2027'));
eps_assert($serve('classic', $classic_rows) === $html, 'A classic site serves its stored classic page.');
eps_assert($serve('2027', $classic_rows) === 'FELL-THROUGH', 'A 2027 site never serves a stored classic page: the request renders fresh.');
eps_assert($serve('2027', $edition_rows) === $html, 'A 2027 site serves its stored 2027 page.');
eps_assert($serve('classic', $edition_rows) === 'FELL-THROUGH', 'Back on classic, a stored 2027 page is never served.');
eps_assert($serve('2031', $classic_rows) === $html, 'An unknown value in the switch serves the classic rows, like classic.');

echo "Edition page store runtime passed: $checks checks.\n";
