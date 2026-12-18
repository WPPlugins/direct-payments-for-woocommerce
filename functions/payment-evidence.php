<?php
/**
 * Shared configuration helpers for checkout payment evidence.
 *
 * @package Direct_Payments_For_WooCommerce
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** Migrate the old single-checkbox setting into the three explicit choices. */
function digages_payment_evidence_maybe_migrate() {
	$settings = get_option( 'woocommerce_digages_direct_payments_settings', array() );
	if ( ! is_array( $settings ) || array_key_exists( 'enable_transaction_reference', $settings ) || array_key_exists( 'payment_proof_none', $settings ) ) {
		return;
	}

	$legacy_force = defined( 'DIGAGES_PAYMENT_EVIDENCE_LEGACY_FORCE_SCREENSHOT' ) && DIGAGES_PAYMENT_EVIDENCE_LEGACY_FORCE_SCREENSHOT;
	$screenshot   = $legacy_force || ( isset( $settings['enable_payment_proof'] ) && 'yes' === $settings['enable_payment_proof'] );
	$settings['enable_payment_proof']         = $screenshot ? 'yes' : 'no';
	$settings['enable_transaction_reference'] = 'no';
	$settings['payment_proof_none']            = $screenshot ? 'no' : 'yes';
	update_option( 'woocommerce_digages_direct_payments_settings', $settings );
}
digages_payment_evidence_maybe_migrate();

/**
 * Return the normalized payment-evidence configuration.
 *
 * The legacy free plugin always displayed the screenshot step even though its
 * disabled setting was stored as "no". The constant in the main plugin file
 * preserves that behaviour until the merchant saves the new settings.
 *
 * @return array{screenshots:bool,reference:bool,none:bool,mode:string}
 */
function digages_payment_evidence_settings() {
	$settings     = get_option( 'woocommerce_digages_direct_payments_settings', array() );
	$has_new_keys = array_key_exists( 'enable_transaction_reference', $settings ) || array_key_exists( 'payment_proof_none', $settings );

	if ( ! defined( 'DIGAGES_DIRECT_PAYMENTS_IS_PRO' ) || ! DIGAGES_DIRECT_PAYMENTS_IS_PRO ) {
		return array(
			'screenshots' => true,
			'reference'   => false,
			'none'        => false,
			'mode'        => 'screenshot',
		);
	}

	if ( $has_new_keys ) {
		$none        = isset( $settings['payment_proof_none'] ) && 'yes' === $settings['payment_proof_none'];
		$screenshots = ! $none && isset( $settings['enable_payment_proof'] ) && 'yes' === $settings['enable_payment_proof'];
		$reference   = ! $none && isset( $settings['enable_transaction_reference'] ) && 'yes' === $settings['enable_transaction_reference'];
	} else {
		$legacy_force = defined( 'DIGAGES_PAYMENT_EVIDENCE_LEGACY_FORCE_SCREENSHOT' ) && DIGAGES_PAYMENT_EVIDENCE_LEGACY_FORCE_SCREENSHOT;
		$screenshots  = $legacy_force || ( isset( $settings['enable_payment_proof'] ) && 'yes' === $settings['enable_payment_proof'] );
		$reference    = false;
		$none         = ! $screenshots;
	}

	if ( ! $screenshots && ! $reference ) {
		$none = true;
	}

	$mode = $none ? 'none' : ( $screenshots && $reference ? 'both' : ( $reference ? 'reference' : 'screenshot' ) );

	return array(
		'screenshots' => $screenshots,
		'reference'   => $reference,
		'none'        => $none,
		'mode'        => $mode,
	);
}

/** Check whether screenshot evidence is enabled. */
function digages_payment_evidence_allows_screenshot() {
	$config = digages_payment_evidence_settings();
	return $config['screenshots'];
}

/** Check whether transaction-reference evidence is enabled. */
function digages_payment_evidence_allows_reference() {
	$config = digages_payment_evidence_settings();
	return $config['reference'];
}

