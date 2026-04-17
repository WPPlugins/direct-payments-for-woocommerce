jQuery(document).ready(function($) { 

    function digagespoppay() {
        if (window.digagesPopupHandlersInitialized) {
            return;
        }

        window.digagesPopupHandlersInitialized = true;
        
       
        jQuery(document).ready(function ($) {
    

            
    //   document.addEventListener('DOMContentLoaded', function () {
    //     const container = document.querySelector('.tumaz-direct-container');
    //     const contentZIndex = parseInt(window.getComputedStyle(document.querySelector('#Content')).zIndex, 10) || 0;
    //     const newZIndex = contentZIndex + 1;
    
    //     if (container) {
    //         // Apply new z-index to all children of .tumaz-direct-container
    //         container.querySelectorAll('*').forEach((element) => {
    //             element.style.zIndex = newZIndex;
    //             element.style.position = 'relative'; // Ensure positioning for z-index to work
    //         });
    //     }
    // });


            let selectedMethod = '';
            let selectedOption = null;
            let uploadedFile = null;
            let createdOrderId = null; // Declare it here to be accessible globally 
            // Define a global variable
            let redirectUrl = '';

            function getActiveTabLink() {
                let $active = $('.nav-linkt.active').first();

                if (!$active.length) {
                    const $activePane = $('.tab-pane.show.active, .tab-pane.active').first();
                    if ($activePane.length) {
                        const paneId = $activePane.attr('id');
                        if (paneId) {
                            $active = $('.nav-linkt[href="#' + paneId + '"]').first();
                        }
                    }
                }

                return $active;
            }

            function getActiveMethodId() {
                return getActiveTabLink().attr('id') || '';
            }

            function syncOrderContext() {
                if (typeof window.digagesApplyOrderContext === 'function') {
                    window.digagesApplyOrderContext();
                }
            }

            function shouldSwitchToMobileDetails() {
                return window.matchMedia('(max-width: 767px)').matches;
            }

            function showMobileDetailsPanel() {
                $('.allbtn').css({
                    display: 'none',
                    visibility: 'hidden'
                }).attr('aria-hidden', 'true');

                $('.allclass').removeClass('hidden digagageshidden').addClass('show').css({
                    display: 'block',
                    visibility: 'visible'
                }).attr('aria-hidden', 'false');
            }

            function getSelectorFromHref(href) {
                if (!href || href.charAt(0) !== '#') {
                    return '';
                }

                if (window.CSS && typeof window.CSS.escape === 'function') {
                    return '#' + window.CSS.escape(href.slice(1));
                }

                return href.replace(/([ !"#$%&'()*+,./:;<=>?@[\\\]^`{|}~])/g, '\\$1');
            }

            function setActivePaymentPane(href) {
                const targetSelector = getSelectorFromHref(href);
                if (!targetSelector) {
                    return false;
                }

                const $targetPane = $(targetSelector).first();
                if (!$targetPane.length) {
                    return false;
                }

                $('.nav-linkt').removeClass('active').attr('aria-selected', 'false');
                $('.nav-linkt[href="' + href + '"]').addClass('active').attr('aria-selected', 'true');

                $('.tab-pane').removeClass('show active').attr('aria-hidden', 'true');
                $targetPane.addClass('show active').attr('aria-hidden', 'false');

                const activeLabel = $('.nav-linkt[href="' + href + '"]').first().text().trim();
                if (activeLabel) {
                    $('.mobhedtumaz').text(activeLabel);
                }

                syncOrderContext();
                return true;
            }

            function showStep1DetailsPanel() {
                $('#step2, #step3, #step4').hide();
                $('#step1').show();

                if (shouldSwitchToMobileDetails()) {
                    showMobileDetailsPanel();
                    return;
                }

                $('.allbtn').css({
                    display: 'block',
                    visibility: 'visible'
                }).attr('aria-hidden', 'false');

                $('.allclass').removeClass('hidden').css({
                    display: 'block',
                    visibility: 'visible'
                }).attr('aria-hidden', 'false');
            }

            function isDuplicateNavTap($link) {
                const now = Date.now();
                const lastTap = $link.data('digagesLastNavTap') || 0;

                if (now - lastTap < 400) {
                    return true;
                }

                $link.data('digagesLastNavTap', now);
                return false;
            }

            setTimeout(syncOrderContext, 100);
            // dfdsd
            // $(document).ready(function() {
            
            //   // Check screen width before handling the click events 
            //     $(document).on('click', '.btnx', function() {
            //         console.log('yes clicked');
            //     //if (window.matchMedia("(max-width: 767px)").matches) {
            //       // For mobile view, hide .allbtn and show .allclass
            //       $(".allbtn").hide();
            //       $(".allclass").removeClass("hidden").addClass("show");
            //     //} else {
            //     //}
            //   });
        
            //   // Hide .allclass when .goback is clicked, show .allbtn again 
            //     $(document).on('click', '.goback', function() {
            //     $(".allclass").removeClass("show").addClass("hidden");
            //     $(".allbtn").show();
            //   });
              
            // });
            // // dsjdbjb
            
            
        
            
        
              // Hide .allclass when .goback is clicked, show .allbtn again 
                $(document).on('click touchend', '.digages-qrcodepop', function(event) {
            if (event.type === 'touchend') {
                event.preventDefault();
            }

            const $scope = $(this).closest('.record-container, .tab-pane');
            const $target = $scope.length ? $scope : $(document);
            $target.find('.digages-qrcodepopshow').first().show();
            $target.find('.digages-qrcodepop').first().hide();
            $target.find('.digages-detailspopshow').first().hide();
            $target.find('.digages-actdetailpop').first().show();
              });
                
                $(document).on('click touchend', '.digages-actdetailpop', function(event) {
            if (event.type === 'touchend') {
                event.preventDefault();
            }

            const $scope = $(this).closest('.record-container, .tab-pane');
            const $target = $scope.length ? $scope : $(document);
            $target.find('.digages-qrcodepopshow').first().hide();
            $target.find('.digages-qrcodepop').first().show();
            $target.find('.digages-detailspopshow').first().show();
            $target.find('.digages-actdetailpop').first().hide();
              });

                $(document).on('click touchend', '.goback', function(event) {
            if (event.type === 'touchend') {
                event.preventDefault();
            }

            $('#step4').hide();
            $('#step1').show();

            $('.allclass').removeClass('show').addClass('hidden').css({
                display: 'none',
                visibility: 'hidden'
            }).attr('aria-hidden', 'true');

                $('.allbtn').css({
                    display: 'block',
                    visibility: 'visible'
                }).attr('aria-hidden', 'false');
              });

              
              $(document).on('click touchend', '.nav-linkt', function(event) {
    const $link = $(this);
    const href = $link.attr('href') || '';

    if (event.type === 'touchend') {
        event.preventDefault();

        if (isDuplicateNavTap($link)) {
            event.stopImmediatePropagation();
            return false;
        }
    }

    if (!setActivePaymentPane(href)) {
        return;
    }

    const currentStepId = $link.closest('.step').attr('id') || '';
    const shouldJumpToDetails = currentStepId && currentStepId !== 'step1';

    if (shouldJumpToDetails || shouldSwitchToMobileDetails()) {
        showStep1DetailsPanel();
    }

    event.stopImmediatePropagation();
    return false;
});

              $(document).on('click touchend', '.nav-linkt', function(event) {
    if (event.type === 'touchend') {
        event.preventDefault();
    } 

    console.log('.nav-linkt clicked');

    if (isDuplicateNavTap($(this))) {
        return;
    }

    if (window.innerWidth >= 787) {
        console.log('.nav-linkt skipped — not mobile, width:', window.innerWidth);
        return;
    }

    console.log('.nav-linkt running mobile panel switch, width:', window.innerWidth);

    $('.allclass').removeClass('show').addClass('hidden').css({
        display: 'contents',
        visibility: 'visible'
    }).attr('aria-hidden', 'false');

    $('.allbtn').css({
        display: 'none',
        visibility: 'hidden'
    }).attr('aria-hidden', 'true');
});




            //   qrcode scroll     


            jQuery(document).ready(function ($) {
                // Remove any previously attached handler before adding a new one
                $(document).off('click', '.digages_add-order-to-cart-button').on('click', '.digages_add-order-to-cart-button', function (e) {
                   // console.log('.digages_add-order-to-cart-button clicked'); // Debugging log
                    e.preventDefault();
            
                    if (confirm("Do you want to cancel this payment?")) {
                        var nonce = $(this).data('nonce');
                        var orderId = $('.orderNumberDisplay').first().text().trim().replace(/[^\d]/g, '');
                        var currentUrl = window.location.href;

                        if (!orderId) {
                            $('#order-cart-message').text('Order ID was not found.');
                            return;
                        }
            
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
                                    var redirectUrl = response.data && response.data.redirect_url ? response.data.redirect_url : (ajax_object.site_url + '/checkout/');
                                    window.location.href = redirectUrl;
                                } else {
                                    var message = response.data && response.data.message ? response.data.message : response.data;
                                    $('#order-cart-message').text(message || 'Error adding products to cart.');
                                }
                            },
                            error: function () {
                                $('#order-cart-message').text('An error occurred while adding products to the cart.');
                            }
                        });
                    } else {
                        //console.log("User canceled the action.");
                    }
                });
            });


            
        
         
        
            function isDuplicateMobileTap($button) {
                const now = Date.now();
                const lastTap = $button.data('digagesLastTap') || 0;

                if (now - lastTap < 400) {
                    return true;
                }

                $button.data('digagesLastTap', now);
                return false;
            }

            // Use event delegation for the nextToStep2 button
            $(document).on('click touchend', '.digages-next-step-proof', function(event) {
                const $button = $(this);

                if (event.type === 'touchend') {
                    event.preventDefault();
                }

                if (isDuplicateMobileTap($button)) {
                    return;
                }
                
    $('.digagagesuploadimg').hide();
               // console.log('#nextToStep2 clicked'); // Debugging log
 
            let selectedMethod = getActiveMethodId();  // Get the active tab's ID
    let selectedValue = '';
    let isValid = false;  // Add a validation flag

            if (!selectedMethod) {
                alert('Please select a payment option.');
                return;
            }

        
            // Handle the selected payment method
            if (selectedMethod.startsWith('tab-bank')) {
                let btDetails = $('.tab-pane.active .bankt').html();  // Fetch P2P details from the active tab
                let bttelDetails = $('.tab-pane.active .bankttel').html();
                selectedValue = btDetails ? 'Bank transfer Payment Selected' : '';  // Ensure it's not empty 
        
                selectedValue = $('#bankTransferSelect').val();
                
                isValid = true;
            } else if (selectedMethod.startsWith('tab-mobile')) {
                
                let mmDetails = $('.tab-pane.active .mmt').html();  // Fetch P2P details from the active tab
                let mmtelDetails = $('.tab-pane.active .mmttel').html(); 
                selectedValue = mmDetails ? 'Mobile Money Payment Selected' : '';  // Ensure it's not empty
        
                selectedValue = $('#mobileMoneySelect').val(); 
                
                isValid = true;
            }  
            else if (selectedMethod.startsWith('tab-crypto')) {
                
                let crDetails = $('.tab-pane.active .cet').html();  // Fetch P2P details from the active tab
                let crtelDetails = $('.tab-pane.active .cettel').html();
                selectedValue = crDetails ? 'crypto Money Payment Selected' : '';  // Ensure it's not empty
        
                selectedValue = $('#cryptoMoneySelect').val(); 
                isValid = true;
                //console.log(crDetails);
                //console.log(selectedValue);
                
            }
             else if (selectedMethod.startsWith('tab-p2p')) {
            // For P2P, check if the active tab has the required elements
            let activePane = $('.tab-pane.active');
            let hasRequiredElements = activePane.find('.ppname').length > 0 && 
                                    activePane.find('.ppityp').length > 0 && 
                                    activePane.find('.ppid').length > 0;
            
            if (hasRequiredElements) {
                selectedValue = 'P2P Payment Selected';
                isValid = true;
                
                // Get the details from the active tab
             
                // No dropdown for P2P, so fetch details directly from the P2P content section
                let p2pDetails = $('.tab-pane.active .rec').html();  // Fetch P2P details from the active tab
                let p2ptelDetails = $('.tab-pane.active .rectel').html();
                let p2pName = $('.tab-pane.active .rec1n').html();  // Fetch P2P details from the active tab
                let p2pType = $('.tab-pane.active .rec2t').html();  // Fetch P2P details from the active tab
                let p2pId = $('.tab-pane.active .rec3i').html();  // Fetch P2P details from the active tab
                let p2pAccount = $('.tab-pane.active .rec4a').html();  // Fetch P2P details from the active tab
                selectedValue = p2pDetails ? 'P2P Payment Selected' : '';  // Ensure it's not empty 
                $('.tumazp2pname').text(p2pName);
                $('.tumazp2ptype').text(p2pType);
                $('.tumazp2pid').text(p2pId);
                $('.tumazp2paccount').text(p2pAccount); 
        
            }
        }        
        // else if (selectedMethod.startsWith('tab-p2p')) {
        //         // No dropdown for P2P, so fetch details directly from the P2P content section
        //         let p2pDetails = $('.tab-pane.active .rec').html();  // Fetch P2P details from the active tab
        //         let p2pName = $('.tab-pane.active .rec1n').html();  // Fetch P2P details from the active tab
        //         let p2pType = $('.tab-pane.active .rec2t').html();  // Fetch P2P details from the active tab
        //         let p2pId = $('.tab-pane.active .rec3i').html();  // Fetch P2P details from the active tab
        //         let p2pAccount = $('.tab-pane.active .rec4a').html();  // Fetch P2P details from the active tab
        //         selectedValue = p2pDetails ? 'P2P Payment Selected' : '';  // Ensure it's not empty 
        //         $('.tumazp2pname').text(p2pName);
        //         $('.tumazp2ptype').text(p2pType);
        //         $('.tumazp2pid').text(p2pId);
        //         $('.tumazp2paccount').text(p2pAccount); 
        
        //     } 
            
            else { 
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
            
            // Handle the selected payment method
            if (selectedMethod.startsWith('tab-crypto')) {
                // Use the hidden select to get the selected bank details
                let bankName = $('#cryptoMoneySelect option:selected').text();  // Fetch the selected bank name from the hidden select
                let phoneNumber = $('.cryptossns').text().trim();  // Get account number from the DOM
                let accountName = $('.cryptoaccntnam').text().trim();  // Get account name from the DOM
                let orderId = $('.orderNumberDisplay').first().text().trim();  // Get order ID
         
                $('.tumazcrypname').text(bankName);
                $('.tumazcrypnumber').text(phoneNumber);
                $('.tumazcrypaccount').text(accountName);
                
        
                // Check if all bank details are available
                
            }
        
             
        
                // Update the payment method title
                  
            let selectedMethodTitle = $('.nav-linkt.active').first().text().trim();
            
                let paymentMethodTitle = selectedMethodTitle;
                let orderId = $('.orderNumberDisplay').first().text().trim();
        //console.log(paymentMethodTitle);
                // $('#step1').hide();
                // $('#step2').show();
            } else {
                // alert('Please select a payment option.');
            }


              // Check if a valid payment method has been selected
    if (isValid) {
        // Get the selected method title for display
        let selectedMethodTitle = $('.nav-linkt.active').first().text().trim();
        let orderId = $('.orderNumberDisplay').first().text().trim();

        $('#step1').hide();
        $('#step2').show();
    } else {
        alert('Please select a payment option.');
    }

    
        });
        
        
         
        // for screenshot skip

        
            // Use event delegation for the nextToStep2 button
            $(document).on('click touchend', '.digages-next-step-skip', function(event) {
                const $button = $(this);

                if (event.type === 'touchend') {
                    event.preventDefault();
                }

                if (isDuplicateMobileTap($button)) {
                    return;
                }
                
    $('.digagagesuploadimg').hide();
               // console.log('#nextToStep2 clicked'); // Debugging log
 
            let selectedMethod = getActiveMethodId();  // Get the active tab's ID
    let selectedValue = '';
    let isValid = false;  // Add a validation flag

            if (!selectedMethod) {
                alert('Please select a payment option.');
                return;
            }

        
            // Handle the selected payment method
            if (selectedMethod.startsWith('tab-bank')) {
                let btDetails = $('.tab-pane.active .bankt').html();  // Fetch P2P details from the active tab
                let bttelDetails = $('.tab-pane.active .bankttel').html();
                selectedValue = btDetails ? 'Bank transfer Payment Selected' : '';  // Ensure it's not empty 
        
                selectedValue = $('#bankTransferSelect').val();
                
                isValid = true;
            } else if (selectedMethod.startsWith('tab-mobile')) {
                
                let mmDetails = $('.tab-pane.active .mmt').html();  // Fetch P2P details from the active tab
                let mmtelDetails = $('.tab-pane.active .mmttel').html();
                selectedValue = mmDetails ? 'Mobile Money Payment Selected' : '';  // Ensure it's not empty
        
                selectedValue = $('#mobileMoneySelect').val(); 
                
                isValid = true;
            }  
            else if (selectedMethod.startsWith('tab-crypto')) {
                
                let crDetails = $('.tab-pane.active .cet').html();  // Fetch P2P details from the active tab
                let crtelDetails = $('.tab-pane.active .cettel').html();
                selectedValue = crDetails ? 'crypto Money Payment Selected' : '';  // Ensure it's not empty
        
                selectedValue = $('#cryptoMoneySelect').val(); 
                isValid = true;
                //console.log(crDetails);
                //console.log(selectedValue);
                
            }
             else if (selectedMethod.startsWith('tab-p2p')) {
            // For P2P, check if the active tab has the required elements
            let activePane = $('.tab-pane.active');
            let hasRequiredElements = activePane.find('.ppname').length > 0 && 
                                    activePane.find('.ppityp').length > 0 && 
                                    activePane.find('.ppid').length > 0;
            
            if (hasRequiredElements) {
                selectedValue = 'P2P Payment Selected';
                isValid = true;
                
                // Get the details from the active tab
             
                // No dropdown for P2P, so fetch details directly from the P2P content section
                let p2pDetails = $('.tab-pane.active .rec').html();  // Fetch P2P details from the active tab
                let p2ptelDetails = $('.tab-pane.active .rectel').html();
                let p2pName = $('.tab-pane.active .rec1n').html();  // Fetch P2P details from the active tab
                let p2pType = $('.tab-pane.active .rec2t').html();  // Fetch P2P details from the active tab
                let p2pId = $('.tab-pane.active .rec3i').html();  // Fetch P2P details from the active tab
                let p2pAccount = $('.tab-pane.active .rec4a').html();  // Fetch P2P details from the active tab
                selectedValue = p2pDetails ? 'P2P Payment Selected' : '';  // Ensure it's not empty 
                $('.tumazp2pname').text(p2pName);
                $('.tumazp2ptype').text(p2pType);
                $('.tumazp2pid').text(p2pId);
                $('.tumazp2paccount').text(p2pAccount); 
        
            }
        }         
            
            else { 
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
            
            // Handle the selected payment method
            if (selectedMethod.startsWith('tab-crypto')) {
                // Use the hidden select to get the selected bank details
                let bankName = $('#cryptoMoneySelect option:selected').text();  // Fetch the selected bank name from the hidden select
                let phoneNumber = $('.cryptossns').text().trim();  // Get account number from the DOM
                let accountName = $('.cryptoaccntnam').text().trim();  // Get account name from the DOM
                let orderId = $('.orderNumberDisplay').first().text().trim();  // Get order ID
         
                $('.tumazcrypname').text(bankName);
                $('.tumazcrypnumber').text(phoneNumber);
                $('.tumazcrypaccount').text(accountName);
                
        
                // Check if all bank details are available
                
            }
        
             
        
                // Update the payment method title
                  
            let selectedMethodTitle = $('.nav-linkt.active').first().text().trim();
            
                let paymentMethodTitle = selectedMethodTitle;
                let orderId = $('.orderNumberDisplay').first().text().trim(); 
            } else {
                // alert('Please select a payment option.');
            }


              // Check if a valid payment method has been selected
    if (isValid) {
        // Get the selected method title for display
        let selectedMethodTitle = $('.nav-linkt.active').first().text().trim();
        let orderId = $('.orderNumberDisplay').first().text().trim();
        nextToStepsuccess();

    } else {
        alert('Please select a payment option.');
    }

    
        });
        
            function getChangeSelectionData(paymentMethod) {
                const windowDataMap = {
                    bank: window.bankTransfersData,
                    mobile: window.mobileMoneyData,
                    crypto: window.cryptoMoneyData,
                    p2p: window.p2pPaymentsData
                };
                const selectMap = {
                    bank: '#bankTransferSelect',
                    mobile: '#mobileMoneySelect',
                    crypto: '#cryptoMoneySelect'
                };

                const data = Array.isArray(windowDataMap[paymentMethod]) ? windowDataMap[paymentMethod] : [];
                if (data.length) {
                    return data;
                }

                const fallbackSelect = selectMap[paymentMethod];
                if (fallbackSelect && $(fallbackSelect).length) {
                    return $(fallbackSelect).find('option').map(function() {
                        const value = $(this).attr('value');
                        const name = $(this).text().trim();

                        if (!value || !name) {
                            return null;
                        }

                        return {
                            id: value,
                            name: name
                        };
                    }).get();
                }

                if (paymentMethod === 'p2p') {
                    return $('.nav-linkt[id^="tab-p2p"]').map(function() {
                        const label = $(this).text().trim();

                        if (!label) {
                            return null;
                        }

                        return {
                            id: $(this).attr('id'),
                            name: label
                        };
                    }).get();
                }

                return [];
            }

            function getCurrentChangeFallbackOption(paymentMethod) {
                const selectMap = {
                    bank: '#bankTransferSelect',
                    mobile: '#mobileMoneySelect',
                    crypto: '#cryptoMoneySelect'
                };
                const fallbackSelect = selectMap[paymentMethod];

                if (fallbackSelect && $(fallbackSelect).length) {
                    const selectedValue = $(fallbackSelect).val();
                    const selectedText = $(fallbackSelect).find('option:selected').text().trim();

                    if (selectedValue && selectedText) {
                        return [{ id: selectedValue, name: selectedText }];
                    }
                }

                const activeTabText = getActiveTabLink().text().trim();
                if (activeTabText) {
                    return [{ id: activeTabText, name: activeTabText }];
                }

                return [];
            }

            function refreshChangeSelectionData(callback) {
                const modalAjaxObject = window.ajax_object || {};
                const requestNonce = (window.loadersvg && loadersvg.nonce) || modalAjaxObject.nonce || '';

                if (!modalAjaxObject.ajaxurl) {
                    callback([]);
                    return;
                }

                $.ajax({
                    url: modalAjaxObject.ajaxurl,
                    method: 'POST',
                    data: {
                        action: 'digages_fetch_payment_methods',
                        currency: (window.loadersvg && loadersvg.currency) || '',
                        nonce: requestNonce
                    }
                }).done(function(response) {
                    const records = response && response.success ? (response.data || {}) : {};
                    window.bankTransfersData = Array.isArray(records.bankTransfers) ? records.bankTransfers : [];
                    window.mobileMoneyData = Array.isArray(records.mobileMoney) ? records.mobileMoney : [];
                    window.cryptoMoneyData = Array.isArray(records.cryptoMoney) ? records.cryptoMoney : [];
                    window.p2pPaymentsData = Array.isArray(records.p2pPayments) ? records.p2pPayments : [];
                    callback(records);
                }).fail(function() {
                    callback([]);
                });
            }

            function updateChangeSelectionLabels(paymentMethod) {
                let paymentLabel = 'payment method';
                let buttonLabel = 'Choose option';

                switch (paymentMethod) {
                    case 'bank':
                        paymentLabel = 'bank account';
                        buttonLabel = 'Choose bank';
                        break;
                    case 'mobile':
                        paymentLabel = 'mobile money';
                        buttonLabel = 'Choose provider';
                        break;
                    case 'crypto':
                        paymentLabel = 'cryptocurrency';
                        buttonLabel = 'Choose currency';
                        break;
                    case 'p2p':
                        paymentLabel = 'payment account';
                        buttonLabel = 'Choose account';
                        break;
                }

                $('.digagechangepay').text(paymentLabel);
                $('.digagechangepaybtn, .digages-step4-button-label').text(buttonLabel);
                $('.digages-step4-message').html('Choose your preferred <span class="digagechangepay">' + paymentLabel + '</span> to make payment');
            }

            // Function to handle "Change" button click for all payment methods
            function handleChangeButtonClick(paymentMethod) {
                $('#step1').hide();  // Hide Step 1
                $('#step4').show();  // Show Step 4 for changing selection

                updateChangeSelectionLabels(paymentMethod);

                const renderChangeSelection = function(changeSelectionData) {
                    const finalData = Array.isArray(changeSelectionData) && changeSelectionData.length
                        ? changeSelectionData
                        : getCurrentChangeFallbackOption(paymentMethod);

                    populateSelect('#changeSelectionSelect', finalData);
                };

                const changeSelectionData = getChangeSelectionData(paymentMethod);
                if (changeSelectionData.length) {
                    renderChangeSelection(changeSelectionData);
                    return;
                }

                refreshChangeSelectionData(function() {
                    renderChangeSelection(getChangeSelectionData(paymentMethod));
                });
            }
        
            // Handle the "Change" button click for Bank Transfer
            $(document).on('click touchend', '.changeSelection', function(event) {
                if (event.type === 'touchend') {
                    event.preventDefault();
                }
                handleChangeButtonClick('bank');
            });    
        
            // Handle the "Change" button click for Mobile Money
            $(document).on('click touchend', '.mobmonchangeSelection', function(event) {
                if (event.type === 'touchend') {
                    event.preventDefault();
                }
                handleChangeButtonClick('mobile');
            });
        
            // Handle the "Change" button click for crypto Money
            $(document).on('click touchend', '.crymonchangeSelection', function(event) {
                if (event.type === 'touchend') {
                    event.preventDefault();
                }
                handleChangeButtonClick('crypto');
            });
        
            // Handle the "Change" button click for P2P
            $(document).on('click touchend', '.p2pchangeSelection', function(event) {
                if (event.type === 'touchend') {
                    event.preventDefault();
                }
                handleChangeButtonClick('p2p');
            });
        
            // Handle the "Proceed" button click (go back to Step 1 with updated selection)
            
            // Use event delegation for the nextToStep2 button
            $(document).on('click touchend', '#proceedToStep1', function(event) {
                if (event.type === 'touchend') {
                    event.preventDefault();
                }

                //console.log('#proceedToStep1 clicked'); // Debugging log 

                const selectedValue = $('#changeSelectionSelect').val();
                const selectedText = $('#changeSelectionSelect option:selected').text();
        
                // Determine which payment method is active
                let activeMethod = getActiveMethodId();
                
                // Update the appropriate select dropdown in Step 1
                switch(activeMethod) {
                    case 'tab-bank':
                        $('#bankTransferSelect').val(selectedValue).trigger('change');
                        break;
                    case 'tab-mobile':
                        $('#mobileMoneySelect').val(selectedValue).trigger('change');
                        break;
                    case 'tab-crypto':
                        $('#cryptoMoneySelect').val(selectedValue).trigger('change');
                        break;
                    default:
                        if (activeMethod && activeMethod.startsWith('tab-p2p')) {
                            const $p2pTab = $('.nav-linkt[id^="tab-p2p"]').filter(function() {
                                return $(this).text().trim() === selectedText.trim();
                            }).first();

                            if ($p2pTab.length) {
                                $p2pTab.trigger('click');
                            }
                        }
                        break;
                }
        
                $('#step4').hide();  // Hide Step 4
                $('#step1').show();  // Show Step 1 again
                syncOrderContext();
            });
         
            // Use event delegation for the nextToStep2 button
            $(document).on('click', '#backToStep1', function() {
                //console.log('#backToStep1 clicked'); // Debugging log 


                $('#step2').hide();
                $('#step1').show();
                syncOrderContext();
            });
        
            
            // Use event delegation for the nextToStep2 button

            // Handle file selection and upload
// Handle file selection and upload
$(document).on('change', '#screenshotFile', function (e) {
    if (!this.value) {
        $('#file-upload-error').text('Please select a file to upload');
        return;
    }
    $('#file-upload-error').text('');

    const uploadedFile = e.target.files[0];
    if (uploadedFile) {
        // Hide initial placeholder and show preview
        $('#imagePreviewi').hide();
        const reader = new FileReader();
        reader.onload = function (e) {
            $('#previewImage').attr('src', e.target.result);
            $('#imagePreview').show();
            $('.digagagesuploadimg').show();
            
        };
        reader.readAsDataURL(uploadedFile);

        // Show file name and progress bar
        // Show file name (truncate to 30 characters with "..." if longer)
        const fileName = uploadedFile.name;
        const maxLength = 31;
        const truncatedFileName = fileName.length > maxLength 
            ? fileName.substring(0, maxLength - 3) + '...' 
            : fileName;
        $('#fileName').text(truncatedFileName);

        // $('#fileName').text(uploadedFile.name);
        $('#uploadDetails').show();
        $('.uploaddetailsww').show();
        $('.digagagesuploadimg').show();
        $('#progressWrapper').show();
        $('#fileSize').hide();
        $('#deleteUpload').hide();

        // Prepare FormData for upload
        const formData = new FormData();
        formData.append('action', 'digages_upload_screenshot');
        formData.append('order_id', $('.orderNumberDisplay').first().text().trim());
        formData.append('payment_method_title', $('.nav-linkt.active').first().text().trim());
        formData.append('status', 'on-hold');
        formData.append('nonce', ajax_object.nonce);
        formData.append('screenshot', uploadedFile);

        // AJAX upload with progress and cancel
        const xhr = new XMLHttpRequest();
        xhr.open('POST', ajax_object.ajaxurl, true);

        // Progress bar
        xhr.upload.onprogress = function (e) {
            if (e.lengthComputable) {
                const percentComplete = (e.loaded / e.total) * 100;
                $('#uploadProgress').val(percentComplete);
            }
        };

        // Cancel upload
        let isCancelled = false;
        $('#cancelUpload').on('click', function () {
            xhr.abort();
            isCancelled = true;
            resetUploadUI();
        });

        // On upload complete
        xhr.onload = function () {
            if (xhr.status === 200 && !isCancelled) {
                const response = JSON.parse(xhr.responseText);
                if (response.success) {
                    let redirectUrl = response.data.redirect; // Store the redirect value from backend
                    $('#progressWrapper').hide();
                    $('#fileSize').text(`${(uploadedFile.size / 1024).toFixed(2)} KB`).show();
                    $('#deleteUpload').show();
                    $('.imageprocess').html(`<button type="button" class="ppopbtnq" id="nextToStep3">Submit for confirmation</button>`);

                    // Store redirectUrl globally or pass it via data attribute
                    window.redirectUrl = redirectUrl; // Store globally for later use
                } else {
                    $('#file-upload-error').text('Upload failed: ' + (response.data.message || 'Unknown error'));
                    resetUploadUI();
                }
            }
        };

        xhr.onerror = function () {
            $('#file-upload-error').text('Upload error occurred.');
            resetUploadUI();
        };

        xhr.send(formData);

        // Delete uploaded file
        $('#deleteUpload').on('click', function () {
            resetUploadUI();
        });
    }
});


// if no screenshot proof use this function
function nextToStepsuccess() { 

        // Prepare FormData for upload
        const formData = new FormData();
        formData.append('action', 'digages_upload_screenshot_skip');
        formData.append('order_id', $('.orderNumberDisplay').first().text().trim());
        formData.append('payment_method_title', $('.nav-linkt.active').first().text().trim());
        formData.append('status', 'on-hold');
        formData.append('nonce', ajax_object.nonce); 

        // AJAX upload with progress and cancel
        const xhr = new XMLHttpRequest();
        xhr.open('POST', ajax_object.ajaxurl, true); 
        
        // On upload complete
        xhr.onload = function () {
            if (xhr.status === 200) {
                const response = JSON.parse(xhr.responseText);
                if (response.success) {
                    let redirectUrl = response.data.redirect; // Store the redirect value from backend  

                    // Store redirectUrl globally or pass it via data attribute
                    window.redirectUrl = redirectUrl; // Store globally for later use 
                    nextToStep3skipped();
                    $('#step1').hide();
                    $('#step3').show();

                } else { 
                     
                }
            }
        };
 
        xhr.send(formData);
  
}


// Handle "Submit for confirmation" button click
$(document).on('click', '#nextToStep3', function () {
    let redirectUrl = window.redirectUrl; // Retrieve the redirect URL set during upload

    // Fetch order ID and payment method title
    const orderId = $('.orderNumberDisplay').first().text().trim();
    const selectedMethodTitle = $('.nav-linkt.active').first().text().trim();
    const ordercurrency = $('.digages-woodp-order-currency').first().text().trim();
    const orderamount = $('.digages-woodp-order-amount').first().text().trim();

    // Countdown logic (optional UI feedback)
    let countdown = 5;
    const countdownInterval = setInterval(function () {
        $('.digages_countdownDisplay').text(countdown); // Update countdown display if element exists
        countdown--;
        if (countdown < 1) {
            clearInterval(countdownInterval);
        }
    }, 1000);

    // Update order status via AJAX
    $.ajax({
        url: ajax_object.ajaxurl,
        method: 'POST',
        data: {
            action: 'digages_update_order_status',
            order_id: orderId,
            orderamount: orderamount,
            ordercurrency: ordercurrency,
            status: 'on-hold',
            nonce: ajax_object.nonce
        },
        success: function (response) {
            if (!response.success) {
                console.error('Failed to update order status:', response.data);
            }
        },
        error: function (xhr, status, error) {
            console.error('Error updating order status:', error);
        }
    });

    // Handle P2P payment details if applicable
    if (getActiveMethodId().startsWith('tab-p2p')) {
        const p2pDetails = $('.tab-pane.active .rec').html();
        const p2ptelDetails = $('.tab-pane.active .rectel').html();
        const p2pName = $('.tab-pane.active .rec1n').html();
        const p2pType = $('.tab-pane.active .rec2t').html();
        const p2pId = $('.tab-pane.active .rec3i').html();
        const p2pAccount = $('.tab-pane.active .rec4a').html();
        const custp2pDetails = $('.tab-pane.active .custp2p').html();
        const userEmail = $('.tumaz_displayEmail').first().text().trim();
        const woodpcurrency = $('.digages-woodp-order-currency').text().trim();
        const woodpcurrencyamount = $('.digages-woodp-order-amount').text().trim();
        const dtumamount = digagesData.dtumamount;

        const emailFormData = {
            action: 'digages_send_p2p_confirmation',
            order_id: orderId,
            user_email: userEmail,
            bankName: p2pName || '',
            phoneNumber: p2pId || '',
            accountName: p2pAccount || '',
            p2p_details: p2pDetails || '',
            p2p_teldetails: p2ptelDetails || '',
            p2p_cusdetails: custp2pDetails || '',
            dtum_amount: dtumamount,
            woodpcurrency: woodpcurrency,
            woodpcurrencyamount: woodpcurrencyamount,
            nonce: ajax_object.nonce
        };

        if (p2pDetails) {
            sendEmailAndRedirect(emailFormData, redirectUrl);
        }
    }

    // Handle Bank Transfer payment details
    if (getActiveMethodId().startsWith('tab-bank')) {
        const btDetails = $('.tab-pane.active .bankt').html();
        const bttelDetails = $('.tab-pane.active .bankttel').html();
        const custbtDetails = $('.tab-pane.active .custbankt').html();
        const userEmail = $('.tumaz_displayEmail').first().text().trim();
        const bankName = $('.tumazbankname').text().trim();
        const accountNumber = $('.tumazbanknumber').text().trim();
        const accountName = $('.tumazbankaccount').text().trim();
        const woodpcurrency = $('.digages-woodp-order-currency').text().trim();
        const woodpcurrencyamount = $('.digages-woodp-order-amount').text().trim();
        const dtumamount = digagesData.dtumamount;

        const emailFormData = {
            action: 'digages_send_p2p_confirmation',
            order_id: orderId,
            user_email: userEmail,
            bankName: bankName,
            phoneNumber: accountNumber,
            accountName: accountName,
            p2p_details: btDetails || '',
            p2p_teldetails: bttelDetails || '',
            p2p_cusdetails: custbtDetails || '',
            dtum_amount: dtumamount,
            woodpcurrency: woodpcurrency,
            woodpcurrencyamount: woodpcurrencyamount,
            nonce: ajax_object.nonce
        };

        if (btDetails) {
            sendEmailAndRedirect(emailFormData, redirectUrl);
        }
    }

    // Handle Mobile Money payment details
    if (getActiveMethodId().startsWith('tab-mobile')) {
        const mmDetails = $('.tab-pane.active .mmt').html();
        const mmtelDetails = $('.tab-pane.active .mmttel').html();
        const custmmDetails = $('.tab-pane.active .custmmt').html();
        const userEmail = $('.tumaz_displayEmail').first().text().trim();
        const bankName = $('.tumazmobname').text().trim();
        const phoneNumber = $('.tumazmobnumber').text().trim();
        const accountName = $('.tumazmobaccount').text().trim();
        const woodpcurrency = $('.digages-woodp-order-currency').text().trim();
        const woodpcurrencyamount = $('.digages-woodp-order-amount').text().trim();
        const dtumamount = digagesData.dtumamount;

        const emailFormData = {
            action: 'digages_send_p2p_confirmation',
            order_id: orderId,
            user_email: userEmail,
            bankName: bankName,
            phoneNumber: phoneNumber,
            accountName: accountName,
            p2p_details: mmDetails || '',
            p2p_details: mmtelDetails || '',
            p2p_teldetails: mmtelDetails || '',
            p2p_cusdetails: custmmDetails || '',
            dtum_amount: dtumamount,
            woodpcurrency: woodpcurrency,
            woodpcurrencyamount: woodpcurrencyamount,
            nonce: ajax_object.nonce
        };

        if (mmDetails) {
            sendEmailAndRedirect(emailFormData, redirectUrl);
        }
    }

    // Handle Crypto payment details
    if (getActiveMethodId().startsWith('tab-crypto')) {
        const crDetails = $('.tab-pane.active .cet').html();
        const crtelDetails = $('.tab-pane.active .cettel').html();
        const custcrDetails = $('.tab-pane.active .custcrt').html();
        const userEmail = $('.tumaz_displayEmail').first().text().trim();
        const bankName = $('.tumazcrypname').text().trim();
        const phoneNumber = $('.tumazcrypnumber').text().trim();
        const accountName = $('.tumazcrypaccount').text().trim();
        const digagespopcyp = ajax_object.digagespopcyp;
        
        let woodpcurrencye = '';
        let woodpcurrencyamounte = '';

        if (digagespopcyp === 'yes') {
            woodpcurrencye = $('.digages-woodp-crypto-currency-gen').text().trim();
            woodpcurrencyamounte = $('.digages-woodp-crypto-amount-gen').text().trim();
        } else {
            woodpcurrencye = $('.digages-woodp-order-currency').text().trim();
            woodpcurrencyamounte = $('.digages-woodp-order-amount').text().trim();
        }

        const dtumamount = digagesData.dtumamount;

        const emailFormData = {
            action: 'digages_send_p2p_confirmation',
            order_id: orderId,
            user_email: userEmail,
            bankName: bankName,
            phoneNumber: phoneNumber,
            accountName: accountName,
            p2p_details: crDetails || '',
            p2p_teldetails: crtelDetails || '',
            p2p_cusdetails: custcrDetails || '',
            dtum_amount: dtumamount,
            woodpcurrency: woodpcurrencye,
            woodpcurrencyamount: woodpcurrencyamounte,
            nonce: ajax_object.nonce
        };

        if (crDetails) {
            
            sendEmailAndRedirect(emailFormData, redirectUrl);
        }
    }

    // Resend order email and redirect
    $.ajax({
        url: ajax_object.ajaxurl,
        method: 'POST',
        data: {
            action: 'digages_resend_order_email',
            order_id: orderId,
            nonce: ajax_object.nonce
        },
        success: function (response) {
            if (response.success) {
                redirectUrl = response.data.redirect || redirectUrl; // Update redirect URL if provided
                setTimeout(() => {
                    window.location.href = redirectUrl;
                }, 5000);
            }
        },
        error: function (xhr, status, error) {
            console.error('Error resending order email:', error);
        }
    });

    // Transition to step 3 (if applicable)
    $('#step2').hide();
    $('#step3').show();
});


// function to send email action details when screenshot is skipped

function nextToStep3skipped() {
    let redirectUrl = window.redirectUrl; // Retrieve the redirect URL set during upload

    // Fetch order ID and payment method title
    const orderId = $('.orderNumberDisplay').first().text().trim();
    const selectedMethodTitle = $('.nav-linkt.active').first().text().trim();
    const ordercurrency = $('.digages-woodp-order-currency').first().text().trim();
    const orderamount = $('.digages-woodp-order-amount').first().text().trim();

    // Countdown logic (optional UI feedback)
    let countdown = 5;
    const countdownInterval = setInterval(function () {
        $('.digages_countdownDisplay').text(countdown); // Update countdown display if element exists
        countdown--;
        if (countdown < 1) {
            clearInterval(countdownInterval);
        }
    }, 1000);

    // Update order status via AJAX
    $.ajax({
        url: ajax_object.ajaxurl,
        method: 'POST',
        data: {
            action: 'digages_update_order_status',
            order_id: orderId,
            orderamount: orderamount,
            ordercurrency: ordercurrency,
            status: 'on-hold',
            nonce: ajax_object.nonce
        },
        success: function (response) {
            if (!response.success) {
                console.error('Failed to update order status:', response.data);
            }
        },
        error: function (xhr, status, error) {
            console.error('Error updating order status:', error);
        }
    });

    // Handle P2P payment details if applicable
    if (getActiveMethodId().startsWith('tab-p2p')) {
        const p2pDetails = $('.tab-pane.active .rec').html();
        const p2ptelDetails = $('.tab-pane.active .rectel').html();
        const p2pName = $('.tab-pane.active .rec1n').html();
        const p2pType = $('.tab-pane.active .rec2t').html();
        const p2pId = $('.tab-pane.active .rec3i').html();
        const p2pAccount = $('.tab-pane.active .rec4a').html();
        const custp2pDetails = $('.tab-pane.active .custp2p').html();
        const userEmail = $('.tumaz_displayEmail').first().text().trim();
        const woodpcurrency = $('.digages-woodp-order-currency').text().trim();
        const woodpcurrencyamount = $('.digages-woodp-order-amount').text().trim();
        const dtumamount = digagesData.dtumamount;

        const emailFormData = {
            action: 'digages_send_p2p_confirmation_skip',
            order_id: orderId,
            user_email: userEmail,
            bankName: p2pName || '',
            phoneNumber: p2pId || '',
            accountName: p2pAccount || '',
            p2p_details: p2pDetails || '',
            p2p_teldetails: p2ptelDetails || '',
            p2p_cusdetails: custp2pDetails || '',
            dtum_amount: dtumamount,
            woodpcurrency: woodpcurrency,
            woodpcurrencyamount: woodpcurrencyamount,
            nonce: ajax_object.nonce
        };

        if (p2pDetails) {
            sendEmailAndRedirect(emailFormData, redirectUrl);
        }
        
    }

    // Handle Bank Transfer payment details
    if (getActiveMethodId().startsWith('tab-bank')) {
        const btDetails = $('.tab-pane.active .bankt').html();
        const bttelDetails = $('.tab-pane.active .bankttel').html();
        const custbtDetails = $('.tab-pane.active .custbankt').html();
        const userEmail = $('.tumaz_displayEmail').first().text().trim();
        const bankName = $('.tumazbankname').text().trim();
        const accountNumber = $('.tumazbanknumber').text().trim();
        const accountName = $('.tumazbankaccount').text().trim();
        const woodpcurrency = $('.digages-woodp-order-currency').text().trim();
        const woodpcurrencyamount = $('.digages-woodp-order-amount').text().trim();
        const dtumamount = digagesData.dtumamount;

        const emailFormData = {
            action: 'digages_send_p2p_confirmation_skip',
            order_id: orderId,
            user_email: userEmail,
            bankName: bankName,
            phoneNumber: accountNumber,
            accountName: accountName,
            p2p_details: btDetails || '',
            p2p_teldetails: bttelDetails || '',
            p2p_cusdetails: custbtDetails || '',
            dtum_amount: dtumamount,
            woodpcurrency: woodpcurrency,
            woodpcurrencyamount: woodpcurrencyamount,
            nonce: ajax_object.nonce
        };

        if (btDetails) {
            sendEmailAndRedirect(emailFormData, redirectUrl);
        }
    }

    // Handle Mobile Money payment details
    if (getActiveMethodId().startsWith('tab-mobile')) {
        const mmDetails = $('.tab-pane.active .mmt').html();
        const mmtelDetails = $('.tab-pane.active .mmttel').html();
        const custmmDetails = $('.tab-pane.active .custmmt').html();
        const userEmail = $('.tumaz_displayEmail').first().text().trim();
        const bankName = $('.tumazmobname').text().trim();
        const phoneNumber = $('.tumazmobnumber').text().trim();
        const accountName = $('.tumazmobaccount').text().trim();
        const woodpcurrency = $('.digages-woodp-order-currency').text().trim();
        const woodpcurrencyamount = $('.digages-woodp-order-amount').text().trim();
        const dtumamount = digagesData.dtumamount;

        const emailFormData = {
            action: 'digages_send_p2p_confirmation_skip',
            order_id: orderId,
            user_email: userEmail,
            bankName: bankName,
            phoneNumber: phoneNumber,
            accountName: accountName,
            p2p_details: mmDetails || '',
            p2p_details: mmtelDetails || '',
            p2p_teldetails: mmtelDetails || '',
            p2p_cusdetails: custmmDetails || '',
            dtum_amount: dtumamount,
            woodpcurrency: woodpcurrency,
            woodpcurrencyamount: woodpcurrencyamount,
            nonce: ajax_object.nonce
        };

        if (mmDetails) {
            sendEmailAndRedirect(emailFormData, redirectUrl);
        }
    }

    // Handle Crypto payment details
    if (getActiveMethodId().startsWith('tab-crypto')) {
        const crDetails = $('.tab-pane.active .cet').html();
        const crtelDetails = $('.tab-pane.active .cettel').html();
        const custcrDetails = $('.tab-pane.active .custcrt').html();
        const userEmail = $('.tumaz_displayEmail').first().text().trim();
        const bankName = $('.tumazcrypname').text().trim();
        const phoneNumber = $('.tumazcrypnumber').text().trim();
        const accountName = $('.tumazcrypaccount').text().trim();
        
        const digagespopcyp = ajax_object.digagespopcyp;        
        let woodpcurrencye = '';
        let woodpcurrencyamounte = '';

        if (digagespopcyp === 'yes') {
            woodpcurrencye = $('.digages-woodp-crypto-currency-gen').text().trim();
            woodpcurrencyamounte = $('.digages-woodp-crypto-amount-gen').text().trim();
        } else {
            woodpcurrencye = $('.digages-woodp-order-currency').text().trim();
            woodpcurrencyamounte = $('.digages-woodp-order-amount').text().trim();
        }
        const dtumamount = digagesData.dtumamount;

        const emailFormData = {
            action: 'digages_send_p2p_confirmation_skip',
            order_id: orderId,
            user_email: userEmail,
            bankName: bankName,
            phoneNumber: phoneNumber,
            accountName: accountName,
            p2p_details: crDetails || '',
            p2p_teldetails: crtelDetails || '',
            p2p_cusdetails: custcrDetails || '',
            dtum_amount: dtumamount,
            woodpcurrency: woodpcurrencye,
            woodpcurrencyamount: woodpcurrencyamounte,
            nonce: ajax_object.nonce
        };

        if (crDetails) {
            sendEmailAndRedirect(emailFormData, redirectUrl);
        }
    }

    // Resend order email and redirect
    $.ajax({
        url: ajax_object.ajaxurl,
        method: 'POST',
        data: {
            action: 'digages_resend_order_email',
            order_id: orderId,
            nonce: ajax_object.nonce
        },
        success: function (response) {
            if (response.success) {
                redirectUrl = response.data.redirect || redirectUrl; // Update redirect URL if provided
                setTimeout(() => {
                    window.location.href = redirectUrl;
                }, 5000);
            }
        },
        error: function (xhr, status, error) {
            console.error('Error resending order email:', error);
        }
    });

    // Transition to step 3 (if applicable)
    $('#step2').hide();
    $('#step3').show();
}


// Reset UI function
function resetUploadUI() {
    $('#imagePreview').hide();
    $('#imagePreviewi').show();
    $('#uploadDetails').hide();
    $('.digagagesuploadimg').hide();
    $('.uploaddetailsww').hide();
    $('#screenshotFile').val('');
    $('.imageprocess').html(`<button type="button" class="ppopbtnq" id="sendimagedetails" disabled>Submit for confirmation</button>`);
}

// Helper function to send email and redirect
function sendEmailAndRedirect(emailFormData, redirectUrl) {
    $.ajax({
        url: ajax_object.ajaxurl,
        method: 'POST',
        data: emailFormData,
        success: function (response) {
            if (response.success) {
                redirectUrl = response.data.redirect || redirectUrl; // Update redirect URL if provided
                setTimeout(() => {
                    window.location.href = redirectUrl;
                }, 5000);
            } else {
                console.error('Email sending failed:', response.data);
            }
        },
        error: function (xhr, status, error) {
            console.error('Error sending email:', error);
        }
    });
}

// Handle manual redirect button (if needed)
$(document).on('click', '#nextToStepm3', function (e) {
    e.preventDefault();
    const redirectUrl = window.redirectUrl; // Retrieve stored redirect URL
    if (redirectUrl) {
        window.location.href = redirectUrl;
    } else {
        console.error('Redirect URL is not set');
    }
});
         
            
         
                // Use event delegation for the nextToStep2 button
                $(document).on('click', '#customButton', function(e) {
                    //console.log('#customButton clicked'); // Debugging log  
                    
                $('#screenshotFile').click();
            });



 // Add the copy functionality using jQuery
 $(document).on('click touchend', '.copybank, .digagescopy-button, .digagescopybank-button, .digagesmobcopy-button, .digagescrypcopy-button', function(e) {
    e.preventDefault();

    if (e.type === 'touchend') {
        e.stopPropagation();
    }
    
    let $copyButton = $(this).hasClass('copybank') ? $(this) : $(this).find('.copybank').first();
    if (!$copyButton.length) {
        $copyButton = $(this);
    }
    
    // Store original text
    let originalText = $copyButton.html();
    
    let $container = $(this).closest('.account-container, .digagescopy-container, .digagescopybank-container, .digagesmobcopy-container, .digagescrypcopy-container');
    let $accountNumberDiv = $container.find('.accounnumber, .digagestext-to-copy, .digagestext-to-copybank, .digagesmobtext-to-copy, .digagescryptext-to-copy').first();
    
    if ($accountNumberDiv.length) {
        let textToCopy = $accountNumberDiv.text().trim();
        
        // Try using Clipboard API
        if (navigator.clipboard && window.isSecureContext) {
            navigator.clipboard.writeText(textToCopy)
                .then(() => {
                    // Show check icon
                    $copyButton.html('<i class="bi bi-check-circle-fill tumaz_copied_pop"></i>');
                    
                    // Revert back to original text after 2 seconds
                    setTimeout(() => {
                        $copyButton.html(originalText);
                    }, 2000);
                })
                .catch(err => {
                    console.error('Failed to copy: ', err);
                    // Fallback method
                    fallbackCopyText(textToCopy, $copyButton, originalText);
                });
        } else {
            // Fallback for older browsers
            fallbackCopyText(textToCopy, $copyButton, originalText);
        }
    } else {
        console.error('Account number element not found');
    }
});


            
        });
        
    }

    
    
    // Fallback method for older browsers
    function fallbackCopyText(text, $button, originalText) {
        const textArea = document.createElement('textarea');
        textArea.value = text;
        textArea.style.position = 'fixed';
        textArea.style.top = '0';
        textArea.style.left = '0';
        document.body.appendChild(textArea);
        textArea.focus();
        textArea.select();
        
        try {
            const successful = document.execCommand('copy');
            // Show check icon
            $button.html('<i class="bi bi-check-circle-fill tumaz_copied_pop"></i>');
            
            // Revert back to original text after 2 seconds
            setTimeout(() => {
                $button.html(originalText);
            }, 2000);
        } catch (err) {
            console.error('Fallback: Oops, unable to copy', err);
        }
        
        document.body.removeChild(textArea);
    }

        // Call a function that does something
        digagespoppay();
        if (typeof window.digagesApplyOrderContext === 'function') {
            window.digagesApplyOrderContext();
        }


   // Function to trigger click and run main function
   function triggerClickAndRun() {
    $('.your-button-class').trigger('click');
    digagespoppay();
    
}
 

// Set timeout for 3 seconds, then trigger click and run main function
setTimeout(triggerClickAndRun, 3000); 

});


