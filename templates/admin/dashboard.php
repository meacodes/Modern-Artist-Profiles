<?php
/**
 * Artist Dashboard Template
 * 
 * @package ModernArtistProfilesPro
 * @copyright 2024 Meacodes.com
 */

if (!defined('ABSPATH')) {
    exit;
}
?>

<div class="wrap mapp-dashboard">
    <h1><?php _e('Artist Dashboard', MAPP_TEXT_DOMAIN); ?></h1>
    
    <div class="mapp-dashboard-welcome">
        <h2><?php printf(__('Welcome back, %s!', MAPP_TEXT_DOMAIN), $user->display_name); ?></h2>
        <p><?php _e('Here\'s an overview of your artist activity and sales performance.', MAPP_TEXT_DOMAIN); ?></p>
    </div>

    <!-- Statistics Cards -->
    <div class="mapp-stats-grid">
        <div class="mapp-stat-card">
            <div class="stat-icon">
                <span class="dashicons dashicons-products"></span>
            </div>
            <div class="stat-content">
                <h3><?php echo number_format($total_products); ?></h3>
                <p><?php _e('Total Products', MAPP_TEXT_DOMAIN); ?></p>
            </div>
        </div>

        <div class="mapp-stat-card">
            <div class="stat-icon">
                <span class="dashicons dashicons-chart-line"></span>
            </div>
            <div class="stat-content">
                <h3><?php echo wc_price($total_sales); ?></h3>
                <p><?php _e('Total Sales', MAPP_TEXT_DOMAIN); ?></p>
            </div>
        </div>

        <div class="mapp-stat-card">
            <div class="stat-icon">
                <span class="dashicons dashicons-calendar-alt"></span>
            </div>
            <div class="stat-content">
                <h3><?php echo wc_price($monthly_sales); ?></h3>
                <p><?php _e('This Month', MAPP_TEXT_DOMAIN); ?></p>
            </div>
        </div>

        <div class="mapp-stat-card">
            <div class="stat-icon">
                <span class="dashicons dashicons-cart"></span>
            </div>
            <div class="stat-content">
                <h3><?php echo count($recent_orders); ?></h3>
                <p><?php _e('Recent Orders', MAPP_TEXT_DOMAIN); ?></p>
            </div>
        </div>
    </div>

    <!-- Quick Actions -->
    <div class="mapp-quick-actions">
        <h3><?php _e('Quick Actions', MAPP_TEXT_DOMAIN); ?></h3>
        <div class="mapp-action-buttons">
            <a href="<?php echo admin_url('post-new.php?post_type=product'); ?>" class="button button-primary">
                <span class="dashicons dashicons-plus"></span>
                <?php _e('Add New Product', MAPP_TEXT_DOMAIN); ?>
            </a>
            <a href="<?php echo admin_url('admin.php?page=artist-products'); ?>" class="button">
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
            <a href="<?php echo admin_url('admin.php?page=artist-profile-settings'); ?>" class="button">
                <span class="dashicons dashicons-admin-users"></span>
                <?php _e('Profile Settings', MAPP_TEXT_DOMAIN); ?>
            </a>
        </div>
    </div>

    <!-- Recent Orders -->
    <div class="mapp-recent-orders">
        <h3><?php _e('Recent Orders', MAPP_TEXT_DOMAIN); ?></h3>
        <?php if (!empty($recent_orders)) : ?>
            <table class="wp-list-table widefat fixed striped">
                <thead>
                    <tr>
                        <th><?php _e('Order', MAPP_TEXT_DOMAIN); ?></th>
                        <th><?php _e('Date', MAPP_TEXT_DOMAIN); ?></th>
                        <th><?php _e('Status', MAPP_TEXT_DOMAIN); ?></th>
                        <th><?php _e('Total', MAPP_TEXT_DOMAIN); ?></th>
                        <th><?php _e('Actions', MAPP_TEXT_DOMAIN); ?></th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($recent_orders as $order) : ?>
                        <tr>
                            <td>
                                <strong>#<?php echo $order->get_order_number(); ?></strong>
                            </td>
                            <td>
                                <?php echo $order->get_date_created()->date_i18n('M j, Y'); ?>
                            </td>
                            <td>
                                <span class="order-status status-<?php echo $order->get_status(); ?>">
                                    <?php echo wc_get_order_status_name($order->get_status()); ?>
                                </span>
                            </td>
                            <td>
                                <strong><?php echo $order->get_formatted_order_total(); ?></strong>
                            </td>
                            <td>
                                <a href="<?php echo admin_url('admin.php?page=artist-orders&order_id=' . $order->get_id()); ?>" class="button button-small">
                                    <?php _e('View', MAPP_TEXT_DOMAIN); ?>
                                </a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
            <p class="mapp-view-all">
                <a href="<?php echo admin_url('admin.php?page=artist-orders'); ?>" class="button">
                    <?php _e('View All Orders', MAPP_TEXT_DOMAIN); ?>
                </a>
            </p>
        <?php else : ?>
            <p><?php _e('No recent orders found.', MAPP_TEXT_DOMAIN); ?></p>
        <?php endif; ?>
    </div>

    <!-- Top Products -->
    <div class="mapp-top-products">
        <h3><?php _e('Top Selling Products', MAPP_TEXT_DOMAIN); ?></h3>
        <?php if (!empty($top_products)) : ?>
            <table class="wp-list-table widefat fixed striped">
                <thead>
                    <tr>
                        <th><?php _e('Product', MAPP_TEXT_DOMAIN); ?></th>
                        <th><?php _e('Sales Count', MAPP_TEXT_DOMAIN); ?></th>
                        <th><?php _e('Total Quantity', MAPP_TEXT_DOMAIN); ?></th>
                        <th><?php _e('Actions', MAPP_TEXT_DOMAIN); ?></th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($top_products as $product) : ?>
                        <tr>
                            <td>
                                <strong><?php echo esc_html($product->post_title); ?></strong>
                            </td>
                            <td>
                                <?php echo number_format($product->sales_count); ?>
                            </td>
                            <td>
                                <?php echo number_format($product->total_quantity); ?>
                            </td>
                            <td>
                                <a href="<?php echo get_edit_post_link($product->ID); ?>" class="button button-small">
                                    <?php _e('Edit', MAPP_TEXT_DOMAIN); ?>
                                </a>
                                <a href="<?php echo get_permalink($product->ID); ?>" class="button button-small" target="_blank">
                                    <?php _e('View', MAPP_TEXT_DOMAIN); ?>
                                </a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php else : ?>
            <p><?php _e('No products found.', MAPP_TEXT_DOMAIN); ?></p>
        <?php endif; ?>
    </div>

    <!-- Performance Summary -->
    <div class="mapp-performance-summary">
        <h3><?php _e('Performance Summary', MAPP_TEXT_DOMAIN); ?></h3>
        <div class="mapp-performance-grid">
            <div class="mapp-performance-item">
                <h4><?php _e('Sales Growth', MAPP_TEXT_DOMAIN); ?></h4>
                <p class="performance-value">
                    <?php 
                    $last_month = $this->get_artist_monthly_sales($user->ID, date('Y-m', strtotime('-1 month')));
                    if ($last_month > 0) {
                        $growth = (($monthly_sales - $last_month) / $last_month) * 100;
                        echo sprintf('%.1f%%', $growth);
                    } else {
                        echo '0%';
                    }
                    ?>
                </p>
                <p class="performance-label"><?php _e('vs Last Month', MAPP_TEXT_DOMAIN); ?></p>
            </div>

            <div class="mapp-performance-item">
                <h4><?php _e('Average Order Value', MAPP_TEXT_DOMAIN); ?></h4>
                <p class="performance-value">
                    <?php 
                    if (count($recent_orders) > 0) {
                        $total_value = 0;
                        foreach ($recent_orders as $order) {
                            $total_value += $order->get_total();
                        }
                        echo wc_price($total_value / count($recent_orders));
                    } else {
                        echo wc_price(0);
                    }
                    ?>
                </p>
                <p class="performance-label"><?php _e('Per Order', MAPP_TEXT_DOMAIN); ?></p>
            </div>

            <div class="mapp-performance-item">
                <h4><?php _e('Product Performance', MAPP_TEXT_DOMAIN); ?></h4>
                <p class="performance-value">
                    <?php 
                    if ($total_products > 0) {
                        $active_products = $this->get_artist_product_count($user->ID);
                        echo number_format(($active_products / $total_products) * 100, 1) . '%';
                    } else {
                        echo '0%';
                    }
                    ?>
                </p>
                <p class="performance-label"><?php _e('Active Products', MAPP_TEXT_DOMAIN); ?></p>
            </div>
        </div>
    </div>
