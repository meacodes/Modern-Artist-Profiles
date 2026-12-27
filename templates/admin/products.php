<?php
/**
 * Artist Products Template
 * 
 * @package ModernArtistProfilesPro
 * @copyright 2024 Meacodes.com
 */

if (!defined('ABSPATH')) {
    exit;
}

$product_management = new ModernArtistProfilesPro\ProductManagement();
$enhanced_products = $product_management->get_artist_products_enhanced($user->ID);
$product_stats = $product_management->get_artist_product_stats($user->ID);
?>

<div class="wrap mapp-products">
    <h1><?php _e('My Products', MAPP_TEXT_DOMAIN); ?></h1>
    
    <!-- Product Statistics -->
    <div class="mapp-product-stats">
        <div class="mapp-stat-grid">
            <div class="mapp-stat-card">
                <div class="stat-icon">
                    <span class="dashicons dashicons-products"></span>
                </div>
                <div class="stat-content">
                    <h3><?php echo number_format($product_stats['total_products']); ?></h3>
                    <p><?php _e('Total Products', MAPP_TEXT_DOMAIN); ?></p>
                </div>
            </div>

            <div class="mapp-stat-card">
                <div class="stat-icon">
                    <span class="dashicons dashicons-yes-alt"></span>
                </div>
                <div class="stat-content">
                    <h3><?php echo number_format($product_stats['published_products']); ?></h3>
                    <p><?php _e('Published', MAPP_TEXT_DOMAIN); ?></p>
                </div>
            </div>

            <div class="mapp-stat-card">
                <div class="stat-icon">
                    <span class="dashicons dashicons-chart-line"></span>
                </div>
                <div class="stat-content">
                    <h3><?php echo wc_price($product_stats['total_revenue']); ?></h3>
                    <p><?php _e('Total Revenue', MAPP_TEXT_DOMAIN); ?></p>
                </div>
            </div>

            <div class="mapp-stat-card">
                <div class="stat-icon">
                    <span class="dashicons dashicons-cart"></span>
                </div>
                <div class="stat-content">
                    <h3><?php echo number_format($product_stats['total_sales']); ?></h3>
                    <p><?php _e('Total Sales', MAPP_TEXT_DOMAIN); ?></p>
                </div>
            </div>
        </div>
    </div>

    <!-- Quick Actions -->
    <div class="mapp-quick-actions">
        <a href="<?php echo admin_url('post-new.php?post_type=product'); ?>" class="button button-primary">
            <span class="dashicons dashicons-plus"></span>
            <?php _e('Add New Product', MAPP_TEXT_DOMAIN); ?>
        </a>
        <a href="<?php echo admin_url('edit.php?post_type=product'); ?>" class="button">
            <span class="dashicons dashicons-edit"></span>
            <?php _e('Manage All Products', MAPP_TEXT_DOMAIN); ?>
        </a>
        <button class="button" id="mapp-export-products">
            <span class="dashicons dashicons-download"></span>
            <?php _e('Export Products', MAPP_TEXT_DOMAIN); ?>
        </button>
    </div>

    <!-- Products Grid -->
    <div class="mapp-products-grid">
        <?php if (!empty($enhanced_products)) : ?>
            <div class="mapp-products-header">
                <h2><?php _e('My Products', MAPP_TEXT_DOMAIN); ?></h2>
                <div class="mapp-products-filters">
                    <select id="mapp-status-filter">
                        <option value=""><?php _e('All Statuses', MAPP_TEXT_DOMAIN); ?></option>
                        <option value="publish"><?php _e('Published', MAPP_TEXT_DOMAIN); ?></option>
                        <option value="draft"><?php _e('Draft', MAPP_TEXT_DOMAIN); ?></option>
                        <option value="pending"><?php _e('Pending', MAPP_TEXT_DOMAIN); ?></option>
                    </select>
                    <input type="text" id="mapp-search-products" placeholder="<?php _e('Search products...', MAPP_TEXT_DOMAIN); ?>" />
                </div>
            </div>

            <div class="mapp-products-list">
                <?php foreach ($enhanced_products as $product) : ?>
                    <div class="mapp-product-card" data-status="<?php echo esc_attr($product['status']); ?>" data-title="<?php echo esc_attr($product['title']); ?>">
                        <div class="mapp-product-image">
                            <?php if ($product['thumbnail']) : ?>
                                <img src="<?php echo esc_url($product['thumbnail']); ?>" alt="<?php echo esc_attr($product['title']); ?>" />
                            <?php else : ?>
                                <div class="mapp-no-image">
                                    <span class="dashicons dashicons-format-image"></span>
                                </div>
                            <?php endif; ?>
                            <div class="mapp-product-status status-<?php echo esc_attr($product['status']); ?>">
                                <?php echo esc_html(ucfirst($product['status'])); ?>
                            </div>
                        </div>
                        
                        <div class="mapp-product-content">
                            <h3 class="mapp-product-title">
                                <a href="<?php echo esc_url($product['edit_url']); ?>">
                                    <?php echo esc_html($product['title']); ?>
                                </a>
                            </h3>
                            
                            <div class="mapp-product-meta">
                                <div class="mapp-product-price">
                                    <?php if ($product['sale_price']) : ?>
                                        <span class="mapp-sale-price"><?php echo wc_price($product['sale_price']); ?></span>
                                        <span class="mapp-regular-price"><?php echo wc_price($product['regular_price']); ?></span>
                                    <?php else : ?>
                                        <span class="mapp-price"><?php echo wc_price($product['price']); ?></span>
                                    <?php endif; ?>
                                </div>
                                
                                <div class="mapp-product-stats">
                                    <span class="mapp-sales-count">
                                        <span class="dashicons dashicons-chart-line"></span>
                                        <?php echo number_format($product['sales_count']); ?> <?php _e('sales', MAPP_TEXT_DOMAIN); ?>
                                    </span>
                                    
                                    <?php if ($product['commission']) : ?>
                                        <span class="mapp-commission">
                                            <span class="dashicons dashicons-money-alt"></span>
                                            <?php echo $product['commission']; ?>% <?php _e('commission', MAPP_TEXT_DOMAIN); ?>
                                        </span>
                                    <?php endif; ?>
                                </div>
                                
                                <div class="mapp-product-stock">
                                    <?php if ($product['stock_status'] === 'outofstock') : ?>
                                        <span class="mapp-out-of-stock"><?php _e('Out of Stock', MAPP_TEXT_DOMAIN); ?></span>
                                    <?php elseif ($product['stock'] && $product['stock'] <= 5) : ?>
                                        <span class="mapp-low-stock"><?php printf(__('Low Stock (%d)', MAPP_TEXT_DOMAIN), $product['stock']); ?></span>
                                    <?php else : ?>
                                        <span class="mapp-in-stock"><?php _e('In Stock', MAPP_TEXT_DOMAIN); ?></span>
                                    <?php endif; ?>
                                </div>
                            </div>
                            
                            <div class="mapp-product-actions">
                                <a href="<?php echo esc_url($product['edit_url']); ?>" class="button button-small">
                                    <span class="dashicons dashicons-edit"></span>
                                    <?php _e('Edit', MAPP_TEXT_DOMAIN); ?>
                                </a>
                                <a href="<?php echo esc_url($product['view_url']); ?>" class="button button-small" target="_blank">
                                    <span class="dashicons dashicons-visibility"></span>
                                    <?php _e('View', MAPP_TEXT_DOMAIN); ?>
                                </a>
                                <button class="button button-small mapp-quick-edit" data-product-id="<?php echo esc_attr($product['id']); ?>">
                                    <span class="dashicons dashicons-admin-tools"></span>
                                    <?php _e('Quick Edit', MAPP_TEXT_DOMAIN); ?>
                                </button>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php else : ?>
            <div class="mapp-no-products">
                <div class="mapp-no-products-icon">
                    <span class="dashicons dashicons-products"></span>
                </div>
                <h3><?php _e('No Products Yet', MAPP_TEXT_DOMAIN); ?></h3>
                <p><?php _e('You haven\'t created any products yet. Start by adding your first artwork!', MAPP_TEXT_DOMAIN); ?></p>
                <a href="<?php echo admin_url('post-new.php?post_type=product'); ?>" class="button button-primary">
                    <?php _e('Add Your First Product', MAPP_TEXT_DOMAIN); ?>
                </a>
            </div>
        <?php endif; ?>
    </div>

    <!-- Quick Edit Modal -->
    <div id="mapp-quick-edit-modal" class="mapp-modal">
        <div class="mapp-modal-content">
            <div class="mapp-modal-header">
                <h3><?php _e('Quick Edit Product', MAPP_TEXT_DOMAIN); ?></h3>
                <button class="mapp-modal-close">&times;</button>
            </div>
            <div class="mapp-modal-body">
                <form id="mapp-quick-edit-form">
                    <input type="hidden" id="mapp-product-id" name="product_id" />
                    
                    <div class="mapp-form-row">
                        <div class="mapp-form-group">
                            <label for="mapp-product-title"><?php _e('Product Title', MAPP_TEXT_DOMAIN); ?></label>
                            <input type="text" id="mapp-product-title" name="product_title" class="regular-text" />
                        </div>
                    </div>
                    
                    <div class="mapp-form-row">
                        <div class="mapp-form-group">
                            <label for="mapp-product-price"><?php _e('Price', MAPP_TEXT_DOMAIN); ?></label>
                            <input type="number" id="mapp-product-price" name="product_price" step="0.01" min="0" class="regular-text" />
                        </div>
                        <div class="mapp-form-group">
                            <label for="mapp-product-sale-price"><?php _e('Sale Price', MAPP_TEXT_DOMAIN); ?></label>
                            <input type="number" id="mapp-product-sale-price" name="product_sale_price" step="0.01" min="0" class="regular-text" />
                        </div>
                    </div>
                    
                    <div class="mapp-form-row">
                        <div class="mapp-form-group">
                            <label for="mapp-product-stock"><?php _e('Stock Quantity', MAPP_TEXT_DOMAIN); ?></label>
                            <input type="number" id="mapp-product-stock" name="product_stock" min="0" class="regular-text" />
                        </div>
                        <div class="mapp-form-group">
                            <label for="mapp-product-status"><?php _e('Status', MAPP_TEXT_DOMAIN); ?></label>
                            <select id="mapp-product-status" name="product_status">
                                <option value="publish"><?php _e('Published', MAPP_TEXT_DOMAIN); ?></option>
                                <option value="draft"><?php _e('Draft', MAPP_TEXT_DOMAIN); ?></option>
                                <option value="pending"><?php _e('Pending Review', MAPP_TEXT_DOMAIN); ?></option>
                            </select>
                        </div>
                    </div>
                    
                    <div class="mapp-form-row">
                        <div class="mapp-form-group">
                            <label for="mapp-product-commission"><?php _e('Commission Rate (%)', MAPP_TEXT_DOMAIN); ?></label>
                            <input type="number" id="mapp-product-commission" name="artist_commission" step="0.01" min="0" max="100" class="regular-text" />
                        </div>
                        <div class="mapp-form-group">
                            <label for="mapp-product-production-time"><?php _e('Production Time (days)', MAPP_TEXT_DOMAIN); ?></label>
                            <input type="number" id="mapp-product-production-time" name="production_time" min="0" class="regular-text" />
                        </div>
                    </div>
                    
                    <div class="mapp-form-group">
                        <label for="mapp-product-materials"><?php _e('Materials Used', MAPP_TEXT_DOMAIN); ?></label>
                        <textarea id="mapp-product-materials" name="materials_used" rows="3" class="large-text"></textarea>
                    </div>
                    
                    <div class="mapp-form-group">
                        <label for="mapp-product-notes"><?php _e('Artist Notes', MAPP_TEXT_DOMAIN); ?></label>
                        <textarea id="mapp-product-notes" name="artist_notes" rows="4" class="large-text"></textarea>
                    </div>
                </form>
            </div>
            <div class="mapp-modal-footer">
                <button type="button" class="button mapp-modal-cancel"><?php _e('Cancel', MAPP_TEXT_DOMAIN); ?></button>
                <button type="button" class="button button-primary mapp-modal-save"><?php _e('Save Changes', MAPP_TEXT_DOMAIN); ?></button>
            </div>
        </div>
    </div>
