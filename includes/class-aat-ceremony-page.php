<?php
/**
 * The page of one ceremony, /{base}/ceremony/{n}/: the night, race by race.
 *
 * A stage shows one race at a time: the winner in the middle, the other nominees at
 * both sides. Below it every race stands once, as one line that opens in place, and
 * the same record stands a second time by film.
 *
 * All of it is server-rendered with real links, over the answer the public API gives
 * (AAT_Read_API::ceremony_records()). The script (assets/js/ledger-ceremony.js) only
 * changes the scene on the stage. The scenes it shows are the <template> elements
 * this class prints, so a race has one renderer.
 */

if (!defined('ABSPATH')) {
    exit;
}

final class AAT_Ceremony_Page {

    /** Races about a person. Their picture is a portrait, and the name leads. */
    const FACES = array('directing', 'actor', 'actress', 'supporting-actor', 'supporting-actress');

    /** Names in the line "Also nominated", which a phone and a very full race show. */
    const NAMES_MAX = 9;

    /** What stands in the place of the winner between the nominations and the night. */
    const OPEN = 'No winner yet';

    /** The first ceremony with nominees for a film in another language. The awards before it were honorary. */
    const FIRST_FOREIGN_RACE = 29;

    public static function init() {
        add_filter('css_do_concat', array(__CLASS__, 'keep_sheet_in_place'), 10, 2);
        add_filter('jetpack_boost_async_style', array(__CLASS__, 'keep_sheet_in_place'), 10, 2);
        add_action('wp_head', array(__CLASS__, 'head'), 2);
        add_filter('jetpack_open_graph_tags', array(__CLASS__, 'share_tags'), 40);
    }

    /* ------------------------------------------------------------------
     * The request
     * ------------------------------------------------------------------ */

    public static function is_request() {
        return sanitize_text_field((string) get_query_var('aat_hub')) === 'ceremony';
    }

    /** The ceremony this request asks for, or 0 when the ledger does not hold it. */
    public static function ceremony() {
        $number = self::is_request() ? (int) sanitize_text_field((string) get_query_var('aat_hub_id')) : 0;
        $last = $number > 0 ? (int) self::plugin()->get_max_ceremony() : 0;
        return $number > 0 && ($number <= $last || $last < 1) ? $number : 0; // 0: the database gave no answer, so this is no 404.
    }

    /** ?view=table adds the sortable table. */
    public static function wants_table() {
        return self::asks('view', 'table');
    }

    /** ?ledger=full opens every race. Links to it stand on other sites, so it stays. */
    private static function wants_all() {
        return self::asks('ledger', 'full');
    }

    private static function asks($key, $value) {
        // phpcs:ignore WordPress.Security.NonceVerification.Recommended
        return isset($_GET[$key]) && is_scalar($_GET[$key]) && sanitize_key(wp_unslash((string) $_GET[$key])) === $value;
    }

    private static function plugin() {
        return Academy_Awards_Table::get_instance();
    }

    /* ------------------------------------------------------------------
     * Head and files
     * ------------------------------------------------------------------ */

    public static function enqueue() {
        $version = function ($relative) {
            $file = AAT_PLUGIN_DIR . $relative;
            return file_exists($file) ? AAT_VERSION . '.' . filemtime($file) : AAT_VERSION;
        };
        wp_enqueue_style('aat-ledger-live', AAT_PLUGIN_URL . 'assets/css/ledger-live.css', array(), $version('assets/css/ledger-live.css'));
        wp_enqueue_style('aat-ledger-ceremony', AAT_PLUGIN_URL . 'assets/css/ledger-ceremony.css', array('aat-ledger-live'), $version('assets/css/ledger-ceremony.css'));
        foreach (array('ledger-atlas' => array(), 'ledger-ceremony' => array('aat-ledger-atlas')) as $name => $needs) {
            wp_enqueue_script('aat-' . $name, AAT_PLUGIN_URL . 'assets/js/' . $name . '.js', $needs, $version('assets/js/' . $name . '.js'), true);
            wp_script_add_data('aat-' . $name, 'strategy', 'defer');
        }
    }

    /** The stage is the first thing on the page, so its sheet is never joined to others or loaded late. */
    public static function keep_sheet_in_place($decision, $handle) {
        return (string) $handle === 'aat-ledger-ceremony' ? false : $decision;
    }

    public static function head() {
        $number = self::ceremony();
        if ($number < 1) {
            return;
        }
        echo '<link rel="canonical" href="' . esc_url(self::plugin()->get_ceremony_url($number)) . '" />' . "\n";
        echo '<meta name="description" content="' . esc_attr(self::summary(self::night($number))) . '" />' . "\n";
    }

    public static function share_tags($tags) {
        $number = self::ceremony();
        if ($number < 1 || !is_array($tags)) {
            return $tags;
        }
        $night = self::night($number);
        $tags['og:title'] = $night['title'] . ' (' . $night['year'] . ')';
        $tags['og:description'] = self::summary($night);
        $tags['og:url'] = self::plugin()->get_ceremony_url($number);
        return $tags;
    }

    /* ------------------------------------------------------------------
     * The night
     * ------------------------------------------------------------------ */

