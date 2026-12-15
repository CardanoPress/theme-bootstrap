<?php

/**
 * Compatibility
 *
 * @package CardanoPress Bootstrap
 * @since 0.1.0
 */

function cardanopress_bootstrap_upgrade_message() {
	$theme = wp_get_theme( CARDANOPRESS_BOOTSTRAP_THEME_BASE );

	$requirement = sprintf(
		/* translators: 1. PHP version, 2. WordPress version */
		__( '<strong>%1$s</strong> requires at least PHP version <strong>%2$s</strong> and WordPress version <strong>%3$s</strong>.', 'cardanopress-bootstrap' ),
		$theme->get( 'Name' ),
		CARDANOPRESS_BOOTSTRAP_THEME_REQUIRES['PHP'],
		CARDANOPRESS_BOOTSTRAP_THEME_REQUIRES['WP']
	);

	$installed = sprintf(
		/* translators: 1. PHP version, 2. WP version */
		__( 'Site is running at PHP version <strong>%1$s</strong> and WordPress version <strong>%2$s</strong>.', 'cardanopress-bootstrap' ),
		PHP_VERSION,
		$GLOBALS['wp_version']
	);

	return sprintf(
		/* translators: 1. requirement message, 2. installed message */
		__( '<p>%1$s</p><p>%2$s</p><p>Please upgrade and try again.</p>', 'cardanopress-bootstrap' ),
		$requirement,
		$installed
	);
}

// A warning, not an error: an error would stop every WP-CLI command, including the one that reinstalls a release this site can run.
function cardanopress_bootstrap_cli_warning() {
	WP_CLI::warning( wp_strip_all_tags( str_replace( '</p>', '</p> ', cardanopress_bootstrap_upgrade_message() ) ) );
}

// Sent on init, as translating the message any earlier adds a notice to debug.log on every command.
if ( defined( 'WP_CLI' ) && WP_CLI ) {
	add_action( 'init', 'cardanopress_bootstrap_cli_warning' );
}

function cardanopress_bootstrap_notice() {
	printf( '<div class="error">%s</div>', cardanopress_bootstrap_upgrade_message() ); // phpcs:ignore WordPress.Security.EscapeOutput
}

// Without the default theme the site would have no working theme, so it keeps this one with the plain template and the lasting notice.
function cardanopress_bootstrap_switch_theme() {
	if ( ! wp_get_theme( WP_DEFAULT_THEME )->exists() ) {
		return;
	}

	switch_theme( WP_DEFAULT_THEME );
	unset( $_GET['activated'] );
	add_action( 'admin_notices', 'cardanopress_bootstrap_notice' );
}
add_action( 'after_switch_theme', 'cardanopress_bootstrap_switch_theme' );

// The theme can already be active here, after an update or a PHP downgrade: tell the admins on every screen.
function cardanopress_bootstrap_active_notice() {
	// Skipped on the request that switched away from the theme, which shows its own notice.
	if ( current_user_can( 'switch_themes' ) && CARDANOPRESS_BOOTSTRAP_THEME_BASE === get_template() ) {
		cardanopress_bootstrap_notice();
	}
}
add_action( 'admin_notices', 'cardanopress_bootstrap_active_notice' );
add_action( 'network_admin_notices', 'cardanopress_bootstrap_active_notice' );

// The theme's templates need the functions this check skipped, so every page uses a plain template instead.
function cardanopress_bootstrap_compatibility_template() {
	return CARDANOPRESS_BOOTSTRAP_THEME_PATH . 'includes/compatibility-template.php';
}
add_filter( 'template_include', 'cardanopress_bootstrap_compatibility_template', PHP_INT_MAX );

// The HTML5 support the theme declares when it loads in full. CardanoPress reads its script support in a compatibility
// check; without it CardanoPress records an issue and stops loading its scripts until that check runs again.
function cardanopress_bootstrap_compatibility_support() {
	add_theme_support( 'html5', array( 'search-form', 'comment-form', 'comment-list', 'gallery', 'caption', 'style', 'script' ) );
}
add_action( 'after_setup_theme', 'cardanopress_bootstrap_compatibility_support' );

function cardanopress_bootstrap_customize() {
	wp_die( cardanopress_bootstrap_upgrade_message(), '', array( 'back_link' => true ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Theme-built message whose markup must render.
}
add_action( 'load-customize.php', 'cardanopress_bootstrap_customize' );

function cardanopress_bootstrap_preview() {
	if ( isset( $_GET['preview'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Only detects a theme preview; no input is processed.
		wp_die( cardanopress_bootstrap_upgrade_message() ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Theme-built message whose markup must render.
	}
}
add_action( 'template_redirect', 'cardanopress_bootstrap_preview' );
