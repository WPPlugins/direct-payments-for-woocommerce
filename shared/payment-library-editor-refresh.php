<?php
/** Refresh the hosted library when an editor needs it, including sites without working WP-Cron. */
defined( 'ABSPATH' ) || exit;

if ( ! function_exists( 'digages_payment_library_accept_local_provider' ) ) {
    function digages_payment_library_accept_local_provider( $hook, $publisher_callback ) {
        if ( false === has_filter( $hook, $publisher_callback ) ) {
            return true;
        }

        $is_origin = 'digages.com' === strtolower( (string) wp_parse_url( home_url(), PHP_URL_HOST ) );
        return (bool) apply_filters( 'digages_payment_library_use_local_publisher', $is_origin, $hook );
    }

    function digages_payment_library_refresh_editor_cache( $source, $cache_key, $refresh ) {
        if ( ! $source ) {
            return;
        }
        $cache = get_option( $cache_key, array() );
        if ( ( $cache['source'] ?? '' ) === $source
            && 1 === ( $cache['editor_refresh_version'] ?? 0 )
            && time() - (int) ( $cache['updated'] ?? 0 ) < HOUR_IN_SECONDS ) {
            return;
        }

        $retry_key = $cache_key . '_editor_attempt_' . substr( md5( $source ), 0, 8 );
        if ( get_transient( $retry_key ) ) {
            return;
        }
        set_transient( $retry_key, 1, 5 * MINUTE_IN_SECONDS );
        $refresh( 4 );
    }
}
