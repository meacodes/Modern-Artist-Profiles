<?php
/**
 * Shortcodes for Artist Profiles
 * 
 * Handles frontend shortcodes for artist profiles and archives
 * 
 * @package ModernArtistProfilesPro
 * @copyright 2024 Meacodes.com
 */

namespace ModernArtistProfilesPro;

if (!defined('ABSPATH')) {
    exit;
}

class Shortcodes {
    
    public function __construct() {
        add_shortcode('artist_profile', array($this, 'artist_profile_shortcode'));
        add_shortcode('artists_archive', array($this, 'artists_archive_shortcode'));
        add_action('wp_ajax_mapp_load_more', array($this, 'ajax_load_more'));
        add_action('wp_ajax_nopriv_mapp_load_more', array($this, 'ajax_load_more'));
    }

    /**
     * Artist Profile Shortcode
     */
    public function artist_profile_shortcode($atts) {
        $atts = shortcode_atts(array(
            'artist_id' => 0,
            'artist_slug' => '',
            'show_products' => 'true',
            'show_posts' => 'true',
            'show_donation' => 'true',
            'products_per_page' => 8,
            'posts_per_page' => 8
        ), $atts);

        // Get artist by ID or slug
        $artist = null;
        if ($atts['artist_id']) {
            $artist = get_user_by('ID', $atts['artist_id']);
        } elseif ($atts['artist_slug']) {
            $artist = get_user_by('slug', $atts['artist_slug']);
        } else {
            // Try to get from URL parameter
            $artist_slug = get_query_var('artist_slug');
            if ($artist_slug) {
                $artist = get_user_by('slug', $artist_slug);
            }
        }

        if (!$artist || !in_array('artist', (array) $artist->roles)) {
            return '<p class="mapp-error">' . __('Artist not found.', MAPP_TEXT_DOMAIN) . '</p>';
        }

        ob_start();
        ?>
        <div class="mapp-artist-profile">
            <!-- Profile Header -->
            <section class="mapp-profile-header">
                <div class="mapp-profile-image">
                    <?php
                    $avatar_id = get_user_meta($artist->ID, 'artist_avatar', true);
                    if ($avatar_id) {
                        $avatar_url = wp_get_attachment_image_url($avatar_id, 'medium');
                        echo '<img src="' . esc_url($avatar_url) . '" alt="' . esc_attr($artist->display_name) . '" class="mapp-avatar" />';
                    } else {
                        echo get_avatar($artist->ID, 200, '', '', array('class' => 'mapp-avatar'));
                    }
                    ?>
                </div>
                <div class="mapp-profile-info">
                    <h1 class="mapp-artist-name"><?php echo esc_html($artist->display_name); ?></h1>
                    <div class="mapp-artist-bio">
                        <?php echo wp_kses_post(get_user_meta($artist->ID, 'artist_bio', true)); ?>
                    </div>
                    <div class="mapp-social-links-container">
                        <div class="mapp-social-links">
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
                        if (!empty($donation_url) && $atts['show_donation'] === 'true') :
                        ?>
                        <div class="mapp-donation-button-container">
                            <a href="#mapp-donation-section" class="mapp-donation-link-button">
                                <span class="dashicons dashicons-heart"></span>
                                <?php _e('Donate to this Artist', MAPP_TEXT_DOMAIN); ?>
                            </a>
                        </div>
                        <?php endif; ?>
                    </div>
                </div>
            </section>

            <?php if ($atts['show_products'] === 'true') : ?>
            <!-- Products Section -->
            <section class="mapp-products-section">
                <h2><?php _e('Artworks', MAPP_TEXT_DOMAIN); ?></h2>
                <div class="mapp-products-grid woocommerce" data-artist="<?php echo esc_attr($artist->ID); ?>">
                    <?php
                    // Remove unwanted WooCommerce actions for this specific loop
                    remove_action('woocommerce_before_shop_loop_item_title', 'woocommerce_show_product_loop_sale_flash', 10);
                    remove_action('woocommerce_after_shop_loop_item_title', 'woocommerce_template_loop_rating', 5);
                    remove_action('woocommerce_before_shop_loop_item', 'woocommerce_template_loop_product_link_open', 10);
                    remove_action('woocommerce_after_shop_loop_item', 'woocommerce_template_loop_product_link_close', 5);

                    $products = $this->get_artist_products($artist->ID, $atts['products_per_page']);
                    if ($products->have_posts()) {
                        echo '<ul class="products columns-' . esc_attr(wc_get_loop_prop('columns')) . '">';
                        while ($products->have_posts()) {
                            $products->the_post();
                            wc_get_template(
                                'content-product-mapp.php',
                                array(),
                                '',
                                MAPP_PLUGIN_DIR . 'templates/'
                            );
                        }
                        echo '</ul>';
                        wp_reset_postdata();
                    } else {
                        echo '<p class="mapp-no-products">' . __('No artwork available.', MAPP_TEXT_DOMAIN) . '</p>';
                    }

                    // Restore removed actions
                    add_action('woocommerce_before_shop_loop_item_title', 'woocommerce_show_product_loop_sale_flash', 10);
                    add_action('woocommerce_after_shop_loop_item_title', 'woocommerce_template_loop_rating', 5);
                    add_action('woocommerce_before_shop_loop_item', 'woocommerce_template_loop_product_link_open', 10);
                    add_action('woocommerce_after_shop_loop_item', 'woocommerce_template_loop_product_link_close', 5);
                    ?>
                </div>
                <?php if ($products->max_num_pages > 1) : ?>
                    <button class="mapp-load-more" data-type="products">
                        <?php _e('Load More Artwork', MAPP_TEXT_DOMAIN); ?>
                    </button>
                <?php endif; ?>
            </section>
            <?php endif; ?>

            <?php if ($atts['show_posts'] === 'true') : ?>
            <!-- Blog Posts Section -->
            <section class="mapp-posts-section">
                <h2><?php _e('Blog Posts', MAPP_TEXT_DOMAIN); ?></h2>
                <div class="mapp-posts-grid" data-artist="<?php echo esc_attr($artist->ID); ?>">
                    <?php
                    $posts = $this->get_artist_posts($artist->ID, $atts['posts_per_page']);
                    if ($posts->have_posts()) {
                        while ($posts->have_posts()) {
                            $posts->the_post();
                            ?>
                            <a href="<?php the_permalink(); ?>" class="mapp-post-card-link-wrapper">
                                <article class="mapp-post-card">
                                    <?php if (has_post_thumbnail()) : ?>
                                        <div class="mapp-post-thumbnail">
                                            <?php the_post_thumbnail('medium'); ?>
                                        </div>
                                    <?php endif; ?>
                                    <div class="mapp-post-content">
                                        <h3 class="mapp-post-title">
                                            <?php the_title(); ?>
                                        </h3>
                                        <div class="mapp-post-meta">
                                            <time datetime="<?php echo get_the_date('c'); ?>">
                                                <?php echo get_the_date(); ?>
                                            </time>
                                        </div>
                                        <div class="mapp-post-excerpt">
                                            <?php the_excerpt(); ?>
                                        </div>
                                    </div>
                                </article>
                            </a>
                            <?php
                        }
                        wp_reset_postdata();
                    } else {
                        echo '<p class="mapp-no-posts">' . __('No blog posts available.', MAPP_TEXT_DOMAIN) . '</p>';
                    }
                    ?>
                </div>
                <?php if ($posts->max_num_pages > 1) : ?>
                    <button class="mapp-load-more" data-type="posts">
                        <?php _e('Load More Posts', MAPP_TEXT_DOMAIN); ?>
                    </button>
                <?php endif; ?>
            </section>
            <?php endif; ?>

            <!-- Donation Section -->
            <?php
            $donation_url = get_user_meta($artist->ID, 'artist_donation_url', true);
            $donation_description = get_user_meta($artist->ID, 'artist_donation_description', true);
            $donation_button_text = get_user_meta($artist->ID, 'artist_donation_button_text', true);
            
            if (!empty($donation_url) && (!empty($donation_description) || !empty($donation_button_text)) && $atts['show_donation'] === 'true') :
            ?>
            <section id="mapp-donation-section" class="mapp-donation-section">
                <h2><?php _e('Support This Artist', MAPP_TEXT_DOMAIN); ?></h2>
                <?php if (!empty($donation_description)) : ?>
                    <div class="mapp-donation-description">
                        <?php echo wp_kses_post($donation_description); ?>
                    </div>
                <?php endif; ?>
                <?php if (!empty($donation_button_text)) : ?>
                    <div class="mapp-donation-button-wrapper">
                        <a href="<?php echo esc_url($donation_url); ?>" class="mapp-donation-button" target="_blank" rel="noopener noreferrer">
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
     * Artists Archive Shortcode
     */
    public function artists_archive_shortcode($atts) {
        $atts = shortcode_atts(array(
            'posts_per_page' => 12,
            'orderby' => 'display_name',
            'order' => 'ASC',
            'show_bio' => 'true',
            'show_social' => 'true'
        ), $atts);

        $paged = get_query_var('paged') ? get_query_var('paged') : 1;

        $args = array(
            'role' => 'artist',
            'number' => $atts['posts_per_page'],
            'paged' => $paged,
            'orderby' => $atts['orderby'],
            'order' => $atts['order']
        );

        $artists = new \WP_User_Query($args);

        ob_start();
        ?>
        <div class="mapp-artists-archive">
            <h1><?php _e('Our Artists', MAPP_TEXT_DOMAIN); ?></h1>
            
            <?php if ($artists->get_total() > 0) : ?>
                <div class="mapp-artists-grid">
                    <?php foreach ($artists->get_results() as $artist) : ?>
                        <div class="mapp-artist-card">
                            <div class="mapp-artist-card-image">
                                <?php
                                $avatar_id = get_user_meta($artist->ID, 'artist_avatar', true);
                                if ($avatar_id) {
                                    $avatar_url = wp_get_attachment_image_url($avatar_id, 'medium');
                                    echo '<img src="' . esc_url($avatar_url) . '" alt="' . esc_attr($artist->display_name) . '" class="mapp-avatar" />';
                                } else {
                                    echo get_avatar($artist->ID, 300, '', '', array('class' => 'mapp-avatar'));
                                }
                                ?>
                            </div>
                            <div class="mapp-artist-card-content">
                                <h3 class="mapp-artist-card-name">
                                    <a href="<?php echo esc_url(home_url('/artist/' . $artist->user_nicename)); ?>">
                                        <?php echo esc_html($artist->display_name); ?>
                                    </a>
                                </h3>
                                <?php if ($atts['show_bio'] === 'true') : ?>
                                    <div class="mapp-artist-card-bio">
                                        <?php 
                                        $bio = get_user_meta($artist->ID, 'artist_bio', true);
                                        echo wp_trim_words($bio, 20, '...');
                                        ?>
                                    </div>
                                <?php endif; ?>
                                <?php if ($atts['show_social'] === 'true') : ?>
                                    <div class="mapp-artist-card-social">
                                        <?php
                                        $social_platforms = array(
                                            'instagram' => get_user_meta($artist->ID, 'artist_instagram', true),
                                            'twitter' => get_user_meta($artist->ID, 'artist_twitter', true),
                                            'website' => get_user_meta($artist->ID, 'artist_website', true)
                                        );

                                        foreach ($social_platforms as $platform => $url) {
                                            if (!empty($url)) {
                                                $icon_class = ($platform === 'website') ? 'admin-site-alt3' : $platform;
                                                printf(
                                                    '<a href="%s" class="mapp-social-link map-%s" target="_blank" rel="noopener noreferrer">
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
                                <?php endif; ?>
                                <a href="<?php echo esc_url(home_url('/artist/' . $artist->user_nicename)); ?>" class="mapp-artist-card-link">
                                    <?php _e('View Profile', MAPP_TEXT_DOMAIN); ?>
                                </a>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>

                <!-- Pagination -->
                <?php
                $total_pages = ceil($artists->get_total() / $atts['posts_per_page']);
                if ($total_pages > 1) :
                ?>
                <div class="mapp-pagination">
                    <?php
                    echo paginate_links(array(
                        'base' => str_replace(999999999, '%#%', esc_url(get_pagenum_link(999999999))),
                        'format' => '?paged=%#%',
                        'current' => max(1, $paged),
                        'total' => $total_pages,
                        'prev_text' => __('&laquo; Previous'),
                        'next_text' => __('Next &raquo;'),
                        'type' => 'list'
                    ));
                    ?>
                </div>
                <?php endif; ?>
            <?php else : ?>
                <p class="mapp-no-artists"><?php _e('No artists found.', MAPP_TEXT_DOMAIN); ?></p>
            <?php endif; ?>
        </div>
        <?php
        return ob_get_clean();
    }

    /**
     * AJAX Load More
     */
    public function ajax_load_more() {
        check_ajax_referer('mapp-ajax-nonce', 'nonce');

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

        $products = new \WP_Query($args);
        ob_start();

        if ($products->have_posts()) {
            // Remove unwanted WooCommerce actions for this specific loop
            remove_action('woocommerce_before_shop_loop_item_title', 'woocommerce_show_product_loop_sale_flash', 10);
            remove_action('woocommerce_after_shop_loop_item_title', 'woocommerce_template_loop_rating', 5);
            remove_action('woocommerce_before_shop_loop_item', 'woocommerce_template_loop_product_link_open', 10);
            remove_action('woocommerce_after_shop_loop_item', 'woocommerce_template_loop_product_link_close', 5);

            while ($products->have_posts()) {
                $products->the_post();
                wc_get_template(
                    'content-product-mapp.php',
                    array(),
                    '',
                    MAPP_PLUGIN_DIR . 'templates/'
                );
            }

            // Restore removed actions
            add_action('woocommerce_before_shop_loop_item_title', 'woocommerce_show_product_loop_sale_flash', 10);
            add_action('woocommerce_after_shop_loop_item_title', 'woocommerce_template_loop_rating', 5);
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

        $posts = new \WP_Query($args);
        ob_start();

        if ($posts->have_posts()) {
            while ($posts->have_posts()) {
                $posts->the_post();
                ?>
                <a href="<?php the_permalink(); ?>" class="mapp-post-card-link-wrapper">
                    <article class="mapp-post-card">
                        <?php if (has_post_thumbnail()) : ?>
                            <div class="mapp-post-thumbnail">
                                <?php the_post_thumbnail('medium'); ?>
                            </div>
                        <?php endif; ?>
                        <div class="mapp-post-content">
                            <h3 class="mapp-post-title">
                                <?php the_title(); ?>
                            </h3>
                            <div class="mapp-post-meta">
                                <time datetime="<?php echo get_the_date('c'); ?>">
                                    <?php echo get_the_date(); ?>
                                </time>
                            </div>
                            <div class="mapp-post-excerpt">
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

        $query = new \WP_Query($args);
        $has_more = $query->have_posts();
        wp_reset_postdata();

        return $has_more;
    }

    /**
     * Get artist's products
     */
    private function get_artist_products($artist_id, $posts_per_page = 8) {
        $args = array(
            'post_type' => 'product',
            'post_status' => 'publish',
            'author' => $artist_id,
            'posts_per_page' => $posts_per_page,
            'paged' => get_query_var('paged') ? get_query_var('paged') : 1
        );

        return new \WP_Query($args);
    }

    /**
     * Get artist's posts
     */
    private function get_artist_posts($artist_id, $posts_per_page = 8) {
        $args = array(
            'post_type' => 'post',
            'post_status' => 'publish',
            'author' => $artist_id,
            'posts_per_page' => $posts_per_page,
            'paged' => get_query_var('paged') ? get_query_var('paged') : 1
        );

        return new \WP_Query($args);
    }
} 