<?php
/**
 * Settings: sanitizing, and the map's source turned into Google's embed URL.
 */

class Test_Settings extends WP_Map_Embed_TestCase {

	public function test_defaults_when_nothing_saved() {
		$id = $this->map();
		$this->assertSame( WP_Map_Embed_Settings::defaults(), WP_Map_Embed_Settings::get( $id ) );
	}

	public function test_iframe_code_becomes_its_link() {
		$code     = '<iframe src="' . self::PB . '" width="600" height="450" style="border:0;" allowfullscreen="" loading="lazy"></iframe>';
		$settings = $this->settings( array( 'source' => $code ) );
		$this->assertSame( self::PB, $settings['source'] );
	}

	public function test_whole_old_snippet_gives_its_iframe_link() {
		$code     = '<div class="map-wrapper"><div onclick="x()"><svg></svg></div><iframe src=\'' . self::PB . '\' loading="lazy"></iframe></div><style>.map-wrapper{}</style>';
		$settings = $this->settings( array( 'source' => $code ) );
		$this->assertSame( self::PB, $settings['source'] );
	}

	public function test_address_is_kept_as_text() {
		$settings = $this->settings( array( 'source' => '  Karl Johans gate 1, Oslo <b>' ) );
		$this->assertSame( 'Karl Johans gate 1, Oslo', $settings['source'] );
		$this->assertTrue( WP_Map_Embed_Settings::is_address( $settings['source'] ) );
		$this->assertFalse( WP_Map_Embed_Settings::is_address( self::PB ) );
	}

	/**
	 * @dataProvider embed_urls
	 */
	public function test_which_links_the_frame_may_show( $url, $ok ) {
		$this->assertSame( $ok, WP_Map_Embed_Settings::is_embed_url( $url ), $url );
	}

	public function embed_urls() {
		return array(
			'share > embed'      => array( self::PB, true ),
			'other google tld'   => array( 'https://www.google.no/maps/embed?pb=!1m2', true ),
			'address embed'      => array( 'https://maps.google.com/maps?q=Oslo&output=embed', true ),
			'send a link'        => array( 'https://maps.app.goo.gl/abc', false ),
			'not embeddable'     => array( 'https://www.google.com/maps/place/Oslo', false ),
			'plain http'         => array( 'http://www.google.com/maps/embed?pb=1', false ),
			'another site'       => array( 'https://evil.example/maps/embed?pb=1', false ),
			'look-alike host'    => array( 'https://evilgoogle.com/maps/embed?pb=1', false ),
			'country google'     => array( 'https://www.google.co.uk/maps/embed?pb=1', true ),
			'country google com' => array( 'https://maps.google.com.ua/maps?q=Kyiv&output=embed', true ),
			'google, other end'  => array( 'https://www.google.xyz/maps/embed?pb=1', false ),
			'google subdomain'   => array( 'https://evil.google.com.ua/maps/embed?pb=1', false ),
			'google as a prefix' => array( 'https://google.com.evil.example/maps/embed?pb=1', false ),
			'google, not a map'  => array( 'https://www.google.com/search?output=embed', false ),
		);
	}

	public function test_no_url_without_a_usable_source() {
		$this->assertSame( '', WP_Map_Embed_Settings::embed_url( $this->settings( array( 'source' => '' ) ) ) );
		$this->assertSame( '', WP_Map_Embed_Settings::embed_url( $this->settings( array( 'source' => 'https://maps.app.goo.gl/abc' ) ) ) );
	}

	public function test_address_url() {
		$url = WP_Map_Embed_Settings::embed_url( $this->settings( array( 'source' => 'Karl Johans gate 1, Oslo', 'zoom' => '12' ) ) );
		$this->assertSame( 'https://maps.google.com/maps?q=Karl%20Johans%20gate%201%2C%20Oslo&t=m&z=12&output=embed', $url );
	}

