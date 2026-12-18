<?php
/**
 * Refund storage and workflow services.
 *
 * @package Direct_Payments_For_WooCommerce
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Return the workflow table name.
 *
 * @return string
 */
function digages_refunds_table() {
	global $wpdb;
	return $wpdb->prefix . 'digages_direct_refunds';
}

/**
 * Return the timeline table name.
 *
 * @return string
 */
function digages_refund_events_table() {
	global $wpdb;
	return $wpdb->prefix . 'digages_direct_refund_events';
}


/** Keep refund workflow capabilities present even when the schema is already current. */
function digages_refunds_assign_capabilities() {
    $all_caps = array(
        'digages_view_refunds',
        'digages_create_refunds',
        'digages_manage_refunds',
        'digages_approve_refunds',
        'digages_send_refunds',
        'digages_view_refund_account_details',
    );
    $admin = get_role( 'administrator' );
    if ( $admin ) {
        foreach ( $all_caps as $cap ) {
            $admin->add_cap( $cap );
        }
    }
    $manager = get_role( 'shop_manager' );
    if ( $manager ) {
        foreach ( array_diff( $all_caps, array( 'digages_approve_refunds' ) ) as $cap ) {
            $manager->add_cap( $cap );
        }
    }
}

/**
 * Create or update the refund tables and capabilities.
 */
function digages_refunds_install() {
	global $wpdb;

	require_once ABSPATH . 'wp-admin/includes/upgrade.php';
	$charset = $wpdb->get_charset_collate();
	$table   = digages_refunds_table();
	$events  = digages_refund_events_table();

	dbDelta(
		"CREATE TABLE {$table} (
			id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			order_id bigint(20) unsigned NOT NULL,
			wc_refund_id bigint(20) unsigned NOT NULL DEFAULT 0,
			customer_id bigint(20) unsigned NOT NULL DEFAULT 0,
			amount decimal(26,8) NOT NULL DEFAULT 0,
			currency varchar(12) NOT NULL DEFAULT '',
			refund_type varchar(20) NOT NULL DEFAULT 'partial',
			reason text NULL,
			destination_method varchar(60) NOT NULL DEFAULT '',
			destination_data longtext NULL,
			status varchar(30) NOT NULL DEFAULT 'requested',
			reference varchar(190) NOT NULL DEFAULT '',
			proof_attachment_id bigint(20) unsigned NOT NULL DEFAULT 0,
			restock_items tinyint(1) unsigned NOT NULL DEFAULT 0,
			assignee_id bigint(20) unsigned NOT NULL DEFAULT 0,
			requested_by bigint(20) unsigned NOT NULL DEFAULT 0,
			approved_by bigint(20) unsigned NOT NULL DEFAULT 0,
			sent_by bigint(20) unsigned NOT NULL DEFAULT 0,
			created_at datetime NOT NULL,
			updated_at datetime NOT NULL,
			approved_at datetime NULL,
			sent_at datetime NULL,
			PRIMARY KEY  (id),
			KEY order_id (order_id),
			KEY customer_id (customer_id),
			KEY status (status),
			KEY created_at (created_at)
		) ENGINE=InnoDB {$charset};"
	);

	dbDelta(
		"CREATE TABLE {$events} (
			id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			refund_id bigint(20) unsigned NOT NULL,
			event_type varchar(40) NOT NULL DEFAULT 'note',
			actor_id bigint(20) unsigned NOT NULL DEFAULT 0,
			visibility varchar(20) NOT NULL DEFAULT 'staff',
			message text NULL,
			created_at datetime NOT NULL,
			PRIMARY KEY  (id),
			KEY refund_id (refund_id),
			KEY visibility (visibility),
			KEY created_at (created_at)
		) ENGINE=InnoDB {$charset};"
	);

	// dbDelta does not reliably convert an existing table's storage engine.
	foreach ( array( $table, $events ) as $workflow_table ) {
		$table_status = $wpdb->get_row( $wpdb->prepare( 'SHOW TABLE STATUS LIKE %s', $workflow_table ) );
		if ( $table_status && 'InnoDB' !== $table_status->Engine ) {
			$wpdb->query( "ALTER TABLE `{$workflow_table}` ENGINE=InnoDB" );
		}
	}

	digages_refunds_assign_capabilities();

	update_option( 'digages_refunds_db_version', DIGAGES_REFUNDS_VERSION, false );
}

