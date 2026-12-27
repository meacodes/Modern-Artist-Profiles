<?php
/**
 * User Roles and Capabilities Management
 * 
 * Handles artist role creation, capabilities, and security restrictions
 * 
 * @package ModernArtistProfilesPro
 * @copyright 2024 Meacodes.com
 */

namespace ModernArtistProfilesPro;

if (!defined('ABSPATH')) {
    exit;
}

class UserRoles {
    
    public function __construct() {
        add_action('init', array($this, 'setup_artist_capabilities'));
        add_action('admin_init', array($this, 'restrict_admin_access'));
        add_filter('user_has_cap', array($this, 'filter_user_capabilities'), 10, 4);
        add_action('wp_dashboard_setup', array($this, 'customize_dashboard_for_artists'));
    }

    /**
     * Setup artist capabilities
     */
    public function setup_artist_capabilities() {
        $artist_role = get_role('artist');
        
        if ($artist_role) {
            // Add WooCommerce capabilities
            $wc_capabilities = array(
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
                'manage_shop_orders' => false,
                'manage_shop_coupons' => false,
                'manage_shop_webhooks' => false,
                'manage_shop_taxes' => false,
                'manage_shop_shipping' => false,
                'manage_shop_payment_gateways' => false,
                'manage_shop_emails' => false,
                'manage_shop_integrations' => false,
                'manage_shop_system_status' => false,
                'manage_shop_logs' => false,
                'manage_shop_tools' => false,
                'manage_shop_api' => false,
                'manage_shop_webhooks' => false,
                'manage_shop_advanced' => false,
                'manage_shop_legacy_api' => false,
                'manage_shop_legacy_webhooks' => false,
                'manage_shop_legacy_advanced' => false,
            );

            foreach ($wc_capabilities as $cap => $grant) {
                if ($grant) {
                    $artist_role->add_cap($cap);
                } else {
                    $artist_role->remove_cap($cap);
                }
            }
        }
    }

    /**
     * Restrict admin access for artists
     */
    public function restrict_admin_access() {
        if (!is_admin()) {
            return;
        }

        $user = wp_get_current_user();
        
        if (in_array('artist', (array) $user->roles)) {
            // Remove admin menu items
            add_action('admin_menu', array($this, 'remove_admin_menu_items'), 999);
            
            // Redirect from restricted pages
            add_action('admin_init', array($this, 'redirect_restricted_pages'));
            
            // Customize admin bar
            add_action('wp_before_admin_bar_render', array($this, 'customize_admin_bar'));
            
            // Add custom admin notices
            add_action('admin_notices', array($this, 'add_artist_admin_notices'));
        }
    }

    /**
     * Remove admin menu items for artists
     */
    public function remove_admin_menu_items() {
        // Remove WooCommerce menu items
        remove_menu_page('woocommerce');
        remove_submenu_page('woocommerce', 'wc-settings');
        remove_submenu_page('woocommerce', 'wc-status');
        remove_submenu_page('woocommerce', 'wc-addons');
        remove_submenu_page('woocommerce', 'wc-reports');
        remove_submenu_page('woocommerce', 'edit.php?post_type=shop_order');
        remove_submenu_page('woocommerce', 'edit.php?post_type=shop_coupon');
        remove_submenu_page('woocommerce', 'edit.php?post_type=shop_webhook');
        
        // Remove other admin menu items
        remove_menu_page('tools.php');
        remove_menu_page('options-general.php');
        remove_menu_page('themes.php');
        remove_menu_page('plugins.php');
        remove_menu_page('users.php');
        remove_menu_page('edit.php?post_type=page');
        remove_menu_page('edit-comments.php');
        
        // Remove dashboard widgets
        remove_action('welcome_panel', 'wp_welcome_panel');
    }

    /**
     * Redirect artists from restricted pages
     */
    public function redirect_restricted_pages() {
        global $pagenow;
        
        $restricted_pages = array(
            'edit.php' => array('post_type' => 'shop_order', 'shop_coupon', 'shop_webhook'),
            'post.php' => array(),
            'post-new.php' => array(),
            'edit-tags.php' => array(),
            'options-general.php' => array(),
            'tools.php' => array(),
            'themes.php' => array(),
            'plugins.php' => array(),
            'users.php' => array(),
            'profile.php' => array(),
        );

        if (isset($restricted_pages[$pagenow])) {
            $post_type = isset($_GET['post_type']) ? $_GET['post_type'] : '';
            
            if (in_array($post_type, $restricted_pages[$pagenow])) {
                wp_redirect(admin_url('admin.php?page=artist-dashboard'));
                exit;
            }
        }
    }

