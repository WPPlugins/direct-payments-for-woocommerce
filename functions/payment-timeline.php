<?php
/**
 * Payment lifecycle timeline and audit log.
 *
 * @package Direct_Payments_For_WooCommerce
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// Free and Pro intentionally share this API and database table. Declaring the
// implementation conditionally prevents collisions when both editions load.
if ( ! function_exists( 'digages_add_payment_timeline_event' ) ) {
	if ( ! defined( 'DIGAGES_PAYMENT_TIMELINE_DB_VERSION' ) ) {
		define( 'DIGAGES_PAYMENT_TIMELINE_DB_VERSION', '1.1.0' );
	}

/** Return the site-specific timeline table name. */
function digages_payment_timeline_table() {
	global $wpdb;
	return $wpdb->prefix . 'digages_payment_timeline';
}

/** Whether timeline collection and display are enabled. */
function digages_payment_timeline_enabled() {
	return 'no' !== get_option( 'digages_payment_timeline_enabled', 'yes' );
}

/** Number of days timeline events should be retained. */
function digages_payment_timeline_retention_days() {
	$value = get_option( 'digages_payment_timeline_retention_days', 30 );
	if ( '' === $value || 0 === $value || '0' === $value ) {
		return 0;
	}
	return max( 1, min( 3650, absint( $value ) ) );
}

/** Save timeline controls submitted by the existing Preferences handler. */
function digages_payment_timeline_save_preferences() {
	// phpcs:ignore WordPress.Security.NonceVerification.Missing -- The Preferences handler verifies its nonce and capability.
	$enabled = isset( $_POST['enable_payment_timeline'] ) ? 'yes' : 'no';
	// phpcs:ignore WordPress.Security.NonceVerification.Missing -- The Preferences handler verifies its nonce and capability.
	$raw_days = isset( $_POST['payment_timeline_retention_days'] ) ? trim( sanitize_text_field( wp_unslash( $_POST['payment_timeline_retention_days'] ) ) ) : '30';
	$days     = '' === $raw_days ? 0 : max( 1, min( 3650, absint( $raw_days ) ) );

	update_option( 'digages_payment_timeline_enabled', $enabled );
	update_option( 'digages_payment_timeline_retention_days', $days );
}

/** Render timeline controls inside the Preferences screen. */
function digages_payment_timeline_render_preferences_fields() {
	?>
	<div class="digages-woodp-messages-bg-item digages-payment-timeline-preferences">
		<div class="digages-woodp-messages-bg-item-left"><b><?php esc_html_e( 'Payment Timeline', 'direct-payments-for-woocommerce' ); ?></b></div>
		<div class="digages-woodp-messages-bg-item-right digages-payment-timeline-preferences__options">
			<label class="digages-payment-evidence-option" for="digages-preferences-payment-timeline">
				<input id="digages-preferences-payment-timeline" type="checkbox" name="enable_payment_timeline" value="1" <?php checked( digages_payment_timeline_enabled() ); ?>>
				<span><span><?php esc_html_e( 'Enable Payment Timeline', 'direct-payments-for-woocommerce' ); ?></span><small><?php esc_html_e( 'Record and display payment activity for customers and store staff.', 'direct-payments-for-woocommerce' ); ?></small></span>
			</label>
		</div>
	</div>
	<div class="digages-woodp-messages-bg-item digages-payment-timeline-preferences">
		<div class="digages-woodp-messages-bg-item-left"><b><?php esc_html_e( 'Payment Timeline Log', 'direct-payments-for-woocommerce' ); ?></b></div>
		<div class="digages-woodp-messages-bg-item-right digages-payment-timeline-preferences__options">
			<div class="digages-payment-timeline-retention">
				<div class="digages-woodp-messages-multiform">
					<input id="digages-payment-timeline-retention-days" type="number" min="1" max="3650" step="1" name="payment_timeline_retention_days" value="<?php echo esc_attr( digages_payment_timeline_retention_days() ?: '' ); ?>">
					<span class="digages-payment-timeline-retention__unit"><?php esc_html_e( 'days', 'direct-payments-for-woocommerce' ); ?></span>
				</div>
				<div class="digages-woodp-messages-bg-item-left-label"><?php esc_html_e( 'Automatically delete payment activity logs after this period. Leave empty to keep indefinitely.', 'direct-payments-for-woocommerce' ); ?></div>
			</div>
		</div>
	</div>
	<?php
}

