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
 * doubt or the problem. ROUND 2 came with 2.15.2 and asked again where the first one met a
 * doubt (2 people) or a problem: OMDb names a poster of 36 short films, but its poster
 * service does not have them. ROUND 3 came with 2.15.3: a larger picture in place of each
 * soft one, 137 posters and 53 portraits on December 26, 2026. A portrait that an editor
 * supplied stays. ROUND 4 comes with 2.21.4: the posters of data/posters-by-eye.php, and
 * film_pages().
 *
 * 2.26.0: the import does not end for good any more. New rows of the ledger start it again for their
 * films and people, so the nominees of a year get a picture on the day they come. TMDB often adds the
 * photo of a nominee some days later, so from the nominations to the night it asks again each day for
 * those without one. docs/NOMINATION-DAY.md has the steps of that day.
 */

if (!defined('ABSPATH')) {
    exit;
}

final class AAT_Picture_Import {

    const HOOK = 'aat_picture_import';
    const STATE = 'aat_picture_import';
    const RESULTS = 'aat_picture_import_results';
    const ROUND = 4;
    const SOFT = 500;             // A picture that is less wide looks soft on a phone.
    const SECONDS = 25;           // Of work in each run.
    const LOCK = 300;             // A run that broke holds the next one back for this long.
    const SHOW = 1800;            // The stored pages are built again at most this often while pictures arrive.
    const TRIES = 3;              // For one picture.
    const SILENT_RUNS = 30;       // Without any answer. Then the import gives up.
    const TMDB = 'https://api.themoviedb.org/3/';
    const PICTURES = 'https://image.tmdb.org/t/p/w780'; // As large as the pictures of the library.
    const SMALL = 'https://image.tmdb.org/t/p/w185'; // For a screen of the editor.
    const SIZES = array('medium' => 200, 'large' => 683, 'medium_large' => 768); // Their widths there.
    /** Their numbers at TMDB, which writes the names in another way: Wilmer Butler and Morton DaCosta. */
    const PROVEN = array('nm0124832' => 2287, 'nm0196536' => 87521);
    /** OMDb shows a box of DVDs for these 3 short films, with the face of Ronald Reagan or of Errol Flynn. */
    const BOXES = array('tt0035493', 'tt0039843', 'tt0040813');

    public static function init() {
        add_action('init', array(__CLASS__, 'plan'), 20);
        add_action(self::HOOK, array(__CLASS__, 'run'));
        add_action('aat_reporting_tables_rebuilt', array(__CLASS__, 'again'), 99, 0);
    }

    /** Any request plans the next run while work is left, also after a run that broke. */
    public static function plan() {
        if (!self::rests(self::state()) && !wp_next_scheduled(self::HOOK)) {
            wp_schedule_single_event(time() + MINUTE_IN_SECONDS, self::HOOK);
        }
    }

    /** Whether all is done, and no day of another look has come. */
    private static function rests($state) {
        return !empty($state['done']) && (empty($state['next']) || $state['next'] > time());
    }

    /** The ledger has new rows, so perhaps new films and people. Nobody who has an answer is asked for again. */
    public static function again() {
        if (!empty(self::state()['done'])) {
            update_option(self::STATE, array('round' => self::ROUND, 'quiet' => true), true);
        }
    }

