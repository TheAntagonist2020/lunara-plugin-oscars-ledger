<?php
/**
 * Film Dossier Cross-Links (F14) behavioral test.
 *
 * Exercises production methods from academy-awards-table.php over an in-memory SQLite wp_posts/wp_postmeta database plus rendered route
 * outputs from tests/fixtures/ledger-routes.php:
 *   - Widened tt\d{6,10} IMDb title ID acceptance & malformed rejection
 *   - 0/5-safe get_review_score_display() including ACF reference fallback
 *   - get_debrief_appearances_for_title_id() (relational + legacy, word-boundary
 *     non-collision, self-review exclusion, dedupe + reason backfill, canonical
 *     role labels, publish-only privacy, transient pool caching)
 *   - Review/movie meta cache invalidation (evicting old & new tt IDs, and the
 *     stored pages of these films; draft edits no-op)
 *   - Rendered film dossier review score, Debrief appearances (with and without
 *     a direct review).
 *
 * Run: php tests/film-dossier-crosslinks-runtime.php
 */

if (!extension_loaded('pdo_sqlite')) {
    fwrite(STDERR, "pdo_sqlite extension is required for film-dossier-crosslinks-runtime.php\n");
    exit(1);
}

define('ABSPATH', __DIR__ . '/');
define('AAT_VERSION', 'test');
define('ARRAY_A', 'ARRAY_A');
define('HOUR_IN_SECONDS', 3600);

$GLOBALS['transients'] = array();
$GLOBALS['deleted_transients'] = array();
$GLOBALS['options'] = array('aat_page_store_generation' => '1', 'aat_page_store_mode' => 'on');
$GLOBALS['actions'] = array();
$GLOBALS['posts_store'] = array();
$GLOBALS['meta_store'] = array();
$GLOBALS['get_posts_calls'] = array();

function add_action($hook, $cb, $prio = 10, $args = 1) { $GLOBALS['actions'][$hook][] = $cb; }
function apply_filters($hook, $value, ...$args) { return $value; }
function __($text, $domain = '') { return (string) $text; }
function get_option($key, $default = false) { return $GLOBALS['options'][$key] ?? $default; }
function update_option($key, $value, $autoload = true) { $GLOBALS['options'][$key] = $value; return true; }
function get_transient($key) { return $GLOBALS['transients'][$key] ?? false; }
function set_transient($key, $value, $ttl = 0) { $GLOBALS['transients'][$key] = $value; return true; }
function delete_transient($key) {
    $GLOBALS['deleted_transients'][] = $key;
    unset($GLOBALS['transients'][$key]);
    return true;
}
function wp_next_scheduled($hook) { return true; }
function wp_schedule_single_event($time, $hook) { return true; }
function wp_is_post_revision($id) { return false; }
function wp_is_post_autosave($id) { return false; }
function get_post_type($id) { return $GLOBALS['posts_store'][(int) $id]['post_type'] ?? false; }
function get_post_status($id) { return $GLOBALS['posts_store'][(int) $id]['post_status'] ?? false; }
function get_permalink($id) { return $GLOBALS['posts_store'][(int) $id]['url'] ?? ''; }
function get_the_title($id) { return $GLOBALS['posts_store'][(int) $id]['title'] ?? ''; }
function get_post_meta($id, $key = '', $single = false) {
    $val = $GLOBALS['meta_store'][(int) $id][$key] ?? '';
    return $single ? $val : ($val === '' ? array() : array($val));
}
function wp_trim_words($text, $num_words = 55, $more = '…') {
    $words = preg_split('/\s+/u', trim((string) $text), -1, PREG_SPLIT_NO_EMPTY);
    if (count($words) <= $num_words) { return implode(' ', $words); }
    return implode(' ', array_slice($words, 0, $num_words)) . $more;
}
function sanitize_text_field($str) { return trim(strip_tags((string) $str)); }
function current_time($type) { return '2026-12-15 00:00:00'; }
function get_posts($args) {
    $GLOBALS['get_posts_calls'][] = $args;
    $tt = $args['meta_query'][0]['value'] ?? '';
    $out = array();
    foreach ($GLOBALS['posts_store'] as $id => $post) {
        if ($post['post_type'] === 'review' && $post['post_status'] === 'publish') {
            if (($GLOBALS['meta_store'][$id]['_lunara_imdb_title_id'] ?? '') === $tt) {
                $out[] = $id;
            }
        }
    }
    return array_slice($out, 0, (int) ($args['posts_per_page'] ?? 5));
}