    /**
     * Customize admin bar for artists
     */
    public function customize_admin_bar() {
        global $wp_admin_bar;
        
        // Remove default admin bar items
        $wp_admin_bar->remove_menu('wp-logo');
        $wp_admin_bar->remove_menu('site-name');
        $wp_admin_bar->remove_menu('updates');
        $wp_admin_bar->remove_menu('comments');
        $wp_admin_bar->remove_menu('new-content');
        $wp_admin_bar->remove_menu('my-account');
        
        // Add custom artist menu
        $wp_admin_bar->add_menu(array(
            'id' => 'artist-dashboard',
            'title' => __('Artist Dashboard', MAPP_TEXT_DOMAIN),
            'href' => admin_url('admin.php?page=artist-dashboard'),
        ));
        
        $wp_admin_bar->add_menu(array(
            'id' => 'artist-products',
            'title' => __('My Products', MAPP_TEXT_DOMAIN),
            'href' => admin_url('admin.php?page=artist-products'),
            'parent' => 'artist-dashboard',
        ));
        
        $wp_admin_bar->add_menu(array(
            'id' => 'artist-orders',
            'title' => __('My Orders', MAPP_TEXT_DOMAIN),
            'href' => admin_url('admin.php?page=artist-orders'),
            'parent' => 'artist-dashboard',
        ));
        
        $wp_admin_bar->add_menu(array(
            'id' => 'artist-analytics',
            'title' => __('My Analytics', MAPP_TEXT_DOMAIN),
            'href' => admin_url('admin.php?page=artist-analytics'),
            'parent' => 'artist-dashboard',
        ));
    }

    /**
     * Add admin notices for artists
     */
    public function add_artist_admin_notices() {
        $screen = get_current_screen();
        
        if ($screen && strpos($screen->id, 'artist') !== false) {
            echo '<div class="notice notice-info">
                <p><strong>' . __('Welcome to your Artist Dashboard!', MAPP_TEXT_DOMAIN) . '</strong> ' . 
                __('Manage your products, view orders, and track your sales from here.', MAPP_TEXT_DOMAIN) . '</p>
            </div>';
        }
    }

    /**
     * Filter user capabilities for security
     */
    public function filter_user_capabilities($allcaps, $caps, $args, $user) {
        if (in_array('artist', (array) $user->roles)) {
            // Ensure artists can only manage their own products
            if (isset($args[0]) && $args[0] === 'edit_post') {
                $post_id = $args[2];
                $post = get_post($post_id);
                
                if ($post && $post->post_type === 'product' && $post->post_author != $user->ID) {
                    unset($allcaps['edit_products']);
                    unset($allcaps['edit_published_products']);
                    unset($allcaps['delete_products']);
                    unset($allcaps['delete_published_products']);
                }
            }
            
            // Prevent access to other users' data
            if (isset($args[0]) && in_array($args[0], array('edit_users', 'delete_users', 'list_users'))) {
                unset($allcaps[$args[0]]);
            }
        }
        
        return $allcaps;
    }

    /**
     * Customize dashboard for artists
     */
    public function customize_dashboard_for_artists() {
        $user = wp_get_current_user();
        
        if (in_array('artist', (array) $user->roles)) {
            // Remove default dashboard widgets
            remove_meta_box('dashboard_quick_press', 'dashboard', 'side');
            remove_meta_box('dashboard_primary', 'dashboard', 'side');
            remove_meta_box('dashboard_secondary', 'dashboard', 'side');
            remove_meta_box('dashboard_recent_drafts', 'dashboard', 'side');
            remove_meta_box('dashboard_recent_comments', 'dashboard', 'normal');
            remove_meta_box('dashboard_activity', 'dashboard', 'normal');
            remove_meta_box('dashboard_site_health', 'dashboard', 'normal');
            remove_meta_box('dashboard_right_now', 'dashboard', 'normal');
            
            // Add custom artist dashboard widgets
            add_meta_box(
                'artist_dashboard_welcome',
                __('Welcome to Your Artist Dashboard', MAPP_TEXT_DOMAIN),
                array($this, 'artist_welcome_widget'),
                'dashboard',
                'normal',
                'high'
            );
            
            add_meta_box(
                'artist_dashboard_stats',
                __('Your Sales Overview', MAPP_TEXT_DOMAIN),
                array($this, 'artist_stats_widget'),
                'dashboard',
                'normal',
                'high'
            );
            
            add_meta_box(
                'artist_dashboard_recent_orders',
                __('Recent Orders', MAPP_TEXT_DOMAIN),
                array($this, 'artist_recent_orders_widget'),
                'dashboard',
                'side',
                'high'
            );
            
            add_meta_box(
                'artist_dashboard_quick_actions',
                __('Quick Actions', MAPP_TEXT_DOMAIN),
                array($this, 'artist_quick_actions_widget'),
                'dashboard',
                'side',
                'high'
            );
        }
    }

