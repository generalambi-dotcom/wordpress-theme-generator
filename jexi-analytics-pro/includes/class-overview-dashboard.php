<?php
/**
 * Overview Dashboard Builder Class
 * Custom dashboard with drag-and-drop modules
 */

if (!defined('ABSPATH')) {
    exit;
}

class Jexi_Pro_Overview_Dashboard {

    /**
     * Get all dashboard modules
     */
    public function get_modules() {
        global $wpdb;
        $modules_table = Jexi_Pro_Database::get_table('overview_modules');

        return $wpdb->get_results(
            "SELECT * FROM {$modules_table} WHERE is_active = 1 ORDER BY position ASC"
        );
    }

    /**
     * Get available module types
     */
    public function get_module_types() {
        return array(
            'quick_stats' => array(
                'name' => __('Quick Stats', 'jexi-analytics-pro'),
                'description' => __('Key metrics at a glance', 'jexi-analytics-pro'),
                'icon' => 'dashicons-chart-bar'
            ),
            'line_chart' => array(
                'name' => __('Line Chart', 'jexi-analytics-pro'),
                'description' => __('Trends over time', 'jexi-analytics-pro'),
                'icon' => 'dashicons-chart-line'
            ),
            'pie_chart' => array(
                'name' => __('Pie Chart', 'jexi-analytics-pro'),
                'description' => __('Distribution breakdown', 'jexi-analytics-pro'),
                'icon' => 'dashicons-chart-pie'
            ),
            'top_10_list' => array(
                'name' => __('Top 10 List', 'jexi-analytics-pro'),
                'description' => __('Top items from any report', 'jexi-analytics-pro'),
                'icon' => 'dashicons-editor-ol'
            ),
            'world_map' => array(
                'name' => __('World Map', 'jexi-analytics-pro'),
                'description' => __('Geographic distribution', 'jexi-analytics-pro'),
                'icon' => 'dashicons-admin-site'
            ),
            'recent_views' => array(
                'name' => __('Recent Views', 'jexi-analytics-pro'),
                'description' => __('Last 40 page views', 'jexi-analytics-pro'),
                'icon' => 'dashicons-visibility'
            ),
            'recent_conversions' => array(
                'name' => __('Recent Conversions', 'jexi-analytics-pro'),
                'description' => __('Last 40 conversions', 'jexi-analytics-pro'),
                'icon' => 'dashicons-cart'
            ),
            'busiest_time' => array(
                'name' => __('Busiest Time of Day', 'jexi-analytics-pro'),
                'description' => __('Hourly activity heatmap', 'jexi-analytics-pro'),
                'icon' => 'dashicons-clock'
            ),
            'busiest_day' => array(
                'name' => __('Busiest Day of Week', 'jexi-analytics-pro'),
                'description' => __('Daily activity comparison', 'jexi-analytics-pro'),
                'icon' => 'dashicons-calendar-alt'
            ),
            'new_returning' => array(
                'name' => __('New vs Returning', 'jexi-analytics-pro'),
                'description' => __('Visitor type breakdown', 'jexi-analytics-pro'),
                'icon' => 'dashicons-groups'
            )
        );
    }

    /**
     * Get data sources for modules
     */
    public function get_data_sources() {
        return array(
            'pages' => __('Pages', 'jexi-analytics-pro'),
            'referrers' => __('Referrers', 'jexi-analytics-pro'),
            'countries' => __('Countries', 'jexi-analytics-pro'),
            'cities' => __('Cities', 'jexi-analytics-pro'),
            'browsers' => __('Browsers', 'jexi-analytics-pro'),
            'os' => __('Operating Systems', 'jexi-analytics-pro'),
            'devices' => __('Device Types', 'jexi-analytics-pro'),
            'campaigns' => __('Campaigns', 'jexi-analytics-pro'),
            'landing_pages' => __('Landing Pages', 'jexi-analytics-pro'),
            'exit_pages' => __('Exit Pages', 'jexi-analytics-pro'),
            'forms' => __('Forms', 'jexi-analytics-pro'),
            'clicks' => __('Link Clicks', 'jexi-analytics-pro')
        );
    }

