<?php
/**
 * Email Reports Class
 * Automated HTML email reports with customization
 */

if (!defined('ABSPATH')) {
    exit;
}

class Jexi_Pro_Email_Reports {

    private $data_handler;

    public function __construct() {
        $this->data_handler = new Jexi_Pro_Data_Handler();
    }

    /**
     * Send scheduled reports
     */
    public function send_scheduled_reports() {
        global $wpdb;
        $schedules_table = Jexi_Pro_Database::get_table('email_schedules');

        $schedules = $wpdb->get_results(
            "SELECT * FROM {$schedules_table} WHERE is_active = 1"
        );

        foreach ($schedules as $schedule) {
            if ($this->should_send_now($schedule)) {
                $this->send_report($schedule);
            }
        }
    }

    /**
     * Check if report should be sent now
     */
    private function should_send_now($schedule) {
        $current_day = strtolower(date('l'));
        $current_time = date('H:i');
        $current_date = date('j');

        switch ($schedule->frequency) {
            case 'daily':
                return $current_time === $schedule->send_time;

            case 'weekly':
                return $current_day === $schedule->day_of_week && $current_time === $schedule->send_time;

            case 'monthly':
                return intval($current_date) === intval($schedule->day_of_month) && $current_time === $schedule->send_time;
        }

        return false;
    }

    /**
     * Send a report
     */
    public function send_report($schedule) {
        $recipients = maybe_unserialize($schedule->recipients);
        if (empty($recipients)) return false;

        // Determine date range based on frequency
        $date_range = $this->get_date_range($schedule->frequency);

        // Generate report HTML
        $html = $this->generate_report_html($schedule, $date_range);

        // Send emails
        $subject = sprintf(
            __('Analytics Report: %s - %s', 'jexi-analytics-pro'),
            get_bloginfo('name'),
            $date_range['label']
        );

        $headers = array(
            'Content-Type: text/html; charset=UTF-8',
            'From: ' . get_bloginfo('name') . ' <' . get_option('admin_email') . '>'
        );

        foreach ($recipients as $email) {
            wp_mail($email, $subject, $html, $headers);
        }

        // Update last sent time
        global $wpdb;
        $schedules_table = Jexi_Pro_Database::get_table('email_schedules');
        $wpdb->update(
            $schedules_table,
            array('last_sent' => current_time('mysql')),
            array('id' => $schedule->id)
        );

        return true;
    }

    /**
     * Get date range based on frequency
     */
    private function get_date_range($frequency) {
        switch ($frequency) {
            case 'daily':
                return array(
                    'start' => date('Y-m-d', strtotime('-1 day')),
                    'end' => date('Y-m-d', strtotime('-1 day')),
                    'label' => __('Yesterday', 'jexi-analytics-pro')
                );
            case 'monthly':
                return array(
                    'start' => date('Y-m-01', strtotime('-1 month')),
                    'end' => date('Y-m-t', strtotime('-1 month')),
                    'label' => date('F Y', strtotime('-1 month'))
                );
            default: // weekly
                return array(
                    'start' => date('Y-m-d', strtotime('-7 days')),
                    'end' => date('Y-m-d', strtotime('-1 day')),
                    'label' => __('Last 7 Days', 'jexi-analytics-pro')
                );
        }
    }

