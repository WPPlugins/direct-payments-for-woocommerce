<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Stripe support for Direct Payments for WooCommerce.
 *
 * The merchant connects through Stripe OAuth and Direct Payments for WooCommerce stores its
 * own account credentials. No WooCommerce Stripe plugin is required.
 */

if ( ! defined( 'WOODP_STRIPE_CONNECT_CLIENT_ID' ) ) {
    define( 'WOODP_STRIPE_CONNECT_CLIENT_ID', '' );
}
if ( ! defined( 'WOODP_STRIPE_CONNECT_BROKER_URL' ) ) {
    define( 'WOODP_STRIPE_CONNECT_BROKER_URL', 'https://digages.com' );
}

function woodp_stripe_settings() {
    $settings = get_option( 'woodp_stripe_settings', array() );
    return is_array( $settings ) ? $settings : array();
}

function woodp_stripe_get_mode() {
    $mode = sanitize_key( get_option( 'woodp_stripe_mode', 'test' ) );
    return 'live' === $mode ? 'live' : 'test';
}

function woodp_stripe_get_credentials( $mode = '' ) {
    $mode     = 'live' === $mode ? 'live' : ( 'test' === $mode ? 'test' : woodp_stripe_get_mode() );
    $settings = woodp_stripe_settings();

    return array(
        'mode'            => $mode,
        'account_id'      => sanitize_text_field( (string) ( $settings[ 'account_id' . ( 'test' === $mode ? '_test' : '' ) ] ?? '' ) ),
        'publishable_key' => trim( (string) ( $settings[ 'publishable_key_' . $mode ] ?? '' ) ),
        'secret_key'      => trim( (string) ( $settings[ 'secret_key_' . $mode ] ?? '' ) ),
    );
}

function woodp_stripe_broker_url() {
    $url = untrailingslashit( esc_url_raw( (string) apply_filters( 'woodp_stripe_connect_broker_url', WOODP_STRIPE_CONNECT_BROKER_URL ) ) );
    $host = (string) wp_parse_url( $url, PHP_URL_HOST );
    if ( ! $host || ( 'https' !== wp_parse_url( $url, PHP_URL_SCHEME ) && ! in_array( $host, array( 'localhost', '127.0.0.1', '::1' ), true ) ) ) {
        return '';
    }
    return $url;
}

function woodp_stripe_callback_url() {
    return add_query_arg(
        array(
            'page'            => 'direct-payments-gateways',
            'provider'        => 'stripe',
            'tab'             => 'stripe',
            'payment_section' => 'stripe',
        ),
        admin_url( 'admin.php' )
    );
}

function woodp_stripe_connect_random( $bytes = 32 ) {
    try {
        return bin2hex( random_bytes( $bytes ) );
    } catch ( Exception $exception ) {
        return wp_generate_password( $bytes * 2, false, false );
    }
}

function woodp_stripe_connect_transient_key( $state ) {
    return 'woodp_stripe_state_' . hash( 'sha256', (string) $state );
}

function woodp_stripe_probe_transient_key( $token ) {
    return 'woodp_stripe_probe_' . hash( 'sha256', (string) $token );
}

function woodp_stripe_build_url( $url, $args ) {
    return $url . ( false === strpos( $url, '?' ) ? '?' : '&' ) . http_build_query( $args, '', '&', PHP_QUERY_RFC3986 );
}

function woodp_stripe_connect_url( $mode = '', $from_method_dialog = false ) {
    $broker_url = woodp_stripe_broker_url();
    if ( ! $broker_url || ! current_user_can( 'manage_options' ) ) {
        return '';
    }
    $mode      = 'live' === $mode ? 'live' : 'test';
    $state     = woodp_stripe_connect_random();
    $verifier  = woodp_stripe_connect_random( 48 );
    $challenge = rtrim( strtr( base64_encode( hash( 'sha256', $verifier, true ) ), '+/', '-_' ), '=' );
    $callback  = woodp_stripe_callback_url();
    $site_token = woodp_stripe_connect_random( 48 );

    set_transient(
        woodp_stripe_connect_transient_key( $state ),
        array(
            'user_id'    => get_current_user_id(),
            'verifier'   => $verifier,
            'callback'   => $callback,
            'broker_url' => $broker_url,
            'mode'       => $mode,
            'created_at' => time(),
            'method_dialog' => (bool) $from_method_dialog,
            'setup_return' => sanitize_key(wp_unslash($_GET['page'] ?? '')) === 'digages-woodp-onboarding' || !empty($_GET['from_setup']),
        ),
        15 * MINUTE_IN_SECONDS
    );
    set_transient(
        woodp_stripe_probe_transient_key( $site_token ),
        array(
            'user_id'  => get_current_user_id(),
            'callback' => $callback,
            'product'  => 'direct-payments-for-woocommerce',
        ),
        15 * MINUTE_IN_SECONDS
    );

    return woodp_stripe_build_url(
        $broker_url . '/wp-admin/admin-post.php',
        array(
            'action'    => 'digages_stripe_connect_broker_start',
            'callback'  => $callback,
            'challenge' => $challenge,
            'state'     => $state,
            'product'   => 'direct-payments-for-woocommerce',
            'mode'      => $mode,
            'probe'     => rest_url( 'direct-payments-for-woocommerce/v1/connect-probe' ),
            'site_token'=> $site_token,
        )
    );
}

