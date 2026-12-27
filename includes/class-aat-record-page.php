<?php
/**
 * What the page of a ceremony (class-aat-ceremony-page.php) and the page of a race
 * (class-aat-category-page.php) share: one row of the ledger as words and pictures.
 *
 * Both pages stand on the records of the public API (AAT_Read_API). Here a record
 * becomes a nominee: who leads, what stands below, and which picture belongs to it.
 */

if (!defined('ABSPATH')) {
    exit;
}

abstract class AAT_Record_Page {

    /** Races about a person. Their picture is a portrait, and the name leads. */
    const FACES = array('directing', 'actor', 'actress', 'supporting-actor', 'supporting-actress');

    /** What stands in the place of the winner between the nominations and the night. */
    const OPEN = 'No winner yet';

    // The pictures of a scene.
    const TMDB = 'https://image.tmdb.org/t/p/';
    const STILL_WIDTHS = array(185, 300, 500, 780, 1280); // What TMDB holds ready. A wider one comes from the image CDN.
    const WIDE_STILLS = array(1920, 2560);
    // The frame of a scene that leads to another page. A phone with 3 pixels for each point gets 2, because nobody sees the third one on a picture of this size.
    const DOOR_SIZES = '(min-resolution: 2.5dppx) and (min-width: 760px) 17vw, (min-resolution: 2.5dppx) 41vw, (min-width: 1810px) 380px, (min-width: 1025px) 20.8vw, (min-width: 760px) and (orientation: landscape) 20.8vw, (min-width: 549px) 340px, 62vw';
    /** The same frame with 3 portraits side by side. */
    const DOOR_FACE_SIZES = '(min-resolution: 2.5dppx) and (min-width: 760px) 6vw, (min-resolution: 2.5dppx) 14vw, (min-width: 1810px) 127px, (min-width: 760px) 7vw, 21vw';

    /** Races whose winner lends its scene to an award that names no film, the best one first. */
    const SCENES_OF_A_NIGHT = array(
        'visual-effects' => 'Visual Effects', 'cinematography' => 'Cinematography', 'cinematography-color' => 'Cinematography (Color)',
        'cinematography-black-and-white' => 'Cinematography (Black-and-White)', 'best-picture' => 'Best Picture',
        'directing' => 'Directing', 'actor-in-a-leading-role' => 'Best Actor', 'actress-in-a-leading-role' => 'Best Actress',
        'short-film-animated' => 'Animated Short Film', // For 1932/33: no other winner of these races has a frame.
    );

    /** The first ceremony with nominees for a film in another language. The awards before it were honorary. */
    const FIRST_FOREIGN_RACE = 29;

    protected static function plugin() {
        return Academy_Awards_Table::get_instance();
    }

    /** The sheet and the script of a page: ledger-$name.css and ledger-$name.js, after the parts that all of these pages share. */
    protected static function load($name) {
        $version = function ($relative) {
            $file = AAT_PLUGIN_DIR . $relative;
            return file_exists($file) ? AAT_VERSION . '.' . filemtime($file) : AAT_VERSION;
        };
        foreach (array('ledger-live' => array(), 'ledger-' . $name => array('aat-ledger-live')) as $sheet => $needs) {
            wp_enqueue_style('aat-' . $sheet, AAT_PLUGIN_URL . 'assets/css/' . $sheet . '.css', $needs, $version('assets/css/' . $sheet . '.css'));
        }
        foreach (array('ledger-atlas' => array(), 'ledger-' . $name => array('aat-ledger-atlas')) as $script => $needs) {
            wp_enqueue_script('aat-' . $script, AAT_PLUGIN_URL . 'assets/js/' . $script . '.js', $needs, $version('assets/js/' . $script . '.js'), true);
            wp_script_add_data('aat-' . $script, 'strategy', 'defer');
        }
    }