class Crosslink_WPDB {
    public $prefix = 'wp_';
    public $posts = 'wp_posts';
    public $postmeta = 'wp_postmeta';
    public $options = 'wp_options';
    public $pdo;
    public $deleted_option_likes = array();

    public function __construct(PDO $pdo) { $this->pdo = $pdo; }
    public function esc_like($text) { return (string) $text; }
    public function prepare($sql, ...$args) {
        if (count($args) === 1 && is_array($args[0])) { $args = $args[0]; }
        $i = 0;
        $pdo = $this->pdo;
        return preg_replace_callback('/%(?:s|d|f)/', function ($m) use ($args, &$i, $pdo) {
            $val = $args[$i++] ?? '';
            if ($m[0] === '%d') { return (string) (int) $val; }
            if ($m[0] === '%f') { return (string) (float) $val; }
            return $pdo->quote((string) $val);
        }, $sql);
    }
    public function get_col($sql) {
        $stmt = $this->pdo->query($sql);
        return $stmt ? $stmt->fetchAll(PDO::FETCH_COLUMN, 0) : array();
    }
    public function get_results($sql, $output = ARRAY_A) {
        $stmt = $this->pdo->query($sql);
        return $stmt ? $stmt->fetchAll(PDO::FETCH_ASSOC) : array();
    }
    public function get_var($sql) {
        $stmt = $this->pdo->query($sql);
        $v = $stmt ? $stmt->fetchColumn() : false;
        return $v === false ? null : $v;
    }
    public function query($sql) {
        if (strpos($sql, 'DELETE FROM wp_options') === 0) {
            $this->deleted_option_likes[] = $sql;
        }
        return $this->pdo->exec($sql);
    }
    public function insert($table, $data) { return 1; }
    public function update($table, $data, $where) { return 1; }
}

