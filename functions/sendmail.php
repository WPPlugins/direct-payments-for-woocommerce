<?php
if ( ! defined( 'ABSPATH' ) ) exit; // Exit if accessed directly
// Register custom endpoint to handle order confirmation/cancellation
class Digages_Email_Order_Status_Update_URL {
    
    public function __construct() {
        add_action( 'init', [ $this, 'add_custom_rewrite_rules' ] );
         add_action( 'template_redirect', [ $this, 'process_order_status_update' ] );
         add_filter( 'query_vars', [ $this, 'add_query_vars' ] );
    }

    // Only register rewrite rules — no flush here!
    public function add_custom_rewrite_rules() {
        add_rewrite_rule( '^digages-email-confirm-order/([0-9]+)/?$', 'index.php?order_id=$matches[1]&order_action=confirm', 'top' );
        add_rewrite_rule( '^digages-email-cancel-order/([0-9]+)/?$', 'index.php?order_id=$matches[1]&order_action=cancel', 'top' );
    }


    // Register custom query vars
    public function add_query_vars( $vars ) {
        $vars[] = 'order_id';
        $vars[] = 'order_action';
        return $vars;
    }

    /** Opening an email link only displays the action. A manager must submit the form. */
    public function process_order_status_update() {
        $order_id = absint( get_query_var( 'order_id' ) );
        $action   = get_query_var( 'order_action' );
        if ( ! $order_id || ! in_array( $action, array( 'confirm', 'cancel' ), true ) ) {
            return;
        }
        if ( ! current_user_can( 'manage_woocommerce' ) ) {
            wp_die( esc_html__( 'You are not allowed to manage this payment.', 'direct-payments-for-woocommerce' ), '', array( 'response' => 403 ) );
        }

        $order = wc_get_order( $order_id );
        if ( ! digages_payment_center_is_direct_order( $order ) ) {
            wp_die( esc_html__( 'Invalid Order ID.', 'direct-payments-for-woocommerce' ), '', array( 'response' => 404 ) );
        }

        $current_status = $order->get_status();
        $nonce_action   = "digages_email_order_{$order_id}_{$action}_{$current_status}";
        $confirmed      = digages_woodp_workflow_status( digages_woodp_get_option( 'payment_confirmed', 'wc-processing' ) );
        $cancelled      = digages_get_cancelled_order_status_slug();
        $target         = 'confirm' === $action ? $confirmed : $cancelled;
        $dashboard      = admin_url( 'admin.php?page=digages-direct-payments' );

        if ( 'POST' === $_SERVER['REQUEST_METHOD'] ) {
            $nonce = isset( $_POST['_wpnonce'] ) ? sanitize_text_field( wp_unslash( $_POST['_wpnonce'] ) ) : '';
            if ( ! wp_verify_nonce( $nonce, $nonce_action ) ) {
                wp_die( esc_html__( 'The request expired or the order status changed. Open the email link again to review the current status.', 'direct-payments-for-woocommerce' ), '', array( 'response' => 403 ) );
            }
            $resource = 'order_' . $order_id;
            $lock     = digages_woodp_acquire_workflow_lock( $resource );
            if ( ! $lock ) {
                wp_die( esc_html__( 'This order is being updated. Please try again.', 'direct-payments-for-woocommerce' ), '', array( 'response' => 409 ) );
            }
            try {
                $fresh = digages_woodp_workflow_fresh_order( $order_id );
                $updated = $fresh && $current_status === $fresh->get_status() && (
                    $current_status === $target || $fresh->update_status( $target, 'Order updated from the Direct Payments email confirmation form.' )
                );
            } finally {
                digages_woodp_release_workflow_lock( $resource, $lock );
            }
            if ( ! $updated ) {
                wp_die( esc_html__( 'The order could not be updated. Review its current status before trying again.', 'direct-payments-for-woocommerce' ), '', array( 'response' => 409 ) );
            }
            wp_safe_redirect( $dashboard, 303 );
            exit;
        }

        $label = 'confirm' === $action ? __( 'Confirm payment', 'direct-payments-for-woocommerce' ) : __( 'Cancel payment', 'direct-payments-for-woocommerce' );
        nocache_headers();
        ob_start();
        ?>
        <h1><?php echo esc_html( $label ); ?></h1>
        <p><?php echo esc_html( sprintf( __( 'Order #%1$s is currently %2$s.', 'direct-payments-for-woocommerce' ), $order->get_order_number(), wc_get_order_status_name( $current_status ) ) ); ?></p>
        <form method="post">
            <?php wp_nonce_field( $nonce_action ); ?>
            <p><button type="submit" class="button button-primary"><?php echo esc_html( $label ); ?></button></p>
        </form>
        <p><a href="<?php echo esc_url( $dashboard ); ?>"><?php esc_html_e( 'View Direct Payments', 'direct-payments-for-woocommerce' ); ?></a></p>
        <?php
        wp_die( ob_get_clean(), esc_html( $label ), array( 'response' => 200 ) );
    }

}

new Digages_Email_Order_Status_Update_URL();


// Flush rewrite rules only once on plugin activation
function digages_email_order_status_activate() {
    $handler = new Digages_Email_Order_Status_Update_URL();
    $handler->add_custom_rewrite_rules();
    flush_rewrite_rules();
}
//register_activation_hook( __FILE__, 'digages_email_order_status_activate' );

// Clean up on deactivation
function digages_email_order_status_deactivate() {
    flush_rewrite_rules();
}
//register_deactivation_hook( __FILE__, 'digages_email_order_status_deactivate' );


?>
