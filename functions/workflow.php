<?php 
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Get WooCommerce order statuses
 */
function digages_woodp_get_order_statuses() {
    if ( ! function_exists( 'wc_get_order_statuses' ) ) {
        return [];
    }

    $statuses = wc_get_order_statuses();

    // Remove test status
    if ( isset( $statuses['wc-digagestest'] ) ) {
        unset( $statuses['wc-digagestest'] );
    }

    return $statuses;
}


/**
 * Get option with default
 */
function digages_woodp_get_option( $key, $default ) {
    $value = get_option( DIGAGES_WOODP_PREFIX . $key );
    return $value !== false ? $value : $default;
}

/**
 * Handle form submission
 */
function digages_woodp_handle_form_submission() {

    if ( ! isset( $_POST['digages_woodp_nonce'] ) ) {
        return;
    }

    if ( ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['digages_woodp_nonce'] ) ), 'digages_woodp_save_settings' ) ) {
        return;
    }


    if ( ! current_user_can( 'manage_options' ) ) {
        return;
    }

    $fields = [
        'before_payment',
        'payment_sent',
        'payment_confirmed',
        'payment_cancelled',
        'abandoned_time_value',
        'abandoned_time_unit',
        'abandoned_status',
        'cleanup_time_value',
        'cleanup_time_unit',
    ];

    foreach ( $fields as $field ) {
        if ( isset( $_POST[ $field ] ) ) {
            update_option(
                DIGAGES_WOODP_PREFIX . $field,
                sanitize_text_field( wp_unslash( $_POST[ $field ] ))
            );
        }
    }

    update_option(
        DIGAGES_WOODP_PREFIX . 'recover_abandoned_payments',
        defined( 'DIGAGES_DIRECT_PAYMENTS_IS_PRO' ) && DIGAGES_DIRECT_PAYMENTS_IS_PRO && isset( $_POST['recover_abandoned_payments'] ) ? 'yes' : 'no' // phpcs:ignore WordPress.Security.NonceVerification.Missing -- Verified above.
    );

    digages_payment_evidence_save_preferences();
    if ( function_exists( 'digages_payment_timeline_save_preferences' ) ) {
        digages_payment_timeline_save_preferences();
    }

    add_settings_error(
        'digages_woodp_messages',
        'digages_woodp_message',
        'Settings saved.',
        'updated'
    );
}
//add_action( 'admin_init', 'digages_woodp_handle_form_submission' );

/**
 * Time units select options
 */
function digages_woodp_time_units( $selected ) {
    $units = [
        'minutes' => 'Minutes',
        'hours'   => 'Hours',
        'days'    => 'Days',
        'weeks'   => 'Weeks',
        'month'   => 'Month',
        'year'    => 'Year',
    ];

    foreach ( $units as $key => $label ) {
        printf(
            ( '<option value="%s" %s>' . esc_html__( '%s', 'direct-payments-for-woocommerce' ) . '</option>' ),
            esc_attr( $key ),
            selected( $selected, $key, false ),
            esc_html( $label )
        );
    }
}


