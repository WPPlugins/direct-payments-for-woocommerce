<?php
/**
 * Customer and guest refund screens.
 *
 * @package Direct_Payments_For_WooCommerce
 */

if ( ! defined( 'ABSPATH' ) ) { exit; }

/** Check whether customer-facing refund features are enabled. */
function digages_refunds_frontend_is_enabled() {
	return ! function_exists( 'digages_frontend_refunds_enabled' ) || digages_frontend_refunds_enabled();
}

/** Register customer and guest routes. */
function digages_refunds_register_routes() {
	add_rewrite_endpoint( 'refunds', EP_ROOT | EP_PAGES );
	add_rewrite_rule( '^direct-refund/([0-9]+)/?$', 'index.php?digages_refund_view=$matches[1]', 'top' );
}
add_action( 'init', 'digages_refunds_register_routes' );

function digages_refunds_query_vars( $vars ) { $vars[] = 'digages_refund_view'; return $vars; }
add_filter( 'query_vars', 'digages_refunds_query_vars' );

function digages_refunds_wc_query_vars( $vars ) { $vars['refunds'] = 'refunds'; return $vars; }
add_filter( 'woocommerce_get_query_vars', 'digages_refunds_wc_query_vars' );

/** Flush route changes once. */
function digages_refunds_maybe_flush_routes() {
	if ( DIGAGES_REFUNDS_VERSION === get_option( 'digages_refunds_routes_version' ) ) { return; }
	digages_refunds_register_routes();
	flush_rewrite_rules( false );
	update_option( 'digages_refunds_routes_version', DIGAGES_REFUNDS_VERSION, false );
}
add_action( 'init', 'digages_refunds_maybe_flush_routes', 100 );

/** Enqueue customer styles on account and guest routes. */
function digages_refunds_customer_assets() {
	if ( ! digages_refunds_frontend_is_enabled() ) { return; }
	global $wp;
	$is_account = isset( $wp->query_vars['refunds'] ) || ( function_exists( 'is_wc_endpoint_url' ) && is_wc_endpoint_url( 'refunds' ) );
	$is_dashboard = function_exists( 'is_wc_endpoint_url' ) && is_wc_endpoint_url( 'direct-payments' ) && isset( $_GET['direct-payments-view'] ) && 'refunds' === sanitize_key( wp_unslash( $_GET['direct-payments-view'] ) );
	$is_guest   = absint( get_query_var( 'digages_refund_view' ) );
	if ( ! $is_account && ! $is_dashboard && ! $is_guest ) { return; }
	$css = dirname( __DIR__ ) . '/assets/css/refunds-customer.css';
	wp_enqueue_style( 'digages-refunds-customer', plugins_url( 'assets/css/refunds-customer.css', dirname( __DIR__ ) . '/digages.php' ), array(), digages_woodp_asset_version( $css ) );
}
add_action( 'wp_enqueue_scripts', 'digages_refunds_customer_assets', 25 );

/** Check customer/guest access to a workflow record. */
function digages_refunds_customer_can_access( $refund, $key = '' ) {
	if ( ! digages_refunds_frontend_is_enabled() ) { return false; }
	if ( ! $refund ) { return false; }
	$order = wc_get_order( $refund->order_id );
	if ( ! $order ) { return false; }
	if ( current_user_can( 'manage_woocommerce' ) ) { return true; }
	if ( get_current_user_id() && (int) $order->get_customer_id() === get_current_user_id() ) { return true; }
	$key = $key ? $key : ( isset( $_REQUEST['key'] ) ? wc_clean( wp_unslash( $_REQUEST['key'] ) ) : '' );
	return $key && hash_equals( $order->get_order_key(), $key );
}

/** Build refund account or guest URL. */
function digages_refunds_customer_url( $refund, $guest = false ) {
	$order = wc_get_order( $refund->order_id );
	if ( ! $guest && get_current_user_id() && $order && (int) $order->get_customer_id() === get_current_user_id() ) {
		return wc_get_endpoint_url( 'refunds', $refund->id, wc_get_page_permalink( 'myaccount' ) );
	}
	return add_query_arg( 'key', $order ? $order->get_order_key() : '', home_url( user_trailingslashit( 'direct-refund/' . $refund->id ) ) );
}

