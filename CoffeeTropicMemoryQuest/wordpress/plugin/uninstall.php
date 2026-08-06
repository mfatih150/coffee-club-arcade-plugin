<?php
/**
 * ==========================================================
 * CoffeeTropic Memory Quest Rewards
 * uninstall.php
 * ==========================================================
 */

if (!defined('WP_UNINSTALL_PLUGIN')) exit;

global $wpdb;

$table_name = $wpdb->prefix . 'ctmq_entries';

$wpdb->query("DROP TABLE IF EXISTS $table_name");

delete_option('ctmq_settings');