    protected static function asks($key, $value) {
        // phpcs:ignore WordPress.Security.NonceVerification.Recommended
        return isset($_GET[$key]) && is_scalar($_GET[$key]) && sanitize_key(wp_unslash((string) $_GET[$key])) === $value;
    }

    /* ------------------------------------------------------------------
     * One row of the ledger
     * ------------------------------------------------------------------ */

    /** The pictures of all these rows in a few steps, before each row asks for its own. */
    protected static function prime($records, $faces = true) {
        $slots = array_merge(array(), ...array_map(function ($record) use ($faces) {
            return array_merge($record['films'], $faces ? $record['nominees'] : array());
        }, $records));
        AAT_Ledger_Media::prime(array_column(array_merge(array(), ...array_column($slots, 'links')), 'id'));
    }

    /** One row of the ledger as the page shows it: who leads, what stands below, and which picture. */
    protected static function nominee($record, $group) {
        $films = self::names($record['films']);
        $people = self::names($record['nominees'], true);
        if ($record['category']['class'] === 'SciTech') {
            $people = array_map(array(__CLASS__, 'known'), $people);
        }
        // A country has no row of names. A bureau can be cut at its "&", and none of the parts has a page. Then the printed credit stands.
        $parts = count($people) > 1 && $group !== 'science' && !array_filter(array_column($people, 'url')) && !array_filter(array_column($people, 'who'));
        if ((!$people || $parts) && $record['credit'] !== '') {
            $people = array(self::name(self::person($record['credit'])));
        }
        // A film that got an honor of its own can also stand in the row of names. The page says it once.
        $own = array_merge(array_column($films, 'name'), array_column($films, 'id'));
        $people = array_values(array_filter($people, function ($person) use ($own) { return !in_array(self::key($person), $own, true); }));
        $detail = array_map(array(__CLASS__, 'plain'), $record['detail']);
        $lead = $films ?: $people;
        $second = $films ? $people : array();
        $for = array();
        $as = '';
        if (in_array($group, self::FACES, true) && $people) {
            $lead = $people;
            $second = $films;
            $as = $record['category']['class'] === 'Acting' ? self::listed($detail) : '';
            $detail = $as === '' ? $detail : array();
        } elseif ($record['category']['slug'] === 'music-original-song' && $detail) {
            $lead = array(self::name("\u{201C}" . implode(', ', $detail) . "\u{201D}", $films[0]['url'] ?? ''));
            $second = $people ?: $films;
            $for = $people ? $films : array(); // "Irving Berlin, for Holiday Inn"
            $detail = array();
        }
        $film_ids = array_filter(array_column($films, 'id'));
        $poster = self::pictured($film_ids);
        // The line of the scientific awards has no picture, so nothing looks for the 700 faces of their winners.
        $face = in_array($group, self::FACES, true) || ($poster === '' && $group !== 'science') ? self::pictured(array_column($people, 'id')) : '';
        return array(
            'won' => $record['winner'],
            'lead' => $lead,
            'second' => $second,
            'for' => $for,
            'as' => $as,
            'detail' => self::listed($detail),
            'films' => $films,
            'people' => $people,
            'picture' => $face !== '' ? $face : $poster,
            'inset' => $face !== '' ? $poster : '',
            'note' => self::note($record['note']),
            'official' => strpos($record['note'], AAT_Read_API::UNOFFICIAL) === false, // The note alone: a winner of the 2nd ceremony was never a nominee.
            'citation' => self::plain($record['citation'] !== '' ? $record['citation'] : ''),
        );
    }

    /**
     * The films or people of one row, each with its page and with the name the Academy printed
     * that year: the page of Paramount has another title. A credit shared by two people names both.
     */
    protected static function names($slots, $people = false) {
        $names = array();
        foreach ($slots as $slot) {
            $given = $people ? self::person($slot['name']) : self::plain($slot['name']);
            if ($given === '') {
                continue;
            }
            if (count($slot['links']) === 1) {
                $names[] = self::name($given, $slot['links'][0]['url'], $slot['links'][0]['id']);
                continue;
            }
            $names[] = array('who' => array_map(function ($link) {
                return self::name(self::person($link['name']), $link['url'], $link['id']);
            }, $slot['links'])) + self::name($given);
        }
        return $names;
    }

