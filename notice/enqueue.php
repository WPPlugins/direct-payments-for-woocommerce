<?php
if ( ! defined( 'ABSPATH' ) ) { exit; }
?>
<?php
function digages_notice_enqueue_admin_scripts($hook) {
    // if ($hook !== 'index.php') {
    //     return;
    // }

    wp_enqueue_style('digages-notice-css', plugin_dir_url(__FILE__) . 'css/notice.css', array(), digages_woodp_asset_version(), 'all');
    wp_enqueue_script('digages-admin-script', plugin_dir_url(__FILE__) . 'js/digages-admin.js', ['jquery'], digages_woodp_asset_version( __DIR__ . '/js/digages-admin.js' ), true);
    wp_localize_script('digages-admin-script', 'digagesAdmin', [
        'ajaxurl'  => admin_url('admin-ajax.php'),
        'security' => wp_create_nonce('digages-dismiss-notice')
    ]);
}
add_action('admin_enqueue_scripts', 'digages_notice_enqueue_admin_scripts');

/**
 * Build a nonce-protected fallback URL for dismissing a plugin notice.
 * The JavaScript handler uses AJAX, while this URL keeps dismissal working
 * when scripts are unavailable or the AJAX request fails.
 */
function digages_notice_dismiss_url( $notice ) {
    return wp_nonce_url(
        add_query_arg( 'digages_dismiss_notice', sanitize_key( $notice ) ),
        'digages-dismiss-notice-' . sanitize_key( $notice ),
        'digages_notice_nonce'
    );
}

/** Handle the non-JavaScript notice dismissal fallback. */
function digages_notice_handle_dismiss_fallback() {
    if ( empty( $_GET['digages_dismiss_notice'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
        return;
    }

    $notice = sanitize_key( wp_unslash( $_GET['digages_dismiss_notice'] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
    $notices = array(
        'firstpay'   => 'digages_plugin_notice_dismissed_firstpay',
        'tenpay'     => 'digages_plugin_notice_dismissed_tenpay',
        'hundredpay' => 'digages_plugin_notice_dismissed_hundredpay',
    );

    if ( ! isset( $notices[ $notice ] ) || ! current_user_can( 'read' ) ) {
        return;
    }

    check_admin_referer( 'digages-dismiss-notice-' . $notice, 'digages_notice_nonce' );
    update_user_meta( get_current_user_id(), $notices[ $notice ], true );

    wp_safe_redirect( remove_query_arg( array( 'digages_dismiss_notice', 'digages_notice_nonce' ) ) );
    exit;
}
add_action( 'admin_init', 'digages_notice_handle_dismiss_fallback' );
?>
