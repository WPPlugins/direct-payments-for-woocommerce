jQuery(function ($) {
    'use strict';

    var currentOrderId = 0;

    function escapeHtml(value) {
        return $('<div>').text(value == null ? '' : String(value)).html();
    }

    function request(type, data, success) {
        $.ajax({ url: orderDetailsAjax.ajax_url, type: type, data: data })
            .done(function (response) {
                if (response.success) { success(response.data); return; }
                window.alert(response.data || 'The payment action could not be completed.');
            })
            .fail(function (xhr) {
                var message = xhr.responseJSON && xhr.responseJSON.data ? xhr.responseJSON.data : 'The payment action could not be completed.';
                window.alert(message);
            });
    }

    function statusMarkup(status) {
        var normalized = String(status || 'pending').toLowerCase();
        var labels = { pending: wp.i18n.__("Pending", "direct-payments-for-woocommerce"), processing: wp.i18n.__("Confirmed", "direct-payments-for-woocommerce"), confirmed: wp.i18n.__("Confirmed", "direct-payments-for-woocommerce"), completed: wp.i18n.__("Confirmed", "direct-payments-for-woocommerce"), cancelled: wp.i18n.__("Cancelled", "direct-payments-for-woocommerce"), failed: wp.i18n.__("Failed", "direct-payments-for-woocommerce"), 'on-hold': wp.i18n.__("Awaiting confirmation", "direct-payments-for-woocommerce"), test: wp.i18n.__("Test", "direct-payments-for-woocommerce"), abandoned: wp.i18n.__("Abandoned", "direct-payments-for-woocommerce") };
        var icons = { pending: 'bi-clock', processing: 'bi-check-circle', confirmed: 'bi-check-circle', completed: 'bi-check-circle', cancelled: 'bi-x-circle', failed: 'bi-x-circle', 'on-hold': 'bi-clock', test: 'bi-circle', abandoned: 'bi-exclamation-circle' };
        return '<span class="digages-order-status is-' + escapeHtml(normalized) + '"><i class="bi ' + (icons[normalized] || 'bi-clock') + '"></i>' + escapeHtml(labels[normalized] || normalized.replace(/-/g, ' ')) + '</span>';
    }

    function renderOrder(data) {
        var proof = data.screenshot
            ? '<a class="digages-order-proof" href="' + escapeHtml(data.screenshot) + '" target="_blank" rel="noopener"><span>▧</span><b>Payment proof<small>Open uploaded file</small></b><i class="bi bi-box-arrow-up-right"></i></a>'
            : '<div class="digages-order-empty-proof"><span>⇧</span><b>No payment proof uploaded</b></div>';
        var reference = data.transaction_reference ? escapeHtml(data.transaction_reference) : '<span class="digages-order-muted">Not provided</span>';

        $('#orderDrawerTitle').text('Payment #' + data.order_id);
        $('#orderDrawerCustomer').html('<a href="' + escapeHtml(data.order_edit_url) + '">Order #' + escapeHtml(data.order_id) + '</a> · ' + escapeHtml(data.customer_name));
        $('#orderhead').html(statusMarkup(data.status));
        $('#orderDetails').html(
            '<div class="digages-order-amount"><span>Payment amount</span><strong>' + data.order_total + '</strong><small>' + escapeHtml(data.payment_method) + '</small></div>' +
            '<section class="digages-order-drawer-section"><h3>Customer</h3><dl><dt>Full name</dt><dd>' + escapeHtml(data.customer_name) + '</dd><dt>Email address</dt><dd><a href="mailto:' + escapeHtml(data.billing_email) + '">' + escapeHtml(data.billing_email) + '</a></dd><dt>Phone</dt><dd>' + escapeHtml(data.phone || 'Not provided') + '</dd><dt>Order date</dt><dd>' + escapeHtml(data.date_created) + '</dd></dl></section>' +
            '<section class="digages-order-drawer-section"><h3>Payment instructions used</h3><div class="digages-order-method"><span class="digages-order-method__icon">▣</span><span><b>' + escapeHtml(data.payment_method) + '</b><small>' + escapeHtml(data.paydata || 'No stored payment destination details') + '</small></span></div></section>' +
            '<section class="digages-order-drawer-section"><h3>Customer submission</h3>' + proof + '<dl class="digages-order-reference"><dt>Transaction reference</dt><dd>' + reference + '</dd></dl></section>' +
            '<section class="digages-order-drawer-section"><h3>Payment status</h3><div class="digages-order-status-row">' + statusMarkup(data.status) + '<span>Last reviewed from the Direct Payments dashboard.</span></div></section>' +
            (data.timeline_html || '')
        );

        var cancelled = String(data.status).toLowerCase() === 'cancelled';
        var confirmed = ['confirmed', 'processing', 'completed'].indexOf(String(data.status).toLowerCase()) !== -1;
        $('#cancelOrderBtn').prop('disabled', cancelled);
        $('#confirmOrderBtn').prop('disabled', confirmed);
    }

    $(document).on('click', '.view-order', function () {
        currentOrderId = Number($(this).data('order-id'));
        $('#orderDetails').html(wp.i18n.__("<div class=\"digages-order-drawer__loading\"><span class=\"spinner is-active\"></span><p>Loading payment…</p></div>", "direct-payments-for-woocommerce"));
        request('GET', { action: 'get_order_details', id: currentOrderId, nonce: orderDetailsAjax.nonce }, renderOrder);
    });

    $('#confirmOrderBtn').on('click', function () {
        if (!currentOrderId || !window.confirm(wp.i18n.__("Confirm this customer payment?", "direct-payments-for-woocommerce"))) { return; }
        request('POST', { action: 'confirm_order', id: currentOrderId, nonce: orderDetailsAjax.nonce }, function () { window.location.reload(); });
    });

    $('#cancelOrderBtn').on('click', function () {
        if (!currentOrderId || !window.confirm(wp.i18n.__("Cancel this customer payment?", "direct-payments-for-woocommerce"))) { return; }
        request('POST', { action: 'cancel_order', id: currentOrderId, nonce: orderDetailsAjax.nonce }, function () { window.location.reload(); });
    });

    $(document).on('click', '[data-timeline-filter]', function () {
        var $button = $(this);
        var filter = $button.data('timeline-filter');
        var $timeline = $button.closest('.digages-payment-timeline');
        $timeline.find('[data-timeline-filter]').removeClass('is-active').attr('aria-pressed', 'false');
        $button.addClass('is-active').attr('aria-pressed', 'true');
        var visible = 0;
        $timeline.find('.digages-payment-timeline__event').each(function () {
            var show = filter === 'all' || $(this).data('timeline-actor') === filter;
            $(this).prop('hidden', !show);
            if (show) { visible += 1; }
        });
        $timeline.find('.digages-payment-timeline__empty').prop('hidden', visible !== 0);
    });

    $('#select-all').on('change', function () { $('input[name="post[]"]').prop('checked', $(this).prop('checked')); });
});
