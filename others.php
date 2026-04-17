<?php
if ( ! defined( 'ABSPATH' ) ) exit; // Exit if accessed directly
//status


add_action('wp_ajax_digages_update_order_status', 'digages_update_order_status');
add_action('wp_ajax_nopriv_digages_update_order_status', 'digages_update_order_status'); // For non-logged-in users

function digages_update_order_status() {
    // Verify nonce first
    check_ajax_referer('digages_send_p2p_confirmation', 'nonce');
    
    // Validate input exists
    if (!isset($_POST['order_id'])) {
        wp_send_json_error('Invalid data provided');
    }

    $order_id = absint($_POST['order_id']);
    
    // Load the order
    $order = wc_get_order($order_id);

    if (!$order) {
        wp_send_json_error('Order not found');
    }
     
    $pending_payments = digages_woodp_get_option( 'payment_sent', 'wc-on-hold' ); //get_option('digages_woodp_pending_payments', 'on-hold');    
    $billing_email = $order->get_billing_email();
    $test_order_emails = get_option('digages_woodp_test_order_emails', '');  
        $test_order_delay = get_option('digages_woodp_test_order_delay', '0');

    if ( ! empty( $billing_email ) && ! empty( $test_order_emails ) ) {
        // Convert stored emails into an array
        $test_emails_array = array_map( 'trim', explode( ',', $test_order_emails ) );

        // Check if billing email exists in the test list (case-insensitive)
        if ( in_array( strtolower( $billing_email ), array_map( 'strtolower', $test_emails_array ), true ) ) {
            if($test_order_delay > 0)
            {
                
            $pending_payments = 'digagestest';
            }
            else
            {
            $pending_payments = 'test';
        }
        }
    }

// Now $pending_payments will be 'test' if billing email matches a test email


    // CRITICAL: Verify the current user owns this order
    $current_user_id = get_current_user_id();
    
    // For logged-in users
    if ($current_user_id > 0) {
        if ($order->get_customer_id() != $current_user_id) {
            wp_send_json_error('Unauthorized access');
        }
    } 
    // For guest users (nopriv)
    else {
         // Verify by email and/or order key
         $billing_email = $order->get_billing_email();
        // $order_key = $order->get_order_key();
        
        $submitted_email = isset($_POST['billing_email']) ? sanitize_email(wp_unslash($_POST['billing_email'])) : '';
        // $submitted_key = isset($_POST['order_key']) ? sanitize_text_field(wp_unslash($_POST['order_key'])) : '';
        
        // if ($billing_email !== $submitted_email || $order_key !== $submitted_key) {
        //     wp_send_json_error('Unauthorized access');
        // }
        
        // if ($billing_email !== $submitted_email ) {
        //     wp_send_json_error('Unauthorized access');
        // }
    }

    try {
        // Hardcoded status - no user input
        $order->update_status($pending_payments, 'Order status updated via AJAX.');
        $order->save();
        wp_send_json_success();
    } catch (Exception $e) {
        wp_send_json_error('Error updating order status');
    }

    wp_die();
}


// Hook to handle the AJAX requests for both logged-in and non-logged-in users
add_action('wp_ajax_digages_upload_screenshot', 'digages_upload_screenshot_and_update_order');
add_action('wp_ajax_nopriv_digages_upload_screenshot', 'digages_upload_screenshot_and_update_order');