/** Create or upgrade the timeline table. */
function digages_payment_timeline_install() {
	global $wpdb;
	require_once ABSPATH . 'wp-admin/includes/upgrade.php';

	$table   = digages_payment_timeline_table();
	$charset = $wpdb->get_charset_collate();
	dbDelta(
		"CREATE TABLE {$table} (
			id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			order_id bigint(20) unsigned NOT NULL,
			event_type varchar(64) NOT NULL,
			actor_type varchar(20) NOT NULL DEFAULT 'system',
			actor_id bigint(20) unsigned NOT NULL DEFAULT 0,
			source varchar(32) NOT NULL DEFAULT 'server',
			event_data longtext NULL,
			created_at datetime NOT NULL,
			PRIMARY KEY  (id),
			KEY order_created (order_id,created_at),
			KEY created_at (created_at),
			KEY event_type (event_type),
			KEY actor_type (actor_type)
		) {$charset};"
	);

	if ( $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $table ) ) === $table ) {
		update_option( 'digages_payment_timeline_db_version', DIGAGES_PAYMENT_TIMELINE_DB_VERSION, false );
		return true;
	}
	return false;
}

/** Upgrade existing sites without requiring plugin reactivation. */
function digages_payment_timeline_maybe_install() {
	if ( DIGAGES_PAYMENT_TIMELINE_DB_VERSION !== get_option( 'digages_payment_timeline_db_version' ) ) {
		digages_payment_timeline_install();
	}
}
add_action( 'init', 'digages_payment_timeline_maybe_install', 1 );

/** Ensure the lightweight daily retention task is scheduled. */
function digages_payment_timeline_schedule_cleanup() {
	if ( ! wp_next_scheduled( 'digages_payment_timeline_cleanup' ) ) {
		wp_schedule_event( time() + HOUR_IN_SECONDS, 'daily', 'digages_payment_timeline_cleanup' );
	}
}
add_action( 'init', 'digages_payment_timeline_schedule_cleanup', 20 );

/** Remove expired events in bounded batches to avoid long database locks. */
function digages_payment_timeline_cleanup_expired_events() {
	global $wpdb;

	$retention_days = digages_payment_timeline_retention_days();
	if ( ! $retention_days ) {
		return 0;
	}

	digages_payment_timeline_maybe_install();
	$table   = digages_payment_timeline_table();
	$cutoff  = date_i18n( 'Y-m-d H:i:s', current_time( 'timestamp' ) - ( $retention_days * DAY_IN_SECONDS ) );
	$deleted = 0;

	for ( $batch = 0; $batch < 10; $batch++ ) {
		$count = $wpdb->query(
			$wpdb->prepare(
				'DELETE FROM ' . $table . ' WHERE created_at < %s ORDER BY created_at ASC LIMIT 1000',
				$cutoff
			)
		);
		if ( ! $count || $count < 1000 ) {
			$deleted += max( 0, (int) $count );
			break;
		}
		$deleted += (int) $count;
	}

	return $deleted;
}
add_action( 'digages_payment_timeline_cleanup', 'digages_payment_timeline_cleanup_expired_events' );

/** Remove the cleanup event when this plugin edition is deactivated. */
function digages_payment_timeline_unschedule_cleanup() {
	wp_clear_scheduled_hook( 'digages_payment_timeline_cleanup' );
}

/** Known events; the filter allows compatible extensions to add their own. */
function digages_payment_timeline_event_types() {
	$types = array(
		'order_created',
		'payment_details_viewed',
		'account_number_copied',
		'qr_code_viewed',
		'payment_marked_sent',
		'reference_submitted',
		'proof_uploaded',
		'payment_updated',
		'awaiting_verification',
		'payment_review_started',
		'payment_confirmed',
		'payment_rejected',
		'payment_reminder_sent',
		'payment_expired',
		'order_status_changed',
		'refund_requested',
		'refund_review_started',
		'refund_approved',
		'refund_rejected',
		'refund_processing',
		'refund_completed',
	);

	return array_values( array_unique( array_map( 'sanitize_key', apply_filters( 'digages_payment_timeline_event_types', $types ) ) ) );
}

/** Sanitize nested event metadata and keep audit rows reasonably small. */
function digages_payment_timeline_sanitize_data( $value, $depth = 0 ) {
	if ( $depth > 3 ) {
		return '';
	}
	if ( is_array( $value ) ) {
		$clean = array();
		foreach ( array_slice( $value, 0, 30, true ) as $key => $item ) {
			$clean[ sanitize_key( (string) $key ) ] = digages_payment_timeline_sanitize_data( $item, $depth + 1 );
		}
		return $clean;
	}
	if ( is_bool( $value ) || is_int( $value ) || is_float( $value ) ) {
		return $value;
	}
	$value = sanitize_text_field( (string) $value );
	return function_exists( 'mb_substr' ) ? mb_substr( $value, 0, 1000 ) : substr( $value, 0, 1000 );
}

