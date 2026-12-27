<?php
/**
 * The store of finished pages (AAT_Page_Store), from the side of a visitor: a real web server answers every
 * request with the real class in front of a small WordPress site (tests/fixtures/page-store-site.php).
 *
 * Run: php tests/page-store-runtime.php
 */

foreach (array('pdo_sqlite', 'curl') as $extension) {
    if (!extension_loaded($extension)) { fwrite(STDERR, "The $extension extension is required.\n"); exit(1); }
}

$folder = sys_get_temp_dir() . '/lunara-page-store-' . getmypid();
$servers = array();
register_shutdown_function(static function () use ($folder, &$servers) {
    foreach ($servers as $server) { proc_terminate($server); proc_close($server); }
    if (is_dir($folder)) {
        foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator($folder, FilesystemIterator::SKIP_DOTS), RecursiveIteratorIterator::CHILD_FIRST) as $file) {
            $file->isDir() ? rmdir($file) : unlink($file);
        }
        rmdir($folder);
    }
});
mkdir($folder);

/** Starts the site at a free address. */
function start_site($folder, $settings = array()) {
    global $servers;
    $socket = stream_socket_server('tcp://127.0.0.1:0');
    $address = stream_socket_get_name($socket, false);
    fclose($socket);
    $environment = array_merge(getenv(), array('AAT_SITE_DIR' => $folder, 'AAT_SITE_URL' => 'http://' . $address, 'PHP_CLI_SERVER_WORKERS' => '6'), $settings);
    $servers[] = proc_open(array(PHP_BINARY, '-d', 'display_errors=1', '-S', $address, __DIR__ . '/fixtures/page-store-site.php'), array(1 => array('file', $folder . '/server.log', 'a'), 2 => array('file', $folder . '/server.log', 'a')), $pipes, null, $environment);
    for ($n = 0; $n < 100 && !@fsockopen('tcp://' . $address, -1, $code, $text, 1); $n++) { usleep(50000); }
    return 'http://' . $address;
}

$site = start_site($folder);
putenv('AAT_SITE_DIR=' . $folder);
putenv('AAT_SITE_URL=' . $site);
require __DIR__ . '/fixtures/page-store-site.php';

/* ---- Tools ---- */

$checks = 0;
function same($got, $want, $what) {
    global $checks, $folder;
    ++$checks;
    if ($got !== $want) {
        fwrite(STDERR, "FAIL: $what\nWanted: " . var_export($want, true) . "\nGot: " . var_export($got, true) . "\n" . substr((string) @file_get_contents($folder . '/server.log'), -1500));
        exit(1);
    }
}

/** One visit. @return array{state:string,code:int,html:string,headers:array,drawing:int,seconds:float} */
function visit($path, $headers = array(), $method = 'GET') {
    global $site;
    $found = array();
    $handle = curl_init((strpos($path, 'http') === 0 ? '' : $site) . $path);
    curl_setopt_array($handle, array(
        CURLOPT_RETURNTRANSFER => true, CURLOPT_HTTPHEADER => $headers, CURLOPT_CUSTOMREQUEST => $method, CURLOPT_NOBODY => $method === 'HEAD', CURLOPT_TIMEOUT => 20,
        CURLOPT_HEADERFUNCTION => static function ($handle, $line) use (&$found) {
            $parts = explode(':', $line, 2);
            if (isset($parts[1])) { $found[strtolower($parts[0])][] = trim($parts[1]); }
            return strlen($line);
        },
    ));
    $html = (string) curl_exec($handle);
    return array(
        'state' => $found['x-aat-store'][0] ?? 'none',
        'code' => curl_getinfo($handle, CURLINFO_RESPONSE_CODE),
        'html' => $html,
        'headers' => $found,
        'drawing' => preg_match('/Drawing (\d+)/', $html, $number) ? (int) $number[1] : 0,
    );
}
function state($path, $headers = array(), $method = 'GET') { return visit($path, $headers, $method)['state']; }