    /**
     * Save module
     */
    public function save_module($data) {
        global $wpdb;
        $modules_table = Jexi_Pro_Database::get_table('overview_modules');

        $module_data = array(
            'module_type' => sanitize_text_field($data['module_type']),
            'title' => sanitize_text_field($data['title'] ?? ''),
            'report_source' => sanitize_text_field($data['report_source'] ?? ''),
            'metrics' => maybe_serialize($data['metrics'] ?? array()),
            'filters' => maybe_serialize($data['filters'] ?? array()),
            'sort_by' => sanitize_text_field($data['sort_by'] ?? ''),
            'position' => intval($data['position'] ?? 0),
            'width' => sanitize_text_field($data['width'] ?? 'normal'),
            'is_active' => !empty($data['is_active']) ? 1 : 0
        );

        if (!empty($data['id'])) {
            return $wpdb->update($modules_table, $module_data, array('id' => intval($data['id'])));
        }

        $module_data['created_at'] = current_time('mysql');
        return $wpdb->insert($modules_table, $module_data);
    }

    /**
     * Delete module
     */
    public function delete_module($id) {
        global $wpdb;
        $modules_table = Jexi_Pro_Database::get_table('overview_modules');

        return $wpdb->delete($modules_table, array('id' => intval($id)));
    }

    /**
     * Reorder modules
     */
    public function reorder_modules($order) {
        global $wpdb;
        $modules_table = Jexi_Pro_Database::get_table('overview_modules');

        foreach ($order as $position => $id) {
            $wpdb->update(
                $modules_table,
                array('position' => intval($position)),
                array('id' => intval($id))
            );
        }

        return true;
    }

    /**
     * Render module data
     */
    public function render_module($module, $start_date, $end_date) {
        $data_handler = new Jexi_Pro_Data_Handler();

        switch ($module->module_type) {
            case 'quick_stats':
                return $data_handler->get_overview_stats($start_date, $end_date);

            case 'line_chart':
                return $data_handler->get_chart_data($start_date, $end_date);

            case 'pie_chart':
                if ($module->report_source === 'devices') {
                    return $data_handler->get_devices($start_date, $end_date, 'device_type');
                }
                return $this->get_new_returning_data($start_date, $end_date);

            case 'top_10_list':
                return $this->get_top_10_data($module->report_source, $start_date, $end_date);

            case 'world_map':
                return $data_handler->get_geographic($start_date, $end_date, 'countries', 50);

            case 'recent_views':
                return $this->get_recent_views(40);

            case 'recent_conversions':
                return $this->get_recent_conversions(40);

            case 'busiest_time':
                return $this->get_busiest_hours($start_date, $end_date);

            case 'busiest_day':
                return $this->get_busiest_days($start_date, $end_date);

            case 'new_returning':
                return $this->get_new_returning_data($start_date, $end_date);

            default:
                return array();
        }
    }

    /**
     * Get top 10 data for any source
     */
    private function get_top_10_data($source, $start_date, $end_date) {
        $data_handler = new Jexi_Pro_Data_Handler();

        switch ($source) {
            case 'pages':
                $result = $data_handler->get_top_pages($start_date, $end_date, 10);
                return $result['data'];
            case 'referrers':
                $result = $data_handler->get_referrers($start_date, $end_date, 'all', 10);
                return $result['referrers'];
            case 'countries':
                return $data_handler->get_geographic($start_date, $end_date, 'countries', 10);
            case 'cities':
                return $data_handler->get_geographic($start_date, $end_date, 'cities', 10);
            case 'browsers':
                return $data_handler->get_devices($start_date, $end_date, 'browsers', 10);
            case 'devices':
                return $data_handler->get_devices($start_date, $end_date, 'device_type', 10);
            case 'campaigns':
                $campaigns = new Jexi_Pro_Campaigns();
                return $campaigns->get_campaigns_report($start_date, $end_date, array(), 10);
            case 'forms':
                $forms = new Jexi_Pro_Form_Tracking();
                $result = $forms->get_forms_report($start_date, $end_date);
                return array_slice($result['forms'], 0, 10);
            default:
                return array();
        }
    }

