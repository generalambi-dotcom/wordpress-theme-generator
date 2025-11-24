<?php
/**
 * Click Tracking Class
 * Track link clicks, downloads, email/phone links, external links
 */

if (!defined('ABSPATH')) {
    exit;
}

class Jexi_Pro_Click_Tracking {

    /**
     * Track a click
     */
    public function track_click($data) {
        global $wpdb;

        $clicks_table = Jexi_Pro_Database::get_table('clicks');

        $click_url = esc_url_raw($data['click_url'] ?? '');
        $click_type = $this->determine_click_type($click_url, $data);

        $insert_data = array(
            'session_id' => sanitize_text_field($data['session_id'] ?? ''),
            'visitor_id' => sanitize_text_field($data['visitor_id'] ?? ''),
            'page_url' => esc_url_raw($data['page_url'] ?? ''),
            'page_title' => sanitize_text_field($data['page_title'] ?? ''),
            'click_url' => $click_url,
            'click_text' => sanitize_text_field(substr($data['click_text'] ?? '', 0, 500)),
            'click_type' => $click_type['type'],
            'pattern_name' => $click_type['pattern'],
            'is_external' => $this->is_external_link($click_url) ? 1 : 0,
            'is_download' => $click_type['is_download'] ? 1 : 0,
            'file_extension' => $click_type['extension'],
            'created_at' => current_time('mysql')
        );

        return $wpdb->insert($clicks_table, $insert_data);
    }

    /**
     * Determine click type based on URL and patterns
     */
    private function determine_click_type($url, $data) {
        $result = array(
            'type' => 'link',
            'pattern' => '',
            'is_download' => false,
            'extension' => ''
        );

        // Check for email links
        if (strpos($url, 'mailto:') === 0) {
            $result['type'] = 'email';
            $result['pattern'] = 'Email Links';
            return $result;
        }

        // Check for phone links
        if (strpos($url, 'tel:') === 0) {
            $result['type'] = 'phone';
            $result['pattern'] = 'Phone Links';
            return $result;
        }

        // Check for SMS links
        if (strpos($url, 'sms:') === 0) {
            $result['type'] = 'sms';
            $result['pattern'] = 'SMS Links';
            return $result;
        }

        // Check for file downloads
        $download_extensions = array(
            'pdf', 'zip', 'rar', '7z', 'tar', 'gz',
            'doc', 'docx', 'xls', 'xlsx', 'ppt', 'pptx',
            'mp3', 'mp4', 'wav', 'avi', 'mov', 'wmv',
            'jpg', 'jpeg', 'png', 'gif', 'svg', 'webp',
            'csv', 'xml', 'json', 'txt',
            'exe', 'dmg', 'msi', 'apk',
            'psd', 'ai', 'eps', 'indd'
        );

        $path = parse_url($url, PHP_URL_PATH);
        if ($path) {
            $extension = strtolower(pathinfo($path, PATHINFO_EXTENSION));
            if (in_array($extension, $download_extensions)) {
                $result['type'] = 'download';
                $result['pattern'] = strtoupper($extension) . ' Downloads';
                $result['is_download'] = true;
                $result['extension'] = $extension;
                return $result;
            }
        }

        // Check if external
        if ($this->is_external_link($url)) {
            $result['type'] = 'external';
            $result['pattern'] = 'External Links';
        }

        // Check custom patterns
        if (!empty($data['pattern_name'])) {
            $result['pattern'] = sanitize_text_field($data['pattern_name']);
        }

        return $result;
    }

    /**
     * Check if URL is external
     */
    private function is_external_link($url) {
        $site_host = strtolower(parse_url(home_url(), PHP_URL_HOST));
        $link_host = strtolower(parse_url($url, PHP_URL_HOST));

        return $link_host && $link_host !== $site_host;
    }

    /**
     * Get clicks report
     */
    public function get_clicks_report($start_date, $end_date, $filters = array(), $limit = 50) {
        global $wpdb;
        $clicks_table = Jexi_Pro_Database::get_table('clicks');

        $where = "WHERE created_at BETWEEN %s AND %s";
        $params = array($start_date . ' 00:00:00', $end_date . ' 23:59:59');

        if (!empty($filters['click_type'])) {
            $where .= " AND click_type = %s";
            $params[] = $filters['click_type'];
        }
        if (!empty($filters['pattern_name'])) {
            $where .= " AND pattern_name = %s";
            $params[] = $filters['pattern_name'];
        }
        if (!empty($filters['is_external'])) {
            $where .= " AND is_external = 1";
        }

        $params[] = $limit;

        return $wpdb->get_results($wpdb->prepare(
            "SELECT
                click_url,
                click_text,
                click_type,
                pattern_name,
                is_external,
                is_download,
                file_extension,
                COUNT(*) as clicks,
                COUNT(DISTINCT session_id) as unique_clicks,
                COUNT(DISTINCT visitor_id) as visitors
            FROM {$clicks_table}
            {$where}
            GROUP BY click_url
            ORDER BY clicks DESC
            LIMIT %d",
            $params
        ));
    }

