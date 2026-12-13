<?php
/**
 * Checks the theme's CardanoPress templates on a site where the core plugin is running.
 *
 * @package CardanoPress Bootstrap
 */

namespace Tests\Integration;

use WP_UnitTestCase;

class CoreTemplatesTest extends WP_UnitTestCase {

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
	public function test_member_pages_use_the_theme_template( string $name ): void {
		$id = self::factory()->post->create( array( 'post_type' => 'page' ) );

		update_post_meta( $id, '_wp_page_template', 'cardanopress/page/' . $name . '.php' );
		$this->go_to( get_permalink( $id ) );

		$this->assertSame( get_template_directory() . '/cardanopress/page/' . $name . '.php', apply_filters( 'template_include', get_page_template() ) );
	}

	/**
	 * In its own process, since a header loaded here would keep get_header() in later tests from loading it again.
	 *
	 * @runInSeparateProcess
	 * @preserveGlobalState disabled
	 */
	public function test_header_renders_the_wallet_controls(): void {
		$this->go_to( home_url( '/' ) );

		ob_start();
		include get_template_directory() . '/header.php';

		$html = (string) ob_get_clean();

		// Count the matches, so a failure does not print the whole header.
		$this->assertSame( 0, substr_count( $html, '[cardanopress_template' ) );
		$this->assertSame( 2, substr_count( $html, 'x-on:click=\'showModal = true\'' ) );
	}
}
