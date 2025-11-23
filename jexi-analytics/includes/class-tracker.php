<?php
/**
 * Tracker Class
 * Handles tracking of page views and sessions
 */

if (!defined('ABSPATH')) {
    exit;
}

class Jexi_Analytics_Tracker {

    /**
     * Track a page view
     */
    public function track_view($data) {
        global $wpdb;

        $options = get_option('jexi_analytics_options', array());

        // Get visitor info
        $ip_address = $this->get_client_ip();
        $user_agent = isset($_SERVER['HTTP_USER_AGENT']) ? sanitize_text_field($_SERVER['HTTP_USER_AGENT']) : '';

        // Check for bots
        if (!empty($options['exclude_bots']) && $this->is_bot($user_agent)) {
            return false;
        }

        // Anonymize IP if enabled
        if (!empty($options['anonymize_ip'])) {
            $ip_address = $this->anonymize_ip($ip_address);
        }

        // Generate or get session/visitor IDs
        $visitor_id = $this->get_visitor_id($data);
        $session_id = $this->get_session_id($data, $visitor_id);
        $is_new_session = isset($data['is_new_session']) && $data['is_new_session'] === 'true';

        // Get device info
        $device_detector = new Jexi_Analytics_Device_Detector($user_agent);
        $device_info = $device_detector->detect();

        // Get geo location
        $geo_locator = new Jexi_Analytics_Geo_Locator();
        $geo_info = $geo_locator->locate($ip_address);

        // Parse referrer
        $referrer_info = $this->parse_referrer($data);

        // Check if session exists
        $sessions_table = Jexi_Analytics_Database::get_table('sessions');
        $existing_session = $wpdb->get_row($wpdb->prepare(
            "SELECT * FROM {$sessions_table} WHERE session_id = %s",
            $session_id
        ));

        $now = current_time('mysql');

        if (!$existing_session) {
            // Create new session
            $session_data = array(
                'session_id' => $session_id,
                'visitor_id' => $visitor_id,
                'ip_address' => $ip_address,
                'country_code' => $geo_info['country_code'],
                'country_name' => $geo_info['country_name'],
                'city' => $geo_info['city'],
                'region' => $geo_info['region'],
                'latitude' => $geo_info['latitude'],
                'longitude' => $geo_info['longitude'],
                'user_agent' => $user_agent,
                'browser' => $device_info['browser'],
                'browser_version' => $device_info['browser_version'],
                'os' => $device_info['os'],
                'os_version' => $device_info['os_version'],
                'device_type' => $device_info['device_type'],
                'screen_width' => isset($data['screen_width']) ? intval($data['screen_width']) : null,
                'screen_height' => isset($data['screen_height']) ? intval($data['screen_height']) : null,
                'referrer_url' => $referrer_info['url'],
                'referrer_domain' => $referrer_info['domain'],
                'referrer_type' => $referrer_info['type'],
                'utm_source' => sanitize_text_field($data['utm_source'] ?? ''),
                'utm_medium' => sanitize_text_field($data['utm_medium'] ?? ''),
                'utm_campaign' => sanitize_text_field($data['utm_campaign'] ?? ''),
                'utm_term' => sanitize_text_field($data['utm_term'] ?? ''),
                'utm_content' => sanitize_text_field($data['utm_content'] ?? ''),
                'landing_page' => esc_url_raw($data['page_url'] ?? ''),
                'duration' => 0,
                'is_bounce' => 1,
                'page_views' => 1,
                'created_at' => $now,
                'updated_at' => $now
            );

            $wpdb->insert($sessions_table, $session_data);
        } else {
            // Update existing session
            $wpdb->update(
                $sessions_table,
                array(
                    'page_views' => $existing_session->page_views + 1,
                    'is_bounce' => 0,
                    'updated_at' => $now
                ),
                array('session_id' => $session_id)
            );
        }

        // Record page view
        $views_table = Jexi_Analytics_Database::get_table('views');
        $view_data = array(
            'session_id' => $session_id,
            'visitor_id' => $visitor_id,
            'page_id' => isset($data['page_id']) ? intval($data['page_id']) : null,
            'page_url' => esc_url_raw($data['page_url'] ?? ''),
            'page_title' => sanitize_text_field($data['page_title'] ?? ''),
            'page_type' => sanitize_text_field($data['page_type'] ?? 'other'),
            'time_on_page' => 0,
            'scroll_depth' => 0,
            'exit_page' => 0,
            'created_at' => $now
        );

        $wpdb->insert($views_table, $view_data);

        // Update daily aggregates
        $this->update_daily_aggregates($data, $visitor_id, !$existing_session);

        return $session_id;
    }