/** Check whether an order already contains an event type. */
function digages_payment_timeline_has_event( $order_id, $event_type ) {
	global $wpdb;
	return (bool) $wpdb->get_var(
		$wpdb->prepare(
			'SELECT id FROM ' . digages_payment_timeline_table() . ' WHERE order_id = %d AND event_type = %s LIMIT 1',
			absint( $order_id ),
			sanitize_key( $event_type )
		)
	);
}

/**
 * Add one trusted timeline event.
 *
 * @param int   $order_id WooCommerce order ID.
 * @param string $event_type Event slug.
 * @param array $args actor/actor_type, user_id/actor_id, source, data,
 *                    unique, dedupe_seconds, and created_at.
 * @return int|WP_Error Inserted event ID or an error.
 */
function digages_add_payment_timeline_event( $order_id, $event_type, $args = array() ) {
	global $wpdb;
	if ( ! digages_payment_timeline_enabled() ) {
		return 0;
	}

	$order_id   = absint( $order_id );
	$event_type = sanitize_key( $event_type );
	$order      = function_exists( 'wc_get_order' ) ? wc_get_order( $order_id ) : false;
	if ( ! $order || 'digages_direct_payments' !== $order->get_payment_method() ) {
		return new WP_Error( 'invalid_timeline_order', __( 'A valid Direct Payments order is required.', 'direct-payments-for-woocommerce' ) );
	}
	if ( ! in_array( $event_type, digages_payment_timeline_event_types(), true ) ) {
		return new WP_Error( 'invalid_timeline_event', __( 'That payment timeline event is not supported.', 'direct-payments-for-woocommerce' ) );
	}

	digages_payment_timeline_maybe_install();
	$args       = wp_parse_args( $args, array( 'actor' => '', 'actor_type' => '', 'user_id' => 0, 'actor_id' => 0, 'source' => 'server', 'data' => array(), 'unique' => false, 'dedupe_seconds' => 0, 'created_at' => '' ) );
	$actor_type = sanitize_key( $args['actor_type'] ? $args['actor_type'] : $args['actor'] );
	if ( ! in_array( $actor_type, array( 'customer', 'merchant', 'system' ), true ) ) {
		$actor_type = 'system';
	}
	$actor_id = absint( $args['actor_id'] ? $args['actor_id'] : $args['user_id'] );
	if ( ! $actor_id && 'system' !== $actor_type ) {
		$actor_id = get_current_user_id();
	}

	if ( ! empty( $args['unique'] ) && digages_payment_timeline_has_event( $order_id, $event_type ) ) {
		return 0;
	}
	$dedupe_seconds = absint( $args['dedupe_seconds'] );
	if ( $dedupe_seconds ) {
		$cutoff = date_i18n( 'Y-m-d H:i:s', current_time( 'timestamp' ) - $dedupe_seconds );
		$recent = $wpdb->get_var(
			$wpdb->prepare(
				'SELECT id FROM ' . digages_payment_timeline_table() . ' WHERE order_id = %d AND event_type = %s AND created_at >= %s ORDER BY id DESC LIMIT 1',
				$order_id,
				$event_type,
				$cutoff
			)
		);
		if ( $recent ) {
			return 0;
		}
	}

	$created_at = current_time( 'mysql' );
	$candidate  = sanitize_text_field( (string) $args['created_at'] );
	$parsed     = $candidate ? DateTime::createFromFormat( 'Y-m-d H:i:s', $candidate ) : false;
	if ( $parsed && $parsed->format( 'Y-m-d H:i:s' ) === $candidate ) {
		$created_at = $candidate;
	}
	$data = digages_payment_timeline_sanitize_data( is_array( $args['data'] ) ? $args['data'] : array() );
	$json = $data ? wp_json_encode( $data ) : null;
	if ( $json && strlen( $json ) > 16000 ) {
		$json = wp_json_encode( array( 'truncated' => true ) );
	}

	$inserted = $wpdb->insert(
		digages_payment_timeline_table(),
		array(
			'order_id'   => $order_id,
			'event_type' => $event_type,
			'actor_type' => $actor_type,
			'actor_id'   => $actor_id,
			'source'     => sanitize_key( $args['source'] ),
			'event_data' => $json,
			'created_at' => $created_at,
		),
		array( '%d', '%s', '%s', '%d', '%s', '%s', '%s' )
	);
	if ( false === $inserted ) {
		return new WP_Error( 'timeline_db_error', __( 'The payment event could not be recorded.', 'direct-payments-for-woocommerce' ) );
	}

	$event_id = (int) $wpdb->insert_id;
	do_action( 'digages_payment_timeline_event_added', $event_id, $order_id, $event_type, $args );
	return $event_id;
}

