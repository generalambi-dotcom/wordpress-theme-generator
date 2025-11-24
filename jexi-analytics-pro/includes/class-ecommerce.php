<?php
/**
 * eCommerce Analytics Class
 * Core eCommerce tracking and reporting
 */

if (!defined('ABSPATH')) {
    exit;
}

class Jexi_Pro_Ecommerce {

    /**
     * Track a conversion/order
     */
    public function track_order($order_data) {
        global $wpdb;

        $conversions_table = Jexi_Pro_Database::get_table('conversions');

        // Get session data
        $session_data = $this->get_session_data($order_data);

        $insert_data = array(
            'session_id' => $session_data['session_id'] ?? '',
            'visitor_id' => $session_data['visitor_id'] ?? '',
            'order_id' => intval($order_data['order_id']),
            'order_number' => sanitize_text_field($order_data['order_number'] ?? ''),
            'platform' => sanitize_text_field($order_data['platform'] ?? 'unknown'),
            'status' => sanitize_text_field($order_data['status'] ?? 'completed'),
            'currency' => sanitize_text_field($order_data['currency'] ?? 'USD'),
            'gross_total' => floatval($order_data['gross_total'] ?? 0),
            'net_total' => floatval($order_data['net_total'] ?? 0),
            'tax_total' => floatval($order_data['tax_total'] ?? 0),
            'shipping_total' => floatval($order_data['shipping_total'] ?? 0),
            'discount_total' => floatval($order_data['discount_total'] ?? 0),
            'refund_total' => 0,
            'items_count' => intval($order_data['items_count'] ?? 0),
            'landing_page' => $session_data['landing_page'] ?? '',
            'referrer_url' => $session_data['referrer_url'] ?? '',
            'referrer_domain' => $session_data['referrer_domain'] ?? '',
            'utm_source' => $session_data['utm_source'] ?? '',
            'utm_medium' => $session_data['utm_medium'] ?? '',
            'utm_campaign' => $session_data['utm_campaign'] ?? '',
            'utm_term' => $session_data['utm_term'] ?? '',
            'utm_content' => $session_data['utm_content'] ?? '',
            'country_code' => $session_data['country_code'] ?? '',
            'device_type' => $session_data['device_type'] ?? '',
            'browser' => $session_data['browser'] ?? '',
            'customer_journey' => json_encode($this->build_customer_journey($session_data)),
            'created_at' => current_time('mysql'),
            'updated_at' => current_time('mysql')
        );

        return $wpdb->insert($conversions_table, $insert_data);
    }

    /**
     * Track a refund
     */
    public function track_refund($order_id, $refund_amount, $platform = 'woocommerce') {
        global $wpdb;
        $conversions_table = Jexi_Pro_Database::get_table('conversions');

        $wpdb->query($wpdb->prepare(
            "UPDATE {$conversions_table}
            SET refund_total = refund_total + %f, status = 'refunded', updated_at = %s
            WHERE order_id = %d AND platform = %s",
            floatval($refund_amount),
            current_time('mysql'),
            intval($order_id),
            $platform
        ));
    }

    /**
     * Get session data for attribution
     */
    private function get_session_data($order_data) {
        // Try to get from stored session cookie first
        if (!empty($order_data['session_id'])) {
            global $wpdb;
            $sessions_table = Jexi_Pro_Database::get_table('sessions');

            $session = $wpdb->get_row($wpdb->prepare(
                "SELECT * FROM {$sessions_table} WHERE session_id = %s",
                $order_data['session_id']
            ), ARRAY_A);

            if ($session) return $session;
        }

        return $order_data;
    }

