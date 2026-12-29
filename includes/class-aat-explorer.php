<?php
/**
 * Oscar Ledger Explorer at /{base}/explore/.
 *
 * One server-rendered page over the read API (class-aat-read-api.php), which
 * it calls in-process with rest_do_request(). Nothing reaches SQL from here.
 * The page works without JavaScript. With it, filtering is instant:
 * assets/js/ledger-explorer.js fetches the same URL with fragment=1 and swaps
 * in the re-rendered regions, so every region has exactly one renderer (this
 * file).
 *
 * URL state: q, ceremony, decade, class, category, winner, entity (up to four
 * IDs), by (film, person, company, category or ceremony; empty = nominations),
 * sort (newest|oldest) and pg. Only the bare page is indexable; every filtered
 * or paged state is noindex,follow, and its links carry rel=nofollow.
 */

if (!defined('ABSPATH')) {
    exit;
}

require_once __DIR__ . '/class-aat-explorer-store.php';
require_once __DIR__ . '/class-aat-explorer-wall.php';

final class AAT_Explorer {

    const QUERY_VAR = 'aat_explore';
    const PER_PAGE = 25;
    const VIEWS = array('' => 'Nominations', 'film' => 'By film', 'person' => 'By person', 'company' => 'By company', 'category' => 'By category', 'ceremony' => 'By ceremony');

    private static $state = null;
    private static $page = null;
    private static $page_generation = null;

    /**
     * Curated Records & Milestones presets mapped to canonical Explorer URL state.
     * All rankings are SQL-computed in AAT_Read_API; no entity IDs are hardcoded.
     *
     * @return array<string,array<string,mixed>>
     */
    public static function presets() {
        return array(
            'most-wins-film' => array(
                'slug' => 'most-wins-film',
                'label' => 'Most Wins by Film',
                'short' => 'Films with the most Oscar wins',
                'state' => array('preset' => 'most-wins-film', 'by' => 'film', 'sort' => 'wins'),
            ),
            'most-nominated-people' => array(
                'slug' => 'most-nominated-people',
                'label' => 'Most Nominated People',
                'short' => 'Individuals with the most career nominations',
                'state' => array('preset' => 'most-nominated-people', 'by' => 'person', 'sort' => 'nominations'),
            ),
            'big-five' => array(
                'slug' => 'big-five',
                'label' => 'Big Five Winners',
                'short' => 'Picture, Directing, Actor, Actress and Screenplay sweeps',
                'state' => array('preset' => 'big-five', 'by' => 'film', 'sort' => 'wins'),
            ),
            'acting-sweeps' => array(
                'slug' => 'acting-sweeps',
                'label' => 'Acting Sweeps',
                'short' => 'Films nominated in all four acting categories or winning three or more',
                'state' => array('preset' => 'acting-sweeps', 'by' => 'film', 'sort' => 'wins'),
            ),
            'international-milestones' => array(
                'slug' => 'international-milestones',
                'label' => 'International Milestones',
                'short' => 'Winners across International Feature and Foreign Language awards',
                'state' => array('preset' => 'international-milestones', 'winner' => true),
            ),
            'unwon' => array(
                'slug' => 'unwon',
                'label' => 'Most Nominated Without a Win',
                'short' => 'Most career nominations without an Oscar win',
                'state' => array('preset' => 'unwon', 'by' => 'person', 'sort' => 'nominations'),
            ),
        );
    }

    /** Canonical Explorer URL for a curated preset slug. */
    public static function preset_url($slug) {
        $presets = self::presets();
        if (!isset($presets[$slug])) {
            return self::base_url();
        }
        return self::url(self::blank(), $presets[$slug]['state']);
    }

    private static function id_pattern() {
        return defined('AAT_Read_API::ID_PATTERN') ? AAT_Read_API::ID_PATTERN : '/^(tt|nm|co)\d{6,10}$/';
    }

    private static function max_entities() {
        return defined('AAT_Read_API::MAX_ENTITIES') ? (int) AAT_Read_API::MAX_ENTITIES : 4;
    }

    public static function init() {
        AAT_Explorer_Store::init();
        add_action('init', array(__CLASS__, 'register_rewrite'), 9);
        add_action('init', array(__CLASS__, 'ensure_rewrite'), 20);
        add_filter('query_vars', array(__CLASS__, 'query_vars'));
        add_action('template_redirect', array(__CLASS__, 'template_redirect'), 1);
        add_filter('template_include', array(__CLASS__, 'template_include'), 20);
        add_filter('pre_get_document_title', array(__CLASS__, 'document_title'), 30);
        add_filter('body_class', array(__CLASS__, 'body_class'));
        add_filter('wp_robots', array(__CLASS__, 'robots'));
        add_action('wp_head', array(__CLASS__, 'canonical'), 2);
        add_action('wp_enqueue_scripts', array(__CLASS__, 'enqueue'));
    }

    /* ------------------------------------------------------------------
     * Route
     * ------------------------------------------------------------------ */

    public static function register_rewrite() {
        $base = self::plugin()->get_entity_base_slug();
        add_rewrite_rule('^' . preg_quote($base, '/') . '/explore/?$', 'index.php?' . self::QUERY_VAR . '=1', 'top');
    }

    /**
     * The plugin flushes permalinks once per version at init 10, after this
     * rule registers at 9. If the saved rules still lack it (for example after
     * a flush from elsewhere), flush once, at most hourly.
     */
    public static function ensure_rewrite() {
        $rules = get_option('rewrite_rules');
        if (!is_array($rules) || empty($rules)) {
            return;
        }
        $key = '^' . preg_quote(self::plugin()->get_entity_base_slug(), '/') . '/explore/?$';
        if (!isset($rules[$key]) && get_transient('aat_explore_rewrite_flush') === false) {
            set_transient('aat_explore_rewrite_flush', 1, HOUR_IN_SECONDS);
            flush_rewrite_rules(false);
        }
    }

    public static function query_vars($vars) {
        $vars[] = self::QUERY_VAR;
        return $vars;
    }

    public static function is_request() {
        return (bool) get_query_var(self::QUERY_VAR);
    }

    public static function base_url() {
        return self::plugin()->get_entity_base_url() . 'explore/';
    }

    public static function template_redirect() {
        if (!self::is_request()) {
            return;
        }
        global $wp_query;
        $wp_query->is_404 = false;
        $wp_query->is_page = true;
        status_header(200);

        if (isset($_GET['fragment']) && $_GET['fragment'] === '1') { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
            $page = self::page();
            header('Content-Type: application/json; charset=' . get_option('blog_charset'));
            header('Cache-Control: public, max-age=300');
            header('X-Robots-Tag: noindex');
            echo wp_json_encode(self::fragment_data());
            exit;
        }
    }

    public static function template_include($template) {
        if (!self::is_request()) {
            return $template;
        }
        $file = AAT_PLUGIN_DIR . 'templates/explorer-page.php';
        return file_exists($file) ? $file : $template;
    }

    public static function document_title($title) {
        if (!self::is_request()) {
            return $title;
        }
        $page = self::page();
        $parts = array_filter(array($page['heading'], 'Oscar Ledger Explorer', get_bloginfo('name')));
        return implode(' - ', array_unique($parts));
    }

    public static function body_class($classes) {
        if (self::is_request()) {
            $classes[] = 'aat-shell-page';
            $classes[] = 'aat-shell-explorer';
        }
        return $classes;
    }

    public static function robots($robots) {
        if (self::is_request() && self::has_state()) {
            $robots['noindex'] = true;
            $robots['follow'] = true;
            unset($robots['index']);
        }
        return $robots;
    }

    public static function canonical() {
        if (self::is_request()) {
            echo '<link rel="canonical" href="' . esc_url(self::base_url()) . '" />' . "\n";
        }
    }

    public static function enqueue() {
        if (!self::is_request()) {
            return;
        }
        $css = 'assets/css/ledger-explorer.css';
        $js = 'assets/js/ledger-explorer.js';
        $wall = array('assets/css/ledger-mosaic.css', 'assets/js/ledger-mosaic.js');
        $look = 'assets/js/ledger-look.js';
        wp_enqueue_style('aat-ledger-explorer', AAT_PLUGIN_URL . $css, array(), self::asset_version($css));
        wp_enqueue_style('aat-ledger-mosaic', AAT_PLUGIN_URL . $wall[0], array('aat-ledger-explorer'), self::asset_version($wall[0]));
        wp_enqueue_script('aat-ledger-mosaic', AAT_PLUGIN_URL . $wall[1], array(), self::asset_version($wall[1]), true);
        wp_enqueue_script('aat-ledger-look', AAT_PLUGIN_URL . $look, array(), self::asset_version($look), true);
        wp_enqueue_script('aat-ledger-explorer', AAT_PLUGIN_URL . $js, array('aat-ledger-mosaic', 'aat-ledger-look'), self::asset_version($js), true);
    }

