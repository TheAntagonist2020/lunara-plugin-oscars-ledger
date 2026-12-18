<?php
/**
 * Editions: the plugin side of the theme's switchable public design.
 *
 * The Lunara Film theme can print the site in a second design, an "edition"
 * (the first is "2027"). The data and the templates stay the same. This class
 * is the whole plugin side of that contract. While the theme answers "classic",
 * or does not answer at all, it changes nothing and prints nothing.
 *
 * - Reader: answer() asks the theme with the filter aat_public_edition. Before
 *   the theme router (template_include 99) the answer is the edition the request
 *   resolved to. After it, the answer is the edition of the shell this response
 *   really uses. So the reader keeps no memo, and anything that prints decides
 *   at print time. current() is that answer for the styles: an edition the
 *   plugin has no stylesheet for reads as "classic".
 * - Router answer: for a template outside the theme, the router asks the filter
 *   lunara_edition_plugin_template. plugin_template() answers "ledger" for the
 *   plugin's public page templates. The theme then prints its edition shell and
 *   its token sheet, lunara-edition-base. The plugin template runs unchanged.
 * - Styles, by replacement: on an edition response the classic Ledger sheets do
 *   not print. The sheets in assets/css/edition-<edition>/ print in their place,
 *   under handles that start with "aat-edition-": one shared sheet, and one
 *   sheet for each route kind that is on the page (KIND_SHEETS, split by route
 *   in ROUTE_SHEETS, plus the landing view). Only the classic sheets on the
 *   kept list stay (filter aat_edition_keep_classic_styles). Scripts are the
 *   same in every edition. The markup is the same too, except where a template
 *   asks is_edition() to print a part that only an edition has.
 * - Saved switch: saved() reads the theme mod lunara_edition from its raw
 *   option. The page store needs it at plugin include time, before the theme
 *   loads.
 * - Shell failure: shell_failed() is true when the theme reported, with one of
 *   its actions, that an edition shell failed in this response. The page store
 *   then keeps the page out of the store.
 *
 * Guide: docs/EDITION-2027.md.
 */

if (!defined('ABSPATH')) {
    exit;
}

final class AAT_Edition {
    /** Editions the plugin has stylesheets for. Every other answer is "classic". */
    const SUPPORTED = array('2027');

    /** The answer to the theme router: the slug of the route's body class and of the theme's optional route sheet. */
    const ROUTE_SLUG = 'ledger';

    /** The page templates the plugin hands to template_include. Shortcode and admin templates are not pages. */
    const PUBLIC_TEMPLATES = array('entity-page.php', 'hub-page.php', 'explorer-page.php');

    /** The shared edition sheet. It prints on every edition response that has a classic Ledger sheet. */
    const LEDGER_HANDLE = 'aat-edition-ledger';

    /**
     * One edition sheet for each route kind: classic handle => edition handle.
     * A kind sheet prints after the shared sheet, only where its classic
     * counterpart is on the page and only when its file is on disk. So a route
     * loads the stylesheet it uses, as the classic sheets do. ROUTE_SHEETS and
     * LANDING_SHEET refine this map; kind_sheets() is the whole plan.
     */
    const KIND_SHEETS = array(
        'aat-hub-styles'      => 'aat-edition-hub',
        'aat-profile-styles'  => 'aat-edition-profile',
        'aat-table-styles'    => 'aat-edition-table',
        'aat-ballot-styles'   => 'aat-edition-ballot',
        'aat-ledger-explorer' => 'aat-edition-explorer',
    );

    /**
     * Kind sheets that depend on the Ledger route too: classic handle =>
     * (route => edition handle). The classic hub sheet serves two kinds of
     * page. A ceremony page and a category page are records: on those routes
     * the edition sheet is aat-edition-ceremony. Every other page with the
     * classic hub sheet (the index pages, the about routes) takes the sheet of
     * KIND_SHEETS, aat-edition-hub. The route names are the ones route() gives.
     */
    const ROUTE_SHEETS = array(
        'aat-hub-styles' => array(
            'ceremony' => 'aat-edition-ceremony',
            'category' => 'aat-edition-ceremony',
        ),
    );

