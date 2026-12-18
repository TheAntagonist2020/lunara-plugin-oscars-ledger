<?php
/**
 * Editions (includes/class-aat-edition.php): the plugin side of the theme's
 * edition contract, against the real class.
 *
 * Run: php tests/edition-contract-runtime.php
 *
 * WordPress is reduced to the parts the class touches: the hook functions, and
 * a stylesheet registry that resolves dependencies and prints the way
 * WP_Styles does (dependencies first, a handle with a missing dependency does
 * not print, the filter print_styles_array sees the resolved list). The theme
 * is reduced to its side of the contract: the answer to aat_public_edition
 * (the resolved edition before the router, the edition of the shell after it)
 * and the router's question lunara_edition_plugin_template.
 *
 * What must hold:
 *   1. The reader answers "classic" unless the theme names a supported edition
 *      and the edition stylesheet is on disk. It keeps no memo.
 *   2. The router gets "ledger" for the plugin's own public templates, whatever
 *      another listener answered before, and for no other template.
 *   3. A classic response prints what it printed before editions existed.
 *   4. An edition response prints the edition sheets in place of the classic
 *      Ledger sheets: the shared sheet, then the sheet of each route kind that
 *      is on the page. The hub kind is split by route: a ceremony or category
 *      page takes the ceremony sheet, every other hub page the hub sheet. The
 *      landing view (the base sheet alone) takes the hub sheet too. It keeps
 *      the kept list and carries the body class.
 *   5. When the theme falls back to its classic shell, the second head is the
 *      classic head.
 *
 * The page checks run against a copy of the plugin folder with a known set of
 * edition stylesheets, so they do not depend on which kind sheets the real
 * folder holds today.
 */

define('ABSPATH', __DIR__ . '/');
define('AAT_PLUGIN_URL', 'https://example.test/wp-content/plugins/ledger/');
define('EDITION_THEME_URL', 'https://example.test/wp-content/themes/film/');

$root = dirname(__DIR__);
$checks = 0;
function ed_assert($ok, $message) {
    global $checks;
    ++$checks;
    if (!$ok) {
        fwrite(STDERR, "FAIL: $message\n");
        exit(1);
    }
}

// ---- Hooks ----------------------------------------------------------------------
$GLOBALS['ed_hooks'] = array();
$GLOBALS['ed_did'] = array();
function add_filter($hook, $callback, $priority = 10, $args = 1) { $GLOBALS['ed_hooks'][$hook][$priority][] = array($callback, $args); return true; }
function add_action($hook, $callback, $priority = 10, $args = 1) { return add_filter($hook, $callback, $priority, $args); }
function remove_all_filters($hook) { unset($GLOBALS['ed_hooks'][$hook]); }
function apply_filters($hook, $value, ...$more) {
    if (empty($GLOBALS['ed_hooks'][$hook])) {
        return $value;
    }
    ksort($GLOBALS['ed_hooks'][$hook]);
    foreach ($GLOBALS['ed_hooks'][$hook] as $entries) {
        foreach ($entries as $entry) {
            $value = call_user_func_array($entry[0], array_slice(array_merge(array($value), $more), 0, $entry[1]));
        }
    }
    return $value;
}
function do_action($hook, ...$args) {
    $GLOBALS['ed_did'][$hook] = ($GLOBALS['ed_did'][$hook] ?? 0) + 1;
    if (empty($GLOBALS['ed_hooks'][$hook])) {
        return;
    }
    ksort($GLOBALS['ed_hooks'][$hook]);
    foreach ($GLOBALS['ed_hooks'][$hook] as $entries) {
        foreach ($entries as $entry) {
            call_user_func_array($entry[0], array_slice($args, 0, $entry[1]));
        }
    }
}
function did_action($hook) { return $GLOBALS['ed_did'][$hook] ?? 0; }
function has_filter($hook) { return !empty($GLOBALS['ed_hooks'][$hook]); }
$GLOBALS['ed_is_admin'] = false;
function is_admin() { return $GLOBALS['ed_is_admin']; }
// The query vars of the request: aat_hub, aat_entity, aat_explore.
$GLOBALS['ed_query'] = array();
function get_query_var($name, $default = '') { return $GLOBALS['ed_query'][$name] ?? $default; }

// ---- Stylesheets: WP_Styles, reduced --------------------------------------------
class Edition_Test_Styles {
    public $registered = array();
    public $queue = array();
    public $done = array();
    private $to_do = array();

    public function add($handle, $src, $deps = array(), $ver = false) {
        if (isset($this->registered[$handle])) {
            return false;
        }
        $this->registered[$handle] = (object) array('handle' => $handle, 'src' => $src, 'deps' => (array) $deps, 'ver' => $ver);
        return true;
    }

    // WP_Dependencies::all_deps().
    private function all_deps($handles, $recursion = false) {
        foreach ((array) $handles as $handle) {
            if (in_array($handle, $this->done, true) || in_array($handle, $this->to_do, true)) {
                continue;
            }
            $ok = isset($this->registered[$handle])
                && !array_diff($this->registered[$handle]->deps, array_keys($this->registered))
                && (!$this->registered[$handle]->deps || $this->all_deps($this->registered[$handle]->deps, true));
            if (!$ok) {
                if ($recursion) {
                    return false;
                }
                continue;
            }
            $this->to_do[] = $handle;
        }
        return true;
    }

