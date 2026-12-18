<?php
/**
 * Unified payment-record helpers and checkout integration.
 *
 * The existing four option arrays remain the source of truth so upgrades do
 * not invalidate records created by earlier plugin versions.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// This feature now lives in the main plugin. Prevent the former optional
// checkout-options add-on from registering duplicate cloned gateways.
function digages_woodp_disable_legacy_checkout_options_addon() {
	remove_action( 'plugins_loaded', 'woodp_checkout_options_addon_bootstrap', 20 );
}
add_action( 'plugins_loaded', 'digages_woodp_disable_legacy_checkout_options_addon', 19 );

function digages_woodp_payment_type_config() {
	return array(
		'bank'   => array( 'label' => __( 'Bank Transfer', 'direct-payments-for-woocommerce' ), 'option' => 'digages_direct_bank_accounts', 'country' => 'bank_country', 'currency' => 'bank_currency' ),
		'mobile' => array( 'label' => __( 'Mobile Money', 'direct-payments-for-woocommerce' ), 'option' => 'digages_direct_mobile_accounts', 'country' => 'mobile_country', 'currency' => 'mobile_currency' ),
		'crypto' => array( 'label' => __( 'Crypto', 'direct-payments-for-woocommerce' ), 'option' => 'digages_direct_crypto_accounts', 'country' => 'crypto_country', 'currency' => '' ),
		'p2p'    => array( 'label' => __( 'Peer-to-Peer', 'direct-payments-for-woocommerce' ), 'option' => 'digages_direct_p2p_accounts', 'country' => 'p2p_country', 'currency' => 'p2p_currency' ),
	);
}

function digages_woodp_record_id( $type, $index ) {
	return sanitize_key( $type ) . ':' . absint( $index );
}

function digages_woodp_gateway_record_id( $type, $index ) {
	return 'digages_direct_payments__' . sanitize_key( $type ) . '__' . absint( $index );
}

function digages_woodp_parse_record_id( $record_id ) {
	$record_id = (string) $record_id;
	if ( preg_match( '/^digages_direct_payments__([a-z0-9_]+)__([0-9]+)$/', $record_id, $matches ) ) {
		return array( $matches[1], absint( $matches[2] ) );
	}
	if ( preg_match( '/^([a-z0-9_]+):([0-9]+)$/', $record_id, $matches ) ) {
		return array( $matches[1], absint( $matches[2] ) );
	}
	return array( '', 0 );
}

function digages_woodp_get_record_name( $type, $account ) {
	switch ( $type ) {
		case 'bank':
			return isset( $account['bank_name'] ) ? $account['bank_name'] : __( 'Bank Transfer', 'direct-payments-for-woocommerce' );
		case 'mobile':
			return isset( $account['mobile_name'] ) ? $account['mobile_name'] : __( 'Mobile Money', 'direct-payments-for-woocommerce' );
		case 'crypto':
			return ! empty( $account['crypto_symbol'] ) ? $account['crypto_symbol'] : ( isset( $account['crypto_name'] ) ? $account['crypto_name'] : __( 'Crypto', 'direct-payments-for-woocommerce' ) );
		case 'p2p':
			return isset( $account['p2p_name'] ) ? $account['p2p_name'] : __( 'Peer-to-Peer', 'direct-payments-for-woocommerce' );
	}
	return '';
}

function digages_woodp_get_record_reference( $type, $account ) {
	switch ( $type ) {
		case 'bank': return isset( $account['account_number'] ) ? $account['account_number'] : '';
		case 'mobile': return isset( $account['phone_number'] ) ? $account['phone_number'] : '';
		case 'crypto': return isset( $account['phone_number'] ) ? $account['phone_number'] : '';
		case 'p2p': return isset( $account['account_id'] ) ? $account['account_id'] : '';
	}
	return '';
}

function digages_woodp_get_all_payment_records( $include_disabled = true ) {
	$records = array();
	foreach ( digages_woodp_payment_type_config() as $type => $config ) {
		$accounts = get_option( $config['option'], array() );
		$accounts = is_array( $accounts ) ? $accounts : array();
		foreach ( $accounts as $index => $account ) {
			if ( ! is_array( $account ) || ( ! $include_disabled && isset( $account['enabled'] ) && 1 !== absint( $account['enabled'] ) ) ) {
				continue;
			}
			$name      = sanitize_text_field( digages_woodp_get_record_name( $type, $account ) );
			$reference = sanitize_text_field( digages_woodp_get_record_reference( $type, $account ) );
			$holder    = isset( $account['account_name'] ) ? sanitize_text_field( $account['account_name'] ) : '';
			$parts     = array_values( array_filter( array( $name, $reference, $holder ) ) );
			$id        = digages_woodp_record_id( $type, $index );
			$records[ $id ] = array(
				'id'         => $id,
				'gateway_id' => digages_woodp_gateway_record_id( $type, $index ),
				'type'       => $type,
				'index'      => absint( $index ),
				'label'      => implode( ' | ', $parts ),
				'name'       => $name,
				'reference'  => $reference,
				'holder'     => $holder,
				'account'    => $account,
				'enabled'    => ! isset( $account['enabled'] ) || 1 === absint( $account['enabled'] ),
			);
		}
	}
	return $records;
}

function digages_woodp_get_payment_method_choices() {
	$choices = array();
	foreach ( digages_woodp_get_all_payment_records( false ) as $id => $record ) {
		$choices[ $id ] = $record['label'];
	}
	return $choices;
}

function digages_woodp_get_active_record_ids() {
	$settings = get_option( 'woocommerce_digages_direct_payments_settings', array() );
	$value    = isset( $settings['active_payment_methods'] ) ? $settings['active_payment_methods'] : array();
	$ids      = is_array( $value ) ? $value : array( $value );
	$records  = digages_woodp_get_all_payment_records( false );
	$ids      = array_values( array_filter( array_map( 'sanitize_text_field', $ids ), static function ( $id ) use ( $records ) { return isset( $records[ $id ] ); } ) );

	if ( empty( $ids ) && ! array_key_exists( 'active_payment_methods', $settings ) ) {
		$legacy = array(
			'bank'   => 'enable_bank_transfers',
			'mobile' => 'enable_mobile_money',
			'crypto' => 'enable_crypto_money',
			'p2p'    => 'enable_p2p_payments',
		);
		foreach ( $records as $id => $record ) {
			if ( isset( $legacy[ $record['type'] ], $settings[ $legacy[ $record['type'] ] ] ) && 'yes' === $settings[ $legacy[ $record['type'] ] ] ) {
				$ids[] = $id;
				if ( ! defined( 'DIGAGES_DIRECT_PAYMENTS_IS_PRO' ) || ! DIGAGES_DIRECT_PAYMENTS_IS_PRO ) {
					break;
				}
			}
		}
	}

	if ( ! defined( 'DIGAGES_DIRECT_PAYMENTS_IS_PRO' ) || ! DIGAGES_DIRECT_PAYMENTS_IS_PRO ) {
		$ids = array_slice( $ids, 0, 1 );
	}
	return $ids;
}

function digages_woodp_get_active_payment_records() {
	return array_intersect_key( digages_woodp_get_all_payment_records( false ), array_flip( digages_woodp_get_active_record_ids() ) );
}

function digages_woodp_filter_active_accounts( $type, $accounts ) {
	$active_ids = digages_woodp_get_active_record_ids();
	if ( empty( $active_ids ) ) {
		return array();
	}
	$active = array_flip( $active_ids );
	return array_filter(
		(array) $accounts,
		static function ( $account, $index ) use ( $type, $active ) {
			return isset( $active[ digages_woodp_record_id( $type, $index ) ] )
				&& ( ! isset( $account['enabled'] ) || 1 === absint( $account['enabled'] ) );
		},
		ARRAY_FILTER_USE_BOTH
	);
}

/** Limit popup records to the checkout gateway the customer selected. */
function digages_woodp_filter_accounts_for_checkout_context( $type, $accounts, $context ) {
	$context = sanitize_text_field( (string) $context );
	if ( '' === $context ) {
		return $accounts;
	}

	if ( 'digages_direct_payments' === $context ) {
		$allowed = array();
		foreach ( digages_woodp_get_checkout_records( 'default' ) as $record ) {
			if ( $record['type'] === $type ) {
				$allowed[ $record['index'] ] = true;
			}
		}
		return array_filter( (array) $accounts, static function ( $account, $index ) use ( $allowed ) { return isset( $allowed[ $index ] ); }, ARRAY_FILTER_USE_BOTH );
	}

	list( $selected_type, $selected_index ) = digages_woodp_parse_record_id( $context );
	if ( ! $selected_type ) {
		return $accounts;
	}
	if ( $selected_type !== $type ) {
		return array();
	}
	return isset( $accounts[ $selected_index ] ) ? array( $selected_index => $accounts[ $selected_index ] ) : array();
}