    /**
     * The ledger has no IMDb number for many winners of the scientific awards. A person of that name
     * who has one with another award of this kind is the same, so the name leads to that page. In
     * other races it stays without a link, because two people can share a name.
     */
    private static function known($person) {
        static $numbers = array();
        $key = function ($name) { return mb_strtolower(self::person($name)); };
        $state = implode(' ', AAT_Read_API::data_state());
        if (!isset($numbers[$state])) {
            $numbers[$state] = array();
            foreach (AAT_Read_API::honored_people() as $id => $name) {
                $numbers[$state][$key($name)][] = (string) $id;
            }
        }
        $found = $numbers[$state][$key($person['name'])] ?? array();
        return $person['url'] !== '' || !empty($person['who']) || count($found) !== 1 ? $person : self::name($person['name'], self::plugin()->build_entity_url_from_id($found[0]), $found[0]);
    }

    /** The scientific awards print names in capitals. A single word in capitals is the artist's own choice: EJAE, SZA. */
    protected static function person($name) {
        $name = self::plain($name);
        return strpos($name, ' ') === false ? $name : AAT_Atlas::person($name);
    }

    protected static function name($name, $url = '', $id = '') {
        return array('name' => (string) $name, 'url' => (string) $url, 'id' => (string) $id);
    }

    /** A film in the tally: its ID, or its title when the ledger has no page for it. */
    protected static function key($film) {
        return $film['id'] !== '' ? $film['id'] : $film['name'];
    }

    /** The first of these IDs that has a picture. */
    protected static function pictured($ids) {
        foreach ($ids as $id) {
            if (AAT_Ledger_Media::for_id($id)) {
                return (string) $id;
            }
        }
        return '';
    }

    /**
     * Honors and some awards of the first years name no film. Without a portrait, the poster of
     * a film of that person stands there. Where the row names a film, the poster of another one
     * would be wrong.
     *
     * @return callable What gives a row its picture.
     */
    protected static function lent($rows) {
        $asks = function ($row) { return $row['picture'] === '' && !$row['films'] ? $row['people'] : array(); };
        $ids = array_column(array_merge(array(), ...array_map($asks, $rows)), 'id');
        $posters = AAT_Ledger_Media::stand_ins(array_filter($ids));
        return function ($row) use ($posters, $asks) {
            foreach ($asks($row) as $person) {
                $known = AAT_Ledger_Media::KNOWN_FILMS[$person['name']] ?? ''; // For a credit without a number.
                $row['picture'] = $row['picture'] ?: ($posters[$person['id']]['film'] ?? self::pictured(array($known)));
            }
            return $row;
        };
    }

    /** Films and people print once each on this page; every text of the ledger comes through here. */
    protected static function plain($text) {
        return trim((string) preg_replace('/\s+/u', ' ', html_entity_decode((string) $text, ENT_QUOTES | ENT_HTML5, 'UTF-8')));
    }

    /** "came in 3rd|NOTE: THIS IS NOT AN OFFICIAL NOMINATION. Write-in candidate." reads as sentences. */
    public static function note($text) {
        $notes = array();
        foreach (explode('|', self::plain($text)) as $note) {
            $note = trim((string) preg_replace('/^(?:\[?NOTE:\s*)+/i', '', trim($note)));
            if ($note !== '') {
                $note = ucfirst(str_replace(AAT_Read_API::UNOFFICIAL, ucfirst(strtolower(AAT_Read_API::UNOFFICIAL)), $note));
                $notes[] = $note . (preg_match('/[.!?)\]"\'\x{201D}\x{2019}]$/u', $note) ? '' : '.');
            }
        }
        return implode(' ', $notes);
    }

