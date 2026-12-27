<?php
/**
 * Artist Dashboard Management
 * 
 * Handles artist dashboard pages, settings, and profile management
 * 
 * @package ModernArtistProfilesPro
 * @copyright 2024 Meacodes.com
 */

namespace ModernArtistProfilesPro;

if (!defined('ABSPATH')) {
    exit;
}

class ArtistDashboard {
    
    public function __construct() {
        add_action('admin_menu', array($this, 'add_artist_menu_pages'));
        add_action('admin_init', array($this, 'handle_profile_settings'));
        add_action('wp_ajax_mapp_save_profile', array($this, 'ajax_save_profile'));
        add_action('wp_ajax_mapp_upload_avatar', array($this, 'ajax_upload_avatar'));
    }

    /**
     * Add artist menu pages
     */
    public function add_artist_menu_pages() {
        $user = wp_get_current_user();
        
        if (in_array('artist', (array) $user->roles)) {
            // Main dashboard page
            add_menu_page(
                __('Artist Dashboard', MAPP_TEXT_DOMAIN),
                __('Artist Dashboard', MAPP_TEXT_DOMAIN),
                'read',
                'artist-dashboard',
                array($this, 'dashboard_page'),
                'dashicons-art',
                5
            );

            // Products page
            add_submenu_page(
                'artist-dashboard',
                __('My Products', MAPP_TEXT_DOMAIN),
                __('My Products', MAPP_TEXT_DOMAIN),
                'edit_products',
                'artist-products',
                array($this, 'products_page')
            );

            // Orders page
            add_submenu_page(
                'artist-dashboard',
                __('My Orders', MAPP_TEXT_DOMAIN),
                __('My Orders', MAPP_TEXT_DOMAIN),
                'read_shop_orders',
                'artist-orders',
                array($this, 'orders_page')
            );

            // Analytics page
            add_submenu_page(
                'artist-dashboard',
                __('My Analytics', MAPP_TEXT_DOMAIN),
                __('My Analytics', MAPP_TEXT_DOMAIN),
                'read_shop_orders',
                'artist-analytics',
                array($this, 'analytics_page')
            );

            // Profile Settings page
            add_submenu_page(
                'artist-dashboard',
                __('Profile Settings', MAPP_TEXT_DOMAIN),
                __('Profile Settings', MAPP_TEXT_DOMAIN),
                'read',
                'artist-profile-settings',
                array($this, 'profile_settings_page')
            );

            // Remove the default submenu page
            remove_submenu_page('artist-dashboard', 'artist-dashboard');
        }
    }

    /**
     * Dashboard page
     */
    public function dashboard_page() {
        $user = wp_get_current_user();
        $total_products = $this->get_artist_product_count($user->ID);
        $total_sales = $this->get_artist_total_sales($user->ID);
        $monthly_sales = $this->get_artist_monthly_sales($user->ID);
        $recent_orders = $this->get_artist_recent_orders($user->ID, 5);
        $top_products = $this->get_artist_top_products($user->ID, 5);
        
        include MAPP_PLUGIN_DIR . 'templates/admin/dashboard.php';
    }

    /**
     * Products page
     */
    public function products_page() {
        $user = wp_get_current_user();
        $products = $this->get_artist_products($user->ID);
        
        include MAPP_PLUGIN_DIR . 'templates/admin/products.php';
    }

    /**
     * Orders page
     */
    public function orders_page() {
        $user = wp_get_current_user();
        $orders = $this->get_artist_orders($user->ID);
        
        include MAPP_PLUGIN_DIR . 'templates/admin/orders.php';
    }

    /**
     * Analytics page
     */
    public function analytics_page() {
        $user = wp_get_current_user();
        $analytics_data = $this->get_artist_analytics($user->ID);
        
        include MAPP_PLUGIN_DIR . 'templates/admin/analytics.php';
    }

    /**
     * Profile settings page
     */
    public function profile_settings_page() {
        $user = wp_get_current_user();
        $profile_data = $this->get_artist_profile_data($user->ID);
        
        include MAPP_PLUGIN_DIR . 'templates/admin/profile-settings.php';
    }