    private static function asset_version($relative) {
        $file = AAT_PLUGIN_DIR . $relative;
        return file_exists($file) ? AAT_VERSION . '.' . filemtime($file) : AAT_VERSION;
    }

    /* ------------------------------------------------------------------
     * State
     * ------------------------------------------------------------------ */

    /** The URL state, normalized. Invalid values are dropped, never passed on. */
    public static function state() {
        if (self::$state !== null) {
            return self::$state;
        }
        $get = function ($key) {
            // phpcs:ignore WordPress.Security.NonceVerification.Recommended
            return (isset($_GET[$key]) && is_scalar($_GET[$key])) ? trim(sanitize_text_field(wp_unslash((string) $_GET[$key]))) : '';
        };

        $state = self::blank();

        $q = $get('q');
        $state['q'] = function_exists('mb_substr') ? mb_substr($q, 0, 80) : substr($q, 0, 80);

        $ceremony = $get('ceremony');
        if (ctype_digit($ceremony) && (int) $ceremony >= 1 && (int) $ceremony <= 200) {
            $state['ceremony'] = (int) $ceremony;
        }
        $decade = $get('decade');
        if ($state['ceremony'] === 0 && ctype_digit($decade) && (int) $decade % 10 === 0 && (int) $decade >= 1920 && (int) $decade <= 2090) {
            $state['decade'] = (int) $decade;
        }

        $categories = self::categories();
        $category = sanitize_title($get('category'));
        if ($category !== '' && isset($categories[$category])) {
            $state['category'] = $category;
            $state['class'] = $categories[$category]['class'];
        } else {
            $class = $get('class');
            if ($class !== '' && in_array($class, wp_list_pluck($categories, 'class'), true)) {
                $state['class'] = $class;
            }
        }

        $state['winner'] = $get('winner') === '1';

        $id_pattern = self::id_pattern();
        $ids = array_filter(array_map('trim', explode(',', strtolower($get('entity')))), function ($id) use ($id_pattern) {
            return (bool) preg_match($id_pattern, $id);
        });
        $ids = array_slice(array_values(array_unique($ids)), 0, self::max_entities());
        sort($ids, SORT_STRING);
        $state['entity'] = $ids;

        $preset = sanitize_title($get('preset'));
        if ($preset !== '' && array_key_exists($preset, self::presets())) {
            $state['preset'] = $preset;
        }

        $state['compare'] = count($state['entity']) >= 2 && $get('compare') === '1';

        $by = $get('by');
        $state['by'] = array_key_exists($by, self::VIEWS) ? $by : '';

        $sort_raw = $get('sort');
        if (in_array($state['by'], array('film', 'person', 'company'), true)) {
            if ($sort_raw === 'nominations') {
                $state['sort'] = 'nominations';
            } elseif ($sort_raw === 'wins') {
                $state['sort'] = 'wins';
            } elseif (in_array($state['preset'], array('most-nominated-people', 'unwon'), true)) {
                $state['sort'] = 'nominations';
            } else {
                $state['sort'] = 'wins';
            }
        } else {
            $state['sort'] = $sort_raw === 'oldest' ? 'oldest' : 'newest';
        }

        $pg = (int) $get('pg');
        $state['pg'] = max(1, min(1000, $pg ?: 1));

        self::$state = $state;
        return $state;
    }

    private static function has_state($state = null) {
        $state = is_array($state) ? $state : self::state();
        $by = (string) ($state['by'] ?? '');
        $sort = (string) ($state['sort'] ?? 'newest');
        $default_entity_sort = in_array((string) ($state['preset'] ?? ''), array('most-nominated-people', 'unwon'), true) ? 'nominations' : 'wins';
        $non_default_sort = ($by === '' && $sort === 'oldest')
            || (in_array($by, array('film', 'person', 'company'), true) && $sort !== $default_entity_sort);
        return ($state['q'] ?? '') !== '' || !empty($state['ceremony']) || !empty($state['decade'])
            || ($state['class'] ?? '') !== '' || ($state['category'] ?? '') !== ''
            || !empty($state['winner']) || !empty($state['entity'])
            || ($state['preset'] ?? '') !== '' || !empty($state['compare'])
            || $by !== '' || $non_default_sort || ((int) ($state['pg'] ?? 1)) > 1;
    }

    /**
     * An explorer URL for $state with $changes applied. A filter change resets
     * the page; ceremony and decade exclude each other; a category implies its class.
     */
    public static function url($state, $changes = array()) {
        $next = array_merge(self::blank(), is_array($state) ? $state : array(), $changes);
        if (!array_key_exists('pg', $changes)) {
            $next['pg'] = 1;
        }
        if (!empty($changes['ceremony'])) {
            $next['decade'] = 0;
        }
        if (!empty($changes['decade'])) {
            $next['ceremony'] = 0;
        }
        if (array_key_exists('class', $changes) && !array_key_exists('category', $changes)) {
            $next['category'] = '';
        }
        if (array_key_exists('by', $changes) && !array_key_exists('sort', $changes)) {
            $next['sort'] = ($next['by'] === '') ? 'newest' : 'wins';
        }
        if (($changes['preset'] ?? '') === 'unwon' && !array_key_exists('winner', $changes)) {
            $next['winner'] = false;
        }
        if (!empty($changes['winner']) && ($next['preset'] ?? '') === 'unwon' && !array_key_exists('preset', $changes)) {
            $next['preset'] = '';
        }

        $entities = array_values(array_unique(array_filter(array_map('strtolower', array_map('strval', (array) ($next['entity'] ?? array()))), 'strlen')));
        $entities = array_slice($entities, 0, self::max_entities());
        sort($entities, SORT_STRING);
        $next['entity'] = $entities;
        if (count($entities) < 2) {
            $next['compare'] = false;
        }

        $args = array();
        $preset = (string) ($next['preset'] ?? '');
        if ($preset !== '' && array_key_exists($preset, self::presets())) {
            $args['preset'] = $preset;
        }
        foreach (array('ceremony', 'decade', 'class', 'category') as $key) {
            if (!empty($next[$key])) {
                $args[$key] = $next[$key];
            }
        }
        if (!empty($next['category'])) {
            unset($args['class']);
        }
        if (!empty($next['winner'])) {
            $args['winner'] = 1;
        }
        if (!empty($entities)) {
            $args['entity'] = implode(',', $entities);
            if (!empty($next['compare']) && count($entities) >= 2) {
                $args['compare'] = 1;
            }
        }
        $by = (string) ($next['by'] ?? '');
        if ($by !== '') {
            $args['by'] = $by;
        }
        $sort = (string) ($next['sort'] ?? 'newest');
        $preset = (string) ($next['preset'] ?? '');
        if ($by === '' && $sort === 'oldest') {
            $args['sort'] = 'oldest';
        } elseif (in_array($by, array('film', 'person', 'company'), true)) {
            if ($sort === 'nominations') {
                $args['sort'] = 'nominations';
            } elseif ($sort === 'wins' && in_array($preset, array('most-nominated-people', 'unwon'), true)) {
                $args['sort'] = 'wins';
            }
        }
        if ((int) ($next['pg'] ?? 1) > 1) {
            $args['pg'] = (int) $next['pg'];
        }
        return empty($args) ? self::base_url() : add_query_arg(array_map('rawurlencode', array_map('strval', $args)), self::base_url());
    }

    /* ------------------------------------------------------------------
     * Page model: every region rendered once, for the page and for fragments
     * ------------------------------------------------------------------ */

