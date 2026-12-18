<?php
/**
 * Customer Payment Center for Direct Payments orders.
 *
 * @package Direct_Payments_For_WooCommerce
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Register the My Account endpoint and the secure guest route.
 */
function digages_payment_center_register_routes() {
    add_rewrite_endpoint( 'direct-payments', EP_ROOT | EP_PAGES );
    add_rewrite_rule(
        '^direct-payment-center/([0-9]+)/?$',
        'index.php?digages_payment_center_order=$matches[1]',
        'top'
    );
}
add_action( 'init', 'digages_payment_center_register_routes' );

/**
 * Add public query variables used by the Payment Center.
 *
 * @param array $vars Public query variables.
 * @return array
 */
function digages_payment_center_query_vars( $vars ) {
    $vars[] = 'digages_payment_center_order';
    return $vars;
}
add_filter( 'query_vars', 'digages_payment_center_query_vars' );

/**
 * Register the endpoint with WooCommerce's own query map.
 *
 * WooCommerce conditional helpers only recognize endpoints in this map. Without
 * it, is_wc_endpoint_url( 'direct-payments' ) returns false and frontend assets
 * are not enqueued on the My Account screen.
 *
 * @param array $query_vars WooCommerce query variables.
 * @return array
 */
function digages_payment_center_woocommerce_query_vars( $query_vars ) {
    $query_vars['direct-payments'] = 'direct-payments';
    return $query_vars;
}
add_filter( 'woocommerce_get_query_vars', 'digages_payment_center_woocommerce_query_vars' );

/**
 * Flush routes when the plugin is activated.
 */
function digages_payment_center_activate() {
    digages_payment_center_register_routes();
    flush_rewrite_rules();
    update_option( 'digages_payment_center_routes_version', '1.0.0', false );
}

/**
 * Clean up rewrite rules when the plugin is deactivated.
 */
function digages_payment_center_deactivate() {
    flush_rewrite_rules();
}

/**
 * Flush once after upgrading from a version without the endpoint.
 */
function digages_payment_center_maybe_flush_routes() {
    if ( '1.0.0' === get_option( 'digages_payment_center_routes_version' ) ) {
        return;
    }

    digages_payment_center_register_routes();
    flush_rewrite_rules( false );
    update_option( 'digages_payment_center_routes_version', '1.0.0', false );
}
add_action( 'init', 'digages_payment_center_maybe_flush_routes', 99 );

/**
 * Add Payment Center to the WooCommerce My Account menu.
 *
 * @param array $items Account menu items.
 * @return array
 */
function digages_payment_center_account_menu_item( $items ) {
    $logout = isset( $items['customer-logout'] ) ? $items['customer-logout'] : null;
    unset( $items['customer-logout'] );

    $items['direct-payments'] = __( 'Direct Payments', 'direct-payments-for-woocommerce' );

    if ( null !== $logout ) {
        $items['customer-logout'] = $logout;
    }

    return $items;
}
add_filter( 'woocommerce_account_menu_items', 'digages_payment_center_account_menu_item' );

/**
 * Check whether an order uses this gateway.
 *
 * @param WC_Order $order Order object.
 * @return bool
 */
function digages_payment_center_is_direct_order( $order ) {
    return $order instanceof WC_Order && 'digages_direct_payments' === $order->get_payment_method();
}

/** Check whether Pro customer-to-store messaging is available and enabled. */
function digages_payment_center_contact_enabled() {
    if ( ! defined( 'DIGAGES_DIRECT_PAYMENTS_IS_PRO' ) || ! DIGAGES_DIRECT_PAYMENTS_IS_PRO ) {
        return false;
    }

    return ! function_exists( 'digages_contact_store_preference_enabled' ) || digages_contact_store_preference_enabled();
}

/**
 * Normalize a WooCommerce order status slug.
 *
 * @param string $status Status value.
 * @return string
 */
function digages_payment_center_status_slug( $status ) {
    return sanitize_key( preg_replace( '/^wc-/', '', (string) $status ) );
}

/**
 * Get statuses treated as confirmed payments.
 *
 * @return array
 */
function digages_payment_center_confirmed_statuses() {
    $statuses = get_option( 'digages_woodp_confirmed_payments', array() );
    $statuses = is_array( $statuses ) ? $statuses : array( $statuses );

    if ( function_exists( 'digages_woodp_get_option' ) ) {
        $statuses[] = digages_woodp_get_option( 'payment_confirmed', 'wc-processing' );
    }

    if ( empty( array_filter( $statuses ) ) ) {
        $statuses = array( 'processing', 'completed' );
    }

    return array_values(
        array_unique(
            array_filter( array_map( 'digages_payment_center_status_slug', $statuses ) )
        )
    );
}

/**
 * Get the status used after a customer submits payment details.
 *
 * @return string
 */
function digages_payment_center_submitted_status() {
    $status = function_exists( 'digages_woodp_get_option' )
        ? digages_woodp_get_option( 'payment_sent', 'wc-on-hold' )
        : 'wc-on-hold';

    return digages_payment_center_status_slug( $status );
}

/**
 * Determine whether an order is confirmed.
 *
 * @param WC_Order $order Order object.
 * @return bool
 */
function digages_payment_center_is_confirmed( $order ) {
    return in_array( $order->get_status(), digages_payment_center_confirmed_statuses(), true );
}

/**
 * Determine whether an order has reached a terminal non-payment state.
 *
 * @param WC_Order $order Order object.
 * @return bool
 */
function digages_payment_center_is_terminal( $order ) {
    return in_array( $order->get_status(), array( 'cancelled', 'refunded', 'failed', 'trash' ), true );
}

/**
 * Determine whether payment evidence can still be edited.
 *
 * @param WC_Order $order Order object.
 * @return bool
 */
function digages_payment_center_can_edit_payment( $order ) {
    return digages_payment_center_is_direct_order( $order )
        && ! digages_payment_center_is_confirmed( $order )
        && ! digages_payment_center_is_terminal( $order );
}

/**
 * Read an order key from the current request.
 *
 * @return string
 */
function digages_payment_center_requested_order_key() {
    if ( isset( $_POST['digages_order_key'] ) ) {
        return wc_clean( wp_unslash( $_POST['digages_order_key'] ) );
    }

    if ( isset( $_GET['key'] ) ) {
        return wc_clean( wp_unslash( $_GET['key'] ) );
    }

    return '';
}

/**
 * Authorize a customer, guest order-key holder, or shop manager.
 *
 * @param WC_Order $order     Order object.
 * @param string   $order_key Optional submitted key.
 * @return bool
 */
function digages_payment_center_can_access_order( $order, $order_key = '' ) {
    if ( ! digages_payment_center_is_direct_order( $order ) ) {
        return false;
    }

    if ( current_user_can( 'manage_woocommerce' ) ) {
        return true;
    }

    $current_user_id = get_current_user_id();
    if ( $current_user_id && (int) $order->get_customer_id() === (int) $current_user_id ) {
        return true;
    }

    $order_key = '' !== $order_key ? $order_key : digages_payment_center_requested_order_key();
    return '' !== $order_key
        && '' !== $order->get_order_key()
        && hash_equals( $order->get_order_key(), $order_key );
}

/**
 * Check whether the customer can reopen the payment chooser.
 *
 * @param WC_Order $order Order object.
 * @return bool
 */
function digages_payment_center_can_change_method( $order ) {
    if ( ! digages_payment_center_can_edit_payment( $order ) ) {
        return false;
    }

    if ( $order->get_meta( '_screenshot_attachment_id', true ) || $order->get_meta( '_screenshot_file', true ) || $order->get_meta( '_digages_transaction_reference', true ) ) {
        return false;
    }

    return $order->get_status() !== digages_payment_center_submitted_status();
}

/**
 * Build the logged-in Payment Center URL.
 *
 * @param WC_Order|null $order Optional order.
 * @return string
 */
function digages_payment_center_account_url( $order = null ) {
    $value = $order instanceof WC_Order ? $order->get_id() : '';
    return wc_get_endpoint_url( 'direct-payments', $value, wc_get_page_permalink( 'myaccount' ) );
}

/**
 * Build a secure guest Payment Center URL.
 *
 * @param WC_Order $order Order object.
 * @return string
 */
function digages_payment_center_guest_url( $order ) {
    return add_query_arg(
        'key',
        $order->get_order_key(),
        home_url( user_trailingslashit( 'direct-payment-center/' . $order->get_id() ) )
    );
}

/**
 * Choose the correct Payment Center URL for a request.
 *
 * @param WC_Order $order       Order object.
 * @param bool     $guest_route Force the guest route.
 * @return string
 */
function digages_payment_center_order_url( $order, $guest_route = false ) {
    if ( ! $guest_route && get_current_user_id() && (int) $order->get_customer_id() === get_current_user_id() ) {
        return digages_payment_center_account_url( $order );
    }

    return digages_payment_center_guest_url( $order );
}

/**
 * Build a URL that reopens the existing checkout payment instructions.
 *
 * @param WC_Order $order Order object.
 * @return string
 */
function digages_payment_center_instructions_url( $order ) {
    return add_query_arg( 'digages_payment_center', '1', $order->get_checkout_order_received_url() );
}

/**
 * Build a signed receipt download URL.
 *
 * @param WC_Order $order Order object.
 * @return string
 */
function digages_payment_center_receipt_url( $order ) {
    $key    = $order->get_order_key();
    $action = 'digages_payment_receipt_' . $order->get_id() . '_' . $key;

    return add_query_arg(
        array(
            'digages_payment_receipt' => $order->get_id(),
            'key'                     => $key,
            '_wpnonce'                => wp_create_nonce( $action ),
        ),
        home_url( '/' )
    );
}

/**
 * Enqueue the small, isolated Payment Center stylesheet.
 */
