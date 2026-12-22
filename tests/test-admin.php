<?php
/**
 * The edit screen: its fields, saving, the preview's request and the list's column.
 */

class Test_Admin extends WP_Map_Embed_TestCase {

	public function tear_down() {
		unset( $_POST['wp_map_embed'], $_POST[ WP_Map_Embed_Admin::NONCE . '_nonce' ], $_POST['nonce'], $_POST['post_id'], $_POST['title'], $_REQUEST['nonce'] );
		parent::tear_down();
	}

	private function as_role( $role ) {
		wp_set_current_user( self::factory()->user->create( array( 'role' => $role ) ) );
	}

	private function settings_box( $id ) {
		ob_start();
		WP_Map_Embed_Admin::render_settings_box( get_post( $id ) );
		return ob_get_clean();
	}

	public function test_post_type_and_menu() {
		$type = get_post_type_object( WP_Map_Embed_Settings::POST_TYPE );
		$this->assertNotNull( $type );
		$this->assertFalse( $type->public );
		$this->assertTrue( $type->show_ui );
		$this->assertSame( 'WP Maps Embed', $type->labels->menu_name );
		$this->assertStringEndsWith( 'assets/images/menu-icon.png', $type->menu_icon );
	}

	public function test_settings_box_has_every_field_once() {
		$this->as_role( 'administrator' );
		$html = $this->settings_box( $this->map() );

		// The cover's opacity comes with its colour (one picker, rgba).
		$keys = array_diff( array_keys( WP_Map_Embed_Settings::defaults() ), array( 'overlay_opacity' ) );
		foreach ( $keys as $key ) {
			$this->assertGreaterThanOrEqual( 1, substr_count( $html, 'name="wp_map_embed[' . $key . ']"' ), $key );
		}
		// One input per device of the per-device values.
		foreach ( array( 'height', 'ratio', 'radius', 'scale', 'icon_size' ) as $key ) {
			$this->assertStringContainsString( 'data-field="' . $key . '"', $html );
			$this->assertSame( 1, substr_count( $html, 'name="wp_map_embed[' . $key . '_tablet]"' ), $key );
		}
		$this->assertStringContainsString( 'name="' . WP_Map_Embed_Admin::NONCE . '_nonce"', $html );
		$this->assertStringContainsString( 'wp-map-embed-preview__update', $html );
	}

	public function test_settings_box_menu_and_pages() {
		$this->as_role( 'administrator' );
		$html = $this->settings_box( $this->map() );

		$this->assertSame( array( 'map', 'size', 'cover', 'appearance' ), array_keys( WP_Map_Embed_Admin::pages() ) );
		foreach ( WP_Map_Embed_Admin::pages() as $page => $meta ) {
			// An item in the menu for each page, and the page with its fields.
			$this->assertStringContainsString( 'class="wp-map-embed-admin__menu-item" data-page="' . $page . '" aria-controls="wp-map-embed-page-' . $page . '"', $html );
			$this->assertSame( 1, substr_count( $html, 'id="wp-map-embed-page-' . $page . '"' ), $page );
		}
		// The first page shown, the others until admin.js shows the one chosen last.
		$this->assertStringContainsString( 'data-page="map" aria-controls="wp-map-embed-page-map" aria-current="true"', $html );
		$this->assertStringContainsString( 'data-page="map"><legend>Map</legend>', $html );
		$this->assertStringContainsString( 'data-page="cover" hidden><legend>Click to activate</legend>', $html );

		// Each field on its page.
		$pages = array(
			'map'        => 'source',
			'size'       => 'scale',
			'appearance' => 'shape_position',
			'cover'      => 'label',
		);
		foreach ( $pages as $page => $key ) {
			$this->assertMatchesRegularExpression( '/id="wp-map-embed-page-' . $page . '"(?:(?!<\/fieldset>).)*name="wp_map_embed\[' . $key . '\]"/s', $html, $page );
		}
	}

