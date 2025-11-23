<?php
/**
 * Geographic Analytics View
 */

if (!defined('ABSPATH')) {
    exit;
}
?>

<div class="wrap jexi-analytics-wrap">
    <div class="jexi-header">
        <div class="jexi-header-left">
            <h1>
                <span class="dashicons dashicons-location-alt"></span>
                <?php _e('Geographic', 'jexi-analytics'); ?>
            </h1>
        </div>
        <div class="jexi-header-right">
            <?php include JEXI_ANALYTICS_PLUGIN_DIR . 'admin/partials/date-picker.php'; ?>
            <button type="button" class="button jexi-export-btn" data-type="countries">
                <span class="dashicons dashicons-download"></span>
                <?php _e('Export CSV', 'jexi-analytics'); ?>
            </button>
        </div>
    </div>

    <div class="jexi-content-layout">
        <div class="jexi-sidebar">
            <div class="jexi-sidebar-section">
                <h4><?php _e('GEOGRAPHIC', 'jexi-analytics'); ?></h4>
                <ul class="jexi-sidebar-menu">
                    <li>
                        <a href="<?php echo add_query_arg('type', 'countries', remove_query_arg('type')); ?>" <?php echo $type === 'countries' ? 'class="active"' : ''; ?>>
                            <span class="dashicons dashicons-admin-site"></span>
                            <?php _e('Countries', 'jexi-analytics'); ?>
                        </a>
                    </li>
                    <li>
                        <a href="<?php echo add_query_arg('type', 'cities', remove_query_arg('type')); ?>" <?php echo $type === 'cities' ? 'class="active"' : ''; ?>>
                            <span class="dashicons dashicons-location"></span>
                            <?php _e('Cities', 'jexi-analytics'); ?>
                        </a>
                    </li>
                </ul>
            </div>
        </div>

        <div class="jexi-main-content">
            <!-- Geographic Table -->
            <div class="jexi-card">
                <div class="jexi-card-header">
                    <h3>
                        <?php echo $type === 'cities' ? __('Top Cities', 'jexi-analytics') : __('Top Countries', 'jexi-analytics'); ?>
                    </h3>
                </div>
                <div class="jexi-card-body">
                    <?php if (empty($geo_data)): ?>
                        <div class="jexi-no-data">
                            <span class="dashicons dashicons-location-alt"></span>
                            <p><?php _e('No geographic data recorded yet', 'jexi-analytics'); ?></p>
                            <p class="jexi-no-data-hint"><?php _e('Geographic data is collected from visitor IP addresses', 'jexi-analytics'); ?></p>
                        </div>
                    <?php else: ?>
                        <table class="jexi-table jexi-table-full">
                            <thead>
                                <tr>
                                    <th class="jexi-col-num">#</th>
                                    <th><?php echo $type === 'cities' ? __('City', 'jexi-analytics') : __('Country', 'jexi-analytics'); ?></th>
                                    <?php if ($type === 'cities'): ?>
                                        <th><?php _e('Country', 'jexi-analytics'); ?></th>
                                    <?php endif; ?>
                                    <th class="jexi-num"><?php _e('Visitors', 'jexi-analytics'); ?></th>
                                    <th class="jexi-num"><?php _e('Sessions', 'jexi-analytics'); ?></th>
                                    <th class="jexi-num"><?php _e('Avg. Duration', 'jexi-analytics'); ?></th>
                                    <th class="jexi-progress-col"><?php _e('Share', 'jexi-analytics'); ?></th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php
                                $row_num = 1;
                                $total_visitors = array_sum(array_column($geo_data, 'visitors'));
                                foreach ($geo_data as $location):
                                    $percentage = $total_visitors > 0 ? ($location->visitors / $total_visitors) * 100 : 0;
                                ?>
                                    <tr>
                                        <td class="jexi-col-num"><?php echo $row_num++; ?></td>
                                        <td>
                                            <span class="jexi-flag"><?php echo Jexi_Analytics_Geo_Locator::get_flag($location->country_code ?? ''); ?></span>
                                            <strong><?php echo esc_html($location->name ?: __('Unknown', 'jexi-analytics')); ?></strong>
                                        </td>
                                        <?php if ($type === 'cities'): ?>
                                            <td><?php echo esc_html($location->country_name ?? ''); ?></td>
                                        <?php endif; ?>
                                        <td class="jexi-num"><?php echo number_format($location->visitors); ?></td>
                                        <td class="jexi-num"><?php echo number_format($location->sessions); ?></td>
                                        <td class="jexi-num"><?php echo jexi_geo_format_duration($location->avg_duration ?? 0); ?></td>
                                        <td class="jexi-progress-col">
                                            <div class="jexi-progress-bar">
                                                <div class="jexi-progress-fill" style="width: <?php echo esc_attr($percentage); ?>%"></div>
                                            </div>
                                            <span class="jexi-progress-label"><?php echo round($percentage, 1); ?>%</span>
                                        </td>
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
function jexi_geo_format_duration($seconds) {
    $seconds = intval($seconds);
    if ($seconds < 60) {
        return '0:' . str_pad($seconds, 2, '0', STR_PAD_LEFT);
    }
    $minutes = floor($seconds / 60);
    $remaining = $seconds % 60;
    return $minutes . ':' . str_pad($remaining, 2, '0', STR_PAD_LEFT);
}
?>
