<?php
/**
 * Data Handler Class
 * Retrieves and processes analytics data for dashboard display
 */

if (!defined('ABSPATH')) {
    exit;
}

class Jexi_Analytics_Data_Handler {

    /**
     * Get overview statistics
     */
    public function get_overview_stats($start_date, $end_date) {
        global $wpdb;

        $sessions_table = Jexi_Analytics_Database::get_table('sessions');
        $views_table = Jexi_Analytics_Database::get_table('views');

        // Current period stats
        $current = $wpdb->get_row($wpdb->prepare(
            "SELECT
                COUNT(DISTINCT visitor_id) as visitors,
                COUNT(DISTINCT session_id) as sessions,
                (SELECT COUNT(*) FROM {$views_table} WHERE created_at BETWEEN %s AND %s) as views,
                AVG(duration) as avg_duration,
                SUM(is_bounce) / COUNT(*) * 100 as bounce_rate,
                SUM(page_views) / COUNT(*) as views_per_session
            FROM {$sessions_table}
            WHERE created_at BETWEEN %s AND %s",
            $start_date . ' 00:00:00',
            $end_date . ' 23:59:59',
            $start_date . ' 00:00:00',
            $end_date . ' 23:59:59'
        ));

        // Calculate previous period for comparison
        $days_diff = (strtotime($end_date) - strtotime($start_date)) / 86400 + 1;
        $prev_start = date('Y-m-d', strtotime($start_date . " -{$days_diff} days"));
        $prev_end = date('Y-m-d', strtotime($start_date . ' -1 day'));

        $previous = $wpdb->get_row($wpdb->prepare(
            "SELECT
                COUNT(DISTINCT visitor_id) as visitors,
                COUNT(DISTINCT session_id) as sessions,
                (SELECT COUNT(*) FROM {$views_table} WHERE created_at BETWEEN %s AND %s) as views,
                AVG(duration) as avg_duration,
                SUM(is_bounce) / COUNT(*) * 100 as bounce_rate,
                SUM(page_views) / COUNT(*) as views_per_session
            FROM {$sessions_table}
            WHERE created_at BETWEEN %s AND %s",
            $prev_start . ' 00:00:00',
            $prev_end . ' 23:59:59',
            $prev_start . ' 00:00:00',
            $prev_end . ' 23:59:59'
        ));

        return array(
            'visitors' => array(
                'value' => intval($current->visitors ?? 0),
                'change' => $this->calculate_change($current->visitors ?? 0, $previous->visitors ?? 0)
            ),
            'views' => array(
                'value' => intval($current->views ?? 0),
                'change' => $this->calculate_change($current->views ?? 0, $previous->views ?? 0)
            ),
            'sessions' => array(
                'value' => intval($current->sessions ?? 0),
                'change' => $this->calculate_change($current->sessions ?? 0, $previous->sessions ?? 0)
            ),
            'avg_duration' => array(
                'value' => intval($current->avg_duration ?? 0),
                'formatted' => $this->format_duration($current->avg_duration ?? 0),
                'change' => $this->calculate_change($current->avg_duration ?? 0, $previous->avg_duration ?? 0)
            ),
            'bounce_rate' => array(
                'value' => round($current->bounce_rate ?? 0, 1),
                'change' => $this->calculate_change($current->bounce_rate ?? 0, $previous->bounce_rate ?? 0)
            ),
            'views_per_session' => array(
                'value' => round($current->views_per_session ?? 0, 2),
                'change' => $this->calculate_change($current->views_per_session ?? 0, $previous->views_per_session ?? 0)
            )
        );
    }

