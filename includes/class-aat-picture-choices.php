<?php
/**
 * What pictures TMDB has of a film or a person, so that an editor can look at them and choose. Only
 * the site has a key for TMDB. No page changes.
 *
 * data/picture-choices.txt has one line for each question: the films and people of the Journal
 * (2.15.1), 297 films whose own page needs a better still (2.15.4), the films that Lunara reviewed
 * and 710 films of the Oscars (2.16.0), and every other film of the Oscars (2.16.1: a scene on this
 * site has to be a frame of the film, and TMDB keeps the frames behind posters and photos from the
 * set, so an editor needs the whole list), and 97 films whose article, page or poster still waits for
 * a better picture (2.21.4). A new line goes to the end of the file, because the place of a line says
 * where its answer is stored.
 *
 * A scheduled event works for 25 seconds in each minute until all answers are there. They stand at
 * /wp-json/lunara-ledger/v1/pictures?part=0 and so on, with what came of the import of 2.15.0. This
 * file goes together with class-aat-picture-import.php.
 */

if (!defined('ABSPATH')) {
    exit;
}

final class AAT_Picture_Choices {

    const HOOK = 'aat_picture_choices';
    const ANSWERS = 'aat_picture_choices';   // aat_picture_choices_0 and so on: the answers for each ROW lines. The cache of a host takes no row above 1 MB.
    const ROW = 100;
    const FULL = 'aat_picture_choices_full'; // How many of these rows are complete, from the first one.
    const RUNS = 'aat_picture_choices_runs'; // How many runs there were. The last one sets it to MOST_RUNS.
    const MOST_RUNS = 350;                   // A release with a new list raises it. Then the work ends, also when TMDB never answers.
    const SECONDS = 25;                      // Of work in each run.
    const TOGETHER = 10;                     // Questions at the same time.
    const STILLS = 120;                      // Of one film. The first 2 lists ended after 24 and the third after 60.
    const POSTERS = 40;                      // Of one film. The lists before 2.21.4 ended after 3.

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
        update_option(self::RUNS, (int) get_option(self::RUNS, 0) + 1);
        $stop = microtime(true) + self::SECONDS;
        $rows = self::rows();
        $full = max(0, (int) get_option(self::FULL, 0) - 1); // The last complete row too: a new list puts its first lines there.
        while ($full < count($rows) && self::fill($full, $rows[$full], $stop)) {
            update_option(self::FULL, ++$full);
        }
        if ($full >= count($rows)) {
            update_option(self::RUNS, self::MOST_RUNS);
        }
        self::plan();
    }

    /** Asks for what one row still needs. @return bool Whether the row is complete now. */
    private static function fill($row, $lines, $stop) {
        $answers = self::answers($row);
        $open = array_filter($lines, function ($line) use ($answers) {
            return self::is_open($answers[$line] ?? null);
        });
        while ($open && microtime(true) < $stop) {
            $came = self::look(array_slice($open, 0, self::TOGETHER), $answers);
            $answers = $came + $answers;
            if (count($came) < min(count($open), self::TOGETHER)) {
                break; // TMDB left a question open. The next run asks again.
            }
            $open = array_slice($open, self::TOGETHER);
        }
        update_option(self::ANSWERS . '_' . $row, $answers, false);
        return !$open;
    }

    /** A line without an answer, or with one from the time when the stills ended after 24 or after 60. */
    private static function is_open($answer) {
        return !is_array($answer) || (empty($answer['most']) && in_array(count($answer['wide'] ?? array()), array(24, 60), true));
    }

    public static function register_route() {
        register_rest_route(AAT_Read_API::NS, '/pictures', array(
            'methods' => WP_REST_Server::READABLE,
            'callback' => array(__CLASS__, 'route'),
            'permission_callback' => '__return_true',
            'args' => array('part' => array('type' => 'integer', 'minimum' => 0, 'default' => 0)),
        ));
    }

    /** Each part is one row of answers, and "full" says how many parts are complete. */
    public static function route($request) {
        return rest_ensure_response(array(
            'parts' => count(self::rows()),
            'full' => (int) get_option(self::FULL, 0),
            'pictures' => self::answers((int) $request['part']),
            'import' => AAT_Picture_Import::report(),
            'before_the_night' => AAT_Picture_Import::before_the_night(),
        ));
    }

    private static function answers($row) {
        return (array) get_option(self::ANSWERS . '_' . $row, array());
    }

    /** One film, series or person in each line: "movie/1401459 Fjord (2026)", "movie/tt0060086 Alfie (1966)" with the IMDb ID, or "movie/? Heat (1995)". */
    private static function rows() {
        return array_chunk((array) file(AAT_PLUGIN_DIR . 'data/picture-choices.txt', FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES), self::ROW);
    }

    /** @return array Line => the name and the date, so that the editor sees who it is, and the pictures. A line that TMDB left open is not in it. */
    private static function look($lines, $known) {
        $films = $searches = $came = array();
        foreach ($lines as $line) {
            preg_match('~^(movie|tv|person)/((?:tt)?\d+|\?) (.+?)(?: \((\d{4})\))?$~', $line, $of);
            list(, $kind, $number, $name) = $of;
            if ($number === '?') {
                $number = $known[$line]['number'] ?? 0;
            }
            $films[$line] = array('kind' => $kind, 'number' => $number, 'name' => $name);
            if (!$number) {
                $searches[$line] = array('search/' . $kind, array(
                    'query' => rawurlencode($name),
                    ($kind === 'tv' ? 'first_air_date_year' : 'primary_release_year') => $of[4],
                    'language' => 'en-US',
                ));
            }
        }
        foreach (self::ask($searches) as $line => $found) {
            $films[$line]['number'] = self::choose((array) ($found['results'] ?? array()), $films[$line]['name']);
            if (!$films[$line]['number']) {
                $came[$line] = array(); // TMDB does not know it.
            }
        }
        $films = array_filter($films, function ($film) {
            return $film['number'];
        });
        $answers = self::ask(array_map(function ($film) {
            return array($film['kind'] . '/' . $film['number'], array(
                'append_to_response' => $film['kind'] === 'person' ? 'images,tagged_images' : 'images',
                'include_image_language' => 'en,null',
                'language' => 'en-US',
            ));
        }, $films));
        foreach ($answers as $line => $answer) {
            $wide = (array) ($answer['images']['backdrops'] ?? array());
            usort($wide, function ($a, $b) { // A still without a title on it comes first.
                return (int) !empty($a['iso_639_1']) - (int) !empty($b['iso_639_1']);
            });
            $came[$line] = array(
                'number' => $films[$line]['number'],
                'name' => $answer['title'] ?? $answer['name'] ?? '',
                'date' => $answer['release_date'] ?? $answer['first_air_date'] ?? $answer['birthday'] ?? '',
                'about' => mb_substr((string) ($answer['overview'] ?? $answer['known_for_department'] ?? ''), 0, 160),
                'most' => self::STILLS,
                'wide' => self::brief($wide, self::STILLS), // TMDB puts the poster art of a large film first, and its scenes far behind.
                'tall' => self::brief($answer['images']['posters'] ?? array(), self::POSTERS),
                'face' => self::brief($answer['images']['profiles'] ?? array(), 8),
                'seen' => self::brief($answer['tagged_images']['results'] ?? array(), 20), // Stills that show the person.
            );
        }
        return $came;
    }

    /** @return int The number of the film with the same title, else of the first one, else 0. */
    private static function choose($films, $name) {
        $same = array_filter($films, function ($film) use ($name) {
            return AAT_Picture_Import::fold($film['title'] ?? $film['name'] ?? '') === AAT_Picture_Import::fold($name);
        });
        $film = reset($same) ?: reset($films);
        return (int) ($film['id'] ?? 0);
    }

    /** Asks all questions (line => path, words of the address) at the same time. @return array Line => answer. A line that got none is not in it. */
    private static function ask($questions) {
        if (!$questions) {
            return array();
        }
        $responses = \WpOrg\Requests\Requests::request_multiple(array_map(function ($question) {
            return array('url' => AAT_Picture_Import::address($question[0], $question[1]));
        }, $questions), array('timeout' => 15));
        return array_filter(array_map(function ($response) { // A line that failed has an exception here.
            return $response instanceof \WpOrg\Requests\Response ? AAT_Picture_Import::read((int) $response->status_code, $response->body) : null;
        }, $responses), 'is_array');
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