/**
 * Run schema upgrades lazily for existing installations.
 */
function digages_refunds_maybe_install() {
	if ( DIGAGES_REFUNDS_VERSION !== get_option( 'digages_refunds_db_version' ) ) {
		digages_refunds_install();
		return;
	}
	digages_refunds_assign_capabilities();
}

/**
 * Capability helper with backwards-compatible WooCommerce access.
 *
 * @param string $cap Capability.
 * @return bool
 */
function digages_refunds_user_can( $cap ) {
	if ( current_user_can( $cap ) ) {
		return true;
	}
	$refund_caps = array( 'digages_view_refunds', 'digages_create_refunds', 'digages_manage_refunds', 'digages_approve_refunds', 'digages_send_refunds', 'digages_view_refund_account_details' );
	return in_array( $cap, $refund_caps, true ) && ( current_user_can( 'manage_woocommerce' ) || current_user_can( 'manage_options' ) );
}

/**
 * Encrypt sensitive destination details.
 *
 * @param array $data Destination data.
 * @return string
 */
function digages_refunds_encrypt( $data ) {
	$plain = wp_json_encode( $data );
	$key   = hash( 'sha256', wp_salt( 'auth' ), true );

	if ( function_exists( 'sodium_crypto_secretbox' ) ) {
		$nonce  = random_bytes( SODIUM_CRYPTO_SECRETBOX_NONCEBYTES );
		$cipher = sodium_crypto_secretbox( $plain, $nonce, $key );
		return 'sodium:' . base64_encode( $nonce . $cipher );
	}

	if ( function_exists( 'openssl_encrypt' ) ) {
		$iv     = random_bytes( 12 );
		$tag    = '';
		$cipher = openssl_encrypt( $plain, 'aes-256-gcm', $key, OPENSSL_RAW_DATA, $iv, $tag );
		return 'openssl:' . base64_encode( $iv . $tag . $cipher );
	}

	return 'encoded:' . base64_encode( $plain );
}

/**
 * Decrypt destination details.
 *
 * @param string $payload Stored payload.
 * @return array
 */
function digages_refunds_decrypt( $payload ) {
	if ( ! $payload || false === strpos( $payload, ':' ) ) {
		return array();
	}

	list( $driver, $encoded ) = explode( ':', $payload, 2 );
	$raw = base64_decode( $encoded, true );
	$key = hash( 'sha256', wp_salt( 'auth' ), true );
	if ( false === $raw ) {
		return array();
	}

	if ( 'sodium' === $driver && function_exists( 'sodium_crypto_secretbox_open' ) ) {
		$nonce = substr( $raw, 0, SODIUM_CRYPTO_SECRETBOX_NONCEBYTES );
		$plain = sodium_crypto_secretbox_open( substr( $raw, SODIUM_CRYPTO_SECRETBOX_NONCEBYTES ), $nonce, $key );
	} elseif ( 'openssl' === $driver && function_exists( 'openssl_decrypt' ) ) {
		$iv     = substr( $raw, 0, 12 );
		$tag    = substr( $raw, 12, 16 );
		$plain  = openssl_decrypt( substr( $raw, 28 ), 'aes-256-gcm', $key, OPENSSL_RAW_DATA, $iv, $tag );
	} elseif ( 'encoded' === $driver ) {
		$plain = $raw;
	} else {
		return array();
	}

	$data = json_decode( $plain, true );
	return is_array( $data ) ? $data : array();
}

/**
 * Mask a sensitive account identifier.
 *
 * @param string $value Raw value.
 * @return string
 */
function digages_refunds_mask_value( $value ) {
	$value = trim( (string) $value );
	if ( '' === $value ) {
		return __( 'Not provided', 'direct-payments-for-woocommerce' );
	}
	$tail = function_exists( 'mb_substr' ) ? mb_substr( $value, -4 ) : substr( $value, -4 );
	return '•••• •••• ' . $tail;
}

