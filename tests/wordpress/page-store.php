<?php
/**
 * The store of finished pages in a real WordPress with the real ledger, behind nginx and PHP-FPM.
 *
 * Run (CI only): tests/wordpress/install.sh /tmp/aat-site && php tests/wordpress/page-store.php /tmp/aat-site
 *
 * tests/page-store-runtime.php checks the rules of the store one by one in a small stand-in. This test checks what
 * only WordPress can show: that each kind of page is kept and goes out again as it was, that edits through the REST
 * API and the settings reach the store, that the job of WP-Cron fills it, and that a visitor of an old page does
 * not wait for the new one.
 */
$folder = $argv[1] ?? '/tmp/aat-site';
$site = 'http://127.0.0.1:8080';
$faults = 0;

function check($what, $right, $details = '') {
    global $faults;
    echo ($right ? 'ok    ' : 'WRONG ') . $what . ($right || $details === '' ? '' : ' (' . (is_string($details) ? $details : json_encode($details)) . ')') . "\n";
    $faults += $right ? 0 : 1;
}

/** wp-cli. */
function wp(...$arguments) {
    global $folder;
    exec('wp --path=' . escapeshellarg($folder . '/wordpress') . ' ' . implode(' ', array_map('escapeshellarg', $arguments)) . ' 2>&1', $lines, $code);
    if ($code !== 0) {
        echo 'wp ' . $arguments[0] . ': ' . implode("\n", $lines) . "\n";
        exit(1);
    }
    return trim(implode("\n", $lines));
}

function ask($path, $options = array()) {
    global $site;
    $headers = array();
    $handle = curl_init($site . $path);
    curl_setopt_array($handle, $options + array(CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 60, CURLOPT_HEADERFUNCTION => static function ($handle, $line) use (&$headers) {
        $parts = explode(':', $line, 2);
        if (isset($parts[1])) { $headers[strtolower($parts[0])] = trim($parts[1]); }
        return strlen($line);
    }));
    $html = (string) curl_exec($handle);
    return array('state' => $headers['x-aat-store'] ?? 'none', 'code' => curl_getinfo($handle, CURLINFO_RESPONSE_CODE), 'ms' => (int) round(1000 * curl_getinfo($handle, CURLINFO_TOTAL_TIME)), 'html' => $html, 'headers' => $headers);
}
function state($path) { return ask($path)['state']; }

function sql($query) { return wp('db', 'query', $query, '--skip-column-names'); }
/** Makes the last change, and with $pages also all stored pages, older. */
function let_time_pass($seconds, $pages = true) {
    sql("UPDATE wp_options SET option_value = option_value - $seconds WHERE option_name = 'aat_page_store_changed'" . ($pages ? "; UPDATE wp_aat_page_store SET stored_at = stored_at - $seconds" : ''));
}
function report() { return json_decode(ask('/wp-json/lunara-ledger/v1/status?' . mt_rand())['html'], true)['page_store'] ?? array(); }
/** Runs the job until no page is missing. */
function fill() {
    for ($run = 1; $run <= 12; $run++) {
        wp('cron', 'event', 'run', 'aat_page_store_warm');
        $report = report();
        echo '      run ' . $run . ': ' . json_encode($report['run'] ?? null) . "\n";
        if (($report['run']['left'] ?? 1) === 0) { break; }
    }
    return $report;
}

/* ---- The ledger, some posts, and the pages that show the lists of the ledger ---- */

echo wp('eval', 'add_filter("aat_bundled_import_chunk_size", static function () { return 20000; }); $_POST["offset"] = 0; $_REQUEST["nonce"] = wp_create_nonce("aat_admin_nonce"); do_action("wp_ajax_aat_import_bundled_data");', '--user=1') . "\n";
wp('cron', 'event', 'run', '--due-now', '--exclude=aat_page_store_warm');
$oscars = wp('post', 'create', '--post_type=page', '--post_status=publish', '--post_title=Oscars', '--post_name=oscars', '--post_content=[academy_awards]', '--porcelain');
foreach (array('ceremonies-page' => 'Ceremonies', 'categories-page' => 'Categories', 'about-this-database-page' => 'About this database') as $name => $title) {
    wp('post', 'create', '--post_type=page', '--post_status=publish', '--post_parent=' . $oscars, '--post_title=' . $title, '--post_name=' . $name, '--porcelain');
}
wp('post', 'create', '--post_status=publish', '--post_title=Heat', '--post_name=heat', '--post_content=' . str_repeat('A film by Michael Mann. ', 200), '--porcelain');
wp('post', 'create', '--post_status=publish', '--post_title=Secret', '--post_name=secret', '--post_password=x', '--porcelain');
wp('rewrite', 'flush');
file_put_contents($folder . '/php.log', ''); // From here on every message counts.

/* ---- Each kind of page ---- */