/** Waits until the site has drawn this page again. */
function wait_for_drawing($path, $number) {
    global $wpdb;
    for ($n = 0; $n < 100; $n++) {
        if ((int) $wpdb->get_var($wpdb->prepare('SELECT times FROM drawn WHERE path = %s', $path)) >= $number) { usleep(300000); return; }
        usleep(50000);
    }
}
/** Makes all stored pages and the last change older. */
function let_time_pass($seconds) {
    global $wpdb;
    $wpdb->suppress_errors(true); // Before the first page is kept there is no table.
    $wpdb->query("UPDATE wp_aat_page_store SET stored_at = stored_at - $seconds");
    $wpdb->suppress_errors(false);
    $wpdb->query("UPDATE wp_options SET option_value = option_value - $seconds WHERE option_name = 'aat_page_store_changed'");
    update_option(AAT_Page_Store::FIRST_OPTION, array_map(static function ($time) use ($seconds) { return $time - $seconds; }, get_option(AAT_Page_Store::FIRST_OPTION, array())));
    $wpdb->query('DELETE FROM locks');
}
/** The next run of the job. @return string[] The addresses that it asked for. */
function run_job() {
    global $site;
    $asked = array();
    $GLOBALS['before_request'] = static function ($url) use (&$asked, $site) { $asked[] = substr($url, strlen($site)); };
    wp_clear_scheduled_hook(AAT_Page_Store::RUN_HOOK); // WP-Cron takes the event out before it runs.
    do_action(AAT_Page_Store::RUN_HOOK);
    AAT_Page_Store::flush();
    unset($GLOBALS['before_request']);
    return $asked;
}
function next_run_in() { return (wp_next_scheduled(AAT_Page_Store::RUN_HOOK) ?: 0) - time(); }
function forget_everything() { global $wpdb; $wpdb->query('DELETE FROM wp_aat_page_store'); update_option(AAT_Page_Store::FIRST_OPTION, array()); update_option(AAT_Page_Store::RUN_OPTION, array()); $wpdb->query('DELETE FROM locks'); }

foreach (array(
    array('ID' => 1, 'post_type' => 'page', 'post_name' => 'about', 'post_title' => 'About'),
    array('ID' => 2, 'post_type' => 'page', 'post_name' => 'secret', 'post_password' => 'x'),
    array('ID' => 3, 'post_type' => 'page', 'post_name' => 'oscars/ceremonies-page', 'post_title' => 'Ceremonies'),
    array('ID' => 11, 'post_name' => 'heat', 'post_title' => 'Heat'),
    array('ID' => 12, 'post_name' => 'am%c3%a9lie', 'post_title' => 'Amelie'),
    array('ID' => 21, 'post_type' => 'journal', 'post_name' => 'news', 'post_title' => 'News'),
    array('ID' => 31, 'post_type' => 'movie', 'post_name' => 'heat-1995', 'post_title' => 'The film Heat'),
) as $post) { save_post($post); }
update_option('stylesheet', 'lunara');
AAT_Page_Store::flush();

/* ---- A release: its first minute keeps no page ---------------------------------- */

same(array(state('/'), state('/')), array('MISS', 'MISS'), 'In the first minute after a release no page is kept: its files can be half new');
same(array(run_job(), next_run_in() > 50), array(array(), true), 'A run in that minute draws nothing and waits for its end');
let_time_pass(100);

/* ---- Every public page is kept, as the browser gets it --------------------------- */