/** Check whether customer-facing refund requests and tracking are enabled. */
function digages_frontend_refunds_enabled() {
	return 'no' !== get_option( 'digages_frontend_refunds_enabled', 'yes' );
}

/** Check the merchant preference for customer-to-store messages. */
function digages_contact_store_preference_enabled() {
	return 'no' !== get_option( 'digages_contact_store_enabled', 'yes' );
}

/** Check whether customer PDF receipt downloads are enabled. */
function digages_receipt_downloads_enabled() {
	return 'yes' === get_option( 'digages_receipt_downloads_enabled', 'no' );
}

/**
 * Return the active Direct Invoices plugin file, including the PRO package.
 *
 * @return string
 */
function digages_direct_invoices_active_plugin_file() {
	$active = (array) get_option( 'active_plugins', array() );
	if ( is_multisite() ) {
		$active = array_merge( $active, array_keys( (array) get_site_option( 'active_sitewide_plugins', array() ) ) );
	}
	foreach ( array_unique( $active ) as $plugin_file ) {
		if ( 0 === strpos( $plugin_file, 'digages-direct-invoices/' ) || 0 === strpos( $plugin_file, 'digages-direct-invoices-pro/' ) ) {
			return $plugin_file;
		}
	}
	return '';
}

/** Check whether either Direct Invoices PDF engine package is active. */
function digages_direct_invoices_is_available() {
	return function_exists( 'digages_direct_invoices_output_browser_pdf_html_page' ) || '' !== digages_direct_invoices_active_plugin_file();
}