    /** WP_Styles::do_items(): what one print pass (the head, or the footer) writes. */
    public function print_pass() {
        $this->to_do = array();
        $this->all_deps($this->queue);
        $this->to_do = apply_filters('print_styles_array', $this->to_do);
        $printed = array();
        foreach ($this->to_do as $handle) {
            if (!in_array($handle, $this->done, true) && isset($this->registered[$handle])) {
                $this->done[] = $handle;
                $printed[] = $handle;
            }
        }
        return $printed;
    }
}
function wp_styles() { return $GLOBALS['ed_styles']; }
function wp_enqueue_style($handle, $src = '', $deps = array(), $ver = false) {
    $styles = wp_styles();
    if ($src) {
        $styles->add($handle, $src, $deps, $ver);
    }
    if (isset($styles->registered[$handle]) && !in_array($handle, $styles->queue, true)) {
        $styles->queue[] = $handle;
    }
}
function wp_dequeue_style($handle) { $styles = wp_styles(); $styles->queue = array_values(array_diff($styles->queue, array($handle))); }
function wp_style_is($handle, $list = 'enqueued') {
    $styles = wp_styles();
    if ($list === 'registered') {
        return isset($styles->registered[$handle]);
    }
    return in_array($handle, $list === 'done' ? $styles->done : $styles->queue, true);
}

// ---- The theme side of the contract ---------------------------------------------
// 'resolved' is the edition of the request. After the router, 'shell' is the
// edition of the shell this response uses ('' = the classic shell).
$GLOBALS['ed_theme'] = array('resolved' => 'classic', 'routed' => false, 'shell' => '');
function ed_theme_answer() {
    $theme = $GLOBALS['ed_theme'];
    if ($theme['routed']) {
        return $theme['shell'] !== '' ? $theme['shell'] : 'classic';
    }
    return $theme['resolved'];
}
function ed_theme_router($template) {
    $edition = $GLOBALS['ed_theme']['resolved'];
    if ($edition !== 'classic') {
        $answer = apply_filters('lunara_edition_plugin_template', false, $template, $edition);
        if ($answer === true || (is_string($answer) && $answer !== '')) {
            $GLOBALS['ed_theme']['shell'] = $edition;
        }
    }
    $GLOBALS['ed_theme']['routed'] = true;
}

require $root . '/includes/class-aat-edition.php';
AAT_Edition::init();

$templates = array(
    'title, name and company pages' => $root . '/templates/entity-page.php',
    'ceremony, category and index pages' => $root . '/templates/hub-page.php',
    'the Explorer' => $root . '/templates/explorer-page.php',
);

/**
 * A copy of the plugin folder: its three page templates, and the named
 * stylesheets in assets/css/edition-2027/. Removed when the test ends.
 */
function ed_fixture($name, $templates, $sheets) {
    $dir = sys_get_temp_dir() . '/aat-edition-test-' . getmypid() . '-' . $name . '/';
    mkdir($dir . 'templates', 0777, true);
    foreach ($templates as $file) {
        copy($file, $dir . 'templates/' . basename($file));
    }
    if ($sheets) {
        mkdir($dir . 'assets/css/edition-2027', 0777, true);
        foreach ($sheets as $sheet) {
            file_put_contents($dir . 'assets/css/edition-2027/' . $sheet . '.css', "/* test */\n");
        }
    }
    register_shutdown_function(function () use ($dir) {
        foreach (array_merge(glob($dir . 'templates/*') ?: array(), glob($dir . 'assets/css/edition-2027/*') ?: array()) as $file) {
            @unlink($file);
        }
        foreach (array('templates', 'assets/css/edition-2027', 'assets/css', 'assets', '') as $sub) {
            @rmdir($dir . $sub);
        }
    });
    return $dir;
}
$kind_sheets = array('aat-edition-hub', 'aat-edition-ceremony', 'aat-edition-profile', 'aat-edition-table', 'aat-edition-ballot', 'aat-edition-explorer');
$bare = ed_fixture('bare', $templates, array());                                                       // No edition stylesheet.
$shared_only = ed_fixture('shared', $templates, array('aat-edition-ledger'));                          // The shared sheet, no kind sheet.
$full = ed_fixture('full', $templates, array_merge(array('aat-edition-ledger'), $kind_sheets));       // The shared sheet and every kind sheet.

// ---- 1. The reader --------------------------------------------------------------
ed_assert(AAT_Edition::current() === 'classic' && AAT_Edition::answer() === 'classic', 'With no theme answer (an old theme, or none) the edition is classic.');
ed_assert(AAT_Edition::theme_answers() === false, 'A theme that does not answer takes no part in the contract.');
add_filter('aat_public_edition', 'ed_theme_answer');
ed_assert(AAT_Edition::theme_answers() === true, 'A theme that answers takes part in the contract.');
ed_assert(AAT_Edition::current() === 'classic', 'A theme that answers classic gives classic.');
$GLOBALS['ed_theme']['resolved'] = '2027';
ed_assert(AAT_Edition::current() === '2027' && AAT_Edition::answer() === '2027', 'A theme that answers 2027 gives 2027: the plugin ships that stylesheet.');
foreach (array('2031', '', 'CLASSIC', ' 2027', true, 2027, null, array('2027')) as $answer) {
    $GLOBALS['ed_theme']['resolved'] = $answer;
    ed_assert(AAT_Edition::current() === 'classic', 'An answer that is not a supported edition name reads as classic: ' . var_export($answer, true));
}
$GLOBALS['ed_theme']['resolved'] = '2031';
ed_assert(AAT_Edition::answer() === '2031' && AAT_Edition::current() === 'classic', 'The answer of the theme stays known when the plugin has no styles for it: the styles are classic, the answer is the edition.');
foreach (array('', true, 2027, null, array('2027')) as $answer) {
    $GLOBALS['ed_theme']['resolved'] = $answer;
    ed_assert(AAT_Edition::answer() === 'classic', 'An answer that is not a name reads as classic: ' . var_export($answer, true));
}
$GLOBALS['ed_theme'] = array('resolved' => '2027', 'routed' => false, 'shell' => '');
$before_router = AAT_Edition::current();
$GLOBALS['ed_theme']['routed'] = true; // The router ran and this response keeps the classic shell.
ed_assert($before_router === '2027' && AAT_Edition::current() === 'classic', 'The reader keeps no memo: the answer after the router replaces the answer before it.');
$GLOBALS['ed_theme']['shell'] = '2027';
ed_assert(AAT_Edition::current() === '2027', 'After the router, an edition shell reads as that edition.');
AAT_Edition::$test_dir = $bare;
ed_assert(AAT_Edition::current() === 'classic' && AAT_Edition::answer() === '2027', 'When the edition stylesheet is not on disk, the styles are classic, whatever the theme answers.');
AAT_Edition::$test_dir = null;