foreach (array('/', '/reviews/', '/reviews/page/2/', '/journal/', '/about/', '/reviews/heat/', '/journal/news/', '/film/heat-1995/', '/oscars/', '/oscars/explore/', '/oscars/wall/', '/oscars/ceremonies-page/', '/oscars/ceremony/98/', '/oscars/ceremony/98/?ledger=full', '/oscars/title/tt0120338/', '/oscars/name/nm0000658/', '/oscars/name/lnm-some-person/', '/oscars/category/best-picture/?history=full', '/journal/topic/awards/') as $path) {
    $first = visit($path);
    $second = visit($path);
    same(array($first['state'], $second['state'], $second['code'], $second['html'] === $first['html']), array('MISS', 'HIT', 200, true), "$path is drawn one time, and the second visitor gets the same page from the store");
}
same(strpos(visit('/')['html'], '<script defer src="/boost.js"></script>') !== false, true, 'The copy has the changes that other plugins make in the finished page');
$hit = visit('/reviews/heat/');
same(array($hit['headers']['cache-control'], $hit['headers']['content-type']), array(array('public, max-age=300'), array('text/html; charset=UTF-8')), 'Headers of a stored page');
$head = visit('/reviews/heat/', array(), 'HEAD');
same(array($head['state'], $head['html']), array('HIT', ''), 'A HEAD request gets the headers');
$drawn = visit('/reviews/post-99/?new=1');
$clock = visit('/journal/topic/new/')['headers']['server-timing'][0];
same(preg_match('/^aat-plugins-loaded;dur=\d+, aat-after-setup-theme;dur=\d+, aat-init;dur=\d+, aat-wp-loaded;dur=\d+, aat-wp;dur=\d+$/', $clock), 1, 'A page that is drawn says where its time went: ' . $clock);

/* ---- One page, one copy ------------------------------------------------------------ */

same(state('/reviews/heat/?utm_source=x&utm_medium=social&fbclid=abc'), 'HIT', 'A visitor from a social network gets the stored page');
same(array(state('/film/new/?utm_source=x'), state('/film/new/')), array('MISS', 'MISS'), 'A page that was drawn with such an address is not kept: its links can repeat the address');
same(array(state('/reviews/am%C3%A9lie/'), state('/reviews/am%c3%a9lie/')), array('MISS', 'HIT'), 'Both forms of a letter in the address lead to one copy');
same(visit('/oscars/ceremony/98/')['html'] === visit('/oscars/ceremony/98/?ledger=full')['html'], false, 'A full list of the ledger has a copy of its own');

/* ---- Who never gets a stored page ---------------------------------------------------- */

foreach (array(
    'a person who is logged in' => array('/reviews/heat/', array('Cookie: wordpress_logged_in_abc=x')),
    'a person with the password of a page' => array('/reviews/heat/', array('Cookie: wp-postpass_abc=x')),
    'a person who wrote a comment' => array('/reviews/heat/', array('Cookie: comment_author_abc=x')),
    'a request with a nonce' => array('/reviews/heat/', array('X-WP-Nonce: abc')),
    'a program that asks for Markdown' => array('/reviews/heat/', array('Accept: text/markdown, text/html;q=0.5')),
    'a program that asks for JSON' => array('/reviews/heat/', array('Accept: application/json')),
    'an address with another query' => array('/reviews/heat/?cb=1', array()),
    'a full list outside of the ledger' => array('/reviews/heat/?ledger=full', array()),
    'an address without its last slash' => array('/reviews/heat', array()),
    'the administration' => array('/wp-admin/', array()),
    'a feed' => array('/feed/', array()),
) as $who => $request) {
    same(state($request[0], $request[1]), 'none', "Not from the store: $who");
}
same(state('/reviews/heat/', array(), 'POST'), 'none', 'Not from the store: a form that is sent');
same(state('/reviews/heat/', array('Cookie: _ga=1; wordpress_test_cookie=1', 'Accept: text/html,application/xhtml+xml,*/*;q=0.8')), 'HIT', 'The cookies of statistics change nothing');

/* ---- What is never kept ---------------------------------------------------------------- */

foreach (array('/missing/', '/search/', '/secret/', '/moved/', '/cookie/', '/no-cache/', '/noindex/', '/form/', '/script/', '/broken/', '/fails/', '/busy/', '/overtaken/') as $path) {
    visit($path);
    same(state($path), 'MISS', "Never kept: $path");
}
let_time_pass(100); // The page /overtaken/ had an edit during its drawing.

/* ---- An old page goes out at once, and the site draws it again behind the visitor ---------- */