    public static function page() {
        if (self::$page !== null) {
            return self::$page;
        }
        self::$page_generation = AAT_Explorer_Store::eligible() ? AAT_Explorer_Store::generation() : '';
        $state = array_merge(self::blank(), self::state());
        $cacheable = $state['q'] === '';
        $notices = array();

        // Free text from the no-JS form: take the best match, as the typeahead would.
        if ($state['q'] !== '') {
            $found = self::api('/search', array('q' => $state['q'], 'limit' => 1));
            $best = (is_array($found) && !empty($found['results'][0])) ? $found['results'][0] : null;
            if ($best) {
                $explore = (array) ($best['explore'] ?? array());
                $state = array_merge($state, array('ceremony' => 0, 'decade' => 0, 'class' => '', 'category' => '', 'entity' => array(), 'preset' => '', 'compare' => false, 'by' => '', 'sort' => 'newest', 'pg' => 1), self::explore_to_state($explore));
                $notices[] = sprintf('Showing %s for “%s”.', esc_html($best['name']), esc_html($state['q']));
            } else {
                $notices[] = sprintf('No person, film, company, category or year matches “%s”.', esc_html($state['q']));
            }
            $state['q'] = '';
            self::$state = $state;
        }

        $filters = self::api_filters($state);
        $status = self::api('/status');
        $facets = self::api('/facets', $filters);
        if (is_wp_error($facets)) {
            $cacheable = false;
            $notices[] = 'Those filters could not be combined, so they were cleared.';
            $state = array_merge($state, array('ceremony' => 0, 'decade' => 0, 'class' => '', 'category' => '', 'winner' => false, 'entity' => array(), 'preset' => '', 'compare' => false, 'pg' => 1));
            self::$state = $state;
            $filters = self::api_filters($state);
            $facets = self::api('/facets', $filters);
        }

        $entities = array();
        foreach ($state['entity'] as $id) {
            $entity = self::api('/entities/' . $id);
            if (!is_array($entity)) { $cacheable = false; }
            $entities[$id] = is_array($entity) ? $entity : array('id' => $id, 'name' => strtoupper($id), 'missing' => true);
        }

        if ($state['by'] !== '') {
            $list = self::groups_page($state, $filters);
        } else {
            $list = self::api('/nominations', $filters + array('sort' => ($state['sort'] ?? 'newest') === 'oldest' ? 'oldest' : 'newest', 'page' => $state['pg'], 'per_page' => self::PER_PAGE));
        }
        if (is_wp_error($list)) {
            $cacheable = false;
            $list = array('total' => 0, 'items' => array(), 'page' => 1, 'pages' => 1);
            $notices[] = 'The ledger could not be read just now. Please try again.';
        }

        $heading = self::heading($state, $entities);
        $valid_entities = array_values(array_filter($entities, function ($item) {
            return is_array($item) && empty($item['missing']);
        }));
        if (count($entities) >= 2 && count($valid_entities) === count($entities)) {
            $debrief = self::render_comparison($valid_entities, $state);
        } elseif (count($entities) === 1) {
            $debrief = self::render_debrief(reset($entities), $state);
        } else {
            $debrief = '';
        }
        self::$page = array(
            'cacheable' => $cacheable && is_array($status) && !empty($status['dataset']['nominations']),
            'state' => $state,
            'url' => self::url($state, array('pg' => $state['pg'])),
            'heading' => $heading,
            'status' => is_array($status) ? $status : array(),
            'regions' => array(
                'wall' => AAT_Explorer_Wall::render($state, $entities, is_array($facets) ? $facets : array(), is_array($status) ? (int) ($status['dataset']['ceremonies'] ?? 0) : 0),
                'filters' => self::render_filters($state, is_array($facets) ? $facets : array(), $heading),
                'chips' => self::render_chips($state, $entities, $notices),
                'debrief' => $debrief,
                'status' => self::render_status($state, $list, $heading, $debrief !== ''),
                'results' => $state['by'] !== '' ? self::render_groups($state, $list) : self::render_nominations($state, $list),
                'pager' => self::render_pager($state, $list),
            ),
        );
        return self::$page;
    }

    /**
     * One page of the list of groups. The wall above a list of films or people shows the first 100 of the
     * same list, so a page of 25 comes out of the same answer.
     */
    private static function groups_page($state, $filters) {
        $params = $filters + array('by' => $state['by']);
        if (in_array($state['by'], array('film', 'person', 'company'), true) && in_array($state['sort'] ?? '', array('wins', 'nominations'), true)) {
            $params['sort'] = $state['sort'];
        }
        $many = in_array($state['by'], array('film', 'person'), true) ? AAT_Read_API::PER_PAGE_MAX : self::PER_PAGE;
        $before = ($state['pg'] - 1) * self::PER_PAGE;
        $list = self::api('/groups', $params + array('page' => intdiv($before, $many) + 1, 'per_page' => $many));
        if (is_array($list)) {
            $list['items'] = array_slice($list['items'], $before % $many, self::PER_PAGE);
            $list = array_merge($list, array('page' => $state['pg'], 'per_page' => self::PER_PAGE, 'pages' => (int) max(1, ceil($list['total'] / self::PER_PAGE))));
        }
        return $list;
    }

    /** The identical transport contract for full pages and enhanced navigation. */
    public static function fragment_data() {
        $page = self::page();
        $payload = array('url' => $page['url'], 'title' => self::document_title(''), 'regions' => $page['regions']);
        $static = AAT_Explorer_Store::publish($payload, (string) self::$page_generation, !empty($page['cacheable']));
        if ($static !== '') { $payload['snapshot_url'] = $static; }
        $descriptor = AAT_Explorer_Store::descriptor((string) self::$page_generation);
        if ($descriptor) { $payload['snapshot_manifest'] = $descriptor; }
        return $payload;
    }

    /** The whole page body; the template wraps it in the theme's header and footer. */
    public static function render_page() {
        $page = self::page();
        $state = $page['state'];
        $search_url = rest_url(AAT_Read_API::NS . '/search');
        $duels_url = rest_url(AAT_Read_API::NS . '/duels');
        $entity_api_base = rest_url(AAT_Read_API::NS . '/entities/');
        $connections_api_base = rest_url(AAT_Read_API::NS . '/connections/');
        $fragment = self::fragment_data();
        $snapshot = $fragment['snapshot_manifest'] ?? array();
        $active_preset = (string) ($state['preset'] ?? '');

        ob_start();
        ?>
<div id="lle" class="lle" data-lle-root<?php echo self::has_state($state) ? ' data-lle-chosen' : ''; ?> data-lle-base="<?php echo esc_url(self::base_url()); ?>" data-lle-search="<?php echo esc_url($search_url); ?>" data-lle-duels="<?php echo esc_url($duels_url); ?>" data-lle-entity-base="<?php echo esc_url($entity_api_base); ?>" data-lle-connections-base="<?php echo esc_url($connections_api_base); ?>" data-lle-faces="<?php echo esc_url(rest_url(AAT_Read_API::NS . '/faces')); ?>" data-lle-night="<?php echo (int) AAT_Atlas::last_night(); ?>" data-lle-snapshot="<?php echo esc_attr(wp_json_encode($snapshot)); ?>">
    <section class="lle-stage" data-lle-stage aria-labelledby="lle-title">
        <h1 id="lle-title" class="lle-title">Oscar Ledger Explorer</h1>
        <button type="button" class="lle-find" data-lle-find aria-expanded="false" aria-controls="lle-q"><svg aria-hidden="true" viewBox="0 0 24 24" width="20" height="20"><path fill="currentColor" d="M10 3a7 7 0 0 1 5.6 11.2l4.6 4.6-1.4 1.4-4.6-4.6A7 7 0 1 1 10 3zm0 2a5 5 0 1 0 0 10 5 5 0 0 0 0-10z"/></svg>Find</button>
        <button type="button" class="lle-play" data-wall-play>Play</button>
        <noscript><style>.lle .lle-stage .lle-search{position:static;grid-area:find/find/play/play;width:52vw;visibility:visible}@media(min-width:1000px){.lle .lle-stage .lle-search{grid-area:search;width:auto}}.lle .lle-find,.lle .lle-play{display:none}@media(max-width:599px){.lle .lle-search__icon,.lle .lle-stage .lle-search__go{display:none}}.lle .lle-group__actions{position:static;opacity:1;pointer-events:auto}</style></noscript>
        <form class="lle-search" role="search" action="<?php echo esc_url(self::base_url()); ?>" method="get" data-lle-search-form>
            <label class="lle-sr" for="lle-q">Find a film, a person, a category, a studio or a year</label>
            <div class="lle-compare-banner" data-lle-compare-banner hidden>
                <span data-lle-compare-prompt>Search for a film, person or studio to add to this comparison.</span>
                <button type="button" class="lle-compare-banner__cancel" data-lle-compare-cancel>Cancel</button>
            </div>
            <div class="lle-combobox">
                <svg class="lle-search__icon" aria-hidden="true" viewBox="0 0 24 24" width="20" height="20"><path fill="currentColor" d="M10 3a7 7 0 0 1 5.6 11.2l4.6 4.6-1.4 1.4-4.6-4.6A7 7 0 1 1 10 3zm0 2a5 5 0 1 0 0 10 5 5 0 0 0 0-10z"/></svg>
                <input id="lle-q" class="lle-search__input" name="q" type="search" autocomplete="off" autocorrect="off" autocapitalize="off" spellcheck="false" enterkeyhint="search"
                    placeholder="Find a film or a person" role="combobox" aria-expanded="false" aria-controls="lle-suggest" aria-autocomplete="list">
                <button class="lle-search__go" type="submit">Search</button>
                <ul id="lle-suggest" class="lle-suggest" role="listbox" aria-label="Suggestions" hidden></ul>
            </div>
        </form>
        <div class="lle-wall" data-lle-region="wall"><?php echo $page['regions']['wall']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in AAT_Explorer_Wall. ?></div>
    </section>

    <?php echo AAT_Explorer_Wall::doors($active_preset); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in AAT_Explorer_Wall. ?>

    <div class="lle-bar" data-lle-region="filters"><?php echo $page['regions']['filters']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- rendered and escaped below ?></div>

    <div class="lle-body">
        <div data-lle-region="chips"><?php echo $page['regions']['chips']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></div>
        <div data-lle-region="debrief"><?php echo $page['regions']['debrief']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></div>
        <div data-lle-region="status"><?php echo $page['regions']['status']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></div>
        <div class="lle-results" data-lle-region="results" aria-busy="false"><?php echo $page['regions']['results']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></div>
        <div data-lle-region="pager"><?php echo $page['regions']['pager']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></div>
    </div>

    <footer class="lle-attrib">
        <p>Every nomination compiled and fact-checked by Lunara Film against the Academy&rsquo;s official record. Developers: <a href="<?php echo esc_url(rest_url(AAT_Read_API::NS . '/status')); ?>">the Oscar Ledger API</a>.</p>
    </footer>
</div>
        <?php
        return (string) ob_get_clean();
    }