    /**
     * Get chart data for visitors and views over time
     */
    public function get_chart_data($start_date, $end_date, $interval = 'daily') {
        global $wpdb;

        $sessions_table = Jexi_Analytics_Database::get_table('sessions');
        $views_table = Jexi_Analytics_Database::get_table('views');

        if ($interval === 'hourly') {
            $date_format = '%Y-%m-%d %H:00:00';
            $group_by = 'DATE_FORMAT(created_at, "%Y-%m-%d %H:00:00")';
        } else {
            $date_format = '%Y-%m-%d';
            $group_by = 'DATE(created_at)';
        }

        // Get visitors per day
        $visitors_data = $wpdb->get_results($wpdb->prepare(
            "SELECT
                DATE_FORMAT(created_at, %s) as date,
                COUNT(DISTINCT visitor_id) as count
            FROM {$sessions_table}
            WHERE created_at BETWEEN %s AND %s
            GROUP BY {$group_by}
            ORDER BY date ASC",
            $date_format,
            $start_date . ' 00:00:00',
            $end_date . ' 23:59:59'
        ));

        // Get views per day
        $views_data = $wpdb->get_results($wpdb->prepare(
            "SELECT
                DATE_FORMAT(created_at, %s) as date,
                COUNT(*) as count
            FROM {$views_table}
            WHERE created_at BETWEEN %s AND %s
            GROUP BY {$group_by}
            ORDER BY date ASC",
            $date_format,
            $start_date . ' 00:00:00',
            $end_date . ' 23:59:59'
        ));

        // Fill in missing dates
        $labels = array();
        $visitors = array();
        $views = array();

        $visitors_map = array();
        foreach ($visitors_data as $row) {
            $visitors_map[$row->date] = intval($row->count);
        }

        $views_map = array();
        foreach ($views_data as $row) {
            $views_map[$row->date] = intval($row->count);
        }

        $current = new DateTime($start_date);
        $end = new DateTime($end_date);
        $end->modify('+1 day');

        while ($current < $end) {
            $date_key = $current->format('Y-m-d');
            $labels[] = $current->format('M j');
            $visitors[] = $visitors_map[$date_key] ?? 0;
            $views[] = $views_map[$date_key] ?? 0;
            $current->modify('+1 day');
        }

        return array(
            'labels' => $labels,
            'datasets' => array(
                array(
                    'label' => __('Visitors', 'jexi-analytics'),
                    'data' => $visitors,
                    'borderColor' => '#6366f1',
                    'backgroundColor' => 'rgba(99, 102, 241, 0.1)',
                    'fill' => true
                ),
                array(
                    'label' => __('Views', 'jexi-analytics'),
                    'data' => $views,
                    'borderColor' => '#f59e0b',
                    'backgroundColor' => 'rgba(245, 158, 11, 0.1)',
                    'fill' => true
                )
            )
        );
    }

    /**
     * Get top pages
     */
    public function get_top_pages($start_date, $end_date, $limit = 10, $offset = 0) {
        global $wpdb;

        $views_table = Jexi_Analytics_Database::get_table('views');
        $sessions_table = Jexi_Analytics_Database::get_table('sessions');

        $results = $wpdb->get_results($wpdb->prepare(
            "SELECT
                v.page_id,
                v.page_title,
                v.page_url,
                v.page_type,
                COUNT(DISTINCT v.visitor_id) as visitors,
                COUNT(*) as views,
                AVG(v.time_on_page) as avg_time,
                (
                    SELECT SUM(s.is_bounce)
                    FROM {$sessions_table} s
                    WHERE s.landing_page = v.page_url
                    AND s.created_at BETWEEN %s AND %s
                ) / NULLIF((
                    SELECT COUNT(*)
                    FROM {$sessions_table} s2
                    WHERE s2.landing_page = v.page_url
                    AND s2.created_at BETWEEN %s AND %s
                ), 0) * 100 as bounce_rate
            FROM {$views_table} v
            WHERE v.created_at BETWEEN %s AND %s
            GROUP BY v.page_url
            ORDER BY views DESC
            LIMIT %d OFFSET %d",
            $start_date . ' 00:00:00',
            $end_date . ' 23:59:59',
            $start_date . ' 00:00:00',
            $end_date . ' 23:59:59',
            $start_date . ' 00:00:00',
            $end_date . ' 23:59:59',
            $limit,
            $offset
        ));

        $total = $wpdb->get_var($wpdb->prepare(
            "SELECT COUNT(DISTINCT page_url)
            FROM {$views_table}
            WHERE created_at BETWEEN %s AND %s",
            $start_date . ' 00:00:00',
            $end_date . ' 23:59:59'
        ));

        return array(
            'data' => $results,
            'total' => intval($total)
        );
    }

