<?php
/**
 * Reusable inline email presentation for Direct Payments feature emails.
 *
 * @package Direct_Payments_For_WooCommerce
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Render the established Direct Payments email card styling.
 *
 * @param array $args Email card data.
 * @return string
 */
function digages_direct_payments_email_card( $args ) {
	$args = wp_parse_args(
		$args,
		array(
			'eyebrow'     => __( 'Direct Payments', 'direct-payments-for-woocommerce' ),
			'amount'      => '',
			'title'       => '',
			'intro'       => '',
			'rows'        => array(),
			'message'     => '',
			'action_url'             => '',
			'action_label'           => '',
			'action_color'           => '#3858e9',
			'secondary_action_url'   => '',
			'secondary_action_label' => '',
			'security'               => '',
			'standalone'  => true,
		)
	);
	$action_color = sanitize_hex_color( $args['action_color'] );
	$action_color = $action_color ? $action_color : '#3858e9';

	ob_start();
	if ( $args['standalone'] ) :
		?><table role="presentation" width="100%" cellspacing="0" cellpadding="0" border="0" bgcolor="#f0f0f0" style="width:100%;margin:0;padding:0;background:#f0f0f0;font-family:Arial,sans-serif;color:#1d2327;"><tbody><tr><td align="center" style="padding:24px 12px;"><table role="presentation" width="600" cellspacing="0" cellpadding="0" border="0" style="width:100%;max-width:600px;margin:0 auto;"><tbody><tr><td><?php
	endif;
	?>
	<div style="padding:24px 32px;border:1px solid #f0f0f1;background:#f6f7f7;text-align:center;">
		<div style="color:#3858e9;font-size:14px;line-height:22px;"><?php echo esc_html( $args['eyebrow'] ); ?></div>
		<?php if ( $args['amount'] ) : ?><div style="margin-top:4px;color:#1d2327;font-size:24px;font-weight:700;line-height:29px;"><?php echo wp_kses_post( $args['amount'] ); ?></div><?php endif; ?>
	</div>
	<div style="margin-bottom:20px;padding:0 20px 24px;background:#fff;">
		<div style="padding:18px 0;border-bottom:1px dashed #f0f0f1;color:#1d2327;text-align:center;font-size:14px;font-weight:600;line-height:18px;"><?php echo esc_html( $args['title'] ); ?></div>
		<?php if ( $args['intro'] ) : ?><div style="padding:16px 0 4px;color:#454b55;font-size:14px;line-height:22px;"><?php echo wp_kses_post( $args['intro'] ); ?></div><?php endif; ?>
		<?php if ( $args['rows'] ) : ?><table role="presentation" style="width:100%;border-collapse:collapse;font-size:14px;line-height:22px;"><tbody><?php foreach ( $args['rows'] as $label => $value ) : ?><tr style="border-bottom:1px dashed #f0f0f1;"><td style="width:42%;padding:12px 8px 12px 0;color:#646970;vertical-align:top;"><?php echo esc_html( $label ); ?></td><td style="padding:12px 0;color:#1d2327;text-align:right;vertical-align:top;font-weight:600;word-break:break-word;"><?php echo wp_kses_post( $value ); ?></td></tr><?php endforeach; ?></tbody></table><?php endif; ?>
		<?php if ( $args['message'] ) : ?><div style="margin-top:16px;padding:14px;border:1px solid #e2e4e7;border-radius:5px;background:#f6f7f7;color:#1d2327;font-size:14px;line-height:22px;"><?php echo wp_kses_post( $args['message'] ); ?></div><?php endif; ?>
		<?php if ( $args['action_url'] && $args['action_label'] ) : ?><div style="padding-top:22px;text-align:center;"><a href="<?php echo esc_url( $args['action_url'] ); ?>" style="display:inline-block;padding:11px 18px;border-radius:5px;background:<?php echo esc_attr( $action_color ); ?>;color:#fff;text-decoration:none;font-size:14px;font-weight:600;"><?php echo esc_html( $args['action_label'] ); ?></a></div><?php endif; ?>
		<?php if ( $args['secondary_action_url'] && $args['secondary_action_label'] ) : ?><div style="padding-top:12px;text-align:center;"><a href="<?php echo esc_url( $args['secondary_action_url'] ); ?>" style="color:#3858e9;text-decoration:underline;font-size:13px;font-weight:600;"><?php echo esc_html( $args['secondary_action_label'] ); ?></a></div><?php endif; ?>
		<?php if ( $args['security'] ) : ?><div style="padding-top:18px;color:#646970;text-align:center;font-size:12px;line-height:18px;"><?php echo esc_html( $args['security'] ); ?></div><?php endif; ?>
	</div>
	<?php if ( $args['standalone'] ) : ?><div style="padding:0 8px 8px;color:#50575e;text-align:center;font-size:12px;line-height:16px;">&copy; <?php echo esc_html( get_bloginfo( 'name' ) ); ?> &mdash; <?php esc_html_e( 'Powered by Direct Payments for WooCommerce', 'direct-payments-for-woocommerce' ); ?></div></td></tr></tbody></table></td></tr></tbody></table><?php endif;
	return ob_get_clean();
}

