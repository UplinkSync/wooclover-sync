<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class WCS_DB {
    public static function create_tables() {
        global $wpdb;
        $charset_collate = $wpdb->get_charset_collate();

        $mappings_table = $wpdb->prefix . 'wcs_mappings';
        $logs_table = $wpdb->prefix . 'wcs_sync_logs';

        $sql = "
        CREATE TABLE $mappings_table (
            id BIGINT(20) UNSIGNED NOT NULL AUTO_INCREMENT,
            post_id BIGINT(20) UNSIGNED NOT NULL,
            clover_id VARCHAR(191) DEFAULT '' NOT NULL,
            sku VARCHAR(191) DEFAULT '' NOT NULL,
            last_synced_at DATETIME DEFAULT NULL,
            sync_status VARCHAR(50) DEFAULT 'pending',
            PRIMARY KEY  (id),
            UNIQUE KEY clover_id (clover_id),
            KEY sku (sku)
        ) $charset_collate;

        CREATE TABLE $logs_table (
            id BIGINT(20) UNSIGNED NOT NULL AUTO_INCREMENT,
            post_id BIGINT(20) UNSIGNED DEFAULT NULL,
            clover_id VARCHAR(191) DEFAULT NULL,
            attempted_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            status VARCHAR(50) DEFAULT NULL,
            response_code INT DEFAULT NULL,
            response_body LONGTEXT,
            PRIMARY KEY (id)
        ) $charset_collate;
        ";

        require_once ABSPATH . 'wp-admin/includes/upgrade.php';
        dbDelta( $sql );
    }
}
