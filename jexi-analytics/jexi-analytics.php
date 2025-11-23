<?php
/**
 * Plugin Name: Jexi Analytics
 * Plugin URI: https://jexi.dev/analytics
 * Description: A comprehensive, privacy-focused analytics solution for WordPress. Track visitors, page views, referrers, geographic data, and devices - all without external services.
 * Version: 1.0.0
 * Author: Jexi
 * Author URI: https://jexi.dev
 * License: GPL v2 or later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: jexi-analytics
 * Domain Path: /languages
 * Requires at least: 5.0
 * Requires PHP: 7.4
 */

// Prevent direct access
if (!defined('ABSPATH')) {
    exit;
}

// Plugin constants
define('JEXI_ANALYTICS_VERSION', '1.0.0');
define('JEXI_ANALYTICS_PLUGIN_DIR', plugin_dir_path(__FILE__));
define('JEXI_ANALYTICS_PLUGIN_URL', plugin_dir_url(__FILE__));
define('JEXI_ANALYTICS_PLUGIN_BASENAME', plugin_basename(__FILE__));

/**
 * Main Plugin Class
 */
class Jexi_Analytics {

    /**
     * Single instance of the class
     */
    private static $instance = null;

    /**
     * Database version
     */
    private $db_version = '1.0.0';

