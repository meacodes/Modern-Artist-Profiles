<?php
/**
 * Product Management for Artists
 * 
 * Handles product creation, editing, and management for artists
 * 
 * @package ModernArtistProfilesPro
 * @copyright 2024 Meacodes.com
 */

namespace ModernArtistProfilesPro;

if (!defined('ABSPATH')) {
    exit;
}

class ProductManagement {
    
    public function __construct() {
        add_action('pre_get_posts', array($this, 'filter_products_by_artist'));
        add_action('wp_insert_post', array($this, 'set_product_author'), 10, 3);
        add_action('add_meta_boxes', array($this, 'add_artist_product_meta_boxes'));
        add_action('save_post', array($this, 'save_artist_product_meta'));
        add_filter('manage_product_posts_columns', array($this, 'customize_product_columns'));
        add_action('manage_product_posts_custom_column', array($this, 'display_custom_product_columns'), 10, 2);
        add_filter('parse_query', array($this, 'filter_product_list_query'));
        add_action('admin_head', array($this, 'customize_product_list_style'));
    }

    /**
     * Filter products by artist
     */
    public function filter_products_by_artist($query) {
        if (!is_admin()) {
            return;
        }

        $user = wp_get_current_user();
        
        if (in_array('artist', (array) $user->roles) && !current_user_can('manage_woocommerce')) {
            if ($query->get('post_type') === 'product') {
                $query->set('author', $user->ID);
            }
        }
    }

    /**
     * Set product author when creating new products
     */
    public function set_product_author($post_id, $post, $update) {
        if ($post->post_type !== 'product' || $update) {
            return;
        }

        $user = wp_get_current_user();
        
        if (in_array('artist', (array) $user->roles)) {
            wp_update_post(array(
                'ID' => $post_id,
                'post_author' => $user->ID
            ));
        }
    }

    /**
     * Add custom meta boxes for artist products
     */
    public function add_artist_product_meta_boxes() {
        $user = wp_get_current_user();
        
        if (in_array('artist', (array) $user->roles)) {
            add_meta_box(
                'artist_product_info',
                __('Artist Product Information', MAPP_TEXT_DOMAIN),
                array($this, 'artist_product_info_meta_box'),
                'product',
                'side',
                'high'
            );
        }
    }

    /**
     * Artist product info meta box
     */
    public function artist_product_info_meta_box($post) {
        wp_nonce_field('mapp_artist_product_meta', 'mapp_artist_product_nonce');
        
        $artist_commission = get_post_meta($post->ID, '_artist_commission', true);
        $artist_notes = get_post_meta($post->ID, '_artist_notes', true);
        $production_time = get_post_meta($post->ID, '_production_time', true);
        $materials_used = get_post_meta($post->ID, '_materials_used', true);
        
        ?>
        <div class="mapp-product-meta">
            <p>
                <label for="artist_commission"><?php _e('Commission Rate (%)', MAPP_TEXT_DOMAIN); ?></label>
                <input type="number" id="artist_commission" name="artist_commission" value="<?php echo esc_attr($artist_commission); ?>" min="0" max="100" step="0.01" class="small-text" />
                <span class="description"><?php _e('Your commission for this product', MAPP_TEXT_DOMAIN); ?></span>
            </p>
            
            <p>
                <label for="production_time"><?php _e('Production Time (days)', MAPP_TEXT_DOMAIN); ?></label>
                <input type="number" id="production_time" name="production_time" value="<?php echo esc_attr($production_time); ?>" min="0" class="small-text" />
                <span class="description"><?php _e('Days to produce this item', MAPP_TEXT_DOMAIN); ?></span>
            </p>
            
            <p>
                <label for="materials_used"><?php _e('Materials Used', MAPP_TEXT_DOMAIN); ?></label>
                <textarea id="materials_used" name="materials_used" rows="3" class="large-text"><?php echo esc_textarea($materials_used); ?></textarea>
                <span class="description"><?php _e('List materials used in this product', MAPP_TEXT_DOMAIN); ?></span>
            </p>
            
            <p>
                <label for="artist_notes"><?php _e('Artist Notes', MAPP_TEXT_DOMAIN); ?></label>
                <textarea id="artist_notes" name="artist_notes" rows="4" class="large-text"><?php echo esc_textarea($artist_notes); ?></textarea>
                <span class="description"><?php _e('Private notes about this product', MAPP_TEXT_DOMAIN); ?></span>
            </p>
        </div>
        <?php
    }

