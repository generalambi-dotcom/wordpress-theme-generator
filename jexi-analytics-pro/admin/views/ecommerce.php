<?php if (!defined('ABSPATH')) exit; ?>
<div class="wrap jexi-pro-wrap">
    <div class="jexi-header">
        <h1><span class="dashicons dashicons-cart"></span> <?php _e('eCommerce Analytics', 'jexi-analytics-pro'); ?></h1>
        <div class="jexi-header-actions">
            <?php include JEXI_PRO_PLUGIN_DIR . 'admin/partials/date-picker.php'; ?>
        </div>
    </div>

    <div class="jexi-stats-grid jexi-stats-6">
        <div class="jexi-stat-card">
            <div class="jexi-stat-label"><?php _e('Orders', 'jexi-analytics-pro'); ?></div>
            <div class="jexi-stat-value"><?php echo number_format($stats->orders ?? 0); ?></div>
        </div>
        <div class="jexi-stat-card">
            <div class="jexi-stat-label"><?php _e('Gross Sales', 'jexi-analytics-pro'); ?></div>
            <div class="jexi-stat-value">$<?php echo number_format($stats->gross_sales ?? 0, 2); ?></div>
        </div>
        <div class="jexi-stat-card">
            <div class="jexi-stat-label"><?php _e('Net Sales', 'jexi-analytics-pro'); ?></div>
            <div class="jexi-stat-value">$<?php echo number_format($stats->net_sales ?? 0, 2); ?></div>
        </div>
        <div class="jexi-stat-card">
            <div class="jexi-stat-label"><?php _e('Conversion Rate', 'jexi-analytics-pro'); ?></div>
            <div class="jexi-stat-value"><?php echo $stats->conversion_rate ?? 0; ?>%</div>
        </div>
        <div class="jexi-stat-card">
            <div class="jexi-stat-label"><?php _e('Avg Order Value', 'jexi-analytics-pro'); ?></div>
            <div class="jexi-stat-value">$<?php echo number_format($stats->avg_order_value ?? 0, 2); ?></div>
        </div>
        <div class="jexi-stat-card">
            <div class="jexi-stat-label"><?php _e('Earnings/Visitor', 'jexi-analytics-pro'); ?></div>
            <div class="jexi-stat-value">$<?php echo number_format($stats->earnings_per_visitor ?? 0, 2); ?></div>
        </div>
    </div>

    <div class="jexi-card jexi-chart-card">
        <div class="jexi-card-header">
            <h3><?php _e('Revenue Over Time', 'jexi-analytics-pro'); ?></h3>
        </div>
        <div class="jexi-card-body"><canvas id="jexi-ecom-chart"></canvas></div>
    </div>

    <div class="jexi-grid-2">
        <div class="jexi-card">
            <div class="jexi-card-header"><h3><?php _e('Sales by Referrer', 'jexi-analytics-pro'); ?></h3></div>
            <div class="jexi-card-body">
                <table class="jexi-table">
                    <thead><tr><th><?php _e('Referrer', 'jexi-analytics-pro'); ?></th><th class="jexi-num"><?php _e('Orders', 'jexi-analytics-pro'); ?></th><th class="jexi-num"><?php _e('Revenue', 'jexi-analytics-pro'); ?></th></tr></thead>
                    <tbody>
                        <?php foreach ($by_referrer as $row): ?>
                        <tr><td><?php echo esc_html($row->referrer_domain ?: 'Direct'); ?></td><td class="jexi-num"><?php echo number_format($row->orders); ?></td><td class="jexi-num">$<?php echo number_format($row->revenue ?? 0, 2); ?></td></tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
        <div class="jexi-card">
            <div class="jexi-card-header"><h3><?php _e('Sales by Landing Page', 'jexi-analytics-pro'); ?></h3></div>
            <div class="jexi-card-body">
                <table class="jexi-table">
                    <thead><tr><th><?php _e('Landing Page', 'jexi-analytics-pro'); ?></th><th class="jexi-num"><?php _e('Orders', 'jexi-analytics-pro'); ?></th><th class="jexi-num"><?php _e('Revenue', 'jexi-analytics-pro'); ?></th></tr></thead>
                    <tbody>
                        <?php foreach ($by_landing as $row): ?>
                        <tr><td><?php echo esc_html(wp_parse_url($row->landing_page, PHP_URL_PATH) ?: '/'); ?></td><td class="jexi-num"><?php echo number_format($row->orders); ?></td><td class="jexi-num">$<?php echo number_format($row->revenue ?? 0, 2); ?></td></tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
<script>var jexiChartData = <?php echo json_encode($chart); ?>;</script>
