<?php
/**
 * ==========================================================
 * Coffee Club Arcade Core
 * includes/class-cca-reward.php
 *
 * Issues the automated top-3 monthly rewards. Runs once per
 * season, at rollover time (see CCA_Season::rollover()).
 * ==========================================================
 */

if (!defined('ABSPATH')) exit;

class CCA_Reward {

    /**
     * Rank → discount percentage. Filterable so the split can
     * be changed from a theme/mu-plugin without editing core.
     *
     * @return array<int,int>
     */
    public static function get_reward_tiers() {

        return apply_filters('cca_reward_tiers', [
            1 => 30,
            2 => 20,
            3 => 10,
        ]);

    }

    /**
     * Issue coupons to the top 3 of a (now-ending) season.
     *
     * @param int $season_id
     */
    public static function issue_for_season($season_id) {

        global $wpdb;

        $rewards_table = $wpdb->prefix . 'cca_rewards';

        // Already issued for this season? Don't double-award
        // if rollover somehow runs twice.
        $already = $wpdb->get_var($wpdb->prepare(
            "SELECT COUNT(*) FROM $rewards_table WHERE season_id = %d",
            $season_id
        ));

        if ((int) $already > 0) return;

        $top_players = CCA_Leaderboard::get_top_players($season_id, 3);

        $tiers = self::get_reward_tiers();

        $rank = 1;

        foreach ($top_players as $row) {

            if (!isset($tiers[$rank])) break;

            $percent = $tiers[$rank];

            $code = CCA_Coupon::create_percentage_coupon(
                $row->email,
                $percent,
                'CCA-S' . $season_id . '-RANK' . $rank
            );

            if (!is_wp_error($code)) {

                $wpdb->insert(

                    $rewards_table,

                    [
                        'season_id'     => $season_id,
                        'player_id'     => $row->player_id,
                        'rank_position' => $rank,
                        'percent_off'   => $percent,
                        'coupon_code'   => $code,
                        'issued_at'     => current_time('mysql'),
                    ],

                    ['%d', '%s', '%d', '%d', '%s', '%s']

                );

            }

            $rank++;

        }

    }

    /**
     * Rewards for a given season — for the admin "Ödüller" page.
     *
     * @param int $season_id
     * @return object[]
     */
    public static function get_for_season($season_id) {

        global $wpdb;

        $table = $wpdb->prefix . 'cca_rewards';

        return $wpdb->get_results($wpdb->prepare(
            "SELECT * FROM $table WHERE season_id = %d ORDER BY rank_position ASC",
            $season_id
        ));

    }

}
