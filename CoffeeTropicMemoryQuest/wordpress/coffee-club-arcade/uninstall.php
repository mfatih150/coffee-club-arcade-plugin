<?php
/**
 * ==========================================================
 * Coffee Club Arcade Core
 * uninstall.php
 * ==========================================================
 */

if (!defined('WP_UNINSTALL_PLUGIN')) exit;

global $wpdb;

$tables = [
    $wpdb->prefix . 'cca_players',
    $wpdb->prefix . 'cca_scores',
    $wpdb->prefix . 'cca_seasons',
    $wpdb->prefix . 'cca_rewards',
    $wpdb->prefix . 'cca_bans',
];

foreach ($tables as $table) {

    $wpdb->query("DROP TABLE IF EXISTS $table");

}

delete_option('cca_settings');
delete_option('cca_db_version');
