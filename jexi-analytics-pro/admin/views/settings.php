<?php if (!defined('ABSPATH')) exit; ?>
<div class="wrap jexi-pro-wrap">
    <div class="jexi-header">
        <h1><span class="dashicons dashicons-admin-settings"></span> <?php _e('Settings', 'jexi-analytics-pro'); ?></h1>
    </div>

    <div class="jexi-tabs jexi-settings-tabs">
        <button class="jexi-tab active" data-tab="general"><?php _e('General', 'jexi-analytics-pro'); ?></button>
        <button class="jexi-tab" data-tab="tracking"><?php _e('Tracking', 'jexi-analytics-pro'); ?></button>
        <button class="jexi-tab" data-tab="privacy"><?php _e('Privacy', 'jexi-analytics-pro'); ?></button>
        <button class="jexi-tab" data-tab="ecommerce"><?php _e('eCommerce', 'jexi-analytics-pro'); ?></button>
        <button class="jexi-tab" data-tab="data"><?php _e('Data Management', 'jexi-analytics-pro'); ?></button>
        <button class="jexi-tab" data-tab="license"><?php _e('License', 'jexi-analytics-pro'); ?></button>
    </div>

    <form id="jexi-settings-form" method="post" action="">
        <?php wp_nonce_field('jexi_pro_settings', 'jexi_pro_nonce'); ?>

        <div class="jexi-tab-content active" id="jexi-tab-general">
            <div class="jexi-card">
                <div class="jexi-card-header"><h3><?php _e('General Settings', 'jexi-analytics-pro'); ?></h3></div>
                <div class="jexi-card-body">
                    <table class="form-table">
                        <tr>
                            <th><label for="jexi-dashboard-role"><?php _e('Dashboard Access', 'jexi-analytics-pro'); ?></label></th>
                            <td>
                                <select id="jexi-dashboard-role" name="dashboard_role">
                                    <option value="manage_options" <?php selected($settings['dashboard_role'] ?? '', 'manage_options'); ?>><?php _e('Administrators Only', 'jexi-analytics-pro'); ?></option>
                                    <option value="edit_pages" <?php selected($settings['dashboard_role'] ?? '', 'edit_pages'); ?>><?php _e('Editors and Above', 'jexi-analytics-pro'); ?></option>
                                    <option value="publish_posts" <?php selected($settings['dashboard_role'] ?? '', 'publish_posts'); ?>><?php _e('Authors and Above', 'jexi-analytics-pro'); ?></option>
                                </select>
                            </td>
                        </tr>
                        <tr>
                            <th><label for="jexi-default-range"><?php _e('Default Date Range', 'jexi-analytics-pro'); ?></label></th>
                            <td>
                                <select id="jexi-default-range" name="default_range">
                                    <option value="last_7_days" <?php selected($settings['default_range'] ?? '', 'last_7_days'); ?>><?php _e('Last 7 Days', 'jexi-analytics-pro'); ?></option>
                                    <option value="last_30_days" <?php selected($settings['default_range'] ?? 'last_30_days', 'last_30_days'); ?>><?php _e('Last 30 Days', 'jexi-analytics-pro'); ?></option>
                                    <option value="last_90_days" <?php selected($settings['default_range'] ?? '', 'last_90_days'); ?>><?php _e('Last 90 Days', 'jexi-analytics-pro'); ?></option>
                                    <option value="this_month" <?php selected($settings['default_range'] ?? '', 'this_month'); ?>><?php _e('This Month', 'jexi-analytics-pro'); ?></option>
                                </select>
                            </td>
                        </tr>
                        <tr>
                            <th><label for="jexi-timezone"><?php _e('Timezone', 'jexi-analytics-pro'); ?></label></th>
                            <td>
                                <select id="jexi-timezone" name="timezone">
                                    <option value="site" <?php selected($settings['timezone'] ?? 'site', 'site'); ?>><?php _e('Use Site Timezone', 'jexi-analytics-pro'); ?></option>
                                    <option value="utc" <?php selected($settings['timezone'] ?? '', 'utc'); ?>><?php _e('UTC', 'jexi-analytics-pro'); ?></option>
                                </select>
                            </td>
                        </tr>
                    </table>
                </div>
            </div>
        </div>

        <div class="jexi-tab-content" id="jexi-tab-tracking">
            <div class="jexi-card">
                <div class="jexi-card-header"><h3><?php _e('Tracking Settings', 'jexi-analytics-pro'); ?></h3></div>
                <div class="jexi-card-body">
                    <table class="form-table">
                        <tr>
                            <th><?php _e('Exclude from Tracking', 'jexi-analytics-pro'); ?></th>
                            <td>
                                <label><input type="checkbox" name="exclude_admins" value="1" <?php checked($settings['exclude_admins'] ?? 1); ?>> <?php _e('Administrators', 'jexi-analytics-pro'); ?></label><br>
                                <label><input type="checkbox" name="exclude_editors" value="1" <?php checked($settings['exclude_editors'] ?? 0); ?>> <?php _e('Editors', 'jexi-analytics-pro'); ?></label><br>
                                <label><input type="checkbox" name="exclude_authors" value="1" <?php checked($settings['exclude_authors'] ?? 0); ?>> <?php _e('Authors', 'jexi-analytics-pro'); ?></label><br>
                                <label><input type="checkbox" name="exclude_logged_in" value="1" <?php checked($settings['exclude_logged_in'] ?? 0); ?>> <?php _e('All Logged-in Users', 'jexi-analytics-pro'); ?></label>
                            </td>
                        </tr>
                        <tr>
                            <th><label for="jexi-exclude-ips"><?php _e('Exclude IP Addresses', 'jexi-analytics-pro'); ?></label></th>
                            <td>
                                <textarea id="jexi-exclude-ips" name="exclude_ips" class="large-text" rows="3" placeholder="<?php _e('One IP per line', 'jexi-analytics-pro'); ?>"><?php echo esc_textarea($settings['exclude_ips'] ?? ''); ?></textarea>
                                <p class="description"><?php printf(__('Your IP: %s', 'jexi-analytics-pro'), $_SERVER['REMOTE_ADDR']); ?></p>
                            </td>
                        </tr>
                        <tr>
                            <th><?php _e('Track Content', 'jexi-analytics-pro'); ?></th>
                            <td>
                                <label><input type="checkbox" name="track_404" value="1" <?php checked($settings['track_404'] ?? 1); ?>> <?php _e('404 Pages', 'jexi-analytics-pro'); ?></label><br>
                                <label><input type="checkbox" name="track_search" value="1" <?php checked($settings['track_search'] ?? 1); ?>> <?php _e('Search Pages', 'jexi-analytics-pro'); ?></label><br>
                                <label><input type="checkbox" name="track_archive" value="1" <?php checked($settings['track_archive'] ?? 1); ?>> <?php _e('Archive Pages', 'jexi-analytics-pro'); ?></label>
                            </td>
                        </tr>
                        <tr>
                            <th><?php _e('Click Tracking', 'jexi-analytics-pro'); ?></th>
                            <td>
                                <label><input type="checkbox" name="track_external" value="1" <?php checked($settings['track_external'] ?? 1); ?>> <?php _e('External Links', 'jexi-analytics-pro'); ?></label><br>
                                <label><input type="checkbox" name="track_downloads" value="1" <?php checked($settings['track_downloads'] ?? 1); ?>> <?php _e('Downloads', 'jexi-analytics-pro'); ?></label><br>
                                <label><input type="checkbox" name="track_email" value="1" <?php checked($settings['track_email'] ?? 1); ?>> <?php _e('Email Links', 'jexi-analytics-pro'); ?></label><br>
                                <label><input type="checkbox" name="track_phone" value="1" <?php checked($settings['track_phone'] ?? 1); ?>> <?php _e('Phone Links', 'jexi-analytics-pro'); ?></label>
                            </td>
                        </tr>
                        <tr>
                            <th><label for="jexi-download-extensions"><?php _e('Download Extensions', 'jexi-analytics-pro'); ?></label></th>
                            <td>
                                <input type="text" id="jexi-download-extensions" name="download_extensions" class="large-text" value="<?php echo esc_attr($settings['download_extensions'] ?? 'zip,pdf,doc,docx,xls,xlsx,ppt,pptx,exe,dmg'); ?>">
                                <p class="description"><?php _e('Comma-separated list of file extensions to track as downloads.', 'jexi-analytics-pro'); ?></p>
                            </td>
                        </tr>
                        <tr>
                            <th><label for="jexi-affiliate-patterns"><?php _e('Affiliate Link Patterns', 'jexi-analytics-pro'); ?></label></th>
                            <td>
                                <textarea id="jexi-affiliate-patterns" name="affiliate_patterns" class="large-text" rows="3" placeholder="/go/*, /recommends/*, /refer/*"><?php echo esc_textarea($settings['affiliate_patterns'] ?? ''); ?></textarea>
                                <p class="description"><?php _e('URL patterns to identify as affiliate links (one per line).', 'jexi-analytics-pro'); ?></p>
                            </td>
                        </tr>
                    </table>
                </div>
            </div>
        </div>

        <div class="jexi-tab-content" id="jexi-tab-privacy">
            <div class="jexi-card">
                <div class="jexi-card-header"><h3><?php _e('Privacy Settings', 'jexi-analytics-pro'); ?></h3></div>
                <div class="jexi-card-body">
                    <table class="form-table">
                        <tr>
                            <th><?php _e('IP Address Handling', 'jexi-analytics-pro'); ?></th>
                            <td>
                                <select name="ip_handling">
                                    <option value="full" <?php selected($settings['ip_handling'] ?? '', 'full'); ?>><?php _e('Store Full IP', 'jexi-analytics-pro'); ?></option>
                                    <option value="anonymize" <?php selected($settings['ip_handling'] ?? 'anonymize', 'anonymize'); ?>><?php _e('Anonymize IP (Last Octet)', 'jexi-analytics-pro'); ?></option>
                                    <option value="hash" <?php selected($settings['ip_handling'] ?? '', 'hash'); ?>><?php _e('Hash IP Address', 'jexi-analytics-pro'); ?></option>
                                    <option value="none" <?php selected($settings['ip_handling'] ?? '', 'none'); ?>><?php _e('Do Not Store IP', 'jexi-analytics-pro'); ?></option>
                                </select>
                            </td>
                        </tr>
                        <tr>
                            <th><?php _e('Cookie Consent', 'jexi-analytics-pro'); ?></th>
                            <td>
                                <label><input type="checkbox" name="require_consent" value="1" <?php checked($settings['require_consent'] ?? 0); ?>> <?php _e('Require cookie consent before tracking', 'jexi-analytics-pro'); ?></label>
                                <p class="description"><?php _e('Enable if you use a cookie consent plugin.', 'jexi-analytics-pro'); ?></p>
                            </td>
                        </tr>
                        <tr>
                            <th><label for="jexi-consent-cookie"><?php _e('Consent Cookie Name', 'jexi-analytics-pro'); ?></label></th>
                            <td>
                                <input type="text" id="jexi-consent-cookie" name="consent_cookie" value="<?php echo esc_attr($settings['consent_cookie'] ?? 'cookie_consent'); ?>" class="regular-text">
                            </td>
                        </tr>
                        <tr>
                            <th><?php _e('Do Not Track', 'jexi-analytics-pro'); ?></th>
                            <td>
                                <label><input type="checkbox" name="respect_dnt" value="1" <?php checked($settings['respect_dnt'] ?? 0); ?>> <?php _e('Respect browser Do Not Track setting', 'jexi-analytics-pro'); ?></label>
                            </td>
                        </tr>
                    </table>
                </div>
            </div>
        </div>

        <div class="jexi-tab-content" id="jexi-tab-ecommerce">
            <div class="jexi-card">
                <div class="jexi-card-header"><h3><?php _e('eCommerce Settings', 'jexi-analytics-pro'); ?></h3></div>
                <div class="jexi-card-body">
                    <table class="form-table">
                        <tr>
                            <th><?php _e('Enabled Integrations', 'jexi-analytics-pro'); ?></th>
                            <td>
                                <label><input type="checkbox" name="enable_woo" value="1" <?php checked($settings['enable_woo'] ?? 1); ?> <?php disabled(!class_exists('WooCommerce')); ?>>
                                    <?php _e('WooCommerce', 'jexi-analytics-pro'); ?>
                                    <?php if (!class_exists('WooCommerce')): ?><span class="description">(<?php _e('Not Installed', 'jexi-analytics-pro'); ?>)</span><?php endif; ?>
                                </label><br>
                                <label><input type="checkbox" name="enable_edd" value="1" <?php checked($settings['enable_edd'] ?? 1); ?> <?php disabled(!class_exists('Easy_Digital_Downloads')); ?>>
                                    <?php _e('Easy Digital Downloads', 'jexi-analytics-pro'); ?>
                                    <?php if (!class_exists('Easy_Digital_Downloads')): ?><span class="description">(<?php _e('Not Installed', 'jexi-analytics-pro'); ?>)</span><?php endif; ?>
                                </label><br>
                                <label><input type="checkbox" name="enable_surecart" value="1" <?php checked($settings['enable_surecart'] ?? 1); ?> <?php disabled(!class_exists('SureCart')); ?>>
                                    <?php _e('SureCart', 'jexi-analytics-pro'); ?>
                                    <?php if (!class_exists('SureCart')): ?><span class="description">(<?php _e('Not Installed', 'jexi-analytics-pro'); ?>)</span><?php endif; ?>
                                </label>
                            </td>
                        </tr>
                        <tr>
                            <th><?php _e('Attribution Window', 'jexi-analytics-pro'); ?></th>
                            <td>
                                <select name="attribution_window">
                                    <option value="7" <?php selected($settings['attribution_window'] ?? '', '7'); ?>><?php _e('7 Days', 'jexi-analytics-pro'); ?></option>
                                    <option value="30" <?php selected($settings['attribution_window'] ?? '30', '30'); ?>><?php _e('30 Days', 'jexi-analytics-pro'); ?></option>
                                    <option value="60" <?php selected($settings['attribution_window'] ?? '', '60'); ?>><?php _e('60 Days', 'jexi-analytics-pro'); ?></option>
                                    <option value="90" <?php selected($settings['attribution_window'] ?? '', '90'); ?>><?php _e('90 Days', 'jexi-analytics-pro'); ?></option>
                                </select>
                                <p class="description"><?php _e('How long to credit a source for conversions.', 'jexi-analytics-pro'); ?></p>
                            </td>
                        </tr>
                        <tr>
                            <th><?php _e('Attribution Model', 'jexi-analytics-pro'); ?></th>
                            <td>
                                <select name="attribution_model">
                                    <option value="first" <?php selected($settings['attribution_model'] ?? 'first', 'first'); ?>><?php _e('First Touch', 'jexi-analytics-pro'); ?></option>
                                    <option value="last" <?php selected($settings['attribution_model'] ?? '', 'last'); ?>><?php _e('Last Touch', 'jexi-analytics-pro'); ?></option>
                                </select>
                            </td>
                        </tr>
                    </table>
                </div>
            </div>
        </div>

        <div class="jexi-tab-content" id="jexi-tab-data">
            <div class="jexi-card">
                <div class="jexi-card-header"><h3><?php _e('Data Retention', 'jexi-analytics-pro'); ?></h3></div>
                <div class="jexi-card-body">
                    <table class="form-table">
                        <tr>
                            <th><label for="jexi-retention"><?php _e('Keep Data For', 'jexi-analytics-pro'); ?></label></th>
                            <td>
                                <select id="jexi-retention" name="data_retention">
                                    <option value="90" <?php selected($settings['data_retention'] ?? '', '90'); ?>><?php _e('90 Days', 'jexi-analytics-pro'); ?></option>
                                    <option value="180" <?php selected($settings['data_retention'] ?? '', '180'); ?>><?php _e('180 Days', 'jexi-analytics-pro'); ?></option>
                                    <option value="365" <?php selected($settings['data_retention'] ?? '365', '365'); ?>><?php _e('1 Year', 'jexi-analytics-pro'); ?></option>
                                    <option value="730" <?php selected($settings['data_retention'] ?? '', '730'); ?>><?php _e('2 Years', 'jexi-analytics-pro'); ?></option>
                                    <option value="0" <?php selected($settings['data_retention'] ?? '', '0'); ?>><?php _e('Forever', 'jexi-analytics-pro'); ?></option>
                                </select>
                            </td>
                        </tr>
                    </table>
                </div>
            </div>

            <div class="jexi-card">
                <div class="jexi-card-header"><h3><?php _e('Data Management', 'jexi-analytics-pro'); ?></h3></div>
                <div class="jexi-card-body">
                    <p><?php _e('Export or delete your analytics data.', 'jexi-analytics-pro'); ?></p>
                    <p>
                        <button type="button" class="button" id="jexi-export-all"><?php _e('Export All Data (CSV)', 'jexi-analytics-pro'); ?></button>
                        <button type="button" class="button button-link-delete" id="jexi-delete-all"><?php _e('Delete All Data', 'jexi-analytics-pro'); ?></button>
                    </p>
                </div>
            </div>
        </div>

        <div class="jexi-tab-content" id="jexi-tab-license">
            <div class="jexi-card">
                <div class="jexi-card-header"><h3><?php _e('License', 'jexi-analytics-pro'); ?></h3></div>
                <div class="jexi-card-body">
                    <table class="form-table">
                        <tr>
                            <th><label for="jexi-license-key"><?php _e('License Key', 'jexi-analytics-pro'); ?></label></th>
                            <td>
                                <input type="text" id="jexi-license-key" name="license_key" value="<?php echo esc_attr($settings['license_key'] ?? ''); ?>" class="regular-text">
                                <button type="button" class="button" id="jexi-activate-license"><?php _e('Activate', 'jexi-analytics-pro'); ?></button>
                            </td>
                        </tr>
                        <tr>
                            <th><?php _e('Status', 'jexi-analytics-pro'); ?></th>
                            <td>
                                <?php if (!empty($settings['license_status']) && $settings['license_status'] === 'valid'): ?>
                                    <span class="jexi-status-badge jexi-status-active"><?php _e('Active', 'jexi-analytics-pro'); ?></span>
                                    <span class="description"><?php printf(__('Expires: %s', 'jexi-analytics-pro'), $settings['license_expires'] ?? 'Never'); ?></span>
                                <?php else: ?>
                                    <span class="jexi-status-badge jexi-status-inactive"><?php _e('Inactive', 'jexi-analytics-pro'); ?></span>
                                <?php endif; ?>
                            </td>
                        </tr>
                    </table>
                </div>
            </div>
        </div>

        <p class="submit">
            <button type="submit" class="button button-primary"><?php _e('Save Settings', 'jexi-analytics-pro'); ?></button>
        </p>
    </form>
</div>