    /**
     * Get referrers data
     */
    public function get_referrers($start_date, $end_date, $type = 'all', $limit = 10) {
        global $wpdb;

        $sessions_table = Jexi_Analytics_Database::get_table('sessions');

        $type_condition = '';
        if ($type !== 'all') {
            $type_condition = $wpdb->prepare(' AND referrer_type = %s', $type);
        }

        $results = $wpdb->get_results($wpdb->prepare(
            "SELECT
                referrer_domain,
                referrer_type,
                COUNT(DISTINCT visitor_id) as visitors,
                COUNT(*) as sessions,
                SUM(page_views) as total_views,
                AVG(duration) as avg_duration,
                SUM(is_bounce) / COUNT(*) * 100 as bounce_rate
            FROM {$sessions_table}
            WHERE created_at BETWEEN %s AND %s
            AND referrer_domain IS NOT NULL
            AND referrer_domain != ''
            AND referrer_type != 'internal'
            {$type_condition}
            GROUP BY referrer_domain
            ORDER BY sessions DESC
            LIMIT %d",
            $start_date . ' 00:00:00',
            $end_date . ' 23:59:59',
            $limit
        ));

        // Group by type for summary
        $by_type = $wpdb->get_results($wpdb->prepare(
            "SELECT
                referrer_type,
                COUNT(DISTINCT visitor_id) as visitors,
                COUNT(*) as sessions
            FROM {$sessions_table}
            WHERE created_at BETWEEN %s AND %s
            AND referrer_type != 'internal'
            GROUP BY referrer_type
            ORDER BY sessions DESC",
            $start_date . ' 00:00:00',
            $end_date . ' 23:59:59'
        ));

        return array(
            'referrers' => $results,
            'by_type' => $by_type
        );
    }

    /**
     * Get geographic data
     */
    public function get_geographic($start_date, $end_date, $type = 'countries', $limit = 10) {
        global $wpdb;

        $sessions_table = Jexi_Analytics_Database::get_table('sessions');

        if ($type === 'cities') {
            $results = $wpdb->get_results($wpdb->prepare(
                "SELECT
                    city as name,
                    country_code,
                    country_name,
                    COUNT(DISTINCT visitor_id) as visitors,
                    COUNT(*) as sessions,
                    AVG(duration) as avg_duration
                FROM {$sessions_table}
                WHERE created_at BETWEEN %s AND %s
                AND city IS NOT NULL AND city != ''
                GROUP BY city, country_code
                ORDER BY visitors DESC
                LIMIT %d",
                $start_date . ' 00:00:00',
                $end_date . ' 23:59:59',
                $limit
            ));
        } else {
            $results = $wpdb->get_results($wpdb->prepare(
                "SELECT
                    country_name as name,
                    country_code,
                    COUNT(DISTINCT visitor_id) as visitors,
                    COUNT(*) as sessions,
                    AVG(duration) as avg_duration
                FROM {$sessions_table}
                WHERE created_at BETWEEN %s AND %s
                AND country_code IS NOT NULL AND country_code != ''
                GROUP BY country_code
                ORDER BY visitors DESC
                LIMIT %d",
                $start_date . ' 00:00:00',
                $end_date . ' 23:59:59',
                $limit
            ));
        }

        return $results;
    }

    /**
     * Get device data
     */
    public function get_devices($start_date, $end_date, $type = 'browsers', $limit = 10) {
        global $wpdb;

        $sessions_table = Jexi_Analytics_Database::get_table('sessions');

        $group_field = $type === 'browsers' ? 'browser' : ($type === 'os' ? 'os' : 'device_type');

        $results = $wpdb->get_results($wpdb->prepare(
            "SELECT
                {$group_field} as name,
                COUNT(DISTINCT visitor_id) as visitors,
                COUNT(*) as sessions,
                AVG(duration) as avg_duration,
                SUM(is_bounce) / COUNT(*) * 100 as bounce_rate
            FROM {$sessions_table}
            WHERE created_at BETWEEN %s AND %s
            AND {$group_field} IS NOT NULL AND {$group_field} != ''
            GROUP BY {$group_field}
            ORDER BY sessions DESC
            LIMIT %d",
            $start_date . ' 00:00:00',
            $end_date . ' 23:59:59',
            $limit
        ));

        // Get totals for percentage calculation
        $total = $wpdb->get_var($wpdb->prepare(
            "SELECT COUNT(*) FROM {$sessions_table}
            WHERE created_at BETWEEN %s AND %s",
            $start_date . ' 00:00:00',
            $end_date . ' 23:59:59'
        ));

        foreach ($results as &$row) {
            $row->percentage = $total > 0 ? round(($row->sessions / $total) * 100, 1) : 0;
        }

        return $results;
    }

