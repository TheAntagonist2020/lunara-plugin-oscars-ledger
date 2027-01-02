<?php
/**
 * The nominees of a new year, one time for the whole site (2.27.0).
 *
 * The editor pastes the list of the Academy. AAT_Nominee_List reads it, and this class finds
 * the film and the people behind each name at TMDB. A name is sure only with a second sign: the
 * person stands in the credits of the film, or the film in the work of the person. For any other
 * name the editor chooses. A name without a number is no fault: it stands in the ledger as words.
 *
 * To publish, the rows join the bundled data/oscars.csv, and the import that exists already does
 * the rest: it builds a second table, compares it, and changes the two in one step. So a later
 * "Import Bundled oscars.csv" keeps the nominees too. As soon as the bundled file has them itself,
 * these rows rest.
 *
 * The screen for the editor is the Oscar Desk of the Theme. All answers of this class come from
 * /wp-json/lunara-ledger/v1/nominees, for an administrator only.
 */

if (!defined('ABSPATH')) {
    exit;
}

final class AAT_Nominees {

    const DRAFT = 'aat_nominees';       // The list that the editor checks: races, films, people.
    const LIVE = 'aat_nominees_live';   // The list that the ledger has.
    const SECONDS = 12;                 // Of questions to TMDB in one answer. The screen asks until nothing is left.
    const FILES = 'aat-oscars-with-nominees-';

    public static function init() {
        add_action('rest_api_init', array(__CLASS__, 'routes'));
        add_action('aat_ledger_swapped', array(__CLASS__, 'swapped'), 5, 0);
    }

    /* ---- The answers for the screen ------------------------------------------- */

    public static function routes() {
        $may = function () { return current_user_can('manage_options'); };
        register_rest_route(AAT_Read_API::NS, '/nominees', array('methods' => 'GET', 'callback' => array(__CLASS__, 'state'), 'permission_callback' => $may));
        register_rest_route(AAT_Read_API::NS, '/nominees/(?P<what>read|look|fix|drop|publish|withdraw)', array('methods' => 'POST', 'callback' => array(__CLASS__, 'answer'), 'permission_callback' => $may));
    }

    public static function answer($request) {
        $what = (string) $request['what'];
        $came = $what === 'read' ? self::read((string) $request['text'])
            : ($what === 'fix' ? self::fix((string) $request['what_is'], (string) $request['film'], (string) $request['name'], (string) $request['id'])
            : call_user_func(array(__CLASS__, $what)));
        return is_wp_error($came) ? $came : self::state();
    }

    /** All that the screen shows. `list` is null before a list is there. */
    public static function state() {
        $draft = self::draft();
        $live = self::live();
        $state = array('list' => null, 'live' => (bool) $live, 'ceremony' => self::next()['ceremony']);
        if (!$draft['races']) {
            return $state;
        }
        $races = array();
        foreach ($draft['races'] as $race => $rows) {
            $about = AAT_Nominee_List::RACES[$race];
            $races[] = array('slug' => $race, 'name' => $about[0], 'count' => $about[4], 'rows' => array_map(function ($row) use ($draft, $race) { return self::shown($draft, $race, $row); }, $rows));
        }
        $state['list'] = array(
            'live' => (bool) $live,
            'changed' => !$live || $live['races'] !== self::complete($draft),
            'left' => count(self::unasked($draft)),
            'missing' => array_column(array_diff_key(AAT_Nominee_List::RACES, $draft['races']), 0),
            'races' => $races,
        );
        return $state;
    }

