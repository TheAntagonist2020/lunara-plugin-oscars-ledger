<?php
/**
 * The Oscar atlas: the whole ledger in one compact, immutable answer.
 *
 * The Wall, Connect, The Race and Beat the Academy (class-aat-ledger-live.php)
 * all run in the browser over this one file, so a visitor can search, light,
 * sort, connect and replay 12,000 nominations without another request.
 *
 * Routes (both GET, both public and read-only):
 *   /lunara-ledger/v1/atlas?v={key}     every nomination, film and nominee
 *   /lunara-ledger/v1/faces?ids=a,b,c   posters and portraits for up to 24 IDs
 *
 * The key changes with the dataset stamp, the display-name rules, the schema
 * and every completed import or rebuild. An answer to the current key never
 * changes, so browsers and the edge keep it for a year; any other key gets the
 * current answer with the ordinary five-minute lifetime.
 *
 * Format. Rows are ordered by ceremony, then race, then winner first. Lists of
 * text are joined with "|", because the ledger already uses it as a separator.
 *   ceremonies  [number, year label, sort year, rows]
 *   races       [slug, name, group, rows carry a detail (1|0), older names]
 *   race        one character per row: chr(RACE_BASE + race index)
 *   won         one character per row: "1" or "0"
 *   unofficial  [row, row, …] in the record but not an official nomination, so
 *               no count of nominations holds these rows
 *   films, names  {ids, names}; an ID is base 36 of its digits, "c" marks a
 *               company, "=" marks an ID that is kept as written
 *   credits     per row "film,nominee,nominee;" with base 36 list positions,
 *               "*" for the next one not seen yet and "" for no film
 *   details     characters and song titles, for the rows of races that carry one
 *   plain       {row: name} for rows whose credit has no linked nominee
 *   leaders     [ID, name, wins, nominations] of the ten people with the most
 *               competitive wins, for a page that has no scripts yet
 */

if (!defined('ABSPATH')) {
    exit;
}

final class AAT_Atlas {

    const SCHEMA = 2;
    const CACHE_TTL = 604800; // One week; a new key retires the old answer sooner.
    const REVISION = 'aat_atlas_revision';
    const FACES_MAX = 24;
    const RACE_BASE = 35; // "#", the first printable character JSON never escapes.
    const PLAIN_MAX = 120;

    /**
     * Races grouped the way the Wall stacks them, the most watched first. A race
     * the ledger adds later falls back to its award class.
     */
    const GROUPS = array(
        'picture' => array('Best Picture', array('best-picture')),
        'artistic' => array('Artistic Picture', array('unique-and-artistic-picture')), // Given once, at the 1st ceremony.
        'directing' => array('Directing', array('directing', 'directing-dramatic-picture', 'directing-comedy-picture', 'assistant-director')),
        'actor' => array('Actor', array('actor-in-a-leading-role')),
        'actress' => array('Actress', array('actress-in-a-leading-role')),
        'supporting-actor' => array('Supporting Actor', array('actor-in-a-supporting-role')),
        'supporting-actress' => array('Supporting Actress', array('actress-in-a-supporting-role')),
        'original-writing' => array('Original Writing', array('writing-original-screenplay', 'writing-original-story', 'writing-title-writing')),
        'adapted-writing' => array('Adapted Writing', array('writing-adapted-screenplay')),
        'international' => array('International Film', array('international-feature-film', 'special-foreign-language-film-award')),
        'animated' => array('Animated Feature', array('animated-feature-film')),
        'documentary' => array('Documentary', array('documentary-feature', 'documentary-short-subject')),
        'cinematography' => array('Cinematography', array('cinematography', 'cinematography-black-and-white', 'cinematography-color')),
        'editing' => array('Film Editing', array('film-editing')),
        'design' => array('Production Design', array('art-direction', 'art-direction-black-and-white', 'art-direction-color')),
        'costume' => array('Costume Design', array('costume-design', 'costume-design-black-and-white', 'costume-design-color')),
        'makeup' => array('Makeup', array('makeup-and-hairstyling')),
        'score' => array('Score', array('music-original-score', 'music-original-song-score-or-adaptation-score')),
        'song' => array('Song', array('music-original-song', 'dance-direction')),
        'sound' => array('Sound', array('sound-mixing', 'sound-recording', 'sound-editing')),
        'effects' => array('Visual Effects', array('visual-effects')),
        'casting' => array('Casting', array('casting')),
        'shorts' => array('Short Films', array('short-film-animated', 'short-film-live-action', 'short-subject-one-reel', 'short-subject-two-reel', 'short-subject-color', 'short-subject-comedy', 'short-subject-novelty')),
        'honorary' => array('Honorary', array()),
        'science' => array('Science & Technology', array()),
    );