    /**
     * Build customer journey from session
     */
    private function build_customer_journey($session_data) {
        if (empty($session_data['session_id'])) {
            return array();
        }

        global $wpdb;
        $views_table = Jexi_Pro_Database::get_table('views');

        $pages = $wpdb->get_results($wpdb->prepare(
            "SELECT page_title, page_url, created_at
            FROM {$views_table}
            WHERE session_id = %s
            ORDER BY created_at ASC",
            $session_data['session_id']
        ));

        return array(
            'arrival_time' => $session_data['created_at'] ?? '',
            'referrer' => $session_data['referrer_domain'] ?? 'Direct',
            'landing_page' => $session_data['landing_page'] ?? '',
            'campaign' => $session_data['utm_campaign'] ?? '',
            'pages_viewed' => array_map(function($p) {
                return array('title' => $p->page_title, 'url' => $p->page_url);
            }, $pages)
        );
    }

    /**
     * Get eCommerce overview stats
     */
    public function get_overview_stats($start_date, $end_date) {
        global $wpdb;

        $conversions_table = Jexi_Pro_Database::get_table('conversions');
        $sessions_table = Jexi_Pro_Database::get_table('sessions');

        $stats = $wpdb->get_row($wpdb->prepare(
            "SELECT
                COUNT(*) as orders,
                SUM(gross_total) as gross_sales,
                SUM(net_total) as net_sales,
                SUM(refund_total) as refunds,
                AVG(net_total) as avg_order_value,
                SUM(items_count) as total_items
            FROM {$conversions_table}
            WHERE created_at BETWEEN %s AND %s
            AND status != 'refunded'",
            $start_date . ' 00:00:00',
            $end_date . ' 23:59:59'
        ));

        // Get sessions for conversion rate
        $sessions = $wpdb->get_var($wpdb->prepare(
            "SELECT COUNT(DISTINCT session_id) FROM {$sessions_table}
            WHERE created_at BETWEEN %s AND %s",
            $start_date . ' 00:00:00',
            $end_date . ' 23:59:59'
        ));

        $visitors = $wpdb->get_var($wpdb->prepare(
            "SELECT COUNT(DISTINCT visitor_id) FROM {$sessions_table}
            WHERE created_at BETWEEN %s AND %s",
            $start_date . ' 00:00:00',
            $end_date . ' 23:59:59'
        ));

        $stats->sessions = intval($sessions);
        $stats->visitors = intval($visitors);
        $stats->conversion_rate = $sessions > 0 ? round(($stats->orders / $sessions) * 100, 2) : 0;
        $stats->earnings_per_visitor = $visitors > 0 ? round($stats->net_sales / $visitors, 2) : 0;

        return $stats;
    }

    /**
     * Get sales by referrer
     */
    public function get_sales_by_referrer($start_date, $end_date, $limit = 20) {
        global $wpdb;
        $conversions_table = Jexi_Pro_Database::get_table('conversions');
        $sessions_table = Jexi_Pro_Database::get_table('sessions');

        return $wpdb->get_results($wpdb->prepare(
            "SELECT
                c.referrer_domain,
                COUNT(*) as orders,
                SUM(c.net_total) as revenue,
                AVG(c.net_total) as avg_order_value,
                (SELECT COUNT(DISTINCT session_id) FROM {$sessions_table}
                 WHERE referrer_domain = c.referrer_domain
                 AND created_at BETWEEN %s AND %s) as sessions
            FROM {$conversions_table} c
            WHERE c.created_at BETWEEN %s AND %s
            AND c.referrer_domain IS NOT NULL AND c.referrer_domain != ''
            GROUP BY c.referrer_domain
            ORDER BY revenue DESC
            LIMIT %d",
            $start_date . ' 00:00:00',
            $end_date . ' 23:59:59',
            $start_date . ' 00:00:00',
            $end_date . ' 23:59:59',
            $limit
        ));
    }

    /**
     * Get sales by landing page
     */
    public function get_sales_by_landing_page($start_date, $end_date, $limit = 20) {
        global $wpdb;
        $conversions_table = Jexi_Pro_Database::get_table('conversions');

        return $wpdb->get_results($wpdb->prepare(
            "SELECT
                landing_page,
                COUNT(*) as orders,
                SUM(net_total) as revenue,
                AVG(net_total) as avg_order_value
            FROM {$conversions_table}
            WHERE created_at BETWEEN %s AND %s
            AND landing_page IS NOT NULL AND landing_page != ''
            GROUP BY landing_page
            ORDER BY revenue DESC
            LIMIT %d",
            $start_date . ' 00:00:00',
            $end_date . ' 23:59:59',
            $limit
        ));
    }

