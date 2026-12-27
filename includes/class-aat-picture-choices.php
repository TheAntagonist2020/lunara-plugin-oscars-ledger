<?php
/**
 * What pictures TMDB has of the films and people that the Journal writes about (2.15.1), of 297
 * films whose own page needs a better still (2.15.4), and of the films that Lunara reviewed and
 * 710 films of the Oscars (2.16.0: about half of the reviews open with the art of a poster, and the
 * pages of the categories and of the films need more scenes), and of 1,047 films that fill a screen
 * with the art of a poster or with a studio portrait, on their own page or at the end of a review
 * (2.22.0), so that an editor can look at them and choose. Only the site has a key for TMDB. No page
 * changes.
 *
 * A scheduled event works for 25 seconds in each minute and asks for each line of
 * data/picture-choices.txt one time. The answers stand at /wp-json/lunara-ledger/v1/pictures,
 * together with what came of the import of 2.15.0. This file goes together with
 * class-aat-picture-import.php.
 */

if (!defined('ABSPATH')) {
    exit;
}

final class AAT_Picture_Choices {

    const HOOK = 'aat_picture_choices';
    const ANSWERS = 'aat_picture_choices';   // One row until 2.15.5.
    const ROW = 100;                         // Lines of the list in each row since then (aat_picture_choices_0 …): the cache of a host takes no row above 1 MB.
    const RUNS = 'aat_picture_choices_runs'; // How many there were. The last one sets it to MOST_RUNS.
    const MOST_RUNS = 300;                   // 60 for each list, and each release with a new list raises it. Then the work ends, also when TMDB never answers.
    const SECONDS = 25;                      // Of work in each run.

    public static function init() {
        add_action('init', array(__CLASS__, 'plan'), 20);
        add_action(self::HOOK, array(__CLASS__, 'run'));
        add_action('rest_api_init', array(__CLASS__, 'register_route'));
    }

    /** Any request plans the next run while work is left. */
    public static function plan() {
        if ((int) get_option(self::RUNS, 0) < self::MOST_RUNS && !wp_next_scheduled(self::HOOK)) {
            wp_schedule_single_event(time() + MINUTE_IN_SECONDS, self::HOOK);
        }
    }

    public static function run() {
        $runs = (int) get_option(self::RUNS, 0) + 1;
        update_option(self::RUNS, $runs);
        $answers = self::answers();
        $left = array_values(array_diff(self::wanted(), array_keys($answers)));
        $stop = microtime(true) + self::SECONDS;
        while ($left && microtime(true) < $stop) {
            $answer = self::look($left[0]);
            if (is_wp_error($answer)) {
                break; // The next run asks again.
            }
            $answers[array_shift($left)] = $answer;
        }
        foreach (array_chunk(self::wanted(), self::ROW) as $row => $lines) {
            update_option(self::ANSWERS . '_' . $row, array_intersect_key($answers, array_flip($lines)), false);
        }
        if (!$left) {
            update_option(self::RUNS, self::MOST_RUNS);
        }
        self::plan();
    }

    public static function register_route() {
        register_rest_route(AAT_Read_API::NS, '/pictures', array(
            'methods' => WP_REST_Server::READABLE,
            'callback' => array(__CLASS__, 'route'),
            'permission_callback' => '__return_true',
        ));
    }

    public static function route() {
        $answers = self::answers();
        return rest_ensure_response(array(
            'left' => count(array_diff(self::wanted(), array_keys($answers))),
            'pictures' => $answers,
            'import' => AAT_Picture_Import::report(),
        ));
    }

    private static function answers() {
        $answers = (array) get_option(self::ANSWERS, array());
        foreach (array_keys(array_chunk(self::wanted(), self::ROW)) as $row) {
            $answers = (array) get_option(self::ANSWERS . '_' . $row, array()) + $answers;
        }
        return $answers;
    }

    /** One film, series or person in each line: "movie/1401459 Fjord (2026)", "movie/tt0060086 Alfie (1966)" with the IMDb ID, or "movie/? Heat (1995)". */
    private static function wanted() {
        return (array) file(AAT_PLUGIN_DIR . 'data/picture-choices.txt', FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    }

    /** @return array|WP_Error The name and the date, so that the editor sees who it is, and the pictures. */
    private static function look($line) {
        preg_match('~^(movie|tv|person)/((?:tt)?\d+|\?) (.+?)(?: \((\d{4})\))?$~', $line, $of);
        list(, $kind, $number, $name) = $of;
        if ($number === '?') {
            $found = AAT_Picture_Import::ask('search/' . $kind, array(
                'query' => rawurlencode($name),
                ($kind === 'tv' ? 'first_air_date_year' : 'primary_release_year') => $of[4],
                'language' => 'en-US',
            ));
            if (is_wp_error($found)) {
                return $found;
            }
            $films = (array) ($found['results'] ?? array());
            $same = array_filter($films, function ($film) use ($name) {
                return AAT_Picture_Import::fold($film['title'] ?? $film['name'] ?? '') === AAT_Picture_Import::fold($name);
            });
            $film = reset($same) ?: reset($films);
            if (!$film) {
                return array();
            }
            $number = (int) $film['id'];
        }
        $answer = AAT_Picture_Import::ask($kind . '/' . $number, array(
            'append_to_response' => $kind === 'person' ? 'images,tagged_images' : 'images',
            'include_image_language' => 'en,null',
            'language' => 'en-US',
        ));
        if (is_wp_error($answer)) {
            return $answer;
        }
        $wide = (array) ($answer['images']['backdrops'] ?? array());
        usort($wide, function ($a, $b) { // A still without a title on it comes first.
            return (int) !empty($a['iso_639_1']) - (int) !empty($b['iso_639_1']);
        });
        return array(
            'number' => $number,
            'name' => $answer['title'] ?? $answer['name'] ?? '',
            'date' => $answer['release_date'] ?? $answer['first_air_date'] ?? $answer['birthday'] ?? '',
            'about' => mb_substr((string) ($answer['overview'] ?? $answer['known_for_department'] ?? ''), 0, 160),
            'wide' => self::brief($wide, 60), // TMDB puts the poster art of a large film first, and its scenes far behind.
            'tall' => self::brief($answer['images']['posters'] ?? array(), 3),
            'face' => self::brief($answer['images']['profiles'] ?? array(), 8),
            'seen' => self::brief($answer['tagged_images']['results'] ?? array(), 20), // Stills that show the person.
        );
    }

    /** Each picture as "path width height votes language film". */
    private static function brief($pictures, $most) {
        return array_map(function ($picture) {
            return trim(implode(' ', array(
                $picture['file_path'] ?? '',
                (int) ($picture['width'] ?? 0),
                (int) ($picture['height'] ?? 0),
                (int) ($picture['vote_count'] ?? 0),
                ($picture['iso_639_1'] ?? '') ?: '-',
                $picture['media']['title'] ?? $picture['media']['name'] ?? '',
            )));
        }, array_slice((array) $pictures, 0, $most));
    }
}