    /* ------------------------------------------------------------------
     * Regions
     * ------------------------------------------------------------------ */

    private static function render_filters($state, $facets, $heading) {
        $state = array_merge(self::blank(), is_array($state) ? $state : array());
        $select = function ($name, $label, $options, $selected, $all_label) {
            $html = '<label class="lle-field"><span class="lle-field__label">' . esc_html($label) . '</span><select name="' . esc_attr($name) . '" class="lle-select">';
            $html .= '<option value="">' . esc_html($all_label) . '</option>';
            foreach ($options as $value => $text) {
                $html .= '<option value="' . esc_attr((string) $value) . '"' . selected((string) $selected, (string) $value, false) . '>' . esc_html($text) . '</option>';
            }
            return $html . '</select></label>';
        };
        $count = function ($row) {
            return ' (' . number_format_i18n((int) ($row['nominations'] ?? 0)) . ')';
        };

        $views = self::VIEWS;
        unset($views['']);

        $decades = array();
        foreach ((array) ($facets['decade'] ?? array()) as $row) {
            $decades[(int) $row['value']] = $row['label'] . $count($row);
        }
        $ceremonies = array();
        foreach ((array) ($facets['ceremony'] ?? array()) as $row) {
            $year = (int) substr((string) $row['year_label'], 0, 4);
            if ($state['decade'] && ($year < $state['decade'] || $year > $state['decade'] + 9)) {
                continue;
            }
            $ceremonies[(int) $row['value']] = $row['label'] . ' · ' . $row['year_label'] . $count($row);
        }
        $classes = array();
        foreach ((array) ($facets['class'] ?? array()) as $row) {
            $classes[$row['value']] = $row['label'] . $count($row);
        }
        $categories = array();
        foreach ((array) ($facets['category'] ?? array()) as $row) {
            $categories[$row['value']] = $row['label'] . $count($row);
        }

        // The bar of a phone names the list that it stands over, and counts the filters.
        $active_count = count(array_filter(array($state['preset'], $state['by'], $state['ceremony'] ?: $state['decade'], $state['category'] ?: $state['class'], $state['winner'])));
        if (($state['by'] === '' && $state['sort'] === 'oldest') || (in_array($state['by'], array('film', 'person', 'company'), true) && $state['sort'] === 'nominations')) {
            $active_count++;
        }
        $summary_text = implode(' · ', array_filter(array($heading, $state['by'] !== '' ? self::VIEWS[$state['by']] : ''))) ?: 'All nominations';
        $drawer_btn_label = $active_count > 0 ? sprintf('Filters (%d)', $active_count) : 'Filters';

        $html = '<div class="lle-mobile-bar" data-lle-mobile-bar>';
        $html .= '<span class="lle-mobile-bar__summary">' . esc_html($summary_text) . '</span>';
        $html .= '<button type="button" class="lle-mobile-bar__btn" data-lle-drawer-open aria-expanded="false" aria-controls="lle-filter-drawer">' . esc_html($drawer_btn_label) . '</button>';
        $html .= '</div>';
        $html .= '<div class="lle-drawer-backdrop" data-lle-drawer-close aria-hidden="true"></div>';
        $html .= '<form id="lle-filter-drawer" class="lle-filters" action="' . esc_url(self::base_url()) . '" method="get" data-lle-filters>';
        $html .= '<div class="lle-drawer-head"><span class="lle-drawer-head__title">Filters</span><button type="button" class="lle-drawer-close" data-lle-drawer-close aria-label="Close filters">×</button></div>';
        $html .= '<div class="lle-filters__row">';
        $html .= $select('by', 'View', $views, $state['by'], 'Nominations');
        $html .= $select('decade', 'Decade', $decades, $state['decade'] ?: '', 'All decades');
        $html .= $select('ceremony', 'Ceremony', $ceremonies, $state['ceremony'] ?: '', 'All ceremonies');
        $html .= $select('class', 'Class', $classes, $state['class'], 'All classes');
        $html .= $select('category', 'Category', $categories, $state['category'], 'All categories');
        if ($state['by'] === '') {
            $html .= $select('sort', 'Order', array('oldest' => 'Oldest first'), $state['sort'] === 'oldest' ? 'oldest' : '', 'Newest first');
        } elseif (in_array($state['by'], array('film', 'person', 'company'), true)) {
            if (in_array($state['preset'], array('most-nominated-people', 'unwon'), true)) {
                $html .= $select('sort', 'Order', array('wins' => 'Most wins'), $state['sort'] === 'wins' ? 'wins' : '', 'Most nominations');
            } else {
                $html .= $select('sort', 'Order', array('nominations' => 'Most nominations'), $state['sort'] === 'nominations' ? 'nominations' : '', 'Most wins');
            }
        }
        $wins = isset($facets['wins']) ? ' (' . number_format_i18n((int) $facets['wins']) . ')' : '';
        $html .= '<label class="lle-toggle"><input type="checkbox" name="winner" value="1"' . checked($state['winner'], true, false) . '><span>Winners only' . esc_html($wins) . '</span></label>';
        $html .= '</div>';
        if (!empty($state['entity'])) {
            $html .= '<input type="hidden" name="entity" value="' . esc_attr(implode(',', (array) $state['entity'])) . '">';
        }
        if ($state['preset'] !== '') {
            $html .= '<input type="hidden" name="preset" value="' . esc_attr($state['preset']) . '">';
        }
        if (!empty($state['compare']) && count((array) $state['entity']) >= 2) {
            $html .= '<input type="hidden" name="compare" value="1">';
        }
        $html .= '<div class="lle-drawer-foot"><button type="button" class="lle-drawer-done" data-lle-drawer-close>Show results</button></div>';
        $html .= '<noscript><button class="lle-apply" type="submit">Apply</button></noscript>';
        $html .= '</form>';
        return $html;
    }

    private static function render_chips($state, $entities, $notices) {
        $state = array_merge(self::blank(), is_array($state) ? $state : array());
        $html = '';
        foreach ($notices as $notice) {
            $html .= '<p class="lle-notice">' . $notice . '</p>'; // Notices are built from escaped parts.
        }
        $chips = '';
        if ($state['preset'] !== '') {
            $presets = self::presets();
            if (isset($presets[$state['preset']])) {
                $label = $presets[$state['preset']]['label'];
                $chips .= '<span class="lle-chip lle-chip--preset"><span class="lle-chip__kind">Milestone</span> ' . esc_html($label)
                    . ' <a class="lle-chip__x" rel="nofollow" data-lle-nav href="' . esc_url(self::url($state, array('preset' => ''))) . '" aria-label="' . esc_attr('Remove ' . $label) . '">×</a></span>';
            }
        }
        foreach ($entities as $id => $entity) {
            $rest = array_values(array_diff((array) $state['entity'], array($id)));
            $chips .= '<span class="lle-chip"><span class="lle-chip__kind">' . esc_html(self::kind_label($entity['kind'] ?? '')) . '</span> ' . esc_html((string) ($entity['name'] ?? $id))
                . ' <a class="lle-chip__x" rel="nofollow" data-lle-nav href="' . esc_url(self::url($state, array('entity' => $rest))) . '" aria-label="' . esc_attr('Remove ' . ($entity['name'] ?? $id)) . '">×</a></span>';
        }
        if (self::has_state($state)) {
            $chips .= '<a class="lle-clear" rel="nofollow" data-lle-nav href="' . esc_url(self::base_url()) . '">Clear all</a>';
        }
        return $html . ($chips !== '' ? '<div class="lle-chips">' . $chips . '</div>' : '');
    }

