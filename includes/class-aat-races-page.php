<?php
/**
 * The page of all races, /{base}/categories/.
 *
 * Each race of today is one line: its name, and a strip of film with one cut from a scene of every
 * winner, the newest one first. All strips together show the winners of all years at once. A lens
 * shows the whole scene of one cut and leads to that year on the page of the race. Below it stand
 * the races that the Academy ended, its honors, and its awards for science, each with a picture.
 *
 * The strips are files of this plugin (assets/races/, listed in data/race-strips.php). A winner that
 * came after its strip, or whose scene changed since, gets a small picture of its own over that place.
 * Every link is server-rendered. The script (assets/js/ledger-races.js) moves the lens and the light.
 */

if (!defined('ABSPATH')) {
    exit;
}

require_once __DIR__ . '/class-aat-record-page.php';
require_once __DIR__ . '/class-aat-category-page.php';

final class AAT_Races_Page extends AAT_Record_Page {

    /** The lines: a short name for each race of today, and the races that went into it. A race that the ledger adds later gets a line at the end. */
    const LINES = array(
        'best-picture' => array('Best Picture', array('unique-and-artistic-picture')),
        'directing' => array('Director', array('directing-dramatic-picture', 'directing-comedy-picture')),
        'actor-in-a-leading-role' => array('Actor', array()),
        'actress-in-a-leading-role' => array('Actress', array()),
        'actor-in-a-supporting-role' => array('Supporting Actor', array()),
        'actress-in-a-supporting-role' => array('Supporting Actress', array()),
        'writing-original-screenplay' => array('Original Screenplay', array('writing-original-story')),
        'writing-adapted-screenplay' => array('Adapted Screenplay', array()),
        'cinematography' => array('Cinematography', array('cinematography-black-and-white', 'cinematography-color')),
        'film-editing' => array('Film Editing', array()),
        'art-direction' => array('Production Design', array('art-direction-black-and-white', 'art-direction-color')),
        'costume-design' => array('Costume Design', array('costume-design-black-and-white', 'costume-design-color')),
        'makeup-and-hairstyling' => array('Makeup and Hair', array()),
        'music-original-score' => array('Score', array('music-original-song-score-or-adaptation-score')),
        'music-original-song' => array('Song', array()),
        'sound-mixing' => array('Sound', array('sound-recording')),
        'sound-editing' => array('Sound Editing', array('special-achievement-award-sound-effects-editing', 'special-achievement-award-sound-effects', 'special-achievement-award-sound-editing')),
        'visual-effects' => array('Visual Effects', array('special-achievement-award-visual-effects')),
        'international-feature-film' => array('International Film', array('special-foreign-language-film-award')),
        'animated-feature-film' => array('Animated Feature', array()),
        'documentary-feature' => array('Documentary', array()),
        'documentary-short-subject' => array('Documentary Short', array()),
        'short-film-animated' => array('Animated Short', array()),
        'short-film-live-action' => array('Live Action Short', array('short-subject-one-reel', 'short-subject-two-reel', 'short-subject-comedy', 'short-subject-novelty', 'short-subject-color')),
        'casting' => array('Casting', array()),
    );

    const TOGETHER = 2; // So many winners of one year share a cut.
    const SINCE = 8;    // An older race fills its line, so no word has room behind it.

    // The files of a strip, by the width of one cut in pixels, and how wide a cut is painted (ledger-races.css).
    const CUTS = array(16, 24, 36, 60);
    const CUT_SIZE = '(min-width: 1100px) and (hover: hover) calc(%1$d * min(0.82vw - 0.7px, 2.4vh - 6px)), calc(%1$d * 30px)'; // A tenth less than the painted width: nobody sees it, and a MacBook needs half of the bytes.
    const FIRST_LINES = 6; // They stand on the first screen of a phone.
    /** Where the strips slide, the first look needs only the cuts beside the names. So many are in view on a large tablet. The script brings the whole strips after it. */
    const START = 22;
    const SLIDES = '(scripting: enabled) and (max-width: 1099.98px), (scripting: enabled) and (hover: none)'; // ledger-races.css asks the same.

    // The lens: on a phone as wide as the screen, on a computer as wide as ledger-races.css says.
    const LENS_WIDTHS = array(500, 780, 1280);
    const LENS_SIZES = '(min-width: 1100px) and (hover: hover) min(28vw, 62vh), (orientation: landscape) and (min-resolution: 2.5dppx) 24vw, (orientation: landscape) 36vw, (min-resolution: 2.5dppx) 66vw, 100vw';

