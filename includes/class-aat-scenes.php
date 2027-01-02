<?php
/**
 * One scene for every Best Picture (data/scenes.php), and the two pictures that hold all of them.
 *
 * The strip has a narrow cut of each scene side by side: the years from left to right, first in
 * black and white and then in color. The sheet has each scene once more, small. Both are files of
 * this plugin, so a page shows every year with one request, and each large scene comes from TMDB
 * when a visitor looks at it. A film that is not in the list, such as the winner of the next
 * ceremony, takes its still from AAT_Film_Stills and stands in no file.
 *
 * The newest scene is the first picture of a page. So this plugin also has that one in 3 sizes: it
 * comes over the connection that is already open, and it has less than half of the bytes.
 */

if (!defined('ABSPATH')) {
    exit;
}

final class AAT_Scenes {

    const STRIP = 'assets/img/scenes-strip.webp';
    const STRIP_CUT = array(24, 228);  // Pixels of one cut.
    const SHEET = 'assets/img/scenes-sheet.webp';
    const SHEET_LARGE = 'assets/img/scenes-sheet-large.webp'; // The same sheet for a screen of 3,000 pixels and more.
    const SHEET_SMALL = 'assets/img/scenes-sheet-small.webp'; // And for the first look of a phone.
    const SHEET_CELL = array(192, 108); // Pixels of one scene.
    const SHEET_CELL_LARGE = array(320, 180);
    const SHEET_CELL_SMALL = array(96, 54);
    const SHEET_ACROSS = 14;
    const TMDB = 'https://image.tmdb.org/t/p/';
    const LARGE = array(1920, 2560, 3200); // TMDB has no size between 1,280 pixels and the original, so the image CDN makes these.

    /**
     * @param string $film IMDb ID.
     * @return array path, url, width, height, x and y of a cut, face, main (where its main thing stands, from the left in hundredths), tint, hue, cell (its place in both files, or -1), or array() when nobody has a still.
     */
    public static function of($film) {
        $film = strtolower((string) $film);
        $all = self::all();
        if (isset($all[$film])) {
            return $all[$film];
        }
        $still = AAT_Film_Stills::boldest($film);
        if (!$still) {
            return array();
        }
        $path = strpos($still['url'], AAT_Film_Stills::ORIGINAL) === 0 ? substr($still['url'], strlen(AAT_Film_Stills::ORIGINAL)) : '';
        $main = self::main_thing($path);
        return array(
            'path' => $path,
            'url' => $path === '' ? (string) wp_get_attachment_image_url($still['attachment'], 'full') : '',
            'width' => max((int) $still['width'], AAT_Film_Stills::LEAST),
            'height' => (int) $still['height'] ?: 720,
            'x' => $main, 'y' => self::height($path), 'face' => $main, 'main' => $main, 'tint' => 50, 'hue' => -1, 'cell' => -1,
        );
    }

    /** Where the main thing of a scene stands (data/scene-points.php). A scene that nobody measured shows its middle. */
    private static function main_thing($path): int {
        static $points = null;
        $points = $points ?? (array) require AAT_PLUGIN_DIR . 'data/scene-points.php';
        return $points[substr($path, 1, 8)] ?? 50;
    }

    /** Which part of a scene stays when its box is wider than the picture (data/scene-heights.php), as in `object-position`. */
    private static function height($path): int {
        static $heights = null;
        $heights = $heights ?? (array) require AAT_PLUGIN_DIR . 'data/scene-heights.php';
        return $heights[substr($path, 1, 8)] ?? 30;
    }

    /** The scenes that were chosen by eye, IMDb ID => scene. */
    public static function all() {
        static $all = null;
        if ($all === null) {
            $all = array();
            foreach ((array) require AAT_PLUGIN_DIR . 'data/scenes.php' as $film => $line) {
                list($path, $width, $height, $x, $y, $face, $tint, $hue) = explode(' ', $line);
                $all[$film] = array('path' => $path, 'url' => '', 'width' => (int) $width, 'height' => (int) $height, 'x' => (int) $x, 'y' => (int) $y, 'face' => (int) $face, 'main' => self::main_thing($path), 'tint' => (int) $tint, 'hue' => (int) $hue, 'cell' => count($all));
            }
        }
        return $all;
    }