</div>

<style>
.mapp-products {
    margin: 20px 0;
}

.mapp-product-stats {
    margin-bottom: 30px;
}

.mapp-stat-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
    gap: 20px;
    margin-bottom: 20px;
}

.mapp-stat-card {
    background: #fff;
    padding: 20px;
    border-radius: 8px;
    box-shadow: 0 2px 4px rgba(0,0,0,0.1);
    display: flex;
    align-items: center;
    gap: 15px;
}

.mapp-stat-card .stat-icon {
    background: #0073aa;
    color: white;
    width: 50px;
    height: 50px;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 20px;
}

.mapp-stat-card .stat-content h3 {
    margin: 0;
    font-size: 24px;
    color: #0073aa;
}

.mapp-stat-card .stat-content p {
    margin: 5px 0 0 0;
    color: #666;
}

.mapp-quick-actions {
    background: #fff;
    padding: 20px;
    border-radius: 8px;
    margin-bottom: 30px;
    display: flex;
    gap: 10px;
    flex-wrap: wrap;
}

.mapp-quick-actions .button {
    display: flex;
    align-items: center;
    gap: 5px;
}

.mapp-products-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 20px;
    background: #fff;
    padding: 20px;
    border-radius: 8px;
}

.mapp-products-filters {
    display: flex;
    gap: 10px;
}

