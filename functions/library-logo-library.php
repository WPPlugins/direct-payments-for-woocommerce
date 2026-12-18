<?php
/** Read-only logo catalog adapter. Opening the library never waits for a remote request. */
if (!defined('ABSPATH')) { exit; }

function woodp_library_normalize_logo_catalog($catalog, $asset_base = '') {
    if (!is_array($catalog) || ($catalog['schema'] ?? null) !== 1 || !is_array($catalog['logos'] ?? null) || count($catalog['logos']) > 500) {
        return new WP_Error('logo_catalog', 'Expected a schema 1 logo catalog with up to 500 logos.');
    }
    $logos = array();
    foreach ($catalog['logos'] as $logo) {
        if (!is_array($logo) || !is_string($logo['id'] ?? null) || !preg_match('/^[a-z0-9][a-z0-9_-]{0,79}$/D', $logo['id']) || isset($logos[$logo['id']])) {
            return new WP_Error('logo_id', 'Logo IDs must be valid and unique.');
        }
        $name = DPWPL_Catalog_Schema::text($logo['name'] ?? '', 120);
        $url = is_string($logo['url'] ?? null) ? $logo['url'] : '';
        if (!$url && $asset_base && is_string($logo['file'] ?? null) && preg_match('/^[a-z0-9_-]+\.svg$/D', $logo['file'])) {
            $url = $asset_base.$logo['file'];
        }
        $url = esc_url_raw($url, array('https','http'));
        if (!$name || !$url || !wp_parse_url($url, PHP_URL_HOST) || wp_parse_url($url, PHP_URL_USER) || wp_parse_url($url, PHP_URL_PASS)) {
            return new WP_Error('logo_url', 'Each logo requires a name and an HTTP or HTTPS image URL.');
        }
        if (!is_array($logo['countries'] ?? array())) { return new WP_Error('logo_country', 'Logo countries must be an array.'); }
        $countries = array();
        foreach ($logo['countries'] ?? array() as $country) {
            if (!is_string($country) || !preg_match('/^[A-Z]{2}$/D', $country)) { return new WP_Error('logo_country', 'Use two-letter country codes.'); }
            $countries[] = $country;
        }
        $author = is_array($logo['author'] ?? null) ? $logo['author'] : array();
        $author_url = is_string($author['url'] ?? null) ? esc_url_raw($author['url'], array('https','http')) : '';
        if (!wp_parse_url($author_url, PHP_URL_HOST) || wp_parse_url($author_url, PHP_URL_USER) || wp_parse_url($author_url, PHP_URL_PASS)) { $author_url = ''; }
        $dimension = static function($value) { return is_numeric($value) && is_finite((float)$value) ? min(10000, max(0, (int)$value)) : 0; };
        $logos[$logo['id']] = array(
            'id'=>$logo['id'], 'name'=>$name, 'url'=>$url, 'countries'=>array_values(array_unique($countries)),
            'width'=>$dimension($logo['width'] ?? 0), 'height'=>$dimension($logo['height'] ?? 0),
            'author'=>array('name'=>DPWPL_Catalog_Schema::text($author['name'] ?? '',120), 'url'=>$author_url, 'verified'=>($author['verified'] ?? false) === true),
        );
    }
    return array('schema'=>1, 'logos'=>array_values($logos));
}

function woodp_library_logo_catalog_source_url() {
    $url = apply_filters('woodp_library_logo_catalog_source_url', 'https://pub.digages.com/wp-json/dpwp-library/v1/logos');
    $url = is_string($url) ? esc_url_raw($url, array('https','http')) : '';
    if (!$url || !wp_parse_url($url, PHP_URL_HOST) || wp_parse_url($url, PHP_URL_USER) || wp_parse_url($url, PHP_URL_PASS)) { return ''; }
    return wp_parse_url($url, PHP_URL_SCHEME) === 'https' || woodp_library_catalog_is_loopback($url) ? $url : '';
}

function woodp_library_methods_logo_catalog() {
    $local = digages_payment_library_accept_local_provider( 'dpwp_logo_catalog', 'dpwpl_provide_logos' ) ? apply_filters('dpwp_logo_catalog', null) : null;
    if ($local !== null) {
        $clean = woodp_library_normalize_logo_catalog($local);
        if (!is_wp_error($clean)) { return $clean['logos']; }
    }
    $source = woodp_library_logo_catalog_source_url();
    $cache = get_option('woodp_library_logo_catalog_cache', array());
    if ($source && ($cache['source'] ?? '') === $source) {
        $clean = woodp_library_normalize_logo_catalog($cache['catalog'] ?? null);
        if (!is_wp_error($clean)) { return $clean['logos']; }
    }
    $clean = woodp_library_normalize_logo_catalog(json_decode(file_get_contents((dirname(__DIR__).'/').'assets/json/logo-library.json'),true), plugin_dir_url(dirname(__FILE__)).'assets/img/payment-logos/');
    return is_wp_error($clean) ? array() : $clean['logos'];
}

function woodp_library_refresh_logo_catalog( $timeout = 8 ) {
    $url = woodp_library_logo_catalog_source_url();
    if (!$url || (has_filter('dpwp_logo_catalog','dpwpl_provide_logos') !== false && digages_payment_library_accept_local_provider( 'dpwp_logo_catalog', 'dpwpl_provide_logos' ))) { return; }
    $args = array('timeout'=>$timeout, 'redirection'=>0, 'limit_response_size'=>524288, 'headers'=>array('Accept'=>'application/json'));
    $response = woodp_library_catalog_is_loopback($url) ? wp_remote_get($url,$args) : wp_safe_remote_get($url,$args);
    if (is_wp_error($response) || wp_remote_retrieve_response_code($response) !== 200) { return; }
    $catalog = woodp_library_normalize_logo_catalog(json_decode(wp_remote_retrieve_body($response),true));
    if (!is_wp_error($catalog)) { update_option('woodp_library_logo_catalog_cache',array('source'=>$url,'catalog'=>$catalog,'updated'=>time(), 'editor_refresh_version'=>1),false); }
}
add_action('woodp_library_refresh_logo_catalog','woodp_library_refresh_logo_catalog');
add_action('init',function() {
    $remote = woodp_library_logo_catalog_source_url() && (has_filter('dpwp_logo_catalog','dpwpl_provide_logos') === false || ! digages_payment_library_accept_local_provider( 'dpwp_logo_catalog', 'dpwpl_provide_logos' ));
    if ($remote && !wp_next_scheduled('woodp_library_refresh_logo_catalog')) { wp_schedule_event(time()+60,'hourly','woodp_library_refresh_logo_catalog'); }
    elseif (!$remote && wp_next_scheduled('woodp_library_refresh_logo_catalog')) { wp_clear_scheduled_hook('woodp_library_refresh_logo_catalog'); }
});
register_deactivation_hook((dirname(__DIR__).'/').'digages.php',function() { wp_clear_scheduled_hook('woodp_library_refresh_logo_catalog'); });
