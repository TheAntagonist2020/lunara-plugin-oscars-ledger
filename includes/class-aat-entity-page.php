<?php
/**
 * The page of one film, person or company: /{base}/title/tt…/, /name/nm…/ and /company/co…/.
 *
 * One stage shows one nomination at a time: a large scene, the words beside it, and all nominees
 * of that race. Below the scene stands a strip with one slice for each nomination. What won is in
 * color and has a gold bar, and a finger moves through the strip as through a film. A film with
 * scenes of its own for its races (data/film-scenes.php) shows the dress for Costume Design and
 * the ship for Visual Effects. A person has the scene of each film, in the order of the years.
 *
 * Two of three pages have only one nomination. There the race stands in the place of the strip.
 *
 * All of it is server-rendered with real links, over the answers of the public API
 * (AAT_Read_API::entity_records() and race_records()). The script (assets/js/ledger-entity.js)
 * turns from one nomination to the next and loads the pictures of each when its turn comes.
 */

if (!defined('ABSPATH')) {
    exit;
}

require_once __DIR__ . '/class-aat-record-page.php';

final class AAT_Entity_Page extends AAT_Record_Page {

    const KINDS = array('title' => 'film', 'name' => 'person', 'company' => 'company');
    const LETTERS = array('film' => 'tt', 'person' => 'nm', 'company' => 'co'); // The start of an ID.
    const FACES_MAX = 4;     // Beside the words of one nomination.
    const BRIEF = 200;       // Longer texts of the Academy stand below the strip.
    const START = 170;       // So much of a longer citation stands beside the scene.
    const STOP = '[^.\s]{3}(?<!Bros|Inc|Corp|Dept|Blvd|Ltd)[.!?]["\x{201D})]?(?=\s+["\x{201C}(]?\p{Lu})'; // The end of a sentence, not of "Mr." or "Warner Bros."
    const MANY = 25;         // So many slices leave no room for a word below each of them.
    const FEW = 6;           // Fewer slices than this do not fill the width. They keep the form of their pictures.
    const PEOPLE_MAX = 24;   // Faces in the band below the stage.
    const RIVALS_MAX = 8;    // People who stood in the same races, face to face.
    const PARTNERS_MAX = 12; // People of the same films.
    const PICKS_MAX = 3;     // Predictions of this site.
    const FACTS_MAX = 2;     // Facts of this site.
    const FACT_MAX = 260;    // A longer fact shows its title.

    /** Whom the last link of a page connects it to. */
    const FAR = array('nm0000008' => 'Marlon Brando', 'nm0000031' => 'Katharine Hepburn', 'tt0034583' => 'Casablanca', 'nm0000229' => 'Steven Spielberg', 'tt0068646' => 'The Godfather', 'nm0000370' => 'Walt Disney', 'tt6751668' => 'Parasite');

    /** Races as the label below a slice, where the short name says enough. */
    const SHORT = array('Best Director' => 'Director', 'Best Actor' => 'Actor', 'Best Actress' => 'Actress', 'Best Supporting Actor' => 'Supporting Actor', 'Best Supporting Actress' => 'Supporting Actress', 'International Feature Film' => 'International Film', 'Animated Feature Film' => 'Animated Film');

    public static function init() {
        add_filter('css_do_concat', array(__CLASS__, 'keep_sheet_in_place'), 10, 2);
        add_filter('jetpack_boost_async_style', array(__CLASS__, 'keep_sheet_in_place'), 10, 2);
        add_filter('pre_get_document_title', array(__CLASS__, 'document_title'), 21);
        add_action('wp_head', array(__CLASS__, 'head'), 2);
        add_filter('jetpack_open_graph_tags', array(__CLASS__, 'share_tags'), 40);
    }

    /* ------------------------------------------------------------------
     * The request
     * ------------------------------------------------------------------ */

    /** @return array array(kind, ID) of the page that somebody asks for. */
    private static function asked() {
        return array(self::KINDS[sanitize_text_field((string) get_query_var('aat_entity'))] ?? '', strtolower(trim(sanitize_text_field((string) get_query_var('aat_entity_id')))));
    }

    /** The page of this request, or array() when the ledger does not hold it. */
    private static function mine() {
        list($kind, $id) = self::asked();
        $page = $kind !== '' && strpos($id, self::LETTERS[$kind]) === 0 ? self::page($kind, $id) : array();
        return $page && $page['noms'] ? $page : array();
    }

    /* ------------------------------------------------------------------
     * Head and files
     * ------------------------------------------------------------------ */

    public static function enqueue() {
        self::load('entity');
    }

    /** The stage is the first thing on the page, so its sheet is never joined to others or loaded late. */
    public static function keep_sheet_in_place($decision, $handle) {
        return (string) $handle === 'aat-ledger-entity' ? false : $decision;
    }

    /** The title in the browser has the spelling of the page: "Daniel Day-Lewis", not "Daniel Day Lewis". */
    public static function document_title($title) {
        $page = self::mine();
        return $page ? $page['name'] . ' at the Oscars: ' . self::numbers($page) . ' - LUNARA FILM' : $title;
    }

    public static function head() {
        $page = self::mine();
        if (!$page) {
            return;
        }
        echo '<link rel="canonical" href="' . esc_url(self::plugin()->build_entity_url_from_id($page['id'])) . '" />' . "\n";
        echo '<meta name="description" content="' . esc_attr(self::summary($page)) . '" />' . "\n";
    }

    public static function share_tags($tags) {
        $page = is_array($tags) ? self::mine() : array();
        if ($page) {
            $tags['og:title'] = $page['name'] . ' at the Oscars';
            $tags['og:description'] = self::summary($page);
        }
        return $tags;
    }

    /** "11 wins, 14 nominations", where the word Oscars stands before it. */
    private static function numbers($page) {
        if ($page['given'] > 0 && $page['given'] >= $page['count']) {
            return self::count($page['given'], 'award');
        }
        return implode(', ', array_filter(array($page['wins'] ? self::count($page['wins'], 'win') : '', $page['count'] ? self::count($page['count'], 'nomination') : ''))) ?: 'considered, but not nominated';
    }

    /** "Titanic at the Oscars: 11 wins, 14 nominations at the 70th Academy Awards. Won: Best Picture, Best Director and 9 others." */
    private static function summary($page) {
        $first = $page['noms'][0];
        $last = end($page['noms']);
        $won = array_filter($page['noms'], function ($nom) { return $nom['won']; });
        $asked = array_filter($page['noms'], function ($nom) { return $nom['mine']['official']; });
        $names = array();
        foreach ($won ?: ($asked ?: $page['noms']) as $nom) {
            $names[] = $page['kind'] === 'film' || !$nom['mine']['films'] ? $nom['race'] : $nom['race'] . ' for ' . self::listed(array_column($nom['mine']['films'], 'name'));
        }
        $names = array_values(array_unique($names));
        $more = count($names) - 4;
        $names = self::listed($more > 1 ? array_merge(array_slice($names, 0, 4), array(self::count($more, 'other'))) : $names);
        return $page['name'] . ' at the Oscars: ' . self::numbers($page)
            . ($first['ceremony'] === $last['ceremony'] ? ' at the ' . self::plugin()->ordinal($first['ceremony']) . ' Academy Awards' : ', ' . $first['year'] . ' to ' . $last['year'])
            . '. ' . ($won ? 'Won: ' : ($asked ? 'Nominated: ' : 'Considered: ')) . $names . self::stop($names);
    }

    /* ------------------------------------------------------------------
     * One film, person or company
     * ------------------------------------------------------------------ */

    /**
     * @return array kind, id, name, noms (see nomination()), wins, count, given, first (the one that opens the stage), one (all of them show the same still)
     */
    public static function page($kind, $id) {
        static $pages = array(); // The head, the shared link and the page ask for the same one.
        $key = $id . ' ' . self::plugin()->get_dataset_stamp();
        if (isset($pages[$key])) {
            return $pages[$key];
        }
        $records = AAT_Read_API::entity_records($id);
        $page = array('kind' => $kind, 'id' => $id, 'name' => '', 'noms' => array(), 'wins' => 0, 'count' => 0, 'given' => 0, 'first' => 0, 'one' => false);
        if (!$records) {
            return $page;
        }
        $name = self::plugin()->get_entity_display_name(array_search($kind, self::KINDS, true), $id);
        $page['name'] = $kind === 'person' ? self::name_used_most($records, $id) : '';
        $page['name'] = $page['name'] ?: ($kind === 'film' ? self::plain($name) : preg_replace('/^the /', '', self::person($name))); // "the National Carbon Company"
        $asks = array_filter($records, function ($record) { return !self::is_given($record); });
        $races = AAT_Read_API::race_records(array_map(function ($record) { return array($record['ceremony'], $record['category']['slug']); }, $asks));
        self::prime(array_merge($records, ...array_values($races)));
        foreach ($records as $record) {
            $page['noms'][] = self::nomination($record, $races[$record['ceremony'] . '/' . $record['category']['slug']] ?? array(), $kind, $id);
            $page['wins'] += $record['winner'] ? 1 : 0;
            $page['count'] += $record['official'] ? 1 : 0;
            $page['given'] += self::is_given($record) ? 1 : 0;
        }
        if ($kind === 'film') {
            // The races of one night stand in the order of the ceremony page. Some films came back in a later year.
            usort($page['noms'], function ($a, $b) { return array($a['ceremony'], $a['place']) <=> array($b['ceremony'], $b['place']); });
        }
        self::add_scenes($page);
        self::add_anchors($page);
        return $pages[$key] = $page;
    }

