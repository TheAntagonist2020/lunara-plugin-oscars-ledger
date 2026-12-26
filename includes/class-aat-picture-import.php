<?php
/**
 * A real picture for every person and film of the ledger that has none, one time after
 * the update to 2.15.0. On December 26, 2026 that was more than half of the 8,405 people
 * and 56 of the 5,248 films. It takes the place of the import of 2.14.1 for 14 people.
 *
 * A scheduled event works for 25 seconds in each minute, the most Oscars first. TMDB
 * answers by the IMDb ID, because more than one person can have a name. Its answer must
 * also agree with the ledger in the name, or in a film: a wrong face is worse than none.
 *
 * The option RESULTS says for each ID what came: the number of the picture, "none", the
 * doubt or the problem. ROUND 2 came with 2.15.2 and asks again where the first one met a
 * doubt (2 people) or a problem: OMDb names a poster of 36 short films, but its poster
 * service does not have them. The file can go when STATE is done on the live site.
 */

if (!defined('ABSPATH')) {
    exit;
}

final class AAT_Picture_Import {

    const HOOK = 'aat_picture_import';
    const STATE = 'aat_picture_import';
    const RESULTS = 'aat_picture_import_results';
    const ROUND = 2;
    const SECONDS = 25;           // Of work in each run.
    const LOCK = 300;             // A run that broke holds the next one back for this long.
    const SHOW = 1800;            // The stored pages are built again at most this often while pictures arrive.
    const TRIES = 3;              // For one picture.
    const SILENT_RUNS = 30;       // Without any answer. Then the import gives up.
    const TMDB = 'https://api.themoviedb.org/3/';
    const PICTURES = 'https://image.tmdb.org/t/p/w780'; // As large as the pictures of the library.
    const SIZES = array('medium' => 200, 'large' => 683, 'medium_large' => 768); // Their widths there.
    /** Their numbers at TMDB, which writes the names in another way: Wilmer Butler and Morton DaCosta. */
    const PROVEN = array('nm0124832' => 2287, 'nm0196536' => 87521);

    public static function init() {
        add_action('init', array(__CLASS__, 'plan'), 20);
        add_action(self::HOOK, array(__CLASS__, 'run'));
    }

    /** Any request plans the next run while work is left, also after a run that broke. */
    public static function plan() {
        if (empty(self::state()['done']) && !wp_next_scheduled(self::HOOK)) {
            wp_schedule_single_event(time() + MINUTE_IN_SECONDS, self::HOOK);
        }
    }

    public static function run() {
        $state = self::state();
        if (!empty($state['done']) || ($state['until'] ?? 0) > time()) {
            return;
        }
        $results = (array) get_option(self::RESULTS, array());
        if (!$state) {
            $results = array_filter($results, function ($result) {
                return !preg_match('/^(problem|doubt)/', $result);
            });
            update_option(self::RESULTS, $results, false);
        }
        // What came stays in the state until a run ends well.
        $state += array('round' => self::ROUND, 'tries' => array(), 'came' => array(), 'new' => 0);
        $left = array_values(array_diff(self::queue(), array_keys($results + $state['came'])));
        $stop = microtime(true) + self::SECONDS;
        $state['until'] = time() + self::LOCK;
        $silent = false;
        AAT_Page_Store::$hold = true;
        while ($left && !$silent && microtime(true) < $stop) {
            $id = array_shift($left);
            // The try counts before the work, so one bad picture cannot stop the others.
            $state['tries'][$id] = ($state['tries'][$id] ?? 0) + 1;
            update_option(self::STATE, $state, false);
            $answer = $state['tries'][$id] > self::TRIES ? 'broke' : self::bring($id);
            $silent = is_wp_error($answer) && $answer->get_error_code() === 'aat_silent';
            if (is_wp_error($answer)) {
                $state['tries'][$id] -= $silent ? 1 : 0; // Not the fault of this picture.
                if ($silent || $state['tries'][$id] < self::TRIES) {
                    continue; // A later run asks again.
                }
                $answer = 'problem: ' . $answer->get_error_code();
            }
            unset($state['tries'][$id]);
            $state['came'][$id] = $answer;
            $state['new'] += is_int($answer) ? 1 : 0;
        }
        AAT_Page_Store::$hold = false;
        $results += $state['came'];
        update_option(self::RESULTS, $results, false);

        $state['came'] = array();
        $state['until'] = 0;
        $state['silent'] = $silent ? ($state['silent'] ?? 0) + 1 : 0;
        $done = $state['silent'] >= self::SILENT_RUNS || !array_diff(self::queue(), array_keys($results));
        if ($state['new'] && ($done || time() - ($state['shown'] ?? 0) >= self::SHOW)) {
            $state['new'] = 0;
            $state['shown'] = time();
            AAT_Page_Store::bump('pictures');
        }
        if ($done) {
            do_action('aat_after_data_import', 'pictures', 0); // The film pages, the Wall and the Theme read the posters again.
        }
        update_option(self::STATE, $done ? array('round' => self::ROUND, 'done' => time(), 'silent' => $state['silent']) : $state, $done);
        self::plan();
    }

