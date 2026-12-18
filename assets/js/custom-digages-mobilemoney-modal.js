jQuery(function ($) {
    function syncOrderContext() {
        if (typeof window.digagesApplyOrderContext === 'function') {
            window.digagesApplyOrderContext();
        }
    }

    /**
     * Function to populate a select dropdown with data
     */
// Declare in the global scope
window.populateSelect = function (id, data) {
    const $select = jQuery(id);
    const records = Array.isArray(data) ? data : [];
    $select.empty(); // Clear previous options to prevent duplication

    // Append options from the data records
    records.forEach((record) => {
        $select.append(new Option(record.name, record.id));
    });

    // Auto-select the first valid option
    if (records.length > 0) {
        $select.prop('selectedIndex', 0);
        $select.trigger('change');
    } else {
        $select.append(new Option(wp.i18n.__("No options available", "direct-payments-for-woocommerce"), ''));
    }
};


    /**
     * Function to populate a container with records
     */
    function populateRecords(id, data) {
        const $container = $(id);
        const records = Array.isArray(data) ? data : [];
        $container.empty();
        if (records.length > 0) {
            const firstRecord = records[0];
            $container.html(firstRecord.details || '');
            syncOrderContext();
        }
    }

    /**
     * Function to update record details dynamically on dropdown change
     */
    function showRecordDetails(selectId, containerId, data) {
        const records = Array.isArray(data) ? data : [];

        $(selectId).off('change.digages').on('change.digages', function () {
            const selectedId = $(this).val();
            const selectedOption = records.find((r) => r.id == selectedId);
            $(containerId).html(selectedOption ? (selectedOption.details || '') : 'No details available');
            syncOrderContext();
        });
    }

    /**
     * Function to fetch payment methods via AJAX
     */
    function fetchData(callback) {
        const modalAjaxObject = window.woodpPaymentMethodsAjax || window.digagesPopupAjax || {};
        if (!modalAjaxObject.ajaxurl || !modalAjaxObject.nonce) return;
        const requestNonce = modalAjaxObject.nonce;

        $.ajax({
            url: modalAjaxObject.ajaxurl,
            method: 'POST',
            data: {
                action: 'digages_fetch_payment_methods',
                currency: (window.loadersvg && loadersvg.currency) || '',  // Send currency to PHP
                nonce: requestNonce,
            },
            success: function (response) {
                //console.log('Fetch data loaded now');
                if (response.success) {
                    const records = response.data || {};
                    const bankTransfers = Array.isArray(records.bankTransfers) ? records.bankTransfers : [];
                    const mobileMoney = Array.isArray(records.mobileMoney) ? records.mobileMoney : [];
                    const cryptoMoney = Array.isArray(records.cryptoMoney) ? records.cryptoMoney : [];
                    const p2pPayments = Array.isArray(records.p2pPayments) ? records.p2pPayments : [];
                     
                    // Populate bank transfer details 
                     // Store data globally
                    
                // Save data globally for Step 4
                window.bankTransfersData = bankTransfers;
                window.mobileMoneyData = mobileMoney;
                window.cryptoMoneyData = cryptoMoney;
                window.p2pPaymentsData = p2pPayments;


                    // Populate bank transfer details
                    populateSelect('#bankTransferSelect', bankTransfers);
                    populateRecords('#bankTransferRecords', bankTransfers);
                    showRecordDetails('#bankTransferSelect', '#bankTransferRecords', bankTransfers);

                    // Populate mobile money details
                    populateSelect('#mobileMoneySelect', mobileMoney);
                    populateRecords('#mobileMoneyRecords', mobileMoney);
                    showRecordDetails('#mobileMoneySelect', '#mobileMoneyRecords', mobileMoney);

                    // Populate crypto money details
                    populateSelect('#cryptoMoneySelect', cryptoMoney);
                    populateRecords('#cryptoMoneyRecords', cryptoMoney);
                    showRecordDetails('#cryptoMoneySelect', '#cryptoMoneyRecords', cryptoMoney);

                    // Populate P2P payment details
                    populateSelect('#p2pSelect', p2pPayments);
                    populateRecords('#p2pRecords', p2pPayments);
                    showRecordDetails('#p2pSelect', '#p2pRecords', p2pPayments);

                    // Call the callback function after data is fully loaded
                    if (typeof callback === 'function') {
                        callback();
                    }
                }
            },
            error: function (xhr, status, error) {
                console.error('AJAX Error:', error, xhr.responseText);
            },
        });
    }

});
