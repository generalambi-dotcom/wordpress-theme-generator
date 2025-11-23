<?php
/**
 * Uninstall Jexi Analytics
 *
 * Removes all plugin data when the plugin is deleted.
 */

// Exit if not called from WordPress
if (!defined('WP_UNINSTALL_PLUGIN')) {
    exit;
}

// Delete options
delete_option('jexi_analytics_options');
delete_option('jexi_analytics_db_version');

// Delete all transients
delete_transient('jexi_analytics_dashboard_data');

// Clear scheduled hooks
wp_clear_scheduled_hook('jexi_analytics_cleanup');

// Drop database tables
global $wpdb;

$tables = array(
    $wpdb->prefix . 'jexi_analytics_sessions',
    $wpdb->prefix . 'jexi_analytics_views',
    $wpdb->prefix . 'jexi_analytics_events',
    $wpdb->prefix . 'jexi_analytics_daily',
    $wpdb->prefix . 'jexi_analytics_referrers'
);

foreach ($tables as $table) {
    $wpdb->query("DROP TABLE IF EXISTS {$table}");
}

// Clear any geo location transients
$wpdb->query("DELETE FROM {$wpdb->options} WHERE option_name LIKE '_transient_jexi_geo_%'");
$wpdb->query("DELETE FROM {$wpdb->options} WHERE option_name LIKE '_transient_timeout_jexi_geo_%'");
