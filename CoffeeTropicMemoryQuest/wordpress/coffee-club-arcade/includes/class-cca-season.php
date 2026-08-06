<?php
/**
 * ==========================================================
 * Coffee Club Arcade Core
 * includes/class-cca-season.php
 *
 * A season = one calendar month of leaderboard competition.
 * Scores keep their season_id forever, so nothing is deleted
 * when a new season starts — old seasons just stop being
 * "active" and become browsable archives.
 * ==========================================================
 */

if (!defined('ABSPATH')) exit;

class CCA_Season {

    /**
     * Get the currently active season, creating "Season 1" if
     * none exists yet (first-ever install).
     *
     * @return object
     */
    public static function get_active() {

        global $wpdb;

        $table = $wpdb->prefix . 'cca_seasons';

        $season = $wpdb->get_row("SELECT * FROM $table WHERE status = 'active' ORDER BY id DESC LIMIT 1");

        if ($season) return $season;

        return self::create_next();

    }

    /**
     * Archive the current season and start a new one. Hooked
     * to a monthly cron (see plugin bootstrap).
     */
    public static function rollover() {

        global $wpdb;

        $table = $wpdb->prefix . 'cca_seasons';

        $current = self::get_active();

        // Issue top-3 rewards for the season that's ending
        // before archiving it.
        CCA_Reward::issue_for_season($current->id);

        $wpdb->update(
            $table,
            ['status' => 'archived'],
            ['id' => $current->id],
            ['%s'],
            ['%d']
        );

        self::create_next();

    }

    /**
     * @return object Newly created season row.
     */
    private static function create_next() {

        global $wpdb;

        $table = $wpdb->prefix . 'cca_seasons';

        $count = (int) $wpdb->get_var("SELECT COUNT(*) FROM $table");

        $label = 'Season ' . ($count + 1);

        $starts_at = current_time('Y-m-01');

        $ends_at = date('Y-m-t', strtotime($starts_at));

        $wpdb->insert(

            $table,

            [
                'label'      => $label,
                'starts_at'  => $starts_at,
                'ends_at'    => $ends_at,
                'status'     => 'active',
                'created_at' => current_time('mysql'),
            ],

            ['%s', '%s', '%s', '%s', '%s']

        );

        $id = $wpdb->insert_id;

        return $wpdb->get_row($wpdb->prepare("SELECT * FROM $table WHERE id = %d", $id));

    }

    /**
     * All seasons, most recent first — for the admin "Sezonlar" page.
     *
     * @return object[]
     */
    public static function all() {

        global $wpdb;

        $table = $wpdb->prefix . 'cca_seasons';

        return $wpdb->get_results("SELECT * FROM $table ORDER BY id DESC");

    }

}
