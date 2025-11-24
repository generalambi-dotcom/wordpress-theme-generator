<?php
/**
 * Real-Time Analytics Pro Class
 * Enhanced real-time tracking with active pages, traffic spikes, and live charts
 */

if (!defined('ABSPATH')) {
    exit;
}

class Jexi_Pro_Realtime {

    /**
     * Get active visitors (last 5 minutes)
     */
    public function get_active_visitors() {
        global $wpdb;
        $sessions_table = Jexi_Pro_Database::get_table('sessions');

        $five_min_ago = date('Y-m-d H:i:s', strtotime('-5 minutes'));

        return $wpdb->get_var($wpdb->prepare(
            "SELECT COUNT(DISTINCT visitor_id)
            FROM {$sessions_table}
            WHERE updated_at >= %s",
            $five_min_ago
        ));
    }

    /**
     * Get active pages being viewed
     */
    public function get_active_pages() {
        global $wpdb;
        $views_table = Jexi_Pro_Database::get_table('views');

        $five_min_ago = date('Y-m-d H:i:s', strtotime('-5 minutes'));

        return $wpdb->get_results($wpdb->prepare(
            "SELECT page_title, page_url, COUNT(*) as views,
                    COUNT(DISTINCT visitor_id) as visitors
            FROM {$views_table}
            WHERE created_at >= %s
            GROUP BY page_url
            ORDER BY views DESC
            LIMIT 20",
            $five_min_ago
        ));
    }

    /**
     * Get recent views with details
     */
    public function get_recent_views($minutes = 30, $limit = 50) {
        global $wpdb;
        $views_table = Jexi_Pro_Database::get_table('views');
        $sessions_table = Jexi_Pro_Database::get_table('sessions');

        $cutoff = date('Y-m-d H:i:s', strtotime("-{$minutes} minutes"));

        return $wpdb->get_results($wpdb->prepare(
            "SELECT v.page_title, v.page_url, v.created_at,
                    s.country_code, s.country_name, s.city,
                    s.device_type, s.browser, s.os,
                    s.referrer_domain, s.utm_campaign
            FROM {$views_table} v
            LEFT JOIN {$sessions_table} s ON v.session_id = s.session_id
            WHERE v.created_at >= %s
            ORDER BY v.created_at DESC
            LIMIT %d",
            $cutoff,
            $limit
        ));
    }

    /**
     * Get views per minute (last 5 minutes)
     */
    public function get_views_per_minute_5() {
        global $wpdb;
        $views_table = Jexi_Pro_Database::get_table('views');

        $five_min_ago = date('Y-m-d H:i:s', strtotime('-5 minutes'));

        return $wpdb->get_results($wpdb->prepare(
            "SELECT DATE_FORMAT(created_at, '%%H:%%i') as minute, COUNT(*) as count
            FROM {$views_table}
            WHERE created_at >= %s
            GROUP BY DATE_FORMAT(created_at, '%%Y-%%m-%%d %%H:%%i')
            ORDER BY minute ASC",
            $five_min_ago
        ));
    }

    /**
     * Get views per minute (last 30 minutes)
     */
    public function get_views_per_minute_30() {
        global $wpdb;
        $views_table = Jexi_Pro_Database::get_table('views');

        $thirty_min_ago = date('Y-m-d H:i:s', strtotime('-30 minutes'));

        return $wpdb->get_results($wpdb->prepare(
            "SELECT DATE_FORMAT(created_at, '%%H:%%i') as minute, COUNT(*) as count
            FROM {$views_table}
            WHERE created_at >= %s
            GROUP BY DATE_FORMAT(created_at, '%%Y-%%m-%%d %%H:%%i')
            ORDER BY minute ASC",
            $thirty_min_ago
        ));
    }

