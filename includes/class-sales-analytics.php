<?php
/**
 * Sales Analytics for Artists
 * 
 * Handles sales reports, analytics, and performance tracking for artists
 * 
 * @package ModernArtistProfilesPro
 * @copyright 2024 Meacodes.com
 */

namespace ModernArtistProfilesPro;

if (!defined('ABSPATH')) {
    exit;
}

class SalesAnalytics {
    
    public function __construct() {
        add_action('wp_ajax_mapp_get_sales_data', array($this, 'ajax_get_sales_data'));
        add_action('wp_ajax_mapp_get_product_performance', array($this, 'ajax_get_product_performance'));
        add_action('wp_ajax_mapp_get_revenue_chart_data', array($this, 'ajax_get_revenue_chart_data'));
        add_action('wp_ajax_mapp_export_analytics', array($this, 'ajax_export_analytics'));
    }

    /**
     * Get comprehensive sales analytics for artist
     */
    public function get_artist_analytics($user_id, $period = 'month', $custom_dates = array()) {
        $analytics = array();
        
        // Basic stats
        $analytics['basic_stats'] = $this->get_basic_stats($user_id, $period, $custom_dates);
        
        // Revenue trends
        $analytics['revenue_trends'] = $this->get_revenue_trends($user_id, $period, $custom_dates);
        
        // Product performance
        $analytics['product_performance'] = $this->get_product_performance($user_id, $period, $custom_dates);
        
        // Sales by status
        $analytics['sales_by_status'] = $this->get_sales_by_status($user_id, $period, $custom_dates);
        
        // Customer insights
        $analytics['customer_insights'] = $this->get_customer_insights($user_id, $period, $custom_dates);
        
        // Commission analysis
        $analytics['commission_analysis'] = $this->get_commission_analysis($user_id, $period, $custom_dates);
        
        return $analytics;
    }

    /**
     * Get basic sales statistics
     */
    private function get_basic_stats($user_id, $period, $custom_dates) {
        global $wpdb;
        
        $date_filter = $this->get_date_filter($period, $custom_dates);
        
        // Total sales
        $sql = "
            SELECT 
                COUNT(DISTINCT p.ID) as total_orders,
                SUM(oim_total.meta_value) as total_revenue,
                SUM(oim_qty.meta_value) as total_quantity,
                AVG(oim_total.meta_value) as avg_order_value
            FROM {$wpdb->posts} p
            JOIN {$wpdb->prefix}woocommerce_order_items oi ON p.ID = oi.order_id
            JOIN {$wpdb->prefix}woocommerce_order_itemmeta oim ON oi.order_item_id = oim.order_item_id
            JOIN {$wpdb->prefix}woocommerce_order_itemmeta oim_total ON oi.order_item_id = oim_total.order_item_id
            JOIN {$wpdb->prefix}woocommerce_order_itemmeta oim_qty ON oi.order_item_id = oim_qty.order_item_id
            JOIN {$wpdb->posts} product ON oim.meta_value = product.ID
            WHERE p.post_type = 'shop_order'
            AND p.post_status IN ('wc-completed', 'wc-processing')
            AND oi.order_item_type = 'line_item'
            AND oim.meta_key = '_product_id'
            AND oim_total.meta_key = '_line_total'
            AND oim_qty.meta_key = '_qty'
            AND product.post_author = %d
            {$date_filter}
        ";
        
        $stats = $wpdb->get_row($wpdb->prepare($sql, $user_id));
        
        // Previous period comparison
        $prev_period_stats = $this->get_previous_period_stats($user_id, $period, $custom_dates);
        
        return array(
            'total_orders' => (int) $stats->total_orders,
            'total_revenue' => (float) $stats->total_revenue,
            'total_quantity' => (int) $stats->total_quantity,
            'avg_order_value' => (float) $stats->avg_order_value,
            'growth_orders' => $this->calculate_growth($stats->total_orders, $prev_period_stats['total_orders']),
            'growth_revenue' => $this->calculate_growth($stats->total_revenue, $prev_period_stats['total_revenue']),
            'growth_quantity' => $this->calculate_growth($stats->total_quantity, $prev_period_stats['total_quantity'])
        );
    }