/** Fetch an order timeline in chronological order. */
function digages_get_payment_timeline_events( $order_id ) {
	global $wpdb;
	digages_payment_timeline_maybe_install();
	return $wpdb->get_results(
		$wpdb->prepare(
			'SELECT * FROM ' . digages_payment_timeline_table() . ' WHERE order_id = %d ORDER BY created_at ASC, id ASC',
			absint( $order_id )
		)
	);
}

/** Add a useful baseline for orders created before this feature was installed. */
function digages_payment_timeline_ensure_baseline( $order ) {
	if ( ! digages_payment_timeline_enabled() || ! $order || 'digages_direct_payments' !== $order->get_payment_method() ) {
		return array();
	}
	$events   = digages_get_payment_timeline_events( $order->get_id() );
	$types    = wp_list_pluck( $events, 'event_type' );
	$changed  = false;
	$created  = $order->get_date_created();
	$modified = $order->get_date_modified();
	$fallback = $modified ? $modified->date( 'Y-m-d H:i:s' ) : current_time( 'mysql' );
	if ( ! in_array( 'order_created', $types, true ) ) {
		digages_add_payment_timeline_event( $order->get_id(), 'order_created', array( 'actor' => 'system', 'source' => 'backfill', 'unique' => true, 'created_at' => $created ? $created->date( 'Y-m-d H:i:s' ) : $fallback, 'data' => array( 'amount' => $order->get_total(), 'currency' => $order->get_currency(), 'method' => $order->get_payment_method_title() ) ) );
		$changed = true;
	}

	$reference = (string) $order->get_meta( '_digages_transaction_reference', true );
	$proof     = (string) $order->get_meta( '_screenshot_file', true );
	$proof_at  = (string) $order->get_meta( '_digages_payment_proof_updated_at', true );
	$ref_at    = (string) $order->get_meta( '_digages_payment_reference_updated_at', true );
	if ( $reference && ! in_array( 'reference_submitted', $types, true ) ) {
		digages_add_payment_timeline_event( $order->get_id(), 'reference_submitted', array( 'actor' => 'customer', 'source' => 'backfill', 'unique' => true, 'created_at' => $ref_at ? $ref_at : $fallback, 'data' => array( 'reference' => $reference ) ) );
		$changed = true;
	}
	if ( $proof && ! in_array( 'proof_uploaded', $types, true ) ) {
		digages_add_payment_timeline_event( $order->get_id(), 'proof_uploaded', array( 'actor' => 'customer', 'source' => 'backfill', 'unique' => true, 'created_at' => $proof_at ? $proof_at : $fallback, 'data' => array( 'file_name' => wp_basename( wp_parse_url( $proof, PHP_URL_PATH ) ) ) ) );
		$changed = true;
	}

	$confirmed = function_exists( 'digages_payment_center_confirmed_statuses' ) ? digages_payment_center_confirmed_statuses() : array( 'processing', 'completed' );
	if ( in_array( $order->get_status(), $confirmed, true ) && ! in_array( 'payment_confirmed', $types, true ) ) {
		digages_add_payment_timeline_event( $order->get_id(), 'payment_confirmed', array( 'actor' => 'system', 'source' => 'backfill', 'unique' => true, 'created_at' => $fallback, 'data' => array( 'new_status' => $order->get_status() ) ) );
		$changed = true;
	} elseif ( in_array( $order->get_status(), array( 'cancelled', 'failed' ), true ) && ! in_array( 'payment_rejected', $types, true ) ) {
		digages_add_payment_timeline_event( $order->get_id(), 'payment_rejected', array( 'actor' => 'system', 'source' => 'backfill', 'unique' => true, 'created_at' => $fallback, 'data' => array( 'new_status' => $order->get_status() ) ) );
		$changed = true;
	} elseif ( ( $reference || $proof ) && ! in_array( 'awaiting_verification', $types, true ) ) {
		digages_add_payment_timeline_event( $order->get_id(), 'awaiting_verification', array( 'actor' => 'system', 'source' => 'backfill', 'unique' => true, 'created_at' => $fallback ) );
		$changed = true;
	}

	return $changed ? digages_get_payment_timeline_events( $order->get_id() ) : $events;
}

