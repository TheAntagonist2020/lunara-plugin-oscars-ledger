<?php
/**
 * Runtime test: the Awards Tracker template (templates/tracker-v2.php).
 *
 * - One request can print the tracker more than one time (two shortcodes on a
 *   page, an excerpt builder, a cache warmer). The second render must not stop
 *   PHP, and it must print the same markup as the first.
 * - Edition-only markup sits behind AAT_Edition::is_edition(). A classic
 *   response prints the classic markup. An edition response prints a type on
 *   each tab button, no ornament image, and a typographic plate for a pick
 *   that has no poster.
 *
 * Run: php tests/edition-tracker-markup-runtime.php
 */

define('ABSPATH', __DIR__ . '/');
define('AAT_PLUGIN_DIR', dirname(__DIR__) . '/');
define('AAT_PLUGIN_URL', 'https://example.test/wp-content/plugins/ledger/');

$checks = 0;
function tr_assert($ok, $message) {
    global $checks;
    ++$checks;
    if (!$ok) {
        fwrite(STDERR, "FAIL: $message\n");
        exit(1);
    }
}

// WordPress, as far as the template and the edition reader use it.
$GLOBALS['tr_edition'] = 'classic';
$GLOBALS['tr_did'] = array('template_redirect' => 1);
function apply_filters($hook, $value) { return $hook === 'aat_public_edition' ? $GLOBALS['tr_edition'] : $value; }
function has_filter($hook) { return $hook === 'aat_public_edition'; }
function did_action($hook) { return $GLOBALS['tr_did'][$hook] ?? 0; }
function is_admin() { return false; }
function esc_html($text) { return htmlspecialchars((string) $text, ENT_QUOTES, 'UTF-8'); }
function esc_attr($text) { return htmlspecialchars((string) $text, ENT_QUOTES, 'UTF-8'); }
function esc_url($url) { return (string) $url; }
function esc_html__($text, $domain = '') { return esc_html($text); }
function number_format_i18n($number) { return number_format((float) $number); }
function selected($a, $b) { if ((string) $a === (string) $b) { echo ' selected="selected"'; } }
function get_permalink($id) { return 'https://example.test/reviews/' . (int) $id . '/'; }

require AAT_PLUGIN_DIR . 'includes/class-aat-edition.php';

/** The part of the plugin the template asks. Real shapes, test values. */
final class Academy_Awards_Table {
    public static function get_instance() { static $one; return $one ?: ($one = new self()); }
    public function ordinal($n) { return $n . 'th'; }
    public function get_ceremony_year($c) { return (string) (1927 + (int) $c); }
    public function format_category_display($cat) { return ucwords(strtolower((string) $cat)); }
    public function get_entity_display_name($type, $id) { return $id === 'tt0000002' ? 'One Battle after Another' : ($id === 'nm0000001' ? 'Élodie Bouchez' : 'Sinners'); }
    public function build_entity_url_from_id($id) { return 'https://example.test/oscars/' . (strpos($id, 'nm') === 0 ? 'name' : 'title') . '/' . $id . '/'; }
    public function build_imdb_url($id) { return 'https://www.imdb.com/title/' . $id . '/'; }
    public function get_review_ids_for_title_id($id, $limit) { return $id === 'tt0000001' ? array(77) : array(); }
    public function get_poster_img_html_for_title($id, $size, $attrs) { return $id === 'tt0000001' ? '<img class="aat-tracker-poster-img" src="https://example.test/p.jpg" alt="Sinners poster" width="72" height="108">' : ''; }
    public function get_database_url() { return 'https://example.test/oscars/'; }
}

