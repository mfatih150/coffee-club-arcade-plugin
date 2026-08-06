<?php
/**
 * Plugin Name: CoffeeTropic Memory Quest Rewards
 * Description: Embeds the CoffeeTropic Memory Quest card game, hands winners a WooCommerce coupon, and emails both winners and losers via Mailjet — same approach as the Hafıza Oyunu plugin.
 * Version: 1.4.0
 * Author: CoffeeTropic
 * Text Domain: coffeetropic-memory-quest
 */

if (!defined('ABSPATH')) exit;

define('CTMQ_VERSION', '1.4.0');
define('CTMQ_PLUGIN_FILE', __FILE__);
define('CTMQ_PLUGIN_DIR', plugin_dir_path(__FILE__));
define('CTMQ_PLUGIN_URL', plugin_dir_url(__FILE__));

require_once CTMQ_PLUGIN_DIR . 'includes/db.php';
require_once CTMQ_PLUGIN_DIR . 'includes/coupon.php';
require_once CTMQ_PLUGIN_DIR . 'includes/email.php';
require_once CTMQ_PLUGIN_DIR . 'includes/ajax.php';
require_once CTMQ_PLUGIN_DIR . 'includes/admin-settings.php';

register_activation_hook(__FILE__, 'ctmq_create_table');

/**
 * Re-run dbDelta whenever the plugin version changes, so an
 * upgrade from an older install (e.g. missing is_winner column)
 * updates the table without needing a manual deactivate/reactivate.
 */
add_action('plugins_loaded', 'ctmq_maybe_upgrade');

function ctmq_maybe_upgrade() {

    if (get_option('ctmq_db_version') !== CTMQ_VERSION) {

        ctmq_create_table();

        update_option('ctmq_db_version', CTMQ_VERSION);

    }

}

/**
 * [coffeetropic_memory_quest] shortcode.
 * Renders the game inside an iframe so its own HTML/CSS/JS
 * stays fully isolated from the site's theme, and passes the
 * ajax bridge config via URL params (see wordpress/adapter.js).
 */
add_shortcode('coffeetropic_memory_quest', 'ctmq_render_shortcode');

function ctmq_render_shortcode($atts) {

    $atts = shortcode_atts([
        'height' => '760px',
    ], $atts);

    $args = [
        'ajaxUrl' => rawurlencode(admin_url('admin-ajax.php')),
        'nonce'   => wp_create_nonce('ctmq_claim_reward'),
        'action'  => 'ctmq_claim_reward',
    ];

    // Bridge to Coffee Club Arcade Core, if that plugin is
    // active. Purely additive — if it's not installed, these
    // params are simply omitted and the game falls back to
    // its old per-win instant-coupon behavior untouched.
    if (defined('CCA_VERSION')) {

        $cca_settings = get_option('cca_settings', []);

        $args['ccaNonce']      = wp_create_nonce('cca_arcade');
        $args['ccaSdkUrl']     = rawurlencode(CCA_PLUGIN_URL . 'assets/js/coffee-club-arcade-sdk.js');
        $args['ccaCssUrl']     = rawurlencode(CCA_PLUGIN_URL . 'assets/css/coffee-club-arcade.css');
        $args['gameSlug']      = 'memory_quest';
        $args['instantCoupon'] = !empty($cca_settings['instant_coupon_enabled']) ? '1' : '0';

    } else {

        // No Coffee Club Arcade Core detected — still don't
        // auto-issue a coupon on every win; that behavior is
        // retired. Site owner can only re-enable it from CCA's
        // own Ayarlar page, which requires CCA to be active in
        // the first place.
        $args['instantCoupon'] = '0';

    }

    $game_url = add_query_arg($args, CTMQ_PLUGIN_URL . 'game/index.html');

    return sprintf(
        '<iframe src="%s" style="width:100%%;max-width:900px;height:%s;border:0;display:block;margin:0 auto;" title="CoffeeTropic Memory Quest" allow="autoplay"></iframe>',
        esc_url($game_url),
        esc_attr($atts['height'])
    );

}

/**
 * Register Memory Quest with Coffee Club Arcade Core, if it's
 * active — this is the pattern any future arcade game follows;
 * the core plugin itself never needs editing for a new game.
 */
add_filter('cca_register_games', function ($games) {

    $games['memory_quest'] = [
        'name'             => 'Memory Quest',
        'max_score'        => 10000,
        'min_time_seconds' => 5,
    ];

    return $games;

});
