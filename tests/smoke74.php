<?php
/**
 * PHP 7.4 smoke check: the theme needs PHP 8.2, yet it can still be active on a PHP 7.4 site,
 * after an update that skipped WordPress's PHP check or a PHP downgrade. Run it on PHP 7.4:
 * php tests/smoke74.php
 *
 * Plain PHP, without WordPress or PHPUnit, run as WP-CLI would load the theme: the few WordPress
 * and WP-CLI functions the theme calls before it stops, and those its CardanoPress template
 * overrides call on this PHP, are stubbed below. It prints one line per
 * check (PASS, FAIL or SKIP) and exits non-zero when any check fails, when PHP reports an error,
 * or when the script dies before its last check.
 *
 * @package CardanoPress Bootstrap
 */

// phpcs:disable WordPress.Security.EscapeOutput -- Command-line output and exception messages, not HTML.
// phpcs:disable Universal.Files.SeparateFunctionsFromOO.Mixed, Generic.Files.OneObjectStructurePerFile.MultipleFound -- One standalone script with its own stubs.

$smoke_root     = dirname( __DIR__ );
$smoke_failed   = false;
$smoke_finished = false;
$smoke_errors   = array();
$smoke_hooks    = array();
$smoke_cli      = array();
$smoke_user_can = true;
$smoke_texts    = 0;
$smoke_support  = array();

// Fatal and parse errors never reach a catch block in this script; report them on the way out.
register_shutdown_function(
	static function () use ( &$smoke_finished ) {
		if ( $smoke_finished ) {
			return;
		}

		$error = error_get_last();

		echo 'FAIL fatal: ', null === $error ? 'the script stopped before its last check' : $error['message'] . ' in ' . $error['file'] . ':' . $error['line'], PHP_EOL;

		exit( 1 );
	}
);

// phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_set_error_handler -- Collects PHP errors to report them as failures.
set_error_handler(
	static function ( $level, $message, $file = '', $line = 0 ) use ( &$smoke_errors ) {
		$smoke_errors[] = $message . ' in ' . $file . ':' . $line;

		return true;
	}
);

$smoke_check = static function ( $name, callable $run ) use ( &$smoke_failed ) {
	try {
		$detail = $run();
		echo 'PASS ', $name, ': ', $detail, PHP_EOL;
	} catch ( Throwable $error ) {
		$smoke_failed = true;
		echo 'FAIL ', $name, ': ', get_class( $error ), ': ', $error->getMessage(), PHP_EOL;
	}
};

$smoke_relative = static function ( array $files ) use ( $smoke_root ) {
	return array_values(
		array_map(
			static function ( $file ) use ( $smoke_root ) {
				return substr( $file, strlen( $smoke_root ) + 1 );
			},
			$files
		)
	);
};

define( 'ABSPATH', dirname( $smoke_root ) . '/' );
define( 'WP_CLI', true );

$GLOBALS['wp_version'] = '7.2'; // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited -- The stubbed site's WordPress version.

class WP_CLI {
	public static function warning( $message ) {
		$GLOBALS['smoke_cli'][] = 'Warning: ' . $message;
	}

	public static function error( $message ) {
		$GLOBALS['smoke_cli'][] = 'Error: ' . $message;
	}
}

class Smoke_Theme {
	public function get( $header ) {
		return 'Name' === $header ? 'CardanoPress Bootstrap' : '';
	}
}

function get_theme_root() {
	return dirname( $GLOBALS['smoke_root'] );
}

function get_theme_root_uri() {
	return 'http://example.org/wp-content/themes';
}

function get_template() {
	return basename( $GLOBALS['smoke_root'] );
}

function wp_get_theme() {
	return new Smoke_Theme();
}

function add_action( $hook, $callback ) {
	$GLOBALS['smoke_hooks'][ $hook ][] = $callback;

	return true;
}

function add_filter( $hook, $callback ) {
	return add_action( $hook, $callback );
}

function __( $text ) {
	++$GLOBALS['smoke_texts'];

	return $text;
}

