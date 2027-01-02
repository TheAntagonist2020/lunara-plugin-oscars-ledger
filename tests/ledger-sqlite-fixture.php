<?php
/**
 * Test helper (not a test): the bundled data/oscars.csv in an in-memory SQLite
 * mirror of the awards table and the reporting tables, with the few WordPress
 * functions the ledger classes call. The nominee rows follow the plugin's own
 * rebuild: linked people and companies only, films on the fact row.
 *
 * require it, then use $GLOBALS['wpdb'], AAT_Read_API, AAT_Atlas and so on.
 */

if (!extension_loaded('pdo_sqlite')) {
    fwrite(STDERR, "The pdo_sqlite extension is required.\n");
    exit(1);
}

defined('ABSPATH') || define('ABSPATH', __DIR__ . '/');
defined('AAT_VERSION') || define('AAT_VERSION', 'test');
defined('AAT_PLUGIN_DIR') || define('AAT_PLUGIN_DIR', dirname(__DIR__) . '/');
defined('AAT_PLUGIN_URL') || define('AAT_PLUGIN_URL', 'https://example.test/plugin/');
defined('ARRAY_A') || define('ARRAY_A', 'ARRAY_A');
defined('HOUR_IN_SECONDS') || define('HOUR_IN_SECONDS', 3600);

require_once __DIR__ . '/fixtures/ledger-wordpress.php';
require_once dirname(__DIR__) . '/includes/class-aat-ledger-media.php';
require_once dirname(__DIR__) . '/includes/class-aat-read-api.php';
require_once dirname(__DIR__) . '/includes/class-aat-atlas.php';
require_once dirname(__DIR__) . '/includes/class-aat-film-stills.php';

/** The fields of a post, from the table below. */
function get_post_meta($id, $key, $single = false) { global $wpdb; return (string) $wpdb->get_var($wpdb->prepare('SELECT meta_value FROM wp_postmeta WHERE post_id = %d AND meta_key = %s', $id, $key)); }
function update_meta_cache($type, $ids) { return array(); }
function get_post_thumbnail_id($id) { return (int) get_post_meta($id, '_thumbnail_id', true); }
/** The library has every poster 780 pixels wide, but a test can say that a file is smaller. */
function wp_get_attachment_metadata($id) { return $GLOBALS['sizes'][$id] ?? array('width' => 780, 'height' => 1170); }

