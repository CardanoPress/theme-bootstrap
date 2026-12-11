<?php
/**
 * PHPStan scan file: declares the ThemePlate plugin's walker, which Clean_Navbar extends when that plugin provides it.
 *
 * PHPStan only reads this file. It is never loaded, so the theme picks its walker from the classes present at runtime.
 * The members Clean_Navbar overrides stay untyped, as in ThemePlate plugin 3.18 and 3.19.
 *
 * @package CardanoPress Bootstrap
 */

namespace ThemePlate;

class NavWalker extends \Walker_Nav_Menu {
	public $classes = array();

	public function link_attributes( $atts, $item, $args, $depth ) {
		return $atts;
	}
}
