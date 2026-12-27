<?php
/**
 * The store of finished pages (2.8.14; the whole site since 2.17.0).
 *
 * WordPress, its plugins and the theme need 0.7 to 1.3 seconds before they draw a page. The caches in front of
 * the site keep a page for 5 minutes, and most pages are not opened that often, so nearly every visitor waited
 * for all of it. The store keeps each page that the site draws, and gives it to the next visitor from here:
 * before the other plugins, the theme and the query run.
 *
 * - Serve: when this plugin loads, a request without a login is answered from its row, in about 0.1 seconds.
 * - Renew: an old page still goes out at once. Then, behind the visitor, the site draws it again for the next one.
 * - Capture: a page that WordPress draws for a visitor without a login is kept, if it is complete, has the status
 *   200, sets no cookie, forbids no cache and has no key that runs out (a nonce). The copy is the page as the
 *   browser gets it, so the changes of Jetpack Boost are in it.
 * - Retire: a change of the look or of the ledger (a release, the Customizer, a menu, an import) starts a new
 *   generation, and no page of the old one goes out. A change of content (a review, a film, a portrait) takes out
 *   the page of that post and makes all others old.
 * - Run: a WP-Cron job draws the pages before a visitor asks: what changed, Home and the hubs, then every review,
 *   article, prediction, ceremony and category. Each run looks in the store for what is missing, so a run that the
 *   server stops loses nothing.
 *
 * Switches: the option aat_page_store_mode = off (or the constant AAT_PAGE_STORE_OFF) stops the store. The option
 * aat_page_store_scope = oscars keeps it to the pages of the ledger. A request with any query string that is not
 * named below draws the page new, which is also how to compare a page with its copy.
 */

if (!defined('ABSPATH')) {
    exit;
}

class AAT_Page_Store {
    const TABLE = 'aat_page_store';
    const WARM_COOKIE = 'wp_aat_store_warm'; // Its prefix also takes a request past Batcache and the edge cache.
    const MIN_BYTES = 10000;

    const FRONT_FRESH = 1800;     // Home, the lists and the hubs show the newest work and the day.
    const PAGE_FRESH = 86400;     // Any other page changes when somebody changes it.
    const MAX_AGE = 259200;       // 3 days: no older copy goes out.
    const MAX_ROWS = 6000;        // About 150 MB.
    const HTTP_MAX_AGE = 300;     // How long Batcache and the edge keep a page. The theme says the same.
    const HTTP_OLD_AGE = 30;      // An old page is new again in a moment.

    const RELEASE_TIME = 60;      // A release copies its files one by one. No page of its first minute is kept.
    const RENEW_LOCK = 60;        // One visitor in this many seconds starts the drawing of a page.
    const RENEW_PER_MINUTE = 30;  // More than this would be a crawler, and it can have the old pages.

    const RUN_HOOK = 'aat_page_store_warm';
    const RUN_SECONDS = 30;       // Of drawing in one run. With the last page it stays under the minute of WP-Cron.
    const RUN_EVERY = 60;         // Seconds from run to run while pages are missing.
    const RUN_IDLE = 300;         // And when none is.
    const RETRY = 21600;          // A page that cannot be kept, or that ends a run, waits this long.
    const FIRST_MAX = 100;

    const GEN_OPTION = 'aat_page_store_generation';
    const NOTED_OPTION = 'aat_page_store_warmed_generation';
    const CHANGED_OPTION = 'aat_page_store_changed';
    const SCOPE_OPTION = 'aat_page_store_scope';
    const FIRST_OPTION = 'aat_page_store_first';
    const RUN_OPTION = 'aat_page_store_run';

    /** The pages of the ledger: the only ones in the scope 'oscars'. An index can have the address of its WordPress page. */
    const LEDGER_PATTERN = '#^/oscars/(?:title/tt\d{5,10}|name/(?:nm\d{5,10}|lnm-[a-z0-9-]{1,80})|company/co\d{5,10}|ceremony/\d{1,3}|category/[a-z0-9-]{1,80}|[a-z0-9-]*(?:ceremon|categor|about)[a-z0-9-]*)/$#';

    /** Any address of a page. What may be kept is decided when WordPress has read the address (page_may_be_kept()). */
    const SITE_PATTERN = '#^/(?!wp-|feed/|comments/|embed/|trackback/)(?:[A-Za-z0-9%._~-]{1,200}/){0,4}$#';

    /** Home, the lists and the hubs. */
    const FRONT_PATTERN = '#^/(?:[^/]+/)?$|^/oscars/(?:explore|wall|connect|race|play)/$#';

    /** Query strings that name a page of their own. */
    const VARIANTS = array('ledger=full', 'history=full', 'filmography=full');

    /** What social networks and newsletters add to a link. The page is the same with and without it. */
    const TRACKING = '/^(?:utm_[a-z_]+|fbclid|gclid|gbraid|wbraid|dclid|msclkid|ttclid|twclid|igshid|igsh|mc_cid|mc_eid|_gl)$/';

    /** The public types of posts, in the order of the run. */
    const TYPES = array('review', 'journal', 'lunara_oscar_pick', 'post', 'movie', 'person');

    /** While an import brings many pictures, it retires the pages itself, once for all of them. */
    public static $hold = false;

    private static $generation = null;
    private static $keep = null;
    private static $page = '';
    private static $marks = array();
    private static $waiting = null;

    /* ------------------------------------------------------------------
     * Serve (when the plugin loads)
     * ------------------------------------------------------------------ */

