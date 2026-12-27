<?php
/**
 * The first view of the explorer: a wall of posters and faces that answers each filter.
 *
 * The 100 films, or the 100 people, with the most Oscars of the present filters hang here, 5 rows
 * high. A picture with more Oscars is never smaller than one with fewer. The wall is a region of the
 * page like the list below it: the server draws it for the page and for each fragment, with a place
 * for every picture, so it stands without a script. assets/js/ledger-mosaic.js moves the pictures
 * from one wall to the next, and makes room for the one that the reader touches.
 */

if (!defined('ABSPATH')) {
    exit;
}

final class AAT_Explorer_Wall {

    const ROWS = 5;
    const PIECES = 100;
    /** How many pictures of a full wall are 3 places wide, and how many are 2. */
    const LARGE = 3;
    const MIDDLE = 14;
    /** From this many pictures on a wall is long. */
    const LONG = 45;
    /** The columns on the screen of a computer. */
    const SCREEN = 22;
    /** With fewer films than this, the people of these films hang beside them, and the other way round. */
    const PLENTY = 24;
    /** The columns that a phone shows at once: their pictures do not wait. */
    const AT_ONCE = 9;
    /** A film scene is as high as the wall and at least this wide. */
    const SCENE = 13;
    const CINEMA = 18;
    /** With this many columns a wall fills the lowest window of a computer, too. */
    const FULL = 33;

    /** @return string The region `wall` of the explorer. */
    public static function render($state, $entities, $facets, $ceremonies) {
        $kind = self::kind($state, $entities);
        $filters = AAT_Explorer::api_filters($state);
        $by = self::order($state, $kind);
        $wall = self::top($kind, $filters, $by);
        $other = $kind === 'film' ? 'person' : 'film';
        $beside = count($wall['items']) < self::PLENTY ? self::top($other, $filters, 'wins') : array('total' => self::total($other, $filters), 'items' => array());
        $total = array($kind => $wall['total'], $other => $beside['total']);

        // The people or films that the reader chose stand first, as large as two hands.
        $first = array();
        foreach ($entities as $id => $entity) {
            if (empty($entity['missing'])) {
                $first[$id] = array('value' => $id, 'label' => $entity['name'], 'url' => $entity['url'], 'nominations' => $entity['nominations'], 'wins' => $entity['wins'], 'last' => (int) ($entity['last_ceremony']['ceremony'] ?? 0), 'whole' => true);
            }
        }
        $items = $first;
        foreach (array_merge($wall['items'], $beside['items']) as $item) {
            $items += array($item['value'] => $item);
        }
        $pictures = self::pictured(array_slice($items, 0, self::PIECES + count($first), true));
        list($items, $pieces, $columns) = self::hung($pictures, $first);
        $films = $first + array_column(array_merge($wall['items'], $beside['items']), null, 'value');
        if (($first || $columns < self::FULL) && $kind === 'person' && !$beside['items']) { // Only people: their films with the same filters give the scene.
            $films += array_column(self::top('film', $filters, 'wins')['items'], null, 'value');
        }
        $scenes = self::scenes($films, $columns, (bool) $first);
        $then = '';
        $room = $scenes || $columns >= self::FULL ? 0 : self::PLENTY - count($items);
        if ($room > 0 && $films && ($night = self::night($state, $facets))) { // No scene of these films is known, so films of the same Oscar night fill the wall.
            $more = array_diff_key(array_column(self::top('film', array('ceremony' => $night), 'wins')['items'], null, 'value'), $items);
            $more = array_slice(self::pictured($more), 0, $room, true);
            if ($more) {
                $then = ($items ? ' Then come ' : ' The wall shows ') . (preg_grep('/^tt/', array_keys($films)) ? 'other films' : 'films') . ' of the ' . Academy_Awards_Table::get_instance()->ordinal($night) . ' Academy Awards.';
                list($items, $pieces, $columns) = self::hung($items + $more, $first);
            }
        }
        if ($scenes && $first && $columns + array_sum(array_column($scenes, 'wide')) >= self::FULL) { // The first scene hangs beside the picture that the reader chose.
            list($items, $pieces, $columns) = self::hung($pictures, $first, array_splice($scenes, 0, 1));
        }
        foreach ($scenes as $id => $item) { // The last one stands at the end: there it reaches the edge of the screen.
            $pieces[] = array($columns + 1, 1, $item['wide']);
            $columns += $item['wide'];
            $items[$id] = $item;
        }

        $length = self::length($title = self::title($state, $entities, $ceremonies));
        $html = '<h2 class="lle-wall__title' . ($length > 24 ? ' is-longer' : ($length > 12 ? ' is-long' : '')) . '" data-wall-title>' . esc_html($title) . '</h2>'; // As in ledger-mosaic.js.
        $html .= '<p class="lle-wall__line" data-wall-line>' . ($first ? self::chosen_line(array_intersect_key($items, $first) + $first, $then) : esc_html(self::line($wall['items'], $kind, $by, $state) . $then)) . '</p>';
        $html .= '<p class="lle-wall__kinds" role="group" aria-label="What the wall shows">' . self::kind_link($state, 'film', $kind, $total) . self::kind_link($state, 'person', $kind, $total) . '</p>';
        $html .= '<nav class="lle-wall__when" aria-label="Decades and years" data-wall-when>' . self::when($state, $facets) . '</nav>';
        $html .= '<ol class="lle-wall__pieces" aria-label="' . esc_attr($kind === 'film' ? 'Films' : 'People') . '" data-wall-pieces="' . esc_attr(substr(md5(implode(' ', array_keys($items))), 0, 12)) . '">' . self::pieces($items, $pieces, $state) . '</ol>';
        return $html;
    }