    /** The classic base sheet. Every Ledger page except the Explorer loads it. */
    const BASE_CLASSIC = 'aat-styles';

    /**
     * The sheet of the landing view: the Ledger hub that [academy_awards] and
     * the database block print in their full layout. The landing has no classic
     * kind sheet (its classic rules are in the base sheet), so it is the page
     * that has the classic base sheet and no classic sheet of KIND_SHEETS.
     */
    const LANDING_SHEET = 'aat-edition-hub';

    /** The order the edition kind sheets print in, after the shared sheet. */
    const SHEET_ORDER = array('aat-edition-hub', 'aat-edition-ceremony', 'aat-edition-profile', 'aat-edition-table', 'aat-edition-ballot', 'aat-edition-explorer');

    /**
     * Theme actions that report a failed edition shell. The theme fires
     * lunara_edition_fail_open when it puts the classic design back (a failed
     * header or template). lunara_edition_degraded is the name for a failure
     * that leaves the edition route in place (a failed footer on a plugin
     * route). The theme does not fire it yet; see docs/EDITION-2027.md.
     */
    const SHELL_FAILURE_ACTIONS = array('lunara_edition_fail_open', 'lunara_edition_degraded');

    /** Classic sheets that still print on an edition response (filter: aat_edition_keep_classic_styles). */
    const KEPT_CLASSIC_STYLES = array('aat-ledger-motion', 'aat-ledger-explorer');

    /** Classic Ledger sheets that the plugin enqueues from outside its own folder: the theme's Oscars sheet. */
    const FOREIGN_CLASSIC_STYLES = array('lunara-oscars-theme');

    /** Test seam: the plugin folder to read templates and stylesheets from (with a trailing slash). */
    public static $test_dir = null;

    public static function init() {
        if (!function_exists('add_filter')) {
            return;
        }
        add_filter('lunara_edition_plugin_template', array(__CLASS__, 'plugin_template'), 10, 3);
        // Print time, not enqueue time: the router decides after the query, and a
        // failed edition shell makes the theme print the classic head a second time.
        add_action('wp_print_styles', array(__CLASS__, 'sync_styles'), 5);
        add_action('wp_print_footer_scripts', array(__CLASS__, 'sync_styles'), 5);
        add_filter('print_styles_array', array(__CLASS__, 'print_styles'), 99);
        add_filter('body_class', array(__CLASS__, 'body_class'), 20);
    }

    /* ------------------------------------------------------------------
     * The edition of this request
     * ------------------------------------------------------------------ */

    /**
     * The theme's answer to aat_public_edition: the edition name, or "classic"
     * when no theme answers or the answer is not a name.
     *
     * No memo: the answer can change at the theme router and again when the
     * theme falls back to its classic shell. The name is not checked against
     * the editions the plugin has styles for. The page store needs the edition
     * of the page, also when the Ledger has no stylesheet for it.
     *
     * @return string
     */
    public static function answer() {
        if (!function_exists('apply_filters')) {
            return 'classic';
        }
        $edition = apply_filters('aat_public_edition', 'classic');
        return (is_string($edition) && $edition !== '') ? $edition : 'classic';
    }

    /**
     * The edition whose Ledger styles print now: a supported edition, or
     * "classic". A supported edition whose Ledger stylesheet is missing reads as
     * "classic", so a page never loses its classic styles to a file that is not
     * there.
     *
     * @return string
     */
    public static function current() {
        $edition = self::answer();
        return self::has_styles($edition) ? $edition : 'classic';
    }