/**
 * Build the styled administrator alert for a customer-reported payment.
 *
 * The email is assembled from trusted order and payment-record data so the
 * compact Telegram payload can never replace the richer email template.
 *
 * @param WC_Order $order     Payment order.
 * @param string   $payer     Customer email supplied by the checkout UI.
 * @param string   $provider  Fallback payment provider.
 * @param string   $reference Fallback account reference.
 * @param string   $holder    Fallback account holder/network.
 * @param string   $type      Fallback payment type for popup-created orders.
 * @return string
 */
function digages_direct_payments_admin_payment_email( $order, $payer = '', $provider = '', $reference = '', $holder = '', $type = '' ) {
	if ( ! $order instanceof WC_Order ) {
		return '';
	}

	$record  = function_exists( 'digages_woodp_selected_order_record' ) ? digages_woodp_selected_order_record( $order ) : null;
	$account = $record && isset( $record['account'] ) && is_array( $record['account'] ) ? $record['account'] : array();
	$type    = $record && ! empty( $record['type'] ) ? $record['type'] : sanitize_key( $type );
	$rows    = array(
		array( __( 'Full name', 'direct-payments-for-woocommerce' ), $order->get_formatted_billing_full_name() ),
		array( __( 'Order', 'direct-payments-for-woocommerce' ), sprintf( __( 'Order #%s', 'direct-payments-for-woocommerce' ), $order->get_order_number() ) ),
		array( __( 'Date', 'direct-payments-for-woocommerce' ), $order->get_date_modified() ? wp_date( 'm/d/y, g:ia', $order->get_date_modified()->getTimestamp() ) : wp_date( 'm/d/y, g:ia' ) ),
	);

	if ( 'bank' === $type ) {
		$rows[] = array( __( 'Bank name', 'direct-payments-for-woocommerce' ), $account['bank_name'] ?? $provider );
		$rows[] = array( __( 'Account number', 'direct-payments-for-woocommerce' ), $account['account_number'] ?? $reference );
		$rows[] = array( __( 'Account name', 'direct-payments-for-woocommerce' ), $account['account_name'] ?? $holder );
	} elseif ( 'mobile' === $type ) {
		$rows[] = array( __( 'Mobile money provider', 'direct-payments-for-woocommerce' ), $account['mobile_name'] ?? $provider );
		$rows[] = array( __( 'Phone number', 'direct-payments-for-woocommerce' ), $account['phone_number'] ?? $reference );
		$rows[] = array( __( 'Account name', 'direct-payments-for-woocommerce' ), $account['account_name'] ?? $holder );
	} elseif ( 'crypto' === $type ) {
		$rows[] = array( __( 'Cryptocurrency', 'direct-payments-for-woocommerce' ), $account['crypto_symbol'] ?? ( $account['crypto_name'] ?? $provider ) );
		$rows[] = array( __( 'Wallet address', 'direct-payments-for-woocommerce' ), $account['phone_number'] ?? $reference );
		$rows[] = array( __( 'Network', 'direct-payments-for-woocommerce' ), $account['account_name'] ?? $holder );
	} elseif ( 'p2p' === $type ) {
		$rows[]    = array( __( 'Platform name', 'direct-payments-for-woocommerce' ), $account['p2p_name'] ?? $provider );
		$id_label  = ! empty( $account['account_type'] ) ? $account['account_type'] : __( 'Account ID', 'direct-payments-for-woocommerce' );
		$rows[]    = array( $id_label, $account['account_id'] ?? $reference );
		$rows[]    = array( __( 'Account name', 'direct-payments-for-woocommerce' ), $account['account_name'] ?? $holder );
	} else {
		$rows[] = array( __( 'Payment method', 'direct-payments-for-woocommerce' ), $provider );
		$rows[] = array( __( 'Payment account', 'direct-payments-for-woocommerce' ), $reference );
		$rows[] = array( __( 'Account name', 'direct-payments-for-woocommerce' ), $holder );
	}

	$payer = is_email( $payer ) ? $payer : $order->get_billing_email();
	$is_pro = defined( 'DIGAGES_DIRECT_PAYMENTS_IS_PRO' ) && DIGAGES_DIRECT_PAYMENTS_IS_PRO;
	if ( $is_pro && function_exists( 'digages_woodp_license_check' ) ) {
		$is_pro = (bool) digages_woodp_license_check();
	}

	$confirm_url = add_query_arg( array( 'order_id' => $order->get_id(), 'order_action' => 'confirm' ), home_url( '/' ) );
	$cancel_url  = add_query_arg( array( 'order_id' => $order->get_id(), 'order_action' => 'cancel' ), home_url( '/' ) );
	$dashboard   = add_query_arg( 'page', 'digages-direct-payments', admin_url( 'admin.php' ) );
	$upgrade     = 'https://digages.com/direct-payments-for-woocommerce/';
	$amount      = wp_strip_all_tags( $order->get_formatted_order_total() );

	ob_start();
	?>
	<style type="text/css">
		@media only screen and (max-width: 600px) {
			.digages-email-outer { padding-left: 8px !important; padding-right: 8px !important; }
			.digages-email-body { padding-left: 16px !important; padding-right: 16px !important; }
			.digages-payment-separator { width: 84px !important; }
		}
	</style>
	<table role="presentation" width="100%" cellspacing="0" cellpadding="0" border="0" bgcolor="#F0F0F0" style="width:100%;margin:0;padding:0;background-color:#F0F0F0;font-family:Arial,sans-serif;color:#1D2327;">
		<tbody><tr><td class="digages-email-outer" align="center" style="padding:24px 12px;">
			<table role="presentation" width="680" cellspacing="0" cellpadding="0" border="0" style="width:100%;max-width:680px;margin:0 auto;">
				<tbody>
					<tr><td style="padding:24px 32px;border:1px solid #F0F0F1;background-color:#F6F7F7;text-align:center;">
						<div style="font-size:14px;font-weight:400;line-height:22px;color:#3858E9;"><?php echo esc_html( $payer ); ?> <span style="color:#1D2327;"><?php esc_html_e( 'just paid you', 'direct-payments-for-woocommerce' ); ?></span></div>
						<div style="margin-top:4px;font-size:24px;font-weight:700;line-height:29px;color:#1D2327;"><?php echo esc_html( $amount ); ?></div>
					</td></tr>
					<tr><td class="digages-email-body" bgcolor="#FFFFFF" style="padding:0 24px 24px;background-color:#FFFFFF;">
						<div style="padding:16px 0 20px;border-bottom:1px dashed #F0F0F1;font-weight:600;font-size:14px;line-height:17px;text-align:center;letter-spacing:-0.02em;color:#2C3338;"><?php esc_html_e( 'Transaction Details', 'direct-payments-for-woocommerce' ); ?></div>
						<table role="presentation" width="100%" cellspacing="0" cellpadding="0" border="0" style="width:100%;border-collapse:collapse;">
							<tbody>
							<?php foreach ( $rows as $row ) : ?>
								<tr style="border-bottom:1px dashed #F0F0F1;">
									<td width="42%" style="padding:12px 8px 12px 0;text-align:left;vertical-align:top;font-size:14px;font-weight:400;line-height:20px;color:#646970;"><?php echo esc_html( $row[0] ); ?></td>
									<td style="padding:12px 0;text-align:right;vertical-align:top;font-size:14px;line-height:20px;color:#1D2327;word-break:break-word;"><?php echo esc_html( $row[1] ); ?></td>
								</tr>
							<?php endforeach; ?>
							</tbody>
						</table>
						<?php if ( $is_pro ) : ?>
							<table role="presentation" width="100%" cellspacing="0" cellpadding="0" border="0" style="width:100%;border-collapse:collapse;">
								<tbody>
									<tr><td align="center" style="padding-top:24px;text-align:center;font-size:20px;font-weight:400;line-height:24px;color:#1D2327;"><?php esc_html_e( 'Mark payment as', 'direct-payments-for-woocommerce' ); ?></td></tr>
									<tr><td align="center" style="padding-top:18px;text-align:center;">
										<table role="presentation" width="364" cellspacing="0" cellpadding="0" border="0" style="width:100%;max-width:364px;margin:0 auto;border-collapse:collapse;"><tbody><tr>
											<td width="176" align="center" style="width:176px;text-align:center;"><a class="digages-payment-action-button" href="<?php echo esc_url( $confirm_url ); ?>" style="display:block;width:100%;max-width:176px;margin:0 auto;padding:12px 8px;border-radius:3px;background-color:#008A20;color:#FFFFFF;text-align:center;text-decoration:none;font-size:18px;font-weight:400;line-height:22px;box-sizing:border-box;">&#10003;&nbsp; <?php esc_html_e( 'Confirmed', 'direct-payments-for-woocommerce' ); ?></a></td>
											<td width="24" style="width:24px;font-size:1px;line-height:1px;">&nbsp;</td>
											<td width="164" align="center" style="width:164px;text-align:center;"><a class="digages-payment-action-button" href="<?php echo esc_url( $cancel_url ); ?>" style="display:block;width:100%;max-width:164px;margin:0 auto;padding:11px 7px;border:1px solid #DC3232;border-radius:3px;background-color:#FFFFFF;color:#B32D2E;text-align:center;text-decoration:none;font-size:18px;font-weight:400;line-height:22px;box-sizing:border-box;">&#10005;&nbsp; <?php esc_html_e( 'Cancelled', 'direct-payments-for-woocommerce' ); ?></a></td>
										</tr></tbody></table>
									</td></tr>
									<tr><td align="center" style="padding-top:21px;text-align:center;"><div class="digages-payment-separator" style="width:116px;margin:0 auto;border-top:1px solid #DCDCDE;font-size:1px;line-height:1px;">&nbsp;</div></td></tr>
								</tbody>
							</table>
						<?php else : ?>
							<div style="padding-top:12px;font-size:14px;line-height:20px;"><?php esc_html_e( 'Upgrade to', 'direct-payments-for-woocommerce' ); ?> <a href="<?php echo esc_url( $upgrade ); ?>" style="color:#3858E9;text-decoration:none;"><?php esc_html_e( 'Direct Payments for WooCommerce Pro', 'direct-payments-for-woocommerce' ); ?></a> <?php esc_html_e( 'to easily confirm or cancel payments via email!', 'direct-payments-for-woocommerce' ); ?></div>
						<?php endif; ?>
						<div style="padding-top:28px;text-align:center;"><a href="<?php echo esc_url( $dashboard ); ?>" style="color:#315EFB;text-decoration:underline;font-size:18px;font-weight:400;line-height:22px;"><?php esc_html_e( 'View on Direct Payments page', 'direct-payments-for-woocommerce' ); ?></a></div>
					</td></tr>
					<tr><td style="padding:30px 8px 22px;text-align:center;font-size:12px;font-weight:400;line-height:18px;color:#50575E;">&copy; <?php echo esc_html( get_bloginfo( 'name' ) ); ?> &mdash; <?php esc_html_e( 'Powered by', 'direct-payments-for-woocommerce' ); ?> <a href="<?php echo esc_url( $upgrade ); ?>" style="color:#50575E;"><?php esc_html_e( 'Direct Payments for WooCommerce', 'direct-payments-for-woocommerce' ); ?></a></td></tr>
				</tbody>
			</table>
		</td></tr></tbody>
	</table>
	<?php
	return ob_get_clean();
}

