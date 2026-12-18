jQuery(function ($) {
    var ctx = window.digagesDirectPaymentContext || {};
    var hasOpened = false;

    function setTextIfChanged(selector, value) {
        $(selector).each(function () {
            if ($(this).text() !== value) {
                $(this).text(value);
            }
        });
    }

    function applyContext() {
        if (!ctx.orderId || !$('#exampleModal').length) {
            return false;
        }

        var amountString = String(ctx.amount || '0');
        var amountNumber = parseFloat(amountString.replace(/,/g, ''));

        if (!isNaN(amountNumber)) {
            setTextIfChanged('.digages-woodp-order-amount', amountNumber.toLocaleString());
            setTextIfChanged('.digages-woodp-order-amount-simplified, .digages-woodp-order-amount-simplifiedqq', amountString);
        }

        if (ctx.currency) {
            setTextIfChanged('.digages-woodp-order-currency', ctx.currency);
        }

        setTextIfChanged('.orderNumberDisplay', String(ctx.orderId));
        setTextIfChanged('.tumaz_displayFirstName', ctx.firstName || '');
        setTextIfChanged('.tumaz_displayLastName', ctx.lastName || '');
        setTextIfChanged('.tumaz_displayEmail', ctx.email || '');

        window.digagesOrderKey = ctx.orderKey || window.digagesOrderKey || '';
        window.redirectUrl = ctx.redirectUrl || window.location.href;

        return true;
    }

    function openModalOnce() {
        if (hasOpened || !applyContext()) {
            return;
        }

        hasOpened = true;
        $(document).trigger('digages:order-context-ready');
        $('#step2, #step3, #step4').hide().attr('aria-hidden', 'true');
        $('#step1')
            .removeClass('digage_stylenone')
            .prop('hidden', false)
            .show()
            .attr('aria-hidden', 'false');

        $('#exampleModal')
            .addClass('digages-payment-modal-open')
            .attr('aria-hidden', 'false')
            .show();

        $('html, body').addClass('digages-payment-modal-active');
    }

    window.digagesApplyOrderContext = applyContext;

    applyContext();

    var attempts = 0;
    var syncTimer = setInterval(function () {
        attempts += 1;
        applyContext();

        if (attempts >= 30) {
            clearInterval(syncTimer);
        }
    }, 500);

    if (ctx.autoOpen) {
        setTimeout(openModalOnce, 300);
        setTimeout(openModalOnce, 1000);
        setTimeout(openModalOnce, 2000);
    }
});