add_action( 'rest_api_init', 'woodp_stripe_register_probe_route' );
function woodp_stripe_register_probe_route() {
    register_rest_route(
        'direct-payments-for-woocommerce/v1',
        '/connect-probe',
        array(
            'methods'             => 'POST',
            'callback'            => 'woodp_stripe_connect_probe',
            'permission_callback' => '__return_true',
        )
    );
}

function woodp_stripe_connect_probe( WP_REST_Request $request ) {
    $site_token = sanitize_text_field( (string) $request->get_param( 'site_token' ) );
    $challenge  = sanitize_text_field( (string) $request->get_param( 'challenge' ) );
    $callback   = esc_url_raw( (string) $request->get_param( 'callback' ) );
    $product    = sanitize_key( (string) $request->get_param( 'product' ) );
    $key        = woodp_stripe_probe_transient_key( $site_token );
    $probe      = get_transient( $key );

    if (
        ! is_array( $probe ) ||
        ! preg_match( '/^[A-Za-z0-9_-]{48,128}$/', $site_token ) ||
        ! preg_match( '/^[A-Fa-f0-9]{64}$/', $challenge ) ||
        ! hash_equals( (string) ( $probe['callback'] ?? '' ), $callback ) ||
        ! hash_equals( (string) ( $probe['product'] ?? '' ), $product )
    ) {
        return new WP_REST_Response( array( 'error' => 'invalid_or_expired_probe' ), 403 );
    }

    delete_transient( $key );
    $response = new WP_REST_Response(
        array(
            'callback' => $callback,
            'proof'    => hash_hmac( 'sha256', $challenge . '|' . $callback . '|' . $product, $site_token ),
        ),
        200
    );
    $response->header( 'Cache-Control', 'no-store, no-cache, must-revalidate, max-age=0' );
    $response->header( 'Referrer-Policy', 'no-referrer' );
    return $response;
}

