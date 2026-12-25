<?php
/**
 * 2.8.18: the rollup of a ceremony counts categories that have a winner, not winner
 * rows ("44/28"), and uploaded posters reach card backdrops.
 *
 * Run: php tests/ceremony-record-contract.php
 */
$root = dirname(__DIR__);
$main = file_get_contents($root . '/academy-awards-table.php');
$fail = function ($msg) { fwrite(STDERR, "FAIL: $msg\n"); exit(1); };

if (strpos($main, "'winner_categories' => count(array_unique(array_column(\$winner_rows, 'canonical_category')))") === false) {
    $fail('The rollup counts categories with a winner, not winner rows.');
}
if (!preg_match("/\\\$out\['poster_html'\] = \\\$poster_html;.{0,300}\\\$out\['poster_url'\] = \\\$poster_src;/s", $main)) {
    $fail('An uploaded poster also fills poster_url for card backdrops.');
}
echo "Ceremony record contract passed: 2 checks.\n";
