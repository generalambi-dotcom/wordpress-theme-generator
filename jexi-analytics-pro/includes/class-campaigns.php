<?php
/**
 * Campaigns Class
 * Campaign tracking and URL management with UTM parameters
 */

if (!defined('ABSPATH')) {
    exit;
}

class Jexi_Pro_Campaigns {

    /**
     * Get campaign data for reporting
     */
    public function get_campaigns_report($start_date, $end_date, $filters = array(), $limit = 50) {
        global $wpdb;

        $sessions_table = Jexi_Pro_Database::get_table('sessions');
        $conversions_table = Jexi_Pro_Database::get_table('conversions');
        $forms_table = Jexi_Pro_Database::get_table('form_submissions');

        $where = "WHERE s.created_at BETWEEN %s AND %s AND (s.utm_source != '' OR s.utm_campaign != '')";
        $params = array($start_date . ' 00:00:00', $end_date . ' 23:59:59');

        // Apply filters
        if (!empty($filters['utm_source'])) {
            $where .= " AND s.utm_source = %s";
            $params[] = $filters['utm_source'];
        }
        if (!empty($filters['utm_medium'])) {
            $where .= " AND s.utm_medium = %s";
            $params[] = $filters['utm_medium'];
        }
        if (!empty($filters['utm_campaign'])) {
            $where .= " AND s.utm_campaign = %s";
            $params[] = $filters['utm_campaign'];
        }

        $group_by = isset($filters['group_by']) ? $filters['group_by'] : 'campaign';

        $group_field = 'utm_campaign';
        if ($group_by === 'source') $group_field = 'utm_source';
        elseif ($group_by === 'medium') $group_field = 'utm_medium';
        elseif ($group_by === 'landing_page') $group_field = 'landing_page';

        $params[] = $limit;

        $sql = "SELECT
            s.{$group_field} as name,
            s.utm_source,
            s.utm_medium,
            s.utm_campaign,
            COUNT(DISTINCT s.visitor_id) as visitors,
            COUNT(DISTINCT s.session_id) as sessions,
            SUM(s.page_views) as page_views,
            AVG(s.duration) as avg_duration,
            SUM(s.is_bounce) / COUNT(*) * 100 as bounce_rate,
            (SELECT COUNT(*) FROM {$conversions_table} c WHERE c.utm_campaign = s.utm_campaign AND c.created_at BETWEEN %s AND %s) as orders,
            (SELECT SUM(net_total) FROM {$conversions_table} c WHERE c.utm_campaign = s.utm_campaign AND c.created_at BETWEEN %s AND %s) as revenue,
            (SELECT COUNT(*) FROM {$forms_table} f WHERE f.utm_campaign = s.utm_campaign AND f.created_at BETWEEN %s AND %s) as form_submissions
        FROM {$sessions_table} s
        {$where}
        GROUP BY s.{$group_field}
        ORDER BY sessions DESC
        LIMIT %d";

        // Add conversion date params
        array_splice($params, 2, 0, array(
            $start_date . ' 00:00:00', $end_date . ' 23:59:59',
            $start_date . ' 00:00:00', $end_date . ' 23:59:59',
            $start_date . ' 00:00:00', $end_date . ' 23:59:59'
        ));

        $results = $wpdb->get_results($wpdb->prepare($sql, $params));

        // Calculate conversion rates
        foreach ($results as &$row) {
            $row->conversion_rate = $row->sessions > 0 ? round(($row->orders / $row->sessions) * 100, 2) : 0;
            $row->form_conversion_rate = $row->sessions > 0 ? round(($row->form_submissions / $row->sessions) * 100, 2) : 0;
            $row->avg_order_value = $row->orders > 0 ? round($row->revenue / $row->orders, 2) : 0;
            $row->earnings_per_visitor = $row->visitors > 0 ? round($row->revenue / $row->visitors, 2) : 0;
        }

        return $results;
    }