/**
 * Read one request.
 *
 * @param int $refund_id Refund workflow ID.
 * @return object|null
 */
function digages_refunds_get( $refund_id ) {
	global $wpdb;
	return $wpdb->get_row( $wpdb->prepare( 'SELECT * FROM ' . digages_refunds_table() . ' WHERE id = %d', absint( $refund_id ) ) );
}

/**
 * Append an audit/timeline event.
 *
 * @param int    $refund_id Refund ID.
 * @param string $type Event type.
 * @param string $message Message.
 * @param string $visibility customer or staff.
 * @param int    $actor_id Actor user ID.
 */
function digages_refunds_add_event( $refund_id, $type, $message, $visibility = 'staff', $actor_id = 0 ) {
	global $wpdb;
	$wpdb->insert(
		digages_refund_events_table(),
		array(
			'refund_id' => absint( $refund_id ),
			'event_type' => sanitize_key( $type ),
			'actor_id' => $actor_id ? absint( $actor_id ) : get_current_user_id(),
			'visibility' => 'customer' === $visibility ? 'customer' : 'staff',
			'message' => sanitize_textarea_field( $message ),
			'created_at' => current_time( 'mysql' ),
		),
		array( '%d', '%s', '%d', '%s', '%s', '%s' )
	);
}

/**
 * Get a refund timeline.
 *
 * @param int  $refund_id Refund ID.
 * @param bool $customer_only Restrict to customer-visible events.
 * @return array
 */
function digages_refunds_get_events( $refund_id, $customer_only = false ) {
	global $wpdb;
	$sql = 'SELECT * FROM ' . digages_refund_events_table() . ' WHERE refund_id = %d';
	if ( $customer_only ) {
		$sql .= " AND visibility = 'customer'";
	}
	$sql .= ' ORDER BY created_at ASC, id ASC';
	return $wpdb->get_results( $wpdb->prepare( $sql, absint( $refund_id ) ) );
}

/**
 * Human label for a workflow status.
 *
 * @param string $status Status slug.
 * @return string
 */
function digages_refunds_status_label( $status ) {
	$labels = array(
		'requested' => __( 'Awaiting review', 'direct-payments-for-woocommerce' ),
		'under_review' => __( 'Under review', 'direct-payments-for-woocommerce' ),
		'approved' => __( 'Approved, not sent', 'direct-payments-for-woocommerce' ),
		'processing' => __( 'Processing', 'direct-payments-for-woocommerce' ),
		'sent' => __( 'Refund sent', 'direct-payments-for-woocommerce' ),
		'rejected' => __( 'Rejected', 'direct-payments-for-woocommerce' ),
		'failed' => __( 'Failed', 'direct-payments-for-woocommerce' ),
		'cancelled' => __( 'Cancelled', 'direct-payments-for-woocommerce' ),
	);
	return isset( $labels[ $status ] ) ? $labels[ $status ] : ucwords( str_replace( '_', ' ', $status ) );
}

/**
 * Amount still available after WooCommerce refunds and open workflow requests.
 *
 * @param WC_Order $order Order.
 * @param int      $exclude_id Optional request being edited.
 * @return float
 */
function digages_refunds_available_amount( $order, $exclude_id = 0 ) {
	global $wpdb;
	$remaining = (float) $order->get_remaining_refund_amount();
	$statuses  = array( 'requested', 'under_review', 'approved', 'processing', 'failed' );
	$marks     = implode( ',', array_fill( 0, count( $statuses ), '%s' ) );
	$args      = array_merge( array( $order->get_id() ), $statuses, array( absint( $exclude_id ) ) );
	$sql       = "SELECT COALESCE(SUM(amount),0) FROM " . digages_refunds_table() . " WHERE order_id = %d AND status IN ({$marks}) AND id != %d";
	$reserved  = (float) $wpdb->get_var( $wpdb->prepare( $sql, $args ) );
	return max( 0, $remaining - $reserved );
}

/**
 * Create a refund workflow request.
 *
 * @param array $args Request values.
 * @return int|WP_Error
 */
