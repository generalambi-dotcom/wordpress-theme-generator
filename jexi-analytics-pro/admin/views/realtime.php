<?php if (!defined('ABSPATH')) exit; ?>
<div class="wrap jexi-pro-wrap">
    <div class="jexi-header">
        <h1><span class="dashicons dashicons-clock"></span> <?php _e('Real-Time Analytics', 'jexi-analytics-pro'); ?> <span class="jexi-live-dot"></span></h1>
        <span class="jexi-last-update"><?php _e('Updates every 10 seconds', 'jexi-analytics-pro'); ?></span>
    </div>

    <div class="jexi-stats-grid jexi-stats-2">
        <div class="jexi-stat-card jexi-stat-realtime">
            <div class="jexi-stat-icon"><span class="dashicons dashicons-groups"></span></div>
            <div class="jexi-stat-value" id="jexi-active-visitors"><?php echo intval($data['active_visitors']); ?></div>
            <div class="jexi-stat-label"><?php _e('Active Visitors', 'jexi-analytics-pro'); ?></div>
            <div class="jexi-stat-sub"><?php _e('in the last 5 minutes', 'jexi-analytics-pro'); ?></div>
        </div>
        <div class="jexi-stat-card">
            <div class="jexi-stat-icon"><span class="dashicons dashicons-visibility"></span></div>
            <div class="jexi-stat-value" id="jexi-views-30"><?php echo count($data['recent_views']); ?></div>
            <div class="jexi-stat-label"><?php _e('Page Views', 'jexi-analytics-pro'); ?></div>
            <div class="jexi-stat-sub"><?php _e('in the last 30 minutes', 'jexi-analytics-pro'); ?></div>
        </div>
    </div>

    <div class="jexi-grid-2">
        <div class="jexi-card">
            <div class="jexi-card-header"><h3><?php _e('Views - Last 5 Minutes', 'jexi-analytics-pro'); ?></h3></div>
            <div class="jexi-card-body"><canvas id="jexi-chart-5min"></canvas></div>
        </div>
        <div class="jexi-card">
            <div class="jexi-card-header"><h3><?php _e('Views - Last 30 Minutes', 'jexi-analytics-pro'); ?></h3></div>
            <div class="jexi-card-body"><canvas id="jexi-chart-30min"></canvas></div>
        </div>
    </div>

    <div class="jexi-grid-2">
        <div class="jexi-card">
            <div class="jexi-card-header"><h3><?php _e('Active Pages', 'jexi-analytics-pro'); ?></h3></div>
            <div class="jexi-card-body" id="jexi-active-pages">
                <?php if (!empty($data['active_pages'])): ?>
                    <table class="jexi-table">
                        <thead><tr><th><?php _e('Page', 'jexi-analytics-pro'); ?></th><th class="jexi-num"><?php _e('Visitors', 'jexi-analytics-pro'); ?></th></tr></thead>
                        <tbody>
                            <?php foreach ($data['active_pages'] as $page): ?>
                            <tr><td><?php echo esc_html(wp_trim_words($page->page_title ?: $page->page_url, 6)); ?></td><td class="jexi-num"><?php echo intval($page->visitors); ?></td></tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                <?php else: ?>
                    <p class="jexi-no-data"><?php _e('No active pages', 'jexi-analytics-pro'); ?></p>
                <?php endif; ?>
            </div>
        </div>
        <div class="jexi-card">
            <div class="jexi-card-header"><h3><?php _e('Recent Activity', 'jexi-analytics-pro'); ?></h3></div>
            <div class="jexi-card-body jexi-recent-activity" id="jexi-recent-views">
                <?php foreach ($data['recent_views'] as $view): ?>
                <div class="jexi-activity-item">
                    <span class="jexi-flag"><?php echo Jexi_Pro_Geo_Locator::get_flag($view->country_code ?? ''); ?></span>
                    <span class="jexi-activity-page"><?php echo esc_html(wp_trim_words($view->page_title ?: $view->page_url, 5)); ?></span>
                    <span class="jexi-activity-meta"><?php echo esc_html($view->device_type ?? ''); ?> - <?php echo human_time_diff(strtotime($view->created_at)); ?> ago</span>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>

    <?php if ($data['spike_analysis']): ?>
    <div class="jexi-card">
        <div class="jexi-card-header"><h3><?php _e('Traffic Spike Analysis', 'jexi-analytics-pro'); ?></h3></div>
        <div class="jexi-card-body jexi-spike-grid">
            <?php foreach ($data['spike_analysis'] as $type => $items): if (!empty($items)): ?>
            <div class="jexi-spike-section">
                <h4><?php echo ucwords(str_replace('_', ' ', $type)); ?></h4>
                <ul><?php foreach (array_slice($items, 0, 5) as $item): ?>
                    <li><?php echo esc_html($item->referrer_domain ?? $item->page_title ?? $item->country_name ?? $item->utm_campaign ?? $item->device_type ?? ''); ?></li>
                <?php endforeach; ?></ul>
            </div>
            <?php endif; endforeach; ?>
        </div>
    </div>
    <?php endif; ?>
</div>
<script>var jexiRealtimeData = <?php echo json_encode($data); ?>;</script>
