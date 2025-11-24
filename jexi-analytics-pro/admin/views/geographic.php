<?php if (!defined('ABSPATH')) exit; ?>
<div class="wrap jexi-pro-wrap">
    <div class="jexi-header">
        <h1><span class="dashicons dashicons-admin-site"></span> <?php _e('Geographic', 'jexi-analytics-pro'); ?></h1>
        <?php include JEXI_PRO_PATH . 'admin/partials/date-picker.php'; ?>
    </div>

    <div class="jexi-page-filters">
        <div class="jexi-filter-group">
            <label><?php _e('View:', 'jexi-analytics-pro'); ?></label>
            <select id="jexi-geo-view">
                <option value="countries" <?php selected($data['type'] ?? '', 'countries'); ?>><?php _e('Countries', 'jexi-analytics-pro'); ?></option>
                <option value="cities" <?php selected($data['type'] ?? '', 'cities'); ?>><?php _e('Cities', 'jexi-analytics-pro'); ?></option>
            </select>
        </div>
        <button type="button" class="button jexi-export-btn" data-type="geographic">
            <span class="dashicons dashicons-download"></span> <?php _e('Export CSV', 'jexi-analytics-pro'); ?>
        </button>
    </div>

    <div class="jexi-grid-2">
        <div class="jexi-card">
            <div class="jexi-card-header"><h3><?php _e('World Map', 'jexi-analytics-pro'); ?></h3></div>
            <div class="jexi-card-body">
                <div id="jexi-world-map" class="jexi-map"></div>
            </div>
        </div>
        <div class="jexi-card">
            <div class="jexi-card-header"><h3><?php _e('Top Locations', 'jexi-analytics-pro'); ?></h3></div>
            <div class="jexi-card-body">
                <canvas id="jexi-geo-chart"></canvas>
            </div>
        </div>
    </div>

    <div class="jexi-card">
        <div class="jexi-card-header"><h3><?php echo ($data['type'] ?? 'countries') === 'cities' ? __('Cities', 'jexi-analytics-pro') : __('Countries', 'jexi-analytics-pro'); ?></h3></div>
        <div class="jexi-card-body">
            <table class="jexi-table jexi-sortable" id="jexi-geo-table">
                <thead>
                    <tr>
                        <th class="jexi-sortable-col" data-sort="name"><?php _e('Location', 'jexi-analytics-pro'); ?></th>
                        <th class="jexi-sortable-col jexi-num" data-sort="visitors"><?php _e('Visitors', 'jexi-analytics-pro'); ?></th>
                        <th class="jexi-sortable-col jexi-num" data-sort="sessions"><?php _e('Sessions', 'jexi-analytics-pro'); ?></th>
                        <th class="jexi-sortable-col jexi-num" data-sort="duration"><?php _e('Avg. Duration', 'jexi-analytics-pro'); ?></th>
                        <th class="jexi-actions"><?php _e('Actions', 'jexi-analytics-pro'); ?></th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (!empty($data['locations'])): ?>
                        <?php
                        $total_visitors = array_sum(array_column($data['locations'], 'visitors'));
                        foreach ($data['locations'] as $loc):
                            $percentage = $total_visitors > 0 ? ($loc->visitors / $total_visitors) * 100 : 0;
                        ?>
                        <tr>
                            <td>
                                <div class="jexi-location-info">
                                    <span class="jexi-flag"><?php echo Jexi_Pro_Geo_Locator::get_flag($loc->country_code ?? ''); ?></span>
                                    <span class="jexi-location-name"><?php echo esc_html($loc->name); ?></span>
                                    <?php if (isset($loc->country_name) && ($data['type'] ?? 'countries') === 'cities'): ?>
                                        <span class="jexi-location-country"><?php echo esc_html($loc->country_name); ?></span>
                                    <?php endif; ?>
                                </div>
                            </td>
                            <td class="jexi-num">
                                <div class="jexi-value-bar">
                                    <span><?php echo number_format($loc->visitors); ?></span>
                                    <div class="jexi-bar" style="width: <?php echo $percentage; ?>%"></div>
                                </div>
                            </td>
                            <td class="jexi-num"><?php echo number_format($loc->sessions); ?></td>
                            <td class="jexi-num"><?php echo jexi_pro_format_duration($loc->avg_duration ?? 0); ?></td>
                            <td class="jexi-actions">
                                <a href="#" class="jexi-solo-report-btn" data-type="country" data-id="<?php echo esc_attr($loc->country_code); ?>" title="<?php _e('View Solo Report', 'jexi-analytics-pro'); ?>">
                                    <span class="dashicons dashicons-chart-bar"></span>
                                </a>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr><td colspan="5" class="jexi-no-data"><?php _e('No geographic data available for this period.', 'jexi-analytics-pro'); ?></td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
<script>
var jexiGeoData = <?php echo json_encode($data['locations'] ?? array()); ?>;
</script>
