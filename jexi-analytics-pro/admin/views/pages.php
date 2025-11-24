<?php if (!defined('ABSPATH')) exit; ?>
<div class="wrap jexi-pro-wrap">
    <div class="jexi-header">
        <h1><span class="dashicons dashicons-admin-page"></span> <?php _e('Pages', 'jexi-analytics-pro'); ?></h1>
        <?php include JEXI_PRO_PATH . 'admin/partials/date-picker.php'; ?>
    </div>

    <div class="jexi-page-filters">
        <div class="jexi-filter-group">
            <label><?php _e('Page Type:', 'jexi-analytics-pro'); ?></label>
            <select id="jexi-page-type-filter">
                <option value=""><?php _e('All Types', 'jexi-analytics-pro'); ?></option>
                <option value="post"><?php _e('Posts', 'jexi-analytics-pro'); ?></option>
                <option value="page"><?php _e('Pages', 'jexi-analytics-pro'); ?></option>
                <option value="product"><?php _e('Products', 'jexi-analytics-pro'); ?></option>
                <option value="category"><?php _e('Categories', 'jexi-analytics-pro'); ?></option>
                <option value="tag"><?php _e('Tags', 'jexi-analytics-pro'); ?></option>
                <option value="author"><?php _e('Authors', 'jexi-analytics-pro'); ?></option>
            </select>
        </div>
        <div class="jexi-filter-group">
            <label><?php _e('Group by:', 'jexi-analytics-pro'); ?></label>
            <select id="jexi-page-group-filter">
                <option value=""><?php _e('Individual Pages', 'jexi-analytics-pro'); ?></option>
                <option value="type"><?php _e('Page Type', 'jexi-analytics-pro'); ?></option>
                <option value="author"><?php _e('Author', 'jexi-analytics-pro'); ?></option>
                <option value="category"><?php _e('Category', 'jexi-analytics-pro'); ?></option>
            </select>
        </div>
        <div class="jexi-filter-group">
            <input type="text" id="jexi-page-search" placeholder="<?php _e('Search pages...', 'jexi-analytics-pro'); ?>" class="regular-text">
        </div>
        <button type="button" class="button jexi-export-btn" data-type="pages">
            <span class="dashicons dashicons-download"></span> <?php _e('Export CSV', 'jexi-analytics-pro'); ?>
        </button>
    </div>

    <div class="jexi-card">
        <div class="jexi-card-body">
            <table class="jexi-table jexi-sortable" id="jexi-pages-table">
                <thead>
                    <tr>
                        <th class="jexi-sortable-col" data-sort="title"><?php _e('Page', 'jexi-analytics-pro'); ?></th>
                        <th class="jexi-sortable-col jexi-num" data-sort="visitors"><?php _e('Visitors', 'jexi-analytics-pro'); ?></th>
                        <th class="jexi-sortable-col jexi-num" data-sort="views"><?php _e('Views', 'jexi-analytics-pro'); ?></th>
                        <th class="jexi-sortable-col jexi-num" data-sort="time"><?php _e('Avg. Time', 'jexi-analytics-pro'); ?></th>
                        <th class="jexi-sortable-col jexi-num" data-sort="entrances"><?php _e('Entrances', 'jexi-analytics-pro'); ?></th>
                        <th class="jexi-sortable-col jexi-num" data-sort="exits"><?php _e('Exits', 'jexi-analytics-pro'); ?></th>
                        <th class="jexi-actions"><?php _e('Actions', 'jexi-analytics-pro'); ?></th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (!empty($data['pages']['data'])): ?>
                        <?php foreach ($data['pages']['data'] as $page): ?>
                        <tr data-url="<?php echo esc_attr($page->page_url); ?>">
                            <td>
                                <div class="jexi-page-info">
                                    <span class="jexi-page-type jexi-type-<?php echo esc_attr($page->page_type ?? 'page'); ?>"><?php echo esc_html(ucfirst($page->page_type ?? 'page')); ?></span>
                                    <a href="<?php echo esc_url($page->page_url); ?>" target="_blank" class="jexi-page-title">
                                        <?php echo esc_html($page->page_title ?: $page->page_url); ?>
                                    </a>
                                    <span class="jexi-page-url"><?php echo esc_html($page->page_url); ?></span>
                                </div>
                            </td>
                            <td class="jexi-num"><?php echo number_format($page->visitors); ?></td>
                            <td class="jexi-num"><?php echo number_format($page->views); ?></td>
                            <td class="jexi-num"><?php echo jexi_pro_format_duration($page->avg_time ?? 0); ?></td>
                            <td class="jexi-num"><?php echo number_format($page->entrances ?? 0); ?></td>
                            <td class="jexi-num"><?php echo number_format($page->exits ?? 0); ?></td>
                            <td class="jexi-actions">
                                <a href="#" class="jexi-solo-report-btn" data-type="page" data-id="<?php echo esc_attr($page->page_url); ?>" title="<?php _e('View Solo Report', 'jexi-analytics-pro'); ?>">
                                    <span class="dashicons dashicons-chart-bar"></span>
                                </a>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr><td colspan="7" class="jexi-no-data"><?php _e('No page data available for this period.', 'jexi-analytics-pro'); ?></td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
            <?php if ($data['pages']['total'] > 10): ?>
            <div class="jexi-pagination">
                <span class="jexi-pagination-info">
                    <?php printf(__('Showing %d of %d pages', 'jexi-analytics-pro'), min(10, $data['pages']['total']), $data['pages']['total']); ?>
                </span>
                <button type="button" class="button jexi-load-more" data-type="pages" data-offset="10"><?php _e('Load More', 'jexi-analytics-pro'); ?></button>
            </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<div id="jexi-solo-report-modal" class="jexi-modal">
    <div class="jexi-modal-content jexi-modal-large">
        <div class="jexi-modal-header">
            <h2><?php _e('Solo Report', 'jexi-analytics-pro'); ?></h2>
            <button type="button" class="jexi-modal-close">&times;</button>
        </div>
        <div class="jexi-modal-body" id="jexi-solo-report-content">
            <div class="jexi-loading"><?php _e('Loading...', 'jexi-analytics-pro'); ?></div>
        </div>
    </div>
</div>
