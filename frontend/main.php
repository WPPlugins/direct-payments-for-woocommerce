<?php
if ( ! defined( 'ABSPATH' ) ) exit; // Exit if accessed directly

function digages_render_direct_payment_modal() {
    static $rendered = false;
    if ( $rendered ) return;
    $rendered = true;
    $nonce = wp_create_nonce('digages_add_order_to_cart_nonce');

    remove_filter('the_content', 'wpautop');
    remove_filter('the_content', 'wptexturize');
    ?>
    <div id="exampleModal" class="digages_popup" style="z-index: 999999 !important;">
        <div class="digagesmaincontainer">
            <div class="digages_popup-contentw depopmet lsastum digagesmaincenter" style="background-color: transparent;border-color:transparent;border-radius: 0px !important;">
                <div class="digages-container" style="z-index: 9999;display: flex; justify-content: center;">
                    <div class="rowt">
                        <div class="colt-12 colt-sm-12 colt-md-12 colt-lg-12" style="z-index: 9999;">
                            <div class="digages-woodp-pop-main-container">
                                <div class="digages_popmodal3k"><?php digages_display_enabled_payment_methods(); ?></div>
                                <button
                                    type="button"
                                    class="digages-checkout-popup-close digage_stylecursor digages_add-order-to-cart-button digagesclosex"
                                    data-nonce="<?php echo esc_attr($nonce); ?>"
                                    aria-label="<?php esc_attr_e('Close payment details', 'direct-payments-for-woocommerce'); ?>"
                                ><i class="bi bi-x" aria-hidden="true"></i></button>
                                <dialog class="digages-cancel-payment-dialog" aria-labelledby="digages-cancel-payment-title">
                                    <p id="digages-cancel-payment-title"><?php esc_html_e( "Your payment hasn’t been completed yet. Select how you’d like to proceed.", 'direct-payments-for-woocommerce' ); ?></p>
                                    <button type="button" value="keep" autofocus><?php esc_html_e( 'Continue with payment', 'direct-payments-for-woocommerce' ); ?></button>
                                    <button type="button" value="cancel"><?php esc_html_e( 'Cancel order and restore cart', 'direct-payments-for-woocommerce' ); ?></button>
                                </dialog>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <?php
}

function digages_add_bank_transfer_modal_to_checkout() {
    if ( function_exists('is_checkout') && is_checkout() && ! is_order_received_page() ) {
        digages_render_direct_payment_modal();
    }
}
// Checkout review fragments are replaced repeatedly by WooCommerce and themes.
// Render the popup once outside those fragments, before footer scripts print.
add_action('wp_footer', 'digages_add_bank_transfer_modal_to_checkout', 5);
?>
