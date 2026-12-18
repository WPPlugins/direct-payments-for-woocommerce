<?php
/**
 * Manual WooCommerce Subscriptions renewals for Direct Payments.
 *
 * WooCommerce Subscriptions owns the billing schedule and creates each renewal
 * order. Direct Payments prepares that order for the existing payment popup and
 * Payment Center, emails the customer a secure link, and waits for the store to
 * confirm the payment.
 *
 * @package Direct_Payments_For_WooCommerce
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** Return whether recurring Direct Payments are enabled. */
function digages_woodp_recurring_payments_enabled() {
	if ( ! defined( 'DIGAGES_DIRECT_PAYMENTS_IS_PRO' ) || ! DIGAGES_DIRECT_PAYMENTS_IS_PRO ) {
		return false;
	}
	$settings = get_option( 'woocommerce_digages_direct_payments_settings', array() );
	return ! empty( $settings['accept_recurring_payments'] ) && 'yes' === $settings['accept_recurring_payments'];
}

/** Subscription capabilities controlled by the recurring-payments setting. */
function digages_woodp_subscription_features() {
	return array(
		'subscriptions',
		'subscription_cancellation',
		'subscription_suspension',
		'subscription_reactivation',
		'subscription_amount_changes',
		'subscription_date_changes',
		'subscription_payment_method_change',
		'subscription_payment_method_change_admin',
		'multiple_subscriptions',
	);
}

/** Do not advertise subscription support when the setting is disabled. */
function digages_woodp_filter_gateway_supports( $supports, $feature, $gateway ) {
	if ( ! $gateway || 0 !== strpos( (string) $gateway->id, 'digages_direct_payments' ) || ! in_array( $feature, digages_woodp_subscription_features(), true ) ) {
		return $supports;
	}

	return digages_woodp_recurring_payments_enabled();
}
add_filter( 'woocommerce_payment_gateway_supports', 'digages_woodp_filter_gateway_supports', 10, 3 );

/** Determine whether an order is a WooCommerce Subscriptions renewal. */
function digages_woodp_is_renewal_order( $order ) {
	if ( ! $order instanceof WC_Order ) {
		return false;
	}

	if ( function_exists( 'wcs_order_contains_renewal' ) ) {
		return (bool) wcs_order_contains_renewal( $order );
	}

	return (bool) $order->get_meta( '_subscription_renewal', true );
}

/** Get the account values shown in the existing Payment Center instructions. */
function digages_woodp_recurring_record_values( $record ) {
	$account = isset( $record['account'] ) && is_array( $record['account'] ) ? $record['account'] : array();

	if ( 'bank' === $record['type'] ) {
		$values = array( $account['bank_name'] ?? '', $account['account_number'] ?? '', $account['account_name'] ?? '' );
	} elseif ( 'mobile' === $record['type'] ) {
		$values = array( $account['mobile_name'] ?? '', $account['phone_number'] ?? '', $account['account_name'] ?? '' );
	} elseif ( 'crypto' === $record['type'] ) {
		$values = array( $account['crypto_symbol'] ?? $account['crypto_name'] ?? '', $account['account_name'] ?? '', $account['phone_number'] ?? '' );
	} else {
		$values = array( $account['p2p_name'] ?? '', $account['account_id'] ?? '', $account['account_name'] ?? '' );
	}

	return array_values( array_filter( array_map( 'strval', $values ), 'strlen' ) );
}

/** Store the selected account on a renewal order for the popup and Payment Center. */
function digages_woodp_prepare_renewal_order_record( $order, $record ) {
	if ( ! $order instanceof WC_Order || ! is_array( $record ) || empty( $record['id'] ) ) {
		return;
	}

	$values = digages_woodp_recurring_record_values( $record );
	$order->set_payment_method( 'digages_direct_payments' );
	$order->set_payment_method_title( digages_woodp_checkout_title( $record ) );
	$order->update_meta_data( '_digages_selected_checkout_method', $record['id'] );
	$order->update_meta_data( '_digages_recurring_renewal', 'yes' );

	if ( $values ) {
		$order->update_meta_data( '_digages_paymentdetails', implode( ' | ', $values ) );
	}
}

