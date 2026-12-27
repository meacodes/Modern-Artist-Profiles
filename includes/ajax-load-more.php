<?php
/**
 * AJAX Load More Handler
 */

if (!defined('ABSPATH')) {
    exit;
}

class MAP_Ajax_Load_More {
    public function __construct() {
        add_action('wp_ajax_map_load_more', array($this, 'handle_load_more'));
        add_action('wp_ajax_nopriv_map_load_more', array($this, 'handle_load_more'));
    }

    /**
     * Handle AJAX load more requests
     */
    public function handle_load_more() {
        check_ajax_referer('map-ajax-nonce', 'nonce');

        $type = isset($_POST['type']) ? sanitize_text_field($_POST['type']) : '';
        $artist_id = isset($_POST['artist_id']) ? intval($_POST['artist_id']) : 0;
        $page = isset($_POST['page']) ? intval($_POST['page']) : 1;

        if (!$artist_id || !in_array($type, array('products', 'posts'))) {
            wp_send_json_error('Invalid request');
        }

        $html = '';
        if ($type === 'products') {
            $html = $this->load_more_products($artist_id, $page);
        } else {
            $html = $this->load_more_posts($artist_id, $page);
        }

        wp_send_json_success(array(
            'html' => $html,
            'has_more' => $this->has_more_items($type, $artist_id, $page)
        ));
    }

    /**
     * Load more products
     */
    private function load_more_products($artist_id, $page) {
        $args = array(
            'post_type' => 'product',
            'post_status' => 'publish',
            'author' => $artist_id,
            'posts_per_page' => 8,
            'paged' => $page
        );

        $products = new WP_Query($args);
        ob_start();

        if ($products->have_posts()) {
            // Remove unwanted WooCommerce actions for this specific loop
            remove_action( 'woocommerce_before_shop_loop_item_title', 'woocommerce_show_product_loop_sale_flash', 10 );
            remove_action( 'woocommerce_after_shop_loop_item_title', 'woocommerce_template_loop_rating', 5 );
            // Ensure the default product link is not added by WooCommerce, as we have a full card link
            remove_action('woocommerce_before_shop_loop_item', 'woocommerce_template_loop_product_link_open', 10);
            remove_action('woocommerce_after_shop_loop_item', 'woocommerce_template_loop_product_link_close', 5);

            while ($products->have_posts()) {
                $products->the_post();
                wc_get_template(
                    'content-product-map.php',
                    array(),
                    '',
                    MAP_PLUGIN_DIR . 'templates/'
                );
            }

            // Restore removed actions
            add_action( 'woocommerce_before_shop_loop_item_title', 'woocommerce_show_product_loop_sale_flash', 10 );
            add_action( 'woocommerce_after_shop_loop_item_title', 'woocommerce_template_loop_rating', 5 );
            add_action('woocommerce_before_shop_loop_item', 'woocommerce_template_loop_product_link_open', 10);
            add_action('woocommerce_after_shop_loop_item', 'woocommerce_template_loop_product_link_close', 5);
        }

        wp_reset_postdata();
        return ob_get_clean();
    }

    /**
     * Load more posts
     */
    private function load_more_posts($artist_id, $page) {
        $args = array(
            'post_type' => 'post',
            'post_status' => 'publish',
            'author' => $artist_id,
            'posts_per_page' => 8,
            'paged' => $page
        );

        $posts = new WP_Query($args);
        ob_start();

        if ($posts->have_posts()) {
            while ($posts->have_posts()) {
                $posts->the_post();
                ?>
                <a href="<?php the_permalink(); ?>" class="map-post-card-link-wrapper">
                <article class="map-post-card">
                    <?php if (has_post_thumbnail()) : ?>
                        <div class="map-post-thumbnail">
                            <?php the_post_thumbnail('medium'); ?>
                        </div>
                    <?php endif; ?>
                    <div class="map-post-content">
                        <h3 class="map-post-title">
                                <?php the_title(); ?>
                        </h3>
                        <div class="map-post-meta">
                            <time datetime="<?php echo get_the_date('c'); ?>">
                                <?php echo get_the_date(); ?>
                            </time>
                        </div>
                        <div class="map-post-excerpt">
                            <?php the_excerpt(); ?>
                        </div>
                    </div>
                </article>
                </a>
                <?php
            }
        }

        wp_reset_postdata();
        return ob_get_clean();
    }

    /**
     * Check if there are more items to load
     */
    private function has_more_items($type, $artist_id, $current_page) {
        $args = array(
            'post_type' => $type === 'products' ? 'product' : 'post',
            'post_status' => 'publish',
            'author' => $artist_id,
            'posts_per_page' => 8,
            'paged' => $current_page + 1
        );

        $query = new WP_Query($args);
        $has_more = $query->have_posts();
        wp_reset_postdata();

        return $has_more;
    }
}

// Initialize the AJAX handler
new MAP_Ajax_Load_More(); 