/** Render a workflow notice. */
function digages_refunds_customer_notice() {
	$code = isset( $_GET['refund-notice'] ) ? sanitize_key( wp_unslash( $_GET['refund-notice'] ) ) : '';
	$messages = array(
		'created' => array( 'success', __( 'Your refund request was submitted.', 'direct-payments-for-woocommerce' ) ),
		'updated' => array( 'success', __( 'Your refund account details were updated and returned for review.', 'direct-payments-for-woocommerce' ) ),
		'invalid' => array( 'error', __( 'The refund request could not be verified.', 'direct-payments-for-woocommerce' ) ),
	);
	if ( isset( $messages[ $code ] ) ) { printf( ( '<div class="digages-refund-customer-notice is-%1$s">' . esc_html__( '%2$s', 'direct-payments-for-woocommerce' ) . '</div>' ), esc_attr( $messages[ $code ][0] ), esc_html( $messages[ $code ][1] ) ); }
}

/** List customer refund records or show request form. */
function digages_refunds_customer_list() {
	if ( ! digages_refunds_frontend_is_enabled() ) {
		echo '<div class="woocommerce-info" role="status">' . esc_html__( 'Frontend refund requests are currently unavailable.', 'direct-payments-for-woocommerce' ) . '</div>';
		return;
	}
	global $wpdb;
	$order_id = isset( $_GET['request-order'] ) ? absint( $_GET['request-order'] ) : 0;
	if ( $order_id ) {
		$order = wc_get_order( $order_id );
		if ( $order && function_exists( 'digages_payment_center_can_access_order' ) && digages_payment_center_can_access_order( $order ) && digages_payment_center_is_confirmed( $order ) && digages_refunds_available_amount( $order ) > 0 ) { digages_refunds_customer_request_form( $order ); return; }
	}
	$page = isset( $_GET['refund-page'] ) ? max( 1, absint( $_GET['refund-page'] ) ) : 1;
	$per_page = 10;
	$total = (int) $wpdb->get_var( $wpdb->prepare( 'SELECT COUNT(*) FROM ' . digages_refunds_table() . ' WHERE customer_id = %d', get_current_user_id() ) );
	$records = $wpdb->get_results( $wpdb->prepare( 'SELECT * FROM ' . digages_refunds_table() . ' WHERE customer_id = %d ORDER BY created_at DESC LIMIT %d OFFSET %d', get_current_user_id(), $per_page, ( $page - 1 ) * $per_page ) );
	?>
	<div class="digages-refund-customer"><div class="digages-refund-customer__head"><div><h2><?php esc_html_e( 'Refunds', 'direct-payments-for-woocommerce' ); ?></h2><p><?php esc_html_e( 'Track refund requests for your Direct Payments orders.', 'direct-payments-for-woocommerce' ); ?></p></div></div><?php digages_refunds_customer_notice(); ?>
	<?php if ( ! $records ) : ?><div class="digages-refund-customer-empty"><span>↶</span><h3><?php esc_html_e( 'No refund requests yet', 'direct-payments-for-woocommerce' ); ?></h3><p><?php esc_html_e( 'Eligible Direct Payments orders will show a request option in your Payment Center.', 'direct-payments-for-woocommerce' ); ?></p><a class="button" href="<?php echo esc_url( function_exists( 'digages_payment_center_account_url' ) ? digages_payment_center_account_url() : wc_get_account_endpoint_url( 'orders' ) ); ?>"><?php esc_html_e( 'View direct payments', 'direct-payments-for-woocommerce' ); ?></a></div>
	<?php else : ?><div class="digages-refund-customer-list"><?php foreach ( $records as $refund ) : $order = wc_get_order( $refund->order_id ); ?><a href="<?php echo esc_url( digages_refunds_customer_url( $refund ) ); ?>" class="digages-refund-customer-row"><span><strong>RF-<?php echo esc_html( sprintf( '%04d', $refund->id ) ); ?></strong><small><?php echo esc_html( sprintf( __( 'Order #%s', 'direct-payments-for-woocommerce' ), $order ? $order->get_order_number() : $refund->order_id ) ); ?> · <?php echo esc_html( wp_date( get_option( 'date_format' ), strtotime( $refund->created_at ) ) ); ?></small></span><b><?php echo wp_kses_post( wc_price( $refund->amount, array( 'currency' => $refund->currency ) ) ); ?></b><em class="is-<?php echo esc_attr( $refund->status ); ?>"><?php echo esc_html( digages_refunds_status_label( $refund->status ) ); ?></em><i>›</i></a><?php endforeach; ?></div><?php endif; ?>
	<?php if ( $total > $per_page ) : ?><nav class="digages-refund-customer-pagination"><?php echo wp_kses_post( paginate_links( array( 'base' => add_query_arg( 'refund-page', '%#%' ), 'format' => '', 'current' => $page, 'total' => ceil( $total / $per_page ) ) ) ); ?></nav><?php endif; ?></div>
	<?php
}

