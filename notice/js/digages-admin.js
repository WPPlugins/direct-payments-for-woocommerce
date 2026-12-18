jQuery(document).ready(function($) {
// v2.6 welcome
    $(document).on('click', '.digages-dismiss-notice-v26', function(e) {
        e.preventDefault();
        $.post(digagesAdmin.ajaxurl, {
            action: 'digages_dismiss_notice_v26',
            security: digagesAdmin.security
        });
        $(this).closest('.digages-plugin-notice').fadeOut();
    });

// Payment milestone notices.
    $(document).on('click', '.digages-payment-milestone-notice .digages-dismiss-payment-notice, .digages-payment-milestone-notice .notice-dismiss', function(e) {
        e.preventDefault();
        var $trigger = $(this);
        var $notice = $trigger.closest('.digages-payment-milestone-notice');
        var action = $notice.attr('data-digages-dismiss-action');
        var fallbackUrl = $trigger.attr('href');

        if (!action || $notice.data('digages-dismiss-pending')) {
            return;
        }

        $notice.data('digages-dismiss-pending', true);
        $.post(digagesAdmin.ajaxurl, {
            action: action,
            security: digagesAdmin.security
        }).done(function(response) {
            if (response && response.success) {
                $notice.fadeOut();
                return;
            }
            if (fallbackUrl) {
                window.location.href = fallbackUrl;
            }
        }).fail(function() {
            if (fallbackUrl) {
                window.location.href = fallbackUrl;
            }
        }).always(function() {
            $notice.removeData('digages-dismiss-pending');
        });
    });


    //interests
    $(document).on('click', '.digages-dismiss-notice-interests', function(e) {
        e.preventDefault();
        $.post(digagesAdmin.ajaxurl, {
            action: 'digages_dismiss_notice_interests',
            security: digagesAdmin.security
        });
        $(this).closest('.digages-plugin-notice').fadeOut();
    });

//available
$(document).on('click', '.digages-dismiss-notice-available', function(e) {
    e.preventDefault();
    $.post(digagesAdmin.ajaxurl, {
        action: 'digages_dismiss_notice_available',
        security: digagesAdmin.security
    });
    $(this).closest('.digages-plugin-notice').fadeOut();
});

//addaccount

$(document).on('click', '.digages-dismiss-notice-addaccountsmain', function(e) {
    e.preventDefault();
    $.post(digagesAdmin.ajaxurl, {
        action: 'digages_dismiss_notice_addaccountsmain',
        security: digagesAdmin.security
    });
    $(this).closest('.digages-plugin-notice').fadeOut();
});


//home
$(document).on('click', '.digages-dismiss-notice-home', function(e) {
    e.preventDefault();
    $.post(digagesAdmin.ajaxurl, {
        action: 'digages_dismiss_notice_home',
        security: digagesAdmin.security
    });
    $(this).closest('.digages-plugin-notice').fadeOut();
});



});
