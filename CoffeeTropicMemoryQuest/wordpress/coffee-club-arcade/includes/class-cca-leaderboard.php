<?php
/**
 * ==========================================================
 * Coffee Club Arcade Core
 * includes/class-cca-leaderboard.php
 *
 * Aggregates cca_scores into the ranking table. Works across
 * every game that's registered, or a single game if a slug
 * is passed.
 * ==========================================================
 */

if (!defined('ABSPATH')) exit;

class CCA_Leaderboard {

    /**
     * Top players for a season, ranked by total points.
     *
     * @param int      $season_id
     * @param int      $limit
     * @param string|null $game_slug Restrict to one game, or null for all.
     * @return object[] Rows: player_id, nickname, email, total_points, games_played, best_score, last_played
     */
    public static function get_top_players($season_id, $limit = 20, $game_slug = null) {

        global $wpdb;

        $players = $wpdb->prefix . 'cca_players';
        $scores  = $wpdb->prefix . 'cca_scores';

        $game_where = $game_slug
            ? $wpdb->prepare('AND s.game_slug = %s', $game_slug)
            : '';

        $sql = "
            SELECT
                p.player_id,
                p.nickname,
                p.email,
                SUM(s.points_awarded) AS total_points,
                COUNT(*) AS games_played,
                MAX(s.score) AS best_score,
                MAX(s.created_at) AS last_played
            FROM $scores s
            JOIN $players p ON p.player_id = s.player_id
            WHERE s.season_id = %d
            AND s.is_suspicious = 0
            AND p.is_banned = 0
            $game_where
            GROUP BY p.player_id
            ORDER BY total_points DESC, best_score DESC
            LIMIT %d
        ";

        return $wpdb->get_results($wpdb->prepare($sql, $season_id, $limit));

    }

}
