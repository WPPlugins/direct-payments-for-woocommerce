
jQuery(document).ready(function ($) {
    // Never use the generic ajax_object: themes and other plugins can overwrite it.
    function paymentMethodsAjax() {
        const config = window.woodpPaymentMethodsAjax || window.digagesPopupAjax;
        if (!config || typeof config.ajaxurl !== 'string' || !config.ajaxurl.trim() || !config.nonce) return null;
        try {
            const endpoint = new URL(config.ajaxurl, window.location.href);
            if (!/^https?:$/.test(endpoint.protocol) || endpoint.origin !== window.location.origin || !/\/admin-ajax\.php$/.test(endpoint.pathname)) return null;
            return {ajaxurl:endpoint.href, nonce:config.nonce};
        } catch (_) { return null; }
    }
    let latestPopupRecords = {};
    let popupFeeRequest = null;
    let lastPopupFeeSelection = '';
    let recordsRequest = null;
    let recordsGeneration = 0;
    let recordsRequestKey = '';
    function recordsStatus(status) {
        $('#exampleModal').attr('data-woodp-records-status', status);
    }

    function syncOrderContext() {
        if (typeof window.digagesApplyOrderContext === "function") {
            window.digagesApplyOrderContext();
        }
    }

    function getPopupOrderId() {
        const contextId = window.digagesDirectPaymentContext && window.digagesDirectPaymentContext.orderId;
        const displayedId = $('.orderNumberDisplay').first().text().replace(/[^0-9]/g, '');
        return String(contextId || displayedId || '');
    }

    function getPopupOrderKey() {
        if (window.digagesOrderKey) return window.digagesOrderKey;
        if (window.digagesDirectPaymentContext && window.digagesDirectPaymentContext.orderKey) {
            return window.digagesDirectPaymentContext.orderKey;
        }
        try {
            return new URLSearchParams(window.location.search).get('key') || '';
        } catch (error) {
            return '';
        }
    }

    function getActivePopupRecord(records) {
        const $activeTab = $('#exampleModal #step1 #myTab .nav-linkt.active').first();
        const activeId = $activeTab.attr('id') || '';
        let list = [];
        let selectedId = '';

        if (activeId === 'tab-bank') {
            list = records.bankTransfers || [];
            selectedId = $('#bankTransferSelect').val();
        } else if (activeId === 'tab-mobile') {
            list = records.mobileMoney || [];
            selectedId = $('#mobileMoneySelect').val();
        } else if (activeId === 'tab-crypto') {
            list = records.cryptoMoney || [];
            selectedId = $('#cryptoMoneySelect').val();
        } else if (activeId.indexOf('tab-p2p-') === 0) {
            list = records.p2pPayments || [];
            const label = $activeTab.find('.tumaz_mob_tab_menu').clone().children().remove().end().text().trim().toLowerCase();
            return list.find(function (record) {
                return String(record.name || '').trim().toLowerCase() === label;
            }) || null;
        }

        return list.find(function (record) { return String(record.id) === String(selectedId); }) || list[0] || null;
    }

    function updatePopupOrderTotal(data) {
        const amountString = String(data.amount || '0');
        const amountNumber = parseFloat(amountString.replace(/,/g, ''));
        const context = window.digagesDirectPaymentContext || {};

        context.amount = amountString;
        if (data.currency) context.currency = data.currency;
        if (data.currencyCode) context.currencyCode = data.currencyCode;
        window.digagesDirectPaymentContext = context;

        if (typeof window.digagesApplyOrderContext === 'function') {
            window.digagesApplyOrderContext();
        } else if (!isNaN(amountNumber)) {
            $('.digages-woodp-order-amount').text(amountNumber.toLocaleString());
            $('.digages-woodp-order-amount-simplified, .digages-woodp-order-amount-simplifiedqq').text(amountString);
            if (data.currency) $('.digages-woodp-order-currency').text(data.currency);
        }

        if (data.formattedTotal) {
            const formattedAmountHtml = $(data.formattedTotal).first().html();
            if (formattedAmountHtml) {
                $('.woocommerce-checkout-review-order-table tr.order-total .woocommerce-Price-amount.amount').html(formattedAmountHtml);
            }
        }
        $(document).trigger('digages:popup-total-updated', [data]);
    }

    function syncActivePopupFee(records) {
        latestPopupRecords = records || latestPopupRecords;
        const orderId = getPopupOrderId();
        const record = getActivePopupRecord(latestPopupRecords);

        const ajaxConfig = paymentMethodsAjax();
        if (!orderId || !record || !record.recordId || !ajaxConfig) return;

        const selectionKey = orderId + ':' + record.recordId;
        if (selectionKey === lastPopupFeeSelection) return;
        lastPopupFeeSelection = selectionKey;

        if (popupFeeRequest && popupFeeRequest.abort) popupFeeRequest.abort();
        popupFeeRequest = $.ajax({
            url: ajaxConfig.ajaxurl,
            method: 'POST',
            data: {
                action: 'digages_woodp_select_popup_record',
                nonce: ajaxConfig.nonce,
                order_id: orderId,
                order_key: getPopupOrderKey(),
                record_id: record.recordId
            }
        }).done(function (response) {
            if (response && response.success && response.data) {
                updatePopupOrderTotal(response.data);
            } else if (selectionKey === lastPopupFeeSelection) {
                lastPopupFeeSelection = '';
            }
        }).fail(function (xhr, status) {
            if (status !== 'abort' && selectionKey === lastPopupFeeSelection) {
                lastPopupFeeSelection = '';
            }
        }).always(function () {
            popupFeeRequest = null;
        });
    }

    function removeEmptyQr(scope) {
        $(scope).find('.digages_woodp_qrcimgBox').each(function () {
            const $box = $(this);
            const src = String($box.find('.digages_woodp_qrcmyImg').first().attr('src') || '').trim();

            if (src) {
                return;
            }

            const $section = $box.parent();
            $section.find('.digages-qrcodepop').remove();
            $section.find('.digages-actdetailpop').hide();
            $section.find('.digages-detailspopshow').show();
            $box.remove();
        });
    }

    // Function to populate the select dropdown
    function populateSelect(id, data) {
        const $select = $(id);
        const records = Array.isArray(data) ? data : [];
        $select.empty(); // Clear previous options
        records.forEach((record) => {
            $select.append(new Option(record.name, record.id)); // Add new options
        });
    }

    // Function to populate the record container
    function populateRecords(id, data) {
        const $container = $(id);
        const records = Array.isArray(data) ? data : [];
        $container.empty(); // Clear previous records
        if (records.length > 0) {
            const firstRecord = records[0]; // Display the first record's details by default
            $container.html(firstRecord.details || '');
            removeEmptyQr($container);
            syncOrderContext();
        }
    }

    // Function to update record details when the select changes
    function showRecordDetails(selectId, containerId, data) {
        const records = Array.isArray(data) ? data : [];

        $(selectId).off('change.digages').on('change.digages', function () {
            const selectedId = $(this).val();
            const record = records.find(r => r.id == selectedId); // Find the selected record by ID
            $(containerId).html(record ? (record.details || '') : 'No details available');
            removeEmptyQr(containerId);
            syncOrderContext();
            syncActivePopupFee(latestPopupRecords);
        });
    }

    function applyCheckoutContextVisibility(records) {
        const $modal = $('#exampleModal');
        const availability = {
            bank: Array.isArray(records.bankTransfers) && records.bankTransfers.length > 0,
            mobile: Array.isArray(records.mobileMoney) && records.mobileMoney.length > 0,
            crypto: Array.isArray(records.cryptoMoney) && records.cryptoMoney.length > 0
        };
        const names = (records.p2pPayments || []).map(record => String(record.name || '').trim().toLowerCase());
        const $tabs = $modal.find('#step1 #myTab .nav-linkt');
        const eligible = $tabs.toArray().filter(tab => {
            const type = tab.id.replace('tab-', '');
            return type.indexOf('p2p-') === 0
                ? names.includes($(tab).text().trim().toLowerCase())
                : !!availability[type];
        });
        // A settings change while an older order page is open can yield records
        // for tabs that were never rendered. Keep the sidebar and show an error.
        if (!eligible.length) return false;
        $tabs.each(function () {
            const available = eligible.includes(this);
            $(this).closest('.digages-woodp-nav-linktbg').toggle(available);
            const pane = document.getElementById(this.getAttribute('aria-controls') || this.getAttribute('href')?.slice(1));
            if (pane && $modal[0]?.contains(pane)) $(pane).toggle(available);
        });
        // Do not use :visible: the legacy modal is intentionally hidden/offscreen
        // while the canonical payment view is mounted.
        const active = eligible.find(tab => tab.classList.contains('active')) || eligible[0];
        $tabs.removeClass('active').attr('aria-selected', 'false');
        $modal.find('#step1 #myTabContent .tab-pane').removeClass('show active').attr('aria-hidden', 'true');
        if (active) {
            $(active).addClass('active').attr('aria-selected', 'true');
            const pane = document.getElementById(active.getAttribute('aria-controls') || active.getAttribute('href')?.slice(1));
            if (pane && $modal[0]?.contains(pane)) $(pane).addClass('show active').attr('aria-hidden', 'false').show();
        }
        return eligible.length > 0;
    }

    // Function to fetch data and populate the relevant sections
    function fetchData() {
        if (!$('#exampleModal').length) return;
        const ajaxConfig = paymentMethodsAjax();
        if (!ajaxConfig) { recordsStatus('error'); console.error('WOODP: payment details AJAX endpoint is missing or invalid.'); return; }
        const payload = {
            action: 'digages_fetch_payment_methods',
            nonce: ajaxConfig.nonce,
            currency: window.digagesDirectPaymentContext?.currencyCode || window.loadersvg?.currency || '',
            payment_gateway: $('input[name="payment_method"]:checked').val() || window.digagesDirectPaymentContext?.paymentGateway || 'digages_direct_payments',
            record_id: window.digagesDirectPaymentContext?.selectedRecord || '',
            order_id: getPopupOrderId(),
            order_key: getPopupOrderKey()
        };
        const key = JSON.stringify(payload);
        // Initial page load and order-context-ready often overlap. Do not cancel
        // a valid request just to send the same data again.
        if (recordsRequest && key === recordsRequestKey) return;
        const generation = ++recordsGeneration;
        if (recordsRequest && recordsRequest.abort) recordsRequest.abort();
        recordsRequestKey = key;
        recordsStatus('loading');
        recordsRequest = $.ajax({
            timeout: 15000,
            dataType: 'json',
            url: ajaxConfig.ajaxurl,
            method: 'POST',
            data: payload,
            success: function (response) {
                if (generation !== recordsGeneration) return;
                if (response && response.success) {
                    const records = response.data || {};

                    const hasRecords = ['bankTransfers','mobileMoney','cryptoMoney','p2pPayments'].some(key => Array.isArray(records[key]) && records[key].length);
                    // Do not erase the server-rendered sidebar when the request has no usable records.
                    if (!hasRecords) { recordsStatus('empty'); return; }
                    window.bankTransfersData = records.bankTransfers || [];
                    window.mobileMoneyData = records.mobileMoney || [];
                    window.cryptoMoneyData = records.cryptoMoney || [];
                    window.p2pPaymentsData = records.p2pPayments || [];
                    const available = applyCheckoutContextVisibility(records);

                    // Populate and bind events for Bank Transfers
                    populateSelect('#bankTransferSelect', records.bankTransfers);
                    populateRecords('#bankTransferRecords', records.bankTransfers);
                    showRecordDetails('#bankTransferSelect', '#bankTransferRecords', records.bankTransfers);

                    // Populate and bind events for Mobile Money
                    populateSelect('#mobileMoneySelect', records.mobileMoney);
                    populateRecords('#mobileMoneyRecords', records.mobileMoney);
                    showRecordDetails('#mobileMoneySelect', '#mobileMoneyRecords', records.mobileMoney);

                    // Populate and bind events for Crypto
                    populateSelect('#cryptoMoneySelect', records.cryptoMoney);
                    populateRecords('#cryptoMoneyRecords', records.cryptoMoney);
                    showRecordDetails('#cryptoMoneySelect', '#cryptoMoneyRecords', records.cryptoMoney);

                    // Populate and bind events for P2P Payments
                    populateSelect('#p2pSelect', records.p2pPayments);
                    populateRecords('#p2pRecords', records.p2pPayments);
                    showRecordDetails('#p2pSelect', '#p2pRecords', records.p2pPayments);
                    syncActivePopupFee(records);
                    recordsStatus(available ? 'ready' : 'empty');
                } else recordsStatus('error');
            },
            error: function (xhr, status) {
                if (generation === recordsGeneration && status !== 'abort') recordsStatus('error');
            }
        }).always(function () { if (generation === recordsGeneration) recordsRequest = null; });
    }

    // Remove an empty inline QR block (for example, the P2P method) and then
    // fetch the dynamically rendered payment-method records.
    removeEmptyQr(document);

    // Fetch data on page load
    fetchData();

    $(document).on('digages:order-context-ready digages:retry-payment-methods', fetchData);

    // Refresh the popup data if the customer switches between a combined
    // Direct Payments option and a record shown as its own gateway.
    $(document.body).on('change', 'input[name="payment_method"]', fetchData);

    $(document).on('shown.bs.tab', '.nav-linkt', function () {
        syncActivePopupFee(latestPopupRecords);
    });
    $(document).on('click touchend', '.nav-linkt', function () {
        window.setTimeout(function () { syncActivePopupFee(latestPopupRecords); }, 0);
    });
    $('#exampleModal').on('shown.bs.modal', function () {
        syncActivePopupFee(latestPopupRecords);
    });

    // Handle screenshot upload
    $('#uploadScreenshot').on('click', function () {
        const file = $('#screenshotFile')[0].files[0];
        if (file) {
            // Add your logic to handle file upload here
            alert('Screenshot uploaded: ' + file.name);
            $('#screenshotModal').modal('hide');
        } else {
            alert(wp.i18n.__("Please select a screenshot file.", "direct-payments-for-woocommerce"));
        }
    });

    // Handle confirm buttons for various payment methods
    $('#confirmBankTransfer').on('click', function () {
        alert(wp.i18n.__("Bank Transfer Confirmed", "direct-payments-for-woocommerce"));
    });

    $('#confirmMobileMoney').on('click', function () {
        alert(wp.i18n.__("Mobile Money Confirmed", "direct-payments-for-woocommerce"));
    });

    $('#confirmP2P').on('click', function () {
        alert(wp.i18n.__("Peer-to-Peer Payment Confirmed", "direct-payments-for-woocommerce"));
    });

    
        // Update this event handler to send mail when the div is clicked
        $(document).on('click', '.sendmail', function(e) {
            e.preventDefault(); // Prevent default action
    
            let selectedMethodTitle = $('.nav-link.active').first().text().trim();
            let orderId = $('.orderNumberDisplay').text().trim();
            let selectedDetails = $('.tab-pane.active .record-container').html();
            let customerFullName = $('input[name="billing_full_name"]').val(); // Assuming this field exists
            let paymentDate = new Date().toISOString();
    
            // console.log('Collected data:', {
            //     selectedMethodTitle,
            //     orderId,
            //     selectedDetails,
            //     customerFullName,
            //     paymentDate
            // }); // For debugging
    
            const ajaxConfig = paymentMethodsAjax();
            if (!ajaxConfig) return;
            // Perform AJAX request to send the email
            $.ajax({
                url: ajaxConfig.ajaxurl,
                method: 'POST',
                data: {
                    action: 'send_payment_details_email',
                    nonce: ajaxConfig.nonce,
                    order_id: orderId,
                    payment_method: selectedMethodTitle,
                    payment_details: selectedDetails,
                    customer_name: customerFullName,
                    payment_date: paymentDate
                },
                success: function(response) {
                    //console.log('AJAX response:', response); // Debugging
                    if (response.success) {
                        alert(wp.i18n.__("Payment details sent successfully!", "direct-payments-for-woocommerce"));
                        // You can add more logic here if needed, like redirect or UI update
                    } else {
                        alert(wp.i18n.__("Failed to send payment details. Please try again.", "direct-payments-for-woocommerce"));
                    }
                },
                error: function(xhr, status, error) {
                    console.error('AJAX Error:', error);
                    alert(wp.i18n.__("An error occurred. Please try again later.", "direct-payments-for-woocommerce"));
                }
            });
        });
    
            
        
});