/** Capture new Direct Payments orders. */
function digages_payment_timeline_capture_order_created( $order ) {
	if ( is_numeric( $order ) ) {
		$order = wc_get_order( $order );
	}
	if ( $order instanceof WC_Order && 'digages_direct_payments' === $order->get_payment_method() ) {
		$created = $order->get_date_created();
		digages_add_payment_timeline_event( $order->get_id(), 'order_created', array( 'actor' => 'system', 'source' => 'checkout', 'unique' => true, 'created_at' => $created ? $created->date( 'Y-m-d H:i:s' ) : current_time( 'mysql' ), 'data' => array( 'amount' => $order->get_total(), 'currency' => $order->get_currency(), 'method' => $order->get_payment_method_title() ) ) );
	}
}
add_action( 'woocommerce_checkout_order_created', 'digages_payment_timeline_capture_order_created', 30 );
add_action( 'woocommerce_store_api_checkout_order_processed', 'digages_payment_timeline_capture_order_created', 30 );

/** Describe meaningful WooCommerce status transitions. */
function digages_payment_timeline_status_changed( $order_id, $from, $to, $order ) {
	if ( ! $order instanceof WC_Order || 'digages_direct_payments' !== $order->get_payment_method() ) {
		return;
	}
	$confirmed = function_exists( 'digages_payment_center_confirmed_statuses' ) ? digages_payment_center_confirmed_statuses() : array( 'processing', 'completed' );
	$submitted = function_exists( 'digages_payment_center_submitted_status' ) ? digages_payment_center_submitted_status() : 'on-hold';
	$actor     = current_user_can( 'manage_woocommerce' ) ? 'merchant' : 'system';
	$data      = array( 'previous_status' => sanitize_key( $from ), 'new_status' => sanitize_key( $to ) );

	if ( $to === $submitted ) {
		$actor = current_user_can( 'manage_woocommerce' ) ? 'merchant' : 'customer';
		digages_add_payment_timeline_event( $order_id, 'payment_marked_sent', array( 'actor' => $actor, 'source' => 'order_status', 'unique' => true ) );
		digages_add_payment_timeline_event( $order_id, 'awaiting_verification', array( 'actor' => 'system', 'source' => 'order_status', 'data' => $data, 'dedupe_seconds' => 300 ) );
	} elseif ( in_array( $to, $confirmed, true ) ) {
		digages_add_payment_timeline_event( $order_id, 'payment_confirmed', array( 'actor' => $actor, 'source' => 'order_status', 'data' => $data ) );
	} elseif ( 'abandoned' === $to || ( isset( $GLOBALS['digages_payment_timeline_expiring_order_id'] ) && absint( $GLOBALS['digages_payment_timeline_expiring_order_id'] ) === absint( $order_id ) ) ) {
		digages_add_payment_timeline_event( $order_id, 'payment_expired', array( 'actor' => 'system', 'source' => 'workflow', 'data' => $data, 'dedupe_seconds' => 300 ) );
	} elseif ( in_array( $to, array( 'cancelled', 'failed' ), true ) ) {
		digages_add_payment_timeline_event( $order_id, 'payment_rejected', array( 'actor' => $actor, 'source' => 'order_status', 'data' => $data ) );
	} elseif ( ! ( 'checkout-draft' === $from && 'pending' === $to ) ) {
		digages_add_payment_timeline_event( $order_id, 'order_status_changed', array( 'actor' => $actor, 'source' => 'order_status', 'data' => $data ) );
	}
}
add_action( 'woocommerce_order_status_changed', 'digages_payment_timeline_status_changed', 20, 4 );

/** Validate customer or guest access to browser-generated informational events. */
function digages_payment_timeline_can_access_order( $order, $order_key = '' ) {
	if ( ! $order || 'digages_direct_payments' !== $order->get_payment_method() ) {
		return false;
	}
	if ( current_user_can( 'manage_woocommerce' ) ) {
		return true;
	}
	if ( get_current_user_id() && (int) $order->get_customer_id() === get_current_user_id() ) {
		return true;
	}
	return $order_key && $order->get_order_key() && hash_equals( $order->get_order_key(), $order_key );
}