/** Render the payment-evidence controls on the Preferences tab. */
function digages_payment_evidence_render_preferences_fields() {
	$config = digages_payment_evidence_settings();
	$is_pro = defined( 'DIGAGES_DIRECT_PAYMENTS_IS_PRO' ) && DIGAGES_DIRECT_PAYMENTS_IS_PRO;
	$upgrade_url = 'https://digages.com/direct-payments-for-woocommerce/';
	?>
	<div class="digages-woodp-messages-bg-item digages-payment-evidence-preferences" style="gap:50px;">
		<div class="digages-woodp-messages-bg-item-left digages-payment-evidence-preferences__heading">
			<b><?php esc_html_e( 'Payment proof', 'direct-payments-for-woocommerce' ); ?></b>
		</div>

		<div class="digages-woodp-messages-bg-item-right digages-payment-evidence-preferences__options">
		<label class="digages-payment-evidence-option" for="digages-preferences-payment-receipt">
			<input
				id="digages-preferences-payment-receipt"
				class="digages_enable_payment_proof"
				type="checkbox"
				name="enable_payment_proof"
				value="1"
				<?php checked( $config['screenshots'] ); ?>
				<?php disabled( ! $is_pro ); ?>
			/>
			<span>
				<span><?php esc_html_e( 'Payment receipt upload', 'direct-payments-for-woocommerce' ); ?></span>
				<small><?php esc_html_e( 'Allow customers to submit a payment screenshot, receipt image, or PDF', 'direct-payments-for-woocommerce' ); ?></small>
			</span>
		</label>

		<label class="digages-payment-evidence-option" for="digages-preferences-transaction-reference">
			<input
				id="digages-preferences-transaction-reference"
				class="digages_enable_transaction_reference"
				type="checkbox"
				name="enable_transaction_reference"
				value="1"
				<?php checked( $config['reference'] ); ?>
				<?php disabled( ! $is_pro ); ?>
			/>
			<span>
				<span><?php esc_html_e( 'Transaction reference number', 'direct-payments-for-woocommerce' ); ?></span>
				<small>
					<?php if ( $is_pro ) : ?>
						<?php esc_html_e( 'Allow customers submit the payment reference', 'direct-payments-for-woocommerce' ); ?>
					<?php else : ?>
						<a href="<?php echo esc_url( $upgrade_url ); ?>" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'Upgrade to PRO', 'direct-payments-for-woocommerce' ); ?></a>
						<?php esc_html_e( 'to allow customers submit the payment reference', 'direct-payments-for-woocommerce' ); ?>
					<?php endif; ?>
				</small>
			</span>
		</label>

		<label class="digages-payment-evidence-option" for="digages-preferences-skip-proof">
			<input
				id="digages-preferences-skip-proof"
				class="digages_payment_proof_none"
				type="checkbox"
				name="payment_proof_none"
				value="1"
				<?php checked( $config['none'] ); ?>
				<?php disabled( ! $is_pro ); ?>
			/>
			<span>
				<span><?php esc_html_e( 'Skip payment proof', 'direct-payments-for-woocommerce' ); ?></span>
				<small>
					<?php if ( $is_pro ) : ?>
						<?php esc_html_e( 'Customers can complete their order without uploading proof', 'direct-payments-for-woocommerce' ); ?>
					<?php else : ?>
						<a href="<?php echo esc_url( $upgrade_url ); ?>" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'Upgrade to PRO', 'direct-payments-for-woocommerce' ); ?></a>
						<?php esc_html_e( 'to allow customers complete their order without uploading proof', 'direct-payments-for-woocommerce' ); ?>
					<?php endif; ?>
				</small>
			</span>
		</label>
		</div>
	</div>

	<div class="digages-woodp-messages-bg-item digages-frontend-refunds-preference" style="gap:50px;">
		<div class="digages-woodp-messages-bg-item-left digages-payment-evidence-preferences__heading">
			<b><?php esc_html_e( 'Refunds', 'direct-payments-for-woocommerce' ); ?></b> 
		</div>
		<div class="digages-woodp-messages-bg-item-right">
			<label class="digages-payment-evidence-option" for="digages-preferences-frontend-refunds">
				<input
					id="digages-preferences-frontend-refunds"
					type="checkbox"
					name="enable_frontend_refunds"
					value="1"
					<?php checked( digages_frontend_refunds_enabled() ); ?>
				/>
				<span>
					<span><?php esc_html_e( 'Enable customer refunds', 'direct-payments-for-woocommerce' ); ?></span>
					<small><?php esc_html_e( 'Allow customers to request refunds and track their refund status from My Account or a secure guest link.', 'direct-payments-for-woocommerce' ); ?></small>
				</span>
			</label>
		</div>
	</div>

	<div class="digages-woodp-messages-bg-item digages-contact-store-preference" style="gap:50px;">
		<div class="digages-woodp-messages-bg-item-left digages-payment-evidence-preferences__heading">
			<b><?php esc_html_e( 'Payment Query', 'direct-payments-for-woocommerce' ); ?></b>
		</div>
		<div class="digages-woodp-messages-bg-item-right">
			<label class="digages-payment-evidence-option" for="digages-preferences-contact-store">
				<input
					id="digages-preferences-contact-store"
					type="checkbox"
					name="enable_contact_store"
					value="1"
					<?php checked( $is_pro && digages_contact_store_preference_enabled() ); ?>
					<?php disabled( ! $is_pro ); ?>
				/>
				<span>
					<span><?php esc_html_e( 'Enable Payment Queries', 'direct-payments-for-woocommerce' ); ?></span>
					<small>
						<?php if ( $is_pro ) : ?>
							<?php
								echo wp_kses_post('Allow customers to send messages about a payment from the <a href="'.esc_url( site_url('/my-account/direct-payments/') ).( '" target="_blank">' . esc_html__( 'Direct Payments', 'direct-payments-for-woocommerce' ) . '</a> ' . esc_html__( 'frontend page.', 'direct-payments-for-woocommerce' ) ));
							?>
						<?php else : ?>
							<a href="<?php echo esc_url( $upgrade_url ); ?>" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'Upgrade to PRO', 'direct-payments-for-woocommerce' ); ?></a>
							<?php esc_html_e( 'to let customers contact your store directly from the Payment Center.', 'direct-payments-for-woocommerce' ); ?>
						<?php endif; ?>
					</small>
				</span>
			</label>
		</div>
	</div>
	<?php
}