function digages_payment_center_enqueue_assets() {
    global $wp;

    $has_account_query = isset( $wp->query_vars )
        && is_array( $wp->query_vars )
        && array_key_exists( 'direct-payments', $wp->query_vars );
    $is_account_center = ( function_exists( 'is_wc_endpoint_url' ) && is_wc_endpoint_url( 'direct-payments' ) )
        || ( function_exists( 'is_account_page' ) && is_account_page() && $has_account_query );
    $is_guest_center   = absint( get_query_var( 'digages_payment_center_order' ) ) > 0;

    if ( ! $is_account_center && ! $is_guest_center ) {
        return;
    }

    $upload_stylesheet_path = dirname( __DIR__ ) . '/assets/css/file-upload.css';
    wp_enqueue_style(
        'digages-file-upload',
        plugins_url( 'assets/css/file-upload.css', dirname( __DIR__ ) . '/digages.php' ),
        array(),
        digages_woodp_asset_version( $upload_stylesheet_path ),
        'all'
    );

    $stylesheet_path = dirname( __DIR__ ) . '/assets/css/payment-center.css';
    $stylesheet_url  = plugins_url( 'assets/css/payment-center.css', dirname( __DIR__ ) . '/digages.php' );

    wp_enqueue_style(
        'digages-payment-center',
        $stylesheet_url,
        array( 'digages-file-upload' ),
        digages_woodp_asset_version( $stylesheet_path ),
        'all'
    );

    if ( ! function_exists( 'digages_payment_timeline_enabled' ) || digages_payment_timeline_enabled() ) {
        $timeline_stylesheet_path = dirname( __DIR__ ) . '/assets/css/payment-timeline.css';
        wp_enqueue_style(
            'digages-payment-timeline',
            plugins_url( 'assets/css/payment-timeline.css', dirname( __DIR__ ) . '/digages.php' ),
            array( 'digages-payment-center' ),
            digages_woodp_asset_version( $timeline_stylesheet_path ),
            'all'
        );
    }

    $upload_script_path = dirname( __DIR__ ) . '/assets/js/file-upload.js';
    wp_enqueue_script(
        'digages-file-upload',
        plugins_url( 'assets/js/file-upload.js', dirname( __DIR__ ) . '/digages.php' ),
        array(),
        digages_woodp_asset_version( $upload_script_path ),
        true
    );

    $script_path = dirname( __DIR__ ) . '/assets/js/payment-center.js';
    wp_enqueue_script(
        'digages-payment-center',
        plugins_url( 'assets/js/payment-center.js', dirname( __DIR__ ) . '/digages.php' ),
        array( 'digages-file-upload' ),
        digages_woodp_asset_version( $script_path ),
        true
    );
    wp_localize_script(
        'digages-payment-center',
        'digagesPaymentTimeline',
        array(
            'ajaxUrl' => admin_url( 'admin-ajax.php' ),
            'nonce'   => function_exists( 'digages_payment_timeline_enabled' ) && ! digages_payment_timeline_enabled() ? '' : wp_create_nonce( 'digages_payment_timeline' ),
        )
    );
}
add_action( 'wp_enqueue_scripts', 'digages_payment_center_enqueue_assets', 20 );

/**
 * Return a customer-facing payment state.
 *
 * @param WC_Order $order Order object.
 * @return array
 */
function digages_payment_center_status_data( $order ) {
    if ( digages_payment_center_is_confirmed( $order ) ) {
        return array( 'label' => __( 'Confirmed', 'direct-payments-for-woocommerce' ), 'class' => 'confirmed' );
    }

    if ( digages_payment_center_is_terminal( $order ) ) {
        return array( 'label' => wc_get_order_status_name( $order->get_status() ), 'class' => 'terminal' );
    }

    if ( $order->get_status() === digages_payment_center_submitted_status() || $order->get_meta( '_screenshot_attachment_id', true ) || $order->get_meta( '_digages_transaction_reference', true ) ) {
        return array( 'label' => __( 'Awaiting confirmation', 'direct-payments-for-woocommerce' ), 'class' => 'submitted' );
    }

    return array( 'label' => __( 'Awaiting payment', 'direct-payments-for-woocommerce' ), 'class' => 'pending' );
}

/**
 * Get a paginated set of Direct Payments orders for the current customer.
 *
 * @param int $page     Current page.
 * @param int $per_page Orders per page.
 * @param string $view  pending, confirmed, or all.
 * @return array
 */
function digages_payment_center_get_customer_orders( $page = 1, $per_page = 10, $view = 'pending' ) {
    $customer_id = get_current_user_id();
    if ( ! $customer_id || ! function_exists( 'wc_get_orders' ) ) {
        return array(
            'orders'    => array(),
            'total'     => 0,
            'max_pages' => 0,
            'page'      => 1,
        );
    }

    $all_statuses = array_map( 'digages_payment_center_status_slug', array_keys( wc_get_order_statuses() ) );
    if ( 'confirmed' === $view ) {
        $statuses = digages_payment_center_confirmed_statuses();
    } elseif ( 'all' === $view ) {
        $statuses = array_values( array_diff( $all_statuses, array( 'trash' ) ) );
    } else {
        $excluded = array_merge( digages_payment_center_confirmed_statuses(), array( 'cancelled', 'refunded', 'failed', 'trash' ) );
        $statuses = array_values( array_diff( $all_statuses, $excluded ) );
        $view     = 'pending';
    }
    $page     = max( 1, absint( $page ) );
    $per_page = max( 1, min( 50, absint( $per_page ) ) );

    $results = wc_get_orders(
        array(
            'customer_id'    => $customer_id,
            'payment_method' => 'digages_direct_payments',
            'status'         => $statuses,
            'limit'          => $per_page,
            'page'           => $page,
            'paginate'       => true,
            'orderby'        => 'date',
            'order'          => 'DESC',
            'return'         => 'objects',
        )
    );

    $orders = isset( $results->orders ) && is_array( $results->orders ) ? $results->orders : array();
    if ( ! empty( $results->max_num_pages ) && $page > absint( $results->max_num_pages ) ) {
        return digages_payment_center_get_customer_orders( absint( $results->max_num_pages ), $per_page, $view );
    }

    $orders = array_values(
        array_filter(
            $orders,
            function ( $order ) {
                return digages_payment_center_is_direct_order( $order );
            }
        )
    );

    return array(
        'orders'    => $orders,
        'total'     => isset( $results->total ) ? absint( $results->total ) : count( $orders ),
        'max_pages' => isset( $results->max_num_pages ) ? absint( $results->max_num_pages ) : 1,
        'page'      => $page,
    );
}

/**
 * Return compact dashboard counts without loading every order.
 *
 * @return array
 */
function digages_payment_center_dashboard_counts() {
    $pending   = digages_payment_center_get_customer_orders( 1, 1, 'pending' );
    $confirmed = digages_payment_center_get_customer_orders( 1, 1, 'confirmed' );
    $all       = digages_payment_center_get_customer_orders( 1, 1, 'all' );
    $submitted = 0;

    $customer_id = get_current_user_id();
    if ( $customer_id ) {
        $results = wc_get_orders(
            array(
                'customer_id'    => $customer_id,
                'payment_method' => 'digages_direct_payments',
                'status'         => array( digages_payment_center_submitted_status() ),
                'limit'          => 1,
                'paginate'       => true,
                'return'         => 'objects',
            )
        );
        $submitted = isset( $results->total ) ? absint( $results->total ) : 0;
    }

    return array(
        'pending'   => max( 0, $pending['total'] - $submitted ),
        'submitted' => $submitted,
        'confirmed' => $confirmed['total'],
        'all'       => $all['total'],
    );
}

/**
 * Display a result notice from a safe, predefined code.
 */
function digages_payment_center_render_notice() {
    $code = isset( $_GET['payment-center-notice'] ) ? sanitize_key( wp_unslash( $_GET['payment-center-notice'] ) ) : '';
    $map  = array(
        'payment-saved'      => array( 'success', __( 'Your payment details were submitted successfully.', 'direct-payments-for-woocommerce' ) ),
        'message-sent'       => array( 'success', __( 'Your message was sent to the store administrator.', 'direct-payments-for-woocommerce' ) ),
        'invalid-request'    => array( 'error', __( 'The request could not be verified. Please try again.', 'direct-payments-for-woocommerce' ) ),
        'payment-locked'     => array( 'error', __( 'Payment details can no longer be changed for this order.', 'direct-payments-for-woocommerce' ) ),
        'missing-payment'    => array( 'error', __( 'Enter a transaction reference or select a payment proof.', 'direct-payments-for-woocommerce' ) ),
        'invalid-file'       => array( 'error', __( 'Upload a JPG, PNG, WebP, or PDF file no larger than 5 MB.', 'direct-payments-for-woocommerce' ) ),
        'upload-failed'      => array( 'error', __( 'The payment proof could not be uploaded. Please try again.', 'direct-payments-for-woocommerce' ) ),
        'missing-message'    => array( 'error', __( 'Enter a message before sending.', 'direct-payments-for-woocommerce' ) ),
        'message-rate-limit' => array( 'error', __( 'Please wait a minute before sending another message.', 'direct-payments-for-woocommerce' ) ),
        'message-failed'     => array( 'error', __( 'The message could not be sent. Please contact the store directly.', 'direct-payments-for-woocommerce' ) ),
    );

    if ( ! isset( $map[ $code ] ) ) {
        return;
    }

    printf(
        ( '<div class="digages-pc-notice digages-pc-notice--%1$s" role="alert">' . esc_html__( '%2$s', 'direct-payments-for-woocommerce' ) . '</div>' ),
        esc_attr( $map[ $code ][0] ),
        esc_html( $map[ $code ][1] )
    );
}

/**
 * Render the pending-order list in My Account.
 */