    const FILMS_LIT = 3; // The films with the most Oscars.
    /** The person with the most Oscars from each of these crafts can light up the lines. */
    const CRAFTS_LIT = array('shorts', 'score', 'costume', 'writing', 'directing', 'acting');
    const CRAFT_OF = array(
        'original-writing' => 'writing', 'adapted-writing' => 'writing',
        'actor' => 'acting', 'actress' => 'acting', 'supporting-actor' => 'acting', 'supporting-actress' => 'acting',
    );

    const FACES_OF_AN_HONOR = 3;
    const FACES_LOOKED_AT = 12;

    public static function init() {
        add_filter('css_do_concat', array(__CLASS__, 'keep_sheet_in_place'), 10, 2);
        add_filter('jetpack_boost_async_style', array(__CLASS__, 'keep_sheet_in_place'), 10, 2);
        add_action('wp_head', array(__CLASS__, 'head'), 2);
        add_filter('jetpack_open_graph_tags', array(__CLASS__, 'share_tags'), 40);
    }

    /* ------------------------------------------------------------------
     * The request, the head and the files
     * ------------------------------------------------------------------ */

    public static function is_request() {
        return sanitize_text_field((string) get_query_var('aat_hub')) === 'categories';
    }

    public static function enqueue() {
        self::load('races');
    }

    /** The lines are the first thing on the page, so their sheet is never joined to others or loaded late. */
    public static function keep_sheet_in_place($decision, $handle) {
        return (string) $handle === 'aat-ledger-races' ? false : $decision;
    }

    public static function head() {
        if (!self::is_request()) {
            return;
        }
        echo '<link rel="canonical" href="' . esc_url(self::plugin()->get_categories_index_url()) . '" />' . "\n";
        if (self::page()['lines']) {
            echo '<meta name="description" content="' . esc_attr(self::description()) . '" />' . "\n";
        }
    }

    public static function share_tags($tags) {
        if (self::is_request() && is_array($tags) && self::page()['lines']) {
            $tags['og:description'] = self::description();
        }
        return $tags;
    }

    private static function description() {
        $races = self::races();
        return 'All ' . number_format_i18n(count($races)) . ' categories of the Academy Awards, with a scene of every winner since ' . substr(self::year(self::span($races)[0]), 0, 4) . '.';
    }

    /* ------------------------------------------------------------------
     * The ledger
     * ------------------------------------------------------------------ */

    /** Every winner, the newest first: award, ceremony, year, race, film, title, who, name. */
    private static function winners() {
        static $winners = null;
        return $winners = $winners ?? self::awards('f.winner = 1 ORDER BY f.ceremony DESC, f.source_award_id ASC');
    }

    /** @param string $which The condition and the order, ready for the database. */
    private static function awards($which) {
        global $wpdb;
        return (array) $wpdb->get_results(
            'SELECT f.source_award_id AS award, f.ceremony, f.year_label AS year, f.category_slug AS race, f.film_entity_id AS film, e.label AS title, f.primary_entity_id AS who, f.primary_label AS name'
            . " FROM {$wpdb->prefix}aat_award_facts f LEFT JOIN {$wpdb->prefix}aat_entities e ON e.entity_id = f.film_entity_id WHERE " . $which,
            ARRAY_A
        );
    }

    /** @return array ceremony => "2025" or "1927/28" */
    private static function years() {
        static $years = null;
        return $years = $years ?? array_column(self::winners(), 'year', 'ceremony');
    }

    private static function year($ceremony) {
        return (string) (self::years()[$ceremony] ?? '');
    }

    /** @return array slug => name, url, class, group, first, last, winners => rows. In the order of the Wall. */
    private static function races() {
        static $races = null;
        if ($races !== null) {
            return $races;
        }
        global $wpdb;
        $won = array();
        foreach (self::winners() as $winner) {
            $won[$winner['race']][] = $winner;
        }
        $races = $places = array();
        foreach ((array) $wpdb->get_results("SELECT category_slug AS slug, canonical_category AS canonical, award_class AS class FROM {$wpdb->prefix}aat_categories", ARRAY_A) as $race) {
            $slug = (string) $race['slug'];
            $winners = $won[$slug] ?? array();
            list($group, $places[$slug]) = AAT_Atlas::place($slug, $race['class']);
            $races[$slug] = array(
                'name' => AAT_Read_API::category_name($race['canonical']), 'url' => self::plugin()->get_category_url($race['canonical']),
                'class' => $race['class'], 'group' => $group, 'winners' => $winners,
                'last' => (int) ($winners[0]['ceremony'] ?? 0), 'first' => (int) ($winners ? end($winners)['ceremony'] : 0),
            );
        }
        uksort($races, function ($a, $b) use ($places) { return array($places[$a], $a) <=> array($places[$b], $b); });
        return $races;
    }

