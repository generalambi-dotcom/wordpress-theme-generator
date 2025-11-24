<?php
/**
 * Solo Reports Class
 * Dedicated reports for individual items with cross-report data
 */

if (!defined('ABSPATH')) {
    exit;
}

class Jexi_Pro_Solo_Reports {

    private $data_handler;

    public function __construct() {
        $this->data_handler = new Jexi_Pro_Data_Handler();
    }

    /**
     * Get solo report for a specific page
     */
    public function get_page_report($page_url, $start_date, $end_date) {
        global $wpdb;

        $views_table = Jexi_Pro_Database::get_table('views');
        $sessions_table = Jexi_Pro_Database::get_table('sessions');
        $conversions_table = Jexi_Pro_Database::get_table('conversions');
        $clicks_table = Jexi_Pro_Database::get_table('clicks');

        // Main stats
        $stats = $wpdb->get_row($wpdb->prepare(
            "SELECT
                COUNT(*) as views,
                COUNT(DISTINCT visitor_id) as visitors,
                COUNT(DISTINCT session_id) as sessions,
                AVG(time_on_page) as avg_time,
                SUM(is_entrance) as entrances,
                SUM(is_exit) as exits,
                AVG(scroll_depth) as avg_scroll
            FROM {$views_table}
            WHERE page_url = %s AND created_at BETWEEN %s AND %s",
            $page_url,
            $start_date . ' 00:00:00',
            $end_date . ' 23:59:59'
        ));

        // Referrers for this page
        $referrers = $wpdb->get_results($wpdb->prepare(
            "SELECT
                s.referrer_domain,
                s.referrer_type,
                COUNT(DISTINCT v.visitor_id) as visitors,
                COUNT(*) as views
            FROM {$views_table} v
            JOIN {$sessions_table} s ON v.session_id = s.session_id
            WHERE v.page_url = %s AND v.created_at BETWEEN %s AND %s
            AND s.referrer_domain IS NOT NULL AND s.referrer_domain != ''
            GROUP BY s.referrer_domain
            ORDER BY visitors DESC
            LIMIT 20",
            $page_url,
            $start_date . ' 00:00:00',
            $end_date . ' 23:59:59'
        ));

        // Countries for this page
        $countries = $wpdb->get_results($wpdb->prepare(
            "SELECT
                s.country_name,
                s.country_code,
                COUNT(DISTINCT v.visitor_id) as visitors
            FROM {$views_table} v
            JOIN {$sessions_table} s ON v.session_id = s.session_id
            WHERE v.page_url = %s AND v.created_at BETWEEN %s AND %s
            AND s.country_code IS NOT NULL
            GROUP BY s.country_code
            ORDER BY visitors DESC
            LIMIT 20",
            $page_url,
            $start_date . ' 00:00:00',
            $end_date . ' 23:59:59'
        ));

        // Devices for this page
        $devices = $wpdb->get_results($wpdb->prepare(
            "SELECT
                s.device_type,
                COUNT(DISTINCT v.visitor_id) as visitors
            FROM {$views_table} v
            JOIN {$sessions_table} s ON v.session_id = s.session_id
            WHERE v.page_url = %s AND v.created_at BETWEEN %s AND %s
            GROUP BY s.device_type
            ORDER BY visitors DESC",
            $page_url,
            $start_date . ' 00:00:00',
            $end_date . ' 23:59:59'
        ));

        // Clicks from this page
        $clicks = $wpdb->get_results($wpdb->prepare(
            "SELECT click_url, click_type, COUNT(*) as clicks
            FROM {$clicks_table}
            WHERE page_url = %s AND created_at BETWEEN %s AND %s
            GROUP BY click_url
            ORDER BY clicks DESC
            LIMIT 20",
            $page_url,
            $start_date . ' 00:00:00',
            $end_date . ' 23:59:59'
        ));

        // Conversions from this landing page
        $conversions = $wpdb->get_row($wpdb->prepare(
            "SELECT COUNT(*) as orders, SUM(net_total) as revenue
            FROM {$conversions_table}
            WHERE landing_page = %s AND created_at BETWEEN %s AND %s",
            $page_url,
            $start_date . ' 00:00:00',
            $end_date . ' 23:59:59'
        ));

        // Chart data
        $chart_data = $this->get_chart_data_for_item('page_url', $page_url, $start_date, $end_date);

        return array(
            'stats' => $stats,
            'referrers' => $referrers,
            'countries' => $countries,
            'devices' => $devices,
            'clicks' => $clicks,
            'conversions' => $conversions,
            'chart' => $chart_data
        );
    }

