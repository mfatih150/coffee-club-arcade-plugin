<?php
/**
 * ==========================================================
 * Coffee Club Arcade Core
 * includes/class-cca-player.php
 *
 * Player identity. A player is identified by a UUID
 * (player_id), never by nickname — nickname is just a
 * display label and can change later without breaking
 * scores/coupons/season history tied to the UUID.
 * ==========================================================
 */

if (!defined('ABSPATH')) exit;

class CCA_Player {

    /**
     * Basic, extensible profanity list (TR + EN). This is a
     * starting point, not a complete solution — swap in a
     * proper word-list service if abuse becomes a problem.
     *
     * @var string[]
     */
    private static $blocked_words = [
        'amk', 'aq', 'orospu', 'piç', 'siktir', 'yarrak', 'göt', 'ibne',
        'fuck', 'shit', 'bitch', 'asshole', 'nigger', 'cunt',
    ];

    /**
     * Find a player row by their UUID.
     *
     * @param string $player_id
     * @return object|null
     */
    public static function get_by_id($player_id) {

        global $wpdb;

        $table = $wpdb->prefix . 'cca_players';

        return $wpdb->get_row(
            $wpdb->prepare("SELECT * FROM $table WHERE player_id = %s", $player_id)
        );

    }

    /**
     * Find a player row by email (case-insensitive).
     *
     * @param string $email
     * @return object|null
     */
    public static function get_by_email($email) {

        global $wpdb;

        $table = $wpdb->prefix . 'cca_players';

        return $wpdb->get_row(
            $wpdb->prepare("SELECT * FROM $table WHERE email = %s", strtolower($email))
        );

    }

    /**
     * Validate a nickname's format only (not uniqueness).
     *
     * @param string $nickname
     * @return true|WP_Error
     */
    public static function validate_nickname_format($nickname) {

        $length = mb_strlen($nickname);

        if ($length < 3 || $length > 20) {

            return new WP_Error('nickname_length', 'Nickname 3-20 karakter olmalı.');

        }

        // Letters (incl. Turkish), digits, underscore only.
        if (!preg_match('/^[a-zA-Z0-9çğıöşüÇĞİÖŞÜ_]+$/u', $nickname)) {

            return new WP_Error('nickname_chars', 'Nickname sadece harf, rakam ve alt çizgi içerebilir.');

        }

        $lower = mb_strtolower($nickname, 'UTF-8');

        foreach (self::$blocked_words as $word) {

            if (mb_strpos($lower, $word) !== false) {

                return new WP_Error('nickname_profanity', 'Bu nickname kullanılamaz.');

            }

        }

        return true;

    }

    /**
     * Register a new player, or return the existing one if
     * the email is already known (so the same person can
     * continue from a different browser with the same email).
     *
     * @param string $nickname
     * @param string $email
     * @return object|WP_Error Player row.
     */
    public static function register($nickname, $email) {

        $email = sanitize_email(strtolower(trim($email)));

        if (empty($email) || !is_email($email)) {

            return new WP_Error('invalid_email', 'Geçerli bir e-posta adresi gir.');

        }

        if (CCA_AntiCheat::is_banned('email', $email)) {

            return new WP_Error('banned', 'Bu hesap ile oynayamazsın.');

        }

        // Returning player: same email → reconnect to their
        // existing profile, ignore whatever nickname was typed.
        $existing = self::get_by_email($email);

        if ($existing) {

            if ($existing->is_banned) {

                return new WP_Error('banned', 'Bu hesap ile oynayamazsın.');

            }

            return $existing;

        }

        $nickname = trim($nickname);

        $format_check = self::validate_nickname_format($nickname);

        if (is_wp_error($format_check)) {

            return $format_check;

        }

        $nickname_lower = mb_strtolower($nickname, 'UTF-8');

        global $wpdb;

        $table = $wpdb->prefix . 'cca_players';

        $taken = $wpdb->get_var(
            $wpdb->prepare("SELECT id FROM $table WHERE nickname_lower = %s", $nickname_lower)
        );

        if ($taken) {

            return new WP_Error('nickname_taken', 'Bu nickname zaten alınmış.');

        }

        $player_id = wp_generate_uuid4();

        $wp_user_id = self::create_bridging_wp_user($player_id, $nickname, $email);

        $wpdb->insert(

            $table,

            [
                'player_id'      => $player_id,
                'wp_user_id'     => $wp_user_id,
                'nickname'       => $nickname,
                'nickname_lower' => $nickname_lower,
                'email'          => $email,
                'total_points'   => 0,
                'created_at'     => current_time('mysql'),
            ],

            ['%s', '%d', '%s', '%s', '%s', '%d', '%s']

        );

        return self::get_by_id($player_id);

    }

    /**
     * Create a lightweight WP user so myCred (which tracks
     * points per WP user ID) has something to attach to.
     * Guest arcade players never log in with this account —
     * it exists purely as a myCred anchor.
     *
     * @param string $player_id
     * @param string $nickname
     * @param string $email
     * @return int WP user ID, or 0 if user creation failed.
     */
    private static function create_bridging_wp_user($player_id, $nickname, $email) {

        $username = 'cca_' . substr(str_replace('-', '', $player_id), 0, 12);

        $user_id = wp_insert_user([
            'user_login'   => $username,
            'user_pass'    => wp_generate_password(20),
            'user_email'   => $email,
            'display_name' => $nickname,
            'nickname'     => $nickname,
            'role'         => 'subscriber',
        ]);

        return is_wp_error($user_id) ? 0 : $user_id;

    }

    /**
     * Add points to a player — via myCred if it's active,
     * otherwise to our own running total so the leaderboard
     * still works without myCred installed.
     *
     * @param object $player
     * @param int    $points
     * @param string $game_slug
     */
    public static function add_points($player, $points, $game_slug) {

        if ($points <= 0) return;

        if ($player->wp_user_id && function_exists('mycred_add')) {

            mycred_add(
                'coffee_club_arcade',
                $player->wp_user_id,
                $points,
                'Coffee Club Arcade: %s',
                0,
                ['ref_type' => $game_slug]
            );

        }

        global $wpdb;

        $table = $wpdb->prefix . 'cca_players';

        $wpdb->query($wpdb->prepare(
            "UPDATE $table SET total_points = total_points + %d WHERE player_id = %s",
            $points,
            $player->player_id
        ));

    }

    /**
     * Current total points for a player — reads from myCred
     * when available so the leaderboard reflects the real
     * balance (including points earned outside the arcade),
     * otherwise falls back to our own running total.
     *
     * @param object $player
     * @return int
     */
    public static function get_total_points($player) {

        if ($player->wp_user_id && function_exists('mycred_get_users_total_points')) {

            return (int) mycred_get_users_total_points($player->wp_user_id);

        }

        return (int) $player->total_points;

    }

}
