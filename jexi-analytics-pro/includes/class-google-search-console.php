<?php
/**
 * Google Search Console Integration
 * Connect and fetch data from Google Search Console
 */

if (!defined('ABSPATH')) {
    exit;
}

class Jexi_Pro_Google_Search_Console {

    private $client_id;
    private $client_secret;
    private $redirect_uri;
    private $scopes = array('https://www.googleapis.com/auth/webmasters.readonly');

    public function __construct() {
        $options = get_option('jexi_pro_options', array());
        $this->client_id = $options['gsc_client_id'] ?? '';
        $this->client_secret = $options['gsc_client_secret'] ?? '';
        $this->redirect_uri = admin_url('admin.php?page=jexi-pro-gsc-callback');
    }

    /**
     * Get OAuth URL for authorization
     */
    public function get_auth_url() {
        $params = array(
            'client_id' => $this->client_id,
            'redirect_uri' => $this->redirect_uri,
            'response_type' => 'code',
            'scope' => implode(' ', $this->scopes),
            'access_type' => 'offline',
            'prompt' => 'consent'
        );

        return 'https://accounts.google.com/o/oauth2/v2/auth?' . http_build_query($params);
    }

    /**
     * Exchange authorization code for tokens
     */
    public function exchange_code($code) {
        $response = wp_remote_post('https://oauth2.googleapis.com/token', array(
            'body' => array(
                'client_id' => $this->client_id,
                'client_secret' => $this->client_secret,
                'code' => $code,
                'grant_type' => 'authorization_code',
                'redirect_uri' => $this->redirect_uri
            )
        ));

        if (is_wp_error($response)) {
            return $response;
        }

        $body = json_decode(wp_remote_retrieve_body($response), true);

        if (isset($body['error'])) {
            return new WP_Error('oauth_error', $body['error_description'] ?? $body['error']);
        }

        // Save tokens
        $options = get_option('jexi_pro_options', array());
        $options['gsc_access_token'] = $body['access_token'];
        $options['gsc_refresh_token'] = $body['refresh_token'] ?? $options['gsc_refresh_token'] ?? '';
        $options['gsc_token_expires'] = time() + ($body['expires_in'] ?? 3600);
        $options['gsc_connected'] = true;
        update_option('jexi_pro_options', $options);

        return true;
    }

    /**
     * Refresh access token
     */
    public function refresh_token() {
        $options = get_option('jexi_pro_options', array());
        $refresh_token = $options['gsc_refresh_token'] ?? '';

        if (empty($refresh_token)) {
            return new WP_Error('no_refresh_token', __('No refresh token available', 'jexi-analytics-pro'));
        }

        $response = wp_remote_post('https://oauth2.googleapis.com/token', array(
            'body' => array(
                'client_id' => $this->client_id,
                'client_secret' => $this->client_secret,
                'refresh_token' => $refresh_token,
                'grant_type' => 'refresh_token'
            )
        ));

        if (is_wp_error($response)) {
            return $response;
        }

        $body = json_decode(wp_remote_retrieve_body($response), true);

        if (isset($body['error'])) {
            return new WP_Error('oauth_error', $body['error_description'] ?? $body['error']);
        }

        $options['gsc_access_token'] = $body['access_token'];
        $options['gsc_token_expires'] = time() + ($body['expires_in'] ?? 3600);
        update_option('jexi_pro_options', $options);

        return $body['access_token'];
    }

    /**
     * Get valid access token
     */
    private function get_access_token() {
        $options = get_option('jexi_pro_options', array());

        if (empty($options['gsc_access_token'])) {
            return null;
        }

        // Check if token expired
        if (time() >= ($options['gsc_token_expires'] ?? 0)) {
            $new_token = $this->refresh_token();
            if (is_wp_error($new_token)) {
                return null;
            }
            return $new_token;
        }

        return $options['gsc_access_token'];
    }

    /**
     * Make API request
     */
    private function api_request($endpoint, $method = 'GET', $body = null) {
        $access_token = $this->get_access_token();

        if (!$access_token) {
            return new WP_Error('not_connected', __('Google Search Console not connected', 'jexi-analytics-pro'));
        }

        $args = array(
            'method' => $method,
            'headers' => array(
                'Authorization' => 'Bearer ' . $access_token,
                'Content-Type' => 'application/json'
            )
        );

        if ($body) {
            $args['body'] = json_encode($body);
        }

        $response = wp_remote_request(
            'https://www.googleapis.com/webmasters/v3/' . $endpoint,
            $args
        );

        if (is_wp_error($response)) {
            return $response;
        }

        return json_decode(wp_remote_retrieve_body($response), true);
    }

    /**
     * Get list of sites
     */
    public function get_sites() {
        $result = $this->api_request('sites');

        if (is_wp_error($result)) {
            return $result;
        }

        return $result['siteEntry'] ?? array();
    }

    /**
     * Get search analytics data
     */
    public function get_search_analytics($start_date, $end_date, $dimensions = array('query'), $filters = array(), $limit = 100) {
        $options = get_option('jexi_pro_options', array());
        $site_url = $options['gsc_property'] ?? '';

        if (empty($site_url)) {
            return new WP_Error('no_property', __('No Search Console property selected', 'jexi-analytics-pro'));
        }

        $body = array(
            'startDate' => $start_date,
            'endDate' => $end_date,
            'dimensions' => $dimensions,
            'rowLimit' => $limit
        );

        if (!empty($filters)) {
            $body['dimensionFilterGroups'] = array(
                array('filters' => $filters)
            );
        }

        $endpoint = 'sites/' . urlencode($site_url) . '/searchAnalytics/query';

        return $this->api_request($endpoint, 'POST', $body);
    }

