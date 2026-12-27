<?php
/**
 * Pages of a race over the bundled dataset, as JSON for the browser test: {slug: html}.
 * Most films and people have a picture and most films a still, but some have none.
 * With "next" the ledger holds one night more that is still to come: nominees without a winner.
 *
 * Usage: php tests/fixtures/ledger-category.php directing,best-picture [next]
 */
require dirname(__DIR__) . '/ledger-sqlite-fixture.php';
require dirname(__DIR__, 2) . '/includes/class-aat-ledger-live.php';
require dirname(__DIR__, 2) . '/includes/class-aat-category-page.php';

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
// The films of this small race have a poster, and only one of them has a still. It is so on the site with many short films.
foreach ($GLOBALS['wpdb']->get_results("SELECT DISTINCT film_entity_id FROM wp_aat_award_facts WHERE category_slug = 'short-subject-novelty' AND film_entity_id <> '' ORDER BY film_entity_id") as $index => $film) {
    Academy_Awards_Table::$posters[$film['film_entity_id']] = 90000 + $index;
    $GLOBALS['options'][AAT_Film_Stills::STILLS][$film['film_entity_id']] = $index ? '' : '/' . $film['film_entity_id'] . '.jpg 3840 2160';
}
if (($argv[2] ?? '') === 'next') {
    aat_test_nominations();
}
$pages = array();
foreach (explode(',', (string) ($argv[1] ?? '')) as $slug) {
    $GLOBALS['query_vars'] = array('aat_hub' => 'category', 'aat_hub_id' => $slug);
    $pages[$slug] = AAT_Category_Page::render();
}
echo json_encode($pages, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
