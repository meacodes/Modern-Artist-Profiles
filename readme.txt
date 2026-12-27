=== Modern Artist Profiles ===
Contributors: Meacodes
Tags: artists, profiles, woocommerce, portfolio
Requires at least: 5.8
Tested up to: 6.4
Stable tag: 1.0.0
Requires PHP: 7.4
License: GPLv2 or later
License URI: http://www.gnu.org/licenses/gpl-2.0.html

A modern and responsive WordPress plugin for creating artist profile pages with WooCommerce integration.

== Description ==

Modern Artist Profiles is a powerful WordPress plugin that creates beautiful, responsive artist profile pages with WooCommerce integration. It's perfect for art galleries, online marketplaces, and artist portfolios.

= Key Features =

* Modern, responsive design with clean UI
* Custom artist profile pages with shortcode support
* WooCommerce product integration
* Blog post integration
* Social media links
* AJAX-powered "Load More" functionality
* Custom URL structure for artist profiles
* Schema.org markup for better SEO
* Fully customizable through CSS

= Shortcodes =

1. `[artist_profile]` - Displays a single artist's profile page
2. `[artists_archive]` - Displays a grid of all artists

= Usage =

1. Install and activate the plugin
2. Create a new page for the artists archive
3. Add the `[artists_archive]` shortcode to the page
4. Create a new page for individual artist profiles
5. Add the `[artist_profile]` shortcode to the page
6. Set up your permalink structure (Settings > Permalinks)

= Customization =

The plugin uses CSS variables for easy customization. You can override these variables in your theme's stylesheet:

```css
:root {
    --map-primary-color: #2c3e50;
    --map-secondary-color: #3498db;
    --map-text-color: #333;
    --map-light-gray: #f5f6fa;
    --map-border-color: #e1e1e1;
    --map-spacing: 2rem;
    --map-border-radius: 8px;
    --map-transition: all 0.3s ease;
}
```

== Installation ==

1. Upload the `modern-artist-profiles` folder to the `/wp-content/plugins/` directory
2. Activate the plugin through the 'Plugins' menu in WordPress
3. Create pages for the artists archive and individual profiles
4. Add the appropriate shortcodes to the pages
5. Configure the plugin settings

== Frequently Asked Questions ==

= Do I need WooCommerce? =

Yes, this plugin requires WooCommerce to be installed and activated.

= Can I customize the layout? =

Yes, the plugin uses CSS Grid and Flexbox for layout, making it easy to customize through CSS.

= How do I add social media links? =

Social media links can be added through the WordPress user profile page for users with the artist role.

= Can I change the URL structure? =

Yes, the plugin uses WordPress's rewrite rules system. You can modify the URL structure by editing the rewrite rules in the plugin.

== Changelog ==

= 1.0.0 =
* Initial release

== Upgrade Notice ==

= 1.0.0 =
Initial release 