forget_everything();
foreach (array('/', '/reviews/heat/') as $path) { visit($path); }
let_time_pass(1900);
$before = visit('/')['drawing'];
same(state('/reviews/heat/'), 'HIT', 'After half an hour a review is still new');
wait_for_drawing('/', $before + 1);
$after = visit('/');
same(array($after['state'], $after['drawing']), array('HIT', $before + 1), 'After half an hour Home is drawn again, for the next visitor');
let_time_pass(1900);
$old = visit('/');
same(array($old['state'], $old['headers']['cache-control'], $old['drawing']), array('STALE', array('public, max-age=30'), $before + 1), 'This visitor gets the old page, and the caches keep it only for a short time');
foreach (range(1, 4) as $n) { visit('/'); }
wait_for_drawing('/', $before + 2);
same(visit('/')['drawing'], $before + 2, 'Many visitors start one drawing');
let_time_pass(90000);
$review = visit('/reviews/heat/');
same($review['state'], 'STALE', 'After a day a review is old');
wait_for_drawing('/reviews/heat/', $review['drawing'] + 1);
let_time_pass(AAT_Page_Store::MAX_AGE + 5);
same(state('/reviews/heat/'), 'MISS', 'After 3 days the copy does not go out any more');

/* ---- An edit -------------------------------------------------------------------------------- */

foreach (array('/', '/reviews/', '/journal/', '/journal/news/', '/film/heat-1995/', '/oscars/title/tt0113277/') as $path) { visit($path); }
let_time_pass(60);
save_post(array('ID' => 11, 'post_title' => 'Heat, corrected'));
same(state('/reviews/heat/'), 'HIT', 'All changes of one request count at its end');
AAT_Page_Store::flush();
$review = visit('/reviews/heat/');
same(array($review['state'], strpos($review['html'], 'Heat, corrected') !== false), array('MISS', true), 'The old text of an edited review never goes out again');
same(state('/journal/news/'), 'STALE', 'Any other page can show the review too, so it is old');
same(array_slice(array_keys(get_option(AAT_Page_Store::FIRST_OPTION)), 0, 4), array('/reviews/heat/', '/film/heat-1995/', '/', '/reviews/'), 'The next run begins with the review, the page of its film, Home and the lists');
same(next_run_in() <= 20, true, 'It starts soon');

let_time_pass(100);
save_post(array('ID' => 13, 'post_name' => 'ronin', 'post_title' => 'Ronin'));
AAT_Page_Store::flush();
foreach (array('/', '/reviews/') as $path) {
    $list = visit($path);
    same(array($list['state'], strpos($list['html'], 'Ronin') !== false), array('MISS', true), "A new review is on $path for the first visitor");
}
let_time_pass(100);
visit('/reviews/ronin/');
save_post(array('ID' => 13, 'post_status' => 'trash', 'post_name' => 'ronin__trashed'));
AAT_Page_Store::flush();
same(array(state('/reviews/ronin/'), strpos(visit('/reviews/')['html'], 'Ronin')), array('MISS', false), 'A review in the trash leaves the site at once');