/** The public helpers of the main plugin class that the ledger classes call. */
class Academy_Awards_Table {
    public static $posters = array();
    public static $portraits = array();
    public static $reviews = array();
    public static $guides = array();
    public static $scores = array();
    public static $debriefs = array();
    /** Set to 0, it stands for a database that gives no answer. */
    public static $last = null;
    public static function get_instance() { static $instance; return $instance ??= new self(); }
    public function get_dataset_stamp() { return get_option('aat_dataset_stamp', 'fixture00000'); }
    public function get_label_rules_state() { return 'l2'; }
    public function get_hub_page_note($hub) { return ''; }
    public function get_entity_base_slug() { return 'oscars'; }
    public function get_entity_base_url() { return defined('AAT_TEST_BASE') ? AAT_TEST_BASE : 'https://example.test/oscars/'; }
    public function get_ceremony_url($n) { return $this->get_entity_base_url() . 'ceremony/' . (int) $n . '/'; }
    public function get_category_url($category) { return $this->get_entity_base_url() . 'category/' . sanitize_title($category) . '/'; }
    public function get_max_ceremony() { global $wpdb; return self::$last ?? (int) $wpdb->get_var('SELECT MAX(ceremony) FROM wp_aat_ceremonies'); }
    public function get_ceremony_year($n) { global $wpdb; return (string) $wpdb->get_var('SELECT year_label FROM wp_aat_ceremonies WHERE ceremony = ' . (int) $n); }
    public function ordinal($n) {
        $suffix = array('th', 'st', 'nd', 'rd');
        $v = ((int) $n) % 100;
        return ((int) $n) . ($suffix[($v - 20) % 10] ?? $suffix[$v] ?? $suffix[0]);
    }
    public function build_entity_url_from_id($id) {
        $type = array('tt' => 'title', 'nm' => 'name', 'co' => 'company')[substr((string) $id, 0, 2)] ?? '';
        return $type === '' ? '' : $this->get_entity_base_url() . $type . '/' . strtolower((string) $id) . '/';
    }
    public function get_poster_attachment_id_for_title($id) { return self::$posters[$id] ?? 0; }
    public function prime_posters($ids) { return array_values(array_intersect_key(self::$posters, array_flip($ids))); }
    public function get_person_visual_package($id, $size = 'medium', $remote = false) {
        return isset(self::$portraits[$id]) ? array('portrait_attachment_id' => self::$portraits[$id], 'visual_source' => 'local-media-library') : array();
    }
    public function get_database_url() { return $this->get_entity_base_url(); }
    public function get_ceremonies_index_url() { return $this->get_entity_base_url() . 'ceremonies/'; }
    public function get_categories_index_url() { return $this->get_entity_base_url() . 'categories/'; }
    public function get_about_url() { return $this->get_entity_base_url() . 'about/'; }
    public function get_route_context() {
        $kind = array('title' => 'title', 'name' => 'person', 'company' => 'company')[get_query_var('aat_entity')] ?? '';
        if ($kind !== '') {
            return array('kind' => $kind, 'id' => strtolower(get_query_var('aat_entity_id')));
        }
        $id = get_query_var('aat_hub_id');
        return get_query_var('aat_hub') === 'category' ? array('kind' => 'category', 'id' => $this->resolve_category_slug($id)) : array('kind' => 'ceremony', 'id' => (int) $id);
    }
    public function resolve_category_slug($slug) {
        global $wpdb;
        $slug = array('production-design' => 'art-direction', 'sound' => 'sound-mixing')[$slug] ?? $slug;
        return (string) $wpdb->get_var($wpdb->prepare('SELECT canonical_category FROM wp_aat_categories WHERE category_slug = %s', $slug));
    }
    public function get_review_post_type() { return 'review'; }
    public function get_review_imdb_meta_key() { return '_lunara_imdb_title_id'; }
    public function image_cdn_url($url, $args) { return 'https://i0.wp.com/' . preg_replace('~^https://~', '', $url) . '?' . http_build_query($args) . '&ssl=1'; }
    public function get_entity_display_name($entity, $id) {
        global $wpdb;
        $label = (string) $wpdb->get_var($wpdb->prepare('SELECT label FROM wp_aat_entities WHERE entity_id = %s', $id));
        if ($label === '' && ($row = $wpdb->get_results($wpdb->prepare("SELECT film, film_id FROM wp_academy_awards WHERE '|' || film_id || '|' LIKE %s LIMIT 1", '%|' . $id . '|%'), ARRAY_A))) {
            $label = array_combine(explode('|', $row[0]['film_id']), explode('|', $row[0]['film']))[$id]; // The second film of one nomination has no row of its own.
        }
        return $label;
    }
    public function get_debrief_appearances_for_title_id($id, $limit = 6) { return array_slice(self::$debriefs[$id] ?? array(), 0, $limit); }
    public function get_review_score_display($review) { return self::$scores[$review] ?? ''; }
    public function get_review_ids_for_title_id($id, $limit = 5) { return isset(self::$reviews[$id]) ? array(self::$reviews[$id]) : array(); }
    public function get_approved_ceremony_writeup($n) { return self::$guides[(int) $n] ?? array(); }
    public function render_shortcode($attributes) { return isset($attributes['category']) ? '<table data-category="' . esc_attr($attributes['category']) . '"></table>' : '<table data-ceremony="' . (int) $attributes['ceremony'] . '"></table>'; }
    /** The image CDN gives every width of a picture. */
    public function get_attachment_crop_srcset($id, $frame_width, $frame_height, $widths = array(), $fallback = 0) {
        $url = strtok((string) wp_get_attachment_image_url($id, 'full'), '?');
        $at = function ($width) use ($url, $frame_width, $frame_height) { return $url . '?resize=' . $width . '%2C' . (int) round($width * $frame_height / $frame_width); };
        return array('src' => $at($fallback), 'srcset' => implode(', ', array_map(function ($width) use ($at) { return $at($width) . ' ' . $width . 'w'; }, $widths)));
    }
    public function format_category_display($category, $ceremony = 0) {
        $category = (string) $category;
        if ($category === 'ART DIRECTION' && ($ceremony === 0 || $ceremony >= 85)) { return 'Production Design'; }
        if ($category === 'SOUND MIXING' && ($ceremony === 0 || $ceremony >= 93)) { return 'Sound'; }
        $map = array(
            'ACTOR IN A LEADING ROLE' => 'Best Actor', 'ACTRESS IN A LEADING ROLE' => 'Best Actress',
            'ACTOR IN A SUPPORTING ROLE' => 'Best Supporting Actor', 'ACTRESS IN A SUPPORTING ROLE' => 'Best Supporting Actress',
            'BEST PICTURE' => 'Best Picture', 'DIRECTING' => 'Best Director',
        );
        return $map[$category] ?? $category;
    }
}

