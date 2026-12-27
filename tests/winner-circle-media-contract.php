<?php

$root = dirname(__DIR__);
$css = implode("\n", array_map(static function ($sheet) use ($root) { return (string) file_get_contents($root . '/assets/css/' . $sheet); }, array('ledger-base.css', 'ledger-profile.css', 'ledger-table.css'))); // 2.8.29: the route sheets in cascade order
$failures = array();

$assert = function ($condition, $message) use (&$failures) {
    if (!$condition) {
        $failures[] = $message;
    }
};

// One media shape for the whole grid. Posters and portraits are both 2:3, so the
// box fits either with no crop.
$assert(preg_match('/\.aat-winner-circle-media \{[^}]*aspect-ratio: 2 \/ 3;/s', $css) === 1, 'The base winner media rule should use the 2:3 shape.');
$assert(preg_match('/\.aat-winner-circle-media \{[^}]*aspect-ratio: 16 \/ 10;/s', $css) === 0, 'The old 16/10 media box should be gone.');
$assert(preg_match('/\.aat-winner-circle-media \{[^}]*box-sizing: border-box;/s', $css) === 1, 'The media box needs border-box.');
$assert(preg_match('/\.aat-winner-circle-media\.is-portrait img[^}]*object-position: center 18%;/s', $css) === 1, 'Portraits should crop from the top so faces survive.');

$assert(preg_match('/@media \(max-width: 720px\)/', $css) === 1, 'The phone breakpoint should exist.');
// The phone rules: every 720px block across the route sheets, joined.
$phone_block = '';
$cursor = 0;
while (($phone_open = strpos($css, '@media (max-width: 720px)', $cursor)) !== false) {
    $brace = strpos($css, '{', $phone_open);
    $depth = 0;
    for ($i = $brace; $i < strlen($css); $i++) {
        if ($css[$i] === '{') { $depth++; } elseif ($css[$i] === '}') { $depth--; if ($depth === 0) { break; } }
    }
    $phone_block .= substr($css, $phone_open, $i - $phone_open + 1) . "\n";
    $cursor = $i + 1;
}

// The theme sets body.aat-shell-page .aat-hub-chip to inline-flex, which beats the
// plugin's stacked chip. On a phone that squeezed title and counts into one row and
// broke words mid-letter ("DUN/E", "BELFAS/T", "NOMINATION/S").
$assert(strpos($phone_block, 'body.aat-shell-page .aat-hub-chip-rich') !== false, 'The phone rules should out-specify the theme chip rule.');
$assert(preg_match('/body\.aat-shell-page \.aat-hub-chip-rich \{[^}]*display: grid !important;/s', $phone_block) === 1, 'Rich chips should stack on phones.');
$assert(preg_match('/body\.aat-shell-page \.aat-hub-chip-rich > \* \{[^}]*word-break: normal;/s', $phone_block) === 1, 'Chip contents should never break inside a word.');
$assert(preg_match('/body\.aat-shell-page \.aat-hub-chip-rich > \* \{[^}]*hyphens: none;/s', $phone_block) === 1, 'Chip contents should not hyphenate.');

if ($failures) {
    fwrite(STDERR, implode("\n", $failures) . "\n");
    exit(1);
}

echo "Winner circle media contract OK.\n";