    /**
     * Get campaign totals
     */
    public function get_campaign_totals($start_date, $end_date) {
        global $wpdb;

        $sessions_table = Jexi_Pro_Database::get_table('sessions');
        $conversions_table = Jexi_Pro_Database::get_table('conversions');

        $result = $wpdb->get_row($wpdb->prepare(
            "SELECT
                COUNT(DISTINCT visitor_id) as total_visitors,
                COUNT(DISTINCT session_id) as total_sessions,
                COUNT(DISTINCT utm_campaign) as total_campaigns
            FROM {$sessions_table}
            WHERE created_at BETWEEN %s AND %s
            AND (utm_source != '' OR utm_campaign != '')",
            $start_date . ' 00:00:00',
            $end_date . ' 23:59:59'
        ));

        $revenue = $wpdb->get_var($wpdb->prepare(
            "SELECT SUM(net_total) FROM {$conversions_table}
            WHERE created_at BETWEEN %s AND %s
            AND utm_campaign != ''",
            $start_date . ' 00:00:00',
            $end_date . ' 23:59:59'
        ));

        $result->total_revenue = floatval($revenue);

        return $result;
    }

    /**
     * Get campaigns grouped by medium
     */
    public function get_by_medium($start_date, $end_date, $limit = 10) {
        global $wpdb;
        $sessions_table = Jexi_Pro_Database::get_table('sessions');

        return $wpdb->get_results($wpdb->prepare(
            "SELECT utm_medium, COUNT(DISTINCT visitor_id) as visitors, COUNT(*) as sessions
            FROM {$sessions_table}
            WHERE created_at BETWEEN %s AND %s
            AND utm_medium != '' AND utm_medium IS NOT NULL
            GROUP BY utm_medium
            ORDER BY sessions DESC
            LIMIT %d",
            $start_date . ' 00:00:00',
            $end_date . ' 23:59:59',
            $limit
        ));
    }

    /**
     * Get campaigns grouped by source
     */
    public function get_by_source($start_date, $end_date, $limit = 10) {
        global $wpdb;
        $sessions_table = Jexi_Pro_Database::get_table('sessions');

        return $wpdb->get_results($wpdb->prepare(
            "SELECT utm_source, COUNT(DISTINCT visitor_id) as visitors, COUNT(*) as sessions
            FROM {$sessions_table}
            WHERE created_at BETWEEN %s AND %s
            AND utm_source != '' AND utm_source IS NOT NULL
            GROUP BY utm_source
            ORDER BY sessions DESC
            LIMIT %d",
            $start_date . ' 00:00:00',
            $end_date . ' 23:59:59',
            $limit
        ));
    }

    /**
     * Get UTM values for filters
     */
    public function get_utm_values($type = 'source') {
        global $wpdb;
        $sessions_table = Jexi_Pro_Database::get_table('sessions');

        $field = 'utm_' . $type;
        $allowed = array('utm_source', 'utm_medium', 'utm_campaign', 'utm_term', 'utm_content');

        if (!in_array($field, $allowed)) {
            return array();
        }

        return $wpdb->get_col(
            "SELECT DISTINCT {$field} FROM {$sessions_table}
            WHERE {$field} != '' AND {$field} IS NOT NULL
            ORDER BY {$field} ASC"
        );
    }

    /**
     * Get chart data for campaigns
     */
    public function get_campaign_chart_data($start_date, $end_date, $campaign = '') {
        global $wpdb;
        $sessions_table = Jexi_Pro_Database::get_table('sessions');

        $where = "WHERE created_at BETWEEN %s AND %s AND (utm_source != '' OR utm_campaign != '')";
        $params = array($start_date . ' 00:00:00', $end_date . ' 23:59:59');

        if (!empty($campaign)) {
            $where .= " AND utm_campaign = %s";
            $params[] = $campaign;
        }

        $data = $wpdb->get_results($wpdb->prepare(
            "SELECT
                DATE(created_at) as date,
                COUNT(DISTINCT visitor_id) as visitors,
                COUNT(DISTINCT session_id) as sessions
            FROM {$sessions_table}
            {$where}
            GROUP BY DATE(created_at)
            ORDER BY date ASC",
            $params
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
                array(
                    'label' => __('Visitors', 'jexi-analytics-pro'),
                    'data' => $visitors,
                    'borderColor' => '#6366f1',
                    'backgroundColor' => 'rgba(99, 102, 241, 0.1)',
                    'fill' => true
                ),
                array(
                    'label' => __('Sessions', 'jexi-analytics-pro'),
                    'data' => $sessions,
                    'borderColor' => '#10b981',
                    'backgroundColor' => 'rgba(16, 185, 129, 0.1)',
                    'fill' => true
                )
            )
        );
    }
}
