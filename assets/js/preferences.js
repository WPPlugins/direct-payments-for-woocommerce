(function ($) {
    'use strict';

    $(function () {
        var config = window.digagesDirectPaymentPreferences || {};
        var $checkbox = $('#digages-preferences-receipt-downloads');
        var $popup = $('#digages-direct-invoices-required-popup');
        var $button = $('#digages-install-direct-invoices');
        var $link = $('.digages-direct-invoices-popup-link');
        var $status = $('#digages-direct-invoices-install-status');

        if (!$checkbox.length || !$popup.length) return;

        function openPopup() {
            if (!$popup.parent().is('body')) {
                $popup.appendTo(document.body);
            }
            $popup.css('display', 'flex').attr('aria-hidden', 'false');
        }

        function closePopup() {
            $popup.hide().attr('aria-hidden', 'true');
        }

        $checkbox.on('change', function () {
            if (this.checked && !config.invoicesAvailable) {
                this.checked = false;
                openPopup();
            }
        });

        $link.on('click', function (event) {
            event.preventDefault();
            event.stopPropagation();
            if (!config.invoicesAvailable) openPopup();
        });

        $(document).on('click', '.digages-direct-invoices-popup-close', closePopup);

        $button.on('click', function () {
            if ($button.prop('disabled')) return;
            $button.prop('disabled', true);
            $status.text(config.installingText || 'Installing Direct Invoices…');
            $.post(config.ajaxUrl, {
                action: 'digages_woodp_install_direct_invoices',
                nonce: config.nonce
            }).done(function (response) {
                if (response && response.success) {
                    config.invoicesAvailable = true;
                    $checkbox.prop('checked', true);
                    $link.prop('disabled', true);
                    $status.text(response.data && response.data.message ? response.data.message : (config.successText || 'Direct Invoices is ready.'));
                    window.setTimeout(closePopup, 900);
                    return;
                }
                var message = response && response.data && response.data.message ? response.data.message : (config.errorText || 'Direct Invoices could not be installed.');
                $status.text(message);
            }).fail(function () {
                $status.text(config.errorText || 'Direct Invoices could not be installed.');
            }).always(function () {
                $button.prop('disabled', false);
            });
        });
    });
})(jQuery);
