<?php
/** Optional catalog provider. Never changes saved forms, accounts, or payment records. */
if (!defined('ABSPATH')) { exit; }
require_once __DIR__ . '/catalog-schema.php';
require_once dirname(__DIR__) . '/shared/payment-library-editor-refresh.php';

function woodp_library_starter_catalog() {
    static $catalog;
    if ($catalog === null) {
        $catalog = DPWPL_Catalog_Schema::normalize(json_decode(file_get_contents((dirname(__DIR__).'/') . 'assets/json/starter-catalog.json'), true));
    }
    return $catalog;
}
function woodp_library_catalog_source_url() {
    $packaged_url = 'https://pub.digages.com/wp-json/dpwp-library/v1/catalog';
    $url = apply_filters('woodp_library_catalog_source_url', defined('WOODP_LIBRARY_CATALOG_URL') ? WOODP_LIBRARY_CATALOG_URL : $packaged_url);
    $url = is_string($url) ? esc_url_raw($url, array('https','http')) : '';
    if (!$url || wp_parse_url($url, PHP_URL_USER) || wp_parse_url($url, PHP_URL_PASS)) { return ''; }
    if (wp_parse_url($url, PHP_URL_SCHEME) !== 'https' && !woodp_library_catalog_is_loopback($url)) { return ''; }
    return $url;
}
function woodp_library_catalog_is_loopback($url) {
    return in_array(strtolower((string)wp_parse_url($url, PHP_URL_HOST)), array('localhost','127.0.0.1','::1','[::1]'), true);
}
function woodp_library_template_catalog() {
    $local = digages_payment_library_accept_local_provider( 'dpwp_template_catalog', 'dpwpl_provide_catalog' ) ? apply_filters('dpwp_template_catalog', null) : null;
    if ($local !== null) {
        $clean = DPWPL_Catalog_Schema::normalize($local);
        if (!is_wp_error($clean)) { return $clean; }
    }
    $source = woodp_library_catalog_source_url();
    $cache = $source ? get_option('woodp_library_catalog_cache', array()) : array();
    if (is_array($cache) && ($cache['source'] ?? '') === $source && isset($cache['catalog'])) {
        $clean = DPWPL_Catalog_Schema::normalize($cache['catalog']);
        if (!is_wp_error($clean)) { return $clean; }
    }
    return woodp_library_starter_catalog();
}
function woodp_library_refresh_template_catalog( $timeout = 8 ) {
    $url = woodp_library_catalog_source_url();
    if (!$url) { return; }
    $args = array('timeout'=>$timeout, 'redirection'=>2, 'limit_response_size'=>524288, 'headers'=>array('Accept'=>'application/json'));
    // Explicit localhost development feeds cannot redirect to other hosts or private services.
    if (woodp_library_catalog_is_loopback($url)) { $args['redirection']=0; $response=wp_remote_get($url,$args); }
    else { $response=wp_safe_remote_get($url,$args); }
    if (is_wp_error($response) || wp_remote_retrieve_response_code($response) !== 200) { return; }
    $catalog = DPWPL_Catalog_Schema::normalize(json_decode(wp_remote_retrieve_body($response), true));
    // Keep the last valid catalog on timeouts, invalid responses, or provider downtime.
    if (!is_wp_error($catalog)) { update_option('woodp_library_catalog_cache', array('source'=>$url, 'catalog'=>$catalog, 'updated'=>time(), 'editor_refresh_version'=>1), false); }
}
add_action('woodp_library_refresh_template_catalog', 'woodp_library_refresh_template_catalog');
function woodp_library_schedule_template_catalog() {
    if (woodp_library_catalog_source_url() && (has_filter('dpwp_template_catalog','dpwpl_provide_catalog') === false || ! digages_payment_library_accept_local_provider( 'dpwp_template_catalog', 'dpwpl_provide_catalog' ))) {
        if (!wp_next_scheduled('woodp_library_refresh_template_catalog')) { wp_schedule_event(time()+60, 'hourly', 'woodp_library_refresh_template_catalog'); }
    } elseif (wp_next_scheduled('woodp_library_refresh_template_catalog')) { wp_clear_scheduled_hook('woodp_library_refresh_template_catalog'); }
}
add_action('init', 'woodp_library_schedule_template_catalog');
register_deactivation_hook((dirname(__DIR__).'/') . 'digages.php', function () { wp_clear_scheduled_hook('woodp_library_refresh_template_catalog'); });

function woodp_library_manual_methods() {
    $catalog=woodp_library_template_catalog();
    $items=array_values(array_filter($catalog['methods']??array(),function($item){return in_array($item['type'],array('bank','mobile','crypto','p2p'),true);}));
    $assets=array_column(woodp_library_methods_logo_catalog(),null,'id');
    $aliases=array('mtn-momo'=>'mtn','m-pesa'=>'mpesa','airtel-money'=>'airtel','vodafone-cash'=>'vodafone','bitcoin'=>'btc','cash-app'=>'cashapp','apple-pay'=>'applepay','google-pay'=>'googlepay');
    foreach($items as &$item){if(empty($item['logo_url'])){$logo=$assets[$aliases[$item['id']]??$item['id']]??array();$item['logo_url']=$logo['url']??'';}}
    unset($item);return $items;
}

add_action( 'admin_init', function () {
    // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only screen selection.
    $page = sanitize_key( wp_unslash( $_GET['page'] ?? '' ) );
    if ( ! in_array( $page, array( 'direct-payments-payment-methods', 'digages-woodp-onboarding', 'direct-payments-gateways' ), true ) || ! current_user_can( 'manage_woocommerce' ) ) {
        return;
    }
    if ( false === has_filter( 'dpwp_template_catalog', 'dpwpl_provide_catalog' ) || ! digages_payment_library_accept_local_provider( 'dpwp_template_catalog', 'dpwpl_provide_catalog' ) ) {
        digages_payment_library_refresh_editor_cache( woodp_library_catalog_source_url(), 'woodp_library_catalog_cache', 'woodp_library_refresh_template_catalog' );
    }
    if ( false === has_filter( 'dpwp_logo_catalog', 'dpwpl_provide_logos' ) || ! digages_payment_library_accept_local_provider( 'dpwp_logo_catalog', 'dpwpl_provide_logos' ) ) {
        digages_payment_library_refresh_editor_cache( woodp_library_logo_catalog_source_url(), 'woodp_library_logo_catalog_cache', 'woodp_library_refresh_logo_catalog' );
    }
} );
