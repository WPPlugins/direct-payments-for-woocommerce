<?php
/** Idempotent, serialized Direct Payments lifecycle updates. */
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/** Delete only the lock owned by this worker, including during stale takeover. */
function digages_woodp_release_workflow_lock( $resource, $token ) {
    global $wpdb;
    $key = 'digages_woodp_workflow_lock_' . $resource;
    $wpdb->delete( $wpdb->options, array( 'option_name' => $key, 'option_value' => $token ), array( '%s', '%s' ) );
    wp_cache_delete( $key, 'options' );
}

/** Claim a lock without allowing a concurrent insert to replace its owner. */
function digages_woodp_acquire_workflow_lock( $resource ) {
    global $wpdb;
    $key   = 'digages_woodp_workflow_lock_' . $resource;
    $token = ( time() + 5 * MINUTE_IN_SECONDS ) . ':' . wp_generate_uuid4();
    $insert = $wpdb->prepare( "INSERT IGNORE INTO {$wpdb->options} (option_name, option_value, autoload) VALUES (%s, %s, 'no')", $key, $token );
    if ( 1 === $wpdb->query( $insert ) ) {
        return $token;
    }
    $previous = $wpdb->get_var( $wpdb->prepare( "SELECT option_value FROM {$wpdb->options} WHERE option_name = %s", $key ) );
    if ( is_string( $previous ) && (int) $previous < time() ) {
        digages_woodp_release_workflow_lock( $resource, $previous );
        if ( 1 === $wpdb->query( $insert ) ) {
            return $token;
        }
    }
    return false;
}

function digages_woodp_workflow_status( $status ) {
    return sanitize_key( preg_replace( '/^wc-/', '', (string) $status ) );
}

/** Construct afresh rather than mutating a cached/query-time order snapshot. */
function digages_woodp_workflow_fresh_order( $order_id ) {
    clean_post_cache( $order_id );
    $order = wc_get_order( $order_id );
    if ( ! $order instanceof WC_Order ) {
        return false;
    }
    $store = $order->get_data_store();
    if ( method_exists( $store, 'get_current_class_name' ) && method_exists( $store->get_current_class_name(), 'clear_cached_data' ) ) {
        $store->clear_cached_data( array( $order_id ) );
    }
    $class = get_class( $order );
    $order = new $class( $order_id );
    $order->read_meta_data( true );
    return $order;
}

/** Never let an unpaid-order timeout change a paid or terminal order. */
function digages_woodp_workflow_is_unpaid( $order ) {
    $confirmed = digages_woodp_workflow_status( digages_woodp_get_option( 'payment_confirmed', 'wc-processing' ) );
    return $order instanceof WC_Order
        && digages_payment_center_is_direct_order( $order )
        && ! $order->is_paid()
        && ! $order->get_date_paid()
        && ! in_array( $order->get_status(), array( 'processing', 'completed', 'cancelled', 'refunded', 'failed', 'trash', $confirmed ), true );
}

/** WooCommerce's generic stock hold can still expire genuinely unpaid orders. */
function digages_woodp_protect_submitted_payment( $cancel, $order ) {
    if ( $cancel && digages_payment_center_is_direct_order( $order ) ) {
        $order->read_meta_data( true );
        return ! $order->get_meta( '_digages_popup_payment_submitted_at', true );
    }
    return $cancel;
}
add_filter( 'woocommerce_cancel_unpaid_order', 'digages_woodp_protect_submitted_payment', 10, 2 );