    /**
     * A film opens with Best Picture and a person with the first win, but a race that is still open comes before them. An award that borrows its scene comes last.
     * An actor opens with a scene that was chosen for the race, also before a win: the frame of a film can show somebody else.
     */
    private static function set_first(&$page) {
        $best = 0;
        foreach ($page['noms'] as $index => $nom) {
            $rank = ($nom['scene'] !== '' && !$nom['of'] ? 32 : 0) + ($nom['poster'] !== '' ? 16 : 0) + ($page['kind'] === 'film' && $nom['slug'] === 'best-picture' ? 4 : 0) + ($nom['open'] ? 4 : 0) + ($nom['won'] ? 3 : ($nom['mine']['official'] ? 1 : 0))
                - ($page['kind'] === 'person' && $nom['scene'] === $nom['film'] && strpos($nom['slug'], 'act') === 0 && !$nom['open'] ? 4 : 0);
            if ($rank > $best) {
                $page['first'] = $index;
                $best = $rank;
            }
        }
    }

    /** The Academy wrote "Daniel Day Lewis" one time and "Daniel Day-Lewis" 5 times: the page takes the usual one, and the newest of two that are equal. */
    private static function name_used_most($records, $id) {
        $names = array();
        foreach ($records as $record) {
            foreach ($record['nominees'] as $slot) {
                $name = $slot['ids'] === array($id) ? self::plain($slot['name']) : '';
                if ($name !== '' && $name !== mb_strtoupper($name) && $name === self::person($name)) {
                    $names[$name] = ($names[$name] ?? 0) + 1;
                }
            }
        }
        $most = array_keys($names, $names ? max($names) : 0, true);
        return (string) end($most);
    }

    /** An award without nominees: honorary and scientific ones, and the first ones for a film in another language. */
    private static function is_given($record) {
        return in_array($record['category']['class'], array('Special', 'SciTech'), true)
            || ($record['category']['slug'] === 'international-feature-film' && (int) $record['ceremony'] < self::FIRST_FOREIGN_RACE);
    }

    /** One row of the ledger, and the other nominees of its race: the winner first. */
    private static function nomination($record, $race, $kind, $id) {
        $category = $record['category'];
        list($group, $place) = AAT_Atlas::place($category['slug'], $category['class']);
        $mine = self::nominee($record, $group);
        $rivals = array();
        foreach ($race as $other) {
            if ($other['id'] !== $record['id']) {
                $rivals[] = self::nominee($other, $group);
            }
        }
        usort($rivals, function ($a, $b) { return $b['won'] <=> $a['won']; });
        $given = self::is_given($record);
        return array(
            'open' => !$given && !$mine['won'] && $rivals && !$rivals[0]['won'], // The weeks between the nominations and the night: nobody has won or lost.
            'ceremony' => (int) $record['ceremony'], 'year' => (string) $record['year_label'],
            'race' => self::called($category['name']), 'slug' => $category['slug'], 'group' => $group, 'place' => $place,
            'given' => $given, 'won' => $mine['won'], 'mine' => $mine, 'rivals' => $rivals,
            'film' => $kind === 'film' ? $id : (string) (array_values(array_filter(array_column($mine['films'], 'id')))[0] ?? ''), // Some of the first nominations name 3 films.
            'scene' => '', 'poster' => '', 'of' => null, 'anchor' => '',
        );
    }

    /**
     * The scene of each nomination: the one chosen for that race of the film, else the still of
     * the film, else its poster. An award that names no film shows the scene that was chosen for it
     * (data/award-scenes.php), else a film that the same person was nominated for in the years before,
     * else a film that won in the same night. The page says which one it is. A film of which no picture
     * exists borrows only from the films of the same page.
     */
    private static function add_scenes(&$page) {
        $films = array();
        foreach ($page['noms'] as $nom) {
            $films = array_merge($films, array_column($nom['mine']['films'], 'id'), ...array_map(function ($rival) { return array_column($rival['films'], 'id'); }, $nom['rivals']));
        }
        $page['stills'] = AAT_Film_Stills::frames(array_values(array_filter($films)));
        $nights = null;
        foreach ($page['noms'] as &$nom) {
            $people = array_column($nom['mine']['people'], 'id');
            if ($page['kind'] !== 'film' && count($nom['mine']['films']) > 1) { // The film with a chosen scene stands for all of them, else one with a still.
                $best = -1;
                foreach (array_filter(array_column($nom['mine']['films'], 'id')) as $film) {
                    $rank = AAT_Film_Stills::of_race($film, $nom['slug'], $people) ? 2 : (isset($page['stills'][$film]) ? 1 : 0);
                    list($best, $nom['film']) = $rank > $best ? array($rank, $film) : array($best, $nom['film']);
                }
            }
            $own = AAT_Film_Stills::of_race($nom['film'], $nom['slug'], array_merge($people, array(AAT_Film_Stills::song(self::song($nom)))), $page['kind'] === 'film');
            if ($own) {
                $nom['scene'] = strrchr($own['url'], '/'); // The name of the picture, so 2 races with one scene are one.
                $page['stills'][$nom['scene']] = $own;
            } elseif (isset($page['stills'][$nom['film']]) && !AAT_Film_Stills::poster_instead($nom['film'], $nom['slug'])) {
                $nom['scene'] = $nom['film'];
            } elseif (self::pictured(array($nom['film'])) !== '') {
                $nom['poster'] = $nom['film']; // The whole poster stands there: upright(). On the page of a film it stays for all races without a scene.
            } elseif ($page['kind'] === 'film') {
                continue; // The words stand alone.
            } else {
                $still = array();
                foreach ($nom['film'] === '' ? array_unique(array_merge(array($page['id']), $people)) : array() as $id) {
                    $still = $still ?: AAT_Film_Stills::of_award($nom['slug'], $nom['ceremony'], $id);
                }
                $own = '';
                foreach ($page['noms'] as $other) {
                    $own = isset($page['stills'][$other['film']]) && ($own === '' || $other['ceremony'] <= $nom['ceremony']) ? $other['film'] : $own;
                }
                $still = $still ?: ($own !== '' ? $page['stills'][$own] : (current(AAT_Film_Stills::frames(AAT_Ledger_Media::films_of(array($page['id']))[$page['id']] ?? array())) ?: array()));
                if ($still) {
                    self::lend($page, $nom, $still);
                    continue;
                }
                if ($nom['film'] !== '') {
                    continue; // The words stand alone.
                }
                $nights = $nights ?? self::scenes_of_nights();
                foreach ($nights[$nom['ceremony']] ?? array() as $race => $film) {
                    $still = $nom['scene'] === '' ? AAT_Film_Stills::for_race($film, $race) : array();
                    if ($still) {
                        self::lend($page, $nom, $still, self::SCENES_OF_A_NIGHT[$race]);
                    }
                }
            }
        }
        unset($nom);
        self::set_first($page);
        self::spread($page);
        foreach ($page['kind'] === 'person' ? $page['noms'] : array() as $nom) { // The scene shows this person: aside().
            if ($nom['scene'] !== '' && strncmp($nom['slug'], 'act', 3) === 0) {
                $page['stills'][$nom['scene']]['face'] = true;
            }
        }
        $page['one'] = count(array_unique(array_column($page['noms'], 'scene'))) === 1;
        $lent = array_filter(array_column($page['noms'], 'of'));
        $labels = $lent ? self::labels(array_column($lent, 'film')) : array();
        foreach ($page['noms'] as &$nom) {
            if ($nom['of']) {
                $nom['of'] += self::name($labels[$nom['of']['film']] ?? '', self::plugin()->build_entity_url_from_id($nom['of']['film']), $nom['of']['film']);
            }
        }
        unset($nom);
    }

    /**
     * A film with 12 nominations and 3 scenes would show the frame of the film 10 times side by side. So a race without a
     * scene of its own takes the scene of this page that stands farthest away. Best Picture keeps the frame of the film. So does
     * a race for acting, but not beside itself: then it takes a scene that was not chosen for another nominee. The first scene stays.
     */
    private static function spread(&$page) {
        $noms = array_column($page['noms'], null);
        $free = $acting = $faces = array();
        foreach ($page['kind'] === 'film' ? $noms : array() as $at => $nom) {
            $act = strpos($nom['slug'], 'act') === 0;
            if ($nom['scene'] !== $page['id']) {
                $faces[] = $act ? $nom['scene'] : '';
            } elseif ($nom['slug'] !== 'best-picture' && (!$act || $at !== $page['first'])) {
                $act ? $acting[$at] = true : $free[$at] = true;
            }
        }
        $files = array(); // The scenes of this page. The frame of the film can be the scene of a race too: that is one picture.
        foreach ($free || $acting ? array_merge(array($page['id']), array_filter(array_column($noms, 'scene'))) : array() as $scene) {
            $files[$scene] = $page['stills'][$scene]['url'] ?: $scene;
        }
        $there = array_map(function ($nom) use ($files) { return $files[$nom['scene']] ?? ''; }, array_diff_key($noms, $free));
        foreach (array_keys($free + $acting) as $at) {
            $choice = array_unique($files);
            if (isset($acting[$at])) {
                if (!in_array($there[$at], array($there[$at - 1] ?? '', $there[$at + 1] ?? ''), true)) {
                    continue;
                }
                $choice = array($page['id'] => $there[$at]) + array_diff($choice, array_intersect_key($files, array_flip($faces)));
                unset($there[$at]);
            }
            $away = array();
            foreach ($choice as $scene => $file) {
                $away[$scene] = min(array_map(function ($place) use ($at) { return abs($place - $at); }, array_keys($there, $file, true)) ?: array(count($noms)));
            }
            $page['noms'][$at]['scene'] = array_search(max($away), $away, true);
            $there[$at] = $files[$page['noms'][$at]['scene']];
        }
    }

