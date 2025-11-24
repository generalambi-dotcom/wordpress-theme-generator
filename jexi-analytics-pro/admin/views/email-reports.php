<?php if (!defined('ABSPATH')) exit; ?>
<div class="wrap jexi-pro-wrap">
    <div class="jexi-header">
        <h1><span class="dashicons dashicons-email-alt"></span> <?php _e('Email Reports', 'jexi-analytics-pro'); ?></h1>
        <button type="button" class="button button-primary" id="jexi-new-schedule">
            <span class="dashicons dashicons-plus-alt2"></span> <?php _e('New Schedule', 'jexi-analytics-pro'); ?>
        </button>
    </div>

    <div class="jexi-card">
        <div class="jexi-card-header"><h3><?php _e('Scheduled Reports', 'jexi-analytics-pro'); ?></h3></div>
        <div class="jexi-card-body">
            <table class="jexi-table" id="jexi-schedules-table">
                <thead>
                    <tr>
                        <th><?php _e('Report Name', 'jexi-analytics-pro'); ?></th>
                        <th><?php _e('Frequency', 'jexi-analytics-pro'); ?></th>
                        <th><?php _e('Recipients', 'jexi-analytics-pro'); ?></th>
                        <th><?php _e('Next Send', 'jexi-analytics-pro'); ?></th>
                        <th><?php _e('Status', 'jexi-analytics-pro'); ?></th>
                        <th class="jexi-actions"><?php _e('Actions', 'jexi-analytics-pro'); ?></th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (!empty($data['schedules'])): ?>
                        <?php foreach ($data['schedules'] as $schedule): ?>
                        <tr data-id="<?php echo intval($schedule->id); ?>">
                            <td><?php echo esc_html($schedule->name); ?></td>
                            <td><?php echo esc_html(ucfirst($schedule->frequency)); ?></td>
                            <td>
                                <?php
                                $recipients = json_decode($schedule->recipients, true);
                                echo esc_html(implode(', ', array_slice($recipients, 0, 2)));
                                if (count($recipients) > 2) echo ' +' . (count($recipients) - 2);
                                ?>
                            </td>
                            <td><?php echo $schedule->next_send ? date_i18n(get_option('date_format') . ' ' . get_option('time_format'), strtotime($schedule->next_send)) : '-'; ?></td>
                            <td>
                                <span class="jexi-status-badge jexi-status-<?php echo $schedule->is_active ? 'active' : 'paused'; ?>">
                                    <?php echo $schedule->is_active ? __('Active', 'jexi-analytics-pro') : __('Paused', 'jexi-analytics-pro'); ?>
                                </span>
                            </td>
                            <td class="jexi-actions">
                                <button type="button" class="button jexi-send-now" data-id="<?php echo intval($schedule->id); ?>" title="<?php _e('Send Now', 'jexi-analytics-pro'); ?>">
                                    <span class="dashicons dashicons-email"></span>
                                </button>
                                <button type="button" class="button jexi-edit-schedule" data-id="<?php echo intval($schedule->id); ?>" title="<?php _e('Edit', 'jexi-analytics-pro'); ?>">
                                    <span class="dashicons dashicons-edit"></span>
                                </button>
                                <button type="button" class="button jexi-toggle-schedule" data-id="<?php echo intval($schedule->id); ?>" title="<?php echo $schedule->is_active ? __('Pause', 'jexi-analytics-pro') : __('Activate', 'jexi-analytics-pro'); ?>">
                                    <span class="dashicons dashicons-<?php echo $schedule->is_active ? 'pause' : 'controls-play'; ?>"></span>
                                </button>
                                <button type="button" class="button jexi-delete-schedule" data-id="<?php echo intval($schedule->id); ?>" title="<?php _e('Delete', 'jexi-analytics-pro'); ?>">
                                    <span class="dashicons dashicons-trash"></span>
                                </button>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr class="jexi-no-schedules"><td colspan="6" class="jexi-no-data"><?php _e('No email schedules created yet. Click "New Schedule" to create one.', 'jexi-analytics-pro'); ?></td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <div class="jexi-grid-2">
        <div class="jexi-card">
            <div class="jexi-card-header"><h3><?php _e('Email Settings', 'jexi-analytics-pro'); ?></h3></div>
            <div class="jexi-card-body">
                <form id="jexi-email-settings-form">
                    <table class="form-table">
                        <tr>
                            <th><label for="jexi-from-name"><?php _e('From Name', 'jexi-analytics-pro'); ?></label></th>
                            <td><input type="text" id="jexi-from-name" name="from_name" value="<?php echo esc_attr($data['settings']['from_name'] ?? get_bloginfo('name')); ?>" class="regular-text"></td>
                        </tr>
                        <tr>
                            <th><label for="jexi-from-email"><?php _e('From Email', 'jexi-analytics-pro'); ?></label></th>
                            <td><input type="email" id="jexi-from-email" name="from_email" value="<?php echo esc_attr($data['settings']['from_email'] ?? get_option('admin_email')); ?>" class="regular-text"></td>
                        </tr>
                        <tr>
                            <th><label for="jexi-email-logo"><?php _e('Logo URL', 'jexi-analytics-pro'); ?></label></th>
                            <td>
                                <input type="url" id="jexi-email-logo" name="logo_url" value="<?php echo esc_attr($data['settings']['logo_url'] ?? ''); ?>" class="regular-text">
                                <button type="button" class="button jexi-upload-logo"><?php _e('Upload', 'jexi-analytics-pro'); ?></button>
                            </td>
                        </tr>
                        <tr>
                            <th><label for="jexi-accent-color"><?php _e('Accent Color', 'jexi-analytics-pro'); ?></label></th>
                            <td><input type="color" id="jexi-accent-color" name="accent_color" value="<?php echo esc_attr($data['settings']['accent_color'] ?? '#6366f1'); ?>"></td>
                        </tr>
                    </table>
                    <p class="submit">
                        <button type="submit" class="button button-primary"><?php _e('Save Settings', 'jexi-analytics-pro'); ?></button>
                        <button type="button" class="button" id="jexi-preview-email"><?php _e('Preview Email', 'jexi-analytics-pro'); ?></button>
                    </p>
                </form>
            </div>
        </div>

        <div class="jexi-card">
            <div class="jexi-card-header"><h3><?php _e('Recent Sent Reports', 'jexi-analytics-pro'); ?></h3></div>
            <div class="jexi-card-body">
                <?php if (!empty($data['history'])): ?>
                    <table class="jexi-table jexi-table-compact">
                        <thead>
                            <tr>
                                <th><?php _e('Report', 'jexi-analytics-pro'); ?></th>
                                <th><?php _e('Sent', 'jexi-analytics-pro'); ?></th>
                                <th><?php _e('Status', 'jexi-analytics-pro'); ?></th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($data['history'] as $item): ?>
                            <tr>
                                <td><?php echo esc_html($item->schedule_name); ?></td>
                                <td><?php echo human_time_diff(strtotime($item->sent_at)); ?> ago</td>
                                <td>
                                    <span class="jexi-status-badge jexi-status-<?php echo $item->status; ?>">
                                        <?php echo esc_html(ucfirst($item->status)); ?>
                                    </span>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                <?php else: ?>
                    <p class="jexi-no-data"><?php _e('No reports sent yet.', 'jexi-analytics-pro'); ?></p>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<div id="jexi-schedule-modal" class="jexi-modal">
    <div class="jexi-modal-content">
        <div class="jexi-modal-header">
            <h2><?php _e('Email Schedule', 'jexi-analytics-pro'); ?></h2>
            <button type="button" class="jexi-modal-close">&times;</button>
        </div>
        <div class="jexi-modal-body">
            <form id="jexi-schedule-form">
                <input type="hidden" name="schedule_id" id="jexi-schedule-id" value="">
                <table class="form-table">
                    <tr>
                        <th><label for="jexi-schedule-name"><?php _e('Report Name', 'jexi-analytics-pro'); ?></label></th>
                        <td><input type="text" id="jexi-schedule-name" name="name" class="regular-text" required></td>
                    </tr>
                    <tr>
                        <th><label for="jexi-schedule-frequency"><?php _e('Frequency', 'jexi-analytics-pro'); ?></label></th>
                        <td>
                            <select id="jexi-schedule-frequency" name="frequency">
                                <option value="daily"><?php _e('Daily', 'jexi-analytics-pro'); ?></option>
                                <option value="weekly"><?php _e('Weekly', 'jexi-analytics-pro'); ?></option>
                                <option value="monthly"><?php _e('Monthly', 'jexi-analytics-pro'); ?></option>
                            </select>
                        </td>
                    </tr>
                    <tr class="jexi-weekly-options" style="display:none;">
                        <th><label><?php _e('Day of Week', 'jexi-analytics-pro'); ?></label></th>
                        <td>
                            <select name="day_of_week">
                                <?php foreach (array('Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday', 'Sunday') as $i => $day): ?>
                                    <option value="<?php echo $i + 1; ?>"><?php echo $day; ?></option>
                                <?php endforeach; ?>
                            </select>
                        </td>
                    </tr>
                    <tr>
                        <th><label for="jexi-schedule-time"><?php _e('Send Time', 'jexi-analytics-pro'); ?></label></th>
                        <td><input type="time" id="jexi-schedule-time" name="send_time" value="08:00"></td>
                    </tr>
                    <tr>
                        <th><label for="jexi-schedule-recipients"><?php _e('Recipients', 'jexi-analytics-pro'); ?></label></th>
                        <td>
                            <textarea id="jexi-schedule-recipients" name="recipients" class="regular-text" rows="3" placeholder="<?php _e('One email per line', 'jexi-analytics-pro'); ?>"></textarea>
                        </td>
                    </tr>
                    <tr>
                        <th><label><?php _e('Include Sections', 'jexi-analytics-pro'); ?></label></th>
                        <td>
                            <label><input type="checkbox" name="sections[]" value="overview" checked> <?php _e('Overview Stats', 'jexi-analytics-pro'); ?></label><br>
                            <label><input type="checkbox" name="sections[]" value="pages" checked> <?php _e('Top Pages', 'jexi-analytics-pro'); ?></label><br>
                            <label><input type="checkbox" name="sections[]" value="referrers" checked> <?php _e('Top Referrers', 'jexi-analytics-pro'); ?></label><br>
                            <label><input type="checkbox" name="sections[]" value="geographic"> <?php _e('Geographic', 'jexi-analytics-pro'); ?></label><br>
                            <label><input type="checkbox" name="sections[]" value="campaigns"> <?php _e('Campaigns', 'jexi-analytics-pro'); ?></label><br>
                            <label><input type="checkbox" name="sections[]" value="ecommerce"> <?php _e('eCommerce', 'jexi-analytics-pro'); ?></label>
                        </td>
                    </tr>
                </table>
            </form>
        </div>
        <div class="jexi-modal-footer">
            <button type="button" class="button" id="jexi-cancel-schedule"><?php _e('Cancel', 'jexi-analytics-pro'); ?></button>
            <button type="button" class="button button-primary" id="jexi-save-schedule"><?php _e('Save Schedule', 'jexi-analytics-pro'); ?></button>
        </div>
    </div>
</div>
