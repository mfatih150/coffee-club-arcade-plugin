<?php
/**
 * ==========================================================
 * Coffee Club Arcade Core
 * includes/class-cca-coupon.php
 *
 * Same underlying mechanism as the existing CoffeeTropic
 * Memory Quest Rewards plugin (WC_Coupon + email restriction)
 * — the difference is this generates a fresh, unique
 * percentage-off coupon per reward instead of reusing one
 * pre-made code, since monthly rewards vary (30% / 20% / 10%)
 * and must not collide between winners or seasons.
 * ==========================================================
 */

if (!defined('ABSPATH')) exit;

class CCA_Coupon {

    /**
     * Create a percentage-off coupon restricted to one email.
     *
     * @param string $email
     * @param int    $percent_off
     * @param string $code_prefix e.g. "CCA-S3-RANK1"
     * @return string|WP_Error Coupon code on success.
     */
    public static function create_percentage_coupon($email, $percent_off, $code_prefix) {

        if (!class_exists('WC_Coupon')) {

            return new WP_Error('woocommerce_missing', 'WooCommerce aktif değil.');

        }

        $code = self::generate_unique_code($code_prefix);

        $coupon = new WC_Coupon();

        $coupon->set_code($code);
        $coupon->set_discount_type('percent');
        $coupon->set_amount($percent_off);
        $coupon->set_individual_use(true);
        $coupon->set_usage_limit(1);
        $coupon->set_email_restrictions([$email]);

        // Same shelf-life pattern the old plugin implied —
        // give winners a month to redeem.
        $coupon->set_date_expires(strtotime('+30 days'));

        $coupon->save();

        return $code;

    }

    /**
     * @param string $prefix
     * @return string
     */
    private static function generate_unique_code($prefix) {

        do {

            $code = strtoupper($prefix . '-' . substr(wp_generate_password(6, false, false), 0, 6));

        } while (wc_get_coupon_id_by_code($code));

        return $code;

    }

}