let_time_pass(100);
$changed = get_option(AAT_Page_Store::CHANGED_OPTION);
$GLOBALS['comments'] = array(7 => (object) array('comment_approved' => 'spam', 'comment_post_ID' => 11), 8 => (object) array('comment_approved' => '1', 'comment_post_ID' => 11));
do_action('comment_post', 7);
do_action('transition_comment_status', 'spam', 'unapproved', $GLOBALS['comments'][7]);
do_action('updated_post_meta', 1, 11, '_edit_lock', 'x');
do_action('updated_post_meta', 1, 11, '_lunara_score', 'x');
update_option('lunara_review_wall', array('new'));
save_post(array('ID' => 14, 'post_status' => 'draft'));
AAT_Page_Store::flush();
same(get_option(AAT_Page_Store::CHANGED_OPTION), $changed, 'Spam, a draft, the lock of the editor, and what the theme notes for itself while it draws a page, change no page');
define('DOING_CRON', true); // From here on this process is WP-Cron.
visit('/reviews/heat/');
do_action('updated_post_meta', 1, 11, '_lunara_score', 'x');
AAT_Page_Store::flush();
same(array(state('/reviews/heat/'), state('/journal/news/')), array('MISS', 'STALE'), 'A new score of a review');
let_time_pass(100);
visit('/reviews/heat/');
do_action('comment_post', 8);
AAT_Page_Store::flush();
same(state('/reviews/heat/'), 'MISS', 'A comment that everybody can read');
let_time_pass(100);
visit('/reviews/heat/');
do_action('lunara_image_framing_updated', 11, 0, 'hero');
AAT_Page_Store::flush();
same(state('/reviews/heat/'), 'MISS', 'Another part of the picture of a review');
let_time_pass(100);
foreach (array('/oscars/title/tt0113277/', '/oscars/title/tt0113277/?ledger=full', '/oscars/ceremony/68/') as $path) { visit($path); }
AAT_Page_Store::titles_changed(array('tt0113277'));
AAT_Page_Store::flush();
same(array(state('/oscars/title/tt0113277/'), state('/oscars/title/tt0113277/?ledger=full'), state('/oscars/ceremony/68/')), array('MISS', 'MISS', 'STALE'), 'The page of a film in the ledger shows its review');
let_time_pass(100);
foreach (array('update_option' => array('lunara_review_wall', array('newer')), 'do_action' => array('aat_after_data_import', 'pictures')) as $change => $values) {
    wait_for_drawing('/journal/news/', visit('/journal/news/')['drawing'] + 1);
    $change(...$values);
    AAT_Page_Store::flush();
    same(state('/journal/news/'), 'STALE', 'A new Review Wall or new pictures make the pages old');
    let_time_pass(100);
}
AAT_Page_Store::$hold = true;
$changed = get_option(AAT_Page_Store::CHANGED_OPTION);
do_action('updated_post_meta', 1, 11, '_lunara_score', 'y');
AAT_Page_Store::bump('test');
AAT_Page_Store::flush();
same(get_option(AAT_Page_Store::CHANGED_OPTION), $changed, 'An import that holds the pages retires them itself');
AAT_Page_Store::$hold = false;

/* ---- A change of the look or of the ledger ------------------------------------------------------ */

$looks = array(
    'the Customizer or Site Studio' => static function () { update_option('theme_mods_lunara', array('size' => mt_rand())); },
    'a widget' => static function () { update_option('widget_text', array(mt_rand())); },
    'a menu' => static function () { do_action('wp_update_nav_menu', 3); },
    'a plugin that is switched on' => static function () { do_action('activated_plugin', 'x/x.php'); },
    'a template' => static function () { do_action('transition_post_status', 'publish', 'publish', (object) array('ID' => 90, 'post_type' => 'wp_template')); },
    'an import of the ledger' => static function () { do_action('aat_after_data_import', 'full', 1); },
    'a new ledger' => static function () { do_action('aat_ledger_swapped'); },
);
foreach ($looks as $what => $change) {
    visit('/reviews/heat/');
    visit('/oscars/ceremony/98/');
    same(array(state('/reviews/heat/'), state('/oscars/ceremony/98/')), array('HIT', 'HIT'), "Before: $what");
    $change();
    AAT_Page_Store::flush();
    same(array(state('/reviews/heat/'), state('/oscars/ceremony/98/')), array('MISS', 'MISS'), "No page with the old look goes out after $what");
}
touch($folder . '/themes/lunara/style.css', time() - 100);
visit('/reviews/heat/');
same(state('/reviews/heat/'), 'MISS', 'A release of the theme: no old page, and nothing kept in its first minute');
let_time_pass(100);
visit('/reviews/heat/');
same(state('/reviews/heat/'), 'HIT', 'After that minute the pages are kept again');
$dates = array(time() - 90, time() - 100);
foreach (array(1, 2) as $round) {
    foreach ($dates as $date) {
        touch($folder . '/themes/lunara/style.css', $date);
        visit('/reviews/heat/');
        if ($round === 1) { let_time_pass(100); }
    }
}
same(state('/reviews/heat/'), 'HIT', 'Two servers with other dates on the same files do not take turns with a release');

/* ---- The job draws the pages before a visitor asks ------------------------------------------------ */

