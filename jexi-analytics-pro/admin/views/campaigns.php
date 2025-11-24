<?php if (!defined('ABSPATH')) exit; ?>
<div class="wrap jexi-pro-wrap">
    <div class="jexi-header">
        <h1><span class="dashicons dashicons-megaphone"></span> <?php _e('Campaigns', 'jexi-analytics-pro'); ?></h1>
        <div class="jexi-header-actions">
            <?php include JEXI_PRO_PLUGIN_DIR . 'admin/partials/date-picker.php'; ?>
            <a href="<?php echo admin_url('admin.php?page=jexi-pro-url-builder'); ?>" class="button button-primary">
                <span class="dashicons dashicons-plus-alt2"></span> <?php _e('Create Campaign URL', 'jexi-analytics-pro'); ?>
            </a>
        </div>
    </div>

    <div class="jexi-stats-grid">
        <div class="jexi-stat-card">
            <div class="jexi-stat-label"><?php _e('Total Campaigns', 'jexi-analytics-pro'); ?></div>
            <div class="jexi-stat-value"><?php echo number_format($totals->total_campaigns ?? 0); ?></div>
        </div>
        <div class="jexi-stat-card">
            <div class="jexi-stat-label"><?php _e('Visitors from Campaigns', 'jexi-analytics-pro'); ?></div>
            <div class="jexi-stat-value"><?php echo number_format($totals->total_visitors ?? 0); ?></div>
        </div>
        <div class="jexi-stat-card">
            <div class="jexi-stat-label"><?php _e('Sessions', 'jexi-analytics-pro'); ?></div>
            <div class="jexi-stat-value"><?php echo number_format($totals->total_sessions ?? 0); ?></div>
        </div>
        <div class="jexi-stat-card">
            <div class="jexi-stat-label"><?php _e('Revenue from Campaigns', 'jexi-analytics-pro'); ?></div>
            <div class="jexi-stat-value">$<?php echo number_format($totals->total_revenue ?? 0, 2); ?></div>
        </div>
    </div>

    <div class="jexi-card jexi-chart-card">
        <div class="jexi-card-body">
            <canvas id="jexi-campaigns-chart"></canvas>
        </div>
    </div>

    <div class="jexi-card">
        <div class="jexi-card-header">
            <h3><?php _e('All Campaigns', 'jexi-analytics-pro'); ?></h3>
            <div class="jexi-filters">
                <select id="jexi-group-by">
                    <option value="campaign"><?php _e('Group by Campaign', 'jexi-analytics-pro'); ?></option>
                    <option value="source"><?php _e('Group by Source', 'jexi-analytics-pro'); ?></option>
                    <option value="medium"><?php _e('Group by Medium', 'jexi-analytics-pro'); ?></option>
                </select>
            </div>
        </div>
        <div class="jexi-card-body">
            <?php if (empty($data)): ?>
                <div class="jexi-no-data">
                    <span class="dashicons dashicons-megaphone"></span>
                    <p><?php _e('No campaign data yet', 'jexi-analytics-pro'); ?></p>
                    <p class="jexi-hint"><?php _e('Start tracking by adding UTM parameters to your links', 'jexi-analytics-pro'); ?></p>
                </div>
            <?php else: ?>
                <table class="jexi-table">
                    <thead>
                        <tr>
                            <th><?php _e('Campaign', 'jexi-analytics-pro'); ?></th>
                            <th><?php _e('Source / Medium', 'jexi-analytics-pro'); ?></th>
                            <th class="jexi-num"><?php _e('Visitors', 'jexi-analytics-pro'); ?></th>
                            <th class="jexi-num"><?php _e('Sessions', 'jexi-analytics-pro'); ?></th>
                            <th class="jexi-num"><?php _e('Bounce Rate', 'jexi-analytics-pro'); ?></th>
                            <th class="jexi-num"><?php _e('Orders', 'jexi-analytics-pro'); ?></th>
                            <th class="jexi-num"><?php _e('Revenue', 'jexi-analytics-pro'); ?></th>
                            <th class="jexi-num"><?php _e('Conv. Rate', 'jexi-analytics-pro'); ?></th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($data as $row): ?>
                            <tr>
                                <td><strong><?php echo esc_html($row->name ?: $row->utm_campaign ?: '-'); ?></strong></td>
                                <td><small><?php echo esc_html(($row->utm_source ?: '-') . ' / ' . ($row->utm_medium ?: '-')); ?></small></td>
                                <td class="jexi-num"><?php echo number_format($row->visitors); ?></td>
                                <td class="jexi-num"><?php echo number_format($row->sessions); ?></td>
                                <td class="jexi-num"><?php echo round($row->bounce_rate ?? 0); ?>%</td>
                                <td class="jexi-num"><?php echo number_format($row->orders ?? 0); ?></td>
                                <td class="jexi-num">$<?php echo number_format($row->revenue ?? 0, 2); ?></td>
                                <td class="jexi-num"><?php echo $row->conversion_rate ?? 0; ?>%</td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php endif; ?>
        </div>
    </div>
</div>
<script>var jexiChartData = <?php echo json_encode($chart); ?>;</script>