.mapp-products-list {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(300px, 1fr));
    gap: 20px;
}

.mapp-product-card {
    background: #fff;
    border-radius: 8px;
    box-shadow: 0 2px 4px rgba(0,0,0,0.1);
    overflow: hidden;
    transition: transform 0.2s ease;
}

.mapp-product-card:hover {
    transform: translateY(-2px);
    box-shadow: 0 4px 8px rgba(0,0,0,0.15);
}

.mapp-product-image {
    position: relative;
    height: 200px;
    overflow: hidden;
}

.mapp-product-image img {
    width: 100%;
    height: 100%;
    object-fit: cover;
}

.mapp-no-image {
    width: 100%;
    height: 100%;
    display: flex;
    align-items: center;
    justify-content: center;
    background: #f5f5f5;
    color: #999;
    font-size: 48px;
}

.mapp-product-status {
    position: absolute;
    top: 10px;
    right: 10px;
    padding: 4px 8px;
    border-radius: 4px;
    font-size: 12px;
    font-weight: bold;
    text-transform: uppercase;
}

.status-publish {
    background: #d4edda;
    color: #155724;
}

.status-draft {
    background: #f8d7da;
    color: #721c24;
}

.status-pending {
    background: #fff3cd;
    color: #856404;
}

.mapp-product-content {
    padding: 20px;
}

