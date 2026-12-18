(function () {
    'use strict';

    var paymentDrawer = document.querySelector('.digages-pc-dashboard-detail');
    var drawerContent = paymentDrawer ? paymentDrawer.querySelector('.digages-pc-dashboard-detail__content') : null;
    var activeOrder = '';

    function recordTimelineEvent(workspace, eventType) {
        var config = window.digagesPaymentTimeline;
        if (!config || !config.ajaxUrl || !config.nonce || !workspace || !workspace.getAttribute('data-timeline-order')) { return; }
        var body = new FormData();
        body.append('action', 'digages_record_payment_timeline_event');
        body.append('nonce', config.nonce);
        body.append('order_id', workspace.getAttribute('data-timeline-order'));
        body.append('order_key', workspace.getAttribute('data-timeline-key') || '');
        body.append('event_type', eventType);
        window.fetch(config.ajaxUrl, { method: 'POST', credentials: 'same-origin', body: body }).catch(function () {});
    }

    function recordWorkspaceViewed(workspace) {
        if (!workspace || workspace.dataset.timelineViewed === '1') { return; }
        workspace.dataset.timelineViewed = '1';
        recordTimelineEvent(workspace, 'payment_details_viewed');
    }

    // Keep the fixed drawer outside transformed or clipped theme containers so
    // its backdrop always covers the complete browser viewport.
    if (paymentDrawer) {
        paymentDrawer.classList.add('digages-payment-center');
        if (paymentDrawer.parentNode !== document.body) {
            document.body.appendChild(paymentDrawer);
        }
    }

    function setDocumentScrollLocked(locked) {
        document.documentElement.classList.toggle('digages-pc-drawer-open', locked);
        document.body.classList.toggle('digages-pc-drawer-open', locked);
    }

    function closeDialog(dialog) {
        dialog.hidden = true;
        if (!paymentDrawer || paymentDrawer.hidden) {
            document.body.style.overflow = '';
        }
    }

    function updateSelectedRow(orderId) {
        document.querySelectorAll('.digages-pc-order-row[data-payment-order]').forEach(function (row) {
            row.classList.toggle('is-selected', String(orderId) === row.getAttribute('data-payment-order'));
        });
    }

    function openPaymentDrawer(orderId, url, updateHistory) {
        if (!paymentDrawer || !drawerContent) { return false; }
        var template = document.getElementById('digages-pc-order-template-' + orderId);
        if (!template) { return false; }

        drawerContent.replaceChildren(template.content.cloneNode(true));
        recordWorkspaceViewed(drawerContent.querySelector('.digages-pc-workspace'));
        activeOrder = String(orderId);
        paymentDrawer.hidden = false;
        paymentDrawer.setAttribute('aria-hidden', 'false');
        setDocumentScrollLocked(true);
        updateSelectedRow(activeOrder);

        if (updateHistory && window.history && window.history.pushState) {
            window.history.pushState({ digagesPaymentOrder: activeOrder }, '', url);
        }

        var closeButton = paymentDrawer.querySelector('.digages-pc-dashboard-detail__close');
        if (closeButton) { closeButton.focus(); }
        return true;
    }

    function closePaymentDrawer(updateHistory) {
        if (!paymentDrawer || paymentDrawer.hidden) { return; }
        var previousRow = document.querySelector('.digages-pc-order-row[data-payment-order="' + activeOrder + '"]');
        paymentDrawer.hidden = true;
        paymentDrawer.setAttribute('aria-hidden', 'true');
        setDocumentScrollLocked(false);
        document.body.style.overflow = '';
        updateSelectedRow('');
        activeOrder = '';
        if (drawerContent) { drawerContent.replaceChildren(); }

        if (updateHistory && window.history && window.history.pushState) {
            window.history.pushState({ digagesPaymentOrder: '' }, '', paymentDrawer.getAttribute('data-close-url'));
        }
        if (previousRow) { previousRow.focus(); }
    }

    document.addEventListener('click', function (event) {
        var orderRow = event.target.closest('.digages-pc-order-row[data-payment-order]');
        if (orderRow) {
            if (openPaymentDrawer(orderRow.getAttribute('data-payment-order'), orderRow.href, true)) {
                event.preventDefault();
            }
            return;
        }

        if (event.target.closest('[data-payment-drawer-close]')) {
            event.preventDefault();
            closePaymentDrawer(true);
            return;
        }

        var copy = event.target.closest('.digages-pc-copy');
        if (copy) {
            var value = copy.getAttribute('data-copy') || '';
            if (navigator.clipboard && navigator.clipboard.writeText) {
                navigator.clipboard.writeText(value).then(function () {
                    var original = copy.textContent;
                    copy.textContent = 'Copied';
                    recordTimelineEvent(copy.closest('.digages-pc-workspace'), 'account_number_copied');
                    window.setTimeout(function () { copy.textContent = original; }, 1200);
                });
            }
            return;
        }

        var open = event.target.closest('.digages-pc-contact-open');
        if (open) {
            var dialog = document.getElementById(open.getAttribute('data-contact-target'));
            if (dialog) {
                dialog.hidden = false;
                document.body.style.overflow = 'hidden';
                var textarea = dialog.querySelector('textarea');
                if (textarea) { textarea.focus(); }
            }
            return;
        }

        if (event.target.closest('[data-contact-close]')) {
            closeDialog(event.target.closest('.digages-pc-contact-dialog'));
        }
    });

    document.addEventListener('change', function (event) {
        if (!event.target.matches('.digages-pc-replace input, .digages-pc-proof-upload input')) { return; }
        var label = event.target.closest('label');
        var target = label.querySelector('span:last-child') || label.querySelector('b');
        if (target && event.target.files && event.target.files[0]) { target.textContent = event.target.files[0].name; }
    });

    document.addEventListener('submit', function (event) {
        var form = event.target.closest('.digages-pc-payment-form, .digages-pc-form');
        if (!form) { return; }
        var input = form.querySelector('[data-digages-file-upload] input[type="file"]');
        if (!input || !input.files || !input.files[0] || !window.DigagesFileUpload) { return; }

        event.preventDefault();
        var control = input.closest('[data-digages-file-upload]');
        var submit = form.querySelector('[type="submit"]');
        var xhr = new XMLHttpRequest();
        var formData = new FormData(form);
        control._digagesRequest = xhr;
        if (submit) { submit.disabled = true; }
        window.DigagesFileUpload.begin(control);
        xhr.open('POST', form.action || window.location.href, true);
        xhr.upload.onprogress = function (progressEvent) {
            if (progressEvent.lengthComputable) {
                window.DigagesFileUpload.progress(control, (progressEvent.loaded / progressEvent.total) * 100);
            }
        };
        xhr.onload = function () {
            control._digagesRequest = null;
            if (xhr.status >= 200 && xhr.status < 400) {
                window.DigagesFileUpload.finish(control);
                window.setTimeout(function () { window.location.href = xhr.responseURL || window.location.href; }, 260);
            } else {
                if (submit) { submit.disabled = false; }
                window.DigagesFileUpload.error(control, 'The file could not be uploaded. Please try again.');
            }
        };
        xhr.onerror = function () {
            control._digagesRequest = null;
            if (submit) { submit.disabled = false; }
            window.DigagesFileUpload.error(control, 'The file could not be uploaded. Please check your connection.');
        };
        xhr.onabort = function () {
            control._digagesRequest = null;
            if (submit) { submit.disabled = false; }
        };
        xhr.send(formData);
    });

    document.addEventListener('keydown', function (event) {
        if ('Escape' !== event.key) { return; }
        var dialog = document.querySelector('.digages-pc-contact-dialog:not([hidden])');
        if (dialog) { closeDialog(dialog); return; }
        closePaymentDrawer(true);
    });

    window.addEventListener('popstate', function (event) {
        var orderId = event.state && event.state.digagesPaymentOrder;
        if (orderId) {
            openPaymentDrawer(orderId, window.location.href, false);
        } else {
            closePaymentDrawer(false);
        }
    });

    if (paymentDrawer) {
        var initialOrder = paymentDrawer.getAttribute('data-initial-order');
        if (initialOrder && openPaymentDrawer(initialOrder, window.location.href, false) && window.history && window.history.replaceState) {
            window.history.replaceState({ digagesPaymentOrder: initialOrder }, '', window.location.href);
        } else if (window.history && window.history.replaceState) {
            window.history.replaceState({ digagesPaymentOrder: '' }, '', window.location.href);
        }
    }

    document.querySelectorAll('.digages-pc-workspace').forEach(recordWorkspaceViewed);
}());
