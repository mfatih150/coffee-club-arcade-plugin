<?php
/**
 * Plugin Name: Coffee Club Arcade Core
 * Description: Shared player, leaderboard, season, reward and anti-cheat system for every Coffee Club Arcade game (Memory Quest, Coffee Roasting, Coffee Quiz, ...). Games register themselves and submit scores — they never implement their own player system.
 * Version: 1.2.0
 * Author: CoffeeTropic
 * Text Domain: coffee-club-arcade
 */

if (!defined('ABSPATH')) exit;

define('CCA_VERSION', '1.2.0');
define('CCA_PLUGIN_FILE', __FILE__);
define('CCA_PLUGIN_DIR', plugin_dir_path(__FILE__));
define('CCA_PLUGIN_URL', plugin_dir_url(__FILE__));

require_once CCA_PLUGIN_DIR . 'includes/class-cca-db.php';
require_once CCA_PLUGIN_DIR . 'includes/class-cca-anticheat.php';
require_once CCA_PLUGIN_DIR . 'includes/class-cca-player.php';
require_once CCA_PLUGIN_DIR . 'includes/class-cca-games-registry.php';
require_once CCA_PLUGIN_DIR . 'includes/class-cca-season.php';
require_once CCA_PLUGIN_DIR . 'includes/class-cca-coupon.php';
require_once CCA_PLUGIN_DIR . 'includes/class-cca-reward.php';
require_once CCA_PLUGIN_DIR . 'includes/class-cca-leaderboard.php';
require_once CCA_PLUGIN_DIR . 'includes/class-cca-ajax.php';
require_once CCA_PLUGIN_DIR . 'includes/class-cca-admin.php';

register_activation_hook(__FILE__, function () {

    CCA_DB::install();

    CCA_Season::get_active();

    if (!wp_next_scheduled('cca_monthly_season_rollover')) {

        // Fire daily; the handler itself checks the calendar
        // date so it only actually rolls over on the 1st.
        wp_schedule_event(strtotime('tomorrow'), 'daily', 'cca_monthly_season_rollover');

    }

});

register_deactivation_hook(__FILE__, function () {

    wp_clear_scheduled_hook('cca_monthly_season_rollover');

});

add_action('plugins_loaded', ['CCA_DB', 'maybe_upgrade']);
add_action('init', ['CCA_Ajax', 'init']);

CCA_Admin::init();

add_action('cca_monthly_season_rollover', function () {

    if ((int) current_time('j') === 1) {

        CCA_Season::rollover();

    }

});

/**
 * Enqueue the shared SDK. Any game shortcode/template can call
 * cca_enqueue_sdk() to make window.CCA available.
 */
function cca_enqueue_sdk() {

    wp_enqueue_script(
        'coffee-club-arcade-sdk',
        CCA_PLUGIN_URL . 'assets/js/coffee-club-arcade-sdk.js',
        [],
        CCA_VERSION,
        true
    );

    wp_enqueue_style(
        'coffee-club-arcade-css',
        CCA_PLUGIN_URL . 'assets/css/coffee-club-arcade.css',
        [],
        CCA_VERSION
    );

    wp_localize_script('coffee-club-arcade-sdk', 'ccaConfig', [
        'ajaxUrl' => admin_url('admin-ajax.php'),
        'nonce'   => wp_create_nonce('cca_arcade'),
    ]);

}

/**
 * [cca_leaderboard] — current season leaderboard, optionally
 * scoped to one game: [cca_leaderboard game="memory_quest"]
 */
add_shortcode('cca_leaderboard', function ($atts) {

    $atts = shortcode_atts(['game' => '', 'limit' => 20], $atts);

    $season = CCA_Season::get_active();

    $rows = CCA_Leaderboard::get_top_players(
        $season->id,
        (int) $atts['limit'],
        $atts['game'] ?: null
    );

    ob_start();

    ?>
    <div class="cca-leaderboard">
        <h3 class="cca-leaderboard-title"><?php echo esc_html($season->label); ?> Liderlik Tablosu</h3>
        <table class="cca-leaderboard-table">
            <thead>
                <tr>
                    <th>Sıra</th>
                    <th>Oyuncu</th>
                    <th>Puan</th>
                    <th>En İyi Skor</th>
                </tr>
            </thead>
            <tbody>
                <?php $rank = 1; foreach ($rows as $row): ?>
                <tr>
                    <td><?php echo (int) $rank; ?></td>
                    <td><?php echo esc_html($row->nickname); ?></td>
                    <td><?php echo esc_html($row->total_points); ?></td>
                    <td><?php echo esc_html($row->best_score); ?></td>
                </tr>
                <?php $rank++; endforeach; ?>
                <?php if (empty($rows)): ?>
                <tr><td colspan="4">Henüz kayıt yok.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
    <?php

    return ob_get_clean();

});
