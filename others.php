<?php
if ( ! defined( 'ABSPATH' ) ) exit; // Exit if accessed directly
//status

add_action('wp_ajax_digages_update_order_status', 'digages_update_order_status');
add_action('wp_ajax_nopriv_digages_update_order_status', 'digages_update_order_status'); // For non-logged-in users

function digages_update_order_status() {
    // Ensure the necessary parameters are received
    if (isset($_POST['order_id']) && isset($_POST['status'])) { 
    check_ajax_referer('digages_send_p2p_confirmation', 'nonce');

        $order_id = isset($_POST['order_id']) ? sanitize_text_field(wp_unslash($_POST['order_id'])) : '';
        $status = isset($_POST['status']) ? sanitize_text_field(wp_unslash($_POST['status'])) : ''; 

        //error_log('Updating order status for order ID ' . $order_id . ' to ' . $status);

        // Load the WooCommerce order
        $order = wc_get_order($order_id);

        //error_log('Order object: ' . var_export($order, true));

        if ($order) {
            try {
                // Update the order status
                $order->update_status($status, 'Order status updated via AJAX.');
                $order->save(); // Save the changes to the order

                //error_log('Order status updated successfully');

                // Return a success response
                wp_send_json_success();
            } catch (Exception $e) {
                //error_log('Error updating order status: ' . $e->getMessage());
                wp_send_json_error('Error updating order status');
            }
        } else {
            wp_send_json_error('Order not found');
        }
    } else {
        wp_send_json_error('Invalid data provided');
    }

    wp_die(); // Terminate the script
}


add_action('wp_ajax_digages_upload_screenshot', 'digages_upload_screenshot_and_update_order');
add_action('wp_ajax_nopriv_digages_upload_screenshot', 'digages_upload_screenshot_and_update_order');  // For non-logged-in users

function digages_upload_screenshot_and_update_order() {
    // Check if the required POST parameters are set
    if (isset($_POST['order_id']) && isset($_POST['payment_method_title'])) {        
        check_ajax_referer('digages_send_p2p_confirmation', 'nonce'); 
        $uploaded_file = $_FILES['screenshot'] ?? null;
        $order_id = intval($_POST['order_id']);
        $payment_method_title = isset($_POST['payment_method_title']) ? sanitize_text_field(wp_unslash($_POST['payment_method_title'])) : ''; 
        $Ord_status = isset($_POST['status']) ? sanitize_text_field(wp_unslash($_POST['status'])) : '';  // "on-hold"

//       error_log('uploaded img: ' . $uploaded_file);

        // Debug: Log the received order status
        //error_log("Order Status Received: " . $Ord_status);

        // Load the WooCommerce order
        $order = wc_get_order($order_id);

        if ($order) {
            // Check if the status is valid before setting it
            if (!empty($Ord_status)) {
                // Ensure the status is valid for WooCommerce
                if (in_array('wc-' . $Ord_status, array_keys(wc_get_order_statuses()))) {
                    // Update the status to 'on-hold' instead of creating a new one
                    if ($order->get_status() !== $Ord_status) { // Only update if status is different
                        $order->set_status($Ord_status);
                        //error_log("Order status updated to: " . $Ord_status);
                    }
                } else {
                    //error_log('Invalid order status: ' . $Ord_status);
                }
            }

            // Update the payment method title
            $order->set_payment_method_title($payment_method_title);

            // Handle file upload
            if ($uploaded_file) {
                // Sanitize the file name
                $file_name = sanitize_file_name($uploaded_file['name']);
                $uploaded_file['name'] = $file_name;
            
                // Allowed file types (you can adjust this as per your requirements)
                $allowed_file_types = ['jpg', 'jpeg', 'png', 'gif', 'pdf']; // Add allowed types
            
                // Validate the file type
                $file_type = wp_check_filetype($file_name);
            
                if (in_array($file_type['ext'], $allowed_file_types)) {
                    // Upload the file to the WordPress uploads directory
                    $uploaded = wp_handle_upload($uploaded_file, ['test_form' => false]);
            
                    if (!isset($uploaded['error']) && isset($uploaded['url'])) {
                        // File was uploaded successfully, store the URL or file name in order meta
                        update_post_meta($order_id, '_screenshot_file', $uploaded['url']);
                        //error_log('Screenshot uploaded successfully: ' . $uploaded['url']);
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
            $redirect_url = home_url('/checkout/order-received/' . $order_id . '/?key=' . $order_key);

            // Debug: Log the successful update
            //error_log('Order updated successfully. Redirecting to: ' . $redirect_url);

            // Send a success response with the redirect URL
            wp_send_json_success(array(
                'redirect' => $redirect_url
            ));
        } else {
            //error_log('Order not found with ID: ' . $order_id);
            wp_send_json_error('Order not found');
        }
    } else {
        //error_log('Missing order ID or payment method title in request.');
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


?>