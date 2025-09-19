<?php
if ( ! defined( 'ABSPATH' ) ) exit; // Exit if accessed directly

// phpcs:disable 
 

// Save new crypto account
// Save new crypto account
add_action('wp_ajax_save_crypto_account', 'digages_save_crypto_account');
function digages_save_crypto_account() {
    // Ensure nonce verification
    check_ajax_referer('save_crypto_transfer_settings', 'crypto_transfer_nonce');

    // Fetch crypto accounts
    $crypto_accounts = get_option('digages_direct_crypto_accounts', array());

    // Sanitize and prepare crypto account data
    if (isset($_POST['crypto_name']) && isset($_POST['account_name']) && isset($_POST['phone_number']) && isset($_POST['crypto_country']) ) {

        
    // Unsplash and split crypto_name into name and symbol
    $crypto_raw = sanitize_text_field(wp_unslash($_POST['crypto_name']));
    $crypto_parts = explode(':', $crypto_raw);

    // Assign name and symbol
    $crypto_name   = isset($crypto_parts[0]) ? sanitize_text_field(trim($crypto_parts[0])) : '';
    $crypto_symbol = isset($crypto_parts[1]) ? sanitize_text_field(trim($crypto_parts[1])) : '';

    // If crypto_symbol is empty, set it to crypto_name
    if (empty($crypto_symbol)) {
        $crypto_symbol = $crypto_name;
    }


        // Unsplash before sanitizing
        $new_account = array(
        'crypto_name'    => $crypto_name,
        'crypto_symbol'  => $crypto_symbol, 
            //'crypto_name'     => sanitize_text_field(wp_unslash($_POST['crypto_name'])),
            'account_name'  => sanitize_text_field(wp_unslash($_POST['account_name'])), 
            'crypto_country' => array_map('sanitize_text_field', wp_unslash($_POST['crypto_country'])),
            'phone_number'=> sanitize_text_field(wp_unslash($_POST['phone_number'])), 
            'enabled'       => 1 // Default enabled
        );

        // Add new account
        $crypto_accounts[] = $new_account;
        update_option('digages_direct_crypto_accounts', $crypto_accounts);

        wp_send_json_success();
    }

    wp_send_json_error('Missing required data');
}


// Edit existing crypto account
// Edit existing crypto account
add_action('wp_ajax_edit_crypto_account', 'digages_edit_crypto_account');
function digages_edit_crypto_account() {
    // Ensure nonce verification
    check_ajax_referer('save_crypto_transfer_settings', 'crypto_transfer_nonce');

    // Fetch existing crypto accounts
    $crypto_accounts = get_option('digages_direct_crypto_accounts', array());

    // Get the index of the account to be edited
    $index = isset($_POST['index']) ? intval($_POST['index']) : null;

    if ($index === null || !isset($crypto_accounts[$index])) {
        wp_send_json_error(array('message' => 'Invalid account index'));
    }

    // Sanitize and prepare updated account data
    if (isset($_POST['crypto_name']) && isset($_POST['account_name']) && isset($_POST['phone_number']) && isset($_POST['crypto_country'])  ) {

        
    // Unsplash and split crypto_name into name and symbol
    // $crypto_raw = sanitize_text_field(wp_unslash($_POST['crypto_name']));
    // $crypto_parts = explode(':', $crypto_raw);

    // $crypto_name   = isset($crypto_parts[0]) ? sanitize_text_field($crypto_parts[0]) : '';
    // $crypto_symbol = isset($crypto_parts[1]) ? sanitize_text_field($crypto_parts[1]) : '';

    $crypto_name = isset($_POST['crypto_name']) ? sanitize_text_field($_POST['crypto_name']) : '';
    $crypto_symbol = isset($_POST['crypto_symbol']) ? sanitize_text_field($_POST['crypto_symbol']) : '';

    
    // If crypto_symbol is empty, set it to crypto_name
    if (empty($crypto_symbol)) {
        $crypto_symbol = $crypto_name;
    }

        // Unsplash before sanitizing
        $updated_account = array(
            
        'crypto_name'    => $crypto_name,
        'crypto_symbol'  => $crypto_symbol, 
            //'crypto_name'     => sanitize_text_field(wp_unslash($_POST['crypto_name'])),
            'account_name'  => sanitize_text_field(wp_unslash($_POST['account_name'])), 
            'crypto_country' => array_map('sanitize_text_field', wp_unslash($_POST['crypto_country'])),
            'phone_number'=> sanitize_text_field(wp_unslash($_POST['phone_number'])), 
            'enabled'       => isset($crypto_accounts[$index]['enabled']) ? $crypto_accounts[$index]['enabled'] : 1
        );

        // Update the selected account
        $crypto_accounts[$index] = $updated_account;
        update_option('digages_direct_crypto_accounts', $crypto_accounts);

        wp_send_json_success();
    }

    wp_send_json_error('Missing required data');
}


// Delete crypto account
add_action('wp_ajax_delete_crypto_account', 'digages_delete_crypto_account');
function digages_delete_crypto_account() {
    // Ensure nonce verification
    check_ajax_referer('save_crypto_transfer_settings', 'crypto_transfer_nonce');

    // Fetch existing crypto accounts
    $crypto_accounts = get_option('digages_direct_crypto_accounts', array());

    // Get the index of the account to be deleted
    $index = isset($_POST['index']) ? intval($_POST['index']) : null;

    if ($index === null || !isset($crypto_accounts[$index])) {
        wp_send_json_error(array('message' => 'Invalid account index'));
    }

    // Remove the selected account and re-index the array
    unset($crypto_accounts[$index]);
    $crypto_accounts = array_values($crypto_accounts);

    // Save the updated list
    update_option('digages_direct_crypto_accounts', $crypto_accounts);

    wp_send_json_success();
}



 
// Hook into WordPress AJAX for updating crypto account status
add_action('wp_ajax_digages_update_crypto_account_status', 'digages_update_crypto_account_status_callback');

function digages_update_crypto_account_status_callback() {
    // Verify nonce for security
    if (!isset($_POST['_ajax_nonce']) || !wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['_ajax_nonce'])), 'digages_ajax_nonce')) {
        wp_send_json_error('Invalid nonce');
        wp_die();
    }

    // Check if required data is provided
    if (!isset($_POST['account_id']) || !isset($_POST['enabled'])) {
        wp_send_json_error('Missing required data');
        wp_die();
    }

    // Sanitize input
    $account_id = absint($_POST['account_id']); // Ensure account_id is a non-negative integer
    $enabled = absint($_POST['enabled']); // Ensure enabled is 0 or 1

    // Validate enabled value
    if ($enabled !== 0 && $enabled !== 1) {
        wp_send_json_error('Invalid enabled value');
        wp_die();
    }

    // Fetch existing crypto accounts
    $saved_crypto_accounts = get_option('digages_direct_crypto_accounts', array());

    // Check if the account ID exists
    if (!isset($saved_crypto_accounts[$account_id])) {
        wp_send_json_error('Invalid account ID');
        wp_die();
    }

    // Update the enabled status for the specified account
    $saved_crypto_accounts[$account_id]['enabled'] = $enabled;

    // Save the updated crypto accounts
    update_option('digages_direct_crypto_accounts', $saved_crypto_accounts);

    // Send success response
    wp_send_json_success('crypto account status updated successfully');
    wp_die();
}

?>

<?php // phpcs:enable ?> 
