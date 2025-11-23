<?php
/**
 * Geo Locator Class
 * Determines geographic location from IP address
 */

if (!defined('ABSPATH')) {
    exit;
}

class Jexi_Analytics_Geo_Locator {

    /**
     * Locate IP address
     */
    public function locate($ip) {
        $default = array(
            'country_code' => '',
            'country_name' => '',
            'city' => '',
            'region' => '',
            'latitude' => null,
            'longitude' => null
        );

        // Skip for local/private IPs
        if ($this->is_private_ip($ip)) {
            return $default;
        }

        // Try cached result first
        $cache_key = 'jexi_geo_' . md5($ip);
        $cached = get_transient($cache_key);
        if ($cached !== false) {
            return $cached;
        }

        // Try ip-api.com (free, no API key required, 45 requests/minute)
        $result = $this->query_ip_api($ip);

        if ($result) {
            set_transient($cache_key, $result, DAY_IN_SECONDS);
            return $result;
        }

        return $default;
    }

    /**
     * Query ip-api.com
     */
    private function query_ip_api($ip) {
        $response = wp_remote_get(
            "http://ip-api.com/json/{$ip}?fields=status,country,countryCode,regionName,city,lat,lon",
            array(
                'timeout' => 5,
                'sslverify' => false
            )
        );

        if (is_wp_error($response)) {
            return null;
        }

        $body = wp_remote_retrieve_body($response);
        $data = json_decode($body, true);

        if (!$data || $data['status'] !== 'success') {
            return null;
        }

        return array(
            'country_code' => sanitize_text_field($data['countryCode'] ?? ''),
            'country_name' => sanitize_text_field($data['country'] ?? ''),
            'city' => sanitize_text_field($data['city'] ?? ''),
            'region' => sanitize_text_field($data['regionName'] ?? ''),
            'latitude' => isset($data['lat']) ? floatval($data['lat']) : null,
            'longitude' => isset($data['lon']) ? floatval($data['lon']) : null
        );
    }

    /**
     * Check if IP is private/local
     */
    private function is_private_ip($ip) {
        if (empty($ip) || $ip === '0.0.0.0' || $ip === '127.0.0.1' || $ip === '::1') {
            return true;
        }

        // Check private ranges
        $private_ranges = array(
            '10.0.0.0/8',
            '172.16.0.0/12',
            '192.168.0.0/16',
            '169.254.0.0/16'
        );

        foreach ($private_ranges as $range) {
            if ($this->ip_in_range($ip, $range)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Check if IP is in CIDR range
     */
    private function ip_in_range($ip, $range) {
        list($subnet, $mask) = explode('/', $range);
        $ip_long = ip2long($ip);
        $subnet_long = ip2long($subnet);
        $mask_long = -1 << (32 - $mask);
        $subnet_long &= $mask_long;

        return ($ip_long & $mask_long) == $subnet_long;
    }

    /**
     * Get country flag emoji from country code
     */
    public static function get_flag($country_code) {
        if (empty($country_code) || strlen($country_code) !== 2) {
            return '';
        }

        $country_code = strtoupper($country_code);
        $flag = '';

        for ($i = 0; $i < 2; $i++) {
            $flag .= mb_chr(ord($country_code[$i]) - ord('A') + 0x1F1E6);
        }

        return $flag;
    }
}