// The theme reports a failed edition shell with an action.
ed_assert(AAT_Edition::shell_failed() === false, 'No shell failure is reported on a normal response.');
do_action('lunara_edition_route_started', 'ledger', '2027');
ed_assert(AAT_Edition::shell_failed() === false, 'A theme action that reports no failure does not count.');
foreach (array('lunara_edition_fail_open', 'lunara_edition_degraded') as $action) {
    $GLOBALS['ed_did'] = array();
    do_action($action, 'header.php failed');
    ed_assert(AAT_Edition::shell_failed() === true, 'The theme action ' . $action . ' reports a failed edition shell.');
}
$GLOBALS['ed_did'] = array();

// ---- 2. The answer to the theme router ------------------------------------------
foreach ($templates as $label => $file) {
    ed_assert(is_file($file) && AAT_Edition::plugin_template(false, $file, '2027') === 'ledger', 'The router gets "ledger" for ' . $label . '.');
}
ed_assert(AAT_Edition::plugin_template(false, $root . '/includes/../templates/hub-page.php', '2027') === 'ledger', 'A path that resolves to a plugin template counts as that template.');
ed_assert(apply_filters('lunara_edition_plugin_template', false, $templates['the Explorer'], '2027') === 'ledger', 'The answer is hooked to the theme filter with its three arguments.');
foreach (array($bare . 'templates/entity-page.php', $root . '/templates/table-display.php', $root . '/templates/ballot.php', $root . '/templates/admin-page.php', $root . '/templates/no-such-file.php', $root . '/templates', '', null, array()) as $foreign) {
    ed_assert(AAT_Edition::plugin_template(false, $foreign, '2027') === false, 'A template that is not a public page template of this plugin gets no answer: ' . (is_string($foreign) ? ($foreign === '' ? '(empty)' : basename(dirname($foreign)) . '/' . basename($foreign)) : gettype($foreign)));
}
foreach (array('classic', '2031', '', null, 2027) as $edition) {
    ed_assert(AAT_Edition::plugin_template(false, $templates['the Explorer'], $edition) === false, 'An edition the plugin has no styles for gets no answer: ' . var_export($edition, true));
}
foreach (array(true, 'another-plugin') as $earlier) {
    foreach ($templates as $label => $file) {
        ed_assert(AAT_Edition::plugin_template($earlier, $file, '2027') === 'ledger', 'The plugin owns its template: the router gets "ledger" for ' . $label . ' also after another listener answered ' . var_export($earlier, true) . '.');
    }
    ed_assert(AAT_Edition::plugin_template($earlier, $root . '/templates/table-display.php', '2027') === $earlier, 'An earlier answer is passed on unchanged for a template that is not a public page template of this plugin.');
    ed_assert(AAT_Edition::plugin_template($earlier, $templates['the Explorer'], '2031') === $earlier, 'An earlier answer is passed on unchanged for an edition the plugin has no styles for.');
}
ed_assert(AAT_Edition::plugin_template(null, $templates['the Explorer'], 'classic') === null, 'A value the plugin does not answer goes back exactly as it came.');
AAT_Edition::$test_dir = $bare;
ed_assert(AAT_Edition::plugin_template(false, $bare . 'templates/entity-page.php', '2027') === false, 'With the edition stylesheet missing, the router gets no answer and the page stays classic.');
ed_assert(AAT_Edition::plugin_template(true, $bare . 'templates/entity-page.php', '2027') === true, 'With the edition stylesheet missing, an earlier answer is passed on unchanged.');
AAT_Edition::$test_dir = $shared_only;
ed_assert(AAT_Edition::plugin_template(false, $shared_only . 'templates/entity-page.php', '2027') === 'ledger', 'The shared stylesheet on disk is all that was missing.');

