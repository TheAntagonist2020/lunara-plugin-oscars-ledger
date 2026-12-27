<?php
/**
 * A wide still for the top of the page of a film, and of a person who worked on that film.
 *
 * The library holds one for 1,176 films from the year 2000 on (tt…-backdrop.jpg, 1,280 pixels
 * wide). TMDB has one for most of the others, and often a larger one. So one time after the
 * update to 2.15.3 a scheduled event asks TMDB for each film of the ledger, by its IMDb ID, the
 * most Oscars first. It keeps the address and the size of the still, not a file, and it works
 * for 25 seconds in each minute. The request of a visitor asks nobody.
 *
 * 2.15.5: where that still is weak, or the art of the poster that stands beside it, the page
 * shows one that was chosen by eye (data/film-stills.php). It comes before every other still.
 */

if (!defined('ABSPATH')) {
    exit;
}

final class AAT_Film_Stills {

    const HOOK = 'aat_film_stills';
    const STILLS = 'aat_film_stills';    // ID => "/path.jpg 3840 2160", or '' when TMDB has none.
    const RUNS = 'aat_film_stills_runs'; // How many there were. The last one sets it to MOST_RUNS.
    const MOST_RUNS = 120;               // Then the work ends, also when TMDB never answers.
    const SECONDS = 25;                  // Of work in each run.
    const SILENT = 3;                    // So many questions without an answer end a run.
    const LEAST = 1280;                  // Pixels. The files of the library have so many.
    const ORIGINAL = 'https://image.tmdb.org/t/p/original';

    public static function init() {
        add_action('init', array(__CLASS__, 'plan'), 20);
        add_action(self::HOOK, array(__CLASS__, 'run'));
        add_action('rest_api_init', array(__CLASS__, 'register_route'));
    }

    /**
     * @param string $id IMDb ID of a film, or of a person or a company: then the first of their films that has a still, one that won for them before the others.
     * @return array array('film' => string, 'attachment' => int, 'url' => string, 'width' => int, 'height' => int), or array() when nobody has one.
     */
    public static function of($id) {
        $id = strtolower(trim((string) $id));
        if (!preg_match('/^(tt|nm|co)\d{6,10}$/', $id)) {
            return array();
        }
        $films = strpos($id, 'tt') === 0 ? array($id) : (AAT_Ledger_Media::films_of(array($id))[$id] ?? array());
        return current(self::of_films($films, 1)) ?: array();
    }

    /**
     * The stills of many films at once. A page with 100 races asks for some hundred of them.
     *
     * @param string[] $films IMDb IDs.
     * @param int      $most  Ends after so many stills. 0 looks for all.
     * @return array ID => still, as of() gives it, for the films that have one.
     */
    public static function of_films(array $films, int $most = 0): array {
        $chosen = (array) require AAT_PLUGIN_DIR . 'data/film-stills.php';
        $asked = (array) get_option(self::STILLS, array());
        $library = self::library();
        $found = array();
        foreach (array_unique($films) as $film) {
            list($path, $width, $height) = array_pad(explode(' ', $chosen[$film] ?? $asked[$film] ?? ''), 3, 0);
            $picture = isset($chosen[$film]) ? 0 : ($library[$film] ?? 0);
            if ($picture && (int) $width <= self::LEAST) {
                $found[$film] = array('film' => $film, 'attachment' => $picture, 'url' => '', 'width' => 0, 'height' => 0);
            } elseif ($path !== '') {
                $found[$film] = array('film' => $film, 'attachment' => 0, 'url' => self::ORIGINAL . $path, 'width' => (int) $width, 'height' => (int) $height);
            }
            if ($most && count($found) >= $most) {
                break;
            }
        }
        if (count($found) > 1 && function_exists('_prime_post_caches')) {
            _prime_post_caches(array_filter(array_column($found, 'attachment')), false, true);
        }
        return $found;
    }

    /**
     * The scene of a film for one of its races: the dress for Costume Design, the ship for Visual
     * Effects. All of them were chosen by eye (data/film-scenes.php).
     *
     * @param string   $film   IMDb ID.
     * @param string   $race   Slug of the race.
     * @param string[] $people IMDb IDs of the nominees. A race with several nominees of one film has a scene for each.
     * @return array As of() gives it, or array() when nobody chose one.
     */
    public static function of_race($film, $race, $people = array()) {
        static $scenes = null;
        $scenes = $scenes ?? (array) require AAT_PLUGIN_DIR . 'data/film-scenes.php';
        foreach (isset($scenes[$film]) ? array_merge($people, array('')) : array() as $person) {
            $scene = $scenes[$film][trim($race . ' ' . $person)] ?? '';
            if ($scene !== '') {
                list($path, $width) = explode(' ', $scene);
                return array('film' => $film, 'attachment' => 0, 'url' => self::ORIGINAL . $path, 'width' => (int) $width, 'height' => (int) round($width * 9 / 16));
            }
        }
        return array();
    }