	public function test_address_map_type_and_language() {
		$url = WP_Map_Embed_Settings::embed_url( $this->settings( array( 'map_type' => 'satellite', 'language' => 'uk' ) ) );
		$this->assertStringContainsString( '&t=k&', $url );
		$this->assertStringEndsWith( '&hl=uk', $url );
	}

	public function test_embed_code_as_copied_is_unchanged() {
		$this->assertSame( self::PB, WP_Map_Embed_Settings::embed_url( $this->settings( array( 'source' => self::PB ) ) ) );
	}

	public function test_embed_code_satellite_and_language_keep_its_pb_as_it_is() {
		$url = WP_Map_Embed_Settings::embed_url(
			$this->settings(
				array(
					'source'   => self::PB,
					'map_type' => 'satellite',
					'language' => 'en',
				)
			)
		);
		$this->assertStringContainsString( '!5e1!3m2!1sen!2sno', $url );
		$this->assertStringEndsWith( '&hl=en', $url );
		// add_query_arg() would turn "!" into "%21" and "%20" into "+".
		$this->assertStringNotContainsString( '%21', $url );
		$this->assertStringContainsString( 'Relevant%20AS', $url );
	}

	public function test_language_set_twice_is_replaced_not_added() {
		$url = WP_Map_Embed_Settings::adjust_embed_url( 'https://maps.google.com/maps?q=Oslo&output=embed&hl=de', '', 'uk' );
		$this->assertSame( 'https://maps.google.com/maps?q=Oslo&output=embed&hl=uk', $url );
	}

	public function test_site_language() {
		$cases = array(
			'nb_NO' => 'no',
			'nn_NO' => 'no',
			'en_US' => 'en',
			'en_GB' => 'en-GB',
			'pt_BR' => 'pt-BR',
			'uk'    => 'uk',
		);
		foreach ( $cases as $locale => $code ) {
			$filter = function () use ( $locale ) {
				return $locale;
			};
			add_filter( 'locale', $filter );
			add_filter( 'determine_locale', $filter );
			$this->assertSame( $code, WP_Map_Embed_Settings::site_language(), $locale );
			remove_filter( 'locale', $filter );
			remove_filter( 'determine_locale', $filter );
		}
	}

	public function test_unknown_choices_fall_back() {
		$settings = $this->settings(
			array(
				'map_type'    => 'terrain',
				'language'    => 'xx"><script>',
				'size_mode'   => 'huge',
				'ratio'       => '5:1',
				'ratio_tablet' => 'nope',
				'icon'        => 'skull',
				'height_unit' => 'em',
			)
		);
		$this->assertSame( '', $settings['map_type'] );
		$this->assertSame( '', $settings['language'] );
		$this->assertSame( 'height', $settings['size_mode'] );
		$this->assertSame( '16:9', $settings['ratio'] );
		$this->assertSame( '', $settings['ratio_tablet'] );
		$this->assertSame( 'hand', $settings['icon'] );
		$this->assertSame( 'px', $settings['height_unit'] );
	}

	public function test_numbers_are_kept_in_their_range() {
		$settings = $this->settings(
			array(
				'zoom'            => '99',
				'height'          => '10',
				'height_mobile'   => '20',
				'overlay_opacity' => '-5',
				'icon_size'       => '500',
			)
		);
		$this->assertSame( 21, $settings['zoom'] );
		$this->assertSame( 50, $settings['height'] );
		$this->assertSame( 50, $settings['height_mobile'] );
		$this->assertSame( 0, $settings['overlay_opacity'] );
		$this->assertSame( 200, $settings['icon_size'] );
		// Tablet left empty: as on the larger screen.
		$this->assertSame( 0, $settings['height_tablet'] );
	}

	public function test_height_in_vh_has_its_own_range() {
		$settings = $this->settings( array( 'height_unit' => 'vh', 'height' => '450', 'height_mobile' => '5' ) );
		$this->assertSame( 100, $settings['height'] );
		$this->assertSame( 10, $settings['height_mobile'] );
	}

