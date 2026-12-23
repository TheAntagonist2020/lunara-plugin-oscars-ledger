<?php
/**
 * The live ledger: four interactive views over the atlas (class-aat-atlas.php).
 *
 *   /{base}/wall/        every nomination as one square: search, filter, restack
 *   /{base}/connect/     the shortest chain of films between any two nominees
 *   /{base}/race/        who led, year by year, as a bar race with a scrubber
 *   /{base}/play/        Beat the Academy: today's ballot, or any year's
 *   /{base}/play/{n}/    the ballot of one ceremony
 *
 * Every page is server-rendered with its heading, its explanation and real links
 * into the ledger; the scripts turn that into the live view. wall() and doors()
 * are the same components for the theme's Oscars front page.
 */

if (!defined('ABSPATH')) {
    exit;
}

final class AAT_Ledger_Live {

    const QUERY_VAR = 'aat_live';
    const CEREMONY_VAR = 'aat_live_ceremony';

    /**
     * What the Wall lights by itself, in this order. Only IDs: every name, count
     * and year on the screen comes from the ledger, and an ID it does not hold is
     * skipped.
     */
    const SPOTLIGHTS = array(
        'nm0002354', // John Williams
        'tt0120338', // Titanic
        'nm0000658', // Meryl Streep
        'nm0372128', // Edith Head
        'tt0167260', // The Lord of the Rings: The Return of the King
        'nm0000031', // Katharine Hepburn
        'nm0000370', // Walt Disney
        'tt3783958', // La La Land
        'nm0005683', // Roger Deakins
        'nm0000217', // Martin Scorsese
        'tt0042192', // All About Eve
        'nm0005534', // Diane Warren
    );

    public static function init() {
        add_action('init', array(__CLASS__, 'register_rewrites'), 9);
        add_action('init', array(__CLASS__, 'ensure_rewrites'), 21);
        add_filter('query_vars', array(__CLASS__, 'query_vars'));
        add_action('template_redirect', array(__CLASS__, 'template_redirect'), 1);
        add_filter('template_include', array(__CLASS__, 'template_include'), 20);
        add_filter('pre_get_document_title', array(__CLASS__, 'document_title'), 30);
        add_filter('body_class', array(__CLASS__, 'body_class'));
        add_filter('wp_robots', array(__CLASS__, 'robots'));
        add_filter('jetpack_open_graph_tags', array(__CLASS__, 'share_tags'), 40);
        add_action('wp_head', array(__CLASS__, 'head'), 2);
        add_action('wp_enqueue_scripts', array(__CLASS__, 'enqueue'));
    }

    /** Heading, sentence and script of each view. */
    public static function views() {
        return array(
            'wall' => array(
                'label' => 'The Wall',
                'title' => 'Every Oscar nomination on one wall',
                'dek' => 'Each square is one nomination. Gold is a win. Type a name and its years light up.',
                'script' => 'ledger-wall',
            ),
            'connect' => array(
                'label' => 'Connect',
                'title' => 'Connect any two nominees',
                'dek' => 'Every nominee stands a few films away from every other. Choose two and see the shortest chain.',
                'script' => 'ledger-connect',
            ),
            'race' => array(
                'label' => 'The Race',
                'title' => 'The Oscar race, year by year',
                'dek' => 'Press play and watch the all-time record change hands, one ceremony at a time.',
                'script' => 'ledger-race',
            ),
            'play' => array(
                'label' => 'Beat the Academy',
                'title' => 'Beat the Academy',
                'dek' => 'You see the nominees. You choose the winner. Then the envelope opens.',
                'script' => 'ledger-play',
            ),
        );
    }

    /* ------------------------------------------------------------------
     * Routes
     * ------------------------------------------------------------------ */

    private static function rules() {
        $base = preg_quote(self::plugin()->get_entity_base_slug(), '/');
        return array(
            '^' . $base . '/(wall|connect|race|play)/?$' => 'index.php?' . self::QUERY_VAR . '=$matches[1]',
            '^' . $base . '/play/([0-9]{1,3})/?$' => 'index.php?' . self::QUERY_VAR . '=play&' . self::CEREMONY_VAR . '=$matches[1]',
        );
    }

    public static function register_rewrites() {
        foreach (self::rules() as $regex => $query) {
            add_rewrite_rule($regex, $query, 'top');
        }
    }

