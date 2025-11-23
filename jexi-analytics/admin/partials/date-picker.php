<?php
/**
 * Date Picker Partial
 */

if (!defined('ABSPATH')) {
    exit;
}

$current_range = isset($date_range) ? $date_range['range'] : 'last_30_days';
$current_label = isset($date_range) ? $date_range['label'] : __('Last 30 Days', 'jexi-analytics');
$start_date = isset($date_range) ? $date_range['start'] : date('Y-m-d', strtotime('-30 days'));
$end_date = isset($date_range) ? $date_range['end'] : date('Y-m-d');
?>

<div class="jexi-date-picker">
    <button type="button" class="button jexi-date-trigger" id="jexi-date-trigger">
        <span class="dashicons dashicons-calendar-alt"></span>
        <span class="jexi-date-label"><?php echo esc_html($current_label); ?></span>
        <span class="dashicons dashicons-arrow-down-alt2"></span>
    </button>

    <div class="jexi-date-dropdown" id="jexi-date-dropdown">
        <div class="jexi-date-presets">
            <a href="<?php echo esc_url(add_query_arg('range', 'today')); ?>" class="<?php echo $current_range === 'today' ? 'active' : ''; ?>">
                <?php _e('Today', 'jexi-analytics'); ?>
            </a>
            <a href="<?php echo esc_url(add_query_arg('range', 'yesterday')); ?>" class="<?php echo $current_range === 'yesterday' ? 'active' : ''; ?>">
                <?php _e('Yesterday', 'jexi-analytics'); ?>
            </a>
            <a href="<?php echo esc_url(add_query_arg('range', 'last_7_days')); ?>" class="<?php echo $current_range === 'last_7_days' ? 'active' : ''; ?>">
                <?php _e('Last 7 Days', 'jexi-analytics'); ?>
            </a>
            <a href="<?php echo esc_url(add_query_arg('range', 'last_30_days')); ?>" class="<?php echo $current_range === 'last_30_days' ? 'active' : ''; ?>">
                <?php _e('Last 30 Days', 'jexi-analytics'); ?>
            </a>
            <a href="<?php echo esc_url(add_query_arg('range', 'last_90_days')); ?>" class="<?php echo $current_range === 'last_90_days' ? 'active' : ''; ?>">
                <?php _e('Last 90 Days', 'jexi-analytics'); ?>
            </a>
            <a href="<?php echo esc_url(add_query_arg('range', 'this_month')); ?>" class="<?php echo $current_range === 'this_month' ? 'active' : ''; ?>">
                <?php _e('This Month', 'jexi-analytics'); ?>
            </a>
            <a href="<?php echo esc_url(add_query_arg('range', 'last_month')); ?>" class="<?php echo $current_range === 'last_month' ? 'active' : ''; ?>">
                <?php _e('Last Month', 'jexi-analytics'); ?>
            </a>
        </div>

        <div class="jexi-date-custom">
            <div class="jexi-date-custom-header">
                <?php _e('Custom Range', 'jexi-analytics'); ?>
            </div>
            <div class="jexi-date-custom-inputs">
                <div class="jexi-date-input-group">
                    <label><?php _e('Start', 'jexi-analytics'); ?></label>
                    <input type="date" id="jexi-start-date" value="<?php echo esc_attr($start_date); ?>">
                </div>
                <div class="jexi-date-input-group">
                    <label><?php _e('End', 'jexi-analytics'); ?></label>
                    <input type="date" id="jexi-end-date" value="<?php echo esc_attr($end_date); ?>">
                </div>
            </div>
            <button type="button" class="button button-primary jexi-apply-custom-range">
                <?php _e('Apply', 'jexi-analytics'); ?>
            </button>
        </div>
    </div>
</div>

<input type="hidden" id="jexi-current-start" value="<?php echo esc_attr($start_date); ?>">
<input type="hidden" id="jexi-current-end" value="<?php echo esc_attr($end_date); ?>">