    private static function render_debrief($entity, $state) {
        if (!empty($entity['missing'])) {
            return '';
        }
        $id = (string) $entity['id'];
        $span = '';
        if (!empty($entity['first_ceremony']) && !empty($entity['last_ceremony'])) {
            $first = $entity['first_ceremony'];
            $last = $entity['last_ceremony'];
            $span = $first['ceremony'] === $last['ceremony']
                ? sprintf('%s Academy Awards (%s)', $first['label'], $first['year_label'])
                : sprintf('%s (%s) to %s (%s)', $first['label'], $first['year_label'], $last['label'], $last['year_label']);
        }
        $html = '<aside class="lle-debrief" aria-label="' . esc_attr('About ' . $entity['name']) . '">';
        $html .= '<div class="lle-debrief__body">';
        $html .= '<h2 class="lle-debrief__name">' . esc_html($entity['name']) . '</h2>';
        $html .= '<p class="lle-debrief__stats"><strong>' . esc_html(number_format_i18n((int) $entity['nominations'])) . '</strong> ' . esc_html(_n('nomination', 'nominations', (int) $entity['nominations'])) . ' · <strong>'
            . esc_html(number_format_i18n((int) $entity['wins'])) . '</strong> ' . esc_html(_n('win', 'wins', (int) $entity['wins'])) . ' · <strong>'
            . esc_html(number_format_i18n((int) $entity['ceremonies'])) . '</strong> ' . esc_html(_n('ceremony', 'ceremonies', (int) $entity['ceremonies'])) . '</p>';
        if ($span !== '') {
            $html .= '<p class="lle-debrief__span">' . esc_html($span) . '</p>';
        }
        if (!empty($entity['categories'])) {
            $html .= '<ul class="lle-debrief__cats">';
            foreach (array_slice($entity['categories'], 0, 8) as $category) {
                $html .= '<li><a rel="nofollow" data-lle-nav href="' . esc_url(self::url($state, array('category' => $category['slug']))) . '">' . esc_html($category['name'])
                    . ' <span>' . esc_html((int) $category['wins'] ? $category['wins'] . ' of ' . $category['nominations'] . ' won' : $category['nominations'] . ' ' . _n('nomination', 'nominations', (int) $category['nominations'])) . '</span></a></li>';
            }
            $html .= '</ul>';
        }
        $html .= '<p class="lle-debrief__links"><a href="' . esc_url($entity['url']) . '">Full Oscar profile</a> <a href="' . esc_url($entity['imdb_url']) . '" rel="noopener">IMDb</a> <button type="button" class="lle-compare-trigger" data-lle-compare-add>+ Compare</button></p>';
        $html .= '</div></aside>';
        return $html;
    }

    /**
     * 2 to 4 films or people side by side. Each nomination is a small picture, the oldest first,
     * and a win stands taller, so the longer row is the longer record.
     */
    private static function render_comparison($entities, $state) {
        $state = array_merge(self::blank(), is_array($state) ? $state : array());
        if (count($entities) < 2) {
            return '';
        }
        $all = !empty($state['compare']);
        $shared = self::api('/nominations', array('per_page' => 1) + self::api_filters(array_merge($state, array('compare' => false))));
        $shared = is_array($shared) ? (int) $shared['total'] : 0;

        $html = '<aside class="lle-debrief lle-duel" aria-label="' . esc_attr(implode(' and ', array_column($entities, 'name'))) . '"><div class="lle-duel__head"><h2 class="lle-duel__title">Side by side</h2>';
        if ($shared || !$all) {
            $html .= '<p class="lle-duel__ways" role="group" aria-label="What the list below shows">';
            foreach (array('All nominations' => true, sprintf('Shared only (%s)', number_format_i18n($shared)) => false) as $label => $way) {
                $html .= '<a rel="nofollow" data-lle-nav' . ($way === $all ? ' aria-current="true"' : '') . ' href="' . esc_url(self::url($state, array('compare' => $way))) . '">' . esc_html($label) . '</a>';
            }
            $html .= '</p>';
        }
        if (count($entities) < self::max_entities()) {
            $html .= '<button type="button" class="lle-compare-trigger" data-lle-compare-add>Add one more</button>';
        }
        $html .= '<p class="lle-duel__line">Each small picture is a nomination. The tall ones won.</p></div><ul class="lle-duel__rows">';
        foreach ($entities as $entity) {
            $id = (string) $entity['id'];
            $years = array_unique(array_filter(array($entity['first_ceremony']['year_label'] ?? '', $entity['last_ceremony']['year_label'] ?? '')));
            $html .= '<li class="lle-duel__row">' . self::media_box(AAT_Ledger_Media::shown($id), 'small', $entity['url'], $id)
                . '<div class="lle-duel__words"><h3 class="lle-duel__name"><a href="' . esc_url($entity['url']) . '">' . esc_html($entity['name']) . '</a></h3>'
                . '<p>' . esc_html(AAT_Explorer_Wall::counts(array('last' => (int) ($entity['last_ceremony']['ceremony'] ?? 0)) + $entity) . ($years ? ', ' . implode(' to ', $years) : '')) . '</p></div>';
            $cards = self::strip($id);
            if ($cards) {
                $html .= '<ul class="lle-duel__strip" aria-label="' . esc_attr('Nominations of ' . $entity['name']) . '">';
                foreach ($cards as $card) {
                    $html .= '<li' . ($card['won'] ? ' class="is-won"' : '') . '><a href="' . esc_url($card['url']) . '" data-lle-look="' . esc_attr($card['id']) . '" tabindex="-1">'
                        . AAT_Explorer_Wall::picture($card['media'], '', $card['name'] . ', ' . $card['year'] . ($card['won'] ? ', won' : '')) . '</a></li>';
                }
                $html .= '</ul>';
            }
            $html .= '</li>';
        }
        return $html . '</ul></aside>';
    }

    /** @return array The nominations of $id that have a picture: the film of a person's nomination, the first nominee of a film's. */
    private static function strip($id) {
        $of = strpos($id, 'tt') === 0 ? 'nominees' : 'films';
        $cards = array();
        $page = 0;
        do {
            $list = self::api('/nominations', array('entity' => $id, 'sort' => 'oldest', 'page' => ++$page, 'per_page' => 50));
            foreach (is_array($list) ? $list['items'] : array() as $record) {
                foreach ($record['official'] ? array_merge(array(), ...array_column($record[$of], 'links')) : array() as $link) {
                    if ($link['id'] !== $id && ($media = AAT_Ledger_Media::for_id($link['id']))) {
                        $cards[] = $link + array('media' => $media, 'year' => $record['year_label'], 'won' => $record['winner']);
                        break;
                    }
                }
            }
        } while (is_array($list) && $page < $list['pages'] && $page < 3);
        return $cards;
    }

    /**
     * The counts line, led by one heading naming the active filter set when
     * there is one and no Debrief already names it. The heading is the same
     * phrase the document title carries, so the page says what the list is.
     */
    private static function render_status($state, $list, $heading = '', $has_debrief = false) {
        $total = (int) ($list['total'] ?? 0);
        $page = (int) ($list['page'] ?? 1);
        $first = $total ? ($page - 1) * self::PER_PAGE + 1 : 0;
        $last = min($total, $page * self::PER_PAGE);
        if ($state['by'] !== '') {
            $noun = array('film' => array('film', 'films'), 'person' => array('person', 'people'), 'company' => array('company', 'companies'), 'category' => array('category', 'categories'), 'ceremony' => array('ceremony', 'ceremonies'));
            $text = $total ? sprintf('%s–%s of %s %s', number_format_i18n($first), number_format_i18n($last), number_format_i18n($total), $total === 1 ? $noun[$state['by']][0] : $noun[$state['by']][1]) : 'Nothing matches these filters.';
        } else {
            $wins = (int) ($list['wins'] ?? 0);
            $nominations = (int) ($list['nominations'] ?? $total);
            $counted = number_format_i18n($nominations) . ' ' . _n('nomination', 'nominations', $nominations);
            if ($nominations !== $total) { // The list also holds names that were never official nominees.
                $counted = number_format_i18n($total) . ' ' . _n('entry', 'entries', $total) . ' · ' . $counted;
            }
            $text = $total
                ? sprintf('%s–%s of %s · %s %s', number_format_i18n($first), number_format_i18n($last), $counted, number_format_i18n($wins), _n('win', 'wins', $wins))
                : 'No nominations match these filters.';
        }
        $context = '';
        if (!$has_debrief) {
            $label = (string) $heading !== '' ? (string) $heading : ($state['by'] === '' ? 'All nominations' : (string) (self::VIEWS[$state['by']] ?? ''));
            if ($label !== '') {
                $context = '<h2 class="lle-context">' . esc_html($label) . '</h2>';
            }
        }
        // The words about one film or person already say it when the list has no other filter.
        $said = $has_debrief && $total <= self::PER_PAGE && count((array) $state['entity']) === 1
            && !array_filter(array_intersect_key($state, array_flip(array('ceremony', 'decade', 'class', 'category', 'winner', 'preset', 'by'))));
        return $context . '<p id="lle-status" class="lle-status' . ($said ? ' lle-sr' : '') . '" role="status" aria-live="polite">' . esc_html($text) . '</p>';
    }

