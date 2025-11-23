<?php
/**
 * Settings View
 */

if (!defined('ABSPATH')) {
    exit;
}

$options = get_option('jexi_analytics_options', array());
?>

<div class="wrap jexi-analytics-wrap">
    <div class="jexi-header">
        <div class="jexi-header-left">
            <h1>
                <span class="dashicons dashicons-admin-settings"></span>
                <?php _e('Settings', 'jexi-analytics'); ?>
            </h1>
        </div>
    </div>

    <div class="jexi-settings-layout">
        <div class="jexi-settings-main">
            <form method="post" action="options.php">
                <?php settings_fields('jexi_analytics_options'); ?>

                <div class="jexi-card">
                    <div class="jexi-card-header">
                        <h3><?php _e('Tracking Settings', 'jexi-analytics'); ?></h3>
                    </div>
                    <div class="jexi-card-body">
                        <table class="form-table jexi-settings-table">
                            <tr>
                                <th scope="row"><?php _e('Track Logged-in Users', 'jexi-analytics'); ?></th>
                                <td>
                                    <label class="jexi-toggle">
                                        <input type="checkbox" name="jexi_analytics_options[track_logged_in]" value="1" <?php checked(!empty($options['track_logged_in'])); ?>>
                                        <span class="jexi-toggle-slider"></span>
                                    </label>
                                    <p class="description"><?php _e('Track visitors who are logged in to WordPress', 'jexi-analytics'); ?></p>
                                </td>
                            </tr>
                            <tr>
                                <th scope="row"><?php _e('Track Administrators', 'jexi-analytics'); ?></th>
                                <td>
                                    <label class="jexi-toggle">
                                        <input type="checkbox" name="jexi_analytics_options[track_admin]" value="1" <?php checked(!empty($options['track_admin'])); ?>>
                                        <span class="jexi-toggle-slider"></span>
                                    </label>
                                    <p class="description"><?php _e('Track admin users (useful for testing)', 'jexi-analytics'); ?></p>
                                </td>
                            </tr>
                            <tr>
                                <th scope="row"><?php _e('Exclude Bots', 'jexi-analytics'); ?></th>
                                <td>
                                    <label class="jexi-toggle">
                                        <input type="checkbox" name="jexi_analytics_options[exclude_bots]" value="1" <?php checked(!empty($options['exclude_bots'])); ?>>
                                        <span class="jexi-toggle-slider"></span>
                                    </label>
                                    <p class="description"><?php _e('Automatically filter out known bots and crawlers', 'jexi-analytics'); ?></p>
                                </td>
                            </tr>
                        </table>
                    </div>
                </div>

                <div class="jexi-card">
                    <div class="jexi-card-header">
                        <h3><?php _e('Privacy Settings', 'jexi-analytics'); ?></h3>
                    </div>
                    <div class="jexi-card-body">
                        <table class="form-table jexi-settings-table">
                            <tr>
                                <th scope="row"><?php _e('Anonymize IP Addresses', 'jexi-analytics'); ?></th>
                                <td>
                                    <label class="jexi-toggle">
                                        <input type="checkbox" name="jexi_analytics_options[anonymize_ip]" value="1" <?php checked(!empty($options['anonymize_ip'])); ?>>
                                        <span class="jexi-toggle-slider"></span>
                                    </label>
                                    <p class="description"><?php _e('Remove last octet of IP addresses for GDPR compliance', 'jexi-analytics'); ?></p>
                                </td>
                            </tr>
                            <tr>
                                <th scope="row"><?php _e('Data Retention', 'jexi-analytics'); ?></th>
                                <td>
                                    <input type="number" name="jexi_analytics_options[data_retention]" value="<?php echo esc_attr($options['data_retention'] ?? 365); ?>" min="0" step="1" class="small-text">
                                    <?php _e('days', 'jexi-analytics'); ?>
                                    <p class="description"><?php _e('Number of days to keep analytics data (0 = keep forever)', 'jexi-analytics'); ?></p>
                                </td>
                            </tr>
                        </table>
                    </div>
                </div>

                <div class="jexi-card">
                    <div class="jexi-card-header">
                        <h3><?php _e('Data Management', 'jexi-analytics'); ?></h3>
                    </div>
                    <div class="jexi-card-body">
                        <p><?php _e('Use these options to manage your analytics data.', 'jexi-analytics'); ?></p>

                        <div class="jexi-data-actions">
                            <button type="button" class="button" id="jexi-export-all-data">
                                <span class="dashicons dashicons-download"></span>
                                <?php _e('Export All Data', 'jexi-analytics'); ?>
                            </button>

                            <button type="button" class="button button-link-delete" id="jexi-clear-all-data">
                                <span class="dashicons dashicons-trash"></span>
                                <?php _e('Clear All Data', 'jexi-analytics'); ?>
                            </button>
                        </div>

                        <p class="description jexi-warning">
                            <?php _e('Warning: Clearing all data cannot be undone!', 'jexi-analytics'); ?>
                        </p>
                    </div>
                </div>

                <?php submit_button(__('Save Settings', 'jexi-analytics')); ?>
            </form>
        </div>

        <div class="jexi-settings-sidebar">
            <div class="jexi-card jexi-card-info">
                <div class="jexi-card-header">
                    <h3><?php _e('About Jexi Analytics', 'jexi-analytics'); ?></h3>
                </div>
                <div class="jexi-card-body">
                    <p><strong><?php _e('Version:', 'jexi-analytics'); ?></strong> <?php echo JEXI_ANALYTICS_VERSION; ?></p>

                    <p><?php _e('Jexi Analytics is a privacy-focused analytics solution that keeps all your data on your own server.', 'jexi-analytics'); ?></p>

                    <h4><?php _e('Features:', 'jexi-analytics'); ?></h4>
                    <ul>
                        <li><?php _e('Track visitors, page views, and sessions', 'jexi-analytics'); ?></li>
                        <li><?php _e('Referrer and traffic source analysis', 'jexi-analytics'); ?></li>
                        <li><?php _e('Geographic location data', 'jexi-analytics'); ?></li>
                        <li><?php _e('Browser and device detection', 'jexi-analytics'); ?></li>
                        <li><?php _e('Real-time analytics', 'jexi-analytics'); ?></li>
                        <li><?php _e('GDPR-compliant IP anonymization', 'jexi-analytics'); ?></li>
                        <li><?php _e('No external services or cookies required', 'jexi-analytics'); ?></li>
                    </ul>
                </div>
            </div>

            <div class="jexi-card jexi-card-stats">
                <div class="jexi-card-header">
                    <h3><?php _e('Quick Stats', 'jexi-analytics'); ?></h3>
                </div>
                <div class="jexi-card-body">
                    <?php
                    global $wpdb;
                    $sessions_table = $wpdb->prefix . 'jexi_analytics_sessions';
                    $views_table = $wpdb->prefix . 'jexi_analytics_views';

                    $total_sessions = $wpdb->get_var("SELECT COUNT(*) FROM {$sessions_table}");
                    $total_views = $wpdb->get_var("SELECT COUNT(*) FROM {$views_table}");
                    $first_record = $wpdb->get_var("SELECT MIN(created_at) FROM {$sessions_table}");
                    ?>
                    <ul class="jexi-quick-stats">
                        <li>
                            <span class="jexi-qs-label"><?php _e('Total Sessions', 'jexi-analytics'); ?></span>
                            <span class="jexi-qs-value"><?php echo number_format($total_sessions ?? 0); ?></span>
                        </li>
                        <li>
                            <span class="jexi-qs-label"><?php _e('Total Page Views', 'jexi-analytics'); ?></span>
                            <span class="jexi-qs-value"><?php echo number_format($total_views ?? 0); ?></span>
                        </li>
                        <li>
                            <span class="jexi-qs-label"><?php _e('Tracking Since', 'jexi-analytics'); ?></span>
                            <span class="jexi-qs-value"><?php echo $first_record ? date_i18n(get_option('date_format'), strtotime($first_record)) : __('N/A', 'jexi-analytics'); ?></span>
                        </li>
                    </ul>
                </div>
            </div>
        </div>
    </div>
</div>
