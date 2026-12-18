<?php
/** Keep site-wide WordPress notices out of Digages plugin screens. */
defined( 'ABSPATH' ) || exit;

if ( ! function_exists( 'digages_admin_workspace_hide_global_notices' ) ) {
    /** Match menu families and the WooCommerce sections that host these plugins. */
    function digages_admin_workspace_is_plugin_screen( $page, $section ) {
        if ( 'wc-settings' === $page ) {
            return in_array( $section, array( 'digages_direct_payments', 'digages_aplwoo_local_shipping' ), true );
        }

        return 1 === preg_match(
            '/^(?:direct-payments?|digages-direct-payments|digages[-_]direct[-_]invoices|digages[-_]aplwoo|digages-wallet|digages-engraver|digages-restock-alert|digages-psas|digages-role-manager|digages-rm|digages-wp-website-monitor|digages-svg|digages-woodp-onboarding|digages-manage-forms|digages-custom-forms)(?:[-_]|$)/',
            $page
        );
    }

    function digages_admin_workspace_hide_global_notices() {
        global $plugin_page;

        // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only screen selection.
        $section = sanitize_key( wp_unslash( $_GET['section'] ?? '' ) );
        $page = sanitize_key( $plugin_page ?? '' );
        if ( ! digages_admin_workspace_is_plugin_screen( $page, $section ) ) {
            return;
        }

        // Keep feedback from an action on this screen, such as a saved role or denied edit.
        $feedback = array();
        if ( 'digages-role-manager' === $page || 0 === strpos( $page, 'digages-rm-' ) ) {
            $feedback[] = 'digages_role_manager_admin_notice';
        }
        if ( 'digages-engraver' === $page || 0 === strpos( $page, 'digages-engraver-' ) ) {
            $feedback[] = 'digages_engraver_render_permission_notice';
        }
        if ( 'digages-direct-payments' === $page ) {
            $feedback[] = 'digages_woodp_missing_payment_details_notice';
        }

        $feedback_priorities = array();
        foreach ( $feedback as $callback ) {
            $priority = has_action( 'admin_notices', $callback );
            if ( false !== $priority ) {
                $feedback_priorities[ $callback ] = $priority;
            }
        }

        // Run just before WordPress prints notices, including ones registered by other plugins.
        foreach ( array( 'admin_notices', 'all_admin_notices', 'network_admin_notices', 'user_admin_notices' ) as $hook ) {
            remove_all_actions( $hook );
        }

        foreach ( $feedback_priorities as $callback => $priority ) {
            add_action( 'admin_notices', $callback, $priority );
        }
    }

    add_action( 'in_admin_header', 'digages_admin_workspace_hide_global_notices', PHP_INT_MAX );
}