function digages_woodp_sync_legacy_method_flags() {
	$settings = get_option( 'woocommerce_digages_direct_payments_settings', array() );
	$settings = is_array( $settings ) ? $settings : array();
	$types    = array();
	foreach ( digages_woodp_get_active_record_ids() as $id ) {
		list( $type ) = digages_woodp_parse_record_id( $id );
		$types[] = $type;
	}
	$settings['enable_bank_transfers'] = in_array( 'bank', $types, true ) ? 'yes' : 'no';
	$settings['enable_mobile_money']   = in_array( 'mobile', $types, true ) ? 'yes' : 'no';
	$settings['enable_crypto_money']   = in_array( 'crypto', $types, true ) ? 'yes' : 'no';
	$settings['enable_p2p_payments']   = in_array( 'p2p', $types, true ) ? 'yes' : 'no';
	update_option( 'woocommerce_digages_direct_payments_settings', $settings );
}

function digages_woodp_get_payment_record( $record_id ) {
	$records = digages_woodp_get_all_payment_records( true );
	if ( isset( $records[ $record_id ] ) ) {
		return $records[ $record_id ];
	}
	list( $type, $index ) = digages_woodp_parse_record_id( $record_id );
	$key = digages_woodp_record_id( $type, $index );
	return isset( $records[ $key ] ) ? $records[ $key ] : null;
}

