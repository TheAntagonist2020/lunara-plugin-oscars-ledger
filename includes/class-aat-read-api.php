<?php
/**
 * Oscar Ledger read API: the public lunara-ledger/v1 REST namespace.
 *
 * Read-only JSON over the live Oscars tables, meaning the master awards table
 * and the reporting tables that every bundled import rebuilds. It adds no
 * tables and no writes, and it needs no keys and exposes no admin data. Every
 * parameter is allowlisted, and every value reaches SQL through
 * $wpdb->prepare(). Answers are cached under the dataset stamp, which changes
 * on every completed import, so a new dataset never serves an old answer.
 *
 * Routes (all GET):
 *   /status                        live counts, dataset stamp and source
 *   /ceremonies, /categories       the lists, with their stats
 *   /nominations                   filtered, sorted, paged records
 *   /facets                        disjunctive counts for every filter
 *   /groups                        results grouped by ceremony, category, film, person or company
 *   /search                        typeahead over people, films, companies, categories and years
 *   /entities/{tt|nm|co id}        one film, person or company with its record
 *   /showcase                      homepage interactive Oscars band showcase payload
 *   /compare                       head-to-head comparison across 2 to 4 entities
 *   /timeline                      98-ceremony chronological ledger with Best Picture & top film
 *   /connections/{tt|nm|co id}     head-to-head category rivals & frequent Oscar collaborators
 *   /duels                         curated & SQL-backed iconic head-to-head matchups
 *   /atlas, /faces                 the whole ledger as one file, and pictures in batches (class-aat-atlas.php)
 *
 * Filters, shared by /nominations, /facets and /groups:
 *   ceremony (1..N; takes precedence over decade), decade (1920, 1930, ...),
 *   class, category (a slug; implies its class), winner=1, and entity (up to
 *   four IMDb IDs, comma-separated, all of which must appear on a record).
 */

if (!defined('ABSPATH')) {
    exit;
}

final class AAT_Read_API {

    const NS = 'lunara-ledger/v1';
    const CACHE_GROUP = 'aat_read_api';
    const CACHE_TTL = 21600; // 6 hours; the stamp retires old answers sooner.
    // Bump when an answer's shape or content rules change. Cache keys used
    // AAT_VERSION, so every deploy (even CSS-only) threw away every cached answer
    // and the first Explorer visit after it took about 8s.
    const RESPONSE_SCHEMA = 5;
    const PER_PAGE_DEFAULT = 25;
    const PER_PAGE_MAX = 100; // As the REST API of WordPress. The wall of the explorer has so many pictures.
    const MAX_ENTITIES = 4;
    const ID_PATTERN = '/^(tt|nm|co)\d{6,10}$/';
    /** The columns serialize_records() reads, over from_sql(). */
    const RECORD_FIELDS = 'f.source_award_id AS id, f.ceremony, f.winner, f.category_slug, ce.year_label, c.canonical_category, c.award_class,'
        . ' a.category AS category_as_given, a.film, a.film_id, a.name, a.nominees, a.nominee_ids, a.detail, a.note, a.citation';
    // The Academy's own words in the note of a name that it only considered, of a write-in
    // candidate and of a nomination that it took back.
    const UNOFFICIAL = 'THIS IS NOT AN OFFICIAL NOMINATION';
    const HOME_STRIP_SIZES = '(max-width: 759px) min(31vw, 180px), (max-width: 999px) min(19vw, 180px), 168px';

    /** Allowlisted Records & Milestones preset keys (all SQL-computed, zero hardcoded entity IDs). */
    const PRESETS = array(
        'most-wins-film',
        'most-nominated-people',
        'big-five',
        'acting-sweeps',
        'international-milestones',
        'unwon',
    );

    /** Display names for the dataset's award classes. URL values stay the dataset codes. */
    const CLASS_LABELS = array(
        'Title' => 'Films',
        'Acting' => 'Acting',
        'Directing' => 'Directing',
        'Writing' => 'Writing',
        'Music' => 'Music',
        'Production' => 'Craft',
        'SciTech' => 'Scientific & Technical',
        'Special' => 'Honorary & Special',
    );

    public static function init() {
        if (function_exists('add_action')) {
            add_action('rest_api_init', array(__CLASS__, 'register_routes'));
        }
        if (function_exists('add_filter')) {
            add_filter('lunara_debrief_oscars_summary', array(__CLASS__, 'filter_debrief_oscars_summary'), 10, 2);
        }
    }

    /**
     * Filter callback supplying canonical Oscars summary counts to Core Debrief
     * pairing payloads when no earlier filter provided an explicit summary.
     *
     * @param mixed  $summary Existing filtered value.
     * @param string $imdb_id IMDb title ID.
     * @return array
     */
    public static function filter_debrief_oscars_summary($summary, $imdb_id) {
        if (is_array($summary) && array_key_exists('available', $summary)) {
            return $summary;
        }
        return self::entity_summary((string) $imdb_id);
    }

    /**
     * Read-only canonical Oscars summary for a film IMDb ID (tt\d{6,10}).
     * Safe to call even when tables or cache helpers are not yet initialized.
     *
     * @param string $imdb_id IMDb title ID.
     * @return array{available:bool,nominations:int,wins:int,ceremonies:int,url:string}
     */
    public static function entity_summary(string $imdb_id): array {
        $empty = array(
            'available' => false,
            'nominations' => 0,
            'wins' => 0,
            'ceremonies' => 0,
            'url' => '',
        );
        $id = strtolower(trim($imdb_id));
        if (!preg_match('/^tt\d{6,10}$/', $id)) {
            return $empty;
        }
        global $wpdb;
        if (!is_object($wpdb) || empty($wpdb->prefix) || !method_exists($wpdb, 'get_row') || !method_exists($wpdb, 'prepare')) {
            return $empty;
        }

        $build = function () use ($id, $empty) {
            global $wpdb;
            $suppress = method_exists($wpdb, 'suppress_errors') ? $wpdb->suppress_errors(true) : null;
            $had_last_error = property_exists($wpdb, 'last_error');
            $prev_error = $had_last_error ? $wpdb->last_error : '';
            if ($had_last_error) {
                $wpdb->last_error = '';
            }
            $row = null;
            $caught = false;
            try {
                $row = self::get_row(
                    'SELECT e.entity_id, COALESCE(s.nominations, 0) AS nominations, COALESCE(s.wins, 0) AS wins, COALESCE(s.ceremonies, 0) AS ceremonies'
                    . ' FROM ' . self::table('aat_entities') . ' e LEFT JOIN ' . self::table('aat_entity_stats') . ' s ON s.entity_id = e.entity_id'
                    . ' WHERE e.entity_id = %s LIMIT 1',
                    array($id)
                );
                $db_error = $had_last_error && !empty($wpdb->last_error);
            } catch (\Throwable $e) {
                $caught = true;
                $db_error = true;
            } finally {
                if ($suppress !== null) {
                    $wpdb->suppress_errors($suppress);
                }
                if ($had_last_error && !$db_error) {
                    $wpdb->last_error = $prev_error;
                }
            }
            if ($caught || $db_error) {
                return self::unavailable();
            }
            if (!is_array($row) || (int) ($row['nominations'] ?? 0) <= 0) {
                return $empty;
            }
            $url = '';
            if (class_exists('Academy_Awards_Table') && method_exists('Academy_Awards_Table', 'get_instance')) {
                $plugin = self::plugin();
                if (is_object($plugin) && method_exists($plugin, 'build_entity_url_from_id')) {
                    $url = (string) $plugin->build_entity_url_from_id($id);
                }
            }
            if ($url === '') {
                $url = function_exists('home_url') ? (string) home_url('/oscars/title/' . $id . '/') : '/oscars/title/' . $id . '/';
            }
            return array(
                'available' => true,
                'nominations' => (int) $row['nominations'],
                'wins' => (int) $row['wins'],
                'ceremonies' => (int) $row['ceremonies'],
                'url' => $url,
            );
        };

        $data = self::can_cache()
            ? self::cached(array('entity_summary', $id), false, $build)
            : $build();

        return is_array($data) && array_key_exists('available', $data) ? $data : $empty;
    }

    /**
     * Read-only PHP search helper for Theme federated search and internal callers.
     * Never returns WP_Error; falls back to an empty structured payload when unavailable.
     *
     * @param string $q       Raw search query (2..80 chars).
     * @param int    $limit   Max flat results (1..20).
     * @param bool   $grouped Include grouped buckets (films, people, ceremonies, categories, studios).
     * @return array
     */
    public static function search_data(string $q, int $limit = 10, bool $grouped = true): array {
        $clean = function_exists('wp_strip_all_tags') ? wp_strip_all_tags($q) : strip_tags($q);
        $q = trim((string) preg_replace('/\s+/u', ' ', (string) $clean));
        $empty = array('query' => $q, 'results' => array());
        if ($grouped) {
            $empty['groups'] = self::empty_search_groups();
        }
        $length = function_exists('mb_strlen') ? mb_strlen($q) : strlen($q);
        if ($length < 2 || $length > 80) {
            return $empty;
        }
        $limit = max(1, min(20, $limit));
        global $wpdb;
        if (!class_exists('Academy_Awards_Table') || !is_object($wpdb) || empty($wpdb->prefix) || !method_exists($wpdb, 'get_results') || !method_exists($wpdb, 'prepare')) {
            return $empty;
        }

        $build = function () use ($q, $limit, $grouped) {
            global $wpdb;
            $suppress = method_exists($wpdb, 'suppress_errors') ? $wpdb->suppress_errors(true) : null;
            try {
                return self::build_search_payload($q, '', $limit, $grouped);
            } finally {
                if ($suppress !== null) {
                    $wpdb->suppress_errors($suppress);
                }
            }
        };

        $data = self::can_cache()
            ? self::cached(array('search', strtolower($q), '', $limit, $grouped ? 1 : 0), false, $build)
            : $build();

        if (!is_array($data) || (function_exists('is_wp_error') && is_wp_error($data))) {
            return $empty;
        }
        return $data;
    }

    /**
     * Read-only PHP showcase payload for the Homepage interactive Oscars band.
     * Never returns WP_Error; falls back to an empty structured payload when unavailable.
     *
     * @param int $filmstrip_limit Number of filmstrip items (1..16).
     * @return array
     */
    public static function homepage_showcase_data(int $filmstrip_limit = 8): array {
        $filmstrip_limit = max(1, min(16, $filmstrip_limit));
        $fallback = self::empty_showcase_payload();
        if (!self::wpdb_ready()) {
            return $fallback;
        }
        $persistent = self::can_cache() && function_exists('get_transient') && function_exists('set_transient');
        $build = function () use ($filmstrip_limit) {
            return self::build_homepage_showcase_payload($filmstrip_limit);
        };
        $data = self::can_cache()
            ? self::cached(array('homepage_showcase', $filmstrip_limit), $persistent, $build)
            : $build();
        if (!is_array($data) || (function_exists('is_wp_error') && is_wp_error($data))) {
            return $fallback;
        }
        return $data;
    }

    /**
     * Read-only PHP head-to-head comparison helper for 2 to 4 canonical entities.
     * When $entity_ids is empty, defaults to the primary showcase matchup.
     * Never returns WP_Error; falls back to unavailable payload when DB/entities fail.
     *
     * @param array<int,string> $entity_ids IMDb entity IDs (tt|nm|co).
     * @return array
     */
    public static function head_to_head_data(array $entity_ids = array()): array {
        $fallback = self::empty_head_to_head_payload();
        if ($entity_ids === array()) {
            $showcase = self::homepage_showcase_data();
            if (!empty($showcase['matchups'][0]) && is_array($showcase['matchups'][0])) {
                $first = $showcase['matchups'][0];
                return array(
                    'available' => true,
                    'entities' => (array) ($first['entities'] ?? array()),
                    'left' => $first['left'] ?? null,
                    'right' => $first['right'] ?? null,
                    'comparison' => (array) ($first['comparison'] ?? self::empty_comparison()),
                );
            }
            return $fallback;
        }
        if (!self::wpdb_ready()) {
            return $fallback;
        }
        $parsed = self::normalize_compare_ids($entity_ids);
        if (!$parsed['valid']) {
            return $fallback;
        }
        $ids = $parsed['ids'];
        $build = function () use ($ids) {
            return self::build_head_to_head_payload($ids);
        };
        $data = self::can_cache()
            ? self::cached(array('head_to_head', $ids), false, $build)
            : $build();
        if (!is_array($data) || (function_exists('is_wp_error') && is_wp_error($data))) {
            return $fallback;
        }
        return $data;
    }

    /**
     * Whether one row of the ledger counts as a nomination. Such a row stays in the record,
     * and no count holds it. A winner always counts: at the 2nd ceremony the Academy named
     * its winners and no nominees. The rebuild keeps the answer as `official` on each fact.
     */
    public static function is_nomination($row): bool {
        return !empty($row['winner']) || strpos((string) ($row['note'] ?? ''), self::UNOFFICIAL) === false;
    }

    public static function register_routes() {
        $routes = array(
            '/status' => 'route_status',
            '/ceremonies' => 'route_ceremonies',
            '/categories' => 'route_categories',
            '/nominations' => 'route_nominations',
            '/facets' => 'route_facets',
            '/groups' => 'route_groups',
            '/search' => 'route_search',
            '/entities/(?P<id>(?:tt|nm|co)\d{6,10})' => 'route_entity',
            '/showcase' => 'route_showcase',
            '/compare' => 'route_compare',
            '/timeline' => 'route_timeline',
            '/connections/(?P<id>(?:tt|nm|co)\d{6,10})' => 'route_connections',
            '/duels' => 'route_duels',
        );
        foreach ($routes as $route => $callback) {
            register_rest_route(self::NS, $route, array(
                'methods' => WP_REST_Server::READABLE,
                'callback' => array(__CLASS__, $callback),
                'permission_callback' => '__return_true',
            ));
        }
    }

    /* ------------------------------------------------------------------
     * Routes
     * ------------------------------------------------------------------ */

    public static function route_status(WP_REST_Request $request) {
        $data = self::cached(array('status'), true, function () {
            global $wpdb;
            $facts = self::table('aat_award_facts');
            $totals = $wpdb->get_row("SELECT COALESCE(SUM(official), 0) AS nominations, COALESCE(SUM(winner), 0) AS wins FROM $facts", ARRAY_A); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
            if (!is_array($totals)) {
                return self::unavailable();
            }
            $by_type = $wpdb->get_results('SELECT entity_type, COUNT(*) AS n FROM ' . self::table('aat_entity_stats') . ' WHERE ceremonies > 0 GROUP BY entity_type', ARRAY_A); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
            $entities = array('films' => 0, 'people' => 0, 'companies' => 0);
            foreach ((array) $by_type as $row) {
                $kind = self::kind_from_type($row['entity_type'] ?? '');
                if ($kind !== '') {
                    $entities[$kind === 'film' ? 'films' : ($kind === 'person' ? 'people' : 'companies')] = (int) $row['n'];
                }
            }
            return array(
                'plugin_version' => AAT_VERSION,
                'dataset' => array(
                    'stamp' => self::stamp(),
                    'nominations' => (int) $totals['nominations'],
                    'wins' => (int) $totals['wins'],
                    'ceremonies' => (int) $wpdb->get_var('SELECT COUNT(*) FROM ' . self::table('aat_ceremonies')), // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
                    'categories' => (int) $wpdb->get_var('SELECT COUNT(*) FROM ' . self::table('aat_categories')), // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
                    'entities' => $entities,
                ),
                'source' => 'Compiled and fact-checked by Lunara Film against the Academy\'s official record',
            );
        });
        if (is_array($data)) {
            $data['plugin_version'] = AAT_VERSION; // Always the running version, never a cached one.
            if (class_exists('AAT_Explorer_Store')) {
                $data['explorer_snapshots'] = AAT_Explorer_Store::report();
            }
            if (class_exists('AAT_Page_Store')) {
                $data['page_store'] = AAT_Page_Store::report(); // 2.8.15: warm progress, live.
            }
        }
        return self::respond($data);
    }

