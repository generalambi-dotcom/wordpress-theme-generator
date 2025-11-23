<?php
/**
 * Dashboard View
 */

if (!defined('ABSPATH')) {
    exit;
}
?>

<div class="wrap jexi-analytics-wrap">
    <div class="jexi-header">
        <div class="jexi-header-left">
            <h1 class="jexi-logo">
                <span class="dashicons dashicons-chart-area"></span>
                <?php _e('Jexi Analytics', 'jexi-analytics'); ?>
            </h1>
        </div>
        <div class="jexi-header-right">
            <?php include JEXI_ANALYTICS_PLUGIN_DIR . 'admin/partials/date-picker.php'; ?>
        </div>
    </div>

    <!-- Stats Cards -->
    <div class="jexi-stats-grid">
        <div class="jexi-stat-card">
            <div class="jexi-stat-label"><?php _e('Visitors', 'jexi-analytics'); ?></div>
            <div class="jexi-stat-value"><?php echo number_format($stats['visitors']['value']); ?></div>
            <div class="jexi-stat-change <?php echo $stats['visitors']['change'] >= 0 ? 'positive' : 'negative'; ?>">
                <span class="dashicons dashicons-arrow-<?php echo $stats['visitors']['change'] >= 0 ? 'up' : 'down'; ?>-alt"></span>
                <?php echo abs($stats['visitors']['change']); ?>% <?php _e('vs. previous period', 'jexi-analytics'); ?>
            </div>
        </div>

        <div class="jexi-stat-card">
            <div class="jexi-stat-label"><?php _e('Views', 'jexi-analytics'); ?></div>
            <div class="jexi-stat-value"><?php echo number_format($stats['views']['value']); ?></div>
            <div class="jexi-stat-change <?php echo $stats['views']['change'] >= 0 ? 'positive' : 'negative'; ?>">
                <span class="dashicons dashicons-arrow-<?php echo $stats['views']['change'] >= 0 ? 'up' : 'down'; ?>-alt"></span>
                <?php echo abs($stats['views']['change']); ?>% <?php _e('vs. previous period', 'jexi-analytics'); ?>
            </div>
        </div>

        <div class="jexi-stat-card">
            <div class="jexi-stat-label"><?php _e('Sessions', 'jexi-analytics'); ?></div>
            <div class="jexi-stat-value"><?php echo number_format($stats['sessions']['value']); ?></div>
            <div class="jexi-stat-change <?php echo $stats['sessions']['change'] >= 0 ? 'positive' : 'negative'; ?>">
                <span class="dashicons dashicons-arrow-<?php echo $stats['sessions']['change'] >= 0 ? 'up' : 'down'; ?>-alt"></span>
                <?php echo abs($stats['sessions']['change']); ?>% <?php _e('vs. previous period', 'jexi-analytics'); ?>
            </div>
        </div>

        <div class="jexi-stat-card">
            <div class="jexi-stat-label"><?php _e('Avg. Session Duration', 'jexi-analytics'); ?></div>
            <div class="jexi-stat-value"><?php echo esc_html($stats['avg_duration']['formatted']); ?></div>
            <div class="jexi-stat-change <?php echo $stats['avg_duration']['change'] >= 0 ? 'positive' : 'negative'; ?>">
                <span class="dashicons dashicons-arrow-<?php echo $stats['avg_duration']['change'] >= 0 ? 'up' : 'down'; ?>-alt"></span>
                <?php echo abs($stats['avg_duration']['change']); ?>% <?php _e('vs. previous period', 'jexi-analytics'); ?>
            </div>
        </div>

        <div class="jexi-stat-card">
            <div class="jexi-stat-label"><?php _e('Bounce Rate', 'jexi-analytics'); ?></div>
            <div class="jexi-stat-value"><?php echo $stats['bounce_rate']['value']; ?>%</div>
            <div class="jexi-stat-change <?php echo $stats['bounce_rate']['change'] <= 0 ? 'positive' : 'negative'; ?>">
                <span class="dashicons dashicons-arrow-<?php echo $stats['bounce_rate']['change'] <= 0 ? 'down' : 'up'; ?>-alt"></span>
                <?php echo abs($stats['bounce_rate']['change']); ?>% <?php _e('vs. previous period', 'jexi-analytics'); ?>
            </div>
        </div>

        <div class="jexi-stat-card">
            <div class="jexi-stat-label"><?php _e('Views Per Session', 'jexi-analytics'); ?></div>
            <div class="jexi-stat-value"><?php echo $stats['views_per_session']['value']; ?></div>
            <div class="jexi-stat-change <?php echo $stats['views_per_session']['change'] >= 0 ? 'positive' : 'negative'; ?>">
                <span class="dashicons dashicons-arrow-<?php echo $stats['views_per_session']['change'] >= 0 ? 'up' : 'down'; ?>-alt"></span>
                <?php echo abs($stats['views_per_session']['change']); ?>% <?php _e('vs. previous period', 'jexi-analytics'); ?>
            </div>
        </div>
    </div>

    <!-- Chart Section -->
    <div class="jexi-card jexi-chart-card">
        <div class="jexi-card-header">
            <div class="jexi-chart-toggles">
                <button type="button" class="jexi-toggle-btn active" data-dataset="visitors">
                    <span class="jexi-dot visitors"></span> <?php _e('Visitors', 'jexi-analytics'); ?>
                </button>
                <button type="button" class="jexi-toggle-btn active" data-dataset="views">
                    <span class="jexi-dot views"></span> <?php _e('Views', 'jexi-analytics'); ?>
                </button>
            </div>
            <div class="jexi-chart-interval">
                <select id="jexi-chart-interval">
                    <option value="daily"><?php _e('Daily', 'jexi-analytics'); ?></option>
                    <option value="weekly"><?php _e('Weekly', 'jexi-analytics'); ?></option>
                </select>
            </div>
        </div>
        <div class="jexi-card-body">
            <div class="jexi-chart-container">
                <canvas id="jexi-main-chart"></canvas>
            </div>
        </div>
    </div>

    <!-- Bottom Grid -->
    <div class="jexi-bottom-grid">
        <!-- Top Pages -->
        <div class="jexi-card">
            <div class="jexi-card-header">
                <h3><?php _e('Top Pages', 'jexi-analytics'); ?></h3>
                <a href="<?php echo admin_url('admin.php?page=jexi-analytics-pages'); ?>" class="jexi-view-all">
                    <?php _e('View All', 'jexi-analytics'); ?> &rarr;
                </a>
            </div>
            <div class="jexi-card-body">
                <?php if (empty($top_pages['data'])): ?>
                    <div class="jexi-no-data">
                        <span class="dashicons dashicons-chart-bar"></span>
                        <p><?php _e('No page views yet', 'jexi-analytics'); ?></p>
                    </div>
                <?php else: ?>
                    <table class="jexi-table">
                        <thead>
                            <tr>
                                <th><?php _e('Page', 'jexi-analytics'); ?></th>
                                <th class="jexi-num"><?php _e('Visitors', 'jexi-analytics'); ?></th>
                                <th class="jexi-num"><?php _e('Views', 'jexi-analytics'); ?></th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($top_pages['data'] as $page): ?>
                                <tr>
                                    <td class="jexi-page-title">
                                        <span title="<?php echo esc_attr($page->page_title); ?>">
                                            <?php echo esc_html(wp_trim_words($page->page_title ?: $page->page_url, 8)); ?>
                                        </span>
                                    </td>
                                    <td class="jexi-num"><?php echo number_format($page->visitors); ?></td>
                                    <td class="jexi-num"><?php echo number_format($page->views); ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                <?php endif; ?>
            </div>
        </div>

        <!-- Top Referrers -->
        <div class="jexi-card">
            <div class="jexi-card-header">
                <h3><?php _e('Top Referrers', 'jexi-analytics'); ?></h3>
                <a href="<?php echo admin_url('admin.php?page=jexi-analytics-referrers'); ?>" class="jexi-view-all">
                    <?php _e('View All', 'jexi-analytics'); ?> &rarr;
                </a>
            </div>
            <div class="jexi-card-body">
                <?php if (empty($referrers['referrers'])): ?>
                    <div class="jexi-no-data">
                        <span class="dashicons dashicons-admin-links"></span>
                        <p><?php _e('No referrer data yet', 'jexi-analytics'); ?></p>
                    </div>
                <?php else: ?>
                    <table class="jexi-table">
                        <thead>
                            <tr>
                                <th><?php _e('Source', 'jexi-analytics'); ?></th>
                                <th class="jexi-num"><?php _e('Visitors', 'jexi-analytics'); ?></th>
                                <th class="jexi-num"><?php _e('Sessions', 'jexi-analytics'); ?></th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($referrers['referrers'] as $ref): ?>
                                <tr>
                                    <td>
                                        <span class="jexi-referrer-type jexi-type-<?php echo esc_attr($ref->referrer_type); ?>">
                                            <?php echo esc_html(ucfirst($ref->referrer_type)); ?>
                                        </span>
                                        <?php echo esc_html($ref->referrer_domain); ?>
                                    </td>
                                    <td class="jexi-num"><?php echo number_format($ref->visitors); ?></td>
                                    <td class="jexi-num"><?php echo number_format($ref->sessions); ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<script>
    var jexiChartData = <?php echo json_encode($chart_data); ?>;
</script>