/** AJAX endpoint for informational browser events only. */
function digages_payment_timeline_ajax_record_event() {
	check_ajax_referer( 'digages_payment_timeline', 'nonce' );
	$order_id   = isset( $_POST['order_id'] ) ? absint( $_POST['order_id'] ) : 0;
	$event_type = isset( $_POST['event_type'] ) ? sanitize_key( wp_unslash( $_POST['event_type'] ) ) : '';
	$order_key  = isset( $_POST['order_key'] ) ? wc_clean( wp_unslash( $_POST['order_key'] ) ) : '';
	$order      = wc_get_order( $order_id );
	$allowed    = array( 'payment_details_viewed', 'account_number_copied', 'qr_code_viewed' );
	if ( ! in_array( $event_type, $allowed, true ) || ! digages_payment_timeline_can_access_order( $order, $order_key ) ) {
		wp_send_json_error( array( 'message' => __( 'The payment event could not be verified.', 'direct-payments-for-woocommerce' ) ), 403 );
	}
	$dedupe = 'payment_details_viewed' === $event_type ? 30 * MINUTE_IN_SECONDS : 5 * MINUTE_IN_SECONDS;
	$result = digages_add_payment_timeline_event( $order_id, $event_type, array( 'actor' => 'customer', 'source' => 'browser', 'dedupe_seconds' => $dedupe ) );
	if ( is_wp_error( $result ) ) {
		wp_send_json_error( array( 'message' => $result->get_error_message() ), 400 );
	}
	wp_send_json_success( array( 'event_id' => (int) $result ) );
}
add_action( 'wp_ajax_digages_record_payment_timeline_event', 'digages_payment_timeline_ajax_record_event' );
add_action( 'wp_ajax_nopriv_digages_record_payment_timeline_event', 'digages_payment_timeline_ajax_record_event' );