    /**
     * Get revenue trends data
     */
    private function get_revenue_trends($user_id, $period, $custom_dates) {
        global $wpdb;
        
        $date_filter = $this->get_date_filter($period, $custom_dates);
        $group_by = $this->get_group_by_clause($period);
        
        $sql = "
            SELECT 
                {$group_by} as period,
                SUM(oim_total.meta_value) as revenue,
                COUNT(DISTINCT p.ID) as orders,
                SUM(oim_qty.meta_value) as quantity
            FROM {$wpdb->posts} p
            JOIN {$wpdb->prefix}woocommerce_order_items oi ON p.ID = oi.order_id
            JOIN {$wpdb->prefix}woocommerce_order_itemmeta oim ON oi.order_item_id = oim.order_item_id
            JOIN {$wpdb->prefix}woocommerce_order_itemmeta oim_total ON oi.order_item_id = oim_total.order_item_id
            JOIN {$wpdb->prefix}woocommerce_order_itemmeta oim_qty ON oi.order_item_id = oim_qty.order_item_id
            JOIN {$wpdb->posts} product ON oim.meta_value = product.ID
            WHERE p.post_type = 'shop_order'
            AND p.post_status IN ('wc-completed', 'wc-processing')
            AND oi.order_item_type = 'line_item'
            AND oim.meta_key = '_product_id'
            AND oim_total.meta_key = '_line_total'
            AND oim_qty.meta_key = '_qty'
            AND product.post_author = %d
            {$date_filter}
            GROUP BY period
            ORDER BY period ASC
        ";
        
        return $wpdb->get_results($wpdb->prepare($sql, $user_id));
    }

    /**
     * Get product performance data
     */
    private function get_product_performance($user_id, $period, $custom_dates) {
        global $wpdb;
        
        $date_filter = $this->get_date_filter($period, $custom_dates);
        
        $sql = "
            SELECT 
                product.ID as product_id,
                product.post_title as product_name,
                SUM(oim_qty.meta_value) as total_quantity,
                SUM(oim_total.meta_value) as total_revenue,
                COUNT(DISTINCT p.ID) as order_count,
                AVG(oim_total.meta_value) as avg_price,
                COALESCE(commission.meta_value, 0) as commission_rate
            FROM {$wpdb->posts} p
            JOIN {$wpdb->prefix}woocommerce_order_items oi ON p.ID = oi.order_id
            JOIN {$wpdb->prefix}woocommerce_order_itemmeta oim ON oi.order_item_id = oim.order_item_id
            JOIN {$wpdb->prefix}woocommerce_order_itemmeta oim_total ON oi.order_item_id = oim_total.order_item_id
            JOIN {$wpdb->prefix}woocommerce_order_itemmeta oim_qty ON oi.order_item_id = oim_qty.order_item_id
            JOIN {$wpdb->posts} product ON oim.meta_value = product.ID
            LEFT JOIN {$wpdb->postmeta} commission ON product.ID = commission.post_id AND commission.meta_key = '_artist_commission'
            WHERE p.post_type = 'shop_order'
            AND p.post_status IN ('wc-completed', 'wc-processing')
            AND oi.order_item_type = 'line_item'
            AND oim.meta_key = '_product_id'
            AND oim_total.meta_key = '_line_total'
            AND oim_qty.meta_key = '_qty'
            AND product.post_author = %d
            {$date_filter}
            GROUP BY product.ID
            ORDER BY total_revenue DESC
            LIMIT 20
        ";
        
        return $wpdb->get_results($wpdb->prepare($sql, $user_id));
    }