// Other Digages products share the broker's callback parameter names.
// Handle our page first, then let their own page callbacks run normally.
add_action( 'admin_init', 'woodp_stripe_handle_connect_return', 1 );
function woodp_stripe_handle_connect_return() {
    if (($_GET['page'] ?? '') !== 'direct-payments-gateways') { return; }
    if ( empty( $_GET['ddi_stripe_broker_code'] ) && empty( $_GET['ddi_stripe_error'] ) ) {
        return;
    }
    if ( ! current_user_can( 'manage_options' ) ) {
        wp_die( esc_html__( 'You must sign in as an administrator to finish connecting Stripe.', 'direct-payments-for-woocommerce' ), '', array( 'response' => 403 ) );
    }

    $state     = sanitize_text_field( wp_unslash( $_GET['ddi_stripe_state'] ?? '' ) );
    $state_key = woodp_stripe_connect_transient_key( $state );
    $flow      = get_transient( $state_key );
    $redirect_args = array(
        'page'            => 'direct-payments-gateways',
            'provider'        => 'stripe',
        'tab'             => 'stripe',
        'payment_section' => 'stripe',
    );
    if (is_array($flow) && (int) ($flow['user_id'] ?? 0) === get_current_user_id() && !empty($flow['method_dialog'])) {
        $redirect_args['tab'] = 'payment_methods';
        $redirect_args['edit_gateway'] = 'stripe';
        unset($redirect_args['payment_section']);
    }
    if (is_array($flow) && (int) ($flow['user_id'] ?? 0) === get_current_user_id() && !empty($flow['setup_return'])) {
        $redirect_args = array('page'=>'digages-woodp-onboarding','digages_step'=>'methods');
    }
    if ( ! is_array( $flow ) || (int) ( $flow['user_id'] ?? 0 ) !== get_current_user_id() ) {
        $redirect_args['stripe_notice'] = __( 'This Stripe connection request expired or did not match your session.', 'direct-payments-for-woocommerce' );
        $redirect_args['stripe_type']   = 'error';
    } elseif ( ! empty( $_GET['ddi_stripe_error'] ) ) {
        delete_transient( $state_key );
        $message = sanitize_text_field( wp_unslash( $_GET['ddi_stripe_error_description'] ?? __( 'Stripe account connection failed.', 'direct-payments-for-woocommerce' ) ) );
        $redirect_args['stripe_notice'] = $message;
        $redirect_args['stripe_type']   = 'error';
    } else {
        $broker_code = sanitize_text_field( wp_unslash( $_GET['ddi_stripe_broker_code'] ?? '' ) );
        $response = wp_remote_post(
            untrailingslashit( $flow['broker_url'] ) . '/wp-json/digages-stripe-connect/v1/exchange',
            array(
                'timeout'     => 30,
                'redirection' => 0,
                'headers'     => array( 'Content-Type' => 'application/json' ),
                'body'        => wp_json_encode(
                    array(
                        'code'     => $broker_code,
                        'verifier' => $flow['verifier'],
                        'callback' => $flow['callback'],
                    )
                ),
            )
        );
        delete_transient( $state_key );
        $status = is_wp_error( $response ) ? 0 : (int) wp_remote_retrieve_response_code( $response );
        $data   = is_wp_error( $response ) ? array() : json_decode( wp_remote_retrieve_body( $response ), true );
        if ( is_wp_error( $response ) || $status < 200 || $status >= 300 || empty( $data['success'] ) || empty( $data['connections'] ) ) {
            $message = is_wp_error( $response ) ? $response->get_error_message() : sanitize_text_field( (string) ( $data['message'] ?? $data['error'] ?? __( 'The Digages broker could not finish the Stripe connection.', 'direct-payments-for-woocommerce' ) ) );
            $redirect_args['stripe_notice'] = $message;
            $redirect_args['stripe_type']   = 'error';
        } else {
            $settings = woodp_stripe_settings();
            $connection_token = sanitize_text_field( (string) ( $data['connection_token'] ?? '' ) );
            $previous_token   = sanitize_text_field( (string) ( $settings['broker_connection_token'] ?? '' ) );
            foreach ( array( 'test', 'live' ) as $connection_mode ) {
                $suffix      = 'test' === $connection_mode ? '_test' : '';
                $account_key = 'account_id' . $suffix;
                $token_key   = 'broker_connection_token_' . $connection_mode;
                if ( $previous_token && empty( $settings[ $token_key ] ) && ! empty( $settings[ $account_key ] ) ) {
                    $settings[ $token_key ] = $previous_token;
                }
                $connection = $data['connections'][ $connection_mode ] ?? array();
                if ( empty( $connection['stripe_user_id'] ) || empty( $connection['access_token'] ) || empty( $connection['stripe_publishable_key'] ) ) {
                    continue;
                }
                $settings[ $account_key ]                         = sanitize_text_field( $connection['stripe_user_id'] );
                $settings[ 'secret_key_' . $connection_mode ]    = sanitize_text_field( $connection['access_token'] );
                $settings[ 'publishable_key_' . $connection_mode ] = sanitize_text_field( $connection['stripe_publishable_key'] );
                $settings[ 'refresh_token_' . $connection_mode ] = sanitize_text_field( (string) ( $connection['refresh_token'] ?? '' ) );
                $settings[ $token_key ]                           = $connection_token;
            }
            $settings['connection_method']        = 'oauth';
            $settings['broker_url']               = esc_url_raw( $flow['broker_url'] );
            $settings['broker_connection_token']  = $connection_token;
            update_option( 'woodp_stripe_settings', $settings, false );
            $connected_mode = 'live' === ( $data['mode'] ?? '' ) ? 'live' : 'test';
            update_option( 'woodp_stripe_mode', $connected_mode, false );
            $redirect_args['stripe_notice'] = sprintf( __( 'Your Stripe account is connected through Digages in %s mode.', 'direct-payments-for-woocommerce' ), $connected_mode );
            $redirect_args['stripe_type']   = 'success';
            woodp_stripe_ensure_webhook($connected_mode);
        }
    }

    wp_safe_redirect( add_query_arg( $redirect_args, admin_url( 'admin.php' ) ) );
    exit;
}