    /** The title of the song that was nominated, or ''. */
    private static function song($nom) {
        return $nom['slug'] === 'music-original-song' && $nom['mine']['for'] ? $nom['mine']['lead'][0]['name'] : '';
    }

    /** Gives a nomination the scene of another film. $race is the race that this film won in the same night. */
    private static function lend(&$page, &$nom, $still, $race = '') {
        $own = AAT_Film_Stills::frame($still['film']);
        $nom['scene'] = $own && $own['url'] === $still['url'] ? $still['film'] : strrchr($still['url'], '/');
        $page['stills'][$nom['scene']] = $still;
        $nom['of'] = array('film' => $still['film'], 'race' => $race);
    }

    /** Each nomination has an address on this page: #oscar-costume-design, or #oscar-kramer-vs-kramer for a person. */
    private static function add_anchors(&$page) {
        $seen = array();
        foreach ($page['noms'] as &$nom) {
            $anchor = 'oscar-' . sanitize_title($page['kind'] === 'film' || !$nom['mine']['films'] ? $nom['race'] : $nom['mine']['films'][0]['name']);
            // Two nominations for "Toy Story" stand beside one for "Toy Story 2".
            for ($again = 2, $free = $anchor; isset($seen[$free]); $again++) {
                $free = $anchor . '-' . $again;
            }
            $seen[$free] = true;
            $nom['anchor'] = $free;
        }
        unset($nom);
    }

    /* ------------------------------------------------------------------
     * Words
     * ------------------------------------------------------------------ */

    /** "3 Oscars, 21 nominations" */
    private static function tally($page) {
        $number = function ($count, $one) {
            return '<b>' . esc_html(number_format_i18n($count)) . '</b> ' . esc_html((int) $count === 1 ? $one : $one . 's');
        };
        $raced = $page['count'] - $page['given'];
        $words = array();
        if ($raced <= 0 && $page['given'] > 0) {
            return $number($page['given'], 'award') . ($page['given'] === 1 ? ', without nominees' : ', all without nominees');
        }
        if ($page['wins'] + $page['count'] === 0) {
            return 'Considered, but not an official nominee';
        }
        if ($page['wins'] > 0) {
            $words[] = $number($page['wins'], 'Oscar');
        }
        if ($page['count'] > 0) {
            $words[] = $number($page['count'], 'nomination');
        }
        if ($page['wins'] === 0) {
            $open = count(array_filter(array_column($page['noms'], 'open')));
            $words[] = $open === 0 ? 'no Oscar' : ($open === count($page['noms']) ? 'the night is still to come' : 'no Oscar yet');
        }
        return implode(', ', $words);
    }

    private static function heading($page) {
        $plugin = self::plugin();
        $nights = array_values(array_unique(array_column($page['noms'], 'ceremony')));
        $trail = '<a href="' . esc_url($plugin->get_database_url()) . '">Oscar Ledger</a>';
        $face = $page['kind'] === 'film' ? '' : self::face($page['id'], true);
        if (count($nights) === 1) {
            $night = $plugin->ordinal($nights[0]) . ' Academy Awards, ' . $page['noms'][0]['year'];
            $trail .= '<a href="' . esc_url($plugin->get_ceremony_url($nights[0])) . '"' . ($face === '' ? '>' . esc_html($night) : ' aria-label="' . esc_attr($night) . '">' . esc_html($page['noms'][0]['year'])) . '</a>';
        }
        $years = $page['kind'] !== 'film' && count($nights) > 1 ? ' <span class="llv-show__years">' . esc_html($page['noms'][0]['year'] . ' to ' . end($page['noms'])['year']) . '</span>' : '';
        return '<div class="llv-show__head">' . ($face === '' ? '' : '<div class="llv-show__face">' . $face . '</div>')
            . '<div class="llv-show__name"><nav class="llv-trail" aria-label="Breadcrumb">' . $trail . '</nav>'
            . '<h1 class="llv-title' . (mb_strlen($page['name']) > 60 ? ' is-long is-endless' : (mb_strlen($page['name']) > 24 ? ' is-long' : '')) . '">' . esc_html($page['name']) . '</h1>'
            . '<p class="llv-show__tally">' . self::tally($page) . $years . '</p></div></div>';
    }

    /**
     * How wide a picture is painted, on a phone and on a computer. A screen with 3 pixels for each point gets 2 of them:
     * nobody sees the difference, and the file has half of the weight. `density` in ledger-entity.js does the same.
     */
    private static function sizes($phone, $wide) {
        $line = '(max-width: 860px) and (min-height: 461px)'; // A phone on its side has the wide stage.
        return "$line and (min-resolution: 2.5dppx) calc($phone / 1.5), $line $phone, (max-width: 599px) and (min-resolution: 2.5dppx) calc($phone / 1.5), (max-width: 599px) $phone, (min-resolution: 2.5dppx) calc($wide / 1.5), $wide";
    }

    /** The portrait of a person or the poster of a film. The one at the head of the page does not wait. */
    private static function face($id, $first = false) {
        $large = AAT_Ledger_Media::large(AAT_Ledger_Media::for_id($id));
        if ($large['src'] === '') {
            return '';
        }
        $sizes = $first ? self::sizes('92px', '11vw') : self::sizes('104px', '15vw');
        return '<img class="is-upright" src="' . esc_url($large['src']) . '"' . ($large['srcset'] === '' ? '' : ' srcset="' . esc_attr($large['srcset']) . '" sizes="' . $sizes . '"') . ' alt="" width="400" height="600"' . ($first ? ' fetchpriority="high"' : ' loading="lazy"') . ' decoding="async">';
    }

    /** The place of a scene in a small box, as a style, or nothing for the middle. The style sheet reads it. */
    private static function at($still, $color = '') {
        $at = AAT_Film_Stills::card($still);
        $style = array_filter(array($color === '' ? '' : '--color:' . $color, $at === 50 ? '' : '--at:' . $at . '%'));
        return $style ? ' style="' . esc_attr(implode(';', $style)) . '"' : '';
    }

    /** A scene in a band below the stage, and how wide it stands on a phone and on a wide screen. */
    private static function scene_of($still, $phone = '62vw', $wide = '34vw') {
        $set = self::still_set($still);
        $src = array();
        foreach ($set as $width => $url) {
            if ($width <= 1280) {
                $src[] = esc_url($url) . ' ' . $width . 'w';
            }
        }
        return '<img src="' . esc_url($set[780] ?? end($set)) . '"' . (count($src) > 1 ? ' srcset="' . implode(', ', $src) . '" sizes="' . self::sizes($phone, $wide) . '"' : '') . ' alt="" width="780" height="439" loading="lazy" decoding="async"' . self::at($still) . '>';
    }

    /** The race of a nomination on the page of its night. */
    private static function night_url($nom) {
        return self::plugin()->get_ceremony_url($nom['ceremony']) . '#ceremony-category-' . $nom['slug'];
    }

    /** What stands beside the scene. */
    private static function words($page, $nom) {
        $mine = $nom['mine'];
        $film = $page['kind'] === 'film';
        $result = $nom['won'] ? 'Won' : ($mine['official'] ? 'Nominated' : 'Not an official nominee');
        $race = '<a href="' . esc_url(self::night_url($nom)) . '">' . esc_html($nom['race']) . '</a>';
        $lead = $film || !$mine['films'] ? $race : self::linked($mine['films']);
        $lead = $nom['won'] ? $lead : preg_replace('~(<a [^>]*>)([^<]*)(</a>)~', '$1<span class="llv-nom__plain">$2</span>$3', $lead); // The theme gives every link its gold. That is for a win.
        $title = $film || !$mine['films'] ? $nom['race'] : self::listed(array_column($mine['films'], 'name'));
        $html = '<p class="llv-nom__result' . ($nom['won'] ? ' is-won' : '') . '">' . esc_html($result) . ($film && count(array_unique(array_column($page['noms'], 'ceremony'))) === 1 ? '' : ', ' . esc_html($nom['year'])) . '</p>';
        $html .= '<h2 class="llv-nom__title' . (mb_strlen($title) > 30 ? ' is-long' : '') . '">' . $lead . '</h2>';

        $people = $film ? $mine['people'] : array_values(array_filter($mine['people'], function ($person) use ($page) { return !self::is_same($person, $page); }));
        $as = $mine['as'] === '' ? '' : ' <span class="llv-nom__as">as ' . esc_html($mine['as']) . '</span>';
        $song = self::song($nom) === '' ? '' : '<p class="llv-nom__song">' . esc_html(self::song($nom)) . '</p>';
        if ($film) {
            $html .= $song . ($people ? '<p class="llv-nom__who">' . self::linked($people) . $as . '</p>' : '');
        } else {
            $html .= $mine['films'] ? '<p class="llv-nom__who">' . $race . $as . '</p>' : '';
            $html .= $song . ($people ? '<p class="llv-nom__with">With ' . self::some($people) . '</p>' : '');
        }
        $html .= $mine['detail'] === '' || $mine['detail'] === $mine['as'] ? '' : '<p class="llv-nom__note">' . esc_html($mine['detail']) . '</p>';
        $html .= $mine['citation'] === '' ? '' : '<p class="llv-nom__note">' . esc_html(self::brief(self::reason($mine['citation']))) . '</p>';
        $fact = $nom['open'] ? 'The winner is not known yet.' : self::outcome($nom);
        $html .= $fact === '' ? '' : '<p class="llv-nom__fact">' . $fact . '</p>';
        $html .= $mine['note'] === '' || $mine['citation'] !== '' || mb_strlen($mine['note']) > self::BRIEF ? '' : '<p class="llv-nom__note">' . esc_html($mine['note']) . '</p>';
        if ($nom['of']) {
            $html .= '<p class="llv-nom__note">The scene is from ' . self::linked(array($nom['of'])) . esc_html($nom['of']['race'] === '' ? self::stop($nom['of']['name']) : ', which won ' . $nom['of']['race'] . ' that night.') . '</p>';
        }
        // In a film with one still the slice shows this face already.
        return $html . ($film && !($page['one'] && count($page['noms']) > 1) ? self::faces($people) : '');
    }

