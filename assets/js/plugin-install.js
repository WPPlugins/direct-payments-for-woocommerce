jQuery(document).ready(function($) {
    // Handle install button click
    $(document).on('click', '.woodp-install', function(e) {
        e.preventDefault();
        var button = $(this);
        var slug = button.data('slug');
        var url = button.data('url');
        var path = button.data('path'); // Get the path from the button's data attribute
        
        button.html(wp.i18n.__("<span class=\"icon-loader1\"></span>", "direct-payments-for-woocommerce")).prop('disabled', true);
        
        $.ajax({
            url: woodpAjax.ajaxurl,
            type: 'POST',
            data: {
                action: 'digages_woodp_install_plugin',
                nonce: woodpAjax.nonce,
                slug: slug,
                url: url,
                path: path // Send the path to the server
            },
            success: function(response) {
                if (response.success) {
                    // Update the button to "Activate" and set the correct path
                    button.removeClass('woodp-install').addClass('woodp-activate')
                        .html(wp.i18n.__("<i class=\"bi bi-check-circle-fill\"></i>", "direct-payments-for-woocommerce")).prop('disabled', false)
                        .data('path', response.data.plugin_path); // Update the data-path attribute
                } else {
                    alert('Error installing plugin: ' + response.data);
                    button.text(wp.i18n.__("Install", "direct-payments-for-woocommerce")).prop('disabled', false);
                }
            },
            error: function() {
                alert(wp.i18n.__("Error installing plugin", "direct-payments-for-woocommerce"));
                button.html(wp.i18n.__("<i class=\"bi bi-download\"></i>", "direct-payments-for-woocommerce")).prop('disabled', false);
            }
        });
    });

    // Handle activate button click
    $(document).on('click', '.woodp-activate', function(e) {
        e.preventDefault();
        var button = $(this);
        var slug = button.data('slug');
        var path = button.data('path');
        
        button.html(wp.i18n.__("<span class=\"icon-loader1\"></span>", "direct-payments-for-woocommerce")).prop('disabled', true);
        
        $.ajax({
            url: woodpAjax.ajaxurl,
            type: 'POST',
            data: {
                action: 'digages_woodp_activate_plugin',
                nonce: woodpAjax.nonce,
                slug: slug,
                path: path
            },
            success: function(response) {
                if (response.success) {
                    button.removeClass('woodp-activate').addClass('woodp-deactivate')
                        .text(wp.i18n.__("<i class=\"bi bi-gear-fill\"></i>", "direct-payments-for-woocommerce")).prop('disabled', false);
                } else {
                    alert('Error activating plugin: ' + response.data);
                    button.html(wp.i18n.__("<i class=\"bi bi-check-circle-fill\"></i>", "direct-payments-for-woocommerce")).prop('disabled', false);
                }
            },
            error: function() {
                alert(wp.i18n.__("Error activating plugin", "direct-payments-for-woocommerce"));
                button.html(wp.i18n.__("<i class=\"bi bi-check-circle-fill\"></i>", "direct-payments-for-woocommerce")).prop('disabled', false);
            }
        });
    });

    

});