    /**
     * The edition reader for templates: true when this response prints a
     * supported edition with the Ledger styles on disk. A template prints a part
     * that only an edition has (a plate, a reader word) inside
     * "if (AAT_Edition::is_edition())", and the classic part in the else branch.
     * On a classic response it is false, so the classic markup does not change.
     *
     * Call it while the page prints (get_header() and after). Before the theme
     * router it is the edition the request resolved to, not the shell.
     *
     * @return bool
     */
    public static function is_edition() {
        return self::response_edition() !== 'classic';
    }

    /**
     * A reader word that differs between the designs: the classic word on a
     * classic response, the edition word in an edition. Pass translated text.
     * The caller escapes the answer. List every word that changes in
     * docs/EDITION-2027.md.
     *
     * @param string $classic The word the classic design prints.
     * @param string $edition The word the edition prints.
     * @return string
     */
    public static function label($classic, $edition) {
        return self::is_edition() ? (string) $edition : (string) $classic;
    }

    /**
     * Attributes for a link that repeats the link of the title beside it (a
     * poster or a still that opens the same page). In an edition the repeat
     * leaves the tab order and the accessibility tree, so a screen reader says
     * the link one time. The name stays for a tool that does not read
     * aria-hidden. On a classic response the answer is '': the markup does not
     * change.
     *
     * @param string $name The name of the page the link opens, plain text.
     * @return string Escaped attributes with a leading space, or ''.
     */
    public static function repeat_link_attrs($name = '') {
        if (!self::is_edition()) {
            return '';
        }
        $attrs = ' tabindex="-1" aria-hidden="true"';
        $name = trim(preg_replace('/\s+/', ' ', strip_tags((string) $name)));
        if ($name !== '') {
            $attrs .= ' aria-label="' . (function_exists('esc_attr') ? esc_attr($name) : htmlspecialchars($name, ENT_QUOTES, 'UTF-8')) . '"';
        }
        return $attrs;
    }

    /**
     * The mark of a small typographic plate: the first letter of the first two
     * words of a title or a name, in capitals. A thumbnail has no room for the
     * whole title. The caller escapes the answer and hides the plate from
     * screen readers, because the title stands beside it.
     *
     * @param string $label A film title or a name.
     * @return string One or two characters, or ''.
     */
    public static function plate_mark($label) {
        $mark = '';
        $words = preg_split('/[^\p{L}\p{N}]+/u', (string) $label, -1, PREG_SPLIT_NO_EMPTY);
        foreach (array_slice(is_array($words) ? $words : array(), 0, 2) as $word) {
            $mark .= function_exists('mb_substr') ? mb_strtoupper(mb_substr($word, 0, 1, 'UTF-8'), 'UTF-8') : strtoupper(substr($word, 0, 1));
        }
        return $mark;
    }

    /**
     * The Ledger route of this request, for the sheet plan: "ceremony",
     * "category", "ceremonies", "categories" or "about" (the hub routes, query
     * var aat_hub), "title", "name" or "company" (the profile routes, query var
     * aat_entity), "explore" (the Explorer), or "" on every other page, such as
     * a theme page that prints a Ledger shortcode.
     *
     * @return string
     */
    public static function route() {
        if (!function_exists('get_query_var')) {
            return '';
        }
        foreach (array('aat_hub', 'aat_entity') as $var) {
            $value = get_query_var($var);
            if (is_string($value) && $value !== '') {
                return preg_replace('/[^a-z0-9_-]/', '', strtolower($value));
            }
        }
        return get_query_var('aat_explore') ? 'explore' : '';
    }

    /**
     * True when a theme takes part in the contract: something answers
     * aat_public_edition. A theme without edition code does not.
     *
     * @return bool
     */
    public static function theme_answers() {
        return function_exists('has_filter') && (bool) has_filter('aat_public_edition');
    }

    /**
     * True when the theme reported, in this response, that an edition shell
     * failed (SHELL_FAILURE_ACTIONS).
     *
     * @return bool
     */
    public static function shell_failed() {
        if (!function_exists('did_action')) {
            return false;
        }
        foreach (self::SHELL_FAILURE_ACTIONS as $action) {
            if (did_action($action)) {
                return true;
            }
        }
        return false;
    }

