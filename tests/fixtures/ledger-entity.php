<?php
/**
 * Pages of films, people and companies over the bundled dataset, as JSON for the browser test: {ID: html}.
 * Most films have a poster and a still and most people a portrait, but some have none.
 * With "next" the ledger holds one night more that is still to come: nominees without a winner.
 * With "examples" it names films in place of pages (below).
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
if (($argv[1] ?? '') === 'examples') {
    // A film gets a chosen scene for each race from time to time. So the ledger names the film with the most acting
    // races that has one still for 4 or more nominations, the one that has only a poster, and the one without any picture.
    $scenes = require dirname(__DIR__, 2) . '/data/film-scenes.php';
    $frames = require dirname(__DIR__, 2) . '/data/film-frames.php';
    $examples = array();
    foreach ($GLOBALS['wpdb']->get_results("SELECT LOWER(a.film_id) AS film, MAX(s.nominations) AS nominations FROM wp_aat_award_facts f INNER JOIN wp_academy_awards a ON a.id = f.source_award_id
        INNER JOIN wp_aat_entity_stats s ON s.entity_id = LOWER(a.film_id) WHERE f.category_slug LIKE 'act%' GROUP BY LOWER(a.film_id) ORDER BY COUNT(*) DESC, film") as $row) {
        $film = $row['film'];
        if (!preg_match('/^tt\d+$/', $film) || isset($scenes[$film]) || ($frames[$film] ?? null) === '') {
            continue;
        }
        if (!empty($frames[$film]) || $GLOBALS['options'][AAT_Film_Stills::STILLS][$film]) {
            $examples += $row['nominations'] > 3 ? array('still' => $film) : array();
        } else {
            $examples += array(isset(Academy_Awards_Table::$posters[$film]) ? 'poster' : 'bare' => $film);
        }
    }
    // The person with the most nominations on whose page a film that has only a poster follows a film with a scene.
    foreach ($GLOBALS['wpdb']->get_results("SELECT entity_id FROM wp_aat_entity_stats WHERE entity_id LIKE 'nm%' ORDER BY nominations DESC, entity_id LIMIT 100") as $row) {
        $GLOBALS['query_vars'] = array('aat_entity' => 'name', 'aat_entity_id' => $row['entity_id']);
        $pictures = preg_match('~data-llv-pictures[^>]*>(.*?)</script>~s', AAT_Entity_Page::render(), $found) ? json_decode($found[1], true) : array('scenes' => array());
        foreach ($pictures['scenes'] as $index => $film) {
            if ($index && $film && empty($pictures['stills'][$film]) && !empty($pictures['stills'][$pictures['scenes'][$index - 1]])) {
                $examples['poster_after_scene'] = $row['entity_id'];
                break 2;
            }
        }
    }
    exit(json_encode($examples, JSON_THROW_ON_ERROR));
}
$pages = array();
foreach (explode(',', (string) ($argv[1] ?? '')) as $id) {
    $GLOBALS['query_vars'] = array('aat_entity' => array('tt' => 'title', 'nm' => 'name', 'co' => 'company')[substr($id, 0, 2)], 'aat_entity_id' => $id);
    $pages[$id] = AAT_Entity_Page::render();
}
echo json_encode($pages, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