    /**
     * Get sales by status
     */
    private function get_sales_by_status($user_id, $period, $custom_dates) {
        global $wpdb;
        
        $date_filter = $this->get_date_filter($period, $custom_dates);
        
        $sql = "
            SELECT 
                p.post_status,
                COUNT(DISTINCT p.ID) as order_count,
                SUM(oim_total.meta_value) as total_revenue
            FROM {$wpdb->posts} p
            JOIN {$wpdb->prefix}woocommerce_order_items oi ON p.ID = oi.order_id
            JOIN {$wpdb->prefix}woocommerce_order_itemmeta oim ON oi.order_item_id = oim.order_item_id
            JOIN {$wpdb->prefix}woocommerce_order_itemmeta oim_total ON oi.order_item_id = oim_total.order_item_id
            JOIN {$wpdb->posts} product ON oim.meta_value = product.ID
            WHERE p.post_type = 'shop_order'
            AND oi.order_item_type = 'line_item'
            AND oim.meta_key = '_product_id'
            AND oim_total.meta_key = '_line_total'
            AND product.post_author = %d
            {$date_filter}
            GROUP BY p.post_status
            ORDER BY total_revenue DESC
        ";
        
        return $wpdb->get_results($wpdb->prepare($sql, $user_id));
    }

    /**
     * Get customer insights
     */
    private function get_customer_insights($user_id, $period, $custom_dates) {
        global $wpdb;
        
        $date_filter = $this->get_date_filter($period, $custom_dates);
        
        // Top customers
        $sql = "
            SELECT 
                p.ID as customer_id,
                MAX(p.post_title) as customer_name,
                MAX(p.post_excerpt) as customer_email,
                COUNT(DISTINCT p.ID) as order_count,
                SUM(oim_total.meta_value) as total_spent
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
            GROUP BY p.ID
            ORDER BY total_spent DESC
            LIMIT 10
        ";
        
        $top_customers = $wpdb->get_results($wpdb->prepare($sql, $user_id));
        
        // Customer count
        $sql = "
            SELECT COUNT(DISTINCT p.ID) as unique_customers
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
        
        $unique_customers = $wpdb->get_var($wpdb->prepare($sql, $user_id));
        
        return array(
            'top_customers' => $top_customers,
            'unique_customers' => (int) $unique_customers
        );
    }

    /**
     * Get commission analysis
     */
    private function get_commission_analysis($user_id, $period, $custom_dates) {
        global $wpdb;
        
        $date_filter = $this->get_date_filter($period, $custom_dates);
        
        $sql = "
            SELECT 
                SUM(oim_total.meta_value * COALESCE(commission.meta_value, 0) / 100) as total_commission,
                AVG(COALESCE(commission.meta_value, 0)) as avg_commission_rate,
                SUM(oim_total.meta_value) as total_revenue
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
        
        $commission_data = $wpdb->get_row($wpdb->prepare($sql, $user_id));
        
        return array(
            'total_commission' => (float) $commission_data->total_commission,
            'avg_commission_rate' => (float) $commission_data->avg_commission_rate,
            'total_revenue' => (float) $commission_data->total_revenue,
            'commission_percentage' => $commission_data->total_revenue > 0 ? 
                ($commission_data->total_commission / $commission_data->total_revenue) * 100 : 0
        );
    }

    /**
     * Get date filter clause
     */
    private function get_date_filter($period, $custom_dates) {
        $date_filter = '';
        
        switch ($period) {
            case 'today':
                $date_filter = " AND DATE(p.post_date) = CURDATE()";
                break;
            case 'yesterday':
                $date_filter = " AND DATE(p.post_date) = DATE_SUB(CURDATE(), INTERVAL 1 DAY)";
                break;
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
            case 'custom':
                if (!empty($custom_dates['from']) && !empty($custom_dates['to'])) {
                    $date_filter = " AND p.post_date BETWEEN '{$custom_dates['from']} 00:00:00' AND '{$custom_dates['to']} 23:59:59'";
                }
                break;
        }
        
        return $date_filter;
    }

    /**
     * Get group by clause for different periods
     */
    private function get_group_by_clause($period) {
        switch ($period) {
            case 'today':
            case 'yesterday':
                return "DATE_FORMAT(p.post_date, '%H:00')";
            case 'week':
                return "DATE(p.post_date)";
            case 'month':
                return "DATE(p.post_date)";
            case 'quarter':
                return "DATE_FORMAT(p.post_date, '%Y-%m')";
            case 'year':
                return "DATE_FORMAT(p.post_date, '%Y-%m')";
            default:
                return "DATE(p.post_date)";
        }
    }