// ---- 3-5. One page, as WordPress runs it ----------------------------------------
// From here the plugin folder is the copy with the shared sheet and every kind sheet.
AAT_Edition::$test_dir = $full;
$templates = array(
    'title, name and company pages' => $full . 'templates/entity-page.php',
    'ceremony, category and index pages' => $full . 'templates/hub-page.php',
    'the Explorer' => $full . 'templates/explorer-page.php',
);
$plugin = AAT_PLUGIN_URL . 'assets/css/';
$routes = array(
    'film' => array(
        'template' => $templates['title, name and company pages'],
        'query' => array('aat_entity' => 'title', 'aat_entity_id' => 'tt0000001'),
        'body' => array('aat-shell-page', 'aat-shell-entity'),
        'styles' => array(
            array('aat-styles', $plugin . 'ledger-base.css', array()),
            array('aat-profile-styles', $plugin . 'ledger-profile.css', array('aat-styles')),
            array('lunara-oscars-theme', EDITION_THEME_URL . 'assets/css/oscars.css', array('aat-styles', 'aat-profile-styles')),
            array('theme-shell', EDITION_THEME_URL . 'shell.css', array()),
            array('aat-ledger-motion', $plugin . 'ledger-motion.css', array()),
        ),
    ),
    'ceremony table view' => array(
        'template' => $templates['ceremony, category and index pages'],
        'query' => array('aat_hub' => 'ceremony', 'aat_hub_id' => '98'),
        'body' => array('aat-shell-page', 'aat-shell-hub'),
        'styles' => array(
            array('datatables-css', 'https://cdn.example/dataTables.css', array()),
            array('datatables-responsive-css', 'https://cdn.example/responsive.css', array('datatables-css')),
            array('aat-styles', $plugin . 'ledger-base.css', array()),
            array('aat-hub-styles', $plugin . 'ledger-hub.css', array('aat-styles')),
            array('aat-table-styles', $plugin . 'ledger-table.css', array('aat-styles', 'aat-hub-styles')),
            array('lunara-oscars-theme', EDITION_THEME_URL . 'assets/css/oscars.css', array('aat-styles', 'aat-hub-styles', 'aat-table-styles')),
            array('aat-ceremony-dossier', $plugin . 'ceremony-dossier.css', array('aat-styles', 'aat-hub-styles')),
            array('aat-hub-polish', $plugin . 'hub-polish.css', array('aat-ceremony-dossier')),
            array('theme-shell', EDITION_THEME_URL . 'shell.css', array()),
        ),
    ),
    'explorer' => array(
        'template' => $templates['the Explorer'],
        'query' => array('aat_explore' => '1'),
        'body' => array('aat-shell-page', 'aat-shell-explorer'),
        'styles' => array(
            array('aat-ledger-explorer', $plugin . 'ledger-explorer.css', array()),
            array('theme-shell', EDITION_THEME_URL . 'shell.css', array()),
        ),
    ),
    // A theme page whose content prints the ballot shortcode.
    'ballot page' => array(
        'template' => '/themes/film/page.php',
        'theme_template' => true,
        'body' => array('page'),
        'styles' => array(
            array('aat-styles', $plugin . 'ledger-base.css', array()),
            array('aat-ballot-styles', $plugin . 'ballot.css', array('aat-styles')),
            array('theme-shell', EDITION_THEME_URL . 'shell.css', array()),
        ),
    ),
    // A theme page whose content prints [academy_awards] in its full layout: the landing view (the Ledger hub).
    'landing page' => array(
        'template' => '/themes/film/page.php',
        'theme_template' => true,
        'body' => array('page'),
        'styles' => array(
            array('aat-styles', $plugin . 'ledger-base.css', array()),
            array('lunara-oscars-theme', EDITION_THEME_URL . 'assets/css/oscars.css', array('aat-styles')),
            array('theme-shell', EDITION_THEME_URL . 'shell.css', array()),
        ),
    ),
    // A theme page whose content prints an Awards Tracker.
    'tracker page' => array(
        'template' => '/themes/film/page.php',
        'theme_template' => true,
        'body' => array('page'),
        'styles' => array(
            array('aat-styles', $plugin . 'ledger-base.css', array()),
            array('aat-table-styles', $plugin . 'ledger-table.css', array('aat-styles')),
            array('theme-shell', EDITION_THEME_URL . 'shell.css', array()),
        ),
    ),
    // A theme page with nothing of the Ledger on it.
    'review' => array(
        'template' => '/themes/film/single-review.php',
        'theme_template' => true,
        'body' => array('single-review'),
        'styles' => array(
            array('theme-shell', EDITION_THEME_URL . 'shell.css', array()),
        ),
    ),
);

// The hub template serves five routes with the same classic sheets, and the
// ceremony route adds two of its own. The query var aat_hub names the route.
$hub_route = function ($hub, $extra = array()) use ($templates, $plugin) {
    return array(
        'template' => $templates['ceremony, category and index pages'],
        'query' => array('aat_hub' => $hub),
        'body' => array('aat-shell-page', 'aat-shell-hub'),
        'styles' => array_merge(array(
            array('aat-styles', $plugin . 'ledger-base.css', array()),
            array('aat-hub-styles', $plugin . 'ledger-hub.css', array('aat-styles')),
            array('lunara-oscars-theme', EDITION_THEME_URL . 'assets/css/oscars.css', array('aat-styles', 'aat-hub-styles')),
        ), $extra, array(
            array('aat-hub-polish', $plugin . 'hub-polish.css', $extra ? array('aat-ceremony-dossier') : array('aat-styles', 'aat-hub-styles')),
            array('theme-shell', EDITION_THEME_URL . 'shell.css', array()),
        )),
    );
};
$routes['ceremony'] = $hub_route('ceremony', array(array('aat-ceremony-dossier', $plugin . 'ceremony-dossier.css', array('aat-styles', 'aat-hub-styles'))));
foreach (array('category', 'ceremonies', 'categories', 'about') as $hub) {
    $routes[$hub] = $hub_route($hub);
}
$routes['person'] = array_merge($routes['film'], array('query' => array('aat_entity' => 'name', 'aat_entity_id' => 'nm0000001')));
$routes['company'] = array(
    'template' => $templates['title, name and company pages'],
    'query' => array('aat_entity' => 'company', 'aat_entity_id' => 'co0000001'),
    'body' => array('aat-shell-page', 'aat-shell-entity'),
    'styles' => array(
        array('aat-styles', $plugin . 'ledger-base.css', array()),
        array('aat-profile-styles', $plugin . 'ledger-profile.css', array('aat-styles')),
        array('lunara-oscars-theme', EDITION_THEME_URL . 'assets/css/oscars.css', array('aat-styles', 'aat-profile-styles')),
        array('theme-shell', EDITION_THEME_URL . 'shell.css', array()),
    ),
);

/**
 * Run one request up to the end of its head: template_redirect, the router,
 * the enqueues, the print-time hook, the head print and the body classes.
 */
