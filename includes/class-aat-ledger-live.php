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

    /** Chains worth seeing first. One opens by itself each day; the rest are links. */
    const PAIRS = array(
        array('nm0000008', 'nm0000138'), // Marlon Brando, Leonardo DiCaprio
        array('nm0000122', 'nm3154303'), // Charles Chaplin, Timothée Chalamet
        array('nm0000658', 'nm1569276'), // Meryl Streep, Chadwick Boseman
        array('nm0000040', 'nm0634240'), // Stanley Kubrick, Christopher Nolan
        array('nm0567408', 'nm0205626'), // Hattie McDaniel, Viola Davis
        array('nm0372128', 'nm0141921'), // Edith Head, Ruth Carter
        array('nm0000370', 'nm0000233'), // Walt Disney, Quentin Tarantino
        array('nm0000023', 'nm3078932'), // Judy Garland, Lady Gaga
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
                'dek' => 'Choose two names and see the shortest chain of films between them.',
                'script' => 'ledger-connect',
            ),
            'race' => array(
                'label' => 'The Race',
                'title' => 'The Oscar race',
                'dek' => 'Watch the record change hands, one ceremony at a time.',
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

    /** The names behind ?from= and ?to=, or an empty list unless the ledger holds both. */
    private static function named_pair() {
        $ids = array(self::requested_id('from'), self::requested_id('to'));
        if ($ids[0] === '' || $ids[1] === '' || $ids[0] === $ids[1]) {
            return array();
        }
        $names = self::names_of($ids);
        return count($names) === 2 ? array($names[$ids[0]], $names[$ids[1]]) : array();
    }

    private static function requested_id($key) {
        // phpcs:ignore WordPress.Security.NonceVerification.Recommended
        $id = isset($_GET[$key]) && is_scalar($_GET[$key]) ? strtolower(trim((string) wp_unslash((string) $_GET[$key]))) : '';
        return preg_match('/^nm\d{6,10}$/', $id) ? $id : '';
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

    /** One stylesheet, the atlas module and the view's own script. `doors` is the front page's preview. */
    public static function enqueue_view($view) {
        $views = self::views();
        if ($view !== 'doors' && !isset($views[$view])) {
            return;
        }
        wp_enqueue_style('aat-ledger-live', AAT_PLUGIN_URL . 'assets/css/ledger-live.css', array(), self::asset_version('assets/css/ledger-live.css'));
        self::script('ledger-atlas');
        if ($view === 'wall') {
            self::script('ledger-wall', array('aat-ledger-atlas'));
            return;
        }
        self::script('ledger-engine', array('aat-ledger-atlas'));
        if ($view === 'doors') {
            self::script('ledger-race', array('aat-ledger-engine'));
            self::script('ledger-doors', array('aat-ledger-race'));
            return;
        }
        self::script($views[$view]['script'], array('aat-ledger-engine'));
    }

    private static function script($name, $needs = array()) {
        $file = 'assets/js/' . $name . '.js';
        wp_enqueue_script('aat-' . $name, AAT_PLUGIN_URL . $file, $needs, self::asset_version($file), true);
        wp_script_add_data('aat-' . $name, 'strategy', 'defer');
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

    /** Ceremony number => year label, newest first. Before its night a ceremony has no winner to guess, so it joins on its night. */
    private static function ceremonies() {
        static $years = null;
        if ($years === null) {
            $years = array();
            $grid = AAT_Atlas::grid();
            foreach (array_reverse((array) ($grid['ceremonies'] ?? array())) as $ceremony) {
                if ((int) $ceremony[0] <= AAT_Atlas::last_night()) {
                    $years[(int) $ceremony[0]] = (string) $ceremony[1];
                }
            }
        }
        return $years;
    }

    /** ID => name for the people and films the ledger holds, in the order given. */
    private static function names_of($ids) {
        global $wpdb;
        $marks = implode(',', array_fill(0, count($ids), '%s'));
        $rows = $wpdb->get_results($wpdb->prepare('SELECT entity_id, label FROM ' . $wpdb->prefix . 'aat_entities WHERE entity_id IN (' . $marks . ')', $ids), ARRAY_A); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
        $names = array();
        foreach ((array) $rows as $row) {
            $names[(string) $row['entity_id']] = AAT_Atlas::person($row['label']);
        }
        $found = array();
        foreach ($ids as $id) {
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
        $spotlights = self::names_of(self::SPOTLIGHTS);
        $total = strlen((string) $grid['race']) - count((array) ($grid['unofficial'] ?? array()));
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
                <input id="llv-wall-find" class="llv-input" name="q" type="search" placeholder="Try Meryl Streep, Parasite or 1994" autocomplete="off" autocorrect="off" autocapitalize="off" spellcheck="false" enterkeyhint="search" data-llv-find>
            </div>
            <button class="llv-button is-quiet" type="button" data-llv-surprise>Surprise me</button>
        </form>
    </div>
    <div class="llv-story" data-llv-story aria-live="polite">
        <div class="llv-story__words">
            <p class="llv-story__name">Every nomination</p>
            <p class="llv-story__line"><?php echo esc_html(sprintf('%s nominations, %s wins across %d ceremonies.', number_format_i18n($total), number_format_i18n(substr_count((string) $grid['won'], '1')), count($grid['ceremonies']))); ?></p>
        </div>
    </div>
    <div class="llv-wall__stage" data-llv-stage>
        <canvas class="llv-wall__canvas" tabindex="0" role="application" aria-label="<?php echo esc_attr(sprintf('The Wall: %s nominations across %d ceremonies. Use the arrow keys to read a square and Enter to open it.', number_format_i18n($total), count($grid['ceremonies']))); ?>"></canvas>
        <div class="llv-tip" data-llv-tip hidden></div>
        <span class="llv-sr" role="status" data-llv-spoken></span>
    </div>
    <div class="llv-detail" data-llv-detail>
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
    <script type="application/json" data-llv-grid><?php echo wp_json_encode(array_diff_key($grid, array('leaders' => 1)), JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_SLASHES); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- JSON with < > & hex-escaped. ?></script>
</section>
        <?php
        return (string) ob_get_clean();
    }

    /** Heading and sentence of a page. */
    private static function head_block($id, $title, $dek) {
        return '<h1 id="' . esc_attr($id) . '" class="llv-title">' . esc_html($title) . '</h1><p class="llv-dek">' . esc_html($dek) . '</p>';
    }

    /** Buttons where one of a group is chosen. */
    private static function choices($label, $attribute, $options, $chosen) {
        $html = '<div class="llv-tabs" role="group" aria-label="' . esc_attr($label) . '">';
        foreach ($options as $value => $words) {
            $html .= '<button class="llv-tab" type="button" data-llv-' . esc_attr($attribute) . '="' . esc_attr($value) . '" aria-pressed="' . ($value === $chosen ? 'true' : 'false') . '">' . esc_html($words) . '</button>';
        }
        return $html . '</div>';
    }

    /** Connect: two names, and the shortest chain of films between them. */
    private static function connect() {
        $view = self::views()['connect'];
        $names = self::named_pair();
        $ids = $names ? array(self::requested_id('from'), self::requested_id('to')) : array('', '');
        $people = array_unique(array_merge(...self::PAIRS));
        $known = self::names_of($people);
        AAT_Ledger_Media::prime($people);
        $fields = array('from' => array('From', 'Marlon Brando'), 'to' => array('To', 'Leonardo DiCaprio'));
        ob_start();
        ?>
<section class="llv llv-connect" data-ledger-connect<?php echo self::data_attributes(array('from' => $ids[0], 'to' => $ids[1])); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in data_attributes(). ?> aria-labelledby="llv-connect-title">
    <div class="llv-head">
        <?php echo self::head_block('llv-connect-title', $view['title'], $view['dek']); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in head_block(). ?>
        <form class="llv-pair" action="<?php echo esc_url(self::url('connect')); ?>" method="get" data-llv-pair>
            <?php foreach ($fields as $name => $words) : ?>
            <div class="llv-field" data-llv-combobox>
                <label class="llv-label" for="llv-connect-<?php echo esc_attr($name); ?>"><?php echo esc_html($words[0]); ?></label>
                <input id="llv-connect-<?php echo esc_attr($name); ?>" class="llv-input" type="search" placeholder="<?php echo esc_attr($words[1]); ?>" value="<?php echo esc_attr($names ? $names[$name === 'to' ? 1 : 0] : ''); ?>" autocomplete="off" autocorrect="off" autocapitalize="off" spellcheck="false" enterkeyhint="go" data-llv-person="<?php echo esc_attr($name); ?>">
            </div>
            <?php endforeach; ?>
            <button class="llv-button" type="submit">Connect</button>
            <button class="llv-button is-quiet" type="button" data-llv-surprise>Surprise me</button>
        </form>
    </div>
    <div class="llv-result" data-llv-result></div>
    <p class="llv-sr" role="status" data-llv-spoken></p>
    <div class="llv-more">
        <h2 class="llv-subtitle">Try one of these</h2>
        <ul class="llv-pairs">
            <?php foreach (self::PAIRS as $pair) : ?>
            <?php if (isset($known[$pair[0]], $known[$pair[1]])) : ?>
            <li><a class="llv-pairs__item" data-llv-example="<?php echo esc_attr($pair[0] . ',' . $pair[1]); ?>" href="<?php echo esc_url(add_query_arg(array('from' => $pair[0], 'to' => $pair[1]), self::url('connect'))); ?>"><?php echo self::two_faces($pair); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in AAT_Ledger_Media::img(). ?><span class="llv-pairs__names"><?php echo esc_html($known[$pair[0]]); ?> to&nbsp;<?php echo esc_html($known[$pair[1]]); ?></span></a></li>
            <?php endif; ?>
            <?php endforeach; ?>
        </ul>
    </div>
</section>
        <?php
        return (string) ob_get_clean();
    }

    /** The portraits of a pair side by side, or '' when one of them has none. */
    private static function two_faces($pair) {
        $faces = array_filter(array_map(function ($id) {
            return AAT_Ledger_Media::img(AAT_Ledger_Media::for_id($id), 'llv-pairs__face', '(min-width: 760px) 140px, 58px');
        }, $pair));
        return count($faces) === count($pair) ? '<span class="llv-pairs__faces">' . implode('', $faces) . '</span>' : '';
    }

    /** The Race: the standings after every ceremony, played from the first to the last. */
    private static function race() {
        $grid = AAT_Atlas::grid();
        if (empty($grid['leaders'])) {
            return '';
        }
        $view = self::views()['race'];
        $last = $grid['ceremonies'][count($grid['ceremonies']) - 1];
        ob_start();
        ?>
<section class="llv llv-race" data-ledger-race<?php echo self::data_attributes(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in data_attributes(). ?> aria-labelledby="llv-race-title">
    <div class="llv-head">
        <?php echo self::head_block('llv-race-title', $view['title'], $view['dek']); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in head_block(). ?>
    </div>
    <div class="llv-controls is-above">
        <?php
        // phpcs:disable WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in choices().
        echo self::choices('Who is in the race', 'who', array('people' => 'People', 'films' => 'Films', 'countries' => 'Countries'), 'people');
        echo self::choices('What counts', 'measure', array('wins' => 'Wins', 'nominations' => 'Nominations'), 'wins');
        echo self::choices('Which awards count', 'family', array('all' => 'Every race', 'directing' => 'Directing', 'acting' => 'Acting', 'writing' => 'Writing', 'music' => 'Music', 'craft' => 'Craft'), 'all');
        // phpcs:enable WordPress.Security.EscapeOutput.OutputNotEscaped
        ?>
    </div>
    <div class="llv-race__now">
        <p class="llv-race__year" data-llv-year><?php echo esc_html($last[1]); ?></p>
        <p class="llv-race__lead" data-llv-lead><?php echo esc_html(sprintf('%s leads with %d wins', $grid['leaders'][0][1], $grid['leaders'][0][2])); ?></p>
    </div>
    <div class="llv-race__player" data-llv-player hidden>
        <button class="llv-button" type="button" data-llv-play>Play</button>
        <label class="llv-sr" for="llv-race-year">Ceremony</label>
        <input id="llv-race-year" class="llv-range" type="range" min="0" max="<?php echo count($grid['ceremonies']) - 1; ?>" step="1" value="<?php echo count($grid['ceremonies']) - 1; ?>" data-llv-range>
        <button class="llv-button is-quiet" type="button" data-llv-speed aria-label="Speed: 1 times">1x</button>
    </div>
    <ol class="llv-race__bars" data-llv-bars>
        <?php foreach ($grid['leaders'] as $leader) : ?>
        <li><a class="llv-link" href="<?php echo esc_url(self::plugin()->build_entity_url_from_id($leader[0])); ?>"><?php echo esc_html($leader[1]); ?></a> <?php echo esc_html($leader[2] . ($leader[2] === 1 ? ' win' : ' wins')); ?></li>
        <?php endforeach; ?>
    </ol>
    <div class="llv-more" data-llv-leads hidden></div>
    <p class="llv-note">Only competitive races count here. Honorary, special and scientific awards are not included. When two are level, the first to get there stands higher.</p>
    <p class="llv-sr" role="status" data-llv-spoken></p>
</section>
        <?php
        return (string) ob_get_clean();
    }

    /** Beat the Academy: the ballot of the day, or of one ceremony. */
    private static function play() {
        $view = self::views()['play'];
        $ceremony = self::ceremony();
        $years = self::ceremonies();
        if (!$years) {
            return '';
        }
        $title = $ceremony > 0 ? 'Beat the Academy: ' . $years[$ceremony] : $view['title'];
        ob_start();
        ?>
<section class="llv llv-play" data-ledger-play<?php echo self::data_attributes(array('ceremony' => $ceremony, 'url' => self::url('play'))); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in data_attributes(). ?> aria-labelledby="llv-play-title">
    <div class="llv-head">
        <?php echo self::head_block('llv-play-title', $title, $view['dek']); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in head_block(). ?>
    </div>
    <div class="llv-ballot" data-llv-ballot>
        <?php if ($ceremony > 0) : ?>
        <p class="llv-ballot__note"><a class="llv-link" href="<?php echo esc_url(self::plugin()->get_ceremony_url($ceremony)); ?>">Open the full record of the <?php echo esc_html($years[$ceremony]); ?> Oscars</a></p>
        <?php endif; ?>
    </div>
    <div class="llv-more" id="llv-years">
        <h2 class="llv-subtitle">Play any year</h2>
        <p class="llv-note">Each scene is from a film that was nominated that year.</p>
        <?php echo self::year_wall($years, $ceremony); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in year_wall(). ?>
    </div>
</section>
        <?php
        return (string) ob_get_clean();
    }

    /** The years of the game as a wall of film scenes, one row for each decade. */
    private static function year_wall($years, $now) {
        $scenes = array();
        foreach (array_keys($years) as $number) {
            $scenes[$number] = AAT_Scenes::of_year($number);
        }
        $names = self::names_of(array_column(array_filter($scenes), 'film'));
        $html = '';
        foreach (self::decades($years) as $row) {
            $label = implode(' and ', array_unique(array(substr(reset($row), 0, 3) . '0s', substr(end($row), 0, 3) . '0s')));
            // On a computer the pictures of a row share the width of the window, and the one under the pointer grows.
            $sizes = '(min-width: 1025px) ' . (int) ceil(120 / count($row)) . 'vw, 100px';
            $html .= '<ul class="llv-years__row" aria-label="' . esc_attr($label) . '">';
            foreach ($row as $number => $year) {
                $scene = $scenes[$number];
                $film = $scene ? (string) ($names[$scene['film']] ?? '') : '';
                $html .= '<li><a class="llv-years__item" href="' . esc_url(self::url('play', $number)) . '"' . ($number === $now ? ' aria-current="page"' : '') . '>';
                if ($scene) {
                    $set = $scene['path'] === '' ? array() : array_map(function ($width) use ($scene) { return AAT_Scenes::src($scene, $width) . ' ' . $width . 'w'; }, array(300, 500, 780));
                    $html .= '<img src="' . esc_url(AAT_Scenes::src($scene, 300)) . '"' . ($set ? ' srcset="' . esc_attr(implode(', ', $set)) . '" sizes="' . esc_attr($sizes) . '"' : '') . ' alt="" width="300" height="169" loading="lazy" decoding="async">';
                }
                $html .= '<span class="llv-years__words"><span class="llv-years__year">' . esc_html($year) . '</span>'
                    . ($film !== '' ? ' <span class="llv-years__film">' . esc_html($film) . '</span>' : '') . '</span></a></li>';
            }
            $html .= '</ul>';
        }
        return '<div class="llv-years">' . $html . '</div>';
    }

    /**
     * The years in rows of one decade. A decade with fewer than 5 years stands in the row beside it, because
     * the pictures of a row share its width: 2 of them would be as high as the window.
     */
    private static function decades($years) {
        $rows = array();
        $decade = '';
        foreach ($years as $number => $year) {
            if (!$rows || (substr($year, 0, 3) !== $decade && count(end($rows)) >= 5)) {
                $rows[] = array();
            }
            $decade = substr($year, 0, 3);
            $rows[count($rows) - 1][$number] = $year;
        }
        if (count($rows) > 1 && count(end($rows)) < 5) {
            $rest = array_pop($rows);
            $rows[count($rows) - 1] += $rest;
        }
        return $rows;
    }

    /**
     * Three live previews for the front page: a chain between two names, the race in
     * five seconds, and the first question of the day.
     */
    public static function doors($args = array()) {
        $years = self::ceremonies();
        if (!$years) {
            return '';
        }
        $args = array_merge(array('heading' => sprintf('Play with %d years of Oscars', count($years))), (array) $args);
        $known = self::names_of(array_unique(array_merge(...self::PAIRS)));
        $pairs = array();
        foreach (self::PAIRS as $pair) {
            if (isset($known[$pair[0]], $known[$pair[1]])) {
                $pairs[] = implode(',', $pair);
            }
        }
        $doors = array(
            'play' => array('Beat the Academy', '', 'Play today\'s ballot'),
            'connect' => array('Connect any two nominees', 'Another pair', 'Choose two names'),
            'race' => array('The Oscar race', 'Play again', 'Open the race'),
        );
        ob_start();
        ?>
<section class="llv llv-doors" data-ledger-doors<?php echo self::data_attributes(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in data_attributes(). ?> aria-labelledby="llv-doors-title">
    <h2 id="llv-doors-title" class="llv-subtitle is-answer"><?php echo esc_html($args['heading']); ?></h2>
    <div class="llv-doors__row">
        <?php foreach ($doors as $view => $words) : ?>
        <article class="llv-door is-<?php echo esc_attr($view); ?>" data-llv-door="<?php echo esc_attr($view); ?>"<?php echo $view === 'connect' ? ' data-pairs="' . esc_attr(implode(' ', $pairs)) . '"' : ''; ?>>
            <h3 class="llv-door__title"><?php echo esc_html($words[0]); ?></h3>
            <div class="llv-door__live" data-llv-live><p class="llv-door__line"><?php echo esc_html(self::views()[$view]['dek']); ?></p></div>
            <div class="llv-actions">
                <?php if ($words[1] !== '') : ?>
                <button class="llv-button is-quiet" type="button" data-llv-again hidden><?php echo esc_html($words[1]); ?></button>
                <?php endif; ?>
                <a class="llv-link" data-llv-open href="<?php echo esc_url(self::url($view)); ?>"><?php echo esc_html($words[2]); ?></a>
            </div>
        </article>
        <?php endforeach; ?>
    </div>
</section>
        <?php
        return (string) ob_get_clean();
    }

    /** The row that leads from one live view to the others, or from another page to all of them. */
    public static function links($current = '') {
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
        $body = $view === '' ? '' : (string) call_user_func(array(__CLASS__, $view));
        if ($body === '') {
            $body = '<section class="llv"><div class="llv-head"><h1 class="llv-title">' . esc_html(self::heading()) . '</h1><p class="llv-dek">The ledger is being updated. Please try again in a few minutes.</p></div></section>';
        }
        return '<div class="llv-page">' . self::links($view) . $body . '</div>';
    }
}
