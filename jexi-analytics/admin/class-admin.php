<?php
/**
 * Admin Class
 * Handles admin dashboard and settings
 */

if (!defined('ABSPATH')) {
    exit;
}

class Jexi_Analytics_Admin {

    /**
     * Data handler instance
     */
    private $data_handler;

    /**
     * Constructor
     */
    public function __construct() {
        $this->data_handler = new Jexi_Analytics_Data_Handler();
        $this->init_hooks();
    }

    /**
     * Initialize hooks
     */
    private function init_hooks() {
        add_action('admin_menu', array($this, 'add_admin_menu'));
        add_action('admin_enqueue_scripts', array($this, 'enqueue_admin_assets'));
        add_action('wp_ajax_jexi_get_dashboard_data', array($this, 'ajax_get_dashboard_data'));
        add_action('wp_ajax_jexi_export_data', array($this, 'ajax_export_data'));
        add_action('admin_init', array($this, 'register_settings'));
    }

    /**
     * Add admin menu pages
     */
    public function add_admin_menu() {
        // Main menu
        add_menu_page(
            __('Jexi Analytics', 'jexi-analytics'),
            __('Analytics', 'jexi-analytics'),
            'manage_options',
            'jexi-analytics',
            array($this, 'render_dashboard'),
            'dashicons-chart-area',
            30
        );

        // Submenu pages
        add_submenu_page(
            'jexi-analytics',
            __('Dashboard', 'jexi-analytics'),
            __('Dashboard', 'jexi-analytics'),
            'manage_options',
            'jexi-analytics',
            array($this, 'render_dashboard')
        );

        add_submenu_page(
            'jexi-analytics',
            __('Pages', 'jexi-analytics'),
            __('Pages', 'jexi-analytics'),
            'manage_options',
            'jexi-analytics-pages',
            array($this, 'render_pages')
        );

        add_submenu_page(
            'jexi-analytics',
            __('Referrers', 'jexi-analytics'),
            __('Referrers', 'jexi-analytics'),
            'manage_options',
            'jexi-analytics-referrers',
            array($this, 'render_referrers')
        );

        add_submenu_page(
            'jexi-analytics',
            __('Geographic', 'jexi-analytics'),
            __('Geographic', 'jexi-analytics'),
            'manage_options',
            'jexi-analytics-geographic',
            array($this, 'render_geographic')
        );

        add_submenu_page(
            'jexi-analytics',
            __('Devices', 'jexi-analytics'),
            __('Devices', 'jexi-analytics'),
            'manage_options',
            'jexi-analytics-devices',
            array($this, 'render_devices')
        );

        add_submenu_page(
            'jexi-analytics',
            __('Real-Time', 'jexi-analytics'),
            __('Real-Time', 'jexi-analytics'),
            'manage_options',
            'jexi-analytics-realtime',
            array($this, 'render_realtime')
        );

        add_submenu_page(
            'jexi-analytics',
            __('Settings', 'jexi-analytics'),
            __('Settings', 'jexi-analytics'),
            'manage_options',
            'jexi-analytics-settings',
            array($this, 'render_settings')
        );
    }

    /**
     * Enqueue admin assets
     */
    public function enqueue_admin_assets($hook) {
        // Only load on our plugin pages
        if (strpos($hook, 'jexi-analytics') === false) {
            return;
        }

        // Chart.js
        wp_enqueue_script(
            'chartjs',
            'https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js',
            array(),
            '4.4.1',
            true
        );

        // Date range picker dependencies
        wp_enqueue_script(
            'moment',
            'https://cdn.jsdelivr.net/npm/moment@2.29.4/moment.min.js',
            array(),
            '2.29.4',
            true
        );

        // Admin JS
        wp_enqueue_script(
            'jexi-analytics-admin',
            JEXI_ANALYTICS_PLUGIN_URL . 'assets/js/admin.js',
            array('jquery', 'chartjs', 'moment'),
            JEXI_ANALYTICS_VERSION,
            true
        );

        // Admin CSS
        wp_enqueue_style(
            'jexi-analytics-admin',
            JEXI_ANALYTICS_PLUGIN_URL . 'assets/css/admin.css',
            array(),
            JEXI_ANALYTICS_VERSION
        );

        // Pass data to JS
        wp_localize_script('jexi-analytics-admin', 'jexiAnalyticsAdmin', array(
            'ajax_url' => admin_url('admin-ajax.php'),
            'nonce' => wp_create_nonce('jexi_analytics_admin'),
            'strings' => array(
                'visitors' => __('Visitors', 'jexi-analytics'),
                'views' => __('Views', 'jexi-analytics'),
                'loading' => __('Loading...', 'jexi-analytics'),
                'error' => __('Error loading data', 'jexi-analytics'),
                'no_data' => __('No data available', 'jexi-analytics')
            )
        ));
    }