    /**
     * Handle profile settings form submission
     */
    public function handle_profile_settings() {
        if (!isset($_POST['mapp_profile_nonce']) || !wp_verify_nonce($_POST['mapp_profile_nonce'], 'mapp_profile_settings')) {
            return;
        }

        $user_id = get_current_user_id();
        
        if (!current_user_can('edit_user', $user_id)) {
            return;
        }

        $fields = array(
            'artist_bio',
            'artist_instagram',
            'artist_twitter',
            'artist_linkedin',
            'artist_website',
            'artist_youtube',
            'artist_donation_description',
            'artist_donation_button_text',
            'artist_donation_url',
            'artist_commission_rate',
            'artist_payment_info',
            'artist_shipping_info',
            'artist_contact_email',
            'artist_phone',
            'artist_address',
            'artist_city',
            'artist_state',
            'artist_country',
            'artist_postal_code'
        );

        foreach ($fields as $field) {
            if (isset($_POST[$field])) {
                $value = sanitize_text_field($_POST[$field]);
                
                if (in_array($field, array('artist_bio', 'artist_donation_description'))) {
                    $value = wp_kses_post($_POST[$field]);
                } elseif (in_array($field, array('artist_instagram', 'artist_twitter', 'artist_linkedin', 'artist_website', 'artist_youtube', 'artist_donation_url'))) {
                    $value = esc_url_raw($_POST[$field]);
                } elseif ($field === 'artist_commission_rate') {
                    $value = floatval($_POST[$field]);
                }
                
                update_user_meta($user_id, $field, $value);
            }
        }

        // Handle avatar upload
        if (!empty($_FILES['artist_avatar']['name'])) {
            $this->handle_avatar_upload($user_id);
        }

        wp_redirect(add_query_arg('updated', 'true', admin_url('admin.php?page=artist-profile-settings')));
        exit;
    }

    /**
     * AJAX save profile
     */
    public function ajax_save_profile() {
        check_ajax_referer('mapp-admin-nonce', 'nonce');

        $user_id = get_current_user_id();
        
        if (!current_user_can('edit_user', $user_id)) {
            wp_send_json_error(__('Permission denied.', MAPP_TEXT_DOMAIN));
        }

        $fields = array(
            'artist_bio',
            'artist_instagram',
            'artist_twitter',
            'artist_linkedin',
            'artist_website',
            'artist_youtube',
            'artist_donation_description',
            'artist_donation_button_text',
            'artist_donation_url',
            'artist_commission_rate',
            'artist_payment_info',
            'artist_shipping_info',
            'artist_contact_email',
            'artist_phone',
            'artist_address',
            'artist_city',
            'artist_state',
            'artist_country',
            'artist_postal_code'
        );

        foreach ($fields as $field) {
            if (isset($_POST[$field])) {
                $value = sanitize_text_field($_POST[$field]);
                
                if (in_array($field, array('artist_bio', 'artist_donation_description'))) {
                    $value = wp_kses_post($_POST[$field]);
                } elseif (in_array($field, array('artist_instagram', 'artist_twitter', 'artist_linkedin', 'artist_website', 'artist_youtube', 'artist_donation_url'))) {
                    $value = esc_url_raw($_POST[$field]);
                } elseif ($field === 'artist_commission_rate') {
                    $value = floatval($_POST[$field]);
                }
                
                update_user_meta($user_id, $field, $value);
            }
        }

        wp_send_json_success(__('Profile updated successfully!', MAPP_TEXT_DOMAIN));
    }

    /**
     * AJAX upload avatar
     */
    public function ajax_upload_avatar() {
        check_ajax_referer('mapp-admin-nonce', 'nonce');

        $user_id = get_current_user_id();
        
        if (!current_user_can('edit_user', $user_id)) {
            wp_send_json_error(__('Permission denied.', MAPP_TEXT_DOMAIN));
        }

        if (empty($_FILES['avatar'])) {
            wp_send_json_error(__('No file uploaded.', MAPP_TEXT_DOMAIN));
        }

        $result = $this->handle_avatar_upload($user_id);
        
        if (is_wp_error($result)) {
            wp_send_json_error($result->get_error_message());
        }

        wp_send_json_success(array(
            'message' => __('Avatar uploaded successfully!', MAPP_TEXT_DOMAIN),
            'avatar_url' => $result
        ));
    }

    /**
     * Handle avatar upload
     */
    private function handle_avatar_upload($user_id) {
        require_once(ABSPATH . 'wp-admin/includes/image.php');
        require_once(ABSPATH . 'wp-admin/includes/file.php');
        require_once(ABSPATH . 'wp-admin/includes/media.php');

        $attachment_id = media_handle_upload('artist_avatar', 0);

        if (is_wp_error($attachment_id)) {
            return $attachment_id;
        }

        $avatar_url = wp_get_attachment_image_url($attachment_id, 'thumbnail');
        update_user_meta($user_id, 'artist_avatar', $attachment_id);

        return $avatar_url;
    }

