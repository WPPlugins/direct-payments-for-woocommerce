jQuery(document).ready(function($) {
    // This works even if the element is added dynamically
    $(document).on('change', '#digages_data_usage_checkbox', function() {
        
        let data_usage = $(this).is(':checked') ? 'yes' : 'no';
        
        $.ajax({
            url: digages_ajax_onboard_data.ajax_url,
            type: 'POST',
            data: {
                action: 'digages_update_data_usage_woodp',
                data_usage: data_usage,
                _ajax_nonce: digages_ajax_onboard_data.nonce
            },
            success: function(response) {
                if (!response.success) {
                    alert(wp.i18n.__("Failed to update preference. Please try again.", "direct-payments-for-woocommerce"));
                }
            }
        });
    });
});