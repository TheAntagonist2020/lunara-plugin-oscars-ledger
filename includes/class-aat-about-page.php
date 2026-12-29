<?php
/**
 * About the Oscar Ledger, /{base}/about/: the 4 numbers of the ledger, counted in a picture.
 *
 * The picture is made of as many pieces as the ledger has nominations. In the wall of all Best
 * Pictures the pieces of one scene are the nominations of its year. The script
 * (assets/js/ledger-about.js) moves them, and each number counts what arrives. The wall, the
 * numbers and all words are server-rendered. Below the stage one record of the ledger stands
 * opened, and then how the ledger was made.
 */

if (!defined('ABSPATH')) {
    exit;
}

final class AAT_About_Page {

    /** The record that the page opens: the film, the category, and a scene that has room for words. */
    const RECORD = array('film' => 'tt1856101', 'category' => 'cinematography', 'scene' => '/9V3jPJyACY1AI1sYvRIwdq8fLNO.jpg', 'width' => 3840);

    /** How the ledger was made: each statement stands on a frame of a nominated film that shows it. Chosen by eye, no photo from a set and no art of a poster. `at` is the middle of a narrow cut, in percent. */
    const MADE = array(
        array('film' => 'tt14208870', 'scene' => '/AspabkneKKMVi7garoT6xKi0oaD.jpg', 'width' => 3840, 'at' => 52, 'title' => 'Made by hand'),
        array('film' => 'tt0074119', 'scene' => '/s70pHfFOhRVdhuFc5fSSglUfGTx.jpg', 'width' => 1920, 'at' => 50, 'title' => 'From the official records'),
        array('film' => 'tt3783958', 'scene' => '/mZ45KlbRME9Vmav3P6ZjQWHBEpG.jpg', 'width' => 1403, 'at' => 50, 'title' => 'True to each night'),
    );

    public static function init() {
        add_filter('css_do_concat', array(__CLASS__, 'keep_sheet_in_place'), 10, 2);
        add_filter('jetpack_boost_async_style', array(__CLASS__, 'keep_sheet_in_place'), 10, 2);
        add_action('wp_head', array(__CLASS__, 'head'), 2);
        add_filter('jetpack_open_graph_tags', array(__CLASS__, 'share_tags'), 40);
    }

    public static function is_request() {
        return sanitize_text_field((string) get_query_var('aat_hub')) === 'about';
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
        wp_enqueue_style('aat-ledger-about', AAT_PLUGIN_URL . 'assets/css/ledger-about.css', array('aat-ledger-live'), $version('assets/css/ledger-about.css'));
        foreach (array('ledger-atlas' => array(), 'ledger-about' => array('aat-ledger-atlas')) as $name => $needs) {
            wp_enqueue_script('aat-' . $name, AAT_PLUGIN_URL . 'assets/js/' . $name . '.js', $needs, $version('assets/js/' . $name . '.js'), true);
            wp_script_add_data('aat-' . $name, 'strategy', 'defer');
        }
    }

    /** The wall is the first thing on the page, so its sheet is never joined to others or loaded late. */
    public static function keep_sheet_in_place($decision, $handle) {
        return (string) $handle === 'aat-ledger-about' ? false : $decision;
    }

    public static function head() {
        if (!self::is_request()) {
            return;
        }
        echo '<link rel="canonical" href="' . esc_url(self::plugin()->get_about_url()) . '" />' . "\n";
        echo '<meta name="description" content="' . esc_attr(self::summary()) . '" />' . "\n";
    }

    public static function share_tags($tags) {
        if (!self::is_request() || !is_array($tags)) {
            return $tags;
        }
        $tags['og:title'] = 'About the Oscar Ledger';
        $tags['og:description'] = self::summary();
        $tags['og:url'] = self::plugin()->get_about_url();
        return $tags;
    }

    private static function summary() {
        $counts = self::counts();
        return $counts ? sprintf('%s nominations, %s wins, %s categories and %s ceremonies, collected and checked by hand by Dalton Johnson for Lunara Film.', number_format($counts['nominations']), number_format($counts['wins']), $counts['categories'], $counts['ceremonies']) : 'Every Oscar nomination, collected and checked by hand by Dalton Johnson for Lunara Film.';
    }

    /* ------------------------------------------------------------------
     * The numbers
     * ------------------------------------------------------------------ */