    /**
     * Artist welcome widget
     */
    public function artist_welcome_widget() {
        $user = wp_get_current_user();
        $total_products = $this->get_artist_product_count($user->ID);
        $total_sales = $this->get_artist_total_sales($user->ID);
        
        echo '<div class="artist-welcome-widget">';
        echo '<h3>' . sprintf(__('Hello, %s!', MAPP_TEXT_DOMAIN), $user->display_name) . '</h3>';
        echo '<p>' . __('Welcome to your artist dashboard. Here\'s a quick overview of your activity:', MAPP_TEXT_DOMAIN) . '</p>';
        echo '<div class="artist-stats-grid">';
        echo '<div class="stat-item">';
        echo '<span class="stat-number">' . $total_products . '</span>';
        echo '<span class="stat-label">' . __('Products', MAPP_TEXT_DOMAIN) . '</span>';
        echo '</div>';
        echo '<div class="stat-item">';
        echo '<span class="stat-number">' . wc_price($total_sales) . '</span>';
        echo '<span class="stat-label">' . __('Total Sales', MAPP_TEXT_DOMAIN) . '</span>';
        echo '</div>';
        echo '</div>';
        echo '</div>';
    }

    /**
     * Artist stats widget
     */
    public function artist_stats_widget() {
        $user = wp_get_current_user();
        $monthly_sales = $this->get_artist_monthly_sales($user->ID);
        $recent_orders = $this->get_artist_recent_orders($user->ID, 5);
        
        echo '<div class="artist-stats-widget">';
        echo '<h4>' . __('This Month\'s Sales', MAPP_TEXT_DOMAIN) . '</h4>';
        echo '<p class="monthly-sales">' . wc_price($monthly_sales) . '</p>';
        
        if (!empty($recent_orders)) {
            echo '<h4>' . __('Recent Orders', MAPP_TEXT_DOMAIN) . '</h4>';
            echo '<ul class="recent-orders-list">';
            foreach ($recent_orders as $order) {
                echo '<li>';
                echo '<span class="order-number">#' . $order->get_order_number() . '</span>';
                echo '<span class="order-amount">' . wc_price($order->get_total()) . '</span>';
                echo '<span class="order-status">' . wc_get_order_status_name($order->get_status()) . '</span>';
                echo '</li>';
            }
            echo '</ul>';
        }
        echo '</div>';
    }

    /**
     * Artist recent orders widget
     */
    public function artist_recent_orders_widget() {
        $user = wp_get_current_user();
        $recent_orders = $this->get_artist_recent_orders($user->ID, 10);
        
        if (!empty($recent_orders)) {
            echo '<ul class="recent-orders-widget">';
            foreach ($recent_orders as $order) {
                echo '<li>';
                echo '<a href="' . admin_url('admin.php?page=artist-orders&order_id=' . $order->get_id()) . '">';
                echo '#' . $order->get_order_number() . ' - ' . wc_price($order->get_total());
                echo '</a>';
                echo '<span class="order-date">' . $order->get_date_created()->date_i18n('M j, Y') . '</span>';
                echo '</li>';
            }
            echo '</ul>';
            echo '<p><a href="' . admin_url('admin.php?page=artist-orders') . '" class="button">' . __('View All Orders', MAPP_TEXT_DOMAIN) . '</a></p>';
        } else {
            echo '<p>' . __('No recent orders found.', MAPP_TEXT_DOMAIN) . '</p>';
        }
    }