function ed_page($route, $resolved, $extra_styles = array()) {
    $GLOBALS['ed_styles'] = new Edition_Test_Styles();
    $GLOBALS['ed_did'] = array();
    $GLOBALS['ed_query'] = $route['query'] ?? array();
    $GLOBALS['ed_theme'] = array('resolved' => $resolved, 'routed' => false, 'shell' => '');
    do_action('template_redirect');
    if (!empty($route['theme_template'])) {
        // The theme has an edition file for its own templates in this fixture.
        $GLOBALS['ed_theme']['shell'] = $resolved !== 'classic' ? $resolved : '';
        $GLOBALS['ed_theme']['routed'] = true;
    } else {
        ed_theme_router($route['template']);
    }
    foreach ($route['registered'] ?? array() as $style) {
        wp_styles()->add($style[0], $style[1], $style[2], '1'); // Registered, not enqueued.
    }
    foreach (array_merge($route['styles'], $extra_styles) as $style) {
        wp_enqueue_style($style[0], $style[1], $style[2], '1');
    }
    if ($GLOBALS['ed_theme']['shell'] !== '') {
        wp_enqueue_style('lunara-edition-base', EDITION_THEME_URL . 'assets/css/lunara-edition-base.css', array(), '1');
    }
    return ed_head($route);
}
function ed_head($route) {
    do_action('wp_print_styles');
    $printed = wp_styles()->print_pass();
    return array('printed' => $printed, 'body' => apply_filters('body_class', $route['body']));
}
function ed_footer() {
    do_action('wp_print_footer_scripts');
    return wp_styles()->print_pass();
}
$handles_of = function ($route) {
    return array_map(function ($style) { return $style[0]; }, $route['styles']);
};

// 3. Classic responses.
foreach ($routes as $name => $route) {
    $page = ed_page($route, 'classic');
    ed_assert($page['printed'] === $handles_of($route) && $page['body'] === $route['body'] && ed_footer() === array(), 'A classic response is untouched: ' . $name . '.');
}
// A theme that does not know editions: it never asks the router and never answers the reader.
remove_all_filters('aat_public_edition');
foreach ($routes as $name => $route) {
    $page = ed_page($route, 'classic');
    ed_assert($page['printed'] === $handles_of($route) && $page['body'] === $route['body'], 'With a theme that does not know editions, every page is the classic page: ' . $name . '.');
}
add_filter('aat_public_edition', 'ed_theme_answer');

// 4. Edition responses.
$page = ed_page($routes['film'], '2027');
ed_assert($page['printed'] === array('theme-shell', 'aat-ledger-motion', 'lunara-edition-base', 'aat-edition-ledger', 'aat-edition-profile'), 'An edition film page drops the classic Ledger sheets and the theme Oscars sheet, keeps the motion sheet and prints the shared edition sheet after the token sheet, then the profile sheet. Printed: ' . implode(' ', $page['printed']));
ed_assert($page['body'] === array('aat-shell-page', 'aat-shell-entity', 'aat-edition-2027'), 'An edition Ledger page carries the body class aat-edition-2027 and keeps its other classes.');
foreach (array('aat-edition-ledger', 'aat-edition-profile') as $handle) {
    $sheet = wp_styles()->registered[$handle];
    $file = $full . 'assets/css/edition-2027/' . $handle . '.css';
    ed_assert($sheet->src === AAT_PLUGIN_URL . 'assets/css/edition-2027/' . $handle . '.css' && $sheet->ver === (string) filemtime($file), 'The sheet ' . $handle . ' is served from the edition folder and its version moves with the file.');
}
ed_assert(ed_footer() === array(), 'Nothing more prints in the footer of that page.');

$page = ed_page($routes['ceremony table view'], '2027');
ed_assert($page['printed'] === array('datatables-css', 'datatables-responsive-css', 'theme-shell', 'lunara-edition-base', 'aat-edition-ledger', 'aat-edition-ceremony', 'aat-edition-table'), 'An edition ceremony table keeps the vendor table sheets and replaces every Ledger layout sheet: the shared sheet, the ceremony sheet, then the table sheet. Printed: ' . implode(' ', $page['printed']));

$page = ed_page($routes['explorer'], '2027');
ed_assert($page['printed'] === array('aat-ledger-explorer', 'theme-shell', 'lunara-edition-base', 'aat-edition-ledger', 'aat-edition-explorer'), 'The edition Explorer keeps its classic sheet and prints the shared edition sheet, then the edition Explorer sheet, after it. Printed: ' . implode(' ', $page['printed']));
ed_assert(in_array('aat-edition-2027', $page['body'], true), 'The edition Explorer carries the body class.');

$page = ed_page($routes['ballot page'], '2027');
ed_assert($page['printed'] === array('theme-shell', 'lunara-edition-base', 'aat-edition-ledger', 'aat-edition-ballot') && in_array('aat-edition-2027', $page['body'], true), 'An edition theme page that prints a Ledger shortcode gets the same replacement: the shared sheet and the ballot sheet. Printed: ' . implode(' ', $page['printed']));
$page = ed_page($routes['review'], '2027');
ed_assert($page['printed'] === array('theme-shell', 'lunara-edition-base') && $page['body'] === array('single-review'), 'An edition page with nothing of the Ledger on it gets no Ledger sheet and no Ledger body class.');