    public static function run() {
        $state = self::state();
        if (self::rests($state) || ($state['until'] ?? 0) > time()) {
            return;
        }
        $results = (array) get_option(self::RESULTS, array());
        if (!empty($state['done'])) { // Another day before the night.
            $state = array('round' => self::ROUND, 'quiet' => true);
            $results = array_diff_key($results, self::without_picture());
        }
        $soft = self::soft();
        if (!$state) {
            $results = array_filter($results, function ($result) {
                return !preg_match('/^(problem|doubt)/', $result);
            });
            $results = array_diff_key($results, self::by_eye());
            update_option(self::RESULTS, $results, false);
            foreach (array_keys(AAT_Ledger_Media::NOT_THEM) as $person) { // 2.21.4: their page forgets the wrong face at once.
                delete_transient('aat_person_profile_attachment_v2_' . $person);
                AAT_Ledger_Media::forget($person);
            }
        }
        // What came stays in the state until a run ends well. It is quiet until a picture comes: then nobody draws a page again.
        $state += array('round' => self::ROUND, 'tries' => array(), 'came' => array(), 'new' => 0, 'quiet' => false);
        $left = array_values(array_diff(self::queue($soft), array_keys($results + $state['came'])));
        $stop = microtime(true) + self::SECONDS;
        $state['until'] = time() + self::LOCK;
        $silent = false;
        AAT_Page_Store::$hold = true;
        while ($left && !$silent && microtime(true) < $stop) {
            $id = array_shift($left);
            // The try counts before the work, so one bad picture cannot stop the others.
            $state['tries'][$id] = ($state['tries'][$id] ?? 0) + 1;
            update_option(self::STATE, $state, false);
            $answer = $state['tries'][$id] > self::TRIES ? 'broke' : self::bring($id, $soft[$id] ?? 0);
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
            if (is_int($answer)) {
                $state['new']++;
                $state['quiet'] = false;
            }
        }
        AAT_Page_Store::$hold = false;
        $results += $state['came'];
        update_option(self::RESULTS, $results, false);

        $state['came'] = array();
        $state['until'] = 0;
        $state['silent'] = $silent ? ($state['silent'] ?? 0) + 1 : 0;
        $done = $state['silent'] >= self::SILENT_RUNS || !array_diff(self::queue(self::soft()), array_keys($results));
        if ($state['new'] && ($done || time() - ($state['shown'] ?? 0) >= self::SHOW)) {
            $state['new'] = 0;
            $state['shown'] = time();
            AAT_Page_Store::content_changed();
        }
        if ($done && !$state['quiet']) {
            self::film_pages();
            do_action('aat_after_data_import', 'pictures', 0); // The film pages, the Wall and the Theme read the posters again.
        }
        update_option(self::STATE, $done ? array('round' => self::ROUND, 'done' => time(), 'silent' => $state['silent'], 'next' => self::without_picture() ? time() + DAY_IN_SECONDS : 0) : $state, $done);
        self::plan();
    }

    /* ------------------------------------------------------------------
     * The weeks between the nominations and the night
     * ------------------------------------------------------------------ */