/** Find the payment record selected when the subscription was purchased. */
function digages_woodp_recurring_payment_record( $renewal_order, $subscription = null ) {
	$record_id = (string) $renewal_order->get_meta( '_digages_selected_checkout_method', true );

	if ( ! $record_id && $subscription instanceof WC_Order ) {
		$record_id = (string) $subscription->get_meta( '_digages_selected_checkout_method', true );
	}

	if ( ! $record_id && $subscription instanceof WC_Order && $subscription->get_parent_id() ) {
		$parent = wc_get_order( $subscription->get_parent_id() );
		if ( $parent ) {
			$record_id = (string) $parent->get_meta( '_digages_selected_checkout_method', true );
		}
	}

	$record = $record_id ? digages_woodp_get_payment_record( $record_id ) : null;
	if ( ! $record ) {
		$active = digages_woodp_get_active_payment_records();
		$record = $active ? reset( $active ) : null;
	}

	return $record;
}

/** Preserve the chosen payment account on newly created subscriptions. */
function digages_woodp_store_subscription_record( $subscription, $order ) {
	if ( ! digages_woodp_recurring_payments_enabled() || ! $subscription instanceof WC_Order || ! $order instanceof WC_Order || 'digages_direct_payments' !== $order->get_payment_method() ) {
		return;
	}

	$record_id = (string) $order->get_meta( '_digages_selected_checkout_method', true );
	if ( $record_id ) {
		$subscription->update_meta_data( '_digages_selected_checkout_method', $record_id );
		$subscription->save();
	}
}
add_action( 'woocommerce_checkout_subscription_created', 'digages_woodp_store_subscription_record', 20, 2 );

/** Add Direct Payments data while WooCommerce creates the renewal order. */
function digages_woodp_prepare_created_renewal_order( $renewal_order, $subscription ) {
	if ( ! digages_woodp_recurring_payments_enabled() || ! $renewal_order instanceof WC_Order || ! $subscription instanceof WC_Order ) {
		return $renewal_order;
	}

	$gateway_id = $subscription->get_payment_method();
	if ( 0 !== strpos( (string) $gateway_id, 'digages_direct_payments' ) ) {
		return $renewal_order;
	}

	$record = digages_woodp_recurring_payment_record( $renewal_order, $subscription );
	if ( $record ) {
		digages_woodp_prepare_renewal_order_record( $renewal_order, $record );
	}

	return $renewal_order;
}
add_filter( 'wcs_renewal_order_created', 'digages_woodp_prepare_created_renewal_order', 20, 2 );

/** Return subscriptions related to a renewal order. */
function digages_woodp_get_renewal_subscriptions( $renewal_order ) {
	if ( ! function_exists( 'wcs_get_subscriptions_for_renewal_order' ) ) {
		return array();
	}

	$subscriptions = wcs_get_subscriptions_for_renewal_order( $renewal_order );
	return is_array( $subscriptions ) ? $subscriptions : array();
}

