<?php
/**
 * Pro Admin Class
 * Admin dashboard and settings for Pro features
 */

if (!defined('ABSPATH')) {
    exit;
}

class Jexi_Pro_Admin {

    private $data_handler;

    public function __construct() {
        $this->data_handler = new Jexi_Pro_Data_Handler();
        $this->init_hooks();
    }

    private function init_hooks() {
        add_action('admin_menu', array($this, 'add_admin_menu'));
        add_action('admin_enqueue_scripts', array($this, 'enqueue_admin_assets'));
        add_action('wp_ajax_jexi_pro_get_data', array($this, 'ajax_get_data'));
        add_action('wp_ajax_jexi_pro_save_campaign', array($this, 'ajax_save_campaign'));
        add_action('wp_ajax_jexi_pro_save_pattern', array($this, 'ajax_save_pattern'));
        add_action('wp_ajax_jexi_pro_save_email_schedule', array($this, 'ajax_save_email_schedule'));
        add_action('wp_ajax_jexi_pro_send_test_email', array($this, 'ajax_send_test_email'));
        add_action('wp_ajax_jexi_pro_export', array($this, 'ajax_export'));
        add_action('admin_init', array($this, 'register_settings'));
        add_action('admin_init', array($this, 'handle_gsc_callback'));
    }

    public function add_admin_menu() {
        add_menu_page(
            __('Jexi Analytics Pro', 'jexi-analytics-pro'),
            __('Analytics Pro', 'jexi-analytics-pro'),
            'manage_options',
            'jexi-pro',
            array($this, 'render_overview'),
            'dashicons-chart-area',
            30
        );

        $submenus = array(
            'jexi-pro' => __('Overview', 'jexi-analytics-pro'),
            'jexi-pro-pages' => __('Pages', 'jexi-analytics-pro'),
            'jexi-pro-referrers' => __('Referrers', 'jexi-analytics-pro'),
            'jexi-pro-geographic' => __('Geographic', 'jexi-analytics-pro'),
            'jexi-pro-devices' => __('Devices', 'jexi-analytics-pro'),
            'jexi-pro-campaigns' => __('Campaigns', 'jexi-analytics-pro'),
            'jexi-pro-url-builder' => __('URL Builder', 'jexi-analytics-pro'),
            'jexi-pro-ecommerce' => __('eCommerce', 'jexi-analytics-pro'),
            'jexi-pro-forms' => __('Forms', 'jexi-analytics-pro'),
            'jexi-pro-clicks' => __('Clicks', 'jexi-analytics-pro'),
            'jexi-pro-realtime' => __('Real-Time', 'jexi-analytics-pro'),
            'jexi-pro-search-console' => __('Search Console', 'jexi-analytics-pro'),
            'jexi-pro-email-reports' => __('Email Reports', 'jexi-analytics-pro'),
            'jexi-pro-settings' => __('Settings', 'jexi-analytics-pro')
        );

        foreach ($submenus as $slug => $title) {
            $callback = 'render_' . str_replace(array('jexi-pro-', '-'), array('', '_'), $slug);
            add_submenu_page('jexi-pro', $title, $title, 'manage_options', $slug, array($this, $callback));
        }
    }

    public function enqueue_admin_assets($hook) {
        if (strpos($hook, 'jexi-pro') === false) return;

        wp_enqueue_script('chartjs', 'https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js', array(), '4.4.1', true);
        wp_enqueue_script('sortablejs', 'https://cdn.jsdelivr.net/npm/sortablejs@1.15.0/Sortable.min.js', array(), '1.15.0', true);

        wp_enqueue_script('jexi-pro-admin', JEXI_PRO_PLUGIN_URL . 'assets/js/admin-pro.js', array('jquery', 'chartjs'), JEXI_PRO_VERSION, true);
        wp_enqueue_style('jexi-pro-admin', JEXI_PRO_PLUGIN_URL . 'assets/css/admin-pro.css', array(), JEXI_PRO_VERSION);

        wp_localize_script('jexi-pro-admin', 'jexiProAdmin', array(
            'ajaxUrl' => admin_url('admin-ajax.php'),
            'nonce' => wp_create_nonce('jexi_pro_admin'),
            'strings' => array(
                'loading' => __('Loading...', 'jexi-analytics-pro'),
                'error' => __('Error loading data', 'jexi-analytics-pro'),
                'confirm_delete' => __('Are you sure?', 'jexi-analytics-pro')
            )
        ));
    }