function digages_upload_screenshot_and_update_order() {
    // Check if the required POST parameters are set
    if (!isset($_POST['order_id']) || !isset($_POST['payment_method_title'])) {
        wp_send_json_error('Missing order ID or payment method title');
        return;
    }
    
    check_ajax_referer('digages_send_p2p_confirmation', 'nonce');
    
    // Sanitize the input data
    $order_id = intval($_POST['order_id']);
    $payment_method_title = sanitize_text_field(wp_unslash($_POST['payment_method_title']));
    $Ord_status = digages_woodp_get_option('payment_sent', 'wc-on-hold');
    
    // Load the WooCommerce order
    $order = wc_get_order($order_id);
    
    if (!$order) {
        wp_send_json_error('Order not found');
        return;
    }
    
    // Check if the status is valid before setting it
    if (!empty($Ord_status)) {
        $valid_statuses = array_keys(wc_get_order_statuses());
        $status_with_prefix = 'wc-' . $Ord_status;
        
        if (in_array($status_with_prefix, $valid_statuses)) {
            if ($order->get_status() !== $Ord_status) {
                $order->set_status($Ord_status);
            }
        }
    }
    
    // Update the payment method title
    $order->set_payment_method_title($payment_method_title);
    
    // Handle the file upload
    $uploaded_file = isset($_FILES['screenshot']) ? $_FILES['screenshot'] : null;
    
    if (!$uploaded_file || !isset($uploaded_file['name']) || empty($uploaded_file['name'])) {
        wp_send_json_error('No file uploaded or an error occurred.');
        return;
    }
    
    // Sanitize the file name
    $file_name = sanitize_file_name($uploaded_file['name']);
    $uploaded_file['name'] = $file_name;
    
    // Allowed file types
    $allowed_file_types = ['jpg', 'jpeg', 'png', 'webp', 'pdf'];
    
    // Validate the file type
    $file_type = wp_check_filetype($file_name);
    
    if (!in_array($file_type['ext'], $allowed_file_types)) {
        wp_send_json_error('Invalid file type. Please upload a valid file (jpg, jpeg, png, webp, pdf).');
        return;
    }
    
    // Upload the file to the WordPress uploads directory
    require_once(ABSPATH . 'wp-admin/includes/file.php');
    require_once(ABSPATH . 'wp-admin/includes/image.php');
    require_once(ABSPATH . 'wp-admin/includes/media.php');
    
    $uploaded = wp_handle_upload($uploaded_file, ['test_form' => false]);
    
    if (isset($uploaded['error'])) {
        wp_send_json_error('File upload failed: ' . $uploaded['error']);
        return;
    }
    
    if (!isset($uploaded['url']) || !isset($uploaded['file'])) {
        wp_send_json_error('File upload failed: Missing file data');
        return;
    }
    
    // File was uploaded successfully
    $file_path = $uploaded['file'];
    $file_url = $uploaded['url'];
    
    // Prepare attachment data
    $wp_filetype = wp_check_filetype(basename($file_path), null);
    $attachment = array(
        'guid'           => $file_url,
        'post_mime_type' => $wp_filetype['type'],
        'post_title'     => sanitize_file_name(basename($file_path)),
        'post_content'   => '',
        'post_status'    => 'inherit',
    );
    
    // Insert the attachment into the database
    $attachment_id = wp_insert_attachment($attachment, $file_path, $order_id);
    
    if (is_wp_error($attachment_id)) {
        wp_send_json_error('Failed to create attachment: ' . $attachment_id->get_error_message());
        return;
    }
    
    // Generate and update attachment metadata
    $attachment_metadata = wp_generate_attachment_metadata($attachment_id, $file_path);
    wp_update_attachment_metadata($attachment_id, $attachment_metadata);
    
    // CRITICAL: Save meta data using BOTH methods for maximum compatibility
    // Method 1: WooCommerce CRUD (preferred)
    $order->update_meta_data('_screenshot_file', $file_url);
    $order->update_meta_data('_screenshot_attachment_id', $attachment_id);
    $order->save();
    
    // Method 2: Direct database write (fallback for servers with caching issues)
    update_post_meta($order_id, '_screenshot_file', $file_url);
    update_post_meta($order_id, '_screenshot_attachment_id', $attachment_id);
    
    // Prepare the response with a redirect URL
    $order_key = $order->get_order_key();
    $checkout_url = wc_get_page_permalink('checkout');
    $redirect_url = $checkout_url . '/order-received/' . $order_id . '/?key=' . $order_key;
    
    // Send a success response with the redirect URL
    wp_send_json_success(array(
        'redirect' => $redirect_url
    ));
}
//Do action when screenshot is skipped




// Hook to handle the AJAX requests for both logged-in and non-logged-in users
add_action('wp_ajax_digages_upload_screenshot_skip', 'digages_upload_screenshot_and_update_order_skip');
add_action('wp_ajax_nopriv_digages_upload_screenshot_skip', 'digages_upload_screenshot_and_update_order_skip');

