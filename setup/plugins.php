<?php

/**
 * Require Plugins
 *
 * @package CardanoPress Bootstrap
 * @since 0.1.0
 */

// TGM Plugin Activation
require_once CARDANOPRESS_BOOTSTRAP_THEME_PATH . 'includes/class-tgm-plugin-activation.php';

if ( ! function_exists( 'cardanopress_bootstrap_plugins' ) ) {
	function cardanopress_bootstrap_plugins() {
		$plugins = array(
			array(
				'name'             => 'CardanoPress',
				'slug'             => 'cardanopress',
				'required'         => true,
				'force_activation' => true,
			),
			array(
				'name' => 'CardanoPress - Governance',
				'slug' => 'cardanopress-governance',
			),
			array(
				'name' => 'CardanoPress - ISPO',
				'slug' => 'cardanopress-ispo',
			),
		);

		$config = array(
			'id'           => 'cardanopress-tgmpa',
			'menu'         => 'cardanopress-plugins',
			'parent_slug'  => 'cardanopress',
			'dismissable'  => true,
			'is_automatic' => true,
		);

		tgmpa( $plugins, $config );
	}
	add_action( 'tgmpa_register', 'cardanopress_bootstrap_plugins' );
}

/**
 * The PHP version a plugin's pending update requires, when this site runs an older one.
 *
 * @param string $plugin Plugin file, relative to the plugins directory.
 * @return string Required PHP version, or an empty string when the site meets it.
 */
function cardanopress_bootstrap_unmet_update_php( $plugin ) {
	$updates      = get_site_transient( 'update_plugins' );
	$requires_php = $updates->response[ $plugin ]->requires_php ?? '';

	return is_php_version_compatible( $requires_php ) ? '' : $requires_php;
}

/**
 * Refuses a plugin update whose new version needs a newer PHP.
 *
 * WordPress's single-plugin update, which the Install Plugins row link runs, skips this
 * check; the download step comes before WordPress deactivates the plugin.
 *
 * @param false|mixed          $reply      Whether to bail without downloading.
 * @param string               $package    Package URL.
 * @param WP_Upgrader          $upgrader   Upgrader instance.
 * @param array<string, mixed> $hook_extra Extra arguments of the update.
 * @return false|mixed|WP_Error
 */
function cardanopress_bootstrap_refuse_unmet_update_php( $reply, $package, $upgrader, $hook_extra ) {
	if ( false !== $reply || empty( $hook_extra['plugin'] ) ) {
		return $reply;
	}

	$requires_php = cardanopress_bootstrap_unmet_update_php( $hook_extra['plugin'] );

	if ( '' === $requires_php ) {
		return $reply;
	}

	return new WP_Error(
		'incompatible_php_required_version',
		sprintf(
			/* translators: 1: Current PHP version, 2: PHP version required by the new plugin version. */
			__( 'The PHP version on your server is %1$s, however the new plugin version requires %2$s.', 'cardanopress-bootstrap' ),
			PHP_VERSION,
			$requires_php
		)
	);
}
add_filter( 'upgrader_pre_download', 'cardanopress_bootstrap_refuse_unmet_update_php', 10, 4 );

/**
 * Drops the Install Plugins row's "Update" link when the update would be refused.
 *
 * @param array<string, string> $action_links Row action links.
 * @param string                $slug         Plugin slug.
 * @return array<string, string>
 */
function cardanopress_bootstrap_hide_unmet_update_php( $action_links, $slug ) {
	$plugin = TGM_Plugin_Activation::get_instance()->plugins[ $slug ]['file_path'] ?? '';

	if ( '' !== cardanopress_bootstrap_unmet_update_php( $plugin ) ) {
		unset( $action_links['update'] );
	}

	return $action_links;
}
add_filter( 'tgmpa_plugin_action_links', 'cardanopress_bootstrap_hide_unmet_update_php', 10, 2 );
add_filter( 'tgmpa_network_admin_plugin_action_links', 'cardanopress_bootstrap_hide_unmet_update_php', 10, 2 );
