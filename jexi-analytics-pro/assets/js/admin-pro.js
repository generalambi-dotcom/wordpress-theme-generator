/**
 * Jexi Analytics Pro - Admin JavaScript
 */

(function($) {
    'use strict';

    const JexiPro = {
        init: function() {
            this.initDatePicker();
            this.initTabs();
            this.initCharts();
            this.initTables();
            this.initModals();
            this.initDashboardBuilder();
            this.initEmailReports();
            this.initRealtime();
            this.initExport();
            this.initSettings();
        },

        // Date Picker
        initDatePicker: function() {
            const $picker = $('.jexi-date-picker');
            if (!$picker.length) return;

            $('.jexi-date-trigger').on('click', function(e) {
                e.stopPropagation();
                $picker.toggleClass('active');
            });

            $(document).on('click', function(e) {
                if (!$(e.target).closest('.jexi-date-picker').length) {
                    $picker.removeClass('active');
                }
            });

            $('.jexi-apply-custom').on('click', function() {
                const start = $('#jexi-start-date').val();
                const end = $('#jexi-end-date').val();
                if (start && end) {
                    window.location.href = window.location.pathname +
                        '?page=' + new URLSearchParams(window.location.search).get('page') +
                        '&range=custom&start=' + start + '&end=' + end;
                }
            });
        },

        // Tabs
        initTabs: function() {
            $('.jexi-tab').on('click', function() {
                const tab = $(this).data('tab');
                $(this).addClass('active').siblings().removeClass('active');
                $('#jexi-tab-' + tab).addClass('active').siblings('.jexi-tab-content').removeClass('active');
            });
        },

        // Charts
        initCharts: function() {
            this.chartDefaults();
            this.initOverviewChart();
            this.initDeviceCharts();
            this.initReferrerCharts();
            this.initGeoChart();
            this.initRealtimeCharts();
            this.initCampaignCharts();
            this.initEcommerceCharts();
            this.initFormCharts();
            this.initClickCharts();
        },

        chartDefaults: function() {
            if (typeof Chart === 'undefined') return;

            Chart.defaults.font.family = '-apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif';
            Chart.defaults.font.size = 12;
            Chart.defaults.color = '#6b7280';
            Chart.defaults.plugins.legend.position = 'bottom';
            Chart.defaults.plugins.tooltip.backgroundColor = '#1f2937';
            Chart.defaults.plugins.tooltip.cornerRadius = 4;
        },

        initOverviewChart: function() {
            const ctx = document.getElementById('jexi-overview-chart');
            if (!ctx || typeof jexiChartData === 'undefined') return;

            new Chart(ctx, {
                type: 'line',
                data: jexiChartData,
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    interaction: {
                        intersect: false,
                        mode: 'index'
                    },
                    scales: {
                        y: {
                            beginAtZero: true,
                            grid: { color: 'rgba(0,0,0,0.05)' }
                        },
                        x: {
                            grid: { display: false }
                        }
                    },
                    plugins: {
                        legend: { display: true }
                    }
                }
            });
        },

        initDeviceCharts: function() {
            if (typeof jexiDeviceData === 'undefined') return;

            const colors = ['#6366f1', '#f59e0b', '#10b981', '#ef4444', '#8b5cf6', '#ec4899'];

            ['devices', 'browsers', 'os'].forEach((type, i) => {
                const ctx = document.getElementById('jexi-' + type + '-chart');
                if (!ctx || !jexiDeviceData[type]) return;

                new Chart(ctx, {
                    type: 'doughnut',
                    data: {
                        labels: jexiDeviceData[type].map(d => d.name),
                        datasets: [{
                            data: jexiDeviceData[type].map(d => d.sessions),
                            backgroundColor: colors
                        }]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        plugins: {
                            legend: { position: 'right' }
                        }
                    }
                });
            });
        },

        initReferrerCharts: function() {
            if (typeof jexiReferrerData === 'undefined') return;

            const typeCtx = document.getElementById('jexi-type-chart');
            if (typeCtx && jexiReferrerData.by_type) {
                const colors = {
                    direct: '#9ca3af',
                    search: '#3b82f6',
                    social: '#ec4899',
                    referral: '#10b981',
                    email: '#f59e0b'
                };

                new Chart(typeCtx, {
                    type: 'doughnut',
                    data: {
                        labels: jexiReferrerData.by_type.map(t => t.referrer_type),
                        datasets: [{
                            data: jexiReferrerData.by_type.map(t => t.sessions),
                            backgroundColor: jexiReferrerData.by_type.map(t => colors[t.referrer_type] || '#6366f1')
                        }]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false
                    }
                });
            }

            const refCtx = document.getElementById('jexi-referrer-chart');
            if (refCtx && jexiReferrerData.referrers) {
                new Chart(refCtx, {
                    type: 'bar',
                    data: {
                        labels: jexiReferrerData.referrers.slice(0, 10).map(r => r.referrer_domain),
                        datasets: [{
                            label: 'Sessions',
                            data: jexiReferrerData.referrers.slice(0, 10).map(r => r.sessions),
                            backgroundColor: '#6366f1'
                        }]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        indexAxis: 'y',
                        plugins: { legend: { display: false } }
                    }
                });
            }
        },

        initGeoChart: function() {
            const ctx = document.getElementById('jexi-geo-chart');
            if (!ctx || typeof jexiGeoData === 'undefined') return;

            new Chart(ctx, {
                type: 'bar',
                data: {
                    labels: jexiGeoData.slice(0, 10).map(g => g.name),
                    datasets: [{
                        label: 'Visitors',
                        data: jexiGeoData.slice(0, 10).map(g => g.visitors),
                        backgroundColor: '#6366f1'
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    indexAxis: 'y',
                    plugins: { legend: { display: false } }
                }
            });
        },

        initRealtimeCharts: function() {
            if (typeof jexiRealtimeData === 'undefined') return;

            const ctx5 = document.getElementById('jexi-chart-5min');
            const ctx30 = document.getElementById('jexi-chart-30min');

            if (ctx5 && jexiRealtimeData.chart_5min) {
                new Chart(ctx5, {
                    type: 'line',
                    data: {
                        labels: jexiRealtimeData.chart_5min.labels,
                        datasets: [{
                            data: jexiRealtimeData.chart_5min.data,
                            borderColor: '#10b981',
                            backgroundColor: 'rgba(16, 185, 129, 0.1)',
                            fill: true,
                            tension: 0.4
                        }]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        plugins: { legend: { display: false } },
                        scales: { y: { beginAtZero: true } }
                    }
                });
            }

            if (ctx30 && jexiRealtimeData.chart_30min) {
                new Chart(ctx30, {
                    type: 'line',
                    data: {
                        labels: jexiRealtimeData.chart_30min.labels,
                        datasets: [{
                            data: jexiRealtimeData.chart_30min.data,
                            borderColor: '#6366f1',
                            backgroundColor: 'rgba(99, 102, 241, 0.1)',
                            fill: true,
                            tension: 0.4
                        }]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        plugins: { legend: { display: false } },
                        scales: { y: { beginAtZero: true } }
                    }
                });
            }
        },

        initCampaignCharts: function() {
            if (typeof jexiCampaignData === 'undefined') return;

            const ctx = document.getElementById('jexi-campaigns-chart');
            if (ctx && jexiCampaignData.chart) {
                new Chart(ctx, {
                    type: 'line',
                    data: jexiCampaignData.chart,
                    options: {
                        responsive: true,
                        maintainAspectRatio: false
                    }
                });
            }

            const mediumCtx = document.getElementById('jexi-medium-chart');
            if (mediumCtx && jexiCampaignData.by_medium) {
                new Chart(mediumCtx, {
                    type: 'doughnut',
                    data: {
                        labels: jexiCampaignData.by_medium.map(m => m.utm_medium),
                        datasets: [{
                            data: jexiCampaignData.by_medium.map(m => m.sessions),
                            backgroundColor: ['#6366f1', '#f59e0b', '#10b981', '#ef4444', '#8b5cf6']
                        }]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false
                    }
                });
            }
        },

        initEcommerceCharts: function() {
            if (typeof jexiEcommerceData === 'undefined') return;

            const ctx = document.getElementById('jexi-revenue-chart');
            if (ctx && jexiEcommerceData.chart) {
                new Chart(ctx, {
                    type: 'bar',
                    data: jexiEcommerceData.chart,
                    options: {
                        responsive: true,
                        maintainAspectRatio: false
                    }
                });
            }
        },

        initFormCharts: function() {
            if (typeof jexiFormData === 'undefined') return;

            const ctx = document.getElementById('jexi-forms-chart');
            if (ctx && jexiFormData.chart) {
                new Chart(ctx, {
                    type: 'line',
                    data: jexiFormData.chart,
                    options: {
                        responsive: true,
                        maintainAspectRatio: false
                    }
                });
            }
        },

        initClickCharts: function() {
            if (typeof jexiClickData === 'undefined') return;

            const typeCtx = document.getElementById('jexi-clicks-type-chart');
            if (typeCtx && jexiClickData.by_type) {
                const labels = Object.keys(jexiClickData.by_type);
                const data = Object.values(jexiClickData.by_type);

                new Chart(typeCtx, {
                    type: 'doughnut',
                    data: {
                        labels: labels,
                        datasets: [{
                            data: data,
                            backgroundColor: ['#3b82f6', '#10b981', '#f59e0b', '#6366f1', '#ec4899']
                        }]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false
                    }
                });
            }
        },

        // Tables
        initTables: function() {
            $('.jexi-sortable-col').on('click', function() {
                const $table = $(this).closest('table');
                const column = $(this).index();
                const $tbody = $table.find('tbody');
                const rows = $tbody.find('tr').toArray();
                const isNumeric = $(this).hasClass('jexi-num');
                const currentOrder = $(this).data('order') || 'asc';
                const newOrder = currentOrder === 'asc' ? 'desc' : 'asc';

                rows.sort((a, b) => {
                    let aVal = $(a).find('td').eq(column).text().trim();
                    let bVal = $(b).find('td').eq(column).text().trim();

                    if (isNumeric) {
                        aVal = parseFloat(aVal.replace(/[^0-9.-]/g, '')) || 0;
                        bVal = parseFloat(bVal.replace(/[^0-9.-]/g, '')) || 0;
                    }

                    if (newOrder === 'asc') {
                        return aVal > bVal ? 1 : -1;
                    }
                    return aVal < bVal ? 1 : -1;
                });

                $tbody.empty().append(rows);
                $(this).data('order', newOrder);
            });

            // Load more
            $('.jexi-load-more').on('click', function() {
                const $btn = $(this);
                const type = $btn.data('type');
                const offset = $btn.data('offset');

                $btn.prop('disabled', true).text('Loading...');

                $.post(jexiProAdmin.ajaxUrl, {
                    action: 'jexi_pro_load_more',
                    nonce: jexiProAdmin.nonce,
                    type: type,
                    offset: offset,
                    start: $('#jexi-current-start').val(),
                    end: $('#jexi-current-end').val()
                }, function(response) {
                    if (response.success && response.data.html) {
                        $('#jexi-' + type + '-table tbody').append(response.data.html);
                        $btn.data('offset', offset + 10);

                        if (response.data.hasMore) {
                            $btn.prop('disabled', false).text('Load More');
                        } else {
                            $btn.hide();
                        }
                    }
                });
            });
        },

        // Modals
        initModals: function() {
            $(document).on('click', '.jexi-modal-close', function() {
                $(this).closest('.jexi-modal').removeClass('active');
            });

            $(document).on('click', '.jexi-modal', function(e) {
                if ($(e.target).hasClass('jexi-modal')) {
                    $(this).removeClass('active');
                }
            });

            // Solo reports
            $(document).on('click', '.jexi-solo-report-btn', function(e) {
                e.preventDefault();
                const type = $(this).data('type');
                const id = $(this).data('id');

                $('#jexi-solo-report-modal').addClass('active');
                $('#jexi-solo-report-content').html('<div class="jexi-loading">Loading...</div>');

                $.post(jexiProAdmin.ajaxUrl, {
                    action: 'jexi_pro_solo_report',
                    nonce: jexiProAdmin.nonce,
                    type: type,
                    id: id,
                    start: $('#jexi-current-start').val(),
                    end: $('#jexi-current-end').val()
                }, function(response) {
                    if (response.success) {
                        $('#jexi-solo-report-content').html(response.data.html);
                    } else {
                        $('#jexi-solo-report-content').html('<p class="jexi-no-data">Failed to load report.</p>');
                    }
                });
            });
        },

        // Dashboard Builder
        initDashboardBuilder: function() {
            if (!$('.jexi-dashboard-builder').length) return;

            const $grid = $('.jexi-dashboard-grid');
            const $modules = $('.jexi-module-item');

            $modules.attr('draggable', true);

            $modules.on('dragstart', function(e) {
                e.originalEvent.dataTransfer.setData('module', $(this).data('module'));
            });

            $grid.on('dragover', function(e) {
                e.preventDefault();
                $(this).addClass('drag-over');
            });

            $grid.on('dragleave', function() {
                $(this).removeClass('drag-over');
            });

            $grid.on('drop', function(e) {
                e.preventDefault();
                $(this).removeClass('drag-over');
                const module = e.originalEvent.dataTransfer.getData('module');
                JexiPro.addDashboardModule(module);
            });
        },

        addDashboardModule: function(moduleType) {
            $.post(jexiProAdmin.ajaxUrl, {
                action: 'jexi_pro_add_module',
                nonce: jexiProAdmin.nonce,
                module: moduleType
            }, function(response) {
                if (response.success) {
                    $('.jexi-dashboard-grid').append(response.data.html);
                }
            });
        },

        // Email Reports
        initEmailReports: function() {
            $('#jexi-new-schedule').on('click', function() {
                $('#jexi-schedule-form')[0].reset();
                $('#jexi-schedule-id').val('');
                $('#jexi-schedule-modal').addClass('active');
            });

            $('#jexi-cancel-schedule').on('click', function() {
                $('#jexi-schedule-modal').removeClass('active');
            });

            $('#jexi-schedule-frequency').on('change', function() {
                $('.jexi-weekly-options').toggle($(this).val() === 'weekly');
            });

            $('#jexi-save-schedule').on('click', function() {
                const $form = $('#jexi-schedule-form');
                const data = {
                    action: 'jexi_pro_save_schedule',
                    nonce: jexiProAdmin.nonce,
                    schedule_id: $('#jexi-schedule-id').val(),
                    name: $('#jexi-schedule-name').val(),
                    frequency: $('#jexi-schedule-frequency').val(),
                    send_time: $('#jexi-schedule-time').val(),
                    recipients: $('#jexi-schedule-recipients').val(),
                    sections: $form.find('input[name="sections[]"]:checked').map(function() {
                        return this.value;
                    }).get()
                };

                $.post(jexiProAdmin.ajaxUrl, data, function(response) {
                    if (response.success) {
                        location.reload();
                    } else {
                        alert(response.data.message || 'Error saving schedule');
                    }
                });
            });

            $('.jexi-edit-schedule').on('click', function() {
                const id = $(this).data('id');
                // Load schedule data and populate form
                $.post(jexiProAdmin.ajaxUrl, {
                    action: 'jexi_pro_get_schedule',
                    nonce: jexiProAdmin.nonce,
                    id: id
                }, function(response) {
                    if (response.success) {
                        const data = response.data;
                        $('#jexi-schedule-id').val(data.id);
                        $('#jexi-schedule-name').val(data.name);
                        $('#jexi-schedule-frequency').val(data.frequency).trigger('change');
                        $('#jexi-schedule-time').val(data.send_time);
                        $('#jexi-schedule-recipients').val(data.recipients.join('\n'));
                        $('#jexi-schedule-modal').addClass('active');
                    }
                });
            });

            $('.jexi-delete-schedule').on('click', function() {
                if (!confirm('Delete this schedule?')) return;
                const $row = $(this).closest('tr');
                $.post(jexiProAdmin.ajaxUrl, {
                    action: 'jexi_pro_delete_schedule',
                    nonce: jexiProAdmin.nonce,
                    id: $(this).data('id')
                }, function(response) {
                    if (response.success) {
                        $row.fadeOut(function() { $(this).remove(); });
                    }
                });
            });

            $('.jexi-send-now').on('click', function() {
                const $btn = $(this);
                $btn.prop('disabled', true);
                $.post(jexiProAdmin.ajaxUrl, {
                    action: 'jexi_pro_send_report',
                    nonce: jexiProAdmin.nonce,
                    id: $(this).data('id')
                }, function(response) {
                    $btn.prop('disabled', false);
                    alert(response.success ? 'Report sent!' : 'Failed to send report');
                });
            });

            $('.jexi-toggle-schedule').on('click', function() {
                const $btn = $(this);
                $.post(jexiProAdmin.ajaxUrl, {
                    action: 'jexi_pro_toggle_schedule',
                    nonce: jexiProAdmin.nonce,
                    id: $(this).data('id')
                }, function(response) {
                    if (response.success) {
                        location.reload();
                    }
                });
            });
        },

        // Realtime
        initRealtime: function() {
            if (typeof jexiRealtimeData === 'undefined') return;

            setInterval(function() {
                $.post(jexiProAdmin.ajaxUrl, {
                    action: 'jexi_pro_realtime_update',
                    nonce: jexiProAdmin.nonce
                }, function(response) {
                    if (response.success) {
                        $('#jexi-active-visitors').text(response.data.active_visitors);
                        $('#jexi-views-30').text(response.data.views_30);

                        if (response.data.active_pages_html) {
                            $('#jexi-active-pages').html(response.data.active_pages_html);
                        }
                        if (response.data.recent_views_html) {
                            $('#jexi-recent-views').html(response.data.recent_views_html);
                        }
                    }
                });
            }, 10000);
        },

        // Export
        initExport: function() {
            $('.jexi-export-btn').on('click', function() {
                const type = $(this).data('type');
                const start = $('#jexi-current-start').val();
                const end = $('#jexi-current-end').val();

                window.location.href = jexiProAdmin.ajaxUrl +
                    '?action=jexi_pro_export&nonce=' + jexiProAdmin.nonce +
                    '&type=' + type + '&start=' + start + '&end=' + end;
            });

            $('#jexi-export-all').on('click', function() {
                if (confirm('Export all analytics data?')) {
                    window.location.href = jexiProAdmin.ajaxUrl +
                        '?action=jexi_pro_export_all&nonce=' + jexiProAdmin.nonce;
                }
            });

            $('#jexi-delete-all').on('click', function() {
                if (confirm('Are you sure? This will permanently delete ALL analytics data!')) {
                    if (confirm('This action cannot be undone. Continue?')) {
                        $.post(jexiProAdmin.ajaxUrl, {
                            action: 'jexi_pro_delete_all',
                            nonce: jexiProAdmin.nonce
                        }, function(response) {
                            if (response.success) {
                                alert('All data deleted.');
                                location.reload();
                            }
                        });
                    }
                }
            });
        },

        // Settings
        initSettings: function() {
            $('#jexi-settings-form').on('submit', function(e) {
                e.preventDefault();
                const $form = $(this);
                const $btn = $form.find('button[type="submit"]');

                $btn.prop('disabled', true).text('Saving...');

                $.post(jexiProAdmin.ajaxUrl, $form.serialize() + '&action=jexi_pro_save_settings', function(response) {
                    $btn.prop('disabled', false).text('Save Settings');
                    if (response.success) {
                        alert('Settings saved!');
                    } else {
                        alert('Error saving settings');
                    }
                });
            });

            // URL Builder
            const $urlBuilder = $('#jexi-url-builder-form');
            if ($urlBuilder.length) {
                $urlBuilder.find('input').on('input', function() {
                    JexiPro.updateUrlPreview();
                });
            }

            $('#jexi-copy-url').on('click', function() {
                const url = $('#jexi-generated-url').text();
                navigator.clipboard.writeText(url).then(function() {
                    alert('URL copied!');
                });
            });
        },

        updateUrlPreview: function() {
            const baseUrl = $('#jexi-base-url').val();
            if (!baseUrl) return;

            let url = baseUrl;
            const params = [];

            ['utm_source', 'utm_medium', 'utm_campaign', 'utm_term', 'utm_content'].forEach(function(param) {
                const val = $('#jexi-' + param.replace('_', '-')).val();
                if (val) params.push(param + '=' + encodeURIComponent(val));
            });

            if (params.length) {
                url += (url.includes('?') ? '&' : '?') + params.join('&');
            }

            $('#jexi-generated-url').text(url);
        }
    };

    $(document).ready(function() {
        JexiPro.init();
    });

})(jQuery);