    /** The first names of a long list, and how many more there are. */
    private static function some($people) {
        $few = count($people) > 5 ? 4 : 5;
        if (count($people) <= $few) {
            return self::linked($people);
        }
        return implode(', ', array_map(function ($person) { return self::linked(array($person)); }, array_slice($people, 0, $few))) . ' and ' . self::count(count($people) - $few, 'other');
    }

    /** What a citation says after the names, because the names stand above it: "For the development of a quieter camera." */
    private static function reason($text) {
        $names = '(?:[^\p{Ll}\s]\S*|and|the|of|at|de|von|van|der|den|la|le|du|di|da|dos|del|el|y|bin)\s+';
        return preg_match('/^To\s(?:' . $names . ')+?(for\s+(?!the\s\p{Lu})\p{Ll}.{8,}|in\s+(?:grateful\s+)?(?:appreciation|recognition)\s.{8,})$/us', $text, $parts)
            && !preg_match('/\p{Lu}{3,}[,.]?\s+\p{Lu}{2,}/u', $parts[1]) ? ucfirst($parts[1]) : $text;
    }

    /** The start of a long citation: up to the end of a sentence, or else of a word. */
    private static function brief($text) {
        if (mb_strlen($text) <= self::BRIEF) {
            return $text;
        }
        $start = mb_substr($text, 0, self::START);
        return preg_match('/^.{40,}' . self::STOP . '/us', $start, $sentence) ? $sentence[0] : preg_replace('/[\s,;:.\/\x{2013}\x{2014}-]+\S*$/u', '', $start) . "\u{2026}";
    }

    /**
     * What the Academy wrote at length about this nomination. It stands below the strip, and the rest of a very long text
     * opens with a tap. The start of a citation stands beside the scene already, so all of it waits for a tap.
     */
    private static function remark($nom) {
        $html = '';
        foreach (array('citation', 'note') as $key) {
            $text = $nom['mine'][$key];
            $shown = $key === 'citation' ? mb_strlen(self::reason($text)) <= self::BRIEF : $nom['mine']['citation'] === '' && mb_strlen($text) <= self::BRIEF;
            if ($text === '' || $shown) {
                continue;
            }
            if ($key === 'citation') {
                $html .= '<details class="llv-nom__remark"><summary class="llv-link">Read the full citation</summary><p>' . esc_html($text) . '</p></details>';
                continue;
            }
            $html .= mb_strlen($text) > 360 && preg_match('/^(.{60,}?' . self::STOP . ')\s+(.{80,})$/us', $text, $parts)
                ? '<details class="llv-nom__remark"><summary>' . esc_html($parts[1]) . ' <b>Read more</b></summary><p>' . esc_html($parts[2]) . '</p></details>'
                : '<p class="llv-nom__remark">' . esc_html($text) . '</p>';
        }
        return $html;
    }

    /** Also a person whose credit names two people at once. */
    private static function is_same($person, $page) {
        return $person['id'] === $page['id'] || in_array($page['id'], array_column($person['who'] ?? array(), 'id'), true);
    }

    /** Who got the Oscar that this nomination did not. */
    private static function outcome($nom) {
        if ($nom['won'] || $nom['given']) {
            return '';
        }
        $winners = self::won($nom['rivals']);
        if (!$winners) {
            return '';
        }
        $names = array();
        foreach (array_slice($winners, 0, 3) as $winner) {
            $below = $winner['for'] ?: $winner['second'];
            $names[] = self::linked($winner['lead']) . ($below && (in_array($nom['group'], self::FACES, true) || $winner['for']) ? ' for ' . self::linked($below) : '');
        }
        $names = implode(' and ', $names);
        return 'The Oscar went to ' . $names . self::stop($names);
    }

    /** The full stop after a name. "Sunset Blvd.", "Charles Lang Jr." and "Who's Afraid of Virginia Woolf?" have their own mark. */
    private static function stop($name) {
        return preg_match('/[.?!]["\'\x{201D}\x{2019})]*$/u', wp_strip_all_tags($name)) ? '' : '.';
    }

    /** Portraits of the people of this nomination, as links. */
    private static function faces($people) {
        $html = '';
        foreach ($people as $person) {
            if (self::pictured(array($person['id'])) !== '' && substr_count($html, '<li') < self::FACES_MAX) {
                $html .= '<li><a href="' . esc_url($person['url']) . '" title="' . esc_attr($person['name']) . '" tabindex="-1" aria-hidden="true"><img data-llv-picture="' . esc_attr($person['id']) . '" alt="" width="200" height="300"></a></li>';
            }
        }
        return $html === '' ? '' : '<ul class="llv-nom__faces">' . $html . '</ul>';
    }

    /* ------------------------------------------------------------------
     * The race
     * ------------------------------------------------------------------ */

    /** All nominees side by side: this one, the winner, and the others. */
    private static function race($page, $nom) {
        $remark = self::remark($nom);
        if (!$nom['rivals']) {
            return $remark === '' ? '' : '<div class="llv-nom__race">' . $remark . '</div>';
        }
        $face = in_array($nom['group'], self::FACES, true);
        $title = $page['kind'] === 'film' ? 'The race for ' . $nom['race'] : $nom['race'] . ', ' . $nom['year'];
        $items = $plain = array();
        foreach (array_merge(array(array('me' => true) + $nom['mine']), $nom['rivals']) as $nominee) {
            $item = self::rival($page, $nominee, $face, $nom);
            if (strpos($item, '<img') === false) {
                $plain[] = $item;
            } else {
                $items[] = $item;
            }
        }
        // A nominee without any picture stands as words behind the others, not as an empty frame.
        return '<div class="llv-nom__race' . ($nom['open'] ? ' is-due' : '') . '"><h3 class="llv-band__heading">' . esc_html($title) . '</h3>'
            . (!$items ? '' : '<ol class="llv-band' . (count($items) > 5 ? ' is-many' : (count($items) < 4 ? ' is-few' : '')) . '">' . implode('', $items) . '</ol>')
            . ($plain ? '<ul class="llv-band-also">' . implode('', $plain) . '</ul>' : '') . $remark . '</div>';
    }

    private static function rival($page, $nominee, $face, $nom) {
        $film = (string) (array_values(array_filter(array_column($nominee['films'], 'id')))[0] ?? '');
        $still = !empty($nominee['me']) && $nom['scene'] !== '' && !$nom['of'] ? $nom['scene'] : (isset($page['stills'][$film]) ? $film : '');
        $portrait = $face ? self::pictured(array_column($nominee['people'], 'id')) : '';
        if ($portrait !== '' || ($still === '' && $nominee['picture'] !== '')) {
            $img = '<img class="is-upright" data-llv-picture="' . esc_attr($portrait !== '' ? $portrait : $nominee['picture']) . '" alt="" width="400" height="600">';
        } else {
            $img = $still === '' ? '' : '<img data-llv-still="' . esc_attr($still) . '" alt="" width="780" height="439">';
        }
        $names = function ($list) { return esc_html(self::listed(array_column($list, 'name'))); };
        $below = $nominee['for'] ?: $nominee['second'];
        $url = $nominee['lead'][0]['url'] ?? '';
        $text = '<span class="llv-band__name">' . $names($nominee['lead']) . '</span>' . ($below ? '<span class="llv-band__more">' . $names($below) . '</span>' : '');
        $body = $img === '' ? $text : '<span class="llv-band__picture"' . ($still === '' ? '' : self::at($page['stills'][$still])) . '>' . $img . '</span><span class="llv-band__bar"></span>' . $text;
        $class = 'llv-band__item' . (strpos($img, 'is-upright') ? ' is-upright' : '') . ($nominee['won'] ? ' is-won' : '') . (empty($nominee['me']) ? '' : ' is-me');
        // The page that a reader is on needs no link to itself.
        $self = !empty($nominee['me']) && ($nominee['lead'][0]['id'] ?? '') === $page['id'];
        return '<li class="' . $class . '"' . ($still !== '' && strpos($img, 'is-upright') ? ' data-llv-film="' . esc_attr($still) . '"' : '') . '>'
            . ($url === '' || $self ? '<span class="llv-band__link">' . $body . '</span>' : '<a class="llv-band__link" href="' . esc_url($url) . '">' . $body . '</a>') . '</li>';
    }