    /**
     * Get previous period stats for comparison
     */
    private function get_previous_period_stats($user_id, $period, $custom_dates) {
        global $wpdb;
        
        $prev_date_filter = '';
        
        switch ($period) {
            case 'today':
                $prev_date_filter = " AND DATE(p.post_date) = DATE_SUB(CURDATE(), INTERVAL 1 DAY)";
                break;
            case 'yesterday':
                $prev_date_filter = " AND DATE(p.post_date) = DATE_SUB(CURDATE(), INTERVAL 2 DAY)";
                break;
            case 'week':
                $prev_date_filter = " AND p.post_date BETWEEN DATE_SUB(NOW(), INTERVAL 2 WEEK) AND DATE_SUB(NOW(), INTERVAL 1 WEEK)";
                break;
            case 'month':
                $prev_date_filter = " AND p.post_date BETWEEN DATE_SUB(NOW(), INTERVAL 2 MONTH) AND DATE_SUB(NOW(), INTERVAL 1 MONTH)";
                break;
            case 'quarter':
                $prev_date_filter = " AND p.post_date BETWEEN DATE_SUB(NOW(), INTERVAL 6 MONTH) AND DATE_SUB(NOW(), INTERVAL 3 MONTH)";
                break;
            case 'year':
                $prev_date_filter = " AND p.post_date BETWEEN DATE_SUB(NOW(), INTERVAL 2 YEAR) AND DATE_SUB(NOW(), INTERVAL 1 YEAR)";
                break;
        }
        
        $sql = "
            SELECT 
                COUNT(DISTINCT p.ID) as total_orders,
                SUM(oim_total.meta_value) as total_revenue,
                SUM(oim_qty.meta_value) as total_quantity
            FROM {$wpdb->posts} p
            JOIN {$wpdb->prefix}woocommerce_order_items oi ON p.ID = oi.order_id
            JOIN {$wpdb->prefix}woocommerce_order_itemmeta oim ON oi.order_item_id = oim.order_item_id
            JOIN {$wpdb->prefix}woocommerce_order_itemmeta oim_total ON oi.order_item_id = oim_total.order_item_id
            JOIN {$wpdb->prefix}woocommerce_order_itemmeta oim_qty ON oi.order_item_id = oim_qty.order_item_id
            JOIN {$wpdb->posts} product ON oim.meta_value = product.ID
            WHERE p.post_type = 'shop_order'
            AND p.post_status IN ('wc-completed', 'wc-processing')
            AND oi.order_item_type = 'line_item'
            AND oim.meta_key = '_product_id'
            AND oim_total.meta_key = '_line_total'
            AND oim_qty.meta_key = '_qty'
            AND product.post_author = %d
            {$prev_date_filter}
        ";
        
        $stats = $wpdb->get_row($wpdb->prepare($sql, $user_id));
        
        return array(
            'total_orders' => (int) $stats->total_orders,
            'total_revenue' => (float) $stats->total_revenue,
            'total_quantity' => (int) $stats->total_quantity
        );
    }

    /**
     * Calculate growth percentage
     */
    private function calculate_growth($current, $previous) {
        if ($previous == 0) {
            return $current > 0 ? 100 : 0;
        }
        
        return (($current - $previous) / $previous) * 100;
    }

    /**
     * AJAX get sales data
     */
    public function ajax_get_sales_data() {
        check_ajax_referer('mapp-admin-nonce', 'nonce');
        
        $user_id = get_current_user_id();
        $period = isset($_POST['period']) ? sanitize_text_field($_POST['period']) : 'month';
        $custom_dates = isset($_POST['custom_dates']) ? $_POST['custom_dates'] : array();
        
        if (!current_user_can('read_shop_orders')) {
            wp_send_json_error(__('Permission denied.', MAPP_TEXT_DOMAIN));
        }
        
        $analytics = $this->get_artist_analytics($user_id, $period, $custom_dates);
        
        wp_send_json_success($analytics);
    }

