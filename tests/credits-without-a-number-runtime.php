<?php
/**
 * A credit that the source leaves without an IMDb number stays without one, unless the
 * person is proven. Until 2.14.2 the builder took the number of any portrait with the
 * same name. A search by name had stored the picture of James Dean under "JAMES DEAS",
 * so the actor had a technical award, and The Netherlands had the face of a person. The
 * category pages linked such a name to any person who shares it, too.
 *
 * The real plugin works here over the bundled ledger, with the portraits, the tables and
 * the stored copies that the live site had, and draws its category pages.
 */

$root = dirname(__DIR__);
require __DIR__ . '/fixtures/ledger-plugin.php';
// What the activation and the template of a category page call.
function add_option($key, $value = '') { return isset($GLOBALS['options'][$key]) ? false : update_option($key, $value); }
function get_page_by_path($path) { return null; }
function absint($value) { return abs((int) $value); }
function get_header() {}
function get_footer() {}
function esc_html__($text, $domain = '') { return esc_html($text); }
function esc_attr__($text, $domain = '') { return esc_attr($text); }
function esc_html_e($text, $domain = '') { echo esc_html($text); }
function esc_attr_e($text, $domain = '') { echo esc_attr($text); }
function sanitize_html_class($name) { return preg_replace('/[^A-Za-z0-9_-]/', '', $name); }

$checks = 0;
function same($actual, $wanted, $message) {
    global $checks;
    $checks++;
    if ($actual !== $wanted) {
        fwrite(STDERR, "FAIL: $message\n  wanted " . json_encode($wanted) . "\n  got    " . json_encode($actual) . "\n");
        exit(1);
    }
}

/* ---- The media library, and the ledger -------------------------------------- */

$pdo->exec('ALTER TABLE wp_posts ADD COLUMN post_excerpt TEXT');
$wpdb->insert('wp_terms', array('term_id' => 7, 'name' => 'PEOPLE'));
$wpdb->insert('wp_term_taxonomy', array('term_id' => 7, 'term_taxonomy_id' => 7, 'taxonomy' => 'media_folder'));
$portraits = array('JAMES DEAS' => 'nm0000015', 'The Netherlands' => 'nm0703067', 'DAVE ANDERSON' => 'nm0026578', 'Mark Rappaport' => 'nm0710902', 'John Knoll' => 'nm0461306');
foreach (array_keys($portraits) as $n => $name) {
    $wpdb->insert('wp_posts', array('ID' => 100 + $n, 'post_type' => 'attachment', 'post_status' => 'inherit', 'post_title' => $name . ' PERSON_PROFILE', 'post_name' => 'portrait-' . $n, 'post_mime_type' => 'image/jpeg'));
    $wpdb->insert('wp_postmeta', array('post_id' => 100 + $n, 'meta_key' => '_wp_attached_file', 'meta_value' => '2026/03/' . $portraits[$name] . '-profile.jpg'));
    $wpdb->insert('wp_term_relationships', array('object_id' => 100 + $n, 'term_taxonomy_id' => 7));
}

$file = fopen($root . '/data/oscars.csv', 'r');
$header = array_map(function ($name) { return trim((string) preg_replace('/^\xEF\xBB\xBF/', '', (string) $name)); }, fgetcsv($file, 0, "\t", '"', ''));
$numbers = array();
$pdo->beginTransaction();
while (($line = fgetcsv($file, 0, "\t", '"', '')) !== false) {
    $row = array_combine($header, array_pad($line, count($header), ''));
    $wpdb->insert('wp_academy_awards', array(
        'ceremony' => (int) $row['Ceremony'], 'year' => $row['Year'], 'class' => $row['Class'], 'canonical_category' => $row['CanonicalCategory'], 'category' => $row['Category'], 'film' => $row['Film'], 'film_id' => $row['FilmId'],
        'name' => $row['Name'], 'nominees' => $row['Nominees'], 'nominee_ids' => $row['NomineeIds'], 'winner' => strtoupper(trim($row['Winner'])) === 'TRUE' ? 1 : 0, 'detail' => $row['Detail'], 'note' => $row['Note'], 'citation' => $row['Citation'],
    ));
    preg_match_all('/nm\d+/', $row['NomineeIds'], $found);
    $numbers += array_flip($found[0]);
}
fclose($file);

require $root . '/academy-awards-table.php';
$plugin = Academy_Awards_Table::get_instance();

