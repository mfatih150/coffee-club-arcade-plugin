<?php
/**
 * ==========================================================
 * CoffeeTropic Memory Quest Rewards
 * includes/email.php
 *
 * Ported from the Hafıza Oyunu plugin's send-email-hafiza.php —
 * same Mailjet template approach, winner vs loser template.
 * ==========================================================
 */

if (!defined('ABSPATH')) exit;

/**
 * Send a result email via Mailjet.
 *
 * @param string $email
 * @param string $coupon_code Empty for losers.
 * @param bool   $is_winner
 * @return array{success:bool, message:string}
 */
function ctmq_send_email_with_mailjet($email, $coupon_code, $is_winner) {

    $settings = ctmq_get_settings();

    $api_key    = $settings['apiKey'];
    $api_secret = $settings['apiSecret'];

    if (empty($api_key) || empty($api_secret)) {

        return ['success' => false, 'message' => 'Mailjet API bilgileri tanımlı değil.'];

    }

    $sender_email = $settings['senderEmail'];
    $sender_name  = $settings['senderName'];

    $template_id = $is_winner
        ? $settings['templateIdWinner']
        : $settings['templateIdLoser'];

    if (empty($template_id)) {

        return ['success' => false, 'message' => 'Mailjet template ID tanımlı değil.'];

    }

    $subject = $is_winner ? 'Tebrikler! Kazandınız!' : 'Üzgünüz, Kaybettiniz!';

    $body = [
        'Messages' => [
            [
                'From' => [
                    'Email' => $sender_email,
                    'Name'  => $sender_name,
                ],
                'To' => [
                    [
                        'Email' => $email,
                        'Name'  => '',
                    ],
                ],
                'TemplateID'       => (int) $template_id,
                'TemplateLanguage' => true,
                'Subject'          => $subject,
                'Variables'        => [
                    'coupon_code' => $is_winner ? $coupon_code : '',
                ],
            ],
        ],
    ];

    $response = wp_remote_post('https://api.mailjet.com/v3.1/send', [
        'headers' => [
            'Content-Type'  => 'application/json',
            'Authorization' => 'Basic ' . base64_encode("$api_key:$api_secret"),
        ],
        'body'    => wp_json_encode($body),
        'timeout' => 15,
    ]);

    if (is_wp_error($response)) {

        error_log('CTMQ Mailjet error: ' . $response->get_error_message());

        return ['success' => false, 'message' => $response->get_error_message()];

    }

    $http_code = wp_remote_retrieve_response_code($response);

    if ($http_code >= 200 && $http_code < 300) {

        return ['success' => true, 'message' => 'Mail başarıyla gönderildi.'];

    }

    error_log('CTMQ Mailjet HTTP ' . $http_code . ': ' . wp_remote_retrieve_body($response));

    return ['success' => false, 'message' => 'Mail gönderilemedi.'];

}
