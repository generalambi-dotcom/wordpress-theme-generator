<?php if (!defined('ABSPATH')) exit; ?>
<div class="wrap jexi-pro-wrap">
    <div class="jexi-header">
        <h1><span class="dashicons dashicons-feedback"></span> <?php _e('Form Tracking', 'jexi-analytics-pro'); ?></h1>
        <?php include JEXI_PRO_PATH . 'admin/partials/date-picker.php'; ?>
    </div>

    <div class="jexi-stats-grid jexi-stats-4">
        <div class="jexi-stat-card">
            <div class="jexi-stat-icon"><span class="dashicons dashicons-forms"></span></div>
            <div class="jexi-stat-value"><?php echo intval($data['stats']['total_submissions'] ?? 0); ?></div>
            <div class="jexi-stat-label"><?php _e('Total Submissions', 'jexi-analytics-pro'); ?></div>
        </div>
        <div class="jexi-stat-card">
            <div class="jexi-stat-icon"><span class="dashicons dashicons-clipboard"></span></div>
            <div class="jexi-stat-value"><?php echo intval($data['stats']['unique_forms'] ?? 0); ?></div>
            <div class="jexi-stat-label"><?php _e('Active Forms', 'jexi-analytics-pro'); ?></div>
        </div>
        <div class="jexi-stat-card">
            <div class="jexi-stat-icon"><span class="dashicons dashicons-chart-line"></span></div>
            <div class="jexi-stat-value"><?php echo number_format($data['stats']['avg_per_day'] ?? 0, 1); ?></div>
            <div class="jexi-stat-label"><?php _e('Avg. per Day', 'jexi-analytics-pro'); ?></div>
        </div>
        <div class="jexi-stat-card">
            <div class="jexi-stat-icon"><span class="dashicons dashicons-megaphone"></span></div>
            <div class="jexi-stat-value"><?php echo intval($data['stats']['from_campaigns'] ?? 0); ?></div>
            <div class="jexi-stat-label"><?php _e('From Campaigns', 'jexi-analytics-pro'); ?></div>
        </div>
    </div>

    <div class="jexi-page-filters">
        <div class="jexi-filter-group">
            <label><?php _e('Form Plugin:', 'jexi-analytics-pro'); ?></label>
            <select id="jexi-form-plugin-filter">
                <option value=""><?php _e('All Plugins', 'jexi-analytics-pro'); ?></option>
                <?php foreach ($data['plugins'] ?? array() as $plugin): ?>
                    <option value="<?php echo esc_attr($plugin); ?>"><?php echo esc_html(ucwords(str_replace('_', ' ', $plugin))); ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="jexi-filter-group">
            <label><?php _e('Form:', 'jexi-analytics-pro'); ?></label>
            <select id="jexi-form-filter">
                <option value=""><?php _e('All Forms', 'jexi-analytics-pro'); ?></option>
                <?php foreach ($data['form_list'] ?? array() as $form): ?>
                    <option value="<?php echo esc_attr($form->form_id); ?>"><?php echo esc_html($form->form_name); ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <button type="button" class="button jexi-export-btn" data-type="forms">
            <span class="dashicons dashicons-download"></span> <?php _e('Export CSV', 'jexi-analytics-pro'); ?>
        </button>
    </div>

    <div class="jexi-grid-2">
        <div class="jexi-card">
            <div class="jexi-card-header"><h3><?php _e('Submissions Over Time', 'jexi-analytics-pro'); ?></h3></div>
            <div class="jexi-card-body"><canvas id="jexi-forms-chart"></canvas></div>
        </div>
        <div class="jexi-card">
            <div class="jexi-card-header"><h3><?php _e('Submissions by Form', 'jexi-analytics-pro'); ?></h3></div>
            <div class="jexi-card-body"><canvas id="jexi-forms-pie-chart"></canvas></div>
        </div>
    </div>

    <div class="jexi-card">
        <div class="jexi-card-header"><h3><?php _e('Form Performance', 'jexi-analytics-pro'); ?></h3></div>
        <div class="jexi-card-body">
            <table class="jexi-table jexi-sortable" id="jexi-forms-table">
                <thead>
                    <tr>
                        <th class="jexi-sortable-col" data-sort="name"><?php _e('Form', 'jexi-analytics-pro'); ?></th>
                        <th class="jexi-sortable-col" data-sort="plugin"><?php _e('Plugin', 'jexi-analytics-pro'); ?></th>
                        <th class="jexi-sortable-col jexi-num" data-sort="submissions"><?php _e('Submissions', 'jexi-analytics-pro'); ?></th>
                        <th class="jexi-sortable-col jexi-num" data-sort="unique"><?php _e('Unique Visitors', 'jexi-analytics-pro'); ?></th>
                        <th class="jexi-sortable-col" data-sort="page"><?php _e('Top Page', 'jexi-analytics-pro'); ?></th>
                        <th class="jexi-sortable-col" data-sort="source"><?php _e('Top Source', 'jexi-analytics-pro'); ?></th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (!empty($data['forms'])): ?>
                        <?php foreach ($data['forms'] as $form): ?>
                        <tr>
                            <td class="jexi-form-name"><?php echo esc_html($form->form_name); ?></td>
                            <td><span class="jexi-plugin-badge"><?php echo esc_html(ucwords(str_replace('_', ' ', $form->form_plugin))); ?></span></td>
                            <td class="jexi-num"><?php echo number_format($form->submissions); ?></td>
                            <td class="jexi-num"><?php echo number_format($form->unique_visitors ?? 0); ?></td>
                            <td class="jexi-truncate"><?php echo esc_html(wp_trim_words($form->top_page ?? '-', 5)); ?></td>
                            <td><?php echo esc_html($form->top_source ?? 'Direct'); ?></td>
                        </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr><td colspan="6" class="jexi-no-data"><?php _e('No form submissions recorded yet.', 'jexi-analytics-pro'); ?></td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <div class="jexi-card">
        <div class="jexi-card-header"><h3><?php _e('Recent Submissions', 'jexi-analytics-pro'); ?></h3></div>
        <div class="jexi-card-body">
            <table class="jexi-table" id="jexi-recent-forms-table">
                <thead>
                    <tr>
                        <th><?php _e('Form', 'jexi-analytics-pro'); ?></th>
                        <th><?php _e('Page', 'jexi-analytics-pro'); ?></th>
                        <th><?php _e('Source', 'jexi-analytics-pro'); ?></th>
                        <th><?php _e('Campaign', 'jexi-analytics-pro'); ?></th>
                        <th><?php _e('Location', 'jexi-analytics-pro'); ?></th>
                        <th><?php _e('Time', 'jexi-analytics-pro'); ?></th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (!empty($data['recent'])): ?>
                        <?php foreach ($data['recent'] as $sub): ?>
                        <tr>
                            <td><?php echo esc_html($sub->form_name); ?></td>
                            <td class="jexi-truncate"><?php echo esc_html(wp_trim_words($sub->page_title ?? $sub->page_url ?? '-', 4)); ?></td>
                            <td><?php echo esc_html($sub->referrer_domain ?: 'Direct'); ?></td>
                            <td><?php echo esc_html($sub->utm_campaign ?: '-'); ?></td>
                            <td>
                                <span class="jexi-flag"><?php echo Jexi_Pro_Geo_Locator::get_flag($sub->country_code ?? ''); ?></span>
                                <?php echo esc_html($sub->country_name ?? ''); ?>
                            </td>
                            <td><?php echo human_time_diff(strtotime($sub->created_at)); ?> ago</td>
                        </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr><td colspan="6" class="jexi-no-data"><?php _e('No recent submissions.', 'jexi-analytics-pro'); ?></td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
<script>
var jexiFormData = <?php echo json_encode($data); ?>;
</script>
