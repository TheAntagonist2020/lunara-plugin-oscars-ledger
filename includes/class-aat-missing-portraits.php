<?php
/**
 * Portraits for the 14 people of the director and actor races who had none on
 * December 25, 2026. On a ceremony page the poster of their film stood in the
 * place of their face.
 *
 * One time, after the update, in a scheduled event: 5 people in each run. TMDB
 * answers by the IMDb ID, because more than one person can have a name. The file
 * can go when `aat_missing_portraits` holds all 14 on the live site.
 */

if (!defined('ABSPATH')) {
    exit;
}

final class AAT_Missing_Portraits {

    const HOOK = 'aat_missing_portraits';
    const STATE = 'aat_missing_portraits'; // By IMDb ID: how many tries, and the portrait or the problem.
    const PER_RUN = 5;
    const TRIES = 3;
    const PEOPLE = array(
        'nm5700898', // Mikey Madison
        'nm0048918', // Sean Baker
        'nm1258686', // Joachim Trier
        'nm1343394', // Josh Safdie
        'nm0095804', // Shirley Booth
        'nm0056763', // Marie-Christine Barrault
        'nm0796662', // Sylvia Sidney
        'nm0948772', // Susannah York
        'nm0481139', // Jocelyne LaGarde
        'nm0201239', // Bobby Darin
        'nm0545376', // Colette Marchand
        'nm0601930', // Terry Moore
        'nm0641966', // Barbara O'Neil
        'nm0368871', // Henry Hathaway
    );

    public static function init() {
        add_action('init', array(__CLASS__, 'plan'), 20);
        add_action(self::HOOK, array(__CLASS__, 'run'));
    }

    /** Any request plans the next run while people are left, also after a run that broke. */
    public static function plan() {
        if (self::left(self::state()) && !wp_next_scheduled(self::HOOK)) {
            wp_schedule_single_event(time() + MINUTE_IN_SECONDS, self::HOOK);
        }
    }

    public static function run() {
        $state = self::state();
        foreach (array_slice(self::left($state), 0, self::PER_RUN) as $id) {
            // The try counts before the work, so one bad picture cannot stop the others.
            $state[$id] = array('tries' => ($state[$id]['tries'] ?? 0) + 1);
            update_option(self::STATE, $state, true);
            $portrait = Academy_Awards_Table::get_instance()->import_person_portrait_by_imdb_id($id);
            $state[$id] += is_wp_error($portrait) ? array('problem' => $portrait->get_error_code()) : array('portrait' => (int) $portrait['attachment_id']);
            update_option(self::STATE, $state, true);
        }
        self::plan();
    }

    private static function state() {
        $state = get_option(self::STATE, array());
        return is_array($state) ? $state : array();
    }

    private static function left($state) {
        return array_values(array_filter(self::PEOPLE, function ($id) use ($state) {
            return empty($state[$id]['portrait']) && ($state[$id]['tries'] ?? 0) < self::TRIES;
        }));
    }
}
