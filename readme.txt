=== WP Maps Embed ===
Contributors: andriiboiko
Tags: google maps, map, embed, shortcode, wpbakery
Requires at least: 6.0
Tested up to: 7.1
Requires PHP: 7.4
Stable tag: 1.3.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Google Maps on a page without copying iframe code, with a "click to activate" cover.

== Description ==

* Maps are kept under WP Maps Embed, each with its own settings, and placed with a shortcode or the "WP Maps Embed" element in WPBakery: change a map once, every page with it follows.
* A map from an address (no API key needed) or from Google's "Share > Embed a map" code — the whole iframe or just its link. A route link to copy for any button: it opens Google Maps with directions to the place.
* Map or satellite view, and the language of the map's names and labels (the site's or another).
* Size by height or by proportions, separately for desktop, tablet and mobile (an empty value inherits the larger screen's):
  * Height in px, %, vh, vw or dvh, or Auto: the map fills its parent block's free height (in a WPBakery row, as tall as the column beside it), its saved height where the parent has none of its own.
  * Proportions from 21:9 to 9:16, or Custom: width x height (4x3, 2.35x1).
* Map scale: the size of everything on Google's map (names, roads, its buttons), per device.
* Appearance: rounded corners, a border (style, colour, width per device) and a shadow. An SVG stencil: the map shows only through the shapes of an SVG file, placed in the block per device; the border then follows its paths and the shadow its contour.
* "Click to activate": a cover over the map until it is clicked, so the page scrolls past it instead of zooming the map. Each part has its own switch: black and white until then, the cover's colour, a hand or pin icon (in the theme's primary colour or your own, its size per device) and a text under it. Works with the keyboard too.
* "Load the map only after a click": Google's frame is not requested until the visitor opens the map — a faster page, and nothing sent to Google before that. A placeholder image (a screenshot of the map, for instance) can stand in for it.
* Colour fields with the theme's colours, HEX / RGB / HSL and transparency (Pickr 1.9.1, MIT).
* Preview beside the settings in a monitor, tablet or phone (turned sideways too), refreshed with its "Update" button.

Reports to Relevant: once a day, and when one of Relevant's plugins is installed, updated, switched on or off or deleted, the site tells Relevant AS its address, its WordPress and PHP versions, the plugin's version and the newer one WordPress offers, how many users of each role have access, and the role (never the name) of the user behind the change; also what the plugin says of itself: its description, author, requirements, latest changes and the pictures of its README. This is how Relevant knows where a fix is needed. Relevant can ask the site to report or to update the plugin. Nothing runs on the site's own pages.

== Installation ==

1. Download `wp-map-embed.zip` from the latest release on https://github.com/Andrusi4ka/WP-Maps-Embed/releases.
2. In WordPress go to Plugins > Add New > Upload Plugin and upload the zip, then activate it.
3. Go to WP Maps Embed > Add map, type the address or paste Google's embed code, choose the settings and publish.
4. Paste the shortcode shown in the map's "Shortcode" box into a page, or add the "WP Maps Embed" element in WPBakery.

== Frequently Asked Questions ==

= Which Google Maps link works? =

The embed one: in Google Maps open the place, then Share > Embed a map > Copy HTML, and paste it (the iframe or only its src link). A "Send a link" one (maps.app.goo.gl) cannot be shown in a page; type the address instead.

= What is removed when I delete the plugin? =

Deleting it under Plugins removes all maps with their settings. Deactivating or updating it keeps them.

== Changelog ==

= 1.3.0 =
* Corner radius: each corner its own, per device (desktop, tablet, mobile), in a box drawn as the corners are. The chain in its middle sets the four together (the default: one number, as before). Maps saved before keep their corners.

= 1.2.0 =
* Reports to Relevant: the site tells Relevant AS which version of WP Maps Embed it has and when it is installed, updated, switched on or off or deleted, so Relevant knows where an update is needed, and can update it from afar. No names are sent, only roles; what is sent is listed in the plugin's description. Maps work as before.
* Updates: the site reads one small file of the latest release instead of asking GitHub's API, which allows few requests from one server. No more "Could not determine if updates are available" (HTTP status code: 403) where many sites or plugins share a server. This update itself may still meet it once: try again an hour later.
* The plugin's author is now Relevant AS (https://relevant.no/).

= 1.1.2 =
* "Click to activate": the cover holds an invisible layer with the class "google-maps-overlay-click-track" over its icon and text, so a click on the cover can be counted in Google Tag Manager by that class (Click Classes equals or contains it).

= 1.1.1 =
* Maps are managed by administrators only: other roles no longer see WP Maps Embed in the menu and cannot create, edit or delete maps (inserting existing maps into pages is unchanged). The filter "wp_map_embed_capability" lets other roles in.
* Only Google's own domains (google.com and its country domains, bare or with www. / maps.) are accepted as embed links.
* SVG stencils: two maps rendered separately and shown on one page (WPBakery's front-end editor, cached fragments) no longer cut each other with the wrong shape.
* The icon colour is checked again when the map is drawn, as the other colours are.

= 1.1.0 =
* Height units per device: px, %, vh, vw, dvh, and Auto, which fills the parent block (it replaces the "Fill the parent block" size mode; maps using it switch to Auto by themselves).
* Custom proportions (width x height) per device.
* Map scale per device.
* Appearance: rounded corners on or off, a border (style, colour, width per device) and a shadow.
* SVG stencil: the map shows only through the shapes of an SVG file, placed per device; the border and shadow follow its contour.
* "Click to activate": each part has its own switch (black and white, cover colour, icon, text) instead of one switch for the whole cover. Maps saved before look as they did.
* Route link: copy a Google Maps directions link to the place for any button.
* Colour fields with the theme's colours and transparency (Pickr).
* Preview in a monitor, tablet or phone, turned sideways too; the settings in pages with a menu; a warning before leaving with unsaved changes.

= 1.0.1 =
* Renamed to WP Maps Embed: the plugin, its admin menu item and the WPBakery element. Updates now come from https://github.com/Andrusi4ka/WP-Maps-Embed (the repository's new name).

= 1.0.0 =
* First release: maps under WP Maps Embed, from an address or Google's embed code; map or satellite, language; height or proportions per device, or filling the parent block; corner radius per device; "click to activate" cover (black and white until clicked, icon, text, colours); loading the map only after a click, with a placeholder image; preview; shortcode and WPBakery element.
