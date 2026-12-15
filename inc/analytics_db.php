<?php

defined('ABSPATH') || exit;

define('BCL_DB_VERSION', '1.4.0');

function bcl_create_database_table() {
    global $wpdb;
    $table_name = $wpdb->prefix . 'bcl_analytics';
    $charset_collate = $wpdb->get_charset_collate();
    $sql = "CREATE TABLE $table_name (
        id mediumint(9) NOT NULL AUTO_INCREMENT,
        content_id mediumint(9) DEFAULT 0 NOT NULL,
        event varchar(50) NOT NULL,
        label varchar(100) NOT NULL DEFAULT '',
        source varchar(10) NOT NULL DEFAULT 'embed',
        page_url varchar(255) NOT NULL DEFAULT '',
        duration_seconds decimal(10,2) DEFAULT NULL,
        username varchar(60) NOT NULL DEFAULT '',
        time datetime NOT NULL,
        PRIMARY KEY  (id),
        KEY content_id (content_id),
        KEY username (username),
        KEY source_time (source,time)
    ) $charset_collate;";

    require_once ABSPATH . 'wp-admin/includes/upgrade.php';
    dbDelta( $sql );

    // Price changes seen on members' subscriptions (see subscription-reports.php).
    $table_name = $wpdb->prefix . 'bcl_subscription_changes';
    dbDelta("CREATE TABLE $table_name (
        id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
        user_id bigint(20) unsigned NOT NULL,
        subscription_id varchar(100) NOT NULL,
        currency varchar(3) NOT NULL DEFAULT '',
        old_monthly int(11) NOT NULL,
        new_monthly int(11) NOT NULL,
        time datetime NOT NULL,
        PRIMARY KEY  (id),
        KEY time (time)
    ) $charset_collate;");

    update_option('bcl_db_version', BCL_DB_VERSION);
}

// Creates/updates the table on plugin activation, and also picks up schema
// changes for sites where the plugin is already active (no reactivation needed).
function bcl_maybe_upgrade_database() {
    if (get_option('bcl_db_version') !== BCL_DB_VERSION) {
        bcl_create_database_table();
    }
}
add_action('plugins_loaded', 'bcl_maybe_upgrade_database');