/** Each automated stage can move an order only once, even with overlapping settings. */
function digages_woodp_workflow_transition( $order_id, $stage, $sources, $target, $threshold, $note ) {
    $resource = 'order_' . absint( $order_id );
    $token    = digages_woodp_acquire_workflow_lock( $resource );
    if ( ! $token ) {
        return false;
    }
    $marker = '_digages_workflow_' . $stage . '_processed';
    $had_expiring = array_key_exists( 'digages_payment_timeline_expiring_order_id', $GLOBALS );
    $previous_expiring = $had_expiring ? $GLOBALS['digages_payment_timeline_expiring_order_id'] : null;
    try {
        $order = digages_woodp_workflow_fresh_order( $order_id );
        if ( ! digages_woodp_workflow_is_unpaid( $order ) || $order->get_meta( $marker, true ) || $order->get_meta( '_digages_workflow_cleanup_processed', true ) ) {
            return false;
        }
        if ( ! in_array( $order->get_status(), $sources, true ) || $order->get_status() === $target || ( 'cleanup' !== $stage && $order->get_meta( '_digages_popup_payment_submitted_at', true ) ) ) {
            return false;
        }
        $date = $order->get_date_created();
        $age_start = $date ? $date->getTimestamp() : 0;
        if ( 'cleanup' === $stage ) {
            // Older orders lack a submission timestamp. Their latest update is the safer baseline.
            $modified = $order->get_date_modified();
            $submitted = (int) $order->get_meta( '_digages_popup_payment_submitted_at', true );
            $age_start = $submitted ?: ( $modified ? $modified->getTimestamp() : $age_start );
        }
        if ( false !== $threshold && ( ! $age_start || $age_start > $threshold ) ) {
            return false;
        }
        $from = $order->get_status();
        // WooCommerce persists this marker with the status before notifying listeners.
        $order->update_meta_data( $marker, time() );
        if ( 'cleanup' === $stage ) {
            $GLOBALS['digages_payment_timeline_expiring_order_id'] = $order_id;
        }
        $updated = $order->update_status( $target, $note );
        if ( ! $updated || $order->get_status() !== $target ) {
            // A failed write with no persisted transition remains retryable.
            $fresh = digages_woodp_workflow_fresh_order( $order_id );
            if ( $fresh && $fresh->get_status() === $from ) {
                $fresh->delete_meta_data( $marker );
                $fresh->save_meta_data();
            }
            return false;
        }
        return $order;
    } catch ( Exception $error ) {
        wc_get_logger()->error( 'Direct Payments workflow could not update an order.', array( 'source' => 'direct-payments-for-woocommerce', 'order_id' => $order_id, 'error' => $error->getMessage() ) );
        return false;
    } finally {
        if ( $had_expiring ) {
            $GLOBALS['digages_payment_timeline_expiring_order_id'] = $previous_expiring;
        } else {
            unset( $GLOBALS['digages_payment_timeline_expiring_order_id'] );
        }
        digages_woodp_release_workflow_lock( $resource, $token );
    }
}

/** Add workflow metadata constraints through the legacy datastore's query hook. */
function digages_woodp_workflow_cpt_query( $query, $vars ) {
    if ( ! empty( $vars['digages_workflow_meta_query'] ) ) {
        $query['meta_query'] = isset( $query['meta_query'] ) ? $query['meta_query'] : array();
        $query['meta_query'][] = $vars['digages_workflow_meta_query'];
        unset( $query['digages_workflow_meta_query'] );
    }
    return $query;
}
add_filter( 'woocommerce_order_data_store_cpt_get_orders_query', 'digages_woodp_workflow_cpt_query', 10, 2 );

/** Keep the existing ten-order limit, excluding stages already processed. */
function digages_woodp_workflow_process_batch( $stage, $sources, $target, $threshold, $note ) {
    $sources = array_map( 'digages_woodp_workflow_status', (array) $sources );
    $target  = digages_woodp_workflow_status( $target );
    $sources = array_values( array_diff( $sources, array( $target ) ) );
    $confirmed = digages_woodp_workflow_status( digages_woodp_get_option( 'payment_confirmed', 'wc-processing' ) );
    if ( ! $sources || ! wc_is_order_status( 'wc-' . $target ) || in_array( $target, array( 'processing', 'completed', $confirmed ), true ) ) {
        return 0;
    }
    $meta_query = array( array( 'key' => '_digages_workflow_' . $stage . '_processed', 'compare' => 'NOT EXISTS' ) );
    if ( 'cleanup' !== $stage ) {
        $meta_query[] = array( 'key' => '_digages_workflow_cleanup_processed', 'compare' => 'NOT EXISTS' );
    }
    $args = array(
        'limit' => 10, 'orderby' => 'date', 'order' => 'ASC',
        'payment_method' => 'digages_direct_payments', 'status' => $sources,
        'return' => 'ids',
    );
    $hpos = class_exists( '\Automattic\WooCommerce\Utilities\OrderUtil' ) && \Automattic\WooCommerce\Utilities\OrderUtil::custom_orders_table_usage_is_enabled();
    if ( $hpos && defined( 'WC_VERSION' ) && version_compare( WC_VERSION, '8.2', '>=' ) ) {
        $args['meta_query'] = $meta_query;
    } elseif ( ! $hpos ) {
        $args['digages_workflow_meta_query'] = $meta_query;
    }
    if ( false !== $threshold ) {
        $args['date_created'] = '<=' . $threshold;
    }
    // Move past ineligible rows on older HPOS versions without metadata queries,
    // or when old paid orders still carry a configured unpaid status.
    $scan_key = 'digages_woodp_workflow_scan_' . $stage;
    $args['offset'] = max( 0, (int) get_transient( $scan_key ) );
    $order_ids = wc_get_orders( $args );
    $updated = 0;
    foreach ( $order_ids as $order_id ) {
        $order = digages_woodp_workflow_transition( $order_id, $stage, $sources, $target, $threshold, $note );
        if ( $order ) {
            ++$updated;
            if ( 'abandoned' === $stage ) {
                digages_woodp_send_abandoned_recovery_email( $order );
            }
        }
    }
    if ( ! $updated && 10 === count( $order_ids ) ) {
        set_transient( $scan_key, $args['offset'] + 10, 5 * MINUTE_IN_SECONDS );
    } else {
        delete_transient( $scan_key );
    }
    return $updated;
}

