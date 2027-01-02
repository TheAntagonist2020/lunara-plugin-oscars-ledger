<?php
/**
 * Reads the list of nominees that the Academy gives to the press, as somebody copies it
 * from the PDF (2.27.0). A list of a newspaper in the same order works too.
 *
 * A race begins with its heading. Each nomination begins with a title in quotes, and a
 * nomination of an actor with the name. Long lines are cut by the page, so a nomination
 * goes on until the next one begins. Nothing is looked up here: AAT_Nominees does that.
 */

if (!defined('ABSPATH')) {
    exit;
}

final class AAT_Nominee_List {

    /** Race => its name, its class, its canonical category and its category in the ledger, and how many nominations it has. In the order of the Academy. */
    const RACES = array(
        'best-actor' => array('Best Actor', 'Acting', 'ACTOR IN A LEADING ROLE', 'ACTOR IN A LEADING ROLE', 5),
        'best-supporting-actor' => array('Best Supporting Actor', 'Acting', 'ACTOR IN A SUPPORTING ROLE', 'ACTOR IN A SUPPORTING ROLE', 5),
        'best-actress' => array('Best Actress', 'Acting', 'ACTRESS IN A LEADING ROLE', 'ACTRESS IN A LEADING ROLE', 5),
        'best-supporting-actress' => array('Best Supporting Actress', 'Acting', 'ACTRESS IN A SUPPORTING ROLE', 'ACTRESS IN A SUPPORTING ROLE', 5),
        'best-animated-feature' => array('Best Animated Feature', 'Title', 'ANIMATED FEATURE FILM', 'ANIMATED FEATURE FILM', 5),
        'best-animated-short' => array('Best Animated Short', 'Title', 'SHORT FILM (Animated)', 'ANIMATED SHORT FILM', 5),
        'best-casting' => array('Best Casting', 'Production', 'CASTING', 'CASTING', 5),
        'best-cinematography' => array('Best Cinematography', 'Production', 'CINEMATOGRAPHY', 'CINEMATOGRAPHY', 5),
        'best-costume-design' => array('Best Costume Design', 'Production', 'COSTUME DESIGN', 'COSTUME DESIGN', 5),
        'best-director' => array('Best Director', 'Directing', 'DIRECTING', 'DIRECTING', 5),
        'best-documentary-feature' => array('Best Documentary Feature', 'Title', 'DOCUMENTARY (Feature)', 'DOCUMENTARY FEATURE FILM', 5),
        'best-documentary-short' => array('Best Documentary Short', 'Title', 'DOCUMENTARY (Short Subject)', 'DOCUMENTARY SHORT FILM', 5),
        'best-editing' => array('Best Editing', 'Production', 'FILM EDITING', 'FILM EDITING', 5),
        'best-international-feature' => array('Best International Feature', 'Title', 'INTERNATIONAL FEATURE FILM', 'INTERNATIONAL FEATURE FILM', 5),
        'best-live-action-short' => array('Best Live Action Short', 'Title', 'SHORT FILM (Live Action)', 'LIVE ACTION SHORT FILM', 5),
        'best-makeup-and-hairstyling' => array('Best Makeup and Hairstyling', 'Production', 'MAKEUP AND HAIRSTYLING', 'MAKEUP AND HAIRSTYLING', 5),
        'best-original-score' => array('Best Original Score', 'Music', 'MUSIC (Original Score)', 'MUSIC (Original Score)', 5),
        'best-original-song' => array('Best Original Song', 'Music', 'MUSIC (Original Song)', 'MUSIC (Original Song)', 5),
        'best-picture' => array('Best Picture', 'Title', 'BEST PICTURE', 'BEST PICTURE', 10),
        'best-production-design' => array('Best Production Design', 'Production', 'ART DIRECTION', 'PRODUCTION DESIGN', 5),
        'best-sound' => array('Best Sound', 'Production', 'SOUND MIXING', 'SOUND', 5),
        'best-visual-effects' => array('Best Visual Effects', 'Production', 'VISUAL EFFECTS', 'VISUAL EFFECTS', 5),
        'best-adapted-screenplay' => array('Best Adapted Screenplay', 'Writing', 'WRITING (Adapted Screenplay)', 'WRITING (Adapted Screenplay)', 5),
        'best-original-screenplay' => array('Best Original Screenplay', 'Writing', 'WRITING (Original Screenplay)', 'WRITING (Original Screenplay)', 5),
    );

