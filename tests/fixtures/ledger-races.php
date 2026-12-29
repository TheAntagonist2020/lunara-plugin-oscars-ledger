<?php
/**
 * The page of all races over the bundled dataset, as JSON for its tests: html, head, nocache.
 * Every winner has the picture that stands in the strips of the plugin (data/race-strips.php).
 *
 * Usage: php tests/fixtures/ledger-races.php [state]
 *   changed  2 films have another still since the strips were cut: those with the most Oscars and no scene chosen by eye
 *   next     one night more is still to come: nominees without a winner
 *   won      that night is over: every race has one winner more than its strip
 *   new      Casting has its first nominees, and no winner before them
 *   words    the editor wrote a text for this page
 *   empty    the ledger has no rows
 */
require dirname(__DIR__) . '/ledger-sqlite-fixture.php';
require dirname(__DIR__, 2) . '/includes/class-aat-ledger-live.php';
require dirname(__DIR__, 2) . '/includes/class-aat-races-page.php';

$state = (string) ($argv[1] ?? '');
$wpdb = $GLOBALS['wpdb'];
foreach ($wpdb->get_results('SELECT entity_id, entity_type FROM wp_aat_entities ORDER BY entity_id') as $index => $entity) {
    if ($entity['entity_type'] === 'title') {
        Academy_Awards_Table::$posters[$entity['entity_id']] = $index + 1;
        if ($index % 40 === 0) {
            $wpdb->exec("INSERT INTO wp_posts (ID, post_type, post_status) VALUES ($index, 'review', 'publish')");
            $wpdb->exec("INSERT INTO wp_postmeta VALUES ($index, '_lunara_imdb_title_id', '{$entity['entity_id']}')");
        }
    } elseif ($entity['entity_type'] === 'name' && $index % 6) {
        Academy_Awards_Table::$portraits[$entity['entity_id']] = $index + 1;
    }
}

// The strips say which still each winner has. The scenes that were chosen for one race of a film are known to the plugin.
$won = array();
foreach ($wpdb->get_results('SELECT category_slug AS race, ceremony, film_entity_id AS film, primary_entity_id AS who FROM wp_aat_award_facts WHERE winner = 1 ORDER BY ceremony DESC, source_award_id ASC') as $winner) {
    $won[$winner['race']][] = $winner;
}
$stills = array();
foreach (require dirname(__DIR__, 2) . '/data/race-strips.php' as $slug => list($last, , , $marks)) {
    $marks = explode(' ', $marks);
    $years = array();
    foreach (array_merge(array($slug), AAT_Races_Page::LINES[$slug][1]) as $race) {
        foreach ($won[$race] ?? array() as $winner) {
            $years[$winner['ceremony']][$winner['film']] = $years[$winner['ceremony']][$winner['film']] ?? array($race, $winner['who']);
        }
    }
    foreach ($years as $ceremony => $films) {
        $there = explode(',', $marks[$last - $ceremony] ?? '-');
        foreach (array_keys($films) as $place => $film) {
            if (!isset($there[$place]) || $film === '') {
                continue;
            }
            if (AAT_Film_Stills::of_race($film, $films[$film][0], array($films[$film][1]))) {
                $stills[$film] = $stills[$film] ?? "/own$film.jpg 3840 2160"; // This year does not show it.
            } else {
                $stills[$film] = strlen($there[$place]) === 1 ? '' : '/' . $there[$place] . $film . '.jpg 3840 2160';
                if ($there[$place] === 'a') {
                    $wpdb->exec("INSERT INTO wp_postmeta VALUES (" . (900000 + count($stills)) . ", '_wp_attached_file', '2026/03/$film-backdrop.jpg')");
                }
            }
        }
    }
}
$GLOBALS['options'][AAT_Film_Stills::STILLS] = $stills;

if ($state === 'changed') {
    $own = array_merge(...array_map(function ($list) { return require dirname(__DIR__, 2) . "/data/$list.php"; }, array('film-stills', 'film-scenes', 'film-frames'))); // Films with a scene that somebody chose.
    $films = array_count_values(array_diff(array_column(array_merge(...array_values($won)), 'film'), array_keys($own), array('')));
    arsort($films);
    foreach (array_slice(array_keys($films), 0, 2) as $film) {
        $GLOBALS['options'][AAT_Film_Stills::STILLS][$film] = "/new$film.jpg 3840 2160";
    }
} elseif ($state === 'next' || $state === 'won') {
    aat_test_nominations();
    foreach ($state === 'won' ? array('wp_aat_award_nominees' => 'source_award_id', 'wp_academy_awards' => 'id', 'wp_aat_award_facts' => 'source_award_id') : array() as $table => $key) {
        $wpdb->exec("UPDATE $table SET winner = 1 WHERE $key > 1000000 AND $key - 1000000 IN (SELECT source_award_id FROM wp_aat_award_facts WHERE winner = 1)");
    }
} elseif ($state === 'new') {
    aat_test_nominations();
    aat_test_new_race('casting');
} elseif ($state === 'empty') {
    foreach (array('wp_aat_award_facts', 'wp_aat_categories') as $table) {
        $wpdb->exec("DELETE FROM $table");
    }
}

$GLOBALS['query_vars'] = array('aat_hub' => 'categories');
$queries = $wpdb->queries;
$html = AAT_Races_Page::render($state === 'words' ? '<p>Words of the editor</p>' : '');
$queries = $wpdb->queries - $queries;
ob_start();
AAT_Races_Page::head();
echo json_encode(array('html' => $html, 'head' => ob_get_clean(), 'nocache' => !empty($GLOBALS['nocache']), 'queries' => $queries), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