    /** The version flush runs at init 10. This covers a flush from elsewhere, at most hourly. */
    public static function ensure_rewrites() {
        $saved = get_option('rewrite_rules');
        if (!is_array($saved) || empty($saved) || !array_diff_key(self::rules(), $saved) || get_transient('aat_live_rewrite_flush') !== false) {
            return;
        }
        set_transient('aat_live_rewrite_flush', 1, HOUR_IN_SECONDS);
        flush_rewrite_rules(false);
    }

    public static function query_vars($vars) {
        $vars[] = self::QUERY_VAR;
        $vars[] = self::CEREMONY_VAR;
        return $vars;
    }

    /** The view this request asks for, or ''. */
    public static function view() {
        $view = (string) get_query_var(self::QUERY_VAR);
        return isset(self::views()[$view]) ? $view : '';
    }

    /** The ceremony in /play/{n}/, or 0. */
    private static function ceremony() {
        return self::view() === 'play' ? (int) get_query_var(self::CEREMONY_VAR) : 0;
    }

    public static function url($view, $ceremony = 0) {
        return self::plugin()->get_entity_base_url() . $view . '/' . ($ceremony > 0 ? (int) $ceremony . '/' : '');
    }

    public static function template_redirect() {
        if (self::view() === '') {
            return;
        }
        global $wp_query;
        $ceremony = self::ceremony();
        if ($ceremony > 0 && !isset(self::ceremonies()[$ceremony])) {
            $wp_query->set_404();
            $wp_query->set(self::QUERY_VAR, '');
            status_header(404);
            nocache_headers();
            return;
        }
        $wp_query->is_404 = false;
        $wp_query->is_home = false;
        $wp_query->is_page = true;
        status_header(200);
    }

    public static function template_include($template) {
        $file = AAT_PLUGIN_DIR . 'templates/live-page.php';
        return self::view() !== '' && file_exists($file) ? $file : $template;
    }

    /* ------------------------------------------------------------------
     * Head
     * ------------------------------------------------------------------ */

    /** What a shared link says: the two names, the year or the view itself. */
    private static function heading() {
        $view = self::view();
        $ceremony = self::ceremony();
        if ($ceremony > 0) {
            return sprintf('Beat the Academy: the %s Oscars', self::ceremonies()[$ceremony]);
        }
        if ($view === 'connect') {
            $names = self::named_pair();
            if ($names) {
                return $names[0] . ' to ' . $names[1] . ', film by film';
            }
        }
        return $view === '' ? '' : self::views()[$view]['title'];
    }

    private static function named_pair() {
        $names = array();
        foreach (array('from', 'to') as $key) {
            $id = self::requested_id($key);
            $names[] = $id === '' ? '' : self::name_of($id);
        }
        return $names[0] !== '' && $names[1] !== '' ? $names : array();
    }

    private static function requested_id($key) {
        // phpcs:ignore WordPress.Security.NonceVerification.Recommended
        $id = isset($_GET[$key]) && is_scalar($_GET[$key]) ? strtolower(trim((string) wp_unslash((string) $_GET[$key]))) : '';
        return preg_match('/^(nm|co)\d{6,10}$/', $id) ? $id : '';
    }

    private static function name_of($id) {
        global $wpdb;
        return trim((string) $wpdb->get_var($wpdb->prepare('SELECT label FROM ' . $wpdb->prefix . 'aat_entities WHERE entity_id = %s LIMIT 1', $id))); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
    }

    public static function document_title($title) {
        return self::view() === '' ? $title : self::heading() . ' - ' . get_bloginfo('name');
    }

    public static function body_class($classes) {
        if (self::view() !== '') {
            array_push($classes, 'aat-shell-page', 'aat-shell-live', 'aat-shell-live-' . self::view());
        }
        return $classes;
    }