    /** The rows that won. Between the nominations and the night a race has none. */
    protected static function won($rows) {
        return array_values(array_filter($rows, function ($row) { return $row['won']; }));
    }

    /** Every name that leads one of these rows. */
    protected static function leads($rows) {
        return array_values(array_unique(array_column(array_merge(array(), ...array_column($rows, 'lead')), 'name')));
    }

    /* ------------------------------------------------------------------
     * Words
     * ------------------------------------------------------------------ */

    protected static function count($number, $one) {
        return number_format_i18n($number) . ' ' . ((int) $number === 1 ? $one : $one . 's');
    }

    /** "A", "A and B", "A, B and C" */
    protected static function listed($items) {
        $items = array_values(array_filter($items, 'strlen'));
        $last = array_pop($items);
        return $items ? implode(', ', $items) . ' and ' . $last : (string) $last;
    }

    /** Names in one line, as links where the ledger has a page. */
    protected static function linked($names, $class = '') {
        return self::listed(array_map(function ($name) use ($class) {
            $html = $name['url'] === '' ? esc_html($name['name']) : '<a' . ($class === '' ? '' : ' class="' . esc_attr($class) . '"') . ' href="' . esc_url($name['url']) . '">' . esc_html($name['name']) . '</a>';
            return empty($name['who']) ? $html : $html . ' (' . self::linked($name['who'], $class) . ')';
        }, $names));
    }

    /** Several winners in one race. */
    protected static function together($winners) {
        return $winners === 2 ? 'A tie' : self::count($winners, 'winner');
    }

    /** "Irving Berlin, for Holiday Inn" or "Sinners, as Smoke/Stack": what stands below the name. */
    protected static function below($second, $for, $as) {
        return self::linked($second) . ($for ? ', for ' . self::linked($for) : '') . ($as === '' ? '' : ', as ' . esc_html($as));
    }

    /** One true sentence about the winner: the film's night, or the person's way there. */
    protected static function fact($race, $winners, $night, $past) {
        if ($race['given']) {
            return 'An honorary award, without nominees.';
        }
        if (!$winners || count($race['nominees']) === 1) {
            return '';
        }
        if (count($winners) > 1) {
            return self::together(count($winners)) . '.';
        }
        $winner = $winners[0];
        if (!$winner['official']) {
            return strpos($winner['note'], 'Write-in') !== false ? 'Won as a write-in candidate.' : 'Only the winners were announced that year.';
        }
        $people = array_values(array_filter(array_column($winner['people'], 'id'), function ($id) {
            return strpos($id, 'nm') === 0;
        }));
        if (count($people) === 1 && count($winner['people']) === 1 && $race['group'] !== 'picture') {
            list($nominations, $wins) = $past[$people[0]] ?? array(0, 0);
            if ($nominations === 0) {
                return 'Nominated for the first time.';
            }
            if ($nominations === $wins) {
                return self::count($wins, 'earlier win') . '.';
            }
            return $wins === 0
                ? 'First win, after ' . self::count($nominations, 'earlier nomination') . '.'
                : self::count($wins, 'earlier win') . ' from ' . self::count($nominations, 'earlier nomination') . '.';
        }
        $film = $winner['films'][0] ?? null;
        $film = $film === null ? null : ($night['films'][self::key($film)] ?? null);
        if ($film === null) {
            return '';
        }
        if ($film['nominations'] === 1) {
            return 'Its only nomination that night.';
        }
        if ($film['nominations'] === $film['wins']) {
            return $film['wins'] === 2 ? 'It won both of its nominations.' : 'It won all ' . number_format_i18n($film['wins']) . ' of its nominations.';
        }
        return self::count($film['wins'], 'win') . ' from ' . self::count($film['nominations'], 'nomination') . '.';
    }

    /* ------------------------------------------------------------------
     * Pictures
     * ------------------------------------------------------------------ */