function digages_woodp_get_checkout_records( $mode = 'separate' ) {
	return array_filter(
		digages_woodp_get_active_payment_records(),
		static function ( $record ) use ( $mode ) {
			$record_mode = isset( $record['account']['checkout_option'] ) ? $record['account']['checkout_option'] : 'default';
			return $mode === $record_mode;
		}
	);
}

/** One saved logo, routed exclusively to its selected display location. */
function digages_woodp_logo_for_placement( $account, $placement ) {
    if (isset($account['method_logos']) && is_array($account['method_logos'])) return $account['method_logos'][$placement]['url'] ?? '';
    return ($account['logo_placement'] ?? 'default') === $placement ? ($account['checkout_logo'] ?? '') : '';
}

function digages_woodp_group_checkout_logos() {
    $logos=array();
    foreach (digages_woodp_get_checkout_records('default') as $record) {
        $logo=digages_woodp_logo_for_placement($record['account'],'default');
        if ($logo) $logos[]=$logo;
    }
    return array_values(array_unique($logos));
}

function digages_woodp_checkout_title( $record ) {
	return ! empty( $record['account']['checkout_title'] ) ? $record['account']['checkout_title'] : $record['label'];
}

function digages_woodp_expand_available_gateways( $gateways ) {
	$base_id = 'digages_direct_payments';
	if ( ! isset( $gateways[ $base_id ] ) ) {
		return $gateways;
	}
	$base       = $gateways[ $base_id ];
	$separate   = digages_woodp_get_checkout_records( 'separate' );
	$default    = digages_woodp_get_checkout_records( 'default' );
	$registered = function_exists( 'WC' ) && WC()->payment_gateways()
		? WC()->payment_gateways()->payment_gateways()
		: array();
	if ( empty( $default ) && ! empty( $separate ) ) {
		unset( $gateways[ $base_id ] );
	}
	foreach ( $separate as $record ) {
		// Current versions register child methods before this checkout filter.
		// Keep cloning only as a compatibility fallback. In particular, do not
		// restore a registered child that a payment-rules plugin already removed.
		if ( isset( $registered[ $record['gateway_id'] ] ) || isset( $gateways[ $record['gateway_id'] ] ) ) {
			continue;
		}
		$gateway              = clone $base;
		$gateway->id          = $record['gateway_id'];
		$gateway->title       = digages_woodp_checkout_title( $record );
		$gateway->description = isset( $record['account']['checkout_description'] ) ? $record['account']['checkout_description'] : '';
		$gateway->icon        = digages_woodp_logo_for_placement($record['account'],'default');
		$gateway->method_title = $gateway->title;
		$gateways[ $gateway->id ] = $gateway;
	}
	return $gateways;
}
add_filter( 'woocommerce_available_payment_gateways', 'digages_woodp_expand_available_gateways', 20 );

