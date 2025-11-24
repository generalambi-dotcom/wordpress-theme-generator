<?php
/**
 * Form Tracking Class
 * Track form submissions from 20+ form plugins
 */

if (!defined('ABSPATH')) {
    exit;
}

class Jexi_Pro_Form_Tracking {

    /**
     * Track a form submission
     */
    public function track_submission($form_data) {
        global $wpdb;

        $forms_table = Jexi_Pro_Database::get_table('form_submissions');

        // Get session data if available
        $session_data = $this->get_current_session();

        $insert_data = array(
            'session_id' => $session_data['session_id'] ?? '',
            'visitor_id' => $session_data['visitor_id'] ?? '',
            'form_id' => sanitize_text_field($form_data['form_id'] ?? ''),
            'form_name' => sanitize_text_field($form_data['form_name'] ?? ''),
            'form_plugin' => sanitize_text_field($form_data['plugin'] ?? 'unknown'),
            'page_url' => esc_url_raw($form_data['page_url'] ?? ''),
            'page_title' => sanitize_text_field($form_data['page_title'] ?? ''),
            'utm_source' => $session_data['utm_source'] ?? '',
            'utm_medium' => $session_data['utm_medium'] ?? '',
            'utm_campaign' => $session_data['utm_campaign'] ?? '',
            'referrer_domain' => $session_data['referrer_domain'] ?? '',
            'created_at' => current_time('mysql')
        );

        return $wpdb->insert($forms_table, $insert_data);
    }

    /**
     * Get current session data from cookie/header
     */
    private function get_current_session() {
        // Try to get from cookie or recent session
        $session_id = isset($_COOKIE['jexi_session']) ? sanitize_text_field($_COOKIE['jexi_session']) : '';

        if (empty($session_id)) {
            return array();
        }

        global $wpdb;
        $sessions_table = Jexi_Pro_Database::get_table('sessions');

        $session = $wpdb->get_row($wpdb->prepare(
            "SELECT * FROM {$sessions_table} WHERE session_id = %s",
            $session_id
        ), ARRAY_A);

        return $session ?: array();
    }

    /**
     * Get forms report
     */
    public function get_forms_report($start_date, $end_date, $filters = array()) {
        global $wpdb;

        $forms_table = Jexi_Pro_Database::get_table('form_submissions');
        $sessions_table = Jexi_Pro_Database::get_table('sessions');

        $where = "WHERE f.created_at BETWEEN %s AND %s";
        $params = array($start_date . ' 00:00:00', $end_date . ' 23:59:59');

        if (!empty($filters['form_plugin'])) {
            $where .= " AND f.form_plugin = %s";
            $params[] = $filters['form_plugin'];
        }
        if (!empty($filters['form_id'])) {
            $where .= " AND f.form_id = %s";
            $params[] = $filters['form_id'];
        }

        // Get total sessions for conversion rate
        $total_sessions = $wpdb->get_var($wpdb->prepare(
            "SELECT COUNT(DISTINCT session_id) FROM {$sessions_table}
            WHERE created_at BETWEEN %s AND %s",
            $start_date . ' 00:00:00',
            $end_date . ' 23:59:59'
        ));

        $results = $wpdb->get_results($wpdb->prepare(
            "SELECT
                f.form_id,
                f.form_name,
                f.form_plugin,
                COUNT(*) as submissions,
                COUNT(DISTINCT f.visitor_id) as unique_submitters
            FROM {$forms_table} f
            {$where}
            GROUP BY f.form_id, f.form_name
            ORDER BY submissions DESC",
            $params
        ));

        // Calculate conversion rates
        foreach ($results as &$row) {
            $row->conversion_rate = $total_sessions > 0
                ? round(($row->submissions / $total_sessions) * 100, 2)
                : 0;
        }

        return array(
            'forms' => $results,
            'total_sessions' => $total_sessions
        );
    }

    /**
     * Get form submissions by referrer
     */
    public function get_submissions_by_referrer($start_date, $end_date, $form_id = '') {
        global $wpdb;
        $forms_table = Jexi_Pro_Database::get_table('form_submissions');

        $where = "WHERE created_at BETWEEN %s AND %s";
        $params = array($start_date . ' 00:00:00', $end_date . ' 23:59:59');

        if (!empty($form_id)) {
            $where .= " AND form_id = %s";
            $params[] = $form_id;
        }

        return $wpdb->get_results($wpdb->prepare(
            "SELECT
                referrer_domain,
                COUNT(*) as submissions,
                COUNT(DISTINCT visitor_id) as visitors
            FROM {$forms_table}
            {$where}
            AND referrer_domain IS NOT NULL AND referrer_domain != ''
            GROUP BY referrer_domain
            ORDER BY submissions DESC
            LIMIT 20",
            $params
        ));
    }

    /**
     * Get form submissions by campaign
     */
    public function get_submissions_by_campaign($start_date, $end_date, $form_id = '') {
        global $wpdb;
        $forms_table = Jexi_Pro_Database::get_table('form_submissions');

        $where = "WHERE created_at BETWEEN %s AND %s AND utm_campaign != ''";
        $params = array($start_date . ' 00:00:00', $end_date . ' 23:59:59');

        if (!empty($form_id)) {
            $where .= " AND form_id = %s";
            $params[] = $form_id;
        }

        return $wpdb->get_results($wpdb->prepare(
            "SELECT
                utm_source,
                utm_medium,
                utm_campaign,
                COUNT(*) as submissions
            FROM {$forms_table}
            {$where}
            GROUP BY utm_campaign
            ORDER BY submissions DESC
            LIMIT 20",
            $params
        ));
    }