    /** One nomination on the screen: what it is, and the questions that are open. */
    private static function shown($draft, $race, $row) {
        $film = $draft['films'][self::fold($row['film'])] ?? null;
        $open = array();
        if ($film && empty($film['sure'])) {
            $open[] = array('what_is' => 'film', 'film' => $row['film'], 'name' => $row['film'], 'options' => $film['options']);
        }
        $words = array();
        foreach ($row['people'] as $name) {
            $person = $draft['people'][self::fold($row['film']) . '|' . self::fold($name)] ?? null;
            if ($person && empty($person['sure'])) {
                $open[] = array('what_is' => 'person', 'film' => $row['film'], 'name' => $name, 'options' => $person['options']);
            }
            $words[] = $person['role'] ?? '';
        }
        $acting = AAT_Nominee_List::RACES[$race][1] === 'Acting';
        $first = $acting || $race === 'best-director';
        return array(
            'film' => $row['film'],
            'title' => $row['song'] !== '' ? $row['song'] : ($first ? $row['name'] : $row['film']),
            'line' => $row['song'] !== '' ? $row['film'] . ', ' . $row['name'] : ($first ? $row['film'] . ($acting && ($words[0] ?? '') !== '' ? ', as ' . $words[0] : '') : $row['name']),
            'poster' => !empty($film['poster']) ? AAT_Picture_Import::SMALL . $film['poster'] : '',
            'open' => $open,
        );
    }

    /* ---- What the editor does -------------------------------------------------- */

    private static function read($text) {
        $races = AAT_Nominee_List::read($text);
        if (!$races) {
            return new WP_Error('aat_no_race', 'This text has no race. Copy the whole list, with the headings.', array('status' => 400));
        }
        // What is known from an earlier list stays, so a corrected list asks nothing again.
        update_option(self::DRAFT, array('races' => $races) + self::draft(), false);
        return true;
    }

    private static function drop() {
        update_option(self::DRAFT, array('races' => array()) + self::draft(), false);
        return true;
    }

    /** The editor chose the film or the person, or wrote an address of IMDb, or chose nobody. */
    private static function fix($what, $film, $name, $id) {
        $draft = self::draft();
        $kind = $what === 'film' ? 'tt' : 'nm';
        $known = preg_match('/' . $kind . '\d{7,9}/', $id, $found) ? $found[0] : '';
        if (trim($id) !== '' && $known === '') {
            return new WP_Error('aat_no_number', $kind === 'tt' ? 'This is not the address of a film at IMDb.' : 'This is not the address of a person at IMDb.', array('status' => 400));
        }
        if ($kind === 'tt') {
            $key = self::fold($film);
            $choice = self::film($draft['films'][$key] ?? array(), $known);
            if (is_wp_error($choice)) {
                return $choice;
            }
            $draft['films'][$key] = $choice;
            // Another film has other people, so they are asked for again.
            $draft['people'] = array_filter($draft['people'], function ($person, $at) use ($key) { return !empty($person['chosen']) || strpos($at, $key . '|') !== 0; }, ARRAY_FILTER_USE_BOTH);
        } else {
            $mine = '|' . self::fold($name);
            foreach ($draft['people'] as $at => $person) { // The same name that is open for another film is the same person.
                if ($at === self::fold($film) . $mine || (empty($person['sure']) && substr($at, -strlen($mine)) === $mine)) {
                    $draft['people'][$at] = array('id' => $known, 'sure' => true, 'chosen' => true, 'options' => array()) + $person;
                }
            }
        }
        update_option(self::DRAFT, $draft, false);
        return true;
    }

    /** The film of a number that the editor chose, with its poster. TMDB can have a film without that number. */
    private static function film($before, $tt) {
        $film = array('id' => $tt, 'tm' => 0, 'poster' => '', 'sure' => true, 'options' => array());
        foreach ($before['options'] ?? array() as $option) {
            if ($tt !== '' && $option['id'] === $tt) {
                return array('tm' => $option['tm'], 'poster' => $option['poster']) + $film;
            }
        }
        $found = $tt === '' ? array() : AAT_Picture_Import::ask('find/' . $tt, array('external_source' => 'imdb_id'));
        if (is_wp_error($found)) {
            return self::silent();
        }
        $one = $found['movie_results'][0] ?? array();
        return $one ? array('tm' => (int) $one['id'], 'poster' => (string) ($one['poster_path'] ?? '')) + $film : array_intersect_key($before, array('tm' => 1, 'poster' => 1)) + $film;
    }

    /* ---- Who and what the names are --------------------------------------------- */