    public static function maybe_serve() {
        $start = microtime(true);
        $request = self::eligible_request();
        if (!$request) {
            return;
        }
        if (isset($_COOKIE[self::WARM_COOKIE])) {
            ignore_user_abort(true); // Whoever asked for this page does not always wait for it.
            self::start_clock();
            return;
        }
        $row = self::fetch($request);
        $html = $row ? @gzuncompress($row['html']) : '';
        if (!is_string($html) || $html === '') {
            header('X-AAT-Store: MISS');
            self::start_clock();
            return;
        }
        $old = self::is_old($request['path'], (int) $row['stored_at']);
        $state = $old ? 'STALE' : 'HIT';
        status_header(200);
        header('Content-Type: text/html; charset=UTF-8');
        header('Cache-Control: public, max-age=' . ($old ? self::HTTP_OLD_AGE : self::HTTP_MAX_AGE));
        header('X-AAT-Store: ' . $state);
        header('Server-Timing: aat-store;desc=' . $state . ';dur=' . round((microtime(true) - $start) * 1000, 1) . ', aat-boot;dur=' . (defined('AAT_BOOT_MS') ? AAT_BOOT_MS : -1), false);
        if (strtoupper((string) ($_SERVER['REQUEST_METHOD'] ?? 'GET')) !== 'HEAD') {
            echo $html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- a page this site rendered itself.
        }
        if ($old) {
            self::renew($request);
        }
        exit;
    }

    /**
     * The page that this request asks for, or null when the store must not answer. Checked on the raw request,
     * because WordPress has not read it yet.
     *
     * @return array{key:string,path:string,variant:string,tracked:bool}|null
     */
    public static function eligible_request() {
        if (self::mode() !== 'on') {
            return null;
        }
        if ((defined('WP_CLI') && WP_CLI) || (defined('DOING_CRON') && DOING_CRON) || (defined('DOING_AJAX') && DOING_AJAX) || (defined('REST_REQUEST') && REST_REQUEST)) {
            return null;
        }
        if (function_exists('is_admin') && is_admin()) {
            return null;
        }
        $method = strtoupper((string) ($_SERVER['REQUEST_METHOD'] ?? ''));
        if ($method !== 'GET' && $method !== 'HEAD') {
            return null;
        }
        if (!empty($_SERVER['HTTP_X_WP_NONCE'])) {
            return null;
        }
        // A program can ask for the same address in another form, such as Markdown or JSON.
        $accept = strtolower((string) ($_SERVER['HTTP_ACCEPT'] ?? ''));
        if ($accept !== '' && ((strpos($accept, 'text/html') === false && strpos($accept, '*/*') === false) || preg_match('#markdown|activity\+json|application/(?:ld\+)?json#', $accept))) {
            return null;
        }
        foreach (array_keys((array) $_COOKIE) as $name) {
            $name = (string) $name;
            if ($name === self::WARM_COOKIE || $name === 'wordpress_test_cookie') {
                continue;
            }
            if (preg_match('/^(wordpress_|wp-postpass_|wp-settings|comment_author_|woocommerce_)/', $name)) {
                return null;
            }
        }
        $parts = explode('?', (string) ($_SERVER['REQUEST_URI'] ?? ''), 2);
        $path = $parts[0];
        $asked = isset($parts[1]) ? $parts[1] : '';
        $query = self::without_tracking($asked);
        if (!self::has_place_for($path, $query) || (string) get_option('blog_public', '1') !== '1') {
            return null;
        }
        return array(
            'key' => self::key((string) ($_SERVER['HTTP_HOST'] ?? ''), $path, $query),
            'path' => $path,
            'variant' => $query,
            'tracked' => $query !== $asked,
        );
    }

    private static function has_place_for($path, $query) {
        if (preg_match(self::LEDGER_PATTERN, $path)) {
            return $query === '' || in_array($query, self::VARIANTS, true);
        }
        return $query === '' && self::scope() === 'site' && (bool) preg_match(self::SITE_PATTERN, $path);
    }

    /** The same page can be asked for with %C3%A9 and with %c3%a9. */
    private static function key($host, $path, $query) {
        $path = preg_replace_callback('/%[0-9A-F]{2}/i', static function ($hex) { return strtolower($hex[0]); }, $path);
        return sha1(strtolower($host) . $path . '?' . $query);
    }

    private static function without_tracking($query) {
        if ($query === '') {
            return '';
        }
        return implode('&', array_filter(explode('&', $query), static function ($part) {
            return $part !== '' && !preg_match(self::TRACKING, strtolower((string) strtok($part, '=')));
        }));
    }

    public static function mode() {
        if ((defined('AAT_PAGE_STORE_OFF') && AAT_PAGE_STORE_OFF) || !function_exists('get_option')) {
            return 'off';
        }
        return get_option('aat_page_store_mode', 'on') === 'off' ? 'off' : 'on';
    }

    /** 'site', or 'oscars' when an owner limits the store to the pages of the ledger. */
    public static function scope() {
        return function_exists('get_option') && get_option(self::SCOPE_OPTION, 'site') === 'oscars' ? 'oscars' : 'site';
    }

    /** Whether a copy still goes out but should be drawn again. */
    private static function is_old($path, $stored_at) {
        return $stored_at <= (int) get_option(self::CHANGED_OPTION, 0) || $stored_at < time() - (preg_match(self::FRONT_PATTERN, $path) ? self::FRONT_FRESH : self::PAGE_FRESH);
    }

    /* ------------------------------------------------------------------
     * Renew (the visitor has the page already)
     * ------------------------------------------------------------------ */

    private static function renew($request) {
        if (!self::take('page_' . $request['key'], self::RENEW_LOCK)) {
            return;
        }
        $minute = 'minute_' . floor(time() / 60);
        if (function_exists('wp_cache_incr')) {
            wp_cache_add($minute, 0, self::TABLE, 120);
            if ((int) wp_cache_incr($minute, 1, self::TABLE) > self::RENEW_PER_MINUTE) {
                return;
            }
        }
        $path = $request['path'] . ($request['variant'] !== '' ? '?' . $request['variant'] : '');
        if (function_exists('fastcgi_finish_request')) {
            fastcgi_finish_request(); // This ends the answer. The visitor does not wait for the next line.
            self::draw($path, false);
        } else {
            self::ask_first(array($path));
        }
    }