function digages_refunds_create( $args ) {
	global $wpdb;
	$order = wc_get_order( isset( $args['order_id'] ) ? absint( $args['order_id'] ) : 0 );
	if ( ! $order || 'digages_direct_payments' !== $order->get_payment_method() ) {
		return new WP_Error( 'invalid_order', __( 'Select a valid Direct Payments order.', 'direct-payments-for-woocommerce' ) );
	}

	$amount    = (float) wc_format_decimal( isset( $args['amount'] ) ? $args['amount'] : 0 );
	$available = digages_refunds_available_amount( $order );
	if ( $amount <= 0 || $amount > $available + 0.000001 ) {
		return new WP_Error( 'invalid_amount', sprintf( __( 'The refund amount must not exceed %s.', 'direct-payments-for-woocommerce' ), wp_strip_all_tags( wc_price( $available, array( 'currency' => $order->get_currency() ) ) ) ) );
	}

	$destination = isset( $args['destination'] ) && is_array( $args['destination'] ) ? $args['destination'] : array();
	$destination = array_map( 'sanitize_text_field', $destination );
	$now         = current_time( 'mysql' );
	$type        = abs( $amount - $available ) < 0.000001 ? 'full' : 'partial';
	$inserted    = $wpdb->insert(
		digages_refunds_table(),
		array(
			'order_id' => $order->get_id(),
			'customer_id' => $order->get_customer_id(),
			'amount' => wc_format_decimal( $amount, wc_get_price_decimals() ),
			'currency' => $order->get_currency(),
			'refund_type' => $type,
			'reason' => sanitize_textarea_field( isset( $args['reason'] ) ? $args['reason'] : '' ),
			'destination_method' => sanitize_text_field( isset( $args['destination_method'] ) ? $args['destination_method'] : '' ),
			'destination_data' => digages_refunds_encrypt( $destination ),
			'status' => 'requested',
			'assignee_id' => absint( isset( $args['assignee_id'] ) ? $args['assignee_id'] : 0 ),
			'requested_by' => absint( isset( $args['requested_by'] ) ? $args['requested_by'] : get_current_user_id() ),
			'created_at' => $now,
			'updated_at' => $now,
		),
		array( '%d', '%d', '%f', '%s', '%s', '%s', '%s', '%s', '%s', '%d', '%d', '%s', '%s' )
	);

	if ( ! $inserted ) {
		return new WP_Error( 'db_error', __( 'The refund request could not be created.', 'direct-payments-for-woocommerce' ) );
	}

	$refund_id = (int) $wpdb->insert_id;
	digages_refunds_add_event( $refund_id, 'requested', __( 'Refund requested', 'direct-payments-for-woocommerce' ), 'customer', isset( $args['requested_by'] ) ? absint( $args['requested_by'] ) : get_current_user_id() );
	$order->add_order_note( sprintf( 'Manual refund request RF-%1$04d created for %2$s.', $refund_id, wp_strip_all_tags( wc_price( $amount, array( 'currency' => $order->get_currency() ) ) ) ) );
	if ( function_exists( 'digages_add_payment_timeline_event' ) ) {
		$timeline_actor = current_user_can( 'manage_woocommerce' ) ? 'merchant' : 'customer';
		digages_add_payment_timeline_event( $order->get_id(), 'refund_requested', array( 'actor' => $timeline_actor, 'source' => 'refunds', 'data' => array( 'refund_id' => $refund_id, 'amount' => $amount, 'currency' => $order->get_currency() ) ) );
	}
	return $refund_id;
}

/**
 * Update workflow status and create a timeline entry.
 *
 * @param int    $refund_id Refund ID.
 * @param string $status New status.
 * @param string $message Timeline message.
 * @param string $visibility Event visibility.
 * @return bool|WP_Error
 */
