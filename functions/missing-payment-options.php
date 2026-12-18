<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}
/**
 * Function to fix missing currency and country fields in account options
 * Should be called during plugin installation/activation
 */
function digages_fix_account_options_on_install() {
    // Get WooCommerce default currency as fallback
    $default_currency = get_woocommerce_currency();
    
    // Define the options to check and their required fields
    $options_to_check = array(
        'digages_direct_bank_accounts' => array(
            'currency_field' => 'bank_currency',
            'country_field' => 'bank_country'
        ),
        'digages_direct_crypto_accounts' => array(
            'currency_field' => false, // Skip currency field for crypto
            'country_field' => 'crypto_country'
        ),
        'digages_direct_mobile_accounts' => array(
            'currency_field' => 'mobile_currency',
            'country_field' => 'mobile_country'
        ),
        'digages_direct_p2p_accounts' => array(
            'currency_field' => 'p2p_currency',
            'country_field' => 'p2p_country'
        )
    );
    
    $updated_options = array();
    
    foreach ($options_to_check as $option_name => $fields) {
        // Get the current option data
        $accounts = get_option($option_name, array());
        
        if (!empty($accounts) && is_array($accounts)) {
            $option_updated = false;
            
            // Loop through each account in the option
            foreach ($accounts as $index => $account) {
                if (!is_array($account)) {
                    continue;
                }
                
                // Check and fix currency field (if applicable)
                if ($fields['currency_field'] !== false && $fields['currency_field'] !== null) {
                    $currency_field = $fields['currency_field'];
                    
                    if (!isset($account[$currency_field]) || empty($account[$currency_field])) {
                        $accounts[$index][$currency_field] = $default_currency;
                        $option_updated = true;
                    }
                }
                
                // Check and fix country field
                $country_field = $fields['country_field'];
                
                if (!isset($account[$country_field]) || empty($account[$country_field])) {
                    $accounts[$index][$country_field] = array('all');
                    $option_updated = true;
                } elseif (!is_array($account[$country_field])) {
                    // If country field exists but is not an array, convert it
                    $accounts[$index][$country_field] = array($account[$country_field]);
                    $option_updated = true;
                }
            }
            
            // Update the option if any changes were made
            if ($option_updated) {
                update_option($option_name, $accounts);
                $updated_options[] = $option_name;
            }
        }
    }
    
    // Log what was updated (optional)
    if (!empty($updated_options)) {
       // error_log('Digages Plugin: Updated options with missing fields: ' . implode(', ', $updated_options));
    }
    
    return $updated_options;
}

/**
 * Hook this function to plugin activation
 */
// function digages_plugin_activation_hook() {
//     // Fix existing account options
//     digages_fix_account_options_on_install();
    
//     // You can add other activation tasks here
//     // flush_rewrite_rules();
//     // create_database_tables();
//     // etc.
// }

/**
 * Register the activation hook
 * Add this line in your main plugin file
 */
// register_activation_hook(__FILE__, 'digages_plugin_activation_hook');

/**
 * Alternative: Run on admin_init for existing installations
 * This will run once and set a flag to prevent repeated execution
 */
function digages_check_and_fix_accounts_once() {
    $fix_completed = get_option('digages_accounts_fixed', false);
    
    if (!$fix_completed) {
        digages_fix_account_options_on_install();
        update_option('digages_accounts_fixed', true);
    }
}
 
?>