ask('/');
ask('/');
check('A page is kept', state('/') === 'HIT');
touch($folder . '/wordpress/wp-content/themes/twentytwentyone/style.css', time() - 1);
check('After a release no old page goes out, and its first minute keeps none', array(state('/'), state('/')) === array('MISS', 'MISS'));
let_time_pass(100);
$pages = array(
    '/', '/heat/', '/sample-page/', '/category/uncategorized/',
    '/oscars/', '/oscars/ceremonies-page/', '/oscars/categories-page/', '/oscars/about-this-database-page/', '/oscars/ceremonies/', '/oscars/categories/', '/oscars/about/',
    '/oscars/ceremony/70/', '/oscars/ceremony/70/?ledger=full', '/oscars/category/best-picture/', '/oscars/category/best-picture/?history=full',
    '/oscars/title/tt0120338/', '/oscars/title/tt0120338/?ledger=full', '/oscars/name/nm0000116/', '/oscars/name/nm0000116/?filmography=full', '/oscars/company/co0007143/',
    '/oscars/explore/', '/oscars/wall/', '/oscars/connect/', '/oscars/race/', '/oscars/play/',
);
printf("\n%-48s %6s %8s %8s %8s\n", 'Page', 'status', 'drawn', 'stored', 'size');
$kept = array();
foreach ($pages as $path) {
    $drawn = ask($path);
    $again = ask($path);
    printf("%-48s %6d %5d ms %5d ms %5d KB  %s\n", $path, $drawn['code'], $drawn['ms'], $again['ms'], strlen($drawn['html']) / 1024, $drawn['headers']['location'] ?? $drawn['headers']['server-timing'] ?? '');
    if ($drawn['code'] === 200) {
        $kept[] = $path;
        check("$path is kept and goes out as it was", array($drawn['state'], $again['state'], $again['html'] === $drawn['html']) === array('MISS', 'HIT', true), array($drawn['state'], $again['state'], $again['html'] === $drawn['html']));
    }
}
check('Most of these pages exist', count($kept) >= count($pages) - 4, $kept);
foreach (array('/no-such-page/', '/oscars/title/tt9999999/', '/?s=heat', '/feed/', '/secret/', '/wp-json/', '/wp-sitemap.xml', '/robots.txt', '/wp-login.php') as $path) {
    ask($path);
    $again = ask($path);
    check("$path never comes from the store", $again['state'] !== 'HIT', $again['code'] . ' ' . $again['state']);
}

/* ---- The job of WP-Cron ---- */

$report = fill();
check('The job draws all pages', ($report['run']['left'] ?? 1) === 0 && ($report['run']['pages'] ?? 0) > 150 && ($report['run']['error'] ?? 'x') === '', $report);
foreach (array('/oscars/ceremony/1/', '/oscars/ceremony/98/', '/oscars/category/directing/', '/hello-world/') as $path) {
    check("The first visitor of $path does not wait", state($path) === 'HIT', state($path));
}
echo '      ' . json_encode($report) . "\n";

/* ---- An old page: the visitor gets it at once, and the site draws it again behind them ---- */

let_time_pass(90000);
$time = (int) sql("SELECT stored_at FROM wp_aat_page_store WHERE path = '/oscars/ceremony/70/'");
$old = ask('/oscars/ceremony/70/');
check('An old page goes out at once', $old['state'] === 'STALE' && $old['ms'] < 500, array($old['state'], $old['ms'] . ' ms'));
for ($n = 0; $n < 40 && (int) sql("SELECT stored_at FROM wp_aat_page_store WHERE path = '/oscars/ceremony/70/'") === $time; $n++) { usleep(250000); }
check('Then the site draws it again', state('/oscars/ceremony/70/') === 'HIT', state('/oscars/ceremony/70/'));

/* ---- Edits ---- */

let_time_pass(100);
fill();
$password = wp('user', 'application-password', 'create', '1', 'test', '--porcelain');
$heat = wp('post', 'list', '--name=heat', '--field=ID');
$saved = ask('/wp-json/wp/v2/posts/' . $heat, array(CURLOPT_POST => true, CURLOPT_USERPWD => 'local_ci:' . $password, CURLOPT_HTTPHEADER => array('Content-Type: application/json'), CURLOPT_POSTFIELDS => '{"title":"Heat, corrected"}'));
check('An edit through the REST API', $saved['code'] === 200, $saved['code'] . ' ' . substr($saved['html'], 0, 200));
$me = ask('/wp-json/wp/v2/users/me', array(CURLOPT_USERPWD => 'local_ci:' . $password)); // TEMP
echo '      DEBUG ', strlen($password), ' ', json_encode(substr($password, 0, 4)), ' ', $me['code'], ' ', substr($me['html'], 0, 300), "\n", wp('eval', 'var_dump(wp_is_application_passwords_available(), wp_get_environment_type(), wp_is_application_passwords_available_for_user(1), get_userdata(1)->user_login, is_wp_error(wp_authenticate_application_password(null, "local_ci", "x")));'), "\n", wp('user', 'application-password', 'list', '1'), "\n"; // TEMP
$review = ask('/heat/');
check('The old text never goes out again', $review['state'] === 'MISS' && strpos($review['html'], 'Heat, corrected') !== false, $review['state']);
check('Any other page is old', state('/oscars/ceremony/98/') === 'STALE', state('/oscars/ceremony/98/'));
wp('cron', 'event', 'run', 'aat_page_store_warm');
$home = ask('/');
check('The next run draws Home, with the edit', $home['state'] === 'HIT' && strpos($home['html'], 'Heat, corrected') !== false, $home['state']);
wp('option', 'update', 'blogname', 'Another name');
$home = ask('/');
check('A setting that all pages show empties the store', $home['state'] === 'MISS' && strpos($home['html'], 'Another name') !== false && state('/oscars/ceremony/98/') === 'MISS', $home['state']);
wp('cron', 'event', 'run', 'aat_page_store_daily');
check('The daily job deletes the pages of the old look', (int) sql('SELECT COUNT(DISTINCT generation) FROM wp_aat_page_store') === 1);

/* ---- Messages of PHP ---- */

$messages = array_unique(preg_replace('/^\[[^\]]*\] /', '', preg_grep('/lunara-plugin-oscars-ledger|aat_|Fatal|WordPress database error/', is_file($folder . '/php.log') ? file($folder . '/php.log', FILE_IGNORE_NEW_LINES) : array())));
check('No message of PHP or of the database', $messages === array(), implode("\n", array_slice($messages, 0, 12)));

echo $faults ? "\n$faults checks failed.\n" : "\nThe page store works in WordPress.\n";
exit($faults ? 1 : 0);
