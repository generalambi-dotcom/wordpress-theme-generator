<?php
/**
 * Database Class
 * Handles database table creation and management
 */

if (!defined('ABSPATH')) {
    exit;
}

class Jexi_Analytics_Database {

    /**
     * Create all required database tables
     */
    public function create_tables() {
        global $wpdb;
        $charset_collate = $wpdb->get_charset_collate();

        // Sessions table - tracks unique visitor sessions
        $sessions_table = $wpdb->prefix . 'jexi_analytics_sessions';
        $sessions_sql = "CREATE TABLE {$sessions_table} (
            id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
            session_id varchar(64) NOT NULL,
            visitor_id varchar(64) NOT NULL,
            ip_address varchar(45) DEFAULT NULL,
            country_code varchar(2) DEFAULT NULL,
            country_name varchar(100) DEFAULT NULL,
            city varchar(100) DEFAULT NULL,
            region varchar(100) DEFAULT NULL,
            latitude decimal(10,8) DEFAULT NULL,
            longitude decimal(11,8) DEFAULT NULL,
            user_agent text DEFAULT NULL,
            browser varchar(50) DEFAULT NULL,
            browser_version varchar(20) DEFAULT NULL,
            os varchar(50) DEFAULT NULL,
            os_version varchar(20) DEFAULT NULL,
            device_type varchar(20) DEFAULT NULL,
            screen_width int(11) DEFAULT NULL,
            screen_height int(11) DEFAULT NULL,
            referrer_url text DEFAULT NULL,
            referrer_domain varchar(255) DEFAULT NULL,
            referrer_type varchar(50) DEFAULT NULL,
            utm_source varchar(255) DEFAULT NULL,
            utm_medium varchar(255) DEFAULT NULL,
            utm_campaign varchar(255) DEFAULT NULL,
            utm_term varchar(255) DEFAULT NULL,
            utm_content varchar(255) DEFAULT NULL,
            landing_page text DEFAULT NULL,
            duration int(11) DEFAULT 0,
            is_bounce tinyint(1) DEFAULT 1,
            page_views int(11) DEFAULT 1,
            created_at datetime NOT NULL,
            updated_at datetime NOT NULL,
            PRIMARY KEY (id),
            UNIQUE KEY session_id (session_id),
            KEY visitor_id (visitor_id),
            KEY country_code (country_code),
            KEY browser (browser),
            KEY os (os),
            KEY device_type (device_type),
            KEY referrer_type (referrer_type),
            KEY created_at (created_at)
        ) {$charset_collate};";

        // Page views table - tracks individual page views
        $views_table = $wpdb->prefix . 'jexi_analytics_views';
        $views_sql = "CREATE TABLE {$views_table} (
            id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
            session_id varchar(64) NOT NULL,
            visitor_id varchar(64) NOT NULL,
            page_id bigint(20) unsigned DEFAULT NULL,
            page_url text NOT NULL,
            page_title varchar(500) DEFAULT NULL,
            page_type varchar(50) DEFAULT NULL,
            time_on_page int(11) DEFAULT 0,
            scroll_depth int(11) DEFAULT 0,
            exit_page tinyint(1) DEFAULT 0,
            created_at datetime NOT NULL,
            PRIMARY KEY (id),
            KEY session_id (session_id),
            KEY visitor_id (visitor_id),
            KEY page_id (page_id),
            KEY page_type (page_type),
            KEY created_at (created_at)
        ) {$charset_collate};";

        // Events table - tracks custom events and interactions
        $events_table = $wpdb->prefix . 'jexi_analytics_events';
        $events_sql = "CREATE TABLE {$events_table} (
            id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
            session_id varchar(64) NOT NULL,
            visitor_id varchar(64) NOT NULL,
            event_type varchar(50) NOT NULL,
            event_name varchar(100) NOT NULL,
            event_value text DEFAULT NULL,
            page_url text DEFAULT NULL,
            created_at datetime NOT NULL,
            PRIMARY KEY (id),
            KEY session_id (session_id),
            KEY event_type (event_type),
            KEY created_at (created_at)
        ) {$charset_collate};";

        // Daily aggregates table - for faster reporting
        $aggregates_table = $wpdb->prefix . 'jexi_analytics_daily';
        $aggregates_sql = "CREATE TABLE {$aggregates_table} (
            id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
            date_recorded date NOT NULL,
            page_id bigint(20) unsigned DEFAULT NULL,
            page_url varchar(500) DEFAULT NULL,
            page_title varchar(500) DEFAULT NULL,
            visitors int(11) DEFAULT 0,
            page_views int(11) DEFAULT 0,
            sessions int(11) DEFAULT 0,
            total_time int(11) DEFAULT 0,
            bounces int(11) DEFAULT 0,
            PRIMARY KEY (id),
            UNIQUE KEY date_page (date_recorded, page_id),
            KEY date_recorded (date_recorded),
            KEY page_id (page_id)
        ) {$charset_collate};";

        // Referrers aggregates table
        $referrers_table = $wpdb->prefix . 'jexi_analytics_referrers';
        $referrers_sql = "CREATE TABLE {$referrers_table} (
            id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
            date_recorded date NOT NULL,
            referrer_domain varchar(255) DEFAULT NULL,
            referrer_type varchar(50) DEFAULT NULL,
            visitors int(11) DEFAULT 0,
            sessions int(11) DEFAULT 0,
            PRIMARY KEY (id),
            UNIQUE KEY date_referrer (date_recorded, referrer_domain),
            KEY date_recorded (date_recorded),
            KEY referrer_type (referrer_type)
        ) {$charset_collate};";

        require_once(ABSPATH . 'wp-admin/includes/upgrade.php');
        dbDelta($sessions_sql);
        dbDelta($views_sql);
        dbDelta($events_sql);
        dbDelta($aggregates_sql);
        dbDelta($referrers_sql);
    }

    /**
     * Drop all tables (for uninstall)
     */
    public function drop_tables() {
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
    }

    /**
     * Get table name with prefix
     */
    public static function get_table($table) {
        global $wpdb;
        return $wpdb->prefix . 'jexi_analytics_' . $table;
    }
}
