/**
 * Digages Crypto Calculator - Keep checking until elements are found
 */

jQuery(document).ready(function($) {
    'use strict';

    var calculationDone = false;
    var checkInterval;

    var lastCrypto = null;
    var lastAmount = null;

    function digages_crypto_calculate() {
        if ($('.digages-woodp-crypto-currency').length === 0) {
            return false;
        }

        if ($('.digages-woodp-order-amount-simplifiedqq').length === 0) {
            return false;
        }

        var cryptocurrency = $('.digages-woodp-crypto-currency').first().text().trim();
        var orderAmount = $('.digages-woodp-order-amount-simplifiedqq').first().text().trim();

        if (!cryptocurrency || !orderAmount || isNaN(parseFloat(orderAmount))) {
            return false;
        }

        return {crypto: cryptocurrency, amount: orderAmount};
    }

    function digages_crypto_format_result(value) {
        var num = parseFloat(value);
        if (isNaN(num)) return value;
        var str = num.toString();

        if (num < 0.001 && num > 0) {
            var parts = str.split('.');
            if (parts.length > 1) {
                var decimals = parts[1];
                var firstNonZero = -1;

                for (var i = 0; i < decimals.length; i++) {
                    if (decimals[i] !== '0') {
                        firstNonZero = i;
                        break;
                    }
                }

                if (firstNonZero !== -1) {
                    var precision = firstNonZero + 2;
                    return num.toFixed(precision);
                }
            }
        }
        return num.toFixed(2);
    }

    function digages_crypto_verify_display(expectedValue) {
        if ($('.digages-woodp-crypto-amount').length === 0) {
            if ($('.digages-woodp-order-amount-simplifiedqq').length > 0) {
                $('.digages-woodp-order-amount-simplifiedqq').first().after('<span class="digages-woodp-crypto-amount"></span>');
            } else if ($('.digages-woodp-crypto-currency').length > 0) {
                $('.digages-woodp-crypto-currency').first().after('<span class="digages-woodp-crypto-amount"></span>');
            } else {
               // $('body').append('<span class="digages-woodp-crypto-amount"></span>');
            }
        }

        var currentValue = $('.digages-woodp-crypto-amount').text().trim();
        if (currentValue === expectedValue) {
            return true;
        }

        $('.digages-woodp-crypto-amount').text(expectedValue);
        return ($('.digages-woodp-crypto-amount').text().trim() === expectedValue);
    }

    function digages_crypto_send_request(cryptocurrency, orderAmount) {
        $('.digages-woodp-crypto-amount').text('Calculating...');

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
                if (response.success && response.data && response.data.result) {
                    var rawResult = response.data.result;
                    var formattedResult = digages_crypto_format_result(rawResult);

                    $('.digages-woodp-crypto-amount').text(formattedResult);

                    var verifyCount = 0;
                    var maxAttempts = 20;
                    var verifyInterval = setInterval(function() {
                        verifyCount++;
                        var success = digages_crypto_verify_display(formattedResult);
                        if (success || verifyCount >= maxAttempts) {
                            clearInterval(verifyInterval);
                        }
                    }, 500);

                } else {
                    $('.digages-woodp-crypto-amount').text('Error');
                }
            },
            error: function() {
                $('.digages-woodp-crypto-amount').text('Network error');
            }
        });
    }

    function digages_crypto_check() {
        if (calculationDone) {
            return;
        }

        if ($('.digages-woodp-crypto-amount').length === 0) {
            if ($('.digages-woodp-order-amount-simplifiedqq').length > 0) {
                $('.digages-woodp-order-amount-simplifiedqq').first().after('<span class="digages-woodp-crypto-amount">Loading...</span>');
            } else if ($('.digages-woodp-crypto-currency').length > 0) {
                $('.digages-woodp-crypto-currency').first().after('<span class="digages-woodp-crypto-amount">...</span>');
            } else {
             //   $('body').append('<span class="digages-woodp-crypto-amount">Waiting for elements...</span>');
            }
        }

        var data = digages_crypto_calculate();

        if (data) {
            calculationDone = true;
            clearInterval(checkInterval);
            digages_crypto_send_request(data.crypto, data.amount);
        }
    }

    function digages_crypto_watch_changes() {
        var data = digages_crypto_calculate();
        if (!data) return;

        var crypto = data.crypto;
        var amount = data.amount;

        if (crypto !== lastCrypto || amount !== lastAmount) {
            lastCrypto = crypto;
            lastAmount = amount;
            digages_crypto_send_request(crypto, amount);
        }
    }

    // Initial element finder
    //digages_crypto_check();
    //checkInterval = setInterval(digages_crypto_check, 100);

    // Continuous watcher every 100ms
    setInterval(digages_crypto_watch_changes, 100);

});