    /* ------------------------------------------------------------------
     * What hangs on the wall
     * ------------------------------------------------------------------ */

    /** @return array What hangs there (a long wall leaves out a few, so its last column is full, too), the places, and how many columns they take. `$scene` hangs after the pictures that the reader chose. */
    private static function hung($items, $first, $scene = array()) {
        $chosen = count(array_intersect_key($items, $first));
        $sizes = self::sizes(count($items), $chosen);
        if (count($items) - $chosen >= self::LONG) {
            $over = array_sum(array_map(function ($size) { return $size * $size; }, $sizes)) % self::ROWS;
            $items = array_slice($items, 0, count($items) - $over, true);
            $sizes = array_slice($sizes, 0, count($items));
        }
        $items = array_slice($items, 0, $chosen, true) + $scene + $items;
        array_splice($sizes, $chosen, 0, array_column($scene, 'wide'));
        $places = self::places($sizes);
        return array($items, $places, $places ? max(array_map(function ($place) { return $place[0] + $place[2] - 1; }, $places)) : 0);
    }

    /** Films or people: the view that the reader chose, else what the filters are about. */
    private static function kind($state, $entities) {
        if (in_array($state['by'], array('film', 'person'), true)) {
            return $state['by'];
        }
        $about_people = in_array(self::class_of($state), array('Acting', 'Directing', 'SciTech', 'Special'), true);
        $one_film = count($entities) === 1 && strpos((string) key($entities), 'tt') === 0;
        return $about_people || $one_film ? 'person' : 'film';
    }

    /** The newest Oscar night of the filters. */
    private static function night($state, $facets) {
        foreach ((array) ($facets['ceremony'] ?? array()) as $night) { // The newest one comes first.
            $year = (int) substr($night['year_label'], 0, 4);
            if ($state['ceremony'] ? (int) $night['value'] === (int) $state['ceremony'] : !$state['decade'] || ($year >= $state['decade'] && $year < $state['decade'] + 10)) {
                return (int) $night['value'];
            }
        }
        return 0;
    }

    private static function class_of($state) {
        return $state['category'] !== '' ? (string) (AAT_Explorer::categories()[$state['category']]['class'] ?? '') : $state['class'];
    }

    private static function order($state, $kind) {
        $chosen = $state['by'] === $kind && in_array($state['sort'], array('wins', 'nominations'), true);
        return $chosen ? $state['sort'] : (in_array($state['preset'], array('most-nominated-people', 'unwon'), true) ? 'nominations' : 'wins');
    }