    /**
     * Get recent page views
     */
    private function get_recent_views($limit = 40) {
        global $wpdb;
        $views_table = Jexi_Pro_Database::get_table('views');
        $sessions_table = Jexi_Pro_Database::get_table('sessions');

        return $wpdb->get_results($wpdb->prepare(
            "SELECT v.page_title, v.page_url, v.created_at,
                    s.country_code, s.device_type, s.browser
            FROM {$views_table} v
            LEFT JOIN {$sessions_table} s ON v.session_id = s.session_id
            ORDER BY v.created_at DESC
            LIMIT %d",
            $limit
        ));
    }

    /**
     * Get recent conversions
     */
    private function get_recent_conversions($limit = 40) {
        global $wpdb;
        $conversions_table = Jexi_Pro_Database::get_table('conversions');
        $forms_table = Jexi_Pro_Database::get_table('form_submissions');
        $clicks_table = Jexi_Pro_Database::get_table('clicks');

        // Combine orders, form submissions, and tracked clicks
        $orders = $wpdb->get_results($wpdb->prepare(
            "SELECT 'order' as type, order_number as identifier, net_total as value, created_at
            FROM {$conversions_table}
            ORDER BY created_at DESC LIMIT %d",
            $limit
        ));

        $forms = $wpdb->get_results($wpdb->prepare(
            "SELECT 'form' as type, form_name as identifier, NULL as value, created_at
            FROM {$forms_table}
            ORDER BY created_at DESC LIMIT %d",
            $limit
        ));

        $all = array_merge($orders, $forms);
        usort($all, function($a, $b) {
            return strtotime($b->created_at) - strtotime($a->created_at);
        });

        return array_slice($all, 0, $limit);
    }

    /**
     * Get busiest hours
     */
    private function get_busiest_hours($start_date, $end_date) {
        global $wpdb;
        $views_table = Jexi_Pro_Database::get_table('views');

        return $wpdb->get_results($wpdb->prepare(
            "SELECT HOUR(created_at) as hour, COUNT(*) as views
            FROM {$views_table}
            WHERE created_at BETWEEN %s AND %s
            GROUP BY HOUR(created_at)
            ORDER BY hour ASC",
            $start_date . ' 00:00:00',
            $end_date . ' 23:59:59'
        ));
    }

    /**
     * Get busiest days
     */
    private function get_busiest_days($start_date, $end_date) {
        global $wpdb;
        $views_table = Jexi_Pro_Database::get_table('views');

        return $wpdb->get_results($wpdb->prepare(
            "SELECT DAYOFWEEK(created_at) as day_num, DAYNAME(created_at) as day_name, COUNT(*) as views
            FROM {$views_table}
            WHERE created_at BETWEEN %s AND %s
            GROUP BY DAYOFWEEK(created_at)
            ORDER BY day_num ASC",
            $start_date . ' 00:00:00',
            $end_date . ' 23:59:59'
        ));
    }

    /**
     * Get new vs returning data
     */
    private function get_new_returning_data($start_date, $end_date) {
        global $wpdb;
        $sessions_table = Jexi_Pro_Database::get_table('sessions');

        return $wpdb->get_results($wpdb->prepare(
            "SELECT
                CASE WHEN is_returning = 1 THEN 'Returning' ELSE 'New' END as type,
                COUNT(*) as sessions
            FROM {$sessions_table}
            WHERE created_at BETWEEN %s AND %s
            GROUP BY is_returning",
            $start_date . ' 00:00:00',
            $end_date . ' 23:59:59'
        ));
    }

    /**
     * Reset to default modules
     */
    public function reset_to_defaults() {
        global $wpdb;
        $modules_table = Jexi_Pro_Database::get_table('overview_modules');

        $wpdb->query("TRUNCATE TABLE {$modules_table}");

        $database = new Jexi_Pro_Database();
        $database->insert_default_overview_modules();

        return true;
    }
}
