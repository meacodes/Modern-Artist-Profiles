<?php
/**
 * Artist Profile Shortcode Handler
 */

if (!defined('ABSPATH')) {
    exit;
}

class MAP_Profile_Shortcode {
    public function __construct() {
        add_shortcode('artist_profile', array($this, 'render_profile_shortcode'));
    }

    /**
     * Render the artist profile shortcode
     */
    public function render_profile_shortcode($atts) {
        // Get artist from query parameter
        $artist_slug = isset($_GET['artist']) ? sanitize_text_field($_GET['artist']) : '';
        if (!$artist_slug) {
            return '<p class="map-error">' . __('Artist not found.', 'modern-artist-profiles') . '</p>';
        }

        $artist = get_user_by('slug', $artist_slug);
        if (!$artist || !in_array('artist', (array) $artist->roles)) {
            return '<p class="map-error">' . __('Artist not found.', 'modern-artist-profiles') . '</p>';
        }

        ob_start();
        ?>
        <div class="map-artist-profile">
            <!-- Basic Info Section -->
            <section class="map-profile-header">
                <div class="map-profile-image">
                    <?php echo get_avatar($artist->ID, 200, '', '', array('class' => 'map-avatar')); ?>
                </div>
                <div class="map-profile-info">
                    <h1 class="map-artist-name"><?php echo esc_html($artist->display_name); ?></h1>
                    <div class="map-artist-bio">
                        <?php echo wp_kses_post(get_user_meta($artist->ID, 'artist_bio', true)); ?>
                    </div>
                    <div class="map-social-links-container">
                        <div class="map-social-links">
                            <?php
                            $social_platforms = array(
                                'instagram' => get_user_meta($artist->ID, 'artist_instagram', true),
                                'twitter' => get_user_meta($artist->ID, 'artist_twitter', true),
                                'linkedin' => get_user_meta($artist->ID, 'artist_linkedin', true),
                                'website' => get_user_meta($artist->ID, 'artist_website', true),
                                'youtube' => get_user_meta($artist->ID, 'artist_youtube', true)
                            );

                            foreach ($social_platforms as $platform => $url) {
                                if (!empty($url)) {
                                    $icon_class = ($platform === 'website') ? 'admin-site-alt3' : $platform;
                                    printf(
                                        '<a href="%s" class="map-social-link map-%s" target="_blank" rel="noopener noreferrer">
                                            <span class="dashicons dashicons-%s"></span>
                                        </a>',
                                        esc_url($url),
                                        esc_attr($platform),
                                        esc_attr($icon_class)
                                    );
                                }
                            }
                            ?>
                        </div>
                        
                        <?php
                        // Add donation button if donation URL is set
                        $donation_url = get_user_meta($artist->ID, 'artist_donation_url', true);
                        if (!empty($donation_url)) :
                        ?>
                        <div class="map-donation-button-container">
                            <a href="#map-donation-section" class="map-donation-link-button">
                                <span class="dashicons dashicons-heart"></span>
                                <?php _e('Donate to this Artist', 'modern-artist-profiles'); ?>
                            </a>
                        </div>
                        <?php endif; ?>
                    </div>
                </div>
            </section>

            <!-- Products Section -->
            <section class="map-products-section">
                <h2><?php _e('Artworks', 'modern-artist-profiles'); ?></h2>
                <div class="map-products-grid woocommerce" data-artist="<?php echo esc_attr($artist->ID); ?>">
                    <?php
                    // Remove unwanted WooCommerce actions for this specific loop
                    remove_action( 'woocommerce_before_shop_loop_item_title', 'woocommerce_show_product_loop_sale_flash', 10 );
                    remove_action( 'woocommerce_after_shop_loop_item_title', 'woocommerce_template_loop_rating', 5 );
                    // Ensure the default product link is not added by WooCommerce, as we have a full card link
                    remove_action('woocommerce_before_shop_loop_item', 'woocommerce_template_loop_product_link_open', 10);
                    remove_action('woocommerce_after_shop_loop_item', 'woocommerce_template_loop_product_link_close', 5);

                    $products = $this->get_artist_products($artist->ID, 8);
                    if ($products->have_posts()) {
                        echo '<ul class="products columns-' . esc_attr( wc_get_loop_prop( 'columns' ) ) . '">';
                        while ($products->have_posts()) {
                            $products->the_post();
                            wc_get_template(
                                'content-product-map.php',
                                array(),
                                '',
                                MAP_PLUGIN_DIR . 'templates/'
                            );
                        }
                        echo '</ul>';
                        wp_reset_postdata();
                    } else {
                        echo '<p class="map-no-products">' . __('No artwork available.', 'modern-artist-profiles') . '</p>';
                    }

                    // Restore removed actions if they were globally removed, or ensure they are scoped
                    add_action( 'woocommerce_before_shop_loop_item_title', 'woocommerce_show_product_loop_sale_flash', 10 );
                    add_action( 'woocommerce_after_shop_loop_item_title', 'woocommerce_template_loop_rating', 5 );
                    add_action('woocommerce_before_shop_loop_item', 'woocommerce_template_loop_product_link_open', 10);
                    add_action('woocommerce_after_shop_loop_item', 'woocommerce_template_loop_product_link_close', 5);
                    ?>
                </div>
                <?php if ($products->max_num_pages > 1) : ?>
                    <button class="map-load-more" data-type="products">
                        <?php _e('Load More Artwork', 'modern-artist-profiles'); ?>
                    </button>
                <?php endif; ?>
            </section>

            <!-- Blog Posts Section -->
            <section class="map-posts-section">
                <h2><?php _e('Blog Posts', 'modern-artist-profiles'); ?></h2>
                <div class="map-posts-grid" data-artist="<?php echo esc_attr($artist->ID); ?>">
                    <?php
                    $posts = $this->get_artist_posts($artist->ID, 8);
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
                        wp_reset_postdata();
                    } else {
                        echo '<p class="map-no-posts">' . __('No blog posts available.', 'modern-artist-profiles') . '</p>';
                    }
                    ?>
                </div>
                <?php if ($posts->max_num_pages > 1) : ?>
                    <button class="map-load-more" data-type="posts">
                        <?php _e('Load More Posts', 'modern-artist-profiles'); ?>
                    </button>
                <?php endif; ?>
            </section>

