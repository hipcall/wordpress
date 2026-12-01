<?php
/**
 * Tests for reading the phone number from WooCommerce billing data.
 *
 * @package Hipcall
 */

/**
 * @group hipcall
 * @group helpers
 * @group phone
 * @group woocommerce
 */
class Tests_Helpers_PhoneWooCommerce extends WP_UnitTestCase {

	public static function set_up_before_class() {
		parent::set_up_before_class();

		require_once dirname( __DIR__, 2 ) . '/stubs/woocommerce.php';
	}

	public function tear_down() {
		unset( $GLOBALS['hipcall_test_wc_base_country'] );

		parent::tear_down();
	}

	/**
	 * Create a user with WooCommerce billing data.
	 *
	 * @param string $phone   Billing phone.
	 * @param string $country Billing country.
	 * @return WP_User
	 */
	private function create_customer( $phone, $country = '' ) {
		$user = self::factory()->user->create_and_get();
		update_user_meta( $user->ID, 'billing_phone', $phone );
		update_user_meta( $user->ID, 'billing_country', $country );
		return $user;
	}

	/**
	 * @covers ::hipcall_get_user_phone
	 * @covers ::hipcall_get_country_calling_code
	 */
	public function test_billing_phone_should_be_converted_with_billing_country() {
		$user = $this->create_customer( '0532 123 45 67', 'TR' );

		$this->assertSame( '+905321234567', hipcall_get_user_phone( $user ) );
	}

	/**
	 * @covers ::hipcall_get_user_phone
	 * @covers ::hipcall_get_country_calling_code
	 */
	public function test_store_country_should_be_used_when_billing_country_is_empty() {
		$GLOBALS['hipcall_test_wc_base_country'] = 'GB';
		$user                                     = $this->create_customer( '020 7946 0123' );

		$this->assertSame( '+442079460123', hipcall_get_user_phone( $user ) );
	}

	/**
	 * @covers ::hipcall_get_user_phone
	 */
	public function test_international_billing_phone_should_be_kept() {
		$user = $this->create_customer( '+44 20 7946 0123', 'TR' );

		$this->assertSame( '+442079460123', hipcall_get_user_phone( $user ) );
	}

	/**
	 * @covers ::hipcall_get_country_calling_code
	 */
	public function test_ambiguous_calling_code_should_not_be_used() {
		$this->assertSame( '', hipcall_get_country_calling_code( 'XX' ) );
	}

	/**
	 * @covers ::hipcall_get_user_phone
	 */
	public function test_empty_billing_phone_should_return_empty_string() {
		$user = $this->create_customer( '', 'TR' );

		$this->assertSame( '', hipcall_get_user_phone( $user ) );
	}

	/**
	 * @covers ::hipcall_get_user_phone
	 */
	public function test_filter_should_override_billing_phone() {
		$user = $this->create_customer( '0532 123 45 67', 'TR' );
		add_filter(
			'hipcall_user_phone',
			static function () {
				return '0533 999 88 77';
			}
		);

		$this->assertSame( '+905339998877', hipcall_get_user_phone( $user ) );
	}
}