    /**
     * What the picture shows, counted from the same rows that the script draws. A name that was
     * never an official nominee is no piece of it.
     *
     * @return array ceremonies, nominations, wins, categories, most (the largest category and its count), or array() without data
     */
    public static function counts() {
        static $counts = null;
        if ($counts !== null) {
            return $counts;
        }
        $grid = AAT_Atlas::grid();
        if (!$grid) {
            return $counts = array();
        }
        $left_out = array_flip($grid['unofficial']);
        $wins = 0;
        $per = array();
        for ($row = 0, $rows = strlen($grid['race']); $row < $rows; $row++) {
            if (isset($left_out[$row])) {
                continue;
            }
            $wins += $grid['won'][$row] === '1' ? 1 : 0;
            $race = ord($grid['race'][$row]) - AAT_Atlas::RACE_BASE;
            $per[$race] = ($per[$race] ?? 0) + 1;
        }
        arsort($per);
        return $counts = array(
            'ceremonies' => count(AAT_Ceremonies_Page::nights()), // The next one counts from its night on.
            'nominations' => array_sum($per),
            'wins' => $wins,
            'categories' => count($per),
            'most' => array($grid['races'][key($per)][1], reset($per)),
        );
    }

    /** Each number with its words and the page behind it. */
    private static function chapters($counts) {
        $plugin = self::plugin();
        $grid = AAT_Atlas::grid();
        return array(
            array('count' => $counts['ceremonies'], 'unit' => 'ceremonies', 'line' => 'The Best Picture of every year since ' . (int) $grid['ceremonies'][0][2] . '.', 'door' => array('See every ceremony', $plugin->get_ceremonies_index_url())),
            array('count' => $counts['nominations'], 'unit' => 'nominations', 'line' => 'Each scene breaks into the nominations of its year. Touch one.', 'door' => array('Open the Explorer', AAT_Explorer::base_url())),
            array('count' => $counts['wins'], 'unit' => 'wins', 'line' => 'The gold pieces are the winners.', 'door' => array('See every winner', add_query_arg('winner', '1', AAT_Explorer::base_url()))),
            array('count' => $counts['categories'], 'unit' => 'categories', 'line' => sprintf('Every line is one category. %s is the longest, with %s nominations.', $counts['most'][0], number_format($counts['most'][1])), 'door' => array('See every category', $plugin->get_categories_index_url())),
        );
    }

    /* ------------------------------------------------------------------
     * The page
     * ------------------------------------------------------------------ */

    /** @param string $words What an editor wrote on the page, as HTML. */
    public static function render($words = '') {
        $counts = self::counts();
        if (!$counts) {
            return '<div class="llv-page"><section class="llv"><div class="llv-head"><h1 class="llv-title">About the Oscar Ledger</h1><p class="llv-dek">The ledger is being updated. Please try again in a few minutes.</p></div></section></div>';
        }
        return '<div class="llv-page llv-about-page">' . self::stage($counts) . self::record($counts) . self::made($words, $counts) . AAT_Ledger_Live::links() . '</div>';
    }

