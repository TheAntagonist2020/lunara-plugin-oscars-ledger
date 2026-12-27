<?php
/**
 * A portrait import reaches the page of its person at once.
 *
 * Run: php tests/portrait-import-retires-pages-runtime.php
 *
 * The three portrait importers (manual batch, adoption of an existing
 * attachment, TMDB profile) end in retire_person_portrait_caches(): the
 * resolver's transient goes, and the page store takes out the page of the
 * person (tests/page-store-runtime.php checks what the store does then).
 */
class AAT_Page_Store {
    public static $gone = array();
    public static function content_changed($gone = array()) { self::$gone[] = $gone; }
}

$GLOBALS['deleted_transients'] = array();
function delete_transient($key) { $GLOBALS['deleted_transients'][] = $key; return true; }

$source = file_get_contents(dirname(__DIR__) . '/academy-awards-table.php');
if (!preg_match('/\n    private function retire_person_portrait_caches\(/', $source, $m, PREG_OFFSET_CAPTURE)) { fwrite(STDERR, "Missing retire_person_portrait_caches()\n"); exit(1); }
$method = ''; $depth = 0; $opened = false;
foreach (token_get_all('<?php ' . substr($source, $m[0][1])) as $token) {
    if (is_array($token)) { if ($token[0] !== T_OPEN_TAG) $method .= $token[1]; continue; }
    $method .= $token;
    if ($token === '{') { ++$depth; $opened = true; }
    if ($token === '}' && --$depth === 0 && $opened) break;
}
eval('class Portrait_Importer {' . $method . ' public function retire($id) { return $this->retire_person_portrait_caches($id); } }');

$checks = 0;
function pr_assert($ok, $message) { global $checks; ++$checks; if (!$ok) { fwrite(STDERR, "FAIL: $message\n"); exit(1); } }

$importer = new Portrait_Importer();
$importer->retire(' NM0000759 ');
pr_assert($GLOBALS['deleted_transients'] === array('aat_person_profile_attachment_v2_nm0000759'), 'The resolver\'s transient for the person goes (id normalised).');
pr_assert(AAT_Page_Store::$gone === array(array('/oscars/name/nm0000759/')), 'The stored page of the person goes, and all others are old.');

$GLOBALS['deleted_transients'] = array();
$importer->retire('');
pr_assert($GLOBALS['deleted_transients'] === array() && count(AAT_Page_Store::$gone) === 1, 'An empty person id retires nothing.');

// Every importer ends in the helper: the three methods that write a verified portrait.
foreach (array('import_manual_person_profile_image', 'adopt_existing_person_portrait_attachment', 'import_tmdb_person_profile_portrait') as $name) {
    if (!preg_match('/\n    private function ' . $name . '\(/', $source, $mm, PREG_OFFSET_CAPTURE)) { fwrite(STDERR, "Missing $name()\n"); exit(1); }
    $body = ''; $depth = 0; $opened = false;
    foreach (token_get_all('<?php ' . substr($source, $mm[0][1])) as $token) {
        if (is_array($token)) { if ($token[0] !== T_OPEN_TAG) $body .= $token[1]; continue; }
        $body .= $token;
        if ($token === '{') { ++$depth; $opened = true; }
        if ($token === '}' && --$depth === 0 && $opened) break;
    }
    pr_assert(strpos($body, '$this->retire_person_portrait_caches($person_id)') !== false && strpos($body, "delete_transient('aat_person_profile_attachment_v2_'") === false, "$name() retires through the helper, not a bare transient delete.");
}

echo "portrait-import-retires-pages-runtime: $checks checks passed.\n";