forget_everything();
$all = array(
    '/', '/reviews/', '/journal/', '/film/', '/oscars/ceremonies-page/', '/about/', '/oscars/explore/', '/oscars/wall/', '/oscars/connect/', '/oscars/race/', '/oscars/play/',
    '/reviews/am%c3%a9lie/', '/reviews/heat/', '/journal/news/', '/oscars/categories/', '/oscars/ceremony/3/', '/oscars/ceremony/2/', '/oscars/ceremony/1/', '/oscars/category/best-picture/', '/oscars/category/directing/',
);
same(run_job(), $all, 'Home and the lists come first, then the hubs, then every review, article, ceremony and category, and no page with a password');
foreach ($all as $path) { same(state($path), 'HIT', "The first visitor of $path does not wait"); }
$report = AAT_Page_Store::report();
same(array($report['mode'], $report['scope'], $report['rows'], $report['run']['pages'], $report['run']['left'], $report['run']['drawn'], $report['run']['error']), array('on', 'site', 20, 20, 0, 20, ''), 'The report of /status');
same(next_run_in() > 250, true, 'With all pages in the store the job rests');
same(run_job(), array(), 'The next run finds nothing to do');
let_time_pass(1900);
same(run_job(), array_slice($all, 0, 11), 'After half an hour it renews Home, the lists and the hubs');
let_time_pass(86500);
same(count(run_job()), 20, 'After a day it renews all pages');
let_time_pass(60);
save_post(array('ID' => 11, 'post_title' => 'Heat, again'));
AAT_Page_Store::flush();
let_time_pass(20);
same(run_job(), array('/reviews/heat/', '/film/heat-1995/', '/', '/reviews/', '/journal/', '/film/'), 'After an edit it draws what shows the edit, and no other page');
same(run_job(), array(), 'It does this one time');

/* ---- A run that goes wrong -------------------------------------------------------------------------- */

forget_everything();
$asked = 0;
$GLOBALS['before_request'] = static function ($url) use (&$asked) { if (++$asked === 3) { throw new RuntimeException('The server ends this run.'); } };
wp_clear_scheduled_hook(AAT_Page_Store::RUN_HOOK);
try { do_action(AAT_Page_Store::RUN_HOOK); } catch (RuntimeException $end) {}
same(array($asked, next_run_in() > 50 && next_run_in() <= 60), array(3, true), 'When the server ends a run, the next one is planned already');
same(run_job(), array(), 'It does not run beside another one');
$wpdb->query('DELETE FROM locks');
same(run_job(), array_values(array_diff($all, array('/', '/reviews/', '/journal/'))), 'The next run goes on, without the page that ended the last one');
same(AAT_Page_Store::report()['run']['waiting'], array('/journal/'), 'That page waits');
same(strpos(AAT_Page_Store::report()['run']['error'], 'the run ended at /journal/') !== false, true, 'The report names it');

forget_everything();
update_option('ledger_fails', 'yes');
foreach (array(60, 60, 60, 3600) as $number => $seconds) {
    same(array(run_job(), next_run_in() > $seconds - 10 && next_run_in() <= $seconds), array(array(), true), 'Without a list of the pages the job tries 3 times, then once an hour (try ' . ($number + 1) . ')');
    $wpdb->query('DELETE FROM locks');
}
same(strpos(AAT_Page_Store::report()['run']['error'], 'Error: Call to private method') !== false, true, 'The report gives the reason');
delete_option('ledger_fails');
same(count(run_job()), 20, 'When the reason is gone the job draws all pages');

forget_everything();
$GLOBALS['before_request'] = static function ($url) {
    if (substr($url, -7) === '/about/') { touch(AAT_SITE_DIR . '/themes/lunara/style.css', time() - 50); }
};
do_action(AAT_Page_Store::RUN_HOOK);
unset($GLOBALS['before_request']);
same(array(AAT_Page_Store::report()['rows'], AAT_Page_Store::report()['run']['waiting']), array(5, array()), 'A release during a run: the pages after it are not kept in its first minute, and none of them has to wait');
let_time_pass(100);
same(run_job(), $all, 'The run after it draws all pages with the new look');