add_action( 'admin_post_woodp_disconnect_stripe', 'woodp_disconnect_stripe' );
function woodp_disconnect_stripe() {
    if ( ! current_user_can( 'manage_options' ) ) {
        wp_die( esc_html__( 'Unauthorized', 'direct-payments-for-woocommerce' ) );
    }
    check_admin_referer( 'woodp_disconnect_stripe' );
    $settings = woodp_stripe_settings();
    if ( 'oauth' === ( $settings['connection_method'] ?? '' ) && ! empty( $settings['broker_url'] ) && ! empty( $settings['broker_connection_token'] ) ) {
        $disconnect_mode = ! empty( $settings['account_id'] ) ? 'live' : 'test';
        $account_key     = 'live' === $disconnect_mode ? 'account_id' : 'account_id_test';
        $response = wp_remote_post(
            untrailingslashit( esc_url_raw( $settings['broker_url'] ) ) . '/wp-json/digages-stripe-connect/v1/disconnect',
            array(
                'timeout'     => 30,
                'redirection' => 0,
                'headers'     => array( 'Content-Type' => 'application/json' ),
                'body'        => wp_json_encode(
                    array(
                        'connection_token' => $settings['broker_connection_token'],
                        'account_id'       => $settings[ $account_key ] ?? '',
                        'mode'             => $disconnect_mode,
                    )
                ),
            )
        );
        $status = is_wp_error( $response ) ? 0 : (int) wp_remote_retrieve_response_code( $response );
        if ( is_wp_error( $response ) || $status < 200 || $status >= 300 ) {
            $message = is_wp_error( $response ) ? $response->get_error_message() : __( 'Stripe could not be disconnected from the Digages platform. Please try again.', 'direct-payments-for-woocommerce' );
            wp_safe_redirect( add_query_arg( array( 'page' => 'direct-payments-gateways', 'tab' => 'stripe', 'payment_section' => 'stripe', 'stripe_notice' => $message, 'stripe_type' => 'error' ), admin_url( 'admin.php' ) ) );
            exit;
        }
    }
    delete_option( 'woodp_stripe_settings' );
    delete_option( 'woodp_stripe_webhook_id_test' );
    delete_option( 'woodp_stripe_webhook_secret_test' );
    delete_option( 'woodp_stripe_webhook_id_live' );
    delete_option( 'woodp_stripe_webhook_secret_live' );
    wp_safe_redirect(
        add_query_arg(
            array(
                'page'            => 'direct-payments-gateways',
            'provider'        => 'stripe',
                'tab'             => 'stripe',
                'payment_section' => 'stripe',
                'stripe_notice'   => __( 'Stripe account disconnected.', 'direct-payments-for-woocommerce' ),
                'stripe_type'     => 'success',
            ),
            admin_url( 'admin.php' )
        )
    );
    exit;
}

function woodp_stripe_is_configured( $mode = '' ) {
    $credentials = woodp_stripe_get_credentials( $mode );
    return '' !== $credentials['publishable_key'] && '' !== $credentials['secret_key'];
}

function woodp_stripe_manual_key_is_valid( $key, $type, $mode ) {
    if ( '' === $key ) {
        return true;
    }
    $prefix = ( 'publishable' === $type ? 'pk_' : 'sk_' ) . ( 'live' === $mode ? 'live_' : 'test_' );
    return 0 === strpos( $key, $prefix ) && strlen( $key ) >= strlen( $prefix ) + 12;
}

function woodp_stripe_api_request( $mode, $method, $path, $params = array(), $extra_headers = array() ) {
    $credentials = woodp_stripe_get_credentials( $mode );
    if ( ! $credentials['secret_key'] ) {
        return new WP_Error( 'ddi_stripe_not_connected', __( 'Stripe is not connected for this mode.', 'direct-payments-for-woocommerce' ) );
    }

    $method = strtoupper( $method );
    $url    = 'https://api.stripe.com/v1/' . ltrim( $path, '/' );
    $args   = array(
        'method'      => $method,
        'timeout'     => 30,
        'redirection' => 0,
        'headers'     => array_merge(
            array(
                'Authorization' => 'Bearer ' . $credentials['secret_key'],
                'Content-Type'  => 'application/x-www-form-urlencoded',
            ),
            $extra_headers
        ),
    );

    if ( 'GET' === $method && $params ) {
        $url = add_query_arg( $params, $url );
    } elseif ( $params ) {
        $args['body'] = http_build_query( $params, '', '&' );
    }

    $response = wp_remote_request( $url, $args );
    if ( is_wp_error( $response ) ) {
        return $response;
    }

    $status = (int) wp_remote_retrieve_response_code( $response );
    $data   = json_decode( wp_remote_retrieve_body( $response ), true );
    if ( $status < 200 || $status >= 300 || ! is_array( $data ) ) {
        $message = is_array( $data ) && ! empty( $data['error']['message'] )
            ? sanitize_text_field( $data['error']['message'] )
            : __( 'Stripe returned an unexpected response.', 'direct-payments-for-woocommerce' );
        return new WP_Error( 'ddi_stripe_api_error', $message, array( 'status' => $status ) );
    }

    return $data;
}