function digages_payment_center_render_order_list() {
    $page       = isset( $_GET['direct-payments-page'] ) ? absint( $_GET['direct-payments-page'] ) : 1;
    $pagination = digages_payment_center_get_customer_orders( $page, 10 );
    $orders     = $pagination['orders'];
    ?>
    <div class="digages-payment-center">
        <div class="digages-pc-heading">
            <div>
                <h2><?php esc_html_e( 'Direct Payments', 'direct-payments-for-woocommerce' ); ?></h2>
                <p><?php esc_html_e( 'Manage orders that are awaiting payment or confirmation.', 'direct-payments-for-woocommerce' ); ?></p>
            </div>
        </div>

        <?php digages_payment_center_render_notice(); ?>

        <?php if ( empty( $orders ) ) : ?>
            <div class="digages-pc-empty">
                <h3><?php esc_html_e( 'No pending direct payments', 'direct-payments-for-woocommerce' ); ?></h3>
                <p><?php esc_html_e( 'Orders awaiting direct payment or confirmation will appear here.', 'direct-payments-for-woocommerce' ); ?></p>
                <a class="button" href="<?php echo esc_url( wc_get_page_permalink( 'shop' ) ); ?>"><?php esc_html_e( 'Continue shopping', 'direct-payments-for-woocommerce' ); ?></a>
            </div>
        <?php else : ?>
            <div class="digages-pc-orders">
                <?php foreach ( $orders as $order ) :
                    $status = digages_payment_center_status_data( $order );
                    ?>
                    <article class="digages-pc-order-card">
                        <div>
                            <span class="digages-pc-order-number"><?php echo esc_html( sprintf( __( 'Order #%s', 'direct-payments-for-woocommerce' ), $order->get_order_number() ) ); ?></span>
                            <span class="digages-pc-status digages-pc-status--<?php echo esc_attr( $status['class'] ); ?>"><?php echo esc_html( $status['label'] ); ?></span>
                            <p><?php echo esc_html( wc_format_datetime( $order->get_date_created() ) ); ?> &middot; <?php echo wp_kses_post( $order->get_formatted_order_total() ); ?></p>
                        </div>
                        <a class="button" href="<?php echo esc_url( digages_payment_center_account_url( $order ) ); ?>"><?php esc_html_e( 'Manage payment', 'direct-payments-for-woocommerce' ); ?></a>
                    </article>
                <?php endforeach; ?>
            </div>

            <?php if ( $pagination['max_pages'] > 1 ) :
                $placeholder     = 999999999;
                $pagination_base = str_replace(
                    (string) $placeholder,
                    '%#%',
                    add_query_arg( 'direct-payments-page', $placeholder, digages_payment_center_account_url() )
                );
                $pagination_html = paginate_links(
                    array(
                        'base'      => $pagination_base,
                        'format'    => '',
                        'current'   => $pagination['page'],
                        'total'     => $pagination['max_pages'],
                        'type'      => 'list',
                        'prev_text' => '&larr; ' . __( 'Previous', 'direct-payments-for-woocommerce' ),
                        'next_text' => __( 'Next', 'direct-payments-for-woocommerce' ) . ' &rarr;',
                    )
                );
                ?>
                <nav class="digages-pc-pagination" aria-label="<?php esc_attr_e( 'Direct payment orders', 'direct-payments-for-woocommerce' ); ?>">
                    <?php echo wp_kses_post( $pagination_html ); ?>
                </nav>
            <?php endif; ?>
        <?php endif; ?>
    </div>
    <?php
}

/**
 * Render one order in either the account or guest Payment Center.
 *
 * @param WC_Order $order       Order object.
 * @param bool     $guest_route Whether this is the guest route.
 */
function digages_payment_center_render_order( $order, $guest_route = false ) {
    $status          = digages_payment_center_status_data( $order );
    $reference       = (string) $order->get_meta( '_digages_transaction_reference', true );
    $proof_url       = (string) $order->get_meta( '_screenshot_file', true );
    $can_edit        = digages_payment_center_can_edit_payment( $order );
    $can_change      = digages_payment_center_can_change_method( $order );
    $payment_title   = $order->get_payment_method_title();
    $form_order_key  = $guest_route ? $order->get_order_key() : '';
    $back_url        = $guest_route ? '' : digages_payment_center_account_url();
    ?>
    <div class="digages-payment-center digages-payment-center--order">
        <?php if ( $back_url ) : ?>
            <a class="digages-pc-back" href="<?php echo esc_url( $back_url ); ?>">&larr; <?php esc_html_e( 'All direct payments', 'direct-payments-for-woocommerce' ); ?></a>
        <?php endif; ?>

        <div class="digages-pc-heading">
            <div>
                <h1><?php echo esc_html( sprintf( __( 'Payment for order #%s', 'direct-payments-for-woocommerce' ), $order->get_order_number() ) ); ?></h1>
                <p><?php echo esc_html( wc_format_datetime( $order->get_date_created() ) ); ?></p>
            </div>
            <span class="digages-pc-status digages-pc-status--<?php echo esc_attr( $status['class'] ); ?>"><?php echo esc_html( $status['label'] ); ?></span>
        </div>

        <?php digages_payment_center_render_notice(); ?>

        <div class="digages-pc-summary">
            <div><span><?php esc_html_e( 'Order total', 'direct-payments-for-woocommerce' ); ?></span><strong><?php echo wp_kses_post( $order->get_formatted_order_total() ); ?></strong></div>
            <div><span><?php esc_html_e( 'Payment method', 'direct-payments-for-woocommerce' ); ?></span><strong><?php echo esc_html( $payment_title ? $payment_title : __( 'Direct Payments', 'direct-payments-for-woocommerce' ) ); ?></strong></div>
            <div><span><?php esc_html_e( 'Transaction reference', 'direct-payments-for-woocommerce' ); ?></span><strong><?php echo $reference ? esc_html( $reference ) : esc_html__( 'Not provided', 'direct-payments-for-woocommerce' ); ?></strong></div>
        </div>

        <?php if ( $can_change ) : ?>
            <section class="digages-pc-panel digages-pc-instructions">
                <div>
                    <h2><?php esc_html_e( 'Payment instructions', 'direct-payments-for-woocommerce' ); ?></h2>
                    <p><?php esc_html_e( 'Reopen the payment window to view the account details or select a different payment method before paying.', 'direct-payments-for-woocommerce' ); ?></p>
                </div>
                <a class="button alt" href="<?php echo esc_url( digages_payment_center_instructions_url( $order ) ); ?>"><?php esc_html_e( 'Reopen instructions', 'direct-payments-for-woocommerce' ); ?></a>
            </section>
        <?php endif; ?>

        <div class="digages-pc-grid">
            <section class="digages-pc-panel">
                <h2><?php esc_html_e( 'Payment details', 'direct-payments-for-woocommerce' ); ?></h2>
                <?php if ( $can_edit ) : ?>
                    <p><?php esc_html_e( 'After paying, enter the transfer reference and upload a receipt or screenshot. You can replace the proof while confirmation is pending.', 'direct-payments-for-woocommerce' ); ?></p>
                    <form method="post" enctype="multipart/form-data" class="digages-pc-form">
                        <input type="hidden" name="digages_pc_action" value="save_payment">
                        <input type="hidden" name="digages_order_id" value="<?php echo esc_attr( $order->get_id() ); ?>">
                        <input type="hidden" name="digages_order_key" value="<?php echo esc_attr( $form_order_key ); ?>">
                        <input type="hidden" name="digages_pc_context" value="<?php echo $guest_route ? 'guest' : 'account'; ?>">
                        <?php wp_nonce_field( 'digages_save_payment_' . $order->get_id(), 'digages_pc_nonce' ); ?>

                        <label for="digages-transaction-reference"><?php esc_html_e( 'Transaction reference', 'direct-payments-for-woocommerce' ); ?></label>
                        <input id="digages-transaction-reference" type="text" name="digages_transaction_reference" maxlength="190" value="<?php echo esc_attr( $reference ); ?>" placeholder="<?php esc_attr_e( 'Enter the bank, wallet, or transfer reference', 'direct-payments-for-woocommerce' ); ?>">

                        <label><?php echo $proof_url ? esc_html__( 'Replace payment proof', 'direct-payments-for-woocommerce' ) : esc_html__( 'Payment proof', 'direct-payments-for-woocommerce' ); ?></label>
                        <?php digages_render_file_upload( array( 'id' => 'digages-payment-proof-' . $order->get_id(), 'name' => 'digages_payment_proof', 'max_bytes' => 5 * MB_IN_BYTES, 'max_label' => __( 'Max size: 5MB', 'direct-payments-for-woocommerce' ) ) ); ?>

                        <?php if ( $proof_url ) : ?>
                            <p><a href="<?php echo esc_url( $proof_url ); ?>" target="_blank" rel="noopener"><?php esc_html_e( 'View current payment proof', 'direct-payments-for-woocommerce' ); ?></a></p>
                        <?php endif; ?>

                        <button type="submit" class="button alt"><?php echo $reference || $proof_url ? esc_html__( 'Update payment details', 'direct-payments-for-woocommerce' ) : esc_html__( 'Submit payment details', 'direct-payments-for-woocommerce' ); ?></button>
                    </form>
                <?php else : ?>
                    <p><?php echo digages_payment_center_is_confirmed( $order ) ? esc_html__( 'This payment has been confirmed. Its submitted details are now locked.', 'direct-payments-for-woocommerce' ) : esc_html__( 'Payment details cannot be changed for this order.', 'direct-payments-for-woocommerce' ); ?></p>
                    <?php if ( $proof_url ) : ?>
                        <p><a class="button" href="<?php echo esc_url( $proof_url ); ?>" target="_blank" rel="noopener"><?php esc_html_e( 'View payment proof', 'direct-payments-for-woocommerce' ); ?></a></p>
                    <?php endif; ?>
                <?php endif; ?>
            </section>

            <section class="digages-pc-panel">
                <h2><?php esc_html_e( 'Payment receipt', 'direct-payments-for-woocommerce' ); ?></h2>
                <?php if ( digages_payment_center_is_confirmed( $order ) && digages_payment_center_receipts_enabled() ) : ?>
                    <p><?php esc_html_e( 'Your payment is confirmed. Download a receipt for your records.', 'direct-payments-for-woocommerce' ); ?></p>
                    <a class="button" href="<?php echo esc_url( digages_payment_center_receipt_url( $order ) ); ?>" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'Download receipt', 'direct-payments-for-woocommerce' ); ?></a>
                <?php elseif ( ! digages_payment_center_is_confirmed( $order ) ) : ?>
                    <p><?php esc_html_e( 'The receipt will become available after the store confirms your payment.', 'direct-payments-for-woocommerce' ); ?></p>
                    <button class="button disabled" type="button" disabled><?php esc_html_e( 'Receipt not available yet', 'direct-payments-for-woocommerce' ); ?></button>
                <?php else : ?>
                    <p><?php esc_html_e( 'Receipt downloads are not enabled by this store.', 'direct-payments-for-woocommerce' ); ?></p>
                <?php endif; ?>
            </section>
        </div>

        <?php if ( digages_payment_center_contact_enabled() ) : ?>
        <section class="digages-pc-panel digages-pc-contact">
            <h2><?php esc_html_e( 'Contact the store about this payment', 'direct-payments-for-woocommerce' ); ?></h2>
            <p><?php esc_html_e( 'Your message will include the order number so the store can help you faster.', 'direct-payments-for-woocommerce' ); ?></p>
            <form method="post" class="digages-pc-form">
                <input type="hidden" name="digages_pc_action" value="contact_admin">
                <input type="hidden" name="digages_order_id" value="<?php echo esc_attr( $order->get_id() ); ?>">
                <input type="hidden" name="digages_order_key" value="<?php echo esc_attr( $form_order_key ); ?>">
                <input type="hidden" name="digages_pc_context" value="<?php echo $guest_route ? 'guest' : 'account'; ?>">
                <?php wp_nonce_field( 'digages_contact_admin_' . $order->get_id(), 'digages_pc_nonce' ); ?>
                <label for="digages-payment-message"><?php esc_html_e( 'Message', 'direct-payments-for-woocommerce' ); ?></label>
                <textarea id="digages-payment-message" name="digages_payment_message" rows="5" maxlength="2000" required></textarea>
                <button type="submit" class="button"><?php esc_html_e( 'Send message', 'direct-payments-for-woocommerce' ); ?></button>
            </form>
        </section>
        <?php endif; ?>
    </div>
    <?php
}

