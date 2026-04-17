jQuery(function ($) {
    let orderCreated = false;
    let isSubmittingOrder = false;
    let createdOrderId = null; // Store the order ID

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
        $select.append(new Option('No options available', ''));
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
        const modalAjaxObject = window.ajax_object || {};
        const requestNonce = (window.loadersvg && loadersvg.nonce) || modalAjaxObject.nonce || '';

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

    

    /**
     * Function to display the modal after fetching data
     */
         function showModal(orderId) {
                fetchData(function () {
                    // Save current scroll position
                    const scrollY = window.scrollY;
                    
                    $('#exampleModal').show();
                    $('.orderNumberDisplay').text(orderId);
                    
                    $('body').css({
                        'position': 'fixed',
                        'top': `-${scrollY}px`,
                        'width': '100%',
                        'overflow': 'hidden'
                    });
                });
            }
    

    /**
     * Logic for handling order creation and displaying the modal
     */
    $(document.body).on('click', '#place_order', function (e) {
        if ($('input[name="payment_method"]:checked').val() === 'digages_direct_payments' && !orderCreated && !isSubmittingOrder) {
            e.preventDefault();
            e.stopImmediatePropagation();

            isSubmittingOrder = true;
            showLoading();

            digagesaddzindex();
            $.ajax({
                type: 'POST',
                url: wc_checkout_params.checkout_url,
                data: $('form.checkout').serialize() + '&order_status=wc-checkout-draft',
                dataType: 'json',
                success: function (result) {
                    if (result.result === 'success') {
                        createdOrderId = result.order_id; // Capture the created order ID 

                    // Get the form data for the billing details
                    var billingFirstName = $('input[name="billing_first_name"]').val();
                    var billingLastName = $('input[name="billing_last_name"]').val();
                    var billingEmail = $('input[name="billing_email"]').val();

                    // Update the placeholders with the billing details
                    $('.tumaz_displayFirstName').text(billingFirstName);
                    $('.tumaz_displayLastName').text(billingLastName);
                    $('.tumaz_displayEmail').text(billingEmail); 

                        $('.orderNumberDisplay').text(createdOrderId); // Update the HTML with the order ID
                        

                        orderCreated = true;
                        hideLoading();
                        showModal(createdOrderId); // Call showModal with the order ID
                    } else {
                        isSubmittingOrder = false;
                        hideLoading();
                        if (result.messages) {
                            $(".woocommerce-error, .woocommerce-message").remove();
                            $('form.checkout').prepend(result.messages);
                        }
                        $('form.checkout').removeClass('processing').unblock();
                        $('form.checkout')
                            .find('.input-text, select, input:checkbox')
                            .trigger('validate')
                            .blur();
                        $(document.body).trigger('checkout_error');
                    }
                },
                error: function (xhr, status, error) {
                    isSubmittingOrder = false;
                    hideLoading();
                    $('form.checkout').removeClass('processing').unblock();
                    $(document.body).trigger('checkout_error');
                },
            });
        }
    });

    function showLoading() {
        $('body').append('<div id="loading-overlay" style="position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(255,255,255,0.8); display: flex; justify-content: center; align-items: center; z-index: 9999;"><div><img src="' + loadersvg.svgPath + '" width="30px" height="30px" /></div></div>');
    }

    function hideLoading() {
        $('#loading-overlay').remove();
    }
    

    function digagesaddzindex()
    { 
                $('#hw-footer').attr('style', 'z-index:-10 !important;'); 
                $('hw-header').attr('style', 'z-index:-10 !important;');
                $('header[class*="hw-bar"]').attr('style', 'z-index:-10 !important;');  
    }
});
