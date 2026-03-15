jQuery(document).ready(function($) {
    'use strict';

    // Global variables
    var wwcrm = {
        ajaxUrl: ww_crm_admin.ajax_url,
        nonce: ww_crm_admin.nonce,
        strings: ww_crm_admin.strings
    };

    // Initialize DataTables for leads table
    function initLeadsTable() {
        if ($('#ww-crm-leads-table').length) {
            $('#ww-crm-leads-table').DataTable({
                pageLength: 25,
                responsive: true,
                order: [[0, 'desc']],
                language: {
                    search: "Search leads:",
                    lengthMenu: "Show _MENU_ leads",
                    info: "Showing _START_ to _END_ of _TOTAL_ leads",
                    paginate: {
                        first: "First",
                        last: "Last",
                        next: "Next",
                        previous: "Previous"
                    }
                },
                columnDefs: [
                    { 
                        orderable: false, 
                        targets: -1 
                    }
                ]
            });
        }
    }

    // Show toast notification
    function showToast(message, type = 'info') {
        var toast = $('<div class="ww-crm-toast ' + type + '">' +
            '<div class="toast-icon">' + getToastIcon(type) + '</div>' +
            '<div class="toast-message">' + message + '</div>' +
            '<button class="toast-close">&times;</button>' +
            '</div>');

        $('body').append(toast);

        // Show toast
        setTimeout(function() {
            toast.addClass('show');
        }, 100);

        // Auto hide after 5 seconds
        var timeout = setTimeout(function() {
            hideToast(toast);
        }, 5000);

        // Close button
        toast.find('.toast-close').on('click', function() {
            clearTimeout(timeout);
            hideToast(toast);
        });
    }

    function getToastIcon(type) {
        switch(type) {
            case 'success': return '✓';
            case 'error': return '✗';
            case 'info': return 'ℹ';
            default: return 'ℹ';
        }
    }

    function hideToast(toast) {
        toast.removeClass('show');
        setTimeout(function() {
            toast.remove();
        }, 300);
    }

    // Send WhatsApp message
    function sendWhatsAppMessage(phone, message, button) {
        var originalText = button.html();
        button.html('<span class="ww-crm-loading"></span> Sending...').prop('disabled', true);

        $.ajax({
            url: wwcrm.ajaxUrl,
            type: 'POST',
            data: {
                action: 'ww_crm_send_message',
                nonce: wwcrm.nonce,
                phone: phone,
                message: message
            },
            success: function(response) {
                if (response.success) {
                    showToast(response.data.message, 'success');
                    // Log conversation
                    logConversation(phone, message, 'outgoing');
                } else {
                    showToast(response.data.message, 'error');
                }
            },
            error: function() {
                showToast(wwcrm.strings.error_occurred, 'error');
            },
            complete: function() {
                button.html(originalText).prop('disabled', false);
            }
        });
    }

    // Log conversation
    function logConversation(phone, message, direction) {
        $.ajax({
            url: wwcrm.ajaxUrl,
            type: 'POST',
            data: {
                action: 'ww_crm_log_conversation',
                nonce: wwcrm.nonce,
                phone: phone,
                message: message,
                direction: direction
            }
        });
    }

    // Delete lead with confirmation
    function deleteLead(leadId, button) {
        if (!confirm(wwcrm.strings.confirm_delete)) {
            return;
        }

        var originalText = button.html();
        button.html('<span class="ww-crm-loading"></span> Deleting...').prop('disabled', true);

        $.ajax({
            url: wwcrm.ajaxUrl,
            type: 'POST',
            data: {
                action: 'ww_crm_delete_lead',
                nonce: wwcrm.nonce,
                lead_id: leadId
            },
            success: function(response) {
                if (response.success) {
                    showToast('Lead deleted successfully', 'success');
                    // Remove row from table
                    button.closest('tr').fadeOut(400, function() {
                        $(this).remove();
                    });
                } else {
                    showToast(response.data.message, 'error');
                }
            },
            error: function() {
                showToast(wwcrm.strings.error_occurred, 'error');
            },
            complete: function() {
                button.html(originalText).prop('disabled', false);
            }
        });
    }

    // Update lead status
    function updateLeadStatus(leadId, status, select) {
        $.ajax({
            url: wwcrm.ajaxUrl,
            type: 'POST',
            data: {
                action: 'ww_crm_update_lead_status',
                nonce: wwcrm.nonce,
                lead_id: leadId,
                status: status
            },
            success: function(response) {
                if (response.success) {
                    showToast('Status updated successfully', 'success');
                } else {
                    showToast(response.data.message, 'error');
                    // Reset select to original value
                    select.data('original-value', select.val());
                }
            },
            error: function() {
                showToast(wwcrm.strings.error_occurred, 'error');
                select.val(select.data('original-value'));
            }
        });
    }

    // Bulk actions
    function performBulkAction(action, selectedLeads) {
        if (selectedLeads.length === 0) {
            showToast(wwcrm.strings.no_leads_selected, 'error');
            return;
        }

        if (!confirm('Are you sure you want to perform this action on ' + selectedLeads.length + ' leads?')) {
            return;
        }

        $.ajax({
            url: wwcrm.ajaxUrl,
            type: 'POST',
            data: {
                action: 'ww_crm_bulk_action',
                nonce: wwcrm.nonce,
                bulk_action: action,
                lead_ids: selectedLeads
            },
            success: function(response) {
                if (response.success) {
                    showToast(response.data.message, 'success');
                    // Refresh page after successful bulk action
                    setTimeout(function() {
                        location.reload();
                    }, 1500);
                } else {
                    showToast(response.data.message, 'error');
                }
            },
            error: function() {
                showToast(wwcrm.strings.error_occurred, 'error');
            }
        });
    }

    // Initialize analytics charts
    function initAnalyticsCharts() {
        if ($('#ww-crm-leads-chart').length) {
            var ctx = document.getElementById('ww-crm-leads-chart').getContext('2d');
            
            $.ajax({
                url: wwcrm.ajaxUrl,
                type: 'GET',
                data: {
                    action: 'ww_crm_get_analytics',
                    nonce: wwcrm.nonce,
                    period: '30'
                },
                success: function(response) {
                    if (response.success) {
                        var data = response.data;
                        var chart = new Chart(ctx, {
                            type: 'line',
                            data: {
                                labels: data.daily_leads.map(function(item) {
                                    return new Date(item.date).toLocaleDateString();
                                }),
                                datasets: [{
                                    label: 'Daily Leads',
                                    data: data.daily_leads.map(function(item) {
                                        return item.count;
                                    }),
                                    borderColor: '#25D366',
                                    backgroundColor: 'rgba(37, 211, 102, 0.1)',
                                    borderWidth: 2,
                                    tension: 0.4
                                }]
                            },
                            options: {
                                responsive: true,
                                plugins: {
                                    legend: {
                                        display: true,
                                        position: 'top'
                                    }
                                },
                                scales: {
                                    y: {
                                        beginAtZero: true,
                                        ticks: {
                                            stepSize: 1
                                        }
                                    }
                                }
                            }
                        });
                    }
                }
            });
        }
    }

    // Initialize on page load
    $(document).ready(function() {
        // Initialize DataTables
        initLeadsTable();

        // Initialize charts
        initAnalyticsCharts();

        // Send WhatsApp message buttons
        $(document).on('click', '.ww-crm-send-message', function(e) {
            e.preventDefault();
            var button = $(this);
            var phone = button.data('phone');
            var message = button.data('message') || '';
            
            if (!message) {
                message = prompt('Enter message to send:');
                if (!message) return;
            }
            
            sendWhatsAppMessage(phone, message, button);
        });

        // Delete lead buttons
        $(document).on('click', '.ww-crm-delete-lead', function(e) {
            e.preventDefault();
            var button = $(this);
            var leadId = button.data('lead-id');
            deleteLead(leadId, button);
        });

        // Status change selects
        $(document).on('change', '.ww-crm-lead-status', function() {
            var select = $(this);
            var leadId = select.data('lead-id');
            var newStatus = select.val();
            var originalValue = select.data('original-value') || select.find('option:first').val();
            
            // Store original value
            if (!select.data('original-value')) {
                select.data('original-value', originalValue);
            }
            
            updateLeadStatus(leadId, newStatus, select);
        });

        // Store original values for status selects
        $('.ww-crm-lead-status').each(function() {
            $(this).data('original-value', $(this).val());
        });

        // Bulk actions
        $('#ww-crm-bulk-action').on('change', function() {
            var action = $(this).val();
            if (!action) return;
            
            var selectedLeads = [];
            $('.ww-crm-lead-checkbox:checked').each(function() {
                selectedLeads.push($(this).val());
            });
            
            performBulkAction(action, selectedLeads);
            
            // Reset select
            $(this).val('');
        });

        // Select all checkbox
        $('#ww-crm-select-all').on('change', function() {
            var checked = $(this).prop('checked');
            $('.ww-crm-lead-checkbox').prop('checked', checked);
        });

        // Individual checkboxes
        $(document).on('change', '.ww-crm-lead-checkbox', function() {
            var totalCheckboxes = $('.ww-crm-lead-checkbox').length;
            var checkedCheckboxes = $('.ww-crm-lead-checkbox:checked').length;
            
            $('#ww-crm-select-all').prop('checked', totalCheckboxes === checkedCheckboxes);
        });

        // Save settings
        $('#ww-crm-settings-form').on('submit', function(e) {
            e.preventDefault();
            
            var form = $(this);
            var button = form.find('button[type="submit"]');
            var originalText = button.html();
            
            button.html('<span class="ww-crm-loading"></span> Saving...').prop('disabled', true);
            
            $.ajax({
                url: form.attr('action'),
                type: 'POST',
                data: form.serialize() + '&action=ww_crm_save_settings&nonce=' + wwcrm.nonce,
                success: function(response) {
                    if (response.success) {
                        showToast('Settings saved successfully', 'success');
                    } else {
                        showToast(response.data.message, 'error');
                    }
                },
                error: function() {
                    showToast(wwcrm.strings.error_occurred, 'error');
                },
                complete: function() {
                    button.html(originalText).prop('disabled', false);
                }
            });
        });

        // Test WhatsApp connection
        $('#ww-crm-test-connection').on('click', function() {
            var button = $(this);
            var originalText = button.html();
            
            button.html('<span class="ww-crm-loading"></span> Testing...').prop('disabled', true);
            
            $.ajax({
                url: wwcrm.ajaxUrl,
                type: 'POST',
                data: {
                    action: 'ww_crm_test_connection',
                    nonce: wwcrm.nonce
                },
                success: function(response) {
                    if (response.success) {
                        showToast('Connection successful!', 'success');
                    } else {
                        showToast(response.data.message, 'error');
                    }
                },
                error: function() {
                    showToast(wwcrm.strings.error_occurred, 'error');
                },
                complete: function() {
                    button.html(originalText).prop('disabled', false);
                }
            });
        });

        // Automation rule form
        $('#ww-crm-automation-form').on('submit', function(e) {
            e.preventDefault();
            
            var form = $(this);
            var button = form.find('button[type="submit"]');
            var originalText = button.html();
            
            button.html('<span class="ww-crm-loading"></span> Saving...').prop('disabled', true);
            
            $.ajax({
                url: wwcrm.ajaxUrl,
                type: 'POST',
                data: form.serialize() + '&action=ww_crm_save_automation&nonce=' + wwcrm.nonce,
                success: function(response) {
                    if (response.success) {
                        showToast('Automation rule saved successfully', 'success');
                        // Reset form
                        form[0].reset();
                        // Refresh automation rules list
                        setTimeout(function() {
                            location.reload();
                        }, 1500);
                    } else {
                        showToast(response.data.message, 'error');
                    }
                },
                error: function() {
                    showToast(wwcrm.strings.error_occurred, 'error');
                },
                complete: function() {
                    button.html(originalText).prop('disabled', false);
                }
            });
        });

        // Delete automation rule
        $(document).on('click', '.ww-crm-delete-automation', function(e) {
            e.preventDefault();
            var button = $(this);
            var ruleId = button.data('rule-id');
            
            if (!confirm('Are you sure you want to delete this automation rule?')) {
                return;
            }
            
            var originalText = button.html();
            button.html('<span class="ww-crm-loading"></span> Deleting...').prop('disabled', true);
            
            $.ajax({
                url: wwcrm.ajaxUrl,
                type: 'POST',
                data: {
                    action: 'ww_crm_delete_automation',
                    nonce: wwcrm.nonce,
                    rule_id: ruleId
                },
                success: function(response) {
                    if (response.success) {
                        showToast('Automation rule deleted successfully', 'success');
                        button.closest('tr').fadeOut(400, function() {
                            $(this).remove();
                        });
                    } else {
                        showToast(response.data.message, 'error');
                    }
                },
                error: function() {
                    showToast(wwcrm.strings.error_occurred, 'error');
                },
                complete: function() {
                    button.html(originalText).prop('disabled', false);
                }
            });
        });
    });

});