    /**
     * A scene for each year of the game, from a film that was nominated at that ceremony and is not its Best Picture
     * (data/year-scenes.php). Ceremony => film (IMDb ID), path, url.
     */
    public static function years() {
        static $years = null;
        if ($years === null) {
            $years = array_map(function ($line) {
                list($film, $path) = explode(' ', $line);
                return array('film' => $film, 'path' => $path, 'url' => '');
            }, (array) require AAT_PLUGIN_DIR . 'data/year-scenes.php');
        }
        return $years;
    }

    /**
     * The scene of one year. On its night the newest ceremony has no line in that file yet: then
     * another film that was nominated for Best Picture gives its still.
     *
     * @return array|null film (IMDb ID), path, url; null when nobody has a still.
     */
    public static function of_year($ceremony) {
        $years = self::years();
        if (isset($years[$ceremony])) {
            return $years[$ceremony];
        }
        global $wpdb;
        $films = $wpdb->get_results($wpdb->prepare("SELECT film_entity_id AS id FROM {$wpdb->prefix}aat_award_facts WHERE ceremony = %d AND category_slug = 'best-picture' AND winner = 0 ORDER BY source_award_id ASC", $ceremony), ARRAY_A);
        foreach (array_column((array) $films, 'id') as $film) {
            $scene = self::of($film);
            if ($scene) {
                return array('film' => (string) $film, 'path' => $scene['path'], 'url' => $scene['url']);
            }
        }
        return null;
    }

    /** The files of a scene in this plugin, width => address. tools/build-scenes.py makes them for the newest one. */
    public static function own($scene) {
        static $files = null;
        if ($files === null) {
            $files = array();
            foreach ((array) glob(AAT_PLUGIN_DIR . 'assets/img/scene-*-*.webp') as $file) {
                list(, $name, $width) = explode('-', basename($file, '.webp'));
                $files['/' . $name . '.jpg'][(int) $width] = self::file('assets/img/' . basename($file));
            }
        }
        return isset($files[$scene['path']]) ? $files[$scene['path']] : array();
    }

    /** The address of a scene, $width pixels wide or a little more. No size is larger than the picture itself. */
    public static function src($scene, $width) {
        if ($scene['path'] === '') {
            return $scene['url'];
        }
        $own = self::own($scene);
        foreach (array(300, 500, 780, 1280) as $size) {
            if ($width <= $size) {
                return isset($own[$size]) ? $own[$size] : self::TMDB . 'w' . $size . $scene['path'];
            }
        }
        if (isset($own[$width])) {
            return $own[$width];
        }
        return 'https://i0.wp.com/' . substr(self::TMDB, 8) . 'original' . $scene['path'] . '?w=' . min((int) $width, $scene['width']) . '&quality=82&ssl=1';
    }

    /** Every size of a scene from 780 pixels on, for a stage as wide as the screen. */
    public static function srcset($scene) {
        if ($scene['path'] === '') {
            return '';
        }
        $sizes = array_merge(array(780, 1280), array_filter(self::LARGE, function ($width) use ($scene) { return $width <= $scene['width']; }));
        return implode(', ', array_map(function ($width) use ($scene) { return AAT_Scenes::src($scene, $width) . ' ' . $width . 'w'; }, $sizes));
    }

    /** The address of a file of this plugin. It changes when the file changes. */
    public static function file($path) {
        $file = AAT_PLUGIN_DIR . $path;
        return AAT_PLUGIN_URL . $path . '?ver=' . AAT_VERSION . (file_exists($file) ? '.' . filemtime($file) : '');
    }
}
