<?php
if ( ! defined( 'ABSPATH' ) ) exit; // Exit if accessed directly

add_action('wp_ajax_digages_fetch_payment_methods', 'digages_fetch_payment_methods');
add_action('wp_ajax_nopriv_digages_fetch_payment_methods', 'digages_fetch_payment_methods'); // For non-logged-in users

/** Preserve each account's database record ID while popup filters reorder it. */
function digages_woodp_popup_accounts_with_ids( $type, $accounts ) {
    foreach ( (array) $accounts as $index => $account ) {
        if ( is_array( $account ) ) {
            $account['_digages_record_id'] = digages_woodp_record_id( $type, $index );
            $accounts[ $index ] = $account;
        }
    }
    return $accounts;
}



// Add this function after your existing digages_filter_by_country function
function digages_prioritize_by_currency($items, $user_country, $currency_field, $country_currency_map, $default_currency = null) {
    // Check if geo_currency is enabled
    $geo_currency_enabled = get_option('digages_geo_currency', 0);
    
    // Determine which currency to use for prioritization
    if ($geo_currency_enabled == 1) {
        // Use country-based currency
        $priority_currency = isset($country_currency_map[$user_country]) ? $country_currency_map[$user_country] : null;
    } else {
        // Use checkout currency (WooCommerce default currency)
        $priority_currency = $default_currency;
    }
    
    if (!$priority_currency) {
        // If no currency to prioritize by, return items as-is
        return $items;
    }
    
    // Separate items that match priority currency from those that don't
    $matching_currency = [];
    $other_items = [];
    
    foreach ($items as $item) {
        $item_currency = isset($item[$currency_field]) ? $item[$currency_field] : null;
        
        if ($item_currency && strtoupper($item_currency) === strtoupper($priority_currency)) {
            $matching_currency[] = $item;
        } else {
            $other_items[] = $item;
        }
    }
    
    // Return matching currency items first, then others
    return array_merge($matching_currency, $other_items);
}

