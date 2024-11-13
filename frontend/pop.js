jQuery(document).ready(function($) { 

    function digagespoppay() {
        
       
        jQuery(document).ready(function ($) {
    
            let selectedMethod = '';
            let selectedOption = null;
            let uploadedFile = null;
            let createdOrderId = null; // Declare it here to be accessible globally
        
            function populateSelect(id, data) {
                const $select = $(id);
                $select.empty();  // Clear previous options to prevent duplication
        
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
            }
        
            function populateRecords(id, data) {
                const $container = $(id);
                $container.empty();
                if (data.length > 0) {
                    const firstRecord = data[0];
                    $container.append(`<p>${firstRecord.details}</p>`);
                }
            }
        
            function showRecordDetails(selectId, containerId, data) {
                $(selectId).on('change', function () {
                    const selectedId = $(this).val();
                    selectedOption = data.find(r => r.id == selectedId);
                    $(containerId).html(`<p>${selectedOption ? selectedOption.details : 'No details available'}</p>`);
                });
            }
        
            function fetchData() {
                $.ajax({
                    url: ajax_object.ajaxurl,
                    method: 'POST',
                    data: {
                        action: 'digages_fetch_payment_methods',
                        nonce: ajax_object.nonce
                    },
                    success: function(response) {
                        if (response.success) {
                            const records = response.data;
        
                            // Store data in global variables
                            window.bankTransfersData = records.bankTransfers;
                            window.mobileMoneyData = records.mobileMoney;
                            window.p2pPaymentsData = records.p2pPayments;
        
                            populateSelect('#bankTransferSelect', records.bankTransfers);
                            populateRecords('#bankTransferRecords', records.bankTransfers);
                            showRecordDetails('#bankTransferSelect', '#bankTransferRecords', records.bankTransfers);
        
                            populateSelect('#mobileMoneySelect', records.mobileMoney);
                            populateRecords('#mobileMoneyRecords', records.mobileMoney);
                            showRecordDetails('#mobileMoneySelect', '#mobileMoneyRecords', records.mobileMoney);
        
                            populateSelect('#p2pSelect', records.p2pPayments);
                            populateRecords('#p2pRecords', records.p2pPayments);
                            showRecordDetails('#p2pSelect', '#p2pRecords', records.p2pPayments);
                            
                            // Initially populate the change selection dropdown with bank transfers
                            populateSelect('#changeSelectionSelect', records.bankTransfers);
                        } else {
                        }
                    },
                    error: function(xhr, status, error) {
                    }
                });
            }
        
            // Call fetchData to populate the options when the page loads
            fetchData();
        
            // dfdsd
            $(document).ready(function() {
              // Check screen width before handling the click events
              $(".btnx").click(function() {
                if (window.matchMedia("(max-width: 767px)").matches) {
                  // For mobile view, hide .allbtn and show .allclass
                  $(".allbtn").hide();
                  $(".allclass").removeClass("hidden").addClass("show");
                } else {
                }
              });
        
              // Hide .allclass when .goback is clicked, show .allbtn again
              $(".goback").click(function() {
                $(".allclass").removeClass("show").addClass("hidden");
                $(".allbtn").show();
              });
              
            });
        
            // dsjdbjb
            

             
            jQuery(document).ready(function ($) {
                $('.digages_add-order-to-cart-button').on('click', function (e) {
                    e.preventDefault();
            
                    if (confirm("Do you want to cancel this payment?")) {
                        var nonce = $(this).data('nonce');
                        var orderId = $('.orderNumberDisplay').first().text().trim();
                        var currentUrl = window.location.href;
            
                        $.ajax({
                            url: ajax_object.ajaxurl,
                            type: 'POST',
                            data: {
                                action: 'digages_add_order_to_cart',
                                nonce: nonce,
                                order_id: orderId,
                                return_url: currentUrl
                            },
                            success: function (response) {
                                if (response.success) {
                                    // Redirect to our virtual page
                                    window.location.href = ajax_object.site_url + '/digages-order-canceledl';
                                } else {
                                    $('#order-cart-message').text(response.data || 'Error adding products to cart.');
                                }
                            },
                            error: function () {
                                $('#order-cart-message').text('An error occurred while adding products to the cart.');
                            }
                        });
                    } else {
                        console.log("User canceled the action.");
                    }
                });
            });


            $('.nav-linkt').on('click', function() {
                selectedMethod = $(this).text().trim();
            // Update the HTML element with id "output" to display the selected method
            $('.mobhedtumaz').text(selectedMethod); 
            
            });
        
        
        $('#nextToStep2').on('click', function() {
            let selectedMethod = $('.nav-linkt.active').attr('id');  // Get the active tab's ID
            let selectedValue = '';
         
        
            // Handle the selected payment method
            if (selectedMethod.startsWith('tab-bank')) {
                let btDetails = $('.tab-pane.active .bankt').html();  // Fetch P2P details from the active tab
                selectedValue = btDetails ? 'Bank transfer Payment Selected' : '';  // Ensure it's not empty 
        
                selectedValue = $('#bankTransferSelect').val();
            } else if (selectedMethod.startsWith('tab-mobile')) {
                
                let mmDetails = $('.tab-pane.active .bankt').html();  // Fetch P2P details from the active tab
                selectedValue = mmDetails ? 'Mobile Money Payment Selected' : '';  // Ensure it's not empty
        
                selectedValue = $('#mobileMoneySelect').val(); 
            } else if (selectedMethod.startsWith('tab-p2p')) {
                // No dropdown for P2P, so fetch details directly from the P2P content section
                let p2pDetails = $('.tab-pane.active .rec').html();  // Fetch P2P details from the active tab
                let p2pName = $('.tab-pane.active .rec1n').html();  // Fetch P2P details from the active tab
                let p2pType = $('.tab-pane.active .rec2t').html();  // Fetch P2P details from the active tab
                let p2pId = $('.tab-pane.active .rec3i').html();  // Fetch P2P details from the active tab
                let p2pAccount = $('.tab-pane.active .rec4a').html();  // Fetch P2P details from the active tab
                selectedValue = p2pDetails ? 'P2P Payment Selected' : '';  // Ensure it's not empty 
                $('.tumazp2pname').text(p2pName);
                $('.tumazp2ptype').text(p2pType);
                $('.tumazp2pid').text(p2pId);
                $('.tumazp2paccount').text(p2pAccount); 
        
            } else { 
                selectedValue = '';
            }
        
            // Check if a valid payment method has been selected
            if (selectedValue && selectedValue !== '') { 
        
                // Update the payment method title
        
            // Handle the selected payment method
            if (selectedMethod.startsWith('tab-bank')) {
                // Use the hidden select to get the selected bank details
                let bankName = $('#bankTransferSelect option:selected').text();  // Fetch the selected bank name from the hidden select
                let accountNumber = $('.numb').text().trim();  // Get account number from the DOM
                let accountName = $('.accntnamv').text().trim();  // Get account name from the DOM
                let orderId = $('.orderNumberDisplay').first().text().trim();  // Get order ID 
                
                $('.tumazbankname').text(bankName);
                $('.tumazbanknumber').text(accountNumber);
                $('.tumazbankaccount').text(accountName);
        
                // Check if all bank details are available
                
                
            }
        
        
            
            // Handle the selected payment method
            if (selectedMethod.startsWith('tab-mobile')) {
                // Use the hidden select to get the selected bank details
                let bankName = $('#mobileMoneySelect option:selected').text();  // Fetch the selected bank name from the hidden select
                let phoneNumber = $('.ssns').text().trim();  // Get account number from the DOM
                let accountName = $('.accntnam').text().trim();  // Get account name from the DOM
                let orderId = $('.orderNumberDisplay').first().text().trim();  // Get order ID
         
                $('.tumazmobname').text(bankName);
                $('.tumazmobnumber').text(phoneNumber);
                $('.tumazmobaccount').text(accountName);
                
        
                // Check if all bank details are available
                
            }
        
                // Update the payment method title
                  
            let selectedMethodTitle = $('.nav-linkt.active').first().text().trim();
            
                let paymentMethodTitle = selectedMethodTitle;
                let orderId = $('.orderNumberDisplay').first().text().trim();
        
                $('#step1').hide();
                $('#step2').show();
            } else {
                alert('Please select a payment option.');
            }
        });
        
         
        
            // Function to handle "Change" button click for all payment methods
            function handleChangeButtonClick(paymentMethod) {
                $('#step1').hide();  // Hide Step 1
                $('#step4').show();  // Show Step 4 for changing selection
                
                // Update the select dropdown in Step 4 based on the payment method
                switch(paymentMethod) {
                    case 'bank':
                        populateSelect('#changeSelectionSelect', window.bankTransfersData);
                        break;
                    case 'mobile':
                        populateSelect('#changeSelectionSelect', window.mobileMoneyData);
                        break;
                    case 'p2p':
                        populateSelect('#changeSelectionSelect', window.p2pPaymentsData);
                        break;
                }
            }
        
            // Handle the "Change" button click for Bank Transfer
            $(document).on('click', '.changeSelection', function() {
                handleChangeButtonClick('bank');
            });
        
            
        
            // Handle the "Change" button click for Mobile Money
            $(document).on('click', '.mobmonchangeSelection', function() {
                handleChangeButtonClick('mobile');
            });
        
            // Handle the "Change" button click for P2P
            $(document).on('click', '.p2pchangeSelection', function() {
                handleChangeButtonClick('p2p');
            });
        
            // Handle the "Proceed" button click (go back to Step 1 with updated selection)
            $('#proceedToStep1').on('click', function() {
                const selectedValue = $('#changeSelectionSelect').val();
                const selectedText = $('#changeSelectionSelect option:selected').text();
        
                // Determine which payment method is active
                let activeMethod = $('.nav-linkt.active').attr('id');
                
                // Update the appropriate select dropdown in Step 1
                switch(activeMethod) {
                    case 'tab-bank':
                        $('#bankTransferSelect').val(selectedValue).trigger('change');
                        break;
                    case 'tab-mobile':
                        $('#mobileMoneySelect').val(selectedValue).trigger('change');
                        break;
                    case 'tab-p2p':
                        $('#p2pSelect').val(selectedValue).trigger('change');
                        break;
                }
        
                $('#step4').hide();  // Hide Step 4
                $('#step1').show();  // Show Step 1 again
            });
        
            $('#backToStep1').on('click', function() {
                $('#step2').hide();
                $('#step1').show();
            });
        
            $('#screenshotFile').on('change', function(e) {
                uploadedFile = e.target.files[0];
                if (uploadedFile) {
                    var reader = new FileReader();
                    reader.onload = function(e) {
                        $('#previewImage').attr('src', e.target.result);
                        $('#imagePreview').show();
                    }
                    reader.readAsDataURL(uploadedFile);
                }
            });
        
        
        
            $('#nextToStep3').on('click', function() {
                
                let countdown = 5; // Initialize countdown value
                
                // Create a countdown function
                const countdownInterval = setInterval(function() {
                    
                    // Update countdown UI element (optional)
                    $('.digages_countdownDisplay').text(countdown); // Assuming you have an element to display the countdown
            
                    // Decrease countdown value
                    countdown--;
            
                    // Check if countdown has reached 0
                    if (countdown < 1) {
                        clearInterval(countdownInterval); // Clear the interval
                        // Proceed to the next step (e.g., change to the next step)
                       }
                }, 1000); // Update every second
            
                
            if ($('#screenshotFile').val() === '') {
                $('#file-upload-error').text('Please select a file to upload');
                return false;
            } else {
                $('#file-upload-error').text('');
            }
            // Fetch order ID and payment method title
            let orderId = $('.orderNumberDisplay').first().text().trim();
            let selectedMethodTitle = $('.nav-linkt.active').first().text().trim();
            let uploadedFile = $('#screenshotFile')[0].files[0]; 
            let screenshotFilename = uploadedFile ? uploadedFile.name : null;
        
            // Existing logic: Upload screenshot and update payment method
            let formData = new FormData();
            formData.append('action', 'digages_upload_screenshot');
            formData.append('order_id', orderId);
            formData.append('payment_method_title', selectedMethodTitle);
            formData.append('status', 'on-hold');
            formData.append('nonce', ajax_object.nonce); // Add the nonce here
            if (uploadedFile) {
                formData.append('screenshot', uploadedFile);
            }
         
        
            $.ajax({
                url: ajax_object.ajaxurl,
                method: 'POST',
                data: formData,
                processData: false,
                contentType: false,
                success: function(response) {
                    if (response.success) { 
                        // $('#confirmationDetails').html(`
                        //     <h2>Confirmation</h2>
                        //     <p>Selected Payment Method: ${selectedMethodTitle}</p>
                        //     <p>Screenshot: ${uploadedFile ? uploadedFile.name : 'No screenshot uploaded'}</p>
                        // `);
                        
                        setTimeout(() => {
                            window.location.href = response.data.redirect; // Redirect to the homepage
                            }, 5000); 
                    } else {
                    }
                },
                error: function(xhr, status, error) {
                }
            });
         
            
            //update status 
            // Fetch order ID 
        
            // Send AJAX request to update order status
            $.ajax({
                url: ajax_object.ajaxurl,
                method: 'POST',
                data: {
                    action: 'digages_update_order_status',
                    order_id: orderId,
                    status: 'on-hold'
                },
                success: function(response) {
                    if (response.success) {
                    } else {
                    }
                },
                error: function(xhr, status, error) {
                }
            }); 


           
        
        
            // Additional logic: Send P2P details via email if the selected method is a P2P payment
            if ($('.nav-linkt.active').attr('id').startsWith('tab-p2p')) {  // Check if active tab ID starts with 'tab-p2p'
                let p2pDetails = $('.tab-pane.active .rec').html();  // Get P2P payment details
                let p2pName = $('.tab-pane.active .rec1n').html();  // Fetch P2P details from the active tab
                let p2pType = $('.tab-pane.active .rec2t').html();  // Fetch P2P details from the active tab
                let p2pId = $('.tab-pane.active .rec3i').html();  // Fetch P2P details from the active tab
                let p2pAccount = $('.tab-pane.active .rec4a').html();  // Fetch P2P details from the active tab
                let custp2pDetails = $('.tab-pane.active .custp2p').html();  // Get P2P payment details 
                let userEmail = $('.tumaz_displayEmail').first().text().trim();  // Get user email
                let dtumamount = digagesData.dtumamount;  // Get total amount
                
                            
        
                // Ensure p2pDetails is not empty
                if (p2pDetails) {
                    
                    // Send P2P details via AJAX to the server for emailing
                    let emailFormData = {
                        action: 'digages_send_p2p_confirmation',  // Action that handles the email
                        order_id: orderId,  // Use the correct Order ID
                        user_email: userEmail,
                        p2p_details: p2pDetails,  // Include the P2P details
                        p2p_cusdetails: custp2pDetails,
                        screenshot_filename: screenshotFilename, // Add the screenshot filename
                        dtum_amount: dtumamount, // total amount
                        nonce: ajax_object.nonce // Include the nonce here
                    };
        
                // Send p2p details for session
                // Check if all bank details are available 
                    // Send details to PHP via AJAX
                    
                // Send p2p details for session ends
            
                    $.ajax({
                        url: ajax_object.ajaxurl,  // WordPress AJAX URL
                        method: 'POST',
                        data: emailFormData,
                        success: function(response) {
                            if (response.success) {
                            } else {
                            }
                        },
                        error: function(xhr, status, error) {
                        }
                    });
                } else {
                }
            }
        
         
        
            $.ajax({
                url: ajax_object.ajaxurl,
                method: 'POST',
                data: {
                    action: 'digages_resend_order_email', // Action for resending email
                    order_id: orderId, // Pass the order ID
                    nonce: ajax_object.nonce // Pass the nonce for security
                },
                success: function(response) {
                    if (response.success) {
                    } else {
                    }
                },
                error: function(xhr, status, error) {
                }
            });
        
         
            // Additional logic: Send P2P details via email if the selected method is a P2P payment
            if ($('.nav-linkt.active').attr('id').startsWith('tab-bank')) {  // Check if active tab ID starts with 'tab-p2p'
                let btDetails = $('.tab-pane.active .bankt').html();  // Get P2P payment details
                let custbtDetails = $('.tab-pane.active .custbankt').html();  // Get P2P payment details
                let userEmail = $('.tumaz_displayEmail').first().text().trim();  // Get user email
        let dtumamount = digagesData.dtumamount;  // Get total amount  
        
                // Ensure p2pDetails is not empty
                if (btDetails) {
        
                    // Send P2P details via AJAX to the server for emailing
                    let emailFormData = {
                        action: 'digages_send_p2p_confirmation',  // Action that handles the email
                        order_id: orderId,  // Use the correct Order ID
                        user_email: userEmail,
                        p2p_details: btDetails,  // Include the P2P details
                        p2p_cusdetails: custbtDetails,
                        screenshot_filename: screenshotFilename, // Add the screenshot filename
                        dtum_amount: dtumamount, // total amount
                        nonce: ajax_object.nonce // Include the nonce here
                    };
        
                    $.ajax({
                        url: ajax_object.ajaxurl,  // WordPress AJAX URL
                        method: 'POST',
                        data: emailFormData,
                        success: function(response) {
                            if (response.success) {
                            } else {
                            }
                        },
                        error: function(xhr, status, error) {
                        }
                    });
                } else {
                }
            }
        
        
            
            // Additional logic: Send Mobile money details via email if the selected method is a P2P payment
            if ($('.nav-linkt.active').attr('id').startsWith('tab-mobile')) {  // Check if active tab ID starts with 'tab-p2p'
                let mmDetails = $('.tab-pane.active .mmt').html();  // Get P2P payment details
                let custmmDetails = $('.tab-pane.active .custmmt').html();  // Get P2P payment details
                let userEmail = $('.tumaz_displayEmail').first().text().trim();  // Get user email
        let dtumamount = digagesData.dtumamount;  // Get total amount  
        
                // Ensure p2pDetails is not empty
                if (mmDetails) {
        
                    // Send P2P details via AJAX to the server for emailing
                    let emailFormData = {
                        action: 'digages_send_p2p_confirmation',  // Action that handles the email
                        order_id: orderId,  // Use the correct Order ID
                        user_email: userEmail,
                        p2p_details: mmDetails,  // Include the P2P details
                        p2p_cusdetails: custmmDetails,
                        screenshot_filename: screenshotFilename, // Add the screenshot filename
                        dtum_amount: dtumamount, // total amount
                        nonce: ajax_object.nonce // Include the nonce here
                    };
        
                    $.ajax({
                        url: ajax_object.ajaxurl,  // WordPress AJAX URL
                        method: 'POST',
                        data: emailFormData,
                        success: function(response) {
                            if (response.success) {
                            } else {
                            }
                        },
                        error: function(xhr, status, error) {
                        }
                    });
                } else {
                }
            }
        
            $('#step2').hide();
            $('#step3').show();
        });
        
        
            // Custom button for file input
            $('#customButton').on('click', function() {
                $('#screenshotFile').click();
            });






            
        });
        
    }

    
        // Call a function that does something
        digagespoppay();


   // Function to trigger click and run main function
   function triggerClickAndRun() {
    $('.your-button-class').trigger('click');
    digagespoppay();
    
}
 

// Set timeout for 3 seconds, then trigger click and run main function
setTimeout(triggerClickAndRun, 3000); 

});


