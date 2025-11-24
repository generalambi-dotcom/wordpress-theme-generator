<?php if (!defined('ABSPATH')) exit; ?>
<div class="wrap jexi-pro-wrap">
    <div class="jexi-header">
        <h1><span class="dashicons dashicons-admin-links"></span> <?php _e('Click Tracking', 'jexi-analytics-pro'); ?></h1>
        <?php include JEXI_PRO_PATH . 'admin/partials/date-picker.php'; ?>
    </div>

    <div class="jexi-stats-grid jexi-stats-5">
        <?php
        $click_types = array(
            'external' => array('icon' => 'external', 'label' => __('External Links', 'jexi-analytics-pro')),
            'download' => array('icon' => 'download', 'label' => __('Downloads', 'jexi-analytics-pro')),
            'email' => array('icon' => 'email', 'label' => __('Email Links', 'jexi-analytics-pro')),
            'phone' => array('icon' => 'phone', 'label' => __('Phone Links', 'jexi-analytics-pro')),
            'affiliate' => array('icon' => 'money-alt', 'label' => __('Affiliate Links', 'jexi-analytics-pro'))
        );
        foreach ($click_types as $type => $info):
            $type_count = $data['by_type'][$type] ?? 0;
        ?>
        <div class="jexi-stat-card jexi-filter-card" data-filter-type="<?php echo $type; ?>">
            <div class="jexi-stat-icon"><span class="dashicons dashicons-<?php echo $info['icon']; ?>"></span></div>
            <div class="jexi-stat-value"><?php echo number_format($type_count); ?></div>
            <div class="jexi-stat-label"><?php echo $info['label']; ?></div>
        </div>
        <?php endforeach; ?>
    </div>

    <div class="jexi-page-filters">
        <div class="jexi-filter-group">
            <label><?php _e('Click Type:', 'jexi-analytics-pro'); ?></label>
            <select id="jexi-click-type-filter">
                <option value=""><?php _e('All Types', 'jexi-analytics-pro'); ?></option>
                <option value="external"><?php _e('External Links', 'jexi-analytics-pro'); ?></option>
                <option value="download"><?php _e('Downloads', 'jexi-analytics-pro'); ?></option>
                <option value="email"><?php _e('Email Links', 'jexi-analytics-pro'); ?></option>
                <option value="phone"><?php _e('Phone Links', 'jexi-analytics-pro'); ?></option>
                <option value="affiliate"><?php _e('Affiliate Links', 'jexi-analytics-pro'); ?></option>
            </select>
        </div>
        <div class="jexi-filter-group">
            <label><?php _e('Group by:', 'jexi-analytics-pro'); ?></label>
            <select id="jexi-click-group-filter">
                <option value=""><?php _e('Individual Links', 'jexi-analytics-pro'); ?></option>
                <option value="domain"><?php _e('Domain', 'jexi-analytics-pro'); ?></option>
                <option value="page"><?php _e('Source Page', 'jexi-analytics-pro'); ?></option>
            </select>
        </div>
        <button type="button" class="button jexi-export-btn" data-type="clicks">
            <span class="dashicons dashicons-download"></span> <?php _e('Export CSV', 'jexi-analytics-pro'); ?>
        </button>
    </div>

    <div class="jexi-grid-2">
        <div class="jexi-card">
            <div class="jexi-card-header"><h3><?php _e('Clicks Over Time', 'jexi-analytics-pro'); ?></h3></div>
            <div class="jexi-card-body"><canvas id="jexi-clicks-chart"></canvas></div>
        </div>
        <div class="jexi-card">
            <div class="jexi-card-header"><h3><?php _e('Clicks by Type', 'jexi-analytics-pro'); ?></h3></div>
            <div class="jexi-card-body"><canvas id="jexi-clicks-type-chart"></canvas></div>
        </div>
    </div>

    <div class="jexi-card">
        <div class="jexi-card-header"><h3><?php _e('Click Details', 'jexi-analytics-pro'); ?></h3></div>
        <div class="jexi-card-body">
            <table class="jexi-table jexi-sortable" id="jexi-clicks-table">
                <thead>
                    <tr>
                        <th class="jexi-sortable-col" data-sort="url"><?php _e('Link', 'jexi-analytics-pro'); ?></th>
                        <th class="jexi-sortable-col" data-sort="type"><?php _e('Type', 'jexi-analytics-pro'); ?></th>
                        <th class="jexi-sortable-col jexi-num" data-sort="clicks"><?php _e('Clicks', 'jexi-analytics-pro'); ?></th>
                        <th class="jexi-sortable-col jexi-num" data-sort="visitors"><?php _e('Unique Visitors', 'jexi-analytics-pro'); ?></th>
                        <th class="jexi-sortable-col" data-sort="page"><?php _e('Top Source Page', 'jexi-analytics-pro'); ?></th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (!empty($data['clicks'])): ?>
                        <?php foreach ($data['clicks'] as $click): ?>
                        <tr>
                            <td>
                                <div class="jexi-link-info">
                                    <?php if ($click->click_type === 'external'): ?>
                                        <img src="https://www.google.com/s2/favicons?domain=<?php echo urlencode(parse_url($click->click_url, PHP_URL_HOST)); ?>&sz=16" class="jexi-favicon-small" alt="">
                                    <?php endif; ?>
                                    <a href="<?php echo esc_url($click->click_url); ?>" target="_blank" class="jexi-link-url">
                                        <?php echo esc_html(strlen($click->click_url) > 60 ? substr($click->click_url, 0, 60) . '...' : $click->click_url); ?>
                                    </a>
                                    <?php if (!empty($click->link_text)): ?>
                                        <span class="jexi-link-text"><?php echo esc_html(wp_trim_words($click->link_text, 5)); ?></span>
                                    <?php endif; ?>
                                </div>
                            </td>
                            <td><span class="jexi-type-badge jexi-click-<?php echo esc_attr($click->click_type); ?>"><?php echo esc_html(ucfirst($click->click_type)); ?></span></td>
                            <td class="jexi-num"><?php echo number_format($click->clicks); ?></td>
                            <td class="jexi-num"><?php echo number_format($click->unique_visitors ?? 0); ?></td>
                            <td class="jexi-truncate"><?php echo esc_html(wp_trim_words($click->top_page ?? '-', 5)); ?></td>
                        </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr><td colspan="5" class="jexi-no-data"><?php _e('No click data recorded yet.', 'jexi-analytics-pro'); ?></td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <?php if (!empty($data['downloads'])): ?>
    <div class="jexi-card">
        <div class="jexi-card-header"><h3><?php _e('Top Downloads', 'jexi-analytics-pro'); ?></h3></div>
        <div class="jexi-card-body">
            <table class="jexi-table">
                <thead>
                    <tr>
                        <th><?php _e('File', 'jexi-analytics-pro'); ?></th>
                        <th class="jexi-num"><?php _e('Downloads', 'jexi-analytics-pro'); ?></th>
                        <th class="jexi-num"><?php _e('Unique Visitors', 'jexi-analytics-pro'); ?></th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($data['downloads'] as $download): ?>
                    <tr>
                        <td>
                            <span class="dashicons dashicons-media-default"></span>
                            <?php echo esc_html(basename($download->click_url)); ?>
                        </td>
                        <td class="jexi-num"><?php echo number_format($download->clicks); ?></td>
                        <td class="jexi-num"><?php echo number_format($download->unique_visitors ?? 0); ?></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
    <?php endif; ?>
</div>
<script>
var jexiClickData = <?php echo json_encode($data); ?>;
</script>
