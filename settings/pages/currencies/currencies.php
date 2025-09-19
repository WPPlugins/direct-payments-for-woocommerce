<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit; // Exit if accessed directly.
}
// phpcs:disable 

// Enqueue jQuery UI for drag and drop functionality
wp_enqueue_script('jquery-ui-sortable');
wp_enqueue_style('wp-jquery-ui-dialog');



// // Get WooCommerce currencies
// function get_woocommerce_currencies() {
//     if (!function_exists('get_woocommerce_currencies')) {
//         return array();
//     }
//     return get_woocommerce_currencies();
// }

// Get default currency
$default_currency = get_woocommerce_currency();
$all_currencies = get_woocommerce_currencies();

// Fetch saved options
$selected_currencies = get_option('digages_fiat_currencies', array($default_currency));
$exchange_rate_mode = get_option('digages_exchange_rate_mode', 'auto-update');
$geo_currency = get_option('digages_geo_currency', false);
$digages_currency_conversion = get_option('digages_currency_conversion', false);
$currency_rates = get_option('digages_currency_rates', array());
$currency_order = get_option('digages_currency_order', array());

// Ensure default currency is always first and included
if (!in_array($default_currency, $selected_currencies)) {
    array_unshift($selected_currencies, $default_currency);
}



// Handle form submission
if (isset($_SERVER['REQUEST_METHOD']) && $_SERVER['REQUEST_METHOD'] == 'POST' && 
    isset($_POST['currency_settings_nonce']) && wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['currency_settings_nonce'])), 'save_currency_settings')) {
    
    if (isset($_POST['action'])) {
        $action = sanitize_text_field($_POST['action']);
        
        if ($action === 'save_options' || $action === 'save_and_update') {
            // Save fiat currencies
            if (isset($_POST['digages_fiat_currencies'])) {
                $currencies = array_map('sanitize_text_field', wp_unslash($_POST['digages_fiat_currencies']));
                // Ensure default currency is always included
                if (!in_array($default_currency, $currencies)) {
                    array_unshift($currencies, $default_currency);
                }
                update_option('digages_fiat_currencies', $currencies);
            }
            
            // Save exchange rate mode
            if (isset($_POST['digages_exchange_rate_mode'])) {
                update_option('digages_exchange_rate_mode', sanitize_text_field(wp_unslash($_POST['digages_exchange_rate_mode'])));
            }
            
            // Save geo currency
            $geo_currency_value = isset($_POST['digages_geo_currency']) ? true : false;
            update_option('digages_geo_currency', $geo_currency_value);

            $digages_currency_conversion_value = isset($_POST['digages_currency_conversion']) ? true : false;
            update_option('digages_currency_conversion', $digages_currency_conversion_value);
            
            if ($action === 'save_and_update') {
                // Save input values from the form (not fetch from API)
                $selected_currencies = get_option('digages_fiat_currencies', array($default_currency));
                $currency_rates = get_option('digages_currency_rates', array());
                
                foreach ($selected_currencies as $currency) {
                    //if ($currency === $default_currency) continue;
                    
                    // Get values from form inputs
                    $rate = isset($_POST['rate_' . $currency]) ? floatval($_POST['rate_' . $currency]) : 1.00;
                    $decimals = isset($_POST['decimals_' . $currency]) ? intval($_POST['decimals_' . $currency]) : 2;
                    
                    $currency_rates[$currency] = array(
                        'rate' => $rate,
                        'decimals' => $decimals,
                        'updated' => current_time('mysql')
                    );
                }
                
                update_option('digages_currency_rates', $currency_rates);
            }
            
            echo '<div class="digages_messages_updated digages_messages_notice"><p>Settings saved successfully!</p></div>';
        }
    }
    
    // Refresh data
    $selected_currencies = get_option('digages_fiat_currencies', array($default_currency));
    $exchange_rate_mode = get_option('digages_exchange_rate_mode', 'auto-update');
    $geo_currency = get_option('digages_geo_currency', false);
    $digages_currency_conversion = get_option('digages_geo_currency', true); 
    $currency_rates = get_option('digages_currency_rates', array());
}

