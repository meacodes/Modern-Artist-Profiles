<?php
/**
 * AJAX Handlers for Artist System
 * 
 * Handles all AJAX requests for the artist dashboard and frontend
 * 
 * @package ModernArtistProfilesPro
 * @copyright 2024 Meacodes.com
 */

namespace ModernArtistProfilesPro;

if (!defined('ABSPATH')) {
    exit;
}

class AjaxHandlers {
    
    public function __construct() {
        // Profile management
        add_action('wp_ajax_mapp_save_profile', array($this, 'save_profile'));
        add_action('wp_ajax_mapp_upload_avatar', array($this, 'upload_avatar'));
        
        // Product management
        add_action('wp_ajax_mapp_save_product_meta', array($this, 'save_product_meta'));
        add_action('wp_ajax_mapp_get_product_stats', array($this, 'get_product_stats'));
        
        // Order management
        add_action('wp_ajax_mapp_get_order_details', array($this, 'get_order_details'));
        add_action('wp_ajax_mapp_update_order_status', array($this, 'update_order_status'));
        add_action('wp_ajax_mapp_export_orders', array($this, 'export_orders'));
        
        // Analytics
        add_action('wp_ajax_mapp_get_sales_data', array($this, 'get_sales_data'));
        add_action('wp_ajax_mapp_get_product_performance', array($this, 'get_product_performance'));
        add_action('wp_ajax_mapp_get_revenue_chart_data', array($this, 'get_revenue_chart_data'));
        add_action('wp_ajax_mapp_export_analytics', array($this, 'export_analytics'));
        
        // Frontend
        add_action('wp_ajax_mapp_load_more', array($this, 'load_more'));
        add_action('wp_ajax_nopriv_mapp_load_more', array($this, 'load_more'));
        
        // Security
        add_action('wp_ajax_mapp_audit_log', array($this, 'audit_log'));
    }