/** Keep the checkout gateway scope distinct from the last chosen account. */
function digages_woodp_order_popup_scope( $order ) {
    $mode = $order->get_meta( '_digages_checkout_scope', true );
    $saved = (string) $order->get_meta( '_digages_selected_checkout_method', true );
    if ( 'combined' === $mode ) return 'digages_direct_payments';
    if ( 'separate' === $mode ) return $saved ?: 'unavailable:0';
    $record = $saved ? digages_woodp_get_payment_record( $saved ) : null;
    // Legacy orders: a saved default account was a selection within the combined gateway.
    return $record && 'separate' === ( $record['account']['checkout_option'] ?? 'default' ) ? $saved : 'digages_direct_payments';
}

function digages_woodp_store_selected_checkout_record( $order, $data = array() ) {
	$payment_method = is_array( $data ) && ! empty( $data['payment_method'] ) ? $data['payment_method'] : $order->get_payment_method();
	$record         = digages_woodp_get_payment_record( $payment_method );
	if ( ! $record && 'digages_direct_payments' === $payment_method ) {
		$default_records = digages_woodp_get_checkout_records( 'default' );
		$record = 1 === count( $default_records ) ? reset( $default_records ) : null;
	}
	if ( 'digages_direct_payments' === $payment_method ) {
		$order->update_meta_data( '_digages_checkout_scope', 'combined' );
		if ( ! $record ) $order->delete_meta_data( '_digages_selected_checkout_method' );
	} elseif ( $record ) {
		$order->update_meta_data( '_digages_checkout_scope', 'separate' );
	}
	if ( ! $record ) {
		return;
	}
	$order->set_payment_method( 'digages_direct_payments' );
	$order->set_payment_method_title( digages_woodp_checkout_title( $record ) );
	$order->update_meta_data( '_digages_selected_checkout_method', $record['id'] );
}
add_action( 'woocommerce_checkout_create_order', 'digages_woodp_store_selected_checkout_record', 20, 2 );

function digages_woodp_store_selected_store_api_record( $order, $request ) {
	$method = $request instanceof WP_REST_Request ? $request->get_param( 'payment_method' ) : '';
	$record = digages_woodp_get_payment_record( $method );
	if ( ! $record && 'digages_direct_payments' !== $method ) {
		return;
	}
	digages_woodp_store_selected_checkout_record( $order, array( 'payment_method' => $method ) );
	$order->save();
}
add_action( 'woocommerce_store_api_checkout_update_order_from_request', 'digages_woodp_store_selected_store_api_record', 20, 2 );