    /**
     * Get click totals by type
     */
    public function get_click_totals($start_date, $end_date) {
        global $wpdb;
        $clicks_table = Jexi_Pro_Database::get_table('clicks');

        $results = $wpdb->get_results($wpdb->prepare(
            "SELECT click_type, COUNT(*) as count
            FROM {$clicks_table}
            WHERE created_at BETWEEN %s AND %s
            GROUP BY click_type",
            $start_date . ' 00:00:00',
            $end_date . ' 23:59:59'
        ));

        $totals = array(
            'external' => 0,
            'download' => 0,
            'email' => 0,
            'phone' => 0,
            'affiliate' => 0
        );

        foreach ($results as $row) {
            if (isset($totals[$row->click_type])) {
                $totals[$row->click_type] = intval($row->count);
            }
        }

        return $totals;
    }

    /**
     * Get top downloads
     */
    public function get_top_downloads($start_date, $end_date, $limit = 10) {
        global $wpdb;
        $clicks_table = Jexi_Pro_Database::get_table('clicks');

        return $wpdb->get_results($wpdb->prepare(
            "SELECT
                click_url,
                click_text,
                file_extension,
                COUNT(*) as clicks,
                COUNT(DISTINCT visitor_id) as unique_visitors
            FROM {$clicks_table}
            WHERE created_at BETWEEN %s AND %s
            AND click_type = 'download'
            GROUP BY click_url
            ORDER BY clicks DESC
            LIMIT %d",
            $start_date . ' 00:00:00',
            $end_date . ' 23:59:59',
            $limit
        ));
    }

    /**
     * Get clicks by type
     */
    public function get_clicks_by_type($start_date, $end_date) {
        global $wpdb;
        $clicks_table = Jexi_Pro_Database::get_table('clicks');

        return $wpdb->get_results($wpdb->prepare(
            "SELECT
                click_type,
                COUNT(*) as clicks,
                COUNT(DISTINCT visitor_id) as visitors
            FROM {$clicks_table}
            WHERE created_at BETWEEN %s AND %s
            GROUP BY click_type
            ORDER BY clicks DESC",
            $start_date . ' 00:00:00',
            $end_date . ' 23:59:59'
        ));
    }

    /**
     * Get click patterns
     */
    public function get_patterns() {
        global $wpdb;
        $patterns_table = Jexi_Pro_Database::get_table('click_patterns');

        return $wpdb->get_results("SELECT * FROM {$patterns_table} ORDER BY name ASC");
    }

    /**
     * Save click pattern
     */
    public function save_pattern($data) {
        global $wpdb;
        $patterns_table = Jexi_Pro_Database::get_table('click_patterns');

        if (!empty($data['id'])) {
            return $wpdb->update(
                $patterns_table,
                array(
                    'name' => sanitize_text_field($data['name']),
                    'pattern_type' => sanitize_text_field($data['pattern_type']),
                    'pattern_value' => sanitize_text_field($data['pattern_value']),
                    'description' => sanitize_textarea_field($data['description'] ?? ''),
                    'is_active' => !empty($data['is_active']) ? 1 : 0
                ),
                array('id' => intval($data['id']))
            );
        }

        return $wpdb->insert($patterns_table, array(
            'name' => sanitize_text_field($data['name']),
            'pattern_type' => sanitize_text_field($data['pattern_type']),
            'pattern_value' => sanitize_text_field($data['pattern_value']),
            'description' => sanitize_textarea_field($data['description'] ?? ''),
            'is_active' => 1,
            'created_at' => current_time('mysql')
        ));
    }

    /**
     * Delete click pattern
     */
    public function delete_pattern($id) {
        global $wpdb;
        $patterns_table = Jexi_Pro_Database::get_table('click_patterns');

        return $wpdb->delete($patterns_table, array('id' => intval($id)));
    }

    /**
     * Get chart data for clicks
     */
    public function get_chart_data($start_date, $end_date) {
        global $wpdb;
        $clicks_table = Jexi_Pro_Database::get_table('clicks');

        $data = $wpdb->get_results($wpdb->prepare(
            "SELECT DATE(created_at) as date, COUNT(*) as clicks
            FROM {$clicks_table}
            WHERE created_at BETWEEN %s AND %s
            GROUP BY DATE(created_at)
            ORDER BY date ASC",
            $start_date . ' 00:00:00',
            $end_date . ' 23:59:59'
        ));

        $labels = array();
        $clicks = array();
        $data_map = array();

        foreach ($data as $row) {
            $data_map[$row->date] = intval($row->clicks);
        }

        $current = new DateTime($start_date);
        $end = new DateTime($end_date);
        $end->modify('+1 day');

        while ($current < $end) {
            $date_key = $current->format('Y-m-d');
            $labels[] = $current->format('M j');
            $clicks[] = $data_map[$date_key] ?? 0;
            $current->modify('+1 day');
        }

        return array(
            'labels' => $labels,
            'datasets' => array(
                array(
                    'label' => __('Clicks', 'jexi-analytics-pro'),
                    'data' => $clicks,
                    'borderColor' => '#f59e0b',
                    'backgroundColor' => 'rgba(245, 158, 11, 0.1)',
                    'fill' => true
                )
            )
        );
    }
}
