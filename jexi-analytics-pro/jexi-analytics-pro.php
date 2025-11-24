<?php
/**
 * Plugin Name: Jexi Analytics Pro
 * Plugin URI: https://jexi.dev/analytics-pro
 * Description: The ultimate privacy-focused analytics solution for WordPress. Includes campaign tracking, eCommerce analytics, form tracking, click tracking, email reports, Google Search Console integration, and more.
 * Version: 1.0.0
 * Author: Jexi
 * Author URI: https://jexi.dev
 * License: GPL v2 or later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: jexi-analytics-pro
 * Domain Path: /languages
 * Requires at least: 5.0
 * Requires PHP: 7.4
 */

// Prevent direct access
if (!defined('ABSPATH')) {
    exit;
}

// Plugin constants
define('JEXI_PRO_VERSION', '1.0.0');
define('JEXI_PRO_PLUGIN_DIR', plugin_dir_path(__FILE__));
define('JEXI_PRO_PLUGIN_URL', plugin_dir_url(__FILE__));
define('JEXI_PRO_PLUGIN_BASENAME', plugin_basename(__FILE__));

/**
 * Main Pro Plugin Class
 */
class Jexi_Analytics_Pro {

    private static $instance = null;
    private $db_version = '1.0.0';

    public static function get_instance() {
        if (null === self::$instance) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    private function __construct() {
        $this->includes();
        $this->init_hooks();
        $this->init_integrations();
    }

    private function includes() {
        // Core classes
        require_once JEXI_PRO_PLUGIN_DIR . 'includes/class-database-pro.php';
        require_once JEXI_PRO_PLUGIN_DIR . 'includes/class-tracker-pro.php';
        require_once JEXI_PRO_PLUGIN_DIR . 'includes/class-data-handler-pro.php';
        require_once JEXI_PRO_PLUGIN_DIR . 'includes/class-geo-locator.php';
        require_once JEXI_PRO_PLUGIN_DIR . 'includes/class-device-detector.php';

        // Pro features
        require_once JEXI_PRO_PLUGIN_DIR . 'includes/class-campaigns.php';
        require_once JEXI_PRO_PLUGIN_DIR . 'includes/class-campaign-url-builder.php';
        require_once JEXI_PRO_PLUGIN_DIR . 'includes/class-click-tracking.php';
        require_once JEXI_PRO_PLUGIN_DIR . 'includes/class-form-tracking.php';
        require_once JEXI_PRO_PLUGIN_DIR . 'includes/class-ecommerce.php';
        require_once JEXI_PRO_PLUGIN_DIR . 'includes/class-email-reports.php';
        require_once JEXI_PRO_PLUGIN_DIR . 'includes/class-solo-reports.php';
        require_once JEXI_PRO_PLUGIN_DIR . 'includes/class-overview-dashboard.php';
        require_once JEXI_PRO_PLUGIN_DIR . 'includes/class-google-search-console.php';
        require_once JEXI_PRO_PLUGIN_DIR . 'includes/class-realtime-pro.php';

        // Integrations
        require_once JEXI_PRO_PLUGIN_DIR . 'includes/integrations/ecommerce/class-woocommerce.php';
        require_once JEXI_PRO_PLUGIN_DIR . 'includes/integrations/ecommerce/class-easy-digital-downloads.php';
        require_once JEXI_PRO_PLUGIN_DIR . 'includes/integrations/ecommerce/class-surecart.php';
        require_once JEXI_PRO_PLUGIN_DIR . 'includes/integrations/forms/class-form-integrations.php';

        if (is_admin()) {
            require_once JEXI_PRO_PLUGIN_DIR . 'admin/class-admin-pro.php';
        }
    }

    private function init_hooks() {
        register_activation_hook(__FILE__, array($this, 'activate'));
        register_deactivation_hook(__FILE__, array($this, 'deactivate'));

        add_action('init', array($this, 'init'));
        add_action('wp_enqueue_scripts', array($this, 'enqueue_tracking_scripts'));

        // AJAX handlers
        add_action('wp_ajax_jexi_pro_track_view', array($this, 'ajax_track_view'));
        add_action('wp_ajax_nopriv_jexi_pro_track_view', array($this, 'ajax_track_view'));
        add_action('wp_ajax_jexi_pro_track_heartbeat', array($this, 'ajax_track_heartbeat'));
        add_action('wp_ajax_nopriv_jexi_pro_track_heartbeat', array($this, 'ajax_track_heartbeat'));
        add_action('wp_ajax_jexi_pro_track_click', array($this, 'ajax_track_click'));
        add_action('wp_ajax_nopriv_jexi_pro_track_click', array($this, 'ajax_track_click'));

        // Scheduled events
        add_action('jexi_pro_send_email_reports', array($this, 'send_scheduled_email_reports'));
        add_action('jexi_pro_cleanup_data', array($this, 'cleanup_old_data'));
    }

    private function init_integrations() {
        // Initialize eCommerce integrations
        if (class_exists('WooCommerce')) {
            new Jexi_Pro_WooCommerce();
        }
        if (class_exists('Easy_Digital_Downloads')) {
            new Jexi_Pro_EDD();
        }
        if (defined('SURECART_PLUGIN_FILE')) {
            new Jexi_Pro_SureCart();
        }

        // Initialize form integrations
        new Jexi_Pro_Form_Integrations();
    }

    public function activate() {
        $database = new Jexi_Pro_Database();
        $database->create_tables();

        // Set default options
        $default_options = array(
            'track_logged_in' => true,
            'track_admin' => false,
            'exclude_bots' => true,
            'data_retention' => 365,
            'anonymize_ip' => true,
            'enable_campaigns' => true,
            'enable_click_tracking' => true,
            'enable_form_tracking' => true,
            'enable_ecommerce' => true,
            'email_reports_enabled' => false,
            'email_reports_recipients' => array(),
            'email_reports_frequency' => 'weekly',
            'email_reports_day' => 'monday',
            'email_reports_time' => '09:00',
            'email_reports_color' => '#6366f1',
            'gsc_connected' => false,
            'gsc_access_token' => '',
            'gsc_refresh_token' => '',
            'gsc_property' => '',
            'click_patterns' => array(),
            'realtime_interval' => 10
        );

        add_option('jexi_pro_options', $default_options);
        add_option('jexi_pro_db_version', $this->db_version);

        // Schedule events
        if (!wp_next_scheduled('jexi_pro_cleanup_data')) {
            wp_schedule_event(time(), 'daily', 'jexi_pro_cleanup_data');
        }

        flush_rewrite_rules();
    }

    public function deactivate() {
        wp_clear_scheduled_hook('jexi_pro_cleanup_data');
        wp_clear_scheduled_hook('jexi_pro_send_email_reports');
        flush_rewrite_rules();
    }

    public function init() {
        load_plugin_textdomain('jexi-analytics-pro', false, dirname(JEXI_PRO_PLUGIN_BASENAME) . '/languages');

        // Schedule email reports if enabled
        $options = get_option('jexi_pro_options', array());
        if (!empty($options['email_reports_enabled'])) {
            $this->schedule_email_reports();
        }
    }

    public function enqueue_tracking_scripts() {
        if (!$this->should_track()) {
            return;
        }

        wp_enqueue_script(
            'jexi-pro-tracker',
            JEXI_PRO_PLUGIN_URL . 'assets/js/tracker-pro.js',
            array(),
            JEXI_PRO_VERSION,
            true
        );

        global $post;
        $options = get_option('jexi_pro_options', array());

        $page_data = array(
            'ajax_url' => admin_url('admin-ajax.php'),
            'nonce' => wp_create_nonce('jexi_pro_track'),
            'page_id' => is_singular() && $post ? $post->ID : 0,
            'page_type' => $this->get_page_type(),
            'page_title' => wp_get_document_title(),
            'page_url' => $this->get_current_url(),
            'is_singular' => is_singular() ? 1 : 0,
            'heartbeat_interval' => 15000,
            'click_tracking' => !empty($options['enable_click_tracking']),
            'click_patterns' => $options['click_patterns'] ?? array(),
            'utm_params' => $this->get_utm_params()
        );

        wp_localize_script('jexi-pro-tracker', 'jexiProAnalytics', $page_data);
    }

    private function should_track() {
        $options = get_option('jexi_pro_options', array());

        if (is_admin()) return false;
        if (current_user_can('manage_options') && empty($options['track_admin'])) return false;
        if (is_user_logged_in() && empty($options['track_logged_in'])) return false;
        if (is_feed() || is_robots() || is_trackback()) return false;

        return true;
    }

    private function get_page_type() {
        if (is_front_page()) return 'front_page';
        if (is_home()) return 'blog';
        if (function_exists('is_shop') && is_shop()) return 'shop';
        if (function_exists('is_product') && is_product()) return 'product';
        if (function_exists('is_cart') && is_cart()) return 'cart';
        if (function_exists('is_checkout') && is_checkout()) return 'checkout';
        if (is_single()) return 'post';
        if (is_page()) return 'page';
        if (is_category()) return 'category';
        if (is_tag()) return 'tag';
        if (is_author()) return 'author';
        if (is_archive()) return 'archive';
        if (is_search()) return 'search';
        if (is_404()) return '404';
        return 'other';
    }

    private function get_current_url() {
        global $wp;
        return home_url(add_query_arg(array(), $wp->request));
    }

    private function get_utm_params() {
        return array(
            'utm_source' => isset($_GET['utm_source']) ? sanitize_text_field($_GET['utm_source']) : '',
            'utm_medium' => isset($_GET['utm_medium']) ? sanitize_text_field($_GET['utm_medium']) : '',
            'utm_campaign' => isset($_GET['utm_campaign']) ? sanitize_text_field($_GET['utm_campaign']) : '',
            'utm_term' => isset($_GET['utm_term']) ? sanitize_text_field($_GET['utm_term']) : '',
            'utm_content' => isset($_GET['utm_content']) ? sanitize_text_field($_GET['utm_content']) : ''
        );
    }

    public function ajax_track_view() {
        if (!wp_verify_nonce($_POST['nonce'] ?? '', 'jexi_pro_track')) {
            wp_send_json_error('Invalid nonce');
        }
        $tracker = new Jexi_Pro_Tracker();
        $result = $tracker->track_view($_POST);
        if ($result) {
            wp_send_json_success(array('session_id' => $result));
        } else {
            wp_send_json_error('Tracking failed');
        }
    }

    public function ajax_track_heartbeat() {
        if (!wp_verify_nonce($_POST['nonce'] ?? '', 'jexi_pro_track')) {
            wp_send_json_error('Invalid nonce');
        }
        $tracker = new Jexi_Pro_Tracker();
        $result = $tracker->update_session_duration($_POST);
        wp_send_json_success($result);
    }

    public function ajax_track_click() {
        if (!wp_verify_nonce($_POST['nonce'] ?? '', 'jexi_pro_track')) {
            wp_send_json_error('Invalid nonce');
        }
        $click_tracking = new Jexi_Pro_Click_Tracking();
        $result = $click_tracking->track_click($_POST);
        wp_send_json_success($result);
    }

    public function send_scheduled_email_reports() {
        $email_reports = new Jexi_Pro_Email_Reports();
        $email_reports->send_scheduled_reports();
    }

    private function schedule_email_reports() {
        $options = get_option('jexi_pro_options', array());
        $frequency = $options['email_reports_frequency'] ?? 'weekly';

        $hook = 'jexi_pro_send_email_reports';
        $existing = wp_next_scheduled($hook);

        if ($existing) {
            wp_unschedule_event($existing, $hook);
        }

        $schedule = $frequency === 'daily' ? 'daily' : ($frequency === 'monthly' ? 'monthly' : 'weekly');
        if (!wp_next_scheduled($hook)) {
            wp_schedule_event(time(), $schedule, $hook);
        }
    }

    public function cleanup_old_data() {
        $options = get_option('jexi_pro_options', array());
        $retention_days = isset($options['data_retention']) ? intval($options['data_retention']) : 365;

        if ($retention_days <= 0) return;

        global $wpdb;
        $cutoff = date('Y-m-d H:i:s', strtotime("-{$retention_days} days"));

        $tables = array('sessions', 'views', 'clicks', 'conversions', 'form_submissions');
        foreach ($tables as $table) {
            $table_name = $wpdb->prefix . 'jexi_pro_' . $table;
            $wpdb->query($wpdb->prepare("DELETE FROM {$table_name} WHERE created_at < %s", $cutoff));
        }
    }
}

function jexi_pro() {
    return Jexi_Analytics_Pro::get_instance();
}

jexi_pro();