    /**
     * Artist quick actions widget
     */
    public function artist_quick_actions_widget() {
        echo '<div class="quick-actions-widget">';
        echo '<a href="' . admin_url('post-new.php?post_type=product') . '" class="button button-primary">' . __('Add New Product', MAPP_TEXT_DOMAIN) . '</a>';
        echo '<a href="' . admin_url('admin.php?page=artist-products') . '" class="button">' . __('Manage Products', MAPP_TEXT_DOMAIN) . '</a>';
        echo '<a href="' . admin_url('admin.php?page=artist-analytics') . '" class="button">' . __('View Analytics', MAPP_TEXT_DOMAIN) . '</a>';
        echo '<a href="' . admin_url('profile.php') . '" class="button">' . __('Edit Profile', MAPP_TEXT_DOMAIN) . '</a>';
        echo '</div>';
    }

    /**
     * Get artist product count
     */
    private function get_artist_product_count($user_id) {
        $args = array(
            'post_type' => 'product',
            'post_status' => 'publish',
            'author' => $user_id,
            'posts_per_page' => -1,
            'fields' => 'ids',
        );
        
        $query = new \WP_Query($args);
        return $query->found_posts;
    }

    /**
     * Get artist total sales
     */
    private function get_artist_total_sales($user_id) {
        global $wpdb;
        
        $sql = $wpdb->prepare("
            SELECT SUM(meta_value) 
            FROM {$wpdb->postmeta} pm
            JOIN {$wpdb->posts} p ON pm.post_id = p.ID
            JOIN {$wpdb->prefix}woocommerce_order_items oi ON p.ID = oi.order_id
            JOIN {$wpdb->prefix}woocommerce_order_itemmeta oim ON oi.order_item_id = oim.order_item_id
            JOIN {$wpdb->posts} product ON oim.meta_value = product.ID
            WHERE p.post_type = 'shop_order'
            AND p.post_status IN ('wc-completed', 'wc-processing')
            AND pm.meta_key = '_order_total'
            AND oi.order_item_type = 'line_item'
            AND oim.meta_key = '_product_id'
            AND product.post_author = %d
        ", $user_id);
        
        return (float) $wpdb->get_var($sql);
    }

    /**
     * Get artist monthly sales
     */
    private function get_artist_monthly_sales($user_id) {
        global $wpdb;
        
        $current_month = current_time('Y-m');
        
        $sql = $wpdb->prepare("
            SELECT SUM(meta_value) 
            FROM {$wpdb->postmeta} pm
            JOIN {$wpdb->posts} p ON pm.post_id = p.ID
            JOIN {$wpdb->prefix}woocommerce_order_items oi ON p.ID = oi.order_id
            JOIN {$wpdb->prefix}woocommerce_order_itemmeta oim ON oi.order_item_id = oim.order_item_id
            JOIN {$wpdb->posts} product ON oim.meta_value = product.ID
            WHERE p.post_type = 'shop_order'
            AND p.post_status IN ('wc-completed', 'wc-processing')
            AND pm.meta_key = '_order_total'
            AND oi.order_item_type = 'line_item'
            AND oim.meta_key = '_product_id'
            AND product.post_author = %d
            AND DATE_FORMAT(p.post_date, '%%Y-%%m') = %s
        ", $user_id, $current_month);
        
        return (float) $wpdb->get_var($sql);
    }

    /**
     * Get artist recent orders
     */
    private function get_artist_recent_orders($user_id, $limit = 10) {
        global $wpdb;
        
        $sql = $wpdb->prepare("
            SELECT DISTINCT p.ID
            FROM {$wpdb->posts} p
            JOIN {$wpdb->prefix}woocommerce_order_items oi ON p.ID = oi.order_id
            JOIN {$wpdb->prefix}woocommerce_order_itemmeta oim ON oi.order_item_id = oim.order_item_id
            JOIN {$wpdb->posts} product ON oim.meta_value = product.ID
            WHERE p.post_type = 'shop_order'
            AND oi.order_item_type = 'line_item'
            AND oim.meta_key = '_product_id'
            AND product.post_author = %d
            ORDER BY p.post_date DESC
            LIMIT %d
        ", $user_id, $limit);
        
        $order_ids = $wpdb->get_col($sql);
        $orders = array();
        
        foreach ($order_ids as $order_id) {
            $order = wc_get_order($order_id);
            if ($order) {
                $orders[] = $order;
            }
        }
        
        return $orders;
    }
} 