/** Render request form for an eligible order. */
function digages_refunds_customer_request_form( $order, $guest = false ) {
	if ( ! digages_refunds_frontend_is_enabled() ) { return; }
	$available = digages_refunds_available_amount( $order );
	$key = $guest ? $order->get_order_key() : '';
	?>
	<div class="digages-refund-customer"><a class="digages-refund-back" href="<?php echo esc_url( $guest ? digages_payment_center_guest_url( $order ) : digages_payment_center_account_url( $order ) ); ?>">← <?php esc_html_e( 'Back to payment', 'direct-payments-for-woocommerce' ); ?></a><div class="digages-refund-customer__head"><div><h2><?php echo esc_html( sprintf( __( 'Request refund for order #%s', 'direct-payments-for-woocommerce' ), $order->get_order_number() ) ); ?></h2><p><?php esc_html_e( 'Tell the store where to send your manual refund.', 'direct-payments-for-woocommerce' ); ?></p></div><strong><?php echo wp_kses_post( wc_price( $available, array( 'currency' => $order->get_currency() ) ) ); ?><small><?php esc_html_e( 'available', 'direct-payments-for-woocommerce' ); ?></small></strong></div>
	<form method="post" class="digages-refund-request-form"><input type="hidden" name="digages_refund_customer_action" value="create"><input type="hidden" name="order_id" value="<?php echo esc_attr( $order->get_id() ); ?>"><input type="hidden" name="key" value="<?php echo esc_attr( $key ); ?>"><input type="hidden" name="refund_context" value="<?php echo $guest ? 'guest' : 'account'; ?>"><?php wp_nonce_field( 'digages_customer_refund_' . $order->get_id(), 'digages_refund_nonce' ); ?><section><h3><?php esc_html_e( 'Refund details', 'direct-payments-for-woocommerce' ); ?></h3><label><?php esc_html_e( 'Amount', 'direct-payments-for-woocommerce' ); ?><input type="number" name="amount" min="0.01" max="<?php echo esc_attr( $available ); ?>" step="0.01" value="<?php echo esc_attr( $available ); ?>" required></label><label><?php esc_html_e( 'Reason for refund', 'direct-payments-for-woocommerce' ); ?><textarea name="reason" rows="4" required></textarea></label></section><section><?php digages_refunds_render_destination_fields(); ?></section><label class="digages-refund-consent"><input type="checkbox" required> <?php esc_html_e( 'I confirm these refund destination details are correct.', 'direct-payments-for-woocommerce' ); ?></label><button class="button alt" type="submit"><?php esc_html_e( 'Submit refund request', 'direct-payments-for-woocommerce' ); ?></button></form></div>
	<?php
}