	public function test_settings_box_switches() {
		$this->as_role( 'administrator' );
		$html = $this->settings_box( $this->map( $this->settings( array( 'grayscale' => '1' ) ) ) );

		// Every checkbox a switch, as in WP Swiper.
		$switches = array( 'scale_enabled', 'rounded', 'border', 'shadow', 'shape_enabled', 'grayscale', 'defer', 'overlay_enabled', 'icon_enabled', 'text_enabled' );
		$this->assertSame( count( $switches ), substr_count( $html, 'type="checkbox"' ) );
		$this->assertSame( count( $switches ), substr_count( $html, '<div class="wp-map-embed-admin__switch"><label><input type="checkbox"' ) );
		foreach ( $switches as $key ) {
			$this->assertStringContainsString( 'name="wp_map_embed[' . $key . ']" value="1"', $html, $key );
		}
		$this->assertStringContainsString( 'name="wp_map_embed[grayscale]" value="1" checked=\'checked\'> Black and white until clicked</label>', $html );
		// Their help behind an "i" beside the label, not in it, and not under it.
		$this->assertMatchesRegularExpression( '/Load the map only after a click<\/label><span class="wp-map-embed-admin__tip"[^>]*data-tip="The page loads faster/', $html );
		$this->assertStringNotContainsString( '<p class="description">The page loads faster', $html );
		// What follows a switch says so (admin.js shows it while the switch is on).
		$depends = array(
			'placeholder'    => 'defer',
			'overlay_color'  => 'overlay_enabled',
			'icon'           => 'icon_enabled',
			'icon_size'      => 'icon_enabled',
			'icon_color'     => 'icon_enabled',
			'label'          => 'text_enabled',
			'scale'          => 'scale_enabled',
			'radius'         => 'rounded',
			'border_style'   => 'border',
			'shadow_color'   => 'shadow',
			'shape'          => 'shape_enabled',
			'shape_position' => 'shape_enabled',
		);
		foreach ( $depends as $key => $switch ) {
			$this->assertMatchesRegularExpression( '/data-field="' . $key . '" data-depends="' . $switch . '"/', $html, $key );
		}
	}

	public function test_settings_box_device_switcher() {
		$this->as_role( 'administrator' );
		$html = $this->settings_box( $this->map() );

		// Height, proportions, custom proportions, scale, radius, border width,
		// shape position and icon size.
		$this->assertSame( 8, substr_count( $html, 'class="wp-map-embed-admin__devices"' ) );
		// The preview's own, with names.
		$this->assertSame( 3, substr_count( $html, 'class="wp-map-embed-preview__device-btn"' ) );
		// Desktop shown first, the others hidden until their icon is clicked.
		$this->assertStringContainsString( 'data-device="desktop" name="wp_map_embed[radius]"', $html );
		$this->assertMatchesRegularExpression( '/data-device="tablet" name="wp_map_embed\[radius_tablet\]"[^>]* hidden>/', $html );
		$this->assertStringContainsString( '<option value="">Inherit</option>', $html );
	}

	public function test_corner_radius_box() {
		$this->as_role( 'administrator' );
		$html = $this->settings_box( $this->map() );

		// Four corners, each per device, the link (linked by default) and its value.
		$this->assertStringContainsString( '<div class="wp-map-embed-admin__box is-linked"', $html );
		foreach ( array( 'tl', 'tr', 'br', 'bl' ) as $place ) {
			$this->assertSame( 1, substr_count( $html, 'wp-map-embed-admin__box-part--' . $place . '"' ), $place );
		}
		foreach ( WP_Map_Embed_Settings::RADIUS_CORNERS as $i => $key ) {
			foreach ( array( '', '_tablet', '_mobile' ) as $suffix ) {
				$this->assertSame( 1, substr_count( $html, 'data-part="' . $i . '" data-device="' . ( '' === $suffix ? 'desktop' : ltrim( $suffix, '_' ) ) . '" name="wp_map_embed[' . $key . $suffix . ']"' ), $key . $suffix );
			}
		}
		$this->assertStringContainsString( 'class="wp-map-embed-admin__box-link" aria-pressed="true"', $html );
		$this->assertStringContainsString( 'name="wp_map_embed[radius_linked]" value="1"', $html );
		$this->assertStringContainsString( '<svg aria-hidden="true"', $html );

		// Each on its own, as saved.
		$html = $this->settings_box( $this->map( $this->settings( array( 'radius_linked' => '0', 'radius_tr' => '33' ) ) ) );
		$this->assertStringContainsString( '<div class="wp-map-embed-admin__box"', $html );
		$this->assertStringContainsString( 'name="wp_map_embed[radius_tr]" value="33"', $html );
		$this->assertStringContainsString( 'name="wp_map_embed[radius_linked]" value="0"', $html );
	}

	public function test_settings_box_shows_the_saved_maps_error() {
		$this->as_role( 'administrator' );
		$ok = $this->settings_box( $this->map( $this->settings() ) );
		$this->assertStringContainsString( '<p class="wp-map-embed-admin__error" hidden>', $ok );

		$bad = $this->settings_box( $this->map( array( 'source' => 'https://maps.app.goo.gl/abc' ) ) );
		$this->assertStringContainsString( '<p class="wp-map-embed-admin__error">', $bad );
	}

