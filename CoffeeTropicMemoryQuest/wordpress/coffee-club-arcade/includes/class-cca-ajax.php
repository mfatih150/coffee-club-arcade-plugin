<?php
/**
 * ==========================================================
 * Coffee Club Arcade Core
 * includes/class-cca-ajax.php
 *
 * Two endpoints every game talks to:
 *   cca_register_player  — first-visit popup submits here
 *   cca_submit_score     — called on every game end (win/lose)
 * ==========================================================
 */

if (!defined('ABSPATH')) exit;

class CCA_Ajax {

    public static function init() {

        add_action('wp_ajax_cca_register_player', [__CLASS__, 'register_player']);
        add_action('wp_ajax_nopriv_cca_register_player', [__CLASS__, 'register_player']);

        add_action('wp_ajax_cca_submit_score', [__CLASS__, 'submit_score']);
        add_action('wp_ajax_nopriv_cca_submit_score', [__CLASS__, 'submit_score']);

    }

    public static function register_player() {

        check_ajax_referer('cca_arcade', 'nonce');

        $nickname = isset($_POST['nickname']) ? sanitize_text_field(wp_unslash($_POST['nickname'])) : '';
        $email    = isset($_POST['email']) ? sanitize_email(wp_unslash($_POST['email'])) : '';

        $ip_hash = CCA_AntiCheat::get_ip_hash();

        if (CCA_AntiCheat::is_banned('ip', $ip_hash)) {

            wp_send_json_error(['message' => 'Bu bağlantıdan oynayamazsın.']);

        }

        if (!CCA_AntiCheat::check_rate_limit('register_ip', $ip_hash, 10, MINUTE_IN_SECONDS)) {

            wp_send_json_error(['message' => 'Çok fazla deneme yaptın, biraz sonra tekrar dene.']);

        }

        $player = CCA_Player::register($nickname, $email);

        if (is_wp_error($player)) {

            wp_send_json_error(['message' => $player->get_error_message()]);

        }

        wp_send_json_success([
            'playerId' => $player->player_id,
            'nickname' => $player->nickname,
        ]);

    }

    public static function submit_score() {

        check_ajax_referer('cca_arcade', 'nonce');

        $player_id = isset($_POST['player_id']) ? sanitize_text_field(wp_unslash($_POST['player_id'])) : '';
        $game_slug = isset($_POST['game_slug']) ? sanitize_key(wp_unslash($_POST['game_slug'])) : '';
        $result       = (isset($_POST['result']) && $_POST['result'] === 'win') ? 'win' : 'lose';
        $score        = isset($_POST['score']) ? absint($_POST['score']) : 0;
        $moves        = isset($_POST['moves']) ? absint($_POST['moves']) : 0;
        $time_left    = isset($_POST['time_left']) ? absint($_POST['time_left']) : 0;
        $game_duration = isset($_POST['game_duration']) ? absint($_POST['game_duration']) : 0;
        $fingerprint  = isset($_POST['fingerprint']) ? sanitize_text_field(wp_unslash($_POST['fingerprint'])) : '';

        $game = CCA_Games_Registry::get($game_slug);

        if (!$game) {

            wp_send_json_error(['message' => 'Bilinmeyen oyun.']);

        }

        $player = CCA_Player::get_by_id($player_id);

        if (!$player || $player->is_banned) {

            wp_send_json_error(['message' => 'Oyuncu bulunamadı.']);

        }

        $ip_hash          = CCA_AntiCheat::get_ip_hash();
        $fingerprint_hash = $fingerprint ? CCA_AntiCheat::hash($fingerprint) : '';

        if (CCA_AntiCheat::is_banned('ip', $ip_hash) || CCA_AntiCheat::is_banned('fingerprint', $fingerprint)) {

            wp_send_json_error(['message' => 'Bu hesap ile oynayamazsın.']);

        }

        if (!CCA_AntiCheat::check_rate_limit('score_ip', $ip_hash, 20, MINUTE_IN_SECONDS)) {

            wp_send_json_error(['message' => 'Çok hızlı oynuyorsun, biraz sonra tekrar dene.']);

        }

        $validation = CCA_AntiCheat::validate_score($game, $score, $time_left, $game_duration);

        $is_suspicious      = 0;
        $suspicious_reason  = '';

        if (is_wp_error($validation)) {

            $is_suspicious     = 1;
            $suspicious_reason = $validation->get_error_message();

            // Score is out of bounds — don't award points for
            // it, but still log it so it's visible for review.
            $score = min($score, $game['max_score']);

        }

        $multi_email_reason = CCA_AntiCheat::detect_multi_email_fingerprint($fingerprint_hash, $player->email);

        if ($multi_email_reason) {

            $is_suspicious     = 1;
            $suspicious_reason = $suspicious_reason
                ? $suspicious_reason . ' / ' . $multi_email_reason
                : $multi_email_reason;

        }

        $season = CCA_Season::get_active();

        // Points formula: a flat amount for a WIN only — NOT
        // the raw score (a 1000-point game score has nothing to
        // do with how many myCred points that's worth against
        // the reward catalog), and NOT for losses — only
        // finishing the game earns points. Configurable in
        // Ayarlar. Flagged runs earn nothing until a human
        // clears them.
        $settings = get_option('cca_settings', []);

        $points_win = isset($settings['points_win']) ? absint($settings['points_win']) : 20;

        $points_awarded = ($is_suspicious || $result !== 'win') ? 0 : $points_win;

        global $wpdb;

        $wpdb->insert(

            $wpdb->prefix . 'cca_scores',

            [
                'player_id'         => $player->player_id,
                'game_slug'         => $game_slug,
                'season_id'         => $season->id,
                'result'            => $result,
                'score'             => $score,
                'points_awarded'    => $points_awarded,
                'moves'             => $moves,
                'time_left'         => $time_left,
                'ip_hash'           => $ip_hash,
                'fingerprint_hash'  => $fingerprint_hash,
                'is_suspicious'     => $is_suspicious,
                'suspicious_reason' => $suspicious_reason,
                'created_at'        => current_time('mysql'),
            ],

            ['%s', '%s', '%d', '%s', '%d', '%d', '%d', '%d', '%s', '%s', '%d', '%s', '%s']

        );

        if ($points_awarded > 0) {

            CCA_Player::add_points($player, $points_awarded, $game_slug);

        }

        wp_send_json_success([
            'pointsAwarded' => $points_awarded,
            'totalPoints'   => CCA_Player::get_total_points(CCA_Player::get_by_id($player->player_id)),
        ]);

    }

}