	public function test_corners_linked_take_the_top_left_radius() {
		// Linked (also when the form sends no link at all): the top left's on all four.
		foreach ( array( array( 'radius_linked' => '1' ), array() ) as $link ) {
			$settings = $this->settings(
				array_merge(
					array(
						'radius'           => '12',
						'radius_mobile'    => '4',
						'radius_tr'        => '30',
						'radius_bl_tablet' => '7',
					),
					$link
				)
			);
			$this->assertTrue( $settings['radius_linked'] );
			foreach ( array( 'radius_tr', 'radius_br', 'radius_bl' ) as $corner ) {
				$this->assertSame( 12, $settings[ $corner ], $corner );
				$this->assertSame( '', $settings[ $corner . '_tablet' ], $corner );
				$this->assertSame( 4, $settings[ $corner . '_mobile' ], $corner );
			}
		}
	}

	public function test_corners_each_on_its_own() {
		$settings = $this->settings(
			array(
				'radius_linked'    => '0',
				'radius'           => '12',
				'radius_tr'        => '300',
				'radius_br'        => '0',
				'radius_bl'        => '-5',
				'radius_br_tablet' => '8',
				'radius_tr_mobile' => array( 'x' ),
			)
		);
		$this->assertFalse( $settings['radius_linked'] );
		$this->assertSame( 12, $settings['radius'] );
		$this->assertSame( 100, $settings['radius_tr'] );
		$this->assertSame( 0, $settings['radius_br'] );
		$this->assertSame( 0, $settings['radius_bl'] );
		$this->assertSame( 8, $settings['radius_br_tablet'] );
		$this->assertSame( '', $settings['radius_tr_mobile'] );
	}

	public function test_radius_values_per_device() {
		$settings = WP_Map_Embed_Settings::prepare(
			array(
				'radius_linked'    => false,
				'radius'           => 12,
				'radius_tr'        => 0,
				'radius_br'        => 12,
				'radius_bl'        => 0,
				'radius_tr_tablet' => 6,
				'radius_mobile'    => 2,
			)
		);
		$values = WP_Map_Embed_Settings::radius_values( $settings );
		$this->assertSame( array( 12, 0, 12, 0 ), $values['desktop'] );
		$this->assertSame( array( 12, 6, 12, 0 ), $values['tablet'] );
		$this->assertSame( array( 2, 6, 12, 0 ), $values['mobile'] );
		$this->assertTrue( WP_Map_Embed_Settings::radius_own( $settings, 'tablet' ) );
		$this->assertSame( '12px 0px 12px 0px', WP_Map_Embed_Settings::radius_css( $values['desktop'] ) );
		$this->assertSame( '5px', WP_Map_Embed_Settings::radius_css( array( 5, 5, 5, 5 ) ) );

		// A map saved before the corners: linked, its one radius on all four.
		$old = WP_Map_Embed_Settings::prepare( array( 'radius' => 20, 'radius_tablet' => '' ) );
		$this->assertSame( array( 20, 20, 20, 20 ), WP_Map_Embed_Settings::radius_values( $old )['tablet'] );
		$this->assertFalse( WP_Map_Embed_Settings::radius_own( $old, 'tablet' ) );
	}

	public function test_per_device_empty_inherits_and_zero_is_a_value() {
		$settings = $this->settings(
			array(
				'radius'           => '12',
				'radius_tablet'    => '',
				'radius_mobile'    => '0',
				'icon_size_tablet' => ' ',
				'icon_size_mobile' => '5',
			)
		);
		$this->assertSame( '', $settings['radius_tablet'] );
		$this->assertSame( 0, $settings['radius_mobile'] );
		$this->assertSame( '', $settings['icon_size_tablet'] );
		$this->assertSame( 16, $settings['icon_size_mobile'] );
	}

