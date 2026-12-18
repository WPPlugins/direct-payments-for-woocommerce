<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

// phpcs:disable 
// Get user country
$user_country = 'Unknown';
$customer = WC()->customer;

if ($customer) {
    $billing_country = $customer->get_billing_country();
    if (!empty($billing_country)) {
        $user_country = $billing_country;
    } else {
        $shipping_country = $customer->get_shipping_country();
        if (!empty($shipping_country)) {
            $user_country = $shipping_country;
        }
    }
}
// phpcs:enable
// Helper function to check if country is allowed
function digages_checkCountryp2p($allowedCountries, $userCountry) {
    if (empty($allowedCountries)) {
        return true; // Allow if not set
    }

    $countries = [];
    
    if (is_array($allowedCountries)) {
        $countries = array_map('trim', $allowedCountries);
    } elseif (is_string($allowedCountries)) {
        if (trim($allowedCountries) === '') {
            return true; // Allow if empty string
        }
        $countries = array_map('trim', explode(',', $allowedCountries));
    } else {
        return true; // Allow if invalid format
    }

    // Check if 'All' countries allowed
    if (in_array('All', $countries, true)) {
        return true;
    }

    // Check if user's country is allowed
    return in_array($userCountry, $countries, true);
}
