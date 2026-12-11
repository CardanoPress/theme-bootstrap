<?php

/**
 * Notice that the next theme version requires PHP 8.2
 *
 * @package CardanoPress Bootstrap
 * @since 0.24.1
 */

function cardanopress_bootstrap_php_upgrade_notice() {
	$screen = get_current_screen();

	if ( ! current_user_can( 'update_themes' ) || ! $screen || ! in_array( $screen->id, array( 'themes', 'update-core', 'themes-network', 'update-core-network' ), true ) ) {
		return;
	}

	$theme = wp_get_theme( CARDANOPRESS_BOOTSTRAP_THEME_BASE );

	printf(
		'<div class="notice notice-warning"><p>%s</p></div>',
		wp_kses_post( sprintf(
			/* translators: 1. theme name, 2. PHP version */
			__( 'The next version of <strong>%1$s</strong> requires PHP <strong>8.2</strong> or later. This site runs PHP <strong>%2$s</strong>, so it will stay on the current version until PHP is upgraded.', 'cardanopress-bootstrap' ),
			esc_html( $theme->get( 'Name' ) ),
			PHP_VERSION
		) )
	);
}
add_action( 'admin_notices', 'cardanopress_bootstrap_php_upgrade_notice' );
add_action( 'network_admin_notices', 'cardanopress_bootstrap_php_upgrade_notice' );