// A route loads the kind sheet it uses, and no other. The hub kind is split by
// route: the ceremony and category pages take the ceremony sheet, the index and
// about pages the hub sheet. The landing view takes the hub sheet.
$kinds_on = array(
    'film' => array('aat-edition-profile'),
    'person' => array('aat-edition-profile'),
    'company' => array('aat-edition-profile'),
    'ceremony' => array('aat-edition-ceremony'),
    'category' => array('aat-edition-ceremony'),
    'ceremonies' => array('aat-edition-hub'),
    'categories' => array('aat-edition-hub'),
    'about' => array('aat-edition-hub'),
    'ceremony table view' => array('aat-edition-ceremony', 'aat-edition-table'),
    'explorer' => array('aat-edition-explorer'),
    'ballot page' => array('aat-edition-ballot'),
    'tracker page' => array('aat-edition-table'),
    'landing page' => array('aat-edition-hub'),
    'review' => array(),
);
foreach ($kinds_on as $name => $expected) {
    $page = ed_page($routes[$name], '2027');
    $printed = $page['printed'];
    ed_assert(array_values(array_intersect($printed, $kind_sheets)) === $expected, 'Each kind sheet prints only on the pages of its kind: ' . $name . ' prints ' . ($expected ? implode(' and ', $expected) : 'none') . '. Printed: ' . implode(' ', $printed));
    $ledger = array_search('aat-edition-ledger', $printed, true);
    ed_assert($expected === array() ? $ledger === false : ($ledger !== false && $ledger < array_search($expected[0], $printed, true)), 'The shared sheet prints before the kind sheets, and only on a page with Ledger content: ' . $name . '.');
    ed_assert(!array_filter($printed, function ($handle) use ($routes, $name) {
        return strpos($handle, 'aat-') === 0 && strpos($handle, 'aat-edition-') !== 0 && !in_array($handle, array('aat-ledger-motion', 'aat-ledger-explorer'), true);
    }), 'No classic Ledger layout sheet prints on an edition page: ' . $name . '.');
}

// The route reader and the plan behind those pages.
foreach (array(
    array(array('aat_hub' => 'ceremony'), 'ceremony'),
    array(array('aat_hub' => 'about'), 'about'),
    array(array('aat_entity' => 'name'), 'name'),
    array(array('aat_explore' => '1'), 'explore'),
    array(array(), ''),
    array(array('aat_hub' => array('ceremony')), ''),
    array(array('aat_hub' => 'Cere mony<'), 'ceremony'),
) as $case) {
    $GLOBALS['ed_query'] = $case[0];
    ed_assert(AAT_Edition::route() === $case[1], 'The route reader names the Ledger route from the query vars: ' . json_encode($case[0]) . ' is ' . var_export($case[1], true) . '.');
}
$GLOBALS['ed_query'] = array();
ed_assert(AAT_Edition::kind_sheets(array('aat-styles', 'aat-hub-styles'), 'ceremony') === array('aat-edition-ceremony'), 'The plan gives a ceremony page the ceremony sheet in place of the hub sheet.');
ed_assert(AAT_Edition::kind_sheets(array('aat-styles', 'aat-hub-styles'), 'no-such-route') === array('aat-edition-hub'), 'A hub page on a route the plan does not name takes the hub sheet.');
ed_assert(AAT_Edition::kind_sheets(array('aat-styles', 'aat-profile-styles'), 'ceremony') === array('aat-edition-profile'), 'The route changes only the kind it splits.');
ed_assert(AAT_Edition::kind_sheets(array('aat-styles'), '') === array('aat-edition-hub'), 'The base sheet alone is the landing view: it takes the hub sheet.');
ed_assert(AAT_Edition::kind_sheets(array('aat-styles', 'aat-ballot-styles'), '') === array('aat-edition-ballot'), 'The base sheet beside a kind sheet is not the landing view.');
ed_assert(AAT_Edition::kind_sheets(array('aat-ledger-motion'), 'name') === array() && AAT_Edition::kind_sheets(array(), '') === array(), 'A page without the base sheet and without a kind sheet takes no kind sheet.');
foreach (array_merge(array_values(AAT_Edition::KIND_SHEETS), array(AAT_Edition::LANDING_SHEET), ...array_values(array_map('array_values', AAT_Edition::ROUTE_SHEETS))) as $handle) {
    ed_assert(in_array($handle, AAT_Edition::SHEET_ORDER, true), 'Every sheet the plan can name has a place in the print order: ' . $handle . '.');
}
ed_assert(count(AAT_Edition::SHEET_ORDER) === count(array_unique(AAT_Edition::SHEET_ORDER)), 'The print order names each sheet one time.');

// The edition reader for templates follows the response, not the request.
ed_page($routes['ceremony'], '2027');
ed_assert(AAT_Edition::is_edition() === true, 'The template reader is true on an edition Ledger page.');
ed_assert(AAT_Edition::label('Category File', 'Category history') === 'Category history', 'A reader word is the edition word on an edition page.');
ed_assert(AAT_Edition::repeat_link_attrs("One Battle <em>after</em>\n Another & \"More\"") === ' tabindex="-1" aria-hidden="true" aria-label="One Battle after Another &amp; &quot;More&quot;"', 'In an edition a repeated link leaves the tab order and the accessibility tree, and keeps an escaped plain-text name.');
ed_assert(AAT_Edition::repeat_link_attrs('') === ' tabindex="-1" aria-hidden="true"', 'A repeated link without a name carries no empty label.');
ed_page($routes['ceremony'], 'classic');
ed_assert(AAT_Edition::is_edition() === false, 'The template reader is false on a classic page.');
ed_assert(AAT_Edition::label('Category File', 'Category history') === 'Category File', 'A reader word is the classic word on a classic page.');
ed_assert(AAT_Edition::repeat_link_attrs('One Battle after Another') === '', 'On a classic page a repeated link gets no attribute: the markup does not change.');
ed_assert(AAT_Edition::plate_mark('One Battle after Another') === 'OB' && AAT_Edition::plate_mark('  “Élodie” Bouchez') === 'ÉB' && AAT_Edition::plate_mark('F1') === 'F' && AAT_Edition::plate_mark('8½ Women') === '8W' && AAT_Edition::plate_mark(' — ') === '', 'A plate mark is the first letter of the first two words, in capitals.');
ed_page($routes['ceremony'], '2027');
$GLOBALS['ed_theme']['shell'] = '';
ed_assert(AAT_Edition::is_edition() === false, 'The template reader is false after the theme fell back to its classic shell.');
$GLOBALS['ed_did'] = array();
$GLOBALS['ed_theme'] = array('resolved' => '2027', 'routed' => false, 'shell' => '');
ed_assert(AAT_Edition::is_edition() === false, 'The template reader is false where no public template runs.');

