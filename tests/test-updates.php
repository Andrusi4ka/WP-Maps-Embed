<?php
/**
 * Updates from GitHub releases (wp_map_embed_updates()): never for a git working
 * copy, because an update replaces the whole plugin folder and would wipe the
 * work in progress (wp_map_embed_is_working_copy()).
 */

class Test_WP_Map_Embed_Updates extends WP_Map_Embed_TestCase {

	const FACTORY = 'YahnisElsts\PluginUpdateChecker\v5\PucFactory';

	public function tear_down() {
		remove_all_filters( 'wp_map_embed_is_working_copy' );
		set_current_screen( 'front' );
		parent::tear_down();
	}

	public function test_a_folder_with_git_is_a_working_copy() {
		$this->assertSame( file_exists( WP_MAP_EMBED_DIR . '.git' ), wp_map_embed_is_working_copy() );

		add_filter( 'wp_map_embed_is_working_copy', '__return_true' );
		$this->assertTrue( wp_map_embed_is_working_copy() );
		remove_all_filters( 'wp_map_embed_is_working_copy' );

		add_filter( 'wp_map_embed_is_working_copy', '__return_false' );
		$this->assertFalse( wp_map_embed_is_working_copy() );
	}

	public function test_a_working_copy_gets_no_update_checker() {
		if ( class_exists( self::FACTORY, false ) ) {
			$this->markTestSkipped( 'The update checker was loaded before this test.' );
		}
		set_current_screen( 'dashboard' );
		add_filter( 'wp_map_embed_is_working_copy', '__return_true' );

		wp_map_embed_updates();

		$this->assertFalse( class_exists( self::FACTORY, false ) );
	}

	public function test_an_installed_copy_reads_the_file_of_the_latest_release() {
		$asked = array();
		$file  = array( 'version' => '99.0.0' ) + $this->update_json();
		add_filter(
			'pre_http_request',
			function ( $response, $args, $url ) use ( &$asked, $file ) {
				$asked[] = $url;
				return array( 'response' => array( 'code' => 200, 'message' => 'OK' ), 'body' => wp_json_encode( $file ), 'headers' => array(), 'cookies' => array(), 'filename' => null );
			},
			10,
			3
		);
		set_current_screen( 'dashboard' );
		add_filter( 'wp_map_embed_is_working_copy', '__return_false' );

		wp_map_embed_updates();

		$this->assertTrue( class_exists( self::FACTORY, false ) );
		$info = apply_filters( 'plugins_api', false, 'plugin_information', (object) array( 'slug' => 'wp-map-embed' ) );
		$this->assertSame( array( 'https://github.com/Andrusi4ka/WP-Maps-Embed/releases/latest/download/update.json' ), $asked, 'not the API, and nothing about the site' );
		$this->assertSame( array( 'WP Maps Embed', '99.0.0', $file['download_url'] ), array( $info->name, $info->version, $info->download_link ) );
	}

	/**
	 * @return array update.json as release.yml makes it.
	 */
	private function update_json() {
		ob_start();
		include WP_MAP_EMBED_DIR . '.github/update-json.php';
		return json_decode( ob_get_clean(), true );
	}

	public function test_the_file_tells_what_wordpress_needs() {
		$file = $this->update_json();
		$this->assertSame( array( 'WP Maps Embed', WP_MAP_EMBED_VERSION, 'Relevant AS' ), array( $file['name'], $file['version'], $file['author'] ) );
		$this->assertSame( 'https://github.com/Andrusi4ka/WP-Maps-Embed/releases/download/v' . WP_MAP_EMBED_VERSION . '/wp-map-embed.zip', $file['download_url'] );
		$readme = get_file_data( WP_MAP_EMBED_DIR . 'readme.txt', array( 'requires' => 'Requires at least', 'tested' => 'Tested up to', 'requires_php' => 'Requires PHP' ) );
		$this->assertSame( $readme, array_intersect_key( $file, $readme ) );
		$this->assertStringContainsString( WP_MAP_EMBED_VERSION, $file['sections']['changelog'] );
		$this->assertNotEmpty( $file['sections']['description'] );
	}
}