    public static function route_ceremonies(WP_REST_Request $request) {
        $data = self::cached(array('ceremonies'), true, function () {
            global $wpdb;
            $rows = $wpdb->get_results(
                'SELECT ce.ceremony, ce.year_label, ce.sort_year, COALESCE(s.nominations, 0) AS nominations, COALESCE(s.wins, 0) AS wins, COALESCE(s.categories_total, 0) AS categories'
                . ' FROM ' . self::table('aat_ceremonies') . ' ce LEFT JOIN ' . self::table('aat_ceremony_stats') . ' s ON s.ceremony = ce.ceremony'
                . ' ORDER BY ce.ceremony DESC',
                ARRAY_A
            ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
            if (!is_array($rows)) {
                return self::unavailable();
            }
            $plugin = self::plugin();
            $items = array();
            foreach ($rows as $row) {
                $n = (int) $row['ceremony'];
                $items[] = array(
                    'ceremony' => $n,
                    'label' => $plugin->ordinal($n),
                    'year_label' => (string) $row['year_label'],
                    'year' => (int) $row['sort_year'],
                    'nominations' => (int) $row['nominations'],
                    'wins' => (int) $row['wins'],
                    'categories' => (int) $row['categories'],
                    'url' => $plugin->get_ceremony_url($n),
                );
            }
            return array('items' => $items);
        });
        return self::respond($data);
    }

    public static function route_categories(WP_REST_Request $request) {
        $data = self::cached(array('categories'), true, function () {
            $plugin = self::plugin();
            $items = array();
            foreach (self::category_map() as $slug => $category) {
                $items[] = array(
                    'slug' => $slug,
                    'name' => self::category_name($category['canonical']),
                    'canonical' => $category['canonical'],
                    'class' => $category['class'],
                    'class_label' => self::class_label($category['class']),
                    'nominations' => $category['nominations'],
                    'wins' => $category['wins'],
                    'first_ceremony' => $category['first_ceremony'],
                    'last_ceremony' => $category['last_ceremony'],
                    'url' => $plugin->get_category_url($category['canonical']),
                );
            }
            return array('items' => $items);
        });
        return self::respond($data);
    }

    public static function route_nominations(WP_REST_Request $request) {
        $filters = self::parse_filters($request);
        if (is_wp_error($filters)) {
            return $filters;
        }
        $paging = self::parse_paging($request);
        $sort = self::param($request, 'sort') === 'oldest' ? 'oldest' : 'newest';

        $data = self::cached(array('nominations', $filters, $paging, $sort), false, function () use ($filters, $paging, $sort) {
            global $wpdb;
            list($where, $params) = self::where($filters);
            $from = self::from_sql();

            $totals = self::get_row("SELECT COUNT(*) AS total, COALESCE(SUM(f.official), 0) AS nominations, COALESCE(SUM(f.winner), 0) AS wins $from WHERE $where", $params);
            if (!is_array($totals)) {
                return self::unavailable();
            }
            $order = $sort === 'oldest' ? 'f.ceremony ASC, f.source_award_id ASC' : 'f.ceremony DESC, f.source_award_id ASC';
            $rows = self::get_results(
                'SELECT ' . self::RECORD_FIELDS . " $from WHERE $where ORDER BY $order LIMIT %d OFFSET %d",
                array_merge($params, array($paging['per_page'], ($paging['page'] - 1) * $paging['per_page']))
            );
            if (!is_array($rows)) {
                return self::unavailable();
            }

            $total = (int) $totals['total'];
            return array(
                'total' => $total, // Every row of the list. The next number leaves out what is not official.
                'nominations' => (int) $totals['nominations'],
                'wins' => (int) $totals['wins'],
                'page' => $paging['page'],
                'per_page' => $paging['per_page'],
                'pages' => (int) max(1, ceil($total / $paging['per_page'])),
                'sort' => $sort,
                'filters' => self::public_filters($filters),
                'items' => self::serialize_records($rows),
            );
        });
        return self::respond($data);
    }

    /**
     * Every row of one ceremony as records, in the order of the ledger. The page of
     * a ceremony (class-aat-ceremony-page.php) stands on this one answer.
     *
     * @return array The records, or array() when the ledger holds none.
     */
    public static function ceremony_records(int $ceremony): array {
        if ($ceremony <= 0) {
            return array();
        }
        $records = self::cached(array('ceremony_records', $ceremony), false, function () use ($ceremony) {
            $rows = self::get_results('SELECT ' . self::RECORD_FIELDS . ' ' . self::from_sql() . ' WHERE f.ceremony = %d ORDER BY f.source_award_id ASC', array($ceremony));
            return is_array($rows) ? self::serialize_records($rows) : self::unavailable();
        });
        return is_array($records) ? $records : array();
    }

    /**
     * Every row of one race as records, the newest ceremony first. The page of a race
     * (class-aat-category-page.php) stands on this one answer.
     *
     * @return array The records, or array() when the ledger holds none.
     */
    public static function category_records(string $slug): array {
        if ($slug === '') {
            return array();
        }
        $records = self::cached(array('category_records', $slug), false, function () use ($slug) {
            $rows = self::get_results('SELECT ' . self::RECORD_FIELDS . ' ' . self::from_sql() . ' WHERE f.category_slug = %s ORDER BY f.ceremony DESC, f.source_award_id ASC', array($slug));
            return is_array($rows) ? self::serialize_records($rows) : self::unavailable();
        });
        return is_array($records) ? $records : array();
    }

    /** Everybody with an IMDb number who has an honor or a scientific award: number => name. */
    public static function honored_people(): array {
        $people = self::cached(array('honored_people'), false, function () {
            $rows = self::get_results('SELECT DISTINCT n.entity_id AS id, n.entity_label AS name FROM ' . self::table('aat_award_nominees') . ' n INNER JOIN ' . self::table('aat_categories') . " c ON c.category_slug = n.category_slug WHERE n.entity_type = 'name' AND c.award_class IN ('Special', 'SciTech')");
            return is_array($rows) ? array_column($rows, 'name', 'id') : self::unavailable();
        });
        return is_array($people) ? $people : array();
    }

    /**
     * Every row of one film, person or company as records, the oldest ceremony first. Its page
     * (class-aat-entity-page.php) stands on this answer and on the next one.
     *
     * @return array The records, or array() when the ledger holds none.
     */
    public static function entity_records(string $id): array {
        if (!preg_match(self::ID_PATTERN, $id)) {
            return array();
        }
        $records = self::cached(array('entity_records', $id), false, function () use ($id) {
            // A person or company is asked through the index of its credits: a row test for each row of the ledger is much slower.
            list($where, $params) = strpos($id, 'tt') === 0
                ? self::where(array('entities' => array($id)))
                : array('f.source_award_id IN (SELECT n.source_award_id FROM ' . self::table('aat_award_nominees') . ' n WHERE n.entity_id = %s)', array($id));
            $rows = self::get_results('SELECT ' . self::RECORD_FIELDS . ' ' . self::from_sql() . " WHERE $where ORDER BY f.ceremony ASC, f.source_award_id ASC", $params);
            return is_array($rows) ? self::serialize_records($rows) : self::unavailable();
        });
        return is_array($records) ? $records : array();
    }

    /**
     * Every row of some races, each race one time.
     *
     * @param array $races array(ceremony, slug) for each race.
     * @return array "ceremony/slug" => records
     */
    public static function race_records(array $races): array {
        $keys = array();
        foreach ($races as list($ceremony, $slug)) {
            $keys[(int) $ceremony . '/' . $slug] = array((int) $ceremony, (string) $slug);
        }
        if (!$keys) {
            return array();
        }
        ksort($keys);
        $records = self::cached(array('race_records', array_keys($keys)), false, function () use ($keys) {
            $where = implode(' OR ', array_fill(0, count($keys), '(f.ceremony = %d AND f.category_slug = %s)'));
            $rows = self::get_results('SELECT ' . self::RECORD_FIELDS . ' ' . self::from_sql() . " WHERE $where ORDER BY f.source_award_id ASC", array_merge(...array_values($keys)));
            return is_array($rows) ? self::serialize_records($rows) : self::unavailable();
        });
        $found = array();
        foreach (is_array($records) ? $records : array() as $record) {
            $found[$record['ceremony'] . '/' . $record['category']['slug']][] = $record;
        }
        return $found;
    }

    public static function route_facets(WP_REST_Request $request) {
        $filters = self::parse_filters($request);
        if (is_wp_error($filters)) {
            return $filters;
        }

        $data = self::cached(array('facets', $filters), false, function () use ($filters) {
            $from = self::from_sql();
            $plugin = self::plugin();

            list($where, $params) = self::where($filters);
            $totals = self::get_row("SELECT COUNT(*) AS total, COALESCE(SUM(f.winner), 0) AS wins $from WHERE $where", $params);
            if (!is_array($totals)) {
                return self::unavailable();
            }

            // Each facet counts with every filter except its own (disjunctive),
            // so a chip always shows what choosing it would return.
            list($where, $params) = self::where($filters, array('class', 'category'));
            $class_rows = self::get_results("SELECT c.award_class AS k, COUNT(*) AS n, COALESCE(SUM(f.winner), 0) AS w $from WHERE $where GROUP BY c.award_class", $params);

            list($where, $params) = self::where($filters, array('category'));
            $category_rows = self::get_results("SELECT f.category_slug AS k, c.canonical_category AS canonical, COUNT(*) AS n, COALESCE(SUM(f.winner), 0) AS w $from WHERE $where GROUP BY f.category_slug, c.canonical_category", $params);

            list($where, $params) = self::where($filters, array('ceremony', 'decade'));
            $decade_rows = self::get_results("SELECT FLOOR(ce.sort_year / 10) * 10 AS k, COUNT(*) AS n, COALESCE(SUM(f.winner), 0) AS w $from WHERE $where GROUP BY k ORDER BY k ASC", $params);
            $ceremony_rows = self::get_results("SELECT f.ceremony AS k, ce.year_label AS year_label, COUNT(*) AS n, COALESCE(SUM(f.winner), 0) AS w $from WHERE $where GROUP BY f.ceremony, ce.year_label ORDER BY f.ceremony DESC", $params);

            if (!is_array($class_rows) || !is_array($category_rows) || !is_array($decade_rows) || !is_array($ceremony_rows)) {
                return self::unavailable();
            }

            $classes = array();
            foreach ($class_rows as $row) {
                $classes[] = array('value' => (string) $row['k'], 'label' => self::class_label((string) $row['k']), 'nominations' => (int) $row['n'], 'wins' => (int) $row['w']);
            }
            usort($classes, function ($a, $b) {
                return strcmp($a['label'], $b['label']);
            });

            $categories = array();
            foreach ($category_rows as $row) {
                $categories[] = array('value' => (string) $row['k'], 'label' => self::category_name((string) $row['canonical']), 'nominations' => (int) $row['n'], 'wins' => (int) $row['w']);
            }
            usort($categories, function ($a, $b) {
                return strcasecmp($a['label'], $b['label']);
            });

            $decades = array();
            foreach ($decade_rows as $row) {
                $decade = (int) $row['k'];
                if ($decade > 0) {
                    $decades[] = array('value' => $decade, 'label' => $decade . 's', 'nominations' => (int) $row['n'], 'wins' => (int) $row['w']);
                }
            }

            $ceremonies = array();
            foreach ($ceremony_rows as $row) {
                $n = (int) $row['k'];
                $ceremonies[] = array('value' => $n, 'label' => $plugin->ordinal($n), 'year_label' => (string) $row['year_label'], 'nominations' => (int) $row['n'], 'wins' => (int) $row['w']);
            }

            return array(
                'total' => (int) $totals['total'],
                'wins' => (int) $totals['wins'],
                'filters' => self::public_filters($filters),
                'class' => $classes,
                'category' => $categories,
                'decade' => $decades,
                'ceremony' => $ceremonies,
            );
        });
        return self::respond($data);
    }

    public static function route_groups(WP_REST_Request $request) {
        $filters = self::parse_filters($request);
        if (is_wp_error($filters)) {
            return $filters;
        }
        $by = self::param($request, 'by');
        if (!in_array($by, array('ceremony', 'category', 'film', 'person', 'company'), true)) {
            return self::invalid('by', 'Use by=ceremony, category, film, person or company.');
        }
        $sort_param = self::param($request, 'sort');
        if ($sort_param !== '' && !in_array($sort_param, array('wins', 'nominations'), true)) {
            return self::invalid('sort', 'Use sort=wins or sort=nominations.');
        }
        $effective_sort = $sort_param !== ''
            ? $sort_param
            : (in_array($filters['preset'], array('most-nominated-people', 'unwon'), true) ? 'nominations' : 'wins');
        $paging = self::parse_paging($request);
        $only = self::param($request, 'only'); // 'total' is the number of groups without the groups, 'items' the other way round.
        if (!in_array($only, array('', 'total', 'items'), true)) {
            return self::invalid('only', 'Use only=total or only=items.');
        }

        $data = self::cached(array('groups', $by, $filters, $only === 'total' ? array() : $paging, $effective_sort, $only), false, function () use ($filters, $by, $paging, $effective_sort, $only) {
            $from = self::from_sql();
            $plugin = self::plugin();
            list($where, $params) = self::where($filters, array(), true);
            $having = '';
            if ($filters['preset'] === 'unwon' && !in_array($by, array('person', 'company'), true)) {
                $stats_table = self::table('aat_entity_stats');
                $where .= " AND f.film_entity_id <> '' AND EXISTS (SELECT 1 FROM $stats_table fes WHERE fes.entity_id = f.film_entity_id AND fes.nominations > 0 AND fes.wins = 0)";
            } elseif ($filters['preset'] === 'most-wins-film' && $by === 'film') {
                $having = ' HAVING COUNT(DISTINCT CASE WHEN f.winner = 1 THEN f.source_award_id END) > 0';
            } elseif ($filters['preset'] === 'most-nominated-people') {
                $where .= ' AND f.official = 1';
            }

            // What makes a group, its name, and the order of the list.
            $grouped = $from;
            $grouped_params = $params;
            $order = $effective_sort === 'nominations' ? 'n DESC, w DESC, e.label ASC' : 'w DESC, n DESC, e.label ASC';
            if ($by === 'ceremony') {
                $key = 'f.ceremony';
                $name = 'ce.year_label';
                $order = 'f.ceremony DESC';
            } elseif ($by === 'category') {
                $key = 'f.category_slug';
                $name = 'c.canonical_category';
                $order = 'n DESC, f.category_slug ASC';
            } elseif ($by === 'film') {
                $key = 'f.film_entity_id';
                $name = 'e.label';
                $where .= " AND f.film_entity_id <> ''";
            } else {
                $key = 'g.entity_id';
                $name = 'e.label';
                $grouped .= ' INNER JOIN ' . self::table('aat_award_nominees') . ' g ON g.source_award_id = f.source_award_id AND g.entity_type = %s';
                array_unshift($grouped_params, $by === 'person' ? 'name' : 'company');
                if ($filters['preset'] === 'unwon') {
                    $stats_table = self::table('aat_entity_stats');
                    $where .= " AND EXISTS (SELECT 1 FROM $stats_table es WHERE es.entity_id = g.entity_id AND es.nominations > 0 AND es.wins = 0)";
                }
            }

            $rows = array();
            $before = ($paging['page'] - 1) * $paging['per_page'];
            if ($only !== 'total') {
                $named = $name === 'e.label' ? $grouped . ' LEFT JOIN ' . self::table('aat_entities') . " e ON e.entity_id = $key" : $grouped;
                $counts = 'COUNT(DISTINCT CASE WHEN f.official = 1 THEN f.source_award_id END) AS n, COUNT(DISTINCT CASE WHEN f.winner = 1 THEN f.source_award_id END) AS w';
                $rows = self::get_results("SELECT $key AS k, $name AS name, $counts $named WHERE $where GROUP BY $key, $name$having ORDER BY $order LIMIT %d OFFSET %d", array_merge($grouped_params, array($paging['per_page'], $before)));
                if (!is_array($rows)) {
                    return self::unavailable();
                }
            }
            $total = null;
            if ($only !== 'total' && count($rows) < $paging['per_page'] && ($rows || $before === 0)) {
                $total = $before + count($rows); // The list ends on this page, so its length needs no question.
            } elseif ($only !== 'items') {
                $total = self::get_var($having !== ''
                    ? "SELECT COUNT(*) FROM (SELECT $key $grouped WHERE $where GROUP BY $key$having) AS aat_group_totals"
                    : "SELECT COUNT(DISTINCT $key) $grouped WHERE $where", $grouped_params);
                if ($total === null) {
                    return self::unavailable();
                }
            }

            $leads = self::group_leads($by, array_column($rows, 'k'), $from, $where, $params);
            $items = array();
            foreach ($rows as $row) {
                $item = array('nominations' => (int) $row['n'], 'wins' => (int) $row['w']);
                if ($by !== 'film') {
                    $item['lead_film'] = $leads[(string) $row['k']] ?? '';
                }
                if ($by === 'ceremony') {
                    $n = (int) $row['k'];
                    $item = array('value' => $n, 'label' => $plugin->ordinal($n), 'year_label' => (string) $row['name'], 'url' => $plugin->get_ceremony_url($n)) + $item;
                } elseif ($by === 'category') {
                    $item = array('value' => (string) $row['k'], 'label' => self::category_name((string) $row['name']), 'url' => $plugin->get_category_url((string) $row['name'])) + $item;
                } else {
                    $id = (string) $row['k'];
                    $item = array('value' => $id, 'label' => (string) $row['name'], 'kind' => $by, 'url' => $plugin->build_entity_url_from_id($id)) + $item;
                }
                $items[] = $item;
            }

            return array(
                'by' => $by,
                'sort' => $effective_sort,
                'total' => $total === null ? null : (int) $total,
                'page' => $paging['page'],
                'per_page' => $paging['per_page'],
                'pages' => $total === null ? null : (int) max(1, ceil($total / $paging['per_page'])),
                'filters' => self::public_filters($filters),
                'items' => $items,
            );
        });
        return self::respond($data);
    }

    /**
     * One lead film per group, for the Explorer's poster: the group's winner
     * with a film (Best Picture first, then the most recent ceremony), else
     * its most recent nominated film. Same filters as the list itself.
     *
     * @return array Group key => IMDb title ID.
     */
    private static function group_leads($by, $keys, $from, $where, $params) {
        $keys = array_values(array_unique(array_map('strval', (array) $keys)));
        if (empty($keys) || $by === 'film') {
            return array();
        }
        $join = '';
        $join_params = array();
        if ($by === 'ceremony') {
            $column = 'f.ceremony';
        } elseif ($by === 'category') {
            $column = 'f.category_slug';
        } else {
            $column = 'g.entity_id';
            $join = ' INNER JOIN ' . self::table('aat_award_nominees') . ' g ON g.source_award_id = f.source_award_id AND g.entity_type = %s';
            $join_params = array($by === 'person' ? 'name' : 'company');
        }

        $leads = array();
        foreach (array(' AND f.winner = 1', '') as $winners_only) {
            $open = array_values(array_diff($keys, array_keys($leads)));
            if (empty($open)) {
                break;
            }
            $placeholders = implode(',', array_fill(0, count($open), '%s'));
            $rows = self::get_results(
                "SELECT $column AS k, f.film_entity_id AS film, f.ceremony AS n, (c.canonical_category = 'BEST PICTURE') AS bp, f.source_award_id AS aid"
                . " $from$join WHERE $where$winners_only AND f.film_entity_id <> '' AND $column IN ($placeholders)",
                array_merge($join_params, $params, $open)
            );
            $best = array();
            foreach ((array) $rows as $row) {
                $key = (string) $row['k'];
                $rank = array((int) $row['bp'], (int) $row['n'], -(int) $row['aid']);
                if (!isset($best[$key]) || self::rank_above($rank, $best[$key]['rank'])) {
                    $best[$key] = array('rank' => $rank, 'film' => strtolower((string) $row['film']));
                }
            }
            foreach ($best as $key => $lead) {
                if (preg_match('/^tt\d{6,10}$/', $lead['film'])) {
                    $leads[$key] = $lead['film'];
                }
            }
        }
        return $leads;
    }

    private static function rank_above($a, $b) {
        foreach ($a as $i => $value) {
            if ($value !== $b[$i]) {
                return $value > $b[$i];
            }
        }
        return false;
    }

    public static function route_search(WP_REST_Request $request) {
        $q = trim((string) preg_replace('/\s+/u', ' ', wp_strip_all_tags((string) self::param($request, 'q'))));
        $length = function_exists('mb_strlen') ? mb_strlen($q) : strlen($q);
        if ($length < 2 || $length > 80) {
            return self::invalid('q', 'Search needs 2 to 80 characters.');
        }
        $kind = self::param($request, 'kind');
        if ($kind !== '' && !in_array($kind, array('film', 'person', 'company'), true)) {
            return self::invalid('kind', 'Use kind=film, person or company.');
        }
        $grouped_raw = self::param($request, 'grouped');
        if ($grouped_raw !== '' && !in_array($grouped_raw, array('0', '1', 'true', 'false'), true)) {
            return self::invalid('grouped', 'Use grouped=1 or grouped=0.');
        }
        $grouped = $grouped_raw === '' ? true : in_array($grouped_raw, array('1', 'true'), true);
        $limit = max(1, min(20, (int) (self::param($request, 'limit') ?: 10)));

        $data = self::cached(array('search', strtolower($q), $kind, $limit, $grouped ? 1 : 0), false, function () use ($q, $kind, $limit, $grouped) {
            return self::build_search_payload($q, $kind, $limit, $grouped);
        });
        return self::respond($data);
    }

    private static function empty_search_groups() {
        return array(
            'films' => array(),
            'people' => array(),
            'ceremonies' => array(),
            'categories' => array(),
            'studios' => array(),
        );
    }

    private static function build_search_payload($q, $kind, $limit, $grouped) {
        global $wpdb;
        $plugin = self::plugin();
        $groups = self::empty_search_groups();
        $entities = self::table('aat_entities');
        $stats = self::table('aat_entity_stats');
        $per_group = max(3, min($limit, 6));

        $entity_rows = array();
        $id = strtolower($q);
        $key = '';
        if (preg_match(self::ID_PATTERN, $id)) {
            $rows = self::get_results(
                "SELECT e.entity_id, e.entity_type, e.label, e.sort_label, COALESCE(s.nominations, 0) AS nominations, COALESCE(s.wins, 0) AS wins"
                . " FROM $entities e LEFT JOIN $stats s ON s.entity_id = e.entity_id"
                . " WHERE e.entity_id = %s AND COALESCE(s.ceremonies, 0) > 0",
                array($id)
            );
            if (!is_array($rows)) {
                return self::unavailable();
            }
            $entity_rows = $rows;
        } else {
            $key = self::name_key($q);
            if ($key !== '') {
                $like_any = '%' . $wpdb->esc_like($key) . '%';
                $like_prefix = $wpdb->esc_like($key) . '%';
                $like_word = '% ' . $wpdb->esc_like($key) . '%';

                if ($kind !== '') {
                    $rows = self::get_results(
                        "SELECT e.entity_id, e.entity_type, e.label, e.sort_label, COALESCE(s.nominations, 0) AS nominations, COALESCE(s.wins, 0) AS wins"
                        . " FROM $entities e LEFT JOIN $stats s ON s.entity_id = e.entity_id"
                        . " WHERE e.sort_label LIKE %s AND e.label <> '' AND COALESCE(s.ceremonies, 0) > 0 AND e.entity_type = %s"
                        . ' ORDER BY (e.sort_label LIKE %s) DESC, (e.sort_label LIKE %s) DESC, nominations DESC, e.label ASC LIMIT %d',
                        array($like_any, self::type_from_kind($kind), $like_prefix, $like_word, $limit)
                    );
                    if (!is_array($rows)) {
                        return self::unavailable();
                    }
                    $entity_rows = $rows;
                } elseif ($grouped) {
                    foreach (array('title', 'name', 'company') as $entity_type) {
                        $type_rows = self::get_results(
                            "SELECT e.entity_id, e.entity_type, e.label, e.sort_label, COALESCE(s.nominations, 0) AS nominations, COALESCE(s.wins, 0) AS wins"
                            . " FROM $entities e LEFT JOIN $stats s ON s.entity_id = e.entity_id"
                            . " WHERE e.sort_label LIKE %s AND e.label <> '' AND COALESCE(s.ceremonies, 0) > 0 AND e.entity_type = %s"
                            . ' ORDER BY (e.sort_label LIKE %s) DESC, (e.sort_label LIKE %s) DESC, nominations DESC, e.label ASC LIMIT %d',
                            array($like_any, $entity_type, $like_prefix, $like_word, $per_group)
                        );
                        if (!is_array($type_rows)) {
                            return self::unavailable();
                        }
                        foreach ($type_rows as $row) {
                            $entity_rows[] = $row;
                        }
                    }
                } else {
                    $rows = self::get_results(
                        "SELECT e.entity_id, e.entity_type, e.label, e.sort_label, COALESCE(s.nominations, 0) AS nominations, COALESCE(s.wins, 0) AS wins"
                        . " FROM $entities e LEFT JOIN $stats s ON s.entity_id = e.entity_id"
                        . " WHERE e.sort_label LIKE %s AND e.label <> '' AND COALESCE(s.ceremonies, 0) > 0"
                        . ' ORDER BY (e.sort_label LIKE %s) DESC, (e.sort_label LIKE %s) DESC, nominations DESC, e.label ASC LIMIT %d',
                        array($like_any, $like_prefix, $like_word, $limit)
                    );
                    if (!is_array($rows)) {
                        return self::unavailable();
                    }
                    $entity_rows = $rows;
                }
            }
        }

        $entity_items = array();
        $has_media = class_exists('AAT_Ledger_Media');
        foreach ($entity_rows as $row) {
            $entity_kind = self::kind_from_type($row['entity_type'] ?? '');
            if ($entity_kind === '' || ($kind !== '' && $entity_kind !== $kind)) {
                continue;
            }
            $entity_id = (string) $row['entity_id'];
            $item = array(
                'type' => $entity_kind,
                'id' => $entity_id,
                'name' => (string) $row['label'],
                'nominations' => (int) ($row['nominations'] ?? 0),
                'wins' => (int) ($row['wins'] ?? 0),
                'url' => $plugin->build_entity_url_from_id($entity_id),
                'image' => $has_media ? (string) AAT_Ledger_Media::url(AAT_Ledger_Media::shown($entity_id)) : '',
                'explore' => array('entity' => $entity_id),
            );
            $bucket = $entity_kind === 'film' ? 'films' : ($entity_kind === 'person' ? 'people' : 'studios');
            $groups[$bucket][] = $item;
            $entity_items[] = array(
                'item' => $item,
                'sort_label' => strtolower((string) ($row['sort_label'] ?? self::name_key((string) $row['label']))),
            );
        }

        // Preserve global relevance order in the flat results array when per-type queries ran.
        if ($kind === '' && $grouped && $key !== '' && count($entity_items) > 1) {
            usort($entity_items, function ($a, $b) use ($key) {
                $score = function ($entry) use ($key) {
                    $sl = $entry['sort_label'];
                    return array(
                        strpos($sl, $key) === 0 ? 1 : 0,
                        strpos($sl, ' ' . $key) !== false ? 1 : 0,
                        (int) $entry['item']['nominations'],
                    );
                };
                $sa = $score($a);
                $sb = $score($b);
                if ($sa !== $sb) {
                    return $sb <=> $sa;
                }
                return strcasecmp($a['item']['name'], $b['item']['name']);
            });
        }

        $flat_entities = array_slice(array_column($entity_items, 'item'), 0, $limit);
        $ceremony_items = array();
        $category_items = array();

        if ($kind === '') {
            $ceremony_items = self::match_search_ceremonies($q, $plugin);
            $groups['ceremonies'] = array_slice($ceremony_items, 0, $per_group);

            $category_items = self::match_search_categories($q, $plugin, $per_group);
            $groups['categories'] = $category_items;
        }

        $results = array_merge($ceremony_items, $flat_entities, array_slice($category_items, 0, 3));
        $payload = array(
            'query' => $q,
            'results' => array_slice($results, 0, $limit + 4),
        );
        if ($grouped) {
            $payload['groups'] = $groups;
        }
        return $payload;
    }

    private static function match_search_ceremonies($q, $plugin) {
        $ceremonies_table = self::table('aat_ceremonies');
        $stats_table = self::table('aat_ceremony_stats');
        $rows = array();

        if (preg_match('/^(19[2-9]\d|20\d\d)$/', $q)) {
            $rows = self::get_results(
                "SELECT ce.ceremony, ce.year_label, COALESCE(s.nominations, 0) AS nominations, COALESCE(s.wins, 0) AS wins"
                . " FROM $ceremonies_table ce LEFT JOIN $stats_table s ON s.ceremony = ce.ceremony"
                . ' WHERE ce.sort_year = %d ORDER BY ce.ceremony ASC',
                array((int) $q)
            );
        } elseif (preg_match('/^(19[2-9]\d|20\d\d)\/\d{2}$/', $q)) {
            $rows = self::get_results(
                "SELECT ce.ceremony, ce.year_label, COALESCE(s.nominations, 0) AS nominations, COALESCE(s.wins, 0) AS wins"
                . " FROM $ceremonies_table ce LEFT JOIN $stats_table s ON s.ceremony = ce.ceremony"
                . ' WHERE ce.year_label = %s ORDER BY ce.ceremony ASC',
                array($q)
            );
        } elseif (preg_match('/^(?:(?:the\s+)?(\d{1,3})(?:st|nd|rd|th)?(?:\s+(?:annual\s+)?(?:academy\s+awards?|oscars?|ceremony))?|(?:ceremony|oscars?|academy\s+awards?)\s+#?(\d{1,3})(?:st|nd|rd|th)?)$/i', $q, $cm)) {
            $num = (int) (($cm[1] ?? '') !== '' ? $cm[1] : ($cm[2] ?? 0));
            if ($num >= 1 && $num <= 200) {
                $rows = self::get_results(
                    "SELECT ce.ceremony, ce.year_label, COALESCE(s.nominations, 0) AS nominations, COALESCE(s.wins, 0) AS wins"
                    . " FROM $ceremonies_table ce LEFT JOIN $stats_table s ON s.ceremony = ce.ceremony"
                    . ' WHERE ce.ceremony = %d ORDER BY ce.ceremony ASC',
                    array($num)
                );
            }
        }

        $items = array();
        $seen = array();
        foreach ((array) $rows as $row) {
            $n = (int) ($row['ceremony'] ?? 0);
            if ($n <= 0 || isset($seen[$n])) {
                continue;
            }
            $seen[$n] = true;
            $items[] = array(
                'type' => 'ceremony',
                'id' => (string) $n,
                'name' => sprintf('%s Academy Awards (films of %s)', $plugin->ordinal($n), (string) ($row['year_label'] ?? '')),
                'nominations' => (int) ($row['nominations'] ?? 0),
                'wins' => (int) ($row['wins'] ?? 0),
                'url' => $plugin->get_ceremony_url($n),
                'explore' => array('ceremony' => $n),
            );
        }
        return self::with_lead_pictures('ceremony', $items);
    }

    private static function match_search_categories($q, $plugin, $limit) {
        $needle = strtolower($q);
        $matched = array();
        foreach (self::category_map() as $slug => $category) {
            $name = self::category_name($category['canonical']);
            $haystack = strtolower($name . ' ' . $category['canonical']);
            if (strpos($haystack, $needle) === false) {
                continue;
            }
            $prefix = (strpos(strtolower($name), $needle) === 0 || strpos(strtolower($category['canonical']), $needle) === 0) ? 1 : 0;
            $matched[] = array(
                'prefix' => $prefix,
                'nominations' => (int) $category['nominations'],
                'item' => array(
                    'type' => 'category',
                    'id' => $slug,
                    'name' => $name,
                    'nominations' => (int) $category['nominations'],
                    'wins' => (int) $category['wins'],
                    'url' => $plugin->get_category_url($category['canonical']),
                    'explore' => array('category' => $slug),
                ),
            );
        }
        usort($matched, function ($a, $b) {
            if ($a['prefix'] !== $b['prefix']) {
                return $b['prefix'] <=> $a['prefix'];
            }
            if ($a['nominations'] !== $b['nominations']) {
                return $b['nominations'] <=> $a['nominations'];
            }
            return strcasecmp($a['item']['name'], $b['item']['name']);
        });
        return self::with_lead_pictures('category', array_slice(array_column($matched, 'item'), 0, max(1, (int) $limit)));
    }

    /** The film that stands for a ceremony or a category: its newest winner, Best Picture first, else a nominee. */
    public static function lead_film($by, $key) {
        return self::cached(array('lead', $by, (string) $key), false, function () use ($by, $key) {
            return self::group_leads($by, array($key), self::from_sql(), '1 = 1', array())[$key] ?? '';
        });
    }

    /** A ceremony or a race in the search shows the film that leads it, as in the lists of the Explorer. */
    private static function with_lead_pictures($by, $items) {
        $leads = class_exists('AAT_Ledger_Media') ? self::group_leads($by, array_column($items, 'id'), self::from_sql(), '1 = 1', array()) : array();
        foreach ($items as $index => $item) {
            $items[$index]['image'] = isset($leads[$item['id']]) ? (string) AAT_Ledger_Media::url(AAT_Ledger_Media::for_id($leads[$item['id']])) : '';
        }
        return $items;
    }

    public static function route_entity(WP_REST_Request $request) {
        $id = strtolower((string) $request['id']);
        if (!preg_match(self::ID_PATTERN, $id)) {
            return self::invalid('id', 'Use an IMDb ID such as nm0000122, tt0018773 or co0071509.');
        }

        $data = self::cached(array('entity', $id), false, function () use ($id) {
            global $wpdb;
            $plugin = self::plugin();
            $row = self::get_row(
                'SELECT e.entity_id, e.entity_type, e.label, COALESCE(s.nominations, 0) AS nominations, COALESCE(s.wins, 0) AS wins, COALESCE(s.ceremonies, 0) AS ceremonies,'
                . ' COALESCE(s.first_ceremony, 0) AS first_ceremony, COALESCE(s.last_ceremony, 0) AS last_ceremony'
                . ' FROM ' . self::table('aat_entities') . ' e LEFT JOIN ' . self::table('aat_entity_stats') . ' s ON s.entity_id = e.entity_id WHERE e.entity_id = %s',
                array($id)
            );
            if (!is_array($row) || (int) $row['ceremonies'] <= 0) {
                return new WP_Error('aat_not_found', 'No Oscar record for this ID.', array('status' => 404));
            }

            list($where, $params) = self::where(array('entities' => array($id)) + self::empty_filters());
            $category_rows = self::get_results(
                'SELECT f.category_slug AS k, c.canonical_category AS canonical, COUNT(*) AS n, COALESCE(SUM(f.winner), 0) AS w ' . self::from_sql()
                . " WHERE $where AND f.official = 1 GROUP BY f.category_slug, c.canonical_category ORDER BY n DESC, f.category_slug ASC",
                $params
            );
            $categories = array();
            foreach ((array) $category_rows as $category) {
                $categories[] = array(
                    'slug' => (string) $category['k'],
                    'name' => self::category_name((string) $category['canonical']),
                    'nominations' => (int) $category['n'],
                    'wins' => (int) $category['w'],
                );
            }

            $ceremony = function ($n) use ($plugin) {
                $n = (int) $n;
                if ($n <= 0) {
                    return null;
                }
                $year = (string) self::get_var('SELECT year_label FROM ' . self::table('aat_ceremonies') . ' WHERE ceremony = %d', array($n));
                return array('ceremony' => $n, 'label' => $plugin->ordinal($n), 'year_label' => $year, 'url' => $plugin->get_ceremony_url($n));
            };

            return array(
                'id' => $id,
                'kind' => self::kind_from_type($row['entity_type']),
                'name' => (string) $row['label'],
                'url' => $plugin->build_entity_url_from_id($id),
                'imdb_url' => self::imdb_url($id),
                'nominations' => (int) $row['nominations'],
                'wins' => (int) $row['wins'],
                'ceremonies' => (int) $row['ceremonies'],
                'first_ceremony' => $ceremony($row['first_ceremony']),
                'last_ceremony' => $ceremony($row['last_ceremony']),
                'categories' => $categories,
                'explore' => array('entity' => $id),
            );
        });
        return self::respond($data);
    }

    /* ------------------------------------------------------------------
     * Filters and SQL
     * ------------------------------------------------------------------ */

    private static function empty_filters() {
        return array(
            'ceremony' => 0,
            'decade' => 0,
            'class' => '',
            'category' => '',
            'winner' => false,
            'entities' => array(),
            'preset' => '',
            'compare' => false,
        );
    }

    /**
     * Normalize the shared filters, or return a 400 error naming the bad one.
     * The result is canonical (sorted, de-duplicated), so it doubles as a cache key.
     */
    private static function parse_filters(WP_REST_Request $request) {
        $filters = self::empty_filters();

        $ceremony = self::param($request, 'ceremony');
        if ($ceremony !== '') {
            if (!ctype_digit($ceremony) || (int) $ceremony < 1 || (int) $ceremony > 200) {
                return self::invalid('ceremony', 'Use a ceremony number such as 69.');
            }
            $filters['ceremony'] = (int) $ceremony;
        }

        $decade = self::param($request, 'decade');
        if ($decade !== '' && $filters['ceremony'] === 0) {
            if (!ctype_digit($decade) || (int) $decade % 10 !== 0 || (int) $decade < 1920 || (int) $decade > 2090) {
                return self::invalid('decade', 'Use a decade such as 1970.');
            }
            $filters['decade'] = (int) $decade;
        }

        $category = sanitize_title(self::param($request, 'category'));
        $categories = self::category_map();
        if ($category !== '') {
            if (!isset($categories[$category])) {
                return self::invalid('category', 'Unknown category. See /categories for the slugs.');
            }
            $filters['category'] = $category;
        }

        $class = self::param($request, 'class');
        if ($class !== '' && $filters['category'] === '') {
            $classes = array_unique(wp_list_pluck($categories, 'class'));
            if (!in_array($class, $classes, true)) {
                return self::invalid('class', 'Use one of: ' . implode(', ', $classes) . '.');
            }
            $filters['class'] = $class;
        }

        $winner = self::param($request, 'winner');
        if ($winner !== '') {
            if (!in_array($winner, array('0', '1', 'true', 'false'), true)) {
                return self::invalid('winner', 'Use winner=1 to show winners only.');
            }
            $filters['winner'] = in_array($winner, array('1', 'true'), true);
        }

        $entity = self::param($request, 'entity');
        if ($entity !== '') {
            $ids = array_values(array_unique(array_filter(array_map('trim', explode(',', strtolower($entity))), 'strlen')));
            if (count($ids) > self::MAX_ENTITIES) {
                return self::invalid('entity', 'Use at most ' . self::MAX_ENTITIES . ' IDs.');
            }
            foreach ($ids as $id) {
                if (!preg_match(self::ID_PATTERN, $id)) {
                    return self::invalid('entity', 'Use IMDb IDs such as nm0000122, tt0018773 or co0071509.');
                }
            }
            sort($ids, SORT_STRING);
            $filters['entities'] = $ids;
        }

        $preset = sanitize_title(self::param($request, 'preset'));
        if ($preset !== '') {
            if (!in_array($preset, self::PRESETS, true)) {
                return self::invalid('preset', 'Use one of: ' . implode(', ', self::PRESETS) . '.');
            }
            $filters['preset'] = $preset;
        }

        $compare = self::param($request, 'compare');
        if ($compare !== '') {
            if (!in_array($compare, array('0', '1', 'true', 'false'), true)) {
                return self::invalid('compare', 'Use compare=1 to combine multiple entities.');
            }
            $filters['compare'] = in_array($compare, array('1', 'true'), true) && count($filters['entities']) >= 2;
        }

        return $filters;
    }

    private static function parse_paging(WP_REST_Request $request) {
        $page = (int) self::param($request, 'page');
        $per_page = (int) self::param($request, 'per_page');
        return array(
            'page' => max(1, min(1000, $page ?: 1)),
            'per_page' => max(1, min(self::PER_PAGE_MAX, $per_page ?: self::PER_PAGE_DEFAULT)),
        );
    }

    private static function public_filters($filters) {
        $out = array();
        foreach (array('ceremony', 'decade', 'class', 'category', 'preset') as $key) {
            if (!empty($filters[$key])) {
                $out[$key] = $filters[$key];
            }
        }
        if (!empty($filters['winner'])) {
            $out['winner'] = 1;
        }
        if (!empty($filters['entities'])) {
            $out['entity'] = implode(',', $filters['entities']);
            if (!empty($filters['compare']) && count($filters['entities']) >= 2) {
                $out['compare'] = 1;
            }
        }
        return (object) $out;
    }

    /** The shared FROM clause: facts f, master a, categories c, ceremonies ce. */
    private static function from_sql() {
        return 'FROM ' . self::table('aat_award_facts') . ' f'
            . ' INNER JOIN ' . self::table('academy_awards') . ' a ON a.id = f.source_award_id'
            . ' LEFT JOIN ' . self::table('aat_categories') . ' c ON c.category_slug = f.category_slug'
            . ' LEFT JOIN ' . self::table('aat_ceremonies') . ' ce ON ce.ceremony = f.ceremony';
    }

    /**
     * WHERE clause and its prepare() values for the filters, leaving out the
     * filter names in $omit (used for disjunctive facet counts).
     */
    private static function where($filters, $omit = array(), $for_groups = false) {
        global $wpdb;
        $where = array('1=1');
        $params = array();
        $use = function ($key) use ($omit) {
            return !in_array($key, $omit, true);
        };

        if ($use('ceremony') && !empty($filters['ceremony'])) {
            $where[] = 'f.ceremony = %d';
            $params[] = (int) $filters['ceremony'];
        }
        if ($use('decade') && !empty($filters['decade'])) {
            $where[] = 'ce.sort_year BETWEEN %d AND %d';
            $params[] = (int) $filters['decade'];
            $params[] = (int) $filters['decade'] + 9;
        }
        if ($use('class') && !empty($filters['class'])) {
            $where[] = 'c.award_class = %s';
            $params[] = (string) $filters['class'];
        }
        if ($use('category') && !empty($filters['category'])) {
            $where[] = 'f.category_slug = %s';
            $params[] = (string) $filters['category'];
        }
        if ($use('winner') && !empty($filters['winner'])) {
            $where[] = 'f.winner = 1';
        }

        $entity_clauses = array();
        foreach ((array) ($filters['entities'] ?? array()) as $id) {
            if (strpos($id, 'tt') === 0) {
                // A film: its first title (facts) or any title slot of the record.
                $entity_clauses[] = "(f.film_entity_id = %s OR CONCAT('|', a.film_id, '|') LIKE %s)";
                $params[] = $id;
                $params[] = '%|' . $wpdb->esc_like($id) . '|%';
            } else {
                $entity_clauses[] = 'EXISTS (SELECT 1 FROM ' . self::table('aat_award_nominees') . ' n WHERE n.source_award_id = f.source_award_id AND n.entity_id = %s)';
                $params[] = $id;
            }
        }
        if (!empty($entity_clauses)) {
            if (!empty($filters['compare']) && count($entity_clauses) >= 2) {
                $where[] = '(' . implode(' OR ', $entity_clauses) . ')';
            } else {
                foreach ($entity_clauses as $clause) {
                    $where[] = $clause;
                }
            }
        }

        if ($use('preset') && !empty($filters['preset'])) {
            $preset = (string) $filters['preset'];
            $facts = self::table('aat_award_facts');
            $cats = self::table('aat_categories');
            if ($preset === 'big-five') {
                // Films that won all five canonical Big Five slots (excluding assistant-director).
                $where[] = "f.film_entity_id <> '' AND f.film_entity_id IN ("
                    . "SELECT bf.film_entity_id FROM $facts bf"
                    . " LEFT JOIN $cats bfc ON bfc.category_slug = bf.category_slug"
                    . " WHERE bf.winner = 1 AND bf.film_entity_id <> ''"
                    . " GROUP BY bf.film_entity_id"
                    . " HAVING COUNT(DISTINCT CASE"
                    . " WHEN bf.category_slug = 'best-picture' THEN 'picture'"
                    . " WHEN bf.category_slug IN ('directing', 'directing-comedy-picture', 'directing-dramatic-picture') THEN 'directing'"
                    . " WHEN bf.category_slug = 'actor-in-a-leading-role' THEN 'actor'"
                    . " WHEN bf.category_slug = 'actress-in-a-leading-role' THEN 'actress'"
                    . " WHEN bfc.award_class = 'Writing' THEN 'writing'"
                    . " END) = 5)";
            } elseif ($preset === 'acting-sweeps') {
                // Acting nominations for films nominated in all four acting categories or winning >= 3 acting Oscars.
                $where[] = "c.award_class = 'Acting' AND f.film_entity_id <> '' AND f.film_entity_id IN ("
                    . "SELECT af.film_entity_id FROM $facts af"
                    . " INNER JOIN $cats ac ON ac.category_slug = af.category_slug"
                    . " WHERE ac.award_class = 'Acting' AND af.official = 1 AND af.film_entity_id <> ''"
                    . " GROUP BY af.film_entity_id"
                    . " HAVING COUNT(DISTINCT af.category_slug) = 4 OR SUM(CASE WHEN af.winner = 1 THEN 1 ELSE 0 END) >= 3)";
            } elseif ($preset === 'international-milestones') {
                $where[] = "f.category_slug IN ('international-feature-film', 'special-foreign-language-film-award')";
            } elseif ($preset === 'unwon' && !$for_groups) {
                $entity_filters = array_filter((array) ($filters['entities'] ?? array()), function ($eid) {
                    return preg_match('/^(nm|co)\d{6,10}$/', (string) $eid) === 1;
                });
                $stats_table = self::table('aat_entity_stats');
                if (!empty($entity_filters)) {
                    foreach ($entity_filters as $eid) {
                        $where[] = "EXISTS (SELECT 1 FROM $stats_table es WHERE es.entity_id = %s AND es.nominations > 0 AND es.wins = 0)";
                        $params[] = $eid;
                    }
                } else {
                    // For nomination/facet views, restrict to films with zero Oscar wins overall;
                    // grouped views enforce zero wins per grouped film or entity.
                    $where[] = "f.film_entity_id <> '' AND EXISTS (SELECT 1 FROM $stats_table fes WHERE fes.entity_id = f.film_entity_id AND fes.nominations > 0 AND fes.wins = 0)";
                }
            }
        }

        return array(implode(' AND ', $where), $params);
    }

    /* ------------------------------------------------------------------
     * Records
     * ------------------------------------------------------------------ */

    /**
     * Records for the API, pairing each credited name and film with the IDs in
     * its own slot. A row whose name and ID slot counts differ keeps its names
     * and links none of them rather than guess. A slot credited jointly (the
     * Coens' "Roderick Jaynes") lists every person it names.
     */
    private static function serialize_records($rows) {
        $plugin = self::plugin();
        $records = array();
        $all_ids = array();

        foreach ($rows as $row) {
            $n = (int) $row['ceremony'];
            $films = self::pair_slots($row['film'], $row['film_id']);
            $nominees = self::pair_slots($row['nominees'], $row['nominee_ids']);
            foreach (array_merge($films, $nominees) as $slot) {
                foreach ($slot['ids'] as $id) {
                    $all_ids[$id] = true;
                }
            }
            $records[] = array(
                'id' => (int) $row['id'],
                'ceremony' => $n,
                'ceremony_label' => $plugin->ordinal($n),
                'year_label' => (string) $row['year_label'],
                'ceremony_url' => $plugin->get_ceremony_url($n),
                'category' => array(
                    'slug' => (string) $row['category_slug'],
                    'name' => self::category_name((string) $row['canonical_category'], $n),
                    'as_given' => (string) $row['category_as_given'],
                    'class' => (string) $row['award_class'],
                    'class_label' => self::class_label((string) $row['award_class']),
                    'url' => $plugin->get_category_url((string) $row['canonical_category']),
                ),
                'winner' => (bool) (int) $row['winner'],
                'official' => self::is_nomination($row),
                'films' => $films,
                'credit' => (string) $row['name'],
                'nominees' => $nominees,
                'detail' => self::split_pipes($row['detail']),
                'note' => (string) $row['note'],
                'citation' => (string) $row['citation'],
            );
        }

        // One lookup names every linked identity on the page, so a credit that
        // differs from the canonical name can read "credited as".
        $names = self::entity_names(array_keys($all_ids));
        foreach ($records as &$record) {
            foreach (array('films', 'nominees') as $field) {
                foreach ($record[$field] as &$slot) {
                    $slot['links'] = array();
                    foreach ($slot['ids'] as $id) {
                        $slot['links'][] = array(
                            'id' => $id,
                            'name' => isset($names[$id]) && $names[$id] !== '' ? $names[$id] : $slot['name'],
                            'url' => $plugin->build_entity_url_from_id($id),
                        );
                    }
                    $slot['joint'] = count($slot['ids']) > 1;
                }
                unset($slot);
            }
        }
        unset($record);

        return $records;
    }

    private static function pair_slots($labels_raw, $ids_raw) {
        $labels = self::split_pipes($labels_raw);
        $raw_ids = trim((string) $ids_raw);
        $id_slots = $raw_ids === '' ? array() : array_map('trim', explode('|', $raw_ids));
        $aligned = !empty($id_slots) && count($id_slots) === count($labels);

        $slots = array();
        foreach ($labels as $index => $label) {
            $ids = array();
            if ($aligned) {
                foreach (explode(',', $id_slots[$index]) as $token) {
                    $token = strtolower(trim($token));
                    if (preg_match(self::ID_PATTERN, $token)) {
                        $ids[] = $token;
                    }
                }
            }
            $slots[] = array('name' => $label, 'ids' => array_values(array_unique($ids)));
        }
        return $slots;
    }

    private static function split_pipes($value) {
        $value = trim((string) $value);
        return $value === '' ? array() : array_map('trim', explode('|', $value));
    }

    private static function entity_names($ids) {
        $ids = array_values(array_filter($ids, function ($id) {
            return (bool) preg_match(self::ID_PATTERN, $id);
        }));
        if (empty($ids)) {
            return array();
        }
        $placeholders = implode(',', array_fill(0, count($ids), '%s'));
        $rows = self::get_results('SELECT entity_id, label FROM ' . self::table('aat_entities') . " WHERE entity_id IN ($placeholders)", $ids);
        $names = array();
        foreach ((array) $rows as $row) {
            $names[(string) $row['entity_id']] = (string) $row['label'];
        }
        return $names;
    }

    /* ------------------------------------------------------------------
     * Helpers
     * ------------------------------------------------------------------ */

    /** slug => canonical, class, stats. One query, cached under the stamp. */
    private static function category_map() {
        static $map = null;
        if (is_array($map)) {
            return $map;
        }
        $build = function () {
            global $wpdb;
            $rows = $wpdb->get_results(
                'SELECT c.category_slug, c.canonical_category, c.award_class, COALESCE(s.nominations, 0) AS nominations, COALESCE(s.wins, 0) AS wins,'
                . ' COALESCE(s.first_ceremony, 0) AS first_ceremony, COALESCE(s.last_ceremony, 0) AS last_ceremony'
                . ' FROM ' . self::table('aat_categories') . ' c LEFT JOIN ' . self::table('aat_category_stats') . ' s ON s.category_slug = c.category_slug'
                . ' ORDER BY c.award_class ASC, c.canonical_category ASC',
                ARRAY_A
            ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
            $out = array();
            foreach ((array) $rows as $row) {
                $out[(string) $row['category_slug']] = array(
                    'canonical' => (string) $row['canonical_category'],
                    'class' => (string) $row['award_class'],
                    'nominations' => (int) $row['nominations'],
                    'wins' => (int) $row['wins'],
                    'first_ceremony' => (int) $row['first_ceremony'],
                    'last_ceremony' => (int) $row['last_ceremony'],
                );
            }
            return $out;
        };
        $map = (self::can_cache() && function_exists('get_transient') && function_exists('set_transient'))
            ? self::cached(array('category_map'), true, $build)
            : $build();
        if (!is_array($map)) {
            $map = array();
        }
        return $map;
    }

    private static function can_cache() {
        return function_exists('wp_cache_get')
            && function_exists('wp_cache_set')
            && function_exists('get_option')
            && function_exists('wp_json_encode')
            && function_exists('is_wp_error')
            && class_exists('Academy_Awards_Table');
    }

    /**
     * What every kept answer depends on: the import, the display-name rules that the tables were
     * built with, and the last repair or rebuild of the tables, which can change facts without
     * the stamp of an import. So no answer outlives them.
     */
    public static function data_state(): array {
        $plugin = self::plugin();
        return array(self::stamp(), method_exists($plugin, 'get_label_rules_state') ? $plugin->get_label_rules_state() : '', get_option('aat_explorer_snapshot_revision', ''));
    }

    /**
     * Cache one answer under RESPONSE_SCHEMA and data_state(). Bounded answers
     * (status, lists) use transients; open-ended ones (filters, search, entities)
     * use the object cache only, so crawlers cannot fill the options table. The
     * edge cache in front of /wp-json/ does the rest.
     */
    private static function cached($parts, $persistent, $build) {
        $key = 'aat_api_' . md5(wp_json_encode(array_merge(array(self::RESPONSE_SCHEMA), self::data_state(), array($parts))));
        $hit = $persistent ? get_transient($key) : wp_cache_get($key, self::CACHE_GROUP);
        if ($hit !== false) {
            return $hit;
        }
        $value = call_user_func($build);
        if (!is_wp_error($value)) {
            if ($persistent) {
                set_transient($key, $value, self::CACHE_TTL);
            } else {
                wp_cache_set($key, $value, self::CACHE_GROUP, self::CACHE_TTL);
            }
        }
        return $value;
    }

    /** The answer to one of a few fixed questions, kept as a transient until the data changes, so also without an object cache. */
    public static function keep($parts, $build) {
        return self::can_cache() && function_exists('get_transient') ? self::cached($parts, true, $build) : call_user_func($build);
    }

    private static function respond($data) {
        if (is_wp_error($data)) {
            return $data;
        }
        $response = rest_ensure_response($data);
        $response->header('Cache-Control', 'public, max-age=300');
        return $response;
    }

    private static function stamp() {
        $plugin = self::plugin();
        return method_exists($plugin, 'get_dataset_stamp') ? (string) $plugin->get_dataset_stamp() : '';
    }

    private static function plugin() {
        return Academy_Awards_Table::get_instance();
    }

    private static function table($suffix) {
        global $wpdb;
        return $wpdb->prefix . $suffix;
    }

    private static function param(WP_REST_Request $request, $name) {
        $value = $request->get_param($name);
        return is_scalar($value) ? trim((string) $value) : '';
    }

    private static function invalid($param, $message) {
        return new WP_Error('aat_invalid_param', $message, array('status' => 400, 'param' => $param));
    }

    private static function unavailable() {
        return new WP_Error('aat_unavailable', 'The Oscars data is temporarily unavailable.', array('status' => 503));
    }

    private static function class_label($class) {
        return self::CLASS_LABELS[$class] ?? $class;
    }

    /**
     * A category's reading name: the plugin's era-aware display name, with any
     * word the dataset writes in capitals set in title case ("FILM EDITING" to
     * "Film Editing", "SCIENTIFIC OR TECHNICAL AWARD (Class III)" to
     * "Scientific or Technical Award (Class III)"). Words already in mixed
     * case, initials and Roman numerals are kept as written.
     */
    public static function category_name($canonical, $ceremony = 0) {
        $name = (string) self::plugin()->format_category_display((string) $canonical, (int) $ceremony);
        $small = array('a', 'an', 'and', 'as', 'at', 'by', 'for', 'in', 'of', 'on', 'or', 'the', 'to', 'with');
        $words = preg_split('/(\s+)/', $name, -1, PREG_SPLIT_DELIM_CAPTURE);
        $index = 0;
        foreach ($words as $i => $word) {
            if (trim($word) === '') {
                continue;
            }
            $bare = trim($word, '()-,.:;');
            if ($bare !== '' && preg_match('/^[A-Z][A-Z\'&-]+$/', $bare) && !preg_match('/^[IVXLC]+$/', $bare)) {
                $lower = strtolower($word);
                $words[$i] = ($index > 0 && in_array(trim($lower, '()-,.:;'), $small, true)) ? $lower : preg_replace_callback('/[a-z]/', function ($m) {
                    return strtoupper($m[0]);
                }, $lower, 1);
            }
            $index++;
        }
        return implode('', $words);
    }

    private static function imdb_url($id) {
        if (strpos($id, 'tt') === 0) {
            return 'https://www.imdb.com/title/' . $id . '/';
        }
        if (strpos($id, 'nm') === 0) {
            return 'https://www.imdb.com/name/' . $id . '/';
        }
        return 'https://www.imdb.com/search/title/?companies=' . $id;
    }

    private static function kind_from_type($type) {
        $map = array('title' => 'film', 'name' => 'person', 'company' => 'company');
        return $map[(string) $type] ?? '';
    }

    private static function type_from_kind($kind) {
        $map = array('film' => 'title', 'person' => 'name', 'company' => 'company');
        return $map[(string) $kind] ?? '';
    }

    /** The same comparison key the plugin writes to aat_entities.sort_label. */
    private static function name_key($value) {
        $value = (string) $value;
        if (function_exists('remove_accents')) {
            $value = remove_accents($value);
        }
        $value = strtolower($value);
        $value = str_replace('&', ' and ', $value);
        $value = preg_replace('/[^a-z0-9]+/', ' ', $value);
        return trim((string) preg_replace('/\s+/', ' ', (string) $value));
    }

    /* prepare() only when there are values: WordPress warns on a query without placeholders. */

    private static function prepared($sql, $params) {
        global $wpdb;
        return empty($params) ? $sql : $wpdb->prepare($sql, $params); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
    }

    private static function get_results($sql, $params = array()) {
        global $wpdb;
        return $wpdb->get_results(self::prepared($sql, $params), ARRAY_A); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
    }

    private static function get_row($sql, $params = array()) {
        global $wpdb;
        return $wpdb->get_row(self::prepared($sql, $params), ARRAY_A); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
    }

    private static function get_var($sql, $params = array()) {
        global $wpdb;
        return $wpdb->get_var(self::prepared($sql, $params)); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
    }

    /* ------------------------------------------------------------------
     * F26: Homepage Showcase & Head-to-Head Compare
     * ------------------------------------------------------------------ */

    public static function route_showcase(WP_REST_Request $request) {
        $limit_raw = self::param($request, 'limit');
        $limit = 8;
        if ($limit_raw !== '') {
            if (!ctype_digit($limit_raw) || (int) $limit_raw < 1 || (int) $limit_raw > 16) {
                return self::invalid('limit', 'Use limit between 1 and 16.');
            }
            $limit = (int) $limit_raw;
        }
        if (!self::wpdb_ready()) {
            return self::unavailable();
        }
        $persistent = self::can_cache() && function_exists('get_transient') && function_exists('set_transient');
        $build = function () use ($limit) {
            return self::build_homepage_showcase_payload($limit);
        };
        $data = self::can_cache()
            ? self::cached(array('homepage_showcase', $limit), $persistent, $build)
            : $build();
        return self::respond($data);
    }

    public static function route_compare(WP_REST_Request $request) {
        $raw = self::param($request, 'entities');
        if ($raw === '') {
            $raw = self::param($request, 'entity');
        }
        if ($raw === '') {
            return self::invalid('entities', 'Provide 2 to ' . self::MAX_ENTITIES . ' IMDb IDs.');
        }
        $tokens = array_values(array_filter(array_map('trim', explode(',', $raw)), 'strlen'));
        $parsed = self::normalize_compare_ids($tokens);
        if (!$parsed['valid']) {
            return self::invalid('entities', $parsed['error']);
        }
        if (!self::wpdb_ready()) {
            return self::unavailable();
        }
        $ids = $parsed['ids'];
        $build = function () use ($ids) {
            return self::build_head_to_head_payload($ids);
        };
        $data = self::can_cache()
            ? self::cached(array('head_to_head', $ids), false, $build)
            : $build();
        return self::respond($data);
    }

    private static function wpdb_ready(): bool {
        global $wpdb;
        return is_object($wpdb)
            && !empty($wpdb->prefix)
            && method_exists($wpdb, 'get_row')
            && method_exists($wpdb, 'get_results')
            && method_exists($wpdb, 'get_var')
            && method_exists($wpdb, 'prepare');
    }

    private static function run_guarded_db(callable $fn) {
        if (!self::wpdb_ready()) {
            return self::unavailable();
        }
        global $wpdb;
        $suppress = method_exists($wpdb, 'suppress_errors') ? $wpdb->suppress_errors(true) : null;
        $had_last_error = property_exists($wpdb, 'last_error');
        $prev_error = $had_last_error ? $wpdb->last_error : '';
        if ($had_last_error) {
            $wpdb->last_error = '';
        }
        $db_error = false;
        $caught = false;
        $result = null;
        try {
            $result = $fn();
            $db_error = $had_last_error && !empty($wpdb->last_error);
        } catch (\Throwable $e) {
            $caught = true;
            $db_error = true;
        } finally {
            if ($suppress !== null) {
                $wpdb->suppress_errors($suppress);
            }
            if ($had_last_error && !$db_error) {
                $wpdb->last_error = $prev_error;
            }
        }
        if ($caught || $db_error) {
            return self::unavailable();
        }
        return $result;
    }

    private static function build_homepage_showcase_payload(int $filmstrip_limit) {
        return self::run_guarded_db(function () use ($filmstrip_limit) {
            $facts = self::table('aat_award_facts');
            $ceremonies_table = self::table('aat_ceremonies');
            $categories_table = self::table('aat_categories');

            $totals = self::get_row("SELECT COALESCE(SUM(official), 0) AS nominations, COALESCE(SUM(winner), 0) AS wins FROM $facts");
            $cer_row = self::get_row("SELECT COUNT(*) AS ceremonies, COALESCE(MIN(ceremony), 0) AS min_ceremony, COALESCE(MAX(ceremony), 0) AS max_ceremony FROM $ceremonies_table");
            $cat_count = self::get_var("SELECT COUNT(*) FROM $categories_table");
            if (!is_array($totals) || !is_array($cer_row) || $cat_count === null) {
                return self::unavailable();
            }

            $min_ceremony = (int) $cer_row['min_ceremony'];
            $max_ceremony = (int) $cer_row['max_ceremony'];
            $year_span = '';
            if ($min_ceremony > 0 && $max_ceremony > 0) {
                $min_year = (string) self::get_var("SELECT year_label FROM $ceremonies_table WHERE ceremony = %d", array($min_ceremony));
                $max_year = $max_ceremony === $min_ceremony
                    ? $min_year
                    : (string) self::get_var("SELECT year_label FROM $ceremonies_table WHERE ceremony = %d", array($max_ceremony));
                if ($min_year !== '' && $max_year !== '') {
                    $year_span = $min_year === $max_year ? $min_year : ($min_year . "\xe2\x80\x93" . $max_year);
                }
            }

            $sizes = self::strip_sizes_for_slot('home-strip');
            $presets = self::showcase_presets();
            $matchups = self::showcase_matchups($sizes);
            $filmstrip = self::showcase_filmstrip($filmstrip_limit, $sizes);
            if (is_wp_error($presets)) {
                return $presets;
            }
            if (is_wp_error($matchups)) {
                return $matchups;
            }
            if (is_wp_error($filmstrip)) {
                return $filmstrip;
            }

            return array(
                'dataset' => array(
                    'stamp' => self::stamp(),
                    'nominations' => (int) $totals['nominations'],
                    'wins' => (int) $totals['wins'],
                    'ceremonies' => (int) $cer_row['ceremonies'],
                    'categories' => (int) $cat_count,
                    'min_ceremony' => $min_ceremony,
                    'max_ceremony' => $max_ceremony,
                    'year_span' => $year_span,
                ),
                'presets' => $presets,
                'matchups' => $matchups,
                'filmstrip' => $filmstrip,
                'urls' => self::showcase_urls(),
            );
        });
    }

    private static function showcase_urls(): array {
        $plugin = class_exists('Academy_Awards_Table') ? self::plugin() : null;
        $portal = self::portal_base_url();
        $explore = class_exists('AAT_Explorer') ? AAT_Explorer::base_url() : ($portal . 'explore/');
        $ceremonies = (is_object($plugin) && method_exists($plugin, 'get_ceremonies_index_url'))
            ? (string) $plugin->get_ceremonies_index_url()
            : ($portal . 'ceremonies/');
        $categories = (is_object($plugin) && method_exists($plugin, 'get_categories_index_url'))
            ? (string) $plugin->get_categories_index_url()
            : ($portal . 'categories/');
        $search_api = function_exists('rest_url')
            ? (string) rest_url(self::NS . '/search')
            : self::make_home_url('/wp-json/' . self::NS . '/search');
        $compare_api = function_exists('rest_url')
            ? (string) rest_url(self::NS . '/compare')
            : self::make_home_url('/wp-json/' . self::NS . '/compare');
        return array(
            'portal' => $portal,
            'explore' => $explore,
            'search_api' => $search_api,
            'compare_api' => $compare_api,
            'ceremonies' => $ceremonies,
            'categories' => $categories,
        );
    }

    private static function showcase_preset_definitions(): array {
        $explore = class_exists('AAT_Explorer') ? AAT_Explorer::base_url() : (self::portal_base_url() . 'explore/');
        $defaults = array(
            'most-wins-film' => array(
                'slug' => 'most-wins-film',
                'label' => 'Most Wins by Film',
                'description' => 'Films with the most Oscar wins',
                'url' => $explore . '?preset=most-wins-film&by=film',
            ),
            'most-nominated-people' => array(
                'slug' => 'most-nominated-people',
                'label' => 'Most Nominated People',
                'description' => 'Individuals with the most career nominations',
                'url' => $explore . '?preset=most-nominated-people&by=person&sort=nominations',
            ),
            'big-five' => array(
                'slug' => 'big-five',
                'label' => 'Big Five Winners',
                'description' => 'Picture, Directing, Actor, Actress and Screenplay sweeps',
                'url' => $explore . '?preset=big-five&by=film',
            ),
            'acting-sweeps' => array(
                'slug' => 'acting-sweeps',
                'label' => 'Acting Sweeps',
                'description' => 'Films nominated in all four acting categories or winning three or more',
                'url' => $explore . '?preset=acting-sweeps&by=film',
            ),
            'international-milestones' => array(
                'slug' => 'international-milestones',
                'label' => 'International Milestones',
                'description' => 'Winners across International Feature and Foreign Language awards',
                'url' => $explore . '?preset=international-milestones&winner=1',
            ),
            'unwon' => array(
                'slug' => 'unwon',
                'label' => 'Most Nominated Without a Win',
                'description' => 'Most career nominations without an Oscar win',
                'url' => $explore . '?preset=unwon&by=person&sort=nominations',
            ),
        );
        if (class_exists('AAT_Explorer') && method_exists('AAT_Explorer', 'presets')) {
            $explorer_presets = AAT_Explorer::presets();
            foreach ($defaults as $slug => $meta) {
                if (isset($explorer_presets[$slug])) {
                    $defaults[$slug]['label'] = (string) ($explorer_presets[$slug]['label'] ?? $meta['label']);
                    $defaults[$slug]['description'] = (string) ($explorer_presets[$slug]['short'] ?? $meta['description']);
                    if (method_exists('AAT_Explorer', 'preset_url')) {
                        $defaults[$slug]['url'] = (string) AAT_Explorer::preset_url($slug);
                    }
                }
            }
        }
        return $defaults;
    }

    private static function showcase_presets() {
        $defs = self::showcase_preset_definitions();
        $facts = self::table('aat_award_facts');
        $noms = self::table('aat_award_nominees');
        $cats = self::table('aat_categories');
        $stats = self::table('aat_entity_stats');

        $queries = array(
            'most-wins-film' => "SELECT COUNT(DISTINCT f.film_entity_id) FROM $facts f WHERE f.winner = 1 AND f.film_entity_id <> ''",
            'most-nominated-people' => "SELECT COUNT(DISTINCT g.entity_id) FROM $noms g INNER JOIN $facts f ON f.source_award_id = g.source_award_id WHERE g.entity_type = 'name' AND f.official = 1",
            'big-five' => "SELECT COUNT(*) FROM (SELECT bf.film_entity_id FROM $facts bf LEFT JOIN $cats bfc ON bfc.category_slug = bf.category_slug WHERE bf.winner = 1 AND bf.film_entity_id <> '' GROUP BY bf.film_entity_id HAVING COUNT(DISTINCT CASE WHEN bf.category_slug = 'best-picture' THEN 'picture' WHEN bf.category_slug IN ('directing', 'directing-comedy-picture', 'directing-dramatic-picture') THEN 'directing' WHEN bf.category_slug = 'actor-in-a-leading-role' THEN 'actor' WHEN bf.category_slug = 'actress-in-a-leading-role' THEN 'actress' WHEN bfc.award_class = 'Writing' THEN 'writing' END) = 5) AS aat_big_five",
            'acting-sweeps' => "SELECT COUNT(*) FROM (SELECT af.film_entity_id FROM $facts af INNER JOIN $cats ac ON ac.category_slug = af.category_slug WHERE ac.award_class = 'Acting' AND af.official = 1 AND af.film_entity_id <> '' GROUP BY af.film_entity_id HAVING COUNT(DISTINCT af.category_slug) = 4 OR SUM(CASE WHEN af.winner = 1 THEN 1 ELSE 0 END) >= 3) AS aat_acting_sweeps",
            'international-milestones' => "SELECT COUNT(*) FROM $facts f WHERE f.category_slug IN ('international-feature-film', 'special-foreign-language-film-award') AND f.winner = 1",
            'unwon' => "SELECT COUNT(DISTINCT g.entity_id) FROM $noms g INNER JOIN $facts f ON f.source_award_id = g.source_award_id WHERE g.entity_type = 'name' AND EXISTS (SELECT 1 FROM $stats es WHERE es.entity_id = g.entity_id AND es.nominations > 0 AND es.wins = 0)",
        );

        $out = array();
        foreach (self::PRESETS as $slug) {
            if (!isset($defs[$slug])) {
                continue;
            }
            $count = self::get_var($queries[$slug]);
            if ($count === null) {
                return self::unavailable();
            }
            $item = $defs[$slug];
            $item['count'] = (int) $count;
            $out[] = $item;
        }
        return $out;
    }

    private static function showcase_matchups(string $sizes) {
        $curated = array(
            array('slug' => 'record-sweeps', 'label' => '11-Win Record Holders', 'ids' => array('tt0120338', 'tt0052618')),
            array('slug' => 'acting-icons', 'label' => 'Acting Legends', 'ids' => array('nm0000658', 'nm0000031')),
            array('slug' => 'modern-sweeps', 'label' => 'Modern Sweeps', 'ids' => array('tt15398776', 'tt6710474')),
            array('slug' => 'career-records', 'label' => 'Career Nomination Leaders', 'ids' => array('nm0000370', 'nm0002354')),
        );
        $entities_table = self::table('aat_entities');
        $stats_table = self::table('aat_entity_stats');

        $curated_ids = array();
        foreach ($curated as $pair) {
            foreach ($pair['ids'] as $cid) {
                $curated_ids[$cid] = true;
            }
        }
        $placeholders = implode(',', array_fill(0, count($curated_ids), '%s'));
        $found_rows = self::get_results(
            "SELECT e.entity_id FROM $entities_table e INNER JOIN $stats_table s ON s.entity_id = e.entity_id WHERE e.entity_id IN ($placeholders) AND s.ceremonies > 0",
            array_keys($curated_ids)
        );
        if (!is_array($found_rows)) {
            return self::unavailable();
        }
        $present = array();
        foreach ($found_rows as $row) {
            $present[(string) $row['entity_id']] = true;
        }

        $selected = array();
        $seen_pairs = array();
        $add_candidate = function ($slug, $label, $ids) use (&$selected, &$seen_pairs) {
            if (count($ids) !== 2 || $ids[0] === $ids[1]) {
                return;
            }
            $pair_key = $ids;
            sort($pair_key, SORT_STRING);
            $key = implode('|', $pair_key);
            if (isset($seen_pairs[$key])) {
                return;
            }
            $seen_pairs[$key] = true;
            $selected[] = array('slug' => $slug, 'label' => $label, 'ids' => array_values($ids));
        };

        foreach ($curated as $pair) {
            if (isset($present[$pair['ids'][0]], $present[$pair['ids'][1]])) {
                $add_candidate($pair['slug'], $pair['label'], $pair['ids']);
            }
        }

        if (count($selected) < 3) {
            $top_films = self::get_results(
                "SELECT e.entity_id FROM $entities_table e INNER JOIN $stats_table s ON s.entity_id = e.entity_id WHERE e.entity_type = 'title' AND s.nominations > 0 ORDER BY s.wins DESC, s.nominations DESC, s.last_ceremony DESC, e.entity_id ASC LIMIT 6"
            );
            $top_people = self::get_results(
                "SELECT e.entity_id FROM $entities_table e INNER JOIN $stats_table s ON s.entity_id = e.entity_id WHERE e.entity_type = 'name' AND s.nominations > 0 ORDER BY s.nominations DESC, s.wins DESC, s.last_ceremony DESC, e.entity_id ASC LIMIT 4"
            );
            if (!is_array($top_films) || !is_array($top_people)) {
                return self::unavailable();
            }
            if (count($top_films) >= 2) {
                $add_candidate('top-films', 'Top Award Films', array((string) $top_films[0]['entity_id'], (string) $top_films[1]['entity_id']));
            }
            if (count($selected) < 3 && count($top_people) >= 2) {
                $add_candidate('top-people', 'Most Nominated Icons', array((string) $top_people[0]['entity_id'], (string) $top_people[1]['entity_id']));
            }
            if (count($selected) < 3 && count($top_films) >= 3) {
                $add_candidate('film-leaders', 'Film Standouts', array((string) $top_films[0]['entity_id'], (string) $top_films[2]['entity_id']));
            }
            if (empty($selected)) {
                $any_two = self::get_results(
                    "SELECT e.entity_id FROM $entities_table e INNER JOIN $stats_table s ON s.entity_id = e.entity_id WHERE s.nominations > 0 ORDER BY s.wins DESC, s.nominations DESC, e.entity_id ASC LIMIT 2"
                );
                if (!is_array($any_two)) {
                    return self::unavailable();
                }
                if (count($any_two) >= 2) {
                    $add_candidate('featured-matchup', 'Featured Comparison', array((string) $any_two[0]['entity_id'], (string) $any_two[1]['entity_id']));
                }
            }
        }

        $matchups = array();
        foreach (array_slice($selected, 0, 4) as $pair) {
            $payload = self::build_head_to_head_payload_unlocked($pair['ids'], $sizes);
            if (is_wp_error($payload)) {
                if ($payload->get_error_code() === 'aat_unavailable') {
                    return $payload;
                }
                continue;
            }
            $matchups[] = array(
                'slug' => $pair['slug'],
                'label' => $pair['label'],
                'left' => $payload['left'],
                'right' => $payload['right'],
                'entities' => $payload['entities'],
                'comparison' => $payload['comparison'],
            );
        }
        return $matchups;
    }

    private static function showcase_filmstrip(int $limit, string $sizes) {
        $facts = self::table('aat_award_facts');
        $entities = self::table('aat_entities');
        $stats = self::table('aat_entity_stats');
        $ceremonies = self::table('aat_ceremonies');

        $bp_rows = self::get_results(
            "SELECT f.film_entity_id AS entity_id, e.label AS title, ce.year_label, f.ceremony, COALESCE(s.wins, 0) AS wins, COALESCE(s.nominations, 0) AS nominations"
            . " FROM $facts f"
            . " INNER JOIN $entities e ON e.entity_id = f.film_entity_id"
            . " LEFT JOIN $stats s ON s.entity_id = f.film_entity_id"
            . " LEFT JOIN $ceremonies ce ON ce.ceremony = f.ceremony"
            . " WHERE f.category_slug = 'best-picture' AND f.winner = 1 AND f.film_entity_id <> ''"
            . ' ORDER BY f.ceremony DESC, f.source_award_id ASC LIMIT 24'
        );
        $top_rows = self::get_results(
            "SELECT e.entity_id, e.label AS title, ce.year_label, COALESCE(s.last_ceremony, 0) AS ceremony, COALESCE(s.wins, 0) AS wins, COALESCE(s.nominations, 0) AS nominations"
            . " FROM $entities e"
            . " INNER JOIN $stats s ON s.entity_id = e.entity_id"
            . " LEFT JOIN $ceremonies ce ON ce.ceremony = s.last_ceremony"
            . " WHERE e.entity_type = 'title' AND s.nominations > 0"
            . ' ORDER BY s.wins DESC, s.nominations DESC, s.last_ceremony DESC, e.entity_id ASC LIMIT 24'
        );
        if (!is_array($bp_rows) || !is_array($top_rows)) {
            return self::unavailable();
        }

        $candidates = array();
        $seen = array();
        foreach (array_merge($bp_rows, $top_rows) as $row) {
            $fid = strtolower(trim((string) ($row['entity_id'] ?? '')));
            if ($fid === '' || isset($seen[$fid]) || !preg_match('/^tt\d{6,10}$/', $fid)) {
                continue;
            }
            $seen[$fid] = true;
            $candidates[] = $row;
        }

        $with_poster = array();
        $without_poster = array();
        foreach ($candidates as $row) {
            $fid = strtolower(trim((string) $row['entity_id']));
            $title = (string) ($row['title'] ?? '');
            $ceremony_n = (int) ($row['ceremony'] ?? 0);
            $poster = self::resolve_poster_object($fid, $title, 'film', $sizes);
            $has_poster = $poster['url'] !== '';
            $item = array(
                'id' => $fid,
                'title' => $title,
                'year' => (string) ($row['year_label'] ?? ''),
                'wins' => (int) ($row['wins'] ?? 0),
                'nominations' => (int) ($row['nominations'] ?? 0),
                'ceremony' => $ceremony_n,
                'ceremony_label' => $ceremony_n > 0 ? self::ordinal_label($ceremony_n) . ' Academy Awards' : '',
                'has_poster' => $has_poster,
                'poster' => $poster,
                'url' => self::entity_url($fid),
            );
            if ($has_poster) {
                $with_poster[] = $item;
                if (count($with_poster) >= $limit) {
                    break;
                }
            } else {
                $without_poster[] = $item;
            }
        }

        $filmstrip = array_slice($with_poster, 0, $limit);
        if (count($filmstrip) < $limit) {
            $filmstrip = array_merge($filmstrip, array_slice($without_poster, 0, $limit - count($filmstrip)));
        }
        return $filmstrip;
    }

    private static function build_head_to_head_payload(array $ids, string $sizes = '') {
        return self::run_guarded_db(function () use ($ids, $sizes) {
            return self::build_head_to_head_payload_unlocked($ids, $sizes);
        });
    }

    private static function build_head_to_head_payload_unlocked(array $ids, string $sizes = '') {
        if ($sizes === '') {
            $sizes = self::strip_sizes_for_slot('home-strip');
        }
        $entities = array();
        $missing = array();
        $ceremony_sets = array();
        $category_sets = array();
        $category_totals = array();
        $category_meta = array();

        foreach ($ids as $id) {
            $built = self::build_entity_comparison_item($id, $sizes);
            if (is_wp_error($built)) {
                return $built;
            }
            if (!is_array($built)) {
                $missing[] = $id;
                continue;
            }
            $entities[] = $built['item'];
            $ceremony_sets[] = $built['ceremony_numbers'];
            $slugs = array();
            foreach ($built['categories_meta'] as $cmeta) {
                $slug = $cmeta['slug'];
                $slugs[] = $slug;
                $category_totals[$slug] = ($category_totals[$slug] ?? 0) + (int) $cmeta['nominations'];
                if (!isset($category_meta[$slug])) {
                    $category_meta[$slug] = $cmeta;
                }
            }
            $category_sets[] = $slugs;
        }

        if (!empty($missing)) {
            return new WP_Error('aat_not_found', 'No Oscar record for one or more requested IDs.', array('status' => 404, 'missing' => $missing));
        }
        if (count($entities) < 2) {
            return self::invalid('entities', 'Provide 2 to ' . self::MAX_ENTITIES . ' valid IMDb IDs.');
        }

        $from = self::from_sql();
        list($shared_where, $shared_params) = self::where(array('entities' => $ids, 'compare' => false) + self::empty_filters());
        $shared_row = self::get_row(
            "SELECT COUNT(DISTINCT CASE WHEN f.official = 1 THEN f.source_award_id END) AS n, COUNT(DISTINCT CASE WHEN f.winner = 1 THEN f.source_award_id END) AS w $from WHERE $shared_where",
            $shared_params
        );
        list($comb_where, $comb_params) = self::where(array('entities' => $ids, 'compare' => true) + self::empty_filters());
        $comb_row = self::get_row(
            "SELECT COUNT(DISTINCT CASE WHEN f.official = 1 THEN f.source_award_id END) AS n, COUNT(DISTINCT CASE WHEN f.winner = 1 THEN f.source_award_id END) AS w $from WHERE $comb_where",
            $comb_params
        );
        if (!is_array($shared_row) || !is_array($comb_row)) {
            return self::unavailable();
        }

        $shared_c_nums = count($ceremony_sets) > 0 ? array_values(array_intersect(...$ceremony_sets)) : array();
        $shared_ceremonies = array();
        if (!empty($shared_c_nums)) {
            rsort($shared_c_nums, SORT_NUMERIC);
            $c_placeholders = implode(',', array_fill(0, count($shared_c_nums), '%d'));
            $c_rows = self::get_results(
                'SELECT ceremony, year_label FROM ' . self::table('aat_ceremonies') . " WHERE ceremony IN ($c_placeholders) ORDER BY ceremony DESC",
                $shared_c_nums
            );
            if (!is_array($c_rows)) {
                return self::unavailable();
            }
            foreach ($c_rows as $cr) {
                $cn = (int) $cr['ceremony'];
                $shared_ceremonies[] = array(
                    'ceremony' => $cn,
                    'label' => self::ordinal_label($cn),
                    'year_label' => (string) $cr['year_label'],
                    'url' => self::ceremony_url($cn),
                );
            }
        }

        $shared_cat_slugs = count($category_sets) > 0 ? array_values(array_intersect(...$category_sets)) : array();
        usort($shared_cat_slugs, function ($a, $b) use ($category_totals) {
            $ta = (int) ($category_totals[$a] ?? 0);
            $tb = (int) ($category_totals[$b] ?? 0);
            if ($ta !== $tb) {
                return $tb <=> $ta;
            }
            return strcmp($a, $b);
        });
        $shared_categories = array();
        foreach ($shared_cat_slugs as $slug) {
            $meta = $category_meta[$slug];
            $shared_categories[] = array(
                'slug' => $slug,
                'name' => $meta['name'],
                'url' => self::category_url($meta['canonical']),
            );
        }

        $wins_leader = self::unique_metric_leader($entities, 'wins');
        $noms_leader = self::unique_metric_leader($entities, 'nominations');

        $sorted_ids = $ids;
        sort($sorted_ids, SORT_STRING);

        return array(
            'available' => true,
            'entities' => $entities,
            'left' => $entities[0],
            'right' => $entities[1],
            'comparison' => array(
                'count' => count($entities),
                'shared_nominations' => (int) $shared_row['n'],
                'shared_wins' => (int) $shared_row['w'],
                'combined_nominations' => (int) $comb_row['n'],
                'combined_wins' => (int) $comb_row['w'],
                'shared_ceremonies_count' => count($shared_ceremonies),
                'shared_ceremonies' => $shared_ceremonies,
                'shared_categories' => $shared_categories,
                'category_overlap_count' => count($shared_categories),
                'wins_leader_id' => $wins_leader,
                'nominations_leader_id' => $noms_leader,
                'explore_url' => self::explore_url_for($sorted_ids, true),
                'shared_explore_url' => self::explore_url_for($sorted_ids, false),
            ),
        );
    }

    private static function build_entity_comparison_item(string $id, string $sizes) {
        $row = self::get_row(
            'SELECT e.entity_id, e.entity_type, e.label, COALESCE(s.nominations, 0) AS nominations, COALESCE(s.wins, 0) AS wins, COALESCE(s.ceremonies, 0) AS ceremonies,'
            . ' COALESCE(s.first_ceremony, 0) AS first_ceremony, COALESCE(s.last_ceremony, 0) AS last_ceremony'
            . ' FROM ' . self::table('aat_entities') . ' e LEFT JOIN ' . self::table('aat_entity_stats') . ' s ON s.entity_id = e.entity_id WHERE e.entity_id = %s LIMIT 1',
            array($id)
        );
        if ($row === null) {
            global $wpdb;
            if (is_object($wpdb) && property_exists($wpdb, 'last_error') && !empty($wpdb->last_error)) {
                return self::unavailable();
            }
            return null;
        }
        if ((int) ($row['ceremonies'] ?? 0) <= 0) {
            return null;
        }

        $kind = self::kind_from_type($row['entity_type']);
        $name = (string) $row['label'];
        $noms = (int) $row['nominations'];
        $wins = (int) $row['wins'];

        list($where, $params) = self::where(array('entities' => array($id)) + self::empty_filters());
        $from = self::from_sql();
        $category_rows = self::get_results(
            "SELECT f.category_slug AS k, c.canonical_category AS canonical, COUNT(*) AS n, COALESCE(SUM(f.winner), 0) AS w $from"
            . " WHERE $where AND f.official = 1 GROUP BY f.category_slug, c.canonical_category ORDER BY n DESC, f.category_slug ASC",
            $params
        );
        $ceremony_rows = self::get_results(
            "SELECT DISTINCT f.ceremony AS c $from WHERE $where ORDER BY f.ceremony DESC",
            $params
        );
        if (!is_array($category_rows) || !is_array($ceremony_rows)) {
            return self::unavailable();
        }

        $categories = array();
        $categories_meta = array();
        foreach ($category_rows as $cat) {
            $slug = (string) $cat['k'];
            $canonical = (string) $cat['canonical'];
            $cname = self::category_name($canonical);
            $categories[] = array(
                'slug' => $slug,
                'name' => $cname,
                'nominations' => (int) $cat['n'],
                'wins' => (int) $cat['w'],
            );
            $categories_meta[] = array(
                'slug' => $slug,
                'name' => $cname,
                'canonical' => $canonical,
                'nominations' => (int) $cat['n'],
            );
        }

        $ceremony_numbers = array();
        foreach ($ceremony_rows as $cr) {
            $cn = (int) ($cr['c'] ?? 0);
            if ($cn > 0) {
                $ceremony_numbers[] = $cn;
            }
        }

        $ceremony_obj = function ($n) {
            $n = (int) $n;
            if ($n <= 0) {
                return null;
            }
            $year = (string) self::get_var('SELECT year_label FROM ' . self::table('aat_ceremonies') . ' WHERE ceremony = %d', array($n));
            return array(
                'ceremony' => $n,
                'label' => self::ordinal_label($n),
                'year_label' => $year,
                'url' => self::ceremony_url($n),
            );
        };

        $first = $ceremony_obj($row['first_ceremony']);
        $last = $ceremony_obj($row['last_ceremony']);
        $year = '';
        if ($kind === 'film') {
            $year = (string) ($first['year_label'] ?? ($last['year_label'] ?? ''));
        } elseif ($first !== null && $last !== null) {
            $y1 = (string) ($first['year_label'] ?? '');
            $y2 = (string) ($last['year_label'] ?? '');
            $year = ($first['ceremony'] === $last['ceremony'] || $y2 === '' || $y1 === $y2)
                ? $y1
                : ($y1 !== '' ? $y1 . "\xe2\x80\x93" . $y2 : $y2);
        } elseif ($first !== null) {
            $year = (string) ($first['year_label'] ?? '');
        }

        return array(
            'item' => array(
                'id' => $id,
                'kind' => $kind,
                'name' => $name,
                'year' => $year,
                'nominations' => $noms,
                'wins' => $wins,
                'win_rate' => $noms > 0 ? (int) round(($wins / $noms) * 100) : 0,
                'ceremonies' => (int) $row['ceremonies'],
                'first_ceremony' => $first,
                'last_ceremony' => $last,
                'categories' => $categories,
                'poster' => self::resolve_poster_object($id, $name, $kind, $sizes),
                'url' => self::entity_url($id),
                'imdb_url' => self::imdb_url($id),
                'explore_url' => self::explore_url_for(array($id), false),
            ),
            'ceremony_numbers' => $ceremony_numbers,
            'categories_meta' => $categories_meta,
        );
    }

    private static function unique_metric_leader(array $entities, string $field) {
        $best = 0;
        $leader = null;
        $tied = false;
        foreach ($entities as $entity) {
            $val = (int) ($entity[$field] ?? 0);
            if ($val > $best) {
                $best = $val;
                $leader = (string) $entity['id'];
                $tied = false;
            } elseif ($val > 0 && $val === $best) {
                $tied = true;
            }
        }
        return ($best > 0 && !$tied) ? $leader : null;
    }

    private static function resolve_poster_object(string $id, string $label, string $kind, string $sizes): array {
        $empty = array(
            'attachment_id' => 0,
            'url' => '',
            'width' => 0,
            'height' => 0,
            'srcset' => '',
            'sizes' => '',
            'alt' => '',
        );
        if (!class_exists('AAT_Ledger_Media') || !preg_match('/^(tt|nm|co)\d{6,10}$/', $id)) {
            return $empty;
        }
        $media = AAT_Ledger_Media::shown($id);
        if (empty($media) || !is_array($media)) {
            return $empty;
        }
        if (!empty($media['film'])) { // The poster of one of their films. The text says which film.
            $label = method_exists('Academy_Awards_Table', 'lookup_title_label') ? trim((string) self::plugin()->lookup_title_label($media['film'])) : '';
        }
        $media_kind = (string) ($media['kind'] ?? ($kind === 'person' ? 'portrait' : 'poster'));
        $alt = $label !== '' ? $label . ($media_kind === 'portrait' ? ' portrait' : ' poster') : '';
        $sizes = trim((string) preg_replace('/^\s*auto\s*,\s*/i', '', $sizes));
        if ($sizes === '') {
            $sizes = self::HOME_STRIP_SIZES;
        }
        $plugin = class_exists('Academy_Awards_Table') ? self::plugin() : null;

        if (!empty($media['attachment'])) {
            $aid = (int) $media['attachment'];
            $meta = function_exists('wp_get_attachment_metadata') ? wp_get_attachment_metadata($aid) : false;
            $source_w = is_array($meta) ? (int) ($meta['width'] ?? 0) : 0;
            $source_h = is_array($meta) ? (int) ($meta['height'] ?? 0) : 0;

            if ($source_w > 0 && $source_h > 0 && !empty($meta['file']) && is_object($plugin) && method_exists($plugin, 'get_attachment_crop_srcset')) {
                $crop = $plugin->get_attachment_crop_srcset($aid, 2, 3, array(160, 240, 320, 480), 320);
                if (is_array($crop) && !empty($crop['src']) && !empty($crop['srcset'])) {
                    $valid_srcset = self::sanitize_srcset_candidates((string) $crop['srcset'], $source_w, $source_h);
                    if ($valid_srcset !== '') {
                        $crop_url = (string) $crop['src'];
                        list($cw, $ch) = self::extract_crop_dimensions($crop_url, $valid_srcset, $source_w, $source_h);
                        return array(
                            'attachment_id' => $aid,
                            'url' => $crop_url,
                            'width' => $cw,
                            'height' => $ch,
                            'srcset' => $valid_srcset,
                            'sizes' => $sizes,
                            'alt' => $alt,
                        );
                    }
                }
            }

            $url = '';
            $w = 0;
            $h = 0;
            if (function_exists('wp_get_attachment_image_src')) {
                foreach (array('medium_large', 'medium', 'full') as $sz) {
                    $info = wp_get_attachment_image_src($aid, $sz);
                    if (is_array($info) && !empty($info[0])) {
                        $url = (string) $info[0];
                        $w = (int) ($info[1] ?? 0);
                        $h = (int) ($info[2] ?? 0);
                        break;
                    }
                }
            }
            if ($url === '' && function_exists('wp_get_attachment_image_url')) {
                $u = wp_get_attachment_image_url($aid, 'medium');
                if (is_string($u) && $u !== '') {
                    $url = $u;
                }
            }
            if ($url === '') {
                $url = (string) AAT_Ledger_Media::url($media);
            }
            if ($url === '') {
                return $empty;
            }
            if ($w <= 0 && $source_w > 0) {
                $w = $source_w;
            }
            if ($h <= 0 && $source_h > 0) {
                $h = $source_h;
            }
            if ($source_w > 0 && $w > $source_w) {
                $h = ($w > 0 && $h > 0) ? (int) round($h * $source_w / $w) : $source_h;
                $w = $source_w;
            }
            $srcset = '';
            if ($source_w > 0 && $source_h > 0) {
                if (function_exists('wp_get_attachment_image_srcset')) {
                    $size_arg = ($w > 0 && $h > 0) ? array($w, $h) : 'medium_large';
                    $hooked_srcset = false;
                    if (is_object($plugin) && method_exists($plugin, 'add_poster_srcset_widths') && function_exists('add_filter') && function_exists('remove_filter')) {
                        add_filter('wp_calculate_image_srcset', array($plugin, 'add_poster_srcset_widths'), 20, 5);
                        $hooked_srcset = true;
                    }
                    try {
                        $raw_srcset = wp_get_attachment_image_srcset($aid, $size_arg, $meta);
                    } finally {
                        if ($hooked_srcset) {
                            remove_filter('wp_calculate_image_srcset', array($plugin, 'add_poster_srcset_widths'), 20);
                        }
                    }
                    if (is_string($raw_srcset) && $raw_srcset !== '') {
                        $srcset = self::sanitize_srcset_candidates($raw_srcset, $source_w, $source_h);
                    }
                } elseif (!empty($meta['file']) && function_exists('wp_get_upload_dir')) {
                    $upload = wp_get_upload_dir();
                    $baseurl = trailingslashit((string) ($upload['baseurl'] ?? ''));
                    if ($baseurl !== '/') {
                        $sources = array();
                        $full_url = $baseurl . ltrim((string) $meta['file'], '/');
                        $sources[$source_w] = array('url' => $full_url, 'descriptor' => 'w', 'value' => $source_w);
                        if (!empty($meta['sizes']) && is_array($meta['sizes'])) {
                            $dir = trim(dirname((string) $meta['file']), '.');
                            $dir_prefix = ($dir !== '' && $dir !== '/') ? ($baseurl . ltrim($dir, '/') . '/') : $baseurl;
                            foreach ($meta['sizes'] as $sdata) {
                                $sw = (int) ($sdata['width'] ?? 0);
                                $sh = (int) ($sdata['height'] ?? 0);
                                $sfile = (string) ($sdata['file'] ?? '');
                                if ($sw > 0 && $sw <= $source_w && $sh > 0 && $sh <= $source_h && $sfile !== '') {
                                    $sources[$sw] = array('url' => $dir_prefix . $sfile, 'descriptor' => 'w', 'value' => $sw);
                                }
                            }
                        }
                        if (is_object($plugin) && method_exists($plugin, 'add_poster_srcset_widths')) {
                            $sources = $plugin->add_poster_srcset_widths($sources, array($w > 0 ? $w : $source_w, $h > 0 ? $h : $source_h), $url, $meta, $aid);
                        }
                        $parts = array();
                        foreach ((array) $sources as $entry) {
                            if (is_array($entry) && !empty($entry['url']) && !empty($entry['value'])) {
                                $parts[] = $entry['url'] . ' ' . (int) $entry['value'] . ($entry['descriptor'] ?? 'w');
                            }
                        }
                        $srcset = self::sanitize_srcset_candidates(implode(', ', $parts), $source_w, $source_h);
                    }
                }
            }
            return array(
                'attachment_id' => $aid,
                'url' => $url,
                'width' => $w,
                'height' => $h,
                'srcset' => $srcset,
                'sizes' => $sizes,
                'alt' => $alt,
            );
        }

        if (!empty($media['url'])) {
            $url = (string) $media['url'];
            $w = 0;
            $h = 0;
            $srcset = '';
            if (preg_match('#^(https://image\.tmdb\.org/t/p/)(?:w(\d+)|original)(/[^\s?\#"\'<>]+)$#i', $url, $parts)) {
                if ($media_kind === 'portrait') {
                    $package = (is_object($plugin) && method_exists($plugin, 'get_person_visual_package'))
                        ? (array) $plugin->get_person_visual_package($id, 'medium', false)
                        : array();
                    $nat_w = (int) ($package['portrait_width'] ?? 0);
                    $nat_h = (int) ($package['portrait_height'] ?? 0);
                    if (($nat_w <= 0 || $nat_h <= 0) && !empty($package['tmdb']) && is_array($package['tmdb'])) {
                        list($nat_w, $nat_h) = self::extract_tmdb_image_dimensions($package['tmdb'], 'profiles', 'profile_path');
                    }
                    $url_cap = 0;
                    if (!empty($package['portrait_url']) && preg_match('#/t/p/w(\d+)/#i', (string) $package['portrait_url'], $pm)) {
                        $url_cap = (int) $pm[1];
                    } elseif ($parts[2] !== '') {
                        $url_cap = (int) $parts[2];
                    }
                    if ($nat_w > 0 && $nat_h > 0) {
                        $max_w = $url_cap > 0 ? min($nat_w, $url_cap, 500) : min($nat_w, 500);
                        $cands = array();
                        foreach (array(185, 342, 500) as $step) {
                            if ($step <= $max_w) {
                                $cands[] = $parts[1] . 'w' . $step . $parts[3] . ' ' . $step . 'w';
                            }
                        }
                        if (count($cands) >= 2) {
                            $srcset = implode(', ', $cands);
                        }
                        $w = $nat_w < 185 ? $nat_w : 185;
                        $h = $nat_w < 185 ? $nat_h : (int) round(185 * $nat_h / $nat_w);
                    } else {
                        $w = $parts[2] !== '' ? (int) $parts[2] : 185;
                        $h = (int) round($w * 3 / 2);
                    }
                } else {
                    $tmdb = (is_object($plugin) && method_exists($plugin, 'get_tmdb_data_for_imdb_id'))
                        ? (array) $plugin->get_tmdb_data_for_imdb_id($id, false)
                        : array();
                    $max_w = 500;
                    if (!empty($tmdb['poster_full']) && preg_match('#/t/p/w(\d+)/#i', (string) $tmdb['poster_full'], $tm)) {
                        $max_w = min($max_w, (int) $tm[1]);
                    }
                    list($nat_w, $nat_h) = self::extract_tmdb_image_dimensions($tmdb, 'posters', 'poster_path');
                    if ($nat_w > 0) {
                        $max_w = min($max_w, $nat_w);
                    }
                    $cands = array();
                    foreach (array(185, 342, 500) as $step) {
                        if ($step <= $max_w) {
                            $cands[] = $parts[1] . 'w' . $step . $parts[3] . ' ' . $step . 'w';
                        }
                    }
                    if ($max_w < 342) {
                        $url = $parts[1] . 'w185' . $parts[3];
                        $w = ($nat_w > 0 && $nat_w < 185) ? $nat_w : 185;
                        $h = ($nat_w > 0 && $nat_h > 0 && $nat_w < 185) ? $nat_h : (($nat_w > 0 && $nat_h > 0) ? (int) round($w * $nat_h / $nat_w) : 278);
                    } else {
                        $w = 342;
                        $h = ($nat_w > 0 && $nat_h > 0) ? (int) round(342 * $nat_h / $nat_w) : 513;
                    }
                    if (count($cands) >= 2) {
                        $srcset = implode(', ', $cands);
                    }
                }
            }
            return array(
                'attachment_id' => 0,
                'url' => $url,
                'width' => $w,
                'height' => $h,
                'srcset' => $srcset,
                'sizes' => $sizes,
                'alt' => $alt,
            );
        }

        return $empty;
    }

    private static function sanitize_srcset_candidates(string $srcset, int $max_w, int $max_h): string {
        if ($max_w <= 0 || $max_h <= 0 || trim($srcset) === '') {
            return '';
        }
        if (!preg_match_all('/(?:^|,)\s*(\S+)\s+(\d+)w(?=\s*(?:,|$))/', $srcset, $matches, PREG_SET_ORDER)) {
            return '';
        }
        $by_width = array();
        foreach ($matches as $m) {
            $cand_url = $m[1];
            $cand_w = (int) $m[2];
            if ($cand_w <= 0 || $cand_w > $max_w) {
                continue;
            }
            if (preg_match('/[?&]resize=(\d+)(?:,|%2C)(\d+)/i', $cand_url, $rm)) {
                if ((int) $rm[1] > $max_w || (int) $rm[2] > $max_h) {
                    continue;
                }
            }
            if (preg_match('/[?&]w=(\d+)/i', $cand_url, $wm)) {
                if ((int) $wm[1] > $max_w) {
                    continue;
                }
            }
            if (!isset($by_width[$cand_w])) {
                $by_width[$cand_w] = $cand_url . ' ' . $cand_w . 'w';
            }
        }
        if (count($by_width) < 2) {
            return '';
        }
        ksort($by_width, SORT_NUMERIC);
        return implode(', ', $by_width);
    }

    private static function extract_crop_dimensions(string $crop_url, string $srcset, int $max_w, int $max_h): array {
        if (preg_match('/[?&]resize=(\d+)(?:,|%2C)(\d+)/i', $crop_url, $rm)) {
            $cw = min($max_w, (int) $rm[1]);
            $ch = min($max_h, (int) $rm[2]);
            if ($cw > 0 && $ch > 0) {
                return array($cw, $ch);
            }
        }
        if (preg_match_all('/(?:^|,)\s*(\S+)\s+(\d+)w(?=\s*(?:,|$))/', $srcset, $matches, PREG_SET_ORDER)) {
            foreach ($matches as $m) {
                if ($m[1] === $crop_url) {
                    $cw = min($max_w, (int) $m[2]);
                    $ch = min($max_h, (int) round($cw * 3 / 2));
                    if ($cw > 0 && $ch > 0) {
                        return array($cw, $ch);
                    }
                }
            }
        }
        $cw = min($max_w, 320);
        $ch = min($max_h, (int) round($cw * 3 / 2));
        return array($cw, $ch);
    }

    private static function extract_tmdb_image_dimensions(array $tmdb, string $bucket, string $path_key): array {
        $items = $tmdb['images'][$bucket] ?? null;
        if (!is_array($items) || empty($items)) {
            return array(0, 0);
        }
        $target_path = (string) ($tmdb[$path_key] ?? '');
        $fallback = null;
        foreach ($items as $item) {
            if (!is_array($item) || empty($item['width']) || empty($item['height'])) {
                continue;
            }
            if ($target_path !== '' && (string) ($item['file_path'] ?? '') === $target_path) {
                return array((int) $item['width'], (int) $item['height']);
            }
            if ($fallback === null) {
                $fallback = array((int) $item['width'], (int) $item['height']);
            }
        }
        return $fallback ?? array(0, 0);
    }

    private static function strip_sizes_for_slot(string $slot = 'home-strip'): string {
        $plugin = class_exists('Academy_Awards_Table') ? self::plugin() : null;
        $sizes = (is_object($plugin) && method_exists($plugin, 'poster_sizes_for'))
            ? (string) $plugin->poster_sizes_for($slot)
            : self::HOME_STRIP_SIZES;
        $sizes = trim((string) preg_replace('/^\s*auto\s*,\s*/i', '', $sizes));
        return $sizes !== '' ? $sizes : self::HOME_STRIP_SIZES;
    }

    private static function normalize_compare_ids(array $raw_ids): array {
        $ids = array();
        $seen = array();
        foreach ($raw_ids as $raw) {
            if (!is_scalar($raw)) {
                return array('valid' => false, 'ids' => array(), 'error' => 'Use valid IMDb IDs such as tt0120338, nm0000658 or co0071509.');
            }
            $id = strtolower(trim((string) $raw));
            if ($id === '') {
                continue;
            }
            if (!preg_match(self::ID_PATTERN, $id)) {
                return array('valid' => false, 'ids' => array(), 'error' => 'Use valid IMDb IDs such as tt0120338, nm0000658 or co0071509.');
            }
            if (!isset($seen[$id])) {
                $seen[$id] = true;
                $ids[] = $id;
            }
        }
        if (count($ids) < 2) {
            return array('valid' => false, 'ids' => array(), 'error' => 'Provide at least 2 distinct IMDb IDs.');
        }
        if (count($ids) > self::MAX_ENTITIES) {
            return array('valid' => false, 'ids' => array(), 'error' => 'Use at most ' . self::MAX_ENTITIES . ' IDs.');
        }
        return array('valid' => true, 'ids' => $ids, 'error' => '');
    }

    private static function empty_showcase_payload(): array {
        $presets = array();
        foreach (self::showcase_preset_definitions() as $item) {
            $item['count'] = 0;
            $presets[] = $item;
        }
        return array(
            'dataset' => array(
                'stamp' => class_exists('Academy_Awards_Table') ? self::stamp() : '',
                'nominations' => 0,
                'wins' => 0,
                'ceremonies' => 0,
                'categories' => 0,
                'min_ceremony' => 0,
                'max_ceremony' => 0,
                'year_span' => '',
            ),
            'presets' => $presets,
            'matchups' => array(),
            'filmstrip' => array(),
            'urls' => self::showcase_urls(),
        );
    }

    private static function empty_comparison(): array {
        return array(
            'count' => 0,
            'shared_nominations' => 0,
            'shared_wins' => 0,
            'combined_nominations' => 0,
            'combined_wins' => 0,
            'shared_ceremonies_count' => 0,
            'shared_ceremonies' => array(),
            'shared_categories' => array(),
            'category_overlap_count' => 0,
            'wins_leader_id' => null,
            'nominations_leader_id' => null,
            'explore_url' => '',
            'shared_explore_url' => '',
        );
    }

    private static function empty_head_to_head_payload(): array {
        return array(
            'available' => false,
            'entities' => array(),
            'left' => null,
            'right' => null,
            'comparison' => self::empty_comparison(),
        );
    }

    private static function ordinal_label(int $n): string {
        $plugin = class_exists('Academy_Awards_Table') ? self::plugin() : null;
        if (is_object($plugin) && method_exists($plugin, 'ordinal')) {
            return (string) $plugin->ordinal($n);
        }
        $mod100 = $n % 100;
        if ($mod100 >= 11 && $mod100 <= 13) {
            return $n . 'th';
        }
        $suffixes = array(1 => 'st', 2 => 'nd', 3 => 'rd');
        return $n . ($suffixes[$n % 10] ?? 'th');
    }

    private static function portal_base_url(): string {
        $plugin = class_exists('Academy_Awards_Table') ? self::plugin() : null;
        if (is_object($plugin) && method_exists($plugin, 'get_entity_base_url')) {
            return rtrim((string) $plugin->get_entity_base_url(), '/') . '/';
        }
        return self::make_home_url('/oscars/');
    }

    private static function entity_url(string $id): string {
        $plugin = class_exists('Academy_Awards_Table') ? self::plugin() : null;
        if (is_object($plugin) && method_exists($plugin, 'build_entity_url_from_id')) {
            return (string) $plugin->build_entity_url_from_id($id);
        }
        $segment = strpos($id, 'tt') === 0 ? 'title' : (strpos($id, 'nm') === 0 ? 'name' : 'company');
        return self::portal_base_url() . $segment . '/' . $id . '/';
    }

    private static function ceremony_url(int $n): string {
        $plugin = class_exists('Academy_Awards_Table') ? self::plugin() : null;
        if (is_object($plugin) && method_exists($plugin, 'get_ceremony_url')) {
            return (string) $plugin->get_ceremony_url($n);
        }
        return self::portal_base_url() . 'ceremony/' . $n . '/';
    }

    private static function category_url(string $canonical): string {
        $plugin = class_exists('Academy_Awards_Table') ? self::plugin() : null;
        if (is_object($plugin) && method_exists($plugin, 'get_category_url')) {
            return (string) $plugin->get_category_url($canonical);
        }
        $slug = function_exists('sanitize_title') ? sanitize_title($canonical) : strtolower(trim((string) preg_replace('/[^a-z0-9]+/i', '-', $canonical), '-'));
        return self::portal_base_url() . 'category/' . $slug . '/';
    }

    private static function explore_url_for(array $ids, bool $compare): string {
        if (class_exists('AAT_Explorer') && is_callable(array('AAT_Explorer', 'url'))) {
            return (string) AAT_Explorer::url(array(), array('entity' => $ids, 'compare' => $compare && count($ids) >= 2));
        }
        $base = self::portal_base_url() . 'explore/';
        if (empty($ids)) {
            return $base;
        }
        $query = 'entity=' . rawurlencode(implode(',', $ids));
        if ($compare && count($ids) >= 2) {
            $query .= '&compare=1';
        }
        return $base . '?' . $query;
    }

    /* ------------------------------------------------------------------
     * 2.11.0: 98-Ceremony Timeline, Connections/Rivals & Iconic Duels
     * ------------------------------------------------------------------ */

    /**
     * Read-only PHP helper returning chronological ceremony timeline data.
     *
     * @return array
     */
    public static function timeline_data(): array {
        $fallback = array(
            'available' => false,
            'max_nominations' => 0,
            'ceremonies' => array(),
            'decades' => array(),
        );
        if (!self::wpdb_ready()) {
            return $fallback;
        }
        $persistent = self::can_cache() && function_exists('get_transient') && function_exists('set_transient');
        $build = function () {
            return self::build_timeline_payload();
        };
        $data = self::can_cache()
            ? self::cached(array('timeline'), $persistent, $build)
            : $build();
        if (!is_array($data) || (function_exists('is_wp_error') && is_wp_error($data))) {
            return $fallback;
        }
        return $data;
    }

    /**
     * Read-only PHP helper returning rivals and collaborators for an entity ID.
     *
     * @param string $id Canonical IMDb entity ID (tt|nm|co).
     * @return array
     */
    public static function connections_data(string $id): array {
        $id = strtolower(trim($id));
        $fallback = array(
            'available' => false,
            'entity' => null,
            'rivals' => array(),
            'collaborators' => array(),
        );
        if (!preg_match(self::ID_PATTERN, $id) || !self::wpdb_ready()) {
            return $fallback;
        }
        $build = function () use ($id) {
            return self::build_connections_payload($id);
        };
        $data = self::can_cache()
            ? self::cached(array('connections', $id), false, $build)
            : $build();
        if (!is_array($data) || (function_exists('is_wp_error') && is_wp_error($data))) {
            return $fallback;
        }
        return $data;
    }

    /**
     * The records that the front page of the Oscars turns through, each with the page that
     * shows it. People and films count by their IMDb ID, as in the lists of the Explorer,
     * because one person stands in the ledger under many credit lines.
     *
     * @return array<int,array{label:string,value:string,context:string,url:string}>
     */
    public static function record_facts(): array {
        if (!self::wpdb_ready() || !self::can_cache()) {
            return array();
        }
        $data = self::cached(array('record_facts'), true, function () {
            return self::build_record_facts();
        });
        return is_array($data) ? $data : array();
    }

    private static function build_record_facts() {
        $stats = self::table('aat_entity_stats');
        $facts = self::table('aat_award_facts');
        $credits = self::table('aat_award_nominees') . " g INNER JOIN $facts f ON f.source_award_id = g.source_award_id AND g.entity_type = 'name'"
            . " INNER JOIN $stats s ON s.entity_id = g.entity_id";
        // Honorary and scientific awards name nobody who could lose.
        $races = 'INNER JOIN ' . self::table('aat_categories') . " c ON c.award_class NOT IN ('Special', 'SciTech') AND c.category_slug = ";
        $plugin = self::plugin();
        $number = function ($count) { return number_format_i18n((float) $count); };

        $entities = array_column((array) self::get_results("SELECT entity_type, COUNT(*) AS n FROM $stats WHERE ceremonies > 0 GROUP BY entity_type"), 'n', 'entity_type');
        $night = self::get_row("SELECT f.ceremony, COUNT(*) AS n, SUM(f.winner) AS w FROM $facts f {$races}f.category_slug WHERE f.official = 1 GROUP BY f.ceremony HAVING SUM(f.winner) > 0 ORDER BY COUNT(*) * 1.0 / SUM(f.winner) DESC, f.ceremony ASC LIMIT 1");
        $race = self::get_row('SELECT s.canonical_category AS name, s.nominations * 1.0 / s.ceremonies AS n FROM ' . self::table('aat_category_stats') . " s {$races}s.category_slug WHERE s.ceremonies >= 5 ORDER BY n DESC, s.category_slug ASC LIMIT 1");
        if (empty($entities['title']) || empty($entities['name']) || empty($night) || empty($race)) {
            return self::unavailable();
        }

        // The most of something. Up to 3 can share the highest number: then the words name all of
        // them, and the link opens the list instead of one page.
        $most = function ($label, $unit, $list, $sql) use ($plugin, $number) {
            $rows = (array) self::get_results($sql . ' DESC, id ASC LIMIT 4');
            $rows = array_values(array_filter($rows, function ($row) use ($rows) { return $row['n'] > 0 && (int) $row['n'] === (int) $rows[0]['n']; }));
            if (!$rows || count($rows) > 3) {
                return null;
            }
            $value = $number($rows[0]['n']) . $unit;
            if (count($rows) === 1) {
                $years = isset($rows[0]['since']) ? ", {$rows[0]['since']} to {$rows[0]['until']}" : '';
                return array($label, $value, $rows[0]['label'] . $years, $plugin->build_entity_url_from_id((string) $rows[0]['id']));
            }
            $names = array_column($rows, 'label');
            $last = array_pop($names);
            return array($label, $value, implode(', ', $names) . ' and ' . $last, $list);
        };
        $directors = AAT_Explorer::url(array('by' => 'person', 'category' => 'directing', 'winner' => true));
        $list = array(
            $most('Most Wins by a Single Film', '', AAT_Explorer::preset_url('most-wins-film'), "SELECT entity_id AS id, label, wins AS n FROM $stats WHERE entity_type = 'title' ORDER BY n"),
            array('Films in the Ledger', $number($entities['title']), 'Each one has a page of its own', AAT_Explorer::url(array('by' => 'film', 'sort' => 'wins'))),
            array('People in the Ledger', $number($entities['name']), 'Actors, directors, writers and craftspeople', AAT_Explorer::url(array('by' => 'person', 'sort' => 'wins'))),
            $most('Most Nominated Without Best Picture', ' nominations', AAT_Explorer::url(array('by' => 'film', 'sort' => 'nominations')), "SELECT s.entity_id AS id, s.label, s.nominations AS n FROM $stats s WHERE s.entity_type = 'title' AND NOT EXISTS (SELECT 1 FROM $facts f WHERE f.film_entity_id = s.entity_id AND f.winner = 1 AND f.category_slug = 'best-picture') ORDER BY n"),
            $most('Most Nominated Without a Win', ' nominations', AAT_Explorer::preset_url('unwon'), "SELECT entity_id AS id, label, nominations AS n FROM $stats WHERE entity_type = 'name' AND wins = 0 ORDER BY n"),
            $most('Most Best Director Wins', '', $directors, "SELECT g.entity_id AS id, MAX(s.label) AS label, COUNT(DISTINCT f.source_award_id) AS n FROM $credits WHERE f.winner = 1 AND f.category_slug = 'directing' GROUP BY g.entity_id ORDER BY n"),
            array('Ceremonies in the Ledger', $number(self::get_var('SELECT COUNT(*) FROM ' . self::table('aat_ceremonies'))), 'From the 1st Academy Awards to the latest', $plugin->get_ceremonies_index_url()),
            array('Most Competitive Ceremony', $number($night['n']) . ':' . $number($night['w']), $plugin->ordinal($night['ceremony']) . ' ceremony (nominees to winners)', $plugin->get_ceremony_url($night['ceremony'])),
            $most('Longest Career Span', ' years', AAT_Explorer::preset_url('most-nominated-people'), "SELECT g.entity_id AS id, MAX(s.label) AS label, MAX(ce.sort_year) - MIN(ce.sort_year) AS n, MIN(ce.sort_year) AS since, MAX(ce.sort_year) AS until FROM $credits INNER JOIN " . self::table('aat_ceremonies') . " ce ON ce.ceremony = f.ceremony {$races}f.category_slug WHERE f.official = 1 GROUP BY g.entity_id ORDER BY n"),
            array('Most Nominees Per Year (Avg)', number_format_i18n((float) $race['n'], 1), self::category_name((string) $race['name']), $plugin->get_category_url((string) $race['name'])),
        );
        return array_map(function ($fact) {
            return array_combine(array('label', 'value', 'context', 'url'), $fact);
        }, array_values(array_filter($list)));
    }

    public static function route_timeline(WP_REST_Request $request) {
        if (!self::wpdb_ready()) {
            return self::unavailable();
        }
        $persistent = self::can_cache() && function_exists('get_transient') && function_exists('set_transient');
        $build = function () {
            return self::build_timeline_payload();
        };
        $data = self::can_cache()
            ? self::cached(array('timeline'), $persistent, $build)
            : $build();
        return self::respond($data);
    }

    public static function route_connections(WP_REST_Request $request) {
        $id = strtolower(trim((string) $request->get_param('id')));
        if (!preg_match(self::ID_PATTERN, $id)) {
            return self::invalid('id', 'Use a canonical IMDb ID (tt, nm, or co).');
        }
        if (!self::wpdb_ready()) {
            return self::unavailable();
        }
        $build = function () use ($id) {
            return self::build_connections_payload($id);
        };
        $data = self::can_cache()
            ? self::cached(array('connections', $id), false, $build)
            : $build();
        return self::respond($data);
    }

    public static function route_duels(WP_REST_Request $request) {
        if (!self::wpdb_ready()) {
            return self::unavailable();
        }
        $persistent = self::can_cache() && function_exists('get_transient') && function_exists('set_transient');
        $build = function () {
            return self::build_duels_payload();
        };
        $data = self::can_cache()
            ? self::cached(array('duels'), $persistent, $build)
            : $build();
        return self::respond($data);
    }

    private static function build_timeline_payload() {
        return self::run_guarded_db(function () {
            $ceremonies_t = self::table('aat_ceremonies');
            $cstats_t = self::table('aat_ceremony_stats');
            $facts_t = self::table('aat_award_facts');
            $entities_t = self::table('aat_entities');

            $rows = self::get_results(
                "SELECT ce.ceremony, ce.year_label, ce.sort_year,
                        COALESCE(s.nominations, 0) AS nominations,
                        COALESCE(s.wins, 0) AS wins,
                        COALESCE(s.categories_total, 0) AS categories,
                        COALESCE(s.top_title_entity_id, '') AS top_title_id,
                        COALESCE(s.top_title_label, '') AS top_title_label,
                        COALESCE(s.top_title_mentions, 0) AS top_title_mentions,
                        COALESCE(s.top_title_wins, 0) AS top_title_wins
                 FROM $ceremonies_t ce
                 LEFT JOIN $cstats_t s ON s.ceremony = ce.ceremony
                 ORDER BY ce.ceremony ASC"
            );
            if (!is_array($rows)) {
                return self::unavailable();
            }

            $bp_rows = self::get_results(
                "SELECT f.ceremony, f.film_entity_id, COALESCE(e.label, f.primary_label) AS film_label
                 FROM $facts_t f
                 LEFT JOIN $entities_t e ON e.entity_id = f.film_entity_id
                 WHERE f.category_slug = 'best-picture' AND f.winner = 1
                 ORDER BY f.ceremony ASC, f.source_award_id ASC"
            );
            $bp_by_ceremony = array();
            if (is_array($bp_rows)) {
                foreach ($bp_rows as $bp) {
                    $c_num = (int) ($bp['ceremony'] ?? 0);
                    if ($c_num <= 0 || isset($bp_by_ceremony[$c_num])) {
                        continue;
                    }
                    $fid = strtolower(trim((string) ($bp['film_entity_id'] ?? '')));
                    $bp_by_ceremony[$c_num] = array(
                        'id' => $fid,
                        'title' => trim((string) ($bp['film_label'] ?? '')),
                        'url' => preg_match(self::ID_PATTERN, $fid) ? self::entity_url($fid) : '',
                    );
                }
            }

            $explore_base = self::portal_base_url() . 'explore/';
            $items = array();
            $decades_map = array();
            $max_noms = 1;

            foreach ($rows as $row) {
                $n = (int) ($row['ceremony'] ?? 0);
                if ($n <= 0) {
                    continue;
                }
                $year = (int) ($row['sort_year'] ?? 0);
                if ($year <= 0 && preg_match('/(\d{4})/', (string) ($row['year_label'] ?? ''), $ym)) {
                    $year = (int) $ym[1];
                }
                $decade = $year > 0 ? ((int) floor($year / 10)) * 10 : 0;
                $noms = (int) ($row['nominations'] ?? 0);
                $wins = (int) ($row['wins'] ?? 0);
                if ($noms > $max_noms) {
                    $max_noms = $noms;
                }

                $top_id = strtolower(trim((string) ($row['top_title_id'] ?? '')));
                $top_label = trim((string) ($row['top_title_label'] ?? ''));
                $top_film = $top_label !== '' ? array(
                    'id' => $top_id,
                    'title' => $top_label,
                    'nominations' => (int) ($row['top_title_mentions'] ?? 0),
                    'wins' => (int) ($row['top_title_wins'] ?? 0),
                    'url' => preg_match(self::ID_PATTERN, $top_id) ? self::entity_url($top_id) : '',
                ) : null;

                $items[] = array(
                    'ceremony' => $n,
                    'label' => self::ordinal_label($n),
                    'year_label' => (string) ($row['year_label'] ?? ''),
                    'year' => $year,
                    'decade' => $decade,
                    'nominations' => $noms,
                    'wins' => $wins,
                    'categories' => (int) ($row['categories'] ?? 0),
                    'url' => self::ceremony_url($n),
                    'explore_url' => $explore_base . '?ceremony=' . $n,
                    'best_picture' => $bp_by_ceremony[$n] ?? null,
                    'top_film' => $top_film,
                );

                if ($decade > 0) {
                    if (!isset($decades_map[$decade])) {
                        $decades_map[$decade] = array(
                            'decade' => $decade,
                            'label' => $decade . 's',
                            'ceremonies' => 0,
                            'nominations' => 0,
                            'wins' => 0,
                            'first_ceremony' => $n,
                            'last_ceremony' => $n,
                            'explore_url' => $explore_base . '?decade=' . $decade,
                        );
                    }
                    $decades_map[$decade]['ceremonies']++;
                    $decades_map[$decade]['nominations'] += $noms;
                    $decades_map[$decade]['wins'] += $wins;
                    $decades_map[$decade]['last_ceremony'] = $n;
                }
            }

            ksort($decades_map, SORT_NUMERIC);

            return array(
                'available' => !empty($items),
                'count' => count($items),
                'max_nominations' => $max_noms,
                'ceremonies' => $items,
                'decades' => array_values($decades_map),
            );
        });
    }

    private static function build_connections_payload(string $id) {
        return self::run_guarded_db(function () use ($id) {
            $entities_t = self::table('aat_entities');
            $stats_t = self::table('aat_entity_stats');
            $nominees_t = self::table('aat_award_nominees');
            $facts_t = self::table('aat_award_facts');
            $cats_t = self::table('aat_categories');

            $entity_row = self::get_row(
                "SELECT e.entity_id, e.entity_type, e.label, COALESCE(s.nominations, 0) AS nominations, COALESCE(s.wins, 0) AS wins, COALESCE(s.ceremonies, 0) AS ceremonies
                 FROM $entities_t e
                 LEFT JOIN $stats_t s ON s.entity_id = e.entity_id
                 WHERE e.entity_id = %s
                 LIMIT 1",
                array($id)
            );
            if (!is_array($entity_row) || empty($entity_row['entity_id'])) {
                return new WP_Error('aat_not_found', 'Entity not found.', array('status' => 404));
            }

            $etype = (string) ($entity_row['entity_type'] ?? '');
            $ekind = self::kind_from_type($etype);

            // 1. Head-to-Head Category Rivals (same ceremony + same category, different award record)
            $rivals_rows = self::get_results(
                "SELECT b.entity_id,
                        COALESCE(e.label, MAX(b.entity_label)) AS label,
                        b.entity_type,
                        COUNT(DISTINCT CONCAT(a.ceremony, ':', a.category_slug)) AS matchups,
                        SUM(CASE WHEN a.winner = 1 AND b.winner = 0 THEN 1 ELSE 0 END) AS beat_them,
                        SUM(CASE WHEN a.winner = 0 AND b.winner = 1 THEN 1 ELSE 0 END) AS lost_to_them,
                        SUM(CASE WHEN (a.winner = 1 AND b.winner = 0) OR (a.winner = 0 AND b.winner = 1) THEN 1 ELSE 0 END) AS decided_matchups,
                        MAX(a.ceremony) AS last_ceremony,
                        MAX(COALESCE(c.canonical_category, a.category_slug)) AS sample_category
                 FROM $nominees_t a
                 INNER JOIN $nominees_t b
                    ON b.ceremony = a.ceremony
                   AND b.category_slug = a.category_slug
                   AND b.source_award_id <> a.source_award_id
                   AND b.entity_type = a.entity_type
                   AND b.entity_id <> a.entity_id
                 INNER JOIN $facts_t fa ON fa.source_award_id = a.source_award_id AND fa.official = 1
                 INNER JOIN $facts_t fb ON fb.source_award_id = b.source_award_id AND fb.official = 1
                 LEFT JOIN $entities_t e ON e.entity_id = b.entity_id
                 LEFT JOIN $cats_t c ON c.category_slug = a.category_slug
                 WHERE a.entity_id = %s
                 GROUP BY b.entity_id, b.entity_type, e.label
                 ORDER BY matchups DESC, decided_matchups DESC, last_ceremony DESC, b.entity_id ASC
                 LIMIT 8",
                array($id)
            );

            $rivals = array();
            foreach ((array) $rivals_rows as $r) {
                $rid = strtolower(trim((string) ($r['entity_id'] ?? '')));
                if (!preg_match(self::ID_PATTERN, $rid)) {
                    continue;
                }
                $rlabel = trim((string) ($r['label'] ?? ''));
                if ($rlabel === '') {
                    continue;
                }
                $last_c = (int) ($r['last_ceremony'] ?? 0);
                $sample_cat = (string) ($r['sample_category'] ?? '');
                $rivals[] = array(
                    'id' => $rid,
                    'kind' => self::kind_from_type((string) ($r['entity_type'] ?? $etype)),
                    'name' => $rlabel,
                    'matchups' => (int) ($r['matchups'] ?? 0),
                    'beat_them' => (int) ($r['beat_them'] ?? 0),
                    'lost_to_them' => (int) ($r['lost_to_them'] ?? 0),
                    'last_ceremony' => $last_c,
                    'last_ceremony_label' => $last_c > 0 ? self::ordinal_label($last_c) : '',
                    'sample_category' => $sample_cat !== '' ? self::category_name($sample_cat, $last_c) : '',
                    'url' => self::entity_url($rid),
                    'compare_url' => self::explore_url_for(array($id, $rid), true),
                );
            }

            // 2. Collaborators (for people/companies: co-nominees on shared films; for films: decorated alumni)
            $collaborators = array();
            if ($etype === 'title') {
                $alum_rows = self::get_results(
                    "SELECT n.entity_id,
                            COALESCE(e.label, MAX(n.entity_label)) AS label,
                            COUNT(DISTINCT CASE WHEN f.official = 1 THEN n.source_award_id END) AS film_noms,
                            MAX(n.winner) AS won_for_film,
                            COALESCE(s.nominations, 0) AS career_nominations,
                            COALESCE(s.wins, 0) AS career_wins,
                            COALESCE(s.ceremonies, 0) AS career_ceremonies
                     FROM $nominees_t n
                     INNER JOIN $facts_t f ON f.source_award_id = n.source_award_id
                     LEFT JOIN $entities_t e ON e.entity_id = n.entity_id
                     LEFT JOIN $stats_t s ON s.entity_id = n.entity_id
                     WHERE f.film_entity_id = %s AND n.entity_type = 'name'
                     GROUP BY n.entity_id, e.label, s.nominations, s.wins, s.ceremonies
                     ORDER BY won_for_film DESC, career_wins DESC, career_nominations DESC, n.entity_id ASC
                     LIMIT 8",
                    array($id)
                );
                foreach ((array) $alum_rows as $al) {
                    $aid = strtolower(trim((string) ($al['entity_id'] ?? '')));
                    $alabel = trim((string) ($al['label'] ?? ''));
                    if (!preg_match(self::ID_PATTERN, $aid) || $alabel === '') {
                        continue;
                    }
                    $collaborators[] = array(
                        'id' => $aid,
                        'kind' => 'person',
                        'name' => $alabel,
                        'won_for_film' => (int) ($al['won_for_film'] ?? 0) === 1,
                        'shared_nominations' => (int) ($al['film_noms'] ?? 0),
                        'career_nominations' => (int) ($al['career_nominations'] ?? 0),
                        'career_wins' => (int) ($al['career_wins'] ?? 0),
                        'career_ceremonies' => (int) ($al['career_ceremonies'] ?? 0),
                        'url' => self::entity_url($aid),
                        'compare_url' => self::explore_url_for(array($id, $aid), true),
                        'shared_url' => self::explore_url_for(array($id, $aid), false),
                    );
                }
            } else {
                $collab_rows = self::get_results(
                    "SELECT n2.entity_id,
                            COALESCE(e.label, MAX(n2.entity_label)) AS label,
                            COUNT(DISTINCT f.film_entity_id) AS shared_films,
                            COUNT(DISTINCT CASE WHEN f2.official = 1 THEN n2.source_award_id END) AS shared_nominations,
                            SUM(CASE WHEN n2.winner = 1 THEN 1 ELSE 0 END) AS shared_wins,
                            MAX(f.ceremony) AS last_ceremony,
                            COALESCE(s.nominations, 0) AS career_nominations,
                            COALESCE(s.wins, 0) AS career_wins
                     FROM $nominees_t n1
                     INNER JOIN $facts_t f ON f.source_award_id = n1.source_award_id AND f.film_entity_id <> ''
                     INNER JOIN $facts_t f2 ON f2.film_entity_id = f.film_entity_id
                     INNER JOIN $nominees_t n2 ON n2.source_award_id = f2.source_award_id AND n2.entity_type = 'name' AND n2.entity_id <> n1.entity_id
                     LEFT JOIN $entities_t e ON e.entity_id = n2.entity_id
                     LEFT JOIN $stats_t s ON s.entity_id = n2.entity_id
                     WHERE n1.entity_id = %s
                     GROUP BY n2.entity_id, e.label, s.nominations, s.wins
                     ORDER BY shared_films DESC, shared_nominations DESC, career_wins DESC, n2.entity_id ASC
                     LIMIT 8",
                    array($id)
                );
                foreach ((array) $collab_rows as $co) {
                    $cid = strtolower(trim((string) ($co['entity_id'] ?? '')));
                    $clabel = trim((string) ($co['label'] ?? ''));
                    if (!preg_match(self::ID_PATTERN, $cid) || $clabel === '') {
                        continue;
                    }
                    $last_c = (int) ($co['last_ceremony'] ?? 0);
                    $collaborators[] = array(
                        'id' => $cid,
                        'kind' => 'person',
                        'name' => $clabel,
                        'shared_films' => (int) ($co['shared_films'] ?? 0),
                        'shared_nominations' => (int) ($co['shared_nominations'] ?? 0),
                        'shared_wins' => (int) ($co['shared_wins'] ?? 0),
                        'last_ceremony' => $last_c,
                        'last_ceremony_label' => $last_c > 0 ? self::ordinal_label($last_c) : '',
                        'career_nominations' => (int) ($co['career_nominations'] ?? 0),
                        'career_wins' => (int) ($co['career_wins'] ?? 0),
                        'url' => self::entity_url($cid),
                        'compare_url' => self::explore_url_for(array($id, $cid), true),
                        'shared_url' => self::explore_url_for(array($id, $cid), false),
                    );
                }
            }

            return array(
                'available' => true,
                'entity' => array(
                    'id' => $id,
                    'kind' => $ekind,
                    'name' => (string) ($entity_row['label'] ?? strtoupper($id)),
                    'nominations' => (int) ($entity_row['nominations'] ?? 0),
                    'wins' => (int) ($entity_row['wins'] ?? 0),
                    'ceremonies' => (int) ($entity_row['ceremonies'] ?? 0),
                    'url' => self::entity_url($id),
                ),
                'rivals' => $rivals,
                'collaborators' => $collaborators,
                'collaborators_mode' => $etype === 'title' ? 'alumni' : 'collaborators',
            );
        });
    }

    /** The pairs of "Two at random": famous rivals, films or people, in a fixed order. */
    const DUELS = array(
        array('slug' => 'titanic-ben-hur', 'label' => '11-Win Titans', 'ids' => array('tt0120338', 'tt0052618')),
        array('slug' => 'streep-hepburn', 'label' => 'Acting Royalty', 'ids' => array('nm0000658', 'nm0000031')),
        array('slug' => 'spielberg-scorsese', 'label' => 'New Hollywood Architects', 'ids' => array('nm0000229', 'nm0000217')),
        array('slug' => 'oppenheimer-eeaao', 'label' => 'Modern Sweeps', 'ids' => array('tt15398776', 'tt6710474')),
        array('slug' => 'godfather-godfather2', 'label' => 'Corleone Ledger', 'ids' => array('tt0068646', 'tt0071562')),
        array('slug' => 'williams-zimmer', 'label' => 'Masters of the Score', 'ids' => array('nm0002354', 'nm0001877')),
        array('slug' => 'nicholson-day-lewis', 'label' => 'Three-Time Acting Titans', 'ids' => array('nm0000197', 'nm0000358')),
        array('slug' => 'all-about-eve-la-la-land', 'label' => '14-Nomination Marathon', 'ids' => array('tt0042192', 'tt3783958')),
        array('slug' => 'nolan-tarantino', 'label' => 'Auteur Showdown', 'ids' => array('nm0634240', 'nm0000233')),
        array('slug' => 'disney-williams', 'label' => 'All-Time Record Holders', 'ids' => array('nm0000370', 'nm0002354')),
    );

    private static function build_duels_payload() {
        return self::run_guarded_db(function () {
            $entities_t = self::table('aat_entities');
            $stats_t = self::table('aat_entity_stats');
            $all_ids = array();
            foreach (self::DUELS as $pair) {
                $all_ids[$pair['ids'][0]] = true;
                $all_ids[$pair['ids'][1]] = true;
            }
            $placeholders = implode(',', array_fill(0, count($all_ids), '%s'));
            $found_rows = self::get_results(
                "SELECT e.entity_id FROM $entities_t e INNER JOIN $stats_t s ON s.entity_id = e.entity_id WHERE e.entity_id IN ($placeholders) AND s.ceremonies > 0",
                array_keys($all_ids)
            );
            if (!is_array($found_rows)) {
                return self::unavailable();
            }
            $present = array();
            foreach ($found_rows as $r) {
                $present[(string) $r['entity_id']] = true;
            }

            $sizes = self::strip_sizes_for_slot('home-strip');
            $duels = array();
            foreach (self::DUELS as $pair) {
                if (!isset($present[$pair['ids'][0]], $present[$pair['ids'][1]])) {
                    continue;
                }
                $payload = self::build_head_to_head_payload_unlocked($pair['ids'], $sizes);
                if (is_wp_error($payload) || empty($payload['left']) || empty($payload['right'])) {
                    continue;
                }
                $duels[] = array(
                    'slug' => $pair['slug'],
                    'label' => $pair['label'],
                    'ids' => $pair['ids'],
                    'left' => $payload['left'],
                    'right' => $payload['right'],
                    'comparison' => $payload['comparison'],
                    'explore_url' => self::explore_url_for($pair['ids'], true),
                );
            }

            // Fallback to showcase matchups on small test fixtures
            if (empty($duels)) {
                $fallback_matchups = self::showcase_matchups($sizes);
                if (is_array($fallback_matchups)) {
                    foreach ($fallback_matchups as $m) {
                        if (empty($m['left']['id']) || empty($m['right']['id'])) {
                            continue;
                        }
                        $pair_ids = array($m['left']['id'], $m['right']['id']);
                        $duels[] = array(
                            'slug' => $m['slug'],
                            'label' => $m['label'],
                            'ids' => $pair_ids,
                            'left' => $m['left'],
                            'right' => $m['right'],
                            'comparison' => $m['comparison'],
                            'explore_url' => self::explore_url_for($pair_ids, true),
                        );
                    }
                }
            }

            return array(
                'available' => !empty($duels),
                'count' => count($duels),
                'duels' => $duels,
            );
        });
    }

    private static function make_home_url(string $path): string {
        return function_exists('home_url') ? (string) home_url($path) : $path;
    }
}
