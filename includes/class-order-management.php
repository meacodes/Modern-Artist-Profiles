<?php
/**
 * Order Management for Artists
 * 
 * Handles order viewing and management for artists
 * 
 * @package ModernArtistProfilesPro
 * @copyright 2024 Meacodes.com
 */

namespace ModernArtistProfilesPro;

if (!defined('ABSPATH')) {
    exit;
}

class OrderManagement {
    
    public function __construct() {
        add_action('admin_menu', array($this, 'add_order_menu_pages'));
        add_action('wp_ajax_mapp_get_order_details', array($this, 'ajax_get_order_details'));
        add_action('wp_ajax_mapp_update_order_status', array($this, 'ajax_update_order_status'));
        add_filter('woocommerce_admin_order_actions', array($this, 'customize_order_actions'), 10, 2);
    }

    /**
     * Add order menu pages
     */
    public function add_order_menu_pages() {
        $user = wp_get_current_user();
        
        if (in_array('artist', (array) $user->roles)) {
            // Orders page is already added by ArtistDashboard class
            // This is for additional order-related functionality
        }
    }

    /**
     * Get artist orders with enhanced data
     */
    public function get_artist_orders_enhanced($user_id, $args = array()) {
        global $wpdb;
        
        $default_args = array(
            'limit' => 20,
            'offset' => 0,
            'status' => array(),
            'date_from' => '',
            'date_to' => '',
            'search' => ''
        );
        
        $args = wp_parse_args($args, $default_args);
        
        // Build the base query
        $sql = "
            SELECT DISTINCT p.ID as order_id, p.post_date, p.post_status
            FROM {$wpdb->posts} p
            JOIN {$wpdb->prefix}woocommerce_order_items oi ON p.ID = oi.order_id
            JOIN {$wpdb->prefix}woocommerce_order_itemmeta oim ON oi.order_item_id = oim.order_item_id
            JOIN {$wpdb->posts} product ON oim.meta_value = product.ID
            WHERE p.post_type = 'shop_order'
            AND oi.order_item_type = 'line_item'
            AND oim.meta_key = '_product_id'
            AND product.post_author = %d
        ";
        
        $sql_args = array($user_id);
        
        // Add status filter
        if (!empty($args['status'])) {
            $status_placeholders = array_fill(0, count($args['status']), '%s');
            $sql .= " AND p.post_status IN (" . implode(',', $status_placeholders) . ")";
            $sql_args = array_merge($sql_args, $args['status']);
        }
        
        // Add date filters
        if (!empty($args['date_from'])) {
            $sql .= " AND p.post_date >= %s";
            $sql_args[] = $args['date_from'] . ' 00:00:00';
        }
        
        if (!empty($args['date_to'])) {
            $sql .= " AND p.post_date <= %s";
            $sql_args[] = $args['date_to'] . ' 23:59:59';
        }
        
        // Add search filter
        if (!empty($args['search'])) {
            $sql .= " AND (p.ID LIKE %s OR p.post_title LIKE %s)";
            $search_term = '%' . $wpdb->esc_like($args['search']) . '%';
            $sql_args[] = $search_term;
            $sql_args[] = $search_term;
        }
        
        $sql .= " ORDER BY p.post_date DESC LIMIT %d OFFSET %d";
        $sql_args[] = $args['limit'];
        $sql_args[] = $args['offset'];
        
        $order_ids = $wpdb->get_col($wpdb->prepare($sql, $sql_args));
        
        $enhanced_orders = array();
        
        foreach ($order_ids as $order_id) {
            $order = wc_get_order($order_id);
            if ($order) {
                $enhanced_orders[] = $this->enhance_order_data($order, $user_id);
            }
        }
        
        return $enhanced_orders;
    }