    /** What a heading says without "Performance by an", "Achievement in", "Best" and "of the year". */
    const HEADINGS = array(
        'best-actor' => '(?:lead(?:ing)? )?actor(?: in a leading role)?',
        'best-supporting-actor' => 'supporting actor|actor in a supporting role',
        'best-actress' => '(?:lead(?:ing)? )?actress(?: in a leading role)?',
        'best-supporting-actress' => 'supporting actress|actress in a supporting role',
        'best-animated-feature' => 'animated feature(?: film)?',
        'best-animated-short' => 'animated short(?: film)?|short film animated',
        'best-casting' => 'casting',
        'best-cinematography' => 'cinematography',
        'best-costume-design' => 'costume design',
        'best-director' => 'direct(?:ing|or)',
        'best-documentary-feature' => 'documentary feature(?: film)?|documentary',
        'best-documentary-short' => 'documentary short(?: film| subject)?',
        'best-editing' => '(?:film )?editing',
        'best-international-feature' => 'international (?:feature(?: film)?|film)',
        'best-live-action-short' => 'live action short(?: film)?|short film live action',
        'best-makeup-and-hairstyling' => 'makeup(?: and)? hair(?:styling)?',
        'best-original-score' => '(?:music )?(?:written for motion pictures )?original score|score',
        'best-original-song' => '(?:music )?(?:written for motion pictures )?original song|song',
        'best-picture' => '(?:motion )?picture',
        'best-production-design' => 'production design',
        'best-sound' => 'sound',
        'best-visual-effects' => 'visual effects',
        'best-adapted-screenplay' => '(?:writing )?adapted screenplay',
        'best-original-screenplay' => '(?:writing )?original screenplay',
    );

    /** A title in quotes. It can hold quotes of its own: "Children No More: "Were and Are Gone"". */
    const TITLE = '"((?:[^"]|(?<=\s)"[^"]+")+)"';

    /** A line that begins another part of a credit. */
    const PART = '(?:Co-)?(?:Story|Screenplay|Script|Written|Adapt(?:ed|ation)|In collaboration|Dialogue|Music|Lyrics?|Set Decoration)\b';

    /**
     * @param string $text The whole list.
     * @return array<string,array<int,array{film:string,song:string,name:string,people:string[]}>> Race => its nominations. `name` is the credit as the Academy writes it.
     */
    public static function read($text) {
        $bodies = array();
        $race = '';
        $lines = self::lines($text);
        foreach ($lines as $at => $line) {
            $next = self::heading($line) ?: self::heading($line . ' ' . ($lines[$at + 1] ?? ''));
            // "Production Design:" stands in its own race too.
            if ($next !== '' && $next !== $race && (substr($line, -1) !== ':' || $race !== 'best-production-design')) {
                $race = empty($bodies[$next]) ? $next : ''; // After the list, the Academy names the races of each film again.
                $bodies[$next] = $bodies[$next] ?? array();
            } elseif (self::ends($line)) {
                $race = '';
            } elseif ($race !== '') {
                $bodies[$race][] = $line;
            }
        }
        $races = array();
        foreach (array_intersect_key(self::RACES, $bodies) as $race => $about) {
            $rows = self::rows($race, implode("\n", $bodies[$race]));
            if ($rows) {
                $races[$race] = $rows;
            }
        }
        return $races;
    }

    /** The lines, with one kind of quote, and without the foot of each page. */
    private static function lines($text) {
        $text = str_replace(array("\r\n", "\r", "\xC2\xA0", "\xE2\x80\x8B", '“', '”', '„', '″', '’', '‘'), array("\n", "\n", ' ', '', '"', '"', '"', '"', "'", "'"), (string) $text);
        $lines = array();
        foreach (explode("\n", $text) as $line) {
            $line = trim((string) preg_replace('/\s+/u', ' ', $line));
            $line = (string) preg_replace('/^(?:[•●▪·*–—-]|\d{1,2}[.)])\s+/u', '', $line);
            if ($line !== '' && !preg_match('/^(?:Academy of Motion Picture Arts and Sciences|(?:Page )?\d{1,3}(?: of \d+)?|Nominees:?|Nominations by category.*)$/i', $line)) {
                $lines[] = $line;
            }
        }
        return $lines;
    }

    /** The race of a heading, '' for any other line. */
    private static function heading($line) {
        if (strpos($line, '"') !== false) {
            return '';
        }
        $line = trim((string) preg_replace('/[^a-z]+/', ' ', strtolower(str_replace('&', ' and ', $line))));
        $line = (string) preg_replace('/^(?:nominees for )?(?:performance by an? |achievement in |best )?|(?: of the year)?$/', '', $line);
        foreach (self::HEADINGS as $race => $pattern) {
            if (preg_match('/^(?:' . $pattern . ')$/', $line)) {
                return $race;
            }
        }
        return '';
    }

    /** The list of the races is over: after it, the Academy counts the nominations of each film. */
    private static function ends($line) {
        return strpos($line, '"') === false && (
            (preg_match('/\p{Lu}.*\s.*\p{Lu}/u', $line) && !preg_match('/\p{Ll}/u', $line) && strlen($line) > 11)
            || preg_match('/^(?:Nominations by|(?:Films?|Pictures?) with|Multiple nominations)/i', $line)
        );
    }