    /**
     * AJAX get product performance
     */
    public function ajax_get_product_performance() {
        check_ajax_referer('mapp-admin-nonce', 'nonce');
        
        $user_id = get_current_user_id();
        $period = isset($_POST['period']) ? sanitize_text_field($_POST['period']) : 'month';
        $custom_dates = isset($_POST['custom_dates']) ? $_POST['custom_dates'] : array();
        
        if (!current_user_can('read_shop_orders')) {
            wp_send_json_error(__('Permission denied.', MAPP_TEXT_DOMAIN));
        }
        
        $performance = $this->get_product_performance($user_id, $period, $custom_dates);
        
        wp_send_json_success($performance);
    }

    /**
     * AJAX get revenue chart data
     */
    public function ajax_get_revenue_chart_data() {
        check_ajax_referer('mapp-admin-nonce', 'nonce');
        
        $user_id = get_current_user_id();
        $period = isset($_POST['period']) ? sanitize_text_field($_POST['period']) : 'month';
        $custom_dates = isset($_POST['custom_dates']) ? $_POST['custom_dates'] : array();
        
        if (!current_user_can('read_shop_orders')) {
            wp_send_json_error(__('Permission denied.', MAPP_TEXT_DOMAIN));
        }
        
        $trends = $this->get_revenue_trends($user_id, $period, $custom_dates);
        
        wp_send_json_success($trends);
    }

    /**
     * AJAX export analytics
     */
    public function ajax_export_analytics() {
        check_ajax_referer('mapp-admin-nonce', 'nonce');
        
        $user_id = get_current_user_id();
        $period = isset($_POST['period']) ? sanitize_text_field($_POST['period']) : 'month';
        $custom_dates = isset($_POST['custom_dates']) ? $_POST['custom_dates'] : array();
        $format = isset($_POST['format']) ? sanitize_text_field($_POST['format']) : 'csv';
        
        if (!current_user_can('read_shop_orders')) {
            wp_send_json_error(__('Permission denied.', MAPP_TEXT_DOMAIN));
        }
        
        $analytics = $this->get_artist_analytics($user_id, $period, $custom_dates);
        
        if ($format === 'csv') {
            $this->export_analytics_to_csv($analytics, $period);
        } else {
            wp_send_json_success($analytics);
        }
    }

    /**
     * Export analytics to CSV
     */
    private function export_analytics_to_csv($analytics, $period) {
        $filename = 'artist-analytics-' . $period . '-' . date('Y-m-d-H-i-s') . '.csv';
        
        header('Content-Type: text/csv');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        
        $output = fopen('php://output', 'w');
        
        // Basic stats
        fputcsv($output, array('Basic Statistics'));
        fputcsv($output, array('Metric', 'Value', 'Growth %'));
        fputcsv($output, array(
            'Total Orders',
            $analytics['basic_stats']['total_orders'],
            number_format($analytics['basic_stats']['growth_orders'], 1) . '%'
        ));
        fputcsv($output, array(
            'Total Revenue',
            wc_price($analytics['basic_stats']['total_revenue']),
            number_format($analytics['basic_stats']['growth_revenue'], 1) . '%'
        ));
        fputcsv($output, array(
            'Total Quantity',
            $analytics['basic_stats']['total_quantity'],
            number_format($analytics['basic_stats']['growth_quantity'], 1) . '%'
        ));
        fputcsv($output, array(''));
        
        // Product performance
        fputcsv($output, array('Product Performance'));
        fputcsv($output, array('Product', 'Quantity', 'Revenue', 'Orders', 'Avg Price', 'Commission Rate'));
        foreach ($analytics['product_performance'] as $product) {
            fputcsv($output, array(
                $product->product_name,
                $product->total_quantity,
                wc_price($product->total_revenue),
                $product->order_count,
                wc_price($product->avg_price),
                $product->commission_rate . '%'
            ));
        }
        
        fclose($output);
        exit;
    }
} 