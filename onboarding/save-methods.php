<?php
if ( ! defined( 'ABSPATH' ) ) { exit; }



add_action('wp_ajax_digages_admin_script_onboaard_methods_update', 'digages_admin_script_onboaard_methods_update');
function digages_admin_script_onboaard_methods_update() {
    check_ajax_referer('digages_update_settings_nonce');

    if (!current_user_can('manage_options')) {
        wp_send_json_error(__( 'Unauthorized access', 'direct-payments-for-woocommerce' ));
    }

    $settings = array();
    if (isset($_POST['settings']) && is_array($_POST['settings'])) {
        $settings = array_map('sanitize_text_field', wp_unslash($_POST['settings']));
    }

    $updated_settings = get_option('woocommerce_digages_direct_payments_settings', array());
    if (!is_array($updated_settings)) {
        $updated_settings = array();
    }

    // Update settings with defaults if not checked
    $updated_settings['enable_bank_transfers'] = (isset($settings['enable_bank_transfers']) && 'yes' === $settings['enable_bank_transfers']) ? 'yes' : 'no';
    $updated_settings['enable_mobile_money'] = (isset($settings['enable_mobile_money']) && 'yes' === $settings['enable_mobile_money']) ? 'yes' : 'no';
    $updated_settings['enable_crypto_money'] = (isset($settings['enable_crypto_money']) && 'yes' === $settings['enable_crypto_money']) ? 'yes' : 'no';
    $updated_settings['enable_p2p_payments'] = (isset($settings['enable_p2p_payments']) && 'yes' === $settings['enable_p2p_payments']) ? 'yes' : 'no';

    // Enable the WooCommerce gateway itself so checkout can use the selected method immediately.
    $updated_settings['enabled'] = 'yes';
    
    update_option('woocommerce_digages_direct_payments_settings', $updated_settings);

    wp_send_json_success();
}


?>
