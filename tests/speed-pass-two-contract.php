<?php
/**
 * 2.8.13 speed pass two: cheaper misses, and pages that are safe to cache.
 *
 * Run: php tests/speed-pass-two-contract.php
 */
$root = dirname(__DIR__);
$plugin = file_get_contents($root . '/academy-awards-table.php');
$entity = file_get_contents($root . '/includes/class-aat-entity-page.php');
$fail = array();
$check = function ($ok, $msg) use (&$fail) { if (!$ok) { $fail[] = $msg; } };

// Links never echo the visitor's own query string into a cacheable page.
$check(preg_match('/(add|remove)_query_arg\(\s*\'[a-z]+\'(\s*,\s*\'[a-z]+\')?\s*\)/', $entity) === 0, 'Every add_query_arg/remove_query_arg in the Oscars templates has a canonical base URL.');

// Read-API answers survive deploys that do not change their shape.
$probe = function ($build) use ($root) {
    $process = proc_open(array(PHP_BINARY, $root . '/tests/read-api-cache-build-fixture.php', $build), array(0 => array('pipe', 'r'), 1 => array('pipe', 'w'), 2 => array('pipe', 'w')), $pipes);
    if (!is_resource($process)) { throw new RuntimeException('Could not start the API cache fixture.'); }
    fclose($pipes[0]);
    $output = stream_get_contents($pipes[1]); fclose($pipes[1]);
    $error = stream_get_contents($pipes[2]); fclose($pipes[2]);
    if (proc_close($process) !== 0) { throw new RuntimeException('API cache fixture failed: ' . $error); }
    $data = json_decode($output, true);
    if (!is_array($data)) { throw new RuntimeException('API cache fixture returned invalid JSON.'); }
    return $data;
};
$before = $probe('fixture-before-deploy');
$after = $probe('fixture-after-deploy');
$check($before['key'] !== '' && $before['key'] === $after['key'], 'Unchanged API answers keep the same cache key across different running builds.');
$check($before['schema_in_key'] && $after['schema_in_key'], 'The API response schema participates in the actual cache-key serialization.');
$check($before['data']['plugin_version'] === 'fixture-before-deploy' && $after['data']['plugin_version'] === 'fixture-after-deploy', '/status replaces a cached old build with the running plugin version.');
$check($before['data']['dataset']['nominations'] === 123 && $after['data']['dataset']['nominations'] === 123, 'Version reporting preserves the cached dataset without a rebuild.');

if ($fail) { fwrite(STDERR, implode("\n", $fail) . "\n"); exit(1); }
echo "Speed pass two contract OK.\n";