function tr_render($edition) {
    $GLOBALS['tr_edition'] = $edition;
    $ceremony = 98;
    $season_label = '98th Academy Awards';
    $year_label = '2025';
    $ceremonies = array(98, 97);
    $picks = array(
        'prediction' => array('BEST PICTURE' => array(
            array('entity_type' => 'title', 'entity_id' => 'tt0000001', 'rank' => 1),
            array('entity_type' => 'title', 'entity_id' => 'tt0000002', 'rank' => 2),
        )),
        'lock' => array('ACTRESS IN A LEADING ROLE' => array(
            array('entity_type' => 'name', 'entity_id' => 'nm0000001', 'rank' => 1, 'note' => 'A test note.'),
        )),
    );
    ob_start();
    include AAT_PLUGIN_DIR . 'templates/tracker-v2.php';
    return (string) ob_get_clean();
}

// 1. Two renders in one request: no fatal error, the same markup.
$classic = tr_render('classic');
$again = tr_render('classic');
tr_assert($classic !== '' && $classic === $again, 'A second render of the tracker in one request prints the same markup as the first.');
tr_assert(function_exists('aat_tracker_tier_label') && aat_tracker_tier_label('lock') === 'Locks' && aat_tracker_tier_kicker('lock') === 'High-confidence calls', 'The tier helpers answer after two renders.');

// 2. Classic: the markup of the classic design, and nothing of the edition.
tr_assert(substr_count($classic, '<button class="aat-tracker-tab') === 4, 'Classic prints the four tabs.');
tr_assert(strpos($classic, ' type="button"') === false, 'Classic prints the tab buttons as before, with no type attribute.');
tr_assert(substr_count($classic, 'class="aat-oscar-icon"') === 1, 'Classic prints the ornament image.');
tr_assert(strpos($classic, 'aat-ed-') === false && strpos($classic, 'aria-hidden="true"><span class="aat-ed') === false, 'Classic prints no edition class.');
tr_assert(substr_count($classic, '<div class="aat-tracker-poster aat-tracker-poster-placeholder">') === 2, 'Classic prints its placeholder for the two picks without a poster.');
tr_assert(strpos($classic, "            <img class=\"aat-oscar-icon\" src=\"https://example.test/wp-content/plugins/ledger/assets/img/oscar.png\" alt=\"Oscar\" />\n            <h2>Awards Tracker</h2>") !== false, 'Classic keeps the bytes between the ornament and the title.');

// 3. Edition: the same data, with the edition-only parts.
$edition = tr_render('2027');
tr_assert(AAT_Edition::is_edition() === true, 'The fixture answers an edition.');
tr_assert(substr_count($edition, 'role="tab" type="button">') === 4, 'The edition prints a type on each of the four tab buttons.');
tr_assert(strpos($edition, 'aat-oscar-icon') === false, 'The edition does not print the ornament image.');
tr_assert(substr_count($edition, 'aat-tracker-poster-placeholder aat-ed-plate" aria-hidden="true"') === 2, 'The edition prints a plate, hidden from screen readers, for each pick without a poster.');
tr_assert(strpos($edition, '<span class="aat-ed-plate-mark">OB</span>') !== false, 'A film plate carries the initials of the title.');
tr_assert(strpos($edition, '<span class="aat-ed-plate-mark">ÉB</span>') !== false, 'A person plate carries the initials of the name, also with an accent.');
tr_assert(strpos($edition, 'aat-tracker-poster-img') !== false && substr_count($edition, 'aat-tracker-pick-title') === 3, 'The edition prints the same picks and the same poster.');
foreach (array('Sinners', 'One Battle after Another', 'Élodie Bouchez', 'A test note.', 'Read Review', '98th Academy Awards') as $text) {
    tr_assert(substr_count($edition, $text) === substr_count($classic, $text), 'The edition prints the same reader text as classic: ' . $text . '.');
}

// 4. The classic markup returns when the response is classic again.
tr_assert(tr_render('classic') === $classic, 'A classic render after an edition render is the classic markup again.');

// 5. Outside a public page (no template_redirect) the reader is classic.
$GLOBALS['tr_did'] = array();
tr_assert(tr_render('2027') === $classic, 'Where no public page prints, the template prints the classic markup.');

echo "Edition tracker markup runtime passed: $checks checks.\n";
