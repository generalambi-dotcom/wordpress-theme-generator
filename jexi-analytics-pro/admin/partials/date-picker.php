<?php
if (!defined('ABSPATH')) exit;
$current_range = isset($date_range) ? $date_range['range'] : 'last_30_days';
$start_date = isset($date_range) ? $date_range['start'] : date('Y-m-d', strtotime('-30 days'));
$end_date = isset($date_range) ? $date_range['end'] : date('Y-m-d');
?>
<div class="jexi-date-picker">
    <button type="button" class="button jexi-date-trigger">
        <span class="dashicons dashicons-calendar-alt"></span>
        <span class="jexi-date-label"><?php echo ucwords(str_replace('_', ' ', $current_range)); ?></span>
    </button>
    <div class="jexi-date-dropdown">
        <div class="jexi-date-presets">
            <?php foreach (array('today', 'yesterday', 'last_7_days', 'last_30_days', 'last_90_days', 'this_month', 'last_month') as $range): ?>
                <a href="<?php echo esc_url(add_query_arg('range', $range)); ?>" class="<?php echo $current_range === $range ? 'active' : ''; ?>">
                    <?php echo ucwords(str_replace('_', ' ', $range)); ?>
                </a>
            <?php endforeach; ?>
        </div>
        <div class="jexi-date-custom">
            <input type="date" id="jexi-start-date" value="<?php echo esc_attr($start_date); ?>">
            <input type="date" id="jexi-end-date" value="<?php echo esc_attr($end_date); ?>">
            <button type="button" class="button jexi-apply-custom"><?php _e('Apply', 'jexi-analytics-pro'); ?></button>
        </div>
    </div>
</div>
<input type="hidden" id="jexi-current-start" value="<?php echo esc_attr($start_date); ?>">
<input type="hidden" id="jexi-current-end" value="<?php echo esc_attr($end_date); ?>">