    private function get_date_range() {
        $range = isset($_GET['range']) ? sanitize_text_field($_GET['range']) : 'last_30_days';
        $start = isset($_GET['start']) ? sanitize_text_field($_GET['start']) : '';
        $end = isset($_GET['end']) ? sanitize_text_field($_GET['end']) : '';

        $ranges = array(
            'today' => array(date('Y-m-d'), date('Y-m-d')),
            'yesterday' => array(date('Y-m-d', strtotime('-1 day')), date('Y-m-d', strtotime('-1 day'))),
            'last_7_days' => array(date('Y-m-d', strtotime('-7 days')), date('Y-m-d')),
            'last_30_days' => array(date('Y-m-d', strtotime('-30 days')), date('Y-m-d')),
            'last_90_days' => array(date('Y-m-d', strtotime('-90 days')), date('Y-m-d')),
            'this_month' => array(date('Y-m-01'), date('Y-m-d')),
            'last_month' => array(date('Y-m-01', strtotime('-1 month')), date('Y-m-t', strtotime('-1 month')))
        );

        if ($range === 'custom' && $start && $end) {
            $start_date = $start;
            $end_date = $end;
        } else {
            list($start_date, $end_date) = $ranges[$range] ?? $ranges['last_30_days'];
        }

        return array('range' => $range, 'start' => $start_date, 'end' => $end_date);
    }