    /** Ask TMDB for the next films and people. The screen calls it until nothing is left. */
    private static function look() {
        $stop = microtime(true) + self::SECONDS;
        $draft = self::draft();
        $silent = false;
        while (!$silent && microtime(true) < $stop && ($next = self::unasked($draft))) {
            list($what, $key, $name, $film) = $next[0];
            $came = $what === 'film' ? self::find_film($name, $film) : self::find_person($name, $draft['films'][$film]);
            $silent = is_wp_error($came);
            if (!$silent) {
                $draft[$what === 'film' ? 'films' : 'people'][$key] = $came;
            }
        }
        update_option(self::DRAFT, $draft, false);
        return $silent ? self::silent() : true;
    }

    private static function silent() {
        return new WP_Error('aat_silent', 'The film database gave no answer. Nothing is lost. Try again in a minute.', array('status' => 503));
    }

    /** @return array<int,array> The films first, and then the people of each film, because the credits say who they are. */
    private static function unasked($draft) {
        $films = $people = array();
        foreach ($draft['races'] as $race => $rows) {
            foreach ($rows as $row) {
                $film = self::fold($row['film']);
                $films[$film] = $films[$film] ?? array('film', $film, $row['film'], array('people' => array(), 'country' => ''));
                $films[$film][3]['people'] = array_merge($films[$film][3]['people'], $row['people']);
                $films[$film][3]['country'] = $race === 'best-international-feature' ? $row['name'] : $films[$film][3]['country'];
                foreach ($row['people'] as $name) {
                    $key = $film . '|' . self::fold($name);
                    $people[$key] = array('person', $key, $name, $film);
                }
            }
        }
        // Without the film nobody can say who its people are, so they wait until the editor chose it.
        $people = array_filter($people, function ($person) use ($draft) { $film = $draft['films'][$person[3]] ?? array(); return !empty($film['sure']) || !empty($film['tm']); });
        return array_merge(array_values(array_diff_key($films, $draft['films'])), array_values(array_diff_key($people, $draft['people'])));
    }

    /** @param array{people:string[],country:string} $signs What the list says about the film in all its races. */
    private static function find_film($title, $signs) {
        $key = self::fold($title);
        $known = self::known()[$key] ?? '';
        if ($known !== '') {
            return self::film(array(), $known);
        }
        $found = AAT_Picture_Import::ask('search/movie', array('query' => $title, 'include_adult' => 'false'));
        if (is_wp_error($found)) {
            return $found;
        }
        $year = self::next()['year'];
        $same = $near = array();
        foreach ((array) ($found['results'] ?? array()) as $one) {
            $came = (int) substr((string) ($one['release_date'] ?? ''), 0, 4);
            if ($came === 0 || abs($came - $year) < 2) {
                $exact = in_array($key, array(self::fold($one['title'] ?? ''), self::fold($one['original_title'] ?? '')), true);
                $exact ? $same[] = (int) $one['id'] : $near[] = (int) $one['id'];
            }
        }
        $options = array();
        foreach (array_merge(array_slice($same, 0, 4), array_slice($near, 0, 2)) as $tm) {
            $film = self::details($tm);
            if (is_wp_error($film)) {
                return $film;
            }
            $there = count(array_filter(array_unique($signs['people']), function ($name) use ($film) { return self::among($name, $film['people']) !== null; }));
            $home = $signs['country'] !== '' && in_array($tm, $same, true) && in_array(self::fold($signs['country']), array_map(array(__CLASS__, 'fold'), $film['countries']), true);
            $options[] = array('id' => $film['tt'], 'tm' => $tm, 'name' => $film['title'], 'known' => implode(', ', array_filter(array($film['year'], $film['director']))), 'poster' => $film['poster'],
                'picture' => $film['poster'] !== '' ? AAT_Picture_Import::SMALL . $film['poster'] : '', 'signs' => $there + ($home ? 1 : 0));
        }
        usort($options, function ($one, $other) { return $other['signs'] - $one['signs']; });
        $best = $options[0] ?? null;
        $sure = $best && $best['signs'] > 0 && $best['signs'] > ($options[1]['signs'] ?? 0);
        return array(
            'id' => $sure ? $best['id'] : '', 'tm' => $sure ? $best['tm'] : 0, 'poster' => $sure ? $best['poster'] : '',
            'sure' => $sure && $best['id'] !== '',
            'options' => $sure && $best['id'] !== '' ? array() : array_values(array_filter($options, function ($option) { return $option['id'] !== ''; })),
        );
    }