    /**
     * Enhance order data with artist-specific information
     */
    private function enhance_order_data($order, $user_id) {
        $order_items = $order->get_items();
        $artist_items = array();
        $artist_total = 0;
        $artist_commission = 0;
        
        foreach ($order_items as $item) {
            $product_id = $item->get_product_id();
            $product = wc_get_product($product_id);
            
            if ($product && $product->get_author() == $user_id) {
                $commission_rate = get_post_meta($product_id, '_artist_commission', true);
                $item_total = $item->get_total();
                $item_commission = $commission_rate ? ($item_total * $commission_rate / 100) : 0;
                
                $artist_items[] = array(
                    'product_id' => $product_id,
                    'product_name' => $item->get_name(),
                    'quantity' => $item->get_quantity(),
                    'total' => $item_total,
                    'commission_rate' => $commission_rate,
                    'commission_amount' => $item_commission,
                    'product_url' => get_edit_post_link($product_id)
                );
                
                $artist_total += $item_total;
                $artist_commission += $item_commission;
            }
        }
        
        return array(
            'order_id' => $order->get_id(),
            'order_number' => $order->get_order_number(),
            'order_date' => $order->get_date_created(),
            'order_status' => $order->get_status(),
            'order_total' => $order->get_total(),
            'artist_total' => $artist_total,
            'artist_commission' => $artist_commission,
            'artist_items' => $artist_items,
            'customer_name' => $order->get_formatted_billing_full_name(),
            'customer_email' => $order->get_billing_email(),
            'billing_address' => $order->get_formatted_billing_address(),
            'shipping_address' => $order->get_formatted_shipping_address(),
            'payment_method' => $order->get_payment_method_title(),
            'order_notes' => $this->get_order_notes($order->get_id()),
            'view_url' => admin_url('admin.php?page=artist-orders&order_id=' . $order->get_id())
        );
    }

    /**
     * Get order notes
     */
    private function get_order_notes($order_id) {
        $notes = wc_get_order_notes(array(
            'order_id' => $order_id,
            'limit' => 10
        ));
        
        $formatted_notes = array();
        foreach ($notes as $note) {
            $formatted_notes[] = array(
                'content' => $note->content,
                'date' => $note->date_created,
                'type' => $note->type,
                'is_customer_note' => $note->is_customer_note
            );
        }
        
        return $formatted_notes;
    }

