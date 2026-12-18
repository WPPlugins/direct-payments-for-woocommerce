<?php
/**
 * Stock lifecycle compatibility for Direct Payments orders.
 *
 * @package Direct_Payments_For_WooCommerce
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! function_exists( 'digages_direct_payments_restore_cancelled_stock' ) ) {
	/**
	 * Restore stock for every status configured as a Direct Payments cancellation.
	 *
	 * Older plugin versions called wc_reduce_stock_levels() directly. That reduced
	 * line-item stock without setting WooCommerce's order-level stock flag, so the
	 * normal cancellation hook skipped the restore. The line-item metadata lets us
	 * safely repair those orders without increasing stock more than once.
	 *
	 * @param int      $order_id Order ID.
	 * @param string   $from     Previous status.
	 * @param string   $to       New status.
	 * @param WC_Order $order    Order object.
	 */
	function digages_direct_payments_restore_cancelled_stock( $order_id, $from, $to, $order ) {
		if ( ! $order instanceof WC_Order || 'digages_direct_payments' !== $order->get_payment_method() ) {
			return;
		}

		$statuses = array( 'cancelled' );
		if ( function_exists( 'digages_woodp_get_option' ) ) {
			$statuses[] = digages_woodp_get_option( 'payment_cancelled', 'wc-cancelled' );
			$statuses[] = digages_woodp_get_option( 'abandoned_status', 'wc-abandoned' );
		}
		$statuses = array_unique(
			array_filter(
				array_map(
					function ( $status ) {
						return sanitize_key( preg_replace( '/^wc-/', '', (string) $status ) );
					},
					$statuses
				)
			)
		);

		if ( ! in_array( sanitize_key( $to ), $statuses, true ) ) {
			return;
		}

		$data_store    = $order->get_data_store();
		$stock_reduced = (bool) $data_store->get_stock_reduced( $order_id );

		if ( ! $stock_reduced ) {
			foreach ( $order->get_items() as $item ) {
				$reduced_quantity = $item->is_type( 'line_item' )
					? (float) wc_get_order_item_meta( $item->get_id(), '_reduced_stock', true )
					: 0;
				if ( $reduced_quantity > 0 ) {
					$data_store->set_stock_reduced( $order_id, true );
					$stock_reduced = true;
					break;
				}
			}
		}

		if ( $stock_reduced ) {
			wc_maybe_increase_stock_levels( $order_id );
		}
	}
	add_action( 'woocommerce_order_status_changed', 'digages_direct_payments_restore_cancelled_stock', 20, 4 );
}