/**
 * Turn the stored payment detail string into displayable instruction rows.
 *
 * @param WC_Order $order Order object.
 * @return array
 */
function digages_payment_center_instruction_rows( $order ) {
    $raw = (string) $order->get_meta( '_digages_paymentdetails', true );
    if ( ! $raw ) {
        return array();
    }

    $rows = array();
    foreach ( array_filter( array_map( 'trim', explode( '|', wp_strip_all_tags( $raw ) ) ) ) as $index => $part ) {
        $half = strlen( $part ) / 2;
        if ( 0 === strlen( $part ) % 2 && substr( $part, 0, $half ) === substr( $part, $half ) ) {
            $part = substr( $part, 0, $half );
        }
        $rows[] = array(
            'label' => 0 === $index ? __( 'Payment destination', 'direct-payments-for-woocommerce' ) : sprintf( __( 'Payment detail %d', 'direct-payments-for-woocommerce' ), $index + 1 ),
            'value' => $part,
        );
    }
    return $rows;
}

/**
 * Render the selected order workspace used by account and guest screens.
 *
 * @param WC_Order $order Order object.
 * @param bool     $guest_route Whether this is a secure guest page.
 */
function digages_payment_center_render_order_workspace( $order, $guest_route = false ) {
    $status         = digages_payment_center_status_data( $order );
    $reference      = (string) $order->get_meta( '_digages_transaction_reference', true );
    $proof_url      = (string) $order->get_meta( '_screenshot_file', true );
    $proof_name     = $proof_url ? wp_basename( wp_parse_url( $proof_url, PHP_URL_PATH ) ) : '';
    $proof_date     = (string) $order->get_meta( '_digages_payment_proof_updated_at', true );
    $can_edit       = digages_payment_center_can_edit_payment( $order );
    $can_change     = digages_payment_center_can_change_method( $order );
    $instructions   = digages_payment_center_instruction_rows( $order );
    $form_order_key = $guest_route ? $order->get_order_key() : '';
    $submitted      = 'submitted' === $status['class'] || 'confirmed' === $status['class'];
    $contact_id     = 'digages-pc-contact-' . $order->get_id();
    $contact_enabled = digages_payment_center_contact_enabled();
    $evidence       = function_exists( 'digages_payment_evidence_settings' ) ? digages_payment_evidence_settings() : array( 'screenshots' => true, 'reference' => true, 'none' => false );
    $refunds_enabled = ! function_exists( 'digages_frontend_refunds_enabled' ) || digages_frontend_refunds_enabled();
    $refund_amount  = $refunds_enabled && function_exists( 'digages_refunds_available_amount' ) ? digages_refunds_available_amount( $order ) : 0;
    $can_refund     = $refunds_enabled && digages_payment_center_is_confirmed( $order ) && $refund_amount > 0;
    ?>
    <section class="digages-pc-workspace" data-timeline-order="<?php echo esc_attr( $order->get_id() ); ?>" data-timeline-key="<?php echo esc_attr( $form_order_key ); ?>" aria-label="<?php echo esc_attr( sprintf( __( 'Payment details for order #%s', 'direct-payments-for-woocommerce' ), $order->get_order_number() ) ); ?>">
        <header class="digages-pc-workspace__head">
            <div><h2><?php echo esc_html( sprintf( __( 'Order #%s', 'direct-payments-for-woocommerce' ), $order->get_order_number() ) ); ?></h2><strong><?php echo wp_kses_post( $order->get_formatted_order_total() ); ?></strong></div>
            <span class="digages-pc-status digages-pc-status--<?php echo esc_attr( $status['class'] ); ?>"><?php echo esc_html( $status['label'] ); ?></span>
        </header>

        <div class="digages-pc-steps">
            <span class="is-complete"><i>✓</i><b><?php esc_html_e( 'Payment details', 'direct-payments-for-woocommerce' ); ?></b></span>
            <span class="<?php echo $proof_url || $reference ? 'is-complete' : 'is-current'; ?>"><i><?php echo $proof_url || $reference ? '✓' : '2'; ?></i><b><?php esc_html_e( 'Proof submitted', 'direct-payments-for-woocommerce' ); ?></b></span>
            <span class="<?php echo 'confirmed' === $status['class'] ? 'is-complete' : ( $submitted ? 'is-current' : '' ); ?>"><i><?php echo 'confirmed' === $status['class'] ? '✓' : '3'; ?></i><b><?php esc_html_e( 'Admin confirmation', 'direct-payments-for-woocommerce' ); ?></b></span>
        </div>

        <div class="digages-pc-workspace__scroll">
            <section class="digages-pc-workspace-section digages-pc-instruction-card">
                <span class="digages-pc-section-icon">▣</span>
                <div class="digages-pc-section-content"><h3><?php esc_html_e( 'Payment instructions', 'direct-payments-for-woocommerce' ); ?></h3>
                    <dl><dt><?php esc_html_e( 'Method', 'direct-payments-for-woocommerce' ); ?></dt><dd><?php echo esc_html( $order->get_payment_method_title() ? $order->get_payment_method_title() : __( 'Direct Payments', 'direct-payments-for-woocommerce' ) ); ?></dd>
                    <?php foreach ( $instructions as $row ) : ?><dt><?php echo esc_html( $row['label'] ); ?></dt><dd><span><?php echo esc_html( $row['value'] ); ?></span><button type="button" class="digages-pc-copy" data-copy="<?php echo esc_attr( $row['value'] ); ?>"><?php esc_html_e( 'Copy', 'direct-payments-for-woocommerce' ); ?></button></dd><?php endforeach; ?></dl>
                    <?php if ( $can_change ) : ?><a class="button digages-pc-change-method" href="<?php echo esc_url( digages_payment_center_instructions_url( $order ) ); ?>"><?php esc_html_e( 'Change payment method', 'direct-payments-for-woocommerce' ); ?></a><small><?php esc_html_e( 'Available until payment is submitted', 'direct-payments-for-woocommerce' ); ?></small><?php else : ?><a class="button digages-pc-change-method" href="<?php echo esc_url( digages_payment_center_instructions_url( $order ) ); ?>"><?php esc_html_e( 'Reopen instructions', 'direct-payments-for-woocommerce' ); ?></a><?php endif; ?>
                </div>
            </section>

            <form method="post" enctype="multipart/form-data" class="digages-pc-payment-form">
                <input type="hidden" name="digages_pc_action" value="save_payment"><input type="hidden" name="digages_order_id" value="<?php echo esc_attr( $order->get_id() ); ?>"><input type="hidden" name="digages_order_key" value="<?php echo esc_attr( $form_order_key ); ?>"><input type="hidden" name="digages_pc_context" value="<?php echo $guest_route ? 'guest' : 'account'; ?>"><?php wp_nonce_field( 'digages_save_payment_' . $order->get_id(), 'digages_pc_nonce' ); ?>
                <?php if ( $evidence['screenshots'] || $proof_url ) : ?><section class="digages-pc-workspace-section">
                    <span class="digages-pc-section-icon">⌁</span><div class="digages-pc-section-content"><h3><?php esc_html_e( 'Payment proof', 'direct-payments-for-woocommerce' ); ?></h3>
                    <?php if ( $proof_url ) : ?><div class="digages-pc-proof"><span class="digages-pc-proof__thumb">▧</span><span><a href="<?php echo esc_url( $proof_url ); ?>" target="_blank" rel="noopener"><?php echo esc_html( $proof_name ? $proof_name : __( 'Current payment proof', 'direct-payments-for-woocommerce' ) ); ?></a><small><?php echo $proof_date ? esc_html( sprintf( __( 'Uploaded %s', 'direct-payments-for-woocommerce' ), wp_date( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ), strtotime( $proof_date ) ) ) ) : esc_html__( 'Proof uploaded', 'direct-payments-for-woocommerce' ); ?></small></span><b>✓</b></div><?php if ( $can_edit && $evidence['screenshots'] ) : ?><?php digages_render_file_upload( array( 'id' => 'digages-payment-proof-' . $order->get_id(), 'name' => 'digages_payment_proof', 'max_bytes' => 5 * MB_IN_BYTES, 'choose_label' => __( 'Choose replacement', 'direct-payments-for-woocommerce' ), 'max_label' => __( 'Max size: 5MB', 'direct-payments-for-woocommerce' ) ) ); ?><?php endif; ?>
                    <?php elseif ( $can_edit && $evidence['screenshots'] ) : ?><?php digages_render_file_upload( array( 'id' => 'digages-payment-proof-' . $order->get_id(), 'name' => 'digages_payment_proof', 'required' => ! $evidence['reference'], 'max_bytes' => 5 * MB_IN_BYTES, 'max_label' => __( 'Max size: 5MB', 'direct-payments-for-woocommerce' ) ) ); ?><?php else : ?><p><?php esc_html_e( 'No payment proof was uploaded.', 'direct-payments-for-woocommerce' ); ?></p><?php endif; ?>
                    </div>
                </section><?php endif; ?>
                <?php if ( $evidence['reference'] || $reference ) : ?><label class="digages-pc-reference"><span><?php esc_html_e( 'Transaction reference', 'direct-payments-for-woocommerce' ); ?></span><input type="text" name="digages_transaction_reference" maxlength="190" value="<?php echo esc_attr( $reference ); ?>" placeholder="<?php esc_attr_e( 'Enter transfer reference', 'direct-payments-for-woocommerce' ); ?>" <?php disabled( ! $can_edit || ! $evidence['reference'] ); ?>></label><?php endif; ?>
                <?php if ( $can_edit && ! $evidence['none'] ) : ?><div class="digages-pc-primary-actions"><button type="submit" class="button alt"><?php echo $reference || $proof_url ? esc_html__( 'Update payment details', 'direct-payments-for-woocommerce' ) : esc_html__( 'Submit payment details', 'direct-payments-for-woocommerce' ); ?></button><a class="button" href="<?php echo esc_url( digages_payment_center_instructions_url( $order ) ); ?>"><?php esc_html_e( 'Reopen instructions', 'direct-payments-for-woocommerce' ); ?></a></div><?php elseif ( $evidence['none'] ) : ?><div class="digages-pc-evidence-disabled"><?php esc_html_e( 'This store does not require a screenshot or transaction reference for direct payments.', 'direct-payments-for-woocommerce' ); ?></div><?php endif; ?>
            </form>

            <div class="digages-pc-secondary-actions <?php echo $contact_enabled ? '' : 'is-single'; ?>">
                <?php if ( digages_payment_center_is_confirmed( $order ) && digages_payment_center_receipts_enabled() ) : ?><a class="button" href="<?php echo esc_url( digages_payment_center_receipt_url( $order ) ); ?>" target="_blank" rel="noopener noreferrer"><span>⇩</span><?php esc_html_e( 'Download receipt', 'direct-payments-for-woocommerce' ); ?></a><?php else : ?><button class="button" disabled><span>⇩</span><b><?php esc_html_e( 'Download receipt', 'direct-payments-for-woocommerce' ); ?><small><?php echo digages_payment_center_is_confirmed( $order ) ? esc_html__( 'Disabled by store', 'direct-payments-for-woocommerce' ) : esc_html__( 'Available after confirmation', 'direct-payments-for-woocommerce' ); ?></small></b></button><?php endif; ?>
                <?php if ( $contact_enabled ) : ?>
                <button type="button" class="button digages-pc-contact-open" data-contact-target="<?php echo esc_attr( $contact_id ); ?>"><span>✉</span><?php esc_html_e( 'Contact store', 'direct-payments-for-woocommerce' ); ?></button>
                <?php endif; ?>
            </div>
            <?php if ( $refunds_enabled ) : ?>
                <?php if ( $can_refund ) : $refund_request_url = $guest_route ? add_query_arg( 'refund-request', '1', digages_payment_center_guest_url( $order ) ) : add_query_arg( 'request-order', $order->get_id(), wc_get_account_endpoint_url( 'refunds' ) ); ?><a class="digages-pc-refund-link" href="<?php echo esc_url( $refund_request_url ); ?>"><b><?php esc_html_e( 'Request a refund', 'direct-payments-for-woocommerce' ); ?></b><small><?php echo wp_kses_post( sprintf( __( '%s is currently available to request', 'direct-payments-for-woocommerce' ), wc_price( $refund_amount, array( 'currency' => $order->get_currency() ) ) ) ); ?></small></a><?php else : ?><span class="digages-pc-refund-link is-disabled" aria-disabled="true"><b><?php esc_html_e( 'Request a refund', 'direct-payments-for-woocommerce' ); ?></b><small><?php echo digages_payment_center_is_confirmed( $order ) ? esc_html__( 'No refundable balance remains for this payment.', 'direct-payments-for-woocommerce' ) : esc_html__( 'Available after the store confirms your payment.', 'direct-payments-for-woocommerce' ); ?></small></span><?php endif; ?>
            <?php endif; ?>
            <?php if ( function_exists( 'digages_render_payment_timeline' ) ) { digages_render_payment_timeline( $order, 'customer' ); } ?>
            <div class="digages-pc-info">ⓘ <span><?php echo digages_payment_center_is_confirmed( $order ) ? ( digages_payment_center_receipts_enabled() ? esc_html__( 'Your payment has been confirmed and your receipt is ready.', 'direct-payments-for-woocommerce' ) : esc_html__( 'Your payment has been confirmed.', 'direct-payments-for-woocommerce' ) ) : esc_html__( 'We’ll email you when the store confirms your payment.', 'direct-payments-for-woocommerce' ); ?></span></div>
        </div>
        <?php if ( $guest_route ) : ?><footer class="digages-pc-secure">▣ <?php esc_html_e( 'Guest access is protected by your secure order link.', 'direct-payments-for-woocommerce' ); ?></footer><?php endif; ?>
    </section>
    <?php if ( $contact_enabled ) : ?><div id="<?php echo esc_attr( $contact_id ); ?>" class="digages-pc-contact-dialog" hidden><div class="digages-pc-contact-dialog__backdrop" data-contact-close></div><section role="dialog" aria-modal="true" aria-labelledby="<?php echo esc_attr( $contact_id ); ?>-title"><button type="button" class="digages-pc-contact-close" data-contact-close aria-label="<?php esc_attr_e( 'Close', 'direct-payments-for-woocommerce' ); ?>">×</button><h2 id="<?php echo esc_attr( $contact_id ); ?>-title"><?php esc_html_e( 'Contact the store', 'direct-payments-for-woocommerce' ); ?></h2><p><?php echo esc_html( sprintf( __( 'Your message will include order #%s.', 'direct-payments-for-woocommerce' ), $order->get_order_number() ) ); ?></p><form method="post"><input type="hidden" name="digages_pc_action" value="contact_admin"><input type="hidden" name="digages_order_id" value="<?php echo esc_attr( $order->get_id() ); ?>"><input type="hidden" name="digages_order_key" value="<?php echo esc_attr( $form_order_key ); ?>"><input type="hidden" name="digages_pc_context" value="<?php echo $guest_route ? 'guest' : 'account'; ?>"><?php wp_nonce_field( 'digages_contact_admin_' . $order->get_id(), 'digages_pc_nonce' ); ?><label for="digages-payment-message-<?php echo esc_attr( $order->get_id() ); ?>"><?php esc_html_e( 'Message', 'direct-payments-for-woocommerce' ); ?></label><textarea id="digages-payment-message-<?php echo esc_attr( $order->get_id() ); ?>" name="digages_payment_message" rows="5" maxlength="2000" required></textarea><button type="submit" class="button alt"><?php esc_html_e( 'Send message', 'direct-payments-for-woocommerce' ); ?></button></form></section></div><?php endif; ?>
    <?php
}

