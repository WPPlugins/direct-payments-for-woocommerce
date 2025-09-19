<?php

// phpcs:disable 

function digages_data_usage_notice_help_improve() {
    $data_usage = get_option('digages_wdpp_data_usage');
    $data_usage_second = get_option('digages_wdpp_data_usage_second');
    $optional_proof = get_option('digages_wdpp_optional_telegramnot'); 
    $current_version = '2.2.4'; // your plugin's current version
    $saved_version = get_option('digages_woodp_option_plugin_version');

    // Never include if data_usage is 'yes'
    if ($data_usage === 'yes') {
        return;
    }

    // Never include if data_usage_second is 'wont'
    if ($data_usage_second === 'wont') {
        return;
    }

    // If optional proof is 'no', include only if saved_version <= current_version
    if ($optional_proof === 'no') {
        if ($saved_version <= $current_version) {
            include(plugin_dir_path(__FILE__) . 'templates/help-improve.php');
        }
        return;
    }

    // If both data usage and data usage second are 'no', and proof is yes
    if ($data_usage === 'no' && $data_usage_second === 'no' && $optional_proof === 'yes') {
        include(plugin_dir_path(__FILE__) . 'templates/help-improve.php');
        return;
    }

    // All other cases — do not include
}


function digages_handle_data_usage_actions_help_improve() {
    if (!is_admin() || !current_user_can('manage_options')) return;

    if (isset($_GET['digages_data_usage_action'])) {
        $action = sanitize_text_field($_GET['digages_data_usage_action']);

        if ($action === 'yes') {
            update_option('digages_wdpp_data_usage', 'yes');
            update_option('digages_wdpp_data_usage_second', 'yes');
        } elseif ($action === 'no') {
            update_option('digages_wdpp_data_usage', 'no');
            update_option('digages_wdpp_data_usage_second', 'wont');
        }

        // Redirect to remove query param
        wp_redirect(remove_query_arg('digages_data_usage_action'));
        exit;
    }
}
?>
<?php // phpcs:enable ?> 