(function () {
    $pdo = new PDO('sqlite::memory:');
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->sqliteCreateFunction('CONCAT', function (...$parts) { return implode('', $parts); });
    $pdo->sqliteCreateFunction('FLOOR', function ($number) { return (int) floor((float) $number); }, 1);
    $pdo->exec('
        CREATE TABLE wp_academy_awards (id INTEGER PRIMARY KEY, ceremony INTEGER, year TEXT, class TEXT, canonical_category TEXT, category TEXT, film TEXT, film_id TEXT, name TEXT, nominees TEXT, nominee_ids TEXT, winner INTEGER, detail TEXT, note TEXT, citation TEXT);
        CREATE TABLE wp_aat_ceremonies (ceremony INTEGER PRIMARY KEY, year_label TEXT, ceremony_label TEXT, sort_year INTEGER);
        CREATE TABLE wp_aat_categories (category_slug TEXT PRIMARY KEY, canonical_category TEXT, display_category TEXT, award_class TEXT);
        CREATE TABLE wp_aat_entities (entity_id TEXT PRIMARY KEY, entity_type TEXT, label TEXT, sort_label TEXT);
        CREATE TABLE wp_aat_entity_stats (entity_id TEXT PRIMARY KEY, entity_type TEXT, label TEXT, nominations INTEGER, wins INTEGER, ceremonies INTEGER, first_ceremony INTEGER, last_ceremony INTEGER);
        CREATE TABLE wp_aat_award_facts (id INTEGER PRIMARY KEY AUTOINCREMENT, source_award_id INTEGER UNIQUE, ceremony INTEGER, year_label TEXT, category_slug TEXT, winner INTEGER, official INTEGER, film_entity_id TEXT, primary_entity_id TEXT, primary_label TEXT);
        CREATE TABLE wp_posts (ID INTEGER PRIMARY KEY, post_title TEXT, post_type TEXT, post_status TEXT, post_mime_type TEXT, post_date TEXT, post_excerpt TEXT, post_content TEXT);
        CREATE TABLE wp_postmeta (post_id INTEGER, meta_key TEXT, meta_value TEXT);
        CREATE TABLE wp_aat_award_nominees (id INTEGER PRIMARY KEY AUTOINCREMENT, source_award_id INTEGER, ceremony INTEGER, category_slug TEXT, entity_id TEXT, entity_type TEXT, entity_label TEXT, nominee_ordinal INTEGER, is_primary INTEGER, winner INTEGER);
    ');
    $handle = fopen(dirname(__DIR__) . '/data/oscars.csv', 'r');
    $header = array_map(function ($name) { return trim((string) preg_replace('/^\xEF\xBB\xBF/', '', (string) $name)); }, fgetcsv($handle, 0, "\t", '"', ''));
    $award = $pdo->prepare('INSERT INTO wp_academy_awards VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)');
    $fact = $pdo->prepare('INSERT INTO wp_aat_award_facts (source_award_id, ceremony, year_label, category_slug, winner, official, film_entity_id, primary_entity_id, primary_label) VALUES (?,?,?,?,?,?,?,?,?)');
    $credit = $pdo->prepare('INSERT INTO wp_aat_award_nominees (source_award_id, ceremony, category_slug, entity_id, entity_type, entity_label, nominee_ordinal, is_primary, winner) VALUES (?,?,?,?,?,?,?,?,?)');
    $split = function ($text) { $text = trim((string) $text); return $text === '' ? array() : array_map('trim', explode('|', $text)); };
    $ceremonies = $categories = $entities = array();
    $touch = function ($id, $type, $label, $ceremony, $winner, $official) use (&$entities) {
        $entities[$id] = $entities[$id] ?? array('type' => $type, 'label' => $label, 'noms' => 0, 'wins' => 0, 'years' => array());
        $entities[$id]['noms'] += $official;
        $entities[$id]['wins'] += $winner;
        $entities[$id]['years'][$ceremony] = true;
    };
    $pdo->beginTransaction();
    $id = 0;
    while (($line = fgetcsv($handle, 0, "\t", '"', '')) !== false) {
        $id++;
        $row = array_combine($header, array_pad($line, count($header), ''));
        $ceremony = (int) $row['Ceremony'];
        $winner = strtoupper(trim($row['Winner'])) === 'TRUE' ? 1 : 0;
        $official = AAT_Read_API::is_nomination(array('winner' => $winner, 'note' => $row['Note'])) ? 1 : 0;
        $slug = sanitize_title($row['CanonicalCategory']);
        $award->execute(array($id, $ceremony, $row['Year'], $row['Class'], $row['CanonicalCategory'], $row['Category'], $row['Film'], $row['FilmId'], $row['Name'], $row['Nominees'], $row['NomineeIds'], $winner, $row['Detail'], $row['Note'], $row['Citation']));
        $ceremonies[$ceremony] = array($row['Year'], preg_match('/\d{4}/', $row['Year'], $year) ? (int) $year[0] : 0);
        $categories[$slug] = array($row['CanonicalCategory'], $row['Class']);
        $film = '';
        $film_labels = $split($row['Film']);
        foreach ($split($row['FilmId']) as $slot => $candidate) {
            if (preg_match('/^tt\d+$/', $candidate)) {
                $film = $candidate;
                $touch($film, 'title', $film_labels[$slot] ?? $row['Film'], $ceremony, $winner, $official);
                break;
            }
        }
        $labels = $split($row['Nominees']);
        $ordinal = 0;
        $primary = '';
        foreach ($split($row['NomineeIds']) as $slot => $group) {
            foreach (explode(',', $group) as $candidate) {
                $candidate = strtolower(trim($candidate));
                if (!preg_match('/^(nm|co)\d+$/', $candidate)) { continue; }
                $ordinal++;
                $primary = $primary === '' ? $candidate : $primary;
                $type = strpos($candidate, 'co') === 0 ? 'company' : 'name';
                $label = $labels[$slot] ?? $row['Name'];
                $credit->execute(array($id, $ceremony, $slug, $candidate, $type, $label, $ordinal, $ordinal === 1 ? 1 : 0, $winner));
                $touch($candidate, $type, $label, $ceremony, $winner, $official);
            }
        }
        $fact->execute(array($id, $ceremony, $row['Year'], $slug, $winner, $official, $film, $primary, $row['Name']));
    }
    fclose($handle);
    $plugin = Academy_Awards_Table::get_instance();
    $insert = $pdo->prepare('INSERT INTO wp_aat_ceremonies VALUES (?,?,?,?)');
    foreach ($ceremonies as $number => $info) { $insert->execute(array($number, $info[0], $plugin->ordinal($number), $info[1])); }
    $insert = $pdo->prepare('INSERT INTO wp_aat_categories VALUES (?,?,?,?)');
    foreach ($categories as $slug => $info) { $insert->execute(array($slug, $info[0], $info[0], $info[1])); }
    $insert = $pdo->prepare('INSERT INTO wp_aat_entities VALUES (?,?,?,?)');
    $stats = $pdo->prepare('INSERT INTO wp_aat_entity_stats VALUES (?,?,?,?,?,?,?,?)');
    foreach ($entities as $entity_id => $info) {
        $insert->execute(array($entity_id, $info['type'], $info['label'], strtolower($info['label'])));
        $stats->execute(array($entity_id, $info['type'], $info['label'], $info['noms'], $info['wins'], count($info['years']), min(array_keys($info['years'])), max(array_keys($info['years']))));
    }
    $pdo->commit();
    $pdo->exec('
        CREATE TABLE wp_aat_category_stats AS SELECT category_slug, SUM(official) AS nominations, SUM(winner) AS wins, MIN(ceremony) AS first_ceremony, MAX(ceremony) AS last_ceremony FROM wp_aat_award_facts GROUP BY category_slug;
        CREATE INDEX nominee_entity ON wp_aat_award_nominees (entity_id, source_award_id);
        CREATE INDEX nominee_award ON wp_aat_award_nominees (source_award_id);
        CREATE INDEX fact_film ON wp_aat_award_facts (film_entity_id);
    ');
    $GLOBALS['wpdb'] = new AAT_SQLite_WPDB($pdo);
    $GLOBALS['wpdb']->posts = 'wp_posts'; // An empty media library.
    $GLOBALS['wpdb']->postmeta = 'wp_postmeta';
})();

/** The weeks before a night: the last ceremony once more as the next one, with nominees and without a winner. Returns its number. */
function aat_test_nominations() {
    global $wpdb;
    $from = (int) $wpdb->get_var('SELECT MAX(ceremony) FROM wp_aat_ceremonies');
    $next = $from + 1;
    $races = "ceremony = $from AND source_award_id IN (SELECT id FROM wp_academy_awards WHERE class NOT IN ('Special', 'SciTech'))";
    $wpdb->exec("INSERT INTO wp_aat_award_nominees (source_award_id, ceremony, category_slug, entity_id, entity_type, entity_label, nominee_ordinal, is_primary, winner) SELECT source_award_id + 1000000, $next, category_slug, entity_id, entity_type, entity_label, nominee_ordinal, is_primary, 0 FROM wp_aat_award_nominees WHERE $races");
    $wpdb->exec("INSERT INTO wp_aat_award_facts (source_award_id, ceremony, year_label, category_slug, winner, official, film_entity_id, primary_entity_id, primary_label) SELECT source_award_id + 1000000, $next, '2026', category_slug, 0, official, film_entity_id, primary_entity_id, primary_label FROM wp_aat_award_facts WHERE $races");
    $wpdb->exec("INSERT INTO wp_academy_awards SELECT id + 1000000, $next, '2026', class, canonical_category, category, film, film_id, name, nominees, nominee_ids, 0, detail, note, citation FROM wp_academy_awards WHERE ceremony = $from AND class NOT IN ('Special', 'SciTech')");
    $wpdb->exec("INSERT INTO wp_aat_ceremonies VALUES ($next, '2026', '$next', 2026)");
    return $next;
}

/** A new Oscar before its first night: of this race only the nominees of aat_test_nominations() stay. */
function aat_test_new_race($slug) {
    global $wpdb;
    $before = "SELECT source_award_id FROM wp_aat_award_facts WHERE category_slug = '$slug' AND ceremony < (SELECT MAX(ceremony) FROM wp_aat_ceremonies)";
    foreach (array('wp_aat_award_nominees' => 'source_award_id', 'wp_academy_awards' => 'id', 'wp_aat_award_facts' => 'source_award_id') as $table => $key) {
        $wpdb->exec("DELETE FROM $table WHERE $key IN ($before)");
    }
}