// Order currencies based on saved order

// Order currencies based on saved order - REPLACE THIS ENTIRE SECTION
$currency_order = get_option('digages_currency_order', array());
$ordered_currencies = array();

// First, ensure default currency is always first
if (!in_array($default_currency, $ordered_currencies)) {
    $ordered_currencies[] = $default_currency;
}

// Then add currencies based on saved order
if (!empty($currency_order)) {
    foreach ($currency_order as $currency) {
        if (in_array($currency, $selected_currencies) && $currency !== $default_currency) {
            $ordered_currencies[] = $currency;
        }
    }
}

// Add any remaining currencies that weren't in the saved order
foreach ($selected_currencies as $currency) {
    if (!in_array($currency, $ordered_currencies)) {
        $ordered_currencies[] = $currency;
    }
}

$fetch = plugins_url('../../../assets/img/fetch.svg', __FILE__);
$fetch2 = plugins_url('../../../assets/img/fetch2.svg', __FILE__);
$dragicon = plugins_url('../../../assets/img/drag.svg', __FILE__);    

// Use the ordered currencies for display
$selected_currencies = $ordered_currencies;
?>

<div class="wrap">
    <div class="digages-woodp-messages-bg-title">Currencies</div>
    
    <form method="post" action="" id="currency-settings-form">
        <?php wp_nonce_field('save_currency_settings', 'currency_settings_nonce'); ?>
        
        <div class="digages-woodp-messages-bg">
            <!-- Fiat Currencies Selection -->
            <div class="digages-woodp-messages-bg-item">
                <div class="digages-woodp-messages-bg-item-left"><b>Fiat Currencies</b></div>
                <div class="digages-woodp-messages-bg-item-right">
                    <div style="width:328px !important;">
                    <select class="digages_general_form_select" name="digages_fiat_currencies[]" id="fiat-currencies-select" >
                        <?php foreach ($all_currencies as $code => $name): ?>
                            <?php if ($code === $default_currency): ?>
                                <option value="<?php echo esc_attr($code); ?>" selected >
                                    <?php echo esc_html($name . ' (' . $code . ') - Default'); ?>
                                </option>
                            <?php endif; ?>
                        <?php endforeach; ?>

                    </select>
                        </div>
                        <div>
                            <a href="https://digages.com/direct-payments-for-woocommerce/" target="_blank" style="text-decoration: underline !important;">Upgrade to PRO</a> to add multiple currencies</p>
                        </div>
                </div>
            </div>
            
            <!-- Exchange Rates Mode -->
            <div class="digages-woodp-messages-bg-item">
                <div class="digages-woodp-messages-bg-item-left"><b>Exchange Rates</b></div>
                <div class="digages-woodp-messages-bg-item-right">
                    <select name="digages_exchange_rate_mode" style="width:348px !important;">
                        <option value="auto-update" <?php selected($exchange_rate_mode, 'auto-update'); ?>>Auto-update</option>
                        <option value="manual" <?php selected($exchange_rate_mode, 'manual'); ?>>Manual</option>
                    </select>
                </div>
            </div>
            
            <!-- Geo-currency Checkbox -->
            <div class="digages-woodp-messages-bg-item">
                <div class="digages-woodp-messages-bg-item-left"><b>Geo-currency</b></div>
                <div class="digages-woodp-messages-bg-item-right">
                    <div class="digages-onboard-agree">
                        <label class="digages-onboard-checkbox-container digages-onboard-checkbox-containerdataus">
                            <input type="checkbox" name="digages_geo_currency" value="1" <?php checked($geo_currency, true); ?>  /> 
                            <span class="digages-onboard-checkmark"></span>
                            <span class="digages-onboard-text">
                                Enable Geo-Currency
                            </span>
                        </label>
                    </div>
                    <div class="digages-onboard-text-main"> 
                        This automatically selects the payment currency using the customer’s billing location when multiple currencies are available.
                    </div>
                </div>
            </div>

            
            <!-- Geo-currency Checkbox -->
            <div class="digages-woodp-messages-bg-item">
                <div class="digages-woodp-messages-bg-item-left"><b>Currency Switcher</b></div>
                <div class="digages-woodp-messages-bg-item-right">
                    <div class="digages-onboard-agree">
                        <label class="digages-onboard-checkbox-container digages-onboard-checkbox-containerdataus">
                            <input type="checkbox" name="digages_currency_conversion" value="1" <?php checked($digages_currency_conversion, true); ?>  /> 
                            <span class="digages-onboard-checkmark"></span>
                            <span class="digages-onboard-text">
                                Show Currency Switcher
                            </span>
                        </label>
                    </div>
                    <div class="digages-onboard-text-main"> 
                        This allows customers to switch to different currencies on the payment popup.
                    </div>
                </div>
            </div>
        
            <!-- Geo-currency Checkbox -->
            <div class="digages-woodp-messages-bg-item">
                <div class="digages-woodp-messages-bg-item-left">
                    <div><b>Currency details</b></div>
                    <div> To add a currency to this list, select it from the <a href="#" style="text-decoration: underline !important;">Fiat Currencies</a> section above </div>
                        <div>
                            <button type="button" id="fetch-all-rates" class="trddbtnot22 digages_currency_all_fetch"><div><img src="<?php echo esc_url($fetch2) ?>" /></div><div>Fetch Rate</div></button> 
                        </div>

                </div>


                <div class="digages-woodp-messages-bg-item-right">  

        <!-- Currency Rates Table --> 
            <table class="wp-list-table widefat fixed striped" id="currency-rates-table" style="border-collapse: collapse; table-layout: auto;">
                <thead>
                    <tr>
                        <th ><i class="bi bi-arrow-down-up" disabled></i></th>
                        <th>Currency</th>
                        <th>Exchange Rate</th>
                        <th>Decimals</th>
                        <th th>
                    </tr>
                </thead>
                <tbody id="sortable-currencies">
                    <?php foreach ($selected_currencies as $currency): ?>
                        <tr data-currency="<?php echo esc_attr($currency); ?>">
                            <td class="drag-handle" style="cursor: move;"><img src="<?php echo esc_url($dragicon) ?>" /></td>
                            <td>
                                <?php 
                                echo wp_kses_post($all_currencies[$currency] . ' | <b>' . $currency . '</b> | ' . digages_woodp_get_currency_symbol($currency)); 
                                ?>
                            </td>
                            <td>
                                <?php if ($currency === $default_currency): ?>
                                    <input type="text" value="1.00" disabled style="width: 100px;" />
                                <?php else: ?>
                                    <input type="text" 
                                        name="rate_<?php echo esc_attr($currency); ?>"
                                        id="rate-<?php echo esc_attr($currency); ?>" 
                                        value="<?php echo isset($currency_rates[$currency]['rate']) ? esc_attr($currency_rates[$currency]['rate']) : '1.00'; ?>" 
                                        style="width: 108px;" />
                                <?php endif; ?>
                            </td>
                            <td>
                                <input type="number" 
                                       name="decimals_<?php echo esc_attr($currency); ?>"
                                       id="decimals-<?php echo esc_attr($currency); ?>" 
                                       value="<?php echo isset($currency_rates[$currency]['decimals']) ? esc_attr($currency_rates[$currency]['decimals']) : '2'; ?>" 
                                       min="0" max="8" style="width: 80px;" />
                            </td>
                            <td>
                                <?php if ($currency === $default_currency): ?> 
                                    <div class="digages_currency_single_bg">
                                    <div><button type="button" class="fetch-rate-btn digages_currency_single_fetch2" data-currency="<?php echo esc_attr($currency); ?>"> 
                                    <div><img src="<?php echo esc_url($fetch) ?>" /></div><div>Fetch Rate</div></button></div>
                                    <div>|</div>
                                    <div><button type="button" class="save-rate-btn digages_currency_single_save" data-currency="<?php echo esc_attr($currency); ?>"><div><i class="bi bi-check-circle-fill"></i></div><div>Save</div></button></div>
                                    </div> 
                                <?php else: ?>
                                    <div class="digages_currency_single_bg">
                                    <div><button type="button" class="fetch-rate-btn digages_currency_single_fetch" data-currency="<?php echo esc_attr($currency); ?>"> 
                                    <div><img src="<?php echo esc_url($fetch) ?>" /></div><div>Fetch Rate</div></button></div>
                                    <div>|</div>
                                    <div><button type="button" class="save-rate-btn digages_currency_single_save" data-currency="<?php echo esc_attr($currency); ?>"><div><i class="bi bi-check-circle-fill"></i></div><div>Save</div></button></div>
                                    </div>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table> 
            </div>
        </div> 
        
        </div>


        <div class="digages_currency_submit_bg">
            <div><button type="submit" name="action" value="save_options" class="trddbtn">Save Changes</button></div>
            <div><button type="submit" name="action" value="save_and_update" class="trddbtnot22">Save & Update Rates</button></div>
        </div>
 
    </form>