function digages_woodp_gateway_icon( $icon_html, $gateway_id ) {
    if (in_array($gateway_id,array('woodp_stripe','woodp_paystack'),true)) {
        $logo=digages_woodp_logo_for_placement((array)get_option($gateway_id.'_method_options',array()),'default');
        if (!$logo) return $icon_html;
        return '<img src="'.esc_url($logo).'" alt="" style="max-height:28px;max-width:96px;width:auto;height:auto;margin-left:8px;vertical-align:middle;">';
    }
    if ('digages_direct_payments' === $gateway_id) {
        foreach (digages_woodp_group_checkout_logos() as $logo) {
            if (strpos($icon_html,esc_url($logo))===false) $icon_html.='<img src="'.esc_url($logo).'" alt="" style="max-height:28px;max-width:96px;width:auto;height:auto;margin-left:8px;vertical-align:middle;">';
        }
        return $icon_html;
    }
	$record = digages_woodp_get_payment_record( $gateway_id );
	if ( ! $record || !digages_woodp_logo_for_placement($record['account'],'default') ) {
		return $icon_html;
	}
	return '<img src="' . esc_url( digages_woodp_logo_for_placement($record['account'],'default') ) . '" alt="" style="max-height:28px;max-width:96px;width:auto;height:auto;margin-left:8px;vertical-align:middle;">';
}
add_filter( 'woocommerce_gateway_icon', 'digages_woodp_gateway_icon', 21, 2 );

function digages_woodp_selected_order_record( $order ) {
	if ( ! $order instanceof WC_Order ) {
		return null;
	}
	$id = $order->get_meta( '_digages_selected_checkout_method', true );
	return $id ? digages_woodp_get_payment_record( $id ) : null;
}

/** Return the configured non-taxable fee amounts for a payment record. */
function digages_woodp_record_fee_amounts( $record, $subtotal ) {
    if(!DIGAGES_DIRECT_PAYMENTS_IS_PRO)return array();
	$amounts = array();
	$fees    = isset( $record['account']['fees'] ) && is_array( $record['account']['fees'] ) ? $record['account']['fees'] : array();

	foreach ( $fees as $fee ) {
		$value = isset( $fee['value'] ) ? (float) $fee['value'] : 0;
		if ( $value <= 0 ) {
			continue;
		}
		$amount = isset( $fee['type'] ) && 'percentage' === $fee['type'] ? ( (float) $subtotal * $value / 100 ) : $value;
		if ( $amount > 0 ) {
			$amounts[] = (float) wc_format_decimal( $amount, wc_get_price_decimals() );
		}
	}

	return $amounts;
}

/** Return a currency symbol as displayable text rather than an HTML entity. */
function digages_woodp_currency_symbol_text( $currency ) {
	$symbol = get_woocommerce_currency_symbol( $currency );
	return html_entity_decode( $symbol, ENT_QUOTES | ENT_HTML5, get_bloginfo( 'charset' ) );
}

/** Apply the record chosen inside the combined popup to an existing order. */
function digages_woodp_apply_popup_record_to_order( $order, $record ) {
	if ( ! $order instanceof WC_Order || empty( $record['id'] ) ) {
		return false;
	}

	$fee_name = __( 'Payment method fee', 'direct-payments-for-woocommerce' );
	foreach ( $order->get_items( 'fee' ) as $item_id => $item ) {
		if ( $item->get_meta( '_digages_woodp_popup_fee', true ) || $fee_name === $item->get_name() ) {
			$order->remove_item( $item_id );
		}
	}

	foreach ( digages_woodp_record_fee_amounts( $record, $order->get_subtotal() ) as $amount ) {
		$item = new WC_Order_Item_Fee();
		$item->set_name( $fee_name );
		$item->set_amount( $amount );
		$item->set_total( $amount );
		$item->set_tax_status( 'none' );
		$item->add_meta_data( '_digages_woodp_popup_fee', 'yes', true );
		$item->add_meta_data( '_digages_woodp_record_id', $record['id'], true );
		$order->add_item( $item );
	}

	$order->set_payment_method( 'digages_direct_payments' );
	$order->set_payment_method_title( digages_woodp_checkout_title( $record ) );
	$order->update_meta_data( '_digages_selected_checkout_method', $record['id'] );
	$order->calculate_totals( false );
	$order->save();

	return true;
}