    /* ------------------------------------------------------------------
     * The strip
     * ------------------------------------------------------------------ */

    /** One slice for each nomination. A film with one still shows the faces of its nominees there. */
    private static function reel($page) {
        $count = count($page['noms']);
        if ($count < 2) {
            return '';
        }
        $film = $page['kind'] === 'film';
        $html = $decade = '';
        foreach ($page['noms'] as $index => $nom) {
            $label = $film ? self::narrow(self::short($nom['race'])) : $nom['year'];
            if (!$film && $count >= self::MANY) {
                $label = substr($nom['year'], 0, 3) === $decade ? '' : substr($nom['year'], 0, 3) . '0s';
                $decade = substr($nom['year'], 0, 3);
            }
            $said = ($film ? $nom['race'] : $nom['year'] . ': ' . self::listed(array_column($nom['mine']['films'] ?: array(self::name($nom['race'])), 'name')) . ($nom['mine']['films'] ? ', ' . $nom['race'] : '')) . ($nom['won'] ? '. Won' : ($nom['given'] ? '' : '. Nominated'));
            $slice = self::slice($page, $nom, $count);
            $html .= '<li class="llv-reel__item ' . ($nom['won'] ? 'is-won' : ($nom['open'] ? 'is-due' : 'is-lost')) . (strpos($slice, 'is-upright') ? ' is-face' : '') . '"><a class="llv-reel__link" href="#' . esc_attr($nom['anchor']) . '" data-llv-go="' . $index . '" title="' . esc_attr($said) . '"' . ($index === $page['first'] ? ' aria-current="true"' : '') . '>'
                . $slice . '<span class="llv-reel__bar"></span>' . ($label === '' ? '' : '<span class="llv-reel__label" aria-hidden="true">' . esc_html($label) . '</span>') . '<span class="llv-sr">' . esc_html($said) . '</span></a></li>';
        }
        $class = 'llv-reel' . ($count >= self::MANY ? ' is-many' : '') . ($count < self::FEW ? ' is-few' : '') . ($page['one'] ? ' is-parts' : '');
        return '<div class="llv-show__way" data-llv-way><div class="llv-show__player" data-llv-player hidden>'
            . '<button class="llv-show__turn" type="button" data-llv-turn="-1" aria-label="The one before"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M15 5l-7 7 7 7"/></svg></button>'
            . '<button class="llv-show__play is-paused" type="button" data-llv-play aria-label="Play"><svg viewBox="0 0 24 24" aria-hidden="true"><path class="is-pause" d="M9 6v12M15 6v12"/><path class="is-play" d="M8 5l11 7-11 7z"/></svg></button>'
            . '<button class="llv-show__turn" type="button" data-llv-turn="1" aria-label="The next one"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M9 5l7 7-7 7"/></svg></button></div>'
            . '<ol class="' . $class . '" data-llv-reel aria-label="' . ($film ? 'All nominations' : 'All nominations, year by year') . '">' . $html . '</ol></div>';
    }

    /** "Scientific and Technical Award (Technical Achievement Award)" is a "Technical Achievement Award". */
    private static function called($race) {
        return preg_match('/^(?:Scientific|Special)\b.* Award \((.+ Award.*)\)$/', $race, $found) ? $found[1] : $race;
    }

    /** "Music (Original Score)" is "Original Score" below a slice, and "Cinematography (Color)" is "Cinematography". */
    private static function short($race) {
        if (preg_match('/^(Scientific|Technical|Academy Award of Merit|Special|Honorary)\b/', $race, $found)) {
            return in_array($found[1], array('Special', 'Honorary'), true) ? $found[1] . ' Award' : 'Technical Award';
        }
        return self::SHORT[$race] ?? (preg_match('/^(?:Music|Writing) \((.+)\)$/', $race, $found) ? $found[1] : trim(preg_replace('/ \([^)]*\)$/', '', $race)));
    }

    /** The only race whose name is wider than a narrow slice or card breaks there. */
    private static function narrow($race) {
        return str_replace('Cinematography', "Cinema\u{AD}tography", $race);
    }

    /** The picture of a slice. A scene lays its color into the slice, for the moment before it comes. */
    private static function slice($page, $nom, $count) {
        $slice = '<span class="llv-reel__slice">';
        $person = $page['one'] && $page['kind'] === 'film' ? self::pictured(array_column($nom['mine']['people'], 'id')) : '';
        $lazy = ' alt="" loading="lazy" decoding="async">';
        if ($person !== '' || ($nom['scene'] === '' && $nom['mine']['picture'] !== '')) {
            $url = AAT_Ledger_Media::url(AAT_Ledger_Media::for_id($person !== '' ? $person : ($nom['poster'] ?: $nom['mine']['picture'])));
            return $slice . ($url === '' ? '' : '<img class="is-upright" src="' . esc_url($url) . '" width="200" height="300"' . $lazy) . '</span>';
        }
        if ($nom['scene'] === '') {
            return $slice . '</span>';
        }
        $still = $page['stills'][$nom['scene']];
        $slice = '<span class="llv-reel__slice"' . self::at($still, AAT_Film_Stills::color($still)) . '>';
        if ($still['url'] === '') {
            $set = self::still_set($still);
            return $slice . '<img src="' . esc_url($set[300] ?? reset($set)) . '" width="300" height="169"' . $lazy . '</span>';
        }
        $path = preg_replace('~^.*/t/p/[^/]+~', '', $still['url']);
        $sizes = $count >= self::MANY ? array(300) : array(300, 500);
        $src = array_map(function ($width) use ($path) { return esc_url(self::TMDB . 'w' . $width . $path) . ' ' . $width . 'w'; }, $sizes);
        return $slice . '<img src="' . esc_url(self::TMDB . 'w300' . $path) . '"' . (count($src) > 1 ? ' srcset="' . implode(', ', $src) . '" sizes="' . self::sizes('114px', '199px') . '"' : '') . ' width="300" height="169"' . $lazy . '</span>';
    }

    /* ------------------------------------------------------------------
     * The stage
     * ------------------------------------------------------------------ */

    /**
     * The words stand on the left of the stage. A scene with its main thing there moves to the right: the place of this thing
     * in percent, 0 for all other scenes. An actor on the own page moves farther, a scene of the film keeps more of its right side.
     */
    private static function aside(array $still): int {
        $point = AAT_Film_Stills::point($still);
        return $point < 45 ? max(1, $point - (isset($still['face']) ? 8 : 0)) : 0;
    }

    /** The first scene. It is the largest picture of the first screen, so it comes before everything else. */
    private static function screen($page) {
        $nom = $page['noms'][$page['first']];
        if ($nom['scene'] !== '') {
            $sources = array();
            $still = $page['stills'][$nom['scene']];
            $set = self::still_set($still);
            foreach ($set as $width => $url) {
                if ($width >= 780) {
                    $sources[] = esc_url($url) . ' ' . $width . 'w';
                }
            }
            $main = self::aside($still);
            return '<img class="llv-show__still' . ($main ? ' is-aside' : '') . '" src="' . esc_url($set[1280] ?? end($set)) . '"' . (count($sources) > 1 ? ' srcset="' . implode(', ', $sources) . '" sizes="' . self::sizes('108vw', 'max(74vw, 104vh)') . '"' : '') . ' width="1280" height="720" alt="" fetchpriority="high" decoding="async"' . self::out_of_focus($still, '50% 20%', $main ? '--main:' . $main . ';' : '') . '>';
        }
        return '';
    }

    /** The poster of the film stands on the stage, whole, when no scene of it is known. */
    private static function upright($page) {
        $large = AAT_Ledger_Media::large(AAT_Ledger_Media::for_id($page['noms'][$page['first']]['poster']));
        return $large['src'] === '' ? '' : '<img class="llv-show__still is-upright" src="' . esc_url($large['src']) . '"' . ($large['srcset'] === '' ? '' : ' srcset="' . esc_attr($large['srcset']) . '" sizes="' . self::sizes('60vw', '42vh') . '"') . ' width="400" height="600" alt="" fetchpriority="high" decoding="async">';
    }

    /** About how many lines the words of one nomination need. The title has large letters and counts twice. */
    private static function lines($html) {
        $lines = 0;
        preg_match_all('~<(h2|p)\b[^>]*>(.*?)</\1>~s', $html, $parts, PREG_SET_ORDER);
        foreach ($parts as $part) {
            $length = mb_strlen(html_entity_decode(wp_strip_all_tags($part[2]), ENT_QUOTES, 'UTF-8'));
            $lines += $part[1] === 'h2' ? 2 * (int) ceil($length / 22) : (int) ceil($length / 48);
        }
        return $lines;
    }

