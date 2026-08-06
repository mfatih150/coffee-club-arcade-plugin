<?php
/**
 * ==========================================================
 * Coffee Club Arcade Core
 * includes/class-cca-db.php
 *
 * Table schema. All Coffee Club Arcade games share these
 * tables — a game never gets its own player/score tables.
 * ==========================================================
 */

if (!defined('ABSPATH')) exit;

class CCA_DB {

    /**
     * Create/upgrade every table. Safe to call repeatedly —
     * dbDelta() only applies the diff.
     */
    public static function install() {

        global $wpdb;

        require_once ABSPATH . 'wp-admin/includes/upgrade.php';

        $charset_collate = $wpdb->get_charset_collate();

        $players = $wpdb->prefix . 'cca_players';
        $scores  = $wpdb->prefix . 'cca_scores';
        $seasons = $wpdb->prefix . 'cca_seasons';
        $rewards = $wpdb->prefix . 'cca_rewards';
        $bans    = $wpdb->prefix . 'cca_bans';

        dbDelta("CREATE TABLE $players (
            id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
            player_id CHAR(36) NOT NULL,
            wp_user_id BIGINT UNSIGNED NOT NULL DEFAULT 0,
            nickname VARCHAR(20) NOT NULL,
            nickname_lower VARCHAR(20) NOT NULL,
            email VARCHAR(191) NOT NULL,
            total_points BIGINT NOT NULL DEFAULT 0,
            is_banned TINYINT(1) NOT NULL DEFAULT 0,
            ban_reason VARCHAR(255) NOT NULL DEFAULT '',
            created_at DATETIME NOT NULL,
            PRIMARY KEY (id),
            UNIQUE KEY player_id (player_id),
            UNIQUE KEY nickname_lower (nickname_lower),
            KEY email (email)
        ) $charset_collate;");

        dbDelta("CREATE TABLE $scores (
            id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
            player_id CHAR(36) NOT NULL,
            game_slug VARCHAR(50) NOT NULL,
            season_id BIGINT UNSIGNED NOT NULL DEFAULT 0,
            result VARCHAR(10) NOT NULL DEFAULT 'lose',
            score INT NOT NULL DEFAULT 0,
            points_awarded INT NOT NULL DEFAULT 0,
            moves INT NOT NULL DEFAULT 0,
            time_left INT NOT NULL DEFAULT 0,
            coupon_code VARCHAR(191) NOT NULL DEFAULT '',
            ip_hash CHAR(64) NOT NULL DEFAULT '',
            fingerprint_hash CHAR(64) NOT NULL DEFAULT '',
            is_suspicious TINYINT(1) NOT NULL DEFAULT 0,
            suspicious_reason VARCHAR(255) NOT NULL DEFAULT '',
            created_at DATETIME NOT NULL,
            PRIMARY KEY (id),
            KEY player_id (player_id),
            KEY game_slug (game_slug),
            KEY season_id (season_id),
            KEY is_suspicious (is_suspicious)
        ) $charset_collate;");

        dbDelta("CREATE TABLE $seasons (
            id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
            label VARCHAR(50) NOT NULL,
            starts_at DATE NOT NULL,
            ends_at DATE NOT NULL,
            status VARCHAR(20) NOT NULL DEFAULT 'active',
            created_at DATETIME NOT NULL,
            PRIMARY KEY (id),
            KEY status (status)
        ) $charset_collate;");

        dbDelta("CREATE TABLE $rewards (
            id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
            season_id BIGINT UNSIGNED NOT NULL,
            player_id CHAR(36) NOT NULL,
            rank_position TINYINT UNSIGNED NOT NULL,
            percent_off TINYINT UNSIGNED NOT NULL,
            coupon_code VARCHAR(191) NOT NULL DEFAULT '',
            issued_at DATETIME NOT NULL,
            PRIMARY KEY (id),
            KEY season_id (season_id),
            KEY player_id (player_id)
        ) $charset_collate;");

        dbDelta("CREATE TABLE $bans (
            id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
            ban_type VARCHAR(20) NOT NULL,
            value_hash CHAR(64) NOT NULL,
            reason VARCHAR(255) NOT NULL DEFAULT '',
            created_at DATETIME NOT NULL,
            PRIMARY KEY (id),
            KEY lookup (ban_type, value_hash)
        ) $charset_collate;");

        update_option('cca_db_version', CCA_VERSION);

    }

    /**
     * Re-run install() only when the plugin version has
     * changed, so upgrades apply automatically.
     */
    public static function maybe_upgrade() {

        if (get_option('cca_db_version') !== CCA_VERSION) {

            self::install();

        }

    }

}
