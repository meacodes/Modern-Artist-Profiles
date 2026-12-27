<?php
/**
 * Admin Customization for Artists
 * 
 * Handles WooCommerce admin interface customization for artists
 * 
 * @package ModernArtistProfilesPro
 * @copyright 2024 Meacodes.com
 */

namespace ModernArtistProfilesPro;

if (!defined('ABSPATH')) {
    exit;
}

class AdminCustomization {
    
    public function __construct() {
        add_action('admin_menu', array($this, 'customize_admin_menu'), 999);
        add_action('admin_head', array($this, 'customize_admin_style'));
        add_filter('woocommerce_admin_order_actions', array($this, 'customize_order_actions'), 10, 2);
        add_action('admin_notices', array($this, 'add_artist_notices'));
        add_filter('woocommerce_admin_reports', array($this, 'customize_reports'));
        add_action('admin_footer', array($this, 'add_custom_scripts'));
    }

    /**
     * Customize admin menu for artists
     */
    public function customize_admin_menu() {
        $user = wp_get_current_user();
        
        if (in_array('artist', (array) $user->roles)) {
            // Remove WooCommerce menu items that artists shouldn't see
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
            
            // Add custom WooCommerce menu for artists
            add_menu_page(
                __('WooCommerce', MAPP_TEXT_DOMAIN),
                __('WooCommerce', MAPP_TEXT_DOMAIN),
                'read',
                'woocommerce-artist',
                array($this, 'artist_woocommerce_page'),
                'dashicons-cart',
                55
            );
            
            // Add submenu items
            add_submenu_page(
                'woocommerce-artist',
                __('My Products', MAPP_TEXT_DOMAIN),
                __('My Products', MAPP_TEXT_DOMAIN),
                'edit_products',
                'edit.php?post_type=product'
            );
            
            add_submenu_page(
                'woocommerce-artist',
                __('Add Product', MAPP_TEXT_DOMAIN),
                __('Add Product', MAPP_TEXT_DOMAIN),
                'edit_products',
                'post-new.php?post_type=product'
            );
        }
    }

    /**
     * Artist WooCommerce page
     */
    public function artist_woocommerce_page() {
        $user = wp_get_current_user();
        $product_stats = $this->get_artist_product_stats($user->ID);
        $order_stats = $this->get_artist_order_stats($user->ID);
        
        ?>
        <div class="wrap">
            <h1><?php _e('WooCommerce Dashboard', MAPP_TEXT_DOMAIN); ?></h1>
            
            <div class="mapp-wc-overview">
                <div class="mapp-wc-stats-grid">
                    <div class="mapp-wc-stat-card">
                        <h3><?php _e('Products', MAPP_TEXT_DOMAIN); ?></h3>
                        <div class="stat-number"><?php echo number_format($product_stats['total_products']); ?></div>
                        <div class="stat-label"><?php _e('Total Products', MAPP_TEXT_DOMAIN); ?></div>
                    </div>
                    
                    <div class="mapp-wc-stat-card">
                        <h3><?php _e('Orders', MAPP_TEXT_DOMAIN); ?></h3>
                        <div class="stat-number"><?php echo number_format($order_stats['total_orders']); ?></div>
                        <div class="stat-label"><?php _e('Total Orders', MAPP_TEXT_DOMAIN); ?></div>
                    </div>
                    
                    <div class="mapp-wc-stat-card">
                        <h3><?php _e('Revenue', MAPP_TEXT_DOMAIN); ?></h3>
                        <div class="stat-number"><?php echo wc_price($order_stats['total_revenue']); ?></div>
                        <div class="stat-label"><?php _e('Total Revenue', MAPP_TEXT_DOMAIN); ?></div>
                    </div>
                    
                    <div class="mapp-wc-stat-card">
                        <h3><?php _e('Commission', MAPP_TEXT_DOMAIN); ?></h3>
                        <div class="stat-number"><?php echo wc_price($order_stats['total_commission']); ?></div>
                        <div class="stat-label"><?php _e('Total Commission', MAPP_TEXT_DOMAIN); ?></div>
                    </div>
                </div>
                
                <div class="mapp-wc-quick-actions">
                    <h3><?php _e('Quick Actions', MAPP_TEXT_DOMAIN); ?></h3>
                    <div class="mapp-wc-action-buttons">
                        <a href="<?php echo admin_url('post-new.php?post_type=product'); ?>" class="button button-primary">
                            <span class="dashicons dashicons-plus"></span>
                            <?php _e('Add New Product', MAPP_TEXT_DOMAIN); ?>
                        </a>
                        <a href="<?php echo admin_url('edit.php?post_type=product'); ?>" class="button">
                            <span class="dashicons dashicons-edit"></span>
                            <?php _e('Manage Products', MAPP_TEXT_DOMAIN); ?>
                        </a>
                        <a href="<?php echo admin_url('admin.php?page=artist-orders'); ?>" class="button">
                            <span class="dashicons dashicons-cart"></span>
                            <?php _e('View Orders', MAPP_TEXT_DOMAIN); ?>
                        </a>
                        <a href="<?php echo admin_url('admin.php?page=artist-analytics'); ?>" class="button">
                            <span class="dashicons dashicons-chart-bar"></span>
                            <?php _e('View Analytics', MAPP_TEXT_DOMAIN); ?>
                        </a>
                    </div>
                </div>
            </div>
        </div>
        <?php
    }