    const CLASS_GROUPS = array(
        'Title' => 'shorts',
        'Acting' => 'supporting-actress',
        'Directing' => 'directing',
        'Writing' => 'original-writing',
        'Music' => 'score',
        'Production' => 'effects',
        'Special' => 'honorary',
        'SciTech' => 'science',
    );

    private static $last_night = null;

    public static function init() {
        add_action('rest_api_init', array(__CLASS__, 'register_routes'));
        foreach (array('aat_after_data_import', 'aat_ledger_swapped', 'aat_reporting_tables_rebuilt') as $hook) {
            add_action($hook, array(__CLASS__, 'invalidate'), 100);
        }
    }

    public static function register_routes() {
        foreach (array('/atlas' => 'route_atlas', '/faces' => 'route_faces') as $route => $callback) {
            register_rest_route(AAT_Read_API::NS, $route, array(
                'methods' => WP_REST_Server::READABLE,
                'callback' => array(__CLASS__, $callback),
                'permission_callback' => '__return_true',
            ));
        }
    }

    /** Every import and rebuild retires the published file, even when the stamp stays. */
    public static function invalidate() {
        self::$last_night = null;
        update_option(self::REVISION, wp_generate_uuid4(), false);
    }

    /**
     * The newest ceremony whose Best Picture is known. A later one stands between its nominations
     * and its night: it has nominees, and nobody has won or lost there yet.
     */
    public static function last_night() {
        if (self::$last_night === null) {
            global $wpdb;
            self::$last_night = (int) $wpdb->get_var('SELECT MAX(ceremony) FROM ' . self::table('aat_award_facts') . " WHERE category_slug = 'best-picture' AND winner = 1");
        }
        return self::$last_night;
    }

    /** The version of the answer that is current now. */
    public static function key() {
        $plugin = Academy_Awards_Table::get_instance();
        return substr(md5((string) wp_json_encode(array(
            self::SCHEMA,
            method_exists($plugin, 'get_dataset_stamp') ? (string) $plugin->get_dataset_stamp() : '',
            method_exists($plugin, 'get_label_rules_state') ? (string) $plugin->get_label_rules_state() : '',
            (string) get_option(self::REVISION, ''),
            (string) $plugin->get_entity_base_url(),
        ))), 0, 12);
    }

    public static function url() {
        return add_query_arg(array('v' => self::key()), rest_url(AAT_Read_API::NS . '/atlas'));
    }

    public static function faces_url() {
        return rest_url(AAT_Read_API::NS . '/faces');
    }

    /* ------------------------------------------------------------------
     * Routes
     * ------------------------------------------------------------------ */

    public static function route_atlas(WP_REST_Request $request) {
        $data = self::data();
        if (is_wp_error($data)) {
            return $data;
        }
        $asked = $request->get_param('v');
        $current = is_scalar($asked) && hash_equals((string) $data['key'], (string) $asked);
        $response = rest_ensure_response($data);
        $response->header('Cache-Control', $current ? 'public, max-age=31536000, immutable' : 'public, max-age=300');
        return $response;
    }

