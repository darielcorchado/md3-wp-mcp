<?php
use MD3\WPMCP\Tests\Test_Case;

class Test_I18n extends Test_Case {

	public function tear_down() {
		restore_previous_locale();
		unload_textdomain( 'md3-ai-mcp', true );
		parent::tear_down();
	}

	public function test_spanish_translation_loads_for_consent_page_and_admin_strings() {
		unload_textdomain( 'md3-ai-mcp', true );
		switch_to_locale( 'es_ES' );
		// The test checkout is not under wp-content/plugins, so load the compiled file by path.
		$this->assertTrue( load_textdomain( 'md3-ai-mcp', MD3_WP_MCP_DIR . 'languages/md3-ai-mcp-es_ES.mo' ) );

		// Consent page.
		$this->assertSame( 'Conectar un cliente de IA', __( 'Connect an AI client', 'md3-ai-mcp' ) );
		$this->assertSame( 'Aprobar', __( 'Approve', 'md3-ai-mcp' ) );
		// Admin settings.
		$this->assertSame( 'Usuario MCP', __( 'MCP user', 'md3-ai-mcp' ) );
		$this->assertSame( 'Autor del contenido nuevo', __( 'Author for new content', 'md3-ai-mcp' ) );
		// Placeholders survive.
		$this->assertSame( 'Claude quiere trabajar con el contenido de MD3.', sprintf( __( '%1$s wants to work with the content of %2$s.', 'md3-ai-mcp' ), 'Claude', 'MD3' ) );
	}

	public function test_textdomain_is_loaded_on_init() {
		$this->assertNotFalse( has_action( 'init', 'md3_wp_mcp_load_textdomain' ) );
	}

	public function test_header_declares_the_new_name_and_text_domain() {
		$data = get_file_data( MD3_WP_MCP_FILE, [ 'name' => 'Plugin Name', 'domain' => 'Text Domain' ] );
		$this->assertSame( 'MD3 AI MCP', $data['name'] );
		$this->assertSame( 'md3-ai-mcp', $data['domain'] );
		$this->assertSame( 'md3-ai-mcp.php', basename( MD3_WP_MCP_FILE ) );
	}

	public function test_renamed_strings_are_translated() {
		unload_textdomain( 'md3-ai-mcp', true );
		switch_to_locale( 'es_ES' );
		$this->assertTrue( load_textdomain( 'md3-ai-mcp', MD3_WP_MCP_DIR . 'languages/md3-ai-mcp-es_ES.mo' ) );
		$notice = 'MD3 AI MCP requires PHP 8.2 or newer and WordPress 6.9 or newer (the Abilities API), or the plugin\'s vendor folder is missing: install the release build. The plugin is inactive until the requirements are met.';
		$this->assertNotSame( $notice, __( $notice, 'md3-ai-mcp' ) );
		$this->assertStringContainsString( 'MD3 AI MCP', __( $notice, 'md3-ai-mcp' ) );
		$this->assertSame(
			'Aún no se ha configurado un usuario MCP. Un administrador debe elegir el usuario MCP en Ajustes > MD3 AI MCP.',
			__( 'No MCP user is set up yet. An administrator must choose the MCP user in Settings > MD3 AI MCP.', 'md3-ai-mcp' )
		);
	}

	public function test_english_is_untouched_in_the_default_locale() {
		unload_textdomain( 'md3-ai-mcp', true );
		$this->assertSame( 'Approve', __( 'Approve', 'md3-ai-mcp' ) );
	}
}