            <!-- Donation Section -->
            <?php
            $donation_url = get_user_meta($artist->ID, 'artist_donation_url', true);
            $donation_description = get_user_meta($artist->ID, 'artist_donation_description', true);
            $donation_button_text = get_user_meta($artist->ID, 'artist_donation_button_text', true);
            
            if (!empty($donation_url) && (!empty($donation_description) || !empty($donation_button_text))) :
            ?>
            <section id="map-donation-section" class="map-donation-section">
                <h2><?php _e('Support This Artist', 'modern-artist-profiles'); ?></h2>
                <?php if (!empty($donation_description)) : ?>
                    <div class="map-donation-description">
                        <?php echo wp_kses_post($donation_description); ?>
                    </div>
                <?php endif; ?>
                <?php if (!empty($donation_button_text)) : ?>
                    <div class="map-donation-button-wrapper">
                        <a href="<?php echo esc_url($donation_url); ?>" class="map-donation-button" target="_blank" rel="noopener noreferrer">
                            <span class="dashicons dashicons-heart"></span>
                            <?php echo esc_html($donation_button_text); ?>
                        </a>
                    </div>
                <?php endif; ?>
            </section>
            <?php endif; ?>
        </div>
        <?php
        return ob_get_clean();
    }

    /**
     * Get artist's WooCommerce products
     */
    private function get_artist_products($artist_id, $posts_per_page = 8) {
        $args = array(
            'post_type' => 'product',
            'post_status' => 'publish',
            'author' => $artist_id,
            'posts_per_page' => $posts_per_page,
            'paged' => get_query_var('paged') ? get_query_var('paged') : 1
        );

        return new WP_Query($args);
    }

    /**
     * Get artist's blog posts
     */
    private function get_artist_posts($artist_id, $posts_per_page = 8) {
        $args = array(
            'post_type' => 'post',
            'post_status' => 'publish',
            'author' => $artist_id,
            'posts_per_page' => $posts_per_page,
            'paged' => get_query_var('paged') ? get_query_var('paged') : 1
        );

        return new WP_Query($args);
    }
}

// Initialize the shortcode
new MAP_Profile_Shortcode(); 