    /**
     * Register settings
     */
    public function register_settings() {
        register_setting('jexi_analytics_options', 'jexi_analytics_options', array(
            'sanitize_callback' => array($this, 'sanitize_options')
        ));

        add_settings_section(
            'jexi_analytics_general',
            __('General Settings', 'jexi-analytics'),
            null,
            'jexi-analytics-settings'
        );

        add_settings_field(
            'track_logged_in',
            __('Track Logged-in Users', 'jexi-analytics'),
            array($this, 'render_checkbox_field'),
            'jexi-analytics-settings',
            'jexi_analytics_general',
            array('field' => 'track_logged_in', 'description' => __('Track visitors who are logged in to WordPress', 'jexi-analytics'))
        );

        add_settings_field(
            'track_admin',
            __('Track Administrators', 'jexi-analytics'),
            array($this, 'render_checkbox_field'),
            'jexi-analytics-settings',
            'jexi_analytics_general',
            array('field' => 'track_admin', 'description' => __('Track admin users (useful for testing)', 'jexi-analytics'))
        );

        add_settings_field(
            'exclude_bots',
            __('Exclude Bots', 'jexi-analytics'),
            array($this, 'render_checkbox_field'),
            'jexi-analytics-settings',
            'jexi_analytics_general',
            array('field' => 'exclude_bots', 'description' => __('Automatically filter out known bots and crawlers', 'jexi-analytics'))
        );

        add_settings_field(
            'anonymize_ip',
            __('Anonymize IP Addresses', 'jexi-analytics'),
            array($this, 'render_checkbox_field'),
            'jexi-analytics-settings',
            'jexi_analytics_general',
            array('field' => 'anonymize_ip', 'description' => __('Remove last octet of IP addresses for privacy compliance', 'jexi-analytics'))
        );

        add_settings_field(
            'data_retention',
            __('Data Retention (days)', 'jexi-analytics'),
            array($this, 'render_number_field'),
            'jexi-analytics-settings',
            'jexi_analytics_general',
            array('field' => 'data_retention', 'description' => __('Number of days to keep analytics data (0 = forever)', 'jexi-analytics'))
        );
    }

    /**
     * Sanitize options
     */
    public function sanitize_options($input) {
        $sanitized = array();

        $sanitized['track_logged_in'] = !empty($input['track_logged_in']);
        $sanitized['track_admin'] = !empty($input['track_admin']);
        $sanitized['exclude_bots'] = !empty($input['exclude_bots']);
        $sanitized['anonymize_ip'] = !empty($input['anonymize_ip']);
        $sanitized['data_retention'] = isset($input['data_retention']) ? absint($input['data_retention']) : 365;

        return $sanitized;
    }

    /**
     * Render checkbox field
     */
    public function render_checkbox_field($args) {
        $options = get_option('jexi_analytics_options', array());
        $value = isset($options[$args['field']]) ? $options[$args['field']] : false;
        ?>
        <label>
            <input type="checkbox" name="jexi_analytics_options[<?php echo esc_attr($args['field']); ?>]" value="1" <?php checked($value); ?>>
            <?php echo esc_html($args['description']); ?>
        </label>
        <?php
    }

    /**
     * Render number field
     */
    public function render_number_field($args) {
        $options = get_option('jexi_analytics_options', array());
        $value = isset($options[$args['field']]) ? $options[$args['field']] : 365;
        ?>
        <input type="number" name="jexi_analytics_options[<?php echo esc_attr($args['field']); ?>]" value="<?php echo esc_attr($value); ?>" min="0" step="1" class="small-text">
        <p class="description"><?php echo esc_html($args['description']); ?></p>
        <?php
    }