    /** That scene, else the still of the film. */
    public static function for_race($film, $race, $people = array()) {
        return self::of_race($film, $race, $people) ?: self::of($film);
    }

    /** The stills of the library: ID => picture. */
    private static function library() {
        $library = wp_cache_get('stills', AAT_Ledger_Media::CACHE_GROUP);
        if (is_array($library)) {
            return $library;
        }
        global $wpdb;
        $library = array();
        foreach ((array) $wpdb->get_results("SELECT post_id, meta_value AS file FROM {$wpdb->postmeta} WHERE meta_key = '_wp_attached_file' AND meta_value LIKE '%-backdrop%' ORDER BY post_id ASC", ARRAY_A) as $row) {
            if (preg_match('~(?:^|/)(tt\d{7,9})-backdrop~', $row['file'], $film)) {
                $library[$film[1]] = (int) $row['post_id']; // The newest one.
            }
        }
        wp_cache_set('stills', $library, AAT_Ledger_Media::CACHE_GROUP, AAT_Ledger_Media::CACHE_TTL);
        return $library;
    }

    /* ------------------------------------------------------------------
     * The questions
     * ------------------------------------------------------------------ */

    /** Any request plans the next run while work is left. */
    public static function plan() {
        if ((int) get_option(self::RUNS, 0) < self::MOST_RUNS && !wp_next_scheduled(self::HOOK)) {
            wp_schedule_single_event(time() + MINUTE_IN_SECONDS, self::HOOK);
        }
    }

    public static function run() {
        $runs = (int) get_option(self::RUNS, 0) + 1;
        update_option(self::RUNS, $runs);
        $stills = (array) get_option(self::STILLS, array());
        $left = self::left($stills);
        $stop = microtime(true) + self::SECONDS;
        $silent = 0;
        while ($left && $silent < self::SILENT && microtime(true) < $stop) {
            $film = array_shift($left);
            $still = self::ask_for($film);
            if (is_wp_error($still)) {
                $left[] = $film; // Again after the others.
                $silent++;
                continue;
            }
            $stills[$film] = $still;
            $silent = 0;
        }
        update_option(self::STILLS, $stills, false);
        if (!$left) {
            update_option(self::RUNS, self::MOST_RUNS);
        }
        self::plan();
    }

    /** The films of the ledger that nobody has asked for, the most Oscars first. */
    private static function left($stills) {
        global $wpdb;
        $films = (array) $wpdb->get_col("SELECT e.entity_id FROM {$wpdb->prefix}aat_entities e LEFT JOIN {$wpdb->prefix}aat_entity_stats s ON s.entity_id = e.entity_id
            WHERE e.entity_type = 'title' ORDER BY COALESCE(s.wins, 0) DESC, COALESCE(s.nominations, 0) DESC, COALESCE(s.last_ceremony, 0) DESC, e.entity_id ASC");
        return array_values(array_diff(preg_grep('/^tt\d{7,9}$/', array_map('strtolower', $films)), array_keys($stills)));
    }

    /**
     * The main still of the film, when it is large and has no words on it, else the first one that
     * is. A film that has only a still with its title on it shows that one.
     *
     * @return string|WP_Error The path at TMDB, the width and the height. '' without a still.
     */
    private static function ask_for($id) {
        $pictures = array('append_to_response' => 'images', 'include_image_language' => 'null');
        $film = AAT_Picture_Import::ask('movie/' . $id, $pictures);
        if (!is_wp_error($film) && !isset($film['images'])) { // For TMDB it is not a film but a series.
            $film = AAT_Picture_Import::ask('find/' . $id, array('external_source' => 'imdb_id'));
            foreach (is_wp_error($film) ? array() : array('movie', 'tv') as $kind) {
                $number = (int) ($film[$kind . '_results'][0]['id'] ?? 0);
                if ($number) {
                    $film = AAT_Picture_Import::ask($kind . '/' . $number, $pictures);
                    break;
                }
            }
        }
        if (is_wp_error($film)) {
            return $film;
        }
        $main = (string) ($film['backdrop_path'] ?? '');
        $wide = array_column(array_filter($film['images']['backdrops'] ?? array(), function ($still) {
            return $still['width'] >= self::LEAST;
        }), null, 'file_path');
        $still = $wide[$main] ?? reset($wide);
        return $still ? implode(' ', array($still['file_path'], (int) $still['width'], (int) $still['height'])) : ($main === '' ? '' : $main . ' ' . self::LEAST . ' 720');
    }

    /** What came until now stands at /wp-json/lunara-ledger/v1/stills, for the editor who looks at the new stills. */
    public static function register_route() {
        register_rest_route(AAT_Read_API::NS, '/stills', array(
            'methods' => WP_REST_Server::READABLE,
            'callback' => array(__CLASS__, 'route'),
            'permission_callback' => '__return_true',
        ));
    }

    public static function route() {
        $stills = (array) get_option(self::STILLS, array());
        return rest_ensure_response(array('left' => count(self::left($stills)), 'stills' => array_filter($stills)));
    }
}
