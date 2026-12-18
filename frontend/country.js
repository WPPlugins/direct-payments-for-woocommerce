
jQuery(document).ready(function($) {
    // Store the original amount when page loads
    var originalAmount = 0;
    var originalCurrency = '';
    var isCustomCurrencyActive = false;
    var customCurrency = '';
    var customAmount = '';
    var customAmountt = '';
    var lastProcessedCurrency = ''; // Track the last processed currency to avoid unnecessary AJAX calls

    function truncateToDecimals(num, decimals) {
    const factor = Math.pow(10, decimals);
    return Math.floor(num * factor) / factor;
}

    
    // Find the first element with actual content to get original values
    $('.digages-woodp-order-amount').each(function() {
        var amount = parseFloat($(this).text().replace(/[^\d.-]/g, ''));
        if (amount > 0 && originalAmount === 0) {
            originalAmount = amount;
        }
    });
    
    $('.digages-woodp-order-currency').each(function() {
        var currency = $(this).text().trim();
        if (currency && originalCurrency === '') {
            originalCurrency = currency;
        }
    });
    
    //console.log('Original amount:', originalAmount);
    //console.log('Original currency:', originalCurrency);
    
    // AGGRESSIVE: Override all potential DOM manipulation functions
    var originalTextContent = Object.getOwnPropertyDescriptor(Node.prototype, 'textContent');
    var isUpdatingCustomValues = false;
    
    function forceUpdateCustomValues() {
        if (!isCustomCurrencyActive) return;
        
        isUpdatingCustomValues = true; // Prevent recursive calls
        
        // Force update all currency elements
        document.querySelectorAll('.digages-woodp-order-currency').forEach(function(element) {
            if (element.textContent !== customCurrency) {
                //console.log('Force updating currency element from', element.textContent, 'to', customCurrency);
                element.textContent = customCurrency;
                
            }
        });
        
        // Force update all amount elements  
        document.querySelectorAll('.digages-woodp-order-amount').forEach(function(element) {
            if (element.textContent !== customAmount) {
                //console.log('Force updating amount element from', element.textContent, 'to', customAmount);
                //customAmountt = customAmount;
                customAmountt = parseFloat(customAmount);
                element.textContent = customAmountt.toLocaleString();
            }
        });
        
        // Update simplified amount elements
        var numericCustomAmount = parseFloat(customAmount.replace(/,/g, ''));
        var simplifiedAmount = (numericCustomAmount % 1 === 0) ? 
            Math.floor(numericCustomAmount).toString() : numericCustomAmount.toString();
            
        document.querySelectorAll('.digages-woodp-order-amount-simplified').forEach(function(element) {
            if (element.textContent !== simplifiedAmount) {
                //console.log('Force updating simplified amount element to', simplifiedAmount);
                element.textContent = simplifiedAmount;
            }
        });
        
        isUpdatingCustomValues = false;
    }
    
    // Override textContent setter to prevent external changes to our elements
    Object.defineProperty(Node.prototype, 'textContent', {
        get: originalTextContent.get,
        set: function(value) {
            // If this is one of our custom currency/amount elements and we're in custom mode
            if (isCustomCurrencyActive && !isUpdatingCustomValues) {
                if (this.classList && (
                    this.classList.contains('digages-woodp-order-currency') ||
                    this.classList.contains('digages-woodp-order-amount') ||
                    this.classList.contains('digages-woodp-order-amount-simplified')
                )) {
                    //console.log('BLOCKED attempt to change custom element:', this.className, 'from', this.textContent, 'to', value);
                    return; // Block the change
                }
            }
            // Allow normal changes for other elements
            originalTextContent.set.call(this, value);
        }
    });
    
    // Clear all existing intervals that might be interfering
    var highestIntervalId = setInterval(function(){}, 1);
    for (var i = 1; i <= highestIntervalId; i++) {
        if (i % 10 === 0) { // Only clear some intervals to avoid breaking everything
            clearInterval(i);
        }
    }
    
    // Start our own aggressive updater
    var customUpdater = setInterval(forceUpdateCustomValues, 1); // Every 1ms to match the monitoring function
    
    // Function to process currency change
    function processCurrencyChange(selectedCurrency) {
        // Avoid processing the same currency multiple times
        if (selectedCurrency === lastProcessedCurrency) {
            return;
        }
        
        lastProcessedCurrency = selectedCurrency;
        
        if (!selectedCurrency) {
            // Reset to original values
            isCustomCurrencyActive = false;
            return;
        }
        
        //console.log('Processing currency:', selectedCurrency);
        
        const config = window.woodpCurrencyAjax || window.digagesPopupAjax;
        if (!config || !config.ajaxurl || !config.nonce) { lastProcessedCurrency = null; return; }
        // Send AJAX request to check currency availability for each payment type
        $.ajax({
            url: config.ajaxurl,
            type: 'POST',
            data: {
                action: 'digages_check_currency_availability',
                currency: selectedCurrency,
                nonce: config.nonce
            },
            success: function(response) {
                if (response.success) {
                    var availability = response.data;
                    
                    //console.log('Availability response:', availability);
                    
                    // Calculate new amount using the exchange rate from PHP
                    var newAmount = originalAmount * availability.exchange_rate;
                    var decimals = availability.decimals || 2;
                    
                    // Set custom values and activate custom currency mode
                    customCurrency = availability.selected_currency;
                                        // Truncate instead of rounding
                    customAmount = truncateToDecimals(newAmount, decimals).toString();
                    
                    //console.log('Setting custom currency:', customCurrency);
                    //console.log('Setting custom amount:', customAmount);
                    
                    // FIRST update the values, THEN activate protection
                    forceUpdateCustomValues();
                    isCustomCurrencyActive = true;
                    
                    // Show/hide payment method tabs based on availability
                    handlePaymentMethodVisibility(availability);
                    
                    // Verify after a short delay
                    setTimeout(function() {
                        //console.log('=== VERIFICATION CHECK ===');
                        document.querySelectorAll('.digages-woodp-order-currency').forEach(function(element, index) {
                            //console.log('Currency element', index, 'shows:', '"' + element.textContent + '"');
                        });
                        
                        document.querySelectorAll('.digages-woodp-order-amount').forEach(function(element, index) {
                            //console.log('Amount element', index, 'shows:', '"' + element.textContent + '"');
                        });
                        //console.log('=== END VERIFICATION ===');
                    }, 500);
                    
                } else {
                    console.error('Failed to check currency availability:', response.data.message);
                }
            },
            error: function(xhr, status, error) {
                console.error('AJAX error:', error);
            }
        });
    }
    
    // Event handler for currency selector change
    $(document).on('change', '#bank_currency', function() {
        var selectedCurrency = $(this).val();
        processCurrencyChange(selectedCurrency);
    });
    
    // NEW: Interval to check currency value every 200ms
    setInterval(function() {
        var currentCurrency = $('#bank_currency').val();
        processCurrencyChange(currentCurrency);
    }, 200);
     
    // Function to show/hide payment methods based on currency availability
    function handlePaymentMethodVisibility(availability) {
        
        // Handle Bank Transfer tab
        if (availability.bank === true) {  
            $('.digages-bank-country-cal').show(); 
            $('.digages-woodp-no-currency-textwew').hide();
            //console.log('Bank transfer available for this currency');
        } else { 
            $('.digages-bank-country-cal').hide();
            $('.digages-woodp-no-currency-textwew').show();
            //console.log('Bank transfer NOT available for this currency');
        }
        
        // Handle Mobile Money tab
        if (availability.mobile === true) { 
            
            $('.digages-mob-country-cal').show(); 
            $('.digages-woodp-no-currency-textwew-mob').hide(); 
        } else {  
            $('.digages-mob-country-cal').hide(); 
            $('.digages-woodp-no-currency-textwew-mob').show();  
            //console.log('Mobile money NOT available for this currency');
        }
        
        // Handle Crypto tab
        if (availability.crypto === true) {          
            // $('.digages-crypto-country-cal').show(); 
            // $('.digages-woodp-no-currency-textwew-crypto').hide(); 
        } else {  
            // $('.digages-crypto-country-cal').hide(); 
            // $('.digages-woodp-no-currency-textwew-crypto').show();  
            //console.log('Crypto NOT available for this currency');
        }
        
        // Handle P2P tabs
        if (availability.p2p === true) { 
            
            $('.digages-pppm-country-cal').show(); 
            $('.digages-woodp-no-currency-textwew-ppp').hide(); 
        } else {  
            $('.digages-pppm-country-cal').hide(); 
            $('.digages-woodp-no-currency-textwew-ppp').show();  
            //console.log('P2P NOT available for this currency');
        }
    }
});