    /**
     * The saved switch: the theme mod lunara_edition, read from its raw option
     * the way the theme reads it. Only a supported value counts.
     *
     * @return string
     */
    public static function saved() {
        if (!function_exists('get_option')) {
            return 'classic';
        }
        $mods = get_option('theme_mods_' . (string) get_option('stylesheet', ''));
        $saved = (is_array($mods) && isset($mods['lunara_edition']) && is_scalar($mods['lunara_edition'])) ? (string) $mods['lunara_edition'] : '';
        return in_array($saved, self::SUPPORTED, true) ? $saved : 'classic';
    }

    /**
     * True for a supported edition whose Ledger stylesheet is on disk.
     *
     * @param mixed $edition An edition name.
     * @return bool
     */
    public static function has_styles($edition) {
        return is_string($edition) && in_array($edition, self::SUPPORTED, true) && is_file(self::sheet_path($edition, self::LEDGER_HANDLE));
    }

    /**
     * The answer to the theme router (filter lunara_edition_plugin_template).
     *
     * "ledger" when the template is one of the plugin's public page templates
     * and the plugin has styles for the edition. The plugin owns that template,
     * so the answer is "ledger" also when another listener answered before it.
     * In every other case the value that came in goes back unchanged: a
     * template of another plugin, an edition the plugin does not know, or a
     * missing stylesheet.
     *
     * @param mixed $answer   False until a plugin answers; true or a slug after.
     * @param mixed $template The template WordPress or a plugin resolved.
     * @param mixed $edition  The edition the theme wants to print.
     * @return mixed
     */
    public static function plugin_template($answer, $template = '', $edition = '') {
        if (self::has_styles($edition) && self::is_public_template($template)) {
            return self::ROUTE_SLUG;
        }
        return $answer;
    }

    /** True when the path resolves to one of the plugin's own public page templates. */
    private static function is_public_template($template) {
        if (!is_string($template) || $template === '') {
            return false;
        }
        $real = realpath($template);
        if ($real === false) {
            return false;
        }
        foreach (self::PUBLIC_TEMPLATES as $name) {
            $own = realpath(self::dir() . 'templates/' . $name);
            if ($own !== false && $own === $real) {
                return true;
            }
        }
        return false;
    }

    private static function dir() {
        if (self::$test_dir !== null) {
            return self::$test_dir;
        }
        return defined('AAT_PLUGIN_DIR') ? AAT_PLUGIN_DIR : dirname(__DIR__) . '/';
    }

    private static function sheet_path($edition, $handle) {
        return self::dir() . 'assets/css/edition-' . $edition . '/' . $handle . '.css';
    }

    /**
     * The edition of a public page that is printing, "classic" anywhere else.
     * wp-admin, the login page and REST never reach template_redirect; they have
     * no router, so there the theme's answer is the saved switch, not a shell.
     */
    private static function response_edition() {
        if (!function_exists('did_action') || !did_action('template_redirect') || (function_exists('is_admin') && is_admin())) {
            return 'classic';
        }
        return self::current();
    }

    /* ------------------------------------------------------------------
     * Styles: skin by replacement
     * ------------------------------------------------------------------ */

    /**
     * The classic sheets that stay on an edition response. The list is exact: a
     * kept sheet prints alone, and a classic sheet it depends on prints only
     * when it is on the list too.
     *
     * @param string $edition The edition being printed.
     * @return string[]
     */
    public static function kept_classic_styles($edition) {
        $kept = apply_filters('aat_edition_keep_classic_styles', self::KEPT_CLASSIC_STYLES, (string) $edition);
        $handles = array();
        foreach ((array) $kept as $handle) {
            if (is_string($handle) && $handle !== '') {
                $handles[] = $handle;
            }
        }
        return array_values(array_unique($handles));
    }

