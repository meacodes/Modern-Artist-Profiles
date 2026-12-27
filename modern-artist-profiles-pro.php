<?php
/**
 * Plugin Name: Modern Artist Profiles - Professional Version
 * Plugin URI: https://meacodes.com
 * Description: A professional WordPress plugin for creating artist profile pages with WooCommerce integration, artist dashboard, and advanced management features.
 * Version: 2.0.0
 * Author: Meacodes
 * Author URI: https://meacodes.com
 * Text Domain: modern-artist-profiles-pro
 * Domain Path: /languages
 * Requires at least: 5.8
 * Requires PHP: 7.4
 * WC requires at least: 5.0
 * WC tested up to: 8.0
 * License: GPL v2 or later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 *
 * @package ModernArtistProfilesPro
 * @copyright 2024 Meacodes.com
 */

// Declare WooCommerce HPOS compatibility
add_action( 'before_woocommerce_init', function() {
    if ( class_exists( \Automattic\WooCommerce\Utilities\FeaturesUtil::class ) ) {
        \Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'custom_order_tables', __FILE__, true );
    }
} );

// Exit if accessed directly
if (!defined('ABSPATH')) {
    exit;
}

// Define plugin constants
define('MAPP_VERSION', '2.0.0');
define('MAPP_PLUGIN_DIR', plugin_dir_path(__FILE__));
define('MAPP_PLUGIN_URL', plugin_dir_url(__FILE__));
define('MAPP_PLUGIN_BASENAME', plugin_basename(__FILE__));
define('MAPP_TEXT_DOMAIN', 'modern-artist-profiles-pro');

// Autoloader for plugin classes
spl_autoload_register(function ($class) {
    $prefix = 'ModernArtistProfilesPro\\';
    $base_dir = MAPP_PLUGIN_DIR . 'includes/';

    $len = strlen($prefix);
    if (strncmp($prefix, $class, $len) !== 0) {
        return;
    }

    $relative_class = substr($class, $len);
    $file = $base_dir . str_replace('\\', '/', $relative_class) . '.php';

    if (file_exists($file)) {
        require $file;
    }
});

// Initialize plugin
function mapp_init() {
    // Check if WooCommerce is active
    if (!class_exists('WooCommerce')) {
        add_action('admin_notices', function() {
            ?>
            <div class="notice notice-error">
                <p><?php _e('Modern Artist Profiles Pro requires WooCommerce to be installed and activated.', MAPP_TEXT_DOMAIN); ?></p>
            </div>
            <?php
        });
        return;
    }

    // Load plugin files
    require_once MAPP_PLUGIN_DIR . 'includes/class-user-roles.php';
    require_once MAPP_PLUGIN_DIR . 'includes/class-artist-dashboard.php';
    require_once MAPP_PLUGIN_DIR . 'includes/class-product-management.php';
    require_once MAPP_PLUGIN_DIR . 'includes/class-order-management.php';
    require_once MAPP_PLUGIN_DIR . 'includes/class-sales-analytics.php';
    require_once MAPP_PLUGIN_DIR . 'includes/class-security.php';
    require_once MAPP_PLUGIN_DIR . 'includes/class-shortcodes.php';
    require_once MAPP_PLUGIN_DIR . 'includes/class-ajax-handlers.php';
    require_once MAPP_PLUGIN_DIR . 'includes/class-admin-customization.php';

    // Initialize core classes
    new ModernArtistProfilesPro\UserRoles();
    new ModernArtistProfilesPro\ArtistDashboard();
    new ModernArtistProfilesPro\ProductManagement();
    new ModernArtistProfilesPro\OrderManagement();
    new ModernArtistProfilesPro\SalesAnalytics();
    new ModernArtistProfilesPro\Security();
    new ModernArtistProfilesPro\Shortcodes();
    new ModernArtistProfilesPro\AjaxHandlers();
    new ModernArtistProfilesPro\AdminCustomization();

    // Enqueue scripts and styles
    add_action('wp_enqueue_scripts', 'mapp_enqueue_scripts');
    add_action('admin_enqueue_scripts', 'mapp_admin_enqueue_scripts');
}
add_action('plugins_loaded', 'mapp_init');

