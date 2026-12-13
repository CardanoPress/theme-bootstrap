<?php
/**
 * Checks the theme's CardanoPress templates on a site where the core plugin is not running.
 *
 * Each test runs in its own process, which tests/bootstrap.php starts without the core plugin.
 *
 * @package CardanoPress Bootstrap
 */

namespace Tests\Integration;

use WP_UnitTestCase;

/**
 * @runTestsInSeparateProcesses
 * @preserveGlobalState disabled
 */
class CoreTemplatesWithoutCoreTest extends WP_UnitTestCase {

	private const WITHOUT_CORE = 'CARDANOPRESS_BOOTSTRAP_TESTS_WITHOUT_CORE';

	public static function set_up_before_class(): void {
		// phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.runtime_configuration_putenv -- Tells the test bootstrap to skip core in this process.
		putenv( self::WITHOUT_CORE . '=1' );
		parent::set_up_before_class();
	}

	public static function tear_down_after_class(): void {
		// phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.runtime_configuration_putenv -- Clears the flag set above.
		putenv( self::WITHOUT_CORE );
		parent::tear_down_after_class();
	}

	public function test_core_is_not_loaded(): void {
		$this->assertFalse( function_exists( 'cardanoPress' ) );
	}

	/**
	 * @return array<string, array{string}>
	 */
	public function member_pages(): array {
		return array(
			'dashboard'  => array( 'Dashboard' ),
			'collection' => array( 'Collection' ),
			'delegation' => array( 'Delegation' ),
			'payment'    => array( 'Payment' ),
			'split'      => array( 'Split' ),
		);
	}

	/**
	 * @dataProvider member_pages
	 */
	public function test_member_pages_use_the_default_page_template( string $name ): void {
		$template = $this->page_template( 'cardanopress/page/' . $name . '.php' );

		$this->assertSame( get_template_directory() . '/cardanopress/page/' . $name . '.php', $template );
		$this->assertSame( get_template_directory() . '/page.php', apply_filters( 'template_include', $template ) );
	}

	public function test_other_page_templates_are_kept(): void {
		$template = $this->page_template( 'page-templates/full-width.php' );

		$this->assertSame( get_template_directory() . '/page-templates/full-width.php', apply_filters( 'template_include', $template ) );
	}

	public function test_header_prints_no_shortcode_text(): void {
		$this->go_to( home_url( '/' ) );

		ob_start();
		include get_template_directory() . '/header.php';

		// Count the matches, so a failure does not print the whole header.
		$this->assertSame( 0, substr_count( (string) ob_get_clean(), '[cardanopress_template' ) );
	}

	private function page_template( string $slug ): string {
		$id = self::factory()->post->create( array( 'post_type' => 'page' ) );

		update_post_meta( $id, '_wp_page_template', $slug );
		$this->go_to( get_permalink( $id ) );

		return get_page_template();
	}
}