/** Render one customer refund. */
function digages_refunds_customer_detail( $refund, $guest = false ) {
	if ( ! digages_refunds_frontend_is_enabled() ) { return; }
	$order = wc_get_order( $refund->order_id );
	$data = digages_refunds_decrypt( $refund->destination_data );
	$events = digages_refunds_get_events( $refund->id, true );
	$editable = in_array( $refund->status, array( 'requested', 'under_review' ), true );
	?>
	<div class="digages-refund-customer digages-refund-customer--detail"><a class="digages-refund-back" href="<?php echo esc_url( $guest ? digages_payment_center_guest_url( $order ) : add_query_arg( 'direct-payments-view', 'refunds', digages_payment_center_account_url() ) ); ?>">← <?php esc_html_e( 'Back to all refunds', 'direct-payments-for-woocommerce' ); ?></a><?php digages_refunds_customer_notice(); ?><div class="digages-refund-customer__head"><div><p><?php echo esc_html( sprintf( __( 'Refunds / RF-%04d', 'direct-payments-for-woocommerce' ), $refund->id ) ); ?></p><h2><?php echo esc_html( sprintf( __( 'Refund RF-%04d', 'direct-payments-for-woocommerce' ), $refund->id ) ); ?> <em class="is-<?php echo esc_attr( $refund->status ); ?>"><?php echo esc_html( digages_refunds_status_label( $refund->status ) ); ?></em></h2><p><?php echo esc_html( sprintf( __( 'Order #%1$s · Requested %2$s', 'direct-payments-for-woocommerce' ), $order->get_order_number(), wp_date( get_option( 'date_format' ), strtotime( $refund->created_at ) ) ) ); ?></p></div><div class="digages-refund-customer-amount"><span><?php esc_html_e( 'Refund amount', 'direct-payments-for-woocommerce' ); ?></span><strong><?php echo wp_kses_post( wc_price( $refund->amount, array( 'currency' => $refund->currency ) ) ); ?></strong><small><?php echo esc_html( ucfirst( $refund->refund_type ) . ' ' . __( 'refund', 'direct-payments-for-woocommerce' ) ); ?></small></div></div>
	<div class="digages-refund-progress"><span class="is-complete"><i>✓</i><?php esc_html_e( 'Requested', 'direct-payments-for-woocommerce' ); ?></span><span class="<?php echo 'requested' !== $refund->status ? 'is-complete' : 'is-current'; ?>"><i><?php echo 'requested' !== $refund->status ? '✓' : '2'; ?></i><?php esc_html_e( 'Under review', 'direct-payments-for-woocommerce' ); ?></span><span class="<?php echo in_array( $refund->status, array( 'approved', 'processing', 'sent' ), true ) ? 'is-complete' : ( 'under_review' === $refund->status ? 'is-current' : '' ); ?>"><i>3</i><?php esc_html_e( 'Approved', 'direct-payments-for-woocommerce' ); ?></span><span class="<?php echo 'sent' === $refund->status ? 'is-complete' : ''; ?>"><i><?php echo 'sent' === $refund->status ? '✓' : '4'; ?></i><?php esc_html_e( 'Refund sent', 'direct-payments-for-woocommerce' ); ?></span></div>
	<div class="digages-refund-info">ⓘ <span><?php echo 'sent' === $refund->status ? esc_html__( 'Your refund has been sent. Keep the reference below for your records.', 'direct-payments-for-woocommerce' ) : esc_html__( 'We’ll email you when your refund has been sent.', 'direct-payments-for-woocommerce' ); ?></span></div>
	<div class="digages-refund-customer-grid"><main><section><h3><?php esc_html_e( 'Refund details', 'direct-payments-for-woocommerce' ); ?></h3><dl><dt><?php esc_html_e( 'Reason', 'direct-payments-for-woocommerce' ); ?></dt><dd><?php echo esc_html( $refund->reason ); ?></dd><?php if ( $refund->reference ) : ?><dt><?php esc_html_e( 'Refund reference', 'direct-payments-for-woocommerce' ); ?></dt><dd><?php echo esc_html( $refund->reference ); ?></dd><?php endif; ?></dl></section><section><h3><?php esc_html_e( 'Refund destination', 'direct-payments-for-woocommerce' ); ?></h3><dl><dt><?php esc_html_e( 'Method', 'direct-payments-for-woocommerce' ); ?></dt><dd><?php echo esc_html( ucwords( str_replace( '_', ' ', $refund->destination_method ) ) ); ?></dd><dt><?php esc_html_e( 'Account holder', 'direct-payments-for-woocommerce' ); ?></dt><dd><?php echo esc_html( isset( $data['account_name'] ) ? $data['account_name'] : '—' ); ?></dd><dt><?php esc_html_e( 'Bank or provider', 'direct-payments-for-woocommerce' ); ?></dt><dd><?php echo esc_html( isset( $data['provider'] ) ? $data['provider'] : '—' ); ?></dd><dt><?php esc_html_e( 'Account', 'direct-payments-for-woocommerce' ); ?></dt><dd><?php echo esc_html( digages_refunds_mask_value( isset( $data['account'] ) ? $data['account'] : '' ) ); ?></dd></dl><?php if ( $editable ) : ?><details><summary><?php esc_html_e( 'Update details', 'direct-payments-for-woocommerce' ); ?></summary><form method="post"><input type="hidden" name="digages_refund_customer_action" value="update"><input type="hidden" name="refund_id" value="<?php echo esc_attr( $refund->id ); ?>"><input type="hidden" name="key" value="<?php echo esc_attr( $guest ? $order->get_order_key() : '' ); ?>"><input type="hidden" name="refund_context" value="<?php echo $guest ? 'guest' : 'account'; ?>"><?php wp_nonce_field( 'digages_customer_refund_update_' . $refund->id, 'digages_refund_nonce' ); ?><?php digages_refunds_render_destination_fields( $data, $refund->destination_method ); ?><button class="button" type="submit"><?php esc_html_e( 'Save details', 'direct-payments-for-woocommerce' ); ?></button></form></details><?php endif; ?></section></main><aside><?php if ( function_exists( 'digages_payment_center_contact_enabled' ) && digages_payment_center_contact_enabled() ) : ?><section><h3><?php esc_html_e( 'Need help?', 'direct-payments-for-woocommerce' ); ?></h3><p><?php esc_html_e( 'Contact the store about this refund from the related Payment Center order.', 'direct-payments-for-woocommerce' ); ?></p><a class="button alt" href="<?php echo esc_url( digages_payment_center_order_url( $order, $guest ) . '#digages-pc-contact' ); ?>"><?php esc_html_e( 'Contact support', 'direct-payments-for-woocommerce' ); ?></a></section><?php endif; ?><section><h3><?php esc_html_e( 'Activity', 'direct-payments-for-woocommerce' ); ?></h3><ol><?php foreach ( $events as $event ) : ?><li><i></i><span><small><?php echo esc_html( wp_date( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ), strtotime( $event->created_at ) ) ); ?></small><strong><?php echo esc_html( $event->message ); ?></strong></span></li><?php endforeach; ?></ol></section></aside></div><?php if ( $guest ) : ?><p class="digages-refund-secure">▣ <?php esc_html_e( 'Viewing securely with your order link.', 'direct-payments-for-woocommerce' ); ?></p><?php endif; ?></div>
	<?php
}