    public static function route_faces(WP_REST_Request $request) {
        $raw = $request->get_param('ids');
        $ids = array();
        foreach (explode(',', strtolower(is_scalar($raw) ? (string) $raw : '')) as $id) {
            $id = trim($id);
            if ($id === '') {
                continue;
            }
            if (!preg_match('/^(tt|nm)\d{6,10}$/', $id)) {
                return new WP_Error('aat_invalid_param', 'Use IMDb title or name IDs, separated by commas.', array('status' => 400, 'param' => 'ids'));
            }
            $ids[$id] = true;
        }
        if (count($ids) < 1 || count($ids) > self::FACES_MAX) {
            return new WP_Error('aat_invalid_param', 'Ask for 1 to ' . self::FACES_MAX . ' IDs.', array('status' => 400, 'param' => 'ids'));
        }
        $response = rest_ensure_response(array_map(function ($pictures) { return (object) $pictures; }, self::faces(array_keys($ids))));
        $response->header('Cache-Control', 'public, max-age=3600');
        return $response;
    }

    /**
     * The pictures the site already holds, keyed by ID: `faces` has one address for
     * each, and `sets` its other widths, so a large frame on a sharp screen gets a
     * sharp picture. An ID without a picture is left out: the page then asks for a
     * film of that person. Where the ledger names no film, the poster of the known
     * one is the answer.
     */
    public static function faces($ids) {
        $answer = array('faces' => array(), 'sets' => array());
        foreach (array_slice(array_values(array_unique((array) $ids)), 0, self::FACES_MAX) as $id) {
            $media = AAT_Ledger_Media::for_id($id) ?: AAT_Ledger_Media::for_id(AAT_Ledger_Media::KNOWN_FILMS[$id] ?? '');
            $url = AAT_Ledger_Media::url($media);
            if ($url === '') {
                continue;
            }
            $answer['faces'][$id] = $url;
            $set = AAT_Ledger_Media::srcset($media);
            if ($set !== '') {
                $answer['sets'][$id] = $set;
            }
        }
        return $answer;
    }

    /* ------------------------------------------------------------------
     * Data
     * ------------------------------------------------------------------ */