	public function test_settings_box_has_the_preview_in_its_devices() {
		$this->as_role( 'administrator' );
		$id   = $this->map();
		$html = $this->settings_box( $id );

		// The frame admin.js posts the form into, and what it needs for that.
		$this->assertStringContainsString( '<iframe class="wp-map-embed-preview__frame" name="wp-map-embed-preview-' . $id . '"', $html );
		$this->assertStringContainsString( 'data-action="' . WP_Map_Embed_Preview::ACTION . '"', $html );
		$this->assertStringContainsString( 'data-nonce="' . wp_create_nonce( WP_Map_Embed_Preview::ACTION . '_' . $id ) . '"', $html );
		$this->assertStringContainsString( 'data-sizes="' . esc_attr( wp_json_encode( WP_Map_Embed_Preview::SIZES ) ) . '"', $html );
		// A drawing per device, each file there.
		foreach ( WP_Map_Embed_Preview::DEVICES as $device => $drawing ) {
			$this->assertStringContainsString( 'class="wp-map-embed-preview__device" data-device="' . $device . '"', $html );
			$this->assertFileExists( WP_MAP_EMBED_DIR . $drawing['src'] );
		}
		// The turn button with the plugin's icon, the notes of the turned devices.
		$this->assertStringContainsString( 'class="wp-map-embed-preview__rotate-icon"', $html );
		$this->assertStringContainsString( 'data-device="mobile" hidden', $html );
	}

	public function test_save_sanitizes_the_settings() {
		$this->as_role( 'administrator' );
		$id = $this->map();

		$_POST[ WP_Map_Embed_Admin::NONCE . '_nonce' ] = wp_create_nonce( WP_Map_Embed_Admin::NONCE );
		$_POST['wp_map_embed']                          = array(
			'source'          => '<iframe src="' . self::PB . '"></iframe>',
			'overlay_enabled' => '1',
			'height'          => '9999',
			'icon'            => 'pin',
		);
		WP_Map_Embed_Admin::save( $id );

		$saved = WP_Map_Embed_Settings::get( $id );
		$this->assertSame( self::PB, $saved['source'] );
		$this->assertTrue( $saved['overlay_enabled'] );
		$this->assertFalse( $saved['grayscale'] );
		$this->assertSame( 2000, $saved['height'] );
		$this->assertSame( 'pin', $saved['icon'] );
	}

	public function test_save_needs_the_nonce_and_the_right() {
		$id = $this->map( array( 'source' => 'Oslo' ) );
		$_POST['wp_map_embed'] = array( 'source' => 'Bergen' );

		$this->as_role( 'administrator' );
		$_POST[ WP_Map_Embed_Admin::NONCE . '_nonce' ] = 'wrong';
		WP_Map_Embed_Admin::save( $id );
		$this->assertSame( 'Oslo', WP_Map_Embed_Settings::get( $id )['source'] );

		// Maps are for administrators only: not an editor, nor a subscriber.
		foreach ( array( 'editor', 'subscriber' ) as $role ) {
			$this->as_role( $role );
			$_POST[ WP_Map_Embed_Admin::NONCE . '_nonce' ] = wp_create_nonce( WP_Map_Embed_Admin::NONCE );
			WP_Map_Embed_Admin::save( $id );
			$this->assertSame( 'Oslo', WP_Map_Embed_Settings::get( $id )['source'], $role );
		}
	}

	public function test_maps_are_for_administrators_only() {
		$id = $this->map();

		$this->as_role( 'administrator' );
		$this->assertTrue( current_user_can( 'edit_post', $id ) );
		$this->assertTrue( current_user_can( get_post_type_object( WP_Map_Embed_Settings::POST_TYPE )->cap->create_posts ) );

		foreach ( array( 'editor', 'author', 'contributor' ) as $role ) {
			$this->as_role( $role );
			$type = get_post_type_object( WP_Map_Embed_Settings::POST_TYPE );
			// No menu (it asks for edit_posts), no new map, no editing or deleting.
			$this->assertFalse( current_user_can( $type->cap->edit_posts ), $role );
			$this->assertFalse( current_user_can( $type->cap->create_posts ), $role );
			$this->assertFalse( current_user_can( 'edit_post', $id ), $role );
			$this->assertFalse( current_user_can( 'delete_post', $id ), $role );
		}
	}

	public function test_shortcode_box_and_list_column() {
		$id = $this->map();
		ob_start();
		WP_Map_Embed_Admin::render_shortcode_box( get_post( $id ) );
		$this->assertStringContainsString( 'value="[wp_map_embed id=&quot;' . $id . '&quot;]"', ob_get_clean() );

		$columns = WP_Map_Embed_Admin::columns( array( 'cb' => '', 'title' => 'Title', 'date' => 'Date' ) );
		$this->assertSame( array( 'cb', 'title', 'wp_map_embed_shortcode', 'date' ), array_keys( $columns ) );
	}

