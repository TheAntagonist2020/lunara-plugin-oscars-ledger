<?php
/**
 * Posters and portraits for the Oscar Ledger Explorer and its read API.
 *
 * Reads only artwork the site already holds: the poster mapped to a title (a
 * review's featured image or the poster table), a person's portrait in the
 * media library, and TMDB artwork the importers have already cached. Like
 * every public page, it never calls TMDB while a visitor waits, and it goes
 * through the same plugin lookups as the profile pages, so a film or a person
 * shows the same image in the Explorer as on its own page.
 *
 * A person without a portrait and a company show the poster of one of their
 * films. Where no picture exists, no page draws a box for one: the words stand
 * alone, and no initials take the place of a picture.
 */

if (!defined('ABSPATH')) {
    exit;
}

class AAT_Ledger_Media {

    const CACHE_GROUP = 'aat_ledger_media';
    const CACHE_TTL = 21600; // 6 hours, so a new upload shows up the same day.
    const VERSION = 2; // 2.15.2: KNOWN_FILMS.
    const LARGE_WIDTHS = array(240, 400, 600, 780); // A poster in the library is 780 pixels wide.
    const SMALL_WIDTHS = array(80, 120, 200, 320, 400);

    /**
     * Some awards of the first years name no film, and nobody has a portrait of these nominees.
     * So a film of the ledger that they worked on stands there, as the catalog of the AFI names
     * it (Wikipedia where it says so). A credit without a number has its name as the key.
     */
    const KNOWN_FILMS = array(
        'nm0020168' => 'tt0029843', // Al Alborn: The Adventures of Robin Hood (Wikipedia)
        'nm0110762' => 'tt0036988', // Sidney S. Brod: Knickerbocker Holiday
        'nm0233648' => 'tt0021885', // Charles Dorian: A Free Soul
        'nm0288995' => 'tt0025272', // Fred Fox: The House of Rothschild
        'nm0407503' => 'tt0044706', // Percy Ikerd: High Noon
        'nm0414797' => 'tt0022879', // Arthur Jacobson: A Farewell to Arms
        'nm0453245' => 'tt0024264', // Eddie Killey: Little Women (Wikipedia)
        'nm0568156' => 'tt0026138', // Joe McDonough: Bride of Frankenstein (Wikipedia)
        'nm0789719' => 'tt0039335', // Frank X. Shaw: A Double Life
        'nm0799185' => 'tt0037017', // Benjamin Silvey: Lifeboat (Wikipedia)
        'nm0805521' => 'tt0018037', // Nugent Slaughter: The Jazz Singer (the note of the Academy)
        'nm0823315' => 'tt0034248', // Dewey Starkey: Suspicion
        'nm0876537' => 'tt0023876', // William Tummel: Cavalcade
        'Samuel Goldwyn - United Artists' => 'tt0021549', // Whoopee!, nominated that same year (Wikipedia)
    );

    /**
     * TMDB has the photo of somebody else for these people, and the import took it: the one of Richard
     * Hageman for John Leipold, and the one of Sammy Cahn for Saul Chaplin. The same photo stood on 2
     * pages, and a wrong face is worse than none. Person => the picture that does not count. Another
     * picture of the person does.
     */
    const NOT_THEM = array(
        'nm0006000' => 104376, // Saul Chaplin
        'nm0500506' => 104569, // John Leipold
    );

    /** @var array Request-local answers, keyed by entity ID. */
    private static $memo = array();
    private static $portraits = null;

    public static function init() {
        add_filter('post_thumbnail_id', array(__CLASS__, 'thumbnail'), 10, 2);
    }

    /**
     * A film page or a talent page without a featured image shows the poster or the portrait
     * of the ledger to a reader: on the page, on its cards and in a shared link. An editor and
     * the scheduled builders still see that the page has no image of its own.
     */
    public static function thumbnail($thumbnail, $post) {
        if ($thumbnail || is_admin() || wp_doing_cron() || (defined('REST_REQUEST') && REST_REQUEST)) {
            return $thumbnail;
        }
        $post = get_post($post);
        if (!$post || !in_array($post->post_type, array('movie', 'person'), true)) {
            return $thumbnail;
        }
        $id = strtolower((string) get_post_meta($post->ID, '_lunara_entity_id', true));
        $picture = $post->post_type === 'person' ? (self::portraits()[$id] ?? 0) : (int) (self::for_id($id)['attachment'] ?? 0);
        return $picture ?: $thumbnail;
    }

