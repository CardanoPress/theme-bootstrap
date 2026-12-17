<?php
/**
 * Checks that a plugin update whose new version needs a newer PHP is refused.
 *
 * @package CardanoPress Bootstrap
 */

namespace Tests\Integration;

use Plugin_Upgrader;
use Theme_Upgrader;
use WP_Ajax_Upgrader_Skin;
use WP_Error;
use WP_UnitTestCase;

class UpdatePhpRequirementTest extends WP_UnitTestCase {

	private const PLUGIN = 'sample-plugin/sample-plugin.php';

	public static function set_up_before_class(): void {
		parent::set_up_before_class();
		require_once ABSPATH . 'wp-admin/includes/class-wp-upgrader.php';
	}

	public function set_up(): void {
		parent::set_up();
		// Stands in for the download, so an update that gets past the PHP check makes no request.
		add_filter( 'upgrader_pre_download', array( $this, 'stop_at_download' ), 20 );
		update_option( 'active_plugins', array( self::PLUGIN ) );
	}

	public function tear_down(): void {
		delete_site_transient( 'update_plugins' );
		parent::tear_down();
	}

	/**
	 * @param false|mixed $reply
	 * @return mixed
	 */
	public function stop_at_download( $reply ) {
		return false === $reply ? new WP_Error( 'download_reached', 'The download started.' ) : $reply;
	}

	public function test_update_needing_newer_php_is_refused_and_the_plugin_stays_active(): void {
		$this->pending_update( '99.0' );

		$errors = $this->upgrade();

		$this->assertSame( array( 'incompatible_php_required_version' ), $errors->get_error_codes() );
		$this->assertSame(
			'The PHP version on your server is ' . PHP_VERSION . ', however the new plugin version requires 99.0.',
			$errors->get_error_message()
		);
		$this->assertSame( 0, did_filter( 'upgrader_pre_install' ) );
		$this->assertTrue( is_plugin_active( self::PLUGIN ) );
	}

	/**
	 * @return array<string, array{?string}>
	 */
	public function met_requirements(): array {
		return array(
			'older PHP'   => array( '5.6' ),
			'running PHP' => array( PHP_VERSION ),
			'empty'       => array( '' ),
			'absent'      => array( null ),
		);
	}

	/**
	 * @dataProvider met_requirements
	 */
	public function test_update_with_a_met_or_absent_requirement_goes_ahead( ?string $requires_php ): void {
		$this->pending_update( $requires_php );

		$this->assertSame( array( 'download_reached' ), $this->upgrade()->get_error_codes() );
	}

	public function test_an_earlier_reply_passes_through(): void {
		$this->pending_update( '99.0' );
		$earlier = new WP_Error( 'incompatible_php_required_version', 'Refused by another guard.' );

		$upgrader = new Plugin_Upgrader( new WP_Ajax_Upgrader_Skin() );

		$reply = apply_filters( 'upgrader_pre_download', $earlier, 'package.zip', $upgrader, array( 'plugin' => self::PLUGIN ) );

		$this->assertSame( $earlier, $reply );
	}

	public function test_updates_other_than_plugins_go_ahead(): void {
		$this->pending_update( '99.0' );

		$upgrader = new Theme_Upgrader( new WP_Ajax_Upgrader_Skin() );

		$reply = apply_filters( 'upgrader_pre_download', false, 'package.zip', $upgrader, array( 'theme' => 'sample-theme' ) );

		$this->assertSame( 'download_reached', $reply->get_error_code() );
	}

	/**
	 * @return array<string, array{string, string, string[]}>
	 */
	public function row_actions(): array {
		$both = array( 'update', 'activate' );

		return array(
			'unmet'         => array( 'tgmpa_plugin_action_links', '99.0', array( 'activate' ) ),
			'met'           => array( 'tgmpa_plugin_action_links', '5.6', $both ),
			'network unmet' => array( 'tgmpa_network_admin_plugin_action_links', '99.0', array( 'activate' ) ),
			'network met'   => array( 'tgmpa_network_admin_plugin_action_links', '5.6', $both ),
		);
	}

	/**
	 * @dataProvider row_actions
	 * @param string[] $expected
	 */
	public function test_install_plugins_row_offers_update_only_when_php_is_met( string $hook, string $requires_php, array $expected ): void {
		// TGMPA registers its plugins on admin screens only.
		do_action( 'tgmpa_register' );
		$plugin = \TGM_Plugin_Activation::get_instance()->plugins['cardanopress']['file_path'];
		$this->pending_update( $requires_php, $plugin );

		$links = apply_filters(
			$hook,
			array(
				'update'   => '<a href="#update">Update</a>',
				'activate' => '<a href="#activate">Activate</a>',
			),
			'cardanopress',
			array( 'slug' => 'cardanopress' ),
			'all'
		);

		$this->assertSame( $expected, array_keys( $links ) );
	}

	private function pending_update( ?string $requires_php, string $plugin = self::PLUGIN ): void {
		$update = (object) array(
			'plugin'      => $plugin,
			'new_version' => '2.0.0',
			'package'     => 'https://downloads.example.org/sample-plugin.2.0.0.zip',
		);

		if ( null !== $requires_php ) {
			$update->requires_php = $requires_php;
		}

		$updates           = new \stdClass();
		$updates->response = array( $plugin => $update );

		set_site_transient( 'update_plugins', $updates );
	}

	/**
	 * Runs WordPress's single-plugin update, the one the Install Plugins row link uses.
	 */
	private function upgrade(): WP_Error {
		$skin  = new WP_Ajax_Upgrader_Skin();
		$level = ob_get_level();

		( new Plugin_Upgrader( $skin ) )->upgrade( self::PLUGIN );

		// On an error, the skin opens its header's buffer a second time and leaves it open.
		while ( ob_get_level() > $level ) {
			ob_end_clean();
		}

		return $skin->get_errors();
	}
}