    /** An honor and an award for science have no nominees. */
    private static function is_honor($race) {
        return in_array($race['class'], array('Special', 'SciTech'), true);
    }

    /** @return array(first ceremony, newest ceremony) of the races of a night. */
    private static function span($races) {
        $of_a_night = array_filter($races, function ($race) { return $race['last'] > 0 && !self::is_honor($race); });
        return $of_a_night ? array(min(array_column($of_a_night, 'first')), max(array_column($of_a_night, 'last'))) : array(0, 0);
    }

    /** @return array film => its Oscars in the races of its night */
    private static function oscars() {
        static $oscars = null;
        if ($oscars === null) {
            $oscars = array();
            foreach (self::races() as $race) {
                foreach (self::is_honor($race) ? array() : $race['winners'] as $winner) {
                    $oscars[$winner['film']] = ($oscars[$winner['film']] ?? 0) + 1;
                }
            }
            unset($oscars['']);
        }
        return $oscars;
    }

    /** Who stands beside the film: the winner of a race about a person, the song, or the country. */
    private static function named($race, $winner, $songs) {
        if ($winner['race'] === 'music-original-song') {
            $song = self::plain($songs[(int) $winner['award']] ?? '');
            return $song === '' ? '' : "\u{201C}" . implode("\u{201D} and \u{201C}", array_map('trim', explode('|', $song))) . "\u{201D}";
        }
        $name = self::plain($winner['name']);
        if ($winner['race'] === AAT_Category_Page::COUNTRIES) {
            $country = trim(explode(';', $name)[0]); // "Italy; Dino De Laurentiis and Carlo Ponti, Producers"
            return AAT_Category_Page::COUNTRY_NAMES[$country] ?? $country;
        }
        return in_array($race['group'], self::FACES, true) ? self::person($name) : '';
    }

    /* ------------------------------------------------------------------
     * The lines
     * ------------------------------------------------------------------ */

    /**
     * @return array newest, columns, films => array(title, Oscars, still, poster ID), lines => slug => name, url,
     *               races => slugs, cells => array(column, place of the race, film ID, who, scene of this race, award, part, parts)
     */
    private static function page() {
        static $page = null;
        if ($page !== null) {
            return $page;
        }
        global $wpdb;
        $races = self::races();
        list($first, $newest) = self::span($races);
        $page = array('newest' => $newest, 'columns' => $newest - $first + 1, 'films' => array(), 'lines' => array());
        if ($newest < 1) {
            return $page;
        }
        $lines = array_intersect_key(self::LINES, $races);
        $taken = array_merge(array_keys($lines), ...array_column($lines, 1));
        foreach ($races as $slug => $race) {
            if ($race['last'] === $newest && !self::is_honor($race) && !in_array($slug, $taken, true)) {
                $lines[$slug] = array($race['name'], array());
            }
        }
        $songs = array_column((array) $wpdb->get_results($wpdb->prepare(
            "SELECT f.source_award_id AS award, a.detail FROM {$wpdb->prefix}aat_award_facts f INNER JOIN {$wpdb->prefix}academy_awards a ON a.id = f.source_award_id WHERE f.winner = 1 AND f.category_slug = %s",
            'music-original-song'
        ), ARRAY_A), 'detail', 'award');
        $stills = AAT_Film_Stills::frames(array_values(array_unique(array_filter(array_column(self::winners(), 'film')))));
        foreach (self::winners() as $winner) {
            if (AAT_Film_Stills::poster_instead($winner['film'], $winner['race'])) {
                unset($stills[$winner['film']]);
            }
        }
        $bare = array_filter(self::winners(), function ($winner) use ($stills) { return $winner['film'] !== '' && !isset($stills[$winner['film']]); });
        AAT_Ledger_Media::prime(array_merge(array_column($bare, 'film'), array_column($bare, 'who')));
        $oscars = self::oscars();
        foreach ($lines as $slug => list($name, $before)) {
            $slugs = array_values(array_filter(array_merge(array($slug), $before), function ($one) use ($races) { return !empty($races[$one]['winners']); }));
            $years = array();
            foreach ($slugs as $place => $one) {
                foreach ($races[$one]['winners'] as $winner) {
                    $film = $winner['film'];
                    $poster = isset($stills[$film]) ? '' : self::pictured(array_filter(array($film, $winner['who'])));
                    if (count($years[$winner['ceremony']] ?? array()) === self::TOGETHER || isset($years[$winner['ceremony']][$film]) || (!isset($stills[$film]) && $poster === '')) {
                        continue;
                    }
                    $page['films'][$film] = $page['films'][$film] ?? array('title' => self::plain($winner['title']), 'oscars' => $oscars[$film] ?? 0, 'still' => $stills[$film] ?? array(), 'poster' => $poster);
                    $years[$winner['ceremony']][$film] = array($newest - (int) $winner['ceremony'], $place, $film, self::named($races[$one], $winner, $songs), AAT_Film_Stills::of_race($film, $one, array($winner['who'])), (int) $winner['award']);
                }
            }
            krsort($years);
            $cells = array();
            foreach ($years as $winners) {
                foreach (array_values($winners) as $part => $cell) {
                    $cells[] = array_merge($cell, array($part, count($winners)));
                }
            }
            if ($cells) {
                $page['lines'][$slug] = array('name' => $name, 'url' => $races[$slug]['url'], 'races' => $slugs, 'cells' => $cells);
            }
        }
        return $page;
    }