    /**
     * The person on each portrait of the library: ID => picture. Only a number counts, because two
     * people can have one name. The library is read one time for all of them, because a page can
     * ask for 50 people.
     *
     * @return array<string,int>
     */
    public static function portraits() {
        if (self::$portraits === null) {
            self::$portraits = wp_cache_get('portraits', self::CACHE_GROUP);
        }
        if (is_array(self::$portraits)) {
            return self::$portraits;
        }
        global $wpdb;
        $rows = $wpdb->get_results("SELECT p.ID AS id, p.post_title AS title, f.meta_value AS file, n.meta_value AS person, a.meta_value AS alt
            FROM {$wpdb->posts} p
            LEFT JOIN {$wpdb->postmeta} f ON f.post_id = p.ID AND f.meta_key = '_wp_attached_file'
            LEFT JOIN {$wpdb->postmeta} n ON n.post_id = p.ID AND n.meta_key = '_aat_person_imdb_id'
            LEFT JOIN {$wpdb->postmeta} a ON a.post_id = p.ID AND a.meta_key = '_wp_attachment_image_alt'
            WHERE p.post_type = 'attachment' AND p.post_mime_type LIKE 'image/%' ORDER BY p.post_date ASC, p.ID ASC", ARRAY_A);
        $marked = $by_file = $by_words = array(); // The first one that knows a person counts, and in each the newest picture.
        foreach ((array) $rows as $row) {
            $id = (int) $row['id'];
            if (in_array($id, self::NOT_THEM, true)) {
                continue;
            }
            $file = strtolower(basename((string) $row['file']));
            if ((string) $row['person'] !== '') {
                $marked[strtolower($row['person'])] = $id;
            } elseif (preg_match('/^(nm\d{7,9})-profile\./', $file, $found)) {
                $by_file[$found[1]] = $id;
            } elseif (strpos($file, 'backdrop') === false && preg_match('/nm\d{7,9}/', strtolower($file . ' ' . $row['title'] . ' ' . $row['alt']), $found)) {
                $by_words[$found[0]] = $id;
            }
        }
        self::$portraits = $marked + $by_file + $by_words;
        wp_cache_set('portraits', self::$portraits, self::CACHE_GROUP, self::CACHE_TTL);
        return self::$portraits;
    }

    /**
     * Artwork for an IMDb title or person ID.
     *
     * @return array array('attachment' => int, 'url' => string, 'kind' => 'poster'|'portrait'), or array() when there is none.
     */
    public static function for_id($id) {
        $id = strtolower(trim((string) $id));
        if (!preg_match('/^(tt|nm)\d{6,10}$/', $id)) {
            return array();
        }
        if (array_key_exists($id, self::$memo)) {
            return self::$memo[$id];
        }
        $key = self::key($id);
        $hit = wp_cache_get($key, self::CACHE_GROUP);
        if (is_array($hit)) {
            return self::$memo[$id] = $hit;
        }
        $media = strpos($id, 'tt') === 0 ? self::film($id) : self::person($id);
        wp_cache_set($key, $media, self::CACHE_GROUP, self::CACHE_TTL);
        return self::$memo[$id] = $media;
    }

    /**
     * Reads the pictures of many IDs in a few steps: the kept answers, the posters, then the attachments
     * with their sizes. After it for_id() and img() ask nothing for an ID that has a picture here.
     */
    public static function prime($ids) {
        $open = $attachments = array();
        foreach (array_unique(array_map('strtolower', array_map('strval', (array) $ids))) as $id) {
            if (!array_key_exists($id, self::$memo) && preg_match('/^(tt|nm)\d{6,10}$/', $id)) {
                $open[$id] = self::key($id);
            }
        }
        if (!$open || !function_exists('wp_cache_get_multiple')) {
            return;
        }
        $kept = wp_cache_get_multiple(array_values($open), self::CACHE_GROUP);
        foreach ($open as $id => $key) {
            if (is_array($kept[$key] ?? null)) {
                self::$memo[$id] = $kept[$key];
                $attachments[] = (int) ($kept[$key]['attachment'] ?? 0);
                unset($open[$id]);
            }
        }
        $films = array_filter(array_keys($open), function ($id) { return strpos($id, 'tt') === 0; });
        if ($films) {
            $attachments = array_merge($attachments, Academy_Awards_Table::get_instance()->prime_posters($films));
        }
        if (count($films) < count($open)) {
            $attachments = array_merge($attachments, array_values(array_intersect_key(self::portraits(), $open)));
        }
        _prime_post_caches(array_filter($attachments), false, true);
    }

    /** An ID has a new picture, so the answer from before it goes. */
    public static function forget($id) {
        unset(self::$memo[$id]);
        self::$portraits = null;
        wp_cache_delete(self::key($id), self::CACHE_GROUP);
        wp_cache_delete('portraits', self::CACHE_GROUP);
    }

    private static function key($id) {
        $revision = function_exists('get_option') ? (string) get_option('aat_explorer_snapshot_revision', '') : '';
        return 'v' . self::VERSION . ':' . $revision . ':' . $id;
    }

    /**
     * The posters that stand for people without a portrait and for companies: a film that won
     * for them, else one that was nominated, the newest first. The page always says the name
     * beside it, so nobody takes it for a portrait. One question to the ledger for all of them.
     *
     * @return array For each ID with such a film: as for_id(), and the ID of the film under 'film'.
     */
    public static function stand_ins($ids) {
        $found = $open = array();
        foreach (array_unique(array_map('strtolower', (array) $ids)) as $id) {
            $memo = 'film of ' . $id;
            if (!isset(self::$memo[$memo])) {
                $hit = preg_match('/^(nm|co)\d{6,10}$/', $id) ? wp_cache_get(self::key($memo), self::CACHE_GROUP) : array();
                if (!is_array($hit)) {
                    $open[] = $id;
                    continue;
                }
                self::$memo[$memo] = $hit;
            }
            $found[$id] = self::$memo[$memo];
        }
        $films = $open ? self::films_of($open) : array();
        self::prime(array_merge(array(), ...array_map(function ($list) { return array_slice($list, 0, 2); }, array_values($films)))); // Nearly always the first film has a poster.
        foreach ($open as $id) {
            $media = array();
            foreach ($films[$id] ?? array() as $film) {
                $poster = self::for_id($film);
                if ($poster) {
                    $media = $poster + array('film' => $film);
                    break;
                }
            }
            wp_cache_set(self::key('film of ' . $id), $media, self::CACHE_GROUP, self::CACHE_TTL);
            $found[$id] = self::$memo['film of ' . $id] = $media;
        }
        return array_filter($found);
    }

    public static function stand_in($id) {
        return self::stand_ins(array($id))[strtolower((string) $id)] ?? array();
    }

    /**
     * @param string[] $ids IMDb IDs of people and companies.
     * @param string[] $won Gets the films that won for them.
     * @return array ID => the films that the ledger credits to it, the best one first, else the known one.
     */
    public static function films_of($ids, &$won = array()) {
        global $wpdb;
        $films = array();
        foreach ((array) $wpdb->get_results($wpdb->prepare(
            "SELECT n.entity_id AS id, f.film_entity_id AS film, MAX(f.winner) AS won FROM {$wpdb->prefix}aat_award_nominees n INNER JOIN {$wpdb->prefix}aat_award_facts f ON f.source_award_id = n.source_award_id
            WHERE n.entity_id IN (" . implode(',', array_fill(0, count($ids), '%s')) . ") AND f.film_entity_id <> '' GROUP BY n.entity_id, f.film_entity_id
            ORDER BY MAX(f.winner) DESC, MAX(f.official) DESC, MAX(f.ceremony) DESC, f.film_entity_id ASC",
            $ids
        ), ARRAY_A) as $row) {
            $films[strtolower($row['id'])][] = $row['film'];
            if ($row['won']) {
                $won[] = $row['film'];
            }
        }
        return $films + array_map(function ($film) { return array($film); }, array_intersect_key(self::KNOWN_FILMS, array_flip($ids)));
    }

    /**
     * The portrait that stands on the page of a film without a poster: somebody nominated for
     * it, a winner first. The page names the person, so nobody takes it for a scene of the film.
     *
     * @return array As for_id(), and the ID of the person under 'person'. array() for a film with a poster.
     */
    public static function nominee($film) {
        global $wpdb;
        $film = strtolower((string) $film);
        if (strpos($film, 'tt') !== 0 || self::for_id($film)) {
            return array();
        }
        foreach ((array) $wpdb->get_col($wpdb->prepare(
            "SELECT n.entity_id FROM {$wpdb->prefix}aat_award_nominees n INNER JOIN {$wpdb->prefix}aat_award_facts f ON f.source_award_id = n.source_award_id
            WHERE f.film_entity_id = %s AND n.entity_type = 'name' GROUP BY n.entity_id ORDER BY MAX(f.winner) DESC, MAX(f.official) DESC, MIN(n.id) ASC",
            $film
        )) as $person) {
            $portrait = self::for_id($person);
            if ($portrait) {
                return $portrait + array('person' => $person);
            }
        }
        return array();
    }

    /** What a list shows for a film, a person or a company: its own picture, else the poster that stands for it. */
    public static function shown($id) {
        return self::for_id($id) ?: self::stand_in($id);
    }

    /**
     * The first of $ids that has artwork, in the order given.
     */
    public static function first($ids) {
        foreach ((array) $ids as $id) {
            $media = self::for_id($id);
            if (!empty($media)) {
                return $media;
            }
        }
        return array();
    }

    /**
     * An <img> for $media, decorative (alt=""): the name it shows is always
     * printed beside it. '' when $media is empty.
     */
    public static function img($media, $class, $sizes, $width = 200, $height = 300) {
        if (!empty($media['attachment'])) {
            $html = wp_get_attachment_image((int) $media['attachment'], 'medium', false, array(
                'class' => $class,
                'alt' => '',
                'loading' => 'lazy',
                'decoding' => 'async',
                'sizes' => $sizes,
            ) + array_filter(self::small($media)));
            if (is_string($html) && $html !== '') {
                return $html;
            }
        }
        if (!empty($media['url'])) {
            return '<img class="' . esc_attr($class) . '" src="' . esc_url($media['url']) . '" alt="" width="' . (int) $width . '" height="' . (int) $height . '" loading="lazy" decoding="async">';
        }
        return '';
    }

    /**
     * A plain image URL for $media (the API's search suggestions), or ''.
     */
    public static function url($media) {
        if (!empty($media['attachment'])) {
            $url = self::small($media)['src'] ?: wp_get_attachment_image_url((int) $media['attachment'], 'medium');
            if (is_string($url) && $url !== '') {
                return $url;
            }
        }
        return !empty($media['url']) ? (string) $media['url'] : '';
    }

    /** The other widths of $media for a 2:3 frame, or '' when the site holds one size only. */
    public static function srcset($media) {
        return !empty($media['attachment']) ? self::small($media)['srcset'] : self::large($media)['srcset'];
    }

    /** Crops for a small 2:3 frame. "medium" is no small picture here: the site keeps it at 2,000 pixels. */
    private static function small($media) {
        $plugin = Academy_Awards_Table::get_instance();
        return method_exists($plugin, 'get_attachment_crop_srcset') ? $plugin->get_attachment_crop_srcset((int) $media['attachment'], 2, 3, self::SMALL_WIDTHS, 200) : array('src' => '', 'srcset' => '');
    }

    /** The srcset for a small frame, under 100 pixels on most screens: 2 sizes only, so a row of 100 pictures stays a short text. '' when the site holds one size. */
    public static function tiny($media) {
        $attachment = (int) ($media['attachment'] ?? 0);
        $plugin = Academy_Awards_Table::get_instance();
        return $attachment > 0 && method_exists($plugin, 'get_attachment_crop_srcset') ? $plugin->get_attachment_crop_srcset($attachment, 2, 3, array(120, 200), 200)['srcset'] : '';
    }

    /** How wide the file of $media is, or 0 for one that the site does not hold. */
    public static function file_width($media) {
        $meta = empty($media['attachment']) ? array() : wp_get_attachment_metadata((int) $media['attachment']);
        return (int) ($meta['width'] ?? 0);
    }

    /**
     * The same picture for a large 2:3 frame. Without a srcset the site holds one size
     * only. No candidate is wider than the original.
     *
     * @return array array('src' => string, 'srcset' => string)
     */
    public static function large($media) {
        $attachment = (int) ($media['attachment'] ?? 0);
        if ($attachment > 0) {
            $set = Academy_Awards_Table::get_instance()->get_attachment_crop_srcset($attachment, 2, 3, self::LARGE_WIDTHS, 400);
            return $set['srcset'] !== '' ? $set : array('src' => (string) wp_get_attachment_image_url($attachment, 'large'), 'srcset' => '');
        }
        $url = (string) ($media['url'] ?? '');
        $sizes = ($media['kind'] ?? '') === 'portrait' ? array('w185' => 185, 'h632' => 421) : array('w342' => 342, 'w500' => 500, 'w780' => 780);
        $candidates = array();
        foreach ($sizes as $size => $width) {
            $candidate = self::tmdb_size($url, $size);
            if ($candidate !== '') {
                $candidates[] = $candidate . ' ' . $width . 'w';
            }
        }
        return array('src' => $url, 'srcset' => implode(', ', $candidates));
    }

    private static function film($tt) {
        $plugin = Academy_Awards_Table::get_instance();
        $attachment = method_exists($plugin, 'get_poster_attachment_id_for_title') ? (int) $plugin->get_poster_attachment_id_for_title($tt) : 0;
        if ($attachment > 0 && wp_attachment_is_image($attachment)) {
            return array('attachment' => $attachment, 'url' => '', 'kind' => 'poster');
        }
        $tmdb = method_exists($plugin, 'get_tmdb_data_for_imdb_id') ? (array) $plugin->get_tmdb_data_for_imdb_id($tt, false) : array();
        $url = self::tmdb_size((string) ($tmdb['poster_full'] ?? ''), 'w342');
        return $url !== '' ? array('attachment' => 0, 'url' => $url, 'kind' => 'poster') : array();
    }

    private static function person($nm) {
        $attachment = (int) (self::portraits()[$nm] ?? 0); // Also the first choice of get_person_visual_package(), which reads all rows of the person first.
        if ($attachment > 0 && wp_attachment_is_image($attachment)) {
            return array('attachment' => $attachment, 'url' => '', 'kind' => 'portrait');
        }
        $plugin = Academy_Awards_Table::get_instance();
        $package = method_exists($plugin, 'get_person_visual_package') ? (array) $plugin->get_person_visual_package($nm, 'medium', false) : array();
        $attachment = (int) ($package['portrait_attachment_id'] ?? 0);
        if ($attachment > 0 && ($package['visual_source'] ?? '') === 'local-media-library' && wp_attachment_is_image($attachment)) {
            return array('attachment' => $attachment, 'url' => '', 'kind' => 'portrait');
        }
        $url = (string) ($package['portrait_url'] ?? '');
        if ($url !== '' && ($package['visual_source'] ?? '') === 'tmdb-person-profile') {
            $url = self::tmdb_size($url, 'w185');
        }
        return $url !== '' ? array('attachment' => 0, 'url' => $url, 'kind' => 'portrait') : array();
    }

    /**
     * A TMDB image URL at a thumbnail size. Anything that is not an https
     * image.tmdb.org URL comes back as ''.
     */
    private static function tmdb_size($url, $size) {
        $url = trim($url);
        if (strpos($url, 'https://image.tmdb.org/t/p/') !== 0) {
            return '';
        }
        return (string) preg_replace('#^https://image\.tmdb\.org/t/p/[^/]+/#', 'https://image.tmdb.org/t/p/' . $size . '/', $url);
    }
}