    private static function find_person($name, $film) {
        $credits = empty($film['tm']) ? array('people' => array()) : self::details($film['tm']);
        if (is_wp_error($credits)) {
            return $credits;
        }
        $mine = self::among($name, $credits['people']);
        $person = array('id' => '', 'role' => $mine['role'] ?? '', 'sure' => false, 'options' => array());
        if ($mine) {
            $id = self::number($mine['id']);
            if (is_wp_error($id) || $id !== '') {
                return is_wp_error($id) ? $id : array('id' => $id, 'sure' => true) + $person;
            }
        }
        // Not in the credits, or there without a number. Somebody with the same name can be another person.
        $options = self::nominated($name);
        $found = AAT_Picture_Import::ask('search/person', array('query' => $name, 'include_adult' => 'false'));
        if (is_wp_error($found)) {
            return $found;
        }
        foreach (array_slice((array) ($found['results'] ?? array()), 0, 3) as $one) {
            if (!self::same($name, $one['name'] ?? '')) {
                continue;
            }
            $id = self::number((int) $one['id']);
            if (is_wp_error($id)) {
                return $id;
            }
            $work = (array) ($one['known_for'] ?? array());
            if ($id !== '' && !empty($film['tm']) && in_array((int) $film['tm'], array_map('intval', array_column($work, 'id')), true)) {
                return array('id' => $id, 'sure' => true) + $person;
            }
            if ($id !== '') {
                $titles = array_filter(array_map(function ($film) { return (string) ($film['title'] ?? $film['name'] ?? ''); }, $work));
                $options[$id] = array(
                    'id' => $id, 'name' => $one['name'],
                    'known' => $options[$id]['known'] ?? trim(($one['known_for_department'] ?? '') . ($titles ? ': ' . implode(', ', array_slice($titles, 0, 2)) : ''), ': '),
                    'picture' => !empty($one['profile_path']) ? AAT_Picture_Import::SMALL . $one['profile_path'] : '',
                );
            }
        }
        return array('options' => array_values($options)) + $person;
    }

    /** The people of the ledger with this name. */
    private static function nominated($name) {
        global $wpdb;
        $people = array();
        $rows = $wpdb->get_results($wpdb->prepare("SELECT entity_id, label, nominations, last_ceremony FROM {$wpdb->prefix}aat_entity_stats WHERE entity_type = 'name' AND label = %s ORDER BY last_ceremony DESC LIMIT 3", $name), ARRAY_A);
        foreach ((array) $rows as $row) {
            $many = (int) $row['nominations'];
            $people[$row['entity_id']] = array('id' => $row['entity_id'], 'name' => $row['label'], 'known' => $many . ($many === 1 ? ' nomination' : ' nominations') . ', last at ceremony ' . (int) $row['last_ceremony'], 'picture' => '');
        }
        return $people;
    }

    /** A film of TMDB, small enough to keep for a day: the names of its credits with their numbers there. */
    private static function details($tm) {
        $film = get_transient('aat_nominee_film_' . $tm);
        if (is_array($film)) {
            return $film;
        }
        $found = AAT_Picture_Import::ask('movie/' . (int) $tm, array('append_to_response' => 'credits,external_ids'));
        if (is_wp_error($found)) {
            return $found;
        }
        $people = array();
        $director = '';
        foreach ((array) ($found['credits']['cast'] ?? array()) as $one) {
            $people[] = array('id' => (int) $one['id'], 'name' => (string) $one['name'], 'role' => trim((string) preg_replace('/\s*\((?:voice|uncredited)\)/', '', (string) ($one['character'] ?? ''))));
        }
        foreach ((array) ($found['credits']['crew'] ?? array()) as $one) {
            $people[] = array('id' => (int) $one['id'], 'name' => (string) $one['name'], 'role' => '');
            $director = $director === '' && ($one['job'] ?? '') === 'Director' ? (string) $one['name'] : $director;
        }
        $tt = (string) ($found['external_ids']['imdb_id'] ?? '');
        $film = array(
            'title' => (string) ($found['title'] ?? ''), 'year' => substr((string) ($found['release_date'] ?? ''), 0, 4), 'director' => $director,
            'tt' => preg_match('/^tt\d{7,9}$/', $tt) ? $tt : '', 'poster' => (string) ($found['poster_path'] ?? ''),
            'countries' => array_column((array) ($found['production_countries'] ?? array()), 'name'), 'people' => $people,
        );
        set_transient('aat_nominee_film_' . $tm, $film, DAY_IN_SECONDS);
        return $film;
    }

