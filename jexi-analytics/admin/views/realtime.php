<?php
/**
 * Real-Time Analytics View
 */

if (!defined('ABSPATH')) {
    exit;
}
?>

<div class="wrap jexi-analytics-wrap">
    <div class="jexi-header">
        <div class="jexi-header-left">
            <h1>
                <span class="dashicons dashicons-clock"></span>
                <?php _e('Real-Time', 'jexi-analytics'); ?>
                <span class="jexi-realtime-indicator"></span>
            </h1>
        </div>
        <div class="jexi-header-right">
            <span class="jexi-last-updated">
                <?php _e('Last updated:', 'jexi-analytics'); ?>
                <span id="jexi-last-update-time"><?php echo current_time('H:i:s'); ?></span>
            </span>
        </div>
    </div>

    <!-- Real-Time Stats -->
    <div class="jexi-stats-grid jexi-stats-2">
        <div class="jexi-stat-card jexi-stat-large jexi-stat-realtime">
            <div class="jexi-stat-icon">
                <span class="dashicons dashicons-groups"></span>
            </div>
            <div class="jexi-stat-content">
                <div class="jexi-stat-value" id="jexi-active-visitors"><?php echo intval($realtime_data['active_visitors']); ?></div>
                <div class="jexi-stat-label"><?php _e('Active Visitors', 'jexi-analytics'); ?></div>
                <div class="jexi-stat-sub"><?php _e('In the last 5 minutes', 'jexi-analytics'); ?></div>
            </div>
        </div>

        <div class="jexi-stat-card jexi-stat-large">
            <div class="jexi-stat-icon">
                <span class="dashicons dashicons-visibility"></span>
            </div>
            <div class="jexi-stat-content">
                <div class="jexi-stat-value" id="jexi-views-30min"><?php echo count($realtime_data['recent_views']); ?></div>
                <div class="jexi-stat-label"><?php _e('Page Views', 'jexi-analytics'); ?></div>
                <div class="jexi-stat-sub"><?php _e('In the last 30 minutes', 'jexi-analytics'); ?></div>
            </div>
        </div>
    </div>

    <!-- Real-Time Chart -->
    <div class="jexi-card">
        <div class="jexi-card-header">
            <h3><?php _e('Views Per Minute', 'jexi-analytics'); ?></h3>
        </div>
        <div class="jexi-card-body">
            <div class="jexi-chart-container jexi-chart-small">
                <canvas id="jexi-realtime-chart"></canvas>
            </div>
        </div>
    </div>

    <!-- Recent Page Views -->
    <div class="jexi-card">
        <div class="jexi-card-header">
            <h3><?php _e('Recent Page Views', 'jexi-analytics'); ?></h3>
        </div>
        <div class="jexi-card-body">
            <?php if (empty($realtime_data['recent_views'])): ?>
                <div class="jexi-no-data">
                    <span class="dashicons dashicons-clock"></span>
                    <p><?php _e('No recent page views', 'jexi-analytics'); ?></p>
                    <p class="jexi-no-data-hint"><?php _e('Page views from the last 30 minutes will appear here', 'jexi-analytics'); ?></p>
                </div>
            <?php else: ?>
                <div class="jexi-recent-views" id="jexi-recent-views-list">
                    <?php foreach ($realtime_data['recent_views'] as $view): ?>
                        <div class="jexi-recent-view-item">
                            <div class="jexi-recent-view-time">
                                <?php echo human_time_diff(strtotime($view->created_at), current_time('timestamp')); ?> <?php _e('ago', 'jexi-analytics'); ?>
                            </div>
                            <div class="jexi-recent-view-page">
                                <strong><?php echo esc_html(wp_trim_words($view->page_title ?: $view->page_url, 10)); ?></strong>
                                <span class="jexi-recent-view-url"><?php echo esc_html(wp_parse_url($view->page_url, PHP_URL_PATH) ?: '/'); ?></span>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<script>
    var jexiRealtimeData = <?php echo json_encode($realtime_data); ?>;

    // Auto-refresh real-time data every 30 seconds
    (function() {
        function refreshRealtimeData() {
            jQuery.ajax({
                url: jexiAnalyticsAdmin.ajax_url,
                type: 'POST',
                data: {
                    action: 'jexi_get_dashboard_data',
                    nonce: jexiAnalyticsAdmin.nonce,
                    type: 'realtime'
                },
                success: function(response) {
                    if (response.success) {
                        jQuery('#jexi-active-visitors').text(response.data.active_visitors);
                        jQuery('#jexi-views-30min').text(response.data.recent_views.length);
                        jQuery('#jexi-last-update-time').text(new Date().toLocaleTimeString());
                    }
                }
            });
        }

        setInterval(refreshRealtimeData, 30000);
    })();
</script>
