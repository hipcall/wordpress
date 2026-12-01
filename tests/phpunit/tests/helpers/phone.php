<?php
/**
 * Tests for phone number normalization and lookup.
 *
 * @package Hipcall
 */

/**
 * @group hipcall
 * @group helpers
 * @group phone
 */
class Tests_Helpers_Phone extends WP_UnitTestCase {

	/**
	 * @dataProvider data_convertible_numbers
	 *
	 * @covers ::hipcall_normalize_phone
	 *
	 * @param string $raw          Number as entered.
	 * @param string $calling_code Country calling code.
	 * @param string $expected     Expected E.164 number.
	 */
	public function test_normalize_phone_should_convert_to_e164( $raw, $calling_code, $expected ) {
		$this->assertSame( $expected, hipcall_normalize_phone( $raw, $calling_code ) );
	}

	/**
	 * Data provider.
	 *
	 * @return array[]
	 */
	public function data_convertible_numbers() {
		return array(
			'already E.164'                    => array( '+905321234567', '', '+905321234567' ),
			'international with spaces'        => array( '+90 (532) 123 45 67', '', '+905321234567' ),
			'00 international prefix'          => array( '00905321234567', '', '+905321234567' ),
			'national with trunk zero'         => array( '0532 123 45 67', '+90', '+905321234567' ),
			'national without trunk zero'      => array( '532-123-45-67', '+90', '+905321234567' ),
			'calling code without plus'        => array( '905321234567', '+90', '+905321234567' ),
			'calling code given without plus'  => array( '05321234567', '90', '+905321234567' ),
			'UK national number'               => array( '020 7946 0123', '+44', '+442079460123' ),
			'Italian landline keeps its zero'  => array( '06 1234 5678', '+39', '+390612345678' ),
		);
	}

	/**
	 * @dataProvider data_unconvertible_numbers
	 *
	 * @covers ::hipcall_normalize_phone
	 *
	 * @param string $raw          Number as entered.
	 * @param string $calling_code Country calling code.
	 */
	public function test_normalize_phone_should_return_empty_string_when_not_convertible( $raw, $calling_code ) {
		$this->assertSame( '', hipcall_normalize_phone( $raw, $calling_code ) );
	}

	/**
	 * Data provider.
	 *
	 * @return array[]
	 */
	public function data_unconvertible_numbers() {
		return array(
			'empty'                            => array( '', '+90' ),
			'letters only'                     => array( 'not a phone', '+90' ),
			'national number without country'  => array( '0532 123 45 67', '' ),
			'too short'                        => array( '+90 123', '' ),
			'too long'                         => array( '+90 5321234567 12345', '' ),
			'country code cannot start with 0' => array( '+0532123456', '' ),
		);
	}

	/**
	 * @covers ::hipcall_get_user_phone
	 */
	public function test_user_phone_should_be_empty_without_a_source() {
		$user = self::factory()->user->create_and_get();

		$this->assertSame( '', hipcall_get_user_phone( $user ) );
	}

	/**
	 * @covers ::hipcall_get_user_phone
	 */
	public function test_user_phone_filter_should_supply_a_number() {
		$user = self::factory()->user->create_and_get();
		add_filter(
			'hipcall_user_phone',
			static function ( $phone, $filtered_user ) use ( $user ) {
				return $filtered_user->ID === $user->ID ? '+90 532 123 45 67' : $phone;
			},
			10,
			2
		);

		$this->assertSame( '+905321234567', hipcall_get_user_phone( $user ) );
	}

	/**
	 * Without WooCommerce there is no country, so a national number cannot be converted and is not sent.
	 *
	 * @covers ::hipcall_get_user_phone
	 */
	public function test_national_number_without_country_should_not_be_sent() {
		$user = self::factory()->user->create_and_get();
		add_filter(
			'hipcall_user_phone',
			static function () {
				return '0532 123 45 67';
			}
		);

		$this->assertSame( '', hipcall_get_user_phone( $user ) );
	}

	/**
	 * @covers ::hipcall_get_user_phone
	 */
	public function test_user_phone_should_be_empty_for_logged_out_visitor() {
		$this->assertSame( '', hipcall_get_user_phone( new WP_User( 0 ) ) );
	}
}