    /**
     * Get solo report for a referrer
     */
    public function get_referrer_report($referrer_domain, $start_date, $end_date) {
        global $wpdb;

        $sessions_table = Jexi_Pro_Database::get_table('sessions');
        $views_table = Jexi_Pro_Database::get_table('views');
        $conversions_table = Jexi_Pro_Database::get_table('conversions');

        // Main stats
        $stats = $wpdb->get_row($wpdb->prepare(
            "SELECT
                COUNT(DISTINCT visitor_id) as visitors,
                COUNT(DISTINCT session_id) as sessions,
                SUM(page_views) as page_views,
                AVG(duration) as avg_duration,
                SUM(is_bounce) / COUNT(*) * 100 as bounce_rate
            FROM {$sessions_table}
            WHERE referrer_domain = %s AND created_at BETWEEN %s AND %s",
            $referrer_domain,
            $start_date . ' 00:00:00',
            $end_date . ' 23:59:59'
        ));

        // Top landing pages from this referrer
        $landing_pages = $wpdb->get_results($wpdb->prepare(
            "SELECT
                landing_page,
                COUNT(DISTINCT visitor_id) as visitors,
                COUNT(*) as sessions
            FROM {$sessions_table}
            WHERE referrer_domain = %s AND created_at BETWEEN %s AND %s
            GROUP BY landing_page
            ORDER BY visitors DESC
            LIMIT 20",
            $referrer_domain,
            $start_date . ' 00:00:00',
            $end_date . ' 23:59:59'
        ));

        // Countries from this referrer
        $countries = $wpdb->get_results($wpdb->prepare(
            "SELECT country_name, country_code, COUNT(DISTINCT visitor_id) as visitors
            FROM {$sessions_table}
            WHERE referrer_domain = %s AND created_at BETWEEN %s AND %s
            AND country_code IS NOT NULL
            GROUP BY country_code
            ORDER BY visitors DESC
            LIMIT 20",
            $referrer_domain,
            $start_date . ' 00:00:00',
            $end_date . ' 23:59:59'
        ));

        // Conversions from this referrer
        $conversions = $wpdb->get_row($wpdb->prepare(
            "SELECT COUNT(*) as orders, SUM(net_total) as revenue, AVG(net_total) as aov
            FROM {$conversions_table}
            WHERE referrer_domain = %s AND created_at BETWEEN %s AND %s",
            $referrer_domain,
            $start_date . ' 00:00:00',
            $end_date . ' 23:59:59'
        ));

        $chart_data = $this->get_chart_data_for_item('referrer_domain', $referrer_domain, $start_date, $end_date);

        return array(
            'stats' => $stats,
            'landing_pages' => $landing_pages,
            'countries' => $countries,
            'conversions' => $conversions,
            'chart' => $chart_data
        );
    }

    /**
     * Get solo report for a country
     */
    public function get_country_report($country_code, $start_date, $end_date) {
        global $wpdb;

        $sessions_table = Jexi_Pro_Database::get_table('sessions');
        $views_table = Jexi_Pro_Database::get_table('views');

        // Main stats
        $stats = $wpdb->get_row($wpdb->prepare(
            "SELECT
                country_name,
                COUNT(DISTINCT visitor_id) as visitors,
                COUNT(DISTINCT session_id) as sessions,
                AVG(duration) as avg_duration,
                SUM(is_bounce) / COUNT(*) * 100 as bounce_rate
            FROM {$sessions_table}
            WHERE country_code = %s AND created_at BETWEEN %s AND %s",
            $country_code,
            $start_date . ' 00:00:00',
            $end_date . ' 23:59:59'
        ));

        // Top pages from this country
        $pages = $wpdb->get_results($wpdb->prepare(
            "SELECT v.page_title, v.page_url, COUNT(*) as views, COUNT(DISTINCT v.visitor_id) as visitors
            FROM {$views_table} v
            JOIN {$sessions_table} s ON v.session_id = s.session_id
            WHERE s.country_code = %s AND v.created_at BETWEEN %s AND %s
            GROUP BY v.page_url
            ORDER BY views DESC
            LIMIT 20",
            $country_code,
            $start_date . ' 00:00:00',
            $end_date . ' 23:59:59'
        ));

        // Referrers from this country
        $referrers = $wpdb->get_results($wpdb->prepare(
            "SELECT referrer_domain, referrer_type, COUNT(DISTINCT visitor_id) as visitors
            FROM {$sessions_table}
            WHERE country_code = %s AND created_at BETWEEN %s AND %s
            AND referrer_domain IS NOT NULL AND referrer_domain != ''
            GROUP BY referrer_domain
            ORDER BY visitors DESC
            LIMIT 20",
            $country_code,
            $start_date . ' 00:00:00',
            $end_date . ' 23:59:59'
        ));

        // Cities in this country
        $cities = $wpdb->get_results($wpdb->prepare(
            "SELECT city, COUNT(DISTINCT visitor_id) as visitors
            FROM {$sessions_table}
            WHERE country_code = %s AND created_at BETWEEN %s AND %s
            AND city IS NOT NULL AND city != ''
            GROUP BY city
            ORDER BY visitors DESC
            LIMIT 20",
            $country_code,
            $start_date . ' 00:00:00',
            $end_date . ' 23:59:59'
        ));

        $chart_data = $this->get_chart_data_for_item('country_code', $country_code, $start_date, $end_date);

        return array(
            'stats' => $stats,
            'pages' => $pages,
            'referrers' => $referrers,
            'cities' => $cities,
            'chart' => $chart_data
        );
    }