function digages_woodp_update_draft_orders() {
    return digages_woodp_workflow_process_batch(
        'draft', array( 'draft', 'checkout-draft' ), digages_woodp_get_option( 'before_payment', 'wc-checkout-draft' ), false,
        __( 'Status updated from draft to before payment.', 'direct-payments-for-woocommerce' )
    );
}

function digages_woodp_update_abandoned_orders() {
    $value = digages_woodp_get_option( 'abandoned_time_value', '' );
    if ( ! is_numeric( $value ) || $value <= 0 ) {
        return 0;
    }
    $threshold = digages_woodp_calculate_time_threshold( $value, digages_woodp_get_option( 'abandoned_time_unit', 'hours' ) );
    if ( false === $threshold ) {
        return 0;
    }
    return digages_woodp_workflow_process_batch(
        'abandoned', digages_woodp_get_option( 'before_payment', 'wc-checkout-draft' ), digages_woodp_get_option( 'abandoned_status', 'wc-abandoned' ), $threshold,
        __( 'Order marked as abandoned due to time threshold.', 'direct-payments-for-woocommerce' )
    );
}

function digages_woodp_cleanup_old_orders() {
    $value = digages_woodp_get_option( 'cleanup_time_value', '' );
    if ( ! is_numeric( $value ) || $value <= 0 ) {
        return 0;
    }
    $threshold = digages_woodp_calculate_time_threshold( $value, digages_woodp_get_option( 'cleanup_time_unit', 'days' ) );
    if ( false === $threshold ) {
        return 0;
    }
    return digages_woodp_workflow_process_batch(
        'cleanup', digages_woodp_get_option( 'payment_sent', 'wc-on-hold' ), digages_woodp_get_option( 'payment_cancelled', 'wc-cancelled' ), $threshold,
        __( 'Order cancelled due to cleanup time threshold.', 'direct-payments-for-woocommerce' )
    );
}


