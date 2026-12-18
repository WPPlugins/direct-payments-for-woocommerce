jQuery(document).ready(function($) {
    // Debug: Log jQuery version to ensure we're using WordPress's core jQuery
    //console.log('jQuery version:', $.fn.jquery);

    // HTML5 Drag and Drop for sorting table rows
    const tableBody = document.getElementById('sortable-currencies');
    const rows = tableBody.querySelectorAll('tr[data-currency]');

    rows.forEach(row => {
        // Make each row draggable
        row.setAttribute('draggable', true);

        // Add dragstart event listener
        row.addEventListener('dragstart', function(e) {
            e.target.classList.add('dragging');
            e.dataTransfer.setData('text/plain', e.target.dataset.currency);
        });

        // Add dragend event listener
        row.addEventListener('dragend', function(e) {
            e.target.classList.remove('dragging');
        });

        // Add dragover event listener to allow dropping
        row.addEventListener('dragover', function(e) {
            e.preventDefault();
            const draggingRow = tableBody.querySelector('.dragging');
            const rect = e.target.closest('tr').getBoundingClientRect();
            const midpoint = rect.top + rect.height / 2;

            // Insert placeholder before or after based on cursor position
            if (e.clientY < midpoint) {
                e.target.closest('tr').before(createPlaceholder());
            } else {
                e.target.closest('tr').after(createPlaceholder());
            }
        });

        // Add dragleave event listener to remove placeholder
        row.addEventListener('dragleave', function(e) {
            removePlaceholder();
        });

        // Add drop event listener
        row.addEventListener('drop', function(e) {
            e.preventDefault();
            const currency = e.dataTransfer.getData('text/plain');
            const draggingRow = tableBody.querySelector(`tr[data-currency="${currency}"]`);
            const placeholder = tableBody.querySelector('.drag-placeholder');

            if (placeholder) {
                placeholder.replaceWith(draggingRow);
            }

            // Collect new order and send AJAX request
            const order = Array.from(tableBody.querySelectorAll('tr[data-currency]'))
                .map(row => row.dataset.currency)
                .filter(currency => currency && currency.length > 0);

            //console.log('New order:', order);

            // Send AJAX request to update order
            $.ajax({
                url: woodpadmincurrenciesAjax.ajaxurl,
                type: 'POST',
                data: {
                    action: 'update_currency_order',
                    order: order,
                    nonce: woodpadmincurrenciesAjax.nonce
                },
                success: function(response) {
                    if (response.success) {
                        $('<div class="notice notice-success is-dismissible"><p>Currency order saved!</p></div>')
                            .insertAfter('.digages-woodp-messages-bg-title')
                            .delay(3000)
                            .fadeOut();
                    } else {
                        console.error('Failed to save order:', response.data);
                        alert('Failed to save order: ' + response.data);
                    }
                },
                error: function(xhr, status, error) {
                    console.error('AJAX error saving order:', error);
                    alert(wp.i18n.__("Error saving order", "direct-payments-for-woocommerce"));
                }
            });
        });
    });

    // Helper function to create a placeholder row
    function createPlaceholder() {
        removePlaceholder(); // Remove existing placeholder
        const placeholder = document.createElement('tr');
        placeholder.className = 'drag-placeholder';
        placeholder.innerHTML = '<td colspan="5"></td>'; // Adjust colspan based on your table
        return placeholder;
    }

    // Helper function to remove placeholder
    function removePlaceholder() {
        const placeholder = tableBody.querySelector('.drag-placeholder');
        if (placeholder) {
            placeholder.remove();
        }
    }

    // Fetch individual rate
    $(document).on('click', '.fetch-rate-btn', function() {
        var currency = $(this).data('currency');
        var button = $(this);

        button.prop('disabled', true).text(wp.i18n.__("Fetching...", "direct-payments-for-woocommerce"));

        $.ajax({
            url: woodpadmincurrenciesAjax.ajaxurl,
            type: 'POST',
            data: {
                action: 'fetch_exchange_rate',
                from: woodpadmincurrenciesAjax.currency,
                to: currency,
                nonce: woodpadmincurrenciesAjax.nonce
            },
            success: function(response) {
                if (response.success) {
                    $('#rate-' + currency).val(response.data.rate.toFixed(6));
                } else {
                    alert('Failed to fetch exchange rate: ' + response.data);
                }
            },
            error: function() {
                alert(wp.i18n.__("AJAX error occurred", "direct-payments-for-woocommerce"));
            },
            complete: function() {
                button.prop('disabled', false).text(wp.i18n.__("Fetch Rate", "direct-payments-for-woocommerce"));
            }
        });
    });

    // Save individual rate
    $(document).on('click', '.save-rate-btn', function() {
        var currency = $(this).data('currency');
        var rate = $('#rate-' + currency).val();
        var decimals = $('#decimals-' + currency).val();
        var button = $(this);

        if (!rate || isNaN(rate)) {
            alert(wp.i18n.__("Please enter a valid exchange rate", "direct-payments-for-woocommerce"));
            return;
        }

        button.prop('disabled', true).text(wp.i18n.__("Saving...", "direct-payments-for-woocommerce"));

        $.ajax({
            url: woodpadmincurrenciesAjax.ajaxurl,
            type: 'POST',
            data: {
                action: 'save_currency_rate',
                currency: currency,
                rate: parseFloat(rate),
                decimals: parseInt(decimals),
                nonce: woodpadmincurrenciesAjax.nonce
            },
            success: function(response) {
                if (response.success) {
                    alert(wp.i18n.__("Rate saved successfully", "direct-payments-for-woocommerce"));
                } else {
                    alert('Failed to save rate: ' + response.data);
                }
            },
            error: function() {
                alert(wp.i18n.__("AJAX error occurred", "direct-payments-for-woocommerce"));
            },
            complete: function() {
                button.prop('disabled', false).text(wp.i18n.__("Save", "direct-payments-for-woocommerce"));
            }
        });
    });

    // Fetch all rates
    $('#fetch-all-rates').click(function() {
        var button = $(this);
        button.prop('disabled', true).text(wp.i18n.__("Fetching All Rates...", "direct-payments-for-woocommerce"));
        //console.log('Fetching all rates...');

        $.ajax({
            url: woodpadmincurrenciesAjax.ajaxurl,
            type: 'POST',
            data: {
                action: 'fetch_all_rates',
                nonce: woodpadmincurrenciesAjax.nonce
            },
            success: function(response) {
                if (response.success) {
                    var count = 0;
                    $.each(response.data, function(currency, rate) {
                        $('#rate-' + currency).val(rate.toFixed(6));
                        count++;
                    });
                    alert('Successfully fetched ' + count + ' exchange rates');
                } else {
                    alert('Failed to fetch rates: ' + response.data);
                }
            },
            error: function() {
                alert(wp.i18n.__("AJAX error occurred", "direct-payments-for-woocommerce"));
            },
            complete: function() {
                button.prop('disabled', false).text(wp.i18n.__("Fetch All Rates", "direct-payments-for-woocommerce"));
            }
        });
    });
});
// Debug AJAX calls
