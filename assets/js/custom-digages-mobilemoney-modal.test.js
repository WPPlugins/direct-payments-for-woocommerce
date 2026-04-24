jQuery(function ($) {
    /**
     * Function to populate a select dropdown with data
     */
// Declare in the global scope
window.populateSelect = function (id, data) {
    const $select = jQuery(id);
    $select.empty(); // Clear previous options to prevent duplication

    // Append options from the data records
    data.forEach((record) => {
        $select.append(new Option(record.name, record.id));
    });

    // Auto-select the first valid option
    if (data.length > 0) {
        $select.prop('selectedIndex', 0);
        $select.trigger('change');
    } else {
        $select.append(new Option('No options available', ''));
    }
};


    /**
     * Function to populate a container with records
     */
    function populateRecords(id, data) {
        const $container = $(id);
        $container.empty();
        if (data.length > 0) {
            const firstRecord = data[0];
            $container.append(`<p>${firstRecord.details}</p>`);
        }
    }

    /**
     * Function to update record details dynamically on dropdown change
     */
    function showRecordDetails(selectId, containerId, data) {
        $(selectId).on('change', function () {
            const selectedId = $(this).val();
            const selectedOption = data.find((r) => r.id == selectedId);
            $(containerId).html(`<p>${selectedOption ? selectedOption.details : 'No details available'}</p>`);
        });
    }

    /**
     * Function to fetch payment methods via AJAX
     */
    function fetchData(callback) {
        $.ajax({
            url: ajax_object.ajaxurl,
            method: 'POST',
            data: {
                action: 'digages_fetch_payment_methods',
                currency: loadersvg.currency,  // Send currency to PHP
                nonce: loadersvg.nonce,
            },
            success: function (response) {
                //console.log('Fetch data loaded now');
                if (response.success) {
                    const records = response.data; 
                     
                    // Populate bank transfer details 
                     // Store data globally
                    
                // Save data globally for Step 4
                window.bankTransfersData = records.bankTransfers;
                window.mobileMoneyData = records.mobileMoney;
                window.cryptoMoneyData = records.cryptoMoney;
                window.p2pPaymentsData = records.p2pPayments;


                    // Populate bank transfer details
                    populateSelect('#bankTransferSelect', records.bankTransfers);
                    populateRecords('#bankTransferRecords', records.bankTransfers);
                    showRecordDetails('#bankTransferSelect', '#bankTransferRecords', records.bankTransfers);

                    // Populate mobile money details
                    populateSelect('#mobileMoneySelect', records.mobileMoney);
                    populateRecords('#mobileMoneyRecords', records.mobileMoney);
                    showRecordDetails('#mobileMoneySelect', '#mobileMoneyRecords', records.mobileMoney);

                    // Populate crypto money details
                    populateSelect('#cryptoMoneySelect', records.cryptoMoney);
                    populateRecords('#cryptoMoneyRecords', records.cryptoMoney);
                    showRecordDetails('#cryptoMoneySelect', '#cryptoMoneyRecords', records.cryptoMoney);

                    // Populate P2P payment details
                    populateSelect('#p2pSelect', records.p2pPayments);
                    populateRecords('#p2pRecords', records.p2pPayments);
                    showRecordDetails('#p2pSelect', '#p2pRecords', records.p2pPayments);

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