function woodp_stripe_minor_amount( $amount, $currency ) {
    $zero_decimal = array( 'BIF', 'CLP', 'DJF', 'GNF', 'JPY', 'KMF', 'KRW', 'MGA', 'PYG', 'RWF', 'VND', 'VUV', 'XAF', 'XOF', 'XPF' );
    $currency     = strtoupper( (string) $currency );
    $multiplier   = in_array( $currency, $zero_decimal, true ) ? 1 : 100;
    return (int) round( (float) $amount * $multiplier );
}

function woodp_stripe_webhook_option( $type, $mode ) {
    return 'woodp_stripe_webhook_' . sanitize_key( $type ) . '_' . ( 'live' === $mode ? 'live' : 'test' );
}

function woodp_stripe_webhook_url( $mode ) {
    return rest_url( 'direct-payments-for-woocommerce/v1/stripe-webhook/' . ( 'live' === $mode ? 'live' : 'test' ) );
}

function woodp_stripe_ensure_webhook( $mode ) {
    $url  = woodp_stripe_webhook_url( $mode );
    $host = (string) wp_parse_url( $url, PHP_URL_HOST );
    if ( 'https' !== wp_parse_url( $url, PHP_URL_SCHEME ) || in_array( $host, array( 'localhost', '127.0.0.1', '::1' ), true ) ) {
        return new WP_Error( 'ddi_stripe_webhook_local', __( 'Webhook registration is skipped on localhost or non-HTTPS sites. Browser verification remains enabled.', 'direct-payments-for-woocommerce' ) );
    }

    $secret = get_option( woodp_stripe_webhook_option( 'secret', $mode ), '' );
    $id     = get_option( woodp_stripe_webhook_option( 'id', $mode ), '' );
    if ( $secret && $id ) {
        return true;
    }

    $endpoint = woodp_stripe_api_request(
        $mode,
        'POST',
        'webhook_endpoints',
        array(
            'url'                 => $url,
            'enabled_events[0]'   => 'payment_intent.succeeded',
            'enabled_events[1]'   => 'payment_intent.payment_failed',
            'description'         => 'Direct Payments for WooCommerce',
        )
    );
    if ( is_wp_error( $endpoint ) ) {
        return $endpoint;
    }
    if ( empty( $endpoint['id'] ) || empty( $endpoint['secret'] ) ) {
        return new WP_Error( 'ddi_stripe_webhook_invalid', __( 'Stripe did not return a webhook signing secret.', 'direct-payments-for-woocommerce' ) );
    }

    update_option( woodp_stripe_webhook_option( 'id', $mode ), sanitize_text_field( $endpoint['id'] ), false );
    update_option( woodp_stripe_webhook_option( 'secret', $mode ), sanitize_text_field( $endpoint['secret'] ), false );
    return true;
}

add_action( 'rest_api_init', 'woodp_register_stripe_webhook_route' );
function woodp_register_stripe_webhook_route() {
    register_rest_route(
        'direct-payments-for-woocommerce/v1',
        '/stripe-webhook/(?P<mode>test|live)',
        array(
            'methods'             => 'POST',
            'callback'            => 'woodp_handle_stripe_webhook',
            'permission_callback' => '__return_true',
        )
    );
}

function woodp_stripe_verify_signature( $payload, $header, $secret ) {
    $timestamp  = 0;
    $signatures = array();
    foreach ( explode( ',', (string) $header ) as $part ) {
        $pair = array_map( 'trim', explode( '=', $part, 2 ) );
        if ( 2 !== count( $pair ) ) {
            continue;
        }
        if ( 't' === $pair[0] ) {
            $timestamp = (int) $pair[1];
        } elseif ( 'v1' === $pair[0] ) {
            $signatures[] = $pair[1];
        }
    }
    if ( ! $timestamp || abs( time() - $timestamp ) > 300 || ! $signatures ) {
        return false;
    }
    $expected = hash_hmac( 'sha256', $timestamp . '.' . $payload, $secret );
    foreach ( $signatures as $signature ) {
        if ( hash_equals( $expected, $signature ) ) {
            return true;
        }
    }
    return false;
}