	public function test_wpbakery_element() {
		$this->map( array(), array( 'post_title' => 'Office' ) );
		$element = WP_Map_Embed_WPBakery::settings();

		$this->assertSame( 'WP Maps Embed', $element['name'] );
		$this->assertSame( WP_Map_Embed_Render::SHORTCODE, $element['base'] );
		$this->assertStringEndsWith( 'assets/images/wpbakery-icon.png', $element['icon'] );
		$this->assertContains( 'Office', array_map( 'strval', array_map( function ( $label ) {
			return preg_replace( '/ \(#\d+\)$/', '', $label );
		}, array_keys( $element['params'][0]['value'] ) ) ) );
	}
}

/**
 * The preview's frame (WP_Map_Embed_Preview): the map for the settings on the
 * screen, saved or not, on a page of its own.
 */
class Test_Admin_Preview extends WP_Map_Embed_TestCase {

	private function map_id() {
		return self::factory()->post->create( array( 'post_type' => WP_Map_Embed_Settings::POST_TYPE ) );
	}

	/**
	 * What the frame's page tells the settings (window.wpMapEmbedPreview).
	 *
	 * @param string $html The frame's page.
	 * @return array
	 */
	public static function info( $html ) {
		preg_match( '/window\.wpMapEmbedPreview = (.*?);<\/script>/', $html, $match );
		return isset( $match[1] ) ? json_decode( $match[1], true ) : array();
	}

	public function test_frame_of_unsaved_settings() {
		$html = WP_Map_Embed_Preview::frame_html( array( 'source' => 'Oslo' ), 'Office' );

		$this->assertStringStartsWith( '<!DOCTYPE html>', ltrim( $html ) );
		$this->assertStringContainsString( 'q=Oslo', $html );
		$this->assertStringContainsString( 'title="Office"', $html );
		$this->assertStringContainsString( '<div class="wp-map-embed-preview-page">', $html );
		$this->assertFalse( self::info( $html )['invalid'] );
	}

	public function test_frame_says_when_a_link_is_no_map() {
		$html = WP_Map_Embed_Preview::frame_html( array( 'source' => 'https://maps.app.goo.gl/abc' ), 'Office' );
		$this->assertStringNotContainsString( 'wp-map-embed__frame', $html );
		$this->assertStringContainsString( 'wp-map-embed-preview-empty', $html );
		$this->assertTrue( self::info( $html )['invalid'] );

		// Nothing typed yet: the words, no error.
		$html = WP_Map_Embed_Preview::frame_html( array(), 'Office' );
		$this->assertStringContainsString( 'wp-map-embed-preview-empty', $html );
		$this->assertFalse( self::info( $html )['invalid'] );
	}

	public function test_frame_needs_the_nonce_and_the_right_to_edit() {
		$id    = $this->map_id();
		$nonce = function () use ( $id ) {
			return wp_create_nonce( WP_Map_Embed_Preview::ACTION . '_' . $id );
		};

		wp_set_current_user( self::factory()->user->create( array( 'role' => 'administrator' ) ) );
		$this->assertTrue( WP_Map_Embed_Preview::allowed( $id, $nonce() ) );
		$this->assertFalse( WP_Map_Embed_Preview::allowed( $id, 'wrong' ) );
		// Another post type, no post.
		$page = self::factory()->post->create( array( 'post_type' => 'page' ) );
		$this->assertFalse( WP_Map_Embed_Preview::allowed( $page, wp_create_nonce( WP_Map_Embed_Preview::ACTION . '_' . $page ) ) );
		$this->assertFalse( WP_Map_Embed_Preview::allowed( 0, $nonce() ) );

		foreach ( array( 'editor', 'subscriber' ) as $role ) {
			wp_set_current_user( self::factory()->user->create( array( 'role' => $role ) ) );
			$this->assertFalse( WP_Map_Embed_Preview::allowed( $id, $nonce() ), $role );
		}
	}

	public function test_devices_and_their_screens() {
		foreach ( WP_Map_Embed_Preview::SIZES as $device => $size ) {
			// Each frame inside its device's breakpoints, at its screen's proportions.
			$this->assertSame( $device, WP_Map_Embed_Preview::device_at( $size[0] ) );
			$screen = WP_Map_Embed_Preview::DEVICES[ $device ]['screen'];
			$this->assertEqualsWithDelta( $size[0] / $size[1], $screen[2] / $screen[3], 0.01, $device );
		}
		// Turned sideways, a tablet is a desktop and a phone a tablet.
		$notes = WP_Map_Embed_Preview::turned_notes();
		$this->assertStringContainsString( '1101px wide: the map takes the Desktop settings', $notes['tablet'] );
		$this->assertStringContainsString( '844px wide: the map takes the Tablet settings', $notes['mobile'] );
		$this->assertArrayNotHasKey( 'src', WP_Map_Embed_Preview::device_frames()['mobile'] );
	}
}