    /**
     * Get form totals
     */
    public function get_form_totals($start_date, $end_date) {
        global $wpdb;
        $forms_table = Jexi_Pro_Database::get_table('form_submissions');
        $sessions_table = Jexi_Pro_Database::get_table('sessions');

        $submissions = $wpdb->get_var($wpdb->prepare(
            "SELECT COUNT(*) FROM {$forms_table}
            WHERE created_at BETWEEN %s AND %s",
            $start_date . ' 00:00:00',
            $end_date . ' 23:59:59'
        ));

        $sessions = $wpdb->get_var($wpdb->prepare(
            "SELECT COUNT(DISTINCT session_id) FROM {$sessions_table}
            WHERE created_at BETWEEN %s AND %s",
            $start_date . ' 00:00:00',
            $end_date . ' 23:59:59'
        ));

        return array(
            'total_submissions' => intval($submissions),
            'total_sessions' => intval($sessions),
            'conversion_rate' => $sessions > 0 ? round(($submissions / $sessions) * 100, 2) : 0
        );
    }

    /**
     * Get list of forms
     */
    public function get_form_list() {
        global $wpdb;
        $forms_table = Jexi_Pro_Database::get_table('form_submissions');

        return $wpdb->get_results(
            "SELECT DISTINCT form_id, form_name, form_plugin
            FROM {$forms_table}
            WHERE form_id IS NOT NULL AND form_id != ''
            ORDER BY form_name ASC"
        );
    }

    /**
     * Get active form plugins
     */
    public function get_active_plugins() {
        global $wpdb;
        $forms_table = Jexi_Pro_Database::get_table('form_submissions');

        $results = $wpdb->get_col(
            "SELECT DISTINCT form_plugin FROM {$forms_table} WHERE form_plugin IS NOT NULL"
        );

        return $results ?: array();
    }

    /**
     * Get recent submissions
     */
    public function get_recent_submissions($limit = 20) {
        global $wpdb;
        $forms_table = Jexi_Pro_Database::get_table('form_submissions');
        $sessions_table = Jexi_Pro_Database::get_table('sessions');

        return $wpdb->get_results($wpdb->prepare(
            "SELECT f.*, s.country_code, s.country_name
            FROM {$forms_table} f
            LEFT JOIN {$sessions_table} s ON f.session_id = s.session_id
            ORDER BY f.created_at DESC
            LIMIT %d",
            $limit
        ));
    }

    /**
     * Get supported form plugins
     */
    public function get_supported_plugins() {
        return array(
            'contact_form_7' => 'Contact Form 7',
            'wpforms' => 'WPForms',
            'gravity_forms' => 'Gravity Forms',
            'ninja_forms' => 'Ninja Forms',
            'formidable' => 'Formidable Forms',
            'fluent_forms' => 'Fluent Forms',
            'elementor_pro' => 'Elementor Pro',
            'forminator' => 'Forminator',
            'happy_forms' => 'HappyForms',
            'caldera' => 'Caldera Forms',
            'ws_form' => 'WS Form',
            'everest_forms' => 'Everest Forms',
            'metform' => 'MetForm',
            'kali_forms' => 'Kali Forms',
            'weforms' => 'weForms',
            'convert_pro' => 'Convert Pro',
            'mailchimp_forms' => 'Mailchimp Forms',
            'hubspot' => 'HubSpot Forms',
            'jetpack' => 'Jetpack Contact Form',
            'custom' => 'Custom Form'
        );
    }

    /**
     * Get chart data
     */
    public function get_chart_data($start_date, $end_date, $form_id = '') {
        global $wpdb;
        $forms_table = Jexi_Pro_Database::get_table('form_submissions');

        $where = "WHERE created_at BETWEEN %s AND %s";
        $params = array($start_date . ' 00:00:00', $end_date . ' 23:59:59');

        if (!empty($form_id)) {
            $where .= " AND form_id = %s";
            $params[] = $form_id;
        }

        $data = $wpdb->get_results($wpdb->prepare(
            "SELECT DATE(created_at) as date, COUNT(*) as submissions
            FROM {$forms_table}
            {$where}
            GROUP BY DATE(created_at)
            ORDER BY date ASC",
            $params
        ));

        $labels = array();
        $submissions = array();
        $data_map = array();

        foreach ($data as $row) {
            $data_map[$row->date] = intval($row->submissions);
        }

        $current = new DateTime($start_date);
        $end = new DateTime($end_date);
        $end->modify('+1 day');

        while ($current < $end) {
            $date_key = $current->format('Y-m-d');
            $labels[] = $current->format('M j');
            $submissions[] = $data_map[$date_key] ?? 0;
            $current->modify('+1 day');
        }

        return array(
            'labels' => $labels,
            'datasets' => array(
                array(
                    'label' => __('Submissions', 'jexi-analytics-pro'),
                    'data' => $submissions,
                    'borderColor' => '#10b981',
                    'backgroundColor' => 'rgba(16, 185, 129, 0.1)',
                    'fill' => true
                )
            )
        );
    }
}

/**
 * PHP hook for custom form tracking
 * Usage: do_action('jexi_track_form_submission', $form_id, $form_name);
 */
add_action('jexi_track_form_submission', function($form_id, $form_name = '') {
    $tracker = new Jexi_Pro_Form_Tracking();
    $tracker->track_submission(array(
        'form_id' => $form_id,
        'form_name' => $form_name,
        'plugin' => 'custom',
        'page_url' => isset($_SERVER['HTTP_REFERER']) ? $_SERVER['HTTP_REFERER'] : '',
        'page_title' => ''
    ));
}, 10, 2);