    /**
     * Generate report HTML
     */
    public function generate_report_html($schedule, $date_range) {
        $color = $schedule->color_scheme ?? '#6366f1';
        $site_name = get_bloginfo('name');

        // Get data
        $stats = $this->data_handler->get_overview_stats($date_range['start'], $date_range['end']);
        $top_pages = $this->data_handler->get_top_pages($date_range['start'], $date_range['end'], 10);
        $top_referrers = $this->data_handler->get_referrers($date_range['start'], $date_range['end'], 'all', 10);
        $top_countries = $this->data_handler->get_geographic($date_range['start'], $date_range['end'], 'countries', 10);
        $top_devices = $this->data_handler->get_devices($date_range['start'], $date_range['end'], 'device_type', 10);

        // Get eCommerce data if available
        $ecommerce = new Jexi_Pro_Ecommerce();
        $ecom_stats = $ecommerce->get_overview_stats($date_range['start'], $date_range['end']);

        // Get campaigns
        $campaigns = new Jexi_Pro_Campaigns();
        $top_campaigns = $campaigns->get_campaigns_report($date_range['start'], $date_range['end'], array(), 10);

        // Get forms
        $forms = new Jexi_Pro_Form_Tracking();
        $form_data = $forms->get_forms_report($date_range['start'], $date_range['end']);

        ob_start();
        ?>
        <!DOCTYPE html>
        <html>
        <head>
            <meta charset="UTF-8">
            <meta name="viewport" content="width=device-width, initial-scale=1.0">
            <title><?php echo esc_html($site_name); ?> Analytics Report</title>
            <style>
                body { font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif; background: #f5f5f5; margin: 0; padding: 20px; }
                .container { max-width: 600px; margin: 0 auto; background: #fff; border-radius: 8px; overflow: hidden; }
                .header { background: <?php echo esc_attr($color); ?>; color: #fff; padding: 30px; text-align: center; }
                .header h1 { margin: 0 0 10px; font-size: 24px; }
                .header p { margin: 0; opacity: 0.9; }
                .content { padding: 30px; }
                .stats-grid { display: grid; grid-template-columns: repeat(3, 1fr); gap: 15px; margin-bottom: 30px; }
                .stat-box { background: #f9fafb; border-radius: 8px; padding: 15px; text-align: center; }
                .stat-value { font-size: 28px; font-weight: bold; color: <?php echo esc_attr($color); ?>; }
                .stat-label { font-size: 12px; color: #666; margin-top: 5px; }
                .section { margin-bottom: 30px; }
                .section h2 { font-size: 16px; color: #333; margin: 0 0 15px; padding-bottom: 10px; border-bottom: 2px solid <?php echo esc_attr($color); ?>; }
                table { width: 100%; border-collapse: collapse; }
                th, td { padding: 10px; text-align: left; border-bottom: 1px solid #eee; }
                th { font-size: 11px; text-transform: uppercase; color: #666; }
                td { font-size: 14px; }
                .footer { text-align: center; padding: 20px; color: #666; font-size: 12px; background: #f9fafb; }
                @media (max-width: 480px) { .stats-grid { grid-template-columns: repeat(2, 1fr); } }
            </style>
        </head>
        <body>
            <div class="container">
                <div class="header">
                    <h1><?php echo esc_html($site_name); ?></h1>
                    <p><?php echo esc_html($date_range['label']); ?></p>
                </div>

                <div class="content">
                    <!-- Quick Stats -->
                    <div class="stats-grid">
                        <div class="stat-box">
                            <div class="stat-value"><?php echo number_format($stats['visitors']['value']); ?></div>
                            <div class="stat-label"><?php _e('Visitors', 'jexi-analytics-pro'); ?></div>
                        </div>
                        <div class="stat-box">
                            <div class="stat-value"><?php echo number_format($stats['views']['value']); ?></div>
                            <div class="stat-label"><?php _e('Page Views', 'jexi-analytics-pro'); ?></div>
                        </div>
                        <div class="stat-box">
                            <div class="stat-value"><?php echo $stats['bounce_rate']['value']; ?>%</div>
                            <div class="stat-label"><?php _e('Bounce Rate', 'jexi-analytics-pro'); ?></div>
                        </div>
                        <?php if ($ecom_stats->orders > 0): ?>
                        <div class="stat-box">
                            <div class="stat-value"><?php echo number_format($ecom_stats->orders); ?></div>
                            <div class="stat-label"><?php _e('Orders', 'jexi-analytics-pro'); ?></div>
                        </div>
                        <div class="stat-box">
                            <div class="stat-value">$<?php echo number_format($ecom_stats->net_sales, 2); ?></div>
                            <div class="stat-label"><?php _e('Revenue', 'jexi-analytics-pro'); ?></div>
                        </div>
                        <div class="stat-box">
                            <div class="stat-value"><?php echo $ecom_stats->conversion_rate; ?>%</div>
                            <div class="stat-label"><?php _e('Conversion Rate', 'jexi-analytics-pro'); ?></div>
                        </div>
                        <?php endif; ?>
                    </div>

                    <!-- Top Pages -->
                    <div class="section">
                        <h2><?php _e('Top Pages', 'jexi-analytics-pro'); ?></h2>
                        <table>
                            <tr><th><?php _e('Page', 'jexi-analytics-pro'); ?></th><th style="text-align:right"><?php _e('Views', 'jexi-analytics-pro'); ?></th></tr>
                            <?php foreach (array_slice($top_pages['data'], 0, 10) as $page): ?>
                            <tr>
                                <td><?php echo esc_html(wp_trim_words($page->page_title ?: $page->page_url, 8)); ?></td>
                                <td style="text-align:right"><?php echo number_format($page->views); ?></td>
                            </tr>
                            <?php endforeach; ?>
                        </table>
                    </div>

                    <!-- Top Referrers -->
                    <div class="section">
                        <h2><?php _e('Top Referrers', 'jexi-analytics-pro'); ?></h2>
                        <table>
                            <tr><th><?php _e('Source', 'jexi-analytics-pro'); ?></th><th style="text-align:right"><?php _e('Sessions', 'jexi-analytics-pro'); ?></th></tr>
                            <?php foreach (array_slice($top_referrers['referrers'], 0, 10) as $ref): ?>
                            <tr>
                                <td><?php echo esc_html($ref->referrer_domain ?: 'Direct'); ?></td>
                                <td style="text-align:right"><?php echo number_format($ref->sessions); ?></td>
                            </tr>
                            <?php endforeach; ?>
                        </table>
                    </div>

                    <!-- Top Countries -->
                    <div class="section">
                        <h2><?php _e('Top Countries', 'jexi-analytics-pro'); ?></h2>
                        <table>
                            <tr><th><?php _e('Country', 'jexi-analytics-pro'); ?></th><th style="text-align:right"><?php _e('Visitors', 'jexi-analytics-pro'); ?></th></tr>
                            <?php foreach (array_slice($top_countries, 0, 10) as $country): ?>
                            <tr>
                                <td><?php echo esc_html($country->name); ?></td>
                                <td style="text-align:right"><?php echo number_format($country->visitors); ?></td>
                            </tr>
                            <?php endforeach; ?>
                        </table>
                    </div>

                    <?php if (!empty($top_campaigns)): ?>
                    <!-- Top Campaigns -->
                    <div class="section">
                        <h2><?php _e('Top Campaigns', 'jexi-analytics-pro'); ?></h2>
                        <table>
                            <tr><th><?php _e('Campaign', 'jexi-analytics-pro'); ?></th><th style="text-align:right"><?php _e('Sessions', 'jexi-analytics-pro'); ?></th></tr>
                            <?php foreach (array_slice($top_campaigns, 0, 10) as $campaign): ?>
                            <tr>
                                <td><?php echo esc_html($campaign->name ?: $campaign->utm_campaign); ?></td>
                                <td style="text-align:right"><?php echo number_format($campaign->sessions); ?></td>
                            </tr>
                            <?php endforeach; ?>
                        </table>
                    </div>
                    <?php endif; ?>
                </div>

                <div class="footer">
                    <?php printf(__('Report generated by %s', 'jexi-analytics-pro'), $site_name); ?><br>
                    <?php echo date_i18n(get_option('date_format') . ' ' . get_option('time_format')); ?>
                </div>
            </div>
        </body>
        </html>
        <?php
        return ob_get_clean();
    }

    /**
     * Send test email
     */
    public function send_test($email, $schedule_id = null) {
        $schedule = (object) array(
            'recipients' => array($email),
            'frequency' => 'weekly',
            'color_scheme' => '#6366f1'
        );

        if ($schedule_id) {
            global $wpdb;
            $schedules_table = Jexi_Pro_Database::get_table('email_schedules');
            $saved = $wpdb->get_row($wpdb->prepare(
                "SELECT * FROM {$schedules_table} WHERE id = %d",
                $schedule_id
            ));
            if ($saved) $schedule = $saved;
        }

        $date_range = $this->get_date_range($schedule->frequency);
        return $this->send_report($schedule);
    }

    /**
     * Save email schedule
     */
    public function save_schedule($data) {
        global $wpdb;
        $schedules_table = Jexi_Pro_Database::get_table('email_schedules');

        $recipients = array_map('sanitize_email', (array) $data['recipients']);
        $recipients = array_filter($recipients);

        $schedule_data = array(
            'name' => sanitize_text_field($data['name'] ?? ''),
            'recipients' => maybe_serialize($recipients),
            'frequency' => sanitize_text_field($data['frequency'] ?? 'weekly'),
            'day_of_week' => sanitize_text_field($data['day_of_week'] ?? 'monday'),
            'day_of_month' => intval($data['day_of_month'] ?? 1),
            'send_time' => sanitize_text_field($data['send_time'] ?? '09:00'),
            'color_scheme' => sanitize_hex_color($data['color_scheme'] ?? '#6366f1'),
            'is_active' => !empty($data['is_active']) ? 1 : 0
        );

        if (!empty($data['id'])) {
            return $wpdb->update($schedules_table, $schedule_data, array('id' => intval($data['id'])));
        }

        $schedule_data['created_at'] = current_time('mysql');
        return $wpdb->insert($schedules_table, $schedule_data);
    }

    /**
     * Get all schedules
     */
    public function get_schedules() {
        global $wpdb;
        $schedules_table = Jexi_Pro_Database::get_table('email_schedules');

        return $wpdb->get_results("SELECT * FROM {$schedules_table} ORDER BY created_at DESC");
    }

    /**
     * Delete schedule
     */
    public function delete_schedule($id) {
        global $wpdb;
        $schedules_table = Jexi_Pro_Database::get_table('email_schedules');

        return $wpdb->delete($schedules_table, array('id' => intval($id)));
    }

    /**
     * Get email history
     */
    public function get_history($limit = 20) {
        global $wpdb;
        $schedules_table = Jexi_Pro_Database::get_table('email_schedules');

        // For now, return schedules with last_sent populated as history
        return $wpdb->get_results($wpdb->prepare(
            "SELECT id, name as schedule_name, last_sent as sent_at, 'sent' as status
            FROM {$schedules_table}
            WHERE last_sent IS NOT NULL
            ORDER BY last_sent DESC
            LIMIT %d",
            $limit
        ));
    }

    /**
     * Get color options
     */
    public function get_color_options() {
        return array(
            '#6366f1' => __('Indigo', 'jexi-analytics-pro'),
            '#8b5cf6' => __('Purple', 'jexi-analytics-pro'),
            '#ec4899' => __('Pink', 'jexi-analytics-pro'),
            '#ef4444' => __('Red', 'jexi-analytics-pro'),
            '#f59e0b' => __('Amber', 'jexi-analytics-pro'),
            '#10b981' => __('Emerald', 'jexi-analytics-pro'),
            '#14b8a6' => __('Teal', 'jexi-analytics-pro'),
            '#3b82f6' => __('Blue', 'jexi-analytics-pro'),
            '#6b7280' => __('Gray', 'jexi-analytics-pro'),
            '#1f2937' => __('Dark', 'jexi-analytics-pro')
        );
    }
}
