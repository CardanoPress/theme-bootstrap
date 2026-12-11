<?php
/**
 * Checks where the PHP 8.2 upgrade notice shows.
 *
 * @package CardanoPress Bootstrap
 */

namespace Tests\Integration;

use WP_UnitTestCase;

class PhpUpgradeNoticeTest extends WP_UnitTestCase {

	private const NOTICE = 'requires PHP <strong>8.2</strong> or later';

	public function tear_down(): void {
		unset( $GLOBALS['current_screen'] );
		parent::tear_down();
	}

	public function test_loads_only_below_php_82(): void {
		$this->assertSame( PHP_VERSION_ID < 80200, function_exists( 'cardanopress_bootstrap_php_upgrade_notice' ) );
	}

	/**
	 * @return array<string, array{string, string, bool}>
	 */
	public function screens(): array {
		return array(
			'themes'            => array( 'themes', 'admin_notices', true ),
			'updates'           => array( 'update-core', 'admin_notices', true ),
			'dashboard'         => array( 'dashboard', 'admin_notices', false ),
			'network themes'    => array( 'themes-network', 'network_admin_notices', true ),
			'network updates'   => array( 'update-core-network', 'network_admin_notices', true ),
			'network dashboard' => array( 'dashboard-network', 'network_admin_notices', false ),
		);
	}

	/**
	 * @dataProvider screens
	 */
	public function test_shows_on_the_theme_screens_only( string $screen, string $hook, bool $expected ): void {
		$this->open_screen( 'administrator', $screen );

		$shown = false !== strpos( get_echo( 'do_action', array( $hook ) ), self::NOTICE );

		$this->assertSame( $expected, $shown );
	}

	public function test_hidden_from_users_who_cannot_update_themes(): void {
		$this->open_screen( 'editor', 'themes' );

		$this->assertStringNotContainsString( self::NOTICE, get_echo( 'do_action', array( 'admin_notices' ) ) );
	}

	private function open_screen( string $role, string $screen ): void {
		if ( PHP_VERSION_ID >= 80200 ) {
			$this->markTestSkipped( 'The theme loads the notice only below PHP 8.2.' );
		}

		wp_set_current_user( self::factory()->user->create( array( 'role' => $role ) ) );
		set_current_screen( $screen );
	}
}