/** Send the styled customer renewal payment email once. */
function digages_woodp_send_renewal_payment_email( $renewal_order ) {
	if ( $renewal_order->get_meta( '_digages_recurring_payment_email_sent', true ) ) {
		return true;
	}

	$email = $renewal_order->get_billing_email();
	if ( ! is_email( $email ) || ! function_exists( 'digages_direct_payments_email_card' ) ) {
		return false;
	}

	$url = function_exists( 'digages_payment_center_guest_url' )
		? digages_payment_center_guest_url( $renewal_order )
		: $renewal_order->get_checkout_payment_url();
	$subscriptions = digages_woodp_get_renewal_subscriptions( $renewal_order );
	$subscription  = $subscriptions ? reset( $subscriptions ) : null;
	$rows = array(
		__( 'Renewal order', 'direct-payments-for-woocommerce' ) => '#' . $renewal_order->get_order_number(),
		__( 'Payment method', 'direct-payments-for-woocommerce' ) => $renewal_order->get_payment_method_title(),
	);
	if ( $subscription instanceof WC_Order ) {
		$rows[ __( 'Subscription', 'direct-payments-for-woocommerce' ) ] = '#' . $subscription->get_order_number();
	}

	$message = digages_direct_payments_email_card(
		array(
			'eyebrow'      => __( 'Subscription renewal', 'direct-payments-for-woocommerce' ),
			'amount'       => $renewal_order->get_formatted_order_total(),
			'title'        => sprintf( __( 'Payment is due for renewal order #%s', 'direct-payments-for-woocommerce' ), $renewal_order->get_order_number() ),
			'intro'        => __( 'Your subscription renewal is awaiting payment. Use the secure link below to view the account details and submit your payment information.', 'direct-payments-for-woocommerce' ),
			'rows'         => $rows,
			'action_url'   => $url,
			'action_label' => __( 'Pay renewal', 'direct-payments-for-woocommerce' ),
			'security'     => __( 'This secure link is tied to your renewal order.', 'direct-payments-for-woocommerce' ),
		)
	);

	$sent = wp_mail(
		$email,
		sprintf( __( 'Payment due for subscription renewal #%s', 'direct-payments-for-woocommerce' ), $renewal_order->get_order_number() ),
		$message,
		array( 'Content-Type: text/html; charset=UTF-8' )
	);

	if ( $sent ) {
		$renewal_order->update_meta_data( '_digages_recurring_payment_email_sent', current_time( 'mysql' ) );
		$renewal_order->add_order_note( __( 'Subscription renewal payment link emailed to the customer.', 'direct-payments-for-woocommerce' ) );
		$renewal_order->save();
	}

	return $sent;
}

/** Prepare a due renewal and leave it awaiting the customer's direct payment. */
function digages_woodp_scheduled_subscription_payment( $amount, $renewal_order ) {
	if ( ! digages_woodp_recurring_payments_enabled() || ! $renewal_order instanceof WC_Order ) {
		return;
	}

	$subscriptions = digages_woodp_get_renewal_subscriptions( $renewal_order );
	$subscription  = $subscriptions ? reset( $subscriptions ) : null;
	$record        = digages_woodp_recurring_payment_record( $renewal_order, $subscription );

	if ( $record ) {
		digages_woodp_prepare_renewal_order_record( $renewal_order, $record );
	}

	if ( (float) $amount <= 0 ) {
		$renewal_order->save();
		$renewal_order->payment_complete();
		return;
	}

	if ( 'pending' !== $renewal_order->get_status() ) {
		$renewal_order->set_status( 'pending' );
	}
	$renewal_order->add_order_note( __( 'Awaiting customer payment for this subscription renewal.', 'direct-payments-for-woocommerce' ) );
	$renewal_order->save();

	foreach ( $subscriptions as $related_subscription ) {
		if ( $related_subscription instanceof WC_Order && $related_subscription->has_status( 'active' ) ) {
			$related_subscription->update_status( 'on-hold', __( 'Awaiting payment for renewal order.', 'direct-payments-for-woocommerce' ) );
		}
	}

	digages_woodp_send_renewal_payment_email( $renewal_order );
}
add_action( 'woocommerce_scheduled_subscription_payment_digages_direct_payments', 'digages_woodp_scheduled_subscription_payment', 10, 2 );

/**
 * WooCommerce Subscriptions automatically handles processing/completed orders.
 * If the store uses a custom confirmed status, explicitly record the renewal so
 * the subscription is reactivated and its next payment date advances.
 */
function digages_woodp_record_custom_confirmed_renewal( $order_id, $from, $to, $order ) {
	if ( ! digages_woodp_is_renewal_order( $order ) || in_array( $to, array( 'processing', 'completed' ), true ) || $order->get_meta( '_digages_recurring_payment_recorded', true ) ) {
		return;
	}

	$confirmed = function_exists( 'digages_payment_center_confirmed_statuses' )
		? digages_payment_center_confirmed_statuses()
		: array( 'processing', 'completed' );
	if ( ! in_array( $to, $confirmed, true ) || ! class_exists( 'WC_Subscriptions_Manager' ) ) {
		return;
	}

	$order->update_meta_data( '_digages_recurring_payment_recorded', current_time( 'mysql' ) );
	$order->save();
	WC_Subscriptions_Manager::process_subscription_payments_on_order( $order );
}
add_action( 'woocommerce_order_status_changed', 'digages_woodp_record_custom_confirmed_renewal', 30, 4 );