    /** Takes a lock that all processes of the site see. Without a shared object cache nothing is locked. */
    private static function take($name, $seconds) {
        return !function_exists('wp_cache_add') || wp_cache_add($name, 1, self::TABLE, $seconds);
    }

    /**
     * Asks the site for a page as a visitor without a login, past all caches. WordPress draws it and
     * maybe_capture() keeps it.
     *
     * @return string Status or error code. Without waiting the answer is empty.
     */
    private static function draw($path, $wait) {
        $response = wp_remote_get(home_url($path), array(
            'timeout' => $wait ? 20 : 1,
            'redirection' => 0,
            'blocking' => $wait,
            'cookies' => array(self::WARM_COOKIE => '1'),
            'headers' => array('Cache-Control' => 'no-cache'),
            'user-agent' => 'Lunara Film page store',
        ));
        return is_wp_error($response) ? (string) $response->get_error_code() : (string) wp_remote_retrieve_response_code($response);
    }

    /* ------------------------------------------------------------------
     * Generation
     * ------------------------------------------------------------------ */

    /**
     * Everything that shapes all pages and can change without their address. Cheap enough for each request: the
     * options are autoloaded and the theme part is one stat() call.
     */
    public static function generation() {
        if (self::$generation !== null) {
            return self::$generation;
        }
        $stylesheet = (string) get_option('stylesheet', '');
        $style = $stylesheet !== '' ? WP_CONTENT_DIR . '/themes/' . $stylesheet . '/style.css' : '';
        $theme_mtime = ($style !== '' && @is_file($style)) ? (string) @filemtime($style) : '0';
        self::$generation = substr(md5(implode('|', array(
            AAT_VERSION,
            $stylesheet,
            $theme_mtime,
            (string) get_option('aat_dataset_stamp', ''),
            (string) get_option('aat_label_rules_version', ''),
            (string) get_option(self::GEN_OPTION, '0'),
        ))), 0, 16);
        return self::$generation;
    }

    /** The look or the ledger changed: no stored page goes out any more. */
    public static function bump($reason = '') {
        if (self::$hold) {
            return;
        }
        update_option(self::GEN_OPTION, (string) (intval(get_option(self::GEN_OPTION, '0')) + 1), true);
        self::$generation = null;
        update_option(self::NOTED_OPTION, self::generation(), true);
        self::run_in(20);
    }

    /** The same, one time at the end of the request, for a save that touches many fields. */
    public static function bump_soon($reason = '') {
        self::at_shutdown();
        self::$waiting['bump'] = true;
    }

    /** A release changes the generation without a word. The first page that is drawn after it notes the new one. */
    private static function note_release() {
        $now = self::generation();
        $noted = array_filter(explode(',', (string) get_option(self::NOTED_OPTION, '')));
        if ($noted && $noted[0] === $now) {
            return;
        }
        update_option(self::NOTED_OPTION, implode(',', array_slice(array_unique(array_merge(array($now), $noted)), 0, 4)), true);
        // Two servers can have other dates on the same files. Their turns are no releases.
        if (!in_array($now, $noted, true)) {
            update_option(self::CHANGED_OPTION, (string) (time() + self::RELEASE_TIME), true);
            self::run_in(self::RELEASE_TIME);
        }
    }

    /** The generation that visitors get. A background job can see other dates on the files of the site. */
    private static function noted_generation() {
        return strtok((string) get_option(self::NOTED_OPTION, ''), ',') ?: self::generation();
    }

    /* ------------------------------------------------------------------
     * Capture
     * ------------------------------------------------------------------ */

    /**
     * Holds the page from outside of every other output buffer, so that the copy has what Jetpack Boost and
     * WordPress change in a finished page. Whether it is kept is decided later, in maybe_capture().
     */
    public static function hold_page() {
        if (is_user_logged_in() || !self::eligible_request()) {
            return;
        }
        self::note_release();
        self::send_clock();
        self::$page = '';
        ob_start(array(__CLASS__, 'on_output'));
    }

    /** Output callback: the page goes through as it is. It can come in pieces. */
    public static function on_output($piece, $phase) {
        self::$page = ($phase & PHP_OUTPUT_HANDLER_CLEAN) ? '' : self::$page . $piece;
        if (($phase & PHP_OUTPUT_HANDLER_FINAL) && self::$keep) {
            self::store_if_clean(self::$keep, self::$page);
            self::$keep = null;
            self::$page = '';
        }
        return $piece;
    }

    public static function maybe_capture() {
        self::$keep = null;
        if (is_user_logged_in()) {
            return;
        }
        $request = self::eligible_request();
        // The links of a page can repeat the query string of its address.
        if (!$request || $request['tracked'] || !self::page_may_be_kept()) {
            return;
        }
        // The generation and the time from before the drawing: a page that an edit overtakes must not count as new.
        $request['generation'] = self::generation();
        $request['started'] = (int) ($_SERVER['REQUEST_TIME'] ?? time());
        self::$keep = $request;
    }

    /** What WordPress read from the address: a public page of its own, not a search, a feed or a preview. */
    private static function page_may_be_kept() {
        foreach (array('is_404', 'is_search', 'is_preview', 'is_feed', 'is_embed', 'is_trackback', 'is_robots', 'is_favicon', 'is_customize_preview') as $question) {
            if (function_exists($question) && $question()) {
                return false;
            }
        }
        $post = is_singular() ? get_queried_object() : null;
        return !($post instanceof WP_Post) || ($post->post_status === 'publish' && $post->post_password === '');
    }

