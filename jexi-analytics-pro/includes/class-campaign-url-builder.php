<?php
/**
 * Campaign URL Builder Class
 * Create and manage campaign URLs with UTM parameters
 */

if (!defined('ABSPATH')) {
    exit;
}

class Jexi_Pro_Campaign_URL_Builder {

    /**
     * Create a new campaign URL
     */
    public function create_campaign_url($data) {
        global $wpdb;

        $destination = esc_url_raw($data['destination_url']);
        if (empty($destination)) {
            return new WP_Error('invalid_url', __('Destination URL is required', 'jexi-analytics-pro'));
        }

        $utm_params = array();
        if (!empty($data['utm_source'])) $utm_params['utm_source'] = sanitize_text_field($data['utm_source']);
        if (!empty($data['utm_medium'])) $utm_params['utm_medium'] = sanitize_text_field($data['utm_medium']);
        if (!empty($data['utm_campaign'])) $utm_params['utm_campaign'] = sanitize_text_field($data['utm_campaign']);
        if (!empty($data['utm_term'])) $utm_params['utm_term'] = sanitize_text_field($data['utm_term']);
        if (!empty($data['utm_content'])) $utm_params['utm_content'] = sanitize_text_field($data['utm_content']);

        $full_url = add_query_arg($utm_params, $destination);

        $campaigns_table = Jexi_Pro_Database::get_table('campaigns');
        $now = current_time('mysql');

        $result = $wpdb->insert($campaigns_table, array(
            'name' => sanitize_text_field($data['name'] ?? ''),
            'destination_url' => $destination,
            'utm_source' => $utm_params['utm_source'] ?? '',
            'utm_medium' => $utm_params['utm_medium'] ?? '',
            'utm_campaign' => $utm_params['utm_campaign'] ?? '',
            'utm_term' => $utm_params['utm_term'] ?? '',
            'utm_content' => $utm_params['utm_content'] ?? '',
            'full_url' => $full_url,
            'notes' => sanitize_textarea_field($data['notes'] ?? ''),
            'created_at' => $now,
            'updated_at' => $now
        ));

        if ($result) {
            return array(
                'id' => $wpdb->insert_id,
                'full_url' => $full_url
            );
        }

        return new WP_Error('insert_failed', __('Failed to save campaign URL', 'jexi-analytics-pro'));
    }

    /**
     * Get all saved campaign URLs
     */
    public function get_saved_urls($limit = 100, $offset = 0) {
        global $wpdb;
        $campaigns_table = Jexi_Pro_Database::get_table('campaigns');

        return $wpdb->get_results($wpdb->prepare(
            "SELECT * FROM {$campaigns_table} ORDER BY created_at DESC LIMIT %d OFFSET %d",
            $limit,
            $offset
        ));
    }

    /**
     * Get single campaign URL
     */
    public function get_url($id) {
        global $wpdb;
        $campaigns_table = Jexi_Pro_Database::get_table('campaigns');

        return $wpdb->get_row($wpdb->prepare(
            "SELECT * FROM {$campaigns_table} WHERE id = %d",
            $id
        ));
    }

    /**
     * Update campaign URL
     */
    public function update_url($id, $data) {
        global $wpdb;
        $campaigns_table = Jexi_Pro_Database::get_table('campaigns');

        $destination = esc_url_raw($data['destination_url']);

        $utm_params = array();
        if (!empty($data['utm_source'])) $utm_params['utm_source'] = sanitize_text_field($data['utm_source']);
        if (!empty($data['utm_medium'])) $utm_params['utm_medium'] = sanitize_text_field($data['utm_medium']);
        if (!empty($data['utm_campaign'])) $utm_params['utm_campaign'] = sanitize_text_field($data['utm_campaign']);
        if (!empty($data['utm_term'])) $utm_params['utm_term'] = sanitize_text_field($data['utm_term']);
        if (!empty($data['utm_content'])) $utm_params['utm_content'] = sanitize_text_field($data['utm_content']);

        $full_url = add_query_arg($utm_params, $destination);

        return $wpdb->update(
            $campaigns_table,
            array(
                'name' => sanitize_text_field($data['name'] ?? ''),
                'destination_url' => $destination,
                'utm_source' => $utm_params['utm_source'] ?? '',
                'utm_medium' => $utm_params['utm_medium'] ?? '',
                'utm_campaign' => $utm_params['utm_campaign'] ?? '',
                'utm_term' => $utm_params['utm_term'] ?? '',
                'utm_content' => $utm_params['utm_content'] ?? '',
                'full_url' => $full_url,
                'notes' => sanitize_textarea_field($data['notes'] ?? ''),
                'updated_at' => current_time('mysql')
            ),
            array('id' => $id)
        );
    }

    /**
     * Delete campaign URL
     */
    public function delete_url($id) {
        global $wpdb;
        $campaigns_table = Jexi_Pro_Database::get_table('campaigns');

        return $wpdb->delete($campaigns_table, array('id' => $id));
    }

    /**
     * Generate URL preview
     */
    public function preview_url($data) {
        $destination = esc_url_raw($data['destination_url'] ?? home_url());

        $utm_params = array();
        if (!empty($data['utm_source'])) $utm_params['utm_source'] = sanitize_text_field($data['utm_source']);
        if (!empty($data['utm_medium'])) $utm_params['utm_medium'] = sanitize_text_field($data['utm_medium']);
        if (!empty($data['utm_campaign'])) $utm_params['utm_campaign'] = sanitize_text_field($data['utm_campaign']);
        if (!empty($data['utm_term'])) $utm_params['utm_term'] = sanitize_text_field($data['utm_term']);
        if (!empty($data['utm_content'])) $utm_params['utm_content'] = sanitize_text_field($data['utm_content']);

        return add_query_arg($utm_params, $destination);
    }

    /**
     * Get campaign URL stats
     */
    public function get_url_stats($campaign_name, $start_date, $end_date) {
        global $wpdb;
        $sessions_table = Jexi_Pro_Database::get_table('sessions');
        $conversions_table = Jexi_Pro_Database::get_table('conversions');

        return $wpdb->get_row($wpdb->prepare(
            "SELECT
                COUNT(DISTINCT visitor_id) as visitors,
                COUNT(DISTINCT session_id) as sessions,
                SUM(page_views) as page_views,
                (SELECT COUNT(*) FROM {$conversions_table} WHERE utm_campaign = %s AND created_at BETWEEN %s AND %s) as orders,
                (SELECT SUM(net_total) FROM {$conversions_table} WHERE utm_campaign = %s AND created_at BETWEEN %s AND %s) as revenue
            FROM {$sessions_table}
            WHERE utm_campaign = %s AND created_at BETWEEN %s AND %s",
            $campaign_name,
            $start_date . ' 00:00:00',
            $end_date . ' 23:59:59',
            $campaign_name,
            $start_date . ' 00:00:00',
            $end_date . ' 23:59:59',
            $campaign_name,
            $start_date . ' 00:00:00',
            $end_date . ' 23:59:59'
        ));
    }
}
