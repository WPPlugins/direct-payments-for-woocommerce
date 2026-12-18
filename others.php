<?php
if ( ! defined( 'ABSPATH' ) ) exit; // Exit if accessed directly
//status

// phpcs:disable 
add_action('wp_ajax_digages_update_order_status', 'digages_update_order_status');
add_action('wp_ajax_nopriv_digages_update_order_status', 'digages_update_order_status'); // For non-logged-in users

function digages_get_submitted_order_key() {
    return isset($_POST['order_key']) ? sanitize_text_field(wp_unslash($_POST['order_key'])) : '';
}
// phpcs:enable
function digages_current_request_can_access_order($order) {
    if (!$order || !is_a($order, 'WC_Order')) {
        return false;
    }

    $current_user_id = get_current_user_id();

    if ($current_user_id > 0 && (int) $order->get_customer_id() === (int) $current_user_id) {
        return true;
    }

    $submitted_key = digages_get_submitted_order_key();
    $order_key     = $order->get_order_key();

    return '' !== $submitted_key && '' !== $order_key && hash_equals($order_key, $submitted_key);
}

function digages_require_order_access($order) {
    if (digages_current_request_can_access_order($order)) {
        return true;
    }

    wp_send_json_error(__( 'Unauthorized access', 'direct-payments-for-woocommerce' ), 403);
    return false;
}

function digages_update_order_status() {
    check_ajax_referer( 'digages_send_p2p_confirmation', 'nonce' );
    $order_id = isset( $_POST['order_id'] ) ? absint( $_POST['order_id'] ) : 0;
    $order    = wc_get_order( $order_id );
    if ( ! digages_payment_center_is_direct_order( $order ) ) {
        wp_send_json_error( __( 'Order not found', 'direct-payments-for-woocommerce' ), 404 );
    }
    digages_require_order_access( $order );

    $resource = 'order_' . $order_id;
    $lock     = digages_woodp_acquire_workflow_lock( $resource );
    if ( ! $lock ) {
        wp_send_json_error( __( 'This order is being updated. Please try again.', 'direct-payments-for-woocommerce' ), 409 );
    }

    try {
        $result = digages_finalize_popup_payment( $order_id );
    } finally {
        digages_woodp_release_workflow_lock( $resource, $lock );
    }

    if ( is_wp_error( $result ) ) {
        wp_send_json_error( $result->get_error_message(), 409 );
    }
    wp_send_json_success( array( 'redirect' => $result ) );
}

/** Save evidence and the payment state before sending notifications or reporting success. */
function digages_finalize_popup_payment( $order_id ) {
    $order = digages_woodp_workflow_fresh_order( $order_id );
    if ( ! digages_payment_center_is_direct_order( $order ) || ! digages_current_request_can_access_order( $order ) ) {
        return new WP_Error( 'order_access', __( 'You are not allowed to update this order.', 'direct-payments-for-woocommerce' ) );
    }
    if ( $order->get_meta( '_digages_popup_payment_submitted_at', true ) ) {
        return $order->get_checkout_order_received_url();
    }
    if ( ! digages_woodp_workflow_is_unpaid( $order ) || $order->has_status( digages_get_cancelled_order_status_slug() ) ) {
        return new WP_Error( 'order_status', __( 'This order can no longer accept payment details.', 'direct-payments-for-woocommerce' ) );
    }

    $config     = digages_payment_evidence_settings();
    $attachment = absint( $order->get_meta( '_screenshot_attachment_id', true ) );
    $reference  = $order->get_meta( '_digages_transaction_reference', true );
    if ( ! $config['none'] && ! ( $config['screenshots'] && $attachment ) && ! ( $config['reference'] && $reference ) ) {
        return new WP_Error( 'payment_evidence', __( 'Payment evidence is required for this payment.', 'direct-payments-for-woocommerce' ) );
    }

    $status = digages_woodp_order_first_payment_sent_status( $order );
    if ( ! wc_is_order_status( 'wc-' . $status ) ) {
        return new WP_Error( 'payment_status', __( 'The configured payment status is invalid.', 'direct-payments-for-woocommerce' ) );
    }
    $from = $order->get_status();
    $order->update_meta_data( '_digages_popup_payment_submitted_at', time() );
    digages_woodp_capture_customer_payment_details( $order );
    $record = digages_woodp_selected_order_record( $order );
    $title  = isset( $_POST['payment_method_title'] ) ? sanitize_text_field( wp_unslash( $_POST['payment_method_title'] ) ) : '';
    if ( '' !== $title ) {
        $order->set_payment_method_title( $title );
    }
    if ( ! $order->update_status( $status, 'Customer submitted payment from the Direct Payments popup.' ) ) {
        return new WP_Error( 'save_payment', __( 'Error updating order status', 'direct-payments-for-woocommerce' ) );
    }

    digages_add_payment_timeline_event( $order_id, 'payment_marked_sent', array( 'actor' => 'customer', 'source' => 'checkout', 'unique' => true ) );
    digages_add_payment_timeline_event( $order_id, 'awaiting_verification', array( 'actor' => 'system', 'source' => 'checkout', 'dedupe_seconds' => 300 ) );
    digages_woodp_maybe_send_customer_order_receipt( $order );
    digages_woodp_maybe_send_new_order_email( $order, $from );

    $details = array();
    if ( $record ) {
        $details = array_intersect_key( $record, array_flip( array( 'type', 'reference', 'holder' ) ) );
        $details['provider'] = $record['name'];
    } else {
        foreach ( array( 'type', 'provider', 'reference', 'holder' ) as $field ) {
            $details[ $field ] = isset( $_POST[ 'payment_' . $field ] ) ? sanitize_text_field( wp_unslash( $_POST[ 'payment_' . $field ] ) ) : '';
        }
    }
    $path = $attachment ? get_attached_file( $attachment ) : false;
    digages_direct_payments_send_admin_payment_notification( $order, $path && is_file( $path ) ? array( $path ) : array(), $details );

    return $order->get_checkout_order_received_url();
}