// A kind sheet that is not on disk does not print. The shared sheet still does.
AAT_Edition::$test_dir = $shared_only;
foreach (array('film' => array('theme-shell', 'aat-ledger-motion', 'lunara-edition-base', 'aat-edition-ledger'), 'ceremony table view' => array('datatables-css', 'datatables-responsive-css', 'theme-shell', 'lunara-edition-base', 'aat-edition-ledger'), 'explorer' => array('aat-ledger-explorer', 'theme-shell', 'lunara-edition-base', 'aat-edition-ledger'), 'landing page' => array('theme-shell', 'lunara-edition-base', 'aat-edition-ledger')) as $name => $expected) {
    if (!empty($routes[$name]['theme_template'])) {
        $page = ed_page($routes[$name], '2027');
        ed_assert($page['printed'] === $expected && in_array('aat-edition-2027', $page['body'], true), 'With no kind sheet on disk the page prints the shared edition sheet alone: ' . $name . '. Printed: ' . implode(' ', $page['printed']));
        continue;
    }
    $template = $shared_only . 'templates/' . basename($routes[$name]['template']);
    $page = ed_page(array_merge($routes[$name], array('template' => $template)), '2027');
    ed_assert($page['printed'] === $expected && in_array('aat-edition-2027', $page['body'], true), 'With no kind sheet on disk the page prints the shared edition sheet alone: ' . $name . '. Printed: ' . implode(' ', $page['printed']));
}
AAT_Edition::$test_dir = $full;

// A classic Ledger sheet that is on the page only as a dependency of another sheet.
$addon = array('template' => '/themes/film/page.php', 'theme_template' => true, 'body' => array('page'),
    'registered' => array(
        array('aat-styles', $plugin . 'ledger-base.css', array()),
        array('aat-hub-styles', $plugin . 'ledger-hub.css', array('aat-styles')),
    ),
    'styles' => array(
        array('theme-shell', EDITION_THEME_URL . 'shell.css', array()),
        array('ledger-addon', 'https://example.test/addon.css', array('aat-hub-styles')),
    ),
);
ed_assert(ed_page($addon, 'classic')['printed'] === array('theme-shell', 'aat-styles', 'aat-hub-styles', 'ledger-addon'), 'On a classic response a sheet that depends on a Ledger sheet brings that sheet with it.');
$page = ed_page($addon, '2027');
ed_assert($page['printed'] === array('theme-shell', 'lunara-edition-base', 'aat-edition-ledger', 'aat-edition-hub') && in_array('aat-edition-2027', $page['body'], true), 'On an edition response those classic sheets are replaced too: no classic Ledger sheet is left out without its edition sheet. Printed: ' . implode(' ', $page['printed']));

// The theme can give its own sheet the last word: it names a plugin edition sheet as a dependency.
$page = ed_page($routes['explorer'], '2027', array(array('theme-ledger-route', EDITION_THEME_URL . 'ledger-route.css', array('aat-edition-explorer'))));
ed_assert($page['printed'] === array('aat-ledger-explorer', 'theme-shell', 'lunara-edition-base', 'aat-edition-ledger', 'aat-edition-explorer', 'theme-ledger-route'), 'A theme sheet that depends on the edition Explorer sheet prints after both edition sheets, in their order. Printed: ' . implode(' ', $page['printed']));

// A stylesheet that another plugin or the theme hangs on a classic Ledger sheet.
$page = ed_page($routes['film'], '2027', array(
    array('ledger-addon', 'https://example.test/addon.css', array('aat-profile-styles')),
    array('motion-addon', 'https://example.test/motion-addon.css', array('aat-ledger-motion')),
    array('unrelated', 'https://example.test/unrelated.css', array()),
));
ed_assert(!in_array('ledger-addon', $page['printed'], true) && in_array('motion-addon', $page['printed'], true) && in_array('unrelated', $page['printed'], true), 'A sheet that depends on a dropped classic sheet goes with it; one that depends on a kept sheet, or on nothing, stays.');

// The kept list is a filter, and it is exact.
$seen = array();
add_filter('aat_edition_keep_classic_styles', function ($kept, $edition) use (&$seen) {
    $seen[] = array($kept, $edition);
    return array('aat-profile-styles');
}, 10, 2);
$page = ed_page($routes['film'], '2027');
ed_assert($seen && $seen[0] === array(array('aat-ledger-motion', 'aat-ledger-explorer'), '2027'), 'The kept-list filter receives the default kept handles and the edition.');
ed_assert($page['printed'] === array('aat-profile-styles', 'theme-shell', 'lunara-edition-base', 'aat-edition-ledger', 'aat-edition-profile'), 'The filtered kept list decides: a sheet added to it prints, without its classic dependencies, and a sheet taken off it does not. Printed: ' . implode(' ', $page['printed']));
remove_all_filters('aat_edition_keep_classic_styles');
// The theme's classic Oscars sheet is classic by name: it goes even when the sheet it depends on stays.
$portal = array('template' => '/themes/film/page-oscars.php', 'theme_template' => true, 'body' => array('page'), 'styles' => array(
    array('aat-styles', $plugin . 'ledger-base.css', array()),
    array('lunara-oscars-theme', EDITION_THEME_URL . 'assets/css/oscars.css', array('aat-styles')),
));
add_filter('aat_edition_keep_classic_styles', function ($kept) { $kept[] = 'aat-styles'; return $kept; });
ed_assert(ed_page($portal, '2027')['printed'] === array('aat-styles', 'lunara-edition-base', 'aat-edition-ledger', 'aat-edition-hub'), 'The theme Oscars sheet is dropped by name, also when every sheet it depends on is kept.');
add_filter('aat_edition_keep_classic_styles', function ($kept) { $kept[] = 'lunara-oscars-theme'; return $kept; }, 20);
ed_assert(ed_page($portal, '2027')['printed'] === array('aat-styles', 'lunara-oscars-theme', 'lunara-edition-base', 'aat-edition-ledger', 'aat-edition-hub'), 'The theme Oscars sheet stays when the kept list names it.');
remove_all_filters('aat_edition_keep_classic_styles');
add_filter('aat_edition_keep_classic_styles', function () { return 'not-a-list'; });
ed_assert(ed_page($routes['explorer'], '2027')['printed'] === array('theme-shell', 'lunara-edition-base', 'aat-edition-ledger', 'aat-edition-explorer'), 'A kept-list filter that returns no usable handle keeps nothing; the edition sheets still print.');
remove_all_filters('aat_edition_keep_classic_styles');