/** The public record of a person: nominations and wins. */
function record($id) {
    $answer = AAT_Read_API::route_nominations(new WP_REST_Request(array('entity' => $id)))->get_data();
    return array($answer['nominations'], $answer['wins']);
}
/** The awards on the page of a person: ceremony and category. */
function awards($id) {
    return array_map(function ($row) { return $row['ceremony'] . ' ' . $row['canonical_category']; }, $GLOBALS['plugin']->get_entity_rows('name', $id));
}
/** The people that a category page links to: name => number. */
function linked($category) {
    $GLOBALS['query_vars'] = array('aat_hub' => 'category', 'aat_hub_id' => sanitize_title($category));
    ob_start();
    include $GLOBALS['root'] . '/templates/hub-page.php';
    preg_match_all('~<a class="aat-category-person-chip" href="[^"]*/name/(nm\d+)/">([^<]+)</a>~', ob_get_clean(), $links);
    return array_combine($links[2], $links[1]);
}
const TECHNICAL = 'SCIENTIFIC AND TECHNICAL AWARD (Technical Achievement Award)';

/* ---- The tables that an older version left, and one visit ---------------------- */

$plugin->activate();
foreach (array('JAMES DEAS', 'The Netherlands', 'DAVE ANDERSON') as $name) {
    $id = $portraits[$name];
    $pdo->exec("INSERT OR IGNORE INTO wp_aat_entities (entity_id, entity_type, label, sort_label) VALUES ('$id', 'name', '$name', '" . strtolower($name) . "')");
    $pdo->exec("INSERT OR IGNORE INTO wp_aat_award_nominees (source_award_id, ceremony, category_slug, entity_id, entity_type, entity_label, nominee_ordinal, is_primary, winner)
        SELECT f.source_award_id, f.ceremony, f.category_slug, '$id', 'name', '$name', 1, 1, f.winner FROM wp_aat_award_facts f JOIN wp_academy_awards a ON a.id = f.source_award_id WHERE '$name' IN (a.name, a.nominees)");
}
update_option('aat_count_rules_version', 'c1');
update_option('aat_db_version', '99.0'); // As on the live site.
same(array_map('record', array('nm0000015', 'nm0703067', 'nm0026578')), array(array(3, 1), array(7, 3), array(1, 1)), 'What the live site said before this version');
same(awards('nm0000015')[0], '68 ' . TECHNICAL, 'James Dean had the award of James Deas');
same($plugin->get_name_entity_link_by_label('DAVE ANDERSON', 'SciTech')['id'], 'nm0026578', 'And a category page kept a link to the wrong Dave Anderson');

do_action('plugins_loaded');
same(isset($GLOBALS['planned']['aat_recount']), true, 'The first request plans a rebuild');
do_action('aat_recount');

/* ---- What the pages say after it -------------------------------------------------- */

same(record('nm0000015'), array(2, 0), 'James Dean: East of Eden and Giant, and no win');
same(awards('nm0000015'), array('29 ACTOR IN A LEADING ROLE', '28 ACTOR IN A LEADING ROLE'), 'His page lists only them, at once');
same(array(record('nm0703067'), awards('nm0703067')), array(array(0, 0), array()), 'A country is no person');
same(record('nm0026578'), array(0, 0), 'The engineer of 1955 is not the Dave Anderson of the picture');
same(record('nm0710902'), array(1, 1), 'Mark Rappaport keeps the award for his horse puppet');
same(record('nm0461306'), array(7, 2), 'John Knoll keeps the award for Photoshop, beside those for visual effects');
$proven = array_merge(...array_map('array_values', array_values(Academy_Awards_Table::PROVEN_CREDITS)));
$known = array_keys($numbers + array_flip($proven));
sort($known);
same($wpdb->get_col("SELECT entity_id FROM wp_aat_entities WHERE entity_type = 'name' ORDER BY entity_id"), $known, 'Everybody else stands in the source with a number');
$photoshop = $wpdb->get_row("SELECT f.nominee_count, n.entity_label FROM wp_aat_award_facts f JOIN wp_aat_award_nominees n ON n.source_award_id = f.source_award_id WHERE f.ceremony = 91 AND n.entity_id = 'nm0461306'");
same($photoshop, array('nominee_count' => 3, 'entity_label' => 'John Knoll'), 'The award of Photoshop still names 3 people');

/* ---- Two people with one name on a category page ------------------------------------ */

$links = linked(TECHNICAL);
same(array_intersect_key($links, array_flip(array('Iain Neil', 'Garrett Brown', 'Mark Rappaport'))), array('Mark Rappaport' => 'nm0710902', 'Garrett Brown' => 'nm0113593', 'Iain Neil' => 'nm7052364'), 'A technician who has an award with a number is the same person');
same(isset($links['John Anderson']), false, 'The John Anderson of hair simulation did not design Witness');
same(isset(linked('AWARD OF COMMENDATION')['Martin Richards']), false, 'The Martin Richards of cinema sound did not produce Chicago');
same($plugin->get_name_entity_link_by_label('Robert Henderson', 'SciTech')['id'], '', 'The Robert Henderson of 1942 did not cut the sound of Lethal Weapon 2');
same($plugin->get_name_entity_link_by_label('DAVE ANDERSON', 'SciTech')['id'], '', 'The old link is gone at once');
$pdo->rollBack();

echo "ok: $checks checks\n";