    /** The short name of a picture in data/race-strips.php. */
    private static function mark($still) {
        if (!$still) {
            return '~';
        }
        return $still['attachment'] ? 'a' : substr(basename($still['url']), 0, 8);
    }

    /** The strip of one race, and a small picture for each winner that is not in it. */
    private static function strip($slug, $line, $films, $newest, $early) {
        static $strips = null;
        $strips = $strips ?? (array) require AAT_PLUGIN_DIR . 'data/race-strips.php';
        list($last, $first, $version, $marks) = $strips[$slug] ?? array(0, 1, '', '');
        $marks = explode(' ', $marks);
        $html = '';
        if ($last >= $first) {
            $count = $last - $first + 1;
            $url = AAT_PLUGIN_URL . 'assets/races/' . $slug . '-%s.webp?v=' . $version;
            $set = array_map(function ($cut) use ($url, $count) { return esc_url(sprintf($url, $cut)) . ' ' . $cut * $count . 'w'; }, self::CUTS);
            $html = '<img class="llv-line__film" src="' . esc_url(sprintf($url, 24)) . '" srcset="' . implode(', ', $set) . '" sizes="' . sprintf(self::CUT_SIZE, $count) . '" style="--at:' . ($newest - $last) . ';--cuts:' . $count . '"'
                . ' width="' . 24 * $count . '" height="36" alt="" decoding="async"' . ($early ? '' : ' loading="lazy"') . '>';
            if ($count > self::START) {
                $html = '<picture class="llv-line__start" style="--start:' . self::START . '"><source media="' . self::SLIDES . '" srcset="' . esc_url(sprintf($url, 'start')) . '">' . $html . '</picture>';
            }
        }
        foreach ($line['cells'] as $cell) {
            list($column, , $film, , $scene, , $part, $parts) = $cell;
            $still = $scene ?: $films[$film]['still'];
            $there = explode(',', $marks[$last - $newest + $column] ?? '');
            if ($column >= $newest - $last && count($there) === $parts && $there[$part] === self::mark($still)) {
                continue;
            }
            $set = $still ? self::still_set($still) : self::crops($films[$film]['poster']);
            $html .= '<img class="llv-line__cut" src="' . esc_url(reset($set)) . '" style="--at:' . $column . ';--part:' . $part . ';--parts:' . $parts . '" data-llv-cut="' . $column . '.' . $part . '" width="36" height="54" alt="" loading="lazy" decoding="async">';
        }
        return $html;
    }

    /** "since 1981", or the years of a race that the Academy ended, behind the last cut of a line that is not full. */
    private static function since($line, $newest) {
        $newest_cell = $line['cells'][0][0];
        $oldest = end($line['cells'])[0];
        if ($newest - $oldest < self::SINCE) {
            return '';
        }
        $years = $newest_cell === 0 ? 'since ' . self::year($newest - $oldest) : self::year($newest - $oldest) . ' to ' . self::year($newest - $newest_cell);
        return '<span class="llv-line__since" style="--at:' . ($oldest + 1) . '">' . esc_html($years) . '</span>';
    }

    /** What the lens says about one cell: year, name, race, and how many Oscars the film won. */
    private static function said($page, $line, $cell) {
        $races = self::races();
        $film = $page['films'][$cell[2]];
        $race = $races[$line['races'][$cell[1]]];
        $leads = $cell[3] !== '' && $line['races'][$cell[1]] !== AAT_Category_Page::COUNTRIES;
        return array(
            'year' => self::year($page['newest'] - $cell[0]),
            'name' => $leads ? $cell[3] : $film['title'],
            'race' => $race['name'] . ($cell[3] === '' ? '' : ', ' . ($leads ? $film['title'] : $cell[3])),
            'mark' => $film['oscars'] > 1 ? self::count($film['oscars'], 'Oscar') . ' that night' : '',
            'url' => $race['url'] . '#' . substr(self::year($page['newest'] - $cell[0]), 0, 4),
        );
    }