    /**
     * Save artist product meta
     */
    public function save_artist_product_meta($post_id) {
        if (!isset($_POST['mapp_artist_product_nonce']) || !wp_verify_nonce($_POST['mapp_artist_product_nonce'], 'mapp_artist_product_meta')) {
            return;
        }

        if (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE) {
            return;
        }

        if (!current_user_can('edit_post', $post_id)) {
            return;
        }

        $fields = array(
            'artist_commission' => 'floatval',
            'production_time' => 'intval',
            'materials_used' => 'sanitize_textarea_field',
            'artist_notes' => 'sanitize_textarea_field'
        );

        foreach ($fields as $field => $sanitize_function) {
            if (isset($_POST[$field])) {
                $value = $sanitize_function($_POST[$field]);
                update_post_meta($post_id, '_' . $field, $value);
            }
        }
    }

    /**
     * Customize product columns
     */
    public function customize_product_columns($columns) {
        $user = wp_get_current_user();
        
        if (in_array('artist', (array) $user->roles)) {
            // Remove columns that artists don't need
            unset($columns['product_cat']);
            unset($columns['product_tag']);
            unset($columns['featured']);
            unset($columns['product_type']);
            
            // Add custom columns
            $columns['artist_commission'] = __('Commission', MAPP_TEXT_DOMAIN);
            $columns['production_time'] = __('Production Time', MAPP_TEXT_DOMAIN);
            $columns['sales_count'] = __('Sales', MAPP_TEXT_DOMAIN);
        }
        
        return $columns;
    }

    /**
     * Display custom product columns
     */
    public function display_custom_product_columns($column, $post_id) {
        $user = wp_get_current_user();
        
        if (!in_array('artist', (array) $user->roles)) {
            return;
        }

        switch ($column) {
            case 'artist_commission':
                $commission = get_post_meta($post_id, '_artist_commission', true);
                echo $commission ? $commission . '%' : '—';
                break;
                
            case 'production_time':
                $time = get_post_meta($post_id, '_production_time', true);
                echo $time ? $time . ' days' : '—';
                break;
                
            case 'sales_count':
                $sales_count = $this->get_product_sales_count($post_id);
                echo number_format($sales_count);
                break;
        }
    }

    /**
     * Filter product list query
     */
    public function filter_product_list_query($query) {
        if (!is_admin()) {
            return;
        }

        $user = wp_get_current_user();
        
        if (in_array('artist', (array) $user->roles) && !current_user_can('manage_woocommerce')) {
            global $pagenow;
            
            if ($pagenow === 'edit.php' && isset($_GET['post_type']) && $_GET['post_type'] === 'product') {
                $query->set('author', $user->ID);
            }
        }
    }

    /**
     * Customize product list style
     */
    public function customize_product_list_style() {
        $user = wp_get_current_user();
        
        if (in_array('artist', (array) $user->roles)) {
            ?>
            <style>
            .wp-list-table .column-artist_commission,
            .wp-list-table .column-production_time,
            .wp-list-table .column-sales_count {
                width: 100px;
                text-align: center;
            }
            
            .mapp-product-meta label {
                display: block;
                font-weight: 600;
                margin-bottom: 5px;
            }
            
            .mapp-product-meta input,
            .mapp-product-meta textarea {
                width: 100%;
                margin-bottom: 10px;
            }
            
            .mapp-product-meta .description {
                display: block;
                font-style: italic;
                color: #666;
                font-size: 12px;
                margin-top: -5px;
                margin-bottom: 10px;
            }
            </style>
            <?php
        }
    }

