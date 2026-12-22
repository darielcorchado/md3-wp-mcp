<?php
use MD3\WPMCP\Admin\Diagnostics;
use MD3\WPMCP\Admin\Discovery_Files;
use MD3\WPMCP\Admin\Settings_Page;
use MD3\WPMCP\OAuth\Discovery;
use MD3\WPMCP\Tests\Test_Case;

/**
 * The public identity is `md3-ai-mcp` (MD3-56): endpoint, OAuth routes,
 * abilities, discovery documents and admin page.
 */
class Test_Rename extends Test_Case {

	public function test_new_routes_are_registered_and_old_ones_are_not() {
		$routes = rest_get_server()->get_routes();
		$this->assertArrayHasKey( '/md3-ai-mcp/mcp', $routes );
		$this->assertArrayHasKey( '/md3-ai-mcp/v1/oauth/token', $routes );
		$this->assertArrayHasKey( '/md3-ai-mcp/v1/oauth/register', $routes );
		foreach ( array_keys( $routes ) as $route ) {
			$this->assertStringNotContainsString( 'md3-wp-mcp', $route );
		}
	}

	public function test_abilities_use_the_new_prefix() {
		$names = array_keys( wp_get_abilities() );
		$this->assertContains( 'md3-ai-mcp/create-content', $names );
		$this->assertEmpty( array_filter( $names, static fn ( $n ) => str_starts_with( $n, 'md3-wp-mcp/' ) ) );
		$this->assertSame( 'md3-ai-mcp', wp_get_ability( 'md3-ai-mcp/create-content' )->get_category() );
	}

	public function test_discovery_names_the_new_endpoint() {
		$this->set_permalink_structure( '/%postname%/' );
		$meta = Discovery::protected_resource_metadata();
		$this->assertSame( 'MD3 AI MCP', $meta['resource_name'] );
		$this->assertStringEndsWith( '/md3-ai-mcp/mcp', untrailingslashit( $meta['resource'] ) );
		$this->assertSame( home_url( '/.well-known/oauth-protected-resource/wp-json/md3-ai-mcp/mcp' ), Discovery::protected_resource_url() );
	}

	/**
	 * The old copy's uninstall.php drops the tables and keys this plugin
	 * uses, so deleting it from the Plugins screen must be refused.
	 */
	public function test_uninstalling_the_old_copy_is_refused() {
		$this->expectException( WPDieException::class );
		$this->expectExceptionMessage( 'MD3 WP MCP' );
		do_action( 'pre_uninstall_plugin', 'md3-wp-mcp/md3-wp-mcp.php', [] );
	}

	public function test_uninstalling_this_plugin_or_others_is_not_blocked() {
		foreach ( [ 'md3-ai-mcp/md3-ai-mcp.php', 'hello.php', 'md3-wp-mcp-extra/md3-wp-mcp.php' ] as $plugin ) {
			try {
				do_action( 'pre_uninstall_plugin', $plugin, [] );
			} catch ( WPDieException $e ) {
				$this->fail( $plugin . ' was refused: ' . $e->getMessage() );
			}
		}
		$this->assertSame( 10, has_action( 'pre_uninstall_plugin', [ \MD3\WPMCP\Plugin::class, 'refuse_old_copy_uninstall' ] ) );
	}

	public function test_admin_page_slug_and_zip_name() {
		$this->assertSame( 'md3-ai-mcp', Settings_Page::SLUG );
		$this->assertSame( 'md3-ai-mcp-discovery-files.zip', Discovery_Files::ZIP_NAME );
		$this->assertSame( 'https://www.md3digitalsolutions.com/contact/?utm_source=md3-ai-mcp', Diagnostics::CONTACT_URL );
	}
}