    /**
     * Get artist order statistics
     */
    public function get_artist_order_stats($user_id, $period = 'month') {
        global $wpdb;
        
        $date_filter = '';
        $sql_args = array($user_id);
        
        switch ($period) {
            case 'week':
                $date_filter = " AND p.post_date >= DATE_SUB(NOW(), INTERVAL 1 WEEK)";
                break;
            case 'month':
                $date_filter = " AND p.post_date >= DATE_SUB(NOW(), INTERVAL 1 MONTH)";
                break;
            case 'quarter':
                $date_filter = " AND p.post_date >= DATE_SUB(NOW(), INTERVAL 3 MONTH)";
                break;
            case 'year':
                $date_filter = " AND p.post_date >= DATE_SUB(NOW(), INTERVAL 1 YEAR)";
                break;
        }
        
        // Total orders
        $sql = "
            SELECT COUNT(DISTINCT p.ID) as total_orders
            FROM {$wpdb->posts} p
            JOIN {$wpdb->prefix}woocommerce_order_items oi ON p.ID = oi.order_id
            JOIN {$wpdb->prefix}woocommerce_order_itemmeta oim ON oi.order_item_id = oim.order_item_id
            JOIN {$wpdb->posts} product ON oim.meta_value = product.ID
            WHERE p.post_type = 'shop_order'
            AND p.post_status IN ('wc-completed', 'wc-processing')
            AND oi.order_item_type = 'line_item'
            AND oim.meta_key = '_product_id'
            AND product.post_author = %d
            {$date_filter}
        ";
        
        $total_orders = $wpdb->get_var($wpdb->prepare($sql, $sql_args));
        
        // Total revenue
        $sql = "
            SELECT SUM(oim_total.meta_value) as total_revenue
            FROM {$wpdb->posts} p
            JOIN {$wpdb->prefix}woocommerce_order_items oi ON p.ID = oi.order_id
            JOIN {$wpdb->prefix}woocommerce_order_itemmeta oim ON oi.order_item_id = oim.order_item_id
            JOIN {$wpdb->prefix}woocommerce_order_itemmeta oim_total ON oi.order_item_id = oim_total.order_item_id
            JOIN {$wpdb->posts} product ON oim.meta_value = product.ID
            WHERE p.post_type = 'shop_order'
            AND p.post_status IN ('wc-completed', 'wc-processing')
            AND oi.order_item_type = 'line_item'
            AND oim.meta_key = '_product_id'
            AND oim_total.meta_key = '_line_total'
            AND product.post_author = %d
            {$date_filter}
        ";
        
        $total_revenue = $wpdb->get_var($wpdb->prepare($sql, $sql_args));
        
        // Total commission
        $sql = "
            SELECT SUM(oim_total.meta_value * COALESCE(commission.meta_value, 0) / 100) as total_commission
            FROM {$wpdb->posts} p
            JOIN {$wpdb->prefix}woocommerce_order_items oi ON p.ID = oi.order_id
            JOIN {$wpdb->prefix}woocommerce_order_itemmeta oim ON oi.order_item_id = oim.order_item_id
            JOIN {$wpdb->prefix}woocommerce_order_itemmeta oim_total ON oi.order_item_id = oim_total.order_item_id
            JOIN {$wpdb->posts} product ON oim.meta_value = product.ID
            LEFT JOIN {$wpdb->postmeta} commission ON product.ID = commission.post_id AND commission.meta_key = '_artist_commission'
            WHERE p.post_type = 'shop_order'
            AND p.post_status IN ('wc-completed', 'wc-processing')
            AND oi.order_item_type = 'line_item'
            AND oim.meta_key = '_product_id'
            AND oim_total.meta_key = '_line_total'
            AND product.post_author = %d
            {$date_filter}
        ";
        
        $total_commission = $wpdb->get_var($wpdb->prepare($sql, $sql_args));
        
        // Average order value
        $avg_order_value = $total_orders > 0 ? $total_revenue / $total_orders : 0;
        
        // Orders by status
        $sql = "
            SELECT p.post_status, COUNT(DISTINCT p.ID) as count
            FROM {$wpdb->posts} p
            JOIN {$wpdb->prefix}woocommerce_order_items oi ON p.ID = oi.order_id
            JOIN {$wpdb->prefix}woocommerce_order_itemmeta oim ON oi.order_item_id = oim.order_item_id
            JOIN {$wpdb->posts} product ON oim.meta_value = product.ID
            WHERE p.post_type = 'shop_order'
            AND oi.order_item_type = 'line_item'
            AND oim.meta_key = '_product_id'
            AND product.post_author = %d
            {$date_filter}
            GROUP BY p.post_status
        ";
        
        $orders_by_status = $wpdb->get_results($wpdb->prepare($sql, $sql_args));
        
        return array(
            'total_orders' => (int) $total_orders,
            'total_revenue' => (float) $total_revenue,
            'total_commission' => (float) $total_commission,
            'avg_order_value' => (float) $avg_order_value,
            'orders_by_status' => $orders_by_status,
            'period' => $period
        );
    }

    /**
     * AJAX get order details
     */
    public function ajax_get_order_details() {
        check_ajax_referer('mapp-admin-nonce', 'nonce');
        
        $user_id = get_current_user_id();
        $order_id = isset($_POST['order_id']) ? intval($_POST['order_id']) : 0;
        
        if (!$order_id || !current_user_can('read_shop_orders')) {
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
            wp_send_json_error(__('You can only view orders containing your products.', MAPP_TEXT_DOMAIN));
        }
        
        $enhanced_order = $this->enhance_order_data($order, $user_id);
        
        wp_send_json_success($enhanced_order);
    }