</div>

<style>
.mapp-dashboard {
    margin: 20px 0;
}

.mapp-dashboard-welcome {
    background: #fff;
    padding: 20px;
    border-radius: 8px;
    margin-bottom: 20px;
    border-left: 4px solid #0073aa;
}

.mapp-stats-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
    gap: 20px;
    margin-bottom: 30px;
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
}

.mapp-action-buttons {
    display: flex;
    gap: 10px;
    flex-wrap: wrap;
}

.mapp-action-buttons .button {
    display: flex;
    align-items: center;
    gap: 5px;
}

.mapp-recent-orders,
.mapp-top-products,
.mapp-performance-summary {
    background: #fff;
    padding: 20px;
    border-radius: 8px;
    margin-bottom: 20px;
}

.mapp-view-all {
    text-align: center;
    margin-top: 15px;
}

.order-status {
    padding: 4px 8px;
    border-radius: 4px;
    font-size: 12px;
    font-weight: bold;
    text-transform: uppercase;
}

.status-completed {
    background: #d4edda;
    color: #155724;
}

.status-processing {
    background: #fff3cd;
    color: #856404;
}

.status-pending {
    background: #f8d7da;
    color: #721c24;
}

.mapp-performance-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
    gap: 20px;
    margin-top: 15px;
}

.mapp-performance-item {
    text-align: center;
    padding: 15px;
    background: #f8f9fa;
    border-radius: 6px;
}

.mapp-performance-item h4 {
    margin: 0 0 10px 0;
    color: #333;
}

.performance-value {
    font-size: 24px;
    font-weight: bold;
    color: #0073aa;
    margin: 0;
}

.performance-label {
    margin: 5px 0 0 0;
    color: #666;
    font-size: 12px;
}
</style> 