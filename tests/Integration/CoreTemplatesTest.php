<?php
/**
 * Checks the theme's CardanoPress templates on a site where the core plugin is running.
 *
 * @package CardanoPress Bootstrap
 */

namespace Tests\Integration;

use WP_HTML_Tag_Processor;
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

	/**
	 * @return array<string, array{string}>
	 */
	public function names(): array {
		return array(
			'plain'         => array( 'Eternl' ),
			'spaces'        => array( 'Wallet one' ),
			'apostrophe'    => array( "Bob's wallet" ),
			'double quotes' => array( 'The "main" wallet' ),
			'backslash'     => array( 'A\\B' ),
			'ampersand'     => array( 'Fish & chips' ),
			'entity'        => array( 'Fish &amp; chips' ),
			'accents'       => array( "Portefeuille \u{e9}t\u{e9}" ),
		);
	}

	/**
	 * @dataProvider names
	 */
	public function test_connect_button_gets_the_wallet_name_as_written( string $name ): void {
		$expression = $this->expression( 'part/connect-wallet', array( 'type' => $name ), 'TEMPLATE', 'x-data' );

		$this->assertSame( 1, preg_match( '/^{type:(".*")}$/', $expression, $match ), $expression );
		$this->assertSame( $name, json_decode( $match[1] ) );
	}

	/**
	 * @dataProvider names
	 */
	public function test_menu_button_gets_its_text_as_written( string $name ): void {
		$expression = $this->expression( 'part/menu-button', array( 'text' => $name ), 'SPAN', 'x-text' );

		$this->assertSame( 1, preg_match( '/^getWalletHandle\((".*")\)$/', $expression, $match ), $expression );
		$this->assertSame( $name, json_decode( $match[1] ) );
	}

	public function test_connect_button_without_a_wallet_name_has_no_condition(): void {
		ob_start();
		cardanoPress()->template( 'part/connect-wallet' );

		$html = (string) ob_get_clean();

		$this->assertStringNotContainsString( 'x-data', $html );
		$this->assertStringContainsString( 'x-text="type"', $html );
	}

	/**
	 * The attribute the browser reads from the first such tag of a template.
	 *
	 * @param array<string, string> $variables
	 */
	private function expression( string $template, array $variables, string $tag, string $attribute ): string {
		ob_start();
		cardanoPress()->template( $template, $variables );

		$html = new WP_HTML_Tag_Processor( (string) ob_get_clean() );

		$this->assertTrue( $html->next_tag( $tag ) );

		return (string) $html->get_attribute( $attribute );
	}
}