    /**
     * Get artist profile data
     */
    private function get_artist_profile_data($user_id) {
        $data = array();
        
        $fields = array(
            'artist_bio',
            'artist_instagram',
            'artist_twitter',
            'artist_linkedin',
            'artist_website',
            'artist_youtube',
            'artist_donation_description',
            'artist_donation_button_text',
            'artist_donation_url',
            'artist_commission_rate',
            'artist_payment_info',
            'artist_shipping_info',
            'artist_contact_email',
            'artist_phone',
            'artist_address',
            'artist_city',
            'artist_state',
            'artist_country',
            'artist_postal_code'
        );

        foreach ($fields as $field) {
            $data[$field] = get_user_meta($user_id, $field, true);
        }

        $data['artist_avatar'] = get_user_meta($user_id, 'artist_avatar', true);
        $data['user_info'] = get_userdata($user_id);

        return $data;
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
    private function get_artist_recent_orders($user_id, $limit = 5) {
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

    /**
     * Get artist top products
     */
    private function get_artist_top_products($user_id, $limit = 5) {
        global $wpdb;
        
        $sql = $wpdb->prepare("
            SELECT product.ID, product.post_title, COUNT(*) as sales_count, SUM(oim_qty.meta_value) as total_quantity
            FROM {$wpdb->posts} product
            JOIN {$wpdb->prefix}woocommerce_order_itemmeta oim ON oim.meta_value = product.ID
            JOIN {$wpdb->prefix}woocommerce_order_items oi ON oi.order_item_id = oim.order_item_id
            JOIN {$wpdb->prefix}woocommerce_order_itemmeta oim_qty ON oi.order_item_id = oim_qty.order_item_id
            JOIN {$wpdb->posts} p ON p.ID = oi.order_id
            WHERE product.post_type = 'product'
            AND product.post_author = %d
            AND oim.meta_key = '_product_id'
            AND oim_qty.meta_key = '_qty'
            AND p.post_status IN ('wc-completed', 'wc-processing')
            GROUP BY product.ID
            ORDER BY total_quantity DESC
            LIMIT %d
        ", $user_id, $limit);
        
        return $wpdb->get_results($sql);
    }

    /**
     * Get artist products
     */
    private function get_artist_products($user_id) {
        $args = array(
            'post_type' => 'product',
            'post_status' => array('publish', 'draft', 'pending'),
            'author' => $user_id,
            'posts_per_page' => -1,
            'orderby' => 'date',
            'order' => 'DESC'
        );
        
        return new \WP_Query($args);
    }

    /**
     * Get artist orders
     */
    private function get_artist_orders($user_id) {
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
        ", $user_id);
        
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

    /**
     * Get artist analytics
     */
    private function get_artist_analytics($user_id) {
        $data = array();
        
        // Sales data for the last 12 months
        $data['monthly_sales'] = $this->get_monthly_sales_data($user_id);
        
        // Top selling products
        $data['top_products'] = $this->get_artist_top_products($user_id, 10);
        
        // Order status distribution
        $data['order_statuses'] = $this->get_order_status_distribution($user_id);
        
        // Revenue trends
        $data['revenue_trends'] = $this->get_revenue_trends($user_id);
        
        return $data;
    }

    /**
     * Get monthly sales data
     */
    private function get_monthly_sales_data($user_id) {
        global $wpdb;
        
        $sql = $wpdb->prepare("
            SELECT DATE_FORMAT(p.post_date, '%%Y-%%m') as month, SUM(meta_value) as total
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
            AND p.post_date >= DATE_SUB(NOW(), INTERVAL 12 MONTH)
            GROUP BY month
            ORDER BY month ASC
        ", $user_id);
        
        return $wpdb->get_results($sql);
    }

    /**
     * Get order status distribution
     */
    private function get_order_status_distribution($user_id) {
        global $wpdb;
        
        $sql = $wpdb->prepare("
            SELECT p.post_status, COUNT(DISTINCT p.ID) as count
            FROM {$wpdb->posts} p
            JOIN {$wpdb->prefix}woocommerce_order_items oi ON p.ID = oi.order_id
            JOIN {$wpdb->prefix}woocommerce_order_itemmeta oim ON oi.order_item_id = oim.order_item_id
            JOIN {$wpdb->posts} product ON oim.meta_value = product.ID
            WHERE p.post_type = 'shop_order'
            AND oi.order_item_type = 'line_item'
            AND oim.meta_key = '_product_id'
            AND product.post_author = %d
            GROUP BY p.post_status
        ", $user_id);
        
        return $wpdb->get_results($sql);
    }

    /**
     * Get revenue trends
     */
    private function get_revenue_trends($user_id) {
        global $wpdb;
        
        $sql = $wpdb->prepare("
            SELECT DATE_FORMAT(p.post_date, '%%Y-%%m-%%d') as date, SUM(meta_value) as revenue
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
            AND p.post_date >= DATE_SUB(NOW(), INTERVAL 30 DAY)
            GROUP BY date
            ORDER BY date ASC
        ", $user_id);
        
        return $wpdb->get_results($sql);
    }
} 