// Modified version of your digages_fetch_payment_methods function
function digages_fetch_payment_methods() { 
    $nonce = isset($_POST['nonce']) ? sanitize_text_field( wp_unslash( $_POST['nonce'] ) ) : '';
    $valid_nonce = wp_verify_nonce($nonce, 'digages_send_p2p_confirmation') || wp_verify_nonce($nonce, 'digages_fetch_payment_methods_nonce');

    if (!$valid_nonce) {
        wp_send_json_error(array('message' => __( 'Invalid nonce.', 'direct-payments-for-woocommerce' )), 403);
    }

    // Get the currency value from JavaScript
    $currency = ! empty( $_POST['currency'] ) ? sanitize_text_field( wp_unslash( $_POST['currency'] ) ) : 'USD';

    // Use the cart during checkout, or the secured order context when a
    // customer reopens an existing order/renewal from the Payment Center.
    $cart = WC()->cart;
    $cart_total = $cart ? $cart->get_total() : wc_price( 0, array( 'currency' => $currency ) );
    
    $image_url = plugins_url('../assets/img/copy.svg', __FILE__);
    $cart_total_float = $cart ? $cart->get_cart_contents_total() : 0;
    $context_order = null;
    $context_order_id = isset( $_POST['order_id'] ) ? absint( $_POST['order_id'] ) : 0;
    $context_order_key = isset( $_POST['order_key'] ) ? wc_clean( wp_unslash( $_POST['order_key'] ) ) : '';
    if ( $context_order_id ) {
        $candidate = wc_get_order( $context_order_id );
        if ( $candidate && function_exists( 'digages_payment_center_can_access_order' ) && digages_payment_center_can_access_order( $candidate, $context_order_key ) ) {
            $context_order   = $candidate;
            $currency        = $candidate->get_currency();
            $cart_total      = $candidate->get_formatted_order_total();
            $cart_total_float = (float) $candidate->get_total();
        }
    }

    $user_country = 'Unknown';
    $customer = WC()->customer;

    if ( $customer ) {
        // Try billing country first
        $billing_country = $customer->get_billing_country();
        if ( !empty( $billing_country ) ) {
            $user_country = $billing_country;
        } else {
            // Fallback to shipping country
            $shipping_country = $customer->get_shipping_country();
            if ( !empty( $shipping_country ) ) {
                $user_country = $shipping_country;
            }
        }
    }

    if ( $context_order ) {
        $user_country = $context_order->get_billing_country() ?: $context_order->get_shipping_country();
        $user_country = $user_country ?: 'Unknown';
    }

    // Add your currency-country mapping
    $country_currency_map = array(
        'AD' => 'EUR', 'AE' => 'AED', 'AF' => 'AFN', 'AG' => 'XCD', 'AI' => 'XCD',
        'AL' => 'ALL', 'AM' => 'AMD', 'AO' => 'AOA', 'AQ' => 'USD', 'AR' => 'ARS',
        'AS' => 'USD', 'AT' => 'EUR', 'AU' => 'AUD', 'AW' => 'AWG', 'AX' => 'EUR',
        'AZ' => 'AZN', 'BA' => 'BAM', 'BB' => 'BBD', 'BD' => 'BDT', 'BE' => 'EUR',
        'BF' => 'XOF', 'BG' => 'BGN', 'BH' => 'BHD', 'BI' => 'BIF', 'BJ' => 'XOF',
        'BL' => 'EUR', 'BM' => 'BMD', 'BN' => 'BND', 'BO' => 'BOB', 'BQ' => 'USD',
        'BR' => 'BRL', 'BS' => 'BSD', 'BT' => 'BTN', 'BV' => 'NOK', 'BW' => 'BWP',
        'BY' => 'BYN', 'BZ' => 'BZD', 'CA' => 'CAD', 'CC' => 'AUD', 'CD' => 'CDF',
        'CF' => 'XAF', 'CG' => 'XAF', 'CH' => 'CHF', 'CI' => 'XOF', 'CK' => 'NZD',
        'CL' => 'CLP', 'CM' => 'XAF', 'CN' => 'CNY', 'CO' => 'COP', 'CR' => 'CRC',
        'CU' => 'CUP', 'CV' => 'CVE', 'CW' => 'ANG', 'CX' => 'AUD', 'CY' => 'EUR',
        'CZ' => 'CZK', 'DE' => 'EUR', 'DJ' => 'DJF', 'DK' => 'DKK', 'DM' => 'XCD',
        'DO' => 'DOP', 'DZ' => 'DZD', 'EC' => 'USD', 'EE' => 'EUR', 'EG' => 'EGP',
        'EH' => 'MAD', 'ER' => 'ERN', 'ES' => 'EUR', 'ET' => 'ETB', 'FI' => 'EUR',
        'FJ' => 'FJD', 'FK' => 'FKP', 'FM' => 'USD', 'FO' => 'DKK', 'FR' => 'EUR',
        'GA' => 'XAF', 'GB' => 'GBP', 'GD' => 'XCD', 'GE' => 'GEL', 'GF' => 'EUR',
        'GG' => 'GBP', 'GH' => 'GHS', 'GI' => 'GIP', 'GL' => 'DKK', 'GM' => 'GMD',
        'GN' => 'GNF', 'GP' => 'EUR', 'GQ' => 'XAF', 'GR' => 'EUR', 'GS' => 'GBP',
        'GT' => 'GTQ', 'GU' => 'USD', 'GW' => 'XOF', 'GY' => 'GYD', 'HK' => 'HKD',
        'HM' => 'AUD', 'HN' => 'HNL', 'HR' => 'HRK', 'HT' => 'HTG', 'HU' => 'HUF',
        'ID' => 'IDR', 'IE' => 'EUR', 'IL' => 'ILS', 'IM' => 'GBP', 'IN' => 'INR',
        'IO' => 'USD', 'IQ' => 'IQD', 'IR' => 'IRR', 'IS' => 'ISK', 'IT' => 'EUR',
        'JE' => 'GBP', 'JM' => 'JMD', 'JO' => 'JOD', 'JP' => 'JPY', 'KE' => 'KES',
        'KG' => 'KGS', 'KH' => 'KHR', 'KI' => 'AUD', 'KM' => 'KMF', 'KN' => 'XCD',
        'KP' => 'KPW', 'KR' => 'KRW', 'KW' => 'KWD', 'KY' => 'KYD', 'KZ' => 'KZT',
        'LA' => 'LAK', 'LB' => 'LBP', 'LC' => 'XCD', 'LI' => 'CHF', 'LK' => 'LKR',
        'LR' => 'LRD', 'LS' => 'LSL', 'LT' => 'EUR', 'LU' => 'EUR', 'LV' => 'EUR',
        'LY' => 'LYD', 'MA' => 'MAD', 'MC' => 'EUR', 'MD' => 'MDL', 'ME' => 'EUR',
        'MF' => 'EUR', 'MG' => 'MGA', 'MH' => 'USD', 'MK' => 'MKD', 'ML' => 'XOF',
        'MM' => 'MMK', 'MN' => 'MNT', 'MO' => 'MOP', 'MP' => 'USD', 'MQ' => 'EUR',
        'MR' => 'MRU', 'MS' => 'XCD', 'MT' => 'EUR', 'MU' => 'MUR', 'MV' => 'MVR',
        'MW' => 'MWK', 'MX' => 'MXN', 'MY' => 'MYR', 'MZ' => 'MZN', 'NA' => 'NAD',
        'NC' => 'XPF', 'NE' => 'XOF', 'NF' => 'AUD', 'NG' => 'NGN', 'NI' => 'NIO',
        'NL' => 'EUR', 'NO' => 'NOK', 'NP' => 'NPR', 'NR' => 'AUD', 'NU' => 'NZD',
        'NZ' => 'NZD', 'OM' => 'OMR', 'PA' => 'PAB', 'PE' => 'PEN', 'PF' => 'XPF',
        'PG' => 'PGK', 'PH' => 'PHP', 'PK' => 'PKR', 'PL' => 'PLN', 'PM' => 'EUR',
        'PN' => 'NZD', 'PR' => 'USD', 'PS' => 'ILS', 'PT' => 'EUR', 'PW' => 'USD',
        'PY' => 'PYG', 'QA' => 'QAR', 'RE' => 'EUR', 'RO' => 'RON', 'RS' => 'RSD',
        'RU' => 'RUB', 'RW' => 'RWF', 'SA' => 'SAR', 'SB' => 'SBD', 'SC' => 'SCR',
        'SD' => 'SDG', 'SE' => 'SEK', 'SG' => 'SGD', 'SH' => 'SHP', 'SI' => 'EUR',
        'SJ' => 'NOK', 'SK' => 'EUR', 'SL' => 'SLL', 'SM' => 'EUR', 'SN' => 'XOF',
        'SO' => 'SOS', 'SR' => 'SRD', 'SS' => 'SSP', 'ST' => 'STN', 'SV' => 'USD',
        'SX' => 'ANG', 'SY' => 'SYP', 'SZ' => 'SZL', 'TC' => 'USD', 'TD' => 'XAF',
        'TF' => 'EUR', 'TG' => 'XOF', 'TH' => 'THB', 'TJ' => 'TJS', 'TK' => 'NZD',
        'TL' => 'USD', 'TM' => 'TMT', 'TN' => 'TND', 'TO' => 'TOP', 'TR' => 'TRY',
        'TT' => 'TTD', 'TV' => 'AUD', 'TW' => 'TWD', 'TZ' => 'TZS', 'UA' => 'UAH',
        'UG' => 'UGX', 'UM' => 'USD', 'US' => 'USD', 'UY' => 'UYU', 'UZ' => 'UZS',
        'VA' => 'EUR', 'VC' => 'XCD', 'VE' => 'VES', 'VG' => 'USD', 'VI' => 'USD',
        'VN' => 'VND', 'VU' => 'VUV', 'WF' => 'XPF', 'WS' => 'WST', 'YE' => 'YER',
        'YT' => 'EUR', 'ZA' => 'ZAR', 'ZM' => 'ZMW', 'ZW' => 'ZWL'
    );

    // Helper function to filter enabled accounts
    function digages_filterEnabledAccounts($accounts) {
        $filtered = array_filter($accounts, function($account) {
            $isEnabled = !isset($account['enabled']) || $account['enabled'] == 1;
            return $isEnabled;
        });
        return $filtered;
    }
 
    // Fetch all payment options from the database
    $allBankTransfers = digages_woodp_popup_accounts_with_ids('bank', digages_woodp_filter_active_accounts('bank', get_option('digages_direct_bank_accounts', [])));
    $allMobileMoney = digages_woodp_popup_accounts_with_ids('mobile', digages_woodp_filter_active_accounts('mobile', get_option('digages_direct_mobile_accounts', [])));
    $allCryptoMoney = digages_woodp_popup_accounts_with_ids('crypto', digages_woodp_filter_active_accounts('crypto', get_option('digages_direct_crypto_accounts', []))); 
    $allP2pPayments = digages_woodp_popup_accounts_with_ids('p2p', digages_woodp_filter_active_accounts('p2p', get_option('digages_direct_p2p_accounts', [])));

    // A record configured as a separate checkout gateway must open directly
    // into its own instructions, without exposing the other active records.
    $checkout_context = isset($_POST['record_id']) && '' !== $_POST['record_id']
        ? sanitize_text_field(wp_unslash($_POST['record_id']))
        : (isset($_POST['payment_gateway']) ? sanitize_text_field(wp_unslash($_POST['payment_gateway'])) : '');
    // An authorized order determines its gateway scope, not stale client metadata.
    if ( $context_order ) {
        $checkout_context = digages_woodp_order_popup_scope( $context_order );
    } elseif ( $context_order_id ) {
        wp_send_json_error( array( 'message' => __( 'Unable to access this payment order.', 'direct-payments-for-woocommerce' ) ), 403 );
    } elseif ( ! $checkout_context ) {
        $checkout_context = 'digages_direct_payments';
    }
    $allBankTransfers = digages_woodp_filter_accounts_for_checkout_context('bank', $allBankTransfers, $checkout_context);
    $allMobileMoney = digages_woodp_filter_accounts_for_checkout_context('mobile', $allMobileMoney, $checkout_context);
    $allCryptoMoney = digages_woodp_filter_accounts_for_checkout_context('crypto', $allCryptoMoney, $checkout_context);
    $allP2pPayments = digages_woodp_filter_accounts_for_checkout_context('p2p', $allP2pPayments, $checkout_context);
     
    // Filter for enabled ones
    $bankTransfers = digages_filterEnabledAccounts($allBankTransfers);
    $mobileMoney = digages_filterEnabledAccounts($allMobileMoney);
    $cryptoMoney = digages_filterEnabledAccounts($allCryptoMoney);
    $p2pPayments = digages_filterEnabledAccounts($allP2pPayments);
 
 
    // Helper function to filter records by country
    function digages_filter_by_country($items, $user_country, $country_field) {
        $geo_currency_enabled = get_option('digages_geo_currency', 0);
        if ($geo_currency_enabled != 1) {
            return $items;
        }

        $filtered = array_filter($items, function($item) use ($user_country, $country_field) {
            if (!isset($item[$country_field]) || !is_array($item[$country_field])) {
                return true;
            }

            $countries = array_map('strtolower', array_map('trim', $item[$country_field]));

            if (in_array('all', $countries, true) || in_array(strtolower($user_country), $countries, true)) {
                return true;
            }

            return false;
        });

        return $filtered;
    }

    // Filter all payment methods by user country
    $filteredBankTransfers = digages_filter_by_country($bankTransfers, $user_country, 'bank_country');
    $filteredMobileMoney = digages_filter_by_country($mobileMoney, $user_country, 'mobile_country');
    $filteredCryptoMoney = digages_filter_by_country($cryptoMoney, $user_country, 'crypto_country');
    $filteredP2PPayments = digages_filter_by_country($p2pPayments, $user_country, 'p2p_country'); 

    // NEW: Apply currency-based prioritization to filtered results
    // Pass the checkout currency as the default currency parameter
    $filteredBankTransfers = digages_prioritize_by_currency($filteredBankTransfers, $user_country, 'bank_currency', $country_currency_map, $currency);
    $filteredMobileMoney = digages_prioritize_by_currency($filteredMobileMoney, $user_country, 'mobile_currency', $country_currency_map, $currency);
    $filteredP2PPayments = digages_prioritize_by_currency($filteredP2PPayments, $user_country, 'p2p_currency', $country_currency_map, $currency);

    // Re-index arrays to fix potential issues with array_map
    $filteredBankTransfers = array_values($filteredBankTransfers);
    $filteredMobileMoney = array_values($filteredMobileMoney);
    $filteredCryptoMoney = array_values($filteredCryptoMoney);
    $filteredP2PPayments = array_values($filteredP2PPayments);
 

$popconvertoptiondb = get_option( 'digages_crypto_transfer_convert' );
$digagespopcyp = 'no'; 
    
$qrcodedown = plugins_url('../assets/img/qrdown.svg', __FILE__); 
$paydshowimg = plugins_url('../assets/img/showpay.svg', __FILE__); 
$qrpayshowimg = plugins_url('../assets/img/showqr.svg', __FILE__); 


// Transform bank transfers data
// if (empty($filteredBankTransfers)) {
//     $formattedBankTransfers = [];
// } else {
    // phpcs:disable PluginCheck.CodeAnalysis.ImageFunctions.NonEnqueuedImage
    $formattedBankTransfers = array_map(function ($item) use ($currency, $cart_total_float, $cart_total, $image_url, $user_country, $filteredBankTransfers, $qrcodedown, $paydshowimg, $qrpayshowimg) {
    // Determine which wrapper to use based on availability of sort code, iban, or swift
    $wrapperClass = (empty($item['sort_code']) && empty($item['iban']) && empty($item['bic_swift']) && empty($item['routing_number']) ) ? 'btssr3' : 'btssr4';
    $outerwrapperClass = (empty($item['sort_code']) && empty($item['iban']) && empty($item['bic_swift']) && empty($item['routing_number']) ) ? 'outer-wrapperp3' : 'tumaz-sccrrit';
    
    $tdisplayrec = $item['display'] ?? 'default';
    $sisplaystyle="";
    $sisplaystyle2 = '';
    $styleblc1 = 'style="display:none;"';
    $styleblc2 = '';
    if($tdisplayrec =="qrcodefirst")
    {
    $sisplaystyle = $styleblc1;
    $sisplaystyle2 = $styleblc2;
    }
    elseif($tdisplayrec =="onlyqrcode")
    {
        $sisplaystyle = $styleblc1;
    $sisplaystyle2 = $styleblc2;
    }
    elseif($tdisplayrec =="hideqrcode")
    {
    $sisplaystyle = $styleblc2;  
    $sisplaystyle2 = $styleblc1;      
    }
    else
    {
    $sisplaystyle = $styleblc2;
    $sisplaystyle2 = $styleblc1;
    } 

    
    $details = '<div class="' . $outerwrapperClass . ' digages-detailspopshow " data-woodp-logo="' . esc_url(digages_woodp_logo_for_placement($item,'checkout')) . '" data-woodp-instructions="' . esc_attr($item['payment_instructions']??'') . '" data-woodp-qr-display="' . esc_attr($tdisplayrec) . '" '. $sisplaystyle .'><div class="' . $wrapperClass . '">
    <div class="rowt">
    <div class="colt-6">
    <div class="rowt rowt-colts-1">
    <div class="colt bdttcxt">'. esc_html__('BANK NAME', 'direct-payments-for-woocommerce').'</div>
    <div class="colt bdttcxtw">' . ($item['bank_name'] ?? '') . '</div> 
    </div>
    </div>';
    // Only add the "Change" button if more than one record exists in filtered bank transfers
    if (count($filteredBankTransfers) > 1) {
    $details .= '<div class="colt-4 kjfk" style="margin-left: auto;"><span class="chaabtnd changeSelection tumaz_hand_pointer">'. esc_html__('Change', 'direct-payments-for-woocommerce'). '</span></div>';
    }
    $details .= '</div>
     <div class="colt tlks">
     <div class="rowt rowt-colts-1">
     <div class="colt bdttcxt">'. esc_html__('ACCOUNT NUMBER', 'direct-payments-for-woocommerce'). '</div>
     <div class="colt bdttcxtw">
     <div class="rowt digagescopybank-container account-container">
     <div class="colt-8 numb digages_breakword digagestext-to-copybank accounnumber" style="overflow-wrap: break-word !important;">' . ($item['account_number'] ?? '') . '</div> 
     <div class="colt-2t digagescopybank-button tumaz_hand_pointer" style="margin-left: auto;"><span class="copybank"><img src="' . esc_url($image_url) . '"></span></div>
     </div>
     </div>
     </div>
     </div>
     <div class="colt tlks">
     <div class="rowt rowt-colts-1">
     <div class="colt bdttcxt">'. esc_html__('AMOUNT', 'direct-payments-for-woocommerce'). '</div>
     <div class="colt bdttcxtw">
     <div class="rowt digagescopybank-container account-container">
     <div class="colt-8">
     <span class="digages-woodp-order-currency"></span> <span class="digages-woodp-order-amount"></span><span class="digagestext-to-copybank accounnumber" style="display: none;"><span class="digages-woodp-order-amount-simplified"></span></span></div> 
     <div class="colt-2t digagescopybank-button tumaz_hand_pointer" style="margin-left: auto;"><span class="copybank"><img src="' . esc_url($image_url) . '" /></span></div>
     </div>
     </div>
     </div>
     </div>
     <div class="colt tlks">
     <div class="rowt rowt-colts-1">
     <div class="colt bdttcxt">'. esc_html__('ACCOUNT NAME', 'direct-payments-for-woocommerce'). '</div>
     <div class="colt bdttcxtw accntnamv">'. ($item['account_name'] ?? '') . '</div> 
     </div>
     </div>';
    // Append conditional details for sort code, iban, swift
    $conditionalDetails = '';
    if (!empty($item['sort_code'])) {
    $conditionalDetails .= '
    <div class="colt tlks">
    <div class="rowt rowt-colts-1">
    <div class="colt bdttcxt">'. esc_html__('SORT CODE', 'direct-payments-for-woocommerce'). '</div>
    <div class="colt bdttcxtw">
    <div class="rowt digagescopybank-container">
    <div class="colt-8 digagestext-to-copybank accounnumber">' . ($item['sort_code'] ?? '') . '</div> 
    <div class="colt-2t digagescopybank-button tumaz_hand_pointer" style="margin-left: auto;"><span class=""><img src="' . esc_url($image_url) . '" /></span></div>
    </div>
    </div>
    </div>
    </div>';
    }

    if (!empty($item['iban'])) {
    $conditionalDetails .= '
    <div class="colt tlks">
    <div class="rowt rowt-colts-1">
    <div class="colt bdttcxt">'. esc_html__('IBAN', 'direct-payments-for-woocommerce'). '</div>
    <div class="colt bdttcxtw">
    <div class="rowt digagescopybank-container account-container">
    <div class="colt-8 digagestext-to-copybank accounnumber">' . ($item['iban'] ?? '') . '</div> 
    <div class="colt-2t digagescopybank-button tumaz_hand_pointer" style="margin-left: auto;"><span class="copybank"><img src="' . esc_url($image_url) . '" /></span></div>
    </div>
    </div>
    </div>
    </div>';
    }
    if (!empty($item['bic_swift'])) {
    $conditionalDetails .= '
    <div class="colt tlks">
    <div class="rowt rowt-colts-1">
    <div class="colt bdttcxt">'. esc_html__('BIC/SWIFT', 'direct-payments-for-woocommerce'). '</div>
    <div class="colt bdttcxtw">
    <div class="rowt digagescopybank-container account-container">
    <div class="colt-8 digagestext-to-copybank accounnumber">' . ($item['bic_swift'] ?? '') . '</div> 
    <div class="colt-2t digagescopybank-button tumaz_hand_pointer" style="margin-left: auto;"><span class="copybank"><img src="' . esc_url($image_url) . '" /></span></div>
    </div>
    </div>
    </div>
    </div>';
    }
    if (!empty($item['routing_number'])) {
    $conditionalDetails .= '
    <div class="colt tlks">
    <div class="rowt rowt-colts-1">
    <div class="colt bdttcxt">'. esc_html__('Routing Number', 'direct-payments-for-woocommerce'). '</div>
    <div class="colt bdttcxtw">
    <div class="rowt digagescopybank-container account-container">
    <div class="colt-8 digagestext-to-copybank accounnumber">' . ($item['routing_number'] ?? '') . '</div> 
    <div class="colt-2t digagescopybank-button tumaz_hand_pointer" style="margin-left: auto;"><span class="copybank"><img src="' . esc_url($image_url) . '" /></span></div>
    </div>
    </div>
    </div>
    </div>';
    }
    
    
$qr_image = '<img src="' . esc_url( $item['qr_code_url'] ?? '' ) . '" class="digages_woodp_qrcmyImg" />';
$qr_link  = ! empty( $item['bank_qrcodeurl'] ) ? esc_url( $item['bank_qrcodeurl'] ) : '';
if ( $qr_link ) {
    $qr_image = '<a href="' . $qr_link . '" target="_blank" rel="noopener noreferrer">' . $qr_image . '</a>';
}
$qrcode = ' 
<div class="digages_woodp_qrcimgBox digages-qrcodepopshow " '. $sisplaystyle2 .'>
<div class="digages_woodp_qrcimgBox3"> 

  <div class="digages_woodp_qrcimgInner"> 
    ' . $qr_image . '
  </div>
  <div class="digages_woodp_qrcscroll_down"><img src="' . ($qrcodedown) . '" /></div>
  
</div>
</div>';

    // Append conditional details for sort code, iban, swift
$chaypay = '';
$displayrec = $item['display'] ?? 'default';

if ($displayrec =='default') {
$chaypay = '
<div class="digages-qrcodepop"><img src="' . ($qrpayshowimg) . ( '" />  ' . esc_html__( 'Show QR code', 'direct-payments-for-woocommerce' ) . '</div>                            
<div class="digages-actdetailpop" style="display:none;"><img src="' ) . ($paydshowimg) . ( '" /> ' . esc_html__( 'Show payment details', 'direct-payments-for-woocommerce' ) . '</div>
' );
}
elseif ($displayrec =='qrcodefirst') {
$chaypay = '
<div class="digages-qrcodepop" style="display:none;"><img src="' . ($qrpayshowimg) . ( '" />  ' . esc_html__( 'Show QR code', 'direct-payments-for-woocommerce' ) . '</div>                            
<div class="digages-actdetailpop"><img src="' ) . ($paydshowimg) . ( '" /> ' . esc_html__( 'Show payment details', 'direct-payments-for-woocommerce' ) . '</div>
' );
} 
else
{
$chaypay = '';
} 

    // Combine all details
    return [
    'id' => uniqid(),
    'recordId' => $item['_digages_record_id'] ?? '',
    'name' => $item['bank_name'] ?? '',
    'details' => $details . $conditionalDetails . '</div></div>' . $qrcode . $chaypay // closing wrapper div
     ];
    }, $filteredBankTransfers); 
//}

// Transform mobile money data (only filtered records)
$formattedMobileMoney = array_map(function ($item) use ($currency, $cart_total_float , $cart_total, $filteredMobileMoney, $qrcodedown, $paydshowimg, $qrpayshowimg) {
$image_urlw = plugins_url('../assets/img/copy.svg', __FILE__); 
// Set up the mobile money details

    $tdisplayrec = $item['mobile_display'] ?? 'default';
    $sisplaystyle="";
    $sisplaystyle2 = '';
    $styleblc1 = 'style="display:none;"';
    $styleblc2 = '';
    if($tdisplayrec =="qrcodefirst")
    {
    $sisplaystyle = $styleblc1;
    $sisplaystyle2 = $styleblc2;
    }
    elseif($tdisplayrec =="onlyqrcode")
    {
        $sisplaystyle = $styleblc1;
    $sisplaystyle2 = $styleblc2;
    }
    elseif($tdisplayrec =="hideqrcode")
    {
    $sisplaystyle = $styleblc2;  
    $sisplaystyle2 = $styleblc1;      
    }
    else
    {
    $sisplaystyle = $styleblc2;
    $sisplaystyle2 = $styleblc1;
    }

$details = '
<div class="btssr3 digages-detailspopshow " data-woodp-logo="' . esc_url(digages_woodp_logo_for_placement($item,'checkout')) . '" data-woodp-instructions="' . esc_attr($item['payment_instructions']??'') . '" data-woodp-qr-display="' . esc_attr($tdisplayrec) . '" '. $sisplaystyle .'>
<div class="rowt">
<div class="colt-6">
<div class="rowt rowt-colts-1">
<div class="colt bdttcxt">' .esc_html__('MOBILE MONEY PROVIDER', 'direct-payments-for-woocommerce'). '</div>
<div class="colt bdttcxtw">' . ($item['mobile_name'] ?? '') . '</div>
</div>
</div>';
// Only add the "Change" button if more than one record exists in filtered mobile money options
if (count($filteredMobileMoney) > 1) {
$details .= ( '<div class="colt-4 kjf" style="margin-left: auto;"><span class="chaabtnd mobmonchangeSelection tumaz_hand_pointer">' . esc_html__( 'Change', 'direct-payments-for-woocommerce' ) . '</span></div>' );
}
$details .= '</div>
<div class="colt tlks">
<div class="rowt rowt-colts-1">
<div class="colt bdttcxt">'. esc_html__('PHONE NUMBER', 'direct-payments-for-woocommerce'). '</div>
<div class="colt bdttcxtw">
<div class="rowt digagesmobcopy-container account-container">
<div class="colt-8 ssns digages_breakword digagesmobtext-to-copy accounnumber" style="overflow-wrap: break-word !important;">' . ($item['phone_number'] ?? '') . '</div> 
<div class="colt-2t digagesmobcopy-button tumaz_hand_pointer" style="margin-left: auto;"><span class="copybank"><img src="' . esc_url($image_urlw) . '" /></span></div>
</div>
</div>
</div>
</div>
<div class="colt tlks">
<div class="rowt rowt-colts-1">
<div class="colt bdttcxt">'. esc_html__('AMOUNT', 'direct-payments-for-woocommerce'). '</div>
<div class="colt bdttcxtw">
<div class="rowt digagesmobcopy-container account-container">
<div class="colt-8">
<span class="digages-woodp-order-currency"></span> <span class="digages-woodp-order-amount"></span><span class="digagesmobtext-to-copy accounnumber" style="display: none;"><span class="digages-woodp-order-amount-simplified"></span></span></div> 
<div class="colt-2t digagesmobcopy-button tumaz_hand_pointer" style="margin-left: auto;"><span class="copybank"><img src="' . esc_url($image_urlw) . '" /></span></div>
</div>
</div>
</div>
</div>
<div class="colt tlks">
<div class="rowt rowt-colts-1">
<div class="colt bdttcxt">'. esc_html__('ACCOUNT NAME', 'direct-payments-for-woocommerce'). '</div>
<div class="colt bdttcxtw accntnam">' . ($item['account_name'] ?? '') . '</div> 
</div>
</div>
</div>';


    
$qr_image = '<img src="' . esc_url( $item['mobile_qr_code_url'] ?? '' ) . '" class="digages_woodp_qrcmyImg" />';
$qr_link  = ! empty( $item['mobile_qrcodeurl'] ) ? esc_url( $item['mobile_qrcodeurl'] ) : '';
if ( $qr_link ) {
    $qr_image = '<a href="' . $qr_link . '" target="_blank" rel="noopener noreferrer">' . $qr_image . '</a>';
}
$qrcode = '
<div class="digages_woodp_qrcimgBox digages-qrcodepopshow" '. $sisplaystyle2 .'>
<div class="digages_woodp_qrcimgBox3"> 

  <div class="digages_woodp_qrcimgInner">
    ' . $qr_image . '
  </div>
  <div class="digages_woodp_qrcscroll_down"><img src="' . ($qrcodedown) . '" /></div>
  
</div>
</div>'; 


    // Append conditional details for sort code, iban, swift
$chaypay = '';
$displayrec = $item['mobile_display'] ?? 'default';

if ($displayrec =='default') {
$chaypay = '
<div class="digages-qrcodepop"><img src="' . ($qrpayshowimg) . ( '" />  ' . esc_html__( 'Show QR code', 'direct-payments-for-woocommerce' ) . '</div>                            
<div class="digages-actdetailpop" style="display:none;"><img src="' ) . ($paydshowimg) . ( '" /> ' . esc_html__( 'Show payment details', 'direct-payments-for-woocommerce' ) . '</div>
' );
}
elseif ($displayrec =='qrcodefirst') {
$chaypay = '
<div class="digages-qrcodepop" style="display:none;"><img src="' . ($qrpayshowimg) . ( '" />  ' . esc_html__( 'Show QR code', 'direct-payments-for-woocommerce' ) . '</div>                            
<div class="digages-actdetailpop"><img src="' ) . ($paydshowimg) . ( '" /> ' . esc_html__( 'Show payment details', 'direct-payments-for-woocommerce' ) . '</div>
' );
} 
else
{
$chaypay = '';
} 

// Combine all details
return [
'id' => uniqid(),
'recordId' => $item['_digages_record_id'] ?? '',
'name' => $item['mobile_name'] ?? '',
'details' => $details . $qrcode . $chaypay // closing wrapper div
];
}, $filteredMobileMoney);

// Transform crypto money data (only filtered records)
$formattedcryptoMoney = array_map(function ($item) use ($currency, $cart_total_float , $cart_total, $filteredCryptoMoney, $popconvertoptiondb, $qrcodedown, $paydshowimg, $qrpayshowimg) {
$image_urlw = plugins_url('../assets/img/copy.svg', __FILE__); 
$auto_convert = isset($item['conversion_option']) ? 'auto' === $item['conversion_option'] : 'yes' === $popconvertoptiondb;

    
    $tdisplayrec = $item['crypto_display'] ?? 'default';
    $sisplaystyle="";
    $sisplaystyle2 = '';
    $styleblc1 = 'style="display:none;"';
    $styleblc2 = '';
    if($tdisplayrec =="qrcodefirst")
    {
    $sisplaystyle = $styleblc1;
    $sisplaystyle2 = $styleblc2;
    }
    elseif($tdisplayrec =="onlyqrcode")
    {
        $sisplaystyle = $styleblc1;
    $sisplaystyle2 = $styleblc2;
    }
    elseif($tdisplayrec =="hideqrcode")
    {
    $sisplaystyle = $styleblc2;  
    $sisplaystyle2 = $styleblc1;      
    }
    else
    {
    $sisplaystyle = $styleblc2;
    $sisplaystyle2 = $styleblc1;
    } 

// Set up the crypto money details
$details = '
<div class="btssr3 digages-woodp-crypto-width digages-detailspopshow " data-woodp-logo="' . esc_url(digages_woodp_logo_for_placement($item,'checkout')) . '" data-woodp-instructions="' . esc_attr($item['payment_instructions']??'') . '" data-woodp-qr-display="' . esc_attr($tdisplayrec) . '" '. $sisplaystyle .'>
<div class="rowt">
<div class="colt-6">
<div class="rowt rowt-colts-1">
<div class="colt bdttcxt">'. esc_html__('CRYPTOCURRENCY', 'direct-payments-for-woocommerce'). '</div>
<div class="colt bdttcxtw">' . (!empty($item['crypto_symbol']) ? $item['crypto_symbol'] : $item['crypto_name']) . '</div>
</div>
</div>';
// Only add the "Change" button if more than one record exists in filtered crypto money options
if (count($filteredCryptoMoney) > 1) {
$details .= '<div class="colt-4 kjf" style="margin-left: auto;"><span class="chaabtnd crymonchangeSelection tumaz_hand_pointer">'. esc_html__('Change', 'direct-payments-for-woocommerce').'</span></div>';
}
$details .= '</div> 
<div class="colt tlks">
<div class="rowt rowt-colts-1">
<div class="colt bdttcxt">'. esc_html__('NETWORK', 'direct-payments-for-woocommerce'). '</div>
<div class="colt bdttcxtw cryptoaccntnam">' . ($item['account_name'] ?? '') . '</div> 
</div>
</div> 
<div class="colt tlks">
<div class="rowt rowt-colts-1">
<div class="colt bdttcxt">'. esc_html__('WALLET ADDRESS', 'direct-payments-for-woocommerce'). '</div>
<div class="colt bdttcxtw">
<div class="rowt digagescrypcopy-container account-container">
<div class="colt-8 cryptossns digagescryptext-to-copy digages_breakword accounnumber" style="overflow-wrap: break-word !important;">' . ($item['phone_number'] ?? '') . '</div> 
<div class="colt-2t digagescrypcopy-button tumaz_hand_pointer" style="margin-left: auto;"><span class="copybank"><img src="' . esc_url($image_urlw) . '" /></span></div>
</div>
</div>
</div>
</div>
<div class="colt tlks">
<div class="rowt rowt-colts-1">
<div class="colt bdttcxt">'. esc_html__('AMOUNT', 'direct-payments-for-woocommerce'). '</div>
<div class="colt bdttcxtw">
<div class="rowt digagescrypcopy-container account-container">';
if ($auto_convert) 
    {
$details .= '<div class="colt-8">
<span class="digagescryptext-to-copy accounnumber">
<span class="digages-woodp-crypto-amount">0.0 </span></span>
<span class="digages-woodp-crypto-currencyr">' . ($item['crypto_symbol'] ?? '') . '</span>
<span class="digages-woodp-crypto-currency">' . ($item['crypto_name'] ?? '') . '</span>
<span style="display: none;">
<span class="digages-woodp-order-amount-simplifiedqq">'. ($cart_total_float).'</span>
<span class="digages-woodp-order-currency"></span>
<span class="digages-woodp-order-amount-simplified"></span></span></div>';
    }  
    else 
        {
$details .= '<div class="colt-8">
<span class="digages-woodp-order-currency"></span><span class="digages-woodp-order-amount"></span><span class="digagescryptext-to-copy accounnumber" style="display: none;"><span class="digages-woodp-order-amount-simplified"></span></span></div>';
        }        
$details .= '
<div class="colt-2t digagescrypcopy-button tumaz_hand_pointer" style="margin-left: auto;"><span class="copybank"><img src="' . esc_url($image_urlw) . '" /></span></div>
</div>
</div>
</div>
</div>
</div>';


    
$qr_image = '<img src="' . esc_url( $item['crypto_qr_code_url'] ?? '' ) . '" class="digages_woodp_qrcmyImg" />';
$qr_link  = ! empty( $item['crypto_qrcodeurl'] ) ? esc_url( $item['crypto_qrcodeurl'] ) : '';
if ( $qr_link ) {
    $qr_image = '<a href="' . $qr_link . '" target="_blank" rel="noopener noreferrer">' . $qr_image . '</a>';
}
$qrcode = ' 
<div class="digages_woodp_qrcimgBox digages-qrcodepopshow" '. $sisplaystyle2 .'>
<div class="digages_woodp_qrcimgBox3"> 

  <div class="digages_woodp_qrcimgInner">
    ' . $qr_image . '
  </div>
  <div class="digages_woodp_qrcscroll_down"><img src="' . ($qrcodedown) . '" /></div>
  
</div>
</div>';


    // Append conditional details for sort code, iban, swift
$chaypay = '';
$displayrec = $item['crypto_display'] ?? 'default';

if ($displayrec =='default') {
$chaypay = '
<div class="digages-qrcodepop"><img src="' . ($qrpayshowimg) . ( '" />  ' . esc_html__( 'Show QR code', 'direct-payments-for-woocommerce' ) . '</div>                            
<div class="digages-actdetailpop" style="display:none;"><img src="' ) . ($paydshowimg) . ( '" /> ' . esc_html__( 'Show payment details', 'direct-payments-for-woocommerce' ) . '</div>
' );
}
elseif ($displayrec =='qrcodefirst') {
$chaypay = '
<div class="digages-qrcodepop" style="display:none;"><img src="' . ($qrpayshowimg) . ( '" />  ' . esc_html__( 'Show QR code', 'direct-payments-for-woocommerce' ) . '</div>                            
<div class="digages-actdetailpop"><img src="' ) . ($paydshowimg) . ( '" /> ' . esc_html__( 'Show payment details', 'direct-payments-for-woocommerce' ) . '</div>
' );
} 
else
{
$chaypay = '';
} 


// phpcs:enable
// Combine all details

return [
'id' => uniqid(),
'recordId' => $item['_digages_record_id'] ?? '',
'name' => !empty($item['crypto_symbol']) ? $item['crypto_symbol'] : $item['crypto_name'],
'details' => $details . $qrcode . $chaypay // closing wrapper div
];
}, $filteredCryptoMoney);

// Transform P2P payments data (only filtered records)
$formattedP2PPayments = array_map(function ($item) use ($currency, $cart_total) {
return [
'id' => uniqid(),
'recordId' => $item['_digages_record_id'] ?? '',
'name' => $item['p2p_name'] ?? '',
'details' => ''
];
}, $filteredP2PPayments);

// Prepare the data structure
$data = [
'bankTransfers' => $formattedBankTransfers,
'mobileMoney' => $formattedMobileMoney,
'cryptoMoney' => $formattedcryptoMoney,
'p2pPayments' => $formattedP2PPayments,
];

// Return the data as a successful AJAX response
wp_send_json_success($data);
}
    
 
// Helper: remove duplicate consecutive words or values
function digages_direct_clean_duplicate($value) {
    // Trim first
    $value = trim($value);

    // If it’s email or looks like text duplicated, cut it in half
    $len = strlen($value);
    if ($len % 2 === 0) {
        $half = substr($value, 0, $len / 2);
        if ($half . $half === $value) {
            return $half;
        }
    }

    return $value;
}


