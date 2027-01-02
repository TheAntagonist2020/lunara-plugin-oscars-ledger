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
     * 2.21.4: the film that somebody chose by eye for a person or a company comes first. Then, of the films that won
     * for them, one with a real frame comes before one with a photo of the set. Then the others, in the same way.
     *
     * @param string $id IMDb ID of a film, or of a person or a company: then the first of their films that has a still, in this order.
     * @return array array('film' => string, 'attachment' => int, 'url' => string, 'width' => int, 'height' => int), or array() when nobody has one.
     */
    public static function of($id) {
        $id = strtolower(trim((string) $id));
        if (!preg_match('/^(tt|nm|co)\d{6,10}$/', $id)) {
            return array();
        }
        $won = array();
        $films = strpos($id, 'tt') === 0 ? array($id) : (AAT_Ledger_Media::films_of(array($id), $won)[$id] ?? array());
        $frames = array_filter($films, array(__CLASS__, 'chosen'));
        $films = array_unique(array_merge(array_intersect(array(self::by_eye($id)), $frames), array_intersect($won, $frames), $won, $frames, $films));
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
        $stills = (array) get_option(self::STILLS, array());
        $library = self::library();
        $found = array();
        foreach (array_unique($films) as $film) {
            if (self::none($film)) {
                continue; // Somebody looked: TMDB has no good still of it.
            }
            $chosen = self::row($film);
            $still = $chosen !== '' ? $chosen : ($stills[$film] ?? '');
            $picture = $chosen !== '' ? 0 : ($library[$film] ?? 0);
            if ($picture && (int) (explode(' ', $still)[1] ?? 0) <= self::LEAST) {
                $found[$film] = array('film' => $film, 'attachment' => $picture, 'url' => '', 'width' => 0, 'height' => 0);
            } elseif ($still !== '') {
                $found[$film] = self::at_tmdb($film, $still);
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
     * 2.21.0: the frame that somebody chose by eye for a film (data/film-stills.php). The review of the
     * film opens with it, too: Core asks here before it takes a picture that a program brought.
     *
     * A row with the word "photo" at its end is no frame of the film. TMDB has only photos of the set
     * for it. The page of the film shows that photo, but a place that promises a scene does not get it.
     *
     * @param bool $photo 2.21.2: true for the page of the film itself. There such a photo counts, too.
     * @return array As of(), or array() when nobody chose one.
     */
    public static function chosen($film, $photo = false) {
        $still = self::row($film);
        return $still === '' || (!$photo && substr($still, -6) === ' photo') ? array() : self::at_tmdb($film, $still);
    }

    /**
     * 2.21.1: true for a film with an empty row. Somebody looked at all that TMDB has of it: only the art
     * of its poster, a picture with a mark on it, a damaged one. So the still that a program brought does
     * not count, and the page of the film shows its whole poster.
     */
    public static function none($film): bool {
        return (self::rows()[$film] ?? null) === '';
    }

    /** @return string What data/film-stills.php says about a film, or ''. */
    private static function row($film) {
        return self::rows()[$film] ?? '';
    }

    private static function rows(): array {
        static $rows = null;
        return $rows = $rows ?? (array) require AAT_PLUGIN_DIR . 'data/film-stills.php';
    }

    /** @return string The film that data/people-films.php names for a person or a company, or ''. */
    private static function by_eye($id) {
        static $films = null;
        $films = $films ?? (array) require AAT_PLUGIN_DIR . 'data/people-films.php';
        return $films[$id] ?? '';
    }

    /** @param string $still The path at TMDB, the width and the height. */
    private static function at_tmdb($film, $still) {
        list($path, $width, $height) = explode(' ', $still);
        return array('film' => $film, 'attachment' => 0, 'url' => self::ORIGINAL . $path, 'width' => (int) $width, 'height' => (int) $height);
    }

    /**
     * The scene of a film for one of its races: the dress for Costume Design, the ship for Visual
     * Effects. All of them were chosen by eye (data/film-scenes.php).
     *
     * @param string   $film     IMDb ID.
     * @param string   $race     Slug of the race.
     * @param string[] $people   IMDb IDs of the nominees, and song(). A race with several nominees of one film has a scene for each.
     * @param bool     $own_page For the page of the film itself: "directing own-page" comes before "directing".
     * @return array As of() gives it, or array() when nobody chose one. Never a photo from the set, or the art of a poster.
     */
    public static function of_race($film, $race, $people = array(), $own_page = false): array {
        static $scenes = null;
        $scenes = $scenes ?? (array) require AAT_PLUGIN_DIR . 'data/film-scenes.php';
        foreach (isset($scenes[$film]) ? array_merge($people, array('')) : array() as $person) {
            $chosen = $own_page ? ($scenes[$film][trim("$race own-page $person")] ?? '') : '';
            $still = self::scene($film, $chosen ?: ($scenes[$film][trim("$race $person")] ?? ''));
            if ($still && !self::is_photo($still)) {
                return $still;
            }
        }
        return array();
    }

    /** How data/film-scenes.php calls a song, because the same people can be nominated for 3 songs of one film: "be-our-guest". */
    public static function song($title): string {
        return trim((string) preg_replace('~[^a-z0-9]+~', '-', strtolower(remove_accents((string) $title))), '-');
    }

    /**
     * The scene of an award that names no film: an honorary Oscar, the Thalberg award. It is from a film of the person who
     * got it (data/award-scenes.php).
     *
     * @return array As of() gives it, or array() when nobody chose one.
     */
    public static function of_award($race, $ceremony, $person): array {
        static $scenes = null;
        $scenes = $scenes ?? (array) require AAT_PLUGIN_DIR . 'data/award-scenes.php';
        return self::scene(...array_pad(explode(' ', $scenes["$race $ceremony $person"] ?? '', 2), 2, ''));
    }

    /** @param string $scene "/path width" of a scene in 16:9, or '' for none. */
    private static function scene($film, string $scene): array {
        return $scene === '' ? array() : self::at_tmdb($film, $scene . ' ' . (int) round((int) explode(' ', $scene)[1] * 9 / 16));
    }

    /** The light and the colors of a still, for the moment before it is there. Empty for one that is newer than data/still-colors.php. */
    public static function colors(array $still): string {
        static $colors = null;
        $colors = $colors ?? (array) require AAT_PLUGIN_DIR . 'data/still-colors.php';
        return (string) ($colors[self::key($still)] ?? '');
    }

    /** Where a box that is narrower than this still holds it, in percent from the left: its faces stay in the picture. */
    public static function place(array $still): int {
        static $places = null;
        $places = $places ?? (array) require AAT_PLUGIN_DIR . 'data/scene-places.php';
        return (int) ($places[self::key($still)] ?? 50);
    }

    /**
     * Where a small card holds this still, in percent from the left. A card on a phone shows only a third of it, so its main
     * thing (data/scene-points.php) stands in the middle of the card, and not at its edge.
     */
    public static function card(array $still): int {
        return (int) max(0, min(100, round((self::point($still) - 20) / 0.6)));
    }

    /** Where the main thing of this still stands, in percent from the left. */
    public static function point(array $still): int {
        static $points = null;
        $points = $points ?? (array) require AAT_PLUGIN_DIR . 'data/scene-points.php';
        return (int) ($points[self::key($still)] ?? 50);
    }

    /**
     * No frame of the film, but a photo from the set or the art of a poster: data/film-photos.php names them, and the word
     * "photo" in data/film-stills.php does. A page that promises scenes shows none of them.
     */
    public static function is_photo(array $still): bool {
        static $photos = null;
        $photos = $photos ?? array_fill_keys((array) require AAT_PLUGIN_DIR . 'data/film-photos.php', true);
        $chosen = self::row($still['film']);
        if ($still['url'] === '' && self::is_new($still['film'])) {
            return true; // The review of a new nominee brought it, and nobody has looked at it.
        }
        return isset($photos[self::key($still)]) || (substr($chosen, -6) === ' photo' && self::ORIGINAL . strtok($chosen, ' ') === $still['url']);
    }

    /** True for a film that came into the ledger after somebody looked at the stills of all its films (December 2026). */
    private static function is_new($film): bool {
        return !isset(((array) get_option(self::STILLS, array()))[$film]);
    }

    /** The name of a still in these three lists: its film for a file of the library, else the start of its own name. */
    private static function key(array $still): string {
        return $still['url'] === '' ? $still['film'] : substr(basename($still['url']), 0, 8);
    }

    /** One color for the whole still, for a frame that is too small for more: "#3b4a52". */
    public static function color(array $still): string {
        $code = self::colors($still);
        if ($code === '') {
            return '';
        }
        list($light, $yellow, $red) = self::numbers(substr($code, 0, 3));
        return vsprintf('#%02x%02x%02x', self::pixel($light, $yellow * 2 - 1, $red * 2 - 1));
    }

    /** Each letter of a code is a number from 0 to 1. */
    private static function numbers(string $code): array {
        return array_map(function ($letter) { return strpos('ABCDEFGHIJKLMNOPQRSTUVWXYZabcdefghijklmnopqrstuvwxyz0123456789-_', $letter) / 63; }, str_split($code));
    }

    /** Red, green and blue of a light, its yellow against its blue, and its red against its green. */
    private static function pixel(float $light, float $yellow, float $red): array {
        $blue = $light - $yellow * 2 / 3;
        $most = (3 * $light - $blue + $red) / 2;
        return array_map(function ($value) { return max(0, min(255, (int) round($value * 255))); }, array($most, $most - $red, $blue));
    }

    /**
     * The same as a small picture that stands in the page itself. So the first scene of a page is there at once, out of
     * focus, while its file is on its way. tests/tools/still-colors/mix.py tells what each letter means.
     */
    public static function soft(array $still): string {
        $code = self::colors($still);
        if ($code === '' || !function_exists('gzcompress')) {
            return '';
        }
        $numbers = self::numbers($code);
        list($wide, $high, $at, $planes) = array(48, 27, 6, array());
        $wave = function ($count, $size) { return array_map(function ($pixel) use ($count, $size) { return cos(M_PI * $count * ($pixel + 0.5) / $size); }, range(0, $size - 1)); };
        foreach (array(array(10, 6), array(4, 3), array(4, 3)) as $channel => list($across, $down)) {
            $plane = array_fill(0, $high, array_fill(0, $wide, $channel ? $numbers[$channel] * 2 - 1 : $numbers[0]));
            for ($row = 0; $row < $down; $row++) {
                $line = array_fill(0, $wide, 0);
                for ($column = $row ? 0 : 1; $column * $down < $across * ($down - $row); $column++) {
                    $strength = ($numbers[$at++] * 2 - 1) * $numbers[$channel + 3] ** 2;
                    foreach ($wave($column, $wide) as $x => $value) {
                        $line[$x] += $strength * $value;
                    }
                }
                foreach ($wave($row, $high) as $y => $value) {
                    foreach ($line as $x => $strength) {
                        $plane[$y][$x] += $strength * $value;
                    }
                }
            }
            $planes[] = $plane;
        }
        $lines = '';
        for ($y = 0; $y < $high; $y++) {
            $lines .= "\1"; // Each pixel is the difference from the one at its left. That makes the picture small.
            $before = array(0, 0, 0);
            for ($x = 0; $x < $wide; $x++) {
                $pixel = self::pixel($planes[0][$y][$x], $planes[1][$y][$x], $planes[2][$y][$x]);
                foreach ($pixel as $channel => $value) {
                    $lines .= chr(($value - $before[$channel]) & 255);
                }
                $before = $pixel;
            }
        }
        $part = function ($name, $data) { return pack('N', strlen($data)) . $name . $data . pack('N', crc32($name . $data)); };
        return 'data:image/png;base64,' . base64_encode("\x89PNG\r\n\x1a\n" . $part('IHDR', pack('NNC5', $wide, $high, 8, 2, 0, 0, 0)) . $part('IDAT', gzcompress($lines, 9)) . $part('IEND', ''));
    }

    /**
     * That scene, else a frame of the film. Without one the page shows the whole poster of the film, or the face of
     * the winner.
     */
    public static function for_race($film, $race, $people = array()): array {
        return self::of_race($film, $race, $people) ?: (self::poster_instead($film, $race) ? array() : self::frame($film));
    }

    /**
     * The known frames of a film can be wrong for a race: they show other people than the actor who won. Its row in
     * data/film-scenes.php is empty then. The poster of the film has the actor on it, so it comes in place of a scene.
     */
    public static function poster_instead($film, $race): bool {
        static $scenes = null;
        $scenes = $scenes ?? (array) require AAT_PLUGIN_DIR . 'data/film-scenes.php';
        return ($scenes[$film][$race] ?? null) === '';
    }

    /**
     * The still of a film for a page that promises scenes. TMDB also calls the art of a poster a still,
     * or a photo that somebody took on the set. data/film-frames.php has a frame of the film in its
     * place, or nothing where nobody knows one. Then the poster of the film says more than the photo.
     */
    public static function frame($film): array {
        return self::frames(array($film))[$film] ?? array();
    }

    /**
     * The strongest frame of a film, for a page that shows 1 picture of it: the Explorer. The page of the film itself can have
     * that frame at one of its races, and then frame() is a second one, so that no picture stands there 2 times.
     */
    public static function boldest($film): array {
        static $scenes = null;
        $scenes = $scenes ?? (array) require AAT_PLUGIN_DIR . 'data/film-scenes.php';
        $still = self::chosen($film);
        $of_races = array_map(function ($scene) { return self::ORIGINAL . explode(' ', $scene)[0]; }, $scenes[$film] ?? array());
        return $still && in_array($still['url'], $of_races, true) && substr(self::second()[$film] ?? '', -6) !== ' first' ? $still : self::frame($film);
    }

    /** @return array ID => "/path width height" of a frame that takes the place of the still, or '' for a film without a frame. */
    private static function second(): array {
        static $frames = null;
        return $frames = $frames ?? (array) require AAT_PLUGIN_DIR . 'data/film-frames.php';
    }

    /**
     * The same for many films at once.
     *
     * @param string[] $films IMDb IDs.
     * @return array ID => still, for the films that have one.
     */
    public static function frames(array $films): array {
        $frames = self::second();
        $found = $others = array();
        foreach ($films as $film) {
            if (!isset($frames[$film])) {
                $others[] = $film;
            } elseif ($frames[$film] !== '') {
                $found[$film] = self::at_tmdb($film, $frames[$film]);
            }
        }
        $found += $others ? self::of_films($others) : array();
        return array_filter($found, function ($still) { return !self::is_photo($still); });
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