    /** The full answer, built once per key. */
    public static function data() {
        $key = self::key();
        $cached = get_transient('aat_atlas_' . $key);
        if (is_string($cached) && $cached !== '') {
            $json = base64_decode($cached, true);
            $json = $json === false ? false : @gzuncompress($json);
            $data = $json === false ? null : json_decode((string) $json, true);
            if (is_array($data) && ($data['key'] ?? '') === $key) {
                return $data;
            }
        }
        $data = self::build($key);
        if (is_wp_error($data)) {
            return $data;
        }
        // Compressed, the answer stays far below the 1 MB limit of an object cache.
        set_transient('aat_atlas_' . $key, base64_encode((string) gzcompress((string) wp_json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), 6)), self::CACHE_TTL);
        set_transient('aat_atlas_grid_' . $key, self::grid_of($data), self::CACHE_TTL);
        return $data;
    }

    /**
     * The part that draws the Wall: ceremonies, races and one cell per row. It is
     * small enough to print in the page, so the Wall paints before the names load.
     */
    public static function grid() {
        $grid = get_transient('aat_atlas_grid_' . self::key());
        if (is_array($grid) && !empty($grid['race'])) {
            return $grid;
        }
        $data = self::data();
        return is_wp_error($data) ? array() : self::grid_of($data);
    }

    private static function grid_of($data) {
        return array_intersect_key($data, array_flip(array('schema', 'key', 'ceremonies', 'groups', 'races', 'race', 'won', 'unofficial', 'leaders')));
    }

    private static function table($suffix) {
        global $wpdb;
        return $wpdb->prefix . $suffix;
    }

    private static function build($key) {
        global $wpdb;
        $unavailable = new WP_Error('aat_unavailable', 'The Oscars data is temporarily unavailable.', array('status' => 503));
        $facts = $wpdb->get_results(
            'SELECT f.source_award_id AS id, f.ceremony, f.winner, f.official, f.category_slug, f.film_entity_id, a.name, a.nominees, a.detail'
            . ' FROM ' . self::table('aat_award_facts') . ' f INNER JOIN ' . self::table('academy_awards') . ' a ON a.id = f.source_award_id'
            . ' ORDER BY f.ceremony ASC, f.source_award_id ASC',
            ARRAY_A
        ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
        $nominees = $wpdb->get_results(
            'SELECT source_award_id AS id, entity_id FROM ' . self::table('aat_award_nominees')
            . " WHERE entity_type IN ('name', 'company') ORDER BY source_award_id ASC, nominee_ordinal ASC, id ASC",
            ARRAY_A
        ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
        $entities = $wpdb->get_results('SELECT entity_id, label FROM ' . self::table('aat_entities'), ARRAY_A); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
        $ceremonies = $wpdb->get_results('SELECT ceremony, year_label, sort_year FROM ' . self::table('aat_ceremonies') . ' ORDER BY ceremony ASC', ARRAY_A); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
        $categories = $wpdb->get_results('SELECT category_slug, canonical_category, award_class FROM ' . self::table('aat_categories') . ' ORDER BY category_slug ASC', ARRAY_A); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
        if (empty($facts) || !is_array($nominees) || empty($entities) || empty($ceremonies) || empty($categories)) {
            return $unavailable;
        }

        $labels = array();
        foreach ($entities as $entity) {
            $id = (string) $entity['entity_id'];
            $labels[$id] = strpos($id, 'nm') === 0 ? self::person($entity['label']) : self::text($entity['label']);
        }
        $credited = array();
        foreach ($nominees as $nominee) {
            $credited[(int) $nominee['id']][] = (string) $nominee['entity_id'];
        }
        unset($entities, $nominees);

        list($groups, $races, $race_index) = self::races($categories);
        if (count($races) > 126 - self::RACE_BASE) {
            return $unavailable; // The one-character race code would leave printable ASCII.
        }

        $rows = array();
        $ceremony_races = array();
        foreach ($facts as $fact) {
            $slug = (string) $fact['category_slug'];
            if (!isset($race_index[$slug])) {
                continue;
            }
            $rows[] = array((int) $fact['ceremony'], $race_index[$slug], (int) (bool) $fact['winner'], (int) $fact['id'], $fact);
            $ceremony_races[$race_index[$slug]][(int) $fact['ceremony']] = true;
        }
        unset($facts);
        usort($rows, function ($a, $b) {
            return ($a[0] <=> $b[0]) ?: (($a[1] <=> $b[1]) ?: (($b[2] <=> $a[2]) ?: ($a[3] <=> $b[3])));
        });

        $race_line = '';
        $won_line = '';
        $unofficial = array();
        $credits = array();
        $details = array();
        $plain = array();
        $films = array();
        $names = array();
        $per_ceremony = array();
        $tallies = array();
        foreach ($rows as $index => $row) {
            list($ceremony, $race, $won, $id, $fact) = $row;
            $race_line .= chr(self::RACE_BASE + $race);
            $won_line .= $won ? '1' : '0';
            $official = (int) (bool) $fact['official'];
            if (!$official) {
                $unofficial[] = $index;
            }
            $per_ceremony[$ceremony] = ($per_ceremony[$ceremony] ?? 0) + 1;

            $tokens = array(self::position($films, (string) $fact['film_entity_id']));
            $competes = !in_array($groups[$races[$race][2]][0], array('honorary', 'science'), true);
            foreach (array_unique($credited[$id] ?? array()) as $entity) {
                $tokens[] = self::position($names, $entity);
                if ($competes && strpos($entity, 'nm') === 0) {
                    $tallies[$entity] = array(($tallies[$entity][0] ?? 0) + $won, ($tallies[$entity][1] ?? 0) + $official, $won ? $ceremony : ($tallies[$entity][2] ?? 0));
                }
            }
            $credits[] = implode(',', $tokens);
            if ($races[$race][3]) {
                $details[] = self::text(str_replace('|', ' / ', (string) $fact['detail']));
            }
            if (count($tokens) === 1) {
                $credit = self::text(str_replace('|', ', ', trim((string) $fact['name']) !== '' ? (string) $fact['name'] : (string) $fact['nominees']));
                if ($credit !== '') {
                    $plain[$index] = self::clip($credit);
                }
            }
        }

        $list = array();
        foreach ($ceremonies as $ceremony) {
            $number = (int) $ceremony['ceremony'];
            if (!empty($per_ceremony[$number])) {
                $list[] = array($number, (string) $ceremony['year_label'], (int) $ceremony['sort_year'], $per_ceremony[$number]);
            }
        }

        $data = array(
            'schema' => self::SCHEMA,
            'key' => $key,
            'base' => (string) Academy_Awards_Table::get_instance()->get_entity_base_url(),
            'ceremonies' => $list,
            'groups' => $groups,
            'races' => self::era_names($races, $ceremony_races, $categories, $race_index),
            'race' => $race_line,
            'won' => $won_line,
            'unofficial' => $unofficial,
            'films' => self::directory($films, $labels),
            'names' => self::directory($names, $labels),
            'credits' => implode(';', $credits),
            'details' => implode('|', $details),
            'plain' => (object) $plain,
            'leaders' => self::leaders($tallies, $labels, $names),
        );
        // A ceremony without its own row would shift every later row onto the wrong year.
        return array_sum(array_column($list, 3)) === count($rows) ? $data : $unavailable;
    }

    /**
     * The ten people with the most wins, in the order The Race ends with: of two
     * who are level, the first to get there stands higher.
     */
    private static function leaders($tallies, $labels, $names) {
        uksort($tallies, function ($a, $b) use ($tallies, $names) {
            return ($tallies[$b][0] <=> $tallies[$a][0]) ?: (($tallies[$a][2] <=> $tallies[$b][2]) ?: ($names[$a] <=> $names[$b]));
        });
        $list = array();
        foreach (array_slice($tallies, 0, 10, true) as $id => $tally) {
            $list[] = array((string) $id, (string) ($labels[$id] ?? ''), $tally[0], $tally[1]);
        }
        return $list;
    }

    /**
     * Where one race stands in that order: its group, and a number that sorts it. A
     * race that GROUPS does not name goes to the end of the group of its award class.
     *
     * @return array array(group key, int)
     */
    public static function place($slug, $award_class) {
        $number = 0;
        foreach (self::GROUPS as $group => $definition) {
            $at = array_search((string) $slug, $definition[1], true);
            if ($at !== false) {
                return array($group, $number + $at);
            }
            $number += 100;
        }
        $group = self::CLASS_GROUPS[(string) $award_class] ?? 'honorary';
        return array($group, 100 * (int) array_search($group, array_keys(self::GROUPS), true) + 99);
    }

    /** Groups and races in the order the Wall stacks them. */
    private static function races($categories) {
        $by_slug = array();
        foreach ($categories as $category) {
            $by_slug[(string) $category['category_slug']] = $category;
        }
        $ordered = array();
        foreach (self::GROUPS as $group => $definition) {
            foreach ($definition[1] as $slug) {
                if (isset($by_slug[$slug])) {
                    $ordered[$group][] = $slug;
                }
            }
        }
        $placed = $ordered ? array_flip(array_merge(...array_values($ordered))) : array();
        foreach ($by_slug as $slug => $category) {
            if (!isset($placed[$slug])) {
                $ordered[self::CLASS_GROUPS[(string) $category['award_class']] ?? 'honorary'][] = $slug;
            }
        }

        $groups = array();
        $races = array();
        $index = array();
        foreach (self::GROUPS as $group => $definition) {
            if (empty($ordered[$group])) {
                continue;
            }
            foreach ($ordered[$group] as $slug) {
                $index[$slug] = count($races);
                $has_detail = $by_slug[$slug]['award_class'] === 'Acting' || $slug === 'music-original-song';
                $races[] = array($slug, AAT_Read_API::category_name((string) $by_slug[$slug]['canonical_category']), count($groups), $has_detail ? 1 : 0);
            }
            $groups[] = array($group, $definition[0]);
        }
        return array($groups, $races, $index);
    }

    /**
     * Two races changed their name in place (Art Direction to Production Design,
     * Sound Mixing to Sound). Each race lists the ceremony from which another
     * name applied, oldest first, when its first name differs from today's.
     */
    private static function era_names($races, $ceremony_races, $categories, $race_index) {
        foreach ($categories as $category) {
            $race = $race_index[(string) $category['category_slug']] ?? null;
            if ($race === null) {
                continue;
            }
            $numbers = array_keys($ceremony_races[$race] ?? array());
            sort($numbers, SORT_NUMERIC);
            $eras = array();
            $last = '';
            foreach ($numbers as $number) {
                $name = AAT_Read_API::category_name((string) $category['canonical_category'], $number);
                if ($name !== $last) {
                    $eras[] = array($number, $name);
                    $last = $name;
                }
            }
            $same = count($eras) === 1 && $eras[0][1] === $races[$race][1];
            $races[$race][] = $same ? array() : $eras;
        }
        return $races;
    }

    /** The list position of $id as base 36, "*" when it takes the next free place. */
    private static function position(&$list, $id) {
        if ($id === '') {
            return '';
        }
        if (isset($list[$id])) {
            return base_convert((string) $list[$id], 10, 36);
        }
        $list[$id] = count($list);
        return '*';
    }

    private static function directory($list, $labels) {
        $ids = array();
        $names = array();
        foreach (array_keys($list) as $id) {
            $id = (string) $id;
            $ids[] = self::pack_id($id);
            $names[] = isset($labels[$id]) && $labels[$id] !== '' ? $labels[$id] : strtoupper($id);
        }
        return array('ids' => implode('|', $ids), 'names' => implode('|', $names));
    }

    private static function pack_id($id) {
        if (preg_match('/^(tt|nm|co)(\d+)$/', $id, $match) && strlen($match[2]) <= 10 && $match[1] . str_pad((string) (int) $match[2], 7, '0', STR_PAD_LEFT) === $id) {
            return ($match[1] === 'co' ? 'c.' : '') . base_convert((string) (int) $match[2], 10, 36);
        }
        return '=' . str_replace('|', '', $id);
    }

    /** One line of plain text without the separator. */
    private static function text($value) {
        $value = html_entity_decode((string) $value, ENT_QUOTES | ENT_HTML5, 'UTF-8');
        return trim((string) preg_replace('/\s+/u', ' ', str_replace('|', ' ', $value)));
    }

    /** These words stay in capitals: numbers, short names of companies, and artists who write their name this way. */
    private const CAPITALS = 'II|III|IV|XVII|XIX|AO|RCA|RKO|ARKO|EECO|ADSG|NIKFI|DIXSON|EJAE';

    /**
     * The scientific awards print people and companies in capitals. Here they read like everyone else.
     * "CARLOS DeMATTOS" and "the NATIONAL CARBON COMPANY" are in capitals too, "JJ Abrams" is not.
     */
    public static function person($value) {
        $name = self::text($value);
        $word = '(?<![\p{L}\d])(?!(?:' . self::CAPITALS . ')(?!\p{L}))'; // Where a word starts that does not stay.
        $small = preg_match('/\p{Ll}/u', $name);
        if (!preg_match('/' . $word . '(?:\p{Lu}{' . ($small ? 4 : 3) . '}|\p{Lu}?\p{Ll}{1,2}\p{Lu}{3})/u', $name)) {
            return $name;
        }
        $name = (string) preg_replace_callback('/' . $word . '(\p{Lu}?\p{Ll}{1,2}(?=\p{Lu}{3})|)(\p{Lu})(\p{Lu}+)(?!\p{L})/u', function ($m) { return $m[1] . $m[2] . mb_strtolower($m[3], 'UTF-8'); }, $name);
        $name = (string) preg_replace_callback('/\bMc(\p{Ll})/u', function ($m) { return 'Mc' . mb_strtoupper($m[1], 'UTF-8'); }, $name);
        return (string) preg_replace_callback('/(?<=\d)(?:ST|ND|RD|TH)\b|(?<= )(?:And|Of|For|The)(?= )/u', function ($m) { return strtolower($m[0]); }, $name);
    }

    private static function clip($value) {
        if (mb_strlen($value) <= self::PLAIN_MAX) {
            return $value;
        }
        return rtrim(mb_substr($value, 0, self::PLAIN_MAX - 1), ' ,;.') . '…';
    }
}
