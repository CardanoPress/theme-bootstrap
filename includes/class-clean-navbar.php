<?php

/**
 * Clean Navbar Walker
 *
 * @package ThemePlate
 * @since 0.1.0
 */

if ( ! class_exists( 'Clean_Navbar' ) ) {
	if ( class_exists( 'ThemePlate\NavWalker' ) ) {
		class Clean_Navbar extends ThemePlate\NavWalker {
			public $classes = array(
				'sub-menu' => 'dropdown-menu',
				'has-sub'  => 'dropdown',
				'active'   => '',
				'item'     => 'nav-item',
			);

			public function link_attributes( $atts, $menu_item, $args, $depth ) {
				if ( ! $args->walker instanceof $this ) {
					return $atts;
				}

				$atts['class'] = 'nav-link';

				if ( $args->walker->has_children ) {
					$atts['class']         .= ' dropdown-toggle';
					$atts['data-bs-toggle'] = 'dropdown';
					$atts['aria-haspopup']  = 'true';
				}

				if ( $menu_item->current ) {
					$atts['class'] .= ' active';
				}

				return $atts;
			}
		}
	} else {
		class Clean_Navbar extends Walker_Nav_Menu {} // phpcs:ignore Generic.Classes.DuplicateClassName.Found, Generic.Files.OneObjectStructurePerFile.MultipleFound -- Fallback when ThemePlate\NavWalker is unavailable; only one definition is ever declared.

		add_filter( 'nav_menu_submenu_css_class', function ( $classes, $args ) {
			if ( ! $args->walker instanceof Clean_Navbar ) {
				return $classes;
			}

			return array( 'dropdown-menu' );
		}, PHP_INT_MAX, 2 );

		add_filter( 'nav_menu_css_class', function ( $classes, $menu_item, $args ) {
			if ( ! $args->walker instanceof Clean_Navbar ) {
				return $classes;
			}

			$classes = array( 'nav-item' );

			if ( $args->walker->has_children ) {
				$classes[] = 'dropdown';
			}

			return $classes;
		}, PHP_INT_MAX, 3 );

		add_filter( 'nav_menu_item_id', function ( $id, $menu_item, $args ) {
			if ( ! $args->walker instanceof Clean_Navbar ) {
				return $id;
			}

			return '';
		}, PHP_INT_MAX, 3 );

		add_filter( 'nav_menu_link_attributes', function ( $atts, $menu_item, $args ) {
			if ( ! $args->walker instanceof Clean_Navbar ) {
				return $atts;
			}

			$atts['class'] = 'nav-link';

			if ( $args->walker->has_children ) {
				$atts['class']         .= ' dropdown-toggle';
				$atts['data-bs-toggle'] = 'dropdown';
				$atts['aria-haspopup']  = 'true';
			}

			if ( $menu_item->current ) {
				$atts['class'] .= ' active';
			}

			return $atts;
		}, PHP_INT_MAX, 3 );

		add_filter( 'wp_nav_menu_args', function ( $args ) {
			if ( ! isset( $args['walker'] ) || ! $args['walker'] instanceof Clean_Navbar ) {
				return $args;
			}

			if ( 'wp_page_menu' === $args['fallback_cb'] ) {
				$args['fallback_cb'] = function ( $args ) {
					$texts = array(
						__( 'Click here', 'cardanopress-bootstrap' ),
						__( 'to add', 'cardanopress-bootstrap' ),
						__( 'a menu', 'cardanopress-bootstrap' ),
					);

					$nav_menu = '<ul class="nav nav-pills"><li class="nav-item">' . implode( '</li><li class="nav-item">', array_map( function ( $text ) {
						return '<a href="' . esc_url( admin_url( 'nav-menus.php' ) ) . '" class="nav-link">' . esc_html( $text ) . '</a>';
					}, $texts ) ) . '</li></ul>';

					if ( $args['echo'] ) {
						echo $nav_menu; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
					} else {
						return $nav_menu;
					}
				};
			}

			if ( '<ul id="%1$s" class="%2$s">%3$s</ul>' === $args['items_wrap'] ) {
				$args['items_wrap'] = '<ul class="%2$s">%3$s</ul>';
			}

			return $args;
		}, PHP_INT_MAX );
	}
}