    /**
     * Get date range from request
     */
    private function get_date_range() {
        $range = isset($_GET['range']) ? sanitize_text_field($_GET['range']) : 'last_30_days';
        $start = isset($_GET['start']) ? sanitize_text_field($_GET['start']) : '';
        $end = isset($_GET['end']) ? sanitize_text_field($_GET['end']) : '';

        switch ($range) {
            case 'today':
                $start_date = date('Y-m-d');
                $end_date = date('Y-m-d');
                break;
            case 'yesterday':
                $start_date = date('Y-m-d', strtotime('-1 day'));
                $end_date = date('Y-m-d', strtotime('-1 day'));
                break;
            case 'last_7_days':
                $start_date = date('Y-m-d', strtotime('-7 days'));
                $end_date = date('Y-m-d');
                break;
            case 'last_30_days':
                $start_date = date('Y-m-d', strtotime('-30 days'));
                $end_date = date('Y-m-d');
                break;
            case 'last_90_days':
                $start_date = date('Y-m-d', strtotime('-90 days'));
                $end_date = date('Y-m-d');
                break;
            case 'this_month':
                $start_date = date('Y-m-01');
                $end_date = date('Y-m-d');
                break;
            case 'last_month':
                $start_date = date('Y-m-01', strtotime('-1 month'));
                $end_date = date('Y-m-t', strtotime('-1 month'));
                break;
            case 'custom':
                $start_date = $start ? $start : date('Y-m-d', strtotime('-30 days'));
                $end_date = $end ? $end : date('Y-m-d');
                break;
            default:
                $start_date = date('Y-m-d', strtotime('-30 days'));
                $end_date = date('Y-m-d');
        }

        return array(
            'range' => $range,
            'start' => $start_date,
            'end' => $end_date,
            'label' => $this->get_range_label($range, $start_date, $end_date)
        );
    }

    /**
     * Get human-readable range label
     */
    private function get_range_label($range, $start, $end) {
        $labels = array(
            'today' => __('Today', 'jexi-analytics'),
            'yesterday' => __('Yesterday', 'jexi-analytics'),
            'last_7_days' => __('Last 7 Days', 'jexi-analytics'),
            'last_30_days' => __('Last 30 Days', 'jexi-analytics'),
            'last_90_days' => __('Last 90 Days', 'jexi-analytics'),
            'this_month' => __('This Month', 'jexi-analytics'),
            'last_month' => __('Last Month', 'jexi-analytics')
        );

        if (isset($labels[$range])) {
            return $labels[$range];
        }

        return date('M j, Y', strtotime($start)) . ' - ' . date('M j, Y', strtotime($end));
    }

    /**
     * Render dashboard page
     */
    public function render_dashboard() {
        $date_range = $this->get_date_range();
        $stats = $this->data_handler->get_overview_stats($date_range['start'], $date_range['end']);
        $chart_data = $this->data_handler->get_chart_data($date_range['start'], $date_range['end']);
        $top_pages = $this->data_handler->get_top_pages($date_range['start'], $date_range['end'], 5);
        $referrers = $this->data_handler->get_referrers($date_range['start'], $date_range['end'], 'all', 5);

        include JEXI_ANALYTICS_PLUGIN_DIR . 'admin/views/dashboard.php';
    }

    /**
     * Render pages view
     */
    public function render_pages() {
        $date_range = $this->get_date_range();
        $page = isset($_GET['paged']) ? max(1, intval($_GET['paged'])) : 1;
        $per_page = 20;
        $offset = ($page - 1) * $per_page;

        $filter = isset($_GET['filter']) ? sanitize_text_field($_GET['filter']) : 'all';
        $stats = $this->data_handler->get_overview_stats($date_range['start'], $date_range['end']);
        $pages_data = $this->data_handler->get_top_pages($date_range['start'], $date_range['end'], $per_page, $offset);
        $chart_data = $this->data_handler->get_chart_data($date_range['start'], $date_range['end']);

        $total_pages = ceil($pages_data['total'] / $per_page);

        include JEXI_ANALYTICS_PLUGIN_DIR . 'admin/views/pages.php';
    }

