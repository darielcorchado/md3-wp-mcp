<?php
use MD3\WPMCP\Auth\Request_Context;
use MD3\WPMCP\OAuth\Bearer_Guard;
use MD3\WPMCP\OAuth\Keys;
use MD3\WPMCP\Plugin;
use MD3\WPMCP\Schema;
use MD3\WPMCP\Settings;
use MD3\WPMCP\Tests\Test_Case;

class Test_Activation extends Test_Case {

	/**
	 * The MCP adapter initializes once per process on the first
	 * `rest_api_init` (with a deprecation notice for the bundled copy).
	 * Trigger it outside any test.
	 */
	public static function set_up_before_class() {
		parent::set_up_before_class();
		rest_get_server();
	}

	public function test_activation_creates_all_tables() {
		global $wpdb;
		foreach ( [ 'clients', 'auth_codes', 'access_tokens', 'refresh_tokens', 'log', 'uploads' ] as $t ) {
			$this->assertSame( Schema::table( $t ), $wpdb->get_var( "SHOW TABLES LIKE '" . Schema::table( $t ) . "'" ) );
		}
		$this->assertSame( '2', get_option( 'md3_wp_mcp_db_version' ) );
	}

	/**
	 * MD3-56: an existing site moves from the md3-wp-mcp folder to md3-ai-mcp
	 * by activating the renamed plugin. Its data must survive that, with no
	 * migration: settings, registered clients and the OAuth keys.
	 */
	public function test_reactivation_keeps_settings_clients_and_keys() {
		global $wpdb;

		$tokens   = $this->issue_token();
		$author   = (int) self::factory()->user->create( [ 'role' => 'author' ] );
		$security = Settings::security();
		$security['mcp_rate_limit'] = 77;
		update_option( Settings::OPT_SECURITY, $security );
		Settings::update_default_author( $author );

		$before = [
			'security'   => get_option( Settings::OPT_SECURITY ),
			'author'     => get_option( Settings::OPT_DEFAULT_AUTHOR ),
			'private'    => get_option( Keys::OPT_PRIVATE ),
			'encryption' => get_option( Keys::OPT_ENCRYPTION ),
			'clients'    => $wpdb->get_results( 'SELECT * FROM ' . Schema::table( 'clients' ), ARRAY_A ), // phpcs:ignore WordPress.DB
		];
		$this->assertNotEmpty( $before['private'] );
		$this->assertNotEmpty( $before['clients'] );

		Plugin::deactivate();
		Plugin::activate();

		$this->assertSame( $before['security'], get_option( Settings::OPT_SECURITY ) );
		$this->assertSame( $before['author'], get_option( Settings::OPT_DEFAULT_AUTHOR ) );
		$this->assertSame( $before['private'], get_option( Keys::OPT_PRIVATE ) );
		$this->assertSame( $before['encryption'], get_option( Keys::OPT_ENCRYPTION ) );
		$this->assertSame( $before['clients'], $wpdb->get_results( 'SELECT * FROM ' . Schema::table( 'clients' ), ARRAY_A ) ); // phpcs:ignore WordPress.DB

		// The token issued before still identifies the MCP user on the new endpoint.
		$_SERVER['HTTP_AUTHORIZATION'] = 'Bearer ' . $tokens['access_token'];
		$_SERVER['REQUEST_URI']        = '/wp-json/md3-ai-mcp/mcp';
		$_SERVER['SCRIPT_FILENAME']    = ABSPATH . 'index.php';
		$GLOBALS['wp']->query_vars     = [ 'rest_route' => '/md3-ai-mcp/mcp' ];
		Request_Context::clear();
		$this->assertSame( Settings::mcp_user_id(), Bearer_Guard::determine_current_user( false ) );
	}

	public function test_activation_changes_no_roles() {
		$this->assertFalse( get_role( 'editor' )->has_cap( 'md3_mcp_connect' ) );
	}

	public function test_cleanup_is_rescheduled_when_missing() {
		$this->assertSame( 10, has_action( 'admin_init', [ Plugin::class, 'schedule_cleanup' ] ) );

		wp_clear_scheduled_hook( Plugin::CLEANUP_HOOK );
		$this->assertFalse( wp_next_scheduled( Plugin::CLEANUP_HOOK ) );

		Plugin::schedule_cleanup();
		$next = wp_next_scheduled( Plugin::CLEANUP_HOOK );
		$this->assertEqualsWithDelta( time() + HOUR_IN_SECONDS, (int) $next, 5 );
		$this->assertSame( 'daily', wp_get_schedule( Plugin::CLEANUP_HOOK ) );

		// Already scheduled: left alone.
		Plugin::schedule_cleanup();
		$this->assertSame( $next, wp_next_scheduled( Plugin::CLEANUP_HOOK ) );
	}

	public function test_missing_vendor_folder_keeps_the_plugin_inactive_with_a_notice() {
		// Load a copy of the main file, without vendor/, in a separate PHP process.
		$dir = get_temp_dir() . 'md3-ai-mcp-novendor-' . wp_generate_password( 8, false ) . '/';
		wp_mkdir_p( $dir );
		copy( dirname( __DIR__, 2 ) . '/md3-ai-mcp.php', $dir . 'md3-ai-mcp.php' );
		$runner = $dir . 'runner.php';
		file_put_contents(
			$runner,
			'<?php
			define( "ABSPATH", __DIR__ . "/" );
			$GLOBALS["hooks"] = [];
			function plugin_dir_path( $f ) { return dirname( $f ) . "/"; }
			function wp_register_ability() {}
			function add_action( $h, $cb ) { $GLOBALS["hooks"][ $h ][] = $cb; }
			function register_activation_hook( $f, $cb ) {}
			function register_deactivation_hook( $f, $cb ) {}
			function esc_html__( $t ) { return $t; }
			require __DIR__ . "/md3-ai-mcp.php";
			echo md3_wp_mcp_requirements_met() ? "met\n" : "not met\n";
			md3_wp_mcp_load();
			foreach ( $GLOBALS["hooks"]["admin_notices"] ?? [] as $cb ) { $cb(); }'
		);

		$output = shell_exec( escapeshellarg( PHP_BINARY ) . ' ' . escapeshellarg( $runner ) . ' 2>&1' );
		unlink( $runner );
		unlink( $dir . 'md3-ai-mcp.php' );
		rmdir( $dir );

		$this->assertStringStartsWith( "not met\n", (string) $output );
		$this->assertStringContainsString( "or the plugin's vendor folder is missing: install the release build", (string) $output );
		$this->assertStringNotContainsString( 'Fatal', (string) $output );

		// In this checkout vendor/ exists.
		$this->assertTrue( md3_wp_mcp_requirements_met() );
	}
}