    /**
     * Save profile settings
     */
    public function save_profile() {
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

        $updated_fields = array();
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
                $updated_fields[] = $field;
            }
        }

        // Log the action
        $this->log_action($user_id, 'profile_updated', array(
            'updated_fields' => $updated_fields
        ));

        wp_send_json_success(array(
            'message' => __('Profile updated successfully!', MAPP_TEXT_DOMAIN),
            'updated_fields' => $updated_fields
        ));
    }

    /**
     * Upload avatar
     */
    public function upload_avatar() {
        check_ajax_referer('mapp-admin-nonce', 'nonce');

        $user_id = get_current_user_id();
        
        if (!current_user_can('edit_user', $user_id)) {
            wp_send_json_error(__('Permission denied.', MAPP_TEXT_DOMAIN));
        }

        if (empty($_FILES['avatar'])) {
            wp_send_json_error(__('No file uploaded.', MAPP_TEXT_DOMAIN));
        }

        require_once(ABSPATH . 'wp-admin/includes/image.php');
        require_once(ABSPATH . 'wp-admin/includes/file.php');
        require_once(ABSPATH . 'wp-admin/includes/media.php');

        $attachment_id = media_handle_upload('avatar', 0);

        if (is_wp_error($attachment_id)) {
            wp_send_json_error($attachment_id->get_error_message());
        }

        $avatar_url = wp_get_attachment_image_url($attachment_id, 'thumbnail');
        update_user_meta($user_id, 'artist_avatar', $attachment_id);

        // Log the action
        $this->log_action($user_id, 'avatar_uploaded', array(
            'attachment_id' => $attachment_id
        ));

        wp_send_json_success(array(
            'message' => __('Avatar uploaded successfully!', MAPP_TEXT_DOMAIN),
            'avatar_url' => $avatar_url,
            'attachment_id' => $attachment_id
        ));
    }

    /**
     * Save product meta
     */
    public function save_product_meta() {
        check_ajax_referer('mapp-admin-nonce', 'nonce');

        $user_id = get_current_user_id();
        $product_id = isset($_POST['product_id']) ? intval($_POST['product_id']) : 0;
        
        if (!current_user_can('edit_post', $product_id)) {
            wp_send_json_error(__('Permission denied.', MAPP_TEXT_DOMAIN));
        }

        // Verify the product belongs to the artist
        $product = get_post($product_id);
        if (!$product || $product->post_author != $user_id) {
            wp_send_json_error(__('You can only edit your own products.', MAPP_TEXT_DOMAIN));
        }

        $fields = array(
            'artist_commission' => 'floatval',
            'production_time' => 'intval',
            'materials_used' => 'sanitize_textarea_field',
            'artist_notes' => 'sanitize_textarea_field'
        );

        $updated_fields = array();
        foreach ($fields as $field => $sanitize_function) {
            if (isset($_POST[$field])) {
                $value = $sanitize_function($_POST[$field]);
                update_post_meta($product_id, '_' . $field, $value);
                $updated_fields[] = $field;
            }
        }

        // Log the action
        $this->log_action($user_id, 'product_meta_updated', array(
            'product_id' => $product_id,
            'updated_fields' => $updated_fields
        ));

        wp_send_json_success(array(
            'message' => __('Product information updated successfully!', MAPP_TEXT_DOMAIN),
            'updated_fields' => $updated_fields
        ));
    }

    /**
     * Get product statistics
     */
    public function get_product_stats() {
        check_ajax_referer('mapp-admin-nonce', 'nonce');

        $user_id = get_current_user_id();
        
        if (!current_user_can('edit_products')) {
            wp_send_json_error(__('Permission denied.', MAPP_TEXT_DOMAIN));
        }

        $product_management = new ProductManagement();
        $stats = $product_management->get_artist_product_stats($user_id);

        wp_send_json_success($stats);
    }

    /**
     * Get order details
     */
    public function get_order_details() {
        check_ajax_referer('mapp-admin-nonce', 'nonce');

        $user_id = get_current_user_id();
        $order_id = isset($_POST['order_id']) ? intval($_POST['order_id']) : 0;
        
        if (!current_user_can('read_shop_orders')) {
            wp_send_json_error(__('Permission denied.', MAPP_TEXT_DOMAIN));
        }

        $order_management = new OrderManagement();
        $order_details = $order_management->get_artist_orders_enhanced($user_id, array(
            'limit' => 1,
            'search' => $order_id
        ));

        if (empty($order_details)) {
            wp_send_json_error(__('Order not found or you do not have permission to view it.', MAPP_TEXT_DOMAIN));
        }

        wp_send_json_success($order_details[0]);
    }

    /**
     * Update order status
     */
    public function update_order_status() {
        check_ajax_referer('mapp-admin-nonce', 'nonce');

        $user_id = get_current_user_id();
        $order_id = isset($_POST['order_id']) ? intval($_POST['order_id']) : 0;
        $status = isset($_POST['status']) ? sanitize_text_field($_POST['status']) : '';
        
        if (!current_user_can('edit_shop_orders')) {
            wp_send_json_error(__('Permission denied.', MAPP_TEXT_DOMAIN));
        }

        $order = wc_get_order($order_id);
        if (!$order) {
            wp_send_json_error(__('Order not found.', MAPP_TEXT_DOMAIN));
        }

        // Verify the order contains artist's products
        $has_artist_products = false;
        foreach ($order->get_items() as $item) {
            $product = wc_get_product($item->get_product_id());
            if ($product && $product->get_author() == $user_id) {
                $has_artist_products = true;
                break;
            }
        }

        if (!$has_artist_products) {
            wp_send_json_error(__('You can only update orders containing your products.', MAPP_TEXT_DOMAIN));
        }

        $order->update_status($status, __('Order status updated by artist.', MAPP_TEXT_DOMAIN));

        // Log the action
        $this->log_action($user_id, 'order_status_updated', array(
            'order_id' => $order_id,
            'new_status' => $status
        ));

        wp_send_json_success(__('Order status updated successfully.', MAPP_TEXT_DOMAIN));
    }

    /**
     * Export orders
     */
    public function export_orders() {
        check_ajax_referer('mapp-admin-nonce', 'nonce');

        $user_id = get_current_user_id();
        $format = isset($_POST['format']) ? sanitize_text_field($_POST['format']) : 'csv';
        
        if (!current_user_can('read_shop_orders')) {
            wp_send_json_error(__('Permission denied.', MAPP_TEXT_DOMAIN));
        }

        $order_management = new OrderManagement();
        $result = $order_management->export_artist_orders($user_id, $format);

        if ($result === false) {
            wp_send_json_error(__('Export failed.', MAPP_TEXT_DOMAIN));
        }

        // Log the action
        $this->log_action($user_id, 'orders_exported', array(
            'format' => $format
        ));

        wp_send_json_success(__('Orders exported successfully.', MAPP_TEXT_DOMAIN));
    }

    /**
     * Get sales data
     */
    public function get_sales_data() {
        check_ajax_referer('mapp-admin-nonce', 'nonce');

        $user_id = get_current_user_id();
        $period = isset($_POST['period']) ? sanitize_text_field($_POST['period']) : 'month';
        $custom_dates = isset($_POST['custom_dates']) ? $_POST['custom_dates'] : array();
        
        if (!current_user_can('read_shop_orders')) {
            wp_send_json_error(__('Permission denied.', MAPP_TEXT_DOMAIN));
        }

        $sales_analytics = new SalesAnalytics();
        $analytics = $sales_analytics->get_artist_analytics($user_id, $period, $custom_dates);

        wp_send_json_success($analytics);
    }

    /**
     * Get product performance
     */
    public function get_product_performance() {
        check_ajax_referer('mapp-admin-nonce', 'nonce');

        $user_id = get_current_user_id();
        $period = isset($_POST['period']) ? sanitize_text_field($_POST['period']) : 'month';
        $custom_dates = isset($_POST['custom_dates']) ? $_POST['custom_dates'] : array();
        
        if (!current_user_can('read_shop_orders')) {
            wp_send_json_error(__('Permission denied.', MAPP_TEXT_DOMAIN));
        }

        $sales_analytics = new SalesAnalytics();
        $performance = $sales_analytics->get_artist_analytics($user_id, $period, $custom_dates);

        wp_send_json_success($performance['product_performance']);
    }

    /**
     * Get revenue chart data
     */
    public function get_revenue_chart_data() {
        check_ajax_referer('mapp-admin-nonce', 'nonce');

        $user_id = get_current_user_id();
        $period = isset($_POST['period']) ? sanitize_text_field($_POST['period']) : 'month';
        $custom_dates = isset($_POST['custom_dates']) ? $_POST['custom_dates'] : array();
        
        if (!current_user_can('read_shop_orders')) {
            wp_send_json_error(__('Permission denied.', MAPP_TEXT_DOMAIN));
        }

        $sales_analytics = new SalesAnalytics();
        $analytics = $sales_analytics->get_artist_analytics($user_id, $period, $custom_dates);

        wp_send_json_success($analytics['revenue_trends']);
    }

    /**
     * Export analytics
     */
    public function export_analytics() {
        check_ajax_referer('mapp-admin-nonce', 'nonce');

        $user_id = get_current_user_id();
        $period = isset($_POST['period']) ? sanitize_text_field($_POST['period']) : 'month';
        $custom_dates = isset($_POST['custom_dates']) ? $_POST['custom_dates'] : array();
        $format = isset($_POST['format']) ? sanitize_text_field($_POST['format']) : 'csv';
        
        if (!current_user_can('read_shop_orders')) {
            wp_send_json_error(__('Permission denied.', MAPP_TEXT_DOMAIN));
        }

        $sales_analytics = new SalesAnalytics();
        $analytics = $sales_analytics->get_artist_analytics($user_id, $period, $custom_dates);

        if ($format === 'csv') {
            $sales_analytics->export_analytics_to_csv($analytics, $period);
        } else {
            // Log the action
            $this->log_action($user_id, 'analytics_exported', array(
                'period' => $period,
                'format' => $format
            ));

            wp_send_json_success($analytics);
        }
    }

    /**
     * Load more content (frontend)
     */
    public function load_more() {
        check_ajax_referer('mapp-ajax-nonce', 'nonce');

        $type = isset($_POST['type']) ? sanitize_text_field($_POST['type']) : '';
        $artist_id = isset($_POST['artist_id']) ? intval($_POST['artist_id']) : 0;
        $page = isset($_POST['page']) ? intval($_POST['page']) : 1;

        if (!$artist_id || !in_array($type, array('products', 'posts'))) {
            wp_send_json_error('Invalid request');
        }

        $shortcodes = new Shortcodes();
        $html = '';
        
        if ($type === 'products') {
            $html = $shortcodes->load_more_products($artist_id, $page);
        } else {
            $html = $shortcodes->load_more_posts($artist_id, $page);
        }

        wp_send_json_success(array(
            'html' => $html,
            'has_more' => $shortcodes->has_more_items($type, $artist_id, $page)
        ));
    }

    /**
     * Audit log
     */
    public function audit_log() {
        check_ajax_referer('mapp-admin-nonce', 'nonce');

        $user_id = get_current_user_id();
        $action = isset($_POST['action_type']) ? sanitize_text_field($_POST['action_type']) : '';
        $details = isset($_POST['details']) ? $_POST['details'] : array();
        
        if (!current_user_can('read')) {
            wp_send_json_error(__('Permission denied.', MAPP_TEXT_DOMAIN));
        }

        $security = new Security();
        $security->log_security_event($user_id, $action, $details);

        wp_send_json_success(__('Action logged successfully.', MAPP_TEXT_DOMAIN));
    }

    /**
     * Log action for audit trail
     */
    private function log_action($user_id, $action, $details = array()) {
        $security = new Security();
        $security->log_security_event($user_id, $action, $details);
    }

    /**
     * Validate and sanitize input data
     */
    private function validate_input($data, $rules) {
        $validated = array();
        
        foreach ($rules as $field => $rule) {
            if (isset($data[$field])) {
                switch ($rule) {
                    case 'int':
                        $validated[$field] = intval($data[$field]);
                        break;
                    case 'float':
                        $validated[$field] = floatval($data[$field]);
                        break;
                    case 'url':
                        $validated[$field] = esc_url_raw($data[$field]);
                        break;
                    case 'email':
                        $validated[$field] = sanitize_email($data[$field]);
                        break;
                    case 'text':
                        $validated[$field] = sanitize_text_field($data[$field]);
                        break;
                    case 'textarea':
                        $validated[$field] = sanitize_textarea_field($data[$field]);
                        break;
                    case 'html':
                        $validated[$field] = wp_kses_post($data[$field]);
                        break;
                    default:
                        $validated[$field] = sanitize_text_field($data[$field]);
                        break;
                }
            }
        }
        
        return $validated;
    }

    /**
     * Check if user has permission for specific action
     */
    private function check_permission($action, $user_id = null) {
        if (!$user_id) {
            $user_id = get_current_user_id();
        }

        $permissions = array(
            'edit_profile' => 'edit_user',
            'upload_avatar' => 'upload_files',
            'edit_products' => 'edit_products',
            'view_orders' => 'read_shop_orders',
            'edit_orders' => 'edit_shop_orders',
            'view_analytics' => 'read_shop_orders',
            'export_data' => 'read_shop_orders'
        );

        if (isset($permissions[$action])) {
            return current_user_can($permissions[$action], $user_id);
        }

        return false;
    }
} 