    /**
     * The nominations as pictures with their words. One race is a shelf: the winner stands first and
     * is the largest. Where a race has only one card (the list of a film, of a person, of winners),
     * the cards stand together, and each one names its race.
     */
    private static function render_nominations($state, $list) {
        $items = (array) ($list['items'] ?? array());
        if (empty($items)) {
            return '<div class="lle-empty"><p><a rel="nofollow" data-lle-nav href="' . esc_url(self::base_url()) . '">Start over</a> or change a filter above.</p></div>';
        }
        // An honorary award names no film. One question brings the films of all the people who need one.
        $people = array();
        $nights = array();
        foreach ($items as $record) {
            $alone = !array_filter(array_merge(array(), ...array_column((array) $record['films'], 'ids')));
            $people = $alone ? array_merge($people, ...array_column((array) $record['nominees'], 'ids')) : $people;
            $nights[$record['ceremony']][$record['category']['slug']][] = $record;
        }
        AAT_Ledger_Media::stand_ins(array_filter($people, function ($id) { return !AAT_Ledger_Media::for_id($id); }));

        $focus = array_values((array) $state['entity']);
        $single = count($items) < 1.5 * array_sum(array_map('count', $nights));
        if ($single && count($items) < 4 * count($nights)) {
            $alone = count($focus) === 1 && strpos((string) $focus[0], 'tt') !== 0;
            return $alone ? self::render_films($items, $focus) : self::render_cards($items, $focus, 'year');
        }
        $html = '';
        foreach ($nights as $races) {
            $first = reset($races)[0];
            $alone = !$single && $state['category'] !== '' && count($races) === 1; // One race through the years: the year names the shelf.
            $html .= '<section class="lle-ceremony' . ($alone ? ' lle-shelf' : '') . '"><h2 class="lle-ceremony__title"><a href="' . esc_url($first['ceremony_url']) . '">' . esc_html($first['ceremony_label'] . ' Academy Awards') . '</a> <span>' . esc_html(self::year_phrase($first['year_label'])) . '</span></h2>';
            if ($single || $alone) {
                $html .= self::render_cards(array_merge(...array_values($races)), $focus, $alone ? '' : 'race');
            } else {
                foreach ($races as $race) {
                    $html .= '<div class="lle-shelf"><h3 class="lle-category"><a href="' . esc_url($race[0]['category']['url']) . '">' . esc_html($race[0]['category']['name']) . '</a> <span>' . esc_html($race[0]['category']['class_label']) . '</span></h3>'
                        . self::render_cards($race, $focus) . '</div>';
                }
            }
            $html .= '</section>';
        }
        return $html;
    }

    /**
     * @param string $says What each card says before its names: '' in a race, 'race', or 'year' for both.
     */
    private static function render_cards($records, $focus, $says = '') {
        $cards = array();
        $places = array(array(), array(), array()); // The winners, the other cards with a picture, and those without one.
        $shown = $focus;
        $winners = count(array_filter(array_column($records, 'winner')));
        foreach (array_values($records) as $index => $record) {
            list($media, $id) = self::record_media($record, self::film_led($record), $shown);
            if ($says !== '') {
                $shown[] = $id; // A joint award shows someone who does not stand on a card before it.
            }
            if ($id !== '' && count($focus) === 1 && $id === $focus[0]) {
                $media = array(); // The wall shows the poster of this film. It does not hang on every card, too.
            }
            $places[$says === '' && $record['winner'] && ($media || $winners === 1) ? 0 : ($media ? 1 : 2)][] = $index;
            $cards[$index] = self::render_record($record, $focus, $says, $media, $id);
        }
        $class = 'lle-cards';
        if ($says !== '') {
            $class .= ' lle-cards--wall';
        } elseif ($winners === 1 && $places[1] && count($records) > 2) {
            $class .= ' has-winner' . (count($records) > 6 ? ' is-long' : '');
        }
        $order = array_merge(...$places);
        $html = '<ul class="' . $class . '" style="--others:' . ($says === '' ? max(4, (int) ceil((count($records) - 1) / (count($records) > 6 ? 2 : 1))) : 0) . '">';
        foreach ($order as $index) {
            $html .= $cards[$index];
        }
        return $html . '</ul>';
    }

    /** The list of one person or studio: a card for each film, with all its races of that year. */
    private static function render_films($records, $focus) {
        $films = array();
        foreach ($records as $record) {
            $film = implode(',', array_merge(array(), ...array_column((array) $record['films'], 'ids')));
            $films[$record['ceremony'] . ' ' . ($film !== '' ? $film : 'record ' . $record['id'])][] = $record;
        }
        $html = '<ul class="lle-cards lle-cards--wall">';
        foreach ($films as $film) {
            list($media, $id) = self::record_media($film[0], true, $focus);
            $races = $facts = '';
            foreach ($film as $record) {
                $races .= '<li>' . self::result($record) . '<a href="' . esc_url($record['category']['url']) . '">' . esc_html($record['category']['name']) . '</a></li>';
                $facts .= self::render_facts($record, count($film) > 1 ? $record['category']['name'] : '');
            }
            $lead = self::render_slots($film[0]['films'], true);
            $won = (bool) array_filter(array_column($film, 'winner'));
            $html .= '<li class="lle-row' . ($won ? ' is-won' : '') . ($media ? '' : ' is-bare') . '">' . self::card_picture($media, $id, false)
                . '<div class="lle-row__main"><p class="lle-row__result"><a href="' . esc_url($film[0]['ceremony_url']) . '">' . esc_html($film[0]['year_label']) . '</a></p>'
                . ($lead !== '' ? '<p class="lle-row__lead">' . $lead . '</p>' : '') . '<ul class="lle-row__races">' . $races . '</ul>' . self::record_details($facts) . '</div></li>';
        }
        return $html . '</ul>';
    }

    /** A film leads the words of its own award, and of an award that names nobody. */
    private static function film_led($record) {
        return $record['category']['class'] === 'Title' || empty($record['nominees']);
    }

    /** "Won" is there to see. That a nominee did not win shows in the picture, and a screen reader says it. */
    private static function result($record) {
        return $record['winner'] ? '<strong>Won</strong> ' : (($record['official'] ?? true) ? '<span class="lle-sr">Nominated</span> ' : 'Not an official nominee ');
    }

    private static function render_record($record, $focus, $says, $media, $media_id) {
        $films = self::render_slots($record['films'], true);
        $people = self::render_slots($record['nominees'], false);
        $roles = array_values(array_filter((array) $record['detail'], 'strlen'));
        $film_led = self::film_led($record);
        // The list of one film does not repeat its name on each card.
        if (count($focus) === 1 && strpos((string) $focus[0], 'tt') === 0 && $people !== '' && count((array) $record['films']) === 1) {
            $films = '';
            $film_led = false;
        }

        $lead = $film_led ? $films : $people;
        $sub = array_filter(array($film_led ? $people : $films), 'strlen');
        if ($record['category']['class'] === 'Acting' && !empty($roles)) {
            $sub[] = '<span class="lle-role">as ' . self::join_names($roles) . '</span>';
        }
        if ($lead === '') {
            $lead = esc_html($record['citation'] !== '' ? $record['citation'] : $record['credit']);
        }

        $html = '<li class="lle-row' . ($record['winner'] ? ' is-won' : '') . ($media ? '' : ' is-bare') . '">' . self::card_picture($media, $media_id, (bool) $record['winner'])
            . '<div class="lle-row__main"><p class="lle-row__result">' . ($says === 'year' ? '<a href="' . esc_url($record['ceremony_url']) . '">' . esc_html($record['year_label']) . '</a> ' : '') . self::result($record) . '</p>';
        if ($says !== '') {
            $html .= '<p class="lle-row__race"><a href="' . esc_url($record['category']['url']) . '">' . esc_html($record['category']['name']) . '</a></p>';
        }
        $html .= '<p class="lle-row__lead">' . $lead . '</p>';
        if ($sub) {
            $html .= '<p class="lle-row__sub">' . implode(' ', $sub) . '</p>';
        }
        return $html . self::record_details(self::render_facts($record, '', $lead)) . '</div></li>';
    }