    /**
     * Get product sales count
     */
    private function get_product_sales_count($product_id) {
        global $wpdb;
        
        $sql = $wpdb->prepare("
            SELECT SUM(oim_qty.meta_value) as total_quantity
            FROM {$wpdb->prefix}woocommerce_order_itemmeta oim
            JOIN {$wpdb->prefix}woocommerce_order_itemmeta oim_qty ON oim.order_item_id = oim_qty.order_item_id
            JOIN {$wpdb->prefix}woocommerce_order_items oi ON oim.order_item_id = oi.order_item_id
            JOIN {$wpdb->posts} p ON p.ID = oi.order_id
            WHERE oim.meta_key = '_product_id'
            AND oim.meta_value = %d
            AND oim_qty.meta_key = '_qty'
            AND p.post_status IN ('wc-completed', 'wc-processing')
        ", $product_id);
        
        return (int) $wpdb->get_var($sql);
    }

    /**
     * Get artist products with enhanced data
     */
    public function get_artist_products_enhanced($user_id, $args = array()) {
        $default_args = array(
            'post_type' => 'product',
            'post_status' => array('publish', 'draft', 'pending'),
            'author' => $user_id,
            'posts_per_page' => -1,
            'orderby' => 'date',
            'order' => 'DESC'
        );
        
        $args = wp_parse_args($args, $default_args);
        $products_query = new \WP_Query($args);
        
        $enhanced_products = array();
        
        if ($products_query->have_posts()) {
            while ($products_query->have_posts()) {
                $products_query->the_post();
                $product_id = get_the_ID();
                
                $enhanced_products[] = array(
                    'id' => $product_id,
                    'title' => get_the_title(),
                    'status' => get_post_status(),
                    'date' => get_the_date(),
                    'price' => get_post_meta($product_id, '_price', true),
                    'sale_price' => get_post_meta($product_id, '_sale_price', true),
                    'regular_price' => get_post_meta($product_id, '_regular_price', true),
                    'stock' => get_post_meta($product_id, '_stock', true),
                    'stock_status' => get_post_meta($product_id, '_stock_status', true),
                    'commission' => get_post_meta($product_id, '_artist_commission', true),
                    'production_time' => get_post_meta($product_id, '_production_time', true),
                    'materials' => get_post_meta($product_id, '_materials_used', true),
                    'notes' => get_post_meta($product_id, '_artist_notes', true),
                    'sales_count' => $this->get_product_sales_count($product_id),
                    'total_revenue' => $this->get_product_total_revenue($product_id),
                    'edit_url' => get_edit_post_link($product_id),
                    'view_url' => get_permalink($product_id),
                    'thumbnail' => get_the_post_thumbnail_url($product_id, 'thumbnail')
                );
            }
        }
        
        wp_reset_postdata();
        
        return $enhanced_products;
    }

    /**
     * Get product total revenue
     */
    private function get_product_total_revenue($product_id) {
        global $wpdb;
        
        $sql = $wpdb->prepare("
            SELECT SUM(oim_total.meta_value) as total_revenue
            FROM {$wpdb->prefix}woocommerce_order_itemmeta oim
            JOIN {$wpdb->prefix}woocommerce_order_itemmeta oim_total ON oim.order_item_id = oim_total.order_item_id
            JOIN {$wpdb->prefix}woocommerce_order_items oi ON oim.order_item_id = oi.order_item_id
            JOIN {$wpdb->posts} p ON p.ID = oi.order_id
            WHERE oim.meta_key = '_product_id'
            AND oim.meta_value = %d
            AND oim_total.meta_key = '_line_total'
            AND p.post_status IN ('wc-completed', 'wc-processing')
        ", $product_id);
        
        return (float) $wpdb->get_var($sql);
    }

    /**
     * Get artist product statistics
     */
    public function get_artist_product_stats($user_id) {
        $products = $this->get_artist_products_enhanced($user_id);
        
        $stats = array(
            'total_products' => count($products),
            'published_products' => 0,
            'draft_products' => 0,
            'pending_products' => 0,
            'total_sales' => 0,
            'total_revenue' => 0,
            'average_price' => 0,
            'low_stock_products' => 0,
            'out_of_stock_products' => 0
        );
        
        $total_price = 0;
        $products_with_price = 0;
        
        foreach ($products as $product) {
            // Count by status
            switch ($product['status']) {
                case 'publish':
                    $stats['published_products']++;
                    break;
                case 'draft':
                    $stats['draft_products']++;
                    break;
                case 'pending':
                    $stats['pending_products']++;
                    break;
            }
            
            // Sales and revenue
            $stats['total_sales'] += $product['sales_count'];
            $stats['total_revenue'] += $product['total_revenue'];
            
            // Price calculations
            $price = $product['sale_price'] ?: $product['regular_price'];
            if ($price) {
                $total_price += $price;
                $products_with_price++;
            }
            
            // Stock status
            if ($product['stock_status'] === 'outofstock') {
                $stats['out_of_stock_products']++;
            } elseif ($product['stock'] && $product['stock'] <= 5) {
                $stats['low_stock_products']++;
            }
        }
        
        // Calculate average price
        if ($products_with_price > 0) {
            $stats['average_price'] = $total_price / $products_with_price;
        }
        
        return $stats;
    }
} 