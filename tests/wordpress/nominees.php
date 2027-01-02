<?php
/**
 * The nominees of a new year in a real WordPress with a real database: the editor pastes the list, and the import
 * that the site already has puts them beside the bundled ledger.
 *
 * Run (CI only), after tests/wordpress/install.sh and tests/wordpress/page-store.php: php tests/wordpress/nominees.php /tmp/aat-site
 *
 * tests/nominees-runtime.php checks what each name becomes. This test checks what only a database can show: that the
 * tables change in one step, in several parts and processes, that the pages say the right thing, and that the way back works.
 */
define('ABSPATH', __DIR__);
require dirname(__DIR__, 2) . '/includes/class-aat-nominee-list.php';
require dirname(__DIR__) . '/fixtures/press-list.php';
$folder = $argv[1] ?? '/tmp/aat-site';
$site = $argv[2] ?? 'http://127.0.0.1:8080';
$faults = 0;

function check($what, $right, $details = '') {
    global $faults;
    echo ($right ? 'ok    ' : 'WRONG ') . $what . ($right || $details === '' ? '' : ' (' . (is_string($details) ? $details : json_encode($details)) . ')') . "\n";
    $faults += $right ? 0 : 1;
}

/** Runs code in WordPress as the administrator, and gives its answer. */
function wordpress($code) {
    global $folder;
    exec('wp --path=' . escapeshellarg($folder . '/wordpress') . ' --user=1 eval ' . escapeshellarg($code), $lines, $failed);
    if ($failed) {
        echo 'WordPress failed: ' . implode("\n", $lines) . "\n";
        exit(1);
    }
    return json_decode((string) end($lines), true);
}

/** What the screen asks the site. */
function desk($what, $data = array()) {
    return wordpress('$ask = new WP_REST_Request("POST", "/lunara-ledger/v1/nominees/' . $what . '"); $ask->set_body_params(json_decode(' . var_export(json_encode($data), true) . ', true)); echo "\n" . wp_json_encode(rest_do_request($ask)->get_data());');
}

/** The import, part after part, each one in a process of its own. */
function import() {
    $offset = $parts = 0;
    do {
        $came = wordpress('add_filter("aat_bundled_import_chunk_size", static function () { return 5000; }); add_filter("wp_doing_ajax", "__return_true"); add_filter("wp_die_ajax_handler", static function () { return static function () { exit; }; });
            $_POST["offset"] = ' . (int) $offset . '; $_REQUEST["nonce"] = wp_create_nonce("aat_admin_nonce"); echo "\n"; do_action("wp_ajax_aat_import_bundled_data");');
        $offset = $came['data']['offset'] ?? 0;
        $parts++;
    } while (!empty($came['success']) && empty($came['data']['done']) && $parts < 9);
    return array('done' => !empty($came['data']['done']), 'parts' => $parts, 'said' => $came['data']['message'] ?? $came);
}

/** The ledger, as its pages read it. */
function ledger() {
    return wordpress('global $wpdb; AAT_Atlas::last_night(); echo "\n" . wp_json_encode(array("rows" => (int) $wpdb->get_var("SELECT COUNT(*) FROM {$wpdb->prefix}academy_awards"), "new" => (int) $wpdb->get_var("SELECT COUNT(*) FROM {$wpdb->prefix}aat_award_facts WHERE ceremony = 99"),
        "races" => (int) $wpdb->get_var("SELECT COUNT(DISTINCT category_slug) FROM {$wpdb->prefix}aat_award_facts WHERE ceremony = 99"), "last" => AAT_Atlas::last_night(), "live" => (bool) AAT_Nominees::live()));');
}

/** A page for a visitor who never saw it. */
function page($path) {
    global $site;
    $handle = curl_init($site . $path . '?' . mt_rand());
    curl_setopt_array($handle, array(CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 60));
    $html = (string) curl_exec($handle);
    return array('code' => curl_getinfo($handle, CURLINFO_RESPONSE_CODE), 'html' => html_entity_decode($html, ENT_QUOTES));
}

$before = ledger();
check('The ledger ends with the last night', $before['rows'] > 12000 && $before['new'] === 0 && $before['last'] === 98 && !$before['live'], $before);

$state = desk('read', array('text' => press_list(press_rows(98), true)));
check('The site reads the list', count($state['list']['races'] ?? array()) === 24 && $state['list']['missing'] === array() && $state['list']['live'] === false, $state);
desk('publish');
check('Before the import nothing changes', ledger() === $before);

$import = import();
check('The import is complete, in parts', $import['done'] && $import['parts'] > 2, $import);
$after = ledger();
check('125 nominations in 24 races join the ledger, and the last night stays the last one', $after === array('rows' => $before['rows'] + 125, 'new' => 125, 'races' => 24, 'last' => 98, 'live' => true), $after);
$page = page('/oscars/ceremony/99/');
check('The page of the new ceremony names them', $page['code'] === 200 && strpos($page['html'], 'Timothée Chalamet') !== false && strpos($page['html'], 'KPop Demon Hunters') !== false, $page['code']);
check('Somebody without a number has no link, and is there', substr_count($page['html'], '/oscars/name/nm') === 0, substr_count($page['html'], '/oscars/name/nm'));

desk('withdraw');
$import = import();
check('The way back', $import['done'] && ledger() === $before, $import);

echo $faults ? "\n$faults checks failed.\n" : "\nThe nominees come into the ledger of a real WordPress, and go out again.\n";
exit($faults ? 1 : 0);