    /**
     * Render referrers view
     */
    public function render_referrers() {
        $date_range = $this->get_date_range();
        $type = isset($_GET['type']) ? sanitize_text_field($_GET['type']) : 'all';
        $referrers_data = $this->data_handler->get_referrers($date_range['start'], $date_range['end'], $type, 50);

        include JEXI_ANALYTICS_PLUGIN_DIR . 'admin/views/referrers.php';
    }

    /**
     * Render geographic view
     */
    public function render_geographic() {
        $date_range = $this->get_date_range();
        $type = isset($_GET['type']) ? sanitize_text_field($_GET['type']) : 'countries';
        $geo_data = $this->data_handler->get_geographic($date_range['start'], $date_range['end'], $type, 50);

        include JEXI_ANALYTICS_PLUGIN_DIR . 'admin/views/geographic.php';
    }

    /**
     * Render devices view
     */
    public function render_devices() {
        $date_range = $this->get_date_range();
        $type = isset($_GET['type']) ? sanitize_text_field($_GET['type']) : 'browsers';
        $devices_data = $this->data_handler->get_devices($date_range['start'], $date_range['end'], $type, 20);

        include JEXI_ANALYTICS_PLUGIN_DIR . 'admin/views/devices.php';
    }

    /**
     * Render real-time view
     */
    public function render_realtime() {
        $realtime_data = $this->data_handler->get_realtime_data();
        include JEXI_ANALYTICS_PLUGIN_DIR . 'admin/views/realtime.php';
    }

    /**
     * Render settings page
     */
    public function render_settings() {
        include JEXI_ANALYTICS_PLUGIN_DIR . 'admin/views/settings.php';
    }

    /**
     * AJAX handler for dashboard data
     */
    public function ajax_get_dashboard_data() {
        check_ajax_referer('jexi_analytics_admin', 'nonce');

        if (!current_user_can('manage_options')) {
            wp_send_json_error('Unauthorized');
        }

        $start = sanitize_text_field($_POST['start'] ?? '');
        $end = sanitize_text_field($_POST['end'] ?? '');
        $type = sanitize_text_field($_POST['type'] ?? 'overview');

        if (!$start || !$end) {
            wp_send_json_error('Invalid date range');
        }

        switch ($type) {
            case 'overview':
                $data = $this->data_handler->get_overview_stats($start, $end);
                break;
            case 'chart':
                $data = $this->data_handler->get_chart_data($start, $end);
                break;
            case 'pages':
                $limit = isset($_POST['limit']) ? intval($_POST['limit']) : 10;
                $offset = isset($_POST['offset']) ? intval($_POST['offset']) : 0;
                $data = $this->data_handler->get_top_pages($start, $end, $limit, $offset);
                break;
            case 'referrers':
                $ref_type = sanitize_text_field($_POST['ref_type'] ?? 'all');
                $data = $this->data_handler->get_referrers($start, $end, $ref_type);
                break;
            case 'geographic':
                $geo_type = sanitize_text_field($_POST['geo_type'] ?? 'countries');
                $data = $this->data_handler->get_geographic($start, $end, $geo_type);
                break;
            case 'devices':
                $device_type = sanitize_text_field($_POST['device_type'] ?? 'browsers');
                $data = $this->data_handler->get_devices($start, $end, $device_type);
                break;
            case 'realtime':
                $data = $this->data_handler->get_realtime_data();
                break;
            default:
                wp_send_json_error('Invalid data type');
        }

        wp_send_json_success($data);
    }

    /**
     * AJAX handler for data export
     */
    public function ajax_export_data() {
        check_ajax_referer('jexi_analytics_admin', 'nonce');

        if (!current_user_can('manage_options')) {
            wp_send_json_error('Unauthorized');
        }

        $start = sanitize_text_field($_POST['start'] ?? '');
        $end = sanitize_text_field($_POST['end'] ?? '');
        $type = sanitize_text_field($_POST['export_type'] ?? 'pages');

        if (!$start || !$end) {
            wp_send_json_error('Invalid date range');
        }

        $export_data = $this->data_handler->export_csv($start, $end, $type);

        wp_send_json_success($export_data);
    }
}

// Initialize admin
new Jexi_Analytics_Admin();
