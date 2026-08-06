<?php
/**
 * ==========================================================
 * CoffeeTropic Memory Quest Rewards
 * includes/ajax.php
 *
 * AJAX endpoint the front-end adapter.js calls on win.
 * ==========================================================
 */

if (!defined('ABSPATH')) exit;

add_action('wp_ajax_ctmq_claim_reward', 'ctmq_handle_claim_reward');
add_action('wp_ajax_nopriv_ctmq_claim_reward', 'ctmq_handle_claim_reward');

function ctmq_handle_claim_reward() {

    check_ajax_referer('ctmq_claim_reward', 'nonce');

    $email = isset($_POST['email'])
        ? sanitize_email(wp_unslash($_POST['email']))
        : '';

    if (empty($email) || !is_email($email)) {

        wp_send_json_error([
            'message' => 'Geçerli bir e-posta adresi gir.'
        ]);

    }

    $is_winner = isset($_POST['is_winner']) && $_POST['is_winner'] === '1';
    $score     = isset($_POST['score']) ? absint($_POST['score']) : 0;
    $moves     = isset($_POST['moves']) ? absint($_POST['moves']) : 0;
    $time_left = isset($_POST['time_left']) ? absint($_POST['time_left']) : 0;

    $settings    = ctmq_get_settings();
    $coupon_code = '';

    if ($is_winner) {

        $coupon_code = $settings['couponCode'];

        $result = ctmq_update_coupon($coupon_code, $email);

        if (is_wp_error($result)) {

            wp_send_json_error([
                'message' => $result->get_error_message()
            ]);

        }

    }

    ctmq_insert_entry($email, $coupon_code, $is_winner, $score, $moves, $time_left);

    // E-posta gönderimi kullanıcıyı bekletmesin; sonucu loglayıp devam ediyoruz.
    ctmq_send_email_with_mailjet($email, $coupon_code, $is_winner);

    if ($is_winner) {

        wp_send_json_success([
            'coupon_code' => $coupon_code
        ]);

    }

    wp_send_json_success([
        'coupon_code' => null
    ]);

}