    /**
     * Get solo report for a campaign
     */
    public function get_campaign_report($campaign_name, $start_date, $end_date) {
        global $wpdb;

        $sessions_table = Jexi_Pro_Database::get_table('sessions');
        $conversions_table = Jexi_Pro_Database::get_table('conversions');
        $forms_table = Jexi_Pro_Database::get_table('form_submissions');

        // Main stats
        $stats = $wpdb->get_row($wpdb->prepare(
            "SELECT
                COUNT(DISTINCT visitor_id) as visitors,
                COUNT(DISTINCT session_id) as sessions,
                SUM(page_views) as page_views,
                AVG(duration) as avg_duration,
                SUM(is_bounce) / COUNT(*) * 100 as bounce_rate
            FROM {$sessions_table}
            WHERE utm_campaign = %s AND created_at BETWEEN %s AND %s",
            $campaign_name,
            $start_date . ' 00:00:00',
            $end_date . ' 23:59:59'
        ));

        // Landing pages for this campaign
        $landing_pages = $wpdb->get_results($wpdb->prepare(
            "SELECT landing_page, COUNT(DISTINCT visitor_id) as visitors, COUNT(*) as sessions
            FROM {$sessions_table}
            WHERE utm_campaign = %s AND created_at BETWEEN %s AND %s
            GROUP BY landing_page
            ORDER BY visitors DESC
            LIMIT 20",
            $campaign_name,
            $start_date . ' 00:00:00',
            $end_date . ' 23:59:59'
        ));

        // Conversions from this campaign
        $conversions = $wpdb->get_row($wpdb->prepare(
            "SELECT COUNT(*) as orders, SUM(net_total) as revenue, SUM(refund_total) as refunds,
                    AVG(net_total) as aov
            FROM {$conversions_table}
            WHERE utm_campaign = %s AND created_at BETWEEN %s AND %s",
            $campaign_name,
            $start_date . ' 00:00:00',
            $end_date . ' 23:59:59'
        ));

        // Form submissions from this campaign
        $forms = $wpdb->get_results($wpdb->prepare(
            "SELECT form_name, COUNT(*) as submissions
            FROM {$forms_table}
            WHERE utm_campaign = %s AND created_at BETWEEN %s AND %s
            GROUP BY form_name
            ORDER BY submissions DESC",
            $campaign_name,
            $start_date . ' 00:00:00',
            $end_date . ' 23:59:59'
        ));

        $stats->conversion_rate = $stats->sessions > 0 ? round(($conversions->orders / $stats->sessions) * 100, 2) : 0;
        $stats->earnings_per_visitor = $stats->visitors > 0 ? round($conversions->revenue / $stats->visitors, 2) : 0;

        $chart_data = $this->get_chart_data_for_item('utm_campaign', $campaign_name, $start_date, $end_date);

        return array(
            'stats' => $stats,
            'landing_pages' => $landing_pages,
            'conversions' => $conversions,
            'forms' => $forms,
            'chart' => $chart_data
        );
    }

    /**
     * Get chart data for a specific item
     */
    private function get_chart_data_for_item($field, $value, $start_date, $end_date) {
        global $wpdb;
        $sessions_table = Jexi_Pro_Database::get_table('sessions');

        $data = $wpdb->get_results($wpdb->prepare(
            "SELECT DATE(created_at) as date,
                    COUNT(DISTINCT visitor_id) as visitors,
                    COUNT(DISTINCT session_id) as sessions
            FROM {$sessions_table}
            WHERE {$field} = %s AND created_at BETWEEN %s AND %s
            GROUP BY DATE(created_at)
            ORDER BY date ASC",
            $value,
            $start_date . ' 00:00:00',
            $end_date . ' 23:59:59'
        ));

        $labels = array();
        $visitors = array();
        $sessions = array();
        $data_map = array();

        foreach ($data as $row) {
            $data_map[$row->date] = $row;
        }

        $current = new DateTime($start_date);
        $end = new DateTime($end_date);
        $end->modify('+1 day');

        while ($current < $end) {
            $date_key = $current->format('Y-m-d');
            $labels[] = $current->format('M j');
            $visitors[] = isset($data_map[$date_key]) ? intval($data_map[$date_key]->visitors) : 0;
            $sessions[] = isset($data_map[$date_key]) ? intval($data_map[$date_key]->sessions) : 0;
            $current->modify('+1 day');
        }

        return array(
            'labels' => $labels,
            'datasets' => array(
                array('label' => 'Visitors', 'data' => $visitors, 'borderColor' => '#6366f1'),
                array('label' => 'Sessions', 'data' => $sessions, 'borderColor' => '#10b981')
            )
        );
    }

    /**
     * Export solo report as CSV
     */
    public function export_csv($type, $identifier, $start_date, $end_date) {
        switch ($type) {
            case 'page':
                $data = $this->get_page_report($identifier, $start_date, $end_date);
                break;
            case 'referrer':
                $data = $this->get_referrer_report($identifier, $start_date, $end_date);
                break;
            case 'country':
                $data = $this->get_country_report($identifier, $start_date, $end_date);
                break;
            case 'campaign':
                $data = $this->get_campaign_report($identifier, $start_date, $end_date);
                break;
            default:
                return array();
        }

        return $data;
    }
}
