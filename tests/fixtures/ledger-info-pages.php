<?php
/**
 * The list of ceremonies, the Explorer and the about page over the bundled dataset, for the PHP
 * tests and for the browser test. Most films and people have a picture. Some have none, so a
 * page also shows what it does without one. Every third film has a wide still.
 *
 * As a program it is the site for the browser tests (tests/tools/info-pages.cjs): it reads one name
 * in each line and answers with one line of JSON.
 *
 *   ceremonies | about | explore?decade=1970   the page: its HTML and the files that it asks for
 *   fragment?by=person                         what the Explorer gets for ?by=person&fragment=1
 *   rest/search?q=titanic                      the answer of a REST route of the plugin
 */
ini_set('memory_limit', '512M');
require_once dirname(__DIR__) . '/ledger-sqlite-fixture.php';
foreach (array('film-stills', 'scenes', 'ledger-live', 'ceremonies-page', 'about-page', 'explorer') as $class) {
    require_once dirname(__DIR__, 2) . '/includes/class-aat-' . $class . '.php';
}

function wp_get_attachment_image($id, $size, $icon, $attributes) {
    $html = '<img src="' . esc_attr(wp_get_attachment_image_url($id, $size)) . '" width="200" height="300"';
    foreach ($attributes as $name => $value) {
        $html .= ' ' . $name . '="' . esc_attr($value) . '"';
    }
    return $html . '>';
}
function selected($actual, $expected, $echo = true) { return (string) $actual === (string) $expected ? ' selected="selected"' : ''; }
function checked($actual, $expected = true, $echo = true) { return $actual == $expected ? ' checked="checked"' : ''; }
function _n($one, $many, $number) { return (int) $number === 1 ? $one : $many; }
function wp_list_pluck($list, $field) { return array_column((array) $list, $field); }

$stills = array();
foreach ($wpdb->get_results('SELECT entity_id, entity_type FROM wp_aat_entities ORDER BY entity_id') as $index => $entity) {
    if ($entity['entity_type'] === 'title' && $index % 9) {
        Academy_Awards_Table::$posters[$entity['entity_id']] = $index;
    } elseif ($entity['entity_type'] === 'name' && $index % 6) {
        Academy_Awards_Table::$portraits[$entity['entity_id']] = $index;
    }
    if ($entity['entity_type'] === 'title' && $index % 3 === 0) {
        $stills[$entity['entity_id']] = "/still{$index}.jpg 1920 1080";
    }
}
update_option('aat_film_stills', $stills);
update_option('aat_explorer_snapshots', 'off');
$wpdb->posts = 'wp_posts';
$wpdb->postmeta = 'wp_postmeta';
$wpdb->exec('CREATE TABLE wp_posts (ID INTEGER PRIMARY KEY, post_title TEXT, post_type TEXT, post_status TEXT, post_mime_type TEXT, post_date TEXT); CREATE TABLE wp_postmeta (post_id INTEGER, meta_key TEXT, meta_value TEXT); CREATE TABLE wp_options (option_name TEXT, option_value TEXT)');
AAT_Read_API::register_routes();
AAT_Atlas::register_routes();

/** The Explorer at one address, as a new request sees it. */
function aat_test_explorer($query) {
    parse_str((string) parse_url($query, PHP_URL_QUERY) ?: ltrim($query, '?'), $_GET);
    $GLOBALS['query_vars'] = array('aat_explore' => '1');
    foreach (array('state', 'page', 'page_generation') as $name) {
        (new ReflectionProperty('AAT_Explorer', $name))->setValue(null, null);
    }
    return AAT_Explorer::page();
}

/** A part of a page, to ask with XPath. */
function aat_test_dom($html) {
    $document = new DOMDocument();
    $quiet = libxml_use_internal_errors(true);
    $document->loadHTML('<?xml encoding="utf-8"?><body>' . $html . '</body>');
    libxml_clear_errors();
    libxml_use_internal_errors($quiet);
    return new DOMXPath($document);
}

/** What the site answers for one name (see above). */
function aat_test_answer($name) {
    list($page, $query) = array_pad(explode('?', $name, 2), 2, '');
    if (strpos($page, 'rest/') === 0) {
        parse_str($query, $values);
        $request = new WP_REST_Request('GET', '/' . AAT_Read_API::NS . substr($page, 4));
        foreach ($values as $key => $value) {
            $request->set_param($key, $value);
        }
        return rest_do_request($request)->get_data();
    }
    $GLOBALS['files'] = array();
    if ($page === 'ceremonies') {
        AAT_Ceremonies_Page::enqueue();
        $html = AAT_Ceremonies_Page::render();
    } elseif ($page === 'about') {
        AAT_About_Page::enqueue();
        $html = AAT_About_Page::render();
    } else {
        aat_test_explorer($query);
        if ($page === 'fragment') {
            return AAT_Explorer::fragment_data();
        }
        AAT_Explorer::enqueue();
        $html = AAT_Explorer::render_page();
    }
    return array('html' => $html, 'files' => $GLOBALS['files']);
}

if (realpath((string) ($_SERVER['SCRIPT_FILENAME'] ?? '')) === __FILE__) {
    while (($name = fgets(STDIN)) !== false) {
        echo json_encode(aat_test_answer(trim($name)), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR), "\n";
    }
}