    /** The first scene is the largest picture of the first screen on a phone, so it comes before the strips. */
    private static function lens($page) {
        $line = reset($page['lines']);
        $cell = $line['cells'][0];
        $said = self::said($page, $line, $cell);
        $film = $page['films'][$cell[2]];
        $still = $cell[4] ?: $film['still'];
        $set = $still ? array_intersect_key(self::still_set($still), array_flip(self::LENS_WIDTHS)) : self::crops($film['poster']);
        $sources = array();
        foreach ($set as $width => $url) {
            $sources[] = esc_url($url) . ' ' . $width . 'w';
        }
        return '<div class="llv-lens" data-llv-lens><a class="llv-lens__link" href="' . esc_url($said['url']) . '" data-llv-go><span class="llv-lens__screen" data-llv-screen><img class="llv-lens__img" src="' . esc_url($set[780] ?? end($set)) . '" srcset="' . implode(', ', $sources) . '" sizes="' . self::LENS_SIZES . '"'
            . ' width="780" height="439" alt="" fetchpriority="high" decoding="async"' . ($still ? self::out_of_focus($still, '50% 50%') : '') . '></span><span class="llv-lens__words"><span class="llv-lens__year" data-llv-year>' . esc_html($said['year']) . '</span> <span class="llv-lens__name" data-llv-name>' . esc_html($said['name']) . '</span>'
            . ' <span class="llv-lens__race"><span data-llv-race>' . esc_html($said['race']) . '</span> <span class="llv-lens__mark" data-llv-mark>' . esc_html($said['mark']) . '</span></span></span></a></div>';
    }

    private static function weave($page) {
        $plugin = self::plugin();
        $races = self::races();
        $newest = $page['newest'];
        $html = '<section class="llv llv-weave" data-ledger-weave aria-labelledby="llv-weave-title" style="--columns:' . $page['columns'] . ';--lines:' . count($page['lines']) . '">'
            . '<div class="llv-weave__head"><nav class="llv-trail" aria-label="Breadcrumb"><a href="' . esc_url($plugin->get_database_url()) . '">Oscar Ledger</a></nav>'
            . '<h1 class="llv-title" id="llv-weave-title">Every Oscar race</h1><p class="llv-dek">' . esc_html('All ' . number_format_i18n(count($races)) . ' categories. Each picture is a winner, from ' . self::year($newest) . ' back to ' . substr(self::year($newest - $page['columns'] + 1), 0, 4) . '.') . '</p></div>'
            . '<div class="llv-weave__stage" data-llv-stage>' . self::lens($page) . '<div class="llv-weave__film" data-llv-film><ol class="llv-weave__lines" data-llv-lines>';
        $number = 0;
        foreach ($page['lines'] as $slug => $line) {
            $html .= '<li class="llv-line" style="--n:' . $number . '"><a class="llv-line__name" href="' . esc_url($line['url']) . '"><span>' . esc_html($line['name']) . '</span></a>'
                . '<span class="llv-line__strip" aria-hidden="true">' . self::strip($slug, $line, $page['films'], $newest, $number < self::FIRST_LINES) . self::since($line, $newest) . '</span></li>';
            $number++;
        }
        $html .= '</ol><ol class="llv-weave__years" aria-hidden="true">';
        foreach (self::years() as $ceremony => $year) {
            if ((int) $year % 10 === 0 && $newest - $ceremony >= 0) {
                $html .= '<li style="--at:' . ($newest - $ceremony) . '">' . esc_html(substr($year, 0, 4)) . '</li>';
            }
        }
        return $html . '</ol></div></div>' . self::lights($page) . '<p class="llv-sr" role="status" data-llv-spoken></p>'
            . '<script type="application/json" data-llv-data>' . wp_json_encode(self::data($page), JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) . '</script></section>';
    }