    /**
     * Get sales by campaign
     */
    public function get_sales_by_campaign($start_date, $end_date, $limit = 20) {
        global $wpdb;
        $conversions_table = Jexi_Pro_Database::get_table('conversions');

        return $wpdb->get_results($wpdb->prepare(
            "SELECT
                utm_source,
                utm_medium,
                utm_campaign,
                COUNT(*) as orders,
                SUM(net_total) as revenue,
                AVG(net_total) as avg_order_value,
                SUM(refund_total) as refunds
            FROM {$conversions_table}
            WHERE created_at BETWEEN %s AND %s
            AND utm_campaign IS NOT NULL AND utm_campaign != ''
            GROUP BY utm_campaign
            ORDER BY revenue DESC
            LIMIT %d",
            $start_date . ' 00:00:00',
            $end_date . ' 23:59:59',
            $limit
        ));
    }

    /**
     * Get customer journey for specific order
     */
    public function get_order_journey($order_id, $platform = 'woocommerce') {
        global $wpdb;
        $conversions_table = Jexi_Pro_Database::get_table('conversions');

        $order = $wpdb->get_row($wpdb->prepare(
            "SELECT * FROM {$conversions_table}
            WHERE order_id = %d AND platform = %s",
            $order_id,
            $platform
        ));

        if (!$order) return null;

        $journey = json_decode($order->customer_journey, true) ?: array();

        return array(
            'order' => $order,
            'journey' => $journey
        );
    }

    /**
     * Get recent orders
     */
    public function get_recent_orders($start_date, $end_date, $limit = 20) {
        global $wpdb;
        $conversions_table = Jexi_Pro_Database::get_table('conversions');

        return $wpdb->get_results($wpdb->prepare(
            "SELECT order_id, platform, net_total, utm_source, utm_medium, utm_campaign,
                    referrer_domain, landing_page, created_at
            FROM {$conversions_table}
            WHERE created_at BETWEEN %s AND %s
            ORDER BY created_at DESC
            LIMIT %d",
            $start_date . ' 00:00:00',
            $end_date . ' 23:59:59',
            $limit
        ));
    }

    /**
     * Get eCommerce chart data
     */
    public function get_chart_data($start_date, $end_date, $metric = 'revenue') {
        global $wpdb;
        $conversions_table = Jexi_Pro_Database::get_table('conversions');

        $select_field = 'SUM(net_total)';
        if ($metric === 'orders') $select_field = 'COUNT(*)';

        $data = $wpdb->get_results($wpdb->prepare(
            "SELECT DATE(created_at) as date, {$select_field} as value
            FROM {$conversions_table}
            WHERE created_at BETWEEN %s AND %s
            GROUP BY DATE(created_at)
            ORDER BY date ASC",
            $start_date . ' 00:00:00',
            $end_date . ' 23:59:59'
        ));

        $labels = array();
        $values = array();
        $data_map = array();

        foreach ($data as $row) {
            $data_map[$row->date] = floatval($row->value);
        }

        $current = new DateTime($start_date);
        $end = new DateTime($end_date);
        $end->modify('+1 day');

        while ($current < $end) {
            $date_key = $current->format('Y-m-d');
            $labels[] = $current->format('M j');
            $values[] = $data_map[$date_key] ?? 0;
            $current->modify('+1 day');
        }

        return array(
            'labels' => $labels,
            'datasets' => array(
                array(
                    'label' => $metric === 'orders' ? __('Orders', 'jexi-analytics-pro') : __('Revenue', 'jexi-analytics-pro'),
                    'data' => $values,
                    'borderColor' => '#10b981',
                    'backgroundColor' => 'rgba(16, 185, 129, 0.1)',
                    'fill' => true
                )
            )
        );
    }
}
