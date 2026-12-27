<?php
/**
 * Pages of films, people and companies over the bundled dataset, as JSON for the browser test: {ID: html}.
 * Most films have a poster and a still and most people a portrait, but some have none.
 * With "next" the ledger holds one night more that is still to come: nominees without a winner.
 *
 * Usage: php tests/fixtures/ledger-entity.php tt0120338,nm0000658 [next]
 */
require dirname(__DIR__) . '/ledger-sqlite-fixture.php';
require dirname(__DIR__, 2) . '/includes/class-aat-ledger-live.php';
require dirname(__DIR__, 2) . '/includes/class-aat-entity-page.php';

$sizes = array('3840 2160', '1920 1080', '2560 1440', '1280 720');
foreach ($GLOBALS['wpdb']->get_results('SELECT entity_id, entity_type FROM wp_aat_entities ORDER BY entity_id') as $index => $entity) {
    $id = $entity['entity_id'];
    if ($entity['entity_type'] === 'title') {
        Academy_Awards_Table::$posters += $index % 9 ? array($id => $index) : array();
        $GLOBALS['options'][AAT_Film_Stills::STILLS][$id] = $index % 11 ? "/$id.jpg " . $sizes[$index % 4] : '';
        if ($index % 40 === 0) {
            $GLOBALS['wpdb']->exec("INSERT INTO wp_posts (ID, post_type, post_status) VALUES ($index, 'review', 'publish')");
            $GLOBALS['wpdb']->exec("INSERT INTO wp_postmeta VALUES ($index, '_lunara_imdb_title_id', '$id')");
        }
    } elseif ($entity['entity_type'] === 'name' && $index % 6) {
        Academy_Awards_Table::$portraits[$id] = $index;
    }
}
$GLOBALS['wpdb']->exec("INSERT INTO wp_posts (ID, post_type, post_status, post_title, post_content, post_date) VALUES
    (900001, 'oscar_fact', 'publish', 'Ben-Hur…', '<p>Ben-Hur (1959), Titanic (1997), and The Lord of the Rings: The Return of the King (2003) share the record for most wins by a single film with 11 Oscars each.</p>', '2026-01-02'),
    (900002, 'oscar_fact', 'publish', 'Paper Moon…', '<p>Tatum O\u{2019}Neal remains the youngest ever acting winner, taking home Best Supporting Actress for Paper Moon (1973) at just 10 years old.</p>', '2026-01-01')");
if (($argv[2] ?? '') === 'next') {
    aat_test_nominations();
}
$pages = array();
foreach (explode(',', (string) ($argv[1] ?? '')) as $id) {
    $GLOBALS['query_vars'] = array('aat_entity' => array('tt' => 'title', 'nm' => 'name', 'co' => 'company')[substr($id, 0, 2)], 'aat_entity_id' => $id);
    $pages[$id] = AAT_Entity_Page::render();
}
echo json_encode($pages, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