/** Account endpoint. */
function digages_refunds_account_content( $value = '' ) {
	if ( ! digages_refunds_frontend_is_enabled() ) {
		wc_print_notice( __( 'Frontend refund requests are currently unavailable.', 'direct-payments-for-woocommerce' ), 'notice' );
		return;
	}
	$id = absint( $value );
	if ( ! $id ) { digages_refunds_customer_list(); return; }
	$refund = digages_refunds_get( $id );
	if ( ! digages_refunds_customer_can_access( $refund ) ) { wc_print_notice( __( 'Refund request not found.', 'direct-payments-for-woocommerce' ), 'error' ); return; }
	digages_refunds_customer_detail( $refund );
}
add_action( 'woocommerce_account_refunds_endpoint', 'digages_refunds_account_content' );

/** Process customer create/update forms. */
function digages_refunds_customer_post() {
	if ( 'POST' !== strtoupper( isset( $_SERVER['REQUEST_METHOD'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REQUEST_METHOD'] ) ) : '' ) || empty( $_POST['digages_refund_customer_action'] ) ) { return; }
	if ( ! digages_refunds_frontend_is_enabled() ) { wp_die( esc_html__( 'Frontend refund requests are currently unavailable.', 'direct-payments-for-woocommerce' ), '', array( 'response' => 403 ) ); }
	$action = sanitize_key( wp_unslash( $_POST['digages_refund_customer_action'] ) );
	$key = isset( $_POST['key'] ) ? wc_clean( wp_unslash( $_POST['key'] ) ) : '';
	$guest = isset( $_POST['refund_context'] ) && 'guest' === sanitize_key( wp_unslash( $_POST['refund_context'] ) );
	if ( 'create' === $action ) {
		$order = wc_get_order( isset( $_POST['order_id'] ) ? absint( $_POST['order_id'] ) : 0 );
		$nonce = isset( $_POST['digages_refund_nonce'] ) ? sanitize_text_field( wp_unslash( $_POST['digages_refund_nonce'] ) ) : '';
		if ( ! $order || ! wp_verify_nonce( $nonce, 'digages_customer_refund_' . $order->get_id() ) || ! digages_payment_center_can_access_order( $order, $key ) || ! digages_payment_center_is_confirmed( $order ) ) { wp_die( esc_html__( 'Invalid refund request.', 'direct-payments-for-woocommerce' ), '', array( 'response' => 403 ) ); }
		$result = digages_refunds_create( array( 'order_id' => $order->get_id(), 'amount' => isset( $_POST['amount'] ) ? wc_clean( wp_unslash( $_POST['amount'] ) ) : 0, 'reason' => isset( $_POST['reason'] ) ? wp_unslash( $_POST['reason'] ) : '', 'destination_method' => isset( $_POST['destination_method'] ) ? wp_unslash( $_POST['destination_method'] ) : '', 'destination' => array( 'account_name' => isset( $_POST['account_name'] ) ? wp_unslash( $_POST['account_name'] ) : '', 'provider' => isset( $_POST['provider'] ) ? wp_unslash( $_POST['provider'] ) : '', 'account' => isset( $_POST['account'] ) ? wp_unslash( $_POST['account'] ) : '' ) ) );
		if ( is_wp_error( $result ) ) { wc_add_notice( $result->get_error_message(), 'error' ); wp_safe_redirect( digages_payment_center_order_url( $order, $guest ) ); exit; }
		$refund = digages_refunds_get( $result );
		wp_safe_redirect( add_query_arg( 'refund-notice', 'created', digages_refunds_customer_url( $refund, $guest ) ) ); exit;
	}
	if ( 'update' === $action ) {
		global $wpdb;
		$refund = digages_refunds_get( isset( $_POST['refund_id'] ) ? absint( $_POST['refund_id'] ) : 0 );
		$nonce = isset( $_POST['digages_refund_nonce'] ) ? sanitize_text_field( wp_unslash( $_POST['digages_refund_nonce'] ) ) : '';
		if ( ! $refund || ! wp_verify_nonce( $nonce, 'digages_customer_refund_update_' . $refund->id ) || ! digages_refunds_customer_can_access( $refund, $key ) || ! in_array( $refund->status, array( 'requested', 'under_review' ), true ) ) { wp_die( esc_html__( 'Invalid refund update.', 'direct-payments-for-woocommerce' ), '', array( 'response' => 403 ) ); }
		$data = array_map( 'sanitize_text_field', array( 'account_name' => isset( $_POST['account_name'] ) ? wp_unslash( $_POST['account_name'] ) : '', 'provider' => isset( $_POST['provider'] ) ? wp_unslash( $_POST['provider'] ) : '', 'account' => isset( $_POST['account'] ) ? wp_unslash( $_POST['account'] ) : '' ) );
		$wpdb->update( digages_refunds_table(), array( 'destination_method' => sanitize_text_field( wp_unslash( $_POST['destination_method'] ) ), 'destination_data' => digages_refunds_encrypt( $data ), 'status' => 'requested', 'approved_by' => 0, 'approved_at' => null, 'updated_at' => current_time( 'mysql' ) ), array( 'id' => $refund->id ) );
		digages_refunds_add_event( $refund->id, 'requested', __( 'Refund destination details updated', 'direct-payments-for-woocommerce' ), 'customer' );
		wp_safe_redirect( add_query_arg( 'refund-notice', 'updated', digages_refunds_customer_url( $refund, $guest ) ) ); exit;
	}
}
add_action( 'template_redirect', 'digages_refunds_customer_post', 2 );

/** Guest route renderer. */
function digages_refunds_guest_route() {
	$id = absint( get_query_var( 'digages_refund_view' ) );
	if ( ! $id ) { return; }
	if ( ! digages_refunds_frontend_is_enabled() ) { wp_die( esc_html__( 'This refund page is currently unavailable.', 'direct-payments-for-woocommerce' ), '', array( 'response' => 404 ) ); }
	$refund = digages_refunds_get( $id );
	if ( ! digages_refunds_customer_can_access( $refund ) ) { wp_die( esc_html__( 'This refund link is invalid or has expired.', 'direct-payments-for-woocommerce' ), '', array( 'response' => 403 ) ); }
	status_header( 200 ); nocache_headers(); get_header(); echo '<main class="digages-refund-guest-shell">'; digages_refunds_customer_detail( $refund, true ); echo '</main>'; get_footer(); exit;
}
add_action( 'template_redirect', 'digages_refunds_guest_route', 11 );

function digages_refunds_noindex( $robots ) { if ( absint( get_query_var( 'digages_refund_view' ) ) ) { $robots['noindex'] = true; $robots['nofollow'] = true; } return $robots; }
add_filter( 'wp_robots', 'digages_refunds_noindex' );
