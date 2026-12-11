<?php
/**
 * PHPUnit bootstrap: activates this theme, then hands over to the tester's bootstrap.
 *
 * @package CardanoPress Bootstrap
 */

$_tests_dir = getenv( 'WP_TESTS_DIR' );

if ( '' === $_tests_dir || false === $_tests_dir ) {
	$_tests_dir = getcwd() . '/.cache/wordpress-tests-lib';
}

if ( file_exists( $_tests_dir . '/includes/functions.php' ) ) {
	require_once $_tests_dir . '/includes/functions.php';

	tests_add_filter(
		'setup_theme',
		function () {
			register_theme_directory( dirname( __DIR__, 2 ) );
			switch_theme( basename( dirname( __DIR__ ) ) );
		}
	);
}

require getcwd() . '/vendor/themeplate/tester/tests/bootstrap.php';
