jQuery(document).ready(function($) {
    // Handle checkbox change event for enabling/disabling bank accounts
    $(document).on('change', '.digages-form-check-input-bank-transfer', function() {
        let accountId = $(this).data('account'); // Get the unique ID from data-account
        let enabled = $(this).is(':checked') ? 1 : 0; // Set enabled to 1 if checked, 0 if unchecked

        $.ajax({
            url: digages_ajax.ajax_url, // AJAX URL from localized script
            type: 'POST',
            data: {
                action: 'digages_update_bank_account_status',
                account_id: accountId,
                enabled: enabled,
                _ajax_nonce: digages_ajax.nonce // Nonce for security
            },
            success: function(response) {                
                if (response.success) {
                    alert(wp.i18n.__("Status updated successfully.", "direct-payments-for-woocommerce"));
                } else {
                    alert('Failed to update bank account status: ' + response.data.message);
                }
            },
            error: function() {
                alert(wp.i18n.__("An error occurred while updating the status. Please try again.", "direct-payments-for-woocommerce"));
            }
        });
    });
});