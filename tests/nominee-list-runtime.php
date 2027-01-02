<?php
/**
 * The reader of the official list of nominees. The lists of the last 2 years are made again from the
 * rows of the ledger, in the form that the Academy gives to the press: cut lines, page numbers, the
 * line of the production, 2 jobs before 2 names. Each row must come back as the ledger has it.
 */

define('ABSPATH', __DIR__);
require dirname(__DIR__) . '/includes/class-aat-nominee-list.php';
require __DIR__ . '/fixtures/press-list.php';

$checks = 0;
function same($actual, $wanted, $message) {
    global $checks;
    $checks++;
    if ($actual !== $wanted) {
        fwrite(STDERR, "FAIL: $message\n  wanted " . json_encode($wanted, JSON_UNESCAPED_UNICODE) . "\n  got    " . json_encode($actual, JSON_UNESCAPED_UNICODE) . "\n");
        exit(1);
    }
}

/* ---- The lists of 2 real years ----------------------------------------------- */

foreach (array(97, 98) as $ceremony) {
    $ledger = press_rows($ceremony);
    foreach (array('with 2 columns' => true, 'in one column' => false) as $form => $columns) {
        $read = AAT_Nominee_List::read(press_list($ledger, $columns));
        same(array_keys($read), array_keys(array_intersect_key(AAT_Nominee_List::RACES, $ledger)), "The list of $ceremony $form has all its races");
        foreach ($ledger as $race => $rows) {
            same(count($read[$race]), count($rows), "$race of $ceremony $form has each nomination one time");
            foreach ($rows as $at => $row) {
                same($read[$race][$at]['film'], $row['Film'], "The film in $race of $ceremony $form");
                same($read[$race][$at]['song'], $race === 'best-original-song' ? $row['Detail'] : '', "The song in $race of $ceremony $form");
                same($read[$race][$at]['name'], $row['Name'], "The credit of {$row['Film']} in $race of $ceremony $form");
                same(implode('|', $read[$race][$at]['people']), $race === 'best-international-feature' ? '' : $row['Nominees'], "The people of {$row['Film']} in $race of $ceremony $form");
            }
        }
    }
}
same(array_sum(array_column(AAT_Nominee_List::RACES, 4)), 125, 'The Academy names 125 nominations in 24 races');

/* ---- Other forms ------------------------------------------------------------- */

$read = AAT_Nominee_List::read("Best Actor\n• Timothée Chalamet, “Marty Supreme”\n• Michael B. Jordan – “Sinners”\n\nBest Casting\n“Hamnet,” Nina Gold\n“Sinners” – Francine Maisler\n\nBest Director\nChloé Zhao, “Hamnet”\n\nBest Picture\n“Sinners,” Zinzi Coogler, Sev Ohanian and Ryan Coogler, producers\n“The Secret Agent,” Emilie Lesclaux");
same(array_column($read['best-actor'], 'name'), array('Timothée Chalamet', 'Michael B. Jordan'), 'The names of a newspaper');
same(array_column($read['best-actor'], 'film'), array('Marty Supreme', 'Sinners'), 'The films of a newspaper');
same(array_column($read['best-casting'], 'name'), array('Nina Gold', 'Francine Maisler'), 'A comma inside the quotes, and a dash after them');
same($read['best-director'][0], array('film' => 'Hamnet', 'song' => '', 'name' => 'Chloé Zhao', 'people' => array('Chloé Zhao')), 'A name before its film, also for a director');
same(array_column($read['best-picture'], 'name'), array('Zinzi Coogler, Sev Ohanian and Ryan Coogler, Producers', 'Emilie Lesclaux, Producer'), 'The form of the ledger for producers');

$read = AAT_Nominee_List::read("Best international feature film of the year\n\"The Secret Agent\" A CinemaScópio Production Brazil\n\"Sirāt\" Spain\nAchievement in music written for motion pictures (Original\nscore)\n\"Sinners\" (Warner Bros.) Ludwig Goransson\nSome words of the press office");
same(array_column($read['best-international-feature'], 'name'), array('Brazil', 'Spain'), 'The country, without the line of the production');
same($read['best-original-score'][0]['film'], 'Sinners', 'A heading on 2 lines');
same(AAT_Nominee_List::read("The nominations come on January 21.\nBe there!"), array(), 'A text without a race');

echo "The list of the nominees: $checks checks passed.\n";