    /**
     * What the lens needs, for the script.
     *
     * @return array years => labels, the newest first; films => array(title, Oscars, still or poster ID, where a year shows it);
     *               lines => array(array(race, address, does a name lead), cells => array(column, race, film, who, scene of this race)); and the patterns of the pictures
     */
    private static function data($page) {
        $races = self::races();
        $places = array_flip(array_keys($page['films']));
        $plain = array(); // The films that a year shows with their own picture. In all other years stands a scene of the race.
        foreach ($page['lines'] as $line) {
            $plain += array_flip(array_column(array_filter($line['cells'], function ($cell) { return !$cell[4]; }), 2));
        }
        $films = array();
        foreach ($page['films'] as $id => $film) {
            $films[] = array($film['title'], $film['oscars'], !isset($plain[$id]) ? '' : ($film['still'] ? self::still_address($film['still']) : $film['poster']));
        }
        $lines = array();
        foreach ($page['lines'] as $line) {
            $lines[] = array(
                array_map(function ($slug) use ($races) {
                    $names = $slug !== AAT_Category_Page::COUNTRIES;
                    return array($races[$slug]['name'], $races[$slug]['url'], $names ? 1 : 0);
                }, $line['races']),
                array_map(function ($cell) use ($places) {
                    $more = $cell[4] ? array($cell[3], self::still_address($cell[4])) : array_filter(array($cell[3]), 'strlen');
                    return array_merge(array($cell[0], $cell[1], $places[$cell[2]]), $more);
                }, $line['cells']),
            );
        }
        $years = array();
        for ($column = 0; $column < $page['columns']; $column++) {
            $years[] = self::year($page['newest'] - $column);
        }
        $posters = array_filter(array_column($films, 2), function ($picture) { return is_string($picture) && $picture !== '' && $picture[0] !== '/'; });
        return array('years' => $years, 'films' => $films, 'lines' => $lines, 'tmdb' => self::TMDB, 'wide' => self::wide_pattern()) + self::addresses($posters);
    }

    /* ------------------------------------------------------------------
     * The lights
     * ------------------------------------------------------------------ */

    /** Each light shows some of the winners in all lines at once: one film, one person, or the films with a review here. */
    private static function lights($page) {
        $cells = $of_award = array();
        foreach (array_values($page['lines']) as $line => $one) {
            foreach ($one['cells'] as $index => $cell) {
                $cells[$cell[2]][] = $of_award[$cell[5]] = $line . '.' . $index;
            }
        }
        $lights = $decades = array();
        $films = $page['films'];
        uasort($films, function ($a, $b) { return $b['oscars'] <=> $a['oscars']; }); // Of 2 films with as many Oscars the newer one stands first.
        foreach ($films as $film => $one) {
            list($line, $index) = explode('.', $cells[$film][0]);
            $decade = substr(self::year($page['newest'] - array_values($page['lines'])[$line]['cells'][$index][0]), 0, 3);
            $decades[$decade] = $decades[$decade] ?? $film;
        }
        krsort($decades);
        $lights[] = array('Most Oscars of each decade', self::count(count($decades), 'film'), '', array_merge(...array_map(function ($film) use ($cells) { return $cells[$film]; }, array_values($decades))));
        foreach (array_slice($films, 0, self::FILMS_LIT, true) as $film => $one) {
            $lights[] = array($one['title'], self::count($one['oscars'], 'Oscar'), $film, $cells[$film]);
        }
        foreach (self::most_awarded() as $id => $person) {
            $lights[] = array($person['name'], self::count(count($person['awards']), 'Oscar'), $id, array_values(array_intersect_key($of_award, array_flip($person['awards']))));
        }
        $reviewed = array_intersect_key($cells, self::reviewed(array_keys($cells)));
        if ($reviewed) {
            $lights[] = array('Reviewed on Lunara Film', self::count(count($reviewed), 'film'), '', array_merge(...array_values($reviewed)));
        }
        $html = '';
        foreach ($lights as list($name, $count, $id, $on)) {
            if (!$on) {
                continue;
            }
            $face = self::pictured(array($id));
            $html .= '<button class="llv-light' . ($face === '' ? '' : ' has-face') . '" type="button" aria-pressed="false" data-llv-light="' . esc_attr(implode(' ', $on)) . '">' . self::plate($face)
                . '<span class="llv-light__words"><span class="llv-light__label">' . esc_html($name) . '</span> <span class="llv-light__count">' . esc_html($count) . '</span></span></button>';
        }
        return $html === '' ? '' : '<div class="llv-lights" data-llv-lights hidden><div class="llv-lights__row" role="group" aria-label="Light up some of the winners">' . $html . '</div></div>';
    }