    /** The first 100 films or people, and how many there are. */
    private static function top($kind, $filters, $sort) {
        $list = AAT_Explorer::api('/groups', $filters + array('by' => $kind, 'sort' => $sort, 'page' => 1, 'per_page' => self::PIECES));
        return is_array($list) ? array('total' => (int) $list['total'], 'items' => (array) $list['items']) : array('total' => 0, 'items' => array());
    }

    private static function total($kind, $filters) {
        $list = AAT_Explorer::api('/groups', $filters + array('by' => $kind, 'only' => 'total'));
        return is_array($list) ? (int) $list['total'] : 0;
    }

    /** Only what has a picture of its own hangs on the wall: no poster stands for a person here. */
    private static function pictured($items) {
        AAT_Ledger_Media::prime(array_keys($items));
        foreach ($items as $id => $item) {
            $items[$id]['media'] = AAT_Ledger_Media::for_id($id);
        }
        $items = array_filter($items, function ($item) { return !empty($item['media']); });
        foreach (self::years(array_keys($items)) as $id => $when) {
            $items[$id] = $when + $items[$id];
        }
        return $items;
    }

    /**
     * A film or a person that the reader chose has a scene. A wall with few pictures has one or two, so it has no empty side.
     *
     * @return array IMDb ID and " scene" => the film, with `scene` and `wide`.
     */
    private static function scenes($items, $columns, $chosen) {
        $scenes = array();
        foreach ($items as $id => $item) {
            if (count($scenes) > 1 || ($columns >= self::FULL && ($scenes || !$chosen))) {
                break;
            }
            if (strpos((string) $id, 'tt') !== 0 || !($scene = AAT_Scenes::of($id))) {
                continue;
            }
            $scenes[$id] = $item + array('scene' => $scene, 'wide' => self::SCENE);
            $columns += self::SCENE;
        }
        if (count($scenes) === 1) { // A single scene may be as wide as a cinema screen (12:5). So the wall is full, or the scene ends at the edge.
            $more = ($chosen && $columns + self::CINEMA - self::SCENE >= self::FULL ? self::FULL : self::SCREEN) - $columns;
            $scenes[key($scenes)]['wide'] += max(0, min(self::CINEMA - self::SCENE, $more));
        }
        $years = self::years(array_keys($scenes));
        $dated = array();
        foreach ($scenes as $id => $item) {
            $dated[$id . ' scene'] = ($years[$id] ?? array()) + $item;
        }
        return $dated;
    }