forget_everything();
save_post(array('ID' => 4, 'post_type' => 'page', 'post_name' => 'busy'));
save_post(array('ID' => 5, 'post_type' => 'page', 'post_name' => 'moved'));
save_post(array('ID' => 6, 'post_type' => 'page', 'post_name' => 'no-cache'));
AAT_Page_Store::flush();
update_option(AAT_Page_Store::FIRST_OPTION, array());
let_time_pass(100);
$asked = run_job();
same(array(end($asked), next_run_in() > 250), array('/busy/', true), 'When the site has a problem the run stops and leaves it alone for 5 minutes');
same(count(run_job()), 23 - count($asked), 'Then it goes on with the other pages');
same(array(run_job(), AAT_Page_Store::report()['run']['waiting']), array(array(), array('/no-cache/', '/moved/', '/busy/')), 'A page that cannot be kept is not asked for again and again');

same($wpdb->errors, array(), 'No error of the database');

/* ---- Rows that nobody can get, and the switches -------------------------------------------------------- */

$rows = AAT_Page_Store::report()['rows'];
$now = strtok(get_option(AAT_Page_Store::NOTED_OPTION), ',');
$wpdb->query("INSERT INTO wp_aat_page_store (cache_key, generation, path, html, bytes, stored_at) VALUES ('old', 'another', '/x/', 'x', 1, " . time() . ")");
$wpdb->query("INSERT INTO wp_aat_page_store (cache_key, generation, path, html, bytes, stored_at) VALUES ('older', '$now', '/y/', 'x', 1, " . (time() - AAT_Page_Store::MAX_AGE - 10) . ")");
do_action('aat_page_store_daily');
same(AAT_Page_Store::report()['rows'], $rows, 'The daily job deletes the rows of an old look and those that are too old');
$wpdb->query('WITH RECURSIVE n(i) AS (SELECT 1 UNION ALL SELECT i + 1 FROM n WHERE i < ' . (AAT_Page_Store::MAX_ROWS + 700) . ") INSERT INTO wp_aat_page_store SELECT 'n' || i, '$now', '/z/', 'x', 1, " . (time() - 5000) . ' FROM n');
do_action('aat_page_store_daily');
same(array(AAT_Page_Store::report()['rows'], state('/reviews/heat/')), array(AAT_Page_Store::MAX_ROWS, 'HIT'), 'It deletes the oldest pages when there are too many');

update_option(AAT_Page_Store::SCOPE_OPTION, 'oscars');
same(array(state('/reviews/heat/'), state('/'), state('/oscars/ceremony/3/'), state('/oscars/ceremonies-page/')), array('none', 'none', 'HIT', 'HIT'), 'The scope "oscars" keeps the store to the pages of the ledger');
forget_everything();
same(run_job(), array('/oscars/ceremonies-page/', '/oscars/categories/', '/oscars/ceremony/3/', '/oscars/ceremony/2/', '/oscars/ceremony/1/', '/oscars/category/best-picture/', '/oscars/category/directing/'), 'And the job too');
delete_option(AAT_Page_Store::SCOPE_OPTION);
update_option('blog_public', '0');
same(array(state('/oscars/ceremony/3/'), run_job()), array('none', array()), 'A site that is not public has no store');
update_option('blog_public', '1');
update_option('aat_page_store_mode', 'off');
same(array(state('/oscars/ceremony/3/'), run_job()), array('none', array()), 'The switch turns the store off');
delete_option('aat_page_store_mode');

/* ---- A server that cannot end an answer before its work ---------------------------------------------------- */

$plain = start_site($folder, array('AAT_SITE_WITHOUT_FPM' => '1', 'AAT_SITE_URL' => $site));
$site = $plain;
putenv('AAT_SITE_URL=' . $site);
forget_everything();
visit('/oscars/ceremony/98/?ledger=full');
let_time_pass(90000);
visit('/oscars/ceremony/98/?ledger=full');
same(array_keys(get_option(AAT_Page_Store::FIRST_OPTION)), array('/oscars/ceremony/98/?ledger=full'), 'There the next run draws the old page');

// A message names its file. One that does not is about the PHP of this machine.
same(preg_grep('#(?:Warning|Notice|Fatal error|Deprecated): .* in /#', file($folder . '/server.log')), array(), 'No message of PHP');
echo "Page store runtime passed: {$checks} checks.\n";