    /** @return array ID => name, awards. The person with the most Oscars from each craft, the most first. */
    private static function most_awarded() {
        $races = self::races();
        $people = array();
        foreach (self::credited() as $award => $credits) {
            foreach ($credits as $credit) {
                $race = $races[$credit['race']] ?? null;
                if ($race && !self::is_honor($race)) {
                    $craft = self::CRAFT_OF[$race['group']] ?? $race['group'];
                    $people[$credit['id']] = $people[$credit['id']] ?? array('name' => self::plain($credit['name']), 'awards' => array(), 'crafts' => array());
                    $people[$credit['id']]['awards'][] = $award;
                    $people[$credit['id']]['crafts'][$craft] = ($people[$credit['id']]['crafts'][$craft] ?? 0) + 1;
                }
            }
        }
        uasort($people, function ($a, $b) { return count($b['awards']) <=> count($a['awards']) ?: strcasecmp($a['name'], $b['name']); });
        $most = array();
        foreach (self::CRAFTS_LIT as $craft) { // Of 2 people with as many Oscars in one craft, the one with more Oscars in all.
            $of_craft = array_map(function ($person) use ($craft) { return $person['crafts'][$craft] ?? 0; }, $people);
            $most[] = array_search(max($of_craft), $of_craft, true);
        }
        return array_intersect_key($people, array_flip($most));
    }

    /** @return array award => the people of its credit: id, name, race. The newest award first. */
    private static function credited() {
        static $credited = null;
        if ($credited === null) {
            global $wpdb;
            $credited = array();
            foreach ((array) $wpdb->get_results(
                "SELECT f.source_award_id AS award, f.category_slug AS race, n.entity_id AS id, e.label AS name FROM {$wpdb->prefix}aat_award_nominees n INNER JOIN {$wpdb->prefix}aat_award_facts f ON f.source_award_id = n.source_award_id"
                . " INNER JOIN {$wpdb->prefix}aat_entities e ON e.entity_id = n.entity_id WHERE f.winner = 1 AND n.entity_id LIKE 'nm%' ORDER BY f.ceremony DESC, f.source_award_id ASC",
                ARRAY_A
            ) as $credit) {
                $credited[(int) $credit['award']][$credit['id']] = $credit;
            }
        }
        return $credited;
    }

    /* ------------------------------------------------------------------
     * The other awards
     * ------------------------------------------------------------------ */

    /**
     * Every race without a line of its own. A race that ended shows a film that won it, the one with
     * the most Oscars that has no place here yet. An honor shows the faces of the last people who got
     * it. An award for science names no film: it shows the film that won Visual Effects in one of its
     * nights, and says so. A new race before its first night shows the film of a nominee.
     */
    private static function others($page) {
        global $wpdb;
        $shelves = array('New this year' => array(), 'Races that the Academy ended' => array(), 'Honors' => array(), 'Science and technology' => array());
        foreach (array_diff_key(self::races(), $page['lines']) as $slug => $race) {
            $shelf = $race['class'] === 'SciTech' ? 'Science and technology' : ($race['class'] === 'Special' ? 'Honors' : 'Races that the Academy ended');
            if (!$race['winners']) {
                $race['winners'] = self::awards($wpdb->prepare('f.category_slug = %s AND f.official = 1 ORDER BY f.source_award_id ASC', $slug));
                $shelf = 'New this year';
            }
            if ($race['winners']) {
                $shelves[$shelf][] = $race;
            }
        }
        $shown = array((string) reset($page['lines'])['cells'][0][2] => true);
        $html = '';
        foreach ($shelves as $title => $races) {
            $items = '';
            usort($races, function ($a, $b) { return $b['last'] <=> $a['last']; });
            foreach ($races as $race) {
                list($picture, $words) = self::faces($race) ?: self::scene($race, $shown) ?: self::posters($race) ?: array('', '');
                $from = self::year($race['first']);
                $to = self::year($race['last']);
                $once = $from !== '' && strpos($words, $from) === false ? $from : ''; // "Sunrise, 1927/28" says the only year already.
                $years = !$race['last'] ? self::OPEN : ($from === $to ? $once : $from . ' to ' . $to);
                $items .= '<li class="llv-onward__item' . ($picture === '' ? ' is-plain' : '') . '"><a class="llv-onward__link" href="' . esc_url($race['url']) . '">' . $picture . '<span class="llv-onward__race">' . esc_html($race['name']) . '</span>'
                    . implode('', array_map(function ($line) { return '<span class="llv-onward__film">' . esc_html($line) . '</span>'; }, array_filter(array($years, $words), 'strlen'))) . '</a></li>';
            }
            $html .= $items === '' ? '' : '<section class="llv llv-onward llv-later"><h2 class="llv-subtitle is-answer">' . esc_html($title) . '</h2><ul class="llv-onward__row">' . $items . '</ul></section>';
        }
        return $html . '<div class="llv llv-actions"><a class="llv-button" href="' . esc_url(self::plugin()->get_ceremonies_index_url()) . '"><span>All ceremonies</span></a>'
            . '<a class="llv-link" href="' . esc_url(self::plugin()->get_database_url()) . '">The whole ledger</a></div>';
    }

