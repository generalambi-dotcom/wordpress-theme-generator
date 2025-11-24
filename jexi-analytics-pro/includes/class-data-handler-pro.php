<?php
/**
 * Pro Data Handler Class
 * Enhanced data retrieval for Pro features
 */

if (!defined('ABSPATH')) {
    exit;
}

class Jexi_Pro_Data_Handler {

    public function get_overview_stats($start_date, $end_date) {
        global $wpdb;

        $sessions_table = Jexi_Pro_Database::get_table('sessions');
        $views_table = Jexi_Pro_Database::get_table('views');

        $current = $wpdb->get_row($wpdb->prepare(
            "SELECT
                COUNT(DISTINCT visitor_id) as visitors,
                COUNT(DISTINCT session_id) as sessions,
                (SELECT COUNT(*) FROM {$views_table} WHERE created_at BETWEEN %s AND %s) as views,
                AVG(duration) as avg_duration,
                SUM(is_bounce) / NULLIF(COUNT(*), 0) * 100 as bounce_rate,
                SUM(page_views) / NULLIF(COUNT(*), 0) as views_per_session
            FROM {$sessions_table}
            WHERE created_at BETWEEN %s AND %s",
            $start_date . ' 00:00:00', $end_date . ' 23:59:59',
            $start_date . ' 00:00:00', $end_date . ' 23:59:59'
        ));

        $days_diff = (strtotime($end_date) - strtotime($start_date)) / 86400 + 1;
        $prev_start = date('Y-m-d', strtotime($start_date . " -{$days_diff} days"));
        $prev_end = date('Y-m-d', strtotime($start_date . ' -1 day'));

        $previous = $wpdb->get_row($wpdb->prepare(
            "SELECT
                COUNT(DISTINCT visitor_id) as visitors,
                COUNT(DISTINCT session_id) as sessions,
                (SELECT COUNT(*) FROM {$views_table} WHERE created_at BETWEEN %s AND %s) as views,
                AVG(duration) as avg_duration,
                SUM(is_bounce) / NULLIF(COUNT(*), 0) * 100 as bounce_rate,
                SUM(page_views) / NULLIF(COUNT(*), 0) as views_per_session
            FROM {$sessions_table}
            WHERE created_at BETWEEN %s AND %s",
            $prev_start . ' 00:00:00', $prev_end . ' 23:59:59',
            $prev_start . ' 00:00:00', $prev_end . ' 23:59:59'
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
                'formatted' => jexi_pro_format_duration($current->avg_duration ?? 0),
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

    public function get_chart_data($start_date, $end_date) {
        global $wpdb;

        $sessions_table = Jexi_Pro_Database::get_table('sessions');
        $views_table = Jexi_Pro_Database::get_table('views');

        $visitors_data = $wpdb->get_results($wpdb->prepare(
            "SELECT DATE(created_at) as date, COUNT(DISTINCT visitor_id) as count
            FROM {$sessions_table}
            WHERE created_at BETWEEN %s AND %s
            GROUP BY DATE(created_at)
            ORDER BY date ASC",
            $start_date . ' 00:00:00', $end_date . ' 23:59:59'
        ));

        $views_data = $wpdb->get_results($wpdb->prepare(
            "SELECT DATE(created_at) as date, COUNT(*) as count
            FROM {$views_table}
            WHERE created_at BETWEEN %s AND %s
            GROUP BY DATE(created_at)
            ORDER BY date ASC",
            $start_date . ' 00:00:00', $end_date . ' 23:59:59'
        ));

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
                array('label' => __('Visitors', 'jexi-analytics-pro'), 'data' => $visitors, 'borderColor' => '#6366f1', 'backgroundColor' => 'rgba(99, 102, 241, 0.1)', 'fill' => true),
                array('label' => __('Views', 'jexi-analytics-pro'), 'data' => $views, 'borderColor' => '#f59e0b', 'backgroundColor' => 'rgba(245, 158, 11, 0.1)', 'fill' => true)
            )
        );
    }

    public function get_top_pages($start_date, $end_date, $limit = 10, $offset = 0) {
        global $wpdb;
        $views_table = Jexi_Pro_Database::get_table('views');

        return $wpdb->get_results($wpdb->prepare(
            "SELECT page_id, page_title, page_url, page_type,
                    COUNT(DISTINCT visitor_id) as visitors,
                    COUNT(*) as views,
                    AVG(time_on_page) as avg_time,
                    SUM(is_entrance) as entrances,
                    SUM(is_exit) as exits
            FROM {$views_table}
            WHERE created_at BETWEEN %s AND %s
            GROUP BY page_url
            ORDER BY views DESC
            LIMIT %d OFFSET %d",
            $start_date . ' 00:00:00', $end_date . ' 23:59:59',
            $limit, $offset
        ));
    }

    public function get_total_pages_count($start_date, $end_date) {
        global $wpdb;
        $views_table = Jexi_Pro_Database::get_table('views');

        return intval($wpdb->get_var($wpdb->prepare(
            "SELECT COUNT(DISTINCT page_url) FROM {$views_table} WHERE created_at BETWEEN %s AND %s",
            $start_date . ' 00:00:00', $end_date . ' 23:59:59'
        )));
    }

    public function get_referrers($start_date, $end_date, $type = 'all', $limit = 10) {
        global $wpdb;
        $sessions_table = Jexi_Pro_Database::get_table('sessions');

        $type_condition = '';
        if ($type !== 'all') {
            $type_condition = $wpdb->prepare(' AND referrer_type = %s', $type);
        }

        return $wpdb->get_results($wpdb->prepare(
            "SELECT referrer_domain, referrer_type,
                    COUNT(DISTINCT visitor_id) as visitors,
                    COUNT(*) as sessions,
                    SUM(page_views) as total_views,
                    AVG(duration) as avg_duration,
                    SUM(is_bounce) / NULLIF(COUNT(*), 0) * 100 as bounce_rate
            FROM {$sessions_table}
            WHERE created_at BETWEEN %s AND %s
            AND referrer_domain IS NOT NULL AND referrer_domain != ''
            {$type_condition}
            GROUP BY referrer_domain
            ORDER BY sessions DESC
            LIMIT %d",
            $start_date . ' 00:00:00', $end_date . ' 23:59:59', $limit
        ));
    }

    public function get_referrers_by_type($start_date, $end_date) {
        global $wpdb;
        $sessions_table = Jexi_Pro_Database::get_table('sessions');

        return $wpdb->get_results($wpdb->prepare(
            "SELECT referrer_type, COUNT(DISTINCT visitor_id) as visitors, COUNT(*) as sessions
            FROM {$sessions_table}
            WHERE created_at BETWEEN %s AND %s
            GROUP BY referrer_type
            ORDER BY sessions DESC",
            $start_date . ' 00:00:00', $end_date . ' 23:59:59'
        ));
    }

    public function get_geographic($start_date, $end_date, $type = 'countries', $limit = 10) {
        global $wpdb;
        $sessions_table = Jexi_Pro_Database::get_table('sessions');

        if ($type === 'cities') {
            return $wpdb->get_results($wpdb->prepare(
                "SELECT city as name, country_code, country_name,
                        COUNT(DISTINCT visitor_id) as visitors,
                        COUNT(*) as sessions, AVG(duration) as avg_duration
                FROM {$sessions_table}
                WHERE created_at BETWEEN %s AND %s AND city IS NOT NULL AND city != ''
                GROUP BY city, country_code
                ORDER BY visitors DESC LIMIT %d",
                $start_date . ' 00:00:00', $end_date . ' 23:59:59', $limit
            ));
        }

        return $wpdb->get_results($wpdb->prepare(
            "SELECT country_name as name, country_code,
                    COUNT(DISTINCT visitor_id) as visitors,
                    COUNT(*) as sessions, AVG(duration) as avg_duration
            FROM {$sessions_table}
            WHERE created_at BETWEEN %s AND %s AND country_code IS NOT NULL AND country_code != ''
            GROUP BY country_code
            ORDER BY visitors DESC LIMIT %d",
            $start_date . ' 00:00:00', $end_date . ' 23:59:59', $limit
        ));
    }

    public function get_devices_by_type($start_date, $end_date) {
        global $wpdb;
        $sessions_table = Jexi_Pro_Database::get_table('sessions');

        $results = $wpdb->get_results($wpdb->prepare(
            "SELECT device_type as name,
                    COUNT(DISTINCT visitor_id) as visitors,
                    COUNT(*) as sessions,
                    AVG(duration) as avg_duration,
                    SUM(is_bounce) / NULLIF(COUNT(*), 0) * 100 as bounce_rate
            FROM {$sessions_table}
            WHERE created_at BETWEEN %s AND %s AND device_type IS NOT NULL
            GROUP BY device_type
            ORDER BY sessions DESC",
            $start_date . ' 00:00:00', $end_date . ' 23:59:59'
        ));

        $total = array_sum(array_column($results, 'sessions'));
        foreach ($results as &$row) {
            $row->percentage = $total > 0 ? round(($row->sessions / $total) * 100, 1) : 0;
        }

        return $results;
    }

    public function get_browsers($start_date, $end_date, $limit = 10) {
        global $wpdb;
        $sessions_table = Jexi_Pro_Database::get_table('sessions');

        $results = $wpdb->get_results($wpdb->prepare(
            "SELECT browser as name,
                    COUNT(DISTINCT visitor_id) as visitors,
                    COUNT(*) as sessions,
                    AVG(duration) as avg_duration,
                    SUM(is_bounce) / NULLIF(COUNT(*), 0) * 100 as bounce_rate
            FROM {$sessions_table}
            WHERE created_at BETWEEN %s AND %s AND browser IS NOT NULL AND browser != ''
            GROUP BY browser
            ORDER BY sessions DESC LIMIT %d",
            $start_date . ' 00:00:00', $end_date . ' 23:59:59', $limit
        ));

        $total = array_sum(array_column($results, 'sessions'));
        foreach ($results as &$row) {
            $row->percentage = $total > 0 ? round(($row->sessions / $total) * 100, 1) : 0;
        }

        return $results;
    }

    public function get_operating_systems($start_date, $end_date, $limit = 10) {
        global $wpdb;
        $sessions_table = Jexi_Pro_Database::get_table('sessions');

        $results = $wpdb->get_results($wpdb->prepare(
            "SELECT os as name,
                    COUNT(DISTINCT visitor_id) as visitors,
                    COUNT(*) as sessions,
                    AVG(duration) as avg_duration,
                    SUM(is_bounce) / NULLIF(COUNT(*), 0) * 100 as bounce_rate
            FROM {$sessions_table}
            WHERE created_at BETWEEN %s AND %s AND os IS NOT NULL AND os != ''
            GROUP BY os
            ORDER BY sessions DESC LIMIT %d",
            $start_date . ' 00:00:00', $end_date . ' 23:59:59', $limit
        ));

        $total = array_sum(array_column($results, 'sessions'));
        foreach ($results as &$row) {
            $row->percentage = $total > 0 ? round(($row->sessions / $total) * 100, 1) : 0;
        }

        return $results;
    }

    private function calculate_change($current, $previous) {
        if ($previous == 0) return $current > 0 ? 100 : 0;
        return round((($current - $previous) / $previous) * 100, 1);
    }
}

/**
 * Global helper function for formatting duration
 */
if (!function_exists('jexi_pro_format_duration')) {
    function jexi_pro_format_duration($seconds) {
        $seconds = intval($seconds);
        if ($seconds < 60) {
            return $seconds . 's';
        } elseif ($seconds < 3600) {
            $minutes = floor($seconds / 60);
            $secs = $seconds % 60;
            return $minutes . 'm ' . $secs . 's';
        } else {
            $hours = floor($seconds / 3600);
            $minutes = floor(($seconds % 3600) / 60);
            return $hours . 'h ' . $minutes . 'm';
        }
    }
}