/**
 * Render the customer Payment Center dashboard and selected-order drawer.
 *
 * @param int $selected_order_id Selected order ID.
 */
function digages_payment_center_render_dashboard( $selected_order_id = 0 ) {
    $refunds_enabled = ! function_exists( 'digages_frontend_refunds_enabled' ) || digages_frontend_refunds_enabled();
    $allowed_views = array( 'pending', 'all', 'confirmed' );
    if ( $refunds_enabled ) { $allowed_views[] = 'refunds'; }
    $view       = isset( $_GET['direct-payments-view'] ) ? sanitize_key( wp_unslash( $_GET['direct-payments-view'] ) ) : 'pending';
    $view       = in_array( $view, $allowed_views, true ) ? $view : 'pending';
    $is_refunds_view = 'refunds' === $view;
    $page       = isset( $_GET['direct-payments-page'] ) ? max( 1, absint( $_GET['direct-payments-page'] ) ) : 1;
    $pagination = $is_refunds_view
        ? array( 'orders' => array(), 'total' => 0, 'max_pages' => 0, 'page' => 1 )
        : digages_payment_center_get_customer_orders( $page, 8, $view );
    $orders     = $pagination['orders'];
    $counts     = digages_payment_center_dashboard_counts();
    $selected   = ! $is_refunds_view && $selected_order_id ? wc_get_order( $selected_order_id ) : false;
    if ( $selected && ! digages_payment_center_can_access_order( $selected ) ) { $selected = false; }
    $drawer_orders = array();
    foreach ( $orders as $order ) {
        $drawer_orders[ $order->get_id() ] = $order;
    }
    if ( $selected ) {
        $drawer_orders[ $selected->get_id() ] = $selected;
    }
    $drawer_close_url = add_query_arg(
        array(
            'direct-payments-view' => $view,
            'direct-payments-page' => $page,
        ),
        digages_payment_center_account_url()
    );
    ?>
    <div class="digages-payment-center digages-payment-center--dashboard">
        <header class="digages-pc-dashboard-head"><div><h1><?php esc_html_e( 'Direct Payments', 'direct-payments-for-woocommerce' ); ?></h1><p><?php esc_html_e( 'Pay and track your direct-payment orders.', 'direct-payments-for-woocommerce' ); ?></p></div></header>
        <?php digages_payment_center_render_notice(); ?>
        <div class="digages-pc-dashboard-grid"><div class="digages-pc-dashboard-list">
            <div class="digages-pc-metrics"><div class="is-pending"><i>◷</i><span><?php esc_html_e( 'Awaiting payment', 'direct-payments-for-woocommerce' ); ?><strong><?php echo esc_html( $counts['pending'] ); ?></strong></span></div><div class="is-submitted"><i>⌛</i><span><?php esc_html_e( 'Awaiting confirmation', 'direct-payments-for-woocommerce' ); ?><strong><?php echo esc_html( $counts['submitted'] ); ?></strong></span></div><div class="is-confirmed"><i>✓</i><span><?php esc_html_e( 'Confirmed', 'direct-payments-for-woocommerce' ); ?><strong><?php echo esc_html( $counts['confirmed'] ); ?></strong></span></div></div>
            <?php $payment_tabs = array( 'pending' => __( 'Pending', 'direct-payments-for-woocommerce' ), 'all' => __( 'All payments', 'direct-payments-for-woocommerce' ), 'confirmed' => __( 'Confirmed', 'direct-payments-for-woocommerce' ) ); if ( $refunds_enabled ) { $payment_tabs['refunds'] = __( 'Refunds', 'direct-payments-for-woocommerce' ); } ?>
            <nav class="digages-pc-tabs"><?php foreach ( $payment_tabs as $slug => $label ) : ?><a class="<?php echo $view === $slug ? 'is-active' : ''; ?>" href="<?php echo esc_url( add_query_arg( 'direct-payments-view', $slug, digages_payment_center_account_url() ) ); ?>"><?php echo esc_html( $label ); ?></a><?php endforeach; ?></nav>
            <?php if ( $is_refunds_view && function_exists( 'digages_refunds_customer_list' ) ) : ?>
                <?php digages_refunds_customer_list(); ?>
            <?php else : ?>
            <div class="digages-pc-order-table"><div class="digages-pc-order-table__head"><span><?php esc_html_e( 'Order', 'direct-payments-for-woocommerce' ); ?></span><span><?php esc_html_e( 'Date', 'direct-payments-for-woocommerce' ); ?></span><span><?php esc_html_e( 'Method', 'direct-payments-for-woocommerce' ); ?></span><span><?php esc_html_e( 'Amount', 'direct-payments-for-woocommerce' ); ?></span><span><?php esc_html_e( 'Status', 'direct-payments-for-woocommerce' ); ?></span></div>
            <?php if ( ! $orders ) : ?><div class="digages-pc-table-empty"><strong><?php esc_html_e( 'No payments in this view', 'direct-payments-for-woocommerce' ); ?></strong><span><?php esc_html_e( 'Your Direct Payments orders will appear here.', 'direct-payments-for-woocommerce' ); ?></span></div><?php else : foreach ( $orders as $order ) : $row_status = digages_payment_center_status_data( $order ); ?><a class="digages-pc-order-row <?php echo $selected && $selected->get_id() === $order->get_id() ? 'is-selected' : ''; ?>" data-payment-order="<?php echo esc_attr( $order->get_id() ); ?>" href="<?php echo esc_url( add_query_arg( array( 'direct-payments-view' => $view, 'direct-payments-page' => $page ), digages_payment_center_account_url( $order ) ) ); ?>"><strong>#<?php echo esc_html( $order->get_order_number() ); ?></strong><span><?php echo esc_html( wp_date( get_option( 'date_format' ), $order->get_date_created()->getTimestamp() ) ); ?></span><span><?php echo esc_html( $order->get_payment_method_title() ); ?></span><span><?php echo wp_kses_post( $order->get_formatted_order_total() ); ?></span><em class="digages-pc-status digages-pc-status--<?php echo esc_attr( $row_status['class'] ); ?>"><?php echo esc_html( $row_status['label'] ); ?></em></a><?php endforeach; endif; ?></div>
            <?php if ( $pagination['max_pages'] > 1 ) : $placeholder = 99999999; $base = str_replace( (string) $placeholder, '%#%', add_query_arg( array( 'direct-payments-view' => $view, 'direct-payments-page' => $placeholder ), digages_payment_center_account_url() ) ); ?><nav class="digages-pc-pagination"><?php echo wp_kses_post( paginate_links( array( 'base' => $base, 'format' => '', 'current' => $pagination['page'], 'total' => $pagination['max_pages'], 'prev_text' => '‹ ' . __( 'Previous', 'direct-payments-for-woocommerce' ), 'next_text' => __( 'Next', 'direct-payments-for-woocommerce' ) . ' ›' ) ) ); ?></nav><?php endif; ?>
            <?php endif; ?>
        </div></div>
        <div class="digages-pc-dashboard-detail digages-payment-center" role="dialog" aria-modal="true" aria-hidden="true" aria-label="<?php esc_attr_e( 'Payment details', 'direct-payments-for-woocommerce' ); ?>" data-close-url="<?php echo esc_url( $drawer_close_url ); ?>" data-initial-order="<?php echo $selected ? esc_attr( $selected->get_id() ) : ''; ?>" hidden>
            <div class="digages-pc-dashboard-detail__backdrop" data-payment-drawer-close aria-hidden="true"></div>
            <aside class="digages-pc-dashboard-detail__panel">
                <button type="button" class="digages-pc-dashboard-detail__close" data-payment-drawer-close aria-label="<?php esc_attr_e( 'Close payment details', 'direct-payments-for-woocommerce' ); ?>">&times;</button>
                <div class="digages-pc-dashboard-detail__content"></div>
            </aside>
        </div>
        <?php foreach ( $drawer_orders as $drawer_order ) : ?>
            <template id="digages-pc-order-template-<?php echo esc_attr( $drawer_order->get_id() ); ?>"><?php digages_payment_center_render_order_workspace( $drawer_order ); ?></template>
        <?php endforeach; ?>
    </div>
    <?php
}