/**
 * Send one styled administrator payment alert per order.
 *
 * @param WC_Order    $order       Payment order.
 * @param string[]|string $attachments Optional local attachment path(s).
 * @param array           $payment_details Optional popup payment details.
 * @return bool
 */
function digages_direct_payments_send_admin_payment_notification( $order, $attachments = array(), $payment_details = array() ) {
	if ( ! $order instanceof WC_Order || $order->get_meta( '_digages_direct_payments_admin_alert_sent', true ) ) {
		return false;
	}

	$settings = get_option( 'woocommerce_digages_direct_payments_settings', array() );
	if ( ! is_array( $settings ) || 'yes' !== ( isset( $settings['enable_email_notifications'] ) ? $settings['enable_email_notifications'] : 'yes' ) ) {
		return false;
	}

	$recipient_string = get_option( 'admin_email' );
	if ( defined( 'DIGAGES_DIRECT_PAYMENTS_IS_PRO' ) && DIGAGES_DIRECT_PAYMENTS_IS_PRO && ! empty( $settings['enable_email_notifications_id'] ) ) {
		$recipient_string = $settings['enable_email_notifications_id'];
	}
	$recipients = array_values( array_unique( array_filter( array_map( 'sanitize_email', array_map( 'trim', explode( ',', (string) $recipient_string ) ) ), 'is_email' ) ) );
	if ( ! $recipients ) {
		return false;
	}

	$resource = 'admin_alert_' . $order->get_id();
	$lock = digages_woodp_acquire_workflow_lock( $resource );
	if ( ! $lock ) {
		return false;
	}
	try {
		$order->read_meta_data( true );
		if ( $order->get_meta( '_digages_direct_payments_admin_alert_sent', true ) ) {
			return false;
		}

		$amount = html_entity_decode( wp_strip_all_tags( $order->get_formatted_order_total() ), ENT_QUOTES, get_bloginfo( 'charset' ) );
		$payer  = is_email( $order->get_billing_email() ) ? $order->get_billing_email() : __( 'customer', 'direct-payments-for-woocommerce' );
		$payment_details = wp_parse_args(
			is_array( $payment_details ) ? $payment_details : array(),
			array( 'type' => '', 'provider' => '', 'reference' => '', 'holder' => '' )
		);
		$sent   = wp_mail(
			$recipients,
			sprintf( __( 'Payment of %1$s from %2$s', 'direct-payments-for-woocommerce' ), $amount, $payer ),
			digages_direct_payments_admin_payment_email( $order, $payer, $payment_details['provider'], $payment_details['reference'], $payment_details['holder'], $payment_details['type'] ),
			array( 'Content-Type: text/html; charset=UTF-8' ),
			(array) $attachments
		);

		if ( $sent ) {
			$order->update_meta_data( '_digages_direct_payments_admin_alert_sent', current_time( 'mysql' ) );
			$order->save_meta_data();
		}
		return (bool) $sent;
	} finally {
		digages_woodp_release_workflow_lock( $resource, $lock );
	}
}
