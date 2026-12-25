<?php
/**
 * Ceremony pages over the bundled dataset, as JSON for the browser test: {number: html}.
 * Most films and people have a picture. Some have none, and stand as a plate with their initials.
 * The number after the last ceremony gives a night that is still to come: nominees without a winner.
 *
 * Usage: php tests/fixtures/ledger-ceremony.php 98,41,6
 */
require dirname(__DIR__) . '/ledger-sqlite-fixture.php';
require dirname(__DIR__, 2) . '/includes/class-aat-ledger-live.php';
require dirname(__DIR__, 2) . '/includes/class-aat-ceremony-page.php';

foreach ($GLOBALS['wpdb']->get_results('SELECT entity_id, entity_type FROM wp_aat_entities ORDER BY entity_id') as $index => $entity) {
    if ($entity['entity_type'] === 'title' && $index % 9) {
        Academy_Awards_Table::$posters[$entity['entity_id']] = $index;
    } elseif ($entity['entity_type'] === 'name' && $index % 6) {
        Academy_Awards_Table::$portraits[$entity['entity_id']] = $index;
    }
}
$pages = array();
foreach (explode(',', (string) ($argv[1] ?? '')) as $number) {
    if ((int) $number > Academy_Awards_Table::get_instance()->get_max_ceremony()) {
        aat_test_nominations();
    }
    $GLOBALS['query_vars'] = array('aat_hub' => 'ceremony', 'aat_hub_id' => $number);
    $pages[$number] = AAT_Ceremony_Page::render();
}
echo json_encode($pages, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