/**
 * Render the new standalone guest Payment Center.
 *
 * @param WC_Order $order Order object.
 * @param bool     $guest_route Guest route.
 */
function digages_payment_center_render_workspace_page( $order, $guest_route = false ) {
    $refunds_enabled = ! function_exists( 'digages_frontend_refunds_enabled' ) || digages_frontend_refunds_enabled();
    if ( $refunds_enabled && $guest_route && isset( $_GET['refund-request'] ) && function_exists( 'digages_refunds_customer_request_form' ) && digages_payment_center_is_confirmed( $order ) ) {
        digages_refunds_customer_request_form( $order, true );
        return;
    }
    ?><div class="digages-payment-center digages-payment-center--guest"><?php digages_payment_center_render_notice(); ?><?php digages_payment_center_render_order_workspace( $order, $guest_route ); ?></div><?php
}

/**
 * Render the WooCommerce account endpoint.
 *
 * @param string $value Endpoint value (an optional order ID).
 */
function digages_payment_center_account_content( $value = '' ) {
    $order_id = absint( $value );
    if ( $order_id ) {
        $order = wc_get_order( $order_id );
    }
    if ( $order_id && ( ! $order || ! digages_payment_center_can_access_order( $order ) ) ) {
        echo '<div class="woocommerce-error" role="alert">' . esc_html__( 'This direct-payment order could not be found.', 'direct-payments-for-woocommerce' ) . '</div>';
        return;
    }
    digages_payment_center_render_dashboard( $order_id );
}
add_action( 'woocommerce_account_direct-payments_endpoint', 'digages_payment_center_account_content' );

/**
 * Resolve notification recipients from the gateway settings.
 *
 * @return array
 */
function digages_payment_center_admin_recipients() {
    $settings   = get_option( 'woocommerce_digages_direct_payments_settings', array() );
    $configured = isset( $settings['enable_email_notifications_id'] ) ? $settings['enable_email_notifications_id'] : '';
    $emails     = preg_split( '/[\s,;]+/', (string) $configured );
    $emails[]   = get_option( 'admin_email' );
    $emails     = array_filter( array_map( 'sanitize_email', $emails ), 'is_email' );

    return array_values( array_unique( $emails ) );
}

/**
 * Return the HPOS-compatible admin edit URL for an order.
 *
 * @param WC_Order $order Order object.
 * @return string
 */
function digages_payment_center_admin_order_url( $order ) {
    if ( method_exists( $order, 'get_edit_order_url' ) ) {
        return $order->get_edit_order_url();
    }

    return admin_url( 'post.php?post=' . $order->get_id() . '&action=edit' );
}

/**
 * Send a store notification after payment details are submitted.
 *
 * @param WC_Order $order     Order object.
 * @param string   $reference Transaction reference.
 * @param string   $proof_url Proof URL.
 */
function digages_payment_center_notify_payment_submission( $order, $reference, $proof_url ) {
    $subject = sprintf( 'Payment details submitted for order #%s', $order->get_order_number() );
    $body    = digages_direct_payments_email_card( array(
        'eyebrow'      => sprintf( __( '%s submitted payment details', 'direct-payments-for-woocommerce' ), $order->get_formatted_billing_full_name() ),
        'amount'       => $order->get_formatted_order_total(),
        'title'        => __( 'Payment submission details', 'direct-payments-for-woocommerce' ),
        'rows'         => array(
            __( 'Customer', 'direct-payments-for-woocommerce' ) => esc_html( $order->get_formatted_billing_full_name() ),
            __( 'Order', 'direct-payments-for-woocommerce' ) => '#' . esc_html( $order->get_order_number() ),
            __( 'Transaction reference', 'direct-payments-for-woocommerce' ) => $reference ? esc_html( $reference ) : esc_html__( 'Not provided', 'direct-payments-for-woocommerce' ),
            __( 'Payment proof', 'direct-payments-for-woocommerce' ) => $proof_url ? '<a href="' . esc_url( $proof_url ) . '" style="color:#3858e9;">' . esc_html__( 'View payment proof', 'direct-payments-for-woocommerce' ) . '</a>' : esc_html__( 'Not provided', 'direct-payments-for-woocommerce' ),
        ),
        'action_url'   => digages_payment_center_admin_order_url( $order ),
        'action_label' => __( 'Review payment', 'direct-payments-for-woocommerce' ),
    ) );

    wp_mail( digages_payment_center_admin_recipients(), $subject, $body, array( 'Content-Type: text/html; charset=UTF-8' ) );
}

/**
 * Save a transaction reference and/or payment proof.
 *
 * @param WC_Order $order Order object.
 * @return string Notice code.
 */
