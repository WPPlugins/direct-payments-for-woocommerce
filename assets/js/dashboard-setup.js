jQuery(document).ready(function($) {
    
    // Load saved data when page loads
    loadSavedData();
    
    // Save form data
    $('#digages-woodp-setup-save-form').on('click', function(e) {
        e.preventDefault();
        
        // Get form values
        var confirmedPayments = $('#digages-woodp-setup-confirmedpayments').val() || [];
        var pendingPayments = $('#digages-woodp-setup-pendingpayments').val() || '';
        var testOrderEmails = $('#digages-woodp-setup-testorderemails').val();
        var testOrderDelay = $('#digages-woodp-setup-testorderdelay').val();
        
        // Show loading state
        $(this).prop('disabled', true).text(wp.i18n.__("Saving...", "direct-payments-for-woocommerce"));
        
        // Send AJAX request
        $.ajax({
            url: ajaxurl, // WordPress AJAX URL
            type: 'POST',
            data: {
                action: 'digages_woodp_save_setup',
                nonce: digages_woodp_ajax.nonce,
                confirmed_payments: confirmedPayments,
                pending_payments: pendingPayments,
                test_order_emails: testOrderEmails,
                test_order_delay: testOrderDelay
            },
            success: function(response) {
                if (response.success) {
                    alert(wp.i18n.__("Settings saved successfully!", "direct-payments-for-woocommerce"));
                    $('#digages-woodp-setup-save-form').prop('disabled', false).text(wp.i18n.__("Save", "direct-payments-for-woocommerce"));
                    window.location.reload();
                } else {
                    alert('Error: ' + response.data.message);
                    $('#digages-woodp-setup-save-form').prop('disabled', false).text(wp.i18n.__("Save", "direct-payments-for-woocommerce"));
                }
            },
            error: function() {
                alert(wp.i18n.__("An error occurred while saving settings.", "direct-payments-for-woocommerce"));
                $('#digages-woodp-setup-save-form').prop('disabled', false).text(wp.i18n.__("Save", "direct-payments-for-woocommerce"));
            }
        });
    });
    
    // Load saved data function
    function loadSavedData() {
        $.ajax({
            url: ajaxurl,
            type: 'POST',
            data: {
                action: 'digages_woodp_load_setup',
                nonce: digages_woodp_ajax.nonce
            },
            success: function(response) {
                if (response.success) {
                    var data = response.data;
                    
                    // Set confirmed payments (multiple select)
                    if (data.confirmed_payments) {
                        $('#digages-woodp-setup-confirmedpayments').val(data.confirmed_payments);
                    }
                    
                    // Set pending payments (single select)
                    if (data.pending_payments) {
                        $('#digages-woodp-setup-pendingpayments').val(data.pending_payments);
                    }
                    
                    // Set test order emails
                    if (data.test_order_emails) {
                        $('#digages-woodp-setup-testorderemails').val(data.test_order_emails);
                    }
                    
                    // Set test order delay
                    if (data.test_order_delay) {
                        $('#digages-woodp-setup-testorderdelay').val(data.test_order_delay);
                    }
                }
            }
        });
    }
    
});