	public function test_checkboxes_absent_are_off() {
		$settings = WP_Map_Embed_Settings::sanitize( array( 'source' => 'Oslo' ) );
		foreach ( array( 'grayscale', 'defer', 'overlay_enabled', 'icon_enabled', 'text_enabled', 'rounded', 'border', 'shadow', 'scale_enabled', 'shape_enabled' ) as $key ) {
			$this->assertFalse( $settings[ $key ], $key );
		}
		$this->assertArrayNotHasKey( 'activate', $settings );
	}

	public function test_settings_of_1_0_brought_up_to_date() {
		// Cover off: none of its options.
		$settings = WP_Map_Embed_Settings::prepare( array( 'activate' => false, 'grayscale' => true, 'defer' => true, 'label' => 'Open' ) );
		$this->assertFalse( WP_Map_Embed_Settings::has_cover( $settings ) );
		$this->assertArrayNotHasKey( 'activate', $settings );

		// Cover on: its options as saved, the new ones as they looked.
		$settings = WP_Map_Embed_Settings::prepare( array( 'activate' => true, 'grayscale' => false, 'label' => 'Open', 'icon' => 'none' ) );
		$this->assertFalse( $settings['grayscale'] );
		$this->assertTrue( $settings['overlay_enabled'] );
		$this->assertTrue( $settings['text_enabled'] );
		$this->assertFalse( $settings['icon_enabled'] );
		$this->assertSame( 'hand', $settings['icon'] );
		// Rounded corners, as 1.0 always had them.
		$this->assertTrue( $settings['rounded'] );

		// "Fill the parent block": the Auto unit.
		$settings = WP_Map_Embed_Settings::prepare( array( 'size_mode' => 'fill', 'height_unit_mobile' => 'vh' ) );
		$this->assertSame( 'height', $settings['size_mode'] );
		$this->assertSame( 'auto', WP_Map_Embed_Settings::height_unit_for( $settings, 'mobile' ) );

		// Current settings pass unchanged.
		$current = WP_Map_Embed_Settings::sanitize( array( 'source' => 'Oslo', 'grayscale' => '1' ) );
		$this->assertEquals( $current, WP_Map_Embed_Settings::prepare( $current ) );
	}

	public function test_height_unit_per_device() {
		$settings = WP_Map_Embed_Settings::sanitize( array( 'height' => '450', 'height_unit_tablet' => '%', 'height_tablet' => '300', 'height_unit_mobile' => 'nope' ) );
		$this->assertSame( 'px', WP_Map_Embed_Settings::height_unit_for( $settings ) );
		$this->assertSame( '%', WP_Map_Embed_Settings::height_unit_for( $settings, 'tablet' ) );
		// Inherited from the tablet; its own limits.
		$this->assertSame( '%', WP_Map_Embed_Settings::height_unit_for( $settings, 'mobile' ) );
		$this->assertSame( 100, $settings['height_tablet'] );
		$this->assertSame( '', $settings['height_unit_mobile'] );
	}

	public function test_custom_ratio_text() {
		$this->assertSame( '4x3', WP_Map_Embed_Settings::normalize_ratio( '4:3' ) );
		$this->assertSame( '2.35x1', WP_Map_Embed_Settings::normalize_ratio( ' 2,35 × 1 ' ) );
		$this->assertSame( '100x0.1', WP_Map_Embed_Settings::normalize_ratio( '500x0' ) );
		$this->assertSame( '', WP_Map_Embed_Settings::normalize_ratio( 'wide' ) );
	}

	public function test_colours_and_text() {
		$settings = $this->settings(
			array(
				'overlay_color' => 'red',
				'icon_color'    => '#00ff00',
				'label'         => '<b>Click</b> to open',
			)
		);
		$this->assertSame( '#dfdad7', $settings['overlay_color'] );
		$this->assertSame( '#00ff00', $settings['icon_color'] );
		$this->assertSame( 'Click to open', $settings['label'] );
		$this->assertSame( '', $this->settings( array( 'icon_color' => 'nope' ) )['icon_color'] );
	}
}