// A Ledger sheet that is enqueued while the body prints reaches the footer pass.
$page = ed_page($routes['review'], '2027');
wp_enqueue_style('aat-styles', $plugin . 'ledger-base.css', array(), '1');
ed_assert(ed_footer() === array('aat-edition-ledger', 'aat-edition-hub'), 'A classic Ledger sheet enqueued after the head is replaced in the footer pass too: the base sheet alone gives the shared sheet and the landing sheet.');
$page = ed_page($routes['review'], '2027');
wp_enqueue_style('aat-styles', $plugin . 'ledger-base.css', array(), '1');
wp_enqueue_style('aat-ballot-styles', $plugin . 'ballot.css', array('aat-styles'), '1');
ed_assert(ed_footer() === array('aat-edition-ledger', 'aat-edition-ballot'), 'A kind sheet follows its classic counterpart into the footer pass.');

// 5. The theme falls back to its classic shell after the edition head printed.
foreach (array('film', 'ceremony', 'ceremonies', 'ceremony table view', 'explorer', 'ballot page', 'landing page') as $name) {
    $classic = ed_page($routes[$name], 'classic');
    $edition = ed_page($routes[$name], '2027');
    $GLOBALS['ed_theme']['shell'] = '';   // The theme clears its route flag,
    wp_dequeue_style('lunara-edition-base'); // takes its edition sheet back,
    wp_styles()->done = array();           // and lets the classic head print everything again.
    $again = ed_head($routes[$name]);
    ed_assert(in_array('aat-edition-ledger', $edition['printed'], true) && $again === $classic, 'After a fallback to the classic shell the second head is exactly the classic head: ' . $name . '. Printed: ' . implode(' ', $again['printed']));
    ed_assert(!array_filter(wp_styles()->queue, function ($handle) { return strpos($handle, 'aat-edition-') === 0; }), 'Every edition sheet leaves the queue with the edition shell: ' . $name . '.');
}

// Outside a public page there is no router, so the theme answers the saved switch.
$GLOBALS['ed_styles'] = new Edition_Test_Styles();
$GLOBALS['ed_did'] = array();
$GLOBALS['ed_theme'] = array('resolved' => '2027', 'routed' => false, 'shell' => '');
wp_enqueue_style('aat-admin-styles', $plugin . 'admin.css', array(), '1');
do_action('wp_print_styles');
ed_assert(wp_styles()->print_pass() === array('aat-admin-styles') && apply_filters('body_class', array('wp-admin')) === array('wp-admin'), 'Where no public template runs (wp-admin, the login page), the plugin sheets print as always.');
do_action('template_redirect');
$GLOBALS['ed_is_admin'] = true;
$GLOBALS['ed_styles'] = new Edition_Test_Styles();
wp_enqueue_style('aat-admin-styles', $plugin . 'admin.css', array(), '1');
ed_assert(wp_styles()->print_pass() === array('aat-admin-styles'), 'The same holds for an admin request that fired template_redirect.');
$GLOBALS['ed_is_admin'] = false;

// A supported edition without its stylesheet on disk is a classic page, end to end.
AAT_Edition::$test_dir = $bare;
$page = ed_page(array_merge($routes['film'], array('template' => $bare . 'templates/entity-page.php')), '2027');
ed_assert($GLOBALS['ed_theme']['shell'] === '' && $page['printed'] === $handles_of($routes['film']) && $page['body'] === $routes['film']['body'], 'With the edition stylesheet missing, the router keeps the classic shell and the page prints its classic sheets.');
AAT_Edition::$test_dir = $full;

// The token sheet is a dependency, not a neighbour: wherever the theme puts it
// in the queue, the edition sheets print after it. Here the theme registers it
// early and enqueues it after the plugin's print-time hook.
$GLOBALS['ed_styles'] = new Edition_Test_Styles();
$GLOBALS['ed_did'] = array();
$GLOBALS['ed_theme'] = array('resolved' => '2027', 'routed' => false, 'shell' => '');
do_action('template_redirect');
ed_theme_router($routes['explorer']['template']);
wp_styles()->add('lunara-edition-base', EDITION_THEME_URL . 'assets/css/lunara-edition-base.css', array(), '1');
wp_enqueue_style('aat-ledger-explorer', $plugin . 'ledger-explorer.css', array(), '1');
add_action('wp_print_styles', function () { wp_enqueue_style('lunara-edition-base'); }, 50);
do_action('wp_print_styles');
$printed = wp_styles()->print_pass();
ed_assert($printed === array('aat-ledger-explorer', 'lunara-edition-base', 'aat-edition-ledger', 'aat-edition-explorer'), 'The edition sheets print after the theme token sheet even when the theme enqueues it late. Printed: ' . implode(' ', $printed));

echo "Edition contract runtime passed: $checks checks.\n";