add_action( 'admin_post_woodp_save_stripe_settings', 'woodp_save_stripe_settings' );
function woodp_save_stripe_settings() {
    if ( ! current_user_can( 'manage_options' ) ) {
        wp_die( esc_html__( 'Unauthorized', 'direct-payments-for-woocommerce' ) );
    }
    check_admin_referer( 'woodp_save_stripe_settings' );

    $mode = woodp_methods_post_text('stripe_mode') === 'live' ? 'live' : 'test';
    $result = woodp_store_stripe_settings($mode, !empty($_POST['stripe_enabled']));
    wp_safe_redirect(woodp_admin_link('direct-payments-gateways', array(
        'tab'=>'stripe', 'payment_section'=>'stripe', 'stripe_notice'=>$result['message'], 'stripe_type'=>$result['type'],
    )));
    exit;
}

function woodp_store_stripe_settings($mode, $enabled) {
    $type    = 'success';
    $message = __( 'Stripe settings saved.', 'direct-payments-for-woocommerce' );

    $settings      = woodp_stripe_settings();
    $manual_change = false;
    $reset_webhooks = array();
    foreach ( array( 'test', 'live' ) as $key_mode ) {
        $publishable = trim( sanitize_text_field( wp_unslash( $_POST[ 'publishable_key_' . $key_mode ] ?? '' ) ) );
        $secret      = trim( sanitize_text_field( wp_unslash( $_POST[ 'secret_key_' . $key_mode ] ?? '' ) ) );
        if ('******' === $secret) { $secret = ''; }
        $stored_publishable = (string) ( $settings[ 'publishable_key_' . $key_mode ] ?? '' );
        if ( '' === $secret && ( '' === $publishable || hash_equals( $stored_publishable, $publishable ) ) ) {
            continue;
        }
        $candidate_publishable = '' !== $publishable ? $publishable : $stored_publishable;
        $candidate_secret      = '' !== $secret ? $secret : (string) ( $settings[ 'secret_key_' . $key_mode ] ?? '' );
        if (
            ! woodp_stripe_manual_key_is_valid( $candidate_publishable, 'publishable', $key_mode ) ||
            ! woodp_stripe_manual_key_is_valid( $candidate_secret, 'secret', $key_mode )
        ) {
            $type    = 'error';
            $message = sprintf( __( 'The %s Stripe keys are invalid or do not match that mode.', 'direct-payments-for-woocommerce' ), $key_mode );
            break;
        }
        $settings[ 'publishable_key_' . $key_mode ] = $candidate_publishable;
        $settings[ 'secret_key_' . $key_mode ]      = $candidate_secret;
        // A different account needs its own endpoint and signing secret.
        if (!hash_equals($stored_publishable, $candidate_publishable) || ('' !== $secret && !hash_equals((string) (woodp_stripe_settings()['secret_key_' . $key_mode] ?? ''), $candidate_secret))) {
            $reset_webhooks[] = $key_mode;
        }
        $manual_change = true;
    }

    if ('error' !== $type && $enabled && (empty($settings['secret_key_' . $mode]) || empty($settings['publishable_key_' . $mode]))) {
        return array('message'=>__('That Stripe mode is not configured. Connect Stripe or enter its API keys.', 'direct-payments-for-woocommerce'), 'type'=>'error');
    }
    if ( 'error' !== $type ) {
        update_option('woodp_stripe_enabled', (int) $enabled, false);
        foreach ($reset_webhooks as $key_mode) {
            delete_option(woodp_stripe_webhook_option('id', $key_mode));
            delete_option(woodp_stripe_webhook_option('secret', $key_mode));
        }
        if ( $manual_change ) {
            $settings['connection_method'] = 'manual';
            update_option( 'woodp_stripe_settings', $settings, false );
        }
        update_option( 'woodp_stripe_mode', $mode, false );
    }

    if ( 'error' !== $type && $enabled && woodp_stripe_is_configured( $mode ) ) {
        $webhook = woodp_stripe_ensure_webhook( $mode );
        if ( is_wp_error( $webhook ) ) {
            $type    = 'warning';
            $message = $webhook->get_error_message();
        }
    }

    return array('type'=>$type, 'message'=>$message);
}