    /**
     * One ceremony: its races with the most watched first, the winners first in each;
     * its honorary and scientific awards; and the tally of every film. The tally counts
     * what the Academy counts, so a write-in candidate or a withdrawn title is no nomination.
     *
     * @return array number, title, year, races, honors, films
     */
    public static function night($number) {
        static $nights = array();
        $number = (int) $number;
        if (isset($nights[$number])) {
            return $nights[$number];
        }
        $races = array();
        $honors = array('honorary' => array(), 'science' => array());
        $films = array();
        $year = '';
        foreach (AAT_Read_API::ceremony_records($number) as $record) {
            $category = $record['category'];
            $year = (string) $record['year_label'];
            list($group, $place) = AAT_Atlas::place($category['slug'], $category['class']);
            $nominee = self::nominee($record, $group);
            if (isset($honors[$group])) {
                // "Scientific and Technical Award (Technical Achievement Award)": the row that holds it says the first half.
                $award = preg_replace('/^Scientific (?:and|or) Technical Award \((.+)\)$/', '$1', $category['name']);
                $honors[$group][] = array('slug' => $category['slug'], 'award' => self::name($award, $category['url'])) + $nominee;
                continue;
            }
            // The first awards for a film in another language had no nominees, although their name is that of a race today.
            $given = in_array($category['class'], array('Special', 'SciTech'), true) || ($category['slug'] === 'international-feature-film' && $number < self::FIRST_FOREIGN_RACE);
            if (!isset($races[$category['slug']])) {
                $races[$category['slug']] = array(
                    'slug' => $category['slug'], 'name' => $category['name'], 'url' => $category['url'],
                    'group' => $group, 'place' => $place, 'given' => $given, 'nominees' => array(),
                );
            }
            $races[$category['slug']]['nominees'][] = $nominee;
            if ($given || (!$nominee['official'] && !$nominee['won'])) {
                continue; // Not a nomination, so no film counts it.
            }
            foreach ($nominee['films'] as $film) {
                $key = self::key($film);
                $films[$key] = $films[$key] ?? $film + array('nominations' => 0, 'wins' => 0, 'special' => 0, 'won' => array());
                $films[$key]['nominations']++;
                if ($nominee['won']) {
                    $films[$key]['wins']++;
                    $films[$key]['won'][$place] = AAT_Atlas::GROUPS[$group][0];
                }
            }
        }
        // A Special Achievement Award goes to the work on one film. It has no nominees, and it is an Oscar of that film.
        foreach ($honors['honorary'] as $honor) {
            foreach (strpos($honor['slug'], 'special-achievement-award') === 0 && $honor['won'] ? $honor['films'] : array() as $film) {
                if (isset($films[self::key($film)])) {
                    $films[self::key($film)]['special']++;
                }
            }
        }
        uasort($races, function ($a, $b) {
            return ($a['place'] <=> $b['place']) ?: strcmp($a['slug'], $b['slug']);
        });
        uasort($films, function ($a, $b) {
            return ($b['nominations'] <=> $a['nominations']) ?: (($b['wins'] <=> $a['wins']) ?: strcasecmp($a['name'], $b['name']));
        });
        foreach ($films as &$film) {
            ksort($film['won']); // As the races stand on the page.
            $film['won'] = array_values(array_unique($film['won']));
        }
        unset($film);
        $strength = array_flip(array_keys($films));
        $lent = self::lent(array_merge($honors['honorary'], ...array_column($races, 'nominees')));
        $honors['honorary'] = array_map($lent, $honors['honorary']);
        foreach ($races as &$race) {
            $race['face'] = in_array($race['group'], self::FACES, true);
            $race['nominees'] = array_map($lent, self::ranked($race['nominees'], $race['face'] ? array() : $strength));
        }
        unset($race);
        return $nights[$number] = array(
            'number' => $number,
            'title' => self::plugin()->ordinal($number) . ' Academy Awards',
            'year' => $year,
            'races' => array_values($races),
            'honors' => array_filter($honors),
            'films' => $films,
        );
    }