    /**
     * True for a classic Ledger stylesheet: any sheet served from the plugin
     * folder outside the edition folders, and the theme Oscars sheet the plugin
     * enqueues. A classic sheet added later needs no entry here.
     */
    private static function is_classic_style($handle, $styles) {
        if (!is_string($handle)) {
            return false;
        }
        if (in_array($handle, self::FOREIGN_CLASSIC_STYLES, true)) {
            return true;
        }
        if (!defined('AAT_PLUGIN_URL') || !isset($styles->registered[$handle])) {
            return false;
        }
        $src = $styles->registered[$handle]->src;
        return is_string($src) && strpos($src, AAT_PLUGIN_URL) === 0 && strpos($src, AAT_PLUGIN_URL . 'assets/css/edition-') !== 0;
    }

    /**
     * The handles of a print list that must not print on this edition response:
     * every classic Ledger sheet that is not kept, and every sheet that depends
     * on one of them (it is an addition to a sheet that is not on the page).
     * A kept sheet always stays.
     *
     * @param string[] $handles The print list.
     * @param string   $edition The edition being printed.
     * @return string[]
     */
    private static function dropped_styles($handles, $edition) {
        $styles = wp_styles();
        $kept = self::kept_classic_styles($edition);
        $verdicts = array();
        $drops = function ($handle) use (&$drops, &$verdicts, $styles, $kept) {
            if (!is_string($handle)) {
                return false;
            }
            if (isset($verdicts[$handle])) {
                return $verdicts[$handle];
            }
            $verdicts[$handle] = false; // Also ends a dependency loop.
            if (in_array($handle, $kept, true)) {
                return false;
            }
            if (self::is_classic_style($handle, $styles)) {
                $verdicts[$handle] = true;
            } elseif (isset($styles->registered[$handle])) {
                foreach ((array) $styles->registered[$handle]->deps as $dependency) {
                    if ($drops($dependency)) {
                        $verdicts[$handle] = true;
                        break;
                    }
                }
            }
            return $verdicts[$handle];
        };
        return array_values(array_filter((array) $handles, $drops));
    }

    /**
     * print_styles_array: take the classic Ledger sheets out of what WordPress is
     * about to print. The queue itself is not changed, so when the theme falls
     * back to its classic shell the classic sheets print again, in their order.
     *
     * @param mixed $handles The handles WordPress is about to print, dependencies resolved.
     * @return mixed
     */
    public static function print_styles($handles) {
        if (!is_array($handles) || !$handles) {
            return $handles;
        }
        $edition = self::response_edition();
        if ($edition === 'classic') {
            return $handles;
        }
        $dropped = self::dropped_styles($handles, $edition);
        return $dropped ? array_values(array_diff($handles, $dropped)) : $handles;
    }

    /**
     * wp_print_styles and wp_print_footer_scripts: put the edition sheets in the
     * queue wherever a classic Ledger sheet is on the page, and take them out
     * again on a classic response. One rule covers the Ledger routes, the
     * Explorer and a page that prints a Ledger shortcode. The shared sheet comes
     * first, then the kind sheets of the page (kind_sheets()), in the order of
     * SHEET_ORDER. A kind sheet that is not on disk does not print.
     */
    public static function sync_styles() {
        if (!function_exists('wp_styles')) {
            return;
        }
        $styles = wp_styles();
        $edition = self::response_edition();
        $classic = $edition !== 'classic' ? self::classic_styles_on_page($styles) : array();

        if (!$classic) {
            // A classic response, or an edition page with no Ledger content.
            foreach (array_merge(self::SHEET_ORDER, array(self::LEDGER_HANDLE)) as $handle) {
                if (in_array($handle, (array) $styles->queue, true)) {
                    wp_dequeue_style($handle);
                }
            }
            return;
        }

        // The sheets join the queue here, at print time, so they print after every
        // sheet that was enqueued: the kept classic sheets included. The token
        // sheet is a real dependency, wherever the theme put it in the queue.
        $tokens = wp_style_is('lunara-edition-base', 'registered') ? array('lunara-edition-base') : array();
        if (!self::enqueue_sheet(self::LEDGER_HANDLE, $edition, $tokens)) {
            return;
        }
        $kinds = self::kind_sheets($classic, self::route());
        foreach (self::SHEET_ORDER as $handle) {
            if (in_array($handle, $kinds, true)) {
                self::enqueue_sheet($handle, $edition, array(self::LEDGER_HANDLE));
            } elseif (in_array($handle, (array) $styles->queue, true)) {
                // A kind sheet of an earlier print pass that this page does not take.
                wp_dequeue_style($handle);
            }
        }
    }

