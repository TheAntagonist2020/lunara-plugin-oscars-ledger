<?php
/**
 * The live ledger pages over the bundled dataset, as JSON for the browser test:
 * {atlas, pages: {path: html}}. Usage: php tests/fixtures/ledger-live.php
 */
require dirname(__DIR__) . '/ledger-sqlite-fixture.php';
require dirname(__DIR__, 2) . '/includes/class-aat-ledger-live.php';

$pages = array();
foreach (array('wall' => '', 'connect' => '', 'race' => '', 'play' => '', 'play/97' => 97, 'play/41' => 41) as $path => $ceremony) {
    $GLOBALS['query_vars'] = array('aat_live' => strtok($path, '/'), 'aat_live_ceremony' => $ceremony);
    $pages[$path] = AAT_Ledger_Live::render_page();
}
// The front page: the Wall under its own heading, then the three previews.
$pages['front'] = '<div class="llv-page">' . AAT_Ledger_Live::wall(array('level' => 1)) . AAT_Ledger_Live::doors() . '</div>';
echo json_encode(array('atlas' => AAT_Atlas::data(), 'pages' => $pages), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