/** Return a safe, context-aware label and description for an event. */
function digages_payment_timeline_event_view( $event, $order, $admin = false ) {
	$data = json_decode( (string) $event->event_data, true );
	$data = is_array( $data ) ? $data : array();
	$map  = array(
		'order_created'               => array( __( 'Order #%s created', 'direct-payments-for-woocommerce' ), 'check' ),
		'payment_details_viewed'      => array( __( 'Payment instructions viewed', 'direct-payments-for-woocommerce' ), 'view' ),
		'account_number_copied'       => array( __( 'Account number copied', 'direct-payments-for-woocommerce' ), 'copy' ),
		'qr_code_viewed'              => array( __( 'Payment QR code viewed', 'direct-payments-for-woocommerce' ), 'qr' ),
		'payment_marked_sent'         => array( __( 'Customer marked payment as sent', 'direct-payments-for-woocommerce' ), 'sent' ),
		'reference_submitted'         => array( __( 'Transaction reference submitted', 'direct-payments-for-woocommerce' ), 'upload' ),
		'proof_uploaded'              => array( __( 'Payment evidence submitted', 'direct-payments-for-woocommerce' ), 'upload' ),
		'payment_updated'             => array( __( 'Payment information updated', 'direct-payments-for-woocommerce' ), 'update' ),
		'awaiting_verification'       => array( __( 'Awaiting merchant verification', 'direct-payments-for-woocommerce' ), 'wait' ),
		'payment_review_started'      => array( __( 'Payment reviewed', 'direct-payments-for-woocommerce' ), 'review' ),
		'payment_confirmed'           => array( __( 'Payment confirmed', 'direct-payments-for-woocommerce' ), 'check' ),
		'payment_rejected'            => array( __( 'Payment needs attention', 'direct-payments-for-woocommerce' ), 'reject' ),
		'payment_reminder_sent'       => array( __( 'Payment reminder sent', 'direct-payments-for-woocommerce' ), 'reminder' ),
		'payment_expired'             => array( __( 'Payment expired', 'direct-payments-for-woocommerce' ), 'reject' ),
		'order_status_changed'        => array( __( 'Order status updated', 'direct-payments-for-woocommerce' ), 'update' ),
		'refund_requested'            => array( __( 'Refund requested', 'direct-payments-for-woocommerce' ), 'refund' ),
		'refund_review_started'       => array( __( 'Refund review started', 'direct-payments-for-woocommerce' ), 'review' ),
		'refund_approved'             => array( __( 'Refund approved', 'direct-payments-for-woocommerce' ), 'check' ),
		'refund_rejected'             => array( __( 'Refund rejected', 'direct-payments-for-woocommerce' ), 'reject' ),
		'refund_processing'           => array( __( 'Refund processing', 'direct-payments-for-woocommerce' ), 'wait' ),
		'refund_completed'            => array( __( 'Refund sent', 'direct-payments-for-woocommerce' ), 'refund' ),
	);
	$view  = isset( $map[ $event->event_type ] ) ? $map[ $event->event_type ] : array( ucwords( str_replace( '_', ' ', $event->event_type ) ), 'update' );
	$title = 'order_created' === $event->event_type ? sprintf( $view[0], $order->get_order_number() ) : $view[0];
	$detail = '';

	switch ( $event->event_type ) {
		case 'order_created':
			$method = ! empty( $data['method'] ) ? $data['method'] : $order->get_payment_method_title();
			$amount = isset( $data['amount'] ) ? wp_strip_all_tags( wc_price( $data['amount'], array( 'currency' => isset( $data['currency'] ) ? $data['currency'] : $order->get_currency() ) ) ) : wp_strip_all_tags( $order->get_formatted_order_total() );
			$detail = sprintf( '%1$s - %2$s', $method, $amount );
			break;
		case 'payment_details_viewed':
			$detail = __( 'Customer opened the payment details.', 'direct-payments-for-woocommerce' );
			break;
		case 'account_number_copied':
			$detail = __( 'Customer copied a payment destination.', 'direct-payments-for-woocommerce' );
			break;
		case 'payment_marked_sent':
			$detail = __( 'Customer reported that the transfer was completed.', 'direct-payments-for-woocommerce' );
			break;
		case 'reference_submitted':
			$detail = ! empty( $data['reference'] ) ? sprintf( __( 'Reference %s', 'direct-payments-for-woocommerce' ), $data['reference'] ) : __( 'A transfer reference was provided.', 'direct-payments-for-woocommerce' );
			break;
		case 'proof_uploaded':
			$detail = ! empty( $data['file_name'] ) ? sprintf( __( '%s uploaded', 'direct-payments-for-woocommerce' ), $data['file_name'] ) : __( 'Payment proof was uploaded.', 'direct-payments-for-woocommerce' );
			break;
		case 'payment_updated':
			$detail = ! empty( $data['field'] ) ? sprintf( __( '%s was replaced.', 'direct-payments-for-woocommerce' ), ucfirst( str_replace( '_', ' ', $data['field'] ) ) ) : __( 'Submitted payment details were updated.', 'direct-payments-for-woocommerce' );
			break;
		case 'awaiting_verification':
			$detail = __( 'Payment moved into the review queue.', 'direct-payments-for-woocommerce' );
			break;
		case 'payment_review_started':
			$detail = __( 'The store opened this payment for review.', 'direct-payments-for-woocommerce' );
			break;
		case 'payment_confirmed':
			$detail = ! empty( $data['new_status'] ) ? sprintf( __( 'Order moved to %s.', 'direct-payments-for-woocommerce' ), wc_get_order_status_name( $data['new_status'] ) ) : __( 'The store verified the payment.', 'direct-payments-for-woocommerce' );
			break;
		case 'payment_rejected':
			$detail = ! empty( $data['reason'] ) ? $data['reason'] : __( 'The payment was cancelled or could not be verified.', 'direct-payments-for-woocommerce' );
			break;
		case 'payment_reminder_sent':
			$detail = __( 'An automatic payment reminder was sent to the customer.', 'direct-payments-for-woocommerce' );
			break;
		case 'payment_expired':
			$detail = __( 'The configured payment time limit was reached.', 'direct-payments-for-woocommerce' );
			break;
		case 'order_status_changed':
			$detail = sprintf( __( '%1$s to %2$s', 'direct-payments-for-woocommerce' ), wc_get_order_status_name( isset( $data['previous_status'] ) ? $data['previous_status'] : '' ), wc_get_order_status_name( isset( $data['new_status'] ) ? $data['new_status'] : '' ) );
			break;
		case 'refund_requested':
		case 'refund_review_started':
		case 'refund_approved':
		case 'refund_rejected':
		case 'refund_processing':
		case 'refund_completed':
			$detail = ! empty( $data['amount'] ) ? wp_strip_all_tags( wc_price( $data['amount'], array( 'currency' => isset( $data['currency'] ) ? $data['currency'] : $order->get_currency() ) ) ) : '';
			if ( 'refund_completed' === $event->event_type && ! empty( $data['reference'] ) ) {
				$detail .= ( $detail ? ' - ' : '' ) . sprintf( __( 'Reference %s', 'direct-payments-for-woocommerce' ), $data['reference'] );
			}
			break;
	}

	$actor = ucfirst( $event->actor_type );
	if ( $admin && $event->actor_id ) {
		$user = get_userdata( $event->actor_id );
		if ( $user ) {
			$actor = $user->display_name;
		}
	}
	return array( 'title' => $title, 'detail' => $detail, 'icon' => $view[1], 'actor' => $actor );
}