function digages_upload_screenshot_and_update_order_skip() {
    // Check if the required POST parameters are set
    if (isset($_POST['order_id']) && isset($_POST['payment_method_title'])) {    
            
        check_ajax_referer('digages_send_p2p_confirmation', 'nonce');     
        // The uploaded file 
        
        // Sanitize the input data
        $order_id = intval($_POST['order_id']);
        $payment_method_title = isset($_POST['payment_method_title']) ? sanitize_text_field(wp_unslash($_POST['payment_method_title'])) : ''; 

        
    $pending_payments = digages_woodp_get_option( 'payment_sent', 'wc-on-hold' ); //get_option('digages_woodp_pending_payments', 'on-hold');    
    $billing_email = $order->get_billing_email();
    $test_order_emails = get_option('digages_woodp_test_order_emails', '');  

    if ( ! empty( $billing_email ) && ! empty( $test_order_emails ) ) {
        // Convert stored emails into an array
        $test_emails_array = array_map( 'trim', explode( ',', $test_order_emails ) );

        // Check if billing email exists in the test list (case-insensitive)
        if ( in_array( strtolower( $billing_email ), array_map( 'strtolower', $test_emails_array ), true ) ) {
            $pending_payments = 'test';
        }
    }

        $Ord_status = $pending_payments;

        // Load the WooCommerce order
        $order = wc_get_order($order_id);

        
    // CRITICAL: Verify the current user owns this order
    $current_user_id = get_current_user_id();
    
    // // For logged-in users
    // if ($current_user_id > 0) {
    //     if ($order->get_customer_id() != $current_user_id) {
    //         wp_send_json_error('Unauthorized access');
    //     }
    // } 
    
        if ($order) {
            // Check if the status is valid before setting it
            if (!empty($Ord_status)) {
                if (in_array('wc-' . $Ord_status, array_keys(wc_get_order_statuses()))) {
                    if ($order->get_status() !== $Ord_status) {
                        $order->set_status($Ord_status);
                    }
                }
            }

            // Update the payment method title
            $order->set_payment_method_title($payment_method_title); 
             

            // Save the updated order
            $order->save();

            // Prepare the response with a redirect URL
            $order_key = $order->get_order_key();
            $checkout_url = wc_get_page_permalink('checkout');
            $redirect_url = $checkout_url . '/order-received/' . $order_id . '/?key=' . $order_key;

            // Send a success response with the redirect URL
            wp_send_json_success(array(
                'redirect' => $redirect_url
            ));
        } else {
            // Order not found
            wp_send_json_error('Order not found');
        }
    } else {
        // Missing required parameters
        wp_send_json_error('Missing order ID or payment method title');
    }
}




//send bank transfer email

// Add action for AJAX request to resend order email
add_action('wp_ajax_digages_resend_order_email', 'digages_resend_order_email');
add_action('wp_ajax_nopriv_digages_resend_order_email', 'digages_resend_order_email'); // For non-logged-in users

function digages_resend_order_email() {
    // Ensure the required fields are set
    if (isset($_POST['order_id'])) {
        check_ajax_referer('digages_send_p2p_confirmation', 'nonce'); 
        $order_id = intval($_POST['order_id']);

        // Load the WooCommerce order
        $order = wc_get_order($order_id);
        
        if ($order) {
            // Get WooCommerce mailer
            $mailer = WC()->mailer(); 
            // Get WooCommerce mailer and the admin new order email 
            $admin_email = $mailer->emails['WC_Email_New_Order']; // WooCommerce built-in email for admin

            if ($admin_email) {
                // Trigger the "New Order" email to the admin
                $admin_email->trigger($order_id); // Send to admin based on WooCommerce settings 
            } else {
                wp_send_json_error(['message' => 'Failed to send order received email to admin']);
                return; // Exit if admin email fails
            }

            // If both emails are sent successfully
            wp_send_json_success(['message' => 'Emails have been resent successfully to customer and admin.']);
        } else {
            wp_send_json_error('Order not found.');
        }
    } else {
        wp_send_json_error('Missing order ID.');
    }

    wp_die(); // Always call this to terminate properly
}



function digages_get_cancel_order_session_key() {
    return 'digages_cancelled_order_restore';
}

function digages_get_cancelled_order_status_slug() {
    $status = function_exists( 'digages_woodp_get_option' )
        ? digages_woodp_get_option( 'payment_cancelled', 'wc-cancelled' )
        : 'wc-cancelled';

    if ( ! is_string( $status ) || '' === $status ) {
        return 'cancelled';
    }

    $status = sanitize_key( str_replace( 'wc-', '', $status ) );

    return '' !== $status ? $status : 'cancelled';
}

function digages_prepare_cart_for_restore() {
    if ( ! function_exists( 'WC' ) ) {
        return false;
    }

    if ( ( ! WC()->session || ! WC()->cart ) && function_exists( 'wc_load_cart' ) ) {
        wc_load_cart();
    }

    if ( ! WC()->session || ! WC()->cart ) {
        return false;
    }

    if ( method_exists( WC()->session, 'set_customer_session_cookie' ) ) {
        WC()->session->set_customer_session_cookie( true );
    }

    return true;
}

function digages_normalize_order_id( $raw_order_id ) {
    if ( is_numeric( $raw_order_id ) ) {
        return absint( $raw_order_id );
    }

    if ( ! is_string( $raw_order_id ) ) {
        return 0;
    }

    $raw_order_id = trim( $raw_order_id );

    if ( preg_match( '/\d+/', $raw_order_id, $matches ) ) {
        return absint( $matches[0] );
    }

    return 0;
}

function digages_restore_order_to_cart( $order ) {
    if ( ! $order || ! digages_prepare_cart_for_restore() ) {
        return false;
    }

    WC()->cart->empty_cart();

    $restored = false;

    foreach ( $order->get_items() as $item ) {
        $product_id   = $item->get_product_id();
        $quantity     = $item->get_quantity();
        $variation_id = $item->get_variation_id();
        $product      = $variation_id ? wc_get_product( $variation_id ) : wc_get_product( $product_id );

        if ( ! $product || ! $product->exists() || ! $product->is_purchasable() ) {
            continue;
        }

        if ( ! $product->is_in_stock() && ! $product->backorders_allowed() ) {
            continue;
        }

        $variation = array();
        if ( $variation_id && $product->is_type( 'variation' ) ) {
            $variation = $product->get_variation_attributes();
        }

        $cart_item_data = apply_filters( 'woocommerce_order_again_cart_item_data', array(), $item, $order );

        $added_key = WC()->cart->add_to_cart( $product_id, $quantity, $variation_id, $variation, $cart_item_data );

        if ( $added_key ) {
            $restored = true;
        }
    }

    foreach ( $order->get_coupon_codes() as $coupon_code ) {
        if ( ! WC()->cart->has_discount( $coupon_code ) ) {
            WC()->cart->apply_coupon( $coupon_code );
        }
    }

    WC()->cart->calculate_totals();

    if ( method_exists( WC()->cart, 'set_session' ) ) {
        WC()->cart->set_session();
    }

    if ( method_exists( WC()->cart, 'maybe_set_cart_cookies' ) ) {
        WC()->cart->maybe_set_cart_cookies();
    }

    if ( WC()->session && method_exists( WC()->session, 'save_data' ) ) {
        WC()->session->save_data();
    }

    return $restored;
}

// Main function to add products from a specific order back to the cart
function digages_add_order_products_to_cart_ajax() {
    if (!isset($_POST['nonce']) || !wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['nonce'])), 'digages_add_order_to_cart_nonce')) {
        wp_send_json_error('Invalid request.');
        return;
    }

    if ( ! digages_prepare_cart_for_restore() ) {
        wp_send_json_error( 'WooCommerce cart session is not available.' );
        return;
    }

    $raw_order_id = isset($_POST['order_id']) ? sanitize_text_field(wp_unslash($_POST['order_id'])) : '';
    $order_id     = digages_normalize_order_id( $raw_order_id );
    $return_url   = isset($_POST['return_url']) ? esc_url_raw(wp_unslash($_POST['return_url'])) : '';

    if (!$order_id) {
        wp_send_json_error('Order ID is invalid.');
        return;
    }

    $order = wc_get_order( $order_id );

    if ( ! $order ) {
        wp_send_json_error( 'Order not found.' );
        return;
    }

    $restored = digages_restore_order_to_cart( $order );

    if ( $order->get_payment_method() === 'digages_direct_payments' ) {
        $cancelled_status = digages_get_cancelled_order_status_slug();

        if ( ! $order->has_status( $cancelled_status ) ) {
            $order->update_status( $cancelled_status, 'Order cancelled after customer closed the payment popup and returned items to cart.' );
            $order->save();
        }
    }

    WC()->session->set(
        digages_get_cancel_order_session_key(),
        array(
            'order_id'   => $order_id,
            'return_url' => wc_get_checkout_url(),
            'created_at' => time(),
        )
    );

    if ( method_exists( WC()->session, 'save_data' ) ) {
        WC()->session->save_data();
    }

    wp_send_json_success(
        array(
            'message'      => $restored ? 'Order cancelled and cart restored.' : 'Order cancelled, but one or more items could not be restored to the cart.',
            'redirect_url' => wc_get_checkout_url(),
            'restored'     => $restored,
        )
    );
}
add_action('wp_ajax_digages_add_order_to_cart', 'digages_add_order_products_to_cart_ajax');
add_action('wp_ajax_nopriv_digages_add_order_to_cart', 'digages_add_order_products_to_cart_ajax');


// Function to check for stored order ID and populate cart
function digages_check_and_populate_cart() {
    if (is_checkout()) {
        $restore_data = WC()->session ? WC()->session->get( digages_get_cancel_order_session_key() ) : null;
        $order_id     = isset( $restore_data['order_id'] ) ? absint( $restore_data['order_id'] ) : absint( get_transient( 'digages_cancelled_order_id' ) );

        if ( $order_id ) {
            $order = wc_get_order( $order_id );
            if ( $order ) {
                digages_restore_order_to_cart( $order );
            }

            if ( WC()->session ) {
                WC()->session->__unset( digages_get_cancel_order_session_key() );
            }

            delete_transient( 'digages_cancelled_order_id' );
        }
    }
}
add_action('wp', 'digages_check_and_populate_cart');
?>