// phpcs:disable 
// Hook to handle the AJAX requests for both logged-in and non-logged-in users
add_action('wp_ajax_digages_upload_screenshot', 'digages_upload_screenshot_and_update_order');
add_action('wp_ajax_nopriv_digages_upload_screenshot', 'digages_upload_screenshot_and_update_order');

function digages_upload_screenshot_and_update_order() {
    // Check if the required POST parameters are set
    if (!isset($_POST['order_id']) || !isset($_POST['payment_method_title'])) {
        wp_send_json_error(__( 'Missing order ID or payment method title', 'direct-payments-for-woocommerce' ));
        return;
    }
    
    check_ajax_referer('digages_send_p2p_confirmation', 'nonce');
    
    // Sanitize the input data
    $order_id = intval($_POST['order_id']);
    $payment_method_title = sanitize_text_field(wp_unslash($_POST['payment_method_title']));
    
    // Load the WooCommerce order
    $order = wc_get_order($order_id);
    
    if (!$order) {
        wp_send_json_error(__( 'Order not found', 'direct-payments-for-woocommerce' ));
        return;
    }

    digages_require_order_access( $order );
    if ( ! digages_payment_center_can_edit_payment( $order ) || $order->has_status( digages_get_cancelled_order_status_slug() ) ) {
        wp_send_json_error( __( 'This order can no longer accept payment details.', 'direct-payments-for-woocommerce' ), 409 );
    }
    
    digages_woodp_capture_customer_payment_details( $order );

    // Update the payment method title
    $order->set_payment_method_title($payment_method_title);

    $evidence_config = function_exists( 'digages_payment_evidence_settings' ) ? digages_payment_evidence_settings() : array( 'screenshots' => true, 'reference' => false );
    $evidence_type   = isset( $_POST['evidence_type'] ) ? sanitize_key( wp_unslash( $_POST['evidence_type'] ) ) : 'screenshot';

    if ( 'reference' === $evidence_type ) {
        if ( empty( $evidence_config['reference'] ) ) {
            wp_send_json_error( array( 'message' => __( 'Transaction references are not enabled for this payment method.', 'direct-payments-for-woocommerce' ) ) );
            return;
        }

        $reference = isset( $_POST['transaction_reference'] ) ? sanitize_text_field( wp_unslash( $_POST['transaction_reference'] ) ) : '';
        $reference = function_exists( 'mb_substr' ) ? mb_substr( $reference, 0, 190 ) : substr( $reference, 0, 190 );
        if ( '' === trim( $reference ) ) {
            wp_send_json_error( array( 'message' => __( 'Enter the transaction reference number.', 'direct-payments-for-woocommerce' ) ) );
            return;
        }

        $order->update_meta_data( '_digages_transaction_reference', $reference );
        $order->update_meta_data( '_digages_payment_evidence_type', 'reference' );
        $order->update_meta_data( '_digages_payment_reference_updated_at', current_time( 'mysql' ) );
        $order->add_order_note( sprintf( 'Customer submitted transaction reference %s from the checkout payment popup.', $reference ) );
        if ( function_exists( 'digages_add_payment_timeline_event' ) ) {
            digages_add_payment_timeline_event( $order_id, 'reference_submitted', array( 'actor' => 'customer', 'source' => 'checkout', 'data' => array( 'reference' => $reference ) ) );
        }
        $order->save();

        wp_send_json_success( array( 'redirect' => $order->get_checkout_order_received_url() ) );
        return;
    }

    if ( 'screenshot' !== $evidence_type || empty( $evidence_config['screenshots'] ) ) {
        wp_send_json_error( array( 'message' => __( 'Screenshot payment proof is not enabled for this payment method.', 'direct-payments-for-woocommerce' ) ) );
        return;
    }
    
    // Handle the file upload
    $uploaded_file = isset($_FILES['screenshot']) ? $_FILES['screenshot'] : null;
    
    if (!$uploaded_file || !isset($uploaded_file['name']) || empty($uploaded_file['name'])) {
        wp_send_json_error(__( 'No file uploaded or an error occurred.', 'direct-payments-for-woocommerce' ));
        return;
    }

    if ( isset( $uploaded_file['size'] ) && (int) $uploaded_file['size'] > 10 * MB_IN_BYTES ) {
        wp_send_json_error( array( 'message' => __( 'The payment proof must be 10 MB or smaller.', 'direct-payments-for-woocommerce' ) ) );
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
        wp_send_json_error(__( 'Invalid file type. Please upload a valid file (jpg, jpeg, png, webp, pdf).', 'direct-payments-for-woocommerce' ));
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
        wp_send_json_error(__( 'File upload failed: Missing file data', 'direct-payments-for-woocommerce' ));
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
    $order->update_meta_data('_digages_payment_evidence_type', 'screenshot');
    $order->update_meta_data('_digages_payment_proof_updated_at', current_time('mysql'));
    $order->add_order_note('Customer uploaded payment proof from the checkout payment popup.');
    if ( function_exists( 'digages_add_payment_timeline_event' ) ) {
        digages_add_payment_timeline_event( $order_id, 'proof_uploaded', array( 'actor' => 'customer', 'source' => 'checkout', 'data' => array( 'file_name' => wp_basename( $file_path ) ) ) );
    }
    $order->save();
    
    // Method 2: Direct database write (fallback for servers with caching issues)
    update_post_meta($order_id, '_screenshot_file', $file_url);
    update_post_meta($order_id, '_screenshot_attachment_id', $attachment_id);
    
    wp_send_json_success( array( 'redirect' => $order->get_checkout_order_received_url() ) );
}
// phpcs:enable
//Do action when screenshot is skipped




// Hook to handle the AJAX requests for both logged-in and non-logged-in users
add_action('wp_ajax_digages_upload_screenshot_skip', 'digages_upload_screenshot_and_update_order_skip');
add_action('wp_ajax_nopriv_digages_upload_screenshot_skip', 'digages_upload_screenshot_and_update_order_skip');

function digages_upload_screenshot_and_update_order_skip() {
    check_ajax_referer( 'digages_send_p2p_confirmation', 'nonce' );
    $config = digages_payment_evidence_settings();
    if ( ! $config['none'] ) {
        wp_send_json_error( array( 'message' => __( 'Payment evidence is required for this payment.', 'direct-payments-for-woocommerce' ) ) );
    }
    digages_update_order_status();
}

// Previously cached popup scripts may still call this endpoint for the redirect.
add_action( 'wp_ajax_digages_resend_order_email', 'digages_resend_order_email' );
add_action( 'wp_ajax_nopriv_digages_resend_order_email', 'digages_resend_order_email' );
function digages_resend_order_email() {
    check_ajax_referer( 'digages_send_p2p_confirmation', 'nonce' );
    $order = wc_get_order( isset( $_POST['order_id'] ) ? absint( $_POST['order_id'] ) : 0 );
    if ( ! digages_payment_center_is_direct_order( $order ) ) {
        wp_send_json_error( __( 'Order not found', 'direct-payments-for-woocommerce' ), 404 );
    }
    digages_require_order_access( $order );
    wp_send_json_success( array( 'redirect' => $order->get_checkout_order_received_url() ) );
}

// Only a pre-submission Direct Payments checkout may be cancelled by the customer.
// Payment Sent / on-hold / confirmed orders require merchant intervention.
function digages_checkout_can_cancel_order( $order ) {
    if ( ! $order instanceof WC_Order || 'digages_direct_payments' !== $order->get_payment_method() ) {
        return false;
    }
    if ( $order->is_paid() || $order->get_date_paid() || $order->get_meta( '_digages_popup_payment_submitted_at', true ) ) {
        return false;
    }

    $status = sanitize_key( $order->get_status() );
    $before_payment = sanitize_key( preg_replace( '/^wc-/', '', (string) digages_woodp_get_option( 'before_payment', 'wc-checkout-draft' ) ) );
    $payment_sent = sanitize_key( preg_replace( '/^wc-/', '', (string) digages_woodp_get_option( 'payment_sent', 'wc-on-hold' ) ) );
    $confirmed = sanitize_key( preg_replace( '/^wc-/', '', (string) digages_woodp_get_option( 'payment_confirmed', 'wc-processing' ) ) );
    $abandoned = sanitize_key( preg_replace( '/^wc-/', '', (string) digages_woodp_get_option( 'abandoned_status', 'wc-abandoned' ) ) );

    if ( ! in_array( $status, array( 'pending', 'draft', 'checkout-draft', $before_payment ), true ) ) {
        return false;
    }
    if ( in_array( $status, array( 'on-hold', 'processing', 'completed', 'cancelled', 'refunded', 'failed', 'trash', 'test', 'digagestest', $payment_sent, $confirmed, $abandoned, digages_get_cancelled_order_status_slug() ), true ) ) {
        return false;
    }

    foreach ( array( '_digages_payment_evidence_type', '_screenshot_file', '_screenshot_attachment_id', '_digages_transaction_reference', '_digages_payment_proof_updated_at', '_digages_payment_reference_updated_at' ) as $meta_key ) {
        if ( $order->get_meta( $meta_key, true ) ) {
            return false;
        }
    }
    return true;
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

        // phpcs:disable
        $cart_item_data = apply_filters( 'woocommerce_order_again_cart_item_data', array(), $item, $order );
        // phpcs:enable
        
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
        wp_send_json_error(__( 'Invalid request.', 'direct-payments-for-woocommerce' ));
        return;
    }

    if ( ! digages_prepare_cart_for_restore() ) {
        wp_send_json_error( __( 'WooCommerce cart session is not available.', 'direct-payments-for-woocommerce' ) );
        return;
    }

    $raw_order_id = isset($_POST['order_id']) ? sanitize_text_field(wp_unslash($_POST['order_id'])) : '';
    $order_id     = digages_normalize_order_id( $raw_order_id );

    if (!$order_id) {
        wp_send_json_error(__( 'Order ID is invalid.', 'direct-payments-for-woocommerce' ));
        return;
    }

    $order = wc_get_order( $order_id );

    if ( ! $order ) {
        wp_send_json_error( __( 'Order not found.', 'direct-payments-for-woocommerce' ) );
        return;
    }

    if (!digages_require_order_access($order)) {
        return;
    }

    $resource = 'order_' . $order_id;
    $lock     = digages_woodp_acquire_workflow_lock( $resource );
    if ( ! $lock ) {
        wp_send_json_error( __( 'This order is being updated. Please try again.', 'direct-payments-for-woocommerce' ), 409 );
    }
    try {
        $order = digages_woodp_workflow_fresh_order( $order_id );
        $can_restore = false;
        $cancelled_status = digages_get_cancelled_order_status_slug();
        if ( digages_payment_center_is_direct_order( $order ) && digages_current_request_can_access_order( $order ) && wc_is_order_status( 'wc-' . $cancelled_status ) && ! $order->get_meta( '_digages_popup_payment_submitted_at', true ) ) {
            if ( $order->has_status( $cancelled_status ) ) {
                // Retry cart restoration only for a cancellation initiated by this popup.
                $can_restore = ! $order->get_date_paid() && $order->get_meta( '_digages_cancelled_from_popup', true );
            } elseif ( digages_checkout_can_cancel_order( $order ) ) {
                $order->update_meta_data( '_digages_cancelled_from_popup', 'yes' );
                $can_restore = $order->update_status( $cancelled_status, 'Order cancelled after customer closed the payment popup and returned items to cart.' );
            }
        }
    } finally {
        digages_woodp_release_workflow_lock( $resource, $lock );
    }

    if ( ! $can_restore ) {
        wp_send_json_error( __( 'This order can no longer be cancelled from the payment popup.', 'direct-payments-for-woocommerce' ), 409 );
    }
    $restored = digages_restore_order_to_cart( $order );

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
