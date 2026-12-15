<?php
/**
 * Checks what the theme does on a site that does not meet its requirements.
 *
 * Below PHP 8.2 functions.php loads only includes/compatibility.php. The tests run on PHP 8.2 or
 * higher, so each one loads that file over the whole theme in its own process; tests/smoke74.php
 * checks the bail itself on PHP 7.4.
 *
 * @package CardanoPress Bootstrap
 */

namespace Tests\Integration;

use WP_UnitTestCase;

/**
 * @runTestsInSeparateProcesses
 * @preserveGlobalState disabled
 */
class CompatibilityTest extends WP_UnitTestCase {

	private const NOTICE = 'requires at least PHP version <strong>8.2</strong>';

	public function set_up(): void {
		parent::set_up();
		require_once get_template_directory() . '/includes/compatibility.php';
	}

	/**
	 * @return array<string, array{string}>
	 */
	public function notice_hooks(): array {
		return array(
			'admin'         => array( 'admin_notices' ),
			'network admin' => array( 'network_admin_notices' ),
		);
	}

	/**
	 * @dataProvider notice_hooks
	 */
	public function test_notice_shows_to_users_who_can_switch_themes( string $hook ): void {
		wp_set_current_user( self::factory()->user->create( array( 'role' => 'administrator' ) ) );

		$notice = get_echo( 'do_action', array( $hook ) );

		$this->assertStringContainsString( self::NOTICE, $notice );
		$this->assertStringContainsString( 'running at PHP version <strong>' . PHP_VERSION . '</strong>', $notice );
	}

	public function test_notice_hidden_from_users_who_cannot_switch_themes(): void {
		wp_set_current_user( self::factory()->user->create( array( 'role' => 'editor' ) ) );

		$this->assertStringNotContainsString( self::NOTICE, get_echo( 'do_action', array( 'admin_notices' ) ) );
	}

	public function test_notice_skipped_once_the_theme_is_switched_away(): void {
		wp_set_current_user( self::factory()->user->create( array( 'role' => 'administrator' ) ) );
		switch_theme( 'twentytwentyfive' );

		$this->assertStringNotContainsString( self::NOTICE, get_echo( 'cardanopress_bootstrap_active_notice' ) );
	}

	public function test_singular_pages_show_their_title_and_content_through_the_plain_template(): void {
		$post_id = self::factory()->post->create(
			array(
				'post_title'   => 'Compatibility title',
				'post_content' => 'Compatibility content',
			)
		);

		$this->go_to( get_permalink( $post_id ) );

		$page = $this->render( get_single_template() );

		$this->assertStringContainsString( '<h1>Compatibility title</h1>', $page );
		$this->assertStringContainsString( 'Compatibility content', $page );
		$this->assertStringContainsString( '</html>', $page );
	}

	public function test_other_pages_link_their_posts_through_the_plain_template(): void {
		$post_id = self::factory()->post->create( array( 'post_title' => 'Listed title' ) );

		$this->go_to( home_url( '/' ) );

		$page = $this->render( get_home_template() );

		$this->assertStringContainsString( '<h2><a href="' . get_permalink( $post_id ) . '">Listed title</a></h2>', $page );
		$this->assertStringContainsString( '</html>', $page );
	}

	public function test_html5_script_support_stays_declared_for_cardanopress(): void {
		// Below PHP 8.2 the theme's own setup never runs.
		remove_action( 'after_setup_theme', 'cardanopress_bootstrap_setup' );
		remove_theme_support( 'html5' );

		do_action( 'after_setup_theme' );

		$this->assertTrue( current_theme_supports( 'html5', 'script' ) );
	}

	public function test_activation_switches_to_the_default_theme_when_it_is_installed(): void {
		// The test library installs its default theme from its own theme folder.
		$this->assertTrue( wp_get_theme( WP_DEFAULT_THEME )->exists() );

		cardanopress_bootstrap_switch_theme();

		$this->assertSame( WP_DEFAULT_THEME, get_stylesheet() );
		$this->assertNotFalse( has_action( 'admin_notices', 'cardanopress_bootstrap_notice' ) );
	}

	public function test_activation_keeps_the_theme_without_the_default_theme(): void {
		wp_set_current_user( self::factory()->user->create( array( 'role' => 'administrator' ) ) );

		// Drops the test library's theme folder, which holds its default theme; the test runs in its own process.
		$directories                     = array_diff( $GLOBALS['wp_theme_directories'], array( DIR_TESTDATA . '/themedir1' ) );
		$GLOBALS['wp_theme_directories'] = array_values( $directories ); // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited -- See above.
		wp_clean_themes_cache();

		$this->assertFalse( wp_get_theme( WP_DEFAULT_THEME )->exists() );

		cardanopress_bootstrap_switch_theme();

		$this->assertSame( CARDANOPRESS_BOOTSTRAP_THEME_BASE, get_stylesheet() );
		$this->assertFalse( has_action( 'admin_notices', 'cardanopress_bootstrap_notice' ) );
		$this->assertSame( 1, substr_count( get_echo( 'do_action', array( 'admin_notices' ) ), self::NOTICE ) );
	}

	private function render( string $template ): string {
		$template = apply_filters( 'template_include', $template );

		$this->assertSame( get_template_directory() . '/includes/compatibility-template.php', $template );

		ob_start();
		include $template;

		return (string) ob_get_clean();
	}
}
