<?php
if ( ! defined( 'ABSPATH' ) ) { exit; }


add_action('wp_ajax_digages_update_interest_woodp', 'digages_update_interest_woodp');
function digages_update_interest_woodp() {
    check_ajax_referer('digages_interest_nonce', '_ajax_nonce');

    if (!current_user_can('manage_options')) {
        wp_send_json_error(__( 'Unauthorized access', 'direct-payments-for-woocommerce' ));
    }
    //error_log('post data is:');
    //error_log(print_r($_POST, true)); // Check what data is received

    $interests = isset($_POST['interests']) ? sanitize_text_field( wp_unslash( $_POST['interests'] ) ) : [];

    update_option('digages_wdpp_onboard_interest', $interests);

    wp_send_json_success();
}

?>