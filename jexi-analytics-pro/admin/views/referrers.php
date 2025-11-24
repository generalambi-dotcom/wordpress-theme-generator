<?php if (!defined('ABSPATH')) exit; ?>
<div class="wrap jexi-pro-wrap">
    <div class="jexi-header">
        <h1><span class="dashicons dashicons-admin-links"></span> <?php _e('Referrers', 'jexi-analytics-pro'); ?></h1>
        <?php include JEXI_PRO_PATH . 'admin/partials/date-picker.php'; ?>
    </div>

    <div class="jexi-stats-grid jexi-stats-5">
        <?php
        $types = array(
            'direct' => array('icon' => 'admin-home', 'label' => __('Direct', 'jexi-analytics-pro')),
            'search' => array('icon' => 'search', 'label' => __('Search', 'jexi-analytics-pro')),
            'social' => array('icon' => 'share', 'label' => __('Social', 'jexi-analytics-pro')),
            'referral' => array('icon' => 'admin-links', 'label' => __('Referral', 'jexi-analytics-pro')),
            'email' => array('icon' => 'email', 'label' => __('Email', 'jexi-analytics-pro'))
        );
        foreach ($types as $type => $info):
            $type_data = array_filter($data['by_type'], function($t) use ($type) { return $t->referrer_type === $type; });
            $type_data = reset($type_data);
        ?>
        <div class="jexi-stat-card jexi-filter-card <?php echo isset($_GET['type']) && $_GET['type'] === $type ? 'active' : ''; ?>" data-filter-type="<?php echo $type; ?>">
            <div class="jexi-stat-icon"><span class="dashicons dashicons-<?php echo $info['icon']; ?>"></span></div>
            <div class="jexi-stat-value"><?php echo number_format($type_data->sessions ?? 0); ?></div>
            <div class="jexi-stat-label"><?php echo $info['label']; ?></div>
        </div>
        <?php endforeach; ?>
    </div>

    <div class="jexi-page-filters">
        <div class="jexi-filter-group">
            <label><?php _e('Type:', 'jexi-analytics-pro'); ?></label>
            <select id="jexi-referrer-type-filter">
                <option value=""><?php _e('All Types', 'jexi-analytics-pro'); ?></option>
                <option value="search"><?php _e('Search Engines', 'jexi-analytics-pro'); ?></option>
                <option value="social"><?php _e('Social Media', 'jexi-analytics-pro'); ?></option>
                <option value="referral"><?php _e('Referrals', 'jexi-analytics-pro'); ?></option>
                <option value="email"><?php _e('Email', 'jexi-analytics-pro'); ?></option>
            </select>
        </div>
        <div class="jexi-filter-group">
            <label><?php _e('Group by:', 'jexi-analytics-pro'); ?></label>
            <select id="jexi-referrer-group-filter">
                <option value=""><?php _e('Individual Referrers', 'jexi-analytics-pro'); ?></option>
                <option value="type"><?php _e('Referrer Type', 'jexi-analytics-pro'); ?></option>
            </select>
        </div>
        <button type="button" class="button jexi-export-btn" data-type="referrers">
            <span class="dashicons dashicons-download"></span> <?php _e('Export CSV', 'jexi-analytics-pro'); ?>
        </button>
    </div>

    <div class="jexi-grid-2">
        <div class="jexi-card">
            <div class="jexi-card-header"><h3><?php _e('Traffic by Source', 'jexi-analytics-pro'); ?></h3></div>
            <div class="jexi-card-body"><canvas id="jexi-referrer-chart"></canvas></div>
        </div>
        <div class="jexi-card">
            <div class="jexi-card-header"><h3><?php _e('Sessions by Type', 'jexi-analytics-pro'); ?></h3></div>
            <div class="jexi-card-body"><canvas id="jexi-type-chart"></canvas></div>
        </div>
    </div>

    <div class="jexi-card">
        <div class="jexi-card-header"><h3><?php _e('Top Referrers', 'jexi-analytics-pro'); ?></h3></div>
        <div class="jexi-card-body">
            <table class="jexi-table jexi-sortable" id="jexi-referrers-table">
                <thead>
                    <tr>
                        <th class="jexi-sortable-col" data-sort="domain"><?php _e('Referrer', 'jexi-analytics-pro'); ?></th>
                        <th class="jexi-sortable-col" data-sort="type"><?php _e('Type', 'jexi-analytics-pro'); ?></th>
                        <th class="jexi-sortable-col jexi-num" data-sort="visitors"><?php _e('Visitors', 'jexi-analytics-pro'); ?></th>
                        <th class="jexi-sortable-col jexi-num" data-sort="sessions"><?php _e('Sessions', 'jexi-analytics-pro'); ?></th>
                        <th class="jexi-sortable-col jexi-num" data-sort="views"><?php _e('Views', 'jexi-analytics-pro'); ?></th>
                        <th class="jexi-sortable-col jexi-num" data-sort="duration"><?php _e('Avg. Duration', 'jexi-analytics-pro'); ?></th>
                        <th class="jexi-sortable-col jexi-num" data-sort="bounce"><?php _e('Bounce Rate', 'jexi-analytics-pro'); ?></th>
                        <th class="jexi-actions"><?php _e('Actions', 'jexi-analytics-pro'); ?></th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (!empty($data['referrers'])): ?>
                        <?php foreach ($data['referrers'] as $ref): ?>
                        <tr>
                            <td>
                                <div class="jexi-referrer-info">
                                    <img src="https://www.google.com/s2/favicons?domain=<?php echo urlencode($ref->referrer_domain); ?>&sz=32" class="jexi-favicon" alt="">
                                    <span class="jexi-referrer-domain"><?php echo esc_html($ref->referrer_domain); ?></span>
                                </div>
                            </td>
                            <td><span class="jexi-type-badge jexi-type-<?php echo esc_attr($ref->referrer_type); ?>"><?php echo esc_html(ucfirst($ref->referrer_type)); ?></span></td>
                            <td class="jexi-num"><?php echo number_format($ref->visitors); ?></td>
                            <td class="jexi-num"><?php echo number_format($ref->sessions); ?></td>
                            <td class="jexi-num"><?php echo number_format($ref->total_views ?? 0); ?></td>
                            <td class="jexi-num"><?php echo jexi_pro_format_duration($ref->avg_duration ?? 0); ?></td>
                            <td class="jexi-num"><?php echo round($ref->bounce_rate ?? 0, 1); ?>%</td>
                            <td class="jexi-actions">
                                <a href="#" class="jexi-solo-report-btn" data-type="referrer" data-id="<?php echo esc_attr($ref->referrer_domain); ?>" title="<?php _e('View Solo Report', 'jexi-analytics-pro'); ?>">
                                    <span class="dashicons dashicons-chart-bar"></span>
                                </a>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr><td colspan="8" class="jexi-no-data"><?php _e('No referrer data available for this period.', 'jexi-analytics-pro'); ?></td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
<script>
var jexiReferrerData = <?php echo json_encode(array('by_type' => $data['by_type'], 'referrers' => $data['referrers'])); ?>;
</script>