/** Save a popup selection and add its fee after the checkout order exists. */
function digages_woodp_ajax_select_popup_record() {
	check_ajax_referer( 'digages_send_p2p_confirmation', 'nonce' );

	$order_id  = isset( $_POST['order_id'] ) ? absint( $_POST['order_id'] ) : 0;
	$record_id = isset( $_POST['record_id'] ) ? sanitize_text_field( wp_unslash( $_POST['record_id'] ) ) : '';
	$order     = wc_get_order( $order_id );
	$records   = digages_woodp_get_active_payment_records();
	$record    = isset( $records[ $record_id ] ) ? $records[ $record_id ] : null;

	if ( ! $order || ! $record ) {
		wp_send_json_error( array( 'message' => __( 'The selected payment method is unavailable.', 'direct-payments-for-woocommerce' ) ), 400 );
	}

	$can_access = ( function_exists( 'digages_current_request_can_access_order' ) && digages_current_request_can_access_order( $order ) )
		|| ( function_exists( 'digages_payment_center_can_access_order' ) && digages_payment_center_can_access_order( $order ) );
	if ( ! $can_access ) {
		wp_send_json_error( array( 'message' => __( 'You are not allowed to update this order.', 'direct-payments-for-woocommerce' ) ), 403 );
	}
	if ( function_exists( 'digages_payment_center_can_change_method' ) && ! digages_payment_center_can_change_method( $order ) ) {
		wp_send_json_error( array( 'message' => __( 'This payment method can no longer be changed.', 'direct-payments-for-woocommerce' ) ), 409 );
	}

	digages_woodp_apply_popup_record_to_order( $order, $record );

	wp_send_json_success(
		array(
			'amount'          => wc_format_decimal( $order->get_total(), wc_get_price_decimals() ),
			'formattedTotal' => wc_price( $order->get_total(), array( 'currency' => $order->get_currency() ) ),
			'currency'        => digages_woodp_currency_symbol_text( $order->get_currency() ),
            'currencyCode'    => $order->get_currency(),
			'recordId'        => $record['id'],
		)
	);
}
add_action( 'wp_ajax_digages_woodp_select_popup_record', 'digages_woodp_ajax_select_popup_record' );
add_action( 'wp_ajax_nopriv_digages_woodp_select_popup_record', 'digages_woodp_ajax_select_popup_record' );

/**
 * Resolve the configured Payment Sent status for an order-first payment.
 *
 * This mirrors the existing popup submission behavior, including test-order
 * statuses, while consistently returning the unprefixed WooCommerce slug.
 */
function digages_woodp_order_first_payment_sent_status( $order ) {
	$status = digages_woodp_get_option( 'payment_sent', 'wc-on-hold' );

	if ( $order instanceof WC_Order ) {
		$billing_email    = strtolower( (string) $order->get_billing_email() );
		$test_emails      = array_filter( array_map( 'trim', explode( ',', (string) get_option( 'digages_woodp_test_order_emails', '' ) ) ) );
		$test_emails      = array_map( 'strtolower', $test_emails );
		$test_order_delay = (int) get_option( 'digages_woodp_test_order_delay', 0 );

		if ( $billing_email && in_array( $billing_email, $test_emails, true ) ) {
			$status = $test_order_delay > 0 ? 'digagestest' : 'test';
		}
	}

	return sanitize_key( preg_replace( '/^wc-/', '', (string) $status ) );
}

/** Mark an order-first Direct Payments order with the configured Payment Sent status. */
function digages_woodp_mark_order_first_payment_sent( $order, $note = '' ) {
	if ( ! $order instanceof WC_Order ) {
		return false;
	}

	$record = digages_woodp_selected_order_record( $order );
	if ( ! $record || 'thankyou' !== ( isset( $record['account']['payment_flow'] ) ? $record['account']['payment_flow'] : 'popup' ) ) {
		return false;
	}

	$is_locked = ( function_exists( 'digages_payment_center_is_confirmed' ) && digages_payment_center_is_confirmed( $order ) )
		|| ( function_exists( 'digages_payment_center_is_terminal' ) && digages_payment_center_is_terminal( $order ) );
	$status    = digages_woodp_order_first_payment_sent_status( $order );
	$valid     = in_array( 'wc-' . $status, array_keys( wc_get_order_statuses() ), true );

	if ( $is_locked || ! $valid ) {
		return false;
	}
	if ( $order->get_status() !== $status ) {
		$order->update_status( $status, $note ? $note : __( 'Customer placed the order using the direct payment instructions.', 'direct-payments-for-woocommerce' ) );
	}
	return true;
}