    private static function store_if_clean($request, $html) {
        if (strlen($html) < self::MIN_BYTES || !preg_match('/^\s*<!doctype html/i', $html) || stripos(substr($html, -2000), '</html>') === false || (defined('DONOTCACHEPAGE') && DONOTCACHEPAGE)) {
            return;
        }
        // After its first piece went out, a page that fails keeps the status 200 and ends with the message of wp_die().
        if (http_response_code() !== 200 || strpos($html, 'class="wp-die-message"') !== false) {
            return;
        }
        // The copy goes out with the headers of maybe_serve() alone, so a page that needs one of its own is not kept.
        foreach (headers_list() as $header) {
            if (preg_match('/^(?:set-cookie:|cache-control:.*(?:no-cache|no-store|private)|content-type:(?!\s*text\/html)|(?:x-robots-tag|content-disposition|refresh):)/i', $header)) {
                return;
            }
        }
        // A nonce runs out, and the form or the script that has it would then fail.
        $quote = '(?:\\\\?["\']|&quot;|&\#0?3[49];)?';
        if (preg_match('#name=["\'][a-z0-9_-]*nonce["\']|nonce' . $quote . '\s*[:=]\s*' . $quote . '[a-f0-9]{10}\b#i', $html)) {
            return;
        }
        if (self::changed_since($request['started'])) {
            return;
        }
        $packed = gzcompress($html, 6);
        if (!is_string($packed)) {
            return;
        }
        global $wpdb;
        $row = array(
            'cache_key' => $request['key'],
            'generation' => $request['generation'],
            'path' => substr($request['path'] . ($request['variant'] !== '' ? '?' . $request['variant'] : ''), 0, 255),
            'html' => $packed,
            'bytes' => strlen($html),
            'stored_at' => $request['started'],
        );
        $formats = array('%s', '%s', '%s', '%s', '%d', '%d');
        $suppress = $wpdb->suppress_errors(true);
        if ($wpdb->replace(self::table(), $row, $formats) === false && self::ensure_table()) {
            $wpdb->replace(self::table(), $row, $formats);
        }
        $wpdb->suppress_errors($suppress);
    }

    /** Whether content changed after this time, also in another process: this one can have the option from its start. */
    private static function changed_since($time) {
        global $wpdb;
        return (int) $wpdb->get_var($wpdb->prepare("SELECT option_value FROM {$wpdb->options} WHERE option_name = %s", self::CHANGED_OPTION)) >= $time;
    }

    /* ------------------------------------------------------------------
     * Where an unstored page spends its time (Server-Timing)
     * ------------------------------------------------------------------ */

    /** Notes how long each part of the start takes. The header names no part by name, only by kind. */
    private static function start_clock() {
        if (!function_exists('add_action') || !isset($_SERVER['REQUEST_TIME_FLOAT'])) {
            return;
        }
        foreach (array('plugins_loaded' => PHP_INT_MIN, 'after_setup_theme' => PHP_INT_MIN, 'init' => PHP_INT_MIN, 'wp_loaded' => PHP_INT_MAX, 'wp' => PHP_INT_MAX) as $hook => $priority) {
            add_action($hook, static function () use ($hook) {
                self::$marks[$hook] = round((microtime(true) - (float) $_SERVER['REQUEST_TIME_FLOAT']) * 1000);
            }, $priority, 0);
        }
    }

    private static function send_clock() {
        if (self::$marks && !headers_sent()) {
            $parts = array();
            foreach (self::$marks as $hook => $ms) {
                $parts[] = 'aat-' . str_replace('_', '-', $hook) . ';dur=' . $ms;
            }
            header('Server-Timing: ' . implode(', ', $parts), false);
        }
    }

    /* ------------------------------------------------------------------
     * Table
     * ------------------------------------------------------------------ */

    public static function table() {
        global $wpdb;
        return $wpdb->prefix . self::TABLE;
    }

    private static function fetch($request) {
        global $wpdb;
        if (!isset($wpdb) || !is_object($wpdb)) {
            return null;
        }
        $table = self::table();
        $suppress = $wpdb->suppress_errors(true);
        $row = $wpdb->get_row($wpdb->prepare("SELECT html, stored_at FROM $table WHERE cache_key = %s AND generation = %s AND stored_at >= %d LIMIT 1", $request['key'], self::generation(), time() - self::MAX_AGE), ARRAY_A); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
        $wpdb->suppress_errors($suppress);
        return is_array($row) ? $row : null;
    }

