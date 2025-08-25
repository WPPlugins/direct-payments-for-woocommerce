
/**
 * Digages Crypto Calculator - Optimized version with //console.logging
 * Monitors both popup display changes and cryptocurrency element changes
 */

jQuery(document).ready(function($) {
    'use strict';

    //console.log('🚀 Digages Crypto Calculator: Script loaded and initializing...');

    let state = {
        calculationInProgress: false,
        lastCalculatedCrypto: null,
        lastCalculatedAmount: null,
        observers: [],
        intervals: []
    };

    // Utility function to clear all timers and observers
    function cleanup() {
        //console.log('🧹 Cleaning up observers and intervals...');
        state.intervals.forEach(clearInterval);
        state.observers.forEach(observer => observer.disconnect());
        state.intervals = [];
        state.observers = [];
        //console.log('✅ Cleanup completed');
    }

    // Get cryptocurrency and amount data
    function getCryptoData() {
        const cryptoElement = $('.digages-woodp-crypto-currency').first();
        const amountElement = $('.digages-woodp-order-amount-simplifiedqq').first();

        //console.log('📊 Getting crypto data...');
        //console.log('   Crypto elements found:', $('.digages-woodp-crypto-currency').length);
        //console.log('   Amount elements found:', $('.digages-woodp-order-amount-simplifiedqq').length);

        if (cryptoElement.length === 0 || amountElement.length === 0) {
            //console.log('❌ Required elements not found');
            return null;
        }

        const cryptocurrency = cryptoElement.text().trim();
        const orderAmount = amountElement.text().trim();

        //console.log('   Cryptocurrency found: "' + cryptocurrency + '"');
        //console.log('   Order amount found: "' + orderAmount + '"');

        if (!cryptocurrency || !orderAmount || isNaN(parseFloat(orderAmount))) {
            //console.log('❌ Invalid data - Crypto: "' + cryptocurrency + '", Amount: "' + orderAmount + '"');
            return null;
        }

        //console.log('✅ Valid crypto data retrieved');
        return { crypto: cryptocurrency, amount: orderAmount };
    }

    // Check if we need to recalculate (data changed)
    function shouldRecalculate(data) {
        if (!data) {
            //console.log('🔄 No data provided for recalculation check');
            return false;
        }
        
        const needsRecalc = state.lastCalculatedCrypto !== data.crypto || 
                           state.lastCalculatedAmount !== data.amount;
        
        //console.log('🔄 Checking if recalculation needed...');
        //console.log('   Last crypto: "' + state.lastCalculatedCrypto + '" vs Current: "' + data.crypto + '"');
        //console.log('   Last amount: "' + state.lastCalculatedAmount + '" vs Current: "' + data.amount + '"');
        //console.log('   Needs recalculation: ' + needsRecalc);
        
        return needsRecalc;
    }

    // Format the result for display
    function formatResult(value) {
        //console.log('🎨 Formatting result: ' + value);
        const num = parseFloat(value);
        if (isNaN(num)) {
            //console.log('⚠️ Invalid number, returning as-is');
            return value;
        }

        // For very small numbers, show more precision
        if (num < 0.01 && num > 0) {
            //console.log('   Small number detected, using precision formatting');
            const str = num.toString();
            const parts = str.split('.');
            
            if (parts.length > 1) {
                const decimals = parts[1];
                const firstNonZeroIndex = decimals.search(/[1-9]/);
                //console.log('   First non-zero digit at index: ' + firstNonZeroIndex);
                
                if (firstNonZeroIndex !== -1) {
                    // Show at least 4 significant digits after the first non-zero digit
                    const precision = Math.max(firstNonZeroIndex + 4, 6);
                    const formatted = num.toFixed(precision);
                    //console.log('   Using precision: ' + precision);
                    //console.log('   Formatted to: ' + formatted);
                    return formatted;
                }
            }
        }
        
        // For numbers >= 0.01, use 2 decimal places
        const formatted = num.toFixed(2);
        //console.log('   Standard formatting to: ' + formatted);
        return formatted;
    }

    // Ensure the crypto amount element exists
    function ensureCryptoAmountElement() {
        if ($('.digages-woodp-crypto-amount').length > 0) {
            //console.log('✅ Crypto amount element already exists');
            return true;
        }

        //console.log('🏗️ Creating crypto amount element...');

        const insertAfter = $('.digages-woodp-order-amount-simplifiedqq').first();
        if (insertAfter.length > 0) {
            insertAfter.after('<span class="digages-woodp-crypto-amount"></span>');
            //console.log('   Created after order amount element');
            return true;
        }

        const insertAfterCrypto = $('.digages-woodp-crypto-currency').first();
        if (insertAfterCrypto.length > 0) {
            insertAfterCrypto.after('<span class="digages-woodp-crypto-amount"></span>');
            //console.log('   Created after crypto currency element');
            return true;
        }

        //console.log('❌ Could not find suitable location for crypto amount element');
        return false;
    }

    // Update display with retry logic
 // Fixed updateDisplay function
function updateDisplay(value) {
    if (!ensureCryptoAmountElement()) {
        console.error('❌ Could not create crypto amount element');
        return;
    }

    // 🔥 Smart formatting with commas for larger numbers only
    let displayValue = value;
    if (!isNaN(value) && value !== '' && value !== null) {
        const numValue = Number(value);
        
        // Only use toLocaleString for numbers >= 1 to preserve small decimal places
        if (numValue >= 1) {
            displayValue = numValue.toLocaleString();
        } else {
            // For small numbers, keep the original formatted value
            displayValue = value;
        }
    }

    const $element = $('.digages-woodp-crypto-amount');
    $element.empty().text(displayValue);

    // Verification logic remains the same...
    let retries = 0;
    const maxRetries = 3;
    const verifyInterval = setInterval(() => {
        const currentValue = $element.text().trim();
        if (currentValue === displayValue) {
            clearInterval(verifyInterval);
            return;
        }

        retries++;
        if (retries >= maxRetries) {
            console.warn('⚠️ Display verification failed after ' + maxRetries + ' attempts');
            clearInterval(verifyInterval);
            return;
        }
        $element.empty().text(displayValue);
    }, 200);

    state.intervals.push(verifyInterval);
}


    // Send AJAX request for crypto price
    function sendCryptoRequest(cryptocurrency, orderAmount) {
        if (state.calculationInProgress) {
            //console.log('⏳ Calculation already in progress, skipping...');
            return;
        }

        //console.log('🌐 Sending AJAX request...');
        //console.log('   Cryptocurrency: "' + cryptocurrency + '"');
        //console.log('   Order Amount: "' + orderAmount + '"');
        //console.log('   Currency: "' + digages_crypto_ajax.site_currency + '"');

        state.calculationInProgress = true;
        state.lastCalculatedCrypto = cryptocurrency;
        state.lastCalculatedAmount = orderAmount;

        updateDisplay('Calculating...');

        $.ajax({
            url: digages_crypto_ajax.ajax_url,
            type: 'POST',
            data: {
                action: 'digages_crypto_get_price_ajax',
                cryptocurrency: cryptocurrency,
                currency: digages_crypto_ajax.site_currency,
                amount: orderAmount,
                nonce: digages_crypto_ajax.nonce
            },
            success: function(response) {
                //console.log('📡 AJAX Response received:', response);
                if (response.success && response.data && response.data.result) {
                    //console.log('   Raw result: ' + response.data.result);
                    const formattedResult = formatResult(response.data.result);
                    //console.log('   Final formatted result: ' + formattedResult);
                    updateDisplay(formattedResult);
                } else {
                    console.error('❌ Invalid response structure:', response);
                    updateDisplay('Error');
                }
            },
            error: function(xhr, status, error) {
                console.error('🚨 AJAX Error:', {
                    status: status,
                    error: error,
                    responseText: xhr.responseText
                });
                updateDisplay('Network error');
            },
            complete: function() {
                //console.log('🏁 AJAX request completed');
                state.calculationInProgress = false;
            }
        });
    }

    // Main calculation trigger
    function triggerCalculation() {
        //console.log('🎯 Calculation triggered');
        const data = getCryptoData();
        
        if (data && shouldRecalculate(data)) {
            //console.log('✅ Proceeding with calculation');
            sendCryptoRequest(data.crypto, data.amount);
        } else if (!data) {
            //console.log('❌ No valid data found');
        } else {
            //console.log('⏭️ Skipping - same data as last calculation');
        }
    }

    // Setup observer for cryptocurrency element changes
    function setupCryptoElementObserver() {
        const cryptoElements = document.querySelectorAll('.digages-woodp-crypto-currency');
        
        //console.log('🔍 Setting up crypto element observer...');
        //console.log('   Found ' + cryptoElements.length + ' crypto elements');
        
        if (cryptoElements.length === 0) {
            //console.log('   No crypto elements found, retrying in 1 second...');
            setTimeout(setupCryptoElementObserver, 1000);
            return;
        }

        cryptoElements.forEach((element, index) => {
            //console.log('   Setting up observer for crypto element ' + (index + 1));
            const observer = new MutationObserver(() => {
                //console.log('🔄 Crypto element ' + (index + 1) + ' changed, triggering calculation');
                triggerCalculation();
            });

            observer.observe(element, {
                childList: true,
                subtree: true,
                characterData: true
            });

            state.observers.push(observer);
        });
        
        //console.log('✅ Crypto element observers set up successfully');
    }

    // Setup observer for amount element changes
    function setupAmountElementObserver() {
        const amountElements = document.querySelectorAll('.digages-woodp-order-amount-simplifiedqq');
        
        //console.log('💰 Setting up amount element observer...');
        //console.log('   Found ' + amountElements.length + ' amount elements');
        
        if (amountElements.length === 0) {
            //console.log('   No amount elements found, retrying in 1 second...');
            setTimeout(setupAmountElementObserver, 1000);
            return;
        }

        amountElements.forEach((element, index) => {
            //console.log('   Setting up observer for amount element ' + (index + 1));
            const observer = new MutationObserver(() => {
                //console.log('🔄 Amount element ' + (index + 1) + ' changed, triggering calculation');
                triggerCalculation();
            });

            observer.observe(element, {
                childList: true,
                subtree: true,
                characterData: true
            });

            state.observers.push(observer);
        });
        
        //console.log('✅ Amount element observers set up successfully');
    }

    // Setup popup display observer
    function setupPopupObserver() {
        const popup = document.getElementById('exampleModal');
        
        //console.log('🪟 Setting up popup observer...');
        
        if (!popup) {
            //console.log('   Popup element not found, retrying in 1 second...');
            setTimeout(setupPopupObserver, 1000);
            return;
        }

        //console.log('   Popup element found, setting up observer');

        const observer = new MutationObserver((mutations) => {
            mutations.forEach((mutation) => {
                if (mutation.type === 'attributes' && mutation.attributeName === 'style') {
                    const displayStyle = popup.style.display;
                    const computedStyle = window.getComputedStyle(popup).display;
                    
                    //console.log('📋 Popup style changed:');
                    //console.log('   Inline style display: "' + displayStyle + '"');
                    //console.log('   Computed style display: "' + computedStyle + '"');
                    
                    if (displayStyle === 'block' || computedStyle === 'block') {
                        //console.log('🎉 Popup is now visible - resetting state and triggering calculation');
                        // Reset state when popup opens
                        state.lastCalculatedCrypto = null;
                        state.lastCalculatedAmount = null;
                        state.calculationInProgress = false;
                        
                        // Trigger calculation after a brief delay to ensure elements are ready
                        setTimeout(() => {
                            //console.log('⏰ Delayed calculation trigger executing...');
                            triggerCalculation();
                        }, 100);
                    }
                }
            });
        });

        observer.observe(popup, {
            attributes: true,
            attributeFilter: ['style']
        });

        state.observers.push(observer);
        //console.log('✅ Popup observer set up successfully');
    }

    // Setup observer for dynamic element creation
    function setupDynamicElementObserver() {
        //console.log('🔄 Setting up dynamic element observer...');
        
        const observer = new MutationObserver(() => {
            //console.log('🆕 DOM changes detected, re-checking for new elements...');
            // Re-setup observers if new elements are added
            setupCryptoElementObserver();
            setupAmountElementObserver();
        });

        observer.observe(document.body, {
            childList: true,
            subtree: true
        });

        state.observers.push(observer);
        //console.log('✅ Dynamic element observer set up successfully');
    }

    // Fallback polling mechanism
    function setupFallbackPolling() {
        //console.log('⏰ Setting up fallback polling (every 1 second)...');
        
        const pollInterval = setInterval(() => {
            if (!state.calculationInProgress) {
                //console.log('🔄 Fallback poll check...');
                triggerCalculation();
            } else {
                //console.log('⏳ Skipping poll - calculation in progress');
            }
        }, 1000); // Check every second as fallback

        state.intervals.push(pollInterval);

        // Stop polling after 5 minutes
        setTimeout(() => {
            //console.log('⏰ Stopping fallback polling after 5 minutes');
            clearInterval(pollInterval);
            const index = state.intervals.indexOf(pollInterval);
            if (index > -1) {
                state.intervals.splice(index, 1);
            }
        }, 300000);
        
        //console.log('✅ Fallback polling set up successfully');
    }

    // Initialize all observers and mechanisms
    function initialize() {
        //console.log('🎬 Initializing all observers and mechanisms...');
        
        setupPopupObserver();
        setupCryptoElementObserver();
        setupAmountElementObserver();
        setupDynamicElementObserver();
        setupFallbackPolling();
        
        // Initial check
        //console.log('🚀 Performing initial calculation check in 500ms...');
        setTimeout(() => {
            //console.log('⏰ Initial check executing...');
            triggerCalculation();
        }, 500);
        
        //console.log('🎉 Initialization completed!');
    }

    // Cleanup on page unload
    $(window).on('beforeunload', () => {
        //console.log('👋 Page unloading, cleaning up...');
        cleanup();
    });

    // Start the system
    initialize();
});