    /**
     * Get traffic spike analysis
     */
    public function get_spike_analysis() {
        global $wpdb;
        $sessions_table = Jexi_Pro_Database::get_table('sessions');
        $views_table = Jexi_Pro_Database::get_table('views');

        $thirty_min_ago = date('Y-m-d H:i:s', strtotime('-30 minutes'));

        // Top pages during spike
        $top_pages = $wpdb->get_results($wpdb->prepare(
            "SELECT page_title, page_url, COUNT(*) as views
            FROM {$views_table}
            WHERE created_at >= %s
            GROUP BY page_url
            ORDER BY views DESC
            LIMIT 10",
            $thirty_min_ago
        ));

        // Top referrers during spike
        $top_referrers = $wpdb->get_results($wpdb->prepare(
            "SELECT referrer_domain, referrer_type, COUNT(*) as sessions
            FROM {$sessions_table}
            WHERE created_at >= %s AND referrer_domain IS NOT NULL AND referrer_domain != ''
            GROUP BY referrer_domain
            ORDER BY sessions DESC
            LIMIT 10",
            $thirty_min_ago
        ));

        // Countries during spike
        $countries = $wpdb->get_results($wpdb->prepare(
            "SELECT country_name, country_code, COUNT(DISTINCT visitor_id) as visitors
            FROM {$sessions_table}
            WHERE created_at >= %s AND country_code IS NOT NULL
            GROUP BY country_code
            ORDER BY visitors DESC
            LIMIT 10",
            $thirty_min_ago
        ));

        // Campaigns during spike
        $campaigns = $wpdb->get_results($wpdb->prepare(
            "SELECT utm_campaign, utm_source, COUNT(*) as sessions
            FROM {$sessions_table}
            WHERE created_at >= %s AND utm_campaign IS NOT NULL AND utm_campaign != ''
            GROUP BY utm_campaign
            ORDER BY sessions DESC
            LIMIT 10",
            $thirty_min_ago
        ));

        // Devices during spike
        $devices = $wpdb->get_results($wpdb->prepare(
            "SELECT device_type, COUNT(*) as sessions
            FROM {$sessions_table}
            WHERE created_at >= %s
            GROUP BY device_type
            ORDER BY sessions DESC",
            $thirty_min_ago
        ));

        return array(
            'top_pages' => $top_pages,
            'top_referrers' => $top_referrers,
            'countries' => $countries,
            'campaigns' => $campaigns,
            'devices' => $devices
        );
    }

    /**
     * Get all realtime data
     */
    public function get_all_data() {
        return array(
            'active_visitors' => $this->get_active_visitors(),
            'active_pages' => $this->get_active_pages(),
            'recent_views' => $this->get_recent_views(30, 20),
            'views_5min' => $this->get_views_per_minute_5(),
            'views_30min' => $this->get_views_per_minute_30(),
            'spike_analysis' => $this->get_spike_analysis(),
            'timestamp' => current_time('mysql')
        );
    }

    /**
     * Check for traffic spike
     */
    public function is_traffic_spike() {
        global $wpdb;
        $views_table = Jexi_Pro_Database::get_table('views');

        // Compare last 5 minutes to previous hour average
        $five_min = date('Y-m-d H:i:s', strtotime('-5 minutes'));
        $one_hour = date('Y-m-d H:i:s', strtotime('-1 hour'));

        $recent = $wpdb->get_var($wpdb->prepare(
            "SELECT COUNT(*) FROM {$views_table} WHERE created_at >= %s",
            $five_min
        ));

        $hour_total = $wpdb->get_var($wpdb->prepare(
            "SELECT COUNT(*) FROM {$views_table}
            WHERE created_at >= %s AND created_at < %s",
            $one_hour,
            $five_min
        ));

        $hour_avg_per_5min = $hour_total / 11; // 55 minutes / 5 minute intervals

        // Spike if current is 3x the average
        return $recent > ($hour_avg_per_5min * 3) && $recent > 10;
    }

    /**
     * Get real-time conversions
     */
    public function get_recent_conversions($minutes = 30) {
        global $wpdb;
        $conversions_table = Jexi_Pro_Database::get_table('conversions');

        $cutoff = date('Y-m-d H:i:s', strtotime("-{$minutes} minutes"));

        return $wpdb->get_results($wpdb->prepare(
            "SELECT order_number, platform, net_total, currency,
                    landing_page, referrer_domain, utm_campaign, created_at
            FROM {$conversions_table}
            WHERE created_at >= %s
            ORDER BY created_at DESC
            LIMIT 20",
            $cutoff
        ));
    }

    /**
     * Get real-time form submissions
     */
    public function get_recent_form_submissions($minutes = 30) {
        global $wpdb;
        $forms_table = Jexi_Pro_Database::get_table('form_submissions');

        $cutoff = date('Y-m-d H:i:s', strtotime("-{$minutes} minutes"));

        return $wpdb->get_results($wpdb->prepare(
            "SELECT form_name, page_url, utm_campaign, created_at
            FROM {$forms_table}
            WHERE created_at >= %s
            ORDER BY created_at DESC
            LIMIT 20",
            $cutoff
        ));
    }
}
