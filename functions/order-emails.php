<?php
/** Keep customer receipts without duplicating WooCommerce status emails. */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

function digages_woodp_record_customer_order_email( $sent, $email_id, $email ) {
	$order = isset( $email->object ) ? $email->object : null;
	if ( ! $sent || ! $order instanceof WC_Order || ! in_array( $email_id, array( 'customer_on_hold_order', 'customer_processing_order', 'customer_completed_order' ), true ) ) {
		return;
	}
	if ( 'digages_direct_payments' !== $order->get_payment_method() && 0 !== strpos( $order->get_payment_method(), 'digages_direct_payments_' ) ) {
		return;
	}
	$order->update_meta_data( '_digages_customer_order_email_sent', 'yes' );
	$order->save_meta_data();
}
add_action( 'woocommerce_email_sent', 'digages_woodp_record_customer_order_email', 10, 3 );

/** Remember native notifications even when WooCommerce defers delivery. */
function digages_woodp_record_customer_order_email_transition( $order_id, $from, $to, $order ) {
	if ( ! $order instanceof WC_Order || ( 'digages_direct_payments' !== $order->get_payment_method() && 0 !== strpos( $order->get_payment_method(), 'digages_direct_payments_' ) ) ) {
		return;
	}
	$emails = WC()->mailer()->get_emails();
	foreach ( array( 'WC_Email_Customer_On_Hold_Order', 'WC_Email_Customer_Processing_Order', 'WC_Email_Customer_Completed_Order' ) as $email_class ) {
		if ( isset( $emails[ $email_class ] ) && (
			false !== has_action( 'woocommerce_order_status_' . $from . '_to_' . $to . '_notification', array( $emails[ $email_class ], 'trigger' ) )
			|| false !== has_action( 'woocommerce_order_status_' . $to . '_notification', array( $emails[ $email_class ], 'trigger' ) )
		) ) {
			$order->update_meta_data( '_digages_customer_order_email_scheduled', 'yes' );
			$order->save_meta_data();
			return;
		}
	}
	// Draft/custom-to-on-hold transitions have no native WooCommerce receipt.
	if ( in_array( $to, array( 'on-hold', 'processing' ), true ) ) {
		$order->update_meta_data( '_digages_customer_order_receipt_needed', 'yes' );
		$order->save_meta_data();
	}
}
add_action( 'woocommerce_order_status_changed', 'digages_woodp_record_customer_order_email_transition', 5, 4 );

/** Send a fallback only for payment transitions without a native notification. */
function digages_woodp_maybe_send_customer_order_receipt( $order ) {
	if ( ! $order instanceof WC_Order ) {
		return;
	}
	if ( 'digages_direct_payments' !== $order->get_payment_method() && 0 !== strpos( $order->get_payment_method(), 'digages_direct_payments_' ) ) {
		return;
	}
	$status = $order->get_status();
	if ( in_array( $status, array( 'pending', 'completed', 'cancelled', 'refunded', 'failed', 'checkout-draft' ), true ) ) {
		return;
	}
	$payment_sent = sanitize_key( preg_replace( '/^wc-/', '', (string) digages_woodp_get_option( 'payment_sent', 'wc-on-hold' ) ) );
	$is_custom = ! in_array( $status, array( 'on-hold', 'processing' ), true ) && in_array( $status, array( $payment_sent, 'test', 'digagestest' ), true );
	if ( ( ! $is_custom && ! $order->get_meta( '_digages_customer_order_receipt_needed', true ) ) || $order->get_meta( '_digages_customer_order_email_scheduled', true ) || $order->get_meta( '_digages_customer_order_email_sent', true ) ) {
		return;
	}
	// An atomic option prevents concurrent popup requests from sending twice.
	$lock = 'digages_woodp_receipt_lock_' . $order->get_id();
	if ( get_option( $lock, 0 ) && (int) get_option( $lock ) < time() - 300 ) {
		delete_option( $lock );
	}
	if ( ! add_option( $lock, time(), '', false ) ) {
		return;
	}
	try {
		$order->read_meta_data( true );
		if ( $order->get_meta( '_digages_customer_order_email_scheduled', true ) || $order->get_meta( '_digages_customer_order_email_sent', true ) ) {
			return;
		}
		$emails = WC()->mailer()->get_emails();
		if ( isset( $emails['WC_Email_Customer_On_Hold_Order'] ) ) {
			$emails['WC_Email_Customer_On_Hold_Order']->trigger( $order->get_id(), $order );
		}
	} finally {
		delete_option( $lock );
	}
}

/** Save popup details before a status change can send the customer receipt. */
function digages_woodp_capture_customer_payment_details( $order ) {
	if ( $order instanceof WC_Order && isset( $_POST['p2p_cusdetails'] ) && is_string( $_POST['p2p_cusdetails'] ) ) {
		$order->update_meta_data( '_p2p_cusdetails', wp_kses_post( wp_unslash( $_POST['p2p_cusdetails'] ) ) ); // phpcs:ignore WordPress.Security.NonceVerification.Missing -- Called after the payment handler's nonce and order-access checks.
	}
}

/** Custom payment statuses may have no built-in WooCommerce new-order notification. */
function digages_woodp_maybe_send_new_order_email( $order, $from ) {
    $emails = WC()->mailer()->get_emails();
    $already_sent = method_exists( $order, 'get_new_order_email_sent' ) ? $order->get_new_order_email_sent() : $order->get_meta( '_new_order_email_sent', true );
    if ( empty( $emails['WC_Email_New_Order'] ) || $already_sent ) {
        return;
    }
    $email = $emails['WC_Email_New_Order'];
    $hook  = 'woocommerce_order_status_' . $from . '_to_' . $order->get_status();
    if ( false !== has_action( $hook, array( 'WC_Emails', 'send_transactional_email' ) )
        || false !== has_action( $hook, array( 'WC_Emails', 'queue_transactional_email' ) )
    ) {
        if ( false !== has_action( $hook . '_notification', array( $email, 'trigger' ) ) ) {
            return;
        }
    }
    $email->trigger( $order->get_id(), $order );
}

/** A billing address already receiving the customer notice needs no admin copy. */
function digages_woodp_cancelled_order_admin_recipients( $recipients, $order ) {
    if ( ! digages_payment_center_is_direct_order( $order ) ) {
        return $recipients;
    }
    $emails = WC()->mailer()->get_emails();
    $customer = isset( $emails['WC_Email_Customer_Cancelled_Order'] ) ? $emails['WC_Email_Customer_Cancelled_Order'] : null;
    if ( ! $customer || ! $customer->is_enabled() ) {
        return $recipients;
    }
    $billing = $order->get_billing_email();
    return implode( ', ', array_filter( array_map( 'trim', explode( ',', $recipients ) ), static function ( $recipient ) use ( $billing ) {
        return '' !== $recipient && 0 !== strcasecmp( $recipient, $billing );
    } ) );
}
add_filter( 'woocommerce_email_recipient_cancelled_order', 'digages_woodp_cancelled_order_admin_recipients', 10, 2 );
