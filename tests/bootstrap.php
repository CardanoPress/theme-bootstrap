<?php
/**
 * PHPUnit bootstrap: loads CardanoPress core and ISPO, activates this theme, then hands
 * over to the tester's bootstrap.
 *
 * @package CardanoPress Bootstrap
 */

$_tests_dir = getenv( 'WP_TESTS_DIR' );

if ( '' === $_tests_dir || false === $_tests_dir ) {
	$_tests_dir = getcwd() . '/.cache/wordpress-tests-lib';
}

if ( file_exists( $_tests_dir . '/includes/functions.php' ) ) {
	require_once $_tests_dir . '/includes/functions.php';

	// One ISPO pool row per rewards-dates state. ISPO caches its settings on init,
	// before any test runs, so the rows are fixed here and each test picks one through
	// the page's showcase pool.
	tests_add_filter(
		'pre_option_cp-ispo',
		function () {
			$row = array(
				'network'    => 'mainnet',
				'ration'     => '1',
				'minimum'    => '1',
				'maximum'    => '2',
				'multiplier' => '1',
			);

			return array(
				'settings' => array(
					array( 'pool_id' => 'pool1nodates' ) + $row,
					array(
						'pool_id'  => 'pool1commence',
						'commence' => '450',
					) + $row,
					array(
						'pool_id'  => 'pool1conclude',
						'conclude' => '460',
					) + $row,
					array(
						'pool_id'  => 'pool1both',
						'commence' => '700',
						'conclude' => '710',
					) + $row,
					array(
						'pool_id'  => 'pool1equal',
						'commence' => '700',
						'conclude' => '700',
					) + $row,
					array(
						'pool_id'  => 'pool1inverted',
						'commence' => '710',
						'conclude' => '700',
					) + $row,
				),
			);
		}
	);

	tests_add_filter(
		'muplugins_loaded',
		function () {
			// Core 1.36.5 reads the current user while loading, so define the cookie
			// constants that WordPress only sets after this hook.
			wp_cookie_constants();

			// Tests that need a site without the core plugin set this in their own process.
			if ( '1' !== getenv( 'CARDANOPRESS_BOOTSTRAP_TESTS_WITHOUT_CORE' ) ) {
				require dirname( __DIR__ ) . '/.cache/cardanopress/cardanopress.php';
			}

			require dirname( __DIR__ ) . '/.cache/cardanopress-ispo/cardanopress-ispo.php';
		}
	);

	tests_add_filter(
		'setup_theme',
		function () {
			register_theme_directory( dirname( __DIR__, 2 ) );
			switch_theme( basename( dirname( __DIR__ ) ) );
		}
	);
}

// A test running in its own process is read from standard input, without the
// --testsuite argument the tester's bootstrap needs before it loads WordPress.
// Its result goes back serialized, which fails on a trace that holds a closure
// and leaves only "ended unexpectedly", so traces drop their arguments there.
if ( isset( $GLOBALS['__PHPUNIT_BOOTSTRAP'] ) ) {
	array_push( $GLOBALS['argv'], '--testsuite', 'integration' );
	// phpcs:ignore WordPress.PHP.IniSet.Risky -- Test-only: keeps the serialized child result free of closures.
	ini_set( 'zend.exception_ignore_args', '1' );
}

require getcwd() . '/vendor/themeplate/tester/tests/bootstrap.php';
