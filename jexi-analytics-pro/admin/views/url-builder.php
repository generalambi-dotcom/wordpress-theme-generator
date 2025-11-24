<?php if (!defined('ABSPATH')) exit; ?>
<div class="wrap jexi-pro-wrap">
    <div class="jexi-header">
        <h1><span class="dashicons dashicons-admin-links"></span> <?php _e('Campaign URL Builder', 'jexi-analytics-pro'); ?></h1>
    </div>

    <div class="jexi-grid-2">
        <div class="jexi-card">
            <div class="jexi-card-header"><h3><?php _e('Create Campaign URL', 'jexi-analytics-pro'); ?></h3></div>
            <div class="jexi-card-body">
                <form id="jexi-url-builder-form">
                    <table class="form-table">
                        <tr>
                            <th><?php _e('Link Name', 'jexi-analytics-pro'); ?></th>
                            <td><input type="text" name="name" class="regular-text" placeholder="e.g., Summer Sale Email"></td>
                        </tr>
                        <tr>
                            <th><?php _e('Website URL', 'jexi-analytics-pro'); ?> *</th>
                            <td><input type="url" name="destination_url" class="regular-text" value="<?php echo esc_url(home_url()); ?>" required></td>
                        </tr>
                        <tr>
                            <th><?php _e('Campaign Source', 'jexi-analytics-pro'); ?> *</th>
                            <td><input type="text" name="utm_source" class="regular-text" placeholder="e.g., newsletter, facebook, google" required></td>
                        </tr>
                        <tr>
                            <th><?php _e('Campaign Medium', 'jexi-analytics-pro'); ?></th>
                            <td><input type="text" name="utm_medium" class="regular-text" placeholder="e.g., email, cpc, social"></td>
                        </tr>
                        <tr>
                            <th><?php _e('Campaign Name', 'jexi-analytics-pro'); ?></th>
                            <td><input type="text" name="utm_campaign" class="regular-text" placeholder="e.g., summer_sale"></td>
                        </tr>
                        <tr>
                            <th><?php _e('Campaign Term', 'jexi-analytics-pro'); ?></th>
                            <td><input type="text" name="utm_term" class="regular-text" placeholder="e.g., running+shoes (for paid search)"></td>
                        </tr>
                        <tr>
                            <th><?php _e('Campaign Content', 'jexi-analytics-pro'); ?></th>
                            <td><input type="text" name="utm_content" class="regular-text" placeholder="e.g., logolink, textlink"></td>
                        </tr>
                        <tr>
                            <th><?php _e('Notes', 'jexi-analytics-pro'); ?></th>
                            <td><textarea name="notes" class="large-text" rows="2"></textarea></td>
                        </tr>
                    </table>

                    <div class="jexi-url-preview">
                        <label><?php _e('Generated URL:', 'jexi-analytics-pro'); ?></label>
                        <div class="jexi-url-output" id="jexi-url-output"><?php echo esc_url(home_url()); ?></div>
                        <button type="button" class="button" id="jexi-copy-url"><span class="dashicons dashicons-clipboard"></span> <?php _e('Copy', 'jexi-analytics-pro'); ?></button>
                    </div>

                    <p><button type="submit" class="button button-primary"><?php _e('Save Campaign URL', 'jexi-analytics-pro'); ?></button></p>
                </form>
            </div>
        </div>

        <div class="jexi-card">
            <div class="jexi-card-header"><h3><?php _e('Saved URLs', 'jexi-analytics-pro'); ?></h3></div>
            <div class="jexi-card-body">
                <?php if (empty($saved_urls)): ?>
                    <p class="jexi-hint"><?php _e('No saved URLs yet', 'jexi-analytics-pro'); ?></p>
                <?php else: ?>
                    <div class="jexi-saved-urls">
                        <?php foreach ($saved_urls as $url): ?>
                            <div class="jexi-saved-url">
                                <div class="jexi-url-name"><?php echo esc_html($url->name ?: $url->utm_campaign); ?></div>
                                <div class="jexi-url-text"><?php echo esc_html(wp_trim_words($url->full_url, 10)); ?></div>
                                <div class="jexi-url-actions">
                                    <button class="button jexi-copy-saved" data-url="<?php echo esc_attr($url->full_url); ?>"><span class="dashicons dashicons-clipboard"></span></button>
                                    <button class="button jexi-refill" data-id="<?php echo esc_attr($url->id); ?>"><span class="dashicons dashicons-update"></span></button>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>
