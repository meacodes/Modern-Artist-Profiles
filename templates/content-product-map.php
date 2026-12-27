<?php
/**
 * Custom WooCommerce product loop content for Modern Artist Profiles.
 *
 * This template can be overridden by copying it to yourtheme/modern-artist-profiles/content-product-map.php.
 */

defined( 'ABSPATH' ) || exit;

global $product;

// Ensure visibility.
if ( empty( $product ) || ! $product->is_visible() ) {
    return;
}
?>
<li <?php wc_product_class( 'map-product-item', $product ); ?>>
    <a href="<?php echo esc_url( get_permalink( $product->get_id() ) ); ?>" class="map-product-card-link-wrapper">
        <?php
        /**
         * Hook: woocommerce_before_shop_loop_item_title.
         *
         * @hooked woocommerce_template_loop_product_thumbnail - 10
         * @hooked woocommerce_show_product_loop_sale_flash - 10 (removed via action in shortcode handler)
         */
        do_action( 'woocommerce_before_shop_loop_item_title' );
        ?>
        <div class="map-product-card-content">
            <?php
            /**
             * Hook: woocommerce_shop_loop_item_title.
             *
             * @hooked woocommerce_template_loop_product_title - 10
             */
            do_action( 'woocommerce_shop_loop_item_title' );

            /**
             * Hook: woocommerce_after_shop_loop_item_title.
             *
             * @hooked woocommerce_template_loop_rating - 5 (removed via action in shortcode handler)
             * @hooked woocommerce_template_loop_price - 10
             */
            do_action( 'woocommerce_after_shop_loop_item_title' );
            ?>
        </div>
    </a>
    <?php
    /**
     * Hook: woocommerce_after_shop_loop_item.
     *
     * @hooked woocommerce_template_loop_product_link_close - 5 (this hook is naturally not part of our <a> wrapper)
     * @hooked woocommerce_template_loop_add_to_cart - 10
     */
    do_action( 'woocommerce_after_shop_loop_item' );
    ?>
</li> 