function current_user_can( $capability ) {
	return 'switch_themes' === $capability && $GLOBALS['smoke_user_can'];
}

function add_theme_support( $feature, ...$args ) {
	$GLOBALS['smoke_support'][ $feature ] = $args;
}

function includes_url( $path ) {
	return 'http://example.org/wp-includes/' . ltrim( $path, '/' );
}

function wp_strip_all_tags( $text ) {
	return trim( strip_tags( $text ) ); // phpcs:ignore WordPress.WP.AlternativeFunctions.strip_tags_strip_tags -- This is the stub of wp_strip_all_tags().
}

if ( version_compare( PHP_VERSION, '8.2', '>=' ) ) {
	echo 'SKIP bail: PHP ', PHP_VERSION, ' loads the whole theme; run this on PHP 7.4', PHP_EOL;
} else {
	$smoke_check(
		'bail',
		static function () use ( $smoke_root, $smoke_relative ) {
			$before   = get_included_files();
			$returned = require $smoke_root . '/functions.php';
			$loaded   = $smoke_relative( array_diff( get_included_files(), $before ) );

			// A bare return hands the require back null; running to the end would give 1.
			if ( null !== $returned ) {
				throw new RuntimeException( 'functions.php did not return early' );
			}

			if ( array( 'functions.php', 'includes/compatibility.php' ) !== $loaded ) {
				throw new RuntimeException( 'it loaded ' . implode( ', ', $loaded ) );
			}

			if ( class_exists( 'EUM_Handler', false ) || function_exists( 'cardanopress_bootstrap_logo' ) ) {
				throw new RuntimeException( 'the updater or the theme functions exist, though nothing from vendor/ or setup/ may load' );
			}

			// WordPress logs a notice for a translation before it loads translations, which comes after the theme.
			if ( 0 !== $GLOBALS['smoke_texts'] || array() !== $GLOBALS['smoke_cli'] ) {
				throw new RuntimeException( 'it translated or sent WP-CLI a message while loading' );
			}

			$expected = array(
				'init'                  => array( 'cardanopress_bootstrap_cli_warning' ),
				'after_switch_theme'    => array( 'cardanopress_bootstrap_switch_theme' ),
				'admin_notices'         => array( 'cardanopress_bootstrap_active_notice' ),
				'network_admin_notices' => array( 'cardanopress_bootstrap_active_notice' ),
				'template_include'      => array( 'cardanopress_bootstrap_compatibility_template' ),
				'load-customize.php'    => array( 'cardanopress_bootstrap_customize' ),
				'template_redirect'     => array( 'cardanopress_bootstrap_preview' ),
				'after_setup_theme'     => array( 'cardanopress_bootstrap_compatibility_support' ),
			);

			ksort( $expected );
			ksort( $GLOBALS['smoke_hooks'] );

			if ( $expected !== $GLOBALS['smoke_hooks'] ) {
				throw new RuntimeException( 'hooked ' . smoke_json( $GLOBALS['smoke_hooks'] ) );
			}

			return 'functions.php returned early after includes/compatibility.php, nothing from vendor/ loaded';
		}
	);

	$smoke_check(
		'wp-cli',
		static function () {
			foreach ( $GLOBALS['smoke_hooks']['init'] as $callback ) {
				$callback();
			}

			$expected = 'Warning: CardanoPress Bootstrap requires at least PHP version 8.2 and WordPress version 5.9. Site is running at PHP version ' . PHP_VERSION . ' and WordPress version 7.2. Please upgrade and try again.';

			if ( array( $expected ) !== $GLOBALS['smoke_cli'] ) {
				throw new RuntimeException( 'WP-CLI got ' . smoke_json( $GLOBALS['smoke_cli'] ) );
			}

			return $GLOBALS['smoke_cli'][0];
		}
	);

	$smoke_check(
		'notice',
		static function () {
			ob_start();
			cardanopress_bootstrap_active_notice();
			$notice = (string) ob_get_clean();

			foreach ( array( 'requires at least PHP version <strong>8.2</strong>', 'running at PHP version <strong>' . PHP_VERSION . '</strong>' ) as $expected ) {
				if ( false === strpos( $notice, $expected ) ) {
					throw new RuntimeException( 'the notice does not say "' . $expected . '": ' . $notice );
				}
			}

			$GLOBALS['smoke_user_can'] = false;

			ob_start();
			cardanopress_bootstrap_active_notice();
			$hidden = (string) ob_get_clean();

			$GLOBALS['smoke_user_can'] = true;

			if ( '' !== $hidden ) {
				throw new RuntimeException( 'shown to a user who cannot switch themes' );
			}

			return 'shown only to users who can switch themes: ' . wp_strip_all_tags( $notice );
		}
	);

	$smoke_check(
		'template',
		static function () use ( $smoke_root ) {
			$template = cardanopress_bootstrap_compatibility_template();

			if ( $smoke_root . '/includes/compatibility-template.php' !== $template ) {
				throw new RuntimeException( 'every page gets ' . $template );
			}

			// The template runs only inside WordPress; here it must at least parse on this PHP.
			token_get_all( (string) file_get_contents( $template ), TOKEN_PARSE ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- Reads a local file.

			return 'every page gets includes/compatibility-template.php, which parses on PHP ' . PHP_VERSION;
		}
	);

	$smoke_check(
		'html5',
		static function () {
			foreach ( $GLOBALS['smoke_hooks']['after_setup_theme'] as $callback ) {
				$callback();
			}

			// CardanoPress stops loading its scripts when the theme does not declare HTML5 script support.
			if ( ! isset( $GLOBALS['smoke_support']['html5'][0] ) || ! in_array( 'script', $GLOBALS['smoke_support']['html5'][0], true ) ) {
				throw new RuntimeException( 'declared ' . smoke_json( $GLOBALS['smoke_support'] ) );
			}

			return 'declares HTML5 support for ' . implode( ', ', $GLOBALS['smoke_support']['html5'][0] );
		}
	);

	$smoke_check(
		'overrides',
		static function () use ( $smoke_root, $smoke_relative ) {
			$directory = $smoke_root . '/cardanopress';
			$files     = new RecursiveIteratorIterator( new RecursiveDirectoryIterator( $directory, FilesystemIterator::SKIP_DOTS ) );
			$unguarded = array();
			$checked   = 0;

			// CardanoPress loads these from the theme on this PHP too, so each theme function they call must be guarded.
			foreach ( $files as $file ) {
				$code = (string) file_get_contents( (string) $file ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- Reads a local file.

				preg_match_all( '/\b(cardanopress_bootstrap_\w+)\s*\(/', $code, $calls );

				foreach ( array_unique( $calls[1] ) as $function ) {
					++$checked;

					if ( ! function_exists( $function ) && false === strpos( $code, "function_exists( '" . $function . "' )" ) ) {
						$unguarded[] = $smoke_relative( array( (string) $file ) )[0] . ': ' . $function . '()';
					}
				}
			}

			if ( array() !== $unguarded ) {
				throw new RuntimeException( 'unguarded calls: ' . implode( ', ', $unguarded ) );
			}

			ob_start();
			include $directory . '/part/payment-address.php';
			$part = (string) ob_get_clean();

			if ( false === strpos( $part, '<img src="http://example.org/wp-includes/images/media/default.png"' ) ) {
				throw new RuntimeException( 'part/payment-address.php rendered ' . $part );
			}

			return $checked . ' direct theme function call(s) under cardanopress/ guarded; part/payment-address.php shows the default image';
		}
	);
}

function smoke_json( $data ) {
	return (string) json_encode( $data ); // phpcs:ignore WordPress.WP.AlternativeFunctions.json_encode_json_encode -- No WordPress here.
}

foreach ( $smoke_errors as $smoke_error ) {
	$smoke_failed = true;
	echo 'FAIL php error: ', $smoke_error, PHP_EOL;
}

$smoke_finished = true;

exit( $smoke_failed ? 1 : 0 );