function digages_payment_center_save_payment( $order ) {
    if ( ! digages_payment_center_can_edit_payment( $order ) ) {
        return 'payment-locked';
    }

    $evidence  = function_exists( 'digages_payment_evidence_settings' ) ? digages_payment_evidence_settings() : array( 'screenshots' => true, 'reference' => true, 'none' => false );
    if ( $evidence['none'] ) {
        return 'payment-locked';
    }

    $reference = $evidence['reference'] && isset( $_POST['digages_transaction_reference'] )
        ? sanitize_text_field( wp_unslash( $_POST['digages_transaction_reference'] ) )
        : '';
    $reference = function_exists( 'mb_substr' ) ? mb_substr( $reference, 0, 190 ) : substr( $reference, 0, 190 );

    $has_file = isset( $_FILES['digages_payment_proof'] )
        && isset( $_FILES['digages_payment_proof']['error'] )
        && UPLOAD_ERR_NO_FILE !== (int) $_FILES['digages_payment_proof']['error'];

    if ( $has_file && ! $evidence['screenshots'] ) {
        return 'invalid-file';
    }

    if ( '' === $reference && ! $has_file ) {
        return 'missing-payment';
    }

    $proof_url              = (string) $order->get_meta( '_screenshot_file', true );
    $had_payment_submission = (bool) ( $proof_url || $order->get_meta( '_digages_transaction_reference', true ) );
    $replaced               = false;

    if ( $has_file ) {
        $file = $_FILES['digages_payment_proof'];
        if ( UPLOAD_ERR_OK !== (int) $file['error'] || empty( $file['tmp_name'] ) || (int) $file['size'] > 5 * MB_IN_BYTES ) {
            return 'invalid-file';
        }

        $allowed_mimes = array(
            'jpg|jpeg|jpe' => 'image/jpeg',
            'png'          => 'image/png',
            'webp'         => 'image/webp',
            'pdf'          => 'application/pdf',
        );
        $checked = wp_check_filetype_and_ext( $file['tmp_name'], sanitize_file_name( $file['name'] ), $allowed_mimes );
        if ( empty( $checked['ext'] ) || empty( $checked['type'] ) ) {
            return 'invalid-file';
        }

        require_once ABSPATH . 'wp-admin/includes/file.php';
        require_once ABSPATH . 'wp-admin/includes/image.php';
        require_once ABSPATH . 'wp-admin/includes/media.php';

        $attachment_id = media_handle_upload(
            'digages_payment_proof',
            0,
            array( 'post_title' => sprintf( 'Payment proof - order %s', $order->get_order_number() ) ),
            array( 'test_form' => false, 'mimes' => $allowed_mimes )
        );

        if ( is_wp_error( $attachment_id ) ) {
            return 'upload-failed';
        }

        $uploaded_url = wp_get_attachment_url( $attachment_id );
        if ( ! $uploaded_url ) {
            return 'upload-failed';
        }

        $replaced = (bool) $order->get_meta( '_screenshot_attachment_id', true );
        $proof_url = $uploaded_url;
        $order->update_meta_data( '_screenshot_file', esc_url_raw( $uploaded_url ) );
        $order->update_meta_data( '_screenshot_attachment_id', absint( $attachment_id ) );
        $order->update_meta_data( '_digages_payment_proof_updated_at', current_time( 'mysql' ) );
    }

    $old_reference = (string) $order->get_meta( '_digages_transaction_reference', true );
    if ( '' !== $reference ) {
        $order->update_meta_data( '_digages_transaction_reference', $reference );
    }

    $submitted_status = digages_payment_center_submitted_status();
    if ( $submitted_status && $order->get_status() !== $submitted_status ) {
        $valid_statuses = array_map( 'digages_payment_center_status_slug', array_keys( wc_get_order_statuses() ) );
        if ( in_array( $submitted_status, $valid_statuses, true ) ) {
            $order->set_status( $submitted_status );
        }
    }

    $changes = array();
    if ( $reference && $reference !== $old_reference ) {
        $changes[] = sprintf( 'transaction reference %s', $reference );
    }
    if ( $has_file ) {
        $changes[] = $replaced ? 'replacement payment proof' : 'payment proof';
    }

    if ( empty( $changes ) ) {
        $changes[] = 'payment details';
    }

    if ( function_exists( 'digages_add_payment_timeline_event' ) ) {
        if ( ! $had_payment_submission ) {
            digages_add_payment_timeline_event( $order->get_id(), 'payment_marked_sent', array( 'actor' => 'customer', 'source' => 'payment_center', 'unique' => true ) );
        }
        if ( $reference && $reference !== $old_reference ) {
            digages_add_payment_timeline_event(
                $order->get_id(),
                $old_reference ? 'payment_updated' : 'reference_submitted',
                array( 'actor' => 'customer', 'source' => 'payment_center', 'data' => $old_reference ? array( 'field' => 'transaction_reference' ) : array( 'reference' => $reference ) )
            );
        }
        if ( $has_file ) {
            digages_add_payment_timeline_event(
                $order->get_id(),
                $replaced ? 'payment_updated' : 'proof_uploaded',
                array( 'actor' => 'customer', 'source' => 'payment_center', 'data' => $replaced ? array( 'field' => 'payment_proof' ) : array( 'file_name' => wp_basename( wp_parse_url( $proof_url, PHP_URL_PATH ) ) ) )
            );
        }
        digages_add_payment_timeline_event( $order->get_id(), 'awaiting_verification', array( 'actor' => 'system', 'source' => 'payment_center', 'dedupe_seconds' => 300 ) );
    }

    $order->add_order_note( 'Customer submitted ' . implode( ' and ', $changes ) . ' through the Direct Payments Manage Payment.' );
    $order->save();

    digages_payment_center_notify_payment_submission( $order, $reference, $proof_url );
    return 'payment-saved';
}

/**
 * Send a customer message to the store and preserve it in order notes.
 *
 * @param WC_Order $order Order object.
 * @return string Notice code.
 */
function digages_payment_center_contact_admin( $order ) {
    $message = isset( $_POST['digages_payment_message'] )
        ? sanitize_textarea_field( wp_unslash( $_POST['digages_payment_message'] ) )
        : '';
    $message = function_exists( 'mb_substr' ) ? mb_substr( $message, 0, 2000 ) : substr( $message, 0, 2000 );

    if ( '' === trim( $message ) ) {
        return 'missing-message';
    }

    $requester = get_current_user_id() ? 'user-' . get_current_user_id() : 'guest-' . md5( $order->get_order_key() );
    $rate_key  = 'digages_pc_contact_' . md5( $order->get_id() . '|' . $requester );
    if ( get_transient( $rate_key ) ) {
        return 'message-rate-limit';
    }

    $subject = sprintf( 'Payment question about order #%s', $order->get_order_number() );
    $body    = digages_direct_payments_email_card( array(
        'eyebrow'      => __( 'Customer payment question', 'direct-payments-for-woocommerce' ),
        'amount'       => $order->get_formatted_order_total(),
        'title'        => sprintf( __( 'Question about order #%s', 'direct-payments-for-woocommerce' ), $order->get_order_number() ),
        'rows'         => array(
            __( 'Customer', 'direct-payments-for-woocommerce' ) => esc_html( $order->get_formatted_billing_full_name() ),
            __( 'Email', 'direct-payments-for-woocommerce' ) => esc_html( $order->get_billing_email() ),
            __( 'Order', 'direct-payments-for-woocommerce' ) => '#' . esc_html( $order->get_order_number() ),
        ),
        'message'      => nl2br( esc_html( $message ) ),
        'action_url'   => digages_payment_center_admin_order_url( $order ),
        'action_label' => __( 'Review order', 'direct-payments-for-woocommerce' ),
    ) );
    $headers = array( 'Content-Type: text/html; charset=UTF-8' );
    if ( is_email( $order->get_billing_email() ) ) {
        $headers[] = 'Reply-To: ' . $order->get_formatted_billing_full_name() . ' <' . $order->get_billing_email() . '>';
    }

    if ( ! wp_mail( digages_payment_center_admin_recipients(), $subject, $body, $headers ) ) {
        return 'message-failed';
    }

    set_transient( $rate_key, 1, MINUTE_IN_SECONDS );
    $order->add_order_note( "Customer payment question:\n" . $message );
    return 'message-sent';
}

/**
 * Process Payment Center forms and redirect to prevent duplicate submissions.
 */