// Enqueue frontend scripts and styles
function mapp_enqueue_scripts() {
    global $post;
    if (is_a($post, 'WP_Post') && (
        has_shortcode($post->post_content, 'artist_profile') ||
        has_shortcode($post->post_content, 'artists_archive') ||
        get_query_var('artist_slug')
    )) {
        wp_enqueue_style(
            'modern-artist-profiles-pro',
            MAPP_PLUGIN_URL . 'assets/css/style.css',
            array(),
            MAPP_VERSION
        );

        wp_enqueue_script(
            'modern-artist-profiles-pro',
            MAPP_PLUGIN_URL . 'assets/js/main.js',
            array('jquery'),
            MAPP_VERSION,
            true
        );

        wp_localize_script('modern-artist-profiles-pro', 'mappAjax', array(
            'ajaxurl' => admin_url('admin-ajax.php'),
            'nonce' => wp_create_nonce('mapp-ajax-nonce')
        ));
    }
}

// Enqueue admin scripts and styles
function mapp_admin_enqueue_scripts($hook) {
    // Only load on our plugin pages
    if (strpos($hook, 'artist-dashboard') !== false || 
        strpos($hook, 'artist-products') !== false ||
        strpos($hook, 'artist-orders') !== false ||
        strpos($hook, 'artist-analytics') !== false) {
        
        wp_enqueue_style(
            'modern-artist-profiles-pro-admin',
            MAPP_PLUGIN_URL . 'assets/css/admin.css',
            array(),
            MAPP_VERSION
        );

        wp_enqueue_script(
            'modern-artist-profiles-pro-admin',
            MAPP_PLUGIN_URL . 'assets/js/admin.js',
            array('jquery', 'wp-util'),
            MAPP_VERSION,
            true
        );

        wp_localize_script('modern-artist-profiles-pro-admin', 'mappAdmin', array(
            'ajaxurl' => admin_url('admin-ajax.php'),
            'nonce' => wp_create_nonce('mapp-admin-nonce'),
            'strings' => array(
                'confirmDelete' => __('Are you sure you want to delete this item?', MAPP_TEXT_DOMAIN),
                'saving' => __('Saving...', MAPP_TEXT_DOMAIN),
                'saved' => __('Saved successfully!', MAPP_TEXT_DOMAIN),
                'error' => __('An error occurred. Please try again.', MAPP_TEXT_DOMAIN)
            )
        ));
    }
}

// Activation hook
register_activation_hook(__FILE__, 'mapp_activate');
function mapp_activate() {
    // Create artist role with enhanced capabilities
    $artist_role = get_role('artist');
    if (!$artist_role) {
        add_role('artist', __('Artist', MAPP_TEXT_DOMAIN), array(
            'read' => true,
            'edit_posts' => true,
            'delete_posts' => true,
            'upload_files' => true,
            'publish_posts' => true,
            'edit_products' => true,
            'edit_published_products' => true,
            'publish_products' => true,
            'delete_products' => true,
            'delete_published_products' => true,
            'edit_private_products' => true,
            'delete_private_products' => true,
            'read_shop_orders' => true,
            'edit_shop_orders' => false,
            'delete_shop_orders' => false,
            'manage_woocommerce' => false,
            'view_woocommerce_reports' => false,
            'manage_shop_settings' => false,
        ));
    }

    // Flush rewrite rules
    flush_rewrite_rules();
}

// Deactivation hook
register_deactivation_hook(__FILE__, 'mapp_deactivate');
function mapp_deactivate() {
    // Remove custom capabilities from artist role
    $artist_role = get_role('artist');
    if ($artist_role) {
        $artist_role->remove_cap('edit_products');
        $artist_role->remove_cap('edit_published_products');
        $artist_role->remove_cap('publish_products');
        $artist_role->remove_cap('delete_products');
        $artist_role->remove_cap('delete_published_products');
        $artist_role->remove_cap('edit_private_products');
        $artist_role->remove_cap('delete_private_products');
        $artist_role->remove_cap('read_shop_orders');
    }

    // Flush rewrite rules
    flush_rewrite_rules();
}

// Add copyright notice to admin pages
add_action('admin_footer', 'mapp_admin_footer');
function mapp_admin_footer() {
    $screen = get_current_screen();
    if (strpos($screen->id, 'artist') !== false) {
        echo '<div class="mapp-copyright" style="text-align: center; margin-top: 20px; padding: 10px; border-top: 1px solid #ddd; color: #666; font-size: 12px;">
            <strong>Modern Artist Profiles Pro</strong> - developed by <a href="https://meacodes.com" target="_blank">meacodes.com</a>
        </div>';
    }
} 