<?php if (!defined('ABSPATH')) exit; ?>
<div class="wrap jexi-pro-wrap">
    <div class="jexi-header">
        <h1><span class="dashicons dashicons-laptop"></span> <?php _e('Devices & Technology', 'jexi-analytics-pro'); ?></h1>
        <?php include JEXI_PRO_PATH . 'admin/partials/date-picker.php'; ?>
    </div>

    <div class="jexi-tabs">
        <button class="jexi-tab active" data-tab="devices"><?php _e('Device Types', 'jexi-analytics-pro'); ?></button>
        <button class="jexi-tab" data-tab="browsers"><?php _e('Browsers', 'jexi-analytics-pro'); ?></button>
        <button class="jexi-tab" data-tab="os"><?php _e('Operating Systems', 'jexi-analytics-pro'); ?></button>
    </div>

    <div class="jexi-tab-content active" id="jexi-tab-devices">
        <div class="jexi-grid-2">
            <div class="jexi-card">
                <div class="jexi-card-header"><h3><?php _e('Device Distribution', 'jexi-analytics-pro'); ?></h3></div>
                <div class="jexi-card-body jexi-chart-container">
                    <canvas id="jexi-devices-chart"></canvas>
                </div>
            </div>
            <div class="jexi-card">
                <div class="jexi-card-header"><h3><?php _e('Device Types', 'jexi-analytics-pro'); ?></h3></div>
                <div class="jexi-card-body">
                    <table class="jexi-table">
                        <thead>
                            <tr>
                                <th><?php _e('Device', 'jexi-analytics-pro'); ?></th>
                                <th class="jexi-num"><?php _e('Sessions', 'jexi-analytics-pro'); ?></th>
                                <th class="jexi-num"><?php _e('%', 'jexi-analytics-pro'); ?></th>
                                <th class="jexi-num"><?php _e('Avg. Duration', 'jexi-analytics-pro'); ?></th>
                                <th class="jexi-num"><?php _e('Bounce Rate', 'jexi-analytics-pro'); ?></th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (!empty($data['devices'])): ?>
                                <?php foreach ($data['devices'] as $device): ?>
                                <tr>
                                    <td>
                                        <span class="dashicons dashicons-<?php echo $device->name === 'Desktop' ? 'desktop' : ($device->name === 'Mobile' ? 'smartphone' : 'tablet'); ?>"></span>
                                        <?php echo esc_html($device->name); ?>
                                    </td>
                                    <td class="jexi-num"><?php echo number_format($device->sessions); ?></td>
                                    <td class="jexi-num"><?php echo $device->percentage; ?>%</td>
                                    <td class="jexi-num"><?php echo jexi_pro_format_duration($device->avg_duration ?? 0); ?></td>
                                    <td class="jexi-num"><?php echo round($device->bounce_rate ?? 0, 1); ?>%</td>
                                </tr>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <tr><td colspan="5" class="jexi-no-data"><?php _e('No device data available.', 'jexi-analytics-pro'); ?></td></tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <div class="jexi-tab-content" id="jexi-tab-browsers">
        <div class="jexi-grid-2">
            <div class="jexi-card">
                <div class="jexi-card-header"><h3><?php _e('Browser Distribution', 'jexi-analytics-pro'); ?></h3></div>
                <div class="jexi-card-body jexi-chart-container">
                    <canvas id="jexi-browsers-chart"></canvas>
                </div>
            </div>
            <div class="jexi-card">
                <div class="jexi-card-header"><h3><?php _e('Browsers', 'jexi-analytics-pro'); ?></h3></div>
                <div class="jexi-card-body">
                    <table class="jexi-table">
                        <thead>
                            <tr>
                                <th><?php _e('Browser', 'jexi-analytics-pro'); ?></th>
                                <th class="jexi-num"><?php _e('Sessions', 'jexi-analytics-pro'); ?></th>
                                <th class="jexi-num"><?php _e('%', 'jexi-analytics-pro'); ?></th>
                                <th class="jexi-num"><?php _e('Avg. Duration', 'jexi-analytics-pro'); ?></th>
                                <th class="jexi-num"><?php _e('Bounce Rate', 'jexi-analytics-pro'); ?></th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (!empty($data['browsers'])): ?>
                                <?php foreach ($data['browsers'] as $browser): ?>
                                <tr>
                                    <td><?php echo esc_html($browser->name); ?></td>
                                    <td class="jexi-num"><?php echo number_format($browser->sessions); ?></td>
                                    <td class="jexi-num"><?php echo $browser->percentage; ?>%</td>
                                    <td class="jexi-num"><?php echo jexi_pro_format_duration($browser->avg_duration ?? 0); ?></td>
                                    <td class="jexi-num"><?php echo round($browser->bounce_rate ?? 0, 1); ?>%</td>
                                </tr>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <tr><td colspan="5" class="jexi-no-data"><?php _e('No browser data available.', 'jexi-analytics-pro'); ?></td></tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <div class="jexi-tab-content" id="jexi-tab-os">
        <div class="jexi-grid-2">
            <div class="jexi-card">
                <div class="jexi-card-header"><h3><?php _e('OS Distribution', 'jexi-analytics-pro'); ?></h3></div>
                <div class="jexi-card-body jexi-chart-container">
                    <canvas id="jexi-os-chart"></canvas>
                </div>
            </div>
            <div class="jexi-card">
                <div class="jexi-card-header"><h3><?php _e('Operating Systems', 'jexi-analytics-pro'); ?></h3></div>
                <div class="jexi-card-body">
                    <table class="jexi-table">
                        <thead>
                            <tr>
                                <th><?php _e('Operating System', 'jexi-analytics-pro'); ?></th>
                                <th class="jexi-num"><?php _e('Sessions', 'jexi-analytics-pro'); ?></th>
                                <th class="jexi-num"><?php _e('%', 'jexi-analytics-pro'); ?></th>
                                <th class="jexi-num"><?php _e('Avg. Duration', 'jexi-analytics-pro'); ?></th>
                                <th class="jexi-num"><?php _e('Bounce Rate', 'jexi-analytics-pro'); ?></th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (!empty($data['os'])): ?>
                                <?php foreach ($data['os'] as $os): ?>
                                <tr>
                                    <td><?php echo esc_html($os->name); ?></td>
                                    <td class="jexi-num"><?php echo number_format($os->sessions); ?></td>
                                    <td class="jexi-num"><?php echo $os->percentage; ?>%</td>
                                    <td class="jexi-num"><?php echo jexi_pro_format_duration($os->avg_duration ?? 0); ?></td>
                                    <td class="jexi-num"><?php echo round($os->bounce_rate ?? 0, 1); ?>%</td>
                                </tr>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <tr><td colspan="5" class="jexi-no-data"><?php _e('No OS data available.', 'jexi-analytics-pro'); ?></td></tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>
<script>
var jexiDeviceData = <?php echo json_encode(array(
    'devices' => $data['devices'] ?? array(),
    'browsers' => $data['browsers'] ?? array(),
    'os' => $data['os'] ?? array()
)); ?>;
</script>
