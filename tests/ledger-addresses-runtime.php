<?php
/**
 * The addresses of the ledger that no WordPress page stands behind: WordPress marks each one as
 * missing first. A page that exists answers 200, stays open to the edge cache, and gets a template
 * and a sheet of its own. An address without a page answers 404, and nothing keeps that answer.
 *
 * Run: php tests/ledger-addresses-runtime.php
 */

$root = dirname(__DIR__);
require __DIR__ . '/fixtures/ledger-plugin.php';
// What the activation and the templates call.
function add_option($key, $value = '') { return isset($GLOBALS['options'][$key]) ? false : update_option($key, $value); }
function get_page_by_path($path) { return null; }
function is_user_logged_in() { return false; }
function get_header() {}
function get_footer() {}
class Query { public $is_404 = true, $is_page = false; public function set_404() { $this->is_404 = true; $this->is_page = false; } }
require $root . '/academy-awards-table.php';
$plugin = Academy_Awards_Table::get_instance();
$plugin->activate();

$checks = 0;
function same($actual, $wanted, $message) {
    global $checks;
    $checks++;
    if ($actual !== $wanted) {
        fwrite(STDERR, "FAIL: $message\n  wanted " . json_encode($wanted) . "\n  got    " . json_encode($actual) . "\n");
        exit(1);
    }
}
/** What a request gets: the status, whether WordPress sees a page, whether a cache may keep it, the template, the classes of the body. */
function visit($query) {
    $GLOBALS['query_vars'] = $query;
    $GLOBALS['wp_query'] = new Query();
    $GLOBALS['status'] = $GLOBALS['nocache'] = $GLOBALS['enqueued'] = null;
    $plugin = $GLOBALS['plugin'];
    $plugin->fix_virtual_page_status();
    $template = $plugin->maybe_hub_template($plugin->maybe_entity_template('the-theme/404.php'));
    return array($GLOBALS['status'], $GLOBALS['wp_query']->is_page && !$GLOBALS['wp_query']->is_404, !$GLOBALS['nocache'], basename($template), $plugin->filter_body_classes(array()));
}

$hub = array('aat-shell-page', 'aat-shell-hub');
// The Theme finds the small stylesheets of a page by the name of its template. It knows these 2.
$pages = array('ceremony' => 'ceremony-page.php', 'ceremonies' => 'hub-page.php', 'category' => 'hub-page.php', 'categories' => 'hub-page.php', 'about' => 'hub-page.php');
same(array_keys(Academy_Awards_Table::HUB_PAGES), array_keys($pages), 'The pages of the ledger');
foreach ($pages as $name => $template) {
    same(visit(array('aat_hub' => $name, 'aat_hub_id' => '98')), array(200, true, true, $template, $hub), "The address of $name");
    same($plugin->get_route_context(), array('kind' => $name, 'id' => $name === 'ceremony' ? 98 : null), "What the Theme hears about $name");
    same(is_file($root . '/templates/' . $template), true, "$template is there");
    same(method_exists(Academy_Awards_Table::HUB_PAGES[$name], 'enqueue'), true, "$name has a sheet");
}
foreach (array('title' => 'tt0120338', 'name' => 'nm0000759', 'company' => 'co0000756') as $kind => $id) {
    same(visit(array('aat_entity' => $kind, 'aat_entity_id' => $id)), array(200, true, true, 'entity-page.php', array('aat-shell-page', 'aat-shell-entity')), "The address of a $kind");
    same($plugin->get_route_context(), array('kind' => $kind === 'name' ? 'person' : $kind, 'id' => $id), "What the Theme hears about a $kind");
}
foreach (array('films', 'Ceremony', array('ceremony')) as $unknown) {
    same(visit(array('aat_hub' => $unknown)), array(404, false, false, '404.php', array()), 'An address that the ledger does not know: ' . json_encode($unknown));
    same($plugin->get_route_context()['kind'], 'none', 'The Theme hears nothing about ' . json_encode($unknown));
}
same(visit(array()), array(null, false, true, '404.php', array()), 'Any other address stays as WordPress sees it');

// The ledger is empty here. A race that it does not know is missing, and a ceremony waits for its import. Nothing keeps either answer.
foreach (array('category' => array('best-stunt', 404), 'ceremony' => array('98', 200)) as $name => $case) {
    same(array_slice(visit(array('aat_hub' => $name, 'aat_hub_id' => $case[0])), 0, 3), array(200, true, true), "$name $case[0]: the address looks right");
    ob_start();
    include $root . '/templates/' . $pages[$name];
    ob_end_clean();
    same(array($GLOBALS['status'], $GLOBALS['wp_query']->is_404, $GLOBALS['nocache']), array($case[1], $case[1] === 404, true), "$name $case[0]: the ledger has no rows for it");
}

echo "ok: $checks checks\n";