/** Save payment-evidence controls submitted from the Preferences tab. */
function digages_payment_evidence_save_preferences() {
	$settings = get_option( 'woocommerce_digages_direct_payments_settings', array() );
	$settings = is_array( $settings ) ? $settings : array();
	$is_pro   = defined( 'DIGAGES_DIRECT_PAYMENTS_IS_PRO' ) && DIGAGES_DIRECT_PAYMENTS_IS_PRO;

	update_option( 'digages_frontend_refunds_enabled', isset( $_POST['enable_frontend_refunds'] ) ? 'yes' : 'no' ); // phpcs:ignore WordPress.Security.NonceVerification.Missing -- The Preferences handler verifies its nonce.

	$receipt_requested = isset( $_POST['enable_receipt_downloads'] ); // phpcs:ignore WordPress.Security.NonceVerification.Missing -- The Preferences handler verifies its nonce.
	update_option( 'digages_receipt_downloads_enabled', $receipt_requested && digages_direct_invoices_is_available() ? 'yes' : 'no' );

	if ( ! $is_pro ) {
		$settings['enable_payment_proof']         = 'yes';
		$settings['enable_transaction_reference'] = 'no';
		$settings['payment_proof_none']            = 'no';
		update_option( 'woocommerce_digages_direct_payments_settings', $settings );
		return;
	}

	update_option( 'digages_contact_store_enabled', isset( $_POST['enable_contact_store'] ) ? 'yes' : 'no' ); // phpcs:ignore WordPress.Security.NonceVerification.Missing -- The Preferences handler verifies its nonce.

	$none       = isset( $_POST['payment_proof_none'] ); // phpcs:ignore WordPress.Security.NonceVerification.Missing -- The Preferences handler verifies its nonce.
	$screenshot = ! $none && isset( $_POST['enable_payment_proof'] ); // phpcs:ignore WordPress.Security.NonceVerification.Missing
	$reference  = ! $none && isset( $_POST['enable_transaction_reference'] ); // phpcs:ignore WordPress.Security.NonceVerification.Missing

	if ( ! $screenshot && ! $reference ) {
		$none = true;
	}

	$settings['enable_payment_proof']         = $screenshot ? 'yes' : 'no';
	$settings['enable_transaction_reference'] = $reference ? 'yes' : 'no';
	$settings['payment_proof_none']            = $none ? 'yes' : 'no';
	update_option( 'woocommerce_digages_direct_payments_settings', $settings );
}

/**
 * Normalize the three mutually-aware WooCommerce checkbox values before save.
 * None wins when explicitly selected; selecting either evidence type clears it.
 * Leaving all three clear is normalized to None.
 *
 * @param string $gateway_id WooCommerce gateway ID.
 */
function digages_payment_evidence_normalize_admin_post( $gateway_id ) {
	$prefix         = 'woocommerce_' . $gateway_id . '_';
	$screenshot_key = $prefix . 'enable_payment_proof';
	$reference_key  = $prefix . 'enable_transaction_reference';
	$none_key       = $prefix . 'payment_proof_none';
	$none_selected  = isset( $_POST[ $none_key ] ); // phpcs:ignore WordPress.Security.NonceVerification.Missing -- WooCommerce verifies the settings form nonce.
	$has_evidence   = isset( $_POST[ $screenshot_key ] ) || isset( $_POST[ $reference_key ] ); // phpcs:ignore WordPress.Security.NonceVerification.Missing

	if ( $none_selected ) {
		unset( $_POST[ $screenshot_key ], $_POST[ $reference_key ] );
		return;
	}

	if ( $has_evidence ) {
		unset( $_POST[ $none_key ] );
		return;
	}

	$_POST[ $none_key ] = '1'; // phpcs:ignore WordPress.Security.NonceVerification.Missing
}