.mapp-product-title {
    margin: 0 0 15px 0;
    font-size: 18px;
}

.mapp-product-title a {
    color: #333;
    text-decoration: none;
}

.mapp-product-title a:hover {
    color: #0073aa;
}

.mapp-product-meta {
    margin-bottom: 20px;
}

.mapp-product-price {
    margin-bottom: 10px;
}

.mapp-sale-price {
    color: #e74c3c;
    font-weight: bold;
    font-size: 16px;
}

.mapp-regular-price {
    color: #999;
    text-decoration: line-through;
    margin-left: 8px;
    font-size: 14px;
}

.mapp-price {
    color: #0073aa;
    font-weight: bold;
    font-size: 16px;
}

.mapp-product-stats {
    display: flex;
    gap: 15px;
    margin-bottom: 10px;
    font-size: 12px;
    color: #666;
}

.mapp-product-stats span {
    display: flex;
    align-items: center;
    gap: 4px;
}

.mapp-product-stock {
    font-size: 12px;
    font-weight: bold;
}

.mapp-in-stock {
    color: #28a745;
}

.mapp-low-stock {
    color: #ffc107;
}

.mapp-out-of-stock {
    color: #dc3545;
}

.mapp-product-actions {
    display: flex;
    gap: 8px;
    flex-wrap: wrap;
}

.mapp-product-actions .button {
    display: flex;
    align-items: center;
    gap: 4px;
    font-size: 12px;
    padding: 4px 8px;
}

.mapp-no-products {
    text-align: center;
    padding: 60px 20px;
    background: #fff;
    border-radius: 8px;
}

.mapp-no-products-icon {
    font-size: 64px;
    color: #ddd;
    margin-bottom: 20px;
}

.mapp-no-products h3 {
    margin: 0 0 10px 0;
    color: #333;
}

.mapp-no-products p {
    margin: 0 0 20px 0;
    color: #666;
}

