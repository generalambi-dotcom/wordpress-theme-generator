<?php
/**
 * Pro Database Class
 * Creates all database tables for Pro features
 */

if (!defined('ABSPATH')) {
    exit;
}

class Jexi_Pro_Database {

    public function create_tables() {
        global $wpdb;
        $charset_collate = $wpdb->get_charset_collate();

        // Sessions table
        $sessions_table = $wpdb->prefix . 'jexi_pro_sessions';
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
            exit_page text DEFAULT NULL,
            duration int(11) DEFAULT 0,
            is_bounce tinyint(1) DEFAULT 1,
            page_views int(11) DEFAULT 1,
            is_returning tinyint(1) DEFAULT 0,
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
            KEY utm_source (utm_source),
            KEY utm_campaign (utm_campaign),
            KEY created_at (created_at),
            KEY is_returning (is_returning)
        ) {$charset_collate};";

        // Page views table
        $views_table = $wpdb->prefix . 'jexi_pro_views';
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
            is_entrance tinyint(1) DEFAULT 0,
            is_exit tinyint(1) DEFAULT 0,
            created_at datetime NOT NULL,
            PRIMARY KEY (id),
            KEY session_id (session_id),
            KEY visitor_id (visitor_id),
            KEY page_id (page_id),
            KEY page_type (page_type),
            KEY created_at (created_at),
            KEY is_entrance (is_entrance),
            KEY is_exit (is_exit)
        ) {$charset_collate};";

        // Campaigns table (saved campaign URLs)
        $campaigns_table = $wpdb->prefix . 'jexi_pro_campaigns';
        $campaigns_sql = "CREATE TABLE {$campaigns_table} (
            id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
            name varchar(255) NOT NULL,
            destination_url text NOT NULL,
            utm_source varchar(255) DEFAULT NULL,
            utm_medium varchar(255) DEFAULT NULL,
            utm_campaign varchar(255) DEFAULT NULL,
            utm_term varchar(255) DEFAULT NULL,
            utm_content varchar(255) DEFAULT NULL,
            full_url text NOT NULL,
            notes text DEFAULT NULL,
            created_at datetime NOT NULL,
            updated_at datetime NOT NULL,
            PRIMARY KEY (id),
            KEY utm_campaign (utm_campaign),
            KEY utm_source (utm_source)
        ) {$charset_collate};";

        // Click tracking table
        $clicks_table = $wpdb->prefix . 'jexi_pro_clicks';
        $clicks_sql = "CREATE TABLE {$clicks_table} (
            id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
            session_id varchar(64) NOT NULL,
            visitor_id varchar(64) NOT NULL,
            page_url text NOT NULL,
            page_title varchar(500) DEFAULT NULL,
            click_url text NOT NULL,
            click_text varchar(500) DEFAULT NULL,
            click_type varchar(50) DEFAULT NULL,
            pattern_name varchar(100) DEFAULT NULL,
            is_external tinyint(1) DEFAULT 0,
            is_download tinyint(1) DEFAULT 0,
            file_extension varchar(20) DEFAULT NULL,
            created_at datetime NOT NULL,
            PRIMARY KEY (id),
            KEY session_id (session_id),
            KEY click_type (click_type),
            KEY pattern_name (pattern_name),
            KEY created_at (created_at)
        ) {$charset_collate};";

        // Click patterns table
        $patterns_table = $wpdb->prefix . 'jexi_pro_click_patterns';
        $patterns_sql = "CREATE TABLE {$patterns_table} (
            id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
            name varchar(100) NOT NULL,
            pattern_type varchar(50) NOT NULL,
            pattern_value varchar(255) NOT NULL,
            description text DEFAULT NULL,
            is_active tinyint(1) DEFAULT 1,
            created_at datetime NOT NULL,
            PRIMARY KEY (id),
            KEY pattern_type (pattern_type),
            KEY is_active (is_active)
        ) {$charset_collate};";

        // Form submissions table
        $forms_table = $wpdb->prefix . 'jexi_pro_form_submissions';
        $forms_sql = "CREATE TABLE {$forms_table} (
            id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
            session_id varchar(64) NOT NULL,
            visitor_id varchar(64) NOT NULL,
            form_id varchar(100) DEFAULT NULL,
            form_name varchar(255) DEFAULT NULL,
            form_plugin varchar(100) DEFAULT NULL,
            page_url text DEFAULT NULL,
            page_title varchar(500) DEFAULT NULL,
            utm_source varchar(255) DEFAULT NULL,
            utm_medium varchar(255) DEFAULT NULL,
            utm_campaign varchar(255) DEFAULT NULL,
            referrer_domain varchar(255) DEFAULT NULL,
            created_at datetime NOT NULL,
            PRIMARY KEY (id),
            KEY session_id (session_id),
            KEY form_id (form_id),
            KEY form_plugin (form_plugin),
            KEY utm_campaign (utm_campaign),
            KEY created_at (created_at)
        ) {$charset_collate};";

        // eCommerce orders/conversions table
        $conversions_table = $wpdb->prefix . 'jexi_pro_conversions';
        $conversions_sql = "CREATE TABLE {$conversions_table} (
            id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
            session_id varchar(64) DEFAULT NULL,
            visitor_id varchar(64) DEFAULT NULL,
            order_id bigint(20) unsigned DEFAULT NULL,
            order_number varchar(100) DEFAULT NULL,
            platform varchar(50) NOT NULL,
            status varchar(50) DEFAULT NULL,
            currency varchar(10) DEFAULT 'USD',
            gross_total decimal(15,2) DEFAULT 0,
            net_total decimal(15,2) DEFAULT 0,
            tax_total decimal(15,2) DEFAULT 0,
            shipping_total decimal(15,2) DEFAULT 0,
            discount_total decimal(15,2) DEFAULT 0,
            refund_total decimal(15,2) DEFAULT 0,
            items_count int(11) DEFAULT 0,
            landing_page text DEFAULT NULL,
            referrer_url text DEFAULT NULL,
            referrer_domain varchar(255) DEFAULT NULL,
            utm_source varchar(255) DEFAULT NULL,
            utm_medium varchar(255) DEFAULT NULL,
            utm_campaign varchar(255) DEFAULT NULL,
            utm_term varchar(255) DEFAULT NULL,
            utm_content varchar(255) DEFAULT NULL,
            country_code varchar(2) DEFAULT NULL,
            device_type varchar(20) DEFAULT NULL,
            browser varchar(50) DEFAULT NULL,
            customer_journey text DEFAULT NULL,
            created_at datetime NOT NULL,
            updated_at datetime NOT NULL,
            PRIMARY KEY (id),
            KEY session_id (session_id),
            KEY order_id (order_id),
            KEY platform (platform),
            KEY status (status),
            KEY utm_campaign (utm_campaign),
            KEY referrer_domain (referrer_domain),
            KEY created_at (created_at)
        ) {$charset_collate};";

        // Email reports schedule table
        $email_schedules_table = $wpdb->prefix . 'jexi_pro_email_schedules';
        $email_schedules_sql = "CREATE TABLE {$email_schedules_table} (
            id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
            name varchar(255) NOT NULL,
            recipients text NOT NULL,
            frequency varchar(20) NOT NULL DEFAULT 'weekly',
            day_of_week varchar(20) DEFAULT 'monday',
            day_of_month int(11) DEFAULT 1,
            send_time varchar(10) DEFAULT '09:00',
            color_scheme varchar(20) DEFAULT '#6366f1',
            modules text DEFAULT NULL,
            is_active tinyint(1) DEFAULT 1,
            last_sent datetime DEFAULT NULL,
            created_at datetime NOT NULL,
            PRIMARY KEY (id),
            KEY is_active (is_active)
        ) {$charset_collate};";

        // Custom reports/saved views table
        $reports_table = $wpdb->prefix . 'jexi_pro_saved_reports';
        $reports_sql = "CREATE TABLE {$reports_table} (
            id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
            name varchar(255) NOT NULL,
            report_type varchar(50) NOT NULL,
            filters text DEFAULT NULL,
            columns text DEFAULT NULL,
            sort_by varchar(100) DEFAULT NULL,
            sort_order varchar(10) DEFAULT 'desc',
            is_default tinyint(1) DEFAULT 0,
            created_at datetime NOT NULL,
            updated_at datetime NOT NULL,
            PRIMARY KEY (id),
            KEY report_type (report_type),
            KEY is_default (is_default)
        ) {$charset_collate};";

        // Overview dashboard modules table
        $overview_table = $wpdb->prefix . 'jexi_pro_overview_modules';
        $overview_sql = "CREATE TABLE {$overview_table} (
            id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
            module_type varchar(50) NOT NULL,
            title varchar(255) DEFAULT NULL,
            report_source varchar(100) DEFAULT NULL,
            metrics text DEFAULT NULL,
            filters text DEFAULT NULL,
            sort_by varchar(100) DEFAULT NULL,
            position int(11) DEFAULT 0,
            width varchar(20) DEFAULT 'normal',
            is_active tinyint(1) DEFAULT 1,
            created_at datetime NOT NULL,
            PRIMARY KEY (id),
            KEY module_type (module_type),
            KEY position (position),
            KEY is_active (is_active)
        ) {$charset_collate};";

        // Google Search Console data cache
        $gsc_table = $wpdb->prefix . 'jexi_pro_gsc_data';
        $gsc_sql = "CREATE TABLE {$gsc_table} (
            id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
            date_recorded date NOT NULL,
            page_url text NOT NULL,
            query varchar(500) DEFAULT NULL,
            clicks int(11) DEFAULT 0,
            impressions int(11) DEFAULT 0,
            ctr decimal(5,2) DEFAULT 0,
            position decimal(5,2) DEFAULT 0,
            country varchar(2) DEFAULT NULL,
            device varchar(20) DEFAULT NULL,
            created_at datetime NOT NULL,
            PRIMARY KEY (id),
            KEY date_recorded (date_recorded),
            KEY query (query(191))
        ) {$charset_collate};";

        require_once(ABSPATH . 'wp-admin/includes/upgrade.php');
        dbDelta($sessions_sql);
        dbDelta($views_sql);
        dbDelta($campaigns_sql);
        dbDelta($clicks_sql);
        dbDelta($patterns_sql);
        dbDelta($forms_sql);
        dbDelta($conversions_sql);
        dbDelta($email_schedules_sql);
        dbDelta($reports_sql);
        dbDelta($overview_sql);
        dbDelta($gsc_sql);

        // Insert default click patterns
        $this->insert_default_patterns();
        $this->insert_default_overview_modules();
    }

    private function insert_default_patterns() {
        global $wpdb;
        $table = $wpdb->prefix . 'jexi_pro_click_patterns';

        $exists = $wpdb->get_var("SELECT COUNT(*) FROM {$table}");
        if ($exists > 0) return;

        $defaults = array(
            array('External Links', 'external', '*', 'Track all clicks to external websites'),
            array('PDF Downloads', 'extension', 'pdf', 'Track PDF file downloads'),
            array('ZIP Downloads', 'extension', 'zip', 'Track ZIP file downloads'),
            array('Email Links', 'protocol', 'mailto:', 'Track clicks on email links'),
            array('Phone Links', 'protocol', 'tel:', 'Track clicks on phone number links'),
            array('SMS Links', 'protocol', 'sms:', 'Track clicks on SMS links')
        );

        foreach ($defaults as $pattern) {
            $wpdb->insert($table, array(
                'name' => $pattern[0],
                'pattern_type' => $pattern[1],
                'pattern_value' => $pattern[2],
                'description' => $pattern[3],
                'is_active' => 1,
                'created_at' => current_time('mysql')
            ));
        }
    }

    private function insert_default_overview_modules() {
        global $wpdb;
        $table = $wpdb->prefix . 'jexi_pro_overview_modules';

        $exists = $wpdb->get_var("SELECT COUNT(*) FROM {$table}");
        if ($exists > 0) return;

        $defaults = array(
            array('quick_stats', 'Quick Stats', 0, 'wide'),
            array('line_chart', 'Visitors & Views', 1, 'wide'),
            array('top_10_list', 'Top Pages', 2, 'normal'),
            array('top_10_list', 'Top Referrers', 3, 'normal'),
            array('pie_chart', 'New vs Returning', 4, 'normal'),
            array('top_10_list', 'Top Countries', 5, 'normal'),
            array('world_map', 'Geographic Distribution', 6, 'wide'),
            array('top_10_list', 'Top Campaigns', 7, 'normal'),
            array('busiest_time', 'Busiest Time of Day', 8, 'normal'),
            array('recent_views', 'Recent Activity', 9, 'normal')
        );

        foreach ($defaults as $i => $module) {
            $wpdb->insert($table, array(
                'module_type' => $module[0],
                'title' => $module[1],
                'position' => $module[2],
                'width' => $module[3],
                'is_active' => 1,
                'created_at' => current_time('mysql')
            ));
        }
    }

    public static function get_table($table) {
        global $wpdb;
        return $wpdb->prefix . 'jexi_pro_' . $table;
    }
}