    /**
     * AJAX update order status
     */
    public function ajax_update_order_status() {
        check_ajax_referer('mapp-admin-nonce', 'nonce');
        
        $user_id = get_current_user_id();
        $order_id = isset($_POST['order_id']) ? intval($_POST['order_id']) : 0;
        $status = isset($_POST['status']) ? sanitize_text_field($_POST['status']) : '';
        
        if (!$order_id || !current_user_can('edit_shop_orders')) {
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
        
        // Update order status
        $order->update_status($status, __('Order status updated by artist.', MAPP_TEXT_DOMAIN));
        
        wp_send_json_success(__('Order status updated successfully.', MAPP_TEXT_DOMAIN));
    }

    /**
     * Customize order actions for artists
     */
    public function customize_order_actions($actions, $order) {
        $user = wp_get_current_user();
        
        if (in_array('artist', (array) $user->roles)) {
            // Remove actions that artists shouldn't have
            unset($actions['invoice']);
            unset($actions['duplicate']);
            unset($actions['delete']);
            
            // Add custom actions
            $actions['view_details'] = array(
                'url' => admin_url('admin.php?page=artist-orders&order_id=' . $order->get_id()),
                'name' => __('View Details', MAPP_TEXT_DOMAIN),
                'action' => 'view_details'
            );
        }
        
        return $actions;
    }

    /**
     * Get order status options
     */
    public function get_order_status_options() {
        $statuses = wc_get_order_statuses();
        $options = array();
        
        foreach ($statuses as $status => $label) {
            $options[$status] = $label;
        }
        
        return $options;
    }

    /**
     * Get order filters
     */
    public function get_order_filters() {
        return array(
            'status' => $this->get_order_status_options(),
            'date_ranges' => array(
                'today' => __('Today', MAPP_TEXT_DOMAIN),
                'yesterday' => __('Yesterday', MAPP_TEXT_DOMAIN),
                'week' => __('This Week', MAPP_TEXT_DOMAIN),
                'month' => __('This Month', MAPP_TEXT_DOMAIN),
                'quarter' => __('This Quarter', MAPP_TEXT_DOMAIN),
                'year' => __('This Year', MAPP_TEXT_DOMAIN),
                'custom' => __('Custom Range', MAPP_TEXT_DOMAIN)
            )
        );
    }

    /**
     * Export artist orders
     */
    public function export_artist_orders($user_id, $format = 'csv') {
        $orders = $this->get_artist_orders_enhanced($user_id, array('limit' => -1));
        
        if ($format === 'csv') {
            return $this->export_orders_to_csv($orders);
        } elseif ($format === 'json') {
            return json_encode($orders);
        }
        
        return false;
    }

    /**
     * Export orders to CSV
     */
    private function export_orders_to_csv($orders) {
        $filename = 'artist-orders-' . date('Y-m-d-H-i-s') . '.csv';
        
        header('Content-Type: text/csv');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        
        $output = fopen('php://output', 'w');
        
        // CSV headers
        fputcsv($output, array(
            'Order ID',
            'Order Number',
            'Order Date',
            'Order Status',
            'Customer Name',
            'Customer Email',
            'Artist Total',
            'Artist Commission',
            'Payment Method',
            'Billing Address',
            'Shipping Address'
        ));
        
        // CSV data
        foreach ($orders as $order) {
            fputcsv($output, array(
                $order['order_id'],
                $order['order_number'],
                $order['order_date']->date('Y-m-d H:i:s'),
                $order['order_status'],
                $order['customer_name'],
                $order['customer_email'],
                $order['artist_total'],
                $order['artist_commission'],
                $order['payment_method'],
                $order['billing_address'],
                $order['shipping_address']
            ));
        }
        
        fclose($output);
        exit;
    }
} 