add_action('wp_ajax_digages_send_p2p_confirmation', 'digages_send_p2p_confirmation');
add_action('wp_ajax_nopriv_digages_send_p2p_confirmation', 'digages_send_p2p_confirmation');// For non-logged-in users

function digages_send_p2p_confirmation() {
// Ensure the necessary parameters are received
if (isset($_POST['order_id']) && isset($_POST['user_email']) && isset($_POST['p2p_details'])) {

// Verify nonce
check_ajax_referer('digages_send_p2p_confirmation', 'nonce');
 

// Check if the required POST variables are set before processing
// Sanitize and unslash input in the same line, checking for existence
$order_id = isset($_POST['order_id']) ? sanitize_text_field(wp_unslash($_POST['order_id'])) : '';
$user_email = isset($_POST['user_email']) ? sanitize_email(wp_unslash($_POST['user_email'])) : '';
$bankName = isset($_POST['bankName']) ? wp_kses_post(wp_unslash($_POST['bankName'])) : '';
$phoneNumber = isset($_POST['phoneNumber']) ? wp_kses_post(wp_unslash($_POST['phoneNumber'])) : '';
$accountName = isset($_POST['accountName']) ? wp_kses_post(wp_unslash($_POST['accountName'])) : '';
$payment_type = isset($_POST['payment_type']) ? sanitize_key(wp_unslash($_POST['payment_type'])) : '';
$payment_type = in_array($payment_type, array('bank', 'mobile', 'crypto', 'p2p'), true) ? $payment_type : '';
$p2p_details = isset($_POST['p2p_details']) ? wp_kses_post(wp_unslash($_POST['p2p_details'])) : '';
$p2p_teldetails = isset($_POST['p2p_teldetails']) ? wp_kses_post(wp_unslash($_POST['p2p_teldetails'])) : '';
$p2p_cusdetails = isset($_POST['p2p_cusdetails']) ? wp_kses_post(wp_unslash($_POST['p2p_cusdetails'])) : '';
$dtum_amount = isset($_POST['dtum_amount']) ? sanitize_text_field(wp_unslash($_POST['dtum_amount'])) : '';
$woodpcurrency = isset($_POST['woodpcurrency']) ? wp_kses_post(wp_unslash($_POST['woodpcurrency'])) : '';
$woodpcurrencyamount = isset($_POST['woodpcurrencyamount']) ? wp_kses_post(wp_unslash($_POST['woodpcurrencyamount'])) : '';

$order = wc_get_order(absint($order_id));

if (!$order) {
    wp_send_json_error(__( 'Order not found.', 'direct-payments-for-woocommerce' ));
}

if (!function_exists('digages_require_order_access')) {
    wp_send_json_error(__( 'Unauthorized access', 'direct-payments-for-woocommerce' ), 403);
}

if (!digages_require_order_access($order)) {
    return;
}
 
// Get the option from the database
$settings = get_option('woocommerce_digages_direct_payments_settings');



// Clean duplicates inside HTML
$p2p_details = preg_replace_callback(
    '/<span class="(tumazp2pname|tumazp2ptype|tumazp2pid|tumazp2paccount)">(.*?)<\/span>/is',
    function ($matches) {
        $clean = digages_direct_clean_duplicate($matches[2]);
        return '<span class="' . esc_attr($matches[1]) . '">' . esc_html($clean) . '</span>';
    },
    $p2p_details
);

$p2p_teldetails = preg_replace_callback(
    '/<span class="(tumazp2pname|tumazp2ptype|tumazp2pid|tumazp2paccount)">(.*?)<\/span>/is',
    function ($matches) {
        $clean = digages_direct_clean_duplicate($matches[2]);
        return '<span class="' . esc_attr($matches[1]) . '">' . esc_html($clean) . '</span>';
    },
    $p2p_teldetails
);
 
 

// 

$paymentdetailsmain = $bankName . ' | ' . $phoneNumber . ' | ' . $accountName; 
$uploaded_url = get_post_meta($order_id, '_screenshot_file', true);
 

$paydata = $paymentdetailsmain; // Ensure the URL is valid

// Input text
$input = $paydata;

// Split the string by the delimiter '|'
$parts = array_map('trim', explode('|', $input));

$results = [];

foreach ($parts as $part) {
// Find the length of the possible duplicate
$length = intdiv(strlen($part), 2);

// Get the first half of the string
$firstHalf = substr($part, 0, $length);

// Get the second half of the string
$secondHalf = substr($part, $length);

// Check if the two halves are identical
if ($firstHalf === $secondHalf) {
    $results[] = $firstHalf;
} else {
    // Try different lengths for the pattern
    $foundPattern = false;
    $textLength = strlen($part);
    
    for ($i = 1; $i <= $textLength / 2; $i++) {
        $pattern = substr($part, 0, $i);
        $remaining = str_replace($pattern, '', $part);
        
        // If the text consists entirely of repetitions of the pattern
        if (empty($remaining)) {
            $results[] = $pattern;
            $foundPattern = true;
            break;
        }
    }
    
    // If no pattern found, add the original part
    if (!$foundPattern) {
        $results[] = $part;
    }
}
}


// Convert array back to string for readable storage
$final_string = implode(' | ', $results);

// Continue with processing $uploaded_url

// error_log('details:'.$paymentdetailsmain);
// error_log('upload:'.$uploaded_url);
add_post_meta($order_id, '_digages_paymentdetails', $final_string); // Update the post meta with the payment details

// 
 

// 
 
// Build the subject amount from the trusted order total. The amount posted by the
// browser can contain the text of multiple responsive amount elements (for example,
// "$8$8$8"), which caused the duplicated value in admin email subjects.
$decoded_amount = html_entity_decode(
    wp_strip_all_tags(
        wc_price(
            $order->get_total(),
            array( 'currency' => $order->get_currency() )
        )
    ),
    ENT_QUOTES,
    get_bloginfo( 'charset' )
);
 


$scrimg = $uploaded_url;
$scrimglink = $scrimg;

// Determine the image extension
$image_extension = pathinfo($scrimg, PATHINFO_EXTENSION);

// Send the email to the admin
$admin_email_default = get_option('admin_email');// Get the WordPress admin email 
 
// $admin_email = isset($settings['enable_email_notifications_id']) ? sanitize_text_field($settings['enable_email_notifications_id']) : $admin_email_default; 

$admin_email = $admin_email_default; 

//$admin_email = 'tumazfresh@gmail.com';// Get the WordPress admin email


$admin_subject = 'Payment of ' . $decoded_amount . ' from ' . $user_email; 

$admin_message = function_exists( 'digages_direct_payments_admin_payment_email' )
	? digages_direct_payments_admin_payment_email( $order, $user_email, $bankName, $phoneNumber, $accountName )
	: '<p>' . html_entity_decode( $p2p_details, ENT_QUOTES | ENT_SUBSTITUTE | ENT_HTML401, 'UTF-8' ) . '</p>';

$telegram_message =  '<p>' . html_entity_decode( $p2p_teldetails, ENT_QUOTES | ENT_SUBSTITUTE | ENT_HTML401, 'UTF-8' ) . '</p>';



// Set the email headers to send HTML
$headers = array('Content-Type: text/html; charset=UTF-8');

// Fetch the image content for attachment 
// Fetch the image content for attachment
$image_data = wp_remote_get($scrimglink);
if (is_wp_error($image_data)) {
// Handle the error if the image couldn't be fetched
// error_log('Error fetching image data');
} else {
global $wp_filesystem;

// Initialize the WP_Filesystem
if (!function_exists('WP_Filesystem')) {
require_once ABSPATH . 'wp-admin/includes/file.php';
}
WP_Filesystem();

// Set the path for the temporary file with the correct extension
$temp_file = wp_tempnam() . '.' . $image_extension;

// Save the image to the temporary file
$wp_filesystem->put_contents($temp_file, wp_remote_retrieve_body($image_data));

// Add the attachment to the email
$attachments = array($temp_file);

// Attempt to send the email to admin
//$admin_mail_sent = wp_mail($admin_email, $admin_subject, $admin_message, $headers, $attachments);
 
// Convert comma-separated emails to array and send to each
$admin_mail_sent = false;
$enable_email_notifications = isset($settings['enable_email_notifications']) ? sanitize_text_field($settings['enable_email_notifications']) : ''; 

if ($enable_email_notifications === 'yes') {
    $email_list = array_map('trim', explode(',', $admin_email));
    $admin_mail_sent = function_exists( 'digages_direct_payments_send_admin_payment_notification' )
        ? digages_direct_payments_send_admin_payment_notification(
            $order,
            $attachments,
            array(
                'type'      => $payment_type,
                'provider'  => sanitize_text_field(wp_strip_all_tags($bankName)),
                'reference' => sanitize_text_field(wp_strip_all_tags($phoneNumber)),
                'holder'    => sanitize_text_field(wp_strip_all_tags($accountName)),
            )
        )
        : wp_mail( $email_list, $admin_subject, $admin_message, $headers, $attachments );
}



// Clean up the temporary file
wp_delete_file($temp_file);


//error_log('Admin Email Message: ' . $telegram_message ); // Log the message content for debugging

// Send Telegram message via API 


// Make sure it's an array
if (is_array($settings)) {
    $enable_telegram       = isset($settings['enable_telegram']) ? sanitize_text_field($settings['enable_telegram']) : '';
    $enable_telegram_proof = isset($settings['enable_telegram_proof']) ? sanitize_text_field($settings['enable_telegram_proof']) : '';
    $telegram_chatid       = isset($settings['telegram_chatid']) ? sanitize_text_field($settings['telegram_chatid']) : ''; 
}

if ($enable_telegram === 'yes') {

$teleimg = 'https://digages.com/img.png';

if (!empty($scrimglink) ) {
$teleimg = $scrimglink;
}
 
                $telegram_data = [ 
                    'chat_id' => $telegram_chatid,
                    'message' => $telegram_message,
                    'image_url' => $teleimg
                ];

                    $time = gmdate("His"); 

                                // Prepare the Telegram API URL with a timestamp to prevent caching
                $telegram_url = 'https://pub.digages.com/api/telegram/telegram.php?v=' . time();

                // Make the POST request using WordPress HTTP API
                $response = wp_remote_post($telegram_url, array(
                    'method'      => 'POST',
                    'body'        => $telegram_data, // Assuming $telegram_data is already defined
                    'timeout'     => 10,
                    'sslverify'   => false, // Equivalent to CURLOPT_SSL_VERIFYPEER, false
                    'redirection' => 5,    // Default redirection limit
                ));

                // Check for WP_Error
                if (is_wp_error($response)) {
                    $error_message = $response->get_error_message();
                    //error_log('Telegram API WP_Error: ' . $error_message);
                } else {
                    // Get the HTTP status code
                    $http_code = wp_remote_retrieve_response_code($response);
                    
                    // Get the response body
                    $telegram_response = wp_remote_retrieve_body($response);
                    
                    // Decode the JSON response
                    $telegram_result = json_decode($telegram_response, true);
                    
                    if ($telegram_result && isset($telegram_result['success']) && $telegram_result['success']) {
                        //error_log('Telegram message and photo sent successfully: ' . $telegram_result['message']);
                    } else {
                        $error_message = isset($telegram_result['message']) ? $telegram_result['message'] : 'Unknown error';
                        //error_log('Telegram API Error: ' . $error_message . ' (HTTP ' . $http_code . ')');
                    }
                }

            }

if ($admin_mail_sent) {
// Email was sent successfully
// error_log('Email sent');
} else {
// Email failed to send
// error_log('Email not sent');
}
}

// Store customer payment details without resending the status notification.
if ($order) {
    $order->update_meta_data('_p2p_cusdetails', $p2p_cusdetails);
    $order->save();

    // Keep native WooCommerce notifications and send a fallback only when needed.
    digages_woodp_maybe_send_customer_order_receipt( $order );

    wp_send_json_success('Order processed successfully.');
} else {
    wp_send_json_error(__( 'Order not found.', 'direct-payments-for-woocommerce' ));
}


} else {
wp_send_json_error(__( 'Invalid data provided.', 'direct-payments-for-woocommerce' ));
}

wp_die();// Terminate the script
}