function digages_refunds_set_status( $refund_id, $status, $message = '', $visibility = 'customer' ) {
	global $wpdb;
	$refund = digages_refunds_get( $refund_id );
	if ( ! $refund ) {
		return new WP_Error( 'not_found', __( 'Refund request not found.', 'direct-payments-for-woocommerce' ) );
	}

	$allowed = array(
		'requested' => array( 'under_review', 'approved', 'rejected', 'cancelled' ),
		'under_review' => array( 'approved', 'rejected', 'cancelled' ),
		'approved' => array( 'processing', 'sent', 'failed', 'under_review' ),
		'processing' => array( 'sent', 'failed', 'under_review' ),
		'failed' => array( 'processing', 'sent', 'under_review', 'cancelled' ),
	);
	if ( $status !== $refund->status && ( ! isset( $allowed[ $refund->status ] ) || ! in_array( $status, $allowed[ $refund->status ], true ) ) ) {
		return new WP_Error( 'invalid_transition', __( 'That refund status change is not allowed.', 'direct-payments-for-woocommerce' ) );
	}

	$data = array( 'status' => $status, 'updated_at' => current_time( 'mysql' ) );
	$formats = array( '%s', '%s' );
	if ( 'approved' === $status ) {
		$data['approved_by'] = get_current_user_id();
		$data['approved_at'] = current_time( 'mysql' );
		$formats[] = '%d';
		$formats[] = '%s';
	}
	$wpdb->update( digages_refunds_table(), $data, array( 'id' => absint( $refund_id ) ), $formats, array( '%d' ) );
	digages_refunds_add_event( $refund_id, $status, $message ? $message : digages_refunds_status_label( $status ), $visibility );
	if ( function_exists( 'digages_add_payment_timeline_event' ) ) {
		$event_map = array( 'under_review' => 'refund_review_started', 'approved' => 'refund_approved', 'rejected' => 'refund_rejected', 'processing' => 'refund_processing', 'sent' => 'refund_completed' );
		if ( isset( $event_map[ $status ] ) ) {
			digages_add_payment_timeline_event( $refund->order_id, $event_map[ $status ], array( 'actor' => 'merchant', 'source' => 'refunds', 'data' => array( 'refund_id' => $refund->id, 'amount' => $refund->amount, 'currency' => $refund->currency ) ) );
		}
	}
	return true;
}

/**
 * Store admin proof and return attachment ID.
 *
 * @param string $field File input field.
 * @param int    $refund_id Refund ID.
 * @return int|WP_Error
 */
function digages_refunds_upload_proof( $field, $refund_id ) {
	if ( empty( $_FILES[ $field ]['name'] ) ) {
		return new WP_Error( 'missing_proof', __( 'Upload the refund proof before marking it sent.', 'direct-payments-for-woocommerce' ) );
	}
	$file = $_FILES[ $field ];
	if ( UPLOAD_ERR_OK !== (int) $file['error'] || (int) $file['size'] > 10 * MB_IN_BYTES ) {
		return new WP_Error( 'invalid_proof', __( 'Upload a JPG, PNG, WebP, or PDF file no larger than 10 MB.', 'direct-payments-for-woocommerce' ) );
	}

	$allowed = array( 'jpg|jpeg|jpe' => 'image/jpeg', 'png' => 'image/png', 'webp' => 'image/webp', 'pdf' => 'application/pdf' );
	$checked = wp_check_filetype_and_ext( $file['tmp_name'], sanitize_file_name( $file['name'] ), $allowed );
	if ( empty( $checked['ext'] ) || empty( $checked['type'] ) ) {
		return new WP_Error( 'invalid_proof', __( 'The selected refund proof file type is not allowed.', 'direct-payments-for-woocommerce' ) );
	}

	require_once ABSPATH . 'wp-admin/includes/file.php';
	require_once ABSPATH . 'wp-admin/includes/image.php';
	require_once ABSPATH . 'wp-admin/includes/media.php';
	return media_handle_upload( $field, 0, array( 'post_title' => sprintf( 'Refund proof RF-%04d', absint( $refund_id ) ) ), array( 'test_form' => false, 'mimes' => $allowed ) );
}

/**
 * Finalize an externally sent refund and create the WC accounting record.
 *
 * @param int    $refund_id Refund ID.
 * @param string $reference External reference.
 * @param int    $proof_id Proof attachment.
 * @return bool|WP_Error
 */
