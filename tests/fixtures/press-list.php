<?php
/** The rows of a ceremony, and a list in the form of the press office of the Academy that is made from them. */

/** @return array<string,array<int,array<string,string>>> Race => the rows of data/oscars.csv. */
function press_rows($ceremony) {
    $file = fopen(dirname(__DIR__, 2) . '/data/oscars.csv', 'r');
    $header = array_map(function ($name) { return trim((string) preg_replace('/^\xEF\xBB\xBF/', '', $name)); }, fgetcsv($file, 0, "\t", '"', ''));
    $races = array();
    while (($line = fgetcsv($file, 0, "\t", '"', '')) !== false) {
        $row = array_combine($header, array_pad($line, count($header), ''));
        foreach (AAT_Nominee_List::RACES as $race => $about) {
            if ((int) $row['Ceremony'] === $ceremony && $row['CanonicalCategory'] === $about[2]) {
                $races[$race][] = $row;
            }
        }
    }
    return $races;
}

/** The headings of the press release of January 22, 2026. */
function press_headings() {
    return array(
        'best-actor' => 'Performance by an actor in a leading role', 'best-supporting-actor' => 'Performance by an actor in a supporting role',
        'best-actress' => 'Performance by an actress in a leading role', 'best-supporting-actress' => 'Performance by an actress in a supporting role',
        'best-animated-feature' => 'Best animated feature film of the year', 'best-animated-short' => 'Best animated short film',
        'best-casting' => 'Achievement in casting', 'best-cinematography' => 'Achievement in cinematography', 'best-costume-design' => 'Achievement in costume design',
        'best-director' => 'Achievement in directing', 'best-documentary-feature' => 'Best documentary feature film', 'best-documentary-short' => 'Best documentary short film',
        'best-editing' => 'Achievement in film editing', 'best-international-feature' => 'Best international feature film of the year', 'best-live-action-short' => 'Best live action short film',
        'best-makeup-and-hairstyling' => 'Achievement in makeup and hairstyling', 'best-original-score' => 'Achievement in music written for motion pictures (Original score)',
        'best-original-song' => 'Achievement in music written for motion pictures (Original song)', 'best-picture' => 'Best motion picture of the year',
        'best-production-design' => 'Achievement in production design', 'best-sound' => 'Achievement in sound', 'best-visual-effects' => 'Achievement in visual effects',
        'best-adapted-screenplay' => 'Adapted screenplay', 'best-original-screenplay' => 'Original screenplay',
    );
}

/** @param bool $columns Whether the jobs, and the titles of the songs, come before the names, as in a text that is copied from the PDF. */
function press_list($races, $columns) {
    $cut = function ($text) { return wordwrap($text, 72, "\n"); };
    $quote = function ($title) { return '“' . $title . '”'; };
    $text = "NOMINATIONS BY CATEGORY – 99TH AWARDS\n";
    $page = 1;
    foreach (press_headings() as $race => $heading) {
        $credits = array();
        $text .= ' ' . $heading . "\n";
        foreach ($races[$race] ?? array() as $at => $row) {
            $studio = ' (' . array('Warner Bros.', 'Sony Pictures Classics', 'MasterClass/CNN Films', 'Neon')[$at % 4] . ') ';
            $name = preg_replace('/; (?=Story|Script|In coll|Lyric|Co-)/', "\n", $row['Name']);
            if (AAT_Nominee_List::RACES[$race][1] === 'Acting') {
                $text .= $cut($name . ' in ' . $quote($row['Film']) . $studio);
            } elseif ($race === 'best-original-song') {
                $text .= $cut($quote($row['Detail']) . ' from ' . $quote($row['Film']) . $studio) . ($columns ? '' : "\n" . $name);
                $credits[] = $cut($name);
            } elseif ($race === 'best-production-design') {
                $text .= $quote($row['Film']) . $studio . ($columns ? "Production Design:\nSet Decoration:\n" . str_replace('; Set Decoration: ', "\n", substr($name, 19)) : str_replace('; ', "\n", $name));
            } elseif ($race === 'best-international-feature') {
                $text .= $quote($row['Film']) . "\nA CinemaScópio Production\n" . $name;
            } elseif ($race === 'best-picture' || ($race === 'best-documentary-feature' && $at % 2)) {
                $text .= $quote($row['Film']) . ($race === 'best-picture' ? $studio : '') . "\nAn Element Pictures, Fruit Tree and Square Peg Production\n" . $cut($name);
            } else {
                $text .= $cut($quote($row['Film']) . $studio . $name);
            }
            $text .= "\n" . ($at === 2 ? "Academy of Motion Picture Arts and Sciences\n" . $page++ . "\n" : '');
        }
        $text .= $columns ? implode("\n", $credits) . "\n" : '';
    }
    return $text . "NOMINATIONS BY PICTURE\nSinners (Warner Bros.) 16\nActor in a Leading Role - Michael B. Jordan\nProduction Design\nHannah Beachler\nDirecting\nRyan Coogler\n";
}