    private static function stage($counts) {
        $chapters = self::chapters($counts);
        $across = AAT_Scenes::SHEET_ACROSS;
        $cell = AAT_Scenes::SHEET_CELL;
        $files = array();
        foreach (array(AAT_Scenes::SHEET_SMALL => AAT_Scenes::SHEET_CELL_SMALL, AAT_Scenes::SHEET => $cell, AAT_Scenes::SHEET_LARGE => AAT_Scenes::SHEET_CELL_LARGE) as $file => $size) {
            $files[] = AAT_Scenes::file($file) . ' ' . $across * $size[0] . 'w';
        }
        $height = (int) ceil(count(AAT_Scenes::all()) / $across) * $cell[1];
        ob_start();
        ?>
<section class="llv-about" data-ledger-about aria-labelledby="llv-about-title">
    <div class="llv-about__stage" data-about-stage>
        <div class="llv-about__wall" data-about-wall>
            <?php // The wall in 2 halves: side by side on a computer, one above the other on a phone. Both show the same file. On a phone it is 2 times as wide as the screen, and "sizes" names half of that: the small file is there first, and the script brings the sharp one. ?>
            <?php foreach (array('A scene from every Best Picture', '') as $half => $alt) : ?>
            <div class="llv-about__half"><img src="<?php echo esc_url(AAT_Scenes::file(AAT_Scenes::SHEET)); ?>" srcset="<?php echo esc_attr(implode(', ', $files)); ?>" sizes="100vw" alt="<?php echo esc_attr($alt); ?>" width="<?php echo (int) ($across * $cell[0]); ?>" height="<?php echo (int) $height; ?>"<?php echo $half ? '' : ' fetchpriority="high"'; ?> decoding="async"></div>
            <?php endforeach; ?>
        </div>
        <canvas class="llv-about__film" data-about-film aria-hidden="true"></canvas>
    </div>
    <h1 id="llv-about-title" class="llv-about__heading">About the Oscar Ledger</h1>
    <button class="llv-about__play" type="button" data-about-play data-about-tools hidden>Play</button>
    <div class="llv-about__words" data-about-words>
        <p class="llv-about__number"><b data-about-number><?php echo esc_html(number_format($chapters[0]['count'])); ?></b></p>
        <div class="llv-about__say">
            <p class="llv-about__unit" data-about-unit><?php echo esc_html($chapters[0]['unit']); ?></p>
            <p class="llv-about__line" data-about-line><?php echo esc_html($chapters[0]['line']); ?></p>
            <a class="llv-link llv-about__door" data-about-door href="<?php echo esc_url($chapters[0]['door'][1]); ?>"><span><?php echo esc_html($chapters[0]['door'][0]); ?></span></a>
        </div>
    </div>
    <div class="llv-about__numbers" role="group" aria-label="The numbers of the ledger">
        <?php foreach ($chapters as $index => $chapter) : ?>
        <button class="llv-about__tab" type="button" data-about-go="<?php echo (int) $index; ?>" aria-pressed="<?php echo $index ? 'false' : 'true'; ?>"><b><?php echo esc_html(number_format($chapter['count'])); ?></b> <span><?php echo esc_html($chapter['unit']); ?></span></button>
        <?php endforeach; ?>
    </div>
    <script type="application/json" data-about-ledger><?php echo wp_json_encode(self::data($chapters), JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- JSON with < > & hex-escaped. ?></script>
</section>
        <?php
        return (string) ob_get_clean();
    }

    /** What the script needs: every nomination as one character for its category and one for its result. */
    private static function data($chapters) {
        $grid = AAT_Atlas::grid();
        $nights = array_column(AAT_Ceremonies_Page::nights(), null, 'number');
        $cell = 0;
        return array(
            'base' => self::plugin()->get_entity_base_url(),
            'chapters' => $chapters,
            'ceremonies' => array_map(function ($ceremony) use ($nights, &$cell) {
                $night = $nights[$ceremony[0]] ?? array();
                $cell = max($cell, $night['scene']['cell'] ?? -1); // Without a scene on the sheet its pieces lie on the scene of the year before.
                return array($ceremony[0], $ceremony[1], $ceremony[3], $cell, $night['film'] ?? '');
            }, $grid['ceremonies']),
            'races' => array_map(function ($race) { return array($race[0], $race[1]); }, $grid['races']),
            'race' => $grid['race'],
            'won' => $grid['won'],
            'unofficial' => $grid['unofficial'],
        );
    }

    /** One record of the ledger, opened: every part of it is a link. */
    private static function record($counts) {
        global $wpdb;
        $row = $wpdb->get_row($wpdb->prepare(
            "SELECT f.ceremony, c.year_label AS year, e.label AS film, n.entity_id AS id, n.entity_label AS name
            FROM {$wpdb->prefix}aat_award_facts f INNER JOIN {$wpdb->prefix}aat_ceremonies c ON c.ceremony = f.ceremony INNER JOIN {$wpdb->prefix}aat_entities e ON e.entity_id = f.film_entity_id
            INNER JOIN {$wpdb->prefix}aat_award_nominees n ON n.source_award_id = f.source_award_id
            WHERE f.film_entity_id = %s AND f.category_slug = %s AND f.winner = 1 ORDER BY n.nominee_ordinal ASC LIMIT 1",
            self::RECORD['film'],
            self::RECORD['category']
        ), ARRAY_A);
        if (!$row) {
            return '';
        }
        $plugin = self::plugin();
        $race = array_values(array_filter(AAT_Atlas::grid()['races'], function ($race) { return $race[0] === self::RECORD['category']; }));
        $scene = array('path' => self::RECORD['scene'], 'width' => self::RECORD['width']);
        $face = AAT_Ledger_Media::img(AAT_Ledger_Media::for_id($row['id']), 'llv-about-record__face', '96px');
        $parts = array(
            'The night' => array($plugin->ordinal((int) $row['ceremony']) . ' ceremony, ' . $row['year'], $plugin->get_ceremony_url((int) $row['ceremony'])),
            'The category' => array($race ? $race[0][1] : '', $plugin->get_category_url(self::RECORD['category'])),
            'The film' => array($row['film'], $plugin->build_entity_url_from_id(self::RECORD['film'])),
            'The nominee' => array(AAT_Atlas::person($row['name']), $plugin->build_entity_url_from_id($row['id'])),
        );
        ob_start();
        ?>
<section class="llv-about-record" aria-labelledby="llv-about-record">
    <?php echo self::later($scene, 'llv-about-record__scene', '(max-width: 999px) and (max-height: 500px) 45vw, (max-width: 900px) 68vh, 100vw', $row['film']); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in later(). ?>
    <div class="llv-about-record__words">
        <h2 id="llv-about-record" class="llv-about-record__title"><?php echo esc_html('One of the ' . number_format($counts['nominations'])); ?></h2>
        <dl class="llv-about-record__parts">
            <?php foreach ($parts as $name => $part) : ?>
            <div><dt><?php echo esc_html($name); ?></dt><dd><a href="<?php echo esc_url($part[1]); ?>"><span><?php echo esc_html($part[0]); ?></span></a></dd></div>
            <?php endforeach; ?>
            <div class="is-won"><dt>The result</dt><dd>Won</dd></div>
        </dl>
        <?php echo $face; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- wp_get_attachment_image(), or escaped in AAT_Ledger_Media. ?>
    </div>
</section>
        <?php
        return (string) ob_get_clean();
    }

    /**
     * A scene below the first look. A browser asks for such a picture long before somebody sees it, also with
     * loading="lazy", and on a slow line the wall then waits. So ledger-about.js brings it when the first look
     * is complete. A browser without scripts shows it as always.
     *
     * @param int $at The part that stays in a narrow frame, in percent from the left.
     */
    private static function later($scene, $class, $sizes, $film, $at = 50) {
        return '<noscript data-about-later><img class="' . esc_attr($class) . '" src="' . esc_url(AAT_Scenes::src($scene, 1280)) . '" srcset="' . esc_attr(AAT_Scenes::srcset($scene)) . '" sizes="' . esc_attr($sizes)
            . '" width="1280" height="720" loading="lazy" decoding="async" alt="' . esc_attr('A scene from ' . $film) . '"' . ($at === 50 ? '' : ' style="object-position:' . (int) $at . '% 50%"') . '></noscript>';
    }

    /** How the ledger was made, in few words. One short line of the editor is the title, a longer text stands at the end. */
    private static function made($words, $counts) {
        global $wpdb;
        $plain = trim(html_entity_decode(wp_strip_all_tags($words), ENT_QUOTES, 'UTF-8'));
        $title = $plain !== '' && strlen($plain) <= 60 ? $plain : '';
        $level = $title === '' ? 'h2' : 'h3';
        $texts = array(
            sprintf('Dalton Johnson went through every Academy Awards ceremony, from the 1st to the %s, and checked each record for Lunara Film.', self::plugin()->ordinal($counts['ceremonies'])),
            'The facts come from the Academy of Motion Picture Arts and Sciences. The ledger is independent: Dalton Johnson made it and maintains it for Lunara Film.',
            'A category keeps the name it had that night. Films and people are matched by their IMDb numbers, so one name leads to all of its nominations.',
        );
        $films = array_column(self::MADE, 'film');
        $names = array_column((array) $wpdb->get_results($wpdb->prepare("SELECT entity_id, label FROM {$wpdb->prefix}aat_entities WHERE entity_id IN (" . implode(',', array_fill(0, count($films), '%s')) . ')', $films), ARRAY_A), 'label', 'entity_id');
        ob_start();
        ?>
<section class="llv-about-made">
    <?php if ($title !== '') : ?><h2 class="llv-about-made__title"><?php echo esc_html($title); ?></h2><?php endif; ?>
    <div class="llv-about-made__scenes">
        <?php foreach (self::MADE as $index => $one) : $scene = array('path' => $one['scene'], 'width' => $one['width']); ?>
        <div class="llv-about-made__one">
            <?php echo self::later($scene, 'llv-about-made__scene', '(min-width: 900px) 112vh, 420px', $names[$one['film']] ?? 'a nominated film', (int) $one['at']); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in later(). ?>
            <div class="llv-about-made__words">
                <<?php echo $level; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- h2 or h3. ?>><?php echo esc_html($one['title']); ?></<?php echo $level; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>>
                <p><?php echo esc_html($texts[$index]); ?></p>
                <?php if (isset($names[$one['film']])) : ?><a class="llv-link" href="<?php echo esc_url(self::plugin()->build_entity_url_from_id($one['film'])); ?>"><span><?php echo esc_html($names[$one['film']]); ?></span></a><?php endif; ?>
            </div>
        </div>
        <?php endforeach; ?>
    </div>
    <?php if ($title === '' && $plain !== '') : ?><div class="llv-about-made__note"><?php echo $words; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- the_content(), see templates/about-page.php. ?></div><?php endif; ?>
</section>
        <?php
        return (string) ob_get_clean();
    }
}