    /**
     * Customize admin style for artists
     */
    public function customize_admin_style() {
        $user = wp_get_current_user();
        
        if (in_array('artist', (array) $user->roles)) {
            ?>
            <style>
            /* Hide WooCommerce menu items for artists */
            #adminmenu li.wp-menu-separator,
            #adminmenu li.wp-has-current-submenu.wp-menu-open ul.wp-submenu li:not(.current),
            #adminmenu li.wp-has-current-submenu ul.wp-submenu li:not(.current) {
                display: none;
            }
            
            /* Custom styling for artist dashboard */
            .mapp-wc-overview {
                margin: 20px 0;
            }
            
            .mapp-wc-stats-grid {
                display: grid;
                grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
                gap: 20px;
                margin-bottom: 30px;
            }
            
            .mapp-wc-stat-card {
                background: #fff;
                padding: 20px;
                border-radius: 8px;
                box-shadow: 0 2px 4px rgba(0,0,0,0.1);
                text-align: center;
            }
            
            .mapp-wc-stat-card h3 {
                margin: 0 0 15px 0;
                color: #0073aa;
                font-size: 16px;
            }
            
            .mapp-wc-stat-card .stat-number {
                font-size: 28px;
                font-weight: bold;
                color: #0073aa;
                margin-bottom: 5px;
            }
            
            .mapp-wc-stat-card .stat-label {
                color: #666;
                font-size: 14px;
            }
            
            .mapp-wc-quick-actions {
                background: #fff;
                padding: 20px;
                border-radius: 8px;
                box-shadow: 0 2px 4px rgba(0,0,0,0.1);
            }
            
            .mapp-wc-action-buttons {
                display: flex;
                gap: 10px;
                flex-wrap: wrap;
            }
            
            .mapp-wc-action-buttons .button {
                display: flex;
                align-items: center;
                gap: 5px;
            }
            
            /* Customize product list for artists */
            .wp-list-table .column-product_cat,
            .wp-list-table .column-product_tag,
            .wp-list-table .column-featured,
            .wp-list-table .column-product_type {
                display: none;
            }
            
            /* Add custom columns for artists */
            .wp-list-table .column-artist_commission,
            .wp-list-table .column-production_time,
            .wp-list-table .column-sales_count {
                width: 100px;
                text-align: center;
            }
            
            /* Customize order list for artists */
            .wp-list-table .column-order_status {
                width: 120px;
            }
            
            .wp-list-table .column-order_total {
                width: 100px;
                text-align: right;
            }
            
            /* Hide unnecessary meta boxes */
            .postbox-container .postbox:not(.mapp-artist-meta-box) {
                display: none;
            }
            
            /* Custom notice styling */
            .mapp-notice {
                background: #fff;
                border-left: 4px solid #0073aa;
                padding: 15px;
                margin: 20px 0;
                box-shadow: 0 1px 3px rgba(0,0,0,0.1);
            }
            
            .mapp-notice h3 {
                margin: 0 0 10px 0;
                color: #0073aa;
            }
            
            .mapp-notice p {
                margin: 0;
                color: #666;
            }
            </style>
            <?php
        }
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
     * Add artist notices
     */
    public function add_artist_notices() {
        $user = wp_get_current_user();
        
        if (in_array('artist', (array) $user->roles)) {
            $screen = get_current_screen();
            
            if ($screen && strpos($screen->id, 'artist') !== false) {
                echo '<div class="mapp-notice">';
                echo '<h3>' . __('Welcome to Your Artist Dashboard!', MAPP_TEXT_DOMAIN) . '</h3>';
                echo '<p>' . __('Manage your products, view orders, and track your sales from here. Need help? Contact the administrator.', MAPP_TEXT_DOMAIN) . '</p>';
                echo '</div>';
            }
            
            // Show product creation notice
            if ($screen && $screen->id === 'product' && $screen->action === 'add') {
                echo '<div class="mapp-notice">';
                echo '<h3>' . __('Creating a New Product', MAPP_TEXT_DOMAIN) . '</h3>';
                echo '<p>' . __('Fill in all the required fields and add high-quality images to showcase your artwork effectively.', MAPP_TEXT_DOMAIN) . '</p>';
                echo '</div>';
            }
        }
    }