    /**
     * Create the table once, through dbDelta, only when a write finds it missing.
     * A 5-minute transient keeps concurrent requests from repeating it.
     */
    public static function ensure_table() {
        global $wpdb;
        if (get_transient('aat_page_store_table_try')) {
            return false;
        }
        set_transient('aat_page_store_table_try', 1, 300);
        $table = self::table();
        $charset = $wpdb->get_charset_collate();
        $sql = "CREATE TABLE $table (
            cache_key char(40) NOT NULL,
            generation char(16) NOT NULL,
            path varchar(255) NOT NULL DEFAULT '',
            html longblob NOT NULL,
            bytes int unsigned NOT NULL DEFAULT 0,
            stored_at int unsigned NOT NULL DEFAULT 0,
            PRIMARY KEY  (cache_key),
            KEY generation (generation),
            KEY stored_at (stored_at)
        ) $charset";
        require_once ABSPATH . 'wp-admin/includes/upgrade.php';
        dbDelta($sql);
        return true;
    }

    /** When the site drew each of these pages: address => time. A page that no visitor would get is not in the answer. */
    private static function stored_times($paths) {
        global $wpdb;
        $table = self::table();
        $times = array();
        $suppress = $wpdb->suppress_errors(true);
        foreach (array_chunk($paths, 400) as $some) {
            $keys = array();
            foreach ($some as $path) {
                $keys[self::key_of($path)] = $path;
            }
            $marks = implode(',', array_fill(0, count($keys), '%s'));
            $rows = $wpdb->get_results($wpdb->prepare("SELECT cache_key, stored_at FROM $table WHERE generation = %s AND cache_key IN ($marks)", array_merge(array(self::noted_generation()), array_keys($keys))), ARRAY_A); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQLPlaceholders.UnfinishedPrepare
            foreach ((array) $rows as $row) {
                $times[$keys[$row['cache_key']]] = (int) $row['stored_at'];
            }
        }
        $wpdb->suppress_errors($suppress);
        return $times;
    }

    /** When the site last kept this page, in any generation. 0: never. */
    private static function kept_at($path) {
        global $wpdb;
        $suppress = $wpdb->suppress_errors(true);
        $time = (int) $wpdb->get_var($wpdb->prepare('SELECT stored_at FROM ' . self::table() . ' WHERE cache_key = %s', self::key_of($path))); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
        $wpdb->suppress_errors($suppress);
        return $time;
    }

    private static function key_of($path) {
        $parts = explode('?', $path, 2);
        return self::key(self::host_of(home_url('/')), $parts[0], isset($parts[1]) ? $parts[1] : '');
    }

    /** The host with its port, as a browser sends it. */
    private static function host_of($url) {
        return strtolower((string) wp_parse_url($url, PHP_URL_HOST)) . (wp_parse_url($url, PHP_URL_PORT) ? ':' . wp_parse_url($url, PHP_URL_PORT) : '');
    }

    /** Address of a page on this site from its URL, '' for another site. */
    private static function path_of($url) {
        $url = is_string($url) ? $url : '';
        if ($url === '' || self::host_of($url) !== self::host_of(home_url('/'))) {
            return '';
        }
        $path = (string) wp_parse_url($url, PHP_URL_PATH);
        $query = (string) wp_parse_url($url, PHP_URL_QUERY);
        return ($path === '' ? '/' : $path) . ($query !== '' ? '?' . $query : '');
    }

    /** Deletes what no visitor can get any more, and the oldest pages when there are too many. */
    public static function collect_garbage() {
        global $wpdb;
        $table = self::table();
        $suppress = $wpdb->suppress_errors(true);
        for ($n = 0; $n < 40; $n++) {
            $gone = $wpdb->query($wpdb->prepare("DELETE FROM $table WHERE generation <> %s OR stored_at < %d LIMIT 500", self::noted_generation(), time() - self::MAX_AGE)); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
            if ((int) $gone < 500) {
                break;
            }
        }
        $over = self::count_rows() - self::MAX_ROWS;
        if ($over > 0) {
            $wpdb->query($wpdb->prepare("DELETE FROM $table ORDER BY stored_at ASC LIMIT %d", $over)); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
        }
        $wpdb->suppress_errors($suppress);
    }

    private static function count_rows() {
        global $wpdb;
        $suppress = $wpdb->suppress_errors(true);
        $rows = (int) $wpdb->get_var('SELECT COUNT(*) FROM ' . self::table()); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
        $wpdb->suppress_errors($suppress);
        return $rows;
    }

    /* ------------------------------------------------------------------
     * Changes
     * ------------------------------------------------------------------ */

    public static function init() {
        if (!function_exists('add_action')) {
            return;
        }
        add_action('template_redirect', array(__CLASS__, 'hold_page'), PHP_INT_MIN);
        add_action('template_redirect', array(__CLASS__, 'maybe_capture'), 99);

        // The ledger or the look: a new generation.
        add_action('aat_after_data_import', array(__CLASS__, 'on_import'), 99, 1);
        foreach (array('aat_ledger_swapped', 'aat_reporting_tables_rebuilt') as $hook) {
            add_action($hook, array(__CLASS__, 'bump'), 99, 0);
        }
        foreach (array('customize_save_after', 'activated_plugin', 'deactivated_plugin', 'upgrader_process_complete', 'wp_update_nav_menu', 'wp_delete_nav_menu') as $hook) {
            add_action($hook, array(__CLASS__, 'on_look_changed'), 99, 0);
        }
        foreach (array('added_option', 'updated_option', 'deleted_option') as $hook) {
            add_action($hook, array(__CLASS__, 'on_option_changed'), 99, 1);
        }

        // Content: the page of that post goes, and all others are old.
        add_action('transition_post_status', array(__CLASS__, 'on_post_status'), 99, 3);
        add_action('post_updated', array(__CLASS__, 'on_post_updated'), 99, 3);
        add_action('before_delete_post', array(__CLASS__, 'on_post_deleted'), 1, 1);
        add_action('lunara_image_framing_updated', array(__CLASS__, 'on_framing_updated'), 99, 1);
        foreach (array('added_post_meta', 'updated_post_meta', 'deleted_post_meta') as $hook) {
            add_action($hook, array(__CLASS__, 'on_post_meta_changed'), 99, 3);
        }
        foreach (array('created_term', 'edited_term', 'delete_term', 'edit_attachment', 'delete_attachment', 'profile_update') as $hook) {
            add_action($hook, array(__CLASS__, 'on_content_changed'), 99, 0);
        }
        add_action('comment_post', array(__CLASS__, 'on_comment'), 99, 1);
        add_action('edit_comment', array(__CLASS__, 'on_comment'), 99, 1);
        add_action('transition_comment_status', array(__CLASS__, 'on_comment_status'), 99, 3);

        add_action('aat_page_store_daily', array(__CLASS__, 'collect_garbage'));
        add_action(self::RUN_HOOK, array(__CLASS__, 'run'));
        add_action('init', array(__CLASS__, 'schedule'), 20);
    }

    /**
     * Content changed. At the end of the request the pages in $gone leave the store, and every other page is old.
     * The next run draws $gone, $first, Home and the lists.
     *
     * @param string[] $gone  Addresses that must not go out again as they are.
     * @param string[] $first Addresses that show the change.
     */
    public static function content_changed($gone = array(), $first = array()) {
        if (self::$hold) {
            return;
        }
        self::at_shutdown();
        self::$waiting['content'] = true;
        self::$waiting['gone'] = array_merge(self::$waiting['gone'], $gone);
        self::$waiting['first'] = array_merge(self::$waiting['first'], $first);
    }

    private static function at_shutdown() {
        if (self::$waiting === null) {
            self::$waiting = array('bump' => false, 'content' => false, 'gone' => array(), 'first' => array());
            if (function_exists('add_action')) {
                add_action('shutdown', array(__CLASS__, 'flush'), 99);
            }
        }
    }

    /** One request can save many posts and fields. All of it counts once, here. */
    public static function flush() {
        $waiting = self::$waiting;
        self::$waiting = null;
        if (!$waiting) {
            return;
        }
        if ($waiting['bump']) {
            self::bump('soon');
        }
        if ($waiting['content']) {
            // First the time, then the rows: a page that is drawn right now is not kept (changed_since()).
            update_option(self::CHANGED_OPTION, (string) max(time(), (int) get_option(self::CHANGED_OPTION, 0)), true);
            $gone = array_values(array_unique(array_filter($waiting['gone'])));
            self::remove($gone);
            self::ask_first(array_merge(array_slice(array_merge($gone, $waiting['first']), 0, self::FIRST_MAX - 10), self::list_paths()));
            self::run_in(20);
        }
    }

    private static function remove($paths) {
        global $wpdb;
        $suppress = $wpdb->suppress_errors(true);
        foreach (array_chunk($paths, 100) as $some) {
            $keys = array();
            foreach ($some as $path) {
                $keys[] = self::key_of($path);
                foreach (preg_match(self::LEDGER_PATTERN, $path) ? self::VARIANTS : array() as $variant) {
                    $keys[] = self::key_of($path . '?' . $variant);
                }
            }
            $wpdb->query($wpdb->prepare('DELETE FROM ' . self::table() . ' WHERE cache_key IN (' . implode(',', array_fill(0, count($keys), '%s')) . ')', $keys)); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.PreparedSQLPlaceholders.UnfinishedPrepare
        }
        $wpdb->suppress_errors($suppress);
    }

    /** New pictures change what pages show, not what the ledger says. */
    public static function on_import($what = '') {
        if ($what === 'pictures') {
            self::content_changed();
        } else {
            self::bump('import');
        }
    }

    public static function on_look_changed() {
        self::bump_soon('look');
    }

    public static function on_content_changed() {
        self::content_changed();
    }

    /**
     * Whether somebody works on the site here. While a visitor's page is drawn, the theme fills caches of its own
     * in options and fields. Those are results of the content, not changes of it.
     */
    private static function is_work() {
        return (function_exists('is_admin') && is_admin()) || (defined('DOING_CRON') && DOING_CRON) || (defined('REST_REQUEST') && REST_REQUEST) || (defined('WP_CLI') && WP_CLI) || (defined('XMLRPC_REQUEST') && XMLRPC_REQUEST);
    }

    public static function on_option_changed($option) {
        $option = (string) $option;
        if (strpos($option, 'theme_mods_') === 0) {
            self::bump_soon('theme_mods'); // Site Studio and the Customizer.
        } elseif (!self::is_work()) {
            return;
        } elseif (strpos($option, 'widget_') === 0 || in_array($option, array('sidebars_widgets', 'nav_menu_options', 'blogname', 'blogdescription', 'site_icon', 'show_on_front', 'page_on_front', 'page_for_posts', 'posts_per_page', 'permalink_structure', 'date_format', 'time_format', 'timezone_string', 'gmt_offset', 'WPLANG'), true)) {
            self::bump_soon('option');
        } elseif (strpos($option, 'lunara_') === 0 && !preg_match('/^lunara_(?:dispatch|control_desk|guardian|mcp|ai_assistant|imdb_guard|review_artwork|movie_identity|signal|journal_(?!stories|archive))/', $option)) {
            self::content_changed(); // What the theme builds and stores: the wall, the names, the film map, the design. The rest is the work of the desks.
        }
    }

    /** The types of posts that shape every page: layouts, templates, menus, reusable blocks. */
    private static function is_look($type) {
        return in_array($type, array('wp_template', 'wp_template_part', 'wp_global_styles', 'wp_navigation', 'wp_block', 'nav_menu_item', 'lunara_canvas'), true);
    }

    private static function is_content($type) {
        return in_array($type, self::TYPES, true) || in_array($type, array('page', 'ledger_entry', 'oscar_fact'), true);
    }

    public static function on_post_status($new_status, $old_status, $post) {
        if (!is_object($post) || ($new_status !== 'publish' && $old_status !== 'publish')) {
            return;
        }
        $type = (string) ($post->post_type ?? '');
        if (self::is_look($type)) {
            self::bump_soon('look');
        } elseif (self::is_content($type)) {
            self::post_changed($post, $new_status !== $old_status);
        }
    }

    /** After a new slug or a move to the trash, the store has the page at the old address. */
    public static function on_post_updated($post_id, $after, $before) {
        if (is_object($before) && ($before->post_status ?? '') === 'publish' && self::is_content((string) ($before->post_type ?? ''))) {
            self::post_changed($before, false);
        }
    }

    public static function on_post_deleted($post_id) {
        $post = get_post($post_id);
        if (is_object($post) && $post->post_status === 'publish' && self::is_content((string) $post->post_type)) {
            self::post_changed($post, true);
        }
    }

    /** @param bool $listed Whether the post came or went, so that Home and its list have one more or one less. */
    private static function post_changed($post, $listed) {
        $gone = array(self::path_of_post($post));
        if ($listed) {
            $gone[] = self::path_of(home_url('/'));
            $gone[] = self::path_of(get_post_type_archive_link($post->post_type));
        }
        $film = $post->post_type === 'review' && function_exists('lunara_entity_movie_for_review') ? (int) lunara_entity_movie_for_review($post->ID) : 0;
        self::content_changed($gone, array($film > 0 ? self::path_of_post(get_post($film)) : ''));
    }

    /** Address of the page of a post, '' for a draft: it has none yet. */
    private static function path_of_post($post) {
        $path = is_object($post) ? self::path_of(get_permalink($post)) : '';
        return strpos($path, '?') === false ? $path : '';
    }

    /** The film pages of the ledger that show a review. */
    public static function titles_changed($tt_ids) {
        $gone = array();
        foreach ((array) $tt_ids as $tt) {
            $gone[] = '/oscars/title/' . $tt . '/';
        }
        self::content_changed($gone);
    }

    public static function on_framing_updated($post_id = 0) {
        self::content_changed(array(self::public_path((int) $post_id)));
    }

    public static function on_post_meta_changed($meta_id = 0, $post_id = 0, $key = '') {
        // The editor writes a lock each minute, and Jetpack notes what it sent where.
        if (self::$hold || !self::is_work() || preg_match('/^_?(?:edit_|oembed_|wpas_|publicize_|jetpack_|encloseme|pingme|wp_old_)/', (string) $key)) {
            return;
        }
        $path = self::public_path((int) $post_id);
        if ($path !== '' || get_post_type((int) $post_id) === 'attachment') {
            self::content_changed(array($path));
        }
    }

    /** A comment that waits for approval changes nothing, and spam comes all day. */
    public static function on_comment($comment_id) {
        $comment = get_comment($comment_id);
        if (is_object($comment) && (string) $comment->comment_approved === '1') {
            self::content_changed(array(self::public_path((int) $comment->comment_post_ID)));
        }
    }

    public static function on_comment_status($new_status, $old_status, $comment) {
        if (is_object($comment) && ($new_status === 'approved' || $old_status === 'approved')) {
            self::content_changed(array(self::public_path((int) $comment->comment_post_ID)));
        }
    }

    /** Address of a published post of a public type, else ''. */
    private static function public_path($post_id) {
        $post = $post_id > 0 ? get_post($post_id) : null;
        return is_object($post) && $post->post_status === 'publish' && self::is_content((string) $post->post_type) ? self::path_of_post($post) : '';
    }

    /* ------------------------------------------------------------------
     * Run (WP-Cron)
     * ------------------------------------------------------------------ */

    /** On each page that WordPress draws: is the next run planned? */
    public static function schedule() {
        if (!wp_next_scheduled('aat_page_store_daily')) {
            wp_schedule_event(time() + 600, 'daily', 'aat_page_store_daily');
        }
        if (self::mode() === 'on' && !wp_next_scheduled(self::RUN_HOOK)) {
            self::run_in(30);
        }
    }

    /** Plans the next run for this time, unless one comes earlier. */
    private static function run_in($seconds) {
        $next = wp_next_scheduled(self::RUN_HOOK);
        if ($next && $next <= time() + $seconds) {
            return;
        }
        if ($next) {
            wp_clear_scheduled_hook(self::RUN_HOOK);
        }
        wp_schedule_single_event(time() + $seconds, self::RUN_HOOK);
    }

    /** @param string[] $paths What the next run draws before all else, the most important first. */
    private static function ask_first($paths) {
        $first = get_option(self::FIRST_OPTION, array());
        $first = array_fill_keys(self::only_storable($paths), time()) + (is_array($first) ? $first : array());
        update_option(self::FIRST_OPTION, array_slice($first, 0, self::FIRST_MAX, true), false);
    }

    private static function run_state() {
        $state = get_option(self::RUN_OPTION, array());
        return array_merge(array('at' => '', 'died' => 0, 'skip' => array(), 'left' => 0, 'pages' => 0, 'drawn' => 0, 'started' => 0, 'finished' => 0, 'error' => ''), is_array($state) ? $state : array());
    }

    /**
     * Draws pages for RUN_SECONDS. The server can stop a run at any moment, so the next one is planned first, and
     * the state names the page before it is drawn: a page that ended a run waits, and the others go on. After 3
     * runs without one page the job tries once an hour, and not each minute.
     */
    public static function run() {
        if (self::mode() !== 'on' || (string) get_option('blog_public', '1') !== '1') {
            return;
        }
        $release = (int) get_option(self::CHANGED_OPTION, 0) - time();
        if ($release > 0) { // Its first minute: no page would be kept.
            self::run_in($release + 1);
            return;
        }
        if (!self::take('run', self::RUN_SECONDS + 30)) {
            return;
        }
        $state = self::run_state();
        if ($state['at'] !== '') {
            $state['skip'][$state['at']] = time() + self::RETRY;
            $state['error'] = gmdate('c') . ' the run ended at ' . $state['at'];
            $state['at'] = '';
        }
        $state['skip'] = array_filter($state['skip'], static function ($until) { return $until > time(); });
        $state['died']++;
        $state['started'] = time();
        $state['drawn'] = 0;
        update_option(self::RUN_OPTION, $state, false);
        self::run_in($state['died'] > 3 ? HOUR_IN_SECONDS : self::RUN_EVERY);

        try {
            $due = self::due_pages($state['skip'], $state['pages']);
        } catch (\Throwable $problem) {
            $state['error'] = gmdate('c') . ' ' . substr(get_class($problem) . ': ' . $problem->getMessage(), 0, 300);
            update_option(self::RUN_OPTION, $state, false);
            return;
        }

        $state['left'] = count($due);
        $deadline = microtime(true) + self::RUN_SECONDS;
        $busy = false;
        while ($due && !$busy && microtime(true) < $deadline) {
            $path = array_shift($due);
            $state['at'] = $path;
            update_option(self::RUN_OPTION, $state, false);
            $began = time();
            $before = self::kept_at($path);
            $code = self::draw($path, true);
            $busy = !preg_match('/^(?:200|3\d\d|401|404|410)$/', $code); // No answer, too many requests, or a problem of the server.
            if ($busy) {
                $state['skip'][$path] = time() + HOUR_IN_SECONDS;
                $state['error'] = gmdate('c') . ' ' . $code . ' at ' . $path;
            } elseif ($code !== '200') {
                $state['skip'][$path] = time() + self::RETRY; // The address leads to another page, or to none.
            } elseif ($before < $began - 5 && self::kept_at($path) === $before && !self::changed_since($began)) {
                $state['skip'][$path] = time() + self::RETRY; // The page says that it must not be kept.
            }
            $state['at'] = '';
            $state['died'] = 0;
            $state['drawn']++;
            $state['left']--;
        }
        $state['died'] = 0;
        $state['finished'] = time();
        update_option(self::RUN_OPTION, $state, false);
        // Nothing left, or the site is busy: a longer pause. An edit during this run has planned the next one already.
        if ($busy || (!$due && !self::changed_since($state['started']))) {
            wp_clear_scheduled_hook(self::RUN_HOOK);
            self::run_in(self::RUN_IDLE);
        }
        if (function_exists('wp_cache_delete')) {
            wp_cache_delete('run', self::TABLE);
        }
    }

    /**
     * The pages that a visitor would wait for, or get old, in the order of their weight.
     *
     * @param int[] $skip  Address => time until which it waits.
     * @param int   $count How many pages the run looks after (for the report).
     * @return string[]
     */
    private static function due_pages($skip, &$count) {
        $first = get_option(self::FIRST_OPTION, array());
        $first = is_array($first) ? $first : array();
        $front = self::front_paths();
        $paths = array_values(array_unique(array_merge(array_keys($first), $front, self::warm_paths())));
        $count = count($paths);
        $times = self::stored_times($paths);
        $due = array();
        foreach ($paths as $path) {
            $time = $times[$path] ?? 0;
            $fresh = in_array($path, $front, true) ? self::FRONT_FRESH : self::PAGE_FRESH;
            if (!isset($skip[$path]) && ($time <= ($first[$path] ?? 0) || $time < time() - $fresh)) {
                $due[] = $path;
            }
        }
        if (array_diff_key($first, array_flip($due))) {
            update_option(self::FIRST_OPTION, array_intersect_key($first, array_flip($due)), false);
        }
        return $due;
    }

    /** Home and the lists of all types: a new post changes them. */
    private static function list_paths() {
        $urls = array(home_url('/'));
        foreach (self::TYPES as $type) {
            $urls[] = get_post_type_archive_link($type);
        }
        return self::only_storable(array_map(array(__CLASS__, 'path_of'), $urls));
    }

    /** Home, the lists, all pages that somebody wrote in WordPress, and the hubs of the ledger. */
    public static function front_paths() {
        $urls = array();
        if (self::scope() === 'site') {
            foreach (self::public_posts('page', 100) as $page) {
                $urls[] = get_permalink($page);
            }
            foreach (array('explore', 'wall', 'connect', 'race', 'play') as $view) {
                $urls[] = home_url('/oscars/' . $view . '/');
            }
        }
        return array_values(array_unique(array_merge(self::list_paths(), self::only_storable(array_map(array(__CLASS__, 'path_of'), $urls)))));
    }

    /** The other pages that are worth having before a visitor asks, the newest first. */
    public static function warm_paths() {
        global $wpdb;
        $urls = array();
        $older = array();
        if (self::scope() === 'site') {
            foreach (array('review', 'journal', 'lunara_oscar_pick', 'post') as $type) {
                foreach (self::public_posts($type, 500) as $number => $post) {
                    if ($number < 30) {
                        $urls[] = get_permalink($post);
                    } else {
                        $older[] = get_permalink($post);
                    }
                }
            }
        }
        $plugin = class_exists('Academy_Awards_Table') ? Academy_Awards_Table::get_instance() : null;
        if ($plugin) {
            $urls[] = $plugin->get_ceremonies_index_url();
            $urls[] = $plugin->get_categories_index_url();
            for ($n = intval($plugin->get_max_ceremony()); $n >= 1; $n--) {
                $urls[] = $plugin->get_ceremony_url($n);
            }
            $table = $plugin->get_table_name();
            foreach ((array) $wpdb->get_col("SELECT DISTINCT canonical_category FROM $table WHERE canonical_category <> ''") as $category) { // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
                $urls[] = $plugin->get_category_url((string) $category);
            }
        }
        return self::only_storable(array_map(array(__CLASS__, 'path_of'), array_merge($urls, $older)));
    }

    private static function public_posts($type, $limit) {
        return !post_type_exists($type) ? array() : get_posts(array(
            'post_type' => $type,
            'post_status' => 'publish',
            'has_password' => false,
            'posts_per_page' => $limit,
            'orderby' => 'date',
            'order' => 'DESC',
            'no_found_rows' => true,
            'update_post_meta_cache' => false,
            'update_post_term_cache' => false,
        ));
    }

    /** @return string[] The addresses that the store can answer, each one time. */
    private static function only_storable($paths) {
        return array_values(array_unique(array_filter($paths, static function ($path) {
            $parts = explode('?', $path, 2);
            return self::has_place_for($parts[0], isset($parts[1]) ? $parts[1] : '');
        })));
    }

    /** For /wp-json/lunara-ledger/v1/status: is the store full, and does the job run? */
    public static function report() {
        $state = self::run_state();
        return array(
            'mode' => self::mode(),
            'scope' => self::scope(),
            'generation' => self::generation(),
            'content_changed' => (int) get_option(self::CHANGED_OPTION, 0),
            'renews_behind_the_visitor' => function_exists('fastcgi_finish_request'),
            'rows' => self::count_rows(),
            'run' => array(
                'pages' => (int) $state['pages'],
                'left' => (int) $state['left'],
                'drawn' => (int) $state['drawn'],
                'started' => (int) $state['started'],
                'finished' => (int) $state['finished'],
                'next' => wp_next_scheduled(self::RUN_HOOK) ?: null,
                'waiting' => array_keys($state['skip']),
                'error' => (string) $state['error'],
            ),
        );
    }
}
