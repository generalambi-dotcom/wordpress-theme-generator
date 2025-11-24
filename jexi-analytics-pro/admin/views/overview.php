<?php if (!defined('ABSPATH')) exit; ?>
<div class="wrap jexi-pro-wrap">
    <div class="jexi-header">
        <h1><span class="dashicons dashicons-chart-area"></span> <?php _e('Jexi Analytics Pro', 'jexi-analytics-pro'); ?></h1>
        <div class="jexi-header-actions">
            <?php include JEXI_PRO_PLUGIN_DIR . 'admin/partials/date-picker.php'; ?>
        </div>
    </div>

    <div class="jexi-overview-modules" id="jexi-overview-modules">
        <?php foreach ($modules as $module): ?>
            <div class="jexi-module jexi-module-<?php echo esc_attr($module->width); ?>" data-id="<?php echo esc_attr($module->id); ?>" data-type="<?php echo esc_attr($module->module_type); ?>">
                <div class="jexi-module-header">
                    <h3><?php echo esc_html($module->title); ?></h3>
                    <div class="jexi-module-actions">
                        <button class="jexi-module-settings"><span class="dashicons dashicons-admin-generic"></span></button>
                    </div>
                </div>
                <div class="jexi-module-content" data-start="<?php echo esc_attr($date_range['start']); ?>" data-end="<?php echo esc_attr($date_range['end']); ?>">
                    <div class="jexi-loading"><span class="spinner is-active"></span></div>
                </div>
            </div>
        <?php endforeach; ?>
    </div>

    <div class="jexi-module-add">
        <button class="button button-secondary" id="jexi-add-module">
            <span class="dashicons dashicons-plus-alt2"></span> <?php _e('Add Module', 'jexi-analytics-pro'); ?>
        </button>
    </div>
</div>
<script>var jexiDateRange = <?php echo json_encode($date_range); ?>;</script>
