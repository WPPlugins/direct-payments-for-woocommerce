<?php
if ( ! defined( 'ABSPATH' ) ) exit; // Exit if accessed directly


// phpcs:disable 
// Handle QR code file upload
add_action('wp_ajax_crypto_upload_qr_code', 'crypto_digages_upload_qr_code');
function crypto_digages_upload_qr_code() {
    // Ensure nonce verification
    check_ajax_referer('save_crypto_transfer_settings', 'crypto_transfer_nonce'); 

    //phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotValidated 

    // Check if file was uploaded and validate
    if (!isset($_FILES['crypto_qrcode']) || !is_array($_FILES['crypto_qrcode']) || !isset($_FILES['crypto_qrcode']['error']) || $_FILES['crypto_qrcode']['error'] !== UPLOAD_ERR_OK) {
        wp_send_json_error(array('message' => __( 'No file uploaded or upload error occurred', 'direct-payments-for-woocommerce' )));
    }

// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
    $file = $_FILES['crypto_qrcode'];

    // Sanitize and validate file name
    $file['name'] = sanitize_file_name($file['name']);

    // Validate file type using WordPress's built-in function
    $allowed_types = array('image/jpeg', 'image/jpg', 'image/png', 'image/gif');
    $file_type = wp_check_filetype($file['name']);
    if (!in_array($file_type['type'], $allowed_types)) {
        wp_send_json_error(array('message' => __( 'Invalid file type. Please upload a valid image file.', 'direct-payments-for-woocommerce' )));
    }

    // Validate file size (5MB max)
    if ($file['size'] > 5 * 1024 * 1024) {
        wp_send_json_error(array('message' => __( 'File size too large. Maximum size is 5MB.', 'direct-payments-for-woocommerce' )));
    }

    // Set up the WordPress upload directory
    if (!function_exists('wp_handle_upload')) {
        require_once ABSPATH . 'wp-admin/includes/file.php';
    }

    // Configure upload overrides
    $upload_overrides = array(
        'test_form' => false,
        'unique_filename_callback' => 'crypto_digages_unique_qr_filename',
    );

    // Handle the upload
    $uploaded_file = wp_handle_upload($file, $upload_overrides);

    if (isset($uploaded_file['error'])) {
        wp_send_json_error(array('message' => $uploaded_file['error']));
    }

    // Return success with file information
    wp_send_json_success(array(
        'url' => esc_url_raw($uploaded_file['url']),
        'filename' => sanitize_file_name(basename($uploaded_file['file'])),
        'path' => $uploaded_file['file'], // Path is not exposed to front-end, so no sanitization needed
    ));
}

// Custom filename generator for QR codes
function crypto_digages_unique_qr_filename($dir, $name, $ext) {
    // Generate unique filename with qr prefix
    $prefix = 'crypto_qr_code_';
    $timestamp = time();
    $random = wp_generate_password(6, false);
    return $prefix . $timestamp . '_' . $random . $ext;
}

// phpcs:enable