    /** A pair, a race setting or a shared score is one visitor's state, not a page to index. */
    public static function robots($robots) {
        if (self::view() !== '' && !empty($_GET)) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
            $robots['noindex'] = true;
            $robots['follow'] = true;
            unset($robots['index']);
        }
        return $robots;
    }

    public static function head() {
        $view = self::view();
        if ($view === '') {
            return;
        }
        echo '<link rel="canonical" href="' . esc_url(self::url($view, self::ceremony())) . '" />' . "\n";
        echo '<meta name="description" content="' . esc_attr(self::views()[$view]['dek']) . '" />' . "\n";
        echo '<link rel="preload" as="fetch" crossorigin="anonymous" href="' . esc_url(AAT_Atlas::url()) . '" />' . "\n";
    }

    public static function share_tags($tags) {
        $view = self::view();
        if ($view === '' || !is_array($tags)) {
            return $tags;
        }
        $tags['og:title'] = self::heading();
        $tags['og:description'] = self::views()[$view]['dek'];
        $tags['og:url'] = self::url($view, self::ceremony());
        return $tags;
    }

    /* ------------------------------------------------------------------
     * Assets
     * ------------------------------------------------------------------ */

    public static function enqueue() {
        $view = self::view();
        if ($view !== '') {
            self::enqueue_view($view);
        }
    }

    /** One stylesheet, the atlas module and the view's own script. */
    public static function enqueue_view($view) {
        $views = self::views();
        if (!isset($views[$view])) {
            return;
        }
        wp_enqueue_style('aat-ledger-live', AAT_PLUGIN_URL . 'assets/css/ledger-live.css', array(), self::asset_version('assets/css/ledger-live.css'));
        foreach (array('ledger-atlas' => array(), $views[$view]['script'] => array('aat-ledger-atlas')) as $name => $needs) {
            $file = 'assets/js/' . $name . '.js';
            wp_enqueue_script('aat-' . $name, AAT_PLUGIN_URL . $file, $needs, self::asset_version($file), true);
            wp_script_add_data('aat-' . $name, 'strategy', 'defer');
        }
    }

    private static function asset_version($relative) {
        $file = AAT_PLUGIN_DIR . $relative;
        return file_exists($file) ? AAT_VERSION . '.' . filemtime($file) : AAT_VERSION;
    }

    /* ------------------------------------------------------------------
     * Data the markup needs
     * ------------------------------------------------------------------ */

    private static function plugin() {
        return Academy_Awards_Table::get_instance();
    }

    /** Ceremony number => year label, newest first. */
    private static function ceremonies() {
        static $years = null;
        if ($years === null) {
            $years = array();
            $grid = AAT_Atlas::grid();
            foreach (array_reverse((array) ($grid['ceremonies'] ?? array())) as $ceremony) {
                $years[(int) $ceremony[0]] = (string) $ceremony[1];
            }
        }
        return $years;
    }

    /** ID => name for the spotlights the ledger holds, in their order. */
    private static function spotlights() {
        global $wpdb;
        $marks = implode(',', array_fill(0, count(self::SPOTLIGHTS), '%s'));
        $rows = $wpdb->get_results($wpdb->prepare('SELECT entity_id, label FROM ' . $wpdb->prefix . 'aat_entities WHERE entity_id IN (' . $marks . ')', self::SPOTLIGHTS), ARRAY_A); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
        $names = array();
        foreach ((array) $rows as $row) {
            $names[(string) $row['entity_id']] = (string) $row['label'];
        }
        $found = array();
        foreach (self::SPOTLIGHTS as $id) {
            if (!empty($names[$id])) {
                $found[$id] = $names[$id];
            }
        }
        return $found;
    }

    /** The attributes every live component reads. */
    private static function data_attributes($more = array()) {
        $values = array_merge(array('atlas' => AAT_Atlas::url(), 'faces' => AAT_Atlas::faces_url()), $more);
        $html = '';
        foreach ($values as $name => $value) {
            $html .= ' data-' . $name . '="' . esc_attr((string) $value) . '"';
        }
        return $html;
    }

    /* ------------------------------------------------------------------
     * Components
     * ------------------------------------------------------------------ */

    /**
     * The Wall. $heading and $dek let the theme's front page keep its own words;
     * $level is the heading level of the place it stands in.
     */
    public static function wall($args = array()) {
        $grid = AAT_Atlas::grid();
        if (empty($grid['race'])) {
            return '';
        }
        $view = self::views()['wall'];
        $args = array_merge(array('heading' => $view['title'], 'dek' => $view['dek'], 'level' => 1), (array) $args);
        $tag = (int) $args['level'] === 2 ? 'h2' : 'h1';
        $spotlights = self::spotlights();
        $total = strlen((string) $grid['race']);
        $families = array('all' => 'Everything', 'picture' => 'Best Picture', 'directing' => 'Directing', 'acting' => 'Acting', 'writing' => 'Writing', 'music' => 'Music', 'craft' => 'Craft', 'international' => 'International');
        ob_start();
        ?>
<section class="llv llv-wall" data-ledger-wall<?php echo self::data_attributes(array('spotlights' => implode(',', array_keys($spotlights)), 'connect' => self::url('connect'), 'play' => self::url('play'))); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in data_attributes(). ?> aria-labelledby="llv-wall-title">
    <div class="llv-head">
        <<?php echo $tag; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- h1 or h2. ?> id="llv-wall-title" class="llv-title"><?php echo esc_html($args['heading']); ?></<?php echo $tag; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>>
        <p class="llv-dek"><?php echo esc_html($args['dek']); ?></p>
        <form class="llv-find" role="search" action="<?php echo esc_url(self::plugin()->get_entity_base_url() . 'explore/'); ?>" method="get">
            <label class="llv-sr" for="llv-wall-find">Find a film, person, race or year on the Wall</label>
            <div class="llv-field" data-llv-combobox>
                <input id="llv-wall-find" class="llv-input" name="q" type="search" placeholder="Try Meryl Streep, Parasite or 1994" autocomplete="off" spellcheck="false" enterkeyhint="search" data-llv-find>
            </div>
            <button class="llv-button is-quiet" type="button" data-llv-surprise>Surprise me</button>
        </form>
    </div>
    <div class="llv-wall__stage" data-llv-stage>
        <canvas class="llv-wall__canvas" tabindex="0" role="application" aria-label="<?php echo esc_attr(sprintf('The Wall: %s nominations across %d ceremonies. Use the arrow keys to read a square and Enter to open it.', number_format_i18n($total), count($grid['ceremonies']))); ?>"></canvas>
        <div class="llv-tip" data-llv-tip hidden></div>
        <span class="llv-sr" role="status" data-llv-spoken></span>
    </div>
    <div class="llv-story" data-llv-story aria-live="polite">
        <p class="llv-story__name">Start with</p>
        <ul class="llv-strip">
            <?php foreach ($spotlights as $id => $name) : ?>
            <li class="llv-strip__item"><a class="llv-strip__button" data-llv-spot="<?php echo esc_attr($id); ?>" href="<?php echo esc_url(self::plugin()->build_entity_url_from_id($id)); ?>"><?php echo esc_html($name); ?></a></li>
            <?php endforeach; ?>
        </ul>
    </div>
    <div class="llv-controls">
        <div class="llv-tabs" role="group" aria-label="Races on the Wall">
            <?php foreach ($families as $key => $label) : ?>
            <button class="llv-tab" type="button" data-llv-family="<?php echo esc_attr($key); ?>" aria-pressed="<?php echo $key === 'all' ? 'true' : 'false'; ?>"><?php echo esc_html($label); ?></button>
            <?php endforeach; ?>
        </div>
        <div class="llv-tabs" role="group" aria-label="How the Wall stands">
            <button class="llv-tab" type="button" data-llv-winners aria-pressed="false">Winners only</button>
            <button class="llv-tab" type="button" data-llv-mode="years" aria-pressed="true">By year</button>
            <button class="llv-tab" type="button" data-llv-mode="races" aria-pressed="false">By race</button>
            <button class="llv-tab llv-pause" type="button" data-llv-play hidden>Pause</button>
        </div>
    </div>
    <script type="application/json" data-llv-grid><?php echo wp_json_encode($grid, JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_SLASHES); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- JSON with < > & hex-escaped. ?></script>
</section>
        <?php
        return (string) ob_get_clean();
    }

    /** The row that leads from one live view to the others. */
    private static function links($current) {
        $html = '<nav class="llv-links" aria-label="Live ledger views">';
        foreach (self::views() as $view => $words) {
            $html .= '<a class="llv-links__item" href="' . esc_url(self::url($view)) . '"' . ($view === $current ? ' aria-current="page"' : '') . '>' . esc_html($words['label']) . '</a>';
        }
        return $html . '<a class="llv-links__item" href="' . esc_url(self::plugin()->get_entity_base_url() . 'explore/') . '">Explorer</a></nav>';
    }

    /* ------------------------------------------------------------------
     * Pages
     * ------------------------------------------------------------------ */

    public static function render_page() {
        $view = self::view();
        if ($view === 'wall') {
            $body = self::wall();
        } else {
            $body = '';
        }
        if ($body === '') {
            $body = '<section class="llv"><div class="llv-head"><h1 class="llv-title">' . esc_html(self::heading()) . '</h1><p class="llv-dek">The ledger is being updated. Please try again in a few minutes.</p></div></section>';
        }
        return '<div class="llv-page">' . self::links($view) . $body . '</div>';
    }
}
