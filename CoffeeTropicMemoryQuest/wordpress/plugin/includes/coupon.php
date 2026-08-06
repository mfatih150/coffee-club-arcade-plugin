<?php
/**
 * ==========================================================
 * CoffeeTropic Memory Quest Rewards
 * includes/coupon.php
 *
 * Same approach as the Hafıza Oyunu plugin: a single
 * WooCommerce coupon is created by the site admin, and every
 * winner's email is appended to that coupon's email
 * restrictions so only they can use it.
 * ==========================================================
 */

if (!defined('ABSPATH')) exit;

/**
 * Add an email to a coupon's email restriction list.
 *
 * @param string $coupon_code
 * @param string $email
 * @return true|WP_Error
 */
function ctmq_update_coupon($coupon_code, $email) {

    if (!class_exists('WC_Coupon')) {

        return new WP_Error(
            'woocommerce_missing',
            'WooCommerce aktif değil.'
        );

    }

    if (empty($coupon_code)) {

        return new WP_Error(
            'coupon_not_configured',
            'Kupon kodu eklenti ayarlarında tanımlı değil.'
        );

    }

    $coupon = new WC_Coupon($coupon_code);

    if (!$coupon->get_id()) {

        return new WP_Error(
            'coupon_not_found',
            'Tanımlı kupon WooCommerce içinde bulunamadı.'
        );

    }

    $email_restrictions = $coupon->get_email_restrictions();

    if (!in_array($email, $email_restrictions, true)) {

        array_unshift($email_restrictions, $email);

        $coupon->set_email_restrictions($email_restrictions);

        $coupon->save();

    }

    return true;

}
