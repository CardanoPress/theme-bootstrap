<?php
/**
 * Renders the menus through the theme's navbar walker and pins their markup.
 *
 * @package CardanoPress Bootstrap
 */

namespace Tests\Integration;

use WP_UnitTestCase;

class NavbarTest extends WP_UnitTestCase {

	/**
	 * Builds one menu shape, assigns it to the primary and footer locations, and
	 * returns the URL to visit plus the generated URLs to swap for placeholders.
	 *
	 * @return array{0: string, 1: array<string, string>}
	 */
	public static function build_shape( string $shape ): array {
		$visit = home_url( '/' );
		$urls  = array();

		if ( 'fallback' === $shape ) {
			return array( $visit, $urls );
		}

		$menu_id = wp_create_nav_menu( 'Primary ' . $shape );
		$add     = function ( string $title, array $extra = array() ) use ( $menu_id ): int {
			return (int) wp_update_nav_menu_item( $menu_id, 0, array_merge( array(
				'menu-item-title'  => $title,
				'menu-item-url'    => 'https://example.org/' . strtolower( $title ) . '/',
				'menu-item-status' => 'publish',
			), $extra ) );
		};

		switch ( $shape ) {
			case 'flat':
				$add( 'One' );
				$add( 'Two' );
				break;

			case 'parent':
				$parent = $add( 'Parent' );
				$add( 'Child', array( 'menu-item-parent-id' => $parent ) );
				$add( 'Sibling', array( 'menu-item-parent-id' => $parent ) );
				$add( 'After' );
				break;

			case 'nested':
				$parent = $add( 'Parent' );
				$child  = $add( 'Child', array( 'menu-item-parent-id' => $parent ) );
				$add( 'Grandchild', array( 'menu-item-parent-id' => $child ) );
				break;

			case 'current':
				$top_page  = self::factory()->post->create( array(
					'post_type'  => 'page',
					'post_title' => 'Top',
				) );
				$leaf_page = self::factory()->post->create( array(
					'post_type'   => 'page',
					'post_title'  => 'Leaf',
					'post_parent' => $top_page,
				) );
				$top_item  = $add( 'Top', array(
					'menu-item-type'      => 'post_type',
					'menu-item-object'    => 'page',
					'menu-item-object-id' => $top_page,
				) );
				$add( 'Leaf', array(
					'menu-item-type'      => 'post_type',
					'menu-item-object'    => 'page',
					'menu-item-object-id' => $leaf_page,
					'menu-item-parent-id' => $top_item,
				) );
				$add( 'Other' );

				$visit = (string) get_permalink( $leaf_page );
				$urls  = array(
					(string) get_permalink( $top_page ) => '{top}',
					$visit                              => '{leaf}',
				);
				break;

			case 'custom':
				$parent = $add( 'Styled', array(
					'menu-item-classes'    => 'extra highlight',
					'menu-item-attr-title' => 'Hint',
					'menu-item-target'     => '_blank',
					'menu-item-xfn'        => 'nofollow',
				) );
				$add( 'Plain', array(
					'menu-item-parent-id' => $parent,
					'menu-item-classes'   => 'child-extra',
				) );
				break;
		}

		set_theme_mod( 'nav_menu_locations', array(
			'primary' => $menu_id,
			'footer'  => $menu_id,
		) );

		return array( $visit, $urls );
	}

	/**
	 * Renders each menu function in turn and collects the deprecations raised meanwhile.
	 *
	 * @param callable[] $renders Menu functions to call.
	 * @return array{0: string[], 1: string[]}
	 */
	public static function render_menus( array $renders ): array {
		$deprecations = array();

		// phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_set_error_handler -- Collects deprecations raised while the walker renders.
		set_error_handler( function ( $errno, $errstr ) use ( &$deprecations ) {
			$deprecations[] = $errstr;

			return true;
		}, E_DEPRECATED | E_USER_DEPRECATED );

		$html = array();

		try {
			foreach ( $renders as $render ) {
				ob_start();
				$render();
				$html[] = (string) ob_get_clean();
			}
		} finally {
			restore_error_handler();
		}

		return array( $html, $deprecations );
	}

	/**
	 * @return array<string, string[]>
	 */
	public function provide_shapes(): array {
		$shapes = array( 'flat', 'parent', 'nested', 'current', 'custom', 'fallback' );

		return array_combine( $shapes, array_map( function ( $shape ) {
			return array( $shape );
		}, $shapes ) );
	}

	/**
	 * The fixtures hold the markup of the theme's own walker, which renders the menus when the ThemePlate plugin is not active.
	 *
	 * @dataProvider provide_shapes
	 */
	public function test_primary_menu_markup_matches_fixture( string $shape ): void {
		list( $visit, $urls ) = self::build_shape( $shape );
		$this->go_to( $visit );

		list( $html, $deprecations ) = self::render_menus( array(
			'cardanopress_bootstrap_footer_menu',
			'cardanopress_bootstrap_primary_menu',
			'cardanopress_bootstrap_primary_menu',
			'cardanopress_bootstrap_footer_menu',
		) );

		list( $footer_before, $primary, $primary_again, $footer_after ) = $html;

		// phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- Reads a local fixture.
		$expected = (string) file_get_contents( dirname( __DIR__ ) . '/fixtures/navbar/' . $shape . '.html' );

		// WordPress suffixes a menu's id and drops repeated item ids on each later render.
		$without_ids = function ( string $html ): string {
			return (string) preg_replace( '/ id="[^"]*"/', '', $html );
		};

		$this->assertSame( array(), $deprecations );
		$this->assertSame( $expected, strtr( $primary, $urls ) );
		$this->assertSame( $expected, strtr( $primary_again, $urls ) );
		$this->assertSame( $without_ids( $footer_before ), $without_ids( $footer_after ) );
	}
}