/** Handle the order-first "I've sent the money" confirmation securely. */
function digages_woodp_handle_order_first_payment_sent() {
	if ( ! isset( $_POST['digages_order_first_action'] ) || 'payment_sent' !== sanitize_key( wp_unslash( $_POST['digages_order_first_action'] ) ) ) {
		return;
	}

	$order_id  = isset( $_POST['digages_order_id'] ) ? absint( $_POST['digages_order_id'] ) : 0;
	$order_key = isset( $_POST['digages_order_key'] ) ? wc_clean( wp_unslash( $_POST['digages_order_key'] ) ) : '';
	$nonce     = isset( $_POST['digages_order_first_nonce'] ) ? sanitize_text_field( wp_unslash( $_POST['digages_order_first_nonce'] ) ) : '';
	$order     = wc_get_order( $order_id );

	if ( ! $order || ! wp_verify_nonce( $nonce, 'digages_order_first_payment_sent_' . $order_id ) ) {
		wp_die( esc_html__( 'The payment confirmation request is invalid. Please return to your order and try again.', 'direct-payments-for-woocommerce' ), '', array( 'response' => 403 ) );
	}

	$can_access = function_exists( 'digages_payment_center_can_access_order' )
		? digages_payment_center_can_access_order( $order, $order_key )
		: ( get_current_user_id() && (int) $order->get_customer_id() === get_current_user_id() )
			|| ( $order_key && hash_equals( $order->get_order_key(), $order_key ) );
	$record = digages_woodp_selected_order_record( $order );

	if ( ! $can_access || ! $record || 'thankyou' !== ( isset( $record['account']['payment_flow'] ) ? $record['account']['payment_flow'] : 'popup' ) ) {
		wp_die( esc_html__( 'You are not allowed to confirm payment for this order.', 'direct-payments-for-woocommerce' ), '', array( 'response' => 403 ) );
	}

	digages_woodp_mark_order_first_payment_sent( $order, __( 'Customer confirmed that the direct payment was sent.', 'direct-payments-for-woocommerce' ) );

	$redirect = add_query_arg( 'digages-payment-sent', '1', $order->get_checkout_order_received_url() );
	wp_safe_redirect( $redirect );
	exit;
}
add_action( 'template_redirect', 'digages_woodp_handle_order_first_payment_sent', 2 );