    /**
     * Get single instance
     */
    public static function get_instance() {
        if (null === self::$instance) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    /**
     * Constructor
     */
    private function __construct() {
        $this->includes();
        $this->init_hooks();
    }

    /**
     * Include required files
     */
    private function includes() {
        require_once JEXI_ANALYTICS_PLUGIN_DIR . 'includes/class-database.php';
        require_once JEXI_ANALYTICS_PLUGIN_DIR . 'includes/class-tracker.php';
        require_once JEXI_ANALYTICS_PLUGIN_DIR . 'includes/class-data-handler.php';
        require_once JEXI_ANALYTICS_PLUGIN_DIR . 'includes/class-geo-locator.php';
        require_once JEXI_ANALYTICS_PLUGIN_DIR . 'includes/class-device-detector.php';

        if (is_admin()) {
            require_once JEXI_ANALYTICS_PLUGIN_DIR . 'admin/class-admin.php';
        }
    }

    /**
     * Initialize hooks
     */
    private function init_hooks() {
        register_activation_hook(__FILE__, array($this, 'activate'));
        register_deactivation_hook(__FILE__, array($this, 'deactivate'));

        add_action('init', array($this, 'init'));
        add_action('wp_enqueue_scripts', array($this, 'enqueue_tracking_script'));
        add_action('wp_ajax_jexi_track_view', array($this, 'ajax_track_view'));
        add_action('wp_ajax_nopriv_jexi_track_view', array($this, 'ajax_track_view'));
        add_action('wp_ajax_jexi_track_heartbeat', array($this, 'ajax_track_heartbeat'));
        add_action('wp_ajax_nopriv_jexi_track_heartbeat', array($this, 'ajax_track_heartbeat'));
    }

    /**
     * Plugin activation
     */
    public function activate() {
        $database = new Jexi_Analytics_Database();
        $database->create_tables();

        // Set default options
        $default_options = array(
            'track_logged_in' => true,
            'track_admin' => false,
            'exclude_bots' => true,
            'data_retention' => 365,
            'anonymize_ip' => true
        );

        add_option('jexi_analytics_options', $default_options);
        add_option('jexi_analytics_db_version', $this->db_version);

        // Clear any cached data
        delete_transient('jexi_analytics_dashboard_data');

        // Flush rewrite rules
        flush_rewrite_rules();
    }

    /**
     * Plugin deactivation
     */
    public function deactivate() {
        // Clear scheduled hooks
        wp_clear_scheduled_hook('jexi_analytics_cleanup');

        // Clear transients
        delete_transient('jexi_analytics_dashboard_data');

        flush_rewrite_rules();
    }

    /**
     * Initialize plugin
     */
    public function init() {
        load_plugin_textdomain('jexi-analytics', false, dirname(JEXI_ANALYTICS_PLUGIN_BASENAME) . '/languages');

        // Schedule cleanup if not already scheduled
        if (!wp_next_scheduled('jexi_analytics_cleanup')) {
            wp_schedule_event(time(), 'daily', 'jexi_analytics_cleanup');
        }

        add_action('jexi_analytics_cleanup', array($this, 'cleanup_old_data'));
    }

    /**
     * Enqueue tracking script on frontend
     */
    public function enqueue_tracking_script() {
        // Don't track if conditions not met
        if (!$this->should_track()) {
            return;
        }

        wp_enqueue_script(
            'jexi-analytics-tracker',
            JEXI_ANALYTICS_PLUGIN_URL . 'assets/js/tracker.js',
            array(),
            JEXI_ANALYTICS_VERSION,
            true
        );

        // Prepare tracking data
        global $post;
        $page_data = array(
            'ajax_url' => admin_url('admin-ajax.php'),
            'nonce' => wp_create_nonce('jexi_analytics_track'),
            'page_id' => is_singular() && $post ? $post->ID : 0,
            'page_type' => $this->get_page_type(),
            'page_title' => wp_get_document_title(),
            'page_url' => $this->get_current_url(),
            'is_singular' => is_singular() ? 1 : 0,
            'heartbeat_interval' => 15000 // 15 seconds
        );

        wp_localize_script('jexi-analytics-tracker', 'jexiAnalytics', $page_data);
    }

    /**
     * Check if current page should be tracked
     */
    private function should_track() {
        $options = get_option('jexi_analytics_options', array());

        // Don't track admin pages
        if (is_admin()) {
            return false;
        }

        // Check if user is logged in admin
        if (current_user_can('manage_options') && empty($options['track_admin'])) {
            return false;
        }

        // Check if tracking logged in users
        if (is_user_logged_in() && empty($options['track_logged_in'])) {
            return false;
        }

        // Don't track feeds, robots.txt, etc.
        if (is_feed() || is_robots() || is_trackback()) {
            return false;
        }

        return true;
    }

    /**
     * Get current page type
     */
    private function get_page_type() {
        if (is_front_page()) return 'front_page';
        if (is_home()) return 'blog';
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

    /**
     * Get current URL
     */
    private function get_current_url() {
        global $wp;
        return home_url(add_query_arg(array(), $wp->request));
    }

    /**
     * AJAX handler for tracking page views
     */
    public function ajax_track_view() {
        // Verify nonce
        if (!wp_verify_nonce($_POST['nonce'] ?? '', 'jexi_analytics_track')) {
            wp_send_json_error('Invalid nonce');
        }

        $tracker = new Jexi_Analytics_Tracker();
        $result = $tracker->track_view($_POST);

        if ($result) {
            wp_send_json_success(array('session_id' => $result));
        } else {
            wp_send_json_error('Tracking failed');
        }
    }

    /**
     * AJAX handler for heartbeat (session duration)
     */
    public function ajax_track_heartbeat() {
        if (!wp_verify_nonce($_POST['nonce'] ?? '', 'jexi_analytics_track')) {
            wp_send_json_error('Invalid nonce');
        }

        $tracker = new Jexi_Analytics_Tracker();
        $result = $tracker->update_session_duration($_POST);

        wp_send_json_success($result);
    }

    /**
     * Cleanup old data based on retention settings
     */
    public function cleanup_old_data() {
        $options = get_option('jexi_analytics_options', array());
        $retention_days = isset($options['data_retention']) ? intval($options['data_retention']) : 365;

        if ($retention_days <= 0) {
            return; // Keep forever
        }

        global $wpdb;
        $cutoff_date = date('Y-m-d H:i:s', strtotime("-{$retention_days} days"));

        $wpdb->query($wpdb->prepare(
            "DELETE FROM {$wpdb->prefix}jexi_analytics_views WHERE created_at < %s",
            $cutoff_date
        ));

        $wpdb->query($wpdb->prepare(
            "DELETE FROM {$wpdb->prefix}jexi_analytics_sessions WHERE created_at < %s",
            $cutoff_date
        ));
    }
}

// Initialize the plugin
function jexi_analytics() {
    return Jexi_Analytics::get_instance();
}

// Start the plugin
jexi_analytics();
