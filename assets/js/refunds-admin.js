(function ($) {
    'use strict';

    var $drawer = $('#digages-refund-drawer');
    var $overlay = $('#digages-refund-overlay');

    function openDrawer(id) {
        $overlay.removeAttr('hidden');
        $drawer.addClass('is-open').attr('aria-hidden', 'false').html(wp.i18n.__("<div class=\"digages-refund-drawer__loading\"><span class=\"spinner is-active\"></span><p>Loading refund…</p></div>", "direct-payments-for-woocommerce"));
        $('body').addClass('digages-refund-drawer-open');
        $.get(digagesRefundsAdmin.ajaxUrl, { action: 'digages_refund_drawer', refund_id: id, nonce: digagesRefundsAdmin.nonce })
            .done(function (response) {
                if (response.success) {
                    $drawer.html(response.data.html);
                    $drawer.find('input, select, textarea, button').filter(':visible').first().trigger('focus');
                } else {
                    showError(response.data);
                }
            }).fail(function () { showError(); });
    }

    function closeDrawer() {
        $drawer.removeClass('is-open').attr('aria-hidden', 'true');
        $overlay.attr('hidden', 'hidden');
        $('body').removeClass('digages-refund-drawer-open');
    }

    function showError(data) {
        var message = data && data.message ? data.message : (typeof data === 'string' ? data : digagesRefundsAdmin.i18n.error);
        $drawer.html(wp.i18n.__("<div class=\"digages-refund-drawer__error\"><strong>Something went wrong</strong><p></p><button class=\"button digages-refund-close\">Close</button></div>", "direct-payments-for-woocommerce"));
        $drawer.find('p').text(message);
    }

    function submitAction(form, action) {
        var data = new FormData(form || document.createElement('form'));
        var uploadControl = form ? form.querySelector('[data-digages-file-upload]') : null;
        data.set('action', 'digages_refund_action');
        data.set('refund_action', action);
        data.set('nonce', digagesRefundsAdmin.nonce);
        if (!uploadControl) { $drawer.addClass('is-busy'); }
        if (uploadControl && form) { $(form).find('[type="submit"]').prop('disabled', true); }
        if (uploadControl && window.DigagesFileUpload) { window.DigagesFileUpload.begin(uploadControl); }
        var request = $.ajax({
            url: digagesRefundsAdmin.ajaxUrl,
            method: 'POST',
            data: data,
            processData: false,
            contentType: false,
            xhr: function () {
                var xhr = $.ajaxSettings.xhr();
                if (xhr.upload && uploadControl && window.DigagesFileUpload) {
                    xhr.upload.addEventListener('progress', function (event) {
                        if (event.lengthComputable) { window.DigagesFileUpload.progress(uploadControl, (event.loaded / event.total) * 100); }
                    });
                }
                return xhr;
            }
        });
        if (uploadControl) { uploadControl._digagesRequest = request; }
        return request
            .done(function (response) {
                if (uploadControl) { uploadControl._digagesRequest = null; }
                if (response.success) {
                    if (uploadControl && window.DigagesFileUpload) { window.DigagesFileUpload.finish(uploadControl); }
                    if ('add_note' === action) {
                        $drawer.removeClass('is-busy');
                        openDrawer(response.data.refundId);
                    } else {
                        window.setTimeout(function () { window.location.reload(); }, uploadControl ? 240 : 0);
                    }
                } else {
                    $drawer.removeClass('is-busy');
                    if (uploadControl && form) { $(form).find('[type="submit"]').prop('disabled', false); }
                    window.alert(response.data && response.data.message ? response.data.message : digagesRefundsAdmin.i18n.error);
                }
            }).fail(function (xhr, statusText) {
                if (uploadControl) { uploadControl._digagesRequest = null; }
                $drawer.removeClass('is-busy');
                if (uploadControl && form) { $(form).find('[type="submit"]').prop('disabled', false); }
                if ('abort' === statusText) { return; }
                if (uploadControl && window.DigagesFileUpload) { window.DigagesFileUpload.error(uploadControl, digagesRefundsAdmin.i18n.error); }
                var response = xhr.responseJSON;
                window.alert(response && response.data && response.data.message ? response.data.message : digagesRefundsAdmin.i18n.error);
            });
    }

    $(document).on('click', '.digages-refund-open', function (event) {
        if ($(event.target).is('a')) { return; }
        openDrawer($(this).data('refund-id'));
    });
    $(document).on('keydown', '.digages-refund-open', function (event) {
        if ('Enter' === event.key || ' ' === event.key) { event.preventDefault(); openDrawer($(this).data('refund-id')); }
    });
    $(document).on('click', '.digages-refund-close, #digages-refund-overlay', closeDrawer);
    $(document).on('keydown', function (event) { if ('Escape' === event.key && $drawer.hasClass('is-open')) { closeDrawer(); } });
    $(document).on('click', '.digages-refund-reveal', function () {
        var $button = $(this);
        var reveal = 'true' !== $button.attr('aria-pressed');
        $button.closest('.digages-refund-section').find('[data-raw]').each(function () {
            var $value = $(this);
            $value.text(reveal ? $value.attr('data-raw') : $value.attr('data-masked'));
        });
        $button.attr('aria-pressed', reveal ? 'true' : 'false').text(reveal ? digagesRefundsAdmin.i18n.hideDetails : digagesRefundsAdmin.i18n.revealDetails);
    });
    $(document).on('submit', '.digages-refund-action-form', function (event) {
        event.preventDefault();
        var action = $(this).data('action');
        if ('mark_sent' === action && !window.confirm(digagesRefundsAdmin.i18n.confirmSent)) { return; }
        submitAction(this, action);
    });
    $(document).on('click', '.digages-refund-quick-action', function () {
        var form = document.createElement('form');
        var id = document.createElement('input');
        id.name = 'refund_id'; id.value = $(this).data('refund-id'); form.appendChild(id);
        submitAction(form, $(this).data('action'));
    });
})(jQuery);
