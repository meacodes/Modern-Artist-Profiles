/**
 * Modern Artist Profiles Pro - Admin JavaScript
 * 
 * @package ModernArtistProfilesPro
 * @copyright 2024 Meacodes.com
 */

(function($) {
    'use strict';

    // Main Admin Object
    var MAPPAdmin = {
        init: function() {
            this.bindEvents();
            this.initCharts();
            this.initDatePickers();
            this.initTooltips();
        },

        bindEvents: function() {
            // Profile form auto-save
            this.initAutoSave();
            
            // Avatar upload preview
            this.initAvatarUpload();
            
            // Product quick edit
            this.initProductQuickEdit();
            
            // Analytics filters
            this.initAnalyticsFilters();
            
            // Order management
            this.initOrderManagement();
            
            // Export functionality
            this.initExportFunctions();
            
            // Notifications
            this.initNotifications();
        },

        initAutoSave: function() {
            var autoSaveTimer;
            var $form = $('.mapp-profile-form');
            
            if ($form.length) {
                $form.find('input, textarea').on('input', function() {
                    clearTimeout(autoSaveTimer);
                    autoSaveTimer = setTimeout(function() {
                        MAPPAdmin.autoSaveProfile();
                    }, 2000);
                });
            }
        },

        autoSaveProfile: function() {
            var $form = $('.mapp-profile-form');
            var formData = new FormData($form[0]);
            formData.append('action', 'mapp_save_profile');
            formData.append('nonce', mappAdmin.nonce);
            
            $.ajax({
                url: mappAdmin.ajaxurl,
                type: 'POST',
                data: formData,
                processData: false,
                contentType: false,
                beforeSend: function() {
                    MAPPAdmin.showNotification(mappAdmin.strings.saving, 'info');
                },
                success: function(response) {
                    if (response.success) {
                        MAPPAdmin.showNotification(response.data, 'success');
                    } else {
                        MAPPAdmin.showNotification(response.data, 'error');
                    }
                },
                error: function() {
                    MAPPAdmin.showNotification(mappAdmin.strings.error, 'error');
                }
            });
        },

        initAvatarUpload: function() {
            $('#artist_avatar').on('change', function() {
                var file = this.files[0];
                if (file) {
                    var reader = new FileReader();
                    reader.onload = function(e) {
                        $('.mapp-current-avatar').attr('src', e.target.result);
                    };
                    reader.readAsDataURL(file);
                }
            });
        },

        initProductQuickEdit: function() {
            $('.mapp-quick-edit').on('click', function() {
                var productId = $(this).data('product-id');
                var $card = $(this).closest('.mapp-product-card');
                
                // Populate modal with product data
                $('#mapp-product-id').val(productId);
                $('#mapp-product-title').val($card.find('.mapp-product-title').text().trim());
                $('#mapp-product-price').val($card.find('.mapp-price').text().replace(/[^0-9.]/g, ''));
                $('#mapp-product-status').val($card.data('status'));
                
                // Show modal
                $('#mapp-quick-edit-modal').show();
            });
            
            // Close modal
            $('.mapp-modal-close, .mapp-modal-cancel').on('click', function() {
                $('#mapp-quick-edit-modal').hide();
            });
            
            // Save quick edit
            $('.mapp-modal-save').on('click', function() {
                var formData = new FormData($('#mapp-quick-edit-form')[0]);
                formData.append('action', 'mapp_save_product_meta');
                formData.append('nonce', mappAdmin.nonce);
                
                $.ajax({
                    url: mappAdmin.ajaxurl,
                    type: 'POST',
                    data: formData,
                    processData: false,
                    contentType: false,
                    beforeSend: function() {
                        MAPPAdmin.showNotification(mappAdmin.strings.saving, 'info');
                    },
                    success: function(response) {
                        if (response.success) {
                            $('#mapp-quick-edit-modal').hide();
                            location.reload();
                        } else {
                            MAPPAdmin.showNotification(response.data, 'error');
                        }
                    },
                    error: function() {
                        MAPPAdmin.showNotification(mappAdmin.strings.error, 'error');
                    }
                });
            });
        },

        initAnalyticsFilters: function() {
            $('.mapp-analytics-filters select, .mapp-analytics-filters input').on('change', function() {
                MAPPAdmin.loadAnalyticsData();
            });
        },

        loadAnalyticsData: function() {
            var period = $('#mapp-period-filter').val() || 'month';
            var customDates = {};
            
            if (period === 'custom') {
                customDates = {
                    from: $('#mapp-date-from').val(),
                    to: $('#mapp-date-to').val()
                };
            }
            
            var formData = new FormData();
            formData.append('action', 'mapp_get_sales_data');
            formData.append('nonce', mappAdmin.nonce);
            formData.append('period', period);
            formData.append('custom_dates', JSON.stringify(customDates));
            
            $.ajax({
                url: mappAdmin.ajaxurl,
                type: 'POST',
                data: formData,
                processData: false,
                contentType: false,
                beforeSend: function() {
                    $('.mapp-analytics-content').addClass('mapp-loading');
                },
                success: function(response) {
                    if (response.success) {
                        MAPPAdmin.updateAnalyticsDisplay(response.data);
                    } else {
                        MAPPAdmin.showNotification(response.data, 'error');
                    }
                },
                error: function() {
                    MAPPAdmin.showNotification(mappAdmin.strings.error, 'error');
                },
                complete: function() {
                    $('.mapp-analytics-content').removeClass('mapp-loading');
                }
            });
        },

        updateAnalyticsDisplay: function(data) {
            // Update basic stats
            if (data.basic_stats) {
                $('.mapp-total-orders').text(data.basic_stats.total_orders);
                $('.mapp-total-revenue').text(data.basic_stats.total_revenue);
                $('.mapp-total-commission').text(data.basic_stats.total_commission);
                $('.mapp-avg-order-value').text(data.basic_stats.avg_order_value);
            }
            
            // Update charts if they exist
            if (data.revenue_trends && window.mappCharts && window.mappCharts.revenueChart) {
                MAPPAdmin.updateRevenueChart(data.revenue_trends);
            }
            
            // Update product performance
            if (data.product_performance) {
                MAPPAdmin.updateProductPerformance(data.product_performance);
            }
        },

        initOrderManagement: function() {
            // Order status updates
            $('.mapp-update-order-status').on('change', function() {
                var orderId = $(this).data('order-id');
                var newStatus = $(this).val();
                
                var formData = new FormData();
                formData.append('action', 'mapp_update_order_status');
                formData.append('nonce', mappAdmin.nonce);
                formData.append('order_id', orderId);
                formData.append('status', newStatus);
                
                $.ajax({
                    url: mappAdmin.ajaxurl,
                    type: 'POST',
                    data: formData,
                    processData: false,
                    contentType: false,
                    success: function(response) {
                        if (response.success) {
                            MAPPAdmin.showNotification(response.data, 'success');
                        } else {
                            MAPPAdmin.showNotification(response.data, 'error');
                        }
                    },
                    error: function() {
                        MAPPAdmin.showNotification(mappAdmin.strings.error, 'error');
                    }
                });
            });
            
            // Order filters
            $('.mapp-order-filters select, .mapp-order-filters input').on('change keyup', function() {
                MAPPAdmin.filterOrders();
            });
        },

        filterOrders: function() {
            var status = $('#mapp-order-status-filter').val();
            var search = $('#mapp-order-search').val().toLowerCase();
            var dateFrom = $('#mapp-order-date-from').val();
            var dateTo = $('#mapp-order-date-to').val();
            
            $('.mapp-order-card').each(function() {
                var $card = $(this);
                var cardStatus = $card.data('status');
                var cardNumber = $card.find('.mapp-order-number').text().toLowerCase();
                var cardDate = $card.data('date');
                
                var statusMatch = !status || cardStatus === status;
                var searchMatch = !search || cardNumber.includes(search);
                var dateMatch = true;
                
                if (dateFrom && cardDate < dateFrom) dateMatch = false;
                if (dateTo && cardDate > dateTo) dateMatch = false;
                
                if (statusMatch && searchMatch && dateMatch) {
                    $card.show();
                } else {
                    $card.hide();
                }
            });
        },

        initExportFunctions: function() {
            // Export orders
            $('#mapp-export-orders').on('click', function() {
                var format = $('#mapp-export-format').val() || 'csv';
                
                var formData = new FormData();
                formData.append('action', 'mapp_export_orders');
                formData.append('nonce', mappAdmin.nonce);
                formData.append('format', format);
                
                $.ajax({
                    url: mappAdmin.ajaxurl,
                    type: 'POST',
                    data: formData,
                    processData: false,
                    contentType: false,
                    success: function(response) {
                        if (response.success) {
                            MAPPAdmin.downloadFile(response.data, 'orders-' + new Date().toISOString().split('T')[0] + '.' + format);
                        } else {
                            MAPPAdmin.showNotification(response.data, 'error');
                        }
                    },
                    error: function() {
                        MAPPAdmin.showNotification(mappAdmin.strings.error, 'error');
                    }
                });
            });
            
            // Export analytics
            $('#mapp-export-analytics').on('click', function() {
                var format = $('#mapp-analytics-export-format').val() || 'csv';
                var period = $('#mapp-period-filter').val() || 'month';
                
                var formData = new FormData();
                formData.append('action', 'mapp_export_analytics');
                formData.append('nonce', mappAdmin.nonce);
                formData.append('format', format);
                formData.append('period', period);
                
                $.ajax({
                    url: mappAdmin.ajaxurl,
                    type: 'POST',
                    data: formData,
                    processData: false,
                    contentType: false,
                    success: function(response) {
                        if (response.success) {
                            MAPPAdmin.downloadFile(response.data, 'analytics-' + period + '-' + new Date().toISOString().split('T')[0] + '.' + format);
                        } else {
                            MAPPAdmin.showNotification(response.data, 'error');
                        }
                    },
                    error: function() {
                        MAPPAdmin.showNotification(mappAdmin.strings.error, 'error');
                    }
                });
            });
        },

        downloadFile: function(content, filename) {
            var link = document.createElement('a');
            link.href = 'data:text/csv;charset=utf-8,' + encodeURIComponent(content);
            link.download = filename;
            document.body.appendChild(link);
            link.click();
            document.body.removeChild(link);
        },

        initCharts: function() {
            // Initialize charts if Chart.js is available
            if (typeof Chart !== 'undefined') {
                this.initRevenueChart();
                this.initProductPerformanceChart();
            }
        },

        initRevenueChart: function() {
            var ctx = document.getElementById('mapp-revenue-chart');
            if (ctx) {
                window.mappCharts = window.mappCharts || {};
                window.mappCharts.revenueChart = new Chart(ctx, {
                    type: 'line',
                    data: {
                        labels: [],
                        datasets: [{
                            label: 'Revenue',
                            data: [],
                            borderColor: '#0073aa',
                            backgroundColor: 'rgba(0, 115, 170, 0.1)',
                            tension: 0.4
                        }]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        scales: {
                            y: {
                                beginAtZero: true,
                                ticks: {
                                    callback: function(value) {
                                        return '$' + value.toLocaleString();
                                    }
                                }
                            }
                        },
                        plugins: {
                            legend: {
                                display: false
                            }
                        }
                    }
                });
            }
        },

        updateRevenueChart: function(data) {
            if (window.mappCharts && window.mappCharts.revenueChart) {
                var labels = data.map(function(item) { return item.period; });
                var values = data.map(function(item) { return parseFloat(item.revenue); });
                
                window.mappCharts.revenueChart.data.labels = labels;
                window.mappCharts.revenueChart.data.datasets[0].data = values;
                window.mappCharts.revenueChart.update();
            }
        },

        initDatePickers: function() {
            // Initialize date pickers if available
            if ($.fn.datepicker) {
                $('.mapp-date-picker').datepicker({
                    dateFormat: 'yy-mm-dd',
                    changeMonth: true,
                    changeYear: true
                });
            }
        },

        initTooltips: function() {
            // Initialize tooltips
            $('[data-tooltip]').tooltip({
                position: { my: 'left+5 center', at: 'right center' }
            });
        },

        initNotifications: function() {
            // Auto-hide notifications after 5 seconds
            setTimeout(function() {
                $('.mapp-notice').fadeOut();
            }, 5000);
        },

        showNotification: function(message, type) {
            var $notification = $('<div class="mapp-notice ' + type + ' is-dismissible"><p>' + message + '</p></div>');
            $('.wrap h1').after($notification);
            
            // Auto-hide after 3 seconds
            setTimeout(function() {
                $notification.fadeOut(function() {
                    $(this).remove();
                });
            }, 3000);
        },

        // Utility functions
        formatCurrency: function(amount) {
            return '$' + parseFloat(amount).toLocaleString('en-US', {
                minimumFractionDigits: 2,
                maximumFractionDigits: 2
            });
        },

        formatDate: function(dateString) {
            return new Date(dateString).toLocaleDateString();
        },

        formatNumber: function(number) {
            return parseInt(number).toLocaleString();
        }
    };

    // Initialize when document is ready
    $(document).ready(function() {
        MAPPAdmin.init();
    });

    // Make MAPPAdmin available globally
    window.MAPPAdmin = MAPPAdmin;

})(jQuery); 