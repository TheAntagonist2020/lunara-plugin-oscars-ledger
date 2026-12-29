<?php
/**
 * The page of one race through all its years, /{base}/category/{slug}/.
 *
 * A stage shows one year at a time: a scene from the film that won, the winner, and the other
 * nominees. Below it a row holds a small picture of every winner, and a finger moves it through
 * the years. A wall shows the scenes of all winners at once, one block for each decade, and each
 * block opens the full record of its years in place.
 *
 * All of it is server-rendered with real links, over the answer the public API gives
 * (AAT_Read_API::category_records()). A year has one renderer, year(): it stands in the record
 * of its decade, and the script (assets/js/ledger-category.js) puts a copy of it on the stage.
 */

if (!defined('ABSPATH')) {
    exit;
}

require_once __DIR__ . '/class-aat-record-page.php';

final class AAT_Category_Page extends AAT_Record_Page {

    /** How wide the first scene is painted. It fills its box, so on a computer the height of the screen decides, without the row of winners. A phone with 3 pixels for each point gets 2 of them. */
    const STILL_SIZES = '(max-width: 559px) 66vw, (max-height: 520px) and (min-resolution: 2.5dppx) 42vw, (max-width: 1024px) and (orientation: portrait) 100vw, max(66vw, 178vh - 11.2vw - 96px)';
    // The frames of the small pictures. A phone with 3 pixels for each point gets 2, because nobody sees the third one on a picture of this size.
    const SCENE_SIZES = '(min-resolution: 2.5dppx) and (min-width: 760px) 6vw, (min-resolution: 2.5dppx) 15vw, (min-width: 2400px) 215px, (min-width: 1025px) 9vw, (min-width: 760px) and (orientation: landscape) 9vw, 23vw';
    const FACE_SIZES = '(min-resolution: 2.5dppx) 40px, (min-width: 3334px) 140px, (min-width: 1381px) 3.9vw, 58px';
    const POSTER_SIZES = '(max-width: 559px) 44vw, 48vh'; // A picture in the place of a scene.
    const POSTER_FILE = 780; // So wide is the file of nearly every poster.
    const OTHER_SIZES = '(min-resolution: 2.5dppx) 40px, (orientation: portrait) 12vw, 8.4vh'; // The nominees beside the winner.
    const LIGHTS_MAX = 5; // Names with the most wins, and as many that never won.