    /** A picture box, or nothing without a picture. The name always stands beside it, so it is silent. */
    protected static function plate($id, $img = '') {
        $img = $img ?: self::small($id);
        return $img === '' ? '' : '<span class="llv-plate has-image" aria-hidden="true">' . $img . '</span>';
    }

    /** $sizes says how wide a frame is that needs less than the 200 pixels of this picture. */
    protected static function small($id, $sizes = '') {
        $media = AAT_Ledger_Media::for_id($id);
        $url = AAT_Ledger_Media::url($media);
        $set = $sizes === '' ? '' : AAT_Ledger_Media::tiny($media);
        return $url === '' ? '' : '<img class="llv-plate__img" src="' . esc_url($url) . '"' . ($set === '' ? '' : ' srcset="' . esc_attr($set) . '" sizes="' . esc_attr($sizes) . '"') . ' alt="" width="200" height="300" loading="lazy" decoding="async">';
    }

    /** @return array width => address of a poster or a portrait */
    protected static function crops($id) {
        $large = AAT_Ledger_Media::large(AAT_Ledger_Media::for_id($id));
        preg_match_all('/(\S+) (\d+)w/', $large['srcset'], $found);
        return $found[0] ? array_combine(array_map('intval', $found[2]), $found[1]) : array(400 => $large['src']);
    }

    /** A still for the script: "/path.jpg 3840" at TMDB, or its addresses by width for one from the library. */
    protected static function still_address($still) {
        if ($still['url'] !== '') {
            return preg_replace('~^.*/t/p/[^/]+~', '', $still['url']) . ' ' . $still['width'];
        }
        return self::still_set($still);
    }

    /** Lets the first scene of a page stand there at once, out of focus, until its file has arrived. `$at` is the `object-position` of the scene, `$more` is another style of it. */
    protected static function out_of_focus($still, $at, $more = '') {
        $colors = AAT_Film_Stills::soft($still);
        $style = $more . ($colors === '' ? '' : 'background:' . $at . '/cover url(' . esc_attr($colors) . ')');
        return $style === '' ? '' : ' style="' . $style . '"';
    }

    /** @return array width => address */
    protected static function still_set($still) {
        $set = array();
        if ($still['url'] === '') {
            $crops = self::plugin()->get_attachment_crop_srcset($still['attachment'], 16, 9, self::STILL_WIDTHS, 780);
            preg_match_all('/(\S+) (\d+)w/', $crops['srcset'], $found);
            return $found[0] ? array_combine(array_map('intval', $found[2]), $found[1]) : array(1280 => (string) wp_get_attachment_image_url($still['attachment'], 'full'));
        }
        $path = preg_replace('~^.*/t/p/[^/]+~', '', $still['url']);
        foreach (self::STILL_WIDTHS as $width) {
            $set[$width] = self::TMDB . 'w' . $width . $path;
        }
        foreach (self::WIDE_STILLS as $width) {
            $url = $width <= $still['width'] ? self::plugin()->image_cdn_url($still['url'], array('w' => $width)) : '';
            if ($url !== '') {
                $set[$width] = $url;
            }
        }
        return $set;
    }

    /** How the address of a wide still is built, for the script: before and after the path. */
    protected static function wide_pattern() {
        $url = self::plugin()->image_cdn_url(self::TMDB . 'original/still.jpg', array('w' => 1920));
        return $url === '' ? array() : explode('/still.jpg', str_replace('1920', '{w}', $url), 2);
    }

    /** A small scene. The browser takes the narrowest of these files that fills the frame. */
    protected static function thumb($class, $set, $widths, $sizes = '') {
        $set = array_intersect_key($set, array_flip($widths)) ?: $set;
        $sources = array();
        foreach ($set as $width => $url) {
            $sources[] = esc_url($url) . ' ' . $width . 'w';
        }
        return '<img class="' . $class . '" src="' . esc_url(end($set)) . '"' . (count($sources) > 1 && $sizes !== '' ? ' srcset="' . implode(', ', $sources) . '" sizes="' . $sizes . '"' : '') . ' alt="" width="300" height="169" loading="lazy" decoding="async">';
    }