    /** The number of a person at IMDb, '' when TMDB has none. */
    private static function number($person) {
        $found = AAT_Picture_Import::ask('person/' . (int) $person . '/external_ids', array());
        return is_wp_error($found) ? $found : (preg_match('/^nm\d{7,9}$/', (string) ($found['imdb_id'] ?? '')) ? $found['imdb_id'] : '');
    }

    /** The one person of a film with this name. Its cast comes first, so an actor keeps the role. */
    private static function among($name, $people) {
        $near = array();
        foreach ($people as $person) {
            if (self::fold($person['name']) === self::fold($name)) {
                return $person;
            }
            if (self::same($name, $person['name'])) {
                $near[$person['id']] = $near[$person['id']] ?? $person;
            }
        }
        return count($near) === 1 ? reset($near) : null;
    }

    /** "Joe Letteri" and "Joseph Letteri", "Bong Joon Ho" and "Bong Joon-ho", "Michael Jackman" and "Michael A. Jackman". */
    private static function same($ours, $theirs) {
        $ours = array_filter(explode(' ', self::fold($ours)), 'strlen');
        $theirs = array_filter(explode(' ', self::fold($theirs)), 'strlen');
        return $ours && $theirs && (!array_diff($ours, $theirs) || !array_diff($theirs, $ours) || (end($ours) === end($theirs) && substr(reset($ours), 0, 2) === substr(reset($theirs), 0, 2)));
    }

    /** One form for a title or a name, without capitals, accents and signs. */
    private static function fold($text) {
        return trim((string) preg_replace('/[^a-z0-9]+/', ' ', strtolower(str_replace(array('&', "'", '’'), array(' and ', '', ''), remove_accents((string) $text)))));
    }

    /** Films whose number somebody looked up before the day: the shortlists of the Academy and the ballot (data/nominee-films.tsv). */
    private static function known() {
        static $known = null;
        if ($known === null) {
            $known = array();
            foreach (array_slice(file(AAT_PLUGIN_DIR . 'data/nominee-films.tsv', FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) ?: array(), 1) as $line) {
                list($id, $title) = explode("\t", $line);
                $known[self::fold($title)] = $id;
            }
        }
        return $known;
    }

    /* ---- Into the ledger --------------------------------------------------------- */

    private static function publish() {
        $draft = self::draft();
        if (!$draft['races']) {
            return new WP_Error('aat_no_race', 'There is no list to publish.', array('status' => 400));
        }
        update_option(self::LIVE, array('on' => false, 'races' => self::complete($draft)) + self::next(), false);
        return true;
    }

    /** The next import is the bundled file alone. */
    private static function withdraw() {
        delete_option(self::LIVE);
        return true;
    }

    /** The import is complete, so the ledger has the rows now. */
    public static function swapped() {
        $live = get_option(self::LIVE);
        if (is_array($live)) {
            update_option(self::LIVE, array('on' => true) + $live, false);
        }
    }

    /**
     * The nominees that the ledger has, for the ballot of the Theme. Null before the day.
     *
     * @return array{ceremony:int,year:int,races:array<string,array<int,array>>}|null Race => film, tt, name, people, ids, song, role, poster (its path at TMDB).
     */
    public static function live() {
        $live = get_option(self::LIVE);
        return is_array($live) && !empty($live['on']) ? $live : null;
    }

