/**
 * Jexi Analytics - Admin JavaScript
 */

(function($) {
    'use strict';

    // Chart instance
    let mainChart = null;
    let realtimeChart = null;

    /**
     * Initialize on document ready
     */
    $(document).ready(function() {
        initDatePicker();
        initCharts();
        initToggles();
        initExport();
        initSettings();
    });

    /**
     * Initialize date picker
     */
    function initDatePicker() {
        const $trigger = $('#jexi-date-trigger');
        const $dropdown = $('#jexi-date-dropdown');

        // Toggle dropdown
        $trigger.on('click', function(e) {
            e.stopPropagation();
            $dropdown.toggleClass('active');
        });

        // Close on outside click
        $(document).on('click', function(e) {
            if (!$(e.target).closest('.jexi-date-picker').length) {
                $dropdown.removeClass('active');
            }
        });

        // Apply custom range
        $('.jexi-apply-custom-range').on('click', function() {
            const start = $('#jexi-start-date').val();
            const end = $('#jexi-end-date').val();

            if (start && end) {
                const url = new URL(window.location.href);
                url.searchParams.set('range', 'custom');
                url.searchParams.set('start', start);
                url.searchParams.set('end', end);
                window.location.href = url.toString();
            }
        });
    }

    /**
     * Initialize charts
     */
    function initCharts() {
        // Main chart
        const mainCtx = document.getElementById('jexi-main-chart');
        if (mainCtx && typeof jexiChartData !== 'undefined') {
            mainChart = new Chart(mainCtx, {
                type: 'line',
                data: jexiChartData,
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    interaction: {
                        mode: 'index',
                        intersect: false
                    },
                    plugins: {
                        legend: {
                            display: false
                        },
                        tooltip: {
                            backgroundColor: 'rgba(0, 0, 0, 0.8)',
                            padding: 12,
                            titleFont: {
                                size: 14
                            },
                            bodyFont: {
                                size: 13
                            },
                            callbacks: {
                                label: function(context) {
                                    return context.dataset.label + ': ' + context.parsed.y.toLocaleString();
                                }
                            }
                        }
                    },
                    scales: {
                        x: {
                            grid: {
                                display: false
                            },
                            ticks: {
                                maxTicksLimit: 12,
                                color: '#666'
                            }
                        },
                        y: {
                            beginAtZero: true,
                            grid: {
                                color: 'rgba(0, 0, 0, 0.05)'
                            },
                            ticks: {
                                precision: 0,
                                color: '#666'
                            }
                        }
                    },
                    elements: {
                        line: {
                            tension: 0.3,
                            borderWidth: 2
                        },
                        point: {
                            radius: 0,
                            hoverRadius: 6,
                            hoverBorderWidth: 2
                        }
                    }
                }
            });
        }

        // Real-time chart
        const realtimeCtx = document.getElementById('jexi-realtime-chart');
        if (realtimeCtx && typeof jexiRealtimeData !== 'undefined') {
            const viewsPerMinute = jexiRealtimeData.views_per_minute || [];
            const labels = viewsPerMinute.map(item => item.minute);
            const data = viewsPerMinute.map(item => item.count);

            realtimeChart = new Chart(realtimeCtx, {
                type: 'bar',
                data: {
                    labels: labels,
                    datasets: [{
                        label: 'Views',
                        data: data,
                        backgroundColor: 'rgba(99, 102, 241, 0.7)',
                        borderRadius: 4
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: {
                            display: false
                        }
                    },
                    scales: {
                        x: {
                            grid: {
                                display: false
                            }
                        },
                        y: {
                            beginAtZero: true,
                            ticks: {
                                precision: 0
                            }
                        }
                    }
                }
            });
        }
    }

    /**
     * Initialize toggle buttons for chart datasets
     */
    function initToggles() {
        $('.jexi-toggle-btn').on('click', function() {
            const $btn = $(this);
            const dataset = $btn.data('dataset');

            $btn.toggleClass('active');

            if (mainChart) {
                const datasetIndex = dataset === 'visitors' ? 0 : 1;
                const isVisible = mainChart.isDatasetVisible(datasetIndex);
                mainChart.setDatasetVisibility(datasetIndex, !isVisible);
                mainChart.update();
            }
        });

        // Chart interval change
        $('#jexi-chart-interval').on('change', function() {
            // Would require AJAX reload of chart data with different interval
            // For now, just show the option
        });
    }

    /**
     * Initialize export functionality
     */
    function initExport() {
        $('.jexi-export-btn').on('click', function() {
            const type = $(this).data('type');
            const start = $('#jexi-current-start').val();
            const end = $('#jexi-current-end').val();

            $.ajax({
                url: jexiAnalyticsAdmin.ajax_url,
                type: 'POST',
                data: {
                    action: 'jexi_export_data',
                    nonce: jexiAnalyticsAdmin.nonce,
                    export_type: type,
                    start: start,
                    end: end
                },
                success: function(response) {
                    if (response.success) {
                        downloadCSV(response.data, type);
                    } else {
                        alert('Export failed: ' + (response.data || 'Unknown error'));
                    }
                },
                error: function() {
                    alert('Export request failed');
                }
            });
        });
    }

    /**
     * Download data as CSV
     */
    function downloadCSV(data, filename) {
        let csv = data.headers.join(',') + '\n';

        data.data.forEach(function(row) {
            csv += row.map(function(cell) {
                // Escape quotes and wrap in quotes if contains comma
                cell = String(cell).replace(/"/g, '""');
                if (cell.indexOf(',') !== -1 || cell.indexOf('"') !== -1) {
                    cell = '"' + cell + '"';
                }
                return cell;
            }).join(',') + '\n';
        });

        const blob = new Blob([csv], { type: 'text/csv;charset=utf-8;' });
        const link = document.createElement('a');
        const url = URL.createObjectURL(blob);

        link.setAttribute('href', url);
        link.setAttribute('download', 'jexi-analytics-' + filename + '-' + new Date().toISOString().split('T')[0] + '.csv');
        link.style.visibility = 'hidden';
        document.body.appendChild(link);
        link.click();
        document.body.removeChild(link);
    }

    /**
     * Initialize settings page functionality
     */
    function initSettings() {
        // Clear all data
        $('#jexi-clear-all-data').on('click', function() {
            if (confirm('Are you sure you want to delete ALL analytics data? This cannot be undone!')) {
                if (confirm('This is your final warning. All analytics data will be permanently deleted. Continue?')) {
                    // AJAX call to clear data would go here
                    alert('This feature requires server-side implementation.');
                }
            }
        });

        // Export all data
        $('#jexi-export-all-data').on('click', function() {
            // Export all data types
            const types = ['pages', 'referrers', 'countries'];
            const start = '2000-01-01';
            const end = new Date().toISOString().split('T')[0];

            types.forEach(function(type) {
                $.ajax({
                    url: jexiAnalyticsAdmin.ajax_url,
                    type: 'POST',
                    data: {
                        action: 'jexi_export_data',
                        nonce: jexiAnalyticsAdmin.nonce,
                        export_type: type,
                        start: start,
                        end: end
                    },
                    success: function(response) {
                        if (response.success) {
                            downloadCSV(response.data, type);
                        }
                    }
                });
            });
        });
    }

    /**
     * Format number with thousands separator
     */
    function formatNumber(num) {
        return num.toString().replace(/\B(?=(\d{3})+(?!\d))/g, ',');
    }

    /**
     * Format duration from seconds
     */
    function formatDuration(seconds) {
        seconds = parseInt(seconds) || 0;
        if (seconds < 60) {
            return '0:' + String(seconds).padStart(2, '0');
        }
        const minutes = Math.floor(seconds / 60);
        const remaining = seconds % 60;
        return minutes + ':' + String(remaining).padStart(2, '0');
    }

})(jQuery);