// Save new crypto account
add_action('wp_ajax_save_crypto_account', 'digages_save_crypto_account');
function digages_save_crypto_account() {
    // Ensure nonce verification
    check_ajax_referer('save_crypto_transfer_settings', 'crypto_transfer_nonce');

    // Fetch crypto accounts
    $crypto_accounts = get_option('digages_direct_crypto_accounts', array());

    // Sanitize and prepare crypto account data
    if (isset($_POST['crypto_name']) && isset($_POST['account_name']) && isset($_POST['phone_number']) && isset($_POST['crypto_country']) && isset($_POST['crypto_symbol']) ) {
        // Unsplash and split crypto_name into name and symbol
        $crypto_raw = sanitize_text_field(wp_unslash($_POST['crypto_name']));
        $crypto_parts = explode(':', $crypto_raw);
        $crypto_name = isset($crypto_parts[0]) ? sanitize_text_field(trim($crypto_parts[0])) : '';
        //$crypto_symbol = isset($crypto_parts[1]) ? sanitize_text_field(trim($crypto_parts[1])) : '';

        $crypto_symbol = sanitize_text_field(wp_unslash($_POST['crypto_symbol'])); 

        // If crypto_symbol is empty, set it to crypto_name
        // if (empty($crypto_symbol)) {
        //     $crypto_symbol = $crypto_name;
        // }

        // Prepare new account data
        $new_account = array(
            'crypto_name'    => $crypto_name,
            'crypto_symbol'  => $crypto_symbol,
            'account_name'   => sanitize_text_field(wp_unslash($_POST['account_name'])),
            'crypto_country' => array_map('sanitize_text_field', wp_unslash($_POST['crypto_country'])),
            'crypto_qrcodeurl' => isset($_POST['crypto_qrcodeurl']) ? esc_url_raw(wp_unslash($_POST['crypto_qrcodeurl'])) : '',
            'phone_number'   => sanitize_text_field(wp_unslash($_POST['phone_number'])),
            'enabled'        => 1 // Default enabled
        );

        // Add QR code data if provided
        if (isset($_POST['crypto_qr_code_url']) && !empty($_POST['crypto_qr_code_url'])) {
            $new_account['crypto_qr_code_url'] = esc_url_raw(wp_unslash($_POST['crypto_qr_code_url']));
            $new_account['crypto_qr_code_filename'] = isset($_POST['crypto_qr_code_filename']) ? 
                sanitize_text_field(wp_unslash($_POST['crypto_qr_code_filename'])) : '';
            $new_account['crypto_display'] = isset($_POST['crypto_display']) ? 
                sanitize_text_field(wp_unslash($_POST['crypto_display'])) : 'default';
        }

        // Add new account
        $crypto_accounts[] = $new_account;
        update_option('digages_direct_crypto_accounts', $crypto_accounts);

        wp_send_json_success();
    }

    wp_send_json_error(__( 'Missing required data', 'direct-payments-for-woocommerce' ));
}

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
        wp_send_json_error(array('message' => __( 'Invalid account index', 'direct-payments-for-woocommerce' )));
    }

    // Sanitize and prepare updated account data
    if (isset($_POST['crypto_name']) && isset($_POST['account_name']) && isset($_POST['phone_number']) && isset($_POST['crypto_country']) && isset($_POST['crypto_symbol']) ) {
        // Unsplash and split crypto_name into name and symbol
        $crypto_raw = sanitize_text_field(wp_unslash($_POST['crypto_name']));
        $crypto_parts = explode(':', $crypto_raw);
        $crypto_name = isset($crypto_parts[0]) ? sanitize_text_field(trim($crypto_parts[0])) : '';
        //$crypto_symbol = isset($crypto_parts[1]) ? sanitize_text_field(trim($crypto_parts[1])) : '';

        $crypto_symbol = sanitize_text_field(wp_unslash($_POST['crypto_symbol'])); 

        // // If crypto_symbol is empty, set it to crypto_name
        // if (empty($crypto_symbol)) {
        //     $crypto_symbol = $crypto_name;
        // }

        // Prepare updated account data
        $updated_account = array(
            'crypto_name'    => $crypto_name,
            'crypto_symbol'  => $crypto_symbol,
            'account_name'   => sanitize_text_field(wp_unslash($_POST['account_name'])),
            'crypto_country' => array_map('sanitize_text_field', wp_unslash($_POST['crypto_country'])),
            'phone_number'   => sanitize_text_field(wp_unslash($_POST['phone_number'])),
            'crypto_qrcodeurl' => isset($_POST['crypto_qrcodeurl']) ? esc_url_raw(wp_unslash($_POST['crypto_qrcodeurl'])) : '',
            'enabled'        => isset($crypto_accounts[$index]['enabled']) ? $crypto_accounts[$index]['enabled'] : 1
        );

        // Add QR code data if provided
        if (isset($_POST['crypto_qr_code_url']) && !empty($_POST['crypto_qr_code_url'])) {
            $updated_account['crypto_qr_code_url'] = esc_url_raw(wp_unslash($_POST['crypto_qr_code_url']));
            $updated_account['crypto_qr_code_filename'] = isset($_POST['crypto_qr_code_filename']) ? 
                sanitize_text_field(wp_unslash($_POST['crypto_qr_code_filename'])) : '';
            $updated_account['crypto_display'] = isset($_POST['crypto_display']) ? 
                sanitize_text_field(wp_unslash($_POST['crypto_display'])) : 'default';
        } else {
            // Preserve existing QR code data if not updating
            if (isset($crypto_accounts[$index]['crypto_qr_code_url'])) {
                $updated_account['crypto_qr_code_url'] = $crypto_accounts[$index]['crypto_qr_code_url'];
                $updated_account['crypto_qr_code_filename'] = $crypto_accounts[$index]['crypto_qr_code_filename'];
                $updated_account['crypto_display'] = $crypto_accounts[$index]['crypto_display'];
            }
        }

        // Update the selected account
        $crypto_accounts[$index] = $updated_account;
        update_option('digages_direct_crypto_accounts', $crypto_accounts);

        wp_send_json_success();
    }

    wp_send_json_error(__( 'Missing required data', 'direct-payments-for-woocommerce' ));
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
        wp_send_json_error(array('message' => __( 'Invalid account index', 'direct-payments-for-woocommerce' )));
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
        wp_send_json_error(__( 'Invalid nonce', 'direct-payments-for-woocommerce' ));
        wp_die();
    }

    // Check if required data is provided
    if (!isset($_POST['account_id']) || !isset($_POST['enabled'])) {
        wp_send_json_error(__( 'Missing required data', 'direct-payments-for-woocommerce' ));
        wp_die();
    }

    // Sanitize input
    $account_id = absint($_POST['account_id']);
    $enabled = absint($_POST['enabled']);

    // Validate enabled value
    if ($enabled !== 0 && $enabled !== 1) {
        wp_send_json_error(__( 'Invalid enabled value', 'direct-payments-for-woocommerce' ));
        wp_die();
    }

    // Fetch existing crypto accounts
    $saved_crypto_accounts = get_option('digages_direct_crypto_accounts', array());

    // Check if the account ID exists
    if (!isset($saved_crypto_accounts[$account_id])) {
        wp_send_json_error(__( 'Invalid account ID', 'direct-payments-for-woocommerce' ));
        wp_die();
    }

    // Update the enabled status for the specified account
    $saved_crypto_accounts[$account_id]['enabled'] = $enabled;

    // Save the updated crypto accounts
    update_option('digages_direct_crypto_accounts', $saved_crypto_accounts);

    // Send success response
    wp_send_json_success('Crypto account status updated successfully');
    wp_die();
}

?>