<?php
/**
 * PHPStan bootstrap: defines the theme constants that PHPStan cannot read from functions.php.
 *
 * PHPStan skips a define() whose value is a bare function call, such as basename( __DIR__ ).
 *
 * @package CardanoPress Bootstrap
 */

define( 'CARDANOPRESS_BOOTSTRAP_THEME_BASE', 'cardanopress-bootstrap' );