    private static function rows($race, $body) {
        $acting = self::RACES[$race][1] === 'Acting';
        $rows = $acting ? array() : self::by_title($race, $body);
        $rows = $rows ?: self::by_name($body);
        if ($race === 'best-original-song') {
            $rows = self::songs($rows);
        }
        return array_map(function ($row) use ($race) { return self::credit($race, $row); }, $rows);
    }

    /** "Title" (Studio) Credits, and "Song" from "Title" (Studio) Credits. */
    private static function by_title($race, $body) {
        $from = $race === 'best-original-song' ? '(?:\s*from\s*' . self::TITLE . ')?' : '()';
        preg_match_all('/^' . self::TITLE . $from . '[\s,;:]*(?:\((?:[^()]|\([^()]*\))*\))?/mu', $body, $found, PREG_SET_ORDER | PREG_OFFSET_CAPTURE);
        $rows = array();
        foreach ($found as $at => $one) {
            $begin = $one[0][1] + strlen($one[0][0]);
            $end = isset($found[$at + 1]) ? $found[$at + 1][0][1] : strlen($body);
            $film = self::title($one[2][0] ?? '');
            $rows[] = array(
                'film' => $film !== '' ? $film : self::title($one[1][0]),
                'song' => $film !== '' ? self::title($one[1][0]) : '',
                'credit' => trim(substr($body, $begin, $end - $begin)),
            );
        }
        return $rows;
    }

    /** Name in "Title" (Studio). A newspaper writes: Name, "Title". */
    private static function by_name($body) {
        preg_match_all('/^([^"()\n]+(?:\n[^"()\n]+)?)(?:\s(?:in|for)\s|[,;:]|\s[–—-]|\()\s*' . self::TITLE . '/mu', $body, $found, PREG_SET_ORDER);
        return array_map(function ($one) { return array('film' => self::title($one[2]), 'song' => '', 'credit' => trim($one[1])); }, $found);
    }

    /** The PDF can give all titles first, and then the credits in the same order. */
    private static function songs($rows) {
        if (!in_array('', array_column($rows, 'credit'), true)) {
            return $rows;
        }
        $credits = preg_split('/\n(?=Music\b)/', implode("\n", array_filter(array_column($rows, 'credit'))));
        if (count($credits) === count($rows)) {
            foreach ($credits as $at => $credit) {
                $rows[$at]['credit'] = $credit;
            }
        }
        return $rows;
    }

    private static function credit($race, $row) {
        $credit = (string) preg_replace('/^[\s,;:–—-]+/u', '', $row['credit']);
        if (in_array($race, array('best-picture', 'best-documentary-feature', 'best-international-feature'), true)) {
            // "A Gandom Films Production" stands on a line of its own before the names.
            $credit = (string) preg_replace(array('/\AAn?\s[^\n]*(?:\n[^\n]*)?\bProductions?(?:\n|\z)/u', '/\AAn?\s.*?\bProductions?\s+(?=\p{Lu})/su'), '', $credit, 1);
        }
        if ($race === 'best-production-design') {
            $credit = self::design($credit);
        }
        $credit = (string) preg_replace('/(?<=[^;])\n(?=' . self::PART . ')/u', '; ', $credit);
        $credit = trim((string) preg_replace('/\s+/u', ' ', $credit), " \t,;");
        $people = $race === 'best-international-feature' ? array() : self::people($credit);
        if ($race === 'best-picture' && $people) {
            $credit = preg_replace('/,?\s*\bproducers?$/i', '', $credit) . ', ' . (count($people) === 1 ? 'Producer' : 'Producers');
        }
        return array('film' => $row['film'], 'song' => $row['song'], 'name' => $credit, 'people' => $people);
    }

    /** The PDF can give both jobs first, and then the names in the same order. */
    private static function design($credit) {
        if (!preg_match('/\AProduction Design:\s*Set Decoration:\s*(.+)\z/su', $credit, $found)) {
            return $credit;
        }
        $names = preg_split('/(?<!,|&|\band)\n(?!and\b|&)/u', $found[1]);
        return count($names) < 2 ? $credit : 'Production Design: ' . array_shift($names) . '; Set Decoration: ' . implode(', ', $names);
    }

    /** Each person of a credit one time, without the words for the work. */
    private static function people($credit) {
        $credit = (string) preg_replace('/,?\s*\bproducers?$/i', '', $credit);
        $credit = (string) preg_replace('/(?:^|;)[^;,]*?(?:\b(?:by|with)\s|\s[–—-]\s|:\s)/iu', ';', $credit);
        $credit = (string) preg_replace('/,\s*(?=(?:Jr|Sr|II|III|IV)\b)/', ' ', $credit);
        $names = array_filter(array_map('trim', preg_split('/\s*[,;]\s*(?:and\s+)?|\s+(?:and|&)\s+/u', $credit)), 'strlen');
        return array_values(array_unique($names));
    }

    private static function title($title) {
        return trim((string) preg_replace('/\s+/u', ' ', (string) $title), ' ,;');
    }
}
