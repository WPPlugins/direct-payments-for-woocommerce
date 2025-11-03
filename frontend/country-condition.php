<?php
if ( ! defined( 'ABSPATH' ) ) exit; // Exit if accessed directly 
// Get user country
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

// Enhanced helper function to check country (optimized from first code)
function digages_checkCountry($countryData, $userCountry) {
    // Check the digages_geo_currency option first
    $geo_currency_enabled = get_option('digages_geo_currency', 0);
    if ($geo_currency_enabled != 1) {
        return true; // Allow all if geo-filtering is disabled
    }
    
    // Allow if country data is not set
    if (!isset($countryData)) {
        return true;
    }

    $countries = [];
    
    // Handle both array and string formats
    if (is_array($countryData)) {
        $countries = array_map('trim', $countryData);
    } elseif (is_string($countryData)) {
        // Allow if empty string
        if (trim($countryData) === '') {
            return true;
        }
        $countries = array_map('trim', explode(',', $countryData));
    } else {
        // Allow if neither array nor string (unexpected data type)
        return true;
    }

    // Check if 'all' is in the countries (case-sensitive)
    if (in_array('all', $countries, true)) {
        return true;
    }

    // Check if user's country is in the allowed countries (case-sensitive)
    return in_array($userCountry, $countries, true);
}

// Enhanced helper function to check if a record is enabled
function digages_isEnabled($record) {
    // Check if enabled key exists and if it's set to 1
    // If enabled key doesn't exist, we assume it's enabled for backward compatibility
    return (!isset($record['enabled']) || $record['enabled'] == 1);
}

// Get data from WordPress options and filter out disabled records immediately
$bankTransfers = array_filter(get_option('digages_direct_bank_accounts', []), function($bank) {
    return (!isset($bank['enabled']) || $bank['enabled'] == 1);
});

$mobileMoney = array_filter(get_option('digages_direct_mobile_accounts', []), function($mobile) {
    return (!isset($mobile['enabled']) || $mobile['enabled'] == 1);
});

$cryptoMoney = array_filter(get_option('digages_direct_crypto_accounts', []), function($crypto) {
    return (!isset($crypto['enabled']) || $crypto['enabled'] == 1);
});

$p2pPayments = array_filter(get_option('digages_direct_p2p_accounts', []), function($p2p) {
    return (!isset($p2p['enabled']) || $p2p['enabled'] == 1);
});

// Filter by country only (enabled records are already filtered above)
$filteredBankTransfers = array_filter($bankTransfers, function($bank) use ($user_country) {
    return digages_checkCountry($bank['bank_country'], $user_country);
});
$enabled_optionsbankq = !empty($filteredBankTransfers);

// Filter Mobile Money by country only (enabled records are already filtered above)
$filteredMobileMoney = array_filter($mobileMoney, function($mobile) use ($user_country) {
    return digages_checkCountry($mobile['mobile_country'], $user_country);
});
$enabled_optionsmobq = !empty($filteredMobileMoney);

// Filter Crypto by country only (enabled records are already filtered above)
$filteredCryptoMoney = array_filter($cryptoMoney, function($crypto) use ($user_country) {
    return digages_checkCountry($crypto['crypto_country'], $user_country);
});
$enabled_optionscrypq = !empty($filteredCryptoMoney);

// Filter P2P Payments by country only (enabled records are already filtered above)
$filteredP2PPayments = array_filter($p2pPayments, function($p2p) use ($user_country) {
    return digages_checkCountry($p2p['p2p_country'], $user_country);
});
$enabled_optionsp2pq = !empty($filteredP2PPayments);

// Debug information  
// echo "User Country: " . $user_country . "<br>";
// echo "Total Bank Transfers (enabled only): " . count($bankTransfers) . "<br>";
// echo "Total Mobile Money (enabled only): " . count($mobileMoney) . "<br>";
// echo "Total Crypto (enabled only): " . count($cryptoMoney) . "<br>";
// echo "Total P2P (enabled only): " . count($p2pPayments) . "<br>";
// echo "Filtered Bank Transfers: " . count($filteredBankTransfers) . "<br>";
// echo "Filtered Mobile Money: " . count($filteredMobileMoney) . "<br>";
// echo "Filtered Crypto: " . count($filteredCryptoMoney) . "<br>";
// echo "Filtered P2P: " . ($enabled_optionsp2pq) . "<br>";

// Alternative verbose approach for debugging (commented out)
/*
// Filter Bank Transfers with detailed logging
$filteredBankTransfers = [];
foreach ($bankTransfers as $index => $bank) {
    $isEnabled = digages_isEnabled($bank);
    $isCountryAllowed = digages_checkCountry($bank['bank_country'], $user_country);
    
    if ($isEnabled && $isCountryAllowed) {
        $filteredBankTransfers[] = $bank;
        // echo "Bank {$index}: Enabled and allowed for {$user_country}<br>";
    } else {
        // echo "Bank {$index}: " . ($isEnabled ? "Enabled" : "Disabled") . " and " . ($isCountryAllowed ? "Allowed" : "Not allowed") . " for {$user_country}<br>";
    }
}

// Filter Mobile Money with detailed logging
$filteredMobileMoney = [];
foreach ($mobileMoney as $index => $mobile) {
    $isEnabled = digages_isEnabled($mobile);
    $isCountryAllowed = digages_checkCountry($mobile['mobile_country'], $user_country);
    
    if ($isEnabled && $isCountryAllowed) {
        $filteredMobileMoney[] = $mobile;
        // echo "Mobile {$index}: Enabled and allowed for {$user_country}<br>";
    } else {
        // echo "Mobile {$index}: " . ($isEnabled ? "Enabled" : "Disabled") . " and " . ($isCountryAllowed ? "Allowed" : "Not allowed") . " for {$user_country}<br>";
    }
}

// Filter Crypto with detailed logging
$filteredCryptoMoney = [];
foreach ($cryptoMoney as $index => $crypto) {
    $isEnabled = digages_isEnabled($crypto);
    $isCountryAllowed = digages_checkCountry($crypto['crypto_country'], $user_country);
    
    if ($isEnabled && $isCountryAllowed) {
        $filteredCryptoMoney[] = $crypto;
        // echo "Crypto {$index}: Enabled and allowed for {$user_country}<br>";
    } else {
        // echo "Crypto {$index}: " . ($isEnabled ? "Enabled" : "Disabled") . " and " . ($isCountryAllowed ? "Allowed" : "Not allowed") . " for {$user_country}<br>";
    }
}

// Filter P2P with detailed logging
$filteredP2PPayments = [];
foreach ($p2pPayments as $index => $p2p) {
    $isEnabled = digages_isEnabled($p2p);
    $isCountryAllowed = digages_checkCountry($p2p['p2p_country'], $user_country);
    
    if ($isEnabled && $isCountryAllowed) {
        $filteredP2PPayments[] = $p2p;
        // echo "P2P {$index}: Enabled and allowed for {$user_country}<br>";
    } else {
        // echo "P2P {$index}: " . ($isEnabled ? "Enabled" : "Disabled") . " and " . ($isCountryAllowed ? "Allowed" : "Not allowed") . " for {$user_country}<br>";
    }
}
*/

?>