    /* ------------------------------------------------------------------
     * One picture
     * ------------------------------------------------------------------ */

    /** @return int|string|WP_Error The picture, or in words why there is none, or a problem that can pass. */
    private static function bring($id) {
        if (strpos($id, 'tt') === 0 && !empty(AAT_Ledger_Media::for_id($id)['attachment'])) {
            return 'has one'; // The picture of its review.
        }
        $found = self::ask('find/' . $id, array('external_source' => 'imdb_id', 'language' => 'en-US'));
        if (is_wp_error($found)) {
            return $found;
        }
        $imported = strpos($id, 'nm') === 0 ? self::portrait($id, $found['person_results'][0] ?? array()) : self::poster($id, $found);
        return is_array($imported) ? (int) $imported['attachment_id'] : $imported;
    }

    private static function portrait($id, $person) {
        if (empty($person['profile_path'])) {
            return 'none';
        }
        $plugin = Academy_Awards_Table::get_instance();
        $known = $plugin->get_person_context_for_imdb_id($id);
        if (!self::same_person($known['name'], $person['name'] ?? '') && (self::PROVEN[$id] ?? 0) !== (int) $person['id']) {
            // "Robert Rich" won for The Brave One, and he is Dalton Trumbo: then a film must be the same.
            $credits = self::ask('person/' . (int) $person['id'] . '/combined_credits', array('language' => 'en-US'));
            if (is_wp_error($credits)) {
                return $credits;
            }
            $films = array();
            foreach (array_merge($credits['cast'] ?? array(), $credits['crew'] ?? array()) as $credit) {
                array_push($films, $credit['title'] ?? '', $credit['original_title'] ?? '', $credit['name'] ?? '');
            }
            if (!array_filter(array_intersect(array_map(array(__CLASS__, 'fold'), $known['known_titles']), array_map(array(__CLASS__, 'fold'), $films)))) {
                return 'doubt: ' . ($person['name'] ?? '') . ' (' . (int) $person['id'] . ')';
            }
        }
        return self::without_small_files(function () use ($plugin, $id, $person) {
            return $plugin->import_portrait_of($id, $person);
        });
    }

    /** The poster of TMDB. Without one: the poster of OMDb, which also answers by the IMDb ID, else a still. */
    private static function poster($id, $found) {
        $plugin = Academy_Awards_Table::get_instance();
        $film = ($found['movie_results'][0] ?? array()) ?: ($found['tv_results'][0] ?? array()) ?: ($found['tv_episode_results'][0] ?? array());
        $urls = array();
        if (!empty($film['poster_path'])) {
            $urls['tmdb-poster-by-id'] = self::PICTURES . $film['poster_path'];
        } else {
            $named = (string) ($plugin->get_omdb_data_for_imdb_id($id, true)['poster'] ?? ''); // "N/A" without a poster.
            if (strpos($named, 'https://') === 0) {
                $urls['omdb-poster-by-id'] = $plugin->get_omdb_poster_api_url($id);
                $urls['omdb-poster-address'] = str_replace('_SX300', '_SX780', $named);
            }
            $still = (string) ($film['backdrop_path'] ?? $film['still_path'] ?? '');
            if ($still !== '') {
                $urls['tmdb-still-by-id'] = self::PICTURES . $still;
            }
        }
        $imported = 'none';
        foreach ($urls as $source => $url) {
            $imported = self::without_small_files(function () use ($plugin, $id, $url, $source) {
                return $plugin->import_poster_of($id, $url, $source);
            });
            if (!is_wp_error($imported)) {
                break;
            }
        }
        return $imported;
    }

