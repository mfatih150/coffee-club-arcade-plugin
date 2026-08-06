<?php
/**
 * ==========================================================
 * Coffee Club Arcade Core
 * includes/class-cca-anticheat.php
 *
 * Baseline server-side fraud checks. This is a first line of
 * defense, not a guarantee — treat "is_suspicious" as a flag
 * for human review, not an automatic ban.
 * ==========================================================
 */

if (!defined('ABSPATH')) exit;

class CCA_AntiCheat {

    /**
     * Validate a submitted score against the game's declared
     * bounds. Never trust the client's score/time alone.
     *
     * @param array $game   From CCA_Games_Registry::get().
     * @param int   $score
     * @param int   $time_left
     * @param int   $game_duration Seconds the game timer started at.
     * @return true|WP_Error
     */
    public static function validate_score($game, $score, $time_left, $game_duration) {

        if ($score < 0 || $score > $game['max_score']) {

            return new WP_Error('score_out_of_range', 'Geçersiz skor.');

        }

        $elapsed = $game_duration - $time_left;

        if ($elapsed < $game['min_time_seconds']) {

            return new WP_Error('time_impossible', 'Geçersiz oynama süresi.');

        }

        return true;

    }

    /**
     * One-way hash for anything we must never store in the
     * clear (IP addresses, fingerprints).
     *
     * @param string $value
     * @return string
     */
    public static function hash($value) {

        return hash('sha256', $value . wp_salt('auth'));

    }

    /**
     * Hash of the request's IP address.
     *
     * @return string
     */
    public static function get_ip_hash() {

        $ip = isset($_SERVER['REMOTE_ADDR']) ? $_SERVER['REMOTE_ADDR'] : '0.0.0.0';

        return self::hash($ip);

    }

    /**
     * @param string $ban_type "ip" | "fingerprint" | "email"
     * @param string $raw_value Unhashed value; hashed internally
     *                          for ip/fingerprint, compared as-is for email.
     * @return bool
     */
    public static function is_banned($ban_type, $raw_value) {

        global $wpdb;

        $table = $wpdb->prefix . 'cca_bans';

        $value = $ban_type === 'email'
            ? strtolower($raw_value)
            : self::hash($raw_value);

        $found = $wpdb->get_var($wpdb->prepare(
            "SELECT id FROM $table WHERE ban_type = %s AND value_hash = %s LIMIT 1",
            $ban_type,
            $value
        ));

        return (bool) $found;

    }

    /**
     * Simple sliding-window rate limit backed by transients —
     * self-expiring, no extra table/cleanup needed.
     *
     * @param string $key_prefix e.g. "score_submit_ip"
     * @param string $identifier Already-hashed value.
     * @param int    $max_per_window
     * @param int    $window_seconds
     * @return bool True if the caller is within the limit.
     */
    public static function check_rate_limit($key_prefix, $identifier, $max_per_window, $window_seconds) {

        $key = 'cca_rl_' . $key_prefix . '_' . substr($identifier, 0, 32);

        $count = (int) get_transient($key);

        if ($count >= $max_per_window) {

            return false;

        }

        set_transient($key, $count + 1, $window_seconds);

        return true;

    }

    /**
     * Flag a score row as suspicious after the fact — e.g.
     * the same fingerprint claiming rewards under several
     * different emails.
     *
     * @param string $fingerprint_hash
     * @param string $email
     * @return string Empty string if clean, otherwise a reason.
     */
    public static function detect_multi_email_fingerprint($fingerprint_hash, $email) {

        if (empty($fingerprint_hash)) return '';

        global $wpdb;

        $players = $wpdb->prefix . 'cca_players';
        $scores  = $wpdb->prefix . 'cca_scores';

        $distinct_emails = $wpdb->get_var($wpdb->prepare(
            "SELECT COUNT(DISTINCT p.email)
             FROM $scores s
             JOIN $players p ON p.player_id = s.player_id
             WHERE s.fingerprint_hash = %s
             AND s.created_at > (NOW() - INTERVAL 1 DAY)",
            $fingerprint_hash
        ));

        if ((int) $distinct_emails >= 3) {

            return 'Aynı cihazdan kısa sürede birden fazla farklı e-posta ile oynanmış.';

        }

        return '';

    }

}