    /** The last people who got an award that names no film. @return array(HTML, words), or array() when it names one or nobody has a portrait. */
    private static function faces($race) {
        if ($race['class'] === 'SciTech' || $race['winners'][0]['film'] !== '') {
            return array();
        }
        $people = array();
        foreach (array_intersect_key(self::credited(), array_flip(array_column($race['winners'], 'award'))) as $credits) {
            $people += array_map(array(__CLASS__, 'person'), array_column($credits, 'name', 'id'));
        }
        return self::side_by_side($people);
    }

    /** The posters of the last films that won a race of which no film has a still. */
    private static function posters($race) {
        return self::side_by_side(array_filter(array_map(array(__CLASS__, 'plain'), array_column($race['winners'], 'title', 'film')), 'strlen'));
    }

    /** @param array $names ID => name. @return array(HTML, words) of the first ones that have a picture, or array(). */
    private static function side_by_side($names) {
        $shown = array();
        $names = array_slice($names, 0, self::FACES_LOOKED_AT, true);
        AAT_Ledger_Media::prime(array_keys($names));
        foreach ($names as $id => $name) {
            if (count($shown) < self::FACES_OF_AN_HONOR && AAT_Ledger_Media::for_id($id)) {
                $shown[$name] = self::thumb('llv-onward__face', self::crops($id), array(240, 400), self::DOOR_FACE_SIZES);
            }
        }
        return $shown ? array('<span class="llv-onward__faces" style="--faces:' . count($shown) . '">' . implode('', $shown) . '</span>', self::listed(array_keys($shown))) : array();
    }

    /** @return array(HTML, words), or array() when no film of this race has a still. */
    private static function scene($race, &$shown) {
        $of_science = $race['class'] === 'SciTech';
        $winners = $race['winners'];
        if ($of_science) {
            $nights = array_flip(array_column($winners, 'ceremony'));
            $winners = array_filter(self::races()['visual-effects']['winners'] ?? array(), function ($winner) use ($nights) { return isset($nights[$winner['ceremony']]); });
        }
        $films = array();
        foreach ($winners as $winner) {
            $films[$winner['film']] = $films[$winner['film']] ?? $winner;
        }
        unset($films['']);
        $stills = AAT_Film_Stills::frames(array_keys($films));
        $films = array_filter(array_intersect_key($films, $stills), function ($winner) { return !AAT_Film_Stills::poster_instead($winner['film'], $winner['race']); });
        $oscars = self::oscars();
        uasort($films, function ($a, $b) use ($shown, $of_science, $oscars) {
            $order = function ($film) use ($shown, $of_science, $oscars) { return array(isset($shown[$film['film']]) ? 1 : 0, $of_science ? 0 : -($oscars[$film['film']] ?? 0), -$film['ceremony']); };
            return $order($a) <=> $order($b);
        });
        $film = reset($films);
        if (!$film) {
            return array();
        }
        $shown[$film['film']] = true;
        $still = AAT_Film_Stills::for_race($film['film'], $film['race'], array($film['who']));
        return array(self::thumb('llv-onward__img', self::still_set($still), array(300, 500, 780), self::DOOR_SIZES), ($of_science || !$race['last'] ? 'Scene from ' : '') . self::plain($film['title']) . ', ' . $film['year']);
    }

    /* ------------------------------------------------------------------
     * The page
     * ------------------------------------------------------------------ */

    /** The parts of the page in their order, slug => HTML. */
    public static function sections($words = '') {
        $page = self::page();
        return array('races' => self::weave($page), 'words' => $words === '' ? '' : '<div class="llv llv-weave__words">' . $words . '</div>', 'awards' => self::others($page));
    }

    /**
     * The whole page for templates/hub-page.php.
     *
     * @param string $words What an editor wrote on the WordPress page of this address, ready to print.
     */
    public static function render($words = '') {
        if (!self::page()['lines']) {
            nocache_headers();
            return '<div class="llv-page llv-races"><section class="llv"><div class="llv-head"><h1 class="llv-title">Every Oscar race</h1><p class="llv-dek">The ledger is being updated. Please try again in a few minutes.</p></div></section>' . AAT_Ledger_Live::links() . '</div>';
        }
        $sections = (array) apply_filters('aat_hub_route_sections', self::sections($words), self::plugin()->get_route_context());
        return '<div class="llv-page llv-races">' . implode('', $sections) . AAT_Ledger_Live::links() . '</div>';
    }
}