    /**
     * Update session duration via heartbeat
     */
    public function update_session_duration($data) {
        global $wpdb;

        $session_id = sanitize_text_field($data['session_id'] ?? '');
        $duration = isset($data['duration']) ? intval($data['duration']) : 0;
        $page_time = isset($data['page_time']) ? intval($data['page_time']) : 0;
        $scroll_depth = isset($data['scroll_depth']) ? intval($data['scroll_depth']) : 0;

        if (empty($session_id)) {
            return false;
        }

        $sessions_table = Jexi_Analytics_Database::get_table('sessions');
        $views_table = Jexi_Analytics_Database::get_table('views');

        // Update session duration
        $wpdb->query($wpdb->prepare(
            "UPDATE {$sessions_table} SET duration = %d, updated_at = %s WHERE session_id = %s",
            $duration,
            current_time('mysql'),
            $session_id
        ));

        // Update last page view time and scroll depth
        if ($page_time > 0) {
            $wpdb->query($wpdb->prepare(
                "UPDATE {$views_table}
                 SET time_on_page = %d, scroll_depth = %d
                 WHERE session_id = %s
                 ORDER BY id DESC LIMIT 1",
                $page_time,
                $scroll_depth,
                $session_id
            ));
        }

        return true;
    }

    /**
     * Get client IP address
     */
    private function get_client_ip() {
        $ip_keys = array(
            'HTTP_CF_CONNECTING_IP', // Cloudflare
            'HTTP_X_FORWARDED_FOR',
            'HTTP_X_FORWARDED',
            'HTTP_X_CLUSTER_CLIENT_IP',
            'HTTP_FORWARDED_FOR',
            'HTTP_FORWARDED',
            'REMOTE_ADDR'
        );

        foreach ($ip_keys as $key) {
            if (!empty($_SERVER[$key])) {
                $ip = $_SERVER[$key];
                // Handle comma-separated IPs
                if (strpos($ip, ',') !== false) {
                    $ips = explode(',', $ip);
                    $ip = trim($ips[0]);
                }
                if (filter_var($ip, FILTER_VALIDATE_IP)) {
                    return $ip;
                }
            }
        }

        return '0.0.0.0';
    }

