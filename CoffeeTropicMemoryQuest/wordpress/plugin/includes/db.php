<?php
/**
 * ==========================================================
 * CoffeeTropic Memory Quest Rewards
 * includes/db.php
 *
 * Database table setup.
 * ==========================================================
 */

if (!defined('ABSPATH')) exit;

/**
 * Create the entries table on activation.
 */
function ctmq_create_table() {

    global $wpdb;

    $table_name = $wpdb->prefix . 'ctmq_entries';

    $charset_collate = $wpdb->get_charset_collate();

    $sql = "CREATE TABLE $table_name (
        id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
        email VARCHAR(191) NOT NULL,
        coupon_code VARCHAR(191) NOT NULL DEFAULT '',
        is_winner TINYINT(1) NOT NULL DEFAULT 0,
        score INT NOT NULL DEFAULT 0,
        moves INT NOT NULL DEFAULT 0,
        time_left INT NOT NULL DEFAULT 0,
        date_played DATETIME NOT NULL,
        PRIMARY KEY (id)
    ) $charset_collate;";

    require_once ABSPATH . 'wp-admin/includes/upgrade.php';

    dbDelta($sql);

}

/**
 * Insert a game-result record (winner or loser).
 *
 * @param string $email
 * @param string $coupon_code Empty string for losers.
 * @param bool   $is_winner
 * @param int    $score
 * @param int    $moves
 * @param int    $time_left
 * @return bool
 */
function ctmq_insert_entry($email, $coupon_code, $is_winner, $score, $moves, $time_left) {

    global $wpdb;

    $table_name = $wpdb->prefix . 'ctmq_entries';

    return (bool) $wpdb->insert(

        $table_name,

        [
            'email'       => $email,
            'coupon_code' => $coupon_code,
            'is_winner'   => $is_winner ? 1 : 0,
            'score'       => (int) $score,
            'moves'       => (int) $moves,
            'time_left'   => (int) $time_left,
            'date_played' => current_time('mysql'),
        ],

        ['%s', '%s', '%d', '%d', '%d', '%d', '%s']

    );

}