// do action for skipped screenshot


add_action('wp_ajax_digages_send_p2p_confirmation_skip', 'digages_send_p2p_confirmation_skip');
add_action('wp_ajax_nopriv_digages_send_p2p_confirmation_skip', 'digages_send_p2p_confirmation_skip');// For non-logged-in users

function digages_send_p2p_confirmation_skip() {
// Ensure the necessary parameters are received
if (isset($_POST['order_id']) && isset($_POST['user_email']) && isset($_POST['p2p_details'])) {

// Verify nonce
check_ajax_referer('digages_send_p2p_confirmation', 'nonce');
 

// Check if the required POST variables are set before processing
// Sanitize and unslash input in the same line, checking for existence
$order_id = isset($_POST['order_id']) ? sanitize_text_field(wp_unslash($_POST['order_id'])) : '';
$user_email = isset($_POST['user_email']) ? sanitize_email(wp_unslash($_POST['user_email'])) : '';
$bankName = isset($_POST['bankName']) ? wp_kses_post(wp_unslash($_POST['bankName'])) : '';
$phoneNumber = isset($_POST['phoneNumber']) ? wp_kses_post(wp_unslash($_POST['phoneNumber'])) : '';
$accountName = isset($_POST['accountName']) ? wp_kses_post(wp_unslash($_POST['accountName'])) : '';
$payment_type = isset($_POST['payment_type']) ? sanitize_key(wp_unslash($_POST['payment_type'])) : '';
$payment_type = in_array($payment_type, array('bank', 'mobile', 'crypto', 'p2p'), true) ? $payment_type : '';
$p2p_details = isset($_POST['p2p_details']) ? wp_kses_post(wp_unslash($_POST['p2p_details'])) : '';
$p2p_teldetails = isset($_POST['p2p_teldetails']) ? wp_kses_post(wp_unslash($_POST['p2p_teldetails'])) : '';
$p2p_cusdetails = isset($_POST['p2p_cusdetails']) ? wp_kses_post(wp_unslash($_POST['p2p_cusdetails'])) : '';
$dtum_amount = isset($_POST['dtum_amount']) ? sanitize_text_field(wp_unslash($_POST['dtum_amount'])) : '';
$woodpcurrency = isset($_POST['woodpcurrency']) ? wp_kses_post(wp_unslash($_POST['woodpcurrency'])) : '';
$woodpcurrencyamount = isset($_POST['woodpcurrencyamount']) ? wp_kses_post(wp_unslash($_POST['woodpcurrencyamount'])) : '';

$order = wc_get_order(absint($order_id));

if (!$order) {
    wp_send_json_error(__( 'Order not found.', 'direct-payments-for-woocommerce' ));
}

if (!function_exists('digages_require_order_access')) {
    wp_send_json_error(__( 'Unauthorized access', 'direct-payments-for-woocommerce' ), 403);
}

if (!digages_require_order_access($order)) {
    return;
}


// Get the option from the database
$settings = get_option('woocommerce_digages_direct_payments_settings');

// Clean duplicates inside HTML
$p2p_details = preg_replace_callback(
    '/<span class="(tumazp2pname|tumazp2ptype|tumazp2pid|tumazp2paccount)">(.*?)<\/span>/is',
    function ($matches) {
        $clean = digages_direct_clean_duplicate($matches[2]);
        return '<span class="' . esc_attr($matches[1]) . '">' . esc_html($clean) . '</span>';
    },
    $p2p_details
);

$p2p_teldetails = preg_replace_callback(
    '/<span class="(tumazp2pname|tumazp2ptype|tumazp2pid|tumazp2paccount)">(.*?)<\/span>/is',
    function ($matches) {
        $clean = digages_direct_clean_duplicate($matches[2]);
        return '<span class="' . esc_attr($matches[1]) . '">' . esc_html($clean) . '</span>';
    },
    $p2p_teldetails
);
 

// 

$paymentdetailsmain = $bankName . ' | ' . $phoneNumber . ' | ' . $accountName; 
 

$paydata = $paymentdetailsmain; // Ensure the URL is valid

// Input text
$input = $paydata;

// Split the string by the delimiter '|'
$parts = array_map('trim', explode('|', $input));

$results = [];

foreach ($parts as $part) {
// Find the length of the possible duplicate
$length = intdiv(strlen($part), 2);

// Get the first half of the string
$firstHalf = substr($part, 0, $length);

// Get the second half of the string
$secondHalf = substr($part, $length);

// Check if the two halves are identical
if ($firstHalf === $secondHalf) {
    $results[] = $firstHalf;
} else {
    // Try different lengths for the pattern
    $foundPattern = false;
    $textLength = strlen($part);
    
    for ($i = 1; $i <= $textLength / 2; $i++) {
        $pattern = substr($part, 0, $i);
        $remaining = str_replace($pattern, '', $part);
        
        // If the text consists entirely of repetitions of the pattern
        if (empty($remaining)) {
            $results[] = $pattern;
            $foundPattern = true;
            break;
        }
    }
    
    // If no pattern found, add the original part
    if (!$foundPattern) {
        $results[] = $part;
    }
}
}


// Convert array back to string for readable storage
$final_string = implode(' | ', $results);

// Continue with processing $uploaded_url
 
add_post_meta($order_id, '_digages_paymentdetails', $final_string); // $final_string Update the post meta with the payment details
 
 
// Always use the server-side order total for email subjects. Responsive checkout
// markup can cause the browser-posted amount to contain the same value repeatedly.
$decoded_amount = html_entity_decode(
    wp_strip_all_tags(
        wc_price(
            $order->get_total(),
            array( 'currency' => $order->get_currency() )
        )
    ),
    ENT_QUOTES,
    get_bloginfo( 'charset' )
);


// Send the email to the admin
$admin_email_default = get_option('admin_email');// Get the WordPress admin email 
 
// $admin_email = isset($settings['enable_email_notifications_id']) ? sanitize_text_field($settings['enable_email_notifications_id']) : $admin_email_default; 

$admin_email = $admin_email_default; 


  
//$admin_email = 'tumazfresh@gmail.com';// Get the WordPress admin email
$admin_subject = 'Payment of ' . $decoded_amount . ' from ' . $user_email;

$admin_message = function_exists( 'digages_direct_payments_admin_payment_email' )
	? digages_direct_payments_admin_payment_email( $order, $user_email, $bankName, $phoneNumber, $accountName )
	: '<p>' . html_entity_decode( $p2p_details, ENT_QUOTES | ENT_SUBSTITUTE | ENT_HTML401, 'UTF-8' ) . '</p>';

$telegram_message =  '<p>' . html_entity_decode( $p2p_teldetails, ENT_QUOTES | ENT_SUBSTITUTE | ENT_HTML401, 'UTF-8' ) . '</p>';


// Set the email headers to send HTML
$headers = array('Content-Type: text/html; charset=UTF-8');

// Attempt to send the email to admin
//$admin_mail_sent = wp_mail($admin_email, $admin_subject, $admin_message, $headers);

// Convert comma-separated emails to array and send to each
$admin_mail_sent = false;
$enable_email_notifications = isset($settings['enable_email_notifications']) ? sanitize_text_field($settings['enable_email_notifications']) : ''; 

if ($enable_email_notifications === 'yes') {
    $email_list = array_map('trim', explode(',', $admin_email));
    $admin_mail_sent = function_exists( 'digages_direct_payments_send_admin_payment_notification' )
        ? digages_direct_payments_send_admin_payment_notification(
            $order,
            array(),
            array(
                'type'      => $payment_type,
                'provider'  => sanitize_text_field(wp_strip_all_tags($bankName)),
                'reference' => sanitize_text_field(wp_strip_all_tags($phoneNumber)),
                'holder'    => sanitize_text_field(wp_strip_all_tags($accountName)),
            )
        )
        : wp_mail( $email_list, $admin_subject, $admin_message, $headers );
}


//error_log('Admin Email Message: ' . $telegram_message ); // Log the message content for debugging

// Send Telegram message via API 


// Make sure it's an array
if (is_array($settings)) {
    $enable_telegram       = isset($settings['enable_telegram']) ? sanitize_text_field($settings['enable_telegram']) : '';
    $enable_telegram_proof = isset($settings['enable_telegram_proof']) ? sanitize_text_field($settings['enable_telegram_proof']) : '';
    $telegram_chatid       = isset($settings['telegram_chatid']) ? sanitize_text_field($settings['telegram_chatid']) : ''; 
}

if ($enable_telegram === 'yes') {
      
$teleimg = 'https://digages.com/img.png';
 
 
                $telegram_data = [ 
                    'chat_id' => $telegram_chatid,
                    'message' => $telegram_message,
                    'image_url' => $teleimg
                ];

                    $time = gmdate("His");  

                                // Prepare the Telegram API URL with a timestamp to prevent caching
                $telegram_url = 'https://pub.digages.com/api/telegram/telegram.php?v=' . time();

                // Make the POST request using WordPress HTTP API
                $response = wp_remote_post($telegram_url, array(
                    'method'      => 'POST',
                    'body'        => $telegram_data, // Assuming $telegram_data is already defined
                    'timeout'     => 10,
                    'sslverify'   => false, // Equivalent to CURLOPT_SSL_VERIFYPEER, false
                    'redirection' => 5,    // Default redirection limit
                ));

                // Check for WP_Error
                if (is_wp_error($response)) {
                    $error_message = $response->get_error_message();
                    //error_log('Telegram API WP_Error: ' . $error_message);
                } else {
                    // Get the HTTP status code
                    $http_code = wp_remote_retrieve_response_code($response);
                    
                    // Get the response body
                    $telegram_response = wp_remote_retrieve_body($response);
                    
                    // Decode the JSON response
                    $telegram_result = json_decode($telegram_response, true);
                    
                    if ($telegram_result && isset($telegram_result['success']) && $telegram_result['success']) {
                        //error_log('Telegram message and photo sent successfully: ' . $telegram_result['message']);
                    } else {
                        $error_message = isset($telegram_result['message']) ? $telegram_result['message'] : 'Unknown error';
                        //error_log('Telegram API Error: ' . $error_message . ' (HTTP ' . $http_code . ')');
                    }
                } 

            }


if ($admin_mail_sent) {
// Email was sent successfully
// error_log('Email sent');
} else {
// Email failed to send
// error_log('Email not sent');
}
}

// Store customer payment details without resending the status notification.
// if ($admin_mail_sent) {
// Add the P2P customer details as custom order meta
$order = wc_get_order($order_id);
if ($order) {
    $order->update_meta_data('_p2p_cusdetails', $p2p_cusdetails);
    $order->save();

    // Keep native WooCommerce notifications and send a fallback only when needed.
    digages_woodp_maybe_send_customer_order_receipt( $order );

    wp_send_json_success('Order processed successfully.');
} else {
    wp_send_json_error(__( 'Order not found.', 'direct-payments-for-woocommerce' ));
}

// wp_send_json_success('Emails sent successfully.');
// } else {
// wp_send_json_error('Admin email failed to send.');
// }


wp_die();// Terminate the script
}


// Add P2P Customer Details to the Customer Email
add_filter('woocommerce_email_order_meta', 'digages_add_p2p_cusdetails_to_email', 20, 3);
function digages_add_p2p_cusdetails_to_email($order, $sent_to_admin, $plain_text) {
$p2p_cusdetails = $order->get_meta('_p2p_cusdetails');

if ($p2p_cusdetails) {
// Allowed HTML tags
$allowed_tags = [
'p' => [],
'br' => [],
'h2' => [],
'li' => [],
'ul' => [],
'div' => [],
'span' => [],
'strong' => [],
];

// Sanitize and allow specific HTML tags
echo wp_kses('<p>' . nl2br($p2p_cusdetails) . '</p>', $allowed_tags);

}
}
?> 
