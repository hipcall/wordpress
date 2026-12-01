<?php
/**
 * Helper functions for region selection and UUID validation.
 *
 * @package Hipcall
 */

// Exit if accessed directly.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Get the default region based on the WordPress site locale ('tr' for tr_TR, 'global' otherwise).
 *
 * @return string 'tr' or 'global'.
 */
function hipcall_get_default_region() {
	return ( strpos( determine_locale(), 'tr' ) === 0 ) ? 'tr' : 'global';
}

/**
 * Get the active Hipcall base domain according to the selected region.
 *
 * @return string 'https://use.hipcall.com.tr' or 'https://use.hipcall.com'.
 */
function hipcall_get_base_url() {
	$region = get_option( 'hipcall_region', hipcall_get_default_region() );
	return ( 'tr' === $region ) ? 'https://use.hipcall.com.tr' : 'https://use.hipcall.com';
}

/**
 * Extract a UUID from a raw string (e.g., a bare UUID, a widget URL, or a full <script> snippet).
 *
 * @param string $raw Raw input string.
 * @return string Lowercase UUID if found, or empty string.
 */
function hipcall_extract_uuid( $raw ) {
	if ( preg_match( '/[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}/i', (string) $raw, $matches ) ) {
		return strtolower( $matches[0] );
	}
	return '';
}

/**
 * Check whether a string is a valid UUID.
 *
 * @param string $value String to validate.
 * @return bool True if valid UUID.
 */
function hipcall_is_valid_uuid( $value ) {
	return (bool) preg_match( '/^[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}$/i', (string) $value );
}

/**
 * Check whether a string is a valid identity verification secret: 1-256 printable ASCII characters without whitespace.
 *
 * @param string $value Secret to validate.
 * @return bool True if valid.
 */
function hipcall_is_valid_secret( $value ) {
	return (bool) preg_match( '/^[\x21-\x7E]{1,256}$/', (string) $value );
}

/**
 * Convert a phone number to E.164 format (for example +905321234567).
 *
 * The Hipcall widget rejects phone numbers it cannot parse and the visitor then cannot start a
 * chat, so anything that cannot be converted with confidence returns an empty string.
 *
 * @param string $raw          Phone number as entered by the user.
 * @param string $calling_code Country calling code for national numbers (for example "+90" or "90").
 * @return string E.164 phone number, or '' if the number cannot be converted.
 */
function hipcall_normalize_phone( $raw, $calling_code = '' ) {
	$raw = trim( (string) $raw );
	if ( '' === $raw ) {
		return '';
	}

	$digits = preg_replace( '/\D+/', '', $raw );
	if ( '' === $digits ) {
		return '';
	}

	if ( 0 === strpos( $raw, '+' ) ) {
		$e164 = $digits;
	} elseif ( 0 === strpos( $digits, '00' ) ) {
		$e164 = substr( $digits, 2 );
	} else {
		$country_digits = preg_replace( '/\D+/', '', (string) $calling_code );
		if ( '' === $country_digits ) {
			return '';
		}

		// Drop the national trunk prefix (the leading 0 in "0532 123 45 67"). Italy keeps it in E.164.
		$national = '39' === $country_digits ? $digits : ltrim( $digits, '0' );

		// The number may already start with the calling code without a "+" (for example "905321234567").
		if ( 0 === strpos( $national, $country_digits ) && strlen( $national ) > 10 ) {
			$e164 = $national;
		} else {
			$e164 = $country_digits . $national;
		}
	}

	// E.164 allows at most 15 digits; shorter than 8 is not a real subscriber number.
	if ( ! preg_match( '/^[1-9][0-9]{7,14}$/', $e164 ) ) {
		return '';
	}

	return '+' . $e164;
}

/**
 * Get the country calling code for an ISO 3166-1 alpha-2 country code from WooCommerce.
 *
 * @param string $country Country code such as "TR". Empty uses the store's base country.
 * @return string Calling code such as "+90", or '' when WooCommerce is not available.
 */
function hipcall_get_country_calling_code( $country = '' ) {
	if ( ! function_exists( 'WC' ) ) {
		return '';
	}

	$wc = WC();
	if ( ! is_object( $wc ) || empty( $wc->countries ) || ! is_object( $wc->countries ) ) {
		return '';
	}

	$country = strtoupper( trim( (string) $country ) );
	if ( '' === $country && method_exists( $wc->countries, 'get_base_country' ) ) {
		$country = (string) $wc->countries->get_base_country();
	}
	if ( '' === $country || ! method_exists( $wc->countries, 'get_country_calling_code' ) ) {
		return '';
	}

	$code = $wc->countries->get_country_calling_code( $country );

	// A few countries share several codes; only a single, unambiguous code is used.
	return is_string( $code ) ? $code : '';
}

/**
 * Get a user's phone number in E.164 format.
 *
 * Uses the WooCommerce billing phone when WooCommerce is active. Other plugins can supply a number
 * through the `hipcall_user_phone` filter.
 *
 * @param WP_User $user User object.
 * @return string E.164 phone number, or '' if none is available.
 */
function hipcall_get_user_phone( $user ) {
	if ( ! $user instanceof WP_User || ! $user->exists() ) {
		return '';
	}

	$phone   = '';
	$country = '';

	if ( class_exists( 'WC_Customer' ) ) {
		try {
			$customer = new WC_Customer( $user->ID );
			$phone    = (string) $customer->get_billing_phone();
			$country  = (string) $customer->get_billing_country();
		} catch ( Exception $e ) {
			$phone = '';
		}
	}

	/**
	 * Filters the raw phone number sent to Hipcall for a logged-in user.
	 *
	 * Return a number in international format (for example "+905321234567") or a national number;
	 * national numbers are converted with the user's WooCommerce billing country or the store country.
	 *
	 * @param string  $phone Phone number found for the user ('' if none).
	 * @param WP_User $user  The logged-in user.
	 */
	$phone = (string) apply_filters( 'hipcall_user_phone', $phone, $user );

	return hipcall_normalize_phone( $phone, hipcall_get_country_calling_code( $country ) );
}
