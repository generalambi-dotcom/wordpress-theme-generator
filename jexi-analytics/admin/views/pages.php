<?php
/**
 * Pages Analytics View
 */

if (!defined('ABSPATH')) {
    exit;
}
?>

<div class="wrap jexi-analytics-wrap">
    <div class="jexi-header">
        <div class="jexi-header-left">
            <h1>
                <span class="dashicons dashicons-admin-page"></span>
                <?php _e('Pages', 'jexi-analytics'); ?>
            </h1>
        </div>
        <div class="jexi-header-right">
            <?php include JEXI_ANALYTICS_PLUGIN_DIR . 'admin/partials/date-picker.php'; ?>
            <button type="button" class="button jexi-export-btn" data-type="pages">
                <span class="dashicons dashicons-download"></span>
                <?php _e('Export CSV', 'jexi-analytics'); ?>
            </button>
        </div>
    </div>

    <!-- Stats Cards -->
    <div class="jexi-stats-grid jexi-stats-3">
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
    </div>

    <!-- Sidebar + Content Layout -->
    <div class="jexi-content-layout">
        <div class="jexi-sidebar">
            <div class="jexi-sidebar-section">
                <h4><?php _e('PAGES', 'jexi-analytics'); ?></h4>
                <ul class="jexi-sidebar-menu">
                    <li><a href="<?php echo add_query_arg('filter', 'blog', remove_query_arg('filter')); ?>" <?php echo $filter === 'blog' ? 'class="active"' : ''; ?>><?php _e('Blog Posts', 'jexi-analytics'); ?></a></li>
                    <li><a href="<?php echo add_query_arg('filter', 'landing', remove_query_arg('filter')); ?>" <?php echo $filter === 'landing' ? 'class="active"' : ''; ?>><?php _e('Top Landing Pages', 'jexi-analytics'); ?></a></li>
                    <li><a href="<?php echo add_query_arg('filter', 'growing', remove_query_arg('filter')); ?>" <?php echo $filter === 'growing' ? 'class="active"' : ''; ?>><?php _e('Fastest-Growing Pages', 'jexi-analytics'); ?></a></li>
                    <li><a href="<?php echo add_query_arg('filter', 'today', remove_query_arg('filter')); ?>" <?php echo $filter === 'today' ? 'class="active"' : ''; ?>><?php _e('Today', 'jexi-analytics'); ?></a></li>
                </ul>
            </div>
        </div>

        <div class="jexi-main-content">
            <!-- Chart -->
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
                        </select>
                    </div>
                </div>
                <div class="jexi-card-body">
                    <div class="jexi-chart-container">
                        <canvas id="jexi-main-chart"></canvas>
                    </div>
                </div>
            </div>

            <!-- Pages Table -->
            <div class="jexi-card">
                <div class="jexi-card-header">
                    <h3><?php _e('All Pages', 'jexi-analytics'); ?></h3>
                    <div class="jexi-table-controls">
                        <button type="button" class="button jexi-toggle-columns">
                            <span class="dashicons dashicons-columns"></span>
                            <?php _e('Toggle Columns', 'jexi-analytics'); ?>
                        </button>
                    </div>
                </div>
                <div class="jexi-card-body">
                    <?php if (empty($pages_data['data'])): ?>
                        <div class="jexi-no-data">
                            <span class="dashicons dashicons-chart-bar"></span>
                            <p><?php _e('No page views recorded yet', 'jexi-analytics'); ?></p>
                        </div>
                    <?php else: ?>
                        <table class="jexi-table jexi-table-full">
                            <thead>
                                <tr>
                                    <th class="jexi-col-num">#</th>
                                    <th><?php _e('Title', 'jexi-analytics'); ?></th>
                                    <th class="jexi-num"><?php _e('Visitors', 'jexi-analytics'); ?></th>
                                    <th class="jexi-num"><?php _e('Views', 'jexi-analytics'); ?></th>
                                    <th class="jexi-num"><?php _e('Avg. Time', 'jexi-analytics'); ?></th>
                                    <th class="jexi-num"><?php _e('Bounce Rate', 'jexi-analytics'); ?></th>
                                    <th><?php _e('URL', 'jexi-analytics'); ?></th>
                                    <th><?php _e('Type', 'jexi-analytics'); ?></th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php
                                $row_num = $offset + 1;
                                foreach ($pages_data['data'] as $page):
                                ?>
                                    <tr>
                                        <td class="jexi-col-num"><?php echo $row_num++; ?></td>
                                        <td class="jexi-page-title">
                                            <strong><?php echo esc_html($page->page_title ?: __('(no title)', 'jexi-analytics')); ?></strong>
                                        </td>
                                        <td class="jexi-num"><?php echo number_format($page->visitors); ?></td>
                                        <td class="jexi-num"><?php echo number_format($page->views); ?></td>
                                        <td class="jexi-num"><?php echo $this->format_duration($page->avg_time ?? 0); ?></td>
                                        <td class="jexi-num"><?php echo round($page->bounce_rate ?? 0); ?>%</td>
                                        <td class="jexi-url">
                                            <a href="<?php echo esc_url($page->page_url); ?>" target="_blank" rel="noopener">
                                                <?php echo esc_html(wp_parse_url($page->page_url, PHP_URL_PATH) ?: '/'); ?>
                                                <span class="dashicons dashicons-external"></span>
                                            </a>
                                        </td>
                                        <td>
                                            <span class="jexi-badge jexi-badge-<?php echo esc_attr($page->page_type); ?>">
                                                <?php echo esc_html(ucfirst($page->page_type)); ?>
                                            </span>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>

                        <!-- Pagination -->
                        <?php if ($total_pages > 1): ?>
                            <div class="jexi-pagination">
                                <?php
                                $base_url = add_query_arg(array('paged' => '%#%'));
                                echo paginate_links(array(
                                    'base' => str_replace(999999999, '%#%', esc_url(add_query_arg('paged', 999999999))),
                                    'format' => '',
                                    'current' => $page,
                                    'total' => $total_pages,
                                    'prev_text' => '&laquo;',
                                    'next_text' => '&raquo;'
                                ));
                                ?>
                            </div>
                        <?php endif; ?>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
    var jexiChartData = <?php echo json_encode($chart_data); ?>;
</script>

<?php
// Helper function for formatting duration
function format_duration($seconds) {
    $seconds = intval($seconds);
    if ($seconds < 60) {
        return '0:' . str_pad($seconds, 2, '0', STR_PAD_LEFT);
    }
    $minutes = floor($seconds / 60);
    $remaining = $seconds % 60;
    return $minutes . ':' . str_pad($remaining, 2, '0', STR_PAD_LEFT);
}
?>
