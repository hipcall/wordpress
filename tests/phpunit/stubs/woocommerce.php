<?php
/**
 * Minimal WooCommerce stand-ins for testing the phone lookup without installing WooCommerce.
 *
 * Only the methods the plugin calls are implemented. Values come from user meta, as in WooCommerce,
 * and the store's base country comes from $GLOBALS['hipcall_test_wc_base_country'] (empty by default).
 *
 * @package Hipcall
 */

// phpcs:disable Generic.Files.OneObjectStructurePerFile.MultipleFound, WordPress.NamingConventions

if ( ! class_exists( 'WC_Customer' ) ) {
	/**
	 * Stand-in for WC_Customer.
	 */
	class WC_Customer {
		/**
		 * User ID.
		 *
		 * @var int
		 */
		private $id;

		/**
		 * Constructor.
		 *
		 * @param int $id User ID.
		 */
		public function __construct( $id ) {
			$this->id = (int) $id;
		}

		/**
		 * Billing phone.
		 *
		 * @return string
		 */
		public function get_billing_phone() {
			return (string) get_user_meta( $this->id, 'billing_phone', true );
		}

		/**
		 * Billing country.
		 *
		 * @return string
		 */
		public function get_billing_country() {
			return (string) get_user_meta( $this->id, 'billing_country', true );
		}
	}
}

if ( ! class_exists( 'Hipcall_Test_WC_Countries' ) ) {
	/**
	 * Stand-in for WC_Countries.
	 */
	class Hipcall_Test_WC_Countries {
		/**
		 * Store base country.
		 *
		 * @return string
		 */
		public function get_base_country() {
			return isset( $GLOBALS['hipcall_test_wc_base_country'] ) ? (string) $GLOBALS['hipcall_test_wc_base_country'] : '';
		}

		/**
		 * Calling code for a country.
		 *
		 * @param string $country Country code.
		 * @return string|array
		 */
		public function get_country_calling_code( $country ) {
			$codes = array(
				'TR' => '+90',
				'GB' => '+44',
				'XX' => array( '+1', '+2' ),
			);
			return isset( $codes[ $country ] ) ? $codes[ $country ] : '';
		}
	}
}

if ( ! function_exists( 'WC' ) ) {
	/**
	 * Stand-in for WC().
	 *
	 * @return object
	 */
	function WC() {
		static $wc = null;
		if ( null === $wc ) {
			$wc            = new stdClass();
			$wc->countries = new Hipcall_Test_WC_Countries();
		}
		return $wc;
	}
}