function digages_payment_center_handle_post() {
    if ( 'POST' !== strtoupper( isset( $_SERVER['REQUEST_METHOD'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REQUEST_METHOD'] ) ) : '' ) || empty( $_POST['digages_pc_action'] ) ) {
        return;
    }

    $order_id = isset( $_POST['digages_order_id'] ) ? absint( $_POST['digages_order_id'] ) : 0;
    $action   = sanitize_key( wp_unslash( $_POST['digages_pc_action'] ) );
    $context  = isset( $_POST['digages_pc_context'] ) && 'guest' === sanitize_key( wp_unslash( $_POST['digages_pc_context'] ) ) ? 'guest' : 'account';
    $order    = wc_get_order( $order_id );
    $key      = digages_payment_center_requested_order_key();

    if ( ! $order || ! digages_payment_center_can_access_order( $order, $key ) ) {
        wp_die( esc_html__( 'You are not allowed to access this order.', 'direct-payments-for-woocommerce' ), '', array( 'response' => 403 ) );
    }

    $nonce        = isset( $_POST['digages_pc_nonce'] ) ? sanitize_text_field( wp_unslash( $_POST['digages_pc_nonce'] ) ) : '';
    $nonce_action = 'contact_admin' === $action ? 'digages_contact_admin_' . $order_id : 'digages_save_payment_' . $order_id;
    $notice       = 'invalid-request';

    if ( wp_verify_nonce( $nonce, $nonce_action ) ) {
        if ( 'save_payment' === $action ) {
            $notice = digages_payment_center_save_payment( $order );
        } elseif ( 'contact_admin' === $action && digages_payment_center_contact_enabled() ) {
            $notice = digages_payment_center_contact_admin( $order );
        }
    }

    $redirect = digages_payment_center_order_url( $order, 'guest' === $context );
    wp_safe_redirect( add_query_arg( 'payment-center-notice', $notice, $redirect ) );
    exit;
}
add_action( 'template_redirect', 'digages_payment_center_handle_post', 3 );


/** Return the active Direct Invoices browser PDF engine paths. */
function digages_payment_center_invoice_engine() {
    $active_file = function_exists( 'digages_direct_invoices_active_plugin_file' ) ? digages_direct_invoices_active_plugin_file() : '';
    $folders     = array();
    if ( $active_file ) {
        $folder = strtok( $active_file, '/' );
        if ( $folder ) {
            $folders[] = $folder;
        }
    }
    $folders = array_unique( array_merge( $folders, array( 'digages-direct-invoices', 'digages-direct-invoices-pro' ) ) );
    foreach ( $folders as $folder ) {
        $engine_dir = trailingslashit( WP_PLUGIN_DIR ) . trailingslashit( $folder );
        if ( file_exists( $engine_dir . 'assets/js/pdf-engine.js' ) && file_exists( $engine_dir . 'assets/js/pdf-download.js' ) ) {
            return array(
                'dir' => $engine_dir,
                'url' => trailingslashit( WP_PLUGIN_URL ) . trailingslashit( $folder ),
            );
        }
    }
    return false;
}

/** Check that the merchant enabled receipts and a PDF engine is available. */
function digages_payment_center_receipts_enabled() {
    return function_exists( 'digages_receipt_downloads_enabled' )
        && digages_receipt_downloads_enabled()
        && function_exists( 'digages_direct_invoices_is_available' )
        && digages_direct_invoices_is_available()
        && false !== digages_payment_center_invoice_engine();
}

/**
 * Send receipt HTML through the Digages Direct Invoices browser PDF engine.
 *
 * @param string $html     Receipt document HTML.
 * @param string $filename PDF download filename.
 */
function digages_payment_center_output_pdf( $html, $filename ) {
    $engine = digages_payment_center_invoice_engine();
    if ( ! $engine ) {
        wp_die( esc_html__( 'The Digages Direct Invoices PDF engine is not available.', 'direct-payments-for-woocommerce' ), '', array( 'response' => 503 ) );
    }

    $engine_dir = $engine['dir'];
    $engine_url = $engine['url'];
    $version    = (string) filemtime( $engine_dir . 'assets/js/pdf-engine.js' );
    wp_register_style( 'digages-payment-receipt-pdf-download', $engine_url . 'assets/css/pdf-download.css', array(), $version );
    wp_register_script( 'digages-payment-receipt-pdf-engine', $engine_url . 'assets/js/pdf-engine.js', array(), $version, true );
    wp_register_script( 'digages-payment-receipt-pdf-download', $engine_url . 'assets/js/pdf-download.js', array( 'digages-payment-receipt-pdf-engine' ), $version, true );
    wp_localize_script( 'digages-payment-receipt-pdf-download', 'digages_direct_invoices_pdf_download', array(
        'html'            => $html,
        'filename'        => sanitize_file_name( $filename ),
        'success_message' => __( 'PDF downloaded. You can close this tab.', 'direct-payments-for-woocommerce' ),
        'error_message'   => __( 'PDF generation failed in this browser. Please try again.', 'direct-payments-for-woocommerce' ),
    ) );
    wp_enqueue_style( 'digages-payment-receipt-pdf-download' );
    wp_enqueue_script( 'digages-payment-receipt-pdf-download' );
    wp_add_inline_script(
        'digages-payment-receipt-pdf-download',
        "(function(){var status=document.getElementById('ddi-pdf-status');if(!status){return;}var success=(window.digages_direct_invoices_pdf_download||{}).success_message||'PDF downloaded. You can close this tab.';var closeOnSuccess=function(){if(status.textContent.trim()===success){window.setTimeout(function(){window.close();},900);}};if(window.MutationObserver){new MutationObserver(closeOnSuccess).observe(status,{childList:true,characterData:true,subtree:true});}closeOnSuccess();})();",
        'after'
    );

    nocache_headers();
    header( 'Content-Type: text/html; charset=UTF-8' );
    ?>
    <!doctype html><html><head><meta charset="utf-8"><title><?php echo esc_html( $filename ); ?></title><?php wp_print_styles( 'digages-payment-receipt-pdf-download' ); ?></head><body><div class="ddi-pdf-download-status" id="ddi-pdf-status"><?php esc_html_e( 'Preparing your PDF...', 'direct-payments-for-woocommerce' ); ?></div><?php wp_print_scripts( array( 'digages-payment-receipt-pdf-engine', 'digages-payment-receipt-pdf-download' ) ); ?></body></html>
    <?php
    exit;
}

/** Download a confirmed payment receipt as a generated PDF. */
function digages_payment_center_download_receipt() {
    $order_id = isset( $_GET['digages_payment_receipt'] ) ? absint( $_GET['digages_payment_receipt'] ) : 0;
    if ( ! $order_id ) {
        return;
    }

    if ( ! digages_payment_center_receipts_enabled() ) {
        wp_die( esc_html__( 'Payment receipt downloads are not enabled for this store.', 'direct-payments-for-woocommerce' ), '', array( 'response' => 403 ) );
    }

    $order = wc_get_order( $order_id );
    $key   = digages_payment_center_requested_order_key();
    $nonce = isset( $_GET['_wpnonce'] ) ? sanitize_text_field( wp_unslash( $_GET['_wpnonce'] ) ) : '';

    if ( ! $order || ! digages_payment_center_can_access_order( $order, $key ) ) {
        wp_die( esc_html__( 'You are not allowed to download this receipt.', 'direct-payments-for-woocommerce' ), '', array( 'response' => 403 ) );
    }

    if ( ! digages_payment_center_is_confirmed( $order ) ) {
        wp_die( esc_html__( 'A receipt is available only after payment confirmation.', 'direct-payments-for-woocommerce' ), '', array( 'response' => 409 ) );
    }

    $nonce_action = 'digages_payment_receipt_' . $order_id . '_' . $order->get_order_key();
    if ( ! wp_verify_nonce( $nonce, $nonce_action ) ) {
        wp_die( esc_html__( 'The receipt link is invalid or has expired.', 'direct-payments-for-woocommerce' ), '', array( 'response' => 403 ) );
    }

    $reference = (string) $order->get_meta( '_digages_transaction_reference', true );
    ob_start();
    ?>
    <!doctype html>
    <html lang="<?php echo esc_attr( get_bloginfo( 'language' ) ); ?>">
    <head>
        <meta charset="<?php bloginfo( 'charset' ); ?>">
        <title><?php echo esc_html( sprintf( __( 'Payment receipt for order #%s', 'direct-payments-for-woocommerce' ), $order->get_order_number() ) ); ?></title>
        <style>body{font-family:Arial,sans-serif;color:#1d2327;max-width:760px;margin:40px auto;padding:0 24px}h1{margin-bottom:6px}.muted{color:#646970}.summary{border:1px solid #dcdcde;border-radius:8px;padding:20px;margin:24px 0}.row{display:flex;justify-content:space-between;gap:20px;padding:8px 0;border-bottom:1px solid #f0f0f1}.row:last-child{border:0}.confirmed{color:#008a20;font-weight:700}table{width:100%;border-collapse:collapse;margin:24px 0}th,td{text-align:left;padding:10px;border-bottom:1px solid #dcdcde}th:last-child,td:last-child{text-align:right}.footer{margin-top:40px;font-size:12px;color:#646970}@media print{body{margin:0}}</style>
    </head>
    <body>
        <h1><?php esc_html_e( 'Payment receipt', 'direct-payments-for-woocommerce' ); ?></h1>
        <p class="muted"><?php echo esc_html( get_bloginfo( 'name' ) ); ?></p>
        <div class="summary">
            <div class="row"><span><?php esc_html_e( 'Order', 'direct-payments-for-woocommerce' ); ?></span><strong>#<?php echo esc_html( $order->get_order_number() ); ?></strong></div>
            <div class="row"><span><?php esc_html_e( 'Customer', 'direct-payments-for-woocommerce' ); ?></span><strong><?php echo esc_html( $order->get_formatted_billing_full_name() ); ?></strong></div>
            <div class="row"><span><?php esc_html_e( 'Payment status', 'direct-payments-for-woocommerce' ); ?></span><strong class="confirmed"><?php esc_html_e( 'Confirmed', 'direct-payments-for-woocommerce' ); ?></strong></div>
            <div class="row"><span><?php esc_html_e( 'Payment method', 'direct-payments-for-woocommerce' ); ?></span><strong><?php echo esc_html( $order->get_payment_method_title() ); ?></strong></div>
            <div class="row"><span><?php esc_html_e( 'Transaction reference', 'direct-payments-for-woocommerce' ); ?></span><strong><?php echo $reference ? esc_html( $reference ) : '&mdash;'; ?></strong></div>
            <div class="row"><span><?php esc_html_e( 'Order date', 'direct-payments-for-woocommerce' ); ?></span><strong><?php echo esc_html( wc_format_datetime( $order->get_date_created() ) ); ?></strong></div>
        </div>
        <table>
            <thead><tr><th><?php esc_html_e( 'Item', 'direct-payments-for-woocommerce' ); ?></th><th><?php esc_html_e( 'Total', 'direct-payments-for-woocommerce' ); ?></th></tr></thead>
            <tbody>
            <?php foreach ( $order->get_items() as $item ) : ?>
                <tr><td><?php echo esc_html( $item->get_name() ); ?> &times; <?php echo esc_html( $item->get_quantity() ); ?></td><td><?php echo wp_kses_post( $order->get_formatted_line_subtotal( $item ) ); ?></td></tr>
            <?php endforeach; ?>
                <tr><th><?php esc_html_e( 'Order total', 'direct-payments-for-woocommerce' ); ?></th><th><?php echo wp_kses_post( $order->get_formatted_order_total() ); ?></th></tr>
            </tbody>
        </table>
        <p class="footer"><?php echo esc_html( sprintf( __( 'Generated by %s on %s.', 'direct-payments-for-woocommerce' ), get_bloginfo( 'name' ), wp_date( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ) ) ) ); ?></p>
    </body>
    </html>
    <?php
    $html = ob_get_clean();
    digages_payment_center_output_pdf( $html, 'payment-receipt-order-' . sanitize_file_name( $order->get_order_number() ) . '.pdf' );
    exit;
}
add_action( 'template_redirect', 'digages_payment_center_download_receipt', 2 );

/**
 * Render the guest Payment Center route using the active theme.
 */
function digages_payment_center_render_guest_route() {
    $order_id = absint( get_query_var( 'digages_payment_center_order' ) );
    if ( ! $order_id ) {
        return;
    }

    $order = wc_get_order( $order_id );
    if ( ! $order || ! digages_payment_center_can_access_order( $order ) ) {
        wp_die( esc_html__( 'This Manage Payment link is invalid or has expired.', 'direct-payments-for-woocommerce' ), '', array( 'response' => 403 ) );
    }

    status_header( 200 );
    nocache_headers();
    get_header();
    echo '<main id="primary" class="site-main digages-pc-guest-shell">';
    digages_payment_center_render_workspace_page( $order, true );
    echo '</main>';
    get_footer();
    exit;
}
add_action( 'template_redirect', 'digages_payment_center_render_guest_route', 10 );

/**
 * Give the secure guest screen an accurate browser title.
 *
 * @param string $title Existing title.
 * @return string
 */
function digages_payment_center_document_title( $title ) {
    $order_id = absint( get_query_var( 'digages_payment_center_order' ) );
    if ( ! $order_id ) {
        return $title;
    }

    $order = wc_get_order( $order_id );
    if ( ! $order || ! digages_payment_center_can_access_order( $order ) ) {
        return $title;
    }

    return sprintf( __( 'Manage Payment - Order #%s', 'direct-payments-for-woocommerce' ), $order->get_order_number() );
}
add_filter( 'pre_get_document_title', 'digages_payment_center_document_title' );

/**
 * Keep order-key Payment Center pages out of search indexes.
 *
 * @param array $robots Robots directives.
 * @return array
 */
function digages_payment_center_noindex_guest_route( $robots ) {
    if ( absint( get_query_var( 'digages_payment_center_order' ) ) ) {
        $robots['noindex']  = true;
        $robots['nofollow'] = true;
    }

    return $robots;
}
add_filter( 'wp_robots', 'digages_payment_center_noindex_guest_route' );

/**
 * Add a Payment Center action to the standard My Account order list.
 *
 * @param array    $actions Existing actions.
 * @param WC_Order $order   Order object.
 * @return array
 */
function digages_payment_center_my_orders_action( $actions, $order ) {
    if ( digages_payment_center_is_direct_order( $order ) && ! digages_payment_center_is_terminal( $order ) ) {
        $actions['digages-payment-center'] = array(
            'url'  => digages_payment_center_account_url( $order ),
            'name' => __( 'Manage Payment', 'direct-payments-for-woocommerce' ),
        );
    }

    return $actions;
}
add_filter( 'woocommerce_my_account_my_orders_actions', 'digages_payment_center_my_orders_action', 20, 2 );

/**
 * Add a Payment Center link below order details for customers and guests.
 *
 * @param WC_Order $order Order object.
 */
function digages_payment_center_order_details_link( $order ) {
    if ( ! digages_payment_center_is_direct_order( $order ) || ! digages_payment_center_can_access_order( $order ) ) {
        return;
    }

    $url = digages_payment_center_order_url( $order, ! is_user_logged_in() );
   // echo '<p class="digages-payment-center-order-link"><a class="button" href="' . esc_url( $url ) . '">' . esc_html__( 'Manage direct payment', 'direct-payments-for-woocommerce' ) . '</a></p>';
}
add_action( 'woocommerce_order_details_after_order_table', 'digages_payment_center_order_details_link', 20 );