    /**
     * Get top queries
     */
    public function get_top_queries($start_date, $end_date, $limit = 50) {
        $result = $this->get_search_analytics($start_date, $end_date, array('query'), array(), $limit);

        if (is_wp_error($result)) {
            return $result;
        }

        $queries = array();
        foreach ($result['rows'] ?? array() as $row) {
            $queries[] = array(
                'query' => $row['keys'][0] ?? '',
                'clicks' => $row['clicks'] ?? 0,
                'impressions' => $row['impressions'] ?? 0,
                'ctr' => round(($row['ctr'] ?? 0) * 100, 2),
                'position' => round($row['position'] ?? 0, 1)
            );
        }

        return $queries;
    }

    /**
     * Get top pages
     */
    public function get_top_pages($start_date, $end_date, $limit = 50) {
        $result = $this->get_search_analytics($start_date, $end_date, array('page'), array(), $limit);

        if (is_wp_error($result)) {
            return $result;
        }

        $pages = array();
        foreach ($result['rows'] ?? array() as $row) {
            $pages[] = array(
                'page' => $row['keys'][0] ?? '',
                'clicks' => $row['clicks'] ?? 0,
                'impressions' => $row['impressions'] ?? 0,
                'ctr' => round(($row['ctr'] ?? 0) * 100, 2),
                'position' => round($row['position'] ?? 0, 1)
            );
        }

        return $pages;
    }

    /**
     * Get data by country
     */
    public function get_by_country($start_date, $end_date, $limit = 20) {
        $result = $this->get_search_analytics($start_date, $end_date, array('country'), array(), $limit);

        if (is_wp_error($result)) {
            return $result;
        }

        $countries = array();
        foreach ($result['rows'] ?? array() as $row) {
            $countries[] = array(
                'country' => $row['keys'][0] ?? '',
                'clicks' => $row['clicks'] ?? 0,
                'impressions' => $row['impressions'] ?? 0,
                'ctr' => round(($row['ctr'] ?? 0) * 100, 2),
                'position' => round($row['position'] ?? 0, 1)
            );
        }

        return $countries;
    }

    /**
     * Get data by device
     */
    public function get_by_device($start_date, $end_date) {
        $result = $this->get_search_analytics($start_date, $end_date, array('device'), array(), 10);

        if (is_wp_error($result)) {
            return $result;
        }

        $devices = array();
        foreach ($result['rows'] ?? array() as $row) {
            $devices[] = array(
                'device' => ucfirst($row['keys'][0] ?? ''),
                'clicks' => $row['clicks'] ?? 0,
                'impressions' => $row['impressions'] ?? 0,
                'ctr' => round(($row['ctr'] ?? 0) * 100, 2),
                'position' => round($row['position'] ?? 0, 1)
            );
        }

        return $devices;
    }

    /**
     * Get totals
     */
    public function get_totals($start_date, $end_date) {
        $result = $this->get_search_analytics($start_date, $end_date, array(), array(), 1);

        if (is_wp_error($result)) {
            return $result;
        }

        $row = $result['rows'][0] ?? array();

        return array(
            'clicks' => $row['clicks'] ?? 0,
            'impressions' => $row['impressions'] ?? 0,
            'ctr' => round(($row['ctr'] ?? 0) * 100, 2),
            'position' => round($row['position'] ?? 0, 1)
        );
    }

    /**
     * Sync data to local database
     */
    public function sync_data($start_date, $end_date) {
        global $wpdb;
        $gsc_table = Jexi_Pro_Database::get_table('gsc_data');

        // Get queries with pages
        $result = $this->get_search_analytics($start_date, $end_date, array('query', 'page', 'date', 'country', 'device'), array(), 1000);

        if (is_wp_error($result)) {
            return $result;
        }

        $inserted = 0;
        foreach ($result['rows'] ?? array() as $row) {
            $wpdb->replace($gsc_table, array(
                'date_recorded' => $row['keys'][2] ?? $start_date,
                'page_url' => $row['keys'][1] ?? '',
                'query' => $row['keys'][0] ?? '',
                'clicks' => $row['clicks'] ?? 0,
                'impressions' => $row['impressions'] ?? 0,
                'ctr' => round(($row['ctr'] ?? 0) * 100, 2),
                'position' => round($row['position'] ?? 0, 1),
                'country' => $row['keys'][3] ?? '',
                'device' => $row['keys'][4] ?? '',
                'created_at' => current_time('mysql')
            ));
            $inserted++;
        }

        return $inserted;
    }

    /**
     * Disconnect from Google Search Console
     */
    public function disconnect() {
        $options = get_option('jexi_pro_options', array());
        $options['gsc_connected'] = false;
        $options['gsc_access_token'] = '';
        $options['gsc_refresh_token'] = '';
        $options['gsc_property'] = '';
        update_option('jexi_pro_options', $options);

        return true;
    }

    /**
     * Check if connected
     */
    public function is_connected() {
        $options = get_option('jexi_pro_options', array());
        return !empty($options['gsc_connected']) && !empty($options['gsc_access_token']);
    }

    /**
     * Save selected property
     */
    public function set_property($site_url) {
        $options = get_option('jexi_pro_options', array());
        $options['gsc_property'] = sanitize_text_field($site_url);
        update_option('jexi_pro_options', $options);

        return true;
    }
}