    private static function record_details($facts) {
        return '<details class="lle-record"><summary>Full record</summary><dl>' . $facts . '</dl></details>';
    }

    /** What the ledger holds about one nomination and the card does not say. */
    private static function render_facts($record, $race = '', $lead = '') {
        $roles = array_values(array_filter((array) $record['detail'], 'strlen'));
        $facts = array();
        if ($race !== '') {
            $facts['Category'] = esc_html($race);
        }
        if ($record['category']['as_given'] !== '' && strcasecmp($record['category']['as_given'], $record['category']['name']) !== 0) {
            $facts['Category as given'] = esc_html(AAT_Read_API::category_name($record['category']['as_given']));
        }
        if ($record['credit'] !== '') {
            $facts['Credited'] = esc_html($record['credit']);
        }
        if (!empty($roles)) {
            $facts[$record['category']['class'] === 'Acting' ? 'Role' : 'Detail'] = self::join_names($roles);
        }
        if ($record['note'] !== '') {
            $facts['Note'] = esc_html($record['note']);
        }
        if ($record['citation'] !== '' && $lead !== esc_html($record['citation'])) {
            $facts['Citation'] = esc_html($record['citation']);
        }
        $facts['Record'] = esc_html('#' . $record['id'] . ' · ' . $record['ceremony_label'] . ' ceremony · films of ' . $record['year_label']);
        $html = '';
        foreach ($facts as $term => $value) {
            $html .= '<dt>' . esc_html($term) . '</dt><dd>' . $value . '</dd>';
        }
        return $html;
    }

    /** The scientific awards print people in capitals. Here they read like everyone else. */
    private static function credit($name) {
        return strpos($name, ' ') === false || !class_exists('AAT_Atlas', false) ? $name : AAT_Atlas::person($name);
    }

    /**
     * Linked names for one field. One ID: the canonical name, with "credited
     * as" when the credit differs. Several IDs (a joint credit): the credit,
     * then everyone it names. No ID: the credit as plain text.
     */
    private static function render_slots($slots, $is_film) {
        $out = array();
        foreach ((array) $slots as $slot) {
            $name = $is_film ? (string) $slot['name'] : self::credit((string) $slot['name']);
            $links = (array) ($slot['links'] ?? array());
            if (count($links) === 1) {
                $link = $links[0];
                $text = '<a href="' . esc_url($link['url']) . '">' . esc_html($link['name']) . '</a>';
                if (self::fold($link['name']) !== self::fold($name)) {
                    $text .= ' <span class="lle-alias">credited as ' . esc_html($name) . '</span>';
                }
            } elseif (count($links) > 1) {
                $names = array();
                foreach ($links as $link) {
                    $names[] = '<a href="' . esc_url($link['url']) . '">' . esc_html($link['name']) . '</a>';
                }
                $text = esc_html($name) . ' <span class="lle-alias">(' . self::join_names($names, false) . ')</span>';
            } else {
                $text = esc_html($name);
            }
            $out[] = $is_film ? '<cite class="lle-film">' . $text . '</cite>' : '<span class="lle-name">' . $text . '</span>';
        }
        return self::join_names($out, false);
    }

    private static function render_groups($state, $list) {
        $state = array_merge(self::blank(), is_array($state) ? $state : array());
        $items = (array) ($list['items'] ?? array());
        if (empty($items)) {
            return '<div class="lle-empty"><p><a rel="nofollow" data-lle-nav href="' . esc_url(self::base_url()) . '">Start over</a> or change a filter above.</p></div>';
        }
        $rank = ((int) ($list['page'] ?? 1) - 1) * self::PER_PAGE;
        $is_entity_view = in_array($state['by'], array('film', 'person', 'company'), true);
        $by_nominations = ($state['sort'] ?? '') === 'nominations' || !$is_entity_view;
        $selected_entities = array_values((array) ($state['entity'] ?? array()));
        $html = '<ol class="lle-groups lle-groups--' . esc_attr($state['by']) . '" start="' . ($rank + 1) . '">';
        foreach ($items as $item) {
            if ($is_entity_view) {
                $explore = self::url($state, array('entity' => array($item['value']), 'by' => '', 'preset' => '', 'compare' => false));
            } elseif ($state['by'] === 'category') {
                $explore = self::url($state, array('category' => $item['value'], 'by' => ''));
            } else {
                $explore = self::url($state, array('ceremony' => $item['value'], 'by' => ''));
            }
            $lead_film = (string) ($item['lead_film'] ?? '');
            if ($state['by'] === 'film') {
                $media_ids = array((string) $item['value']);
            } elseif ($state['by'] === 'person') {
                $media_ids = array((string) $item['value'], $lead_film);
            } else {
                $media_ids = array($lead_film);
            }
            $label = $item['label'] !== '' ? $item['label'] : strtoupper($item['value']);
            $media = self::media_box(AAT_Ledger_Media::first(array_filter($media_ids)), 'group', (string) $item['url'], $is_entity_view ? strtolower((string) $item['value']) : '');
            if (!empty($item['year_label'])) {
                $label .= ' · ' . $item['year_label'];
            }
            $rank++;
            $actions = '<a class="lle-group__explore" rel="nofollow" data-lle-nav href="' . esc_url($explore) . '" aria-label="' . esc_attr('Explore ' . $label) . '">Explore</a>';
            if ($is_entity_view) {
                $item_id = strtolower((string) $item['value']);
                $actions = '<button type="button" class="lle-group__peek" data-lle-quick-peek="' . esc_attr($item_id) . '" aria-label="' . esc_attr('Quick peek ' . $label) . '">Quick peek</button>' . $actions;
                if (!in_array($item_id, $selected_entities, true) && count($selected_entities) < self::max_entities()) {
                    $next_entities = array_merge($selected_entities, array($item_id));
                    $compare_url = self::url($state, array(
                        'entity' => $next_entities,
                        'by' => '',
                        'preset' => '',
                        'compare' => count($next_entities) >= 2,
                    ));
                    $actions .= '<a class="lle-group__compare" rel="nofollow" data-lle-nav'
                        . (empty($selected_entities) ? ' data-lle-compare-start' : '')
                        . ' href="' . esc_url($compare_url) . '" aria-label="' . esc_attr('Compare ' . $label) . '">+ Compare</a>';
                }
            }
            $wins = (int) $item['wins'];
            $nominations = (int) $item['nominations'];
            $counts = array(number_format_i18n($wins) . ' ' . _n('Oscar', 'Oscars', $wins), number_format_i18n($nominations) . ' ' . _n('nomination', 'nominations', $nominations));
            $html .= '<li class="lle-group' . ($media === '' ? ' is-bare' : '') . '"><div class="lle-group__art">' . $media . '<div class="lle-group__actions">' . $actions . '</div></div>'
                . '<div class="lle-group__body"><span class="lle-group__rank">' . esc_html((string) $rank) . '</span><a class="lle-group__name" href="' . esc_url($item['url']) . '">' . esc_html($label) . '</a>'
                . '<span class="lle-group__counts"><strong>' . esc_html($counts[$by_nominations ? 1 : 0]) . '</strong> <span>' . esc_html($counts[$by_nominations ? 0 : 1]) . '</span></span></div></li>';
        }
        return $html . '</ol>';
    }

    /**
     * The artwork for one nomination, with the ID it shows. A person award with
     * one person shows their portrait, anything else the film's poster, each
     * falling back to the other. IDs the page is already filtered to come last,
     * so a person's own list shows their films.
     *
     * @return array array($media, $media_id)
     */
    private static function record_media($record, $film_led, $focus) {
        $film_ids = array();
        $person_ids = array();
        foreach ((array) $record['films'] as $slot) {
            foreach ((array) $slot['ids'] as $id) {
                if (strpos($id, 'tt') === 0) {
                    $film_ids[] = $id;
                }
            }
        }
        foreach ((array) $record['nominees'] as $slot) {
            foreach ((array) $slot['ids'] as $id) {
                if (strpos($id, 'nm') === 0) {
                    $person_ids[] = $id;
                }
            }
        }
        $person_ids = array_values(array_unique($person_ids));
        $order = (!$film_led && count($person_ids) === 1) ? array_merge($person_ids, $film_ids) : array_merge($film_ids, $person_ids);
        $focus = array_map('strval', (array) $focus);
        $order = array_merge(array_values(array_diff($order, $focus)), array_values(array_intersect($order, $focus)));
        foreach (array_unique($order) as $id) {
            $media = AAT_Ledger_Media::for_id($id);
            if (!empty($media)) {
                return array($media, $id);
            }
        }
        // An award that names no film has the poster of a film of that person. Beside the name of a film, another poster would be wrong.
        $media = $film_ids ? array() : AAT_Ledger_Media::stand_ins($person_ids);
        return $media ? array(reset($media), key($media)) : array(array(), '');
    }