    /**
     * Get real-time data (last 30 minutes)
     */
    public function get_realtime_data() {
        global $wpdb;

        $sessions_table = Jexi_Analytics_Database::get_table('sessions');
        $views_table = Jexi_Analytics_Database::get_table('views');

        $thirty_min_ago = date('Y-m-d H:i:s', strtotime('-30 minutes'));
        $five_min_ago = date('Y-m-d H:i:s', strtotime('-5 minutes'));

        // Active visitors (updated in last 5 minutes)
        $active_visitors = $wpdb->get_var($wpdb->prepare(
            "SELECT COUNT(DISTINCT visitor_id)
            FROM {$sessions_table}
            WHERE updated_at >= %s",
            $five_min_ago
        ));

        // Views in last 30 minutes
        $recent_views = $wpdb->get_results($wpdb->prepare(
            "SELECT
                page_title,
                page_url,
                created_at
            FROM {$views_table}
            WHERE created_at >= %s
            ORDER BY created_at DESC
            LIMIT 20",
            $thirty_min_ago
        ));

        // Views per minute for last 30 minutes
        $views_per_minute = $wpdb->get_results($wpdb->prepare(
            "SELECT
                DATE_FORMAT(created_at, '%%H:%%i') as minute,
                COUNT(*) as count
            FROM {$views_table}
            WHERE created_at >= %s
            GROUP BY DATE_FORMAT(created_at, '%%Y-%%m-%%d %%H:%%i')
            ORDER BY minute ASC",
            $thirty_min_ago
        ));

        return array(
            'active_visitors' => intval($active_visitors),
            'recent_views' => $recent_views,
            'views_per_minute' => $views_per_minute
        );
    }

    /**
     * Calculate percentage change between two values
     */
    private function calculate_change($current, $previous) {
        if ($previous == 0) {
            return $current > 0 ? 100 : 0;
        }
        return round((($current - $previous) / $previous) * 100, 1);
    }

    /**
     * Format duration in seconds to human readable
     */
    private function format_duration($seconds) {
        $seconds = intval($seconds);
        if ($seconds < 60) {
            return '0:' . str_pad($seconds, 2, '0', STR_PAD_LEFT);
        }
        $minutes = floor($seconds / 60);
        $remaining_seconds = $seconds % 60;
        return $minutes . ':' . str_pad($remaining_seconds, 2, '0', STR_PAD_LEFT);
    }

    /**
     * Export data to CSV
     */
    public function export_csv($start_date, $end_date, $type = 'pages') {
        $data = array();
        $headers = array();

        switch ($type) {
            case 'pages':
                $result = $this->get_top_pages($start_date, $end_date, 1000, 0);
                $headers = array('Page Title', 'URL', 'Visitors', 'Views', 'Avg Time', 'Bounce Rate');
                foreach ($result['data'] as $row) {
                    $data[] = array(
                        $row->page_title,
                        $row->page_url,
                        $row->visitors,
                        $row->views,
                        $this->format_duration($row->avg_time ?? 0),
                        round($row->bounce_rate ?? 0, 1) . '%'
                    );
                }
                break;

            case 'referrers':
                $result = $this->get_referrers($start_date, $end_date, 'all', 1000);
                $headers = array('Domain', 'Type', 'Visitors', 'Sessions', 'Views', 'Bounce Rate');
                foreach ($result['referrers'] as $row) {
                    $data[] = array(
                        $row->referrer_domain,
                        $row->referrer_type,
                        $row->visitors,
                        $row->sessions,
                        $row->total_views,
                        round($row->bounce_rate ?? 0, 1) . '%'
                    );
                }
                break;

            case 'countries':
                $result = $this->get_geographic($start_date, $end_date, 'countries', 1000);
                $headers = array('Country', 'Code', 'Visitors', 'Sessions', 'Avg Duration');
                foreach ($result as $row) {
                    $data[] = array(
                        $row->name,
                        $row->country_code,
                        $row->visitors,
                        $row->sessions,
                        $this->format_duration($row->avg_duration ?? 0)
                    );
                }
                break;
        }

        return array('headers' => $headers, 'data' => $data);
    }
}