    /** The races of these crafts stand first in the row of other races. */
    const KIN = array(
        'directing' => array('picture'), 'actor' => array('actress'), 'actress' => array('actor'),
        'supporting-actor' => array('supporting-actress'), 'supporting-actress' => array('supporting-actor'),
        'original-writing' => array('adapted-writing'), 'adapted-writing' => array('original-writing'),
        'animated' => array('shorts'), 'cinematography' => array('editing', 'design'), 'editing' => array('sound', 'cinematography'),
        'design' => array('costume', 'makeup'), 'costume' => array('design', 'makeup'), 'makeup' => array('costume', 'design'),
        'score' => array('song', 'sound'), 'song' => array('score', 'sound'), 'sound' => array('score', 'editing'),
        'effects' => array('sound', 'cinematography'), 'science' => array('effects', 'sound'),
    );
    /** The Oscar for a film in another language goes to a country, and the ledger prints it as the Academy did that year. */
    const COUNTRIES = 'international-feature-film';
    const COUNTRY_NAMES = array(
        'Federal Republic of Germany' => 'West Germany', 'Federal Republic of Germany - West' => 'West Germany', 'German Federal Republic' => 'West Germany',
        'Union of Soviet Socialist Republics' => 'Soviet Union', 'Bosnia & Herzegovina' => 'Bosnia and Herzegovina',
        'The Former Yugoslav Republic of Macedonia' => 'North Macedonia', 'The Palestinian Territories' => 'Palestine',
    );
    const DOORS_MAX = 14;
    const DOORS_ENDED = 5; // So many of them are races that the Academy ended.
    const DOOR_YEARS = 8;  // A door shows a winner of the last years of its race.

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
        return sanitize_text_field((string) get_query_var('aat_hub')) === 'category';
    }

    /** The name of the race in the ledger ("DIRECTING"), or '' when the ledger does not hold it. */
    public static function canonical() {
        return self::is_request() ? (string) self::plugin()->resolve_category_slug(sanitize_text_field((string) get_query_var('aat_hub_id'))) : '';
    }

    /** ?view=table adds the sortable table. */
    public static function wants_table() {
        return self::asks('view', 'table');
    }

    /** ?history=full opens the record of every decade. Links to it stand on other sites, so it stays. */
    private static function wants_all() {
        return self::asks('history', 'full');
    }

    /* ------------------------------------------------------------------
     * Head and files
     * ------------------------------------------------------------------ */

    public static function enqueue() {
        self::load('category');
    }

    /** The stage is the first thing on the page, so its sheet is never joined to others or loaded late. */
    public static function keep_sheet_in_place($decision, $handle) {
        return (string) $handle === 'aat-ledger-category' ? false : $decision;
    }

    public static function head() {
        $canonical = self::canonical();
        if ($canonical === '') {
            return;
        }
        echo '<link rel="canonical" href="' . esc_url(self::plugin()->get_category_url($canonical)) . '" />' . "\n";
        echo '<meta name="description" content="' . esc_attr(self::description(self::race($canonical))) . '" />' . "\n";
    }

    public static function share_tags($tags) {
        $canonical = self::canonical();
        if ($canonical !== '' && is_array($tags)) {
            $tags['og:description'] = self::description(self::race($canonical));
        }
        return $tags;
    }

    /* ------------------------------------------------------------------
     * The race
     * ------------------------------------------------------------------ */

    /**
     * One race through its years, the newest one first. An award without nominees (an honorary
     * award, or the first awards for a film in another language) is a year of its own, because
     * the Academy gave each of them for another reason. The scientific awards of one year stand
     * together: up to 20 of them were given in one night.
     *
     * The key of a night is its place in the row of the stage. Before an Oscar night each nominee has
     * a place there, so the year before it has the key 5 or 10.
     *
     * @return array slug, name, url, group, face, science, nights, wins, nominations, tallies
     */
    public static function race($canonical) {
        static $races = array(); // The head, the shared link and the page ask for the same race.
        $slug = sanitize_title((string) $canonical);
        $key = $slug . ' ' . implode(' ', AAT_Read_API::data_state());
        if (isset($races[$key])) {
            return $races[$key];
        }
        $rows = array();
        $race = array('slug' => $slug, 'name' => AAT_Read_API::category_name($canonical), 'url' => self::plugin()->get_category_url($canonical), 'group' => '', 'face' => false, 'science' => false, 'given' => true);
        $records = AAT_Read_API::category_records($slug);
        self::prime($records, $records && $records[0]['category']['class'] !== 'SciTech');
        foreach ($records as $record) {
            $category = $record['category'];
            list($race['group']) = AAT_Atlas::place($category['slug'], $category['class']);
            $given = in_array($category['class'], array('Special', 'SciTech'), true) || ($slug === self::COUNTRIES && (int) $record['ceremony'] < self::FIRST_FOREIGN_RACE);
            $nominee = array('year' => (string) $record['year_label'], 'name' => $category['name'], 'given' => $given) + self::nominee($record, $race['group']);
            $rows[(int) $record['ceremony']][] = $slug === self::COUNTRIES && !$given ? self::of_country($nominee, $record['credit']) : $nominee;
            $race['given'] = $race['given'] && $given;
        }
        $race['face'] = in_array($race['group'], self::FACES, true);
        $race['science'] = $race['group'] === 'science';
        $lent = $rows && !$race['science'] ? self::lent(array_merge(...array_values($rows))) : null;
        $nights = array();
        foreach ($rows as $number => $nominees) {
            $nominees = $lent ? array_map($lent, $nominees) : $nominees;
            $won = self::won($nominees);
            $first = $nominees[0];
            // In 1939 the Thalberg award had 7 nominees. They stand beside the first award of that night.
            $others = array_values(array_filter($nominees, function ($nominee) { return !$nominee['won']; }));
            $units = $first['given'] && $won && !$race['science'] ? array_map(function ($winner) { return array($winner); }, $won) : array($won);
            foreach ($units as $index => $winners) {
                $nights[] = array(
                    'ceremony' => $number, 'year' => $first['year'], 'name' => $first['name'], 'given' => $first['given'],
                    'winners' => $winners, 'others' => $index === 0 ? $others : array(),
                );
            }
        }
        $race['nights'] = $nights;
        $race['wins'] = array_sum(array_map(function ($night) { return count($night['winners']); }, $nights));
        $race['nominations'] = array_sum(array_map(function ($night) {
            return count($night['winners']) + count(array_filter($night['others'], function ($nominee) { return $nominee['official']; }));
        }, $nights));
        self::add_stills($race);
        self::add_facts($race);
        self::add_addresses($race);
        $bare = array_filter($race['nights'], function ($night) { return !$night['still'] && self::has_poster($night['winners'][0] ?? array()); });
        $race['posters'] = count($bare) * 4 >= count($race['nights']);
        return $races[$key] = $race;
    }

    /** The picture of this nominee is the poster of a film, not the portrait of a person. */
    private static function has_poster($nominee) {
        return strpos($nominee['picture'] ?? '', 'tt') === 0;
    }

    /**
     * The country counts, also in the light "Italy, 11 wins". For the films of 1956 the row names
     * the producers, and only the printed credit has the country: "Italy; Dino De Laurentiis and
     * Carlo Ponti, Producers".
     */
    private static function of_country($nominee, $credit) {
        $printed = trim((string) strtok(self::plain($credit), ';'));
        $country = self::name(self::COUNTRY_NAMES[$printed] ?? $printed);
        $producers = self::listed(array_column($nominee['people'], 'name'));
        if ($printed !== $producers) {
            $nominee['second'] = array($nominee['won'] ? array('who' => $nominee['people']) + $country : self::name($country['name'] . ' (' . $producers . ')'));
        }
        return array('country' => $country) + $nominee;
    }

    /** Each year has an address on this page. The honors of one night have no order, so one with a scene stands first. */
    private static function add_addresses(&$race) {
        $nights = array();
        foreach ($race['nights'] as $night) {
            $nights[$night['ceremony']][$night['given'] && !$night['still'] ? 1 : 0][] = $night;
        }
        $race['nights'] = array();
        $place = 0;
        foreach ($nights as $number => $parts) {
            foreach (array_merge($parts[0] ?? array(), $parts[1] ?? array()) as $index => $night) {
                $more = $index === 0 ? '' : '-' . ($index + 1);
                $race['nights'][$place] = $night + array('anchor' => 'ceremony-' . $number . $more, 'hash' => substr($night['year'], 0, 4) . $more);
                $place += count($night['turns']) ?: 1;
            }
        }
    }

    /** The year at this place of the row. */
    private static function night_at($race, $place) {
        while (!isset($race['nights'][$place])) {
            $place--; // One of the nominees before an Oscar night.
        }
        return $race['nights'][$place];
    }

    /** The scene of a nominee, for this race. */
    private static function still_for($race, $nominee) {
        $still = array();
        foreach (array_filter(array_column($nominee['films'], 'id')) as $film) {
            $still = $still ?: AAT_Film_Stills::for_race($film, $race['slug'], array_column($nominee['people'], 'id'));
        }
        return $still;
    }

    /**
     * Before an Oscar night nobody stands in front, so the nominees take turns: by name, and those
     * with a scene first.
     *
     * @return array of array(at => index of the nominee, still)
     */
    private static function turns($race, $night) {
        $turns = array(array(), array());
        foreach ($night['winners'] ? array() : self::by_name($night['others']) as $at) {
            $still = self::still_for($race, $night['others'][$at]);
            $turns[$still ? 0 : 1][] = array('at' => $at, 'still' => $still);
        }
        return array_merge(...$turns);
    }

    /**
     * The scene of each year: from the film that won. An award without a film borrows one: the scene that was chosen for
     * it, else one of a film that the person had in the running before, else one of a film that won in the same night. The
     * page names a film that did not win here.
     */
    private static function add_stills(&$race) {
        $ids = $borrowed = array();
        foreach ($race['nights'] as &$night) {
            $night['turns'] = self::turns($race, $night);
            $night['still'] = $night['turns'][0]['still'] ?? array();
            foreach ($night['winners'] as $winner) {
                $night['still'] = $night['still'] ?: self::still_for($race, $winner);
            }
            if ($night['still'] && $race['science']) {
                self::borrow($night, $night['still'], $borrowed);
            }
            foreach ($night['still'] || $race['science'] ? array() : self::without_film($night) as $person) {
                $ids[] = $person;
                self::borrow($night, AAT_Film_Stills::of_award($race['slug'], $night['ceremony'], $person), $borrowed);
            }
        }
        unset($night);
        $films_of = $ids ? AAT_Ledger_Media::films_of(array_values(array_unique($ids))) : array();
        $works = $ids ? self::works_of(array_values(array_unique($ids))) : array();
        foreach ($race['nights'] as &$night) {
            foreach ($night['still'] || $race['science'] ? array() : self::without_film($night) as $person) {
                // An award is for the work before it. Two awards never show the same film when the person has another one.
                $films = array_filter($films_of[$person] ?? array(), function ($film) use ($works, $person, $night) {
                    return ($works[$person][$film]['since'] ?? 0) <= $night['ceremony'];
                });
                foreach (array_merge(array_diff($films, $borrowed), array_intersect($films, $borrowed)) as $film) {
                    $slug = $works[$person][$film]['race'] ?? '';
                    // Only a scene that was chosen for an actor surely shows this actor.
                    self::borrow($night, strpos($slug, 'act') === 0 ? AAT_Film_Stills::of_race($film, $slug, array($person)) : AAT_Film_Stills::for_race($film, $slug, array($person)), $borrowed);
                }
            }
        }
        unset($night);
        $scenes = null;
        foreach ($race['nights'] as &$night) {
            $own = array_filter(array_merge(array_column($night['winners'], 'films'), array_column($night['winners'], 'picture'))); // Then a poster or a portrait stands there.
            if ($night['still'] || !$night['given'] || ($own && !$race['science'])) {
                continue;
            }
            $scenes = $scenes ?? self::scenes_of_nights();
            $films = $scenes[$night['ceremony']] ?? array();
            foreach (array_diff($films, $borrowed) + $films as $slug => $film) {
                self::borrow($night, AAT_Film_Stills::for_race($film, $slug), $borrowed, self::SCENES_OF_A_NIGHT[$slug]);
            }
        }
        unset($night);
        $labels = $borrowed ? self::labels($borrowed) : array();
        foreach ($race['nights'] as &$night) {
            $film = $night['still']['of'] ?? '';
            if ($film !== '') {
                $night['still']['of'] = self::name($labels[$film] ?? '', self::plugin()->build_entity_url_from_id($film), $film);
                foreach ($night['winners'] as $at => $winner) { // The poster in place of a portrait is from the same film as the scene.
                    if (!$winner['films'] && strpos($winner['picture'], 'tt') === 0) {
                        $night['winners'][$at]['picture'] = self::pictured(array($film)) ?: $winner['picture'];
                    }
                }
            }
        }
        unset($night);
        $files = array();
        foreach ($race['nights'] as &$night) {
            $night['still'] = self::keyed($night['still'], $files);
            foreach ($night['turns'] as $at => $turn) {
                $night['turns'][$at]['still'] = self::keyed($turn['still'], $files);
            }
        }
        unset($night);
    }

    /**
     * How the script calls a scene: by its film. Two people of one film can have a scene each, and then the second one
     * gets a number. $files has the scenes of each film on this page.
     */
    private static function keyed($still, &$files) {
        if (!$still) {
            return $still;
        }
        $file = $still['url'] . '#' . $still['attachment'];
        $files[$still['film']] = array_values(array_unique(array_merge($files[$still['film']] ?? array(), array($file))));
        $place = array_search($file, $files[$still['film']], true);
        return array('key' => $still['film'] . ($place ? '-' . ($place + 1) : '')) + $still;
    }

    /** The people who got an award that names no film. */
    private static function without_film($night) {
        $people = array();
        foreach ($night['winners'] as $winner) {
            $people = array_merge($people, $winner['films'] ? array() : array_filter(array_column($winner['people'], 'id')));
        }
        return $people;
    }

    /** Gives a year the scene of a film that did not win there. The first one stays. */
    private static function borrow(&$night, $still, &$borrowed, $race = '') {
        if ($still && empty($night['still']['of'])) {
            $borrowed[] = $still['film'];
            $night['still'] = $still + array('of' => $still['film']) + ($race === '' ? array() : array('race' => $race));
        }
    }

    /**
     * What a person had in the running: the race of each film, and the first night of the film. Acting comes first, because
     * the scene that was chosen for it shows this person.
     *
     * @return array ID => film => array('race' => slug, 'since' => ceremony)
     */
    private static function works_of($ids) {
        global $wpdb;
        $works = array();
        foreach ((array) $wpdb->get_results($wpdb->prepare(
            "SELECT n.entity_id AS id, f.film_entity_id AS film, f.category_slug AS race, f.ceremony FROM {$wpdb->prefix}aat_award_nominees n INNER JOIN {$wpdb->prefix}aat_award_facts f ON f.source_award_id = n.source_award_id
            WHERE n.entity_id IN (" . implode(',', array_fill(0, count($ids), '%s')) . ") AND f.film_entity_id <> '' ORDER BY CASE WHEN f.category_slug LIKE 'act%%' THEN 0 ELSE 1 END, f.winner DESC, f.source_award_id",
            $ids
        ), ARRAY_A) as $row) {
            $work = $works[$row['id']][$row['film']] ?? array('race' => $row['race'], 'since' => (int) $row['ceremony']);
            $works[$row['id']][$row['film']] = array('race' => $work['race'], 'since' => min($work['since'], (int) $row['ceremony']));
        }
        return $works;
    }

    /** One true sentence about each winner, as on the page of the ceremony. */
    private static function add_facts(&$race) {
        $films = $people = array();
        foreach ($race['nights'] as $night) {
            foreach ($night['given'] ? array() : ($night['winners'] ?: $night['others']) as $nominee) {
                $films[] = $nominee['films'][0]['id'] ?? '';
                $people = array_merge($people, array_column($nominee['people'], 'id'));
            }
        }
        $nights = self::tallies('f.film_entity_id', $films);
        $lives = self::tallies('n.entity_id', $people);
        foreach ($race['nights'] as &$night) {
            $past = $tally = array();
            foreach ($night['winners'] ?: $night['others'] as $nominee) {
                foreach (array_filter(array_column($nominee['people'], 'id')) as $id) {
                    foreach ($lives[$id] ?? array() as $ceremony => $counts) {
                        if ($ceremony < $night['ceremony']) {
                            $past[$id] = array(($past[$id][0] ?? 0) + $counts[0], ($past[$id][1] ?? 0) + $counts[1]);
                        }
                    }
                }
                $film = $nominee['films'][0] ?? null;
                if ($film !== null && isset($nights[$film['id']][$night['ceremony']])) {
                    list($nominations, $wins) = $nights[$film['id']][$night['ceremony']];
                    $tally[self::key($film)] = array('nominations' => $nominations, 'wins' => $wins);
                }
            }
            $night['past'] = $past;
            $night['films'] = $tally;
            $night['fact'] = $night['given'] ? '' : self::fact(array('given' => false, 'nominees' => array_merge($night['winners'], $night['others']), 'group' => $race['group']), $night['winners'], $night, $past);
            if ($race['face'] && $night['fact'] !== '' && count($night['winners']) === 1 && count($night['winners'][0]['people']) > 1) {
                $night['fact'] = 'The film: ' . lcfirst($night['fact']); // Below 2 names, "7 wins" could mean the people.
            }
        }
        unset($night);
    }

    /** One true sentence about a nominee, before the night. It says what became of the earlier nominations, because an honorary Oscar is a win too. */
    private static function so_far($race, $night, $nominee) {
        $people = $race['group'] === 'picture' ? array() : preg_grep('/^nm/', array_column($nominee['people'], 'id'));
        if (count($people) === 1 && count($nominee['people']) === 1) {
            list($nominations, $wins) = $night['past'][current($people)] ?? array(0, 0);
            $earlier = self::count($nominations, 'earlier nomination');
            if ($nominations === 0) {
                return 'Nominated for the first time.';
            }
            if ($wins === 0) {
                return $earlier . ($nominations === 1 ? ', which did not win.' : ', none of them won.');
            }
            return self::count($wins, 'earlier win') . ($wins === $nominations ? '' : ' from ' . $earlier) . '.';
        }
        $film = $night['films'][self::key($nominee['films'][0] ?? self::name(''))]['nominations'] ?? 0;
        if ($film < 2) { // Every short film has only one, so there it says nothing.
            return $film === 0 || max(array_column($night['films'], 'nominations')) === 1 ? '' : 'The only nomination of the film this year.';
        }
        return ($nominee['lead'] === $nominee['films'] ? '' : 'The film has ') . self::count($film, 'nomination') . ' this year.';
    }

    /**
     * What films or people did at each ceremony, in the races that have nominees.
     *
     * @return array ID => array(ceremony => array(nominations, wins))
     */
    private static function tallies($column, $ids) {
        global $wpdb;
        $ids = array_values(array_unique(array_filter($ids)));
        if (!$ids) {
            return array();
        }
        $prefix = $wpdb->prefix;
        $marks = implode(',', array_fill(0, count($ids), '%s'));
        $join = strpos($column, 'n.') === 0 ? " INNER JOIN {$prefix}aat_award_nominees n ON n.source_award_id = f.source_award_id" : '';
        $rows = $wpdb->get_results($wpdb->prepare(
            "SELECT $column AS id, f.ceremony, COUNT(DISTINCT f.source_award_id) AS nominations, COUNT(DISTINCT CASE WHEN f.winner = 1 THEN f.source_award_id END) AS wins"
            . " FROM {$prefix}aat_award_facts f INNER JOIN {$prefix}aat_categories c ON c.category_slug = f.category_slug$join"
            . " WHERE $column IN ($marks) AND c.award_class NOT IN ('Special', 'SciTech') AND f.official = 1"
            . " AND NOT (f.category_slug = 'international-feature-film' AND f.ceremony < %d) GROUP BY $column, f.ceremony",
            array_merge($ids, array(self::FIRST_FOREIGN_RACE))
        ), ARRAY_A); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
        $found = array();
        foreach ((array) $rows as $row) {
            $found[(string) $row['id']][(int) $row['ceremony']] = array((int) $row['nominations'], (int) $row['wins']);
        }
        if (strpos($column, 'n.') === 0) {
            return $found;
        }
        // A few rows of the first years name several films, and the fact row holds only the first of them.
        foreach ((array) $wpdb->get_results("SELECT ceremony, film_id, winner, note FROM {$prefix}academy_awards WHERE film_id LIKE '%|%'", ARRAY_A) as $row) { // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
            if (!AAT_Read_API::is_nomination($row)) {
                continue;
            }
            foreach (array_intersect(array_slice(array_map('trim', explode('|', strtolower($row['film_id']))), 1), $ids) as $id) {
                list($nominations, $wins) = $found[$id][(int) $row['ceremony']] ?? array(0, 0);
                $found[$id][(int) $row['ceremony']] = array($nominations + 1, $wins + ((int) $row['winner'] === 1 ? 1 : 0));
            }
        }
        return $found;
    }

    /* ------------------------------------------------------------------
     * Words
     * ------------------------------------------------------------------ */

    /** "1927/28 to 2025" */
    private static function span($race, $won = false) {
        $years = array_column($won ? array_filter($race['nights'], function ($night) { return $night['winners']; }) : $race['nights'], 'year');
        $last = $years[0] ?? '';
        $first = end($years);
        return $first === $last ? (string) $last : $first . ' to ' . $last;
    }

    private static function summary($race) {
        $years = count(array_unique(array_column($race['nights'], 'ceremony')));
        if ($race['given']) {
            return self::count($race['wins'], 'award') . ($years === 1 ? ', given once, for ' : ', ') . self::span($race) . '.';
        }
        if (!$race['wins']) {
            return 'A new Oscar. Its first nominees are from the films of ' . self::span($race) . '.';
        }
        if ($years === 1) {
            return 'Given once so far, for the films of ' . self::span($race) . '.';
        }
        return self::count($race['wins'], 'winner') . ', ' . self::span($race, true) . '.';
    }

    private static function description($race) {
        $words = $race['given']
            ? 'Every ' . $race['name'] . ' of the Oscars, ' . self::span($race) . ': ' . self::count($race['wins'], 'award') . '.'
            : ($race['wins'] ? 'Every winner and nominee of the Oscar' : 'Every nominee of the first Oscar') . ' for ' . $race['name'] . ', ' . self::span($race) . ', with scenes from the films.';
        foreach ($race['science'] ? array() : $race['nights'] as $night) {
            if ($night['winners']) {
                return $words . ' The latest: ' . self::spoken($night) . '.';
            }
        }
        return $words;
    }

    /** "Paul Thomas Anderson, One Battle after Another": who won that year, in one line without links. */
    private static function spoken($night) {
        if (!$night['winners']) {
            return self::OPEN;
        }
        if (count($night['winners']) > 3) {
            return self::count(count($night['winners']), 'award');
        }
        $lines = array();
        foreach ($night['winners'] as $winner) {
            $film = $winner['for'] ?: ($winner['lead'] === $winner['films'] ? array() : $winner['films']);
            $lines[] = self::listed(array_column($winner['lead'], 'name')) . ($film ? ', ' . self::listed(array_column($film, 'name')) : '');
        }
        return implode(' and ', array_unique($lines));
    }

    /* ------------------------------------------------------------------
     * One year
     * ------------------------------------------------------------------ */

    /** The race of that ceremony on the page of the ceremony. */
    private static function night_url($race, $night) {
        return self::plugin()->get_ceremony_url($night['ceremony']) . '#ceremony-category-' . $race['slug'];
    }

    /**
     * One year: the winner, what the Oscar was for, and the other nominees. Its pictures carry
     * only their ID, and the script adds their addresses when the year comes into view. $live
     * prints the addresses, for the first year on the stage. $turn puts one nominee in front,
     * before the night (see turns()).
     */
    private static function year($race, $night, $index, $live = false, $turn = null) {
        $tiles = $race['science'] ? array() : self::tiles($race, $night);
        $first = array_filter($tiles, function ($tile) { return $tile['won']; });
        if ($turn) {
            $first = array($turn['at'] => array('turn' => true) + $tiles[$turn['at']]);
        }
        $others = array_diff_key($tiles, $first);
        $notes = self::shared_notes($others);
        $still = $turn ? $turn['still'] : ($night['winners'] ? $night['still'] : array());
        $winner = reset($first) ?: array('picture' => '', 'films' => array());
        $poster = $still || $race['science'] ? '' : self::poster_of($race, $winner);
        $bare = !$still && $poster === $winner['picture'];
        $front = array();
        foreach ($first as $tile) {
            foreach ($tile['key'] === '' ? array() : array_merge(array($tile), self::partners($race, $tile)) as $face) {
                $front[] = self::tile($face, self::picture($face, true, $live, $bare));
            }
        }
        $class = 'llv-year' . ($bare ? ' is-bare' : '') . (count($others) > 6 ? ' is-many' : '') . ($night['given'] ? ' is-given' : '');
        $scene = $still ? ' data-llv-still="' . esc_attr($still['key']) . '"' : ($poster === '' ? '' : ' data-llv-poster="' . esc_attr($poster) . '"');
        $file = $bare && $poster !== '' ? AAT_Ledger_Media::file_width(AAT_Ledger_Media::for_id($poster)) : 0;
        $scene .= $file > 0 && $file < self::POSTER_FILE ? ' style="--file:' . $file . 'px"' : '';
        $html = '<div class="' . $class . '"' . ($live || $turn ? '' : ' id="' . esc_attr($night['anchor']) . '"') . ' data-llv-year="' . $index . '"' . $scene . '>';
        $html .= '<h3 class="llv-year__number"><a href="' . esc_url(self::night_url($race, $night)) . '"><span class="llv-year__digits">' . esc_html($night['year']) . '</span><span class="llv-year__night">' . esc_html(self::plugin()->ordinal($night['ceremony']) . ' Academy Awards') . '</span></a></h3>';
        $html .= $front ? '<ol class="llv-year__front">' . implode('', $front) . '</ol>' : '';
        $html .= '<div class="llv-year__words">' . self::words($race, $night, $turn ? $first : $night['winners'], $notes, $live && count($race['nights']) > 1 ? '#' . $night['anchor'] : '') . '</div>';
        if ($others) {
            $title = $first ? 'Also nominated' : 'Nominated';
            $at = 0;
            // The year that the page opens with is complete. `set()` in ledger-category.js makes the same changes to every other year that it puts on the stage.
            $html .= '<ol class="llv-year__others" aria-label="' . $title . '"' . ($live ? ' style="--others:' . count(array_filter(array_column($others, 'key'), 'strlen')) . '"' : '') . '>';
            foreach ($others as $tile) {
                if (in_array($tile['note'], $notes, true)) {
                    $tile['note'] = $tile['official'] ? '' : 'Not an official nominee.';
                }
                $html .= self::tile($tile, self::picture($tile, false, $live) . self::other($race, $tile), $live && $tile['key'] !== '' ? ';--at:' . $at++ : '');
            }
            $html .= '</ol>' . ($live ? '<p class="llv-year__also">' . $title . ': ' . self::listed(array_map(array(__CLASS__, 'linked'), array_column($others, 'lead'))) . '</p>' : '');
        }
        foreach ($notes as $note) {
            $html .= '<p class="llv-year__note is-shared">' . esc_html($note) . '</p>';
        }
        return $html . '</div>';
    }

    /** In the first years a long note stands in the rows of all nominees. The record says it once, below them. */
    private static function shared_notes($nominees) {
        $rows = array_count_values(array_column($nominees, 'note'));
        return array_map('strval', array_keys(array_filter($rows, function ($times, $note) { return $times > 1 && strlen((string) $note) > 60; }, ARRAY_FILTER_USE_BOTH)));
    }

    /** The indexes of nominees in the order of their names. */
    private static function by_name($nominees) {
        $order = array_keys($nominees);
        usort($order, function ($a, $b) use ($nominees) {
            return strnatcasecmp(remove_accents($nominees[$a]['lead'][0]['name'] ?? ''), remove_accents($nominees[$b]['lead'][0]['name'] ?? ''));
        });
        return $order;
    }

    /** The nominees of one year as tiles. Side by side they stand by name, which says nothing about the winner. */
    private static function tiles($race, $night) {
        $tiles = array_merge($night['winners'], $night['others']);
        $seen = array();
        foreach (array_flip(self::by_name($tiles)) as $index => $place) {
            $key = $tiles[$index]['picture'];
            $seen[$key] = ($seen[$key] ?? 0) + 1;
            $tiles[$index]['order'] = $place;
            $tiles[$index]['key'] = $key === '' ? '' : $key . ($seen[$key] > 1 ? '-' . $seen[$key] : ''); // Two films of one person are two tiles.
        }
        return $tiles;
    }

    /** Two directors won together: the second one has a picture of their own beside the first. */
    private static function partners($race, $tile) {
        $partners = array();
        foreach ($race['face'] ? array_slice($tile['people'], 1) : array() as $person) {
            if (self::pictured(array($person['id'])) !== '') {
                $partners[] = array('picture' => $person['id'], 'key' => $person['id'], 'lead' => array($person), 'more' => true) + $tile;
            }
        }
        return $partners;
    }

    /** The words of who stands in front are beside the picture. The tile carries them once more, for the moment when all nominees stand side by side. */
    private static function tile($tile, $body, $place = '') {
        $words = '';
        if (($tile['won'] || isset($tile['turn'])) && empty($tile['more'])) {
            $film = self::listed(array_column($tile['for'] ?: $tile['second'], 'name'));
            $words = ' data-llv-name="' . esc_attr(self::listed(array_column($tile['lead'], 'name'))) . '"' . ($film === '' ? '' : ' data-llv-for="' . esc_attr($film) . '"');
        }
        return '<li class="llv-year__tile' . ($tile['won'] ? ' is-won' : '') . (empty($tile['more']) ? '' : ' is-more') . ($tile['key'] === '' ? ' is-plain' : '') . '" style="--order:' . (int) $tile['order'] . $place . '"' . ($tile['key'] === '' ? '' : ' data-llv-tile="' . esc_attr($tile['key']) . '"') . $words . '>' . $body . '</li>';
    }

    /** The picture of a tile. The name beside it is the link that everybody reads, so this one is silent. $bare: it stands in the place of the scene. */
    private static function picture($tile, $won, $live, $bare = false) {
        if ($tile['picture'] === '') {
            return '';
        }
        $url = $tile['lead'][0]['url'] ?? '';
        $open = $url === '' ? '<span class="llv-year__picture">' : '<a class="llv-year__picture" href="' . esc_url($url) . '" tabindex="-1" aria-hidden="true">';
        return $open . '<span class="llv-plate has-image" aria-hidden="true">' . self::large($tile['picture'], $won, $live, $bare) . '</span>' . ($url === '' ? '</span>' : '</a>');
    }

    /** A picture on the stage or in a record. One that waits has no address yet, so nothing loads before its turn. */
    private static function large($id, $won, $live, $bare) {
        $html = '<img class="llv-plate__img" data-llv-picture="' . esc_attr($id) . '" alt="" width="400" height="600"';
        if ($live) {
            $media = AAT_Ledger_Media::for_id($id);
            $file = $won ? AAT_Ledger_Media::large($media) : array('src' => AAT_Ledger_Media::url($media), 'srcset' => AAT_Ledger_Media::tiny($media));
            $html .= $file['srcset'] === '' ? '' : ' srcset="' . esc_attr($file['srcset']) . '" sizes="' . ($bare ? self::POSTER_SIZES : ($won ? '(max-width: 759px) 30vw, 24vh' : self::OTHER_SIZES)) . '"';
            $html .= $won ? ' fetchpriority="high"' : ' loading="lazy"'; // The scene and the winner come first.
            $html .= ' src="' . esc_url($file['src']) . '"';
        }
        return $html . '>';
    }

    /** What the winner is called, what the Oscar was for, and one fact. $notes stand below the other nominees already. Before the night $winners is the nominee in front. */
    private static function words($race, $night, $winners, $notes, $all = '') {
        if (!$winners) {
            return '<p class="llv-year__winner">' . self::OPEN . '</p>';
        }
        if ($race['science']) {
            return self::awards($night, $all) . self::credit($night);
        }
        $winners = array_values($winners);
        $html = $night['winners'] ? '' : '<p class="llv-year__state">Nominated. ' . self::OPEN . '.</p>';
        $fact = $night['winners'] ? $night['fact'] : self::so_far($race, $night, $winners[0]);
        $lead = array_merge(...array_column($winners, 'lead'));
        $second = array_merge(...array_column($winners, 'second'));
        $for = array_merge(...array_column($winners, 'for'));
        if (count($winners) > 1 && $race['face']) {
            // Two people won: each stands with the film of their own.
            foreach ($winners as $winner) {
                $below = self::below($winner['second'], $winner['for'], $winner['as']);
                $html .= '<p class="llv-year__winner">' . self::linked($winner['lead']) . '</p>' . ($below === '' ? '' : '<p class="llv-year__second">' . $below . '</p>');
            }
        } else {
            $names = self::listed(array_column($lead, 'name'));
            $long = mb_strlen($names) > 34 || preg_match('/[^\s\-]{16}/u', $names); // Also one long word, as in “Flashdance...What A Feeling”.
            $html .= '<p class="llv-year__winner' . ($long ? ' is-long' : '') . '">' . self::linked($lead) . '</p>';
            $html .= $second || $for ? '<p class="llv-year__second">' . self::below($second, $for, count($winners) === 1 ? $winners[0]['as'] : '') . '</p>' : '';
        }
        $html .= $fact === '' ? '' : '<p class="llv-year__fact">' . esc_html($fact) . '</p>';
        foreach ($winners as $winner) {
            foreach (array('detail', 'citation', 'note') as $key) {
                // The fact says that it was a tie, and some rows repeat the name.
                $said = ($key === 'note' && ((count($winners) > 1 && stripos($winner[$key], 'a tie') === 0) || self::holds($notes, $winner[$key]))) || $winner[$key] === self::listed(array_column($winner['lead'], 'name'));
                $html .= $winner[$key] === '' || $said ? '' : '<p class="llv-year__note is-' . $key . '">' . esc_html($winner[$key]) . '</p>';
            }
        }
        return $html . ($night['winners'] ? self::credit($night) : '');
    }

    /** One of these notes begins with this one. */
    private static function holds($notes, $note) {
        return $note !== '' && (bool) array_filter($notes, function ($one) use ($note) { return strpos($one, $note) === 0; });
    }

    /** The film of the scene, where the award itself names another one or none. */
    private static function credit($night) {
        $still = $night['still'];
        if (empty($still['of'])) {
            return '';
        }
        $race = empty($still['race']) ? '' : ', which won ' . $still['race'] . ' that night';
        return '<p class="llv-year__scene">The scene is from ' . self::linked(array($still['of'])) . esc_html($race . ($race === '' && preg_match('/[.?!]$/', $still['of']['name']) ? '' : '.')) . '</p>';
    }

    /** The scientific awards of one year. The stage shows the first of them, and there the count is a link to the others: `$all`. */
    private static function awards($night, $all) {
        $many = count($night['winners']) > 2;
        $count = esc_html(self::count(count($night['winners']), 'award'));
        $html = '<p class="llv-year__winner"' . ($many ? ' data-llv-all' : '') . '>' . ($many && $all !== '' ? '<a href="' . esc_attr($all) . '">' . $count . '</a>' : $count) . '</p><ul class="llv-year__awards">';
        foreach ($night['winners'] as $winner) {
            $names = self::linked($winner['lead']) . ($winner['second'] ? ', ' . self::linked($winner['second']) : '');
            $html .= '<li class="llv-year__award">' . ($names === '' ? '' : '<p class="llv-year__name">' . $names . '</p>'); // 2 awards name nobody: they went to all film laboratories, and to all captioners.
            foreach (array('detail', 'citation', 'note') as $key) {
                $html .= $winner[$key] === '' ? '' : '<p class="llv-year__note is-' . $key . '">' . esc_html($winner[$key]) . '</p>';
            }
            $html .= '</li>';
        }
        return $html . '</ul>';
    }

    /** The words of another nominee. The name is a link; what stands below it is a page away. */
    private static function other($race, $tile) {
        $names = function ($list) { return str_replace('/', '/<wbr>', esc_html(self::listed(array_column($list, 'name')))); }; // Victor/Victoria
        $long = function ($list) {
            $wide = self::widest(implode(' ', array_column($list, 'name')));
            return $wide > 4.9 ? ' style="--word:' . $wide . '"' : '';
        };
        $html = '<p class="llv-year__name"' . $long($tile['lead']) . '>' . self::linked($tile['lead']) . '</p>';
        // The people who wrote a song stand only in the record.
        $people = $tile['for'] && $tile['second'] ? '<span class="llv-year__more">' . $names($tile['second']) . ', for </span>' : '';
        $below = $tile['for'] ?: $tile['second'];
        $html .= $below ? '<p class="llv-year__film"' . $long($below) . '>' . $people . $names($below) . '</p>' : '';
        foreach (array('detail', 'citation', 'note') as $key) {
            $html .= $tile[$key] === '' ? '' : '<p class="llv-year__note">' . esc_html($tile[$key]) . '</p>';
        }
        return $html;
    }

    /** How wide the longest word is, for letters of 1 pixel. In the record of a phone its letters get smaller, or its end would go to the next line. */
    private static function widest($text) {
        $wide = 0;
        foreach (preg_split('#[\s/-]+#u', $text) as $word) {
            $wide = max($wide, 0.59 * mb_strlen($word) + 0.36 * preg_match_all('/[mwMW]/', $word) + 0.11 * preg_match_all('/[A-LN-VX-Z]/', $word) - 0.26 * preg_match_all("/[iljftrI'’.,:!]/u", $word));
        }
        return round($wide * 1.02, 1);
    }

    /* ------------------------------------------------------------------
     * Addresses of pictures
     * ------------------------------------------------------------------ */

    /** The scene of the first year. It is the largest picture of the first screen, so it comes before everything else. */
    private static function first_still($still) {
        $set = self::still_set($still);
        $place = AAT_Film_Stills::place($still);
        $sources = array();
        foreach ($set as $width => $url) {
            if ($width >= 780) {
                $sources[] = esc_url($url) . ' ' . $width . 'w';
            }
        }
        return '<img class="llv-stage__still" src="' . esc_url($set[1280] ?? end($set)) . '"' . (count($sources) > 1 ? ' srcset="' . implode(', ', $sources) . '" sizes="' . self::STILL_SIZES . '"' : '') . ' width="1280" height="720" alt="" fetchpriority="high" decoding="async"' . self::out_of_focus($still, $place . '% 32%', $place === 50 ? '' : '--from:' . $place . '%;') . '>';
    }

    /**
     * A year without a scene shows a poster, whole and on its own colors. In a race of people it is the poster of the film,
     * beside the face of the winner. Everywhere else what stands in front already takes this place: the poster, or the
     * portrait of a person whose award names no film.
     */
    private static function poster_of($race, $nominee) {
        return ($race['face'] ? self::pictured(array_filter(array_column($nominee['films'], 'id'))) : '') ?: $nominee['picture'];
    }

    /** The same for the year that the page opens with. `poster()` in ledger-category.js makes it for every other year. */
    private static function first_poster($race, $nominee) {
        $id = self::poster_of($race, $nominee);
        if ($id === '') {
            return '';
        }
        $media = AAT_Ledger_Media::for_id($id);
        $html = '<img class="llv-stage__ground" src="' . esc_url(AAT_Ledger_Media::url($media)) . '" width="200" height="300" alt="">';
        if ($id !== $nominee['picture']) {
            $file = AAT_Ledger_Media::large($media);
            $html .= '<img class="llv-stage__whole" src="' . esc_url($file['src']) . '"' . ($file['srcset'] === '' ? '' : ' srcset="' . esc_attr($file['srcset']) . '" sizes="' . self::POSTER_SIZES . '"') . ' width="400" height="600" alt="" fetchpriority="high">';
        }
        return '<span class="llv-stage__poster">' . $html . '</span>';
    }

    /* ------------------------------------------------------------------
     * The stage
     * ------------------------------------------------------------------ */

    private static function heading($race) {
        $plugin = self::plugin();
        return '<div class="llv-stage__head"><nav class="llv-trail" aria-label="Breadcrumb"><a href="' . esc_url($plugin->get_database_url()) . '">Oscar Ledger</a><a href="' . esc_url($plugin->get_categories_index_url()) . '">All races</a></nav>'
            . '<h1 class="llv-title">' . esc_html($race['name']) . '</h1><p class="llv-dek">' . esc_html(self::summary($race)) . '</p></div>';
    }

    /** The years that have a picture or a scene. Without any, the page has no stage and the record stands open. */
    private static function has_stage($race) {
        foreach ($race['nights'] as $night) {
            if ($night['still'] || ($night['winners'][0]['picture'] ?? $night['others'][0]['picture'] ?? '') !== '') {
                return true;
            }
        }
        return false;
    }

    /** One place in the row of the stage. $nominee stands on its picture: the winner, or a nominee before the night. */
    private static function step($race, $night, $place, $who, $nominee, $still, $more = '') {
        $name = $night['year'] . ': ' . $who;
        $picture = $race['science'] ? '' : ($nominee['picture'] ?? '');
        $slice = $picture !== '' ? self::small($picture, self::FACE_SIZES) : ($still ? self::thumb('llv-plate__img', self::still_set($still), array(300)) : '');
        return '<li class="llv-reel__item"><a class="llv-reel__link" href="#' . esc_attr($night['anchor']) . '" title="' . esc_attr($name) . '" data-llv-go="' . $place . '" data-llv-hash="' . esc_attr($night['hash'] . $more) . '"' . ($place === 0 ? ' aria-current="true"' : '') . '>'
            . self::plate($picture, $slice) . '<span class="llv-reel__year" aria-hidden="true">' . esc_html($night['year']) . '</span><span class="llv-sr">' . esc_html($name) . '</span></a></li>';
    }

    private static function stage($race) {
        if (!self::has_stage($race)) {
            return '<section class="llv llv-stage is-plain">' . self::heading($race) . '</section>';
        }
        $ids = $stills = $colors = $places = $steps = $turns = array();
        foreach ($race['nights'] as $index => $night) {
            foreach ($race['science'] ? array() : array_merge($night['winners'], $night['others']) as $nominee) {
                $ids[] = $nominee['picture'];
            }
            foreach ($night['winners'] ?: $night['others'] as $nominee) {
                $ids = array_merge($ids, array_column(self::partners($race, $nominee), 'picture'));
            }
            foreach ($night['winners'] ? array($night) : $night['turns'] as $turn) {
                $ids[] = $turn['still'] || $race['science'] ? '' : self::poster_of($race, $night['winners'][0] ?? $night['others'][$turn['at']]);
            }
            foreach (array_filter(array_merge(array($night['still']), array_column($night['turns'], 'still'))) as $still) {
                $stills[$still['key']] = self::still_address($still);
                $colors[$still['key']] = AAT_Film_Stills::colors($still);
                $places[$still['key']] = AAT_Film_Stills::place($still);
            }
            foreach ($night['turns'] as $at => $turn) {
                $nominee = $night['others'][$turn['at']];
                $steps[] = self::step($race, $night, $index + $at, self::spoken(array('winners' => array($nominee))) . '. ' . self::OPEN, $nominee, $turn['still'], $at === 0 ? '' : '-' . ($at + 1));
                $turns[] = self::year($race, $night, $index + $at, false, $turn);
            }
            if (!$night['turns']) {
                $steps[] = self::step($race, $night, $index, self::spoken($night), $night['winners'][0] ?? null, $night['still']);
            }
        }
        $first = $race['nights'][0];
        $ahead = $first['winners'][0] ?? $first['others'][$first['turns'][0]['at']];
        $data = self::addresses($ids) + array('tmdb' => self::TMDB, 'wide' => self::wide_pattern(), 'stills' => (object) $stills, 'colors' => (object) array_filter($colors), 'places' => (object) array_diff($places, array(50)));
        ob_start();
        ?>
<section class="llv llv-stage" data-ledger-race aria-label="<?php echo esc_attr($race['name']); ?>, year by year">
    <div class="llv-stage__frame">
        <div class="llv-stage__screen" data-llv-screen aria-hidden="true"><?php echo $first['still'] ? self::first_still($first['still']) : self::first_poster($race, $ahead); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in both. ?></div>
        <div class="llv-stage__inner">
            <?php echo self::heading($race); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in heading(). ?>
            <h2 class="llv-sr">Year by year</h2>
            <div class="llv-stage__scene" data-llv-scene><?php echo self::year($race, $first, 0, true, $first['turns'][0] ?? null); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in year(). ?></div>
        </div>
    </div>
    <?php if (count($steps) > 1) : ?>
    <div class="llv-stage__way" data-llv-way>
        <div class="llv-stage__player" data-llv-player hidden>
            <button class="llv-stage__turn" type="button" data-llv-turn="-1" aria-label="The year after"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M15 5l-7 7 7 7"/></svg></button>
            <button class="llv-button is-quiet" type="button" data-llv-play>Play all years</button>
            <button class="llv-stage__turn" type="button" data-llv-turn="1" aria-label="The year before"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M9 5l7 7-7 7"/></svg></button>
        </div>
        <ol class="llv-reel" data-llv-reel style="--count:<?php echo count($steps); ?>"><?php echo implode('', $steps); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped above. ?></ol>
    </div>
    <?php endif; ?>
    <?php if ($turns) : ?>
    <template data-llv-turns><?php echo implode('', $turns); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in year(). ?></template>
    <?php endif; ?>
    <p class="llv-sr" role="status" data-llv-spoken></p>
    <script type="application/json" data-llv-pictures><?php echo wp_json_encode($data, JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_SLASHES); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- JSON with < > & as escapes. ?></script>
</section>
        <?php
        return (string) ob_get_clean();
    }

    /* ------------------------------------------------------------------
     * The wall
     * ------------------------------------------------------------------ */

    /** The years by decade, the newest first: "2010s" => array(index => night). The address of a decade is as old as the page. */
    private static function decades($race) {
        $decades = array();
        foreach ($race['nights'] as $index => $night) {
            $decades[(intdiv((int) $night['year'], 10) * 10) . 's'][$index] = $night;
        }
        return $decades;
    }

    /**
     * Which years a light shows. A light answers one question about all the winners at once. The
     * light of a person brings the films of that person: also of somebody who never won.
     *
     * @return array of array(label, count, picture, on => indexes, said => HTML, cards => HTML, never => bool)
     */
    private static function lights($race) {
        if ($race['given'] || count($race['nights']) < 8) {
            return array();
        }
        $lights = $names = $also = $first = $only = array();
        $other = $race['group'] === 'picture' ? 'directing' : 'best-picture';
        $winners = self::winning_films($other);
        $with_winner = 0;
        foreach ($race['nights'] as $index => $night) {
            $with_winner += $night['winners'] ? 1 : 0;
            foreach ($night['winners'] as $winner) {
                if (array_intersect(array_filter(array_column($winner['films'], 'id')), $winners[$night['ceremony']] ?? array())) {
                    $also[$index] = $index;
                }
                if (($night['films'][self::key($winner['films'][0] ?? self::name(''))]['nominations'] ?? 0) === 1) {
                    $only[$index] = $index;
                }
            }
            if ($night['fact'] === 'Nominated for the first time.') {
                $first[] = $index;
            }
            $places = array_flip(array_column($night['turns'], 'at')); // Before the night each nominee has a place of their own.
            foreach (array_merge($night['winners'], $night['others']) as $at => $nominee) {
                foreach ($nominee['official'] || $nominee['won'] ? (isset($nominee['country']) ? array($nominee['country']) : $nominee['people']) : array() as $person) {
                    $key = self::key($person);
                    $names[$key] = $names[$key] ?? $person + array('wins' => 0, 'nominations' => 0, 'won' => array(), 'lost' => array());
                    $names[$key]['nominations']++;
                    $names[$key]['wins'] += $nominee['won'] ? 1 : 0;
                    $names[$key][$nominee['won'] ? 'won' : 'lost'][] = array($index + ($places[$at] ?? 0), $nominee);
                }
            }
        }
        $race_name = $other === 'directing' ? 'Best Director' : 'Best Picture';
        $some = function ($years) use ($race) { return count($years) > 1 && count($years) < count($race['nights']); }; // A light on every winner says nothing.
        if ($some($also)) {
            $lights[] = array('label' => 'Also won ' . $race_name, 'count' => count($also), 'on' => array_values($also), 'said' => esc_html(number_format_i18n(count($also)) . ' of ' . number_format_i18n($with_winner) . ' films also won ' . $race_name . '.'));
        }
        if ($some($first) && ($race['face'] || count($first) > 9)) {
            $lights[] = array('label' => 'First nomination, first win', 'count' => count($first), 'on' => $first, 'said' => esc_html(number_format_i18n(count($first)) . ' winners had never been nominated before.'));
        }
        if ($some($only)) {
            $lights[] = array('label' => 'The only nomination of the film', 'count' => count($only), 'on' => array_values($only), 'said' => esc_html('For ' . number_format_i18n(count($only)) . ' of these films, this was the only nomination.'));
        }
        $most = array_filter($names, function ($name) { return $name['wins'] > 1; });
        $never = array_filter($names, function ($name) { return $name['wins'] === 0 && $name['nominations'] > 2; });
        $never = array_diff_key($never, self::won_this_craft($race, array_keys($never)));
        $by = function (...$keys) {
            return function ($a, $b) use ($keys) {
                foreach ($keys as $key) {
                    if ($a[$key] !== $b[$key]) {
                        return $b[$key] <=> $a[$key];
                    }
                }
                return strcasecmp($a['name'], $b['name']);
            };
        };
        uasort($most, $by('wins', 'nominations'));
        uasort($never, $by('nominations'));
        foreach (array_slice($most, 0, self::LIGHTS_MAX) as $name) {
            $lights[] = array('label' => $name['name'], 'count' => $name['wins'], 'unit' => 'wins', 'picture' => self::pictured(array($name['id'])), 'on' => array_values(array_unique(array_column($name['won'], 0))), 'cards' => self::cards($race, $name['won']),
                'said' => self::linked(array($name)) . ' won this race ' . ($name['wins'] === 2 ? 'twice' : number_format_i18n($name['wins']) . ' times') . ', from ' . self::count($name['nominations'], 'nomination') . '.');
        }
        foreach (array_slice($never, 0, self::LIGHTS_MAX) as $name) {
            $lights[] = array('label' => $name['name'], 'count' => $name['nominations'], 'unit' => 'nominations', 'never' => true, 'picture' => self::pictured(array($name['id'])), 'on' => array(), 'cards' => self::cards($race, $name['lost']),
                'said' => self::linked(array($name)) . ' had ' . self::count($name['nominations'], 'nomination') . ' in this race and never won it.');
        }
        return $lights;
    }

    /**
     * Who won the Oscar for this craft in a race of another name, as Robert Surtees did for color
     * and for black and white. For them "never won this race" would be half of the truth.
     *
     * @return array ID => true
     */
    private static function won_this_craft($race, $ids) {
        global $wpdb;
        $ids = array_values(preg_grep('/^[a-z]{2}\d+$/', $ids));
        $races = array_values(array_diff(AAT_Atlas::GROUPS[$race['group']][1] ?? array(), array($race['slug'])));
        if (!$ids || !$races) {
            return array();
        }
        $marks = function ($list) { return implode(',', array_fill(0, count($list), '%s')); };
        // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.PreparedSQLPlaceholders.UnfinishedPrepare
        return array_fill_keys((array) $wpdb->get_col($wpdb->prepare("SELECT DISTINCT n.entity_id FROM {$wpdb->prefix}aat_award_facts f INNER JOIN {$wpdb->prefix}aat_award_nominees n ON n.source_award_id = f.source_award_id"
            . ' WHERE f.winner = 1 AND f.category_slug IN (' . $marks($races) . ') AND n.entity_id IN (' . $marks($ids) . ')', array_merge($races, $ids))), true);
    }

    /**
     * One scene. A year without a still shows a poster or a portrait, and one without a picture its words. Such a picture
     * stands there as a whole: cut to the shape of a scene, a portrait looks like a photo in the place of a scene. Many
     * short films have no still, so their wall has the shape of posters.
     */
    private static function scene($race, $index, $name, $still, $nominee, $large = false, $lost = false) {
        $night = self::night_at($race, $index);
        $picture = $nominee['picture'] ?? '';
        $still = $race['posters'] && self::has_poster($nominee) ? array() : $still;
        $words = '<span class="llv-scene__words"><span class="llv-scene__year">' . esc_html($night['year']) . '</span> <span class="llv-scene__name">' . esc_html($name) . '</span></span>';
        $class = '';
        $img = '';
        if ($still) {
            $img = self::thumb('llv-scene__img', self::still_set($still), $large ? array(780) : array(185, 300), self::SCENE_SIZES);
        } elseif ($picture !== '') {
            $whole = !$race['posters'];
            $class = ' is-upright' . ($whole ? ' is-whole' : '');
            $img = self::thumb('llv-scene__img', self::crops($picture), array(240, 400), self::SCENE_SIZES);
            $img .= $whole && !$large ? str_replace('llv-scene__img', 'llv-scene__ground', $img) : ''; // On the wall it stands on its own colors.
        } else {
            $class = ' is-plain';
        }
        return '<li class="llv-scene' . $class . '"><a class="llv-scene__link" href="' . esc_url(self::night_url($race, $night)) . '" data-llv-scene="' . $index . '"' . ($lost ? ' data-llv-lost' : '') . '>' . $img . $words . '</a></li>';
    }

    /**
     * The films of one person in this race. One that lost has its own scene, not the scene of the film that won. Where TMDB
     * has no frame of it, its poster stands there: the face of this person is on the button already.
     */
    private static function cards($race, $nominees) {
        $html = '';
        foreach ($nominees as list($index, $nominee)) {
            $film = $nominee['films'][0]['id'] ?? '';
            $night = self::night_at($race, $index);
            // An award without a film: the wall has a scene for its year already, from another film of this studio.
            $borrows = $film === '' && $nominee['won'] && count($night['winners']) === 1 && self::has_poster($nominee);
            $still = $borrows ? $night['still'] : AAT_Film_Stills::for_race($film, $race['slug'], array_column($nominee['people'], 'id'));
            $nominee['picture'] = $still || $film === '' ? $nominee['picture'] : (self::pictured(array($film)) ?: $nominee['picture']);
            $html .= self::scene($race, $index, self::listed(array_column($race['face'] ? $nominee['films'] : $nominee['lead'], 'name')), $still, $nominee, true, !$nominee['won']);
        }
        return '<ol>' . $html . '</ol>';
    }

    private static function wall($race) {
        if (count($race['nights']) === 1 && self::has_stage($race)) {
            return ''; // The stage shows the only year.
        }
        $open = self::wants_all() || !self::has_stage($race);
        $what = $race['given'] ? 'award' : 'winner';
        $title = $race['wins'] === 1 ? 'The first ' . $what : ($race['wins'] === 2 ? 'Both ' . $what . 's' : 'All ' . self::count($race['wins'], $what));
        $decades = self::decades($race);
        $lights = self::lights($race);
        $across = max(4, min(10, max(array_map(function ($nights) { return count(array_filter(array_column($nights, 'winners'))); }, $decades))));
        $html = '<section class="llv llv-wall-of' . ($race['posters'] ? ' is-tall' : '') . '" data-ledger-scenes aria-labelledby="llv-scenes-title" style="--across:' . $across . '"><h2 id="llv-scenes-title" class="llv-subtitle is-answer">' . esc_html($title) . '</h2>';
        $group = '';
        if ($lights) {
            $html .= '<div class="llv-lights" data-llv-lights hidden><div class="llv-lights__row" role="group" aria-label="Light up some of the winners">';
            foreach ($lights as $index => $light) {
                $never = !empty($light['never']);
                if ($never && empty($lights[$index - 1]['never'])) {
                    $html .= '<span class="llv-lights__group"><span class="llv-lights__word">Never won this race</span>';
                    $group = '</span>';
                }
                $html .= '<button class="llv-light' . (!empty($light['picture']) ? ' has-face' : '') . '" type="button" aria-pressed="false" data-llv-light="' . esc_attr(implode(' ', $light['on'])) . '">' . self::plate($light['picture'] ?? '', self::small($light['picture'] ?? '', '(min-resolution: 2.5dppx) 40px, 44px'))
                    . '<span class="llv-light__words"><span class="llv-light__label">' . esc_html($light['label']) . '</span><span class="llv-light__count">' . esc_html(number_format_i18n($light['count']) . (isset($light['unit']) ? ' ' . $light['unit'] : '')) . '</span></span>'
                    . '<template>' . $light['said'] . ($light['cards'] ?? '') . '</template></button>';
            }
            $html .= $group . '</div><p class="llv-lights__said" role="status" data-llv-said></p><ol class="llv-lit" data-llv-lit hidden></ol></div>';
        }
        foreach ($decades as $decade => $nights) {
            $id = 'aat-decade-' . $decade;
            $scenes = $record = '';
            foreach ($nights as $index => $night) {
                foreach (array_slice($night['winners'], 0, 1) as $winner) { // The nominees of a night to come stand on the stage.
                    $winner['picture'] = self::poster_of($race, $winner);
                    $scenes .= self::scene($race, $index, self::spoken($night), $night['still'], $winner);
                }
                $record .= self::year($race, $night, $index);
            }
            $html .= '<div class="llv-decade llv-later" id="' . esc_attr($id) . '"><div class="llv-decade__row"><div class="llv-decade__label"><button class="llv-decade__open" type="button" aria-expanded="' . ($open ? 'true' : 'false') . '" aria-controls="' . esc_attr($id . '-record') . '"><span class="llv-decade__name">' . esc_html($decade) . '</span><span class="llv-decade__hint">' . ($race['given'] ? 'Every award' : 'All nominees') . '</span></button></div>' . ($scenes === '' ? '' : '<ol class="llv-decade__scenes">' . $scenes . '</ol>') . '</div>'
                . '<div class="llv-decade__record" id="' . esc_attr($id . '-record') . '"' . ($open ? '' : ' hidden="until-found"') . '>' . $record . '</div></div>';
        }
        return $html . '</section>';
    }

    /* ------------------------------------------------------------------
     * The rest of the page
     * ------------------------------------------------------------------ */

    /** The films of this race that have a review here, the newest first. */
    private static function reviews($race) {
        $films = array();
        foreach ($race['science'] ? array() : $race['nights'] as $night) {
            foreach (array_merge($night['winners'], $night['others']) as $nominee) {
                foreach ($nominee['films'] as $film) {
                    if ($film['id'] !== '') {
                        $films[$film['id']] = $films[$film['id']] ?? $film + array('won' => false);
                        $films[$film['id']]['won'] = $films[$film['id']]['won'] || $nominee['won'];
                    }
                }
            }
        }
        if (!$films) {
            return '';
        }
        $found = self::reviewed(array_keys($films));
        $html = '';
        foreach (array_intersect_key($films, $found) as $id => $film) {
            $url = (string) get_permalink($found[$id]);
            if ($url !== '') {
                $html .= '<li class="llv-shelf__item"><a class="llv-shelf__link" href="' . esc_url($url) . '">' . self::plate($id) . '<span class="llv-shelf__name">' . esc_html($film['name']) . '</span>' . ($film['won'] ? '<span class="llv-shelf__mark">Won</span>' : '') . '</a></li>';
            }
        }
        return $html === '' ? '' : '<section class="llv llv-reviews llv-later"><h2 class="llv-subtitle is-answer">Reviewed on Lunara Film</h2><ul class="llv-shelf">' . $html . '</ul></section>';
    }

    /**
     * Ways to other races, each with a scene of a film that won it. One film often wins many races of
     * a year, so a race shows its newest winner that has no place on this page yet: no scene comes
     * twice, also not one from the years above. The nearest crafts come first, and the races that the
     * Academy ended come last. A page without a race has the races of today, and its scenes are the
     * first thing to see.
     */
    private static function doors($race = array('slug' => '', 'group' => '', 'nights' => array())) {
        global $wpdb;
        $prefix = $wpdb->prefix;
        $rows = $wpdb->get_results($wpdb->prepare(
            "SELECT f.category_slug AS slug, f.ceremony, f.year_label AS year, f.film_entity_id AS film, f.primary_entity_id AS who, e.label AS title, c.canonical_category AS canonical, c.award_class AS class, l.ceremony AS last FROM {$prefix}aat_award_facts f"
            . " INNER JOIN (SELECT category_slug, MAX(ceremony) AS ceremony FROM {$prefix}aat_award_facts WHERE winner = 1 AND film_entity_id <> '' GROUP BY category_slug) l ON l.category_slug = f.category_slug AND f.ceremony > l.ceremony - %d"
            . " INNER JOIN {$prefix}aat_categories c ON c.category_slug = f.category_slug INNER JOIN {$prefix}aat_entities e ON e.entity_id = f.film_entity_id"
            . " WHERE f.winner = 1 AND c.award_class NOT IN ('Special', 'SciTech') ORDER BY f.ceremony DESC, f.source_award_id ASC",
            self::DOOR_YEARS
        ), ARRAY_A); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
        $races = array();
        $family = array_merge(array($race['group']), self::KIN[$race['group']] ?? array());
        $newest = max(array_merge(array(0), array_map('intval', array_column((array) $rows, 'last'))));
        foreach ((array) $rows as $row) {
            list($group, $place) = AAT_Atlas::place($row['slug'], $row['class']);
            $lives = (int) $row['last'] === $newest;
            if ($row['slug'] !== $race['slug'] && ($lives || $group === $race['group'])) {
                $kin = $lives ? array_search($group, $family, true) : false;
                $place = $kin === false ? $place + ($lives ? 100000 : 200000) : $place % 100 + 100 * $kin;
                $races[$row['slug']] = $races[$row['slug']] ?? array('place' => $place, 'lives' => $lives, 'films' => array());
                $races[$row['slug']]['films'][] = $row;
            }
        }
        uasort($races, function ($a, $b) { return $a['place'] <=> $b['place']; });
        $ended = min(self::DOORS_ENDED, count(array_filter($races, function ($door) { return !$door['lives']; })));
        $left = array(1 => self::DOORS_MAX - $ended, 0 => $ended);
        $file = function ($still) { return $still['url'] . '#' . $still['attachment']; };
        $above = array_filter(array_merge(array_column($race['nights'], 'still'), array_column($race['nights'][0]['turns'] ?? array(), 'still')));
        $shown = array_fill_keys(array_merge(array($race['nights'][0]['still']['film'] ?? ''), array_map($file, $above)), true);
        $html = '';
        foreach ($races as $door) {
            if ($left[(int) $door['lives']]-- <= 0) {
                continue;
            }
            $scenes = array();
            foreach ($door['films'] as $one) {
                $still = AAT_Film_Stills::for_race($one['film'], $one['slug'], array($one['who']));
                foreach ($still ? array($still, AAT_Film_Stills::frame($one['film']) ?: $still) : array() as $still) {
                    $scenes[] = array((int) isset($shown[$one['film']]) + 2 * (int) isset($shown[$file($still)]), count($scenes), $one, $still);
                }
            }
            if (!$scenes) {
                continue;
            }
            list(, , $film, $still) = min($scenes); // A new film with a new scene is best, and the same scene again is the last choice.
            $shown[$film['film']] = $shown[$file($still)] = true;
            $html .= '<li class="llv-onward__item"><a class="llv-onward__link" href="' . esc_url(self::plugin()->get_category_url($film['canonical'])) . '">' . self::thumb('llv-onward__img', self::still_set($still), array(300, 500, 780), self::DOOR_SIZES)
                . '<span class="llv-onward__race">' . esc_html(AAT_Read_API::category_name($film['canonical'])) . '</span><span class="llv-onward__film">' . esc_html(self::plain($film['title']) . ', ' . $film['year']) . '</span></a></li>';
        }
        $table = $race['slug'] === '' ? '' : '<a class="llv-link" href="' . esc_url(add_query_arg('view', 'table', $race['url']) . '#category-table') . '">Open as a table</a>';
        return '<nav class="llv llv-onward' . ($table === '' ? '' : ' llv-later') . '" aria-label="Other races">' . ($html === '' ? '' : '<h2 class="llv-subtitle is-answer">Other races</h2><ul class="llv-onward__row">' . $html . '</ul>')
            . '<div class="llv-actions"><a class="llv-button" href="' . esc_url(self::plugin()->get_categories_index_url()) . '"><span>All races</span></a>'
            . $table . '<a class="llv-link" href="' . esc_url(self::plugin()->get_ceremonies_index_url()) . '">All ceremonies</a></div></nav>';
    }

    private static function table($canonical) {
        return !self::wants_table() ? '' : '<div class="aat-container aat-hub-page" id="category-table"><div class="aat-hub-section aat-table-shell">'
            . self::plugin()->render_shortcode(array('category' => $canonical, 'layout' => 'embedded')) . '</div></div>';
    }

    /**
     * The parts of the page in their order, slug => HTML.
     */
    public static function sections($race, $canonical) {
        return array(
            'stage' => self::stage($race),
            'table' => self::table($canonical),
            'wall' => self::wall($race),
            'reviews' => self::reviews($race),
            'doors' => self::doors($race),
        );
    }

    /** The whole page for templates/hub-page.php. */
    public static function render() {
        $canonical = self::canonical();
        $race = $canonical === '' ? array('nights' => array()) : self::race($canonical);
        if (!$race['nights']) {
            return self::missing($canonical);
        }
        $sections = (array) apply_filters('aat_hub_route_sections', self::sections($race, $canonical), self::plugin()->get_route_context());
        return '<div class="llv-page llv-category">' . implode('', $sections) . AAT_Ledger_Live::links() . '</div>';
    }

    /** A race the ledger does not hold is a real 404. A known one without rows waits for its import. Both show the way to the other races. */
    private static function missing($canonical) {
        if ($canonical === '') {
            global $wp_query;
            if (is_object($wp_query)) {
                $wp_query->set_404();
            }
            status_header(404);
        }
        nocache_headers();
        return '<div class="llv-page llv-category"><section class="llv"><div class="llv-head"><h1 class="llv-title">' . esc_html($canonical === '' ? 'This race is not in the ledger' : AAT_Read_API::category_name($canonical)) . '</h1>'
            . '<p class="llv-dek">' . esc_html($canonical === '' ? 'The ledger holds every race of the Academy Awards so far.' : 'The ledger is being updated. Please try again in a few minutes.') . '</p>'
            . '</div></section>' . self::doors() . AAT_Ledger_Live::links() . '</div>';
    }
}
