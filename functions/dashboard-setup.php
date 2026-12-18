<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

// AJAX handler to save settings
add_action('wp_ajax_digages_woodp_save_setup', 'digages_woodp_save_setup');
function digages_woodp_save_setup() {
    // Verify nonce    
    if ( ! isset( $_POST['nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['nonce'] ) ), 'digages_woodp_setup_nonce' ) ) 
        {
            wp_send_json_error( array( 'message' => __( 'Security check failed', 'direct-payments-for-woocommerce' ) ) );
        }


    // Save each field as separate option
    $confirmed_payments = isset($_POST['confirmed_payments']) ? sanitize_text_field( wp_unslash($_POST['confirmed_payments'])) : array();
    $pending_payments = isset($_POST['pending_payments']) ? sanitize_text_field( wp_unslash($_POST['pending_payments'])) : '';
    $test_order_emails = isset($_POST['test_order_emails']) ? sanitize_text_field( wp_unslash($_POST['test_order_emails'])) : '';
    $test_order_delay = isset($_POST['test_order_delay']) ? sanitize_text_field( wp_unslash($_POST['test_order_delay'])) : '';
    
    // Sanitize and save confirmed payments (array)
    if (is_array($confirmed_payments)) {
        $confirmed_payments = array_map('sanitize_text_field', $confirmed_payments);
    }
    update_option('digages_woodp_confirmed_payments', $confirmed_payments);
    
    // Save pending payments
    update_option('digages_woodp_pending_payments', $pending_payments);
    
    // Save test order emails
    update_option('digages_woodp_test_order_emails', $test_order_emails);
    
    // Save test order delay
    update_option('digages_woodp_test_order_delay', $test_order_delay);
    
    wp_send_json_success(array('message' => __( 'Settings saved successfully', 'direct-payments-for-woocommerce' )));
}

// AJAX handler to load settings
add_action('wp_ajax_digages_woodp_load_setup', 'digages_woodp_load_setup');
function digages_woodp_load_setup() {
    // Verify nonce
    if (!isset($_POST['nonce']) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['nonce'])), 'digages_woodp_setup_nonce')) {
        wp_send_json_error(array('message' => __( 'Security check failed', 'direct-payments-for-woocommerce' )));
    } 
 
    // Load each option
    $confirmed_payments = get_option('digages_woodp_confirmed_payments', array());
    $pending_payments = get_option('digages_woodp_pending_payments', '');
    $test_order_emails = get_option('digages_woodp_test_order_emails', '');
    $test_order_delay = get_option('digages_woodp_test_order_delay', '');
    
    wp_send_json_success(array(
        'confirmed_payments' => $confirmed_payments,
        'pending_payments' => $pending_payments,
        'test_order_emails' => $test_order_emails,
        'test_order_delay' => $test_order_delay
    ));
}
?>