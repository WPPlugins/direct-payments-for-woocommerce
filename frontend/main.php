<?php
if ( ! defined( 'ABSPATH' ) ) exit; // Exit if accessed directly

function digages_render_direct_payment_modal() {
    $nonce = wp_create_nonce('digages_add_order_to_cart_nonce');

    remove_filter('the_content', 'wpautop');
    remove_filter('the_content', 'wptexturize');
    ?>
    <div id="exampleModal" class="digages_popup" style="z-index: 999999 !important;"><div class="digagesmaincontainer"><div class="digages_popup-contentw depopmet lsastum digagesmaincenter" style="background-color: transparent;border-color:transparent;border-radius: 0px !important;"><div class="digages-container" style="z-index: 9999;display: flex; justify-content: center;"><div class="rowt"><div class="colt-12 colt-sm-12 colt-md-12 colt-lg-12" style="z-index: 9999;"><div class="digages-woodp-pop-main-container"><div class="digages_popmodal3k"><?php digages_display_enabled_payment_methods(); ?></div><div class="d-none d-sm-block"><i class="bi bi-x digage_stylecursor digages_add-order-to-cart-button digagesclosex" style="color: #fff;" data-nonce="<?php echo esc_attr($nonce); ?>"></i></div></div></div></div></div></div></div></div>
    <?php
}

function digages_add_bank_transfer_modal_to_checkout() {
    digages_render_direct_payment_modal();
}
add_action('woocommerce_review_order_before_submit', 'digages_add_bank_transfer_modal_to_checkout');
?>