    /** Each nomination with all that is known about it. */
    private static function complete($draft) {
        $races = array();
        foreach ($draft['races'] as $race => $rows) {
            foreach ($rows as $row) {
                $key = self::fold($row['film']);
                $people = array_map(function ($name) use ($draft, $key) { return ($draft['people'][$key . '|' . self::fold($name)] ?? array()) + array('id' => '', 'role' => ''); }, $row['people']);
                $races[$race][] = array(
                    'film' => $row['film'], 'tt' => (string) ($draft['films'][$key]['id'] ?? ''), 'name' => $row['name'], 'people' => $row['people'], 'ids' => array_column($people, 'id'),
                    'song' => $row['song'], 'role' => AAT_Nominee_List::RACES[$race][1] === 'Acting' ? (string) ($people[0]['role'] ?? '') : '', 'poster' => (string) ($draft['films'][$key]['poster'] ?? ''),
                );
            }
        }
        return $races;
    }

    /** The rows in the form of data/oscars.csv. */
    public static function rows($live) {
        $rows = array();
        foreach (array_intersect_key($live['races'], AAT_Nominee_List::RACES) as $race => $nominations) {
            list(, $class, $canonical, $category) = AAT_Nominee_List::RACES[$race];
            foreach ($nominations as $one) {
                $ids = array_map(function ($id) { return $id !== '' ? $id : '?'; }, $one['ids']); // The ledger writes "?" for a person without a number.
                $rows[] = array(
                    'Ceremony' => $live['ceremony'], 'Year' => $live['year'], 'Class' => $class, 'CanonicalCategory' => $canonical, 'Category' => $category,
                    'Film' => $one['film'], 'FilmId' => $one['tt'], 'Name' => $one['name'], 'Nominees' => implode('|', $one['people']), 'NomineeIds' => array_filter($one['ids']) ? implode('|', $ids) : '',
                    'Winner' => '', 'Detail' => $one['song'] !== '' ? $one['song'] : $one['role'], 'Note' => '', 'Citation' => '',
                );
            }
        }
        return $rows;
    }

    /**
     * The file that the import reads: the bundled one, or a copy of it with the nominees at its end.
     * The same rows give the same file, because the import comes back for each part of it.
     */
    public static function source($bundled) {
        $live = get_option(self::LIVE);
        if (!is_array($live) || empty($live['races']) || !is_readable($bundled) || self::has($bundled, (int) $live['ceremony'])) {
            return $bundled;
        }
        $rows = self::rows($live);
        $file = trailingslashit(get_temp_dir()) . self::FILES . md5(filesize($bundled) . filemtime($bundled) . wp_json_encode($rows)) . '.csv';
        if (is_readable($file)) {
            return $file;
        }
        $part = $file . '.' . getmypid();
        if (!copy($bundled, $part) || !($end = fopen($part, 'a+'))) {
            return $bundled;
        }
        $header = array_map(function ($name) { return trim((string) preg_replace('/^\xEF\xBB\xBF/', '', (string) $name)); }, fgetcsv($end, 0, "\t", '"', '\\'));
        fseek($end, -1, SEEK_END);
        $last = fgetc($end);
        fwrite($end, $last === "\n" ? '' : "\n");
        foreach ($rows as $row) {
            fputcsv($end, array_map(function ($name) use ($row) { return $row[$name] ?? ''; }, $header), "\t", '"', '\\');
        }
        fclose($end);
        rename($part, $file);
        foreach (glob(trailingslashit(get_temp_dir()) . self::FILES . '*') ?: array() as $old) {
            if ($old !== $file && filemtime($old) < time() - DAY_IN_SECONDS) {
                unlink($old);
            }
        }
        return $file;
    }

    /** Whether the bundled file has the nominees of this ceremony. An honorary award of the autumn before is none. */
    private static function has($bundled, $ceremony) {
        $file = fopen($bundled, 'r');
        $there = false;
        while (!$there && ($line = fgets($file)) !== false) {
            $there = strpos($line, $ceremony . "\t") === 0 && !preg_match('/^\d+\t[^\t]*\t(?:Special|SciTech)\t/', $line);
        }
        fclose($file);
        return $there;
    }

    /** The ceremony after the last night, and the year of its films. */
    private static function next() {
        $last = AAT_Atlas::last_night();
        return array('ceremony' => $last + 1, 'year' => $last + 1928); // The films of 2026 are honored at the 99th ceremony.
    }

    private static function draft() {
        $draft = get_option(self::DRAFT);
        return (is_array($draft) ? $draft : array()) + array('races' => array(), 'films' => array(), 'people' => array());
    }
}
