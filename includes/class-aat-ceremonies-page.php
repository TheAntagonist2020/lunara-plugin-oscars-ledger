<?php
/**
 * The page of all ceremonies, /{base}/ceremonies/: a journey through the years.
 *
 * One scene of a Best Picture fills the screen. Below it stands a strip with a narrow cut from
 * every Best Picture, and a reader moves through the years on it. Who won that night opens after
 * a tap. The words, the scene and the faces of the newest night are server-rendered, and a closed
 * list holds a real link to every ceremony. The script (assets/js/ledger-ceremonies.js) takes the
 * other nights from the data in the page.
 */

if (!defined('ABSPATH')) {
    exit;
}

final class AAT_Ceremonies_Page {

    /** The races of the night that the page names, in this order: what the Academy calls them, and what stands under a face. */
    const RACES = array(
        'directing' => 'Director',
        'directing-dramatic-picture' => 'Director',
        'directing-comedy-picture' => 'Director',
        'actor-in-a-leading-role' => 'Actor',
        'actress-in-a-leading-role' => 'Actress',
        'actor-in-a-supporting-role' => 'Supporting Actor',
        'actress-in-a-supporting-role' => 'Supporting Actress',
    );

    const FACE_WIDTHS = array(200, 320); // A face is 110 pixels wide on a phone.
    const CACHE_TTL = 21600; // 6 hours, as long as the pictures (AAT_Ledger_Media).
    const FORMAT = 1;

    public static function init() {
        add_filter('css_do_concat', array(__CLASS__, 'keep_sheet_in_place'), 10, 2);
        add_filter('jetpack_boost_async_style', array(__CLASS__, 'keep_sheet_in_place'), 10, 2);
        add_action('wp_head', array(__CLASS__, 'head'), 2);
        add_filter('jetpack_open_graph_tags', array(__CLASS__, 'share_tags'), 40);
    }

    public static function is_request() {
        return sanitize_text_field((string) get_query_var('aat_hub')) === 'ceremonies';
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
        wp_enqueue_style('aat-ledger-ceremonies', AAT_PLUGIN_URL . 'assets/css/ledger-ceremonies.css', array('aat-ledger-live'), $version('assets/css/ledger-ceremonies.css'));
        foreach (array('ledger-atlas' => array(), 'ledger-ceremonies' => array('aat-ledger-atlas')) as $name => $needs) {
            wp_enqueue_script('aat-' . $name, AAT_PLUGIN_URL . 'assets/js/' . $name . '.js', $needs, $version('assets/js/' . $name . '.js'), true);
            wp_script_add_data('aat-' . $name, 'strategy', 'defer');
        }
    }

    /** The scene is the first thing on the page, so its sheet is never joined to others or loaded late. */
    public static function keep_sheet_in_place($decision, $handle) {
        return (string) $handle === 'aat-ledger-ceremonies' ? false : $decision;
    }

    public static function head() {
        if (!self::is_request()) {
            return;
        }
        echo '<link rel="canonical" href="' . esc_url(self::plugin()->get_ceremonies_index_url()) . '" />' . "\n";
        echo '<meta name="description" content="' . esc_attr(self::summary()) . '" />' . "\n";
        echo '<link rel="preconnect" href="https://image.tmdb.org" />' . "\n";
    }

    public static function share_tags($tags) {
        if (!self::is_request() || !is_array($tags)) {
            return $tags;
        }
        $tags['og:title'] = self::title();
        $tags['og:description'] = self::summary();
        $tags['og:url'] = self::plugin()->get_ceremonies_index_url();
        return $tags;
    }

    private static function title() {
        $nights = self::nights();
        return $nights ? 'Every Oscar ceremony since ' . (int) $nights[0]['year'] : 'Every Oscar ceremony';
    }

    private static function summary() {
        $nights = self::nights();
        $newest = end($nights);
        return $newest ? sprintf('%d ceremonies, from %s in %d to %s in %d: a scene from every Best Picture, and who won each night.', count($nights), $nights[0]['film'], (int) $nights[0]['year'], $newest['film'], (int) $newest['year']) : 'Every Academy Awards ceremony, and who won each night.';
    }

    /* ------------------------------------------------------------------
     * The nights
     * ------------------------------------------------------------------ */

