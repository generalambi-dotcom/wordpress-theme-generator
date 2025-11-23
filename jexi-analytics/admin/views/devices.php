<?php
/**
 * Devices Analytics View
 */

if (!defined('ABSPATH')) {
    exit;
}
?>

<div class="wrap jexi-analytics-wrap">
    <div class="jexi-header">
        <div class="jexi-header-left">
            <h1>
                <span class="dashicons dashicons-laptop"></span>
                <?php _e('Devices', 'jexi-analytics'); ?>
            </h1>
        </div>
        <div class="jexi-header-right">
            <?php include JEXI_ANALYTICS_PLUGIN_DIR . 'admin/partials/date-picker.php'; ?>
        </div>
    </div>

    <div class="jexi-content-layout">
        <div class="jexi-sidebar">
            <div class="jexi-sidebar-section">
                <h4><?php _e('DEVICES', 'jexi-analytics'); ?></h4>
                <ul class="jexi-sidebar-menu">
                    <li>
                        <a href="<?php echo add_query_arg('type', 'browsers', remove_query_arg('type')); ?>" <?php echo $type === 'browsers' ? 'class="active"' : ''; ?>>
                            <span class="dashicons dashicons-admin-site-alt3"></span>
                            <?php _e('Browsers', 'jexi-analytics'); ?>
                        </a>
                    </li>
                    <li>
                        <a href="<?php echo add_query_arg('type', 'os', remove_query_arg('type')); ?>" <?php echo $type === 'os' ? 'class="active"' : ''; ?>>
                            <span class="dashicons dashicons-desktop"></span>
                            <?php _e('Operating Systems', 'jexi-analytics'); ?>
                        </a>
                    </li>
                    <li>
                        <a href="<?php echo add_query_arg('type', 'device_type', remove_query_arg('type')); ?>" <?php echo $type === 'device_type' ? 'class="active"' : ''; ?>>
                            <span class="dashicons dashicons-smartphone"></span>
                            <?php _e('Device Types', 'jexi-analytics'); ?>
                        </a>
                    </li>
                </ul>
            </div>
        </div>

        <div class="jexi-main-content">
            <!-- Devices Overview Cards -->
            <?php if ($type === 'device_type' && !empty($devices_data)): ?>
                <div class="jexi-stats-grid jexi-stats-3">
                    <?php foreach ($devices_data as $device): ?>
                        <div class="jexi-stat-card jexi-device-card">
                            <div class="jexi-device-icon">
                                <?php
                                $icons = array(
                                    'Desktop' => 'dashicons-desktop',
                                    'Mobile' => 'dashicons-smartphone',
                                    'Tablet' => 'dashicons-tablet'
                                );
                                $icon = $icons[$device->name] ?? 'dashicons-laptop';
                                ?>
                                <span class="dashicons <?php echo esc_attr($icon); ?>"></span>
                            </div>
                            <div class="jexi-stat-label"><?php echo esc_html($device->name); ?></div>
                            <div class="jexi-stat-value"><?php echo $device->percentage; ?>%</div>
                            <div class="jexi-stat-sub"><?php echo number_format($device->sessions); ?> <?php _e('sessions', 'jexi-analytics'); ?></div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>

            <!-- Devices Table -->
            <div class="jexi-card">
                <div class="jexi-card-header">
                    <h3>
                        <?php
                        $type_labels = array(
                            'browsers' => __('Browsers', 'jexi-analytics'),
                            'os' => __('Operating Systems', 'jexi-analytics'),
                            'device_type' => __('Device Types', 'jexi-analytics')
                        );
                        echo esc_html($type_labels[$type] ?? __('Devices', 'jexi-analytics'));
                        ?>
                    </h3>
                </div>
                <div class="jexi-card-body">
                    <?php if (empty($devices_data)): ?>
                        <div class="jexi-no-data">
                            <span class="dashicons dashicons-laptop"></span>
                            <p><?php _e('No device data recorded yet', 'jexi-analytics'); ?></p>
                        </div>
                    <?php else: ?>
                        <table class="jexi-table jexi-table-full">
                            <thead>
                                <tr>
                                    <th class="jexi-col-num">#</th>
                                    <th>
                                        <?php
                                        echo $type === 'browsers' ? __('Browser', 'jexi-analytics') :
                                            ($type === 'os' ? __('Operating System', 'jexi-analytics') : __('Device Type', 'jexi-analytics'));
                                        ?>
                                    </th>
                                    <th class="jexi-num"><?php _e('Visitors', 'jexi-analytics'); ?></th>
                                    <th class="jexi-num"><?php _e('Sessions', 'jexi-analytics'); ?></th>
                                    <th class="jexi-num"><?php _e('Avg. Duration', 'jexi-analytics'); ?></th>
                                    <th class="jexi-num"><?php _e('Bounce Rate', 'jexi-analytics'); ?></th>
                                    <th class="jexi-progress-col"><?php _e('Share', 'jexi-analytics'); ?></th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php
                                $row_num = 1;
                                foreach ($devices_data as $device):
                                ?>
                                    <tr>
                                        <td class="jexi-col-num"><?php echo $row_num++; ?></td>
                                        <td>
                                            <strong><?php echo esc_html($device->name ?: __('Unknown', 'jexi-analytics')); ?></strong>
                                        </td>
                                        <td class="jexi-num"><?php echo number_format($device->visitors); ?></td>
                                        <td class="jexi-num"><?php echo number_format($device->sessions); ?></td>
                                        <td class="jexi-num"><?php echo jexi_devices_format_duration($device->avg_duration ?? 0); ?></td>
                                        <td class="jexi-num"><?php echo round($device->bounce_rate ?? 0); ?>%</td>
                                        <td class="jexi-progress-col">
                                            <div class="jexi-progress-bar">
                                                <div class="jexi-progress-fill" style="width: <?php echo esc_attr($device->percentage); ?>%"></div>
                                            </div>
                                            <span class="jexi-progress-label"><?php echo $device->percentage; ?>%</span>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<?php
function jexi_devices_format_duration($seconds) {
    $seconds = intval($seconds);
    if ($seconds < 60) {
        return '0:' . str_pad($seconds, 2, '0', STR_PAD_LEFT);
    }
    $minutes = floor($seconds / 60);
    $remaining = $seconds % 60;
    return $minutes . ':' . str_pad($remaining, 2, '0', STR_PAD_LEFT);
}
?>