    /**
     * Anonymize IP address (remove last octet for IPv4, last 80 bits for IPv6)
     */
    private function anonymize_ip($ip) {
        if (filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4)) {
            return preg_replace('/\.\d+$/', '.0', $ip);
        } elseif (filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV6)) {
            return substr($ip, 0, strrpos($ip, ':')) . ':0000:0000:0000:0000:0000';
        }
        return '0.0.0.0';
    }

    /**
     * Check if user agent is a bot
     */
    private function is_bot($user_agent) {
        $bot_patterns = array(
            'bot', 'crawl', 'spider', 'slurp', 'search', 'archive',
            'facebook', 'twitter', 'linkedin', 'pinterest',
            'googlebot', 'bingbot', 'yandex', 'baidu',
            'curl', 'wget', 'python', 'java', 'php',
            'headless', 'phantom', 'selenium'
        );

        $user_agent_lower = strtolower($user_agent);

        foreach ($bot_patterns as $pattern) {
            if (strpos($user_agent_lower, $pattern) !== false) {
                return true;
            }
        }

        return false;
    }

    /**
     * Get or generate visitor ID
     */
    private function get_visitor_id($data) {
        if (!empty($data['visitor_id'])) {
            return sanitize_text_field($data['visitor_id']);
        }
        return $this->generate_id();
    }

    /**
     * Get or generate session ID
     */
    private function get_session_id($data, $visitor_id) {
        if (!empty($data['session_id']) && $data['is_new_session'] !== 'true') {
            return sanitize_text_field($data['session_id']);
        }
        return $this->generate_id();
    }

    /**
     * Generate unique ID
     */
    private function generate_id() {
        return bin2hex(random_bytes(16));
    }

    /**
     * Parse referrer information
     */
    private function parse_referrer($data) {
        $referrer = isset($data['referrer']) ? esc_url_raw($data['referrer']) : '';
        $referrer = empty($referrer) && isset($_SERVER['HTTP_REFERER'])
            ? esc_url_raw($_SERVER['HTTP_REFERER'])
            : $referrer;

        $result = array(
            'url' => $referrer,
            'domain' => '',
            'type' => 'direct'
        );

        if (empty($referrer)) {
            return $result;
        }

        // Parse referrer URL
        $parsed = parse_url($referrer);
        if (!isset($parsed['host'])) {
            return $result;
        }

        $domain = strtolower($parsed['host']);
        $result['domain'] = $domain;

        // Check if internal referrer
        $site_host = strtolower(parse_url(home_url(), PHP_URL_HOST));
        if ($domain === $site_host || strpos($domain, $site_host) !== false) {
            $result['type'] = 'internal';
            return $result;
        }

        // Categorize external referrers
        $search_engines = array(
            'google' => 'google',
            'bing' => 'bing',
            'yahoo' => 'yahoo',
            'duckduckgo' => 'duckduckgo',
            'baidu' => 'baidu',
            'yandex' => 'yandex',
            'ecosia' => 'ecosia'
        );

        $social_networks = array(
            'facebook' => 'facebook',
            'twitter' => 'twitter',
            't.co' => 'twitter',
            'linkedin' => 'linkedin',
            'instagram' => 'instagram',
            'pinterest' => 'pinterest',
            'reddit' => 'reddit',
            'youtube' => 'youtube',
            'tiktok' => 'tiktok'
        );

        foreach ($search_engines as $key => $name) {
            if (strpos($domain, $key) !== false) {
                $result['type'] = 'search';
                return $result;
            }
        }

        foreach ($social_networks as $key => $name) {
            if (strpos($domain, $key) !== false) {
                $result['type'] = 'social';
                return $result;
            }
        }

        $result['type'] = 'referral';
        return $result;
    }

    /**
     * Update daily aggregates table
     */
    private function update_daily_aggregates($data, $visitor_id, $is_new_session) {
        global $wpdb;

        $table = Jexi_Analytics_Database::get_table('daily');
        $today = current_time('Y-m-d');
        $page_id = isset($data['page_id']) ? intval($data['page_id']) : 0;
        $page_url = esc_url_raw($data['page_url'] ?? '');
        $page_title = sanitize_text_field($data['page_title'] ?? '');

        // Check if record exists for today and this page
        $existing = $wpdb->get_row($wpdb->prepare(
            "SELECT * FROM {$table} WHERE date_recorded = %s AND page_id = %d",
            $today,
            $page_id
        ));

        if ($existing) {
            // Update existing record
            $update_data = array(
                'page_views' => $existing->page_views + 1
            );

            // Check if this is a unique visitor for today
            $views_table = Jexi_Analytics_Database::get_table('views');
            $visitor_today = $wpdb->get_var($wpdb->prepare(
                "SELECT COUNT(*) FROM {$views_table}
                 WHERE visitor_id = %s
                 AND page_id = %d
                 AND DATE(created_at) = %s",
                $visitor_id,
                $page_id,
                $today
            ));

            if ($visitor_today <= 1) {
                $update_data['visitors'] = $existing->visitors + 1;
            }

            if ($is_new_session) {
                $update_data['sessions'] = $existing->sessions + 1;
            }

            $wpdb->update($table, $update_data, array('id' => $existing->id));
        } else {
            // Insert new record
            $wpdb->insert($table, array(
                'date_recorded' => $today,
                'page_id' => $page_id,
                'page_url' => $page_url,
                'page_title' => $page_title,
                'visitors' => 1,
                'page_views' => 1,
                'sessions' => 1,
                'total_time' => 0,
                'bounces' => 0
            ));
        }
    }
}