/** Send one recovery reminder without concurrent sends or stale status saves. */
function digages_woodp_send_abandoned_recovery_email( $order ) {
    if ( ! defined( 'DIGAGES_DIRECT_PAYMENTS_IS_PRO' ) || ! DIGAGES_DIRECT_PAYMENTS_IS_PRO || 'yes' !== digages_woodp_get_option( 'recover_abandoned_payments', 'no' ) || ! $order instanceof WC_Order ) {
        return;
    }
    $order_id = $order->get_id();
    $resource = 'order_' . $order_id;
    $token = digages_woodp_acquire_workflow_lock( $resource );
    if ( ! $token ) {
        return;
    }
    try {
        $order = digages_woodp_workflow_fresh_order( $order_id );
        $abandoned = digages_woodp_workflow_status( digages_woodp_get_option( 'abandoned_status', 'wc-abandoned' ) );
        if ( ! digages_woodp_workflow_is_unpaid( $order ) || $order->get_status() !== $abandoned || $order->get_meta( '_digages_workflow_cleanup_processed', true ) || $order->get_meta( '_digages_abandoned_recovery_sent', true ) || $order->get_meta( '_digages_abandoned_recovery_claimed', true ) ) {
            return;
        }
        $email = $order->get_billing_email();
        if ( ! is_email( $email ) ) {
            return;
        }
        $manage_url = function_exists( 'digages_payment_center_order_url' )
            ? digages_payment_center_order_url( $order, ! $order->get_customer_id() )
            : $order->get_checkout_payment_url();
        $pay_url = $order->get_checkout_payment_url();
        $gateway_settings = get_option( 'woocommerce_digages_direct_payments_settings', array() );
        $gateway_settings = is_array( $gateway_settings ) ? $gateway_settings : array();
        $accent_color     = sanitize_hex_color( isset( $gateway_settings['accent_color'] ) ? $gateway_settings['accent_color'] : '' );
        $accent_color     = $accent_color ? $accent_color : '#222222';
        $message = digages_direct_payments_email_card(
            array(
                'eyebrow'      => __( 'Payment reminder', 'direct-payments-for-woocommerce' ),
                'amount'       => wp_kses_post( $order->get_formatted_order_total() ),
                'title'        => sprintf( __( 'Complete payment for order #%s', 'direct-payments-for-woocommerce' ), $order->get_order_number() ),
                'intro'        => __( 'Your order is still waiting for payment. Use the secure link below to view the payment instructions and complete it.', 'direct-payments-for-woocommerce' ),
                'rows'         => array(
                    __( 'Order', 'direct-payments-for-woocommerce' ) => '#' . $order->get_order_number(),
                    __( 'Store', 'direct-payments-for-woocommerce' ) => get_bloginfo( 'name' ),
                ),
                'action_url'             => $pay_url,
                'action_label'           => __( 'Pay now', 'direct-payments-for-woocommerce' ),
                'action_color'           => $accent_color,
                'secondary_action_url'   => $manage_url,
                'secondary_action_label' => __( 'Manage payment', 'direct-payments-for-woocommerce' ),
                'security'     => __( 'This secure link is tied to your order.', 'direct-payments-for-woocommerce' ),
            )
        );
        $headers = array( 'Content-Type: text/html; charset=UTF-8' );
        $order->update_meta_data( '_digages_abandoned_recovery_claimed', time() );
        $order->save_meta_data();
        if ( wp_mail( $email, sprintf( __( 'Complete your payment for order #%s', 'direct-payments-for-woocommerce' ), $order->get_order_number() ), $message, $headers ) ) {
            if ( function_exists( 'digages_add_payment_timeline_event' ) ) {
                digages_add_payment_timeline_event( $order->get_id(), 'payment_reminder_sent', array( 'actor' => 'system', 'source' => 'workflow', 'unique' => true ) );
            }
            $order->update_meta_data( '_digages_abandoned_recovery_sent', current_time( 'mysql' ) );
            $order->save_meta_data();
        } else {
            $order->delete_meta_data( '_digages_abandoned_recovery_claimed' );
            $order->save_meta_data();
        }
    } catch ( Exception $error ) {
        wc_get_logger()->error( 'Direct Payments recovery reminder could not be completed.', array( 'source' => 'direct-payments-for-woocommerce', 'order_id' => $order_id, 'error' => $error->getMessage() ) );
    } finally {
        digages_woodp_release_workflow_lock( $resource, $token );
    }
}


/** Compare real UTC timestamps, without applying the site's timezone twice. */
function digages_woodp_calculate_time_threshold( $value, $unit ) {
    if ( ! is_numeric( $value ) || $value <= 0 ) {
        return false;
    }
    $units = array(
        'minutes' => MINUTE_IN_SECONDS, 'hours' => HOUR_IN_SECONDS,
        'days' => DAY_IN_SECONDS, 'weeks' => WEEK_IN_SECONDS,
        'month' => MONTH_IN_SECONDS, 'year' => YEAR_IN_SECONDS,
    );
    $unit = strtolower( $unit );
    return isset( $units[ $unit ] ) ? time() - (int) ( $value * $units[ $unit ] ) : false;
}

/** Serialize page-load workers while retaining the existing minute throttle. */
function digages_woodp_run_order_updates() {
    if ( ! function_exists( 'wc_get_orders' ) || get_transient( 'digages_woodp_order_updates_running' ) ) {
        return;
    }
    $token = digages_woodp_acquire_workflow_lock( 'runner' );
    if ( ! $token ) {
        return;
    }
    try {
        if ( get_transient( 'digages_woodp_order_updates_running' ) ) {
            return;
        }
        set_transient( 'digages_woodp_order_updates_running', 1, MINUTE_IN_SECONDS );
        digages_woodp_update_draft_orders();
        digages_woodp_update_abandoned_orders();
        digages_woodp_cleanup_old_orders();
    } finally {
        digages_woodp_release_workflow_lock( 'runner', $token );
    }
}
add_action( 'wp_loaded', 'digages_woodp_run_order_updates' );