    /** @return array ID => years ("1997", or "1954 to 2024" for a person) and last (the newest ceremony). */
    private static function years($ids) {
        global $wpdb;
        $years = array();
        if (!$ids) {
            return $years;
        }
        foreach ((array) $wpdb->get_results($wpdb->prepare(
            "SELECT s.entity_id AS id, s.last_ceremony AS night, a.year_label AS first, z.year_label AS last FROM {$wpdb->prefix}aat_entity_stats s
            LEFT JOIN {$wpdb->prefix}aat_ceremonies a ON a.ceremony = s.first_ceremony LEFT JOIN {$wpdb->prefix}aat_ceremonies z ON z.ceremony = s.last_ceremony
            WHERE s.entity_id IN (" . implode(',', array_fill(0, count($ids), '%s')) . ')', $ids
        ), ARRAY_A) as $row) {
            $years[$row['id']] = array(
                'years' => strpos($row['id'], 'tt') === 0 || $row['first'] === $row['last'] ? (string) $row['first'] : $row['first'] . ' to ' . $row['last'],
                'last' => (int) $row['night'],
            );
        }
        return $years;
    }

    /* ------------------------------------------------------------------
     * Sizes and places
     * ------------------------------------------------------------------ */

    /**
     * How many places wide and high each picture is, in the order of the wall.
     *
     * A long wall has a few large pictures, and its small ones fill every place between them. A short
     * wall has no small ones to spare, so it is built from blocks that leave no place open: one picture
     * as high as the wall, or 2 large ones over 3 of middle size. It has as many of the second kind as
     * it can while it still fills the screen of a computer.
     *
     * @param int $chosen The first pictures are the ones that the reader chose.
     */
    public static function sizes($count, $chosen = 0) {
        $rest = $count - $chosen;
        if ($rest >= self::LONG) {
            $large = $chosen ? 0 : self::LARGE;
            $places = $chosen * ($chosen > 2 ? 9 : 16) + $large * 9 + self::MIDDLE * 4 + $rest - $large - self::MIDDLE;
            $middle = self::MIDDLE + max(0, (int) ceil((self::ROWS * self::SCREEN - $places) / 3));
            return array_merge(array_fill(0, $chosen, $chosen > 2 ? 3 : 4), array_fill(0, $large, 3), array_fill(0, $middle, 2), array_fill(0, $rest - $large - $middle, 1));
        }
        $under = $chosen && 4 * $chosen + self::ROWS * ($rest - 4 * $chosen) >= self::SCREEN ? 4 * $chosen : 0; // The row under a chosen picture.
        $rest -= $under;
        $width = $chosen * ($under ? 4 : self::ROWS);
        $blocks = max(0, min((int) floor($rest / 5), (int) floor((5 * $rest + $width - self::SCREEN) / 19)));
        return array_merge(array_fill(0, $chosen, $under ? 4 : self::ROWS), array_fill(0, $rest - 5 * $blocks, self::ROWS), array_fill(0, 2 * $blocks, 3), array_fill(0, 3 * $blocks, 2), array_fill(0, $under, 1));
    }

    /**
     * A place for each picture: as far left as it fits. On a long wall a large one stands high and the
     * next one low; on a short wall they stand in pairs, so the blocks close. ledger-mosaic.js has the same rule.
     *
     * @return array A list of array(column, row, size), from 1.
     */
    public static function places($sizes) {
        $taken = $places = array();
        $long = count(array_keys($sizes, 1, true)) > 16; // Under 4 chosen pictures stand 16 small ones.
        $large = 0;
        foreach ($sizes as $index => $size) {
            $high = min($size, self::ROWS); // A scene is wider than the wall is high.
            $rows = range(1, self::ROWS - $high + 1);
            $turn = 0;
            if ($size > 1 && $size < self::ROWS) {
                $turn = $long ? ($index * 2) % count($rows) : ($size === 3 && $large % 4 > 1 ? 2 : 0);
            }
            $large += $size === 3 ? 1 : 0;
            $rows = array_merge(array_slice($rows, $turn), array_slice($rows, 0, $turn));
            for ($column = 1; ; $column++) {
                foreach ($rows as $row) {
                    $mask = ((1 << $high) - 1) << ($row - 1);
                    $free = true;
                    for ($at = $column; $at < $column + $size; $at++) {
                        $free = $free && !(($taken[$at] ?? 0) & $mask);
                    }
                    if ($free) {
                        for ($at = $column; $at < $column + $size; $at++) {
                            $taken[$at] = ($taken[$at] ?? 0) | $mask;
                        }
                        $places[] = array($column, $row, $size);
                        continue 3;
                    }
                }
            }
        }
        return $places;
    }

    /* ------------------------------------------------------------------
     * The parts
     * ------------------------------------------------------------------ */

    private static function pieces($items, $places, $state) {
        $html = '';
        $about = self::about($state);
        foreach (array_values($items) as $index => $item) {
            list($column, $row, $size) = $places[$index];
            $now = $column <= self::AT_ONCE;
            $film = strpos($item['value'], 'tt') === 0;
            $said = array(isset($item['years']) ? $item['years'] . '.' : '', ($film || $about === '' || !empty($item['whole']) ? '' : $about . ': ') . self::counts($item) . '.');
            $scene = $item['scene'] ?? array();
            $html .= '<li' . ($scene ? ' class="is-scene"' : '') . ' style="--c:' . $column . ';--r:' . $row . ';--k:' . $size . '" data-id="' . esc_attr($item['value']) . '"><a href="' . esc_url($item['url']) . '" data-say="' . esc_attr(trim(implode(' ', $said))) . '">'
                . ($scene ? self::scene($scene, (string) $item['label'], $size, $now) : self::piece($item['media'], (string) $item['label'], $size, $now, $index === 0)) . '</a></li>';
        }
        return $html;
    }

    /**
     * One picture of the wall: a small one has a single address, a large one several widths. A phone gets less than it
     * paints. It has 3 pixels for each point, and the largest picture takes the file of 400 pixels, not the one of 600.
     */
    private static function piece($media, $name, $size, $now, $first) {
        return self::picture($media, $size > 1 ? self::widths($size, 44 * $size) : '', $name, $first ? ' fetchpriority="high"' : ($now ? '' : ' loading="lazy"'));
    }

    /** How wide this many columns are: on a 4K screen, a computer, a tablet and a phone. */
    private static function widths($columns, $phone) {
        return '(min-width: 2400px) ' . (204 * $columns) . 'px, (min-width: 1000px) ' . (84 * $columns) . 'px, (min-width: 700px) and (min-height: 700px) ' . (96 * $columns) . 'px, ' . $phone . 'px';
    }

    private static function scene($scene, $name, $size, $now) {
        $set = AAT_Scenes::srcset($scene);
        $pan = $scene['x'] === 50 ? '' : ';--pan:-' . (int) round(100 * max(0, min(1, ($scene['x'] / 100 - 0.19) / 0.62))) . '%'; // On a phone the main thing stands in the middle of the part that is on the screen.
        return '<img src="' . esc_url(AAT_Scenes::src($scene, 1280)) . '"' . ($set !== '' ? ' srcset="' . esc_attr($set) . '" sizes="' . self::widths($size, 416) . '"' : '')
            . ' style="object-position:' . $scene['x'] . '% ' . $scene['y'] . '%' . $pan . '" alt="' . esc_attr($name . ', a scene') . '" width="1280" height="720" decoding="async"' . ($now ? ' fetchpriority="high"' : ' loading="lazy"') . '>';
    }

    /** A portrait or a poster in 2:3. With `$sizes` it has several widths. */
    public static function picture($media, $sizes, $name = '', $how = ' loading="lazy"') {
        if (!$media) {
            return '';
        }
        $set = $sizes !== '' ? AAT_Ledger_Media::large($media) : array('src' => '', 'srcset' => '');
        $src = $set['src'] !== '' ? $set['src'] : AAT_Ledger_Media::url($media);
        return '<img src="' . esc_url($src) . '"' . ($set['srcset'] !== '' ? ' srcset="' . esc_attr($set['srcset']) . '" sizes="' . esc_attr($sizes) . '"' : '')
            . ' alt="' . esc_attr($name) . '" width="200" height="300" decoding="async"' . $how . '>';
    }

    /**
     * "11 Oscars from 14 nominations", "14 nominations, no Oscar", and before a night "14 nominations, no Oscar yet".
     *
     * @param array $item wins, nominations, last (the newest ceremony of this film or person).
     */
    public static function counts($item) {
        list($wins, $nominations) = array((int) $item['wins'], (int) $item['nominations']);
        $asked = number_format_i18n($nominations) . ($nominations === 1 ? ' nomination' : ' nominations');
        if ($wins) {
            return number_format_i18n($wins) . ($wins === 1 ? ' Oscar' : ' Oscars') . ' from ' . $asked;
        }
        return $asked . (($item['last'] ?? 0) > AAT_Atlas::last_night() ? ', no Oscar yet' : ', no Oscar');
    }

    /** The filters that a count of a person belongs to: "Best Actress, 1990s". */
    private static function about($state) {
        $parts = array();
        if ($state['category'] !== '') {
            $parts[] = (string) (AAT_Explorer::categories()[$state['category']]['name'] ?? '');
        } elseif ($state['class'] !== '') {
            $parts[] = AAT_Read_API::CLASS_LABELS[$state['class']] ?? $state['class'];
        }
        if ($state['ceremony']) {
            $parts[] = Academy_Awards_Table::get_instance()->ordinal($state['ceremony']) . ' ceremony';
        } elseif ($state['decade']) {
            $parts[] = $state['decade'] . 's';
        }
        return implode(', ', array_filter($parts));
    }

    /** The large words: the decade, the year, the name, the record, else all years. */
    private static function title($state, $entities, $ceremonies) {
        $title = AAT_Explorer::heading($state, $entities);
        return $title !== '' ? $title : sprintf('All %d years', $ceremonies);
    }

    private static function length($text) {
        return function_exists('mb_strlen') ? mb_strlen($text) : strlen($text);
    }

    /** One sentence: who has the most, and how many share that place. */
    private static function line($items, $kind, $by, $state) {
        if (!$items) {
            return 'Nothing matches these filters.';
        }
        $key = $by === 'nominations' ? 'nominations' : 'wins';
        $most = (int) $items[0][$key];
        if ($most < 2) {
            return $key === 'wins' && $most ? 'The winners hang first, then the other nominees.' : 'Each picture opens a record.';
        }
        $share = count(array_filter($items, function ($item) use ($key, $most) { return (int) $item[$key] === $most; }));
        $what = $key === 'wins' ? 'Oscars' : 'nominations';
        $lost = $state['preset'] === 'unwon' ? ' without an Oscar' : '';
        $size = $key === 'wins' ? ' The larger the picture, the more Oscars.' : '';
        if ($share > 1) {
            return sprintf('%d %s have the most %s%s: %s each.', $share, $kind === 'film' ? 'films' : 'people', $what, $lost, number_format_i18n($most)) . $size;
        }
        return sprintf('%s has the most %s%s: %s.', $items[0]['label'], $what, $lost, number_format_i18n($most)) . $size;
    }

    /**
     * The film or the person that the reader chose, and the way to its page; or what 2 to 4 of them have.
     *
     * @param string $then What else hangs there.
     */
    private static function chosen_line($chosen, $then) {
        if (count($chosen) > 1) {
            return esc_html(implode('. ', array_map(function ($item) { return $item['label'] . ': ' . self::counts($item); }, $chosen)) . '.' . $then);
        }
        $item = reset($chosen);
        return esc_html((isset($item['years']) ? $item['years'] . '. ' : '') . self::counts($item) . '.' . $then)
            . '<span class="lle-wall__links"><a href="' . esc_url($item['url']) . '">' . (strpos($item['value'], 'tt') === 0 ? 'Open the film' : (strpos($item['value'], 'nm') === 0 ? 'Open the person' : 'Open the studio')) . '</a></span>';
    }

    private static function kind_link($state, $kind, $now, $total) {
        $words = array('film' => array('film', 'films'), 'person' => array('person', 'people'));
        $count = (int) $total[$kind];
        return '<a rel="nofollow" data-lle-nav data-wall-kind="' . $kind . '"' . ($kind === $now ? ' aria-current="true"' : '') . ' href="' . esc_url(AAT_Explorer::url($state, array('by' => $kind)))
            . '"><strong data-wall-count="' . $count . '">' . esc_html(number_format_i18n($count)) . '</strong> <span>' . $words[$kind][$count === 1 ? 0 : 1] . '</span></a>';
    }

    /**
     * The records under the wall: each one is a door with the scene of the film, or the face of the person, that leads it.
     */
    public static function doors($active) {
        $html = '';
        $lists = array_map(function ($preset) {
            $state = array_merge(AAT_Explorer::blank(), $preset['state']);
            $kind = self::kind($state, array());
            return AAT_Explorer::api_filters($state) + array('by' => $kind, 'sort' => self::order($state, $kind));
        }, AAT_Explorer::presets());
        // The slowest questions of the page, and the same ones for each reader. So their answer is kept, when it is whole.
        $leaders = AAT_Read_API::keep(array('explorer_doors', $lists), function () use ($lists) {
            $leaders = array_map(function ($list) {
                $first = AAT_Explorer::api('/groups', $list + array('per_page' => 1, 'only' => 'items'));
                return is_array($first) ? $first['items'][0] ?? null : null;
            }, $lists);
            return in_array(null, $leaders, true) ? new WP_Error('aat_no_leader', '', $leaders) : $leaders;
        });
        $leaders = is_wp_error($leaders) ? $leaders->get_error_data() : $leaders;
        foreach (AAT_Explorer::presets() as $slug => $preset) {
            $first = $leaders[$slug] ?? null;
            $by = $lists[$slug]['sort'];
            $picture = $first ? self::door_picture((string) $first['value']) : '';
            $count = $first ? (int) $first[$by] : 0;
            $says = $first ? $first['label'] . ', ' . number_format_i18n($count) . ($by === 'wins' ? ($count === 1 ? ' Oscar' : ' Oscars') : ' nominations') : '';
            $html .= '<a class="lle-door' . ($active === $slug ? ' is-active' : '') . '" rel="nofollow" data-lle-nav data-lle-preset="' . esc_attr($slug) . '"' . ($active === $slug ? ' aria-current="true"' : '')
                . ' href="' . esc_url(AAT_Explorer::preset_url($slug)) . '">' . $picture . '<span class="lle-door__words"><strong>' . esc_html($preset['label']) . '</strong><span>' . esc_html($says) . '</span></span></a>';
        }
        $pair = '';
        foreach (AAT_Read_API::DUELS as $duel) {
            $faces = array_map(array('AAT_Ledger_Media', 'for_id'), $duel['ids']);
            if (count(array_filter($faces, function ($face) { return ($face['kind'] ?? '') === 'portrait'; })) === 2) {
                $pair = self::picture($faces[0], '(min-width: 1000px) 130px, 86px') . self::picture($faces[1], '(min-width: 1000px) 130px, 86px');
                break;
            }
        }
        return '<nav class="lle-doors" aria-labelledby="lle-doors"><h2 id="lle-doors" class="lle-doors__title">Records</h2><div class="lle-doors__row">' . $html
            . '<button type="button" class="lle-door lle-door--duel" data-lle-random-duel hidden>' . $pair . '<span class="lle-door__words"><strong>Two at random</strong><span>Compare their Oscars</span></span></button></div></nav>';
    }

    private static function door_picture($id) {
        $scene = strpos($id, 'tt') === 0 ? AAT_Scenes::of($id) : array();
        if (!empty($scene['path'])) {
            $file = basename($scene['path']);
            return '<img src="https://image.tmdb.org/t/p/w780/' . esc_attr($file) . '" srcset="https://image.tmdb.org/t/p/w300/' . esc_attr($file) . ' 300w, https://image.tmdb.org/t/p/w780/' . esc_attr($file) . ' 780w, https://image.tmdb.org/t/p/w1280/'
                . esc_attr($file) . ' 1280w" sizes="(min-width: 1000px) 480px, 260px" style="object-position:' . (int) $scene['face'] . '% 50%" alt="" width="780" height="439" loading="lazy" decoding="async">';
        }
        $media = AAT_Ledger_Media::for_id($id);
        return self::picture($media, '(min-width: 1000px) 260px, 172px');
    }

    /** All decades in one row. The years of the chosen decade stand after it. */
    private static function when($state, $facets) {
        $link = function ($label, $changes, $now, $class) use ($state) {
            return '<a rel="nofollow" data-lle-nav class="' . $class . '"' . ($now ? ' aria-current="true"' : '') . ' href="' . esc_url(AAT_Explorer::url($state, $changes)) . '">' . esc_html($label) . '</a>';
        };
        $nights = (array) ($facets['ceremony'] ?? array());
        $chosen = (int) $state['decade'];
        foreach ($nights as $night) {
            if ((int) $night['value'] === (int) $state['ceremony']) {
                $chosen = (int) floor((int) substr($night['year_label'], 0, 4) / 10) * 10;
            }
        }
        $html = $link('All', array('decade' => 0, 'ceremony' => 0), !$chosen, 'is-decade');
        foreach ((array) ($facets['decade'] ?? array()) as $decade) {
            $value = (int) $decade['value'];
            $html .= $link($value . 's', array('decade' => $value, 'ceremony' => 0), $value === $chosen && !$state['ceremony'], 'is-decade');
            if ($value === $chosen) {
                foreach (array_reverse($nights) as $night) {
                    $year = (int) substr($night['year_label'], 0, 4);
                    if ($year >= $chosen && $year < $chosen + 10) {
                        $html .= $link($night['year_label'], array('decade' => 0, 'ceremony' => (int) $night['value']), (int) $night['value'] === (int) $state['ceremony'], 'is-year');
                    }
                }
            }
        }
        return $html;
    }
}