$pdo = new PDO('sqlite::memory:');
$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
$pdo->exec("
CREATE TABLE wp_posts (ID INTEGER PRIMARY KEY, post_type TEXT, post_status TEXT, post_date TEXT, post_title TEXT);
CREATE TABLE wp_postmeta (meta_id INTEGER PRIMARY KEY AUTOINCREMENT, post_id INTEGER, meta_key TEXT, meta_value TEXT);
CREATE TABLE wp_options (option_name TEXT PRIMARY KEY, option_value TEXT);
CREATE TABLE wp_aat_posters (imdb_id TEXT PRIMARY KEY, attachment_id INTEGER, source TEXT, updated_at TEXT);
");

function add_test_post(PDO $pdo, $id, $type, $status, $date, $title, $url, $meta = array()) {
    $pdo->prepare('INSERT INTO wp_posts VALUES (?,?,?,?,?)')->execute(array($id, $type, $status, $date, $title));
    $GLOBALS['posts_store'][$id] = array('post_type' => $type, 'post_status' => $status, 'date' => $date, 'title' => $title, 'url' => $url);
    $GLOBALS['meta_store'][$id] = array();
    foreach ($meta as $k => $v) {
        $pdo->prepare('INSERT INTO wp_postmeta (post_id, meta_key, meta_value) VALUES (?,?,?)')->execute(array($id, $k, (string) $v));
        $GLOBALS['meta_store'][$id][$k] = (string) $v;
    }
}

// Published movie posts for target tt0120338 (via imdb_title_id and _lunara_entity_id) + 6-digit tt012345 + 10-digit tt1234567890.
add_test_post($pdo, 10, 'movie', 'publish', '2025-01-01 00:00:00', 'Titanic', 'https://example.test/film/titanic/', array('imdb_title_id' => 'tt0120338'));
add_test_post($pdo, 11, 'movie', 'publish', '2025-01-02 00:00:00', 'Titanic Alt Entity', 'https://example.test/film/titanic-alt/', array('_lunara_entity_id' => 'tt0120338'));
add_test_post($pdo, 12, 'movie', 'draft', '2025-01-03 00:00:00', 'Draft Titanic Movie', 'https://example.test/film/draft/', array('imdb_title_id' => 'tt0120338'));
add_test_post($pdo, 13, 'movie', 'publish', '2025-01-04 00:00:00', 'Six Digit Film', 'https://example.test/film/six/', array('imdb_title_id' => 'tt012345'));
add_test_post($pdo, 14, 'movie', 'publish', '2025-01-05 00:00:00', 'Ten Digit Film', 'https://example.test/film/ten/', array('imdb_title_id' => 'tt1234567890'));

// Review 101: relational Theme Echo -> movie 10 (with empty note, backfilled from legacy text on same review + role!)
add_test_post($pdo, 101, 'review', 'publish', '2026-03-01 10:00:00', 'Review Alpha', 'https://example.test/reviews/alpha/', array(
    '_lunara_imdb_title_id' => 'tt0068646',
    '_lunara_score' => '0',
    'theme_echo_movie' => '10',
    'theme_echo_note' => '',
    '_lunara_theme_echo' => 'Titanic (1997) [tt0120338] — Grand tragic scale echoing class divides.',
));
// Review 102: relational Counter Program -> movie 11 (_lunara_entity_id) with explicit note.
add_test_post($pdo, 102, 'review', 'publish', '2026-03-05 10:00:00', 'Review Beta', 'https://example.test/reviews/beta/', array(
    '_lunara_imdb_title_id' => 'tt0110912',
    '_lunara_score' => '3.5',
    'counter_program_movie' => '11',
    'counter_program_note' => 'Swaps chamber minimalism for oceanic spectacle.',
));
// Review 103: legacy _lunara_craft_mirror (retired alias -> Career Context) matching tt0120338.
add_test_post($pdo, 103, 'review', 'publish', '2026-02-20 10:00:00', 'Review Gamma', 'https://example.test/reviews/gamma/', array(
    '_lunara_imdb_title_id' => 'tt0102926',
    '_lunara_score' => 'field_lunara_score',
    'lunara_score' => '4.0',
    '_lunara_craft_mirror' => 'Titanic (1997) https://www.imdb.com/title/tt0120338/ - Cameron pushes studio craftsmanship to its limit.',
));
// Review 104: word-boundary trap! Contains tt01203381, MUST NOT match tt0120338!
add_test_post($pdo, 104, 'review', 'publish', '2026-03-10 10:00:00', 'Review Collision Trap', 'https://example.test/reviews/trap/', array(
    '_lunara_imdb_title_id' => 'tt0111161',
    '_lunara_theme_echo' => 'Other Film (2024) [tt01203381] — Different movie sharing an overlapping ID prefix.',
));
// Review 105: self-review of tt0120338 referencing itself in Debrief — MUST be excluded from Debrief appearances!
add_test_post($pdo, 105, 'review', 'publish', '2026-03-12 10:00:00', 'Titanic Review', 'https://example.test/reviews/titanic/', array(
    '_lunara_imdb_title_id' => 'tt0120338',
    '_lunara_score' => '5',
    'theme_echo_movie' => '10',
    'theme_echo_note' => 'Self reference must never show up.',
));
// Review 106: draft review referencing tt0120338 — MUST be excluded!
add_test_post($pdo, 106, 'review', 'draft', '2026-03-15 10:00:00', 'Draft Review', 'https://example.test/reviews/draft/', array(
    '_lunara_imdb_title_id' => 'tt012345',
    '_lunara_score' => '2.5',
    'career_context_movie' => '10',
    'career_context_note' => 'Unpublished pairing.',
));
// Review 107: published review on 6-digit tt012345 and 10-digit Debrief ref.
add_test_post($pdo, 107, 'review', 'publish', '2026-03-14 10:00:00', 'Six Digit Review', 'https://example.test/reviews/six/', array(
    '_lunara_imdb_title_id' => 'tt012345',
    '_lunara_score' => '0.0',
    'career_context_movie' => '14',
    'career_context_note' => 'Links to a 10-digit future IMDb title.',
));
// Review 108: published review on 10-digit tt1234567890.
add_test_post($pdo, 108, 'review', 'publish', '2026-03-16 10:00:00', 'Ten Digit Review', 'https://example.test/reviews/ten/', array(
    '_lunara_imdb_title_id' => 'tt1234567890',
    '_lunara_score' => 'not-a-number',
));

$wpdb = new Crosslink_WPDB($pdo);

/** The page store, reduced to what the main class tells it (tests/page-store-runtime.php checks what it does then). */
class AAT_Page_Store {
    public static $titles = array();
    public static function titles_changed($tt_ids) { self::$titles = array_merge(self::$titles, $tt_ids); }
}

// Extract real F14 methods from academy-awards-table.php.

$source = file_get_contents(dirname(__DIR__) . '/academy-awards-table.php');
function extract_aat_method($source, $name) {
    preg_match('/    (?:public|private) function ' . preg_quote($name, '/') . '\(/', $source, $m, PREG_OFFSET_CAPTURE);
    if (!$m) { throw new RuntimeException('Missing method: ' . $name); }
    $out = ''; $depth = 0; $opened = false;
    foreach (token_get_all('<?php ' . substr($source, $m[0][1])) as $tok) {
        if (is_array($tok)) {
            if ($tok[0] === T_OPEN_TAG) { continue; }
            $out .= $tok[1];
            if ($tok[0] === T_CURLY_OPEN || $tok[0] === T_DOLLAR_OPEN_CURLY_BRACES) { $depth++; }
            continue;
        }
        $out .= $tok;
        if ($tok === '{') { $depth++; $opened = true; }
        if ($tok === '}' && --$depth === 0 && $opened) { return $out; }
    }
    throw new RuntimeException('Unclosed method: ' . $name);
}

$method_names = array(
    'get_review_post_type',
    'get_review_imdb_meta_key',
    'get_review_ids_for_title_id',
    'get_review_score_display',
    'get_debrief_appearances_for_title_id',
    'is_self_review_for_title',
    'parse_legacy_debrief_reason',
    'watched_review_meta_keys',
    'watched_movie_meta_keys',
    'extract_tt_ids_from_meta_value',
    'collect_review_related_tt_ids',
    'is_published_editable_post',
    'capture_review_meta_before_change',
    'capture_review_meta_before_delete',
    'on_review_or_movie_meta_changed',
    'on_review_status_changed_invalidate_caches',
    'on_review_deleted_invalidate_caches',
    'invalidate_title_editorial_caches',
    'extract_title_ids',
    'set_poster_attachment_id',
);
$body = 'private $pending_editorial_tt_cache = array();';
foreach ($method_names as $mname) {
    $body .= "\n" . extract_aat_method($source, $mname);
}
eval('class AAT_Crosslink_Harness {' . $body . '}');
$aat = new AAT_Crosslink_Harness();

$checks = 0;
$failures = array();
$assert = function ($cond, $msg) use (&$checks, &$failures) {
    $checks++;
    if (!$cond) { $failures[] = $msg; }
};

// 1. Widened tt\d{6,10} acceptance across helpers.
$assert($aat->get_review_ids_for_title_id('tt012345', 3) === array(107), '6-digit IMDb title ID must resolve published review.');
$assert($aat->get_review_ids_for_title_id('tt1234567890', 3) === array(108), '10-digit IMDb title ID must resolve published review.');
$assert($aat->get_review_ids_for_title_id('tt12345', 3) === array(), '5-digit IMDb ID must be rejected.');
$assert($aat->get_review_ids_for_title_id('tt12345678901', 3) === array(), '11-digit IMDb ID must be rejected.');
$assert($aat->get_review_ids_for_title_id('nm0000658', 3) === array(), 'Person nm-ID must be rejected by get_review_ids_for_title_id().');
$assert($aat->set_poster_attachment_id('tt012345', 99, 'test') === true, 'set_poster_attachment_id() must accept 6-digit tt ID.');
$assert($aat->set_poster_attachment_id('tt1234567890', 99, 'test') === true, 'set_poster_attachment_id() must accept 10-digit tt ID.');
$assert($aat->set_poster_attachment_id('tt12345', 99, 'test') === false, 'set_poster_attachment_id() must reject 5-digit tt ID.');

// 2. 0/5-safe get_review_score_display().
$assert($aat->get_review_score_display(101) === '0 / 5', "Score '0' must render as '0 / 5' (never empty!). Got: " . var_export($aat->get_review_score_display(101), true));
$assert($aat->get_review_score_display(107) === '0 / 5', "Score '0.0' must render as '0 / 5'.");
$assert($aat->get_review_score_display(102) === '3.5 / 5', "Score '3.5' must render as '3.5 / 5'.");
$assert($aat->get_review_score_display(103) === '4 / 5', "ACF ref 'field_lunara_score' must fall back to 'lunara_score' ('4.0' -> '4 / 5').");
$assert($aat->get_review_score_display(105) === '5 / 5', "Score '5' must render as '5 / 5'.");
$assert($aat->get_review_score_display(108) === '', 'Non-numeric score must return empty string.');
$assert($aat->get_review_score_display(999) === '', 'Missing review score must return empty string.');

// 3. get_debrief_appearances_for_title_id() behavioral verification.
$apps = $aat->get_debrief_appearances_for_title_id('TT0120338', 6);
$app_ids = array_column($apps, 'review_id');
$assert($app_ids === array(102, 101, 103), 'Debrief appearances must return published relational + legacy matches sorted by date DESC, excluding self-review 105, draft 106, and collision 104. Got: ' . json_encode($app_ids));

$by_id = array();
foreach ($apps as $a) { $by_id[$a['review_id']] = $a; }
$assert(($by_id[101]['role_label'] ?? '') === 'Theme Echo' && strpos($by_id[101]['reason'] ?? '', 'Grand tragic scale') !== false, 'Review 101 must keep relational Theme Echo and backfill missing note from legacy text.');
$assert(($by_id[102]['role_label'] ?? '') === 'Counter Program' && ($by_id[102]['reason'] ?? '') === 'Swaps chamber minimalism for oceanic spectacle.', 'Review 102 must resolve via _lunara_entity_id and Counter Program label.');
$assert(($by_id[103]['role_label'] ?? '') === 'Career Context' && strpos($by_id[103]['reason'] ?? '', 'Cameron pushes studio craftsmanship') !== false, 'Review 103 legacy _lunara_craft_mirror must normalize to canonical Career Context.');
$assert(isset($GLOBALS['transients']['aat_debrief_refs_v1_tt0120338']), 'Debrief appearances must cache in versioned transient aat_debrief_refs_v1_{tt}.');
$assert(count($aat->get_debrief_appearances_for_title_id('tt0120338', 2)) === 2, 'Cached transient pool must slice cleanly to requested $limit.');

// 2.24.1: a note of the editor begins with the film and its number. Neither stands in the reason, with or without a period.
foreach (array('Titanic (1997) tt0120338 Swaps a chamber for an ocean.', 'Titanic (1997) tt0120338. Swaps a chamber for an ocean.', 'Swaps a chamber for an ocean.') as $note) {
    $GLOBALS['meta_store'][102]['counter_program_note'] = $note;
    unset($GLOBALS['transients']['aat_debrief_refs_v1_tt0120338']);
    $read = array_column($aat->get_debrief_appearances_for_title_id('tt0120338', 6), 'reason', 'review_id');
    $assert(($read[102] ?? '') === 'Swaps a chamber for an ocean.', 'The reason must not repeat the film and its number. Got: ' . ($read[102] ?? ''));
}
// A reason that mentions another film with its year is no pairing: it stays complete.
$GLOBALS['meta_store'][102]['counter_program_note'] = 'Cameron came back to the sea after The Abyss (1989) and made it colder.';
unset($GLOBALS['transients']['aat_debrief_refs_v1_tt0120338']);
$read = array_column($aat->get_debrief_appearances_for_title_id('tt0120338', 6), 'reason', 'review_id');
$assert(($read[102] ?? '') === 'Cameron came back to the sea after The Abyss (1989) and made it colder.', 'A film that the reason mentions must not cut the reason. Got: ' . ($read[102] ?? ''));

$ten_apps = $aat->get_debrief_appearances_for_title_id('tt1234567890', 6);
$assert(count($ten_apps) === 1 && $ten_apps[0]['review_id'] === 107 && $ten_apps[0]['role_label'] === 'Career Context', '10-digit IMDb title must resolve Debrief appearances.');

// 4. Review & movie meta cache invalidation + the stored pages of the films.
$GLOBALS['transients']['aat_debrief_refs_v1_tt0120338'] = array('stale');
$GLOBALS['transients']['aat_debrief_refs_v1_tt0068646'] = array('stale');
$GLOBALS['transients']['aat_review_ids_tt0120338_1'] = array(105);
$GLOBALS['transients']['aat_review_ids_tt0120338_3'] = array(105);
$GLOBALS['transients']['aat_review_ids_tt0120338_5'] = array(105);
$GLOBALS['transients']['aat_review_ids_tt0068646_3'] = array(101);
$GLOBALS['transients']['aat_reviewed_award_post_ids_v1'] = array(105);
$GLOBALS['deleted_transients'] = array();

// Draft edit must NOT evict caches or take out a page.
$aat->capture_review_meta_before_change(1, 106, '_lunara_imdb_title_id', 'tt0120338');
$aat->on_review_or_movie_meta_changed(1, 106, '_lunara_imdb_title_id', 'tt0120338');
$assert(empty($GLOBALS['deleted_transients']), 'Draft review meta edit must not evict transients.');
$assert(AAT_Page_Store::$titles === array(), 'Draft review meta edit must not take out a stored page.');

// Published review changing IMDb ID from tt0120338 -> tt0068646 evicts BOTH old and new keys.
$aat->capture_review_meta_before_change(2, 105, '_lunara_imdb_title_id', 'tt0068646');
$GLOBALS['meta_store'][105]['_lunara_imdb_title_id'] = 'tt0068646';
$aat->on_review_or_movie_meta_changed(2, 105, '_lunara_imdb_title_id', 'tt0068646');
$assert(array_values(array_unique(AAT_Page_Store::$titles)) === array('tt0120338', 'tt0068646'), 'The stored pages of both films must go. Got: ' . json_encode(AAT_Page_Store::$titles));
AAT_Page_Store::$titles = array();
$aat->on_review_or_movie_meta_changed(3, 105, '_lunara_score', '4.5');
$assert(AAT_Page_Store::$titles === array('tt0068646'), 'A new score must take out the stored page of the film.');

$assert(!isset($GLOBALS['transients']['aat_debrief_refs_v1_tt0120338']) && !isset($GLOBALS['transients']['aat_debrief_refs_v1_tt0068646']), 'Both old and new tt Debrief transients must be evicted.');
$assert(!isset($GLOBALS['transients']['aat_review_ids_tt0120338_1']) && !isset($GLOBALS['transients']['aat_review_ids_tt0120338_3']) && !isset($GLOBALS['transients']['aat_review_ids_tt0120338_5']), 'All known limit review-ID transients for old tt must be evicted.');
$assert(!isset($GLOBALS['transients']['aat_review_ids_tt0068646_3']), 'Review-ID transient for new tt must be evicted.');
$assert(!isset($GLOBALS['transients']['aat_reviewed_award_post_ids_v1']), 'Reviewed award pool transient must be evicted on IMDb meta change.');

// A published review that leaves the site takes the page of its film with it.
AAT_Page_Store::$titles = array();
$aat->on_review_status_changed_invalidate_caches('publish', 'publish', (object) array('ID' => 105, 'post_type' => 'review'));
$assert(AAT_Page_Store::$titles === array(), 'A saved review stays: the store itself takes out its page.');
$aat->on_review_status_changed_invalidate_caches('trash', 'publish', (object) array('ID' => 105, 'post_type' => 'review'));
$assert(in_array('tt0068646', AAT_Page_Store::$titles, true), 'The page of the film must lose the link to a review that left. Got: ' . json_encode(AAT_Page_Store::$titles));

// 5. Rendered template verification via tests/fixtures/ledger-routes.php (F14).
$render_fixture = function ($route, $variant = '') {
    $cmd = array(PHP_BINARY, __DIR__ . '/fixtures/ledger-routes.php', $route);
    if ($variant !== '') { $cmd[] = $variant; }
    $proc = proc_open($cmd, array(1 => array('pipe', 'w'), 2 => array('pipe', 'w')), $pipes, null, null, array('bypass_shell' => true));
    $out = stream_get_contents($pipes[1]);
    $err = stream_get_contents($pipes[2]);
    fclose($pipes[1]); fclose($pipes[2]);
    $code = proc_close($proc);
    return array($code, $out, $err);
};

list($code, $title_html, $err) = $render_fixture('title');
$assert($code === 0 && $err === '', 'Fixture title route must render cleanly: ' . $err);
$assert(strpos($title_html, '4.5 / 5') !== false && strpos($title_html, 'aat-lunara-review-score') !== false, 'Film dossier with review must display formatted review score.');
$assert(strpos($title_html, 'Featured in Lunara Film Debriefs') !== false && strpos($title_html, 'Theme Echo') !== false && strpos($title_html, 'Career Context') !== false, 'Film dossier must render Featured in Lunara Film Debriefs with canonical role labels.');

list($code2, $noposter_html, $err2) = $render_fixture('title', 'noposter');
$assert($code2 === 0 && $err2 === '', 'Fixture title noposter route must render cleanly: ' . $err2);
$assert(strpos($noposter_html, 'aat-lunara-review-module') === false && strpos($noposter_html, 'Featured in Lunara Film Debriefs') !== false && strpos($noposter_html, 'Counter Program') !== false, 'Film dossier without a direct review must still render Featured in Lunara Film Debriefs.');

// 6. Security & PHP 8 safety: non-scalar score meta and encoded <script> payloads in Debrief notes.
add_test_post($pdo, 199, 'review', 'publish', '2026-03-16 10:00:00', 'Script Trap Review', 'https://example.test/reviews/script-trap/', array(
    '_lunara_imdb_title_id' => 'tt0110912',
    '_lunara_theme_echo' => 'Titanic (1997) [tt0120338] - <script>alert(1)</script> &lt;script&gt;alert(2)&lt;/script&gt; Real insight survives.',
));
$GLOBALS['meta_store'][199]['_lunara_score'] = array('bad' => 'array');
$assert($aat->get_review_score_display(199) === '', 'Non-scalar _lunara_score must return empty string cleanly under PHP 8.');
unset($GLOBALS['transients']['aat_debrief_refs_v1_tt0120338']);
$sanitized_apps = $aat->get_debrief_appearances_for_title_id('tt0120338', 10);
$trap_row = null;
foreach ($sanitized_apps as $sa) { if ($sa['review_id'] === 199) { $trap_row = $sa; } }
$assert($trap_row !== null && strpos($trap_row['reason'], 'alert(') === false && strpos($trap_row['reason'], 'Real insight survives.') !== false, 'Debrief cross-link note must strip literal and entity-encoded script payloads while keeping prose.');

if (!empty($failures)) {
    fwrite(STDERR, "Film dossier crosslinks runtime failed:\n- " . implode("\n- ", $failures) . "\n");
    exit(1);
}
echo "Film dossier crosslinks runtime passed: {$checks} checks.\n";