    private static function stage($page) {
        $words = array_map(function ($nom) use ($page) { return self::words($page, $nom); }, $page['noms']);
        $lines = array_map(array(__CLASS__, 'lines'), $words);
        $usual = $lines;
        sort($usual);
        $usual = $usual[(int) ceil((count($usual) - 1) * 0.75)];
        $noms = '';
        foreach ($page['noms'] as $index => $nom) {
            // All nominations hold the same room, so the strip stands still. The few with far more words than the others do not.
            $noms .= '<div class="llv-nom' . ($lines[$index] > $usual + 3 ? ' is-tall' : '') . '" id="' . esc_attr($nom['anchor']) . '" data-llv-nom="' . $index . '"' . ($index === $page['first'] ? '' : ' hidden') . '>'
                . '<div class="llv-nom__words">' . $words[$index] . '</div>' . self::race($page, $nom) . '</div>';
        }
        $screen = self::screen($page) ?: self::upright($page);
        $class = 'llv llv-show is-' . $page['kind'] . ($screen === '' ? ' is-bare' : '') . (count($page['noms']) === 1 ? ' is-single' : '') . (strpos($screen, 'is-upright') && $page['kind'] === 'film' && $page['one'] ? ' has-poster' : '');
        return '<section class="' . $class . '" data-ledger-show aria-label="' . esc_attr($page['name']) . ' at the Oscars">'
            . '<div class="llv-show__screen" data-llv-screen aria-hidden="true">' . $screen . '</div>'
            . self::heading($page) . self::reel($page) . $noms
            . '<p class="llv-sr" role="status" data-llv-spoken></p>'
            . '<noscript><style>.llv-show .llv-nom[hidden][id]{display:block!important;grid-column:1/-1}.llv-nom[hidden] .llv-nom__words{visibility:visible}.llv-nom[hidden] .llv-nom__race{display:block}</style></noscript></section>';
    }

    /* ------------------------------------------------------------------
     * Below the stage
     * ------------------------------------------------------------------ */

    /** One picture of a band with its name, as a link. Without a picture it stands as words behind the others. */
    private static function item($img, $name, $more, $url, $won = false, $attributes = '') {
        $text = '<span class="llv-band__name">' . esc_html($name) . '</span>' . ($more === '' ? '' : '<span class="llv-band__more">' . esc_html($more) . '</span>');
        return '<li class="llv-band__item is-me' . (strpos($img, 'is-upright') ? ' is-upright' : '') . ($won ? ' is-won' : '') . '"><a class="llv-band__link" href="' . esc_url($url) . '"' . $attributes . '>'
            . ($img === '' ? '' : '<span class="llv-band__picture">' . $img . '</span><span class="llv-band__bar"></span>') . $text . '</a></li>';
    }

    private static function band($slug, $title, $items, $url = '', $class = '') {
        $framed = array_filter($items, function ($item) { return strpos($item, '<img') !== false; });
        $plain = array_diff_key($items, $framed);
        return '<section class="llv llv-part is-' . strtok($slug, '-') . $class . '" aria-labelledby="llv-' . $slug . '"><h2 class="llv-band__heading" id="llv-' . $slug . '">' . ($url === '' ? esc_html($title) : '<a href="' . esc_url($url) . '">' . esc_html($title) . '</a>') . '</h2>'
            . ($framed ? '<ul class="llv-band' . (count($framed) > 5 ? ' is-many' : ($url !== '' && count($framed) < 4 ? ' is-few' : '')) . '">' . implode('', $framed) . '</ul>' : '')
            . ($plain ? '<ul class="llv-band-also">' . implode('', $plain) . '</ul>' : '') . '</section>';
    }

    /** Everybody who was nominated for this film, with a face. */
    private static function people($page) {
        $people = array();
        foreach ($page['kind'] === 'film' && count($page['noms']) > 1 ? $page['noms'] : array() as $nom) {
            foreach ($nom['mine']['people'] as $credit) {
                foreach (!empty($credit['who']) ? $credit['who'] : array($credit) as $person) {
                    if (self::pictured(array($person['id'])) !== '') {
                        $people[$person['id']] = $people[$person['id']] ?? $person + array('races' => array(), 'won' => false);
                        $people[$person['id']]['races'][] = self::narrow(self::short($nom['race']));
                        $people[$person['id']]['won'] = $people[$person['id']]['won'] || $nom['won'];
                    }
                }
            }
        }
        if (count($people) < 3) {
            return '';
        }
        return self::band('people', 'Nominated for ' . (mb_strlen($page['name']) > 40 ? 'this film' : $page['name']), array_map(function ($person) {
            return self::item(self::face($person['id']), $person['name'], implode(', ', array_unique($person['races'])), $person['url'], $person['won']);
        }, array_slice(array_values($people), 0, self::PEOPLE_MAX)));
    }

    /**
     * The people who stood in the same races two times or more, with the film of each side.
     *
     * @return array ID => name, url, meets: list of nom (index), film, still (key), won
     */
    private static function rivals($page) {
        $rivals = array();
        foreach ($page['kind'] === 'person' ? $page['noms'] : array() as $index => $nom) {
            if ($nom['scene'] === '' || $nom['of'] || !$nom['mine']['films']) {
                continue;
            }
            foreach ($nom['rivals'] as $rival) {
                $film = $rival['films'][0]['id'] ?? '';
                foreach (isset($page['stills'][$film]) ? $rival['people'] : array() as $credit) {
                    foreach (!empty($credit['who']) ? $credit['who'] : array($credit) as $person) {
                        $race = $nom['ceremony'] . '/' . $nom['slug'];
                        $better = $rival['won'] || $nom['won'] || !isset($rivals[$person['id']]['meets'][$race]);
                        if ($person['id'] !== '' && $person['id'] !== $page['id'] && $better) {
                            $rivals[$person['id']] = $rivals[$person['id']] ?? $person + array('meets' => array());
                            $rivals[$person['id']]['meets'][$race] = array('nom' => $index, 'film' => $rival['films'][0], 'won' => $rival['won']);
                        }
                    }
                }
            }
        }
        $rivals = array_filter($rivals, function ($rival) { return count($rival['meets']) > 1 && self::pictured(array($rival['id'])) !== ''; });
        foreach ($rivals as &$rival) {
            // The meeting that one of the two won stands first.
            uasort($rival['meets'], function ($a, $b) use ($page) {
                return array($b['won'] || $page['noms'][$b['nom']]['won'], $a['nom']) <=> array($a['won'] || $page['noms'][$a['nom']]['won'], $b['nom']);
            });
            $first = reset($rival['meets']);
            $rival['settled'] = $first['won'] || $page['noms'][$first['nom']]['won'];
        }
        unset($rival);
        uasort($rivals, function ($a, $b) { return array($b['settled'], count($b['meets'])) <=> array($a['settled'], count($a['meets'])); });
        return array_slice($rivals, 0, self::RIVALS_MAX, true);
    }

    /** Two people who met again and again: their films in the same race, side by side. */
    private static function duels($page) {
        $rivals = self::rivals($page);
        $faces = array();
        $meets = '';
        foreach (array_values($rivals) as $index => $rival) {
            $faces[] = self::item(self::face($rival['id']), $rival['name'], 'Met ' . (count($rival['meets']) === 2 ? 'twice' : number_format_i18n(count($rival['meets'])) . ' times'), $rival['url'], false, ' data-llv-rival="' . $index . '"');
            foreach ($rival['meets'] as $meet) {
                $nom = $page['noms'][$meet['nom']];
                $film = array_values(array_filter($nom['mine']['films'], function ($film) use ($nom) { return $film['id'] === $nom['film']; }))[0] ?? $nom['mine']['films'][0];
                $winner = $nom['won'] ? esc_html($page['name']) : ($meet['won'] ? esc_html($rival['name']) : '');
                $told = $winner !== '' ? 'The Oscar went to ' . $winner . self::stop($winner) : ($nom['open'] ? 'The winner is not known yet.' : self::outcome($nom));
                $meets .= '<div class="llv-duel__meet" data-llv-meet="' . $index . '" data-llv-year="' . esc_attr($nom['year']) . '"' . ($meets === '' ? '' : ' hidden') . '>'
                    . self::half('is-mine', $nom['scene'], self::at($page['stills'][$nom['scene']]), $page['name'], $film, $nom['won'])
                    . self::half('is-theirs', $meet['film']['id'], self::at($page['stills'][$meet['film']['id']]), $rival['name'], $meet['film'], $meet['won'])
                    . '<p class="llv-duel__told"><a class="llv-duel__race" href="' . esc_url(self::night_url($nom)) . '">' . esc_html($nom['race'] . ', ' . $nom['year']) . '</a> ' . $told . '</p></div>';
            }
        }
        if (!$faces) {
            return '';
        }
        return '<section class="llv llv-part llv-duel" data-ledger-duel aria-labelledby="llv-duel"><h2 class="llv-band__heading" id="llv-duel">Face to face</h2>'
            . '<div class="llv-duel__field" data-llv-field>' . $meets . '</div><div class="llv-duel__years" data-llv-years hidden></div>'
            . (count($faces) > 1 ? '<ul class="llv-band' . (count($faces) > 5 ? ' is-many' : '') . '" data-llv-rivals>' . implode('', $faces) . '</ul>' : '') . '</section>';
    }

    private static function half($side, $still, $at, $name, $film, $won) {
        return '<a class="llv-duel__half ' . $side . ($won ? ' is-won' : '') . '" href="' . esc_url($film['url']) . '"><span class="llv-duel__picture"' . $at . '><img data-llv-still="' . esc_attr($still) . '" alt="" width="780" height="439"></span>'
            . '<span class="llv-duel__words"><span class="llv-duel__name">' . esc_html($name) . '</span><span class="llv-duel__film">' . esc_html($film['name']) . '</span></span><span class="llv-band__bar"></span></a>';
    }