    /**
     * The sheet plan: the edition kind sheets for a page, from the classic
     * Ledger sheets on it and from the Ledger route.
     *
     * - Each classic kind sheet gives its edition sheet (KIND_SHEETS), or the
     *   sheet of the route when the kind is split by route (ROUTE_SHEETS).
     * - A page with the classic base sheet and no classic kind sheet is the
     *   landing view. It gives LANDING_SHEET.
     *
     * @param string[] $classic The classic Ledger sheets on the page.
     * @param string   $route   The Ledger route (route()).
     * @return string[] Edition handles, in no particular order.
     */
    public static function kind_sheets($classic, $route) {
        $classic = (array) $classic;
        $route = (string) $route;
        $sheets = array();
        foreach (self::KIND_SHEETS as $classic_handle => $handle) {
            if (!in_array($classic_handle, $classic, true)) {
                continue;
            }
            if (isset(self::ROUTE_SHEETS[$classic_handle][$route])) {
                $handle = self::ROUTE_SHEETS[$classic_handle][$route];
            }
            $sheets[] = $handle;
        }
        if (!$sheets && in_array(self::BASE_CLASSIC, $classic, true)) {
            $sheets[] = self::LANDING_SHEET;
        }
        return array_values(array_unique($sheets));
    }

    /**
     * The classic Ledger sheets this page would print: the queued ones and the
     * ones a queued sheet depends on. It is the set print_styles() takes out, so
     * a classic sheet is never left out without its edition sheet.
     *
     * @param object $styles The stylesheet registry.
     * @return string[]
     */
    private static function classic_styles_on_page($styles) {
        $seen = array();
        $classic = array();
        $walk = function ($handles) use (&$walk, &$seen, &$classic, $styles) {
            foreach ((array) $handles as $handle) {
                if (!is_string($handle) || isset($seen[$handle])) {
                    continue;
                }
                $seen[$handle] = true;
                if (self::is_classic_style($handle, $styles)) {
                    $classic[] = $handle;
                }
                if (isset($styles->registered[$handle])) {
                    $walk($styles->registered[$handle]->deps);
                }
            }
        };
        $walk($styles->queue);
        return $classic;
    }

    private static function enqueue_sheet($handle, $edition, $deps) {
        $relative = 'assets/css/edition-' . $edition . '/' . $handle . '.css';
        $file = self::dir() . $relative;
        if (!defined('AAT_PLUGIN_URL') || !is_file($file)) {
            return false;
        }
        wp_enqueue_style($handle, AAT_PLUGIN_URL . $relative, $deps, (string) filemtime($file));
        return true;
    }

    /**
     * body_class: "aat-edition-<edition>" when the edition Ledger sheet is on
     * this page, so the class and the sheet always agree.
     *
     * @param mixed $classes Body classes.
     * @return mixed
     */
    public static function body_class($classes) {
        if (!is_array($classes) || !function_exists('wp_styles')) {
            return $classes;
        }
        $edition = self::response_edition();
        if ($edition !== 'classic' && in_array(self::LEDGER_HANDLE, (array) wp_styles()->queue, true)) {
            $classes[] = 'aat-edition-' . $edition;
        }
        return $classes;
    }
}
