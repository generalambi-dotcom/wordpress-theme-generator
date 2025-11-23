<?php
/**
 * Referrers Analytics View
 */

if (!defined('ABSPATH')) {
    exit;
}
?>

<div class="wrap jexi-analytics-wrap">
    <div class="jexi-header">
        <div class="jexi-header-left">
            <h1>
                <span class="dashicons dashicons-admin-links"></span>
                <?php _e('Referrers', 'jexi-analytics'); ?>
            </h1>
        </div>
        <div class="jexi-header-right">
            <?php include JEXI_ANALYTICS_PLUGIN_DIR . 'admin/partials/date-picker.php'; ?>
            <button type="button" class="button jexi-export-btn" data-type="referrers">
                <span class="dashicons dashicons-download"></span>
                <?php _e('Export CSV', 'jexi-analytics'); ?>
            </button>
        </div>
    </div>

    <div class="jexi-content-layout">
        <div class="jexi-sidebar">
            <div class="jexi-sidebar-section">
                <h4><?php _e('REFERRERS', 'jexi-analytics'); ?></h4>
                <ul class="jexi-sidebar-menu">
                    <li>
                        <a href="<?php echo add_query_arg('type', 'search', remove_query_arg('type')); ?>" <?php echo $type === 'search' ? 'class="active"' : ''; ?>>
                            <span class="dashicons dashicons-search"></span>
                            <?php _e('Search Engine Traffic', 'jexi-analytics'); ?>
                        </a>
                    </li>
                    <li>
                        <a href="<?php echo add_query_arg('type', 'social', remove_query_arg('type')); ?>" <?php echo $type === 'social' ? 'class="active"' : ''; ?>>
                            <span class="dashicons dashicons-share"></span>
                            <?php _e('Social Media Traffic', 'jexi-analytics'); ?>
                        </a>
                    </li>
                    <li>
                        <a href="<?php echo add_query_arg('type', 'referral', remove_query_arg('type')); ?>" <?php echo $type === 'referral' ? 'class="active"' : ''; ?>>
                            <span class="dashicons dashicons-admin-links"></span>
                            <?php _e('Referral Traffic', 'jexi-analytics'); ?>
                        </a>
                    </li>
                    <li>
                        <a href="<?php echo add_query_arg('type', 'direct', remove_query_arg('type')); ?>" <?php echo $type === 'direct' ? 'class="active"' : ''; ?>>
                            <span class="dashicons dashicons-location"></span>
                            <?php _e('Direct Traffic', 'jexi-analytics'); ?>
                        </a>
                    </li>
                </ul>
            </div>
        </div>

        <div class="jexi-main-content">
            <!-- Traffic Sources Summary -->
            <div class="jexi-stats-grid jexi-stats-4">
                <?php foreach ($referrers_data['by_type'] as $source): ?>
                    <div class="jexi-stat-card jexi-stat-small">
                        <div class="jexi-stat-label">
                            <?php echo esc_html(ucfirst($source->referrer_type ?: 'Direct')); ?>
                        </div>
                        <div class="jexi-stat-value"><?php echo number_format($source->visitors); ?></div>
                        <div class="jexi-stat-sub"><?php echo number_format($source->sessions); ?> <?php _e('sessions', 'jexi-analytics'); ?></div>
                    </div>
                <?php endforeach; ?>
            </div>

            <!-- Referrers Table -->
            <div class="jexi-card">
                <div class="jexi-card-header">
                    <h3>
                        <?php
                        $type_labels = array(
                            'search' => __('Search Engine Traffic', 'jexi-analytics'),
                            'social' => __('Social Media Traffic', 'jexi-analytics'),
                            'referral' => __('Referral Traffic', 'jexi-analytics'),
                            'direct' => __('Direct Traffic', 'jexi-analytics'),
                            'all' => __('All Referrers', 'jexi-analytics')
                        );
                        echo esc_html($type_labels[$type] ?? $type_labels['all']);
                        ?>
                    </h3>
                </div>
                <div class="jexi-card-body">
                    <?php if (empty($referrers_data['referrers'])): ?>
                        <div class="jexi-no-data">
                            <span class="dashicons dashicons-admin-links"></span>
                            <p><?php _e('No referrer data recorded yet', 'jexi-analytics'); ?></p>
                        </div>
                    <?php else: ?>
                        <table class="jexi-table jexi-table-full">
                            <thead>
                                <tr>
                                    <th class="jexi-col-num">#</th>
                                    <th><?php _e('Source', 'jexi-analytics'); ?></th>
                                    <th><?php _e('Type', 'jexi-analytics'); ?></th>
                                    <th class="jexi-num"><?php _e('Visitors', 'jexi-analytics'); ?></th>
                                    <th class="jexi-num"><?php _e('Sessions', 'jexi-analytics'); ?></th>
                                    <th class="jexi-num"><?php _e('Page Views', 'jexi-analytics'); ?></th>
                                    <th class="jexi-num"><?php _e('Avg. Duration', 'jexi-analytics'); ?></th>
                                    <th class="jexi-num"><?php _e('Bounce Rate', 'jexi-analytics'); ?></th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php
                                $row_num = 1;
                                foreach ($referrers_data['referrers'] as $ref):
                                ?>
                                    <tr>
                                        <td class="jexi-col-num"><?php echo $row_num++; ?></td>
                                        <td>
                                            <strong><?php echo esc_html($ref->referrer_domain ?: __('Direct', 'jexi-analytics')); ?></strong>
                                        </td>
                                        <td>
                                            <span class="jexi-badge jexi-badge-<?php echo esc_attr($ref->referrer_type); ?>">
                                                <?php echo esc_html(ucfirst($ref->referrer_type)); ?>
                                            </span>
                                        </td>
                                        <td class="jexi-num"><?php echo number_format($ref->visitors); ?></td>
                                        <td class="jexi-num"><?php echo number_format($ref->sessions); ?></td>
                                        <td class="jexi-num"><?php echo number_format($ref->total_views); ?></td>
                                        <td class="jexi-num"><?php echo jexi_format_duration($ref->avg_duration ?? 0); ?></td>
                                        <td class="jexi-num"><?php echo round($ref->bounce_rate ?? 0); ?>%</td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<?php
function jexi_format_duration($seconds) {
    $seconds = intval($seconds);
    if ($seconds < 60) {
        return '0:' . str_pad($seconds, 2, '0', STR_PAD_LEFT);
    }
    $minutes = floor($seconds / 60);
    $remaining = $seconds % 60;
    return $minutes . ':' . str_pad($remaining, 2, '0', STR_PAD_LEFT);
}
?>