    /**
     * The addresses of the pictures, for the script. Nearly all of them differ only in the name of
     * the file and in the size, so the page holds one pattern and the names. A picture that does
     * not fit the pattern comes with its full addresses.
     *
     * @return array crop => array(before, after) with {w} and {h}, files => ID => "file width" or array(width => address)
     */
    protected static function addresses($ids) {
        $crop = array();
        $files = array();
        foreach (array_unique(array_filter($ids)) as $id) {
            $sizes = self::crops($id);
            $pattern = array();
            foreach ($sizes as $width => $url) {
                $pattern[] = str_replace($width . '%2C' . (int) round($width * 1.5), '{w}%2C{h}', $url);
            }
            $pattern = count(array_unique($pattern)) === 1 && strpos($pattern[0], '{w}') !== false ? $pattern[0] : '';
            if ($pattern !== '' && preg_match('~^(.+?/uploads/)([^?]+)(\?.*)$~', $pattern, $part) && (!$crop || $crop === array($part[1], $part[3]))) {
                $crop = array($part[1], $part[3]);
                $files[$id] = $part[2] . ' ' . max(array_keys($sizes));
                continue;
            }
            $files[$id] = $sizes;
        }
        return array('crop' => $crop, 'files' => (object) $files);
    }

    /** @return array ceremony => array(slug of the race => film that won it), the best scene first */
    protected static function scenes_of_nights() {
        $scenes = array();
        foreach (array_keys(self::SCENES_OF_A_NIGHT) as $slug) {
            foreach (self::winning_films($slug) as $ceremony => $films) {
                $scenes[$ceremony][$slug] = $films[0];
            }
        }
        return $scenes;
    }

    /** @return array ID => name in the ledger */
    protected static function labels($ids) {
        global $wpdb;
        $ids = array_values(array_unique($ids));
        $labels = array();
        // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQLPlaceholders.UnfinishedPrepare
        foreach ((array) $wpdb->get_results($wpdb->prepare("SELECT entity_id AS id, label FROM {$wpdb->prefix}aat_entities WHERE entity_id IN (" . implode(',', array_fill(0, count($ids), '%s')) . ')', $ids), ARRAY_A) as $row) {
            $labels[(string) $row['id']] = self::plain($row['label']);
        }
        return $labels;
    }

    /** Ceremony => the films that won this race. */
    protected static function winning_films($slug) {
        global $wpdb;
        $films = array();
        foreach ((array) $wpdb->get_results($wpdb->prepare("SELECT ceremony, film_entity_id AS film FROM {$wpdb->prefix}aat_award_facts WHERE category_slug = %s AND winner = 1 AND film_entity_id <> ''", $slug), ARRAY_A) as $row) { // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
            $films[(int) $row['ceremony']][] = (string) $row['film'];
        }
        return $films;
    }

    /** The newest review of each of these films. @return array film ID => post ID */
    protected static function reviewed($films) {
        global $wpdb;
        $found = array();
        if (!$films) {
            return $found;
        }
        $marks = implode(',', array_fill(0, count($films), '%s'));
        foreach ((array) $wpdb->get_results($wpdb->prepare(
            "SELECT m.meta_value AS film, MAX(p.ID) AS review FROM {$wpdb->postmeta} m INNER JOIN {$wpdb->posts} p ON p.ID = m.post_id
            WHERE m.meta_key = %s AND p.post_type = %s AND p.post_status = 'publish' AND m.meta_value IN ($marks) GROUP BY m.meta_value",
            array_merge(array(self::plugin()->get_review_imdb_meta_key(), self::plugin()->get_review_post_type()), $films)
        ), ARRAY_A) as $row) { // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
            $found[strtolower((string) $row['film'])] = (int) $row['review'];
        }
        return array_intersect_key(array_replace(array_flip($films), $found), $found); // In the order of the films.
    }
}
