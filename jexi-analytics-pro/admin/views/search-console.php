<?php if (!defined('ABSPATH')) exit; ?>
<div class="wrap jexi-pro-wrap">
    <div class="jexi-header">
        <h1><span class="dashicons dashicons-google"></span> <?php _e('Google Search Console', 'jexi-analytics-pro'); ?></h1>
        <?php if ($data['connected']): ?>
            <?php include JEXI_PRO_PATH . 'admin/partials/date-picker.php'; ?>
        <?php endif; ?>
    </div>

    <?php if (!$data['connected']): ?>
    <div class="jexi-card jexi-connect-card">
        <div class="jexi-card-body jexi-text-center">
            <div class="jexi-connect-icon">
                <span class="dashicons dashicons-google"></span>
            </div>
            <h2><?php _e('Connect Google Search Console', 'jexi-analytics-pro'); ?></h2>
            <p><?php _e('View your search performance data directly in Jexi Analytics. See which keywords bring visitors to your site, monitor your rankings, and track click-through rates.', 'jexi-analytics-pro'); ?></p>
            <a href="<?php echo esc_url($data['auth_url']); ?>" class="button button-primary button-hero">
                <span class="dashicons dashicons-admin-plugins"></span>
                <?php _e('Connect with Google', 'jexi-analytics-pro'); ?>
            </a>
            <p class="jexi-connect-note"><?php _e('You will be redirected to Google to authorize access to your Search Console data.', 'jexi-analytics-pro'); ?></p>
        </div>
    </div>
    <?php else: ?>

    <div class="jexi-gsc-status">
        <span class="jexi-gsc-connected"><span class="dashicons dashicons-yes-alt"></span> <?php _e('Connected', 'jexi-analytics-pro'); ?></span>
        <span class="jexi-gsc-property"><?php echo esc_html($data['property']); ?></span>
        <a href="<?php echo wp_nonce_url(admin_url('admin.php?page=jexi-pro-search-console&disconnect=1'), 'jexi_gsc_disconnect'); ?>" class="button button-link-delete"><?php _e('Disconnect', 'jexi-analytics-pro'); ?></a>
    </div>

    <div class="jexi-stats-grid jexi-stats-4">
        <div class="jexi-stat-card">
            <div class="jexi-stat-icon"><span class="dashicons dashicons-visibility"></span></div>
            <div class="jexi-stat-value"><?php echo number_format($data['stats']['impressions'] ?? 0); ?></div>
            <div class="jexi-stat-label"><?php _e('Impressions', 'jexi-analytics-pro'); ?></div>
            <?php if (isset($data['stats']['impressions_change'])): ?>
                <div class="jexi-stat-change <?php echo $data['stats']['impressions_change'] >= 0 ? 'positive' : 'negative'; ?>">
                    <?php echo ($data['stats']['impressions_change'] >= 0 ? '+' : '') . $data['stats']['impressions_change']; ?>%
                </div>
            <?php endif; ?>
        </div>
        <div class="jexi-stat-card">
            <div class="jexi-stat-icon"><span class="dashicons dashicons-admin-links"></span></div>
            <div class="jexi-stat-value"><?php echo number_format($data['stats']['clicks'] ?? 0); ?></div>
            <div class="jexi-stat-label"><?php _e('Clicks', 'jexi-analytics-pro'); ?></div>
            <?php if (isset($data['stats']['clicks_change'])): ?>
                <div class="jexi-stat-change <?php echo $data['stats']['clicks_change'] >= 0 ? 'positive' : 'negative'; ?>">
                    <?php echo ($data['stats']['clicks_change'] >= 0 ? '+' : '') . $data['stats']['clicks_change']; ?>%
                </div>
            <?php endif; ?>
        </div>
        <div class="jexi-stat-card">
            <div class="jexi-stat-icon"><span class="dashicons dashicons-performance"></span></div>
            <div class="jexi-stat-value"><?php echo number_format($data['stats']['ctr'] ?? 0, 2); ?>%</div>
            <div class="jexi-stat-label"><?php _e('Avg. CTR', 'jexi-analytics-pro'); ?></div>
        </div>
        <div class="jexi-stat-card">
            <div class="jexi-stat-icon"><span class="dashicons dashicons-sort"></span></div>
            <div class="jexi-stat-value"><?php echo number_format($data['stats']['position'] ?? 0, 1); ?></div>
            <div class="jexi-stat-label"><?php _e('Avg. Position', 'jexi-analytics-pro'); ?></div>
        </div>
    </div>

    <div class="jexi-tabs">
        <button class="jexi-tab active" data-tab="queries"><?php _e('Search Queries', 'jexi-analytics-pro'); ?></button>
        <button class="jexi-tab" data-tab="pages"><?php _e('Pages', 'jexi-analytics-pro'); ?></button>
        <button class="jexi-tab" data-tab="countries"><?php _e('Countries', 'jexi-analytics-pro'); ?></button>
        <button class="jexi-tab" data-tab="devices"><?php _e('Devices', 'jexi-analytics-pro'); ?></button>
    </div>

    <div class="jexi-tab-content active" id="jexi-tab-queries">
        <div class="jexi-card">
            <div class="jexi-card-header">
                <h3><?php _e('Top Search Queries', 'jexi-analytics-pro'); ?></h3>
                <button type="button" class="button jexi-export-btn" data-type="gsc-queries">
                    <span class="dashicons dashicons-download"></span> <?php _e('Export', 'jexi-analytics-pro'); ?>
                </button>
            </div>
            <div class="jexi-card-body">
                <table class="jexi-table jexi-sortable">
                    <thead>
                        <tr>
                            <th class="jexi-sortable-col" data-sort="query"><?php _e('Query', 'jexi-analytics-pro'); ?></th>
                            <th class="jexi-sortable-col jexi-num" data-sort="clicks"><?php _e('Clicks', 'jexi-analytics-pro'); ?></th>
                            <th class="jexi-sortable-col jexi-num" data-sort="impressions"><?php _e('Impressions', 'jexi-analytics-pro'); ?></th>
                            <th class="jexi-sortable-col jexi-num" data-sort="ctr"><?php _e('CTR', 'jexi-analytics-pro'); ?></th>
                            <th class="jexi-sortable-col jexi-num" data-sort="position"><?php _e('Position', 'jexi-analytics-pro'); ?></th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (!empty($data['queries'])): ?>
                            <?php foreach ($data['queries'] as $query): ?>
                            <tr>
                                <td><?php echo esc_html($query->query); ?></td>
                                <td class="jexi-num"><?php echo number_format($query->clicks); ?></td>
                                <td class="jexi-num"><?php echo number_format($query->impressions); ?></td>
                                <td class="jexi-num"><?php echo number_format($query->ctr * 100, 2); ?>%</td>
                                <td class="jexi-num"><?php echo number_format($query->position, 1); ?></td>
                            </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr><td colspan="5" class="jexi-no-data"><?php _e('No search query data available.', 'jexi-analytics-pro'); ?></td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="jexi-tab-content" id="jexi-tab-pages">
        <div class="jexi-card">
            <div class="jexi-card-header"><h3><?php _e('Top Pages in Search', 'jexi-analytics-pro'); ?></h3></div>
            <div class="jexi-card-body">
                <table class="jexi-table jexi-sortable">
                    <thead>
                        <tr>
                            <th class="jexi-sortable-col" data-sort="page"><?php _e('Page', 'jexi-analytics-pro'); ?></th>
                            <th class="jexi-sortable-col jexi-num" data-sort="clicks"><?php _e('Clicks', 'jexi-analytics-pro'); ?></th>
                            <th class="jexi-sortable-col jexi-num" data-sort="impressions"><?php _e('Impressions', 'jexi-analytics-pro'); ?></th>
                            <th class="jexi-sortable-col jexi-num" data-sort="ctr"><?php _e('CTR', 'jexi-analytics-pro'); ?></th>
                            <th class="jexi-sortable-col jexi-num" data-sort="position"><?php _e('Position', 'jexi-analytics-pro'); ?></th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (!empty($data['pages'])): ?>
                            <?php foreach ($data['pages'] as $page): ?>
                            <tr>
                                <td>
                                    <a href="<?php echo esc_url($page->page); ?>" target="_blank">
                                        <?php echo esc_html(str_replace(home_url(), '', $page->page)); ?>
                                    </a>
                                </td>
                                <td class="jexi-num"><?php echo number_format($page->clicks); ?></td>
                                <td class="jexi-num"><?php echo number_format($page->impressions); ?></td>
                                <td class="jexi-num"><?php echo number_format($page->ctr * 100, 2); ?>%</td>
                                <td class="jexi-num"><?php echo number_format($page->position, 1); ?></td>
                            </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr><td colspan="5" class="jexi-no-data"><?php _e('No page data available.', 'jexi-analytics-pro'); ?></td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="jexi-tab-content" id="jexi-tab-countries">
        <div class="jexi-card">
            <div class="jexi-card-header"><h3><?php _e('Search by Country', 'jexi-analytics-pro'); ?></h3></div>
            <div class="jexi-card-body">
                <table class="jexi-table jexi-sortable">
                    <thead>
                        <tr>
                            <th><?php _e('Country', 'jexi-analytics-pro'); ?></th>
                            <th class="jexi-num"><?php _e('Clicks', 'jexi-analytics-pro'); ?></th>
                            <th class="jexi-num"><?php _e('Impressions', 'jexi-analytics-pro'); ?></th>
                            <th class="jexi-num"><?php _e('CTR', 'jexi-analytics-pro'); ?></th>
                            <th class="jexi-num"><?php _e('Position', 'jexi-analytics-pro'); ?></th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (!empty($data['countries'])): ?>
                            <?php foreach ($data['countries'] as $country): ?>
                            <tr>
                                <td>
                                    <span class="jexi-flag"><?php echo Jexi_Pro_Geo_Locator::get_flag($country->country); ?></span>
                                    <?php echo esc_html($country->country_name ?? $country->country); ?>
                                </td>
                                <td class="jexi-num"><?php echo number_format($country->clicks); ?></td>
                                <td class="jexi-num"><?php echo number_format($country->impressions); ?></td>
                                <td class="jexi-num"><?php echo number_format($country->ctr * 100, 2); ?>%</td>
                                <td class="jexi-num"><?php echo number_format($country->position, 1); ?></td>
                            </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr><td colspan="5" class="jexi-no-data"><?php _e('No country data available.', 'jexi-analytics-pro'); ?></td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="jexi-tab-content" id="jexi-tab-devices">
        <div class="jexi-card">
            <div class="jexi-card-header"><h3><?php _e('Search by Device', 'jexi-analytics-pro'); ?></h3></div>
            <div class="jexi-card-body">
                <table class="jexi-table">
                    <thead>
                        <tr>
                            <th><?php _e('Device', 'jexi-analytics-pro'); ?></th>
                            <th class="jexi-num"><?php _e('Clicks', 'jexi-analytics-pro'); ?></th>
                            <th class="jexi-num"><?php _e('Impressions', 'jexi-analytics-pro'); ?></th>
                            <th class="jexi-num"><?php _e('CTR', 'jexi-analytics-pro'); ?></th>
                            <th class="jexi-num"><?php _e('Position', 'jexi-analytics-pro'); ?></th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (!empty($data['devices'])): ?>
                            <?php foreach ($data['devices'] as $device): ?>
                            <tr>
                                <td>
                                    <span class="dashicons dashicons-<?php echo $device->device === 'DESKTOP' ? 'desktop' : ($device->device === 'MOBILE' ? 'smartphone' : 'tablet'); ?>"></span>
                                    <?php echo esc_html(ucfirst(strtolower($device->device))); ?>
                                </td>
                                <td class="jexi-num"><?php echo number_format($device->clicks); ?></td>
                                <td class="jexi-num"><?php echo number_format($device->impressions); ?></td>
                                <td class="jexi-num"><?php echo number_format($device->ctr * 100, 2); ?>%</td>
                                <td class="jexi-num"><?php echo number_format($device->position, 1); ?></td>
                            </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr><td colspan="5" class="jexi-no-data"><?php _e('No device data available.', 'jexi-analytics-pro'); ?></td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <?php endif; ?>
</div>