    /**
     * The image CDN of the site makes every size from the original, so WordPress writes no
     * smaller files. The older pictures of the library are the same.
     */
    private static function without_small_files($import) {
        $cdn = Academy_Awards_Table::get_instance()->has_image_cdn();
        if ($cdn) {
            add_filter('intermediate_image_sizes_advanced', '__return_empty_array', 99);
        }
        $imported = $import();
        if (!$cdn) {
            return $imported;
        }
        remove_filter('intermediate_image_sizes_advanced', '__return_empty_array', 99);
        $picture = is_array($imported) ? (int) $imported['attachment_id'] : 0;
        $meta = $picture ? wp_get_attachment_metadata($picture, true) : array();
        if (!empty($meta['file']) && !empty($meta['width']) && !empty($meta['height']) && empty($meta['sizes'])) {
            foreach (self::SIZES as $size => $width) {
                if ($width < $meta['width']) {
                    $height = (int) round($width * $meta['height'] / $meta['width']);
                    $meta['sizes'][$size] = array(
                        'file' => preg_replace('/(\.\w+)$/', "-{$width}x{$height}$1", basename($meta['file'])),
                        'width' => $width,
                        'height' => $height,
                        'mime-type' => get_post_mime_type($picture),
                        'virtual' => true,
                    );
                }
            }
            wp_update_attachment_metadata($picture, $meta);
        }
        return $imported;
    }

    /* ------------------------------------------------------------------
     * The questions
     * ------------------------------------------------------------------ */

    /** The people and films without a picture of their own ID in the library, the most Oscars first. */
    private static function queue() {
        global $wpdb;
        $entities = $wpdb->prefix . 'aat_entities';
        $stats = $wpdb->prefix . 'aat_entity_stats';
        $posters = $wpdb->prefix . 'aat_posters';
        $ids = (array) $wpdb->get_col("SELECT e.entity_id FROM $entities e LEFT JOIN $stats s ON s.entity_id = e.entity_id
            WHERE e.entity_type IN ('title', 'name')
            ORDER BY COALESCE(s.wins, 0) DESC, COALESCE(s.nominations, 0) DESC, COALESCE(s.last_ceremony, 0) DESC, e.entity_id ASC");
        $have = array_merge(
            (array) $wpdb->get_col("SELECT p.imdb_id FROM $posters p INNER JOIN {$wpdb->posts} a ON a.ID = p.attachment_id AND a.post_mime_type LIKE 'image/%'"),
            array_keys(AAT_Ledger_Media::portraits())
        );
        return array_values(array_filter(array_diff(array_map('strtolower', $ids), $have), function ($id) {
            return (bool) preg_match('/^(tt|nm)\d{7,9}$/', $id);
        }));
    }

    /** @return array|WP_Error What TMDB says. The values of $args are ready for an address. */
    public static function ask($path, $args) {
        $args['api_key'] = Academy_Awards_Table::get_instance()->get_tmdb_api_key();
        $response = wp_remote_get(add_query_arg($args, self::TMDB . $path), array('timeout' => 15));
        $answer = is_wp_error($response) ? null : json_decode((string) wp_remote_retrieve_body($response), true);
        // A page of errors and a request too many are no answer. An unknown number is one.
        return is_array($answer) && in_array((int) wp_remote_retrieve_response_code($response), array(200, 404), true) ? $answer : new WP_Error('aat_silent', 'TMDB did not answer.');
    }

    /** "Bong Joon Ho" and "Bong Joon-ho", "Mrs. Patrick Campbell" and "Patrick Campbell", "Joe Letteri" and "Joseph Letteri". */
    private static function same_person($ours, $theirs) {
        $ours = array_filter(explode(' ', self::fold($ours)));
        $theirs = array_filter(explode(' ', self::fold($theirs)));
        return $ours && $theirs && (!array_diff($ours, $theirs) || !array_diff($theirs, $ours)
            || (end($ours) === end($theirs) && substr(reset($ours), 0, 1) === substr(reset($theirs), 0, 1)));
    }

    public static function fold($text) {
        $text = strtolower(remove_accents(html_entity_decode((string) $text, ENT_QUOTES | ENT_HTML5, 'UTF-8')));
        return trim((string) preg_replace('/[^a-z0-9]+/', ' ', $text));
    }

    /** What came until now: the number of pictures, and in words why the others have none. */
    public static function report() {
        $state = self::state();
        $results = (array) get_option(self::RESULTS, array()) + ($state['came'] ?? array());
        $new = array_filter($results, 'is_int');
        return array('done' => (int) ($state['done'] ?? 0), 'pictures' => count($new), 'others' => array_diff_key($results, $new));
    }

    /** Nothing until the first run of this round. */
    private static function state() {
        $state = get_option(self::STATE, array());
        return is_array($state) && ($state['round'] ?? 1) === self::ROUND ? $state : array();
    }
}