function digages_refunds_mark_sent( $refund_id, $reference, $proof_id ) {
	global $wpdb;
	$lock_name = 'digages_refund_' . absint( $refund_id );
	$locked    = (int) $wpdb->get_var( $wpdb->prepare( 'SELECT GET_LOCK(%s, 5)', $lock_name ) );
	if ( 1 !== $locked ) {
		return new WP_Error( 'refund_busy', __( 'This refund is already being updated. Please try again.', 'direct-payments-for-woocommerce' ) );
	}

	try {
	$refund = digages_refunds_get( $refund_id );
	$order  = $refund ? wc_get_order( $refund->order_id ) : false;
	if ( ! $refund || ! $order ) {
		return new WP_Error( 'not_found', __( 'Refund request or order not found.', 'direct-payments-for-woocommerce' ) );
	}
	if ( ! in_array( $refund->status, array( 'approved', 'processing', 'failed' ), true ) ) {
		return new WP_Error( 'not_approved', __( 'Approve this refund before marking it sent.', 'direct-payments-for-woocommerce' ) );
	}
	if ( $refund->wc_refund_id ) {
		return true;
	}
	$reference = sanitize_text_field( $reference );
	if ( '' === $reference || ! $proof_id ) {
		return new WP_Error( 'missing_evidence', __( 'A refund reference and proof file are required.', 'direct-payments-for-woocommerce' ) );
	}
	if ( (float) $refund->amount > (float) $order->get_remaining_refund_amount() + 0.000001 ) {
		return new WP_Error( 'amount_changed', __( 'The order no longer has enough refundable balance.', 'direct-payments-for-woocommerce' ) );
	}

	$wc_refund = false;
	foreach ( $order->get_refunds() as $existing_refund ) {
		if ( absint( $existing_refund->get_meta( '_digages_refund_workflow_id', true ) ) === absint( $refund_id ) ) {
			$wc_refund = $existing_refund;
			break;
		}
	}
	if ( ! $wc_refund ) {
		$wc_refund = wc_create_refund(
			array(
				'order_id' => $order->get_id(),
				'amount' => $refund->amount,
				'reason' => $refund->reason,
				'refund_payment' => false,
				'restock_items' => (bool) $refund->restock_items,
			)
		);
		if ( is_wp_error( $wc_refund ) ) {
			return $wc_refund;
		}
		$wc_refund->update_meta_data( '_digages_refund_workflow_id', absint( $refund_id ) );
		$wc_refund->save();
	}

	$updated = $wpdb->update(
		digages_refunds_table(),
		array(
			'wc_refund_id' => $wc_refund->get_id(),
			'status' => 'sent',
			'reference' => $reference,
			'proof_attachment_id' => absint( $proof_id ),
			'sent_by' => get_current_user_id(),
			'sent_at' => current_time( 'mysql' ),
			'updated_at' => current_time( 'mysql' ),
		),
		array( 'id' => $refund->id, 'wc_refund_id' => 0 ),
		array( '%d', '%s', '%s', '%d', '%d', '%s', '%s' ),
		array( '%d', '%d' )
	);
	if ( false === $updated ) {
		return new WP_Error( 'db_error', __( 'The refund was created but its workflow record could not be updated.', 'direct-payments-for-woocommerce' ) );
	}

	digages_refunds_add_event( $refund_id, 'sent', sprintf( __( 'Refund sent. Reference: %s', 'direct-payments-for-woocommerce' ), $reference ), 'customer' );
	$order->add_order_note( sprintf( 'Manual refund RF-%1$04d sent. Reference: %2$s.', $refund_id, $reference ) );
	if ( function_exists( 'digages_add_payment_timeline_event' ) ) {
		digages_add_payment_timeline_event( $order->get_id(), 'refund_completed', array( 'actor' => 'merchant', 'source' => 'refunds', 'data' => array( 'refund_id' => $refund_id, 'amount' => $refund->amount, 'currency' => $refund->currency, 'reference' => $reference ) ) );
	}
	do_action( 'digages_refund_sent_notification', $refund_id );
	return true;
	} finally {
		$wpdb->get_var( $wpdb->prepare( 'SELECT RELEASE_LOCK(%s)', $lock_name ) );
	}
}