/* Modal Styles */
.mapp-modal {
    display: none;
    position: fixed;
    z-index: 1000;
    left: 0;
    top: 0;
    width: 100%;
    height: 100%;
    background-color: rgba(0,0,0,0.5);
}

.mapp-modal-content {
    background-color: #fff;
    margin: 5% auto;
    padding: 0;
    border-radius: 8px;
    width: 80%;
    max-width: 600px;
    max-height: 80vh;
    overflow-y: auto;
}

.mapp-modal-header {
    padding: 20px;
    border-bottom: 1px solid #ddd;
    display: flex;
    justify-content: space-between;
    align-items: center;
}

.mapp-modal-header h3 {
    margin: 0;
}

.mapp-modal-close {
    background: none;
    border: none;
    font-size: 24px;
    cursor: pointer;
    color: #666;
}

.mapp-modal-body {
    padding: 20px;
}

.mapp-modal-footer {
    padding: 20px;
    border-top: 1px solid #ddd;
    display: flex;
    justify-content: flex-end;
    gap: 10px;
}

.mapp-form-row {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 20px;
    margin-bottom: 20px;
}

.mapp-form-group {
    margin-bottom: 20px;
}

.mapp-form-group label {
    display: block;
    margin-bottom: 5px;
    font-weight: 600;
}

.mapp-form-group input,
.mapp-form-group select,
.mapp-form-group textarea {
    width: 100%;
    padding: 8px 12px;
    border: 1px solid #ddd;
    border-radius: 4px;
}

@media (max-width: 768px) {
    .mapp-products-header {
        flex-direction: column;
        gap: 15px;
        align-items: stretch;
    }
    
    .mapp-products-filters {
        flex-direction: column;
    }
    
    .mapp-form-row {
        grid-template-columns: 1fr;
    }
    
    .mapp-modal-content {
        width: 95%;
        margin: 10% auto;
    }
}
</style>

<script>
jQuery(document).ready(function($) {
    // Product filtering
    $('#mapp-status-filter, #mapp-search-products').on('change keyup', function() {
        var status = $('#mapp-status-filter').val();
        var search = $('#mapp-search-products').val().toLowerCase();
        
        $('.mapp-product-card').each(function() {
            var $card = $(this);
            var cardStatus = $card.data('status');
            var cardTitle = $card.data('title').toLowerCase();
            
            var statusMatch = !status || cardStatus === status;
            var searchMatch = !search || cardTitle.includes(search);
            
            if (statusMatch && searchMatch) {
                $card.show();
            } else {
                $card.hide();
            }
        });
    });
    
    // Quick edit modal
    $('.mapp-quick-edit').on('click', function() {
        var productId = $(this).data('product-id');
        var $card = $(this).closest('.mapp-product-card');
        
        // Populate modal with product data
        $('#mapp-product-id').val(productId);
        $('#mapp-product-title').val($card.find('.mapp-product-title').text().trim());
        $('#mapp-product-price').val($card.find('.mapp-price').text().replace(/[^0-9.]/g, ''));
        $('#mapp-product-status').val($card.data('status'));
        
        // Show modal
        $('#mapp-quick-edit-modal').show();
    });
    
    // Close modal
    $('.mapp-modal-close, .mapp-modal-cancel').on('click', function() {
        $('#mapp-quick-edit-modal').hide();
    });
    
    // Save quick edit
    $('.mapp-modal-save').on('click', function() {
        var formData = new FormData($('#mapp-quick-edit-form')[0]);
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
                    $('#mapp-quick-edit-modal').hide();
                    location.reload();
                } else {
                    alert(response.data);
                }
            },
            error: function() {
                alert(mappAdmin.strings.error);
            }
        });
    });
    
    // Export products
    $('#mapp-export-products').on('click', function() {
        var formData = new FormData();
        formData.append('action', 'mapp_export_products');
        formData.append('nonce', mappAdmin.nonce);
        
        $.ajax({
            url: mappAdmin.ajaxurl,
            type: 'POST',
            data: formData,
            processData: false,
            contentType: false,
            success: function(response) {
                if (response.success) {
                    // Create download link
                    var link = document.createElement('a');
                    link.href = 'data:text/csv;charset=utf-8,' + encodeURIComponent(response.data);
                    link.download = 'artist-products-' + new Date().toISOString().split('T')[0] + '.csv';
                    link.click();
                }
            }
        });
    });
});
</script> 