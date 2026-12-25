<?php

$root = dirname(__DIR__);
$css = implode("\n", array_map(static function ($sheet) use ($root) { return (string) file_get_contents($root . '/assets/css/' . $sheet); }, array('ledger-base.css', 'ledger-hub.css', 'ledger-profile.css', 'ledger-table.css'))); // 2.8.29: the four route sheets in cascade order
$failures = array();

$assert = function ($condition, $message) use (&$failures) {
    if (!$condition) {
        $failures[] = $message;
    }
};

// One media shape for the whole grid. Posters and portraits are both 2:3, so the
// box fits either with no crop; the .aat-hub-page block is what actually applies.
$assert(preg_match('/\.aat-winner-circle-media \{[^}]*aspect-ratio: 2 \/ 3;/s', $css) === 1, 'The base winner media rule should use the 2:3 shape that the hub-page rule enforces.');
$assert(preg_match('/\.aat-winner-circle-media \{[^}]*aspect-ratio: 16 \/ 10;/s', $css) === 0, 'The old 16/10 media box should be gone.');
$assert(preg_match('/\.aat-hub-page \.aat-winner-circle-media,[^{]*\{[^}]*aspect-ratio: 2 \/ 3;/s', $css) === 1, 'The effective hub-page media rule should keep one aspect ratio.');
$assert(preg_match('/\.aat-winner-circle-media \{[^}]*box-sizing: border-box;/s', $css) === 1, 'The media box needs border-box.');
$assert(preg_match('/\.aat-winner-circle-media\.is-portrait img[^}]*object-position: center 18%;/s', $css) === 1, 'Portraits should crop from the top so faces survive.');

// Phones first: one column of 40+ full-height cards is an endless scroll, so the
// phone layout is thumbnail-left/text-right with no forced card height.
$assert(preg_match('/@media \(max-width: 720px\)/', $css) === 1, 'The phone breakpoint should exist.');
// The phone rules: every 720px block across the route sheets, joined (2.8.29: the winner-card rules sit in the hub
// sheet and the chip rules in the base sheet, so the block is gathered rather than sliced).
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
$assert(strpos($phone_block, 'grid-template-columns: 104px minmax(0, 1fr);') !== false, 'The phone winner-card rules should live in the 720px breakpoint.');
$assert(strpos($phone_block, 'grid-template-columns: 104px minmax(0, 1fr);') !== false, 'Phone cards should put the media in a fixed left column.');
$assert(preg_match('/\.aat-hub-page \.aat-winner-circle-card,[^{]*\{[^}]*min-height: 0;/s', $phone_block) === 1, 'Phone cards should drop the desktop minimum height.');
$assert(strpos($phone_block, 'grid-row: 2 / span 3;') !== false, 'The phone media box should span the text rows beside it.');
$assert(preg_match('/\.aat-hub-page \.aat-winner-circle-title,[^{]*\{\s*grid-column: 2;/s', $phone_block) === 1, 'Phone text should sit in the second column.');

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