    /**
     * The picture of a card. Without a picture there is no box, and the words stand
     * alone: no initials stand in for one. It is decorative and out of the tab order; the name
     * below it is the link. With `$id` a touch opens the quick look at that film or person.
     */
    private static function media_box($media, $variant, $href = '', $id = '', $large = false) {
        // Measured. Below 1000px 2 thirds of the painted width: a phone has 3 pixels for each point, and 2 of them are enough for an eye.
        $sizes = $large ? '(min-width: 1800px) 420px, (min-width: 1000px) 217px, (min-width: 541px) 180px, 34vw' : '(min-width: 1000px) 220px, (min-width: 541px) 120px, 22vw';
        $inner = AAT_Explorer_Wall::picture($media, in_array($variant, array('row', 'group'), true) ? $sizes : '');
        if ($inner === '') {
            return '';
        }
        $class = 'lle-media lle-media--' . $variant . (($media['kind'] ?? '') === 'portrait' ? ' is-portrait' : ' is-poster');
        if ($href !== '') {
            return '<a class="' . esc_attr($class) . '" href="' . esc_url($href) . '"' . ($id !== '' ? ' data-lle-look="' . esc_attr($id) . '"' : '') . ' tabindex="-1" aria-hidden="true">' . $inner . '</a>';
        }
        return '<span class="' . esc_attr($class) . '" aria-hidden="true">' . $inner . '</span>';
    }

    private static function card_picture($media, $id, $won) {
        return self::media_box($media, 'row', $id !== '' ? (string) self::plugin()->build_entity_url_from_id($id) : '', $id, $won);
    }

    private static function render_pager($state, $list) {
        $page = (int) ($list['page'] ?? 1);
        $pages = (int) ($list['pages'] ?? 1);
        if ($pages <= 1) {
            return '';
        }
        // First and Last join Previous and Next so a long list (hundreds of
        // pages) can be entered from either end; every link keeps the pg param.
        $start = '';
        if ($page > 2) {
            $start .= '<a rel="nofollow" data-lle-nav href="' . esc_url(self::url($state, array('pg' => 1))) . '">First</a>';
        }
        if ($page > 1) {
            $start .= '<a rel="nofollow prev" data-lle-nav href="' . esc_url(self::url($state, array('pg' => $page - 1))) . '">← Previous</a>';
        }
        $end = '';
        if ($page < $pages) {
            $end .= '<a rel="nofollow next" data-lle-nav href="' . esc_url(self::url($state, array('pg' => $page + 1))) . '">Next →</a>';
        }
        if ($page < $pages - 1) {
            $end .= '<a rel="nofollow" data-lle-nav href="' . esc_url(self::url($state, array('pg' => $pages))) . '">Last</a>';
        }
        $html = '<nav class="lle-pager" aria-label="Pages">';
        $html .= '<span class="lle-pager__side">' . $start . '</span>';
        $html .= '<span class="lle-pager__at">Page ' . esc_html(number_format_i18n($page)) . ' of ' . esc_html(number_format_i18n($pages)) . '</span>';
        $html .= '<span class="lle-pager__side">' . $end . '</span>';
        return $html . '</nav>';
    }

    /* ------------------------------------------------------------------
     * Helpers
     * ------------------------------------------------------------------ */

    public static function api($route, $params = array()) {
        $request = new WP_REST_Request('GET', '/' . AAT_Read_API::NS . $route);
        foreach ($params as $key => $value) {
            if ($value !== '' && $value !== null && $value !== false && $value !== 0) {
                $request->set_param($key, $value);
            }
        }
        $response = rest_do_request($request);
        if ($response->is_error()) {
            return $response->as_error();
        }
        return $response->get_data();
    }

    public static function api_filters($state) {
        $state = array_merge(self::blank(), is_array($state) ? $state : array());
        $entities = array_values((array) $state['entity']);
        return array(
            'ceremony' => $state['ceremony'] ?: '',
            'decade' => $state['decade'] ?: '',
            'class' => $state['category'] === '' ? $state['class'] : '',
            'category' => $state['category'],
            'winner' => $state['winner'] ? '1' : '',
            'entity' => implode(',', $entities),
            'preset' => (string) $state['preset'],
            'compare' => (!empty($state['compare']) && count($entities) >= 2) ? '1' : '',
        );
    }

    private static function explore_to_state($explore) {
        $out = array();
        if (!empty($explore['entity'])) {
            $out['entity'] = array(strtolower((string) $explore['entity']));
        }
        if (!empty($explore['category'])) {
            $out['category'] = sanitize_title((string) $explore['category']);
            $categories = self::categories();
            $out['class'] = $categories[$out['category']]['class'] ?? '';
        }
        if (!empty($explore['ceremony'])) {
            $out['ceremony'] = (int) $explore['ceremony'];
        }
        return $out;
    }

    public static function blank() {
        return array(
            'q' => '',
            'ceremony' => 0,
            'decade' => 0,
            'class' => '',
            'category' => '',
            'winner' => false,
            'entity' => array(),
            'preset' => '',
            'compare' => false,
            'by' => '',
            'sort' => 'newest',
            'pg' => 1,
        );
    }

    /** slug => class, from the API's category list. */
    public static function categories() {
        static $map = null;
        if ($map === null) {
            $map = array();
            $data = self::api('/categories');
            foreach ((array) (is_array($data) ? ($data['items'] ?? array()) : array()) as $item) {
                $map[$item['slug']] = array('class' => $item['class'], 'name' => $item['name']);
            }
        }
        return $map;
    }

    public static function heading($state, $entities) {
        $state = array_merge(self::blank(), is_array($state) ? $state : array());
        $parts = array();
        if ($state['preset'] !== '') {
            $presets = self::presets();
            if (isset($presets[$state['preset']])) {
                $parts[] = $presets[$state['preset']]['label'];
            }
        }
        $entity_names = array();
        foreach ($entities as $entity) {
            $name = (string) ($entity['name'] ?? '');
            if ($name !== '') {
                $entity_names[] = $name;
            }
        }
        if (count($entity_names) >= 2) {
            $parts[] = implode(' vs. ', $entity_names);
        } elseif (count($entity_names) === 1) {
            $parts[] = $entity_names[0];
        }
        if ($state['category'] !== '') {
            $categories = self::categories();
            $parts[] = $categories[$state['category']]['name'] ?? '';
        } elseif ($state['class'] !== '') {
            $parts[] = defined('AAT_Read_API::CLASS_LABELS') ? (AAT_Read_API::CLASS_LABELS[$state['class']] ?? $state['class']) : $state['class'];
        }
        if ($state['ceremony']) {
            $parts[] = self::plugin()->ordinal($state['ceremony']) . ' Academy Awards';
        } elseif ($state['decade']) {
            $parts[] = $state['decade'] . 's';
        }
        if ($state['winner']) {
            $parts[] = 'Winners';
        }
        return implode(' · ', array_filter($parts));
    }

    private static function year_phrase($year_label) {
        return 'Films of ' . $year_label;
    }

    private static function kind_label($kind) {
        $labels = array('film' => 'Film', 'person' => 'Person', 'company' => 'Company');
        return $labels[$kind] ?? '';
    }

    /** "A", "A and B", "A, B and C". Escapes plain text unless told the parts are HTML. */
    private static function join_names($names, $escape = true) {
        $names = array_values(array_filter(array_map('strval', (array) $names), 'strlen'));
        if ($escape) {
            $names = array_map('esc_html', $names);
        }
        if (count($names) <= 1) {
            return implode('', $names);
        }
        $last = array_pop($names);
        return implode(', ', $names) . ' and ' . $last;
    }

    private static function fold($value) {
        $value = function_exists('remove_accents') ? remove_accents((string) $value) : (string) $value;
        return preg_replace('/[^a-z0-9]/', '', strtolower($value));
    }

    private static function plugin() {
        return Academy_Awards_Table::get_instance();
    }
}