</div>


<script>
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
                url: ajaxurl,
                type: 'POST',
                data: {
                    action: 'update_currency_order',
                    order: order,
                    nonce: '<?php echo wp_create_nonce('currency_nonce'); ?>'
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
                    alert('Error saving order');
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

        button.prop('disabled', true).text('Fetching...');

        $.ajax({
            url: ajaxurl,
            type: 'POST',
            data: {
                action: 'fetch_exchange_rate',
                from: '<?php echo esc_js($default_currency); ?>',
                to: currency,
                nonce: '<?php echo wp_create_nonce('currency_nonce'); ?>'
            },
            success: function(response) {
                if (response.success) {
                    $('#rate-' + currency).val(response.data.rate.toFixed(6));
                } else {
                    alert('Failed to fetch exchange rate: ' + response.data);
                }
            },
            error: function() {
                alert('AJAX error occurred');
            },
            complete: function() {
                button.prop('disabled', false).text('Fetch Rate');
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
            alert('Please enter a valid exchange rate');
            return;
        }

        button.prop('disabled', true).text('Saving...');

        $.ajax({
            url: ajaxurl,
            type: 'POST',
            data: {
                action: 'save_currency_rate',
                currency: currency,
                rate: parseFloat(rate),
                decimals: parseInt(decimals),
                nonce: '<?php echo wp_create_nonce('currency_nonce'); ?>'
            },
            success: function(response) {
                if (response.success) {
                    alert('Rate saved successfully');
                } else {
                    alert('Failed to save rate: ' + response.data);
                }
            },
            error: function() {
                alert('AJAX error occurred');
            },
            complete: function() {
                button.prop('disabled', false).text('Save');
            }
        });
    });

    // Fetch all rates
    $('#fetch-all-rates').click(function() {
        var button = $(this);
        button.prop('disabled', true).text('Fetching All Rates...');
        //console.log('Fetching all rates...');

        $.ajax({
            url: ajaxurl,
            type: 'POST',
            data: {
                action: 'fetch_all_rates',
                nonce: '<?php echo wp_create_nonce('currency_nonce'); ?>'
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
                alert('AJAX error occurred');
            },
            complete: function() {
                button.prop('disabled', false).text('Fetch All Rates');
            }
        });
    });
});
// Debug AJAX calls

</script>
 
<?php // phpcs:enable ?> 