/** Render the customer or merchant timeline. */
function digages_render_payment_timeline( $order, $context = 'customer', $echo = true ) {
	if ( ! digages_payment_timeline_enabled() ) {
		return '';
	}
	if ( ! $order instanceof WC_Order ) {
		$order = wc_get_order( absint( $order ) );
	}
	if ( ! $order || 'digages_direct_payments' !== $order->get_payment_method() ) {
		return '';
	}
	$events = digages_payment_timeline_ensure_baseline( $order );
	$admin  = 'admin' === $context;
	ob_start();
	?>
	<section class="digages-payment-timeline digages-payment-timeline--<?php echo $admin ? 'admin' : 'customer'; ?>" aria-label="<?php esc_attr_e( 'Payment timeline', 'direct-payments-for-woocommerce' ); ?>">
		<div class="digages-payment-timeline__head"><div><h3><?php esc_html_e( 'Payment Timeline', 'direct-payments-for-woocommerce' ); ?></h3><p><?php esc_html_e( 'A visual timeline of everything that happened during payment.', 'direct-payments-for-woocommerce' ); ?></p></div></div>
		<?php if ( $admin ) : ?>
		<div class="digages-payment-timeline__filters" role="group" aria-label="<?php esc_attr_e( 'Filter payment events', 'direct-payments-for-woocommerce' ); ?>">
			<button type="button" class="is-active" data-timeline-filter="all" aria-pressed="true"><?php esc_html_e( 'All events', 'direct-payments-for-woocommerce' ); ?></button>
			<button type="button" data-timeline-filter="customer" aria-pressed="false"><?php esc_html_e( 'Customer', 'direct-payments-for-woocommerce' ); ?></button>
			<button type="button" data-timeline-filter="merchant" aria-pressed="false"><?php esc_html_e( 'Merchant', 'direct-payments-for-woocommerce' ); ?></button>
			<button type="button" data-timeline-filter="system" aria-pressed="false"><?php esc_html_e( 'System', 'direct-payments-for-woocommerce' ); ?></button>
		</div>
		<?php endif; ?>
		<div class="digages-payment-timeline__events">
		<?php foreach ( $events as $event ) : $view = digages_payment_timeline_event_view( $event, $order, $admin ); ?>
			<article class="digages-payment-timeline__event is-<?php echo esc_attr( $view['icon'] ); ?>" data-timeline-actor="<?php echo esc_attr( $event->actor_type ); ?>">
				<span class="digages-payment-timeline__icon" aria-hidden="true"></span>
				<div><strong><?php echo esc_html( $view['title'] ); ?></strong><p><time datetime="<?php echo esc_attr( mysql2date( DATE_W3C, $event->created_at ) ); ?>"><?php echo esc_html( mysql2date( get_option( 'date_format' ) . ' - ' . get_option( 'time_format' ), $event->created_at ) ); ?></time><?php if ( $view['detail'] ) : ?> - <?php echo esc_html( $view['detail'] ); ?><?php endif; ?></p><?php if ( $admin ) : ?><small><?php echo esc_html( sprintf( __( '%1$s - %2$s', 'direct-payments-for-woocommerce' ), $view['actor'], ucfirst( $event->source ) ) ); ?></small><?php endif; ?></div>
			</article>
		<?php endforeach; ?>
			<p class="digages-payment-timeline__empty" hidden><?php esc_html_e( 'No events match this filter.', 'direct-payments-for-woocommerce' ); ?></p>
		</div>
	</section>
	<?php
	$html = ob_get_clean();
	if ( $echo ) {
		// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- every dynamic value is escaped while building the markup.
		echo $html;
	}
	return $html;
}

/** Record a deduplicated merchant review and return admin timeline markup. */
function digages_payment_timeline_admin_html( $order ) {
	digages_add_payment_timeline_event( $order->get_id(), 'payment_review_started', array( 'actor' => 'merchant', 'user_id' => get_current_user_id(), 'source' => 'admin', 'dedupe_seconds' => 30 * MINUTE_IN_SECONDS ) );
	return digages_render_payment_timeline( $order, 'admin', false );
}

/** Load the isolated timeline styles in the Direct Payments admin. */
function digages_payment_timeline_admin_assets() {
	if ( ! digages_payment_timeline_enabled() ) {
		return;
	}
	// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only screen routing.
	$page = isset( $_GET['page'] ) ? sanitize_key( wp_unslash( $_GET['page'] ) ) : '';
	if ( 'digages-direct-payments' !== $page ) {
		return;
	}
	$file = dirname( __DIR__ ) . '/assets/css/payment-timeline.css';
	wp_enqueue_style( 'digages-payment-timeline', plugins_url( 'assets/css/payment-timeline.css', dirname( __DIR__ ) . '/digages.php' ), array(), digages_woodp_asset_version( $file ) );
}
add_action( 'admin_enqueue_scripts', 'digages_payment_timeline_admin_assets', 30 );
}