    /** People nominated for the same films as this person: who shares the most films first, then the great races. */
    private static function partners($page) {
        global $wpdb;
        $films = $page['kind'] === 'person' ? array_values(array_unique(array_filter(array_column($page['noms'], 'film')))) : array();
        if (!$films) {
            return '';
        }
        $partners = array();
        // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQLPlaceholders.UnfinishedPrepare
        foreach ((array) $wpdb->get_results($wpdb->prepare(
            "SELECT n.entity_id AS id, n.entity_label AS name, f.film_entity_id AS film, f.category_slug AS slug, c.award_class AS class FROM {$wpdb->prefix}aat_award_facts f
            INNER JOIN {$wpdb->prefix}aat_award_nominees n ON n.source_award_id = f.source_award_id INNER JOIN {$wpdb->prefix}aat_categories c ON c.category_slug = f.category_slug
            WHERE f.official = 1 AND n.entity_type = 'name' AND n.entity_id <> %s AND f.film_entity_id IN (" . implode(',', array_fill(0, count($films), '%s')) . ')',
            array_merge(array($page['id']), $films)
        ), ARRAY_A) as $row) {
            $partner = $partners[$row['id']] ?? array('name' => $row['name'], 'films' => array(), 'place' => 9999);
            $partner['films'][$row['film']] = true;
            $partner['place'] = min($partner['place'], AAT_Atlas::place($row['slug'], $row['class'])[1]);
            $partners[$row['id']] = $partner;
        }
        uasort($partners, function ($a, $b) { return array(count($b['films']), $a['place']) <=> array(count($a['films']), $b['place']); });
        AAT_Ledger_Media::prime(array_slice(array_keys($partners), 0, 2 * self::PARTNERS_MAX)); // Most of them have a portrait.
        $shown = array();
        foreach ($partners as $id => $partner) {
            if (count($shown) < self::PARTNERS_MAX && self::pictured(array($id)) !== '') {
                $shown[$id] = $partner;
            }
        }
        if (count($shown) < 2) {
            return '';
        }
        $titles = self::labels(array_merge(...array_map(function ($partner) { return array_keys($partner['films']); }, array_values($shown))));
        $items = array();
        foreach ($shown as $id => $partner) {
            $film = (string) array_key_first($partner['films']);
            $items[] = self::item(self::face($id), self::person($partner['name']), count($partner['films']) > 1 ? self::count(count($partner['films']), 'film') : ($titles[$film] ?? ''), self::plugin()->build_entity_url_from_id($id));
        }
        return self::band('together', count($films) === 1 ? 'Also nominated for ' . (mb_strlen($titles[$films[0]]) > 40 ? 'this film' : $titles[$films[0]]) : 'Nominated for the same films', $items);
    }

    /** What Lunara Film wrote about these films: reviews first, then the Debriefs that name this film, then the notes on the Oscars. */
    private static function stories($page) {
        $plugin = self::plugin();
        $most = function_exists('get_theme_mod') ? min(8, max(2, (int) get_theme_mod('lunara_oscars_related_reviews_count', 6))) : 6; // A setting of the Oscars pages in the Theme Studio.
        $films = $items = array();
        foreach ($page['noms'] as $nom) {
            foreach ($nom['mine']['films'] as $film) {
                if ($film['id'] !== '' && ($page['kind'] !== 'film' || $film['id'] === $page['id'])) {
                    $films[$film['id']] = $film + array('won' => false);
                    $films[$film['id']]['won'] = $films[$film['id']]['won'] || $nom['won'];
                }
            }
        }
        foreach (self::reviewed(array_keys($films)) as $film => $review) {
            $url = (string) get_permalink($review);
            if ($url !== '' && count($items) < $most) {
                $score = method_exists($plugin, 'get_review_score_display') ? (string) $plugin->get_review_score_display($review) : '';
                $items[] = self::item(isset($page['stills'][$film]) ? self::scene_of($page['stills'][$film]) : self::face($film), $page['kind'] === 'film' ? 'The review' : $films[$film]['name'], $score, $url);
            }
        }
        foreach ($page['kind'] === 'film' && method_exists($plugin, 'get_debrief_appearances_for_title_id') ? $plugin->get_debrief_appearances_for_title_id($page['id'], $most) : array() as $debrief) {
            if (!empty($debrief['url']) && !empty($debrief['title']) && count($items) < $most) {
                $film = strtolower((string) get_post_meta((int) $debrief['review_id'], $plugin->get_review_imdb_meta_key(), true));
                $still = AAT_Film_Stills::frame($film);
                $items[] = self::item($still ? self::scene_of($still) : self::face($film), $debrief['title'], ($debrief['role_label'] ?? '') === '' ? 'Debrief' : 'Debrief, ' . $debrief['role_label'], $debrief['url']);
            }
        }
        foreach (array_slice($page['notes']['picks'], 0, self::PICKS_MAX) as $pick) {
            $picture = (int) get_post_thumbnail_id($pick['id']);
            $items[] = self::item($picture ? self::scene_of(array('film' => '', 'url' => '', 'attachment' => $picture)) : '', $pick['title'], 'Oscar pick', (string) get_permalink($pick['id']));
        }
        return $items ? self::band('stories', 'On Lunara Film', $items) : '';
    }

    /**
     * The films and people that a text names. The longest name counts, so "The Bridge on the River
     * Kwai" does not name "The Bridge", and "Ran" is no part of "Grand Hotel". A name of one word
     * needs its year, as in "Wings (1927)", and so does a name that the ledger has two times.
     *
     * @return array ID => name, in the order of the text
     */
    private static function named($text, $page) {
        global $wpdb;
        static $ledger = null;
        $ledger = $ledger ?? (array) $wpdb->get_results("SELECT s.entity_id AS id, s.label AS name, c.sort_year AS year FROM {$wpdb->prefix}aat_entity_stats s INNER JOIN {$wpdb->prefix}aat_ceremonies c ON c.ceremony = s.first_ceremony", ARRAY_A);
        $names = array();
        foreach (array_merge($ledger, array(array('id' => $page['id'], 'name' => $page['name'], 'year' => $page['noms'][0]['year']))) as $entity) {
            $name = self::typed($entity['name']);
            if (strlen($name) > 1 && strpos($text, $name) !== false) {
                $names[$name][$entity['id']] = (int) $entity['year'];
            }
        }
        uksort($names, function ($a, $b) { return strlen($b) <=> strlen($a); });
        $places = array();
        foreach ($names as $name => $owners) {
            $clear = count($owners) === 1 && preg_match('/[\s-]/', $name);
            preg_match_all('/(?<![\p{L}\p{N}])' . preg_quote($name, '/') . '(?![\p{L}\p{N}])(?:\s*(?:\(|in )(\d{4}))?/u', $text, $found, PREG_SET_ORDER | PREG_OFFSET_CAPTURE);
            foreach ($found as $place) {
                $text = substr_replace($text, str_repeat(' ', strlen($place[0][0])), $place[0][1], strlen($place[0][0]));
                foreach ($owners as $id => $year) {
                    if (isset($place[1]) && strpos($id, 'tt') === 0 ? abs((int) $place[1][0] - $year) <= 1 : $clear) {
                        $places[$place[0][1]] = array($id, $name);
                    }
                }
            }
        }
        ksort($places);
        return array_column($places, 1, 0);
    }

    /** A text with the apostrophes of a keyboard, as the ledger has them. */
    private static function typed($text) {
        return str_replace("\u{2019}", "'", self::plain(wp_strip_all_tags(str_replace('<', ' <', (string) $text))));
    }

    /**
     * The picks and facts of this site that speak of the page: with its address, as the film or the
     * person of a pick, or with its name in the text.
     *
     * @return array picks and facts, each a list of id (post), title, words, named (as named() gives it)
     */
    private static function notes($page) {
        global $wpdb;
        $film = $page['kind'] === 'film';
        $name = self::typed($page['name']);
        $like = '%' . strtr($wpdb->esc_like($name), array("'" => '_', '&' => '%')) . '%';
        $rows = (array) $wpdb->get_results($wpdb->prepare(
            "SELECT DISTINCT p.ID, p.post_type, p.post_date, p.post_title, p.post_excerpt, p.post_content FROM {$wpdb->posts} p
            LEFT JOIN {$wpdb->postmeta} m ON m.post_id = p.ID AND m.meta_key IN ('_lunara_pick_film', '_lunara_pick_person', '_lunara_pick_oscar_entity_url')
            WHERE p.post_status = 'publish' AND p.post_type IN ('lunara_oscar_pick', 'oscar_fact')
                AND (p.post_title LIKE %s OR p.post_excerpt LIKE %s OR p.post_content LIKE %s OR m.meta_value LIKE %s OR m.meta_value LIKE %s)
            ORDER BY p.post_date DESC, p.ID DESC",
            $like, $like, $like, $like, '%/' . $page['id'] . '%'
        ), ARRAY_A);
        $notes = array('picks' => array(), 'facts' => array());
        if ($rows) {
            update_meta_cache('post', array_column($rows, 'ID'));
        }
        foreach ($rows as $row) {
            $pick = $row['post_type'] === 'lunara_oscar_pick';
            $field = function ($key) use ($row) { return (string) get_post_meta((int) $row['ID'], '_lunara_pick_' . $key, true); };
            $text = self::typed($row['post_title'] . ' | ' . $row['post_excerpt'] . ' | ' . $row['post_content']);
            $said = preg_match('/(?<![\p{L}\p{N}])' . preg_quote($name, '/') . '(?![\p{L}\p{N}])/u', $text) === 1;
            $meant = preg_match('~/' . $page['id'] . '\b~i', $field('oscar_entity_url') . ' ' . $row['post_content']) === 1;
            if ($pick && !$meant && $film) { // A pick is about a film of this season, and an old one can have the same name.
                $meant = strcasecmp(self::typed($field('film')), $name) === 0 && abs((int) $field('ceremony_year') - 1 - (int) $page['noms'][0]['year']) <= 1;
            } elseif (!$meant) {
                $meant = ($pick && strcasecmp(self::typed($field('person')), $name) === 0) || ($said && isset(self::named($text, $page)[$page['id']]));
            }
            if ($meant) {
                $words = self::plain(wp_strip_all_tags($row['post_content']));
                $notes[$pick ? 'picks' : 'facts'][] = array('id' => (int) $row['ID'], 'title' => self::plain($row['post_title']), 'words' => $words, 'named' => $pick ? array() : self::named(self::typed($words), $page));
            }
        }
        // The fact that names the page first says the most about it.
        usort($notes['facts'], function ($a, $b) use ($page) {
            $place = function ($fact) use ($page) { return array_search($page['id'], array_keys($fact['named']), true); };
            return ($place($a) === false ? 99 : $place($a)) <=> ($place($b) === false ? 99 : $place($b));
        });
        return $notes;
    }

    /** A fact about the page: the sentence in large letters, and a picture of every film and person that it names. */
    private static function facts($page) {
        $html = '';
        foreach (array_slice($page['notes']['facts'], 0, self::FACTS_MAX) as $index => $fact) {
            $stills = AAT_Film_Stills::frames(array_keys($fact['named']));
            $items = array();
            foreach ($fact['named'] as $id => $name) {
                $img = isset($stills[$id]) ? self::scene_of($stills[$id]) : self::face($id);
                if ($img !== '') {
                    $items[] = self::item($img, $name, '', self::plugin()->build_entity_url_from_id($id));
                }
            }
            $words = $fact['words'] !== '' && mb_strlen($fact['words']) <= self::FACT_MAX ? $fact['words'] : $fact['title'];
            $html .= self::band('fact-' . ($index + 1), $words, count($items) > 1 ? $items : array(), (string) get_permalink($fact['id']), count($items) === 2 ? ' is-pair' : '');
        }
        return $html;
    }

    /** The way on: the night, and a chain of nominations to somebody far away. */
    private static function onward($page) {
        $nom = $page['noms'][$page['first']];
        $far = array_diff_key(self::FAR, array($page['id'] => true));
        $to = array_keys($far)[hexdec(substr(md5($page['id']), 0, 4)) % count($far)];
        $connect = add_query_arg(array('from' => $page['id'], 'to' => $to), AAT_Ledger_Live::url('connect'));
        return '<nav class="llv llv-part llv-way" aria-label="Go on"><div class="llv-actions">'
            . '<a class="llv-button" href="' . esc_url($connect) . '"><span>' . esc_html('Connect ' . (mb_strlen($page['name']) > 26 ? 'this ' . $page['kind'] : $page['name']) . ' to ' . $far[$to]) . '</span></a>'
            . '<a class="llv-link" href="' . esc_url(self::plugin()->get_ceremony_url($nom['ceremony'])) . '">' . esc_html('All of the ' . self::plugin()->ordinal($nom['ceremony']) . ' Academy Awards') . '</a>'
            . '<a class="llv-link" href="' . esc_url('https://www.imdb.com/' . array_search($page['kind'], self::KINDS, true) . '/' . $page['id'] . '/') . '" rel="noopener">IMDb</a></div></nav>';
    }

    /** Every picture that the script loads when its turn comes. */
    private static function pictures($page, $html) {
        preg_match_all('/data-llv-picture="([^"]+)"/', $html, $faces);
        preg_match_all('/data-llv-(?:still|film)="([^"]+)"/', $html, $films);
        $stills = $main = array();
        foreach (array_unique(array_merge($films[1], array_filter(array_column($page['noms'], 'scene')))) as $key) {
            $stills[$key] = self::still_address($page['stills'][$key]);
            $main[$key] = self::aside($page['stills'][$key]);
        }
        // A poster is among the files, not among the stills. Beside a frame of the same film it has a name of its own.
        $scenes = array_map(function ($nom) use ($stills) { return $nom['scene'] ?: $nom['poster'] . (isset($stills[$nom['poster']]) ? ' poster' : ''); }, $page['noms']);
        $colors = array();
        foreach (count($scenes) > 1 ? array_unique($scenes) : array() as $key) {
            $colors[$key] = isset($page['stills'][$key]) ? AAT_Film_Stills::colors($page['stills'][$key]) : '';
        }
        $data = self::addresses(array_merge($faces[1], array_column($page['noms'], 'poster'))) + array('tmdb' => self::TMDB, 'wide' => self::wide_pattern(), 'stills' => (object) $stills, 'colors' => (object) array_filter($colors), 'main' => (object) array_filter($main), 'scenes' => $scenes);
        foreach (preg_grep('/ poster$/', $scenes) as $key) {
            $data['files']->$key = $data['files']->{strtok($key, ' ')};
        }
        return '<script type="application/json" data-llv-pictures>' . wp_json_encode($data, JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_SLASHES) . '</script>';
    }

    /* ------------------------------------------------------------------
     * The page
     * ------------------------------------------------------------------ */

    /** The parts of the page in their order, slug => HTML. */
    public static function sections($page) {
        $page['notes'] = self::notes($page);
        $parts = array('stage' => self::stage($page), 'people' => self::people($page), 'duels' => self::duels($page), 'facts' => self::facts($page), 'together' => self::partners($page), 'stories' => self::stories($page), 'onward' => self::onward($page));
        if (count($page['noms']) > 1) {
            // Below the strip and the race the pictures wait until the first look is complete (.llv-later in ledger-live.css). With 1 nomination these parts begin in the first screen.
            $parts = str_replace('<section class="llv llv-part', '<section class="llv llv-part llv-later', $parts);
        }
        return $parts + array('pictures' => self::pictures($page, implode('', $parts)));
    }

    /** The whole page for templates/entity-page.php. */
    public static function render() {
        $page = self::mine();
        if (!$page) {
            return self::missing();
        }
        $sections = (array) apply_filters('aat_entity_route_sections', self::sections($page), self::plugin()->get_route_context());
        return '<div class="llv-page llv-entity">' . implode('', $sections) . AAT_Ledger_Live::links() . '</div>';
    }

    /**
     * The winners of the last nights, 12 cards: Best Picture with its scenes, or for a person the 4 acting races with their
     * faces. They lead on from an address that the ledger does not hold.
     */
    private static function winners($acting) {
        $races = $acting ? array('actress-in-a-leading-role', 'actor-in-a-leading-role', 'actress-in-a-supporting-role', 'actor-in-a-supporting-role') : array('best-picture');
        $last = AAT_Atlas::last_night();
        $asks = array();
        for ($night = $last; $night > max(0, $last - 12 / count($races)); $night--) {
            foreach ($races as $race) {
                $asks[] = array($night, $race);
            }
        }
        $found = AAT_Read_API::race_records($asks);
        $won = array();
        foreach ($asks as list($night, $race)) {
            foreach ($found[$night . '/' . $race] ?? array() as $record) {
                $winner = $record['winner'] ? ($record[$acting ? 'nominees' : 'films'][0]['links'][0] ?? null) : null;
                if ($winner) {
                    $won[$winner['id']] = $winner + array('more' => ($acting ? self::short(self::called($record['category']['name'])) . ', ' : '') . $record['year_label']);
                }
            }
        }
        $stills = $acting ? array() : AAT_Film_Stills::frames(array_keys($won));
        return $won ? self::band('winners', $acting ? 'Acting winners' : 'Best Picture winners', array_map(function ($winner) use ($stills) {
            return self::item(isset($stills[$winner['id']]) ? self::scene_of($stills[$winner['id']], '50vw', '25vw') : self::face($winner['id']), $winner['name'], $winner['more'], $winner['url'], true);
        }, array_values($won)), '', $acting ? ' is-faces' : '') : '';
    }

    /** A film or person the ledger does not hold is a real 404. Its page leads on to the last winners. */
    private static function missing() {
        global $wp_query;
        if (is_object($wp_query)) {
            $wp_query->set_404();
        }
        status_header(404);
        nocache_headers();
        return '<div class="llv-page llv-entity"><section class="llv"><div class="llv-head"><h1 class="llv-title">This page is not in the ledger</h1>'
            . '<p class="llv-dek">The ledger holds every film and person with an Oscar nomination so far.</p>'
            . '<div class="llv-actions"><a class="llv-button" href="' . esc_url(self::plugin()->get_database_url()) . '"><span>Search the ledger</span></a></div></div></section>' . self::winners(self::asked()[0] === 'person') . AAT_Ledger_Live::links() . '</div>';
    }
}
