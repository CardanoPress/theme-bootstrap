<?php
/**
 * Boots the theme under the WordPress test install.
 *
 * @package CardanoPress Bootstrap
 */

namespace Tests\Integration;

use WP_UnitTestCase;

class ThemeTest extends WP_UnitTestCase {

	public function test_theme_is_active_and_loaded(): void {
		$this->assertSame( basename( dirname( __DIR__, 2 ) ), get_stylesheet() );
		$this->assertSame( get_stylesheet_directory() . '/', CARDANOPRESS_BOOTSTRAP_THEME_PATH );
		$this->assertTrue( function_exists( 'cardanopress_bootstrap_class' ) );
		$this->assertTrue( class_exists( 'EUM_Handler' ) );
		$this->assertFalse( function_exists( 'cardanopress_bootstrap_compatibility_template' ) );
	}

	public function test_setup_registers_features_and_menus(): void {
		$this->assertTrue( current_theme_supports( 'title-tag' ) );
		$this->assertArrayHasKey( 'primary', get_registered_nav_menus() );
		$this->assertTrue( class_exists( 'Clean_Navbar' ) );
	}
}
