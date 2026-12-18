<?php
/** Unified Payment Methods settings screen. */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

function digages_woodp_payment_methods_admin_url() {
	return add_query_arg(
		array( 'page' => 'direct-payments-payment-methods', '_wpnonce' => wp_create_nonce( 'digages_direct_payments_nonce' ) ),
		admin_url( 'admin.php' )
	);
}

function digages_woodp_register_payment_methods_page() {
	add_submenu_page( null, __( 'Payment Methods', 'direct-payments-for-woocommerce' ), __( 'Payment Methods', 'direct-payments-for-woocommerce' ), 'manage_woocommerce', 'direct-payments-payment-methods', 'digages_woodp_render_payment_methods_page' );
}
add_action( 'admin_menu', 'digages_woodp_register_payment_methods_page' );

function digages_woodp_enqueue_payment_methods_admin_assets() {
	$page       = isset( $_GET['page'] ) ? sanitize_key( wp_unslash( $_GET['page'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
	$section    = isset( $_GET['section'] ) ? sanitize_key( wp_unslash( $_GET['section'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
	$is_methods = in_array($page, array('direct-payments-payment-methods','digages-woodp-onboarding'), true);
	$is_general = 'wc-settings' === $page && 'digages_direct_payments' === $section;
	if ( ! $is_methods && ! $is_general ) {
		return;
	}
	wp_enqueue_style( 'digages-admin-direct-payments', plugin_dir_url( __FILE__ ) . '../assets/css/digages-direct-payments.css', array(), digages_woodp_asset_version( dirname(__DIR__) . '/assets/css/digages-direct-payments.css' ) );
	wp_enqueue_style( 'digages-phosphor-icons', plugin_dir_url( __FILE__ ) . '../assets/css/phosphoricons/regular/style.css', array(), digages_woodp_asset_version() );
	wp_enqueue_style( 'digagespqselect-style', plugin_dir_url( __FILE__ ) . '../assets/css/digagespqselect.dev.css', array(), digages_woodp_asset_version() );
	wp_enqueue_style( 'digagesjquery-uijquery-ui', plugin_dir_url( __FILE__ ) . '../assets/css/jquery-ui.css', array(), digages_woodp_asset_version() );
	$active_methods_css = dirname( __DIR__ ) . '/assets/css/active-payment-methods.css';
	wp_enqueue_style( 'digages-active-payment-methods', plugin_dir_url( __FILE__ ) . '../assets/css/active-payment-methods.css', array( 'digagespqselect-style', 'digagesjquery-uijquery-ui' ), digages_woodp_asset_version( $active_methods_css ) );
	wp_enqueue_script( 'digages-woodp-jquery-ui-min', plugin_dir_url( __FILE__ ) . '../assets/js/ajquery-ui.min.js', array( 'jquery' ), digages_woodp_asset_version(), true );
	wp_enqueue_script( 'digages-woodp-digagespqselect-dev', plugin_dir_url( __FILE__ ) . '../assets/js/digagespqselect.dev.js', array( 'jquery', 'digages-woodp-jquery-ui-min' ), digages_woodp_asset_version(), true );
	wp_enqueue_script( 'digages-woodp-selectd', plugin_dir_url( __FILE__ ) . '../assets/js/selectd.js', array( 'jquery', 'digages-woodp-digagespqselect-dev' ), digages_woodp_asset_version( dirname(__DIR__) . '/assets/js/selectd.js' ), true );
	wp_localize_script(
		'digages-woodp-selectd',
		'digagesActivePaymentMethods',
		array( 'limit' => 0 )
	);
	if ( ! $is_methods ) {
		return;
	}
	// Keep WordPress jQuery: loading the bundled second copy clears registered select widgets.
	wp_dequeue_script( 'digages-woodp-jquery-min' );
	wp_dequeue_script( 'digages-admin-script-onboaard-popup' );
	wp_dequeue_script( 'digages-admin-script-onboaard-qrsele-freeonw' );
	wp_dequeue_script( 'digages-admin-script-onboaard-qrsele-freeon' );
	wp_dequeue_style( 'digages-admin-woodp-onboarding-popup' );
	wp_deregister_style( 'digages-admin-woodp-onboarding-popup' );
	wp_enqueue_style( 'digages-admin-woodp-onboarding-popup', plugin_dir_url( __FILE__ ) . '../onboarding/assets/css/popup.css', array(), digages_woodp_asset_version( dirname(__DIR__) . '/onboarding/assets/css/popup.css' ) );
	wp_enqueue_editor();
	wp_enqueue_media();
	wp_enqueue_script('woodp-method-logos', plugin_dir_url(__FILE__).'../assets/presentation/method-logos.js', array(), digages_woodp_asset_version(dirname(__DIR__).'/assets/presentation/method-logos.js'), true);
    wp_enqueue_script( 'digages-payment-methods-admin', plugin_dir_url( __FILE__ ) . '../assets/js/payment-methods-admin.js', array( 'jquery', 'editor', 'quicktags', 'wplink', 'woodp-method-logos' ), digages_woodp_asset_version( dirname(__DIR__) . '/assets/js/payment-methods-admin.js' ), true );
	$gateway_settings = get_option( 'woocommerce_digages_direct_payments_settings', array() );
	$gateway_settings = is_array( $gateway_settings ) ? $gateway_settings : array();
	wp_localize_script(
		'digages-payment-methods-admin',
		'digagesPaymentMethodsAdmin',
		array(
			'ajaxUrl' => admin_url( 'admin-ajax.php' ),
            'gatewayUrl' => woodp_admin_link('direct-payments-gateways',($_GET['page']??'')==='digages-woodp-onboarding'?array('from_setup'=>1):array()),
			'nonce'   => wp_create_nonce( 'digages_woodp_payment_methods' ),
			'addIcon' => plugin_dir_url( __FILE__ ) . '../assets/img/addicon.svg',
			'minusIcon' => plugin_dir_url( __FILE__ ) . '../assets/img/minusicon.svg',
			'payiconsUrl' => plugin_dir_url( __FILE__ ) . '../assets/img/payicons/',
			'isPro'   => defined( 'DIGAGES_DIRECT_PAYMENTS_IS_PRO' ) && DIGAGES_DIRECT_PAYMENTS_IS_PRO,
			'checkoutDefaults' => array(
				'title'       => isset( $gateway_settings['title'] ) ? sanitize_text_field( (string) $gateway_settings['title'] ) : __( 'Direct Payments', 'direct-payments-for-woocommerce' ),
				'description' => isset( $gateway_settings['description'] ) ? wp_kses_post( (string) $gateway_settings['description'] ) : __( 'Pay instantly with bank transfers, mobile money, and peer-to-peer apps.', 'direct-payments-for-woocommerce' ),
			),
			'records' => array_values( digages_woodp_get_all_payment_records( true ) ),
			'i18n'    => array(
				'confirmDelete' => __( 'Delete this payment method?', 'direct-payments-for-woocommerce' ),
				'error'         => __( 'Could not save the payment method. Please review the required fields and try again.', 'direct-payments-for-woocommerce' ),
			),
		)
	);
}
add_action( 'admin_enqueue_scripts', 'digages_woodp_enqueue_payment_methods_admin_assets', 30 );

function digages_woodp_save_payment_methods_instructions() {
	if ( ! isset( $_POST['digages_woodp_payment_methods_settings_nonce'] ) ) {
		return;
	}
	if ( ! current_user_can( 'manage_woocommerce' ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['digages_woodp_payment_methods_settings_nonce'] ) ), 'digages_woodp_payment_methods_settings' ) ) {
		return;
	}
	$top    = isset( $_POST['top_instructions'] ) ? wp_kses_post( wp_unslash( $_POST['top_instructions'] ) ) : '';
	$bottom = isset( $_POST['bottom_instructions'] ) ? wp_kses_post( wp_unslash( $_POST['bottom_instructions'] ) ) : '';
	update_option( 'digages_payment_methods_top_instructions', $top );
	update_option( 'digages_payment_methods_bottom_instructions', $bottom );
	$customer_email_options = array(
		'digages_bank_transfer_customer_email',
		'digages_mobile_transfer_customer_email',
		'digages_crypto_transfer_customer_email',
		'digages_p2p_transfer_customer_email',
	);
	foreach ( $customer_email_options as $option_name ) {
		if ( isset( $_POST[ $option_name ] ) ) {
			update_option( $option_name, sanitize_textarea_field( wp_unslash( $_POST[ $option_name ] ) ) );
		}
	}
	foreach ( array( 'bank', 'mobile', 'crypto', 'p2p' ) as $type ) {
		$prefix = 'bank' === $type ? 'digages_bank_transfer' : ( 'mobile' === $type ? 'digages_mobile_transfer' : ( 'crypto' === $type ? 'digages_crypto_transfer' : 'digages_p2p_transfer' ) );
		update_option( $prefix . '_instructions_transaction', $top );
		update_option( $prefix . '_instructions', $bottom );
	}
	add_settings_error( 'digages_woodp_payment_methods', 'saved', __( 'Payment method settings saved.', 'direct-payments-for-woocommerce' ), 'updated' );
}
add_action( 'admin_init', 'digages_woodp_save_payment_methods_instructions' );

function digages_woodp_post_text( $key, $default = '' ) {
	return isset( $_POST[ $key ] ) ? sanitize_text_field( wp_unslash( $_POST[ $key ] ) ) : $default;
}

function digages_woodp_post_countries() {
	$countries = isset( $_POST['countries'] ) ? (array) wp_unslash( $_POST['countries'] ) : array( 'all' );
	$countries = array_values( array_filter( array_map( 'sanitize_text_field', $countries ) ) );
	return $countries ? $countries : array( 'all' );
}

function digages_woodp_get_crypto_catalog() {
	static $catalog = null;
	if ( null !== $catalog ) {
		return $catalog;
	}
	$catalog = function_exists( 'digages_get_all_cryptocurrencies' ) ? digages_get_all_cryptocurrencies() : array();
	if ( is_wp_error( $catalog ) || ! is_array( $catalog ) || empty( $catalog ) ) {
		$json    = file_get_contents( dirname( __DIR__ ) . '/assets/json/crypto_details.json' ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents
		$catalog = json_decode( $json, false );
	}
	return is_array( $catalog ) ? $catalog : array();
}

function digages_woodp_get_crypto_details( $value, $symbol = '' ) {
	$value  = strtolower( trim( (string) $value ) );
	$symbol = strtolower( trim( (string) $symbol ) );
	$legacy_ids = array( 'btc' => 'bitcoin', 'usdt' => 'tether', 'eth' => 'ethereum' );
	if ( isset( $legacy_ids[ $value ] ) ) {
		$value = $legacy_ids[ $value ];
	}
	foreach ( digages_woodp_get_crypto_catalog() as $crypto ) {
		$crypto_id = isset( $crypto->id ) ? strtolower( (string) $crypto->id ) : '';
		if ( $value && $value === $crypto_id ) {
			return array(
				'id'     => isset( $crypto->id ) ? sanitize_text_field( $crypto->id ) : '',
				'name'   => isset( $crypto->name ) ? sanitize_text_field( $crypto->name ) : '',
				'symbol' => isset( $crypto->symbol ) ? strtoupper( sanitize_text_field( $crypto->symbol ) ) : '',
			);
		}
	}
	foreach ( digages_woodp_get_crypto_catalog() as $crypto ) {
		$crypto_id     = isset( $crypto->id ) ? strtolower( (string) $crypto->id ) : '';
		$crypto_symbol = isset( $crypto->symbol ) ? strtolower( (string) $crypto->symbol ) : '';
		if ( ( $value && $value === $crypto_symbol ) || ( $symbol && $symbol === $crypto_symbol ) ) {
			return array(
				'id'     => isset( $crypto->id ) ? sanitize_text_field( $crypto->id ) : '',
				'name'   => isset( $crypto->name ) ? sanitize_text_field( $crypto->name ) : '',
				'symbol' => isset( $crypto->symbol ) ? strtoupper( sanitize_text_field( $crypto->symbol ) ) : '',
			);
		}
	}
	return array( 'id' => $value, 'name' => '', 'symbol' => strtoupper( $symbol ? $symbol : $value ) );
}

function digages_woodp_sanitize_fees() {
    if (!DIGAGES_DIRECT_PAYMENTS_IS_PRO) return array();
	$raw  = isset( $_POST['fees'] ) ? wp_unslash( $_POST['fees'] ) : '[]';
	$fees = json_decode( $raw, true );
	$out  = array();
	if ( is_array( $fees ) ) {
		foreach ( $fees as $fee ) {
			$type  = isset( $fee['type'] ) && 'percentage' === $fee['type'] ? 'percentage' : 'fixed';
			$value = isset( $fee['value'] ) ? wc_format_decimal( $fee['value'] ) : '';
			if ( '' !== $value && (float) $value >= 0 ) {
				$out[] = array( 'type' => $type, 'value' => $value );
			}
		}
	}
	return $out;
}

/** Store both logo roles independently; mirror one for older integrations. */
function digages_woodp_submitted_logo_fields() {
    if (!isset($_POST['method_logos'])) return array();
    $raw=json_decode(wp_unslash($_POST['method_logos']),true);
    $logos=array();
    foreach (array('default','checkout') as $role) {
        $entry=is_array($raw)?($raw[$role]??array()):array();
        if (!is_array($entry) || !is_string($entry['url']??null)) continue;
        $url=esc_url_raw($entry['url']);
        if (!$url) continue;
        $logos[$role]=array('url'=>$url,'name'=>sanitize_text_field(is_string($entry['name']??null)?$entry['name']:''),'size'=>absint($entry['size']??0));
    }
    $role=isset($logos['default'])?'default':'checkout';
    $legacy=$logos[$role]??array();
    return array('method_logos'=>$logos,'checkout_logo'=>$legacy['url']??'','logo_name'=>$legacy['name']??'','logo_size'=>$legacy['size']??0,'logo_placement'=>$role);
}
function digages_woodp_common_record_fields( $existing = array() ) {
    return array_merge(array(
		'enabled'              => isset( $existing['enabled'] ) ? absint( $existing['enabled'] ) : 1,
		'checkout_option'      => 'separate' === digages_woodp_post_text( 'checkout_option' ) ? 'separate' : 'default',
		'checkout_title'       => digages_woodp_post_text( 'checkout_title' ),
		'checkout_description' => isset( $_POST['checkout_description'] ) ? wp_kses_post( wp_unslash( $_POST['checkout_description'] ) ) : '',
		'logo_name' => digages_woodp_post_text('logo_name'),
        'logo_size' => absint($_POST['logo_size'] ?? 0),
        'payment_instructions' => sanitize_textarea_field(wp_unslash($_POST['payment_instructions']??'')),
        'logo_placement' => digages_woodp_post_text('logo_placement') === 'checkout' ? 'checkout' : 'default',
        'checkout_logo'        => isset( $_POST['checkout_logo'] ) ? esc_url_raw( wp_unslash( $_POST['checkout_logo'] ) ) : '',
		'payment_flow'         => 'thankyou' === digages_woodp_post_text( 'payment_flow' ) ? 'thankyou' : 'popup',
		'fees'                 => digages_woodp_sanitize_fees(),
	), digages_woodp_submitted_logo_fields());
}

function digages_woodp_build_submitted_record( $type, $existing = array() ) {
	$common    = digages_woodp_common_record_fields( $existing );
	$countries = digages_woodp_post_countries();
	$currency  = digages_woodp_post_text( 'currency', function_exists( 'get_woocommerce_currency' ) ? get_woocommerce_currency() : 'USD' );
	$qr_url    = isset( $_POST['qr_code_url'] ) ? esc_url_raw( wp_unslash( $_POST['qr_code_url'] ) ) : '';
	$qr_link   = isset( $_POST['qr_link'] ) ? esc_url_raw( wp_unslash( $_POST['qr_link'] ) ) : '';
	$display   = in_array( digages_woodp_post_text( 'qr_display' ), array( 'default', 'qrcodefirst', 'onlyqrcode', 'hideqrcode' ), true ) ? digages_woodp_post_text( 'qr_display' ) : 'default';
	if ( ! defined( 'DIGAGES_DIRECT_PAYMENTS_IS_PRO' ) || ! DIGAGES_DIRECT_PAYMENTS_IS_PRO ) {
		$display = 'default';
	}

	switch ( $type ) {
		case 'bank':
			$record = array(
				'bank_name' => digages_woodp_post_text( 'provider_name' ), 'bank_currency' => $currency, 'bank_country' => $countries,
				'account_name' => digages_woodp_post_text( 'account_name' ), 'account_number' => digages_woodp_post_text( 'account_number' ),
				'sort_code' => digages_woodp_post_text( 'sort_code' ), 'iban' => digages_woodp_post_text( 'iban' ),
				'bic_swift' => digages_woodp_post_text( 'bic_swift' ), 'routing_number' => digages_woodp_post_text( 'routing_number' ),
				'qr_code_url' => $qr_url, 'display' => $display, 'bank_qrcodeurl' => $qr_link,
			);
			break;
		case 'mobile':
			$record = array(
				'mobile_name' => digages_woodp_post_text( 'provider_name' ), 'mobile_currency' => $currency, 'mobile_country' => $countries,
				'account_name' => digages_woodp_post_text( 'account_name' ), 'phone_number' => digages_woodp_post_text( 'phone_number' ),
				'mobile_qr_code_url' => $qr_url, 'mobile_display' => $display, 'mobile_qrcodeurl' => $qr_link,
			);
			break;
		case 'crypto':
			$conversion = 'auto' === digages_woodp_post_text( 'conversion_option' ) ? 'auto' : 'none';
			$crypto      = digages_woodp_post_text( 'crypto_currency' );
			$details     = digages_woodp_get_crypto_details( $crypto, digages_woodp_post_text( 'crypto_symbol' ) );
			$crypto_name = 'auto' === $conversion ? $details['id'] : $crypto;
			$symbol      = 'auto' === $conversion ? $details['symbol'] : strtoupper( $crypto );
			$record = array(
				'crypto_name' => $crypto_name, 'crypto_symbol' => $symbol, 'crypto_country' => $countries,
				'account_name' => digages_woodp_post_text( 'network_name' ), 'phone_number' => digages_woodp_post_text( 'wallet_address' ),
				'conversion_option' => $conversion,
				'crypto_qr_code_url' => $qr_url, 'crypto_display' => $display, 'crypto_qrcodeurl' => $qr_link,
			);
			break;
		case 'p2p':
			$record = array(
				'p2p_name' => digages_woodp_post_text( 'provider_name' ), 'p2p_currency' => $currency, 'p2p_country' => $countries,
				'account_name' => digages_woodp_post_text( 'account_name' ), 'account_id' => digages_woodp_post_text( 'account_id' ),
				'account_type' => digages_woodp_post_text( 'id_type' ), 'p2p_qr_code_url' => $qr_url,
				'p2p_display' => $display, 'p2p_qrcodeurl' => $qr_link,
			);
			break;
		default:
			return array();
	}
	return array_merge( $record, $common );
}

function digages_woodp_validate_submitted_record( $type, $record ) {
	$required = array(
		'bank'   => array( 'bank_name', 'bank_currency', 'account_name', 'account_number' ),
		'mobile' => array( 'mobile_name', 'mobile_currency', 'account_name', 'phone_number' ),
		'crypto' => array( 'crypto_name', 'account_name', 'phone_number' ),
		'p2p'    => array( 'p2p_name', 'p2p_currency', 'account_name', 'account_id' ),
	);
	foreach ( $required[ $type ] as $field ) {
		if ( empty( $record[ $field ] ) ) {
			return false;
		}
	}
	return true;
}

function digages_woodp_ajax_save_payment_method() {
	check_ajax_referer( 'digages_woodp_payment_methods', 'nonce' );
	if ( ! current_user_can( 'manage_woocommerce' ) ) {
		wp_send_json_error( array( 'message' => __( 'You are not allowed to manage payment methods.', 'direct-payments-for-woocommerce' ) ), 403 );
	}
	$type   = digages_woodp_post_text( 'account_type' );
	$config = digages_woodp_payment_type_config();
	if ( ! isset( $config[ $type ] ) ) {
		wp_send_json_error( array( 'message' => __( 'Choose a valid account type.', 'direct-payments-for-woocommerce' ) ) );
	}
	$accounts = get_option( $config[ $type ]['option'], array() );
	$accounts = is_array( $accounts ) ? array_values( $accounts ) : array();
	$index    = isset( $_POST['record_index'] ) && '' !== $_POST['record_index'] ? absint( $_POST['record_index'] ) : null; // phpcs:ignore WordPress.Security.NonceVerification.Missing
	$is_edit  = null !== $index && isset( $accounts[ $index ] );
	if ( null !== $index && ! $is_edit ) {
		wp_send_json_error( array( 'message' => __( 'This payment method no longer exists. Reload the page before editing.', 'direct-payments-for-woocommerce' ) ), 409 );
	}
	$record = digages_woodp_build_submitted_record( $type, $is_edit ? $accounts[ $index ] : array() );
	if ( ! digages_woodp_validate_submitted_record( $type, $record ) ) {
		wp_send_json_error( array( 'message' => __( 'Complete all required account fields.', 'direct-payments-for-woocommerce' ) ) );
	}
	if ( $is_edit ) {
		$accounts[ $index ] = $record;
	} else {
		$accounts[] = $record;
	}
	$updated = update_option( $config[ $type ]['option'], $accounts );
	if ( ! $updated && get_option( $config[ $type ]['option'], array() ) !== $accounts ) {
		wp_send_json_error( array( 'message' => __( 'The payment method could not be saved to the database. Please try again.', 'direct-payments-for-woocommerce' ) ), 500 );
	}
	digages_woodp_sync_legacy_method_flags();
	wp_send_json_success( array( 'message' => __( 'Payment method saved.', 'direct-payments-for-woocommerce' ) ) );
}
add_action( 'wp_ajax_digages_woodp_save_payment_method', 'digages_woodp_ajax_save_payment_method' );

function digages_woodp_ajax_upload_payment_image() {
	check_ajax_referer( 'digages_woodp_payment_methods', 'nonce' );
	if ( ! current_user_can( 'manage_woocommerce' ) ) {
		wp_send_json_error( array( 'message' => __( 'You are not allowed to upload payment images.', 'direct-payments-for-woocommerce' ) ), 403 );
	}
	if ( empty( $_FILES['image'] ) || ! is_array( $_FILES['image'] ) || UPLOAD_ERR_OK !== (int) $_FILES['image']['error'] ) { // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
		wp_send_json_error( array( 'message' => __( 'Choose a valid image file.', 'direct-payments-for-woocommerce' ) ) );
	}
	if ( ! empty( $_FILES['image']['size'] ) && (int) $_FILES['image']['size'] > 5 * MB_IN_BYTES ) { // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
		wp_send_json_error( array( 'message' => __( 'The image must be 5MB or smaller.', 'direct-payments-for-woocommerce' ) ) );
	}
	require_once ABSPATH . 'wp-admin/includes/file.php';
	require_once ABSPATH . 'wp-admin/includes/media.php';
	require_once ABSPATH . 'wp-admin/includes/image.php';
	$attachment_id = media_handle_upload( 'image', 0, array(), array( 'test_form' => false ) );
	if ( is_wp_error( $attachment_id ) ) {
		wp_send_json_error( array( 'message' => $attachment_id->get_error_message() ) );
	}
	if ( ! wp_attachment_is_image( $attachment_id ) ) {
		wp_delete_attachment( $attachment_id, true );
		wp_send_json_error( array( 'message' => __( 'Only image files are supported.', 'direct-payments-for-woocommerce' ) ) );
	}
	wp_send_json_success( array( 'url' => wp_get_attachment_url( $attachment_id ), 'attachment_id' => $attachment_id ) );
}
add_action( 'wp_ajax_digages_woodp_upload_payment_image', 'digages_woodp_ajax_upload_payment_image' );

function digages_woodp_reindex_active_ids_after_delete( $type, $deleted_index ) {
	$settings = get_option( 'woocommerce_digages_direct_payments_settings', array() );
	$selected = isset( $settings['active_payment_methods'] ) ? (array) $settings['active_payment_methods'] : array();
	$new      = array();
	foreach ( $selected as $id ) {
		list( $selected_type, $index ) = digages_woodp_parse_record_id( $id );
		if ( $selected_type === $type && $index === $deleted_index ) {
			continue;
		}
		if ( $selected_type === $type && $index > $deleted_index ) {
			$index--;
		}
		$new[] = digages_woodp_record_id( $selected_type, $index );
	}
	$settings['active_payment_methods'] = ( defined( 'DIGAGES_DIRECT_PAYMENTS_IS_PRO' ) && DIGAGES_DIRECT_PAYMENTS_IS_PRO ) ? $new : ( isset( $new[0] ) ? $new[0] : '' );
	update_option( 'woocommerce_digages_direct_payments_settings', $settings );
}

function digages_woodp_ajax_delete_payment_method() {
	check_ajax_referer( 'digages_woodp_payment_methods', 'nonce' );
	if ( ! current_user_can( 'manage_woocommerce' ) ) {
		wp_send_json_error( array( 'message' => __( 'Permission denied.', 'direct-payments-for-woocommerce' ) ), 403 );
	}
	$type   = digages_woodp_post_text( 'account_type' );
	$index  = isset( $_POST['record_index'] ) ? absint( $_POST['record_index'] ) : -1;
	$config = digages_woodp_payment_type_config();
	if ( ! isset( $config[ $type ] ) ) {
		wp_send_json_error();
	}
	$accounts = get_option( $config[ $type ]['option'], array() );
	if ( ! isset( $accounts[ $index ] ) ) {
		wp_send_json_error();
	}
	unset( $accounts[ $index ] );
	update_option( $config[ $type ]['option'], array_values( $accounts ) );
	digages_woodp_reindex_active_ids_after_delete( $type, $index );
	digages_woodp_sync_legacy_method_flags();
	wp_send_json_success();
}
add_action( 'wp_ajax_digages_woodp_delete_payment_method', 'digages_woodp_ajax_delete_payment_method' );

function digages_woodp_ajax_toggle_payment_method() {
	check_ajax_referer( 'digages_woodp_payment_methods', 'nonce' );
	if ( ! current_user_can( 'manage_woocommerce' ) ) {
		wp_send_json_error( array(), 403 );
	}
	$type   = digages_woodp_post_text( 'account_type' );
    if ('automatic' === $type) {
        $provider = digages_woodp_post_text('record_index');
        if (!in_array($provider,array('stripe','paystack'),true)) wp_send_json_error(array(),400);
        $enabled = !empty($_POST['enabled']);
        if ($provider === 'stripe') {
            $result = woodp_store_stripe_settings(woodp_stripe_get_mode(),$enabled);
            if ($result['type']==='error') wp_send_json_error(array('message'=>$result['message']),400);
        } else {
            $mode=get_option('woodp_paystack_mode','test');
            $settings=woodp_card_settings('paystack');
            if ($enabled && (empty($settings['public_'.$mode]) || empty($settings['secret_'.$mode]))) wp_send_json_error(array('message'=>__('Connect Paystack first.','direct-payments-for-woocommerce')),400);
            update_option('woodp_paystack_enabled',(int)$enabled,false);
        }
        wp_send_json_success();
    }
	$index  = isset( $_POST['record_index'] ) ? absint( $_POST['record_index'] ) : -1;
	$config = digages_woodp_payment_type_config();
	if ( ! isset( $config[ $type ] ) ) {
		wp_send_json_error();
	}
	$accounts = get_option( $config[ $type ]['option'], array() );
	if ( ! isset( $accounts[ $index ] ) ) {
		wp_send_json_error();
	}
	$accounts[ $index ]['enabled'] = isset( $_POST['enabled'] ) ? absint( $_POST['enabled'] ) : 0;
	update_option( $config[ $type ]['option'], $accounts );
	digages_woodp_sync_legacy_method_flags();
	wp_send_json_success();
}
add_action( 'wp_ajax_digages_woodp_toggle_payment_method', 'digages_woodp_ajax_toggle_payment_method' );

function digages_woodp_render_payment_methods_page($editor_only = false) {
	if ( ! current_user_can( 'manage_woocommerce' ) ) {
		return;
	}
	if ( !$editor_only && function_exists( 'digages_direct_payments_page_content' ) ) {
		digages_direct_payments_page_content();
	}
	$records      = digages_woodp_get_all_payment_records( true );
	$config       = digages_woodp_payment_type_config();
	$counts       = array_fill_keys( array_keys( $config ), 0 );
	foreach ( $records as $record ) { $counts[ $record['type'] ]++; }
	$is_pro       = defined( 'DIGAGES_DIRECT_PAYMENTS_IS_PRO' ) && DIGAGES_DIRECT_PAYMENTS_IS_PRO;
	$default_currency = function_exists( 'get_woocommerce_currency' ) ? get_woocommerce_currency() : 'USD';
	$currencies       = get_option( 'digages_fiat_currencies', array( $default_currency ) );
	$currencies       = apply_filters( 'digages_woodp_payment_method_currencies', $currencies );
	$currencies       = array_values( array_unique( array_filter( array_map( 'sanitize_text_field', (array) $currencies ) ) ) );
	if ( empty( $currencies ) ) {
		$currencies = array( $default_currency );
	}
	$countries    = function_exists( 'WC' ) && WC()->countries ? WC()->countries->get_countries() : array();
	$top          = get_option( 'digages_payment_methods_top_instructions', get_option( 'digages_bank_transfer_instructions_transaction', __( 'Transfer [Amount] to the account below', 'direct-payments-for-woocommerce' ) ) );
	$bottom       = get_option( 'digages_payment_methods_bottom_instructions', get_option( 'digages_bank_transfer_instructions', __( 'After making the payment, please keep your receipt.', 'direct-payments-for-woocommerce' ) ) );
	$customer_email_templates = array(
		'bank'   => array(
			'label'        => __( 'Bank Transfer', 'direct-payments-for-woocommerce' ),
			'option'       => 'digages_bank_transfer_customer_email',
			'default'      => "Bank Transfer Details\nBank Name: [bank_name]\nAccount Number: [account_number]\nAccount Name: [account_name]",
			'placeholders' => '[bank_name], [account_number], [account_name]',
		),
		'mobile' => array(
			'label'        => __( 'Mobile Money', 'direct-payments-for-woocommerce' ),
			'option'       => 'digages_mobile_transfer_customer_email',
			'default'      => "Mobile Money Details\nMobile Money Provider: [provider]\nPhone Number: [phone_number]\nAccount Name: [account_name]",
			'placeholders' => '[provider], [phone_number], [account_name]',
		),
		'crypto' => array(
			'label'        => __( 'Cryptocurrency', 'direct-payments-for-woocommerce' ),
			'option'       => 'digages_crypto_transfer_customer_email',
			'default'      => "Crypto Details\nCryptocurrency: [cryptocurrency]\nWallet Address: [wallet_address]\nNetwork: [network]",
			'placeholders' => '[cryptocurrency], [wallet_address], [network]',
		),
		'p2p'    => array(
			'label'        => __( 'Peer-to-Peer', 'direct-payments-for-woocommerce' ),
			'option'       => 'digages_p2p_transfer_customer_email',
			'default'      => "Peer-to-Peer Details\nPlatform Name: [platform_name]\n[account_type]: [account_id]\nAccount Name: [account_name]",
			'placeholders' => '[platform_name], [account_type], [account_id], [account_name]',
		),
	);
	$payicons_url = plugin_dir_url( __FILE__ ) . '../assets/img/payicons/';
	$images_url   = plugin_dir_url( __FILE__ ) . '../assets/img/';
	$cryptos      = digages_woodp_get_crypto_catalog();
	if (!$editor_only) {
	settings_errors( 'digages_woodp_payment_methods' );
	?>
	<div class="wrap tumaz-direct-container woodp-payment-methods-page">
		<h1><b><?php esc_html_e( 'Payment Methods', 'direct-payments-for-woocommerce' ); ?></b></h1>
		<form method="post" class="woodp-payment-instructions-form">
			<?php wp_nonce_field( 'digages_woodp_payment_methods_settings', 'digages_woodp_payment_methods_settings_nonce' ); ?>
			<div class="digages-woodp-messages-bg-item"><div class="digages-woodp-messages-bg-item-left"><b><?php esc_html_e( 'Top Instructions', 'direct-payments-for-woocommerce' ); ?></b></div><div class="digages-woodp-messages-bg-item-right"><textarea name="top_instructions" class="digage_widthmodalbord" rows="3"><?php echo esc_textarea( $top ); ?></textarea><div class="digages-woodp-messages-bg-item-left-label"><img src="<?php echo esc_url( $images_url . 'idea.svg' ); ?>" alt=""></i> <?php esc_html_e( '[Amount] is a shortcode that displays the total order amount', 'direct-payments-for-woocommerce' ); ?></div></div></div>
			<div class="digages-woodp-messages-bg-item"><div class="digages-woodp-messages-bg-item-left"><b><?php esc_html_e( 'Bottom Instructions', 'direct-payments-for-woocommerce' ); ?></b></div><div class="digages-woodp-messages-bg-item-right"><textarea name="bottom_instructions" class="digage_widthmodalbord" rows="3"><?php echo esc_textarea( $bottom ); ?></textarea></div></div>
			<div class="digages-woodp-messages-bg-item woodp-customer-email-settings" style="margin-top:22px;">
				<div class="digages-woodp-messages-bg-item-left"><b><?php esc_html_e( 'Customer Email Details', 'direct-payments-for-woocommerce' ); ?></b></div>
				<div class="digages-woodp-messages-bg-item-right">
					<details class="woodp-customer-email-accordion">
						<summary><?php esc_html_e( 'Configure email details', 'direct-payments-for-woocommerce' ); ?></summary>
						<div class="woodp-customer-email-methods">
							<?php foreach ( $customer_email_templates as $email_type => $email_template ) : ?>
								<details class="woodp-customer-email-method">
									<summary><?php echo esc_html( $email_template['label'] ); ?></summary>
									<div class="woodp-customer-email-panel">
										<label class="screen-reader-text" for="woodp-customer-email-<?php echo esc_attr( $email_type ); ?>"><?php echo esc_html( sprintf( __( '%s customer email details', 'direct-payments-for-woocommerce' ), $email_template['label'] ) ); ?></label>
										<textarea id="woodp-customer-email-<?php echo esc_attr( $email_type ); ?>" name="<?php echo esc_attr( $email_template['option'] ); ?>" class="digage_widthmodalbord" rows="6"><?php echo esc_textarea( get_option( $email_template['option'], $email_template['default'] ) ); ?></textarea>
										<div class="digages-woodp-messages-bg-item-left-label"><?php esc_html_e( 'Available placeholders:', 'direct-payments-for-woocommerce' ); ?> <?php echo esc_html( $email_template['placeholders'] ); ?></div>
									</div>
								</details>
							<?php endforeach; ?>
						</div>
					</details>
				</div>
			</div>
			<div class="digages-woodp-messages-bg-item" style="margin-top:22px;">
				<div class="digages-woodp-messages-bg-item-left rrwtp"><b><?php esc_html_e( 'Details', 'direct-payments-for-woocommerce' ); ?></b><button type="button" class="trddbtnot22 woodp-add-payment-method" style="width:102px;"><i class="ph ph-plus"></i> <?php esc_html_e( 'Add new', 'direct-payments-for-woocommerce' ); ?></button></div>
				<div class="digages-woodp-messages-bg-item-right">
			<div class="digage_tabahref woodp-payment-method-tabs" role="tablist" style="margin-top:0;margin-bottom:16px;">
				<a href="#" data-filter="all" style="color:#1d2327 !important;border-bottom:2px solid #1d2327;padding-bottom:12px;"><?php esc_html_e( 'All', 'direct-payments-for-woocommerce' ); ?></a>
				<?php foreach ( $config as $type => $type_config ) : ?><a href="#" data-filter="<?php echo esc_attr( $type ); ?>"><?php echo esc_html( $type_config['label'] ); ?></a><?php endforeach; ?>
<a href="#" data-filter="automatic"><?php esc_html_e('Gateways','direct-payments-for-woocommerce'); ?></a>
			</div>
			<div class="colt-12 rrwtp table-responsive">
			<table class="wp-list-table widefat striped woodp-payment-method-table">
				<thead><tr>
					<th class="teeb" style="padding:16px 20px !important;"><img src="<?php echo esc_url( $images_url . 'coin.svg' ); ?>" alt=""></th>
					<th class="teeb" style="padding:16px 20px !important;width:50%;"><?php esc_html_e( 'Payment Details', 'direct-payments-for-woocommerce' ); ?></th>
					<th class="teeb" style="padding:16px 20px !important;"><img src="<?php echo esc_url( $images_url . 'qrcode.svg' ); ?>" alt=""></th>
					<th class="teeb" style="padding:16px 20px !important;"><?php esc_html_e( 'Countries', 'direct-payments-for-woocommerce' ); ?></th>
					<th class="teeb text-end woodp-add-payment-method" style="padding:16px 20px !important;"><span class="btact"><i class="ph ph-plus"></i></span></th>
				</tr></thead>
				<tbody>
				<?php
				$empty_states = array(
					'all'    => __( 'Start by adding a payment method below.', 'direct-payments-for-woocommerce' ),
					'bank'   => __( 'Start by adding a bank account below to accept payments via bank transfer.', 'direct-payments-for-woocommerce' ),
					'mobile' => __( 'Start by adding a Mobile Account below to accept payments via mobile transfer.', 'direct-payments-for-woocommerce' ),
					'crypto' => __( 'Start by adding a Cryptocurrency below to accept payments via Crypto transfer.', 'direct-payments-for-woocommerce' ),
					'p2p'    => __( 'Start by adding a P2P account below to accept payments via P2P transfer.', 'direct-payments-for-woocommerce' ),
					'automatic' => __( 'Start by adding a payment gateway below.', 'direct-payments-for-woocommerce' ),
				);
				foreach ( $empty_states as $empty_type => $empty_message ) :
					$show_empty = false; // The active filter controls the empty state.
				?>
				<tr class="woodp-empty-state-row" data-empty-for="<?php echo esc_attr( $empty_type ); ?>" <?php echo $show_empty ? '' : 'style="display:none;"'; ?>>
					<td colspan="5" style="padding:16px 20px !important;">
						<div class="container text-center digages_no_recordstable d-none d-sm-block">
							<div class="rowt rowt-colts-1 rowt-colts-sm-1 rowt-colts-md-1">
								<div class="colt"><?php echo esc_html( $empty_message ); ?><br><br></div>
								<div class="colt">
									<?php if ( in_array( $empty_type, array( 'all', 'automatic' ), true ) ) : ?>
									<button type="button" class="trddbtnot22 woodp-add-payment-method"><i class="bi bi-plus"></i> <?php esc_html_e( 'Add Account', 'direct-payments-for-woocommerce' ); ?></button>
									<?php else : ?>
									<button type="button" class="trddbtnot22 woodp-add-type" data-type="<?php echo esc_attr( $empty_type ); ?>"><i class="bi bi-plus"></i> <?php esc_html_e( 'Add Account', 'direct-payments-for-woocommerce' ); ?></button>
									<?php endif; ?>
								</div>
							</div>
						</div>
					</td>
				</tr>
				<?php endforeach; ?>
				<?php foreach (array('stripe'=>'Stripe','paystack'=>'Paystack') as $provider=>$provider_label):
    if (!woodp_card_gateway_added($provider)) {
        continue;
    }
    $gateway_mode = $provider==='stripe' ? woodp_stripe_get_mode() : get_option('woodp_paystack_mode','test');
    $gateway_options = (array)get_option('woodp_'.$provider.'_method_options',array());
    $gateway_countries = (array)($gateway_options['countries']??array('all'));
    $gateway_settings = woodp_card_settings($provider);
    $gateway_connected = $provider==='stripe' ? woodp_stripe_is_configured($gateway_mode) : (!empty($gateway_settings['public_'.$gateway_mode]) && !empty($gateway_settings['secret_'.$gateway_mode]));
    $gateway_url = woodp_admin_link('direct-payments-gateways',array('provider'=>$provider));
?>
<tr data-type="automatic">
    <td style="padding:16px 20px!important;vertical-align:middle!important;"><img src="<?php echo esc_url($images_url.'payment-logos/'.($provider==='paystack'?'paystack-icon':$provider).'.svg'); ?>" alt="" style="display:block;max-width:75px;max-height:28px;object-fit:contain;"></td>
    <td style="padding:16px 20px!important;vertical-align:middle!important;"><span class="digages-woodp-table-texts"><?php echo esc_html($provider_label); ?> | <?php echo esc_html($gateway_mode==='test'?__('Test mode','direct-payments-for-woocommerce'):__('Live mode','direct-payments-for-woocommerce')); ?> <span class="dpwp-connection-dot" style="color:<?php echo $gateway_connected?'#16a36a':'#9ca3af'; ?>" role="img" aria-label="<?php echo esc_attr($gateway_connected?__('Connected','direct-payments-for-woocommerce'):__('Not connected','direct-payments-for-woocommerce')); ?>">&#9679;</span></span></td>
    <td style="padding:16px 20px!important;vertical-align:middle!important;">-</td>
    <td style="padding:16px 20px!important;vertical-align:middle!important;"><?php echo in_array('all',$gateway_countries,true)?esc_html__('All','direct-payments-for-woocommerce'):esc_html(count($gateway_countries)); ?></td>
    <td class="text-end" style="padding:16px 20px!important;vertical-align:middle!important;"><div class="tumaz_mob_tab_menu2"><input type="checkbox" class="digages-form-check-input woodp-record-toggle" data-type="automatic" data-index="<?php echo esc_attr($provider); ?>" <?php checked(get_option('woodp_'.$provider.'_enabled',0),1); ?> aria-label="<?php echo esc_attr(sprintf(__('Enable %s','direct-payments-for-woocommerce'),$provider_label)); ?>"><div class="digages-pay-table-actionbg">
        <button type="button" class="digages-tbldropdown-btn woodp-record-menu-trigger" aria-label="<?php esc_attr_e('Payment method actions', 'direct-payments-for-woocommerce'); ?>"><img src="<?php echo esc_url($images_url . 'adminmenu.svg'); ?>" alt=""></button>
        <div class="action-dropdown digages-woodp-table-menubg woodp-record-menu">
            <a class="digages-woodp-table-menubg-item" href="<?php echo esc_url($gateway_url); ?>"><img src="<?php echo esc_url($images_url . 'editpen.svg'); ?>" alt=""> <?php esc_html_e('Edit details', 'direct-payments-for-woocommerce'); ?></a>
        </div>
    </div></div></td>
</tr>
<?php endforeach; ?>
<?php foreach ( $records as $record ) :
					$account          = $record['account'];
					$country_key      = $config[ $record['type'] ]['country'];
					$record_countries = isset( $account[ $country_key ] ) ? (array) $account[ $country_key ] : array();
					$currency_key     = $config[ $record['type'] ]['currency'];
					$currency         = $currency_key && ! empty( $account[ $currency_key ] ) ? $account[ $currency_key ] : ( 'crypto' === $record['type'] ? $record['name'] : '' );
					$qr_key           = 'bank' === $record['type'] ? 'qr_code_url' : $record['type'] . '_qr_code_url';
					$popular_key      = strtolower( preg_replace( '/[^a-z0-9]+/i', '', $record['name'] ) );
					$popular_aliases  = array( 'mtnmobilemoney' => 'mtn', 'mtnmomo' => 'mtn', 'mpesa' => 'mpesa', 'airtelmoney' => 'airtel', 'cashapp' => 'cashapp', 'applepay' => 'applepay', 'googlepay' => 'googlepay' );
					$popular_key      = isset( $popular_aliases[ $popular_key ] ) ? $popular_aliases[ $popular_key ] : $popular_key;
					$popular_icon     = in_array( $popular_key, array( 'zelle', 'venmo', 'cashapp', 'mtn', 'gcash', 'mpesa', 'btc', 'usdt', 'applepay', 'wise', 'googlepay', 'airtel' ), true ) ? $payicons_url . $popular_key . '.svg' : '';
					$record_icon      = ! empty( $account['checkout_logo'] ) ? $account['checkout_logo'] : $popular_icon;
					$details          = array();
					if ( 'bank' === $record['type'] ) {
						$details = array( $account['bank_name'] ?? '', $account['account_number'] ?? '', $account['account_name'] ?? '' );
					} elseif ( 'mobile' === $record['type'] ) {
						$details = array( $account['phone_number'] ?? '', $account['mobile_name'] ?? '', $account['account_name'] ?? '', $account['mobile_currency'] ?? '' );
					} elseif ( 'p2p' === $record['type'] ) {
						$details = array( $account['account_id'] ?? '', $account['p2p_name'] ?? '', $account['account_name'] ?? '', $account['p2p_currency'] ?? '' );
					}
					$details = array_values( array_filter( array_map( 'sanitize_text_field', $details ), 'strlen' ) );
				?>
				<tr data-type="<?php echo esc_attr( $record['type'] ); ?>">
					<td style="padding:16px 20px !important;vertical-align:middle !important;"><?php if ( $record_icon ) : ?><img src="<?php echo esc_url( $record_icon ); ?>" alt="<?php echo esc_attr( $record['name'] ); ?>" style="display:block;max-width:75px;max-height:28px;object-fit:contain;"><?php else : ?>-<?php endif; ?></td>
					<td style="padding:16px 20px !important;vertical-align:middle !important;"><span class="digages-woodp-table-texts"><?php if ( 'crypto' === $record['type'] ) : $crypto_details = digages_woodp_get_crypto_details( $account['crypto_name'] ?? '', $account['crypto_symbol'] ?? '' ); $crypto_label = $crypto_details['name'] ? $crypto_details['name'] . ' (' . $crypto_details['symbol'] . ')' : $crypto_details['symbol']; ?><span class="woodp-payment-detail-line"><?php echo esc_html( $account['phone_number'] ?? '' ); ?></span><span class="woodp-payment-detail-line"><?php echo esc_html( $crypto_label ); ?><?php if ( $crypto_details['symbol'] ) : ?> <span class="woodp-detail-separator">|</span> <?php echo esc_html( $crypto_details['symbol'] ); ?><?php endif; ?><?php if ( 'auto' === ( $account['conversion_option'] ?? 'none' ) ) : ?> - <strong class="digages-aplwoo-purple"><?php esc_html_e( 'Auto-convert', 'direct-payments-for-woocommerce' ); ?></strong><?php endif; ?></span><?php else : ?><?php echo esc_html( implode( ' | ', $details ) ); ?><?php endif; ?></span></td>
					<td style="padding:16px 20px !important;vertical-align:middle !important;"><?php if ( ! empty( $account[ $qr_key ] ) ) : ?><img src="<?php echo esc_url( $account[ $qr_key ] ); ?>" class="digages-woodp-table-qrimg" alt=""><?php else : ?>-<?php endif; ?></td>
					<td style="padding:16px 20px !important;vertical-align:middle !important;"><?php echo in_array( 'all', $record_countries, true ) ? esc_html__( 'All', 'direct-payments-for-woocommerce' ) : esc_html( count( $record_countries ) ); ?></td>
					<td class="text-end" style="padding:16px 20px !important;vertical-align:middle !important;"><div class="tumaz_mob_tab_menu2"><input type="checkbox" class="digages-form-check-input woodp-record-toggle" data-type="<?php echo esc_attr( $record['type'] ); ?>" data-index="<?php echo esc_attr( $record['index'] ); ?>" <?php checked( $record['enabled'] ); ?>><div class="digages-pay-table-actionbg" style="position:relative;"><button type="button" class="digages-tbldropdown-btn woodp-record-menu-trigger" aria-label="<?php esc_attr_e( 'Payment method actions', 'direct-payments-for-woocommerce' ); ?>"><img src="<?php echo esc_url( $images_url . 'adminmenu.svg' ); ?>" alt=""></button><div class="action-dropdown digages-woodp-table-menubg woodp-record-menu"><div class="digages-woodp-table-menubg-item woodp-edit-record" data-type="<?php echo esc_attr( $record['type'] ); ?>" data-index="<?php echo esc_attr( $record['index'] ); ?>"><img src="<?php echo esc_url( $images_url . 'editpen.svg' ); ?>" alt=""> <?php esc_html_e( 'Edit details', 'direct-payments-for-woocommerce' ); ?></div><div class="digages-woodp-table-menubg-item woodp-edit-qr" data-type="<?php echo esc_attr( $record['type'] ); ?>" data-index="<?php echo esc_attr( $record['index'] ); ?>"><img src="<?php echo esc_url( $images_url . 'editpenqr.svg' ); ?>" alt=""> <?php echo ! empty( $account[ $qr_key ] ) ? esc_html__( 'Edit QR code', 'direct-payments-for-woocommerce' ) : esc_html__( 'Add QR code', 'direct-payments-for-woocommerce' ); ?></div><div class="digages-woodp-table-menubg-item woodp-delete-record digages-qr-red" data-type="<?php echo esc_attr( $record['type'] ); ?>" data-index="<?php echo esc_attr( $record['index'] ); ?>"><img src="<?php echo esc_url( $images_url . 'editpendelete.svg' ); ?>" alt=""> <?php esc_html_e( 'Delete', 'direct-payments-for-woocommerce' ); ?></div></div></div></div></td>
				</tr>
				<?php endforeach; ?>
				</tbody>
			</table>
			</div>
				</div>
			</div>
			<?php submit_button( __( 'Save changes', 'direct-payments-for-woocommerce' ), 'primary', 'save' ); ?>
		</form>
	</div>

	<?php } ?>
	<div class="digages-onboard-addacnt-popup-overlay woodp-payment-method-overlay" data-target="woodp-payment-method-drawer"></div>
	<aside class="digages-onboard-addacnt-popup-container woodp-payment-method-drawer" id="woodp-payment-method-drawer" role="dialog" aria-modal="true" aria-labelledby="woodp-drawer-title" aria-hidden="true" tabindex="-1">
		<div class="digages-onboard-addacnt-popup-header"><button type="button" class="woodp-method-back" hidden aria-label="<?php esc_attr_e('Back to payment methods','direct-payments-for-woocommerce'); ?>">&#8592;</button><div class="digages-onboard-addacnt-popup-headtxt" id="woodp-drawer-title"><?php esc_html_e( 'Add Payment Method', 'direct-payments-for-woocommerce' ); ?></div><button type="button" class="digages-onboard-addacnt-popup-close woodp-close-drawer" aria-label="<?php esc_attr_e('Close','direct-payments-for-woocommerce'); ?>">&times;</button></div>
		<div class="woodp-crypto-loader" hidden role="status" aria-live="polite"><span class="woodp-crypto-loader-spinner" aria-hidden="true"></span><span><?php esc_html_e( 'Loading cryptocurrencies…', 'direct-payments-for-woocommerce' ); ?></span></div>
		<?php require dirname(__DIR__).'/presentation/method-chooser.php'; ?>

		<form id="woodp-payment-method-form" class="woodp-payment-method-form" style="display:none;flex:1;min-height:0;flex-direction:column;">
			<input type="hidden" name="action" value="digages_woodp_save_payment_method"><input type="hidden" name="nonce" value="<?php echo esc_attr( wp_create_nonce( 'digages_woodp_payment_methods' ) ); ?>"><input type="hidden" name="record_index" value=""><input type="hidden" name="fees" value="[]">
			<div class="digages-onboard-addacnt-popup-tab" role="tablist"><div class="dpwp-method-tab digages-onboard-addacnt-popup-tab-click digages-onboard-addacnt-popup-tab-active pop-tab-accntdetails" data-panel="details" role="tab" tabindex="0"><i class="ph ph-pencil-simple-line"></i> <?php esc_html_e( 'Details', 'direct-payments-for-woocommerce' ); ?> <span class="digages-onboard-addacnt-popup-required-red">*</span></div><div class="dpwp-method-tab digages-onboard-addacnt-popup-tab-click pop-tab-qrcode" data-panel="qr" role="tab" tabindex="0"><i class="ph ph-qr-code"></i> <?php esc_html_e( 'QR Code', 'direct-payments-for-woocommerce' ); ?></div><div class="dpwp-method-tab digages-onboard-addacnt-popup-tab-click pop-tab-options" data-panel="options" role="tab" tabindex="0"><i class="ph ph-sliders-horizontal"></i> <?php esc_html_e( 'Options', 'direct-payments-for-woocommerce' ); ?></div></div>
			<div class="dpwp-method-editor-body"><aside class="dpwp-method-summary"><div id="dpwp-method-summary-icon" data-woodp-summary-icon><i class="ph ph-bank" aria-hidden="true"></i></div><h3 id="dpwp-method-summary-name" data-woodp-summary-name></h3><span id="dpwp-method-summary-type" data-woodp-summary-type></span><p data-woodp-summary-help></p></aside><div class="dpwp-method-editor-panels">
				<section class="digages-onboard-addacnt-popup-content pop-tab-accntdetails-show" data-dpwp-method-panel-content="details" data-panel-content="details">
					<p><span class="digages-onboard-addacnt-popup-required-red">*</span> <?php esc_html_e( 'are required', 'direct-payments-for-woocommerce' ); ?></p>
					<details class="woodp-ui-account-type"><summary><?php esc_html_e("Account type", "direct-payments-for-woocommerce"); ?></summary><?php digages_woodp_admin_select_field( 'account_type', __( 'Account Type', 'direct-payments-for-woocommerce' ), array( 'bank' => __( 'Bank Transfer', 'direct-payments-for-woocommerce' ), 'mobile' => __( 'Mobile Money', 'direct-payments-for-woocommerce' ), 'crypto' => __( 'Crypto', 'direct-payments-for-woocommerce' ), 'p2p' => __( 'Peer-to-Peer', 'direct-payments-for-woocommerce' ) ), true ); ?></details>
					<div class="woodp-noncrypto-field"><?php digages_woodp_admin_select_field( 'currency', __( 'Currency', 'direct-payments-for-woocommerce' ), array_combine( $currencies, $currencies ), true ); ?></div>
					<div class="woodp-crypto-field woodp-conversion-field" style="display:none;"><?php digages_woodp_admin_select_field( 'conversion_option', __( 'Conversion Options', 'direct-payments-for-woocommerce' ), array( 'none' => __( "Don't Convert", 'direct-payments-for-woocommerce' ), 'auto' => __( 'Auto-Convert', 'direct-payments-for-woocommerce' ) ), false, '<button type="button" class="woodp-crypto-help">' . esc_html__( 'What this means?', 'direct-payments-for-woocommerce' ) . '</button>' ); ?></div>
					<div class="woodp-provider-field"><?php digages_woodp_admin_input_field( 'provider_name', __( 'Bank Name', 'direct-payments-for-woocommerce' ), true ); ?></div>
					<div class="woodp-crypto-field" style="display:none;"><div class="woodp-crypto-currency-text"><?php digages_woodp_admin_input_field( 'crypto_currency', __( 'Cryptocurrency', 'direct-payments-for-woocommerce' ), true, __( 'Your cryptocurrency e.g. BTC, USDT, ETH', 'direct-payments-for-woocommerce' ) ); ?></div><div class="digages-onboard-addacnt-popup-input-contain woodp-crypto-currency-select" style="display:none;"><label class="digages-onboard-addacnt-popup-input-containtxt2 woodp-field-label" for="woodp-crypto_currency_select"><?php esc_html_e( 'Cryptocurrency', 'direct-payments-for-woocommerce' ); ?> <span class="digages-onboard-addacnt-popup-required-red">*</span></label><select class="digages_general_form_select woodp-crypto-select" id="woodp-crypto_currency_select" name="crypto_currency" disabled><?php foreach ( $cryptos as $crypto ) : ?><option value="<?php echo esc_attr( $crypto->id ); ?>" data-symbol="<?php echo esc_attr( strtoupper( $crypto->symbol ) ); ?>"><?php echo esc_html( $crypto->name . ' (' . strtoupper( $crypto->symbol ) . ')' ); ?></option><?php endforeach; ?></select><input type="hidden" name="crypto_symbol" value=""><span class="digages-onboard-addacnt-popup-input-containtxt"><?php esc_html_e( 'Your cryptocurrency e.g. BTC, USDT, ETH', 'direct-payments-for-woocommerce' ); ?></span></div><?php digages_woodp_admin_input_field( 'network_name', __( 'Network', 'direct-payments-for-woocommerce' ), true, __( 'Network associated with your wallet address', 'direct-payments-for-woocommerce' ) ); digages_woodp_admin_input_field( 'wallet_address', __( 'Wallet Address', 'direct-payments-for-woocommerce' ), true ); ?></div>
					<div class="woodp-account-holder-field"><?php digages_woodp_admin_input_field( 'account_name', __( 'Account Name', 'direct-payments-for-woocommerce' ), true, __( 'The name associated with the account', 'direct-payments-for-woocommerce' ) ); ?></div>
					<div class="woodp-bank-field"><?php digages_woodp_admin_input_field( 'account_number', __( 'Account Number', 'direct-payments-for-woocommerce' ), true ); digages_woodp_admin_input_field( 'sort_code', __( 'Sort Code', 'direct-payments-for-woocommerce' ) ); digages_woodp_admin_input_field( 'iban', __( 'IBAN', 'direct-payments-for-woocommerce' ) ); digages_woodp_admin_input_field( 'bic_swift', __( 'BIC / SWIFT', 'direct-payments-for-woocommerce' ) ); digages_woodp_admin_input_field( 'routing_number', __( 'Routing Number', 'direct-payments-for-woocommerce' ) ); ?></div>
					<div class="woodp-mobile-field" style="display:none;"><?php digages_woodp_admin_input_field( 'phone_number', __( 'Phone Number', 'direct-payments-for-woocommerce' ), true ); ?></div>
					<div class="woodp-p2p-field" style="display:none;"><?php digages_woodp_admin_input_field( 'account_id', __( 'ID', 'direct-payments-for-woocommerce' ), true, __( 'Email, username, or phone number', 'direct-payments-for-woocommerce' ) ); digages_woodp_admin_select_field( 'id_type', __( 'ID Type', 'direct-payments-for-woocommerce' ), array( '' => __( 'Select', 'direct-payments-for-woocommerce' ), 'Username' => __( 'Username', 'direct-payments-for-woocommerce' ), 'Email address' => __( 'Email address', 'direct-payments-for-woocommerce' ), 'Phone number' => __( 'Phone number', 'direct-payments-for-woocommerce' ), 'Tag' => __( 'Tag', 'direct-payments-for-woocommerce' ) ) ); ?></div>
					<div class="woodp-countries-field"><?php digages_woodp_admin_countries_field( $countries ); ?></div>
				</section>
				<section class="digages-onboard-addacnt-popup-content pop-tab-qrcode-show" data-dpwp-method-panel-content="qr" data-panel-content="qr" style="display:none;"><div class="dpwp-method-option-card"><h3><?php esc_html_e("Payment QR code", "direct-payments-for-woocommerce"); ?></h3><p><?php esc_html_e("Upload a QR code customers can scan to pay this account.", "direct-payments-for-woocommerce"); ?></p><div class="woodp-ui-qr-upload"><?php digages_woodp_render_image_upload_field( 'qr_code_url', 'qr', $images_url, '240 × 240px' ); ?></div></div><?php digages_woodp_admin_qr_display_field( $is_pro ); digages_woodp_admin_input_field( 'qr_link', __( 'QR Link', 'direct-payments-for-woocommerce' ), false, __( 'Enter the link customers open when they click the QR code', 'direct-payments-for-woocommerce' ) ); ?></section>
				<section data-dpwp-method-panel-content="options" data-panel-content="options" style="display:none;"><div class="dpwp-method-option-card"><h3><?php esc_html_e('Payment instructions', 'direct-payments-for-woocommerce'); ?></h3><p><?php esc_html_e('Customize the instructions shown after a customer selects this method.', 'direct-payments-for-woocommerce'); ?></p><textarea name="payment_instructions" id="woodp-payment-instructions" rows="3" aria-label="<?php esc_attr_e('Payment Instructions', 'direct-payments-for-woocommerce'); ?>"></textarea></div><div class="dpwp-method-option-card"><div class="woodp-fees-header"><div><h3><?php esc_html_e('Payment Method Fees', 'direct-payments-for-woocommerce'); ?><?php if(!$is_pro): ?> <span class="dpwp-pro-inline">(PRO)</span><?php endif; ?></h3><p><?php esc_html_e('Add fixed or percentage fees for this payment method.', 'direct-payments-for-woocommerce'); ?></p></div><button type="button" class="woodp-add-fee" <?php if(!$is_pro) echo 'data-dpwp-pro-feature="fees"'; ?>><i class="ph ph-plus" aria-hidden="true"></i> <?php esc_html_e('Add fee', 'direct-payments-for-woocommerce'); ?></button></div><div class="woodp-fee-list"></div></div><div class="dpwp-method-option-card"><h3><?php esc_html_e('Logo', 'direct-payments-for-woocommerce'); ?></h3><p><?php esc_html_e('Choose the logo displayed for this payment method.', 'direct-payments-for-woocommerce'); ?></p><?php digages_woodp_render_image_upload_field('checkout_logo', 'logo', $images_url, '24px'); ?></div><?php digages_woodp_admin_select_field( 'checkout_option', __( 'Checkout Options', 'direct-payments-for-woocommerce' ), array( 'default' => __( 'Include under Direct Payments (Default)', 'direct-payments-for-woocommerce' ), 'separate' => __( 'Show as a separate payment method', 'direct-payments-for-woocommerce' ) ), true ); ?><div class="woodp-separate-options" style="display:none;"><?php digages_woodp_admin_input_field( 'checkout_title', __( 'Payment Method Title', 'direct-payments-for-woocommerce' ), false, __( 'The payment method name shown at checkout', 'direct-payments-for-woocommerce' ) ); digages_woodp_admin_description_field( 'checkout_description', __( 'Payment Method Description', 'direct-payments-for-woocommerce' ), __( 'A short description shown below the payment method at checkout', 'direct-payments-for-woocommerce' ) ); ?><label class="woodp-radio-row"><input type="radio" name="payment_flow" value="popup" checked> <span><?php esc_html_e( 'Customers open the Direct Payments popup before placing the order.', 'direct-payments-for-woocommerce' ); ?></span></label><label class="woodp-radio-row"><input type="radio" name="payment_flow" value="thankyou"> <span><?php esc_html_e( 'Customers place the order first and view payment instructions on the Thank you page.', 'direct-payments-for-woocommerce' ); ?></span></label></div></section>
			</div></div>
			<div class="dpwp-method-form-status" role="status" aria-live="polite"></div><div class="digages-onboard-addacnt-popup-footer"><button type="button" class="button woodp-method-back woodp-ui-footer-back"><i class="ph ph-arrow-left" aria-hidden="true"></i> <?php esc_html_e("Back", "direct-payments-for-woocommerce"); ?></button><button type="submit" class="digages-onboard-addacnt-popup-save" id="woodp-save-method"><?php esc_html_e( 'Add', 'direct-payments-for-woocommerce' ); ?></button><button type="button" class="digages-onboard-addacnt-popup-cancel woodp-close-drawer"><?php esc_html_e( 'Cancel', 'direct-payments-for-woocommerce' ); ?></button></div>
		</form>
	</aside>
	<?php require dirname(__DIR__).'/presentation/logo-library.php'; ?>
	<div class="digages-crypto-custom-popup woodp-crypto-disclaimer" style="display:none;" aria-hidden="true">
		<div class="digages-crypto-popup-content digages-popup-content-import woodp-disclaimer-card">
			<div class="digages-aplwoo-shipping-add-top"><div class="digages-aplwoo-shipping-add-top-left"><span class="digages-aplwoo-shipping-add-top-left-txt"><?php esc_html_e( 'Crypto Disclaimer', 'direct-payments-for-woocommerce' ); ?></span></div><button type="button" class="digages-aplwoo-shipping-add-top-right woodp-close-disclaimer" aria-label="<?php esc_attr_e( 'Close', 'direct-payments-for-woocommerce' ); ?>"><i class="ph ph-x"></i></button></div>
			<div class="digages-aplwoo-shipping-add-middle-import">
				<div class="digages-aplwoo-shipping-add-middle-import-item"><div class="woodp-disclaimer-icon"><img src="<?php echo esc_url( plugin_dir_url( __FILE__ ) . '../settings/pages/crypto/cypto/logo.svg' ); ?>" alt=""></div><div class="digages-aplwoo-shipping-add-middle-import-txt"><?php esc_html_e( 'How Crypto Conversion Works', 'direct-payments-for-woocommerce' ); ?></div><div class="woodp-disclaimer-copy"><p><?php esc_html_e( 'Choose how the order total is displayed for crypto payments.', 'direct-payments-for-woocommerce' ); ?></p><ul><li><b><?php esc_html_e( "Don't Convert:", 'direct-payments-for-woocommerce' ); ?></b> <?php esc_html_e( "Customers see the total in your store's currency and convert it to crypto themselves.", 'direct-payments-for-woocommerce' ); ?></li><li><b><?php esc_html_e( 'Auto-Convert:', 'direct-payments-for-woocommerce' ); ?></b> <?php esc_html_e( 'The order total is converted from your fiat currency to the selected cryptocurrency using the current exchange rate.', 'direct-payments-for-woocommerce' ); ?></li></ul><p><?php esc_html_e( 'If you use Auto-Convert, make sure each wallet address is assigned to the correct cryptocurrency. Check the full name, e.g. Bitcoin (BTC), Tether (USDT) to ensure accurate conversion.', 'direct-payments-for-woocommerce' ); ?></p></div></div>
				<button type="button" class="digages-aplwoo-shipping-records-btn2 woodp-close-disclaimer"><?php esc_html_e( 'Got it, thanks', 'direct-payments-for-woocommerce' ); ?></button>
			</div>
		</div>
	</div>
	<?php
}

function digages_woodp_admin_input_field( $name, $label, $required = false, $help = '' ) {
	?><div class="digages-onboard-addacnt-popup-input-contain"><label class="digages-onboard-addacnt-popup-input-containtxt2 woodp-field-label" for="woodp-<?php echo esc_attr( $name ); ?>"><?php echo esc_html( $label ); ?><?php if ( $required ) : ?> <span class="digages-onboard-addacnt-popup-required-red">*</span><?php endif; ?></label><input class="digages-onboard-addacnt-popup-input" type="text" id="woodp-<?php echo esc_attr( $name ); ?>" name="<?php echo esc_attr( $name ); ?>" <?php echo $required ? 'required' : ''; ?>><?php if ( $help ) : ?><span class="digages-onboard-addacnt-popup-input-containtxt"><?php echo esc_html( $help ); ?></span><?php endif; ?></div><?php
}

function digages_woodp_admin_description_field( $name, $label, $help = '' ) {
	?><div class="digages-onboard-addacnt-popup-input-contain woodp-description-field"><label class="digages-onboard-addacnt-popup-input-containtxt2 woodp-field-label" for="woodpcheckoutdescription"><?php echo esc_html( $label ); ?></label><textarea class="widefat wp-editor-area" id="woodpcheckoutdescription" name="<?php echo esc_attr( $name ); ?>" rows="6"></textarea><?php if ( $help ) : ?><span class="digages-onboard-addacnt-popup-input-containtxt"><?php echo esc_html( $help ); ?></span><?php endif; ?></div><?php
}

function digages_woodp_admin_textarea_field( $name, $label, $help = '' ) {
	?><div class="digages-onboard-addacnt-popup-input-contain"><label class="digages-onboard-addacnt-popup-input-containtxt2 woodp-field-label" for="woodp-<?php echo esc_attr( $name ); ?>"><?php echo esc_html( $label ); ?></label><textarea class="digages-onboard-addacnt-popup-input woodp-textarea" id="woodp-<?php echo esc_attr( $name ); ?>" name="<?php echo esc_attr( $name ); ?>" style="height: 72px !important;"></textarea><?php if ( $help ) : ?><span class="digages-onboard-addacnt-popup-input-containtxt"><?php echo esc_html( $help ); ?></span><?php endif; ?></div><?php
}

function digages_woodp_admin_select_field( $name, $label, $options, $required = false, $after = '' ) {
	?><div class="digages-onboard-addacnt-popup-input-contain"><label class="digages-onboard-addacnt-popup-input-containtxt2 woodp-field-label" for="woodp-<?php echo esc_attr( $name ); ?>"><?php echo esc_html( $label ); ?><?php if ( $required ) : ?> <span class="digages-onboard-addacnt-popup-required-red">*</span><?php endif; ?><?php echo wp_kses_post( $after ); ?></label><select class="digages_general_form_selectqr" id="woodp-<?php echo esc_attr( $name ); ?>" name="<?php echo esc_attr( $name ); ?>" <?php echo $required ? 'required' : ''; ?>><?php foreach ( $options as $value => $option_label ) : ?><option value="<?php echo esc_attr( $value ); ?>"><?php echo esc_html( $option_label ); ?></option><?php endforeach; ?></select></div><?php
}

function digages_woodp_admin_qr_display_field( $is_pro ) {
	$options = array(
		'default'     => __( 'Default (Click to view)', 'direct-payments-for-woocommerce' ),
		'qrcodefirst' => __( 'Display QR Code First', 'direct-payments-for-woocommerce' ),
		'onlyqrcode'  => __( 'Display QR Code Only', 'direct-payments-for-woocommerce' ),
		'hideqrcode'  => __( 'Hide QR Code', 'direct-payments-for-woocommerce' ),
	);
	?>
	<div class="digages-onboard-addacnt-popup-input-contain">
		<label class="digages-onboard-addacnt-popup-input-containtxt2 woodp-field-label" for="woodp-qr_display"><?php esc_html_e( 'Display Options', 'direct-payments-for-woocommerce' ); ?> <span class="digages-onboard-addacnt-popup-required-red">*</span></label>
		<select class="digages_general_form_selectqr" id="woodp-qr_display" name="qr_display" required>
			<?php foreach ( $options as $value => $label ) : ?>
			<option value="<?php echo esc_attr( $value ); ?>" <?php disabled( ! $is_pro && 'default' !== $value ); ?>><?php echo esc_html( $label . (!$is_pro && $value!=='default' ? ' (PRO)' : '') ); ?></option>
			<?php endforeach; ?>
		</select>
		<?php if ( ! $is_pro ) : ?><div class="digages-select-msg woodp-qr-upgrade-message" hidden><a href="https://digages.com/direct-payments-for-woocommerce/" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'Upgrade to PRO', 'direct-payments-for-woocommerce' ); ?></a> <?php esc_html_e( 'to change QR code display options and unlock all features.', 'direct-payments-for-woocommerce' ); ?></div><?php endif; ?>
	</div>
	<?php
}

function digages_woodp_admin_countries_field( $countries ) {
	?><div class="digages-onboard-addacnt-popup-input-contain"><label class="digages-onboard-addacnt-popup-input-containtxt2 woodp-field-label"><?php esc_html_e( 'Countries', 'direct-payments-for-woocommerce' ); ?> <span class="digages-onboard-addacnt-popup-required-red">*</span></label><select name="countries[]" data-method-country aria-label="Countries" class="digages_general_form_select woodp-countries" multiple="multiple"><option value="" selected><?php esc_html_e( 'All countries', 'direct-payments-for-woocommerce' ); ?></option><?php foreach ( $countries as $code => $name ) : ?><option value="<?php echo esc_attr( $code ); ?>"><?php echo esc_html( $name ); ?></option><?php endforeach; ?></select><span class="digages-onboard-addacnt-popup-input-containtxt"><?php esc_html_e( 'Select countries where this account is available', 'direct-payments-for-woocommerce' ); ?></span></div><?php
}

function digages_woodp_render_image_upload_field( $name, $kind, $images_url, $minimum ) {
	$field_id    = 'woodp-' . sanitize_html_class( $name ) . '-file';
	$placeholder = '';
	?>
	<div class="digages-onboard-addacnt-popup-qr-contain woodp-image-upload" data-upload-kind="<?php echo esc_attr( $kind ); ?>" <?php if ($kind === 'logo') echo 'data-method-logos'; ?> data-placeholder="<?php echo esc_url( $placeholder ); ?>">
		<?php if ( $placeholder ) : ?>
		<div class="woodp-upload-preview-slot"><img src="<?php echo esc_url( $placeholder ); ?>" class="woodp-media-preview" alt=""></div>
		<?php endif; ?>
		<label class="digages-onboard-qr-form-container" for="<?php echo esc_attr( $field_id ); ?>">
			<span class="digages-onboard-qr-form-container-item1"><img src="<?php echo esc_url( $images_url . 'upl.svg' ); ?>" alt=""><span class="digages-onboard-qr-form-container-item1-txt"><?php echo $kind === 'logo' ? esc_html__('Upload file','direct-payments-for-woocommerce') : esc_html__('Choose file','direct-payments-for-woocommerce'); ?></span></span>
			<span class="digages-onboard-qr-form-container-item2"><span><?php esc_html_e( 'Min:', 'direct-payments-for-woocommerce' ); ?></span><span><?php echo esc_html( $minimum ); ?></span></span>
			<input id="<?php echo esc_attr( $field_id ); ?>" type="file" class="digages-onboard-qr-form-container-file woodp-image-input" accept="image/jpeg,image/png,image/webp,image/gif">
		</label>
		<?php if ($kind === 'logo') : ?>
			<button type="button" class="dpwp-browse-logos" data-woodp-browse-logos><?php esc_html_e('Browse Logo Library','direct-payments-for-woocommerce'); ?></button>
            <input type="hidden" name="method_logos" value="{}">
		<?php endif; ?>
		<?php if ( ! $placeholder ) : ?>
		<div class="woodp-upload-preview-slot"></div>
		<?php endif; ?>
		<input type="hidden" name="<?php echo esc_attr( $name ); ?>">
		<p class="woodp-upload-error" role="alert" hidden></p>
	</div>
	<?php
}


/** Prepare compatible local accounts for review in the existing editor. */