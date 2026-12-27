<?php
/** Temporary: every kind of page of the real theme with the real ledger, through the store. */
$folder = '/tmp/aat-site';
function wp($arguments) { global $folder; return trim((string) shell_exec('wp --path=' . $folder . '/wordpress ' . $arguments . ' 2>&1')); }
function ask($path) {
    $headers = array();
    $handle = curl_init('http://127.0.0.1:8080' . $path);
    curl_setopt_array($handle, array(CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 60, CURLOPT_HEADERFUNCTION => static function ($h, $line) use (&$headers) { $p = explode(':', $line, 2); if (isset($p[1])) { $headers[strtolower($p[0])][] = trim($p[1]); } return strlen($line); }));
    $html = (string) curl_exec($handle);
    return array('state' => $headers['x-aat-store'][0] ?? 'none', 'code' => curl_getinfo($handle, CURLINFO_RESPONSE_CODE), 'ms' => (int) round(1000 * curl_getinfo($handle, CURLINFO_TOTAL_TIME)), 'html' => $html, 'headers' => $headers);
}
ask('/');
wp("db query \"UPDATE wp_options SET option_value = option_value - 100 WHERE option_name = 'aat_page_store_changed'\"");
$paths = array_merge(array('/'), json_decode(file_get_contents($folder . '/paths.json'), true), array('/oscars/', '/oscars/ceremonies-page/', '/oscars/categories-page/', '/oscars/about-this-database-page/', '/oscars/ceremonies/', '/oscars/ceremony/70/', '/oscars/ceremony/98/', '/oscars/category/best-picture/', '/oscars/title/tt0120338/', '/oscars/name/nm0000116/', '/oscars/company/co0007143/', '/oscars/explore/', '/oscars/wall/', '/oscars/connect/', '/oscars/race/', '/oscars/play/', '/no-such-page/', '/?s=mann'));
foreach ($paths as $path) {
    $a = ask($path); $b = ask($path);
    preg_match_all('#<link[^>]+rel=[\'"]stylesheet[\'"][^>]*>#', $b['html'], $links);
    $files = array(); $wide = array();
    foreach ($links[0] as $link) { if (preg_match('#href=[\'"][^\'"]*/([^/\'"?]+\.css)#', $link, $m)) { $files[] = $m[1]; } }
    preg_match('/page-([a-z]+)-core/', implode(' ', $files) . ' ' . $b['html'], $type);
    printf("%-46s %3d %-4s>%-5s %s %5d>%3d ms %4d KB  type=%-8s %s\n", $path, $a['code'], $a['state'], $b['state'], $a['html'] === $b['html'] ? 'same ' : 'OTHER', $a['ms'], $b['ms'], strlen($a['html']) / 1024, $type[1] ?? '-', implode(' ', $files));
    if ($a['code'] === 200 && $b['state'] !== 'HIT') {
        preg_match('/.{60}nonce.{60}/s', $a['html'], $nonce);
        echo '      headers: ', json_encode(array_diff_key($a['headers'], array_flip(array('date', 'server', 'connection', 'transfer-encoding')))), ' nonce: ', json_encode($nonce[0] ?? ''), "\n";
    }
}
echo ask('/wp-json/lunara-ledger/v1/status?' . mt_rand())['html'], "\n";
for ($n = 0; $n < 6; $n++) {
    echo wp('cron event run aat_page_store_warm'), "\n";
    $report = json_decode(ask('/wp-json/lunara-ledger/v1/status?' . mt_rand())['html'], true)['page_store'] ?? array();
    echo json_encode($report), "\n";
    if (($report['run']['left'] ?? 1) === 0) { break; }
}
echo "\nPHP messages:\n", implode("\n", array_slice(array_unique(preg_replace('/^\[[^\]]*\] /', '', is_file($folder . '/php.log') ? file($folder . '/php.log', FILE_IGNORE_NEW_LINES) : array())), 0, 30)), "\n";