    /**
     * Honors and some awards of the first years name no film. Without a portrait, the poster of
     * a film of that person stands there. Where the row names a film, the poster of another one
     * would be wrong.
     *
     * @return callable What gives a row its picture.
     */
    private static function lent($rows) {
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

    /** Winners first. In a race of films the strongest film of the night stands next to the winner. */
    private static function ranked($nominees, $strength) {
        $rank = function ($nominee) use ($strength) {
            $film = $nominee['films'][0] ?? null;
            return $film === null ? 0 : ($strength[self::key($film)] ?? count($strength));
        };
        $order = array();
        foreach ($nominees as $index => $nominee) {
            $order[$index] = array($nominee['won'] ? 0 : 1, $rank($nominee), $index);
        }
        asort($order);
        return array_map(function ($index) use ($nominees) {
            return $nominees[$index];
        }, array_keys($order));
    }

    /** A film in the tally: its ID, or its title when the ledger has no page for it. */
    private static function key($film) {
        return $film['id'] !== '' ? $film['id'] : $film['name'];
    }

    /** The rows that won. Between the nominations and the night a race has none. */
    private static function won($rows) {
        return array_values(array_filter($rows, function ($row) { return $row['won']; }));
    }

    /** Every name that leads one of these rows. */
    private static function leads($rows) {
        return array_values(array_unique(array_column(array_merge(array(), ...array_column($rows, 'lead')), 'name')));
    }

    /** One row of the ledger as the page shows it: who leads, what stands below, and which picture. */
    private static function nominee($record, $group) {
        $films = self::names($record['films']);
        $people = self::names($record['nominees'], true);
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
    private static function names($slots, $people = false) {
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

    /** The scientific awards print names in capitals. A single word in capitals is the artist's own choice: EJAE, SZA. */
    private static function person($name) {
        $name = self::plain($name);
        return strpos($name, ' ') === false ? $name : AAT_Atlas::person($name);
    }

    private static function name($name, $url = '', $id = '') {
        return array('name' => (string) $name, 'url' => (string) $url, 'id' => (string) $id);
    }

    /** The first of these IDs that has a picture. */
    private static function pictured($ids) {
        foreach ($ids as $id) {
            if (AAT_Ledger_Media::for_id($id)) {
                return (string) $id;
            }
        }
        return '';
    }

    /** Films and people print once each on this page; every text of the ledger comes through here. */
    private static function plain($text) {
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

    /**
     * What a winner did before this night: ID => (nominations, wins) in competitive races,
     * counted as night() counts the films of one night.
     */
    private static function past($number, $ids) {
        global $wpdb;
        $ids = array_values(array_unique(array_filter($ids)));
        if (!$ids) {
            return array();
        }
        $marks = implode(',', array_fill(0, count($ids), '%s'));
        $prefix = $wpdb->prefix;
        $rows = $wpdb->get_results($wpdb->prepare(
            'SELECT n.entity_id AS id, COUNT(DISTINCT f.source_award_id) AS nominations, COUNT(DISTINCT CASE WHEN f.winner = 1 THEN f.source_award_id END) AS wins'
            . " FROM {$prefix}aat_award_nominees n INNER JOIN {$prefix}aat_award_facts f ON f.source_award_id = n.source_award_id"
            . " INNER JOIN {$prefix}aat_categories c ON c.category_slug = f.category_slug"
            . " WHERE n.entity_id IN ($marks) AND f.ceremony < %d AND c.award_class NOT IN ('Special', 'SciTech')"
            . ' AND f.official = 1 GROUP BY n.entity_id',
            array_merge($ids, array((int) $number))
        ), ARRAY_A); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
        $past = array();
        foreach ((array) $rows as $row) {
            $past[(string) $row['id']] = array((int) $row['nominations'], (int) $row['wins']);
        }
        return $past;
    }

    /** Ceremony number => year label and the film that won Best Picture, oldest first. */
    private static function years() {
        static $years = null;
        if ($years !== null) {
            return $years;
        }
        global $wpdb;
        $prefix = $wpdb->prefix;
        $years = array();
        foreach ((array) $wpdb->get_results("SELECT ceremony, year_label FROM {$prefix}aat_ceremonies ORDER BY ceremony ASC", ARRAY_A) as $row) { // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
            $years[(int) $row['ceremony']] = array('year' => (string) $row['year_label'], 'film' => '', 'id' => '');
        }
        $winners = $wpdb->get_results(
            "SELECT f.ceremony, f.film_entity_id AS id, e.label FROM {$prefix}aat_award_facts f INNER JOIN {$prefix}aat_entities e ON e.entity_id = f.film_entity_id"
            . " WHERE f.category_slug = 'best-picture' AND f.winner = 1",
            ARRAY_A
        ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
        foreach ((array) $winners as $row) {
            if (isset($years[(int) $row['ceremony']])) {
                $years[(int) $row['ceremony']]['film'] = self::plain($row['label']);
                $years[(int) $row['ceremony']]['id'] = (string) $row['id'];
            }
        }
        return $years;
    }

    /* ------------------------------------------------------------------
     * Words
     * ------------------------------------------------------------------ */

    private static function count($number, $one) {
        return number_format_i18n($number) . ' ' . ((int) $number === 1 ? $one : $one . 's');
    }

    /** "A", "A and B", "A, B and C" */
    private static function listed($items) {
        $items = array_values(array_filter($items, 'strlen'));
        $last = array_pop($items);
        return $items ? implode(', ', $items) . ' and ' . $last : (string) $last;
    }

    /** Names in one line, as links where the ledger has a page. */
    private static function linked($names, $class = '') {
        return self::listed(array_map(function ($name) use ($class) {
            $html = $name['url'] === '' ? esc_html($name['name']) : '<a' . ($class === '' ? '' : ' class="' . esc_attr($class) . '"') . ' href="' . esc_url($name['url']) . '">' . esc_html($name['name']) . '</a>';
            return empty($name['who']) ? $html : $html . ' (' . self::linked($name['who'], $class) . ')';
        }, $names));
    }

    /** "The films of 2025. Sinners led with 16 nominations. One Battle after Another won the most Oscars: 6." */
    private static function summary($night) {
        $words = array('The films of ' . $night['year'] . '.');
        foreach ($night['films'] as $key => $film) {
            $night['films'][$key]['oscars'] = $film['wins'] + $film['special'];
        }
        $best = function ($key) use ($night) {
            $most = $night['films'] ? max(array_column($night['films'], $key)) : 0;
            return array($most, array_column(array_filter($night['films'], function ($film) use ($key, $most) {
                return $most > 0 && $film[$key] === $most;
            }), 'name'));
        };
        list($nominations, $nominated) = $best('nominations');
        list($wins, $winners) = $best('oscars');
        if (count($nominated) <= 3 && $nominated === $winners && $wins > 1) {
            $words[] = self::listed($nominated) . ' led with ' . self::count($nominations, 'nomination') . ' and ' . self::count($wins, 'win') . (count($nominated) > 1 ? ' each.' : '.');
            return implode(' ', $words);
        }
        if ($nominations > 1 && count($nominated) <= 3) {
            $words[] = self::listed($nominated) . ' led with ' . self::count($nominations, 'nomination') . (count($nominated) > 1 ? ' each.' : '.');
        }
        if ($wins > 1 && count($winners) <= 3) {
            $words[] = self::listed($winners) . ' won the most Oscars: ' . number_format_i18n($wins) . (count($winners) > 1 ? ' each.' : '.');
        }
        if ($wins === 1) {
            $words[] = 'No film won more than 1 Oscar.';
        }
        return implode(' ', $words);
    }

    /** Several winners in one race. */
    private static function together($winners) {
        return $winners === 2 ? 'A tie' : self::count($winners, 'winner');
    }

    /** "Irving Berlin, for Holiday Inn" or "Sinners, as Smoke/Stack": what stands below the name. */
    private static function below($second, $for, $as) {
        return self::linked($second) . ($for ? ', for ' . self::linked($for) : '') . ($as === '' ? '' : ', as ' . esc_html($as));
    }

    /** One true sentence about the winner: the film's night, or the person's way there. */
    private static function fact($race, $winners, $night, $past) {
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
    private static function plate($id, $img = '') {
        $img = $img ?: self::small($id);
        return $img === '' ? '' : '<span class="llv-plate has-image" aria-hidden="true">' . $img . '</span>';
    }

    private static function small($id) {
        $url = AAT_Ledger_Media::url(AAT_Ledger_Media::for_id($id));
        return $url === '' ? '' : '<img class="llv-plate__img" src="' . esc_url($url) . '" alt="" width="200" height="300" loading="lazy" decoding="async">';
    }

    /* ------------------------------------------------------------------
     * The stage
     * ------------------------------------------------------------------ */

    /**
     * Where the other nominees stand, from the left edge to the right one: half of them on each
     * side of the winner, in one row, or in two or three when there are many. A place counts
     * from the winner outwards, a row from the middle, so a short column stands centered.
     *
     * @return array array(columns per side, rows, array of (side, place, column, row))
     */
    private static function seats($others) {
        $left = (int) ceil($others / 2);
        $rows = $left <= 3 ? 1 : ($left <= 8 ? 2 : 3);
        $seats = array();
        foreach (array(-1 => $left, 1 => $others - $left) as $side => $here) {
            $columns = $here > 0 ? range(1, (int) ceil($here / $rows)) : array();
            foreach ($side < 0 ? array_reverse($columns) : $columns as $column) {
                $before = ($column - 1) * $rows;
                $in_column = min($rows, $here - $before);
                for ($row = 0; $row < $in_column; $row++) {
                    $seats[] = array($side, $before + $row + 1, $column, $row - ($in_column - 1) / 2);
                }
            }
        }
        return array(max(1, (int) ceil($left / $rows)), $rows, $seats);
    }

    /**
     * One race on the stage: its name, its pictures and the words below them. A nominee without
     * a picture has no frame, because the words and the record hold every name. $live prints the
     * pictures themselves; without it they carry only their ID, and the script adds them.
     */
    private static function scene($race, $night, $past, $live) {
        // Two rows for one person (two films in one race) are one person on the stage.
        $tiles = array();
        foreach ($race['nominees'] as $index => $nominee) {
            $key = $race['face'] && $nominee['lead'][0]['id'] !== '' ? $nominee['lead'][0]['id'] : 'row-' . $index;
            if (isset($tiles[$key])) {
                // The words below the winner name only what the Oscar was for. The other film stands in the record.
                if ($nominee['won'] === $tiles[$key]['won']) {
                    $tiles[$key]['second'] = array_merge($tiles[$key]['second'], $nominee['second']);
                }
                continue;
            }
            $tiles[$key] = $nominee;
        }
        // Side by side they stand by name, which says nothing about the winner. The others keep that order when the winner comes forward.
        usort($tiles, function ($a, $b) { return strnatcasecmp(remove_accents($a['lead'][0]['name']), remove_accents($b['lead'][0]['name'])); });
        $framed = self::framed($tiles);
        $seen = array();
        foreach ($framed as $index => $tile) {
            $key = $tile['picture'];
            $seen[$key] = ($seen[$key] ?? 0) + 1;
            $framed[$index]['key'] = $key . ($seen[$key] > 1 ? '-' . $seen[$key] : ''); // Two songs of one film have one poster.
            $framed[$index]['order'] = $index;
        }
        list($winners, $others) = self::parted($tiles);
        list($front, $sides) = self::parted($framed);
        list($columns, $rows, $seats) = self::seats(count($sides));

        $html = '<h2 class="llv-night__race"><a class="llv-night__race-link" href="' . esc_url($race['url']) . '"><span>' . esc_html($race['name']) . '</span></a></h2>';
        // More than 3 winners stand in 2 lines, or there is no room for the others beside them.
        $lines = count($front) > 3 ? 2 : 1;
        $across = max(1, (int) ceil(count($front) / $lines));
        $deep = $rows > 1 ? ' is-deep' : '';
        // Without a winner the nominees stay side by side.
        $html .= '<ol class="llv-cast' . $deep . ($front ? '' : ' is-open') . '" style="--across:' . $across . ';--lines:' . $lines . ';--columns:' . $columns . ';--rows:' . $rows . '">';
        foreach ($front as $index => $tile) {
            $line = intdiv($index, $across);
            $here = min($across, count($front) - $line * $across);
            $html .= self::tile($tile, $race, '--at:' . ($index % $across - ($here - 1) / 2) . ';--line:' . ($line - ($lines - 1) / 2), $live);
        }
        foreach ($sides as $index => $tile) {
            list($side, $place, $column, $row) = $seats[$index];
            $html .= self::tile($tile, $race, "--side:$side;--place:$place;--column:$column;--row:$row", $live, $place > 2);
        }
        $html .= '</ol><div class="llv-night__words' . $deep . '">';

        $lead = array_merge(array(), ...array_column($winners, 'lead'));
        $second = array_merge(array(), ...array_column($winners, 'second'));
        $won = count($winners);
        $html .= '<p class="llv-night__winner' . (count($lead) > 3 ? ' is-many' : '') . '">' . ($won ? self::linked($lead) : self::OPEN) . '</p>';
        if ($second) {
            $html .= '<p class="llv-night__second">' . self::below($second, array_merge(array(), ...array_column($winners, 'for')), $won === 1 ? $winners[0]['as'] : '') . '</p>';
        }
        $fact = self::fact($race, $winners, $night, $past);
        $html .= $fact === '' ? '' : '<p class="llv-night__fact">' . esc_html($fact) . '</p>';
        $official = array_filter($others, function ($tile) { return $tile['official']; });
        $html .= self::others($won ? 'Also nominated' : 'Nominated', $official, $race);
        $html .= self::others(count($others) - count($official) === 1 ? 'Not an official nominee' : 'Not official nominees', array_diff_key($others, $official), $race);
        return $html . '</div>';
    }

    /** The nominees that have a picture. */
    private static function framed($nominees) {
        return array_values(array_filter($nominees, function ($nominee) { return $nominee['picture'] !== ''; }));
    }

    /** @return array array(the winners, the others) */
    private static function parted($tiles) {
        return array(self::won($tiles), array_values(array_filter($tiles, function ($tile) { return !$tile['won']; })));
    }

    /** The names of the others in one line. First those without a frame, because the stage names them nowhere else. */
    private static function others($label, $others, $race) {
        if (!$others) {
            return '';
        }
        $others = array_merge(array_filter($others, function ($nominee) { return $nominee['picture'] === ''; }), self::framed($others));
        $names = array_merge(...array_column(array_slice($others, 0, self::NAMES_MAX), 'lead'));
        $rest = count($others) - self::NAMES_MAX;
        if ($rest > 0) {
            $names[] = self::name(number_format_i18n($rest) . ' more', '#' . self::anchor($race));
        }
        return '<p class="llv-night__others">' . $label . ': ' . self::linked($names) . '</p>';
    }

    /** One nominee on the stage. */
    private static function tile($tile, $race, $place, $live, $far = false) {
        $lead = $tile['lead'][0];
        $won = $tile['won'];
        $words = '<span class="llv-cast__name">' . esc_html(self::listed(array_column($tile['lead'], 'name'))) . '</span>';
        $below = '';
        if ($race['face'] || $race['slug'] === 'music-original-song') {
            $below = $tile['films'][0]['name'] ?? '';
        } elseif ($tile['films']) {
            $below = array_column($tile['people'], 'name', 'id')[$tile['picture']] ?? ''; // Whose portrait stands there without a poster.
        }
        $words .= $below === '' ? '' : '<span class="llv-cast__film">' . esc_html($below) . '</span>';
        $html = '<li class="llv-cast__tile' . ($won ? ' is-won' : '') . ($far ? ' is-far' : '') . '" style="' . esc_attr($place . ';--order:' . $tile['order']) . '" data-llv-tile="' . esc_attr($tile['key']) . '">';
        $html .= '<a class="llv-cast__link" href="' . esc_url($lead['url'] !== '' ? $lead['url'] : '#' . self::anchor($race)) . '"' . ($won ? ' tabindex="-1" aria-hidden="true"' : '') . '>';
        $html .= '<span class="llv-cast__picture">' . self::plate($tile['picture'], self::large($tile['picture'], $won, $live));
        if ($won && $tile['inset'] !== '') {
            $html .= '<span class="llv-cast__inset">' . self::plate($tile['inset'], self::large($tile['inset'], false, $live)) . '</span>';
        }
        return $html . '</span><span class="llv-cast__words">' . $words . '</span></a></li>';
    }

    /** A picture on the stage. In a scene that waits it has no address yet, so nothing loads before its turn. */
    private static function large($id, $won, $live) {
        $html = '<img class="llv-plate__img" data-llv-picture="' . esc_attr($id) . '" alt="" width="400" height="600"';
        if ($live) {
            $large = AAT_Ledger_Media::large(AAT_Ledger_Media::for_id($id));
            $html .= $large['srcset'] === '' ? '' : ' srcset="' . esc_attr($large['srcset']) . '" sizes="' . ($won ? '(max-width: 759px) 56vw, 30vh' : '(max-width: 759px) 40vw, 19vh') . '"';
            $html .= $won ? ' fetchpriority="high"' : '';
            $html .= ' src="' . esc_url($large['src']) . '"';
        }
        return $html . '>';
    }

    /** The races that have a picture. After new nominations a race can wait for its posters: until then it stands in the record only. */
    private static function stage($night) {
        $races = array_values(array_filter($night['races'], function ($race) { return self::framed($race['nominees']); }));
        if (!$races) {
            return '';
        }
        $winners = array();
        $pictures = array();
        foreach ($races as $race) {
            foreach ($race['nominees'] as $nominee) {
                if ($nominee['won']) {
                    array_push($winners, ...array_column($nominee['people'], 'id'));
                }
                $ids = array($nominee['picture'], $nominee['won'] ? $nominee['inset'] : '');
                foreach (array_filter($ids) as $id) {
                    $pictures[$id] = $pictures[$id] ?? array_values(AAT_Ledger_Media::large(AAT_Ledger_Media::for_id($id)));
                }
            }
        }
        $past = self::past($night['number'], $winners);
        $steps = '';
        foreach ($races as $index => $race) {
            $winner = self::won($race['nominees'])[0] ?? null;
            $picture = ($winner['picture'] ?? '') ?: self::framed($race['nominees'])[0]['picture']; // Before the night, the first nominee.
            $name = $race['name'] . ': ' . ($winner ? self::listed(self::leads(self::won($race['nominees']))) : lcfirst(self::OPEN));
            $steps .= '<li class="llv-night__step"><a class="llv-night__jump" href="#' . esc_attr(self::anchor($race)) . '" title="' . esc_attr($name) . '"' . ($index === 0 ? ' aria-current="true"' : '') . ' data-llv-step="' . $index . '">'
                . self::plate($picture) . '<span class="llv-sr">' . esc_html($name) . '</span></a>'
                . '<template>' . self::scene($race, $night, $past, false) . '</template></li>';
        }
        ob_start();
        ?>
<section class="llv llv-night" data-ledger-night aria-label="The night, race by race">
    <div class="llv-night__scene" data-llv-scene><?php echo self::scene($races[0], $night, $past, true); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in scene(). ?></div>
    <div class="llv-night__player" data-llv-player hidden>
        <button class="llv-night__turn" type="button" data-llv-turn="-1" aria-label="Previous race"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M15 5l-7 7 7 7"/></svg></button>
        <button class="llv-button is-quiet" type="button" data-llv-play>Play the night</button>
        <button class="llv-night__turn" type="button" data-llv-turn="1" aria-label="Next race"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M9 5l7 7-7 7"/></svg></button>
    </div>
    <ol class="llv-night__steps" data-llv-steps><?php echo $steps; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped above. ?></ol>
    <p class="llv-sr" role="status" data-llv-spoken></p>
    <script type="application/json" data-llv-pictures><?php echo wp_json_encode((object) $pictures, JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_SLASHES); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- JSON with < > & as escapes. ?></script>
</section>
        <?php
        return (string) ob_get_clean();
    }

    /* ------------------------------------------------------------------
     * The record
     * ------------------------------------------------------------------ */

    /** The address of a race, or of an honor, on this page. The nomination wheel of a film or a person links to it. */
    private static function anchor($race) {
        return 'ceremony-category-' . $race['slug'];
    }

    /** One nominee in an open race: every name with its page, and what the Academy noted. */
    private static function entry($nominee, $id = '') {
        $award = isset($nominee['award']) ? self::linked(array($nominee['award'])) : ''; // An honor has no nominees, so its name stands there and not "Won".
        $html = '<li class="llv-entry' . ($nominee['won'] ? ' is-won' : '') . '"' . ($id === '' ? '' : ' id="' . esc_attr($id) . '"') . '><p class="llv-entry__lead">' . ($nominee['lead'] ? self::linked($nominee['lead']) : $award)
            . ($nominee['won'] && $award === '' ? ' <span class="llv-entry__mark">Won</span>' : '') . '</p>';
        if ($award !== '' && $nominee['lead']) {
            $html .= '<p class="llv-entry__second">' . $award . '</p>';
        }
        if ($nominee['second']) {
            $html .= '<p class="llv-entry__second">' . self::below($nominee['second'], $nominee['for'], $nominee['as']) . '</p>';
        }
        foreach (array('detail', 'citation', 'note') as $key) { // The dance numbers of Dance Direction, the field of a scientific award.
            $html .= $nominee[$key] === '' ? '' : '<p class="llv-entry__note">' . esc_html($nominee[$key]) . '</p>';
        }
        return $html . '</li>';
    }

    /** A line that opens in place. One without a picture is a plain line of text. */
    private static function fold($id, $picture, $label, $lead, $second, $body, $open) {
        $words = '';
        foreach (array('label' => $label, 'lead' => $lead, 'second' => $second) as $part => $text) {
            $words .= $text === '' ? '' : '<span class="llv-fold__' . $part . '">' . esc_html($text) . '</span>';
        }
        return '<details class="llv-fold' . ($picture === '' ? ' is-plain' : '') . '" id="' . esc_attr($id) . '"' . ($open ? ' open' : '') . '><summary class="llv-fold__line">' . $picture
            . '<span class="llv-fold__words">' . $words . '</span></summary><div class="llv-fold__body">' . $body . '</div></details>';
    }

    private static function folds($night) {
        $open = self::wants_all();
        $folds = array();
        foreach ($night['races'] as $race) {
            $won = self::won($race['nominees']);
            $body = '<ul class="llv-fold__list">' . implode('', array_map(array(__CLASS__, 'entry'), $race['nominees'])) . '</ul>'
                . '<a class="llv-link" href="' . esc_url($race['url']) . '">This race in every year</a>';
            $picture = self::plate($won[0]['picture'] ?? '');
            $second = count($won) > 1 ? self::together(count($won)) : self::listed(array_column($won[0]['second'] ?? array(), 'name'));
            $folds[] = self::fold(self::anchor($race), $picture, $race['name'], $won ? self::listed(self::leads($won)) : self::OPEN, $second, $body, $open);
        }
        foreach ($night['honors'] as $group => $honors) {
            $slugs = array_column($honors, 'slug');
            $body = '<ul class="llv-fold__list">';
            foreach ($honors as $index => $honor) {
                // One line holds several awards, so the first of each award carries its address.
                $body .= self::entry($honor, array_search($honor['slug'], $slugs, true) === $index ? self::anchor($honor) : '');
            }
            $body .= '</ul>';
            $given = self::won($honors); // In 1939 the Thalberg award had 7 nominees.
            if ($group === 'science') {
                $folds[] = self::fold('ceremony-science', '', '', self::count(count($given), 'scientific and technical award'), '', $body, $open);
                continue;
            }
            $names = self::leads($given);
            $pictured = array_values(array_filter(array_column($given, 'picture')));
            $folds[] = self::fold('ceremony-honorary', self::plate($pictured[0] ?? ''), 'Honorary awards', self::count(count($given), 'award'), self::listed($names), $body, $open);
        }
        return $folds;
    }

    private static function films($night) {
        $several = '';
        $single = array();
        foreach ($night['films'] as $film) {
            if ($film['nominations'] < 2) {
                $single[] = '<li>' . self::linked(array($film)) . ($film['wins'] ? ' <span class="llv-entry__mark">Won</span>' : '') . '</li>';
                continue;
            }
            $marks = str_repeat('<i class="is-won"></i>', $film['wins']) . str_repeat('<i></i>', $film['nominations'] - $film['wins']);
            $special = $film['special'] === 0 ? '' : ', and ' . ($film['special'] === 1 ? 'a Special Achievement Award' : self::count($film['special'], 'Special Achievement Award'));
            $several .= '<li><a class="llv-film" href="' . esc_url($film['url']) . '">' . self::plate($film['id']) . '<span class="llv-film__words"><span class="llv-film__name">' . esc_html($film['name']) . '</span>'
                . '<span class="llv-film__marks" aria-hidden="true">' . $marks . '</span><span class="llv-film__count">' . esc_html(($film['wins'] ? self::count($film['wins'], 'win') . ' from ' : '') . self::count($film['nominations'], 'nomination') . $special) . '</span>'
                . ($film['won'] ? '<span class="llv-film__won">' . esc_html(self::listed($film['won'])) . '</span>' : '') . '</span></a></li>';
        }
        $html = $several === '' ? '' : '<ul class="llv-films">' . $several . '</ul>';
        return !$single ? $html : $html . self::fold('ceremony-single', '', '', self::count(count($single), 'film') . ' with 1 nomination', '', '<ul class="llv-singles">' . implode('', $single) . '</ul>', false);
    }

    private static function record($night) {
        $folds = self::folds($night);
        $columns = array_chunk($folds, max(1, (int) ceil(count($folds) / 3)));
        $html = '<section class="llv llv-record" data-ledger-record aria-labelledby="llv-record-title"><h2 id="llv-record-title" class="llv-subtitle is-answer">The full record</h2>'
            . '<div class="llv-controls" data-llv-views hidden><div class="llv-tabs" role="group" aria-label="How the record stands">'
            . '<button class="llv-tab" type="button" data-llv-view="races" aria-pressed="true">By race</button><button class="llv-tab" type="button" data-llv-view="films" aria-pressed="false">By film</button></div></div>'
            . '<div class="llv-record__races" data-llv-part="races">';
        foreach ($columns as $column) {
            $html .= '<div class="llv-record__column">' . implode('', $column) . '</div>';
        }
        return $html . '</div><div class="llv-record__films" data-llv-part="films" hidden>' . self::films($night) . '</div></section>';
    }

    /* ------------------------------------------------------------------
     * The rest of the page
     * ------------------------------------------------------------------ */

    private static function heading($night) {
        $plugin = self::plugin();
        return '<div class="llv llv-ceremony__head"><nav class="llv-trail" aria-label="Breadcrumb"><a href="' . esc_url($plugin->get_database_url()) . '">Oscar Ledger</a><a href="' . esc_url($plugin->get_ceremonies_index_url()) . '">All ceremonies</a></nav>'
            . '<h1 class="llv-title">' . esc_html($night['title']) . '</h1><p class="llv-dek">' . esc_html(self::summary($night)) . '</p></div>';
    }

    /** Every year of the ledger in one row. The script beside it brings this year to the middle before the page paints. */
    private static function timeline($night) {
        $html = '';
        foreach (self::years() as $number => $year) {
            $title = self::plugin()->ordinal($number) . ' Academy Awards' . ($year['film'] !== '' ? ': ' . $year['film'] : '');
            $html .= '<li><a class="llv-time__year" href="' . esc_url(self::plugin()->get_ceremony_url($number)) . '" title="' . esc_attr($title) . '"' . ($number === $night['number'] ? ' aria-current="page"' : '') . '><span>' . esc_html($year['year']) . '</span></a></li>';
        }
        return '<nav class="llv llv-time" aria-label="Every ceremony"><ol class="llv-time__row" data-llv-time>' . $html . '</ol>'
            . '<script>(function(row){var now=row.querySelector("[aria-current]");if(now)row.scrollLeft=now.offsetLeft-(row.clientWidth-now.offsetWidth)/2;})(document.currentScript.previousElementSibling);</script></nav>';
    }

    /** The words about this night that were approved in the admin, when there are any. */
    private static function guide($night) {
        $guide = (array) self::plugin()->get_approved_ceremony_writeup($night['number']);
        $body = trim((string) ($guide['body'] ?? ''));
        if ($body === '') {
            return '';
        }
        $headline = trim((string) ($guide['headline'] ?? '')) ?: $night['title'];
        $dek = trim((string) ($guide['dek'] ?? ''));
        return '<section class="llv llv-guide"><h2 class="llv-subtitle is-answer">' . esc_html($headline) . '</h2>'
            . ($dek === '' || stripos($headline, $dek) !== false ? '' : '<p class="llv-dek">' . esc_html($dek) . '</p>') . '<div class="llv-guide__body">' . wp_kses_post(wpautop(esc_html($body))) . '</div></section>';
    }

    /** The films of this night that have a review here. */
    private static function reviews($night) {
        $html = '';
        foreach ($night['films'] as $film) {
            $review = $film['id'] !== '' ? (int) (self::plugin()->get_review_ids_for_title_id($film['id'], 1)[0] ?? 0) : 0;
            $url = $review > 0 ? (string) get_permalink($review) : '';
            if ($url !== '') {
                $html .= '<li class="llv-shelf__item"><a class="llv-shelf__link" href="' . esc_url($url) . '">' . self::plate($film['id']) . '<span class="llv-shelf__name">' . esc_html($film['name']) . '</span></a></li>';
            }
        }
        return $html === '' ? '' : '<section class="llv llv-reviews"><h2 class="llv-subtitle is-answer">Reviewed on Lunara Film</h2><ul class="llv-shelf">' . $html . '</ul></section>';
    }

    /** The year before and the year after, each with its Best Picture, and the ways onward. */
    private static function doors($night) {
        $years = self::years();
        $number = $night['number'];
        $html = '<nav class="llv llv-exits" aria-label="Other ceremonies"><div class="llv-exits__row">';
        foreach (array(-1 => 'The year before', 1 => 'The year after') as $step => $label) {
            $year = $years[$number + $step] ?? null;
            if ($year !== null) {
                $html .= '<a class="llv-exit" href="' . esc_url(self::plugin()->get_ceremony_url($number + $step)) . '">' . self::plate($year['id'])
                    . '<span class="llv-exit__words"><span class="llv-exit__label">' . esc_html($label) . '</span><span class="llv-exit__year">' . esc_html($year['year']) . '</span><span class="llv-exit__film">' . esc_html($year['film']) . '</span></span></a>';
            }
        }
        return $html . '</div><div class="llv-actions">'
            . ($number > AAT_Atlas::last_night() ? '' : '<a class="llv-button" href="' . esc_url(AAT_Ledger_Live::url('play', $number)) . '"><span>Play this ballot</span></a>') // Without a winner there is nothing to guess.
            . '<a class="llv-link" href="' . esc_url(add_query_arg('view', 'table', self::plugin()->get_ceremony_url($number)) . '#ceremony-table') . '">Open as a table</a>'
            . '<a class="llv-link" href="' . esc_url(self::plugin()->get_ceremonies_index_url()) . '">All ceremonies</a></div></nav>';
    }

    private static function table($night) {
        return !self::wants_table() ? '' : '<div class="aat-container aat-hub-page" id="ceremony-table"><div class="aat-hub-section aat-table-shell">'
            . self::plugin()->render_shortcode(array('ceremony' => (string) $night['number'], 'layout' => 'embedded')) . '</div></div>';
    }

    /**
     * The parts of the page in their order, slug => HTML.
     */
    public static function sections($night) {
        return array(
            'heading' => self::heading($night),
            'timeline' => self::timeline($night),
            'table' => self::table($night),
            'stage' => self::stage($night),
            'record' => self::record($night),
            'guide' => self::guide($night),
            'reviews' => self::reviews($night),
            'doors' => self::doors($night),
        );
    }

    /** The whole page for templates/ceremony-page.php. */
    public static function render() {
        $number = self::ceremony();
        $night = $number > 0 ? self::night($number) : array('races' => array());
        if (!$night['races']) {
            return self::missing($number);
        }
        $sections = (array) apply_filters('aat_hub_route_sections', self::sections($night), self::plugin()->get_route_context());
        return '<div class="llv-page llv-ceremony">' . implode('', $sections) . AAT_Ledger_Live::links() . '</div>';
    }

    /** A number the ledger does not hold is a real 404. A known one without rows waits for its import. */
    private static function missing($number) {
        if ($number < 1) {
            global $wp_query;
            if (is_object($wp_query)) {
                $wp_query->set_404();
            }
            status_header(404);
        }
        nocache_headers();
        return '<div class="llv-page llv-ceremony"><section class="llv"><div class="llv-head"><h1 class="llv-title">' . esc_html($number < 1 ? 'This ceremony is not in the ledger' : self::plugin()->ordinal($number) . ' Academy Awards') . '</h1>'
            . '<p class="llv-dek">' . esc_html($number < 1 ? 'The ledger holds every Academy Awards ceremony so far.' : 'The ledger is being updated. Please try again in a few minutes.') . '</p>'
            . '<div class="llv-actions"><a class="llv-button" href="' . esc_url(self::plugin()->get_ceremonies_index_url()) . '">All ceremonies</a></div></div></section>' . AAT_Ledger_Live::links() . '</div>';
    }
}