    /** @return array The films and people of a ceremony whose night comes: ID => name. array() in the rest of the year. */
    private static function nominees() {
        global $wpdb;
        $ceremony = (int) $wpdb->get_var("SELECT MAX(ceremony) FROM {$wpdb->prefix}aat_award_facts");
        if ($ceremony <= (int) $wpdb->get_var("SELECT MAX(ceremony) FROM {$wpdb->prefix}aat_award_facts WHERE category_slug = 'best-picture' AND winner = 1")) {
            return array();
        }
        return array_column((array) $wpdb->get_results($wpdb->prepare(
            "SELECT LOWER(e.entity_id) AS id, e.label FROM {$wpdb->prefix}aat_entities e WHERE e.entity_type IN ('title', 'name') AND (
                e.entity_id IN (SELECT film_entity_id FROM {$wpdb->prefix}aat_award_facts WHERE ceremony = %d)
                OR e.entity_id IN (SELECT n.entity_id FROM {$wpdb->prefix}aat_award_nominees n INNER JOIN {$wpdb->prefix}aat_award_facts f ON f.source_award_id = n.source_award_id WHERE f.ceremony = %d)
            ) ORDER BY e.entity_type DESC, e.label ASC",
            $ceremony, $ceremony
        ), ARRAY_A), 'label', 'id');
    }

    /** @return array The ones of them that have no picture of their own: ID => name. */
    private static function without_picture() {
        $nominees = self::nominees();
        AAT_Ledger_Media::prime(array_keys($nominees));
        return array_filter($nominees, function ($id) { return !AAT_Ledger_Media::for_id($id); }, ARRAY_FILTER_USE_KEY);
    }

    /* ------------------------------------------------------------------
     * One picture
     * ------------------------------------------------------------------ */

    /** @return int|string|WP_Error The picture, or in words why there is none, or a problem that can pass. */
    private static function bring($id, $soft) {
        if (isset(self::by_eye()[$id])) {
            return self::chosen($id, self::by_eye()[$id]);
        }
        if (strpos($id, 'tt') === 0 && (AAT_Ledger_Media::for_id($id)['attachment'] ?? 0) !== $soft) {
            return 'has one'; // The picture of its review.
        }
        if ($soft && in_array($id, self::BOXES, true)) { // Then the film has no picture, and a still of it can come.
            Academy_Awards_Table::get_instance()->set_poster_attachment_id($id, 0, 'none');
            $soft = 0;
        }
        $found = self::ask('find/' . $id, array('external_source' => 'imdb_id', 'language' => 'en-US'));
        if (is_wp_error($found)) {
            return $found;
        }
        $bring = $soft ? 'larger' : (strpos($id, 'nm') === 0 ? 'portrait' : 'poster');
        $imported = self::$bring($id, $found, $soft);
        return is_array($imported) ? (int) $imported['attachment_id'] : $imported;
    }

    /** @return string[] The posters that somebody chose: IMDb ID => the path at TMDB, or '' for a film whose only poster is made up. */
    public static function by_eye() {
        static $rows = null;
        return $rows = $rows ?? (array) require AAT_PLUGIN_DIR . 'data/posters-by-eye.php';
    }

    /** The film page keeps the number of its poster, so it changes too. A picture that an editor chose for it stays. */
    private static function chosen($id, $path) {
        $old = (int) (AAT_Ledger_Media::for_id($id)['attachment'] ?? 0);
        $new = 0;
        if ($path !== '') {
            $imported = self::poster_from($id, array('tmdb-poster-by-eye' => self::PICTURES . $path));
            if (!is_array($imported)) {
                return $imported;
            }
            $new = (int) $imported['attachment_id'];
        } else {
            Academy_Awards_Table::get_instance()->set_poster_attachment_id($id, 0, 'none');
        }
        foreach (self::pages_of_films($id) as $page) {
            // Each import names its file by the number of the film: tt0064381-poster.jpg.
            $file = basename((string) get_post_meta((int) $page['picture'], '_wp_attached_file', true));
            if ((int) $page['picture'] === $old || strpos($file, $id . '-') === 0) {
                $new ? set_post_thumbnail($page['id'], $new) : delete_post_thumbnail($page['id']);
            }
        }
        return $new ?: 'none';
    }

    /**
     * A film page keeps the number of its poster, so a larger one of the ledger does not reach it.
     * On December 28, 2026 that was so on 112 pages: their posters are 200 to 499 pixels wide, and
     * the ones of ROUND 3 are 780.
     */
    private static function film_pages() {
        $widths = self::widths();
        foreach (self::pages_of_films() as $page) {
            $width = $widths[(int) $page['picture']] ?? self::SOFT;
            $new = $width < self::SOFT ? (int) (AAT_Ledger_Media::for_id($page['film'])['attachment'] ?? 0) : 0;
            if ($new && ($widths[$new] ?? 0) > $width) {
                set_post_thumbnail($page['id'], $new);
            }
        }
    }

    /** @return array[] Each film page with a poster of its own, or the one of this film: 'id', 'film' and 'picture'. */
    private static function pages_of_films($id = '') {
        global $wpdb;
        return (array) $wpdb->get_results("SELECT p.ID AS id, LOWER(f.meta_value) AS film, t.meta_value AS picture FROM {$wpdb->posts} p
            INNER JOIN {$wpdb->postmeta} f ON f.post_id = p.ID AND f.meta_key = '_lunara_entity_id'
            INNER JOIN {$wpdb->postmeta} t ON t.post_id = p.ID AND t.meta_key = '_thumbnail_id'
            WHERE p.post_type = 'movie'" . ($id === '' ? '' : $wpdb->prepare(' AND LOWER(f.meta_value) = %s', $id)), ARRAY_A);
    }

    /**
     * The main poster or portrait of TMDB when its original is large enough, else the next one
     * that is. The width counts that TMDB says, because it also gives a small one in 780 pixels.
     */
    private static function larger($id, $found, $soft) {
        $kind = strpos($id, 'nm') === 0 ? 'person' : (empty($found['movie_results']) ? 'tv' : 'movie');
        $of = $found[$kind . '_results'][0] ?? array();
        $pictures = $of ? self::ask($kind . '/' . (int) $of['id'] . '/images', array('include_image_language' => 'en')) : array();
        if (is_wp_error($pictures)) {
            return $pictures;
        }
        $main = $kind === 'person' ? 'profile_path' : 'poster_path';
        $least = max(self::SOFT, 1.4 * (int) (wp_get_attachment_metadata($soft)['width'] ?? 0));
        foreach (array(780, $least) as $width) {
            $wide = array_column(array_filter($pictures[$kind === 'person' ? 'profiles' : 'posters'] ?? array(), function ($picture) use ($width) {
                return $picture['width'] >= $width;
            }), null, 'file_path');
            $path = isset($wide[$of[$main] ?? '']) ? $of[$main] : key($wide);
            if ($path) {
                break;
            }
        }
        if ($kind === 'person') {
            if (!$path) {
                return 'none larger';
            }
            delete_post_meta($soft, '_aat_tmdb_profile_path'); // Else the small copy of the same photo counts as this one.
            return self::portrait($id, array('person_results' => array(array($main => $path) + $of)));
        }
        if ($path) {
            return self::poster_from($id, array('tmdb-poster-by-id' => self::PICTURES . $path));
        }
        $address = self::omdb_address($id);
        $file = $address === '' ? '' : download_url($address, 30);
        $width = 0;
        if (is_string($file) && is_file($file)) {
            $width = (int) (getimagesize($file)[0] ?? 0);
            unlink($file);
        }
        return $width >= $least ? self::poster_from($id, array('omdb-poster-address' => $address)) : 'none larger';
    }

    private static function portrait($id, $found) {
        $person = $found['person_results'][0] ?? array();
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
            $address = self::omdb_address($id);
            if ($address !== '') {
                $urls['omdb-poster-by-id'] = $plugin->get_omdb_poster_api_url($id);
                $urls['omdb-poster-address'] = $address;
            }
            $still = (string) ($film['backdrop_path'] ?? $film['still_path'] ?? '');
            if ($still !== '') {
                $urls['tmdb-still-by-id'] = self::PICTURES . $still;
            }
        }
        return self::poster_from($id, $urls);
    }

    /** The poster that OMDb names, larger than the 300 pixels of its own address. */
    private static function omdb_address($id) {
        $named = (string) (Academy_Awards_Table::get_instance()->get_omdb_data_for_imdb_id($id, true)['poster'] ?? ''); // "N/A" without a poster.
        return strpos($named, 'https://') === 0 && !in_array($id, self::BOXES, true) ? str_replace('_SX300', '_SX780', $named) : '';
    }

    /** The first of these addresses that answers. */
    private static function poster_from($id, $urls) {
        $imported = 'none';
        foreach ($urls as $source => $url) {
            $imported = self::without_small_files(function () use ($id, $url, $source) {
                return Academy_Awards_Table::get_instance()->import_poster_of($id, $url, $source);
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

    /** The pictures of the ledger that are less than SOFT pixels wide, without the portraits that an editor supplied: ID => picture. */
    private static function soft() {
        global $wpdb;
        $widths = self::widths();
        $posters = array_column((array) $wpdb->get_results("SELECT imdb_id, attachment_id FROM {$wpdb->prefix}aat_posters", ARRAY_A), 'attachment_id', 'imdb_id');
        return array_filter(array_map('intval', $posters) + AAT_Ledger_Media::portraits(), function ($picture, $id) use ($widths) {
            return ($widths[$picture] ?? self::SOFT) < self::SOFT
                && ($id[0] === 't' || preg_match('~/nm\d+-profile\.~', (string) get_post_meta($picture, '_wp_attached_file', true)));
        }, ARRAY_FILTER_USE_BOTH);
    }

    /** @return array<int,int> The width of each picture of the library, and SOFT where nobody measured it. */
    private static function widths() {
        global $wpdb;
        $widths = array();
        foreach ((array) $wpdb->get_results("SELECT post_id, SUBSTR(meta_value, 1, 40) AS start FROM {$wpdb->postmeta} WHERE meta_key = '_wp_attachment_metadata'", ARRAY_A) as $row) {
            $widths[(int) $row['post_id']] = preg_match('/^a:\d+:\{s:5:"width";i:(\d+);/', $row['start'], $found) ? (int) $found[1] : self::SOFT;
        }
        return $widths;
    }

    /** The chosen ones, the people and films without a picture of their own ID in the library, the most Oscars first, then those with a soft one. */
    private static function queue($soft) {
        global $wpdb;
        $entities = $wpdb->prefix . 'aat_entities';
        $stats = $wpdb->prefix . 'aat_entity_stats';
        $posters = $wpdb->prefix . 'aat_posters';
        $ids = (array) $wpdb->get_col("SELECT e.entity_id FROM $entities e LEFT JOIN $stats s ON s.entity_id = e.entity_id
            WHERE e.entity_type IN ('title', 'name')
            ORDER BY COALESCE(s.wins, 0) DESC, COALESCE(s.nominations, 0) DESC, COALESCE(s.last_ceremony, 0) DESC, e.entity_id ASC");
        $have = array_merge(
            (array) $wpdb->get_col("SELECT p.imdb_id FROM $posters p INNER JOIN {$wpdb->posts} a ON a.ID = p.attachment_id AND a.post_mime_type LIKE 'image/%'"),
            array_keys(AAT_Ledger_Media::portraits() + AAT_Ledger_Media::NOT_THEM) // TMDB still offers the wrong face.
        );
        $ids = array_map('strtolower', $ids);
        // A film that only stands second in a row ("Anna Christie|Romance") has a poster, but no entity.
        $chosen = array_intersect(array_merge($ids, $have), array_keys(self::by_eye()));
        return array_values(array_filter(array_unique(array_merge($chosen, array_diff($ids, $have), array_keys($soft))), function ($id) {
            return (bool) preg_match('/^(tt|nm)\d{7,9}$/', $id);
        }));
    }

    /** @return array|WP_Error What TMDB says. The values of $args are ready for an address. */
    public static function ask($path, $args) {
        $response = wp_remote_get(self::address($path, $args), array('timeout' => 15));
        $answer = is_wp_error($response) ? null : self::read((int) wp_remote_retrieve_response_code($response), wp_remote_retrieve_body($response));
        return $answer === null ? new WP_Error('aat_silent', 'TMDB did not answer.') : $answer;
    }

    public static function address($path, $args) {
        return add_query_arg($args + array('api_key' => Academy_Awards_Table::get_instance()->get_tmdb_api_key()), self::TMDB . $path);
    }

    /** @return array|null A page of errors and a request too many are no answer. An unknown number is one. */
    public static function read($code, $body) {
        $answer = json_decode((string) $body, true);
        return is_array($answer) && in_array($code, array(200, 404), true) ? $answer : null;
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

    /**
     * What an editor still has to do before a night: the nominees without a picture, and the films without a frame that
     * somebody chose by eye (data/film-stills.php). Until then a film shows its poster, never a scene that nobody saw.
     */
    public static function before_the_night() {
        $films = array_filter(self::nominees(), function ($id) { return $id[0] === 't'; }, ARRAY_FILTER_USE_KEY);
        return array(
            'picture' => self::without_picture(),
            'frame' => array_filter($films, function ($id) { return !AAT_Film_Stills::chosen($id, true) && !AAT_Film_Stills::none($id); }, ARRAY_FILTER_USE_KEY),
        );
    }

    /** Nothing until the first run of this round. */
    private static function state() {
        $state = get_option(self::STATE, array());
        return is_array($state) && ($state['round'] ?? 1) === self::ROUND ? $state : array();
    }
}