    /**
     * Customize reports for artists
     */
    public function customize_reports($reports) {
        $user = wp_get_current_user();
        
        if (in_array('artist', (array) $user->roles)) {
            // Remove reports that artists shouldn't see
            unset($reports['customers']);
            unset($reports['taxes']);
            unset($reports['coupons']);
            
            // Customize sales reports to show only artist's data
            if (isset($reports['orders'])) {
                $reports['orders']['callback'] = array($this, 'artist_sales_report');
            }
        }
        
        return $reports;
    }

    /**
     * Artist sales report callback
     */
    public function artist_sales_report() {
        $user = wp_get_current_user();
        $order_management = new OrderManagement();
        $orders = $order_management->get_artist_orders_enhanced($user->ID);
        
        echo '<div class="mapp-artist-report">';
        echo '<h2>' . __('My Sales Report', MAPP_TEXT_DOMAIN) . '</h2>';
        echo '<p>' . sprintf(__('Showing sales data for %s products.', MAPP_TEXT_DOMAIN), count($orders)) . '</p>';
        echo '</div>';
    }

    /**
     * Add custom scripts for artists
     */
    public function add_custom_scripts() {
        $user = wp_get_current_user();
        
        if (in_array('artist', (array) $user->roles)) {
            ?>
            <script>
            jQuery(document).ready(function($) {
                // Hide unnecessary elements
                $('.woocommerce-layout__header-wrapper .woocommerce-layout__header-heading-wrapper h1').text('<?php _e('Artist Dashboard', MAPP_TEXT_DOMAIN); ?>');
                
                // Customize product list
                if ($('.wp-list-table').length && $('.wp-list-table').hasClass('wp-list-table')) {
                    // Add custom columns if needed
                    if ($('.column-product_cat').length) {
                        $('.column-product_cat').hide();
                    }
                    if ($('.column-product_tag').length) {
                        $('.column-product_tag').hide();
                    }
                }
                
                // Add custom tooltips
                $('.mapp-wc-stat-card').tooltip({
                    content: function() {
                        return $(this).find('.stat-label').text();
                    }
                });
                
                // Auto-save product meta
                $('.mapp-product-meta input, .mapp-product-meta textarea').on('change', function() {
                    var $form = $(this).closest('form');
                    var formData = new FormData($form[0]);
                    formData.append('action', 'mapp_save_product_meta');
                    formData.append('nonce', mappAdmin.nonce);
                    
                    $.ajax({
                        url: mappAdmin.ajaxurl,
                        type: 'POST',
                        data: formData,
                        processData: false,
                        contentType: false,
                        success: function(response) {
                            if (response.success) {
                                // Show success message
                                $('<div class="notice notice-success is-dismissible"><p>' + response.data.message + '</p></div>')
                                    .insertAfter('.wp-header-end')
                                    .delay(3000)
                                    .fadeOut();
                            }
                        }
                    });
                });
            });
            </script>
            <?php
        }
    }

    /**
     * Get artist product statistics
     */
    private function get_artist_product_stats($user_id) {
        $product_management = new ProductManagement();
        return $product_management->get_artist_product_stats($user_id);
    }

    /**
     * Get artist order statistics
     */
    private function get_artist_order_stats($user_id) {
        $order_management = new OrderManagement();
        return $order_management->get_artist_order_stats($user_id, 'month');
    }

    /**
     * Customize WooCommerce settings for artists
     */
    public function customize_woocommerce_settings($settings) {
        $user = wp_get_current_user();
        
        if (in_array('artist', (array) $user->roles)) {
            // Remove settings that artists shouldn't see
            unset($settings['general']);
            unset($settings['products']);
            unset($settings['tax']);
            unset($settings['shipping']);
            unset($settings['payments']);
            unset($settings['emails']);
            unset($settings['integration']);
            unset($settings['advanced']);
        }
        
        return $settings;
    }

    /**
     * Add custom meta boxes for artists
     */
    public function add_artist_meta_boxes() {
        $user = wp_get_current_user();
        
        if (in_array('artist', (array) $user->roles)) {
            add_meta_box(
                'mapp_artist_product_info',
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
} 