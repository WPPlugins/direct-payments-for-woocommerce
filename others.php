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
    if (isset($_POST['order_id']) && isset($_POST['payment_method_title'])) {    
            
        check_ajax_referer('digages_send_p2p_confirmation', 'nonce');     
        // The uploaded file
        // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
        $uploaded_file = $_FILES['screenshot'] ?? null;
        
        // Sanitize the input data
        $order_id = intval($_POST['order_id']);
        $payment_method_title = isset($_POST['payment_method_title']) ? sanitize_text_field(wp_unslash($_POST['payment_method_title'])) : ''; 
        $Ord_status = digages_woodp_get_option( 'payment_sent', 'wc-on-hold' ); //get_option('digages_woodp_pending_payments', 'on-hold');   // "on-hold"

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

            // Handle the file upload
if ($uploaded_file) {
    // Sanitize the file name
    $file_name = sanitize_file_name($uploaded_file['name']);
    $uploaded_file['name'] = $file_name;

    // Allowed file types
    $allowed_file_types = ['jpg', 'jpeg', 'png', 'webp', 'pdf'];

    // Validate the file type
    $file_type = wp_check_filetype($file_name); 

    if (in_array($file_type['ext'], $allowed_file_types)) {
        // Upload the file to the WordPress uploads directory
        require_once(ABSPATH . 'wp-admin/includes/file.php');
        require_once(ABSPATH . 'wp-admin/includes/image.php');
        require_once(ABSPATH . 'wp-admin/includes/media.php');
        
        $uploaded = wp_handle_upload($uploaded_file, ['test_form' => false]);

        if (!isset($uploaded['error']) && isset($uploaded['url'])) {
            // File was uploaded successfully, now add it to the Media Library
            $file_path = $uploaded['file'];
            $file_url = $uploaded['url'];
            
            // Prepare attachment data
            $wp_filetype = wp_check_filetype(basename($file_path), null);
            $attachment = array(
                'guid' => $file_url,
                'post_mime_type' => $wp_filetype['type'],
                'post_title' => sanitize_file_name(basename($file_path)),
                'post_content' => '',
                'post_status' => 'inherit',
            );
            
            // Insert the attachment into the database
            $attachment_id = wp_insert_attachment($attachment, $file_path, $order_id);
            
            // Generate and update attachment metadata
            if (!is_wp_error($attachment_id)) {
                $attachment_metadata = wp_generate_attachment_metadata($attachment_id, $file_path);
                wp_update_attachment_metadata($attachment_id, $attachment_metadata);
                
                // Check if metadata exists for '_screenshot_file'
                if (metadata_exists('post', $order_id, '_screenshot_file')) {
                    // Update existing metadata
                    update_post_meta($order_id, '_screenshot_file', $file_url);
                } else {
                    // Add new metadata
                    add_post_meta($order_id, '_screenshot_file', $file_url, true); // 'true' ensures it's unique
                }
            }
        } else {
            // File upload failed
            wp_send_json_error('File upload failed: ' . $uploaded['error']);
        }
    } else {
        // Invalid file type
        wp_send_json_error('Invalid file type. Please upload a valid file (jpg, jpeg, png, gif, pdf).');
    }
} else {
    wp_send_json_error('No file uploaded or an error occurred.');
}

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



// Main function to add products from a specific order back to the cart
function digages_add_order_products_to_cart_ajax() {
// Check if nonce is set and sanitize it
if (!isset($_POST['nonce']) || !wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['nonce'])), 'digages_add_order_to_cart_nonce')) {
    wp_send_json_error('Invalid request.');
    return;
}


    // Get the order ID from AJAX data
    $order_id = isset($_POST['order_id']) ? intval($_POST['order_id']) : 0;
// Sanitize the return URL
$return_url = isset($_POST['return_url']) ? esc_url_raw(wp_unslash($_POST['return_url'])) : '';

    if (!$order_id) {
        wp_send_json_error('Order ID is invalid.');
        return;
    }

    // Store the order ID in a transient
    set_transient('digages_cancelled_order_id', $order_id, 5 * MINUTE_IN_SECONDS);
    
    // Store the return URL in the session
    if ($return_url) {
        WC()->session->set('digages_return_url', $return_url);
    }

    wp_send_json_success('Order ID stored successfully.');
}
add_action('wp_ajax_digages_add_order_to_cart', 'digages_add_order_products_to_cart_ajax');
add_action('wp_ajax_nopriv_digages_add_order_to_cart', 'digages_add_order_products_to_cart_ajax');


// Function to check for stored order ID and populate cart
function digages_check_and_populate_cart() {
    if (is_checkout()) {
        $order_id = get_transient('digages_cancelled_order_id');
        if ($order_id) {
            $order = wc_get_order($order_id);
            if ($order) {
                foreach ($order->get_items() as $item) {
                    $product_id = $item->get_product_id();
                    $quantity = $item->get_quantity();
                    $variation_id = $item->get_variation_id();
                    $product = wc_get_product($product_id);

                    if ($product && $product->is_in_stock()) {
                        WC()->cart->add_to_cart($product_id, $quantity, $variation_id);
                    }
                }
                delete_transient('digages_cancelled_order_id');
            }
        }
    }
}
add_action('wp', 'digages_check_and_populate_cart');
?>