    /**
     * Every ceremony with a Best Picture, the oldest first. A ceremony between its nominations and
     * its night has none yet, so it joins when the envelope opens.
     *
     * @return array number, year, id and film (the Best Picture), wins, nominations, top (the film with
     *               more Oscars, or null), scene (AAT_Scenes::of()), people (role, name, id, picture), review
     */
    public static function nights() {
        static $nights = null;
        if ($nights !== null) {
            return $nights;
        }
        $key = 'aat_nights_' . substr(md5(AAT_VERSION . self::FORMAT . AAT_Atlas::key()), 0, 12);
        $nights = get_transient($key);
        if (!is_array($nights) || !$nights) {
            $nights = self::read();
            if ($nights) {
                set_transient($key, $nights, self::CACHE_TTL);
            }
        }
        return $nights;
    }

    private static function read() {
        global $wpdb;
        $facts = $wpdb->prefix . 'aat_award_facts';
        $winners = $wpdb->get_results(
            "SELECT f.ceremony, c.year_label AS year, f.film_entity_id AS id, e.label AS film
            FROM $facts f INNER JOIN {$wpdb->prefix}aat_ceremonies c ON c.ceremony = f.ceremony INNER JOIN {$wpdb->prefix}aat_entities e ON e.entity_id = f.film_entity_id
            WHERE f.category_slug = 'best-picture' AND f.winner = 1 ORDER BY f.ceremony ASC, f.source_award_id ASC",
            ARRAY_A
        );
        // What the page of a ceremony counts: an award without nominees is an Oscar of no film here.
        $tally = $wpdb->get_results(
            "SELECT f.ceremony, f.film_entity_id AS id, e.label AS film, SUM(f.winner) AS wins, SUM(CASE WHEN f.winner = 1 OR f.official = 1 THEN 1 ELSE 0 END) AS nominations
            FROM $facts f INNER JOIN {$wpdb->prefix}aat_entities e ON e.entity_id = f.film_entity_id INNER JOIN {$wpdb->prefix}aat_categories k ON k.category_slug = f.category_slug
            WHERE k.award_class NOT IN ('Special', 'SciTech') GROUP BY f.ceremony, f.film_entity_id, e.label HAVING SUM(f.winner) > 0 ORDER BY f.ceremony ASC, wins DESC, nominations DESC",
            ARRAY_A
        );
        $races = array_keys(self::RACES);
        // With the name on the award: the Coens also have one nomination together under an invented name.
        $people = $wpdb->get_results($wpdb->prepare(
            "SELECT f.ceremony, f.category_slug AS race, n.entity_id AS id, n.entity_label AS name
            FROM $facts f INNER JOIN {$wpdb->prefix}aat_award_nominees n ON n.source_award_id = f.source_award_id
            WHERE f.winner = 1 AND n.entity_id LIKE %s AND f.category_slug IN (" . implode(',', array_fill(0, count($races), '%s')) . ') ORDER BY f.ceremony ASC, f.source_award_id ASC, n.nominee_ordinal ASC',
            array_merge(array('nm%'), $races)
        ), ARRAY_A);

        $nights = array();
        foreach ((array) $winners as $row) {
            $number = (int) $row['ceremony'];
            if (!isset($nights[$number])) {
                $nights[$number] = array('number' => $number, 'year' => (string) $row['year'], 'id' => (string) $row['id'], 'film' => self::text($row['film']), 'wins' => 0, 'nominations' => 0, 'top' => null, 'scene' => AAT_Scenes::of($row['id']), 'people' => array(), 'review' => '');
            }
        }
        foreach ((array) $tally as $row) {
            $number = (int) $row['ceremony'];
            if (!isset($nights[$number])) {
                continue;
            }
            if ($row['id'] === $nights[$number]['id']) {
                $nights[$number]['wins'] = (int) $row['wins'];
                $nights[$number]['nominations'] = (int) $row['nominations'];
            } elseif ($nights[$number]['wins'] < 1 && ($nights[$number]['top'] === null)) {
                $nights[$number]['top'] = array('id' => (string) $row['id'], 'film' => self::text($row['film']), 'wins' => (int) $row['wins']);
            }
        }
        foreach ($nights as &$night) {
            if ($night['top'] && $night['top']['wins'] <= $night['wins']) {
                $night['top'] = null;
            }
        }
        unset($night);
        $portraits = array_intersect_key(AAT_Ledger_Media::portraits(), array_flip(array_column((array) $people, 'id')));
        if ($portraits && function_exists('_prime_post_caches')) {
            _prime_post_caches(array_values($portraits), false, true);
        }
        foreach ((array) $people as $row) {
            $number = (int) $row['ceremony'];
            if (isset($nights[$number])) {
                $nights[$number]['people'][$row['race'] . $row['id']] = array('race' => (string) $row['race'], 'name' => AAT_Atlas::person($row['name']), 'id' => (string) $row['id'], 'picture' => self::face($row['id'], $portraits));
            }
        }
        $reviews = self::reviews(array_column($nights, 'id'));
        $order = array_flip($races);
        foreach ($nights as &$night) {
            usort($night['people'], function ($a, $b) use ($order) { return $order[$a['race']] <=> $order[$b['race']]; });
            $night['review'] = $reviews[$night['id']] ?? '';
        }
        unset($night);
        return array_values($nights);
    }

    /** The portrait of a winner, 320 pixels wide where the original is as large. */
    private static function face($id, $portraits) {
        $picture = isset($portraits[$id]) ? array('attachment' => $portraits[$id], 'url' => '', 'kind' => 'portrait') : AAT_Ledger_Media::for_id($id);
        if (!empty($picture['attachment'])) {
            $set = self::plugin()->get_attachment_crop_srcset((int) $picture['attachment'], 2, 3, self::FACE_WIDTHS, max(self::FACE_WIDTHS));
            if ($set['src'] !== '') {
                return $set['src'];
            }
        }
        return AAT_Ledger_Media::url($picture);
    }

    /** ID of a film => the address of its newest review, with one question for all of them. */
    private static function reviews($films) {
        global $wpdb;
        $plugin = self::plugin();
        if (!$films || !method_exists($plugin, 'get_review_imdb_meta_key')) {
            return array();
        }
        $found = array();
        foreach ((array) $wpdb->get_results($wpdb->prepare(
            "SELECT p.ID AS id, m.meta_value AS film FROM {$wpdb->posts} p INNER JOIN {$wpdb->postmeta} m ON m.post_id = p.ID
            WHERE p.post_type = %s AND p.post_status = 'publish' AND m.meta_key = %s AND m.meta_value IN (" . implode(',', array_fill(0, count($films), '%s')) . ') ORDER BY p.post_date ASC',
            array_merge(array($plugin->get_review_post_type(), $plugin->get_review_imdb_meta_key()), array_values($films))
        ), ARRAY_A) as $row) {
            $found[strtolower($row['film'])] = (string) get_permalink((int) $row['id']);
        }
        return $found;
    }

    private static function text($value) {
        return trim(html_entity_decode((string) $value, ENT_QUOTES, 'UTF-8'));
    }

    /* ------------------------------------------------------------------
     * The page
     * ------------------------------------------------------------------ */

    /** @param string $words What an editor wrote on the page, as HTML. */
    public static function render($words = '') {
        $nights = self::nights();
        if (!$nights) {
            return '<div class="llv-page"><section class="llv"><div class="llv-head"><h1 class="llv-title">' . esc_html(self::title()) . '</h1><p class="llv-dek">The ledger is being updated. Please try again in a few minutes.</p></div></section></div>';
        }
        return '<div class="llv-page llv-ceremonies">' . self::reel($nights)
            . ($words !== '' ? '<div class="llv llv-reel-note">' . $words . '</div>' : '')
            . self::listed($nights) . AAT_Ledger_Live::links() . '</div>';
    }

    private static function reel($nights) {
        $night = end($nights);
        $scene = $night['scene'];
        $count = count($nights);
        $strip = AAT_Scenes::STRIP_CUT;
        ob_start();
        ?>
<section class="llv-reel" data-ledger-reel data-base="<?php echo esc_url(self::plugin()->get_entity_base_url()); ?>" aria-labelledby="llv-reel-title">
    <div class="llv-reel__stage" data-reel-stage>
        <div class="llv-reel__view" data-reel-view>
            <?php if ($scene) : ?>
            <img class="llv-reel__scene" src="<?php echo esc_url(AAT_Scenes::src($scene, 1280)); ?>"<?php echo self::sizes($scene); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in sizes(). ?> alt="<?php echo esc_attr('A scene from ' . $night['film']); ?>" width="1280" height="720" fetchpriority="high" decoding="async" style="--x:<?php echo esc_attr($scene['x'] / 100); ?>;--y:<?php echo (int) $scene['y']; ?>%">
            <?php endif; ?>
        </div>
        <canvas class="llv-reel__film" data-reel-film aria-hidden="true"></canvas>
    </div>
    <h1 id="llv-reel-title" class="llv-reel__heading"><?php echo esc_html(self::title()); ?></h1>
    <div class="llv-reel__words" data-reel-words>
        <p class="llv-reel__when"><b data-reel-when><?php echo esc_html($night['year']); ?></b> <span>Best Picture</span></p>
        <h2 class="llv-reel__title"><a data-reel-title href="<?php echo esc_url(self::plugin()->build_entity_url_from_id($night['id'])); ?>"><span><?php echo esc_html($night['film']); ?></span></a></h2>
        <p class="llv-reel__line" data-reel-line><?php echo esc_html(self::line($night)); ?></p>
        <div class="llv-reel__doors">
            <button class="llv-button llv-reel__more" type="button" data-reel-more aria-expanded="false" aria-controls="llv-reel-night">See who won</button>
            <a class="llv-link llv-reel__open" data-reel-open href="<?php echo esc_url(self::plugin()->get_ceremony_url($night['number'])); ?>">Open the ceremony</a>
            <a class="llv-link llv-reel__review" data-reel-review href="<?php echo esc_url($night['review']); ?>"<?php echo $night['review'] === '' ? ' hidden' : ''; ?>>Read our review</a>
        </div>
    </div>
    <div class="llv-reel__night" id="llv-reel-night" data-reel-night>
        <div class="llv-reel__that">
            <p data-reel-that><b><?php echo esc_html($night['year']); ?></b> <span><?php echo esc_html($night['film']); ?></span></p>
            <button class="llv-reel__shut" type="button" data-reel-shut aria-label="Back to the scene"></button>
        </div>
        <ul class="llv-reel__cast" data-reel-cast>
            <?php echo self::cast($night); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in cast(). ?>
            <li class="llv-reel__cell is-door"><a class="llv-reel__enter" data-reel-open href="<?php echo esc_url(self::plugin()->get_ceremony_url($night['number'])); ?>"><span>Open the ceremony</span></a></li>
        </ul>
    </div>
    <div class="llv-reel__time" data-reel-time>
        <img class="llv-reel__cuts" src="<?php echo esc_url(AAT_Scenes::file(AAT_Scenes::STRIP)); ?>" alt="" width="<?php echo (int) ($strip[0] * count(AAT_Scenes::all())); ?>" height="<?php echo (int) $strip[1]; ?>" decoding="async" fetchpriority="low">
        <canvas class="llv-reel__strip" data-reel-strip aria-hidden="true"></canvas>
        <input class="llv-reel__range" data-reel-range type="range" min="1" max="<?php echo (int) $count; ?>" value="<?php echo (int) $count; ?>" step="1" aria-label="The years of the Oscars" aria-valuetext="<?php echo esc_attr($night['year'] . ', ' . $night['film']); ?>">
    </div>
    <button class="llv-reel__step is-back" type="button" data-reel-step="-1" aria-label="The scene before" hidden></button>
    <button class="llv-reel__step" type="button" data-reel-step="1" aria-label="The next scene" hidden></button>
    <div class="llv-reel__tools" data-reel-tools hidden>
        <button class="llv-reel__tool llv-reel__play" type="button" data-reel-play>Play</button>
        <div class="llv-reel__orders" role="group" aria-label="Order of the years">
            <?php foreach (array('year' => 'Year', 'color' => 'Color', 'oscars' => 'Oscars') as $order => $label) : ?>
            <button class="llv-reel__tool" type="button" data-reel-order="<?php echo esc_attr($order); ?>" aria-pressed="<?php echo $order === 'year' ? 'true' : 'false'; ?>"><?php echo esc_html($label); ?></button>
            <?php endforeach; ?>
        </div>
        <button class="llv-reel__tool llv-reel__all" type="button" data-reel-all aria-pressed="false"><?php echo esc_html('All ' . $count); ?></button>
    </div>
    <span class="llv-sr" role="status" data-reel-spoken></span>
    <script type="application/json" data-reel-nights><?php echo wp_json_encode(self::data($nights), JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- JSON with < > & hex-escaped. ?></script>
</section>
        <?php
        return (string) ob_get_clean();
    }

    /** A phone shows about half of the width of a scene, in the full height of the stage. More than 1,280 pixels is only for a large screen. */
    private static function sizes($scene) {
        $set = AAT_Scenes::srcset($scene);
        return $set === '' ? '' : ' srcset="' . esc_attr($set) . '" sizes="(max-width: 900px) 104vw, 100vw"';
    }

    /** "98th ceremony. 6 Oscars from 13 nominations." The script writes the same line for the other nights. */
    private static function line($night) {
        $oscars = $night['wins'] === 1 ? '1 Oscar' : $night['wins'] . ' Oscars';
        $line = self::plugin()->ordinal($night['number']) . ' ceremony. ' . $oscars . ' from ' . ($night['nominations'] === 1 ? '1 nomination' : $night['nominations'] . ' nominations') . '.';
        return $night['top'] ? $line . ' Most Oscars that night: ' . $night['top']['film'] . ', ' . $night['top']['wins'] . '.' : $line;
    }

    /** The winners of the night by what they won it for: role => people. */
    private static function roles($night) {
        $roles = array();
        foreach ($night['people'] as $person) {
            $roles[self::RACES[$person['race']]][] = $person;
        }
        return $roles;
    }

    private static function cast($night) {
        $html = '';
        foreach (self::roles($night) as $role => $people) {
            $plates = $names = '';
            foreach ($people as $index => $person) {
                $url = esc_url(self::plugin()->build_entity_url_from_id($person['id']));
                $plates .= $person['picture'] === '' ? '' : '<a class="llv-reel__plate" href="' . $url . '" tabindex="-1" aria-hidden="true"><img src="' . esc_url($person['picture']) . '" alt="" width="320" height="480" loading="lazy" decoding="async"></a>';
                $names .= ($index ? ($index === count($people) - 1 ? ' and ' : ', ') : '') . '<a href="' . $url . '"><span>' . esc_html($person['name']) . '</span></a>';
            }
            $html .= '<li class="llv-reel__cell"><span class="llv-reel__plates">' . $plates . '</span><span class="llv-reel__names">' . $names . '</span><span class="llv-reel__role">' . esc_html($role) . '</span></li>';
        }
        return $html;
    }

    /** What the script needs. The oldest night is the first one. */
    private static function data($nights) {
        $sheet = AAT_Scenes::SHEET_CELL;
        $strip = AAT_Scenes::STRIP_CUT;
        return array(
            'strip' => array(AAT_Scenes::file(AAT_Scenes::STRIP), $strip[0], $strip[1]),
            'sheet' => array(AAT_Scenes::file(AAT_Scenes::SHEET), $sheet[0], $sheet[1], AAT_Scenes::SHEET_ACROSS),
            'nights' => array_map(function ($night) {
                $scene = $night['scene'];
                return array(
                    'number' => $night['number'], 'year' => $night['year'], 'id' => $night['id'], 'film' => $night['film'],
                    'wins' => $night['wins'], 'line' => self::line($night), 'review' => $night['review'],
                    'scene' => $scene ? array($scene['path'] !== '' ? $scene['path'] : $scene['url'], $scene['width'], $scene['x'], $scene['y'], $scene['face'], $scene['tint'], $scene['hue'], $scene['cell'], (object) AAT_Scenes::own($scene)) : null,
                    'cast' => array_map(function ($role, $people) {
                        return array($role, array_map(function ($person) { return array($person['name'], $person['id'], $person['picture']); }, $people));
                    }, array_keys(self::roles($night)), array_values(self::roles($night))),
                );
            }, $nights),
        );
    }

    /** A real link to every ceremony, the newest first, by decade. */
    private static function listed($nights) {
        $decades = array();
        foreach (array_reverse($nights) as $night) {
            $decades[(int) floor((int) $night['year'] / 10) * 10][] = $night;
        }
        $html = '<details class="llv llv-reel-list"><summary><span>Every ceremony in a list</span></summary>';
        foreach ($decades as $decade => $some) {
            $html .= '<section><h2 class="llv-reel-list__decade">The ' . (int) $decade . 's</h2><ul>';
            foreach ($some as $night) {
                $html .= '<li><a href="' . esc_url(self::plugin()->get_ceremony_url($night['number'])) . '">'
                    . self::still($night)
                    . '<span class="llv-reel-list__film">' . esc_html($night['film']) . '</span> <span class="llv-reel-list__when">' . esc_html(self::plugin()->ordinal($night['number']) . ' ceremony, ' . $night['year']) . '</span></a></li>';
            }
            $html .= '</ul></section>';
        }
        return $html . '</details>';
    }

    /** The scene of a film above its name in the list. A closed list asks for none of them. */
    private static function still($night) {
        $scene = $night['scene'];
        if (!$scene) {
            return '';
        }
        return '<img src="' . esc_url(AAT_Scenes::src($scene, 300)) . '" srcset="' . esc_attr(AAT_Scenes::src($scene, 300) . ' 300w, ' . AAT_Scenes::src($scene, 780) . ' 780w') . '" sizes="(max-width: 700px) 45vw, 260px" width="300" height="169" loading="lazy" decoding="async" alt="">';
    }
}