    /**
     * Format duration in seconds to human readable format
     */
    public function format_duration($seconds) {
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

    public function render_overview() {
        $date_range = $this->get_date_range();
        $modules = array(
            array('id' => 'quick-stats', 'title' => __('Quick Stats', 'jexi-analytics-pro'), 'type' => 'stats'),
            array('id' => 'visitors-views', 'title' => __('Visitors & Views', 'jexi-analytics-pro'), 'type' => 'chart'),
            array('id' => 'top-pages', 'title' => __('Top Pages', 'jexi-analytics-pro'), 'type' => 'table'),
            array('id' => 'top-referrers', 'title' => __('Top Referrers', 'jexi-analytics-pro'), 'type' => 'table'),
            array('id' => 'new-returning', 'title' => __('New vs Returning', 'jexi-analytics-pro'), 'type' => 'pie'),
            array('id' => 'top-countries', 'title' => __('Top Countries', 'jexi-analytics-pro'), 'type' => 'table'),
            array('id' => 'geographic', 'title' => __('Geographic Distribution', 'jexi-analytics-pro'), 'type' => 'map'),
            array('id' => 'top-campaigns', 'title' => __('Top Campaigns', 'jexi-analytics-pro'), 'type' => 'table'),
            array('id' => 'busiest-time', 'title' => __('Busiest Time of Day', 'jexi-analytics-pro'), 'type' => 'heatmap'),
            array('id' => 'recent-activity', 'title' => __('Recent Activity', 'jexi-analytics-pro'), 'type' => 'list')
        );
        include JEXI_PRO_PLUGIN_DIR . 'admin/views/overview.php';
    }

    public function render_pages() {
        $date_range = $this->get_date_range();
        $data = array(
            'pages' => array(
                'data' => $this->data_handler->get_top_pages($date_range['start'], $date_range['end'], 50),
                'total' => $this->data_handler->get_total_pages_count($date_range['start'], $date_range['end'])
            )
        );
        include JEXI_PRO_PLUGIN_DIR . 'admin/views/pages.php';
    }

    public function render_referrers() {
        $date_range = $this->get_date_range();
        $type = isset($_GET['type']) ? sanitize_text_field($_GET['type']) : 'all';
        $data = array(
            'referrers' => $this->data_handler->get_referrers($date_range['start'], $date_range['end'], $type, 50),
            'by_type' => $this->data_handler->get_referrers_by_type($date_range['start'], $date_range['end'])
        );
        include JEXI_PRO_PLUGIN_DIR . 'admin/views/referrers.php';
    }

    public function render_geographic() {
        $date_range = $this->get_date_range();
        $type = isset($_GET['view']) ? sanitize_text_field($_GET['view']) : 'countries';
        $data = array(
            'type' => $type,
            'locations' => $this->data_handler->get_geographic($date_range['start'], $date_range['end'], $type, 50)
        );
        include JEXI_PRO_PLUGIN_DIR . 'admin/views/geographic.php';
    }

    public function render_devices() {
        $date_range = $this->get_date_range();
        $data = array(
            'devices' => $this->data_handler->get_devices_by_type($date_range['start'], $date_range['end']),
            'browsers' => $this->data_handler->get_browsers($date_range['start'], $date_range['end'], 20),
            'os' => $this->data_handler->get_operating_systems($date_range['start'], $date_range['end'], 20)
        );
        include JEXI_PRO_PLUGIN_DIR . 'admin/views/devices.php';
    }

    public function render_campaigns() {
        $date_range = $this->get_date_range();
        $campaigns_handler = new Jexi_Pro_Campaigns();
        $data = array(
            'campaigns' => $campaigns_handler->get_campaigns_report($date_range['start'], $date_range['end']),
            'totals' => $campaigns_handler->get_campaign_totals($date_range['start'], $date_range['end']),
            'by_medium' => $campaigns_handler->get_by_medium($date_range['start'], $date_range['end']),
            'by_source' => $campaigns_handler->get_by_source($date_range['start'], $date_range['end'])
        );
        include JEXI_PRO_PLUGIN_DIR . 'admin/views/campaigns.php';
    }

    public function render_url_builder() {
        $builder = new Jexi_Pro_Campaign_URL_Builder();
        $saved_urls = $builder->get_saved_urls();
        include JEXI_PRO_PLUGIN_DIR . 'admin/views/url-builder.php';
    }

    public function render_ecommerce() {
        $date_range = $this->get_date_range();
        $ecommerce = new Jexi_Pro_Ecommerce();
        $data = array(
            'stats' => $ecommerce->get_overview_stats($date_range['start'], $date_range['end']),
            'by_referrer' => $ecommerce->get_sales_by_referrer($date_range['start'], $date_range['end']),
            'by_landing' => $ecommerce->get_sales_by_landing_page($date_range['start'], $date_range['end']),
            'by_campaign' => $ecommerce->get_sales_by_campaign($date_range['start'], $date_range['end']),
            'orders' => $ecommerce->get_recent_orders($date_range['start'], $date_range['end'], 20)
        );
        include JEXI_PRO_PLUGIN_DIR . 'admin/views/ecommerce.php';
    }

    public function render_forms() {
        $date_range = $this->get_date_range();
        $forms_handler = new Jexi_Pro_Form_Tracking();
        $data = array(
            'stats' => $forms_handler->get_form_totals($date_range['start'], $date_range['end']),
            'forms' => $forms_handler->get_forms_report($date_range['start'], $date_range['end']),
            'form_list' => $forms_handler->get_form_list(),
            'plugins' => $forms_handler->get_active_plugins(),
            'recent' => $forms_handler->get_recent_submissions(20)
        );
        include JEXI_PRO_PLUGIN_DIR . 'admin/views/forms.php';
    }

    public function render_clicks() {
        $date_range = $this->get_date_range();
        $clicks_handler = new Jexi_Pro_Click_Tracking();
        $data = array(
            'clicks' => $clicks_handler->get_clicks_report($date_range['start'], $date_range['end']),
            'by_type' => $clicks_handler->get_click_totals($date_range['start'], $date_range['end']),
            'downloads' => $clicks_handler->get_top_downloads($date_range['start'], $date_range['end'], 10)
        );
        include JEXI_PRO_PLUGIN_DIR . 'admin/views/clicks.php';
    }

    public function render_realtime() {
        $realtime = new Jexi_Pro_Realtime();
        $data = $realtime->get_all_data();
        include JEXI_PRO_PLUGIN_DIR . 'admin/views/realtime.php';
    }

    public function render_search_console() {
        $gsc = new Jexi_Pro_Google_Search_Console();
        $date_range = $this->get_date_range();

        $data = array(
            'connected' => $gsc->is_connected(),
            'auth_url' => $gsc->get_auth_url(),
            'property' => get_option('jexi_pro_gsc_property', ''),
            'stats' => array(),
            'queries' => array(),
            'pages' => array(),
            'countries' => array(),
            'devices' => array()
        );

        if ($data['connected']) {
            $data['stats'] = $gsc->get_totals($date_range['start'], $date_range['end']);
            $data['queries'] = $gsc->get_top_queries($date_range['start'], $date_range['end']);
            $data['pages'] = $gsc->get_top_pages($date_range['start'], $date_range['end']);
            $data['countries'] = $gsc->get_by_country($date_range['start'], $date_range['end']);
            $data['devices'] = $gsc->get_by_device($date_range['start'], $date_range['end']);
        }

        include JEXI_PRO_PLUGIN_DIR . 'admin/views/search-console.php';
    }

    public function render_email_reports() {
        $email_reports = new Jexi_Pro_Email_Reports();
        $data = array(
            'schedules' => $email_reports->get_schedules(),
            'settings' => get_option('jexi_pro_email_settings', array()),
            'history' => $email_reports->get_history(10)
        );
        include JEXI_PRO_PLUGIN_DIR . 'admin/views/email-reports.php';
    }

    public function render_settings() {
        $settings = get_option('jexi_pro_settings', array());
        include JEXI_PRO_PLUGIN_DIR . 'admin/views/settings.php';
    }

    public function register_settings() {
        register_setting('jexi_pro_options', 'jexi_pro_options');
    }

    public function handle_gsc_callback() {
        if (isset($_GET['page']) && $_GET['page'] === 'jexi-pro-search-console' && isset($_GET['code'])) {
            $gsc = new Jexi_Pro_Google_Search_Console();
            $result = $gsc->exchange_code(sanitize_text_field($_GET['code']));

            if (is_wp_error($result)) {
                wp_redirect(admin_url('admin.php?page=jexi-pro-search-console&error=1'));
            } else {
                wp_redirect(admin_url('admin.php?page=jexi-pro-search-console&connected=1'));
            }
            exit;
        }
    }

    public function ajax_get_data() {
        check_ajax_referer('jexi_pro_admin', 'nonce');
        if (!current_user_can('manage_options')) wp_send_json_error('Unauthorized');

        $type = sanitize_text_field($_POST['type'] ?? '');
        $start = sanitize_text_field($_POST['start'] ?? '');
        $end = sanitize_text_field($_POST['end'] ?? '');

        switch ($type) {
            case 'overview':
                $data = $this->data_handler->get_overview_stats($start, $end);
                break;
            case 'chart':
                $data = $this->data_handler->get_chart_data($start, $end);
                break;
            case 'realtime':
                $realtime = new Jexi_Pro_Realtime();
                $data = $realtime->get_all_data();
                break;
            default:
                wp_send_json_error('Invalid type');
        }

        wp_send_json_success($data);
    }

    public function ajax_save_campaign() {
        check_ajax_referer('jexi_pro_admin', 'nonce');
        if (!current_user_can('manage_options')) wp_send_json_error('Unauthorized');

        $builder = new Jexi_Pro_Campaign_URL_Builder();
        $result = $builder->create_campaign_url($_POST);

        if (is_wp_error($result)) {
            wp_send_json_error($result->get_error_message());
        }

        wp_send_json_success($result);
    }

    public function ajax_save_pattern() {
        check_ajax_referer('jexi_pro_admin', 'nonce');
        if (!current_user_can('manage_options')) wp_send_json_error('Unauthorized');

        $clicks = new Jexi_Pro_Click_Tracking();
        $result = $clicks->save_pattern($_POST);

        wp_send_json_success($result);
    }

    public function ajax_save_email_schedule() {
        check_ajax_referer('jexi_pro_admin', 'nonce');
        if (!current_user_can('manage_options')) wp_send_json_error('Unauthorized');

        $email = new Jexi_Pro_Email_Reports();
        $result = $email->save_schedule($_POST);

        wp_send_json_success($result);
    }

    public function ajax_send_test_email() {
        check_ajax_referer('jexi_pro_admin', 'nonce');
        if (!current_user_can('manage_options')) wp_send_json_error('Unauthorized');

        $email = sanitize_email($_POST['email'] ?? '');
        if (!is_email($email)) wp_send_json_error('Invalid email');

        $reports = new Jexi_Pro_Email_Reports();
        $result = $reports->send_test($email);

        wp_send_json_success($result);
    }

    public function ajax_export() {
        check_ajax_referer('jexi_pro_admin', 'nonce');
        if (!current_user_can('manage_options')) wp_send_json_error('Unauthorized');

        // Export logic here
        wp_send_json_success(array('message' => 'Export ready'));
    }
}

new Jexi_Pro_Admin();
