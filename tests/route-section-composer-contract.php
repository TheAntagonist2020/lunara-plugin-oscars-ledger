<?php

$root = dirname(__DIR__);

$files = array(
    'templates/entity-page.php',
);

$failures = array();

$assert = function ($condition, $message) use (&$failures) {
    if (!$condition) {
        $failures[] = $message;
    }
};

$source = array();
foreach ($files as $relative_path) {
    $path = $root . '/' . $relative_path;
    $source[$relative_path] = is_file($path) ? file_get_contents($path) : false;
    $assert(is_string($source[$relative_path]) && $source[$relative_path] !== '', "{$relative_path} should be readable.");
}

$entity_template = is_string($source['templates/entity-page.php']) ? $source['templates/entity-page.php'] : '';

$section_keys = function ($haystack) {
    preg_match_all("/\\\$aat_sections\\['([a-z-]+)'\\]\\s*=\\s*ob_get_clean\\(\\)/", $haystack, $matches);
    return isset($matches[1]) ? $matches[1] : array();
};

// The composer filter must exist, applied over the collected section map
// with the route context as the second argument.
$assert(substr_count($entity_template, "apply_filters('aat_entity_route_sections', \$aat_sections, \$aat_route_context)") === 1, 'Entity template should apply aat_entity_route_sections exactly once.');
$assert(strpos($entity_template, "implode('', apply_filters('aat_entity_route_sections'") !== false, 'Entity composer should re-emit sections via implode so default output stays byte-identical.');
$assert(strpos($entity_template, '$aat_route_context = $aat->get_route_context()') !== false, 'Entity composer should derive its route context from the plugin route helper.');

// Entity template: default section-key order must match the current template order.
$expected_entity_sections = array(
    'breadcrumbs',
    'hero',
    'latest-result',
    'stats-bar',
    'review-module',
    'oscar-history',
    'filmography',
    'related-reviews',
    'ledger-motion',
    'crossroads',
    'footer',
);
$entity_sections = $section_keys($entity_template);
$assert($entity_sections === $expected_entity_sections, 'Entity composer sections should keep the current template order: ' . implode(', ', $expected_entity_sections) . ' (got: ' . implode(', ', $entity_sections) . ').');

// Composer paths must stay anonymous and cache-safe: no nonces, no cookies,
// and no user-conditional output anywhere in the template.
foreach (array(
    'wp_create_nonce',
    'wp_nonce_field',
    'setcookie',
    '$_COOKIE',
    'is_user_logged_in',
    'wp_get_current_user',
) as $forbidden) {
        $assert(strpos($entity_template, $forbidden) === false, "Entity composer paths must not use {$forbidden}.");
}

// Every capture boundary must balance: one ob_start per collected section.
foreach (array('templates/entity-page.php' => $entity_template) as $label => $template) {
    $assert(substr_count($template, 'ob_start();') === substr_count($template, 'ob_get_clean()'), "{$label} composer output buffers should be balanced.");
}

// The 404 fallbacks stay non-cacheable and untouched by the composer.
$assert(strpos($entity_template, 'status_header(404)') !== false, 'Entity 404 handling should remain intact.');
$assert(strpos($entity_template, 'nocache_headers()') !== false, 'Entity 404 responses should remain non-cacheable.');

if ($failures) {
    fwrite(STDERR, implode("\n", $failures) . "\n");
    exit(1);
}

echo "Oscar route section composer contract OK.\n";
