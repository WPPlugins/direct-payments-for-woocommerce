<?php
if ( ! defined( 'ABSPATH' ) ) { exit; }

function digages_optional_proof_notice_optional_proof() { 
    
       $current_version = '2.1.4'; // your plugin's current version
    $saved_version = get_option('digages_woodp_option_plugin_version');

    if (get_option('digages_wdpp_optional_analytics') === 'yes') { 
        return;
    }
    elseif ($saved_version <= $current_version) {
         return;
    }
    else
          {
    // Include the template to display the notice
    include(plugin_dir_path(__FILE__) . 'templates/optional-proof.php');

        }

}

function digages_handle_optional_proof_actions_optional_proof() {

    // Security: Only run for admins
    if (!is_admin() || !current_user_can('manage_options')) {
        return;
    }

    // Check if the action param exists
    if (isset($_GET['digages_optional_proof_action'])) {

        // Verify nonce
        if (!isset($_GET['_wpnonce']) || !wp_verify_nonce(sanitize_text_field(wp_unslash($_GET['_wpnonce'])), 'digages_direct_payments_nonce')) {
            wp_die(esc_html__('Security check failed. Please refresh and try again.', 'direct-payments-for-woocommerce'));
        }

        // Safely get the action value
        $action = sanitize_text_field(wp_unslash($_GET['digages_optional_proof_action']));

        // Perform your logic
        if ($action === 'yes') {
            update_option('digages_wdpp_optional_analytics', 'yes');
        }

        // Redirect to clean up URL
        wp_safe_redirect(remove_query_arg(['digages_optional_proof_action', '_wpnonce']));
        exit;
    }
}
