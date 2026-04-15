=== Appfolio Listifier Free ===
Contributors: appfoliolistifier
Tags: appfolio, property listings, real estate, rentals, property management
Requires at least: 6.0
Tested up to: 6.9
Stable tag: 1.0.3
Requires PHP: 7.4
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Display your AppFolio property listings in a beautiful, customizable way with modern design or iframe fallback.

== Description ==

Appfolio Listifier Free is a WordPress plugin that integrates AppFolio property management services with your WordPress website. Display your property listings directly on your site with full styling control!

**Trademark notice:** “AppFolio” is a trademark of AppFolio, Inc. This plugin is not affiliated with, endorsed by, or sponsored by AppFolio, Inc. It works with publicly accessible AppFolio listing pages that you configure.

**Features:**

* **Modern Design** - Beautiful, responsive card-based layout
* **Iframe Fallback** - Switch to AppFolio's official embed if needed
* **Customizable Colors** - Choose your own primary and secondary colors
* **Search Filters** - Built-in filtering by rent, beds, baths, and pets
* **Detailed Views** - Click any listing for full details
* **Image Gallery** - Slideshow gallery with thumbnail navigation
* **Mobile Friendly** - Fully responsive design
* **Custom CSS** - Add your own CSS for advanced customization
* **Easy Setup** - Simple shortcode-based implementation

**How It Works:**

1. Enter your AppFolio URL in the plugin settings
2. Add the shortcode `[afsc_listings]` to any page
3. Your listings appear with a modern, customizable design

== Installation ==

1. Upload the plugin files to `/wp-content/plugins/appfolio-listifier-free/` directory, or install the plugin through the WordPress plugins screen directly.
2. Activate the plugin through the 'Plugins' screen in WordPress.
3. Go to 'AppFolio' in the admin menu.
4. Enter your AppFolio URL (e.g., https://yourcompany.appfolio.com).
5. Add the shortcode `[afsc_listings]` to any page.

== Frequently Asked Questions ==

= What is the AppFolio URL format? =

Enter your AppFolio listings page URL, typically: https://yourcompany.appfolio.com

= Can I customize the colors? =

Yes! Go to AppFolio > Customize tab to set your primary and secondary colors.

= What if the modern design stops working? =

Switch to "Iframe" mode in Settings. This uses AppFolio's official embed as a fallback.

= Does this work with all AppFolio accounts? =

This plugin works with publicly accessible AppFolio listing pages.

= How often are listings updated? =

Listings are fetched in real-time when visitors load the page.

= How many listings can I display? =

You can display up to 6 listings with this plugin.

== Privacy ==

This plugin:

* Loads listing content from the **AppFolio URL** you enter in settings (visitor’s browser may request that site; the plugin may also fetch listing detail pages server-side when a visitor opens a listing).
* In **Iframe** mode, loads **AppFolio’s official** listing JavaScript from your configured host.
* **Share** and **WhatsApp** features open third-party sites or apps only when a visitor clicks those controls.
* Does **not** add “powered by” or promotional links on the public site.
* Stores settings only in your WordPress database (`wp_options`).

== Third-party resources ==

* **simple_html_dom** (MIT) — HTML parsing. License: `inc/simple-html-dom-LICENSE-MIT.txt`.
* **Font Awesome Free 6.5.1** (icons/fonts; see `vendor/font-awesome/LICENSE.txt`) — bundled locally; no CDN.

== Screenshots ==

1. Listings grid view with modern design
2. Single listing detail page
3. Admin settings panel
4. Filter options

== Changelog ==

= 1.0.3 =
* Admin: verify settings form with `check_admin_referer()` before saving; add translators comment for version string.
* Front: sanitize/unslash `$_POST` for AJAX; use `wp_strip_all_tags()` for phone text.
* Bundled `simple_html_dom.php`: ABSPATH guard; PHPCS ignore file for upstream library.
* Remove redundant `load_plugin_textdomain()` (WordPress.org loads translations automatically since WP 4.6).
* Uninstall: use prefixed loop variable for PHPCS.

= 1.0.2 =
* Text domain set to `appfolio-listifier-free` to match the WordPress.org plugin slug.
* Add `languages` directory for translations.
* Readme: Tested up to WordPress 6.9.

= 1.0.1 =
* Use a unique admin settings callback so the Free settings screen always loads (avoids conflict if another plugin defined the old function name first).

= 1.0.0 =
* Initial release
* Listing grid display
* Single listing detail view
* Image gallery with thumbnails
* Filter by rent, beds, baths, pets
* Display mode: Modern or Iframe
* Responsive design
* Admin settings panel
* Color customization
* Custom CSS support

== Upgrade Notice ==

= 1.0.3 =
Plugin Check / coding standards fixes.

= 1.0.2 =
WordPress.org compatibility: text domain matches slug, languages folder present, tested up to 6.9.

= 1.0.1 =
Admin fix: Free plugin settings (including Upgrade tab) always load even if another plugin used the same internal function name.

= 1.0.0 =
Initial release.
