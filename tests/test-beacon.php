<?php
/**
 * The beacon (beacon/) in this plugin: that it is on, knows the plugin and
 * finds all that the centre shows. How it works is tested in Success Screens.
 */

class Test_WP_Map_Embed_Beacon extends WP_Map_Embed_TestCase {

	public function set_up() {
		parent::set_up();
		// Never the real centre.
		add_filter(
			'pre_http_request',
			function () {
				return new WP_Error( 'test', 'No requests in the tests.' );
			}
		);
		Relevant_Beacon_Loader::boot();
	}

	public function tear_down() {
		wp_map_embed_report( 'manage_options' );
		parent::tear_down();
	}

	/**
	 * What the beacon's signal takes from a text.
	 *
	 * @param string $method Of Relevant_Beacon_Signal.
	 * @param string $file   The plugin's file.
	 * @return array
	 */
	private function read( $method, $file ) {
		$reader = new ReflectionMethod( 'Relevant_Beacon_Signal', $method );
		if ( PHP_VERSION_ID < 80100 ) {
			$reader->setAccessible( true );
		}
		return $reader->invoke( null, (string) file_get_contents( WP_MAP_EMBED_DIR . $file ) );
	}

	public function test_the_plugin_is_reported_with_its_centre() {
		$plugin = Relevant_Beacon_Loader::plugins()['wp-map-embed'];
		$this->assertSame( array( 'WP Maps Embed', 'manage_options', 'Andrusi4ka/WP-Maps-Embed' ), array( $plugin['name'], $plugin['capability'], $plugin['repository'] ) );
		$this->assertSame( WP_MAP_EMBED_VERSION, Relevant_Beacon_Hooks::version( $plugin['file'] ) );
		$config = require WP_MAP_EMBED_DIR . 'beacon/config.php';
		$this->assertSame( 32, strlen( base64_decode( $config['public_key'], true ) ) );
		$this->assertStringStartsWith( 'https://raw.githubusercontent.com/Andrusi4ka/', $config['address_file'] );
	}

	public function test_a_theme_that_lets_others_in_is_heard() {
		add_filter(
			'wp_map_embed_capability',
			function () {
				return 'edit_others_posts';
			}
		);
		wp_map_embed_report( wp_map_embed_capability() );
		$this->assertSame( 'edit_others_posts', Relevant_Beacon_Loader::plugins()['wp-map-embed']['capability'] );
	}

	public function test_the_plugin_tells_all_the_centre_shows() {
		$header = get_file_data( WP_MAP_EMBED_FILE, array( 'description' => 'Description', 'author' => 'Author' ) );
		$this->assertSame( 'Relevant AS', $header['author'] );
		$this->assertNotSame( '', $header['description'] );
		foreach ( get_file_data( WP_MAP_EMBED_DIR . 'readme.txt', array( 'Requires at least', 'Requires PHP', 'Tested up to' ) ) as $value ) {
			$this->assertMatchesRegularExpression( '/^\d+\.\d+/', $value );
		}
		$changelog = $this->read( 'changelog', 'readme.txt' );
		$this->assertSame( WP_MAP_EMBED_VERSION, $changelog[0]['version'] );
		$this->assertNotEmpty( $changelog[0]['notes'] );
	}

	public function test_its_pictures_and_icon_are_there() {
		$shots = $this->read( 'screenshots', 'README.md' );
		$this->assertNotEmpty( $shots );
		foreach ( $shots as $shot ) {
			$this->assertFileExists( WP_MAP_EMBED_DIR . $shot['path'] );
		}
		$this->assertFileExists( WP_MAP_EMBED_DIR . 'docs/icon.svg' );
		// The beacon reads the pictures of README.md on the site.
		$this->assertDoesNotMatchRegularExpression( '#^/?README\.md\s+export-ignore#m', (string) file_get_contents( WP_MAP_EMBED_DIR . '.gitattributes' ) );
	}
}