function digages_woodp_render_thankyou_payment_instructions( $order_id ) {
	$order  = wc_get_order( $order_id );
	$record = digages_woodp_selected_order_record( $order );
	if ( ! $record || 'thankyou' !== ( isset( $record['account']['payment_flow'] ) ? $record['account']['payment_flow'] : 'popup' ) ) {
		return;
	}
	$account = $record['account'];
	$rows    = array();
	$qr_key  = 'bank' === $record['type'] ? 'qr_code_url' : $record['type'] . '_qr_code_url';
	$qr_url  = ! empty( $account[ $qr_key ] ) ? esc_url( $account[ $qr_key ] ) : '';
	if ( 'bank' === $record['type'] ) {
		$rows = array( __( 'Bank', 'direct-payments-for-woocommerce' ) => $account['bank_name'], __( 'Account name', 'direct-payments-for-woocommerce' ) => $account['account_name'], __( 'Account number', 'direct-payments-for-woocommerce' ) => $account['account_number'] );
	} elseif ( 'mobile' === $record['type'] ) {
		$rows = array( __( 'Provider', 'direct-payments-for-woocommerce' ) => $account['mobile_name'], __( 'Account name', 'direct-payments-for-woocommerce' ) => $account['account_name'], __( 'Phone number', 'direct-payments-for-woocommerce' ) => $account['phone_number'] );
	} elseif ( 'crypto' === $record['type'] ) {
		$rows = array( __( 'Cryptocurrency', 'direct-payments-for-woocommerce' ) => $account['crypto_symbol'], __( 'Network', 'direct-payments-for-woocommerce' ) => $account['account_name'], __( 'Wallet address', 'direct-payments-for-woocommerce' ) => $account['phone_number'] );
	} else {
		$rows = array( __( 'Platform', 'direct-payments-for-woocommerce' ) => $account['p2p_name'], __( 'Account name', 'direct-payments-for-woocommerce' ) => $account['account_name'], __( 'Account ID', 'direct-payments-for-woocommerce' ) => $account['account_id'] );
	}
	$top    = get_option( 'digages_payment_methods_top_instructions', __( 'Transfer [Amount] to the account below', 'direct-payments-for-woocommerce' ) );
	$bottom = get_option( 'digages_payment_methods_bottom_instructions', '' );
	$top_amount = html_entity_decode( wp_strip_all_tags( $order->get_formatted_order_total() ), ENT_QUOTES | ENT_HTML5, get_bloginfo( 'charset' ) );
	$top        = str_replace( '[Amount]', esc_html( $top_amount ), $top );
	?>
	<section class="woocommerce-order-details digages-thankyou-payment-instructions">
		<h2 class="woocommerce-order-details__title"><?php echo esc_html( digages_woodp_checkout_title( $record ) ); ?></h2>
		<?php if ( isset( $_GET['digages-payment-sent'] ) && '1' === sanitize_text_field( wp_unslash( $_GET['digages-payment-sent'] ) ) ) : // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Display-only redirect flag. ?>
			<div class="woocommerce-message" role="alert"><?php esc_html_e( 'Thank you. Your payment has been marked as sent.', 'direct-payments-for-woocommerce' ); ?></div>
		<?php endif; ?>
		<div style="font-size:16px;"><?php echo digages_woodp_format_message( $top ); ?></div>
		<table class="woocommerce-table shop_table"><tbody><?php foreach ( $rows as $label => $value ) : ?><tr><th><?php echo esc_html( $label ); ?></th><td><?php echo esc_html( $value ); ?></td></tr><?php endforeach; ?><?php if ( $qr_url ) : ?><tr><th><?php esc_html_e( 'QR code', 'direct-payments-for-woocommerce' ); ?></th><td><a href="<?php echo esc_url( $qr_url ); ?>" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'View QR code', 'direct-payments-for-woocommerce' ); ?></a></td></tr><?php endif; ?></tbody></table>
		<?php if ( $bottom ) : ?><div><?php echo digages_woodp_format_message( $bottom ); ?></div><?php endif; ?>
	</section>
	<?php
}
add_action( 'woocommerce_thankyou', 'digages_woodp_render_thankyou_payment_instructions', 4 );

function digages_woodp_add_record_checkout_fees( $cart ) {
	if ( is_admin() && ! wp_doing_ajax() ) {
		return;
	}
	$method = '';
	if ( isset( $_POST['payment_method'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing -- Read-only checkout recalculation.
		$method = sanitize_text_field( wp_unslash( $_POST['payment_method'] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Missing
	} elseif ( function_exists( 'WC' ) && WC()->session ) {
		$method = WC()->session->get( 'chosen_payment_method' );
	}
	$record = digages_woodp_get_payment_record( $method );
	if ( ! $record && 'digages_direct_payments' === $method ) {
		$default_records = digages_woodp_get_checkout_records( 'default' );
		$record = 1 === count( $default_records ) ? reset( $default_records ) : null;
	}
	if ( ! $record || empty( $record['account']['fees'] ) || ! is_array( $record['account']['fees'] ) ) {
		return;
	}
	foreach ( digages_woodp_record_fee_amounts( $record, $cart->get_subtotal() ) as $amount ) {
		$cart->add_fee( __( 'Payment method fee', 'direct-payments-for-woocommerce' ), $amount, false );
	}
}
add_action( 'woocommerce_cart_calculate_fees', 'digages_woodp_add_record_checkout_fees', 20 );
