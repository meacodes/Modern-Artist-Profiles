<?php
/**
 * Artists Archive Shortcode Handler
 */

if (!defined('ABSPATH')) {
    exit;
}

class MAP_Archive_Shortcode {
    public function __construct() {
        add_shortcode('artists_archive', array($this, 'render_archive_shortcode'));
    }

    /**
     * Render the artists archive shortcode
     */
    public function render_archive_shortcode($atts) {
        $atts = shortcode_atts(array(
            'per_page' => 12,
            'orderby' => 'display_name',
            'order' => 'ASC'
        ), $atts);

        $artists = $this->get_artists($atts['per_page'], $atts['orderby'], $atts['order']);

        if (empty($artists)) {
            return '<p class="map-error">' . __('No artists found.', 'modern-artist-profiles') . '</p>';
        }

        ob_start();
        ?>
        <div class="map-artists-archive">
            <div class="map-artists-grid">
                <?php foreach ($artists as $artist) : ?>
                    <div class="map-artist-card">
                        <div class="map-artist-card-image">
                            <?php echo get_avatar($artist->ID, 300, '', '', array('class' => 'map-avatar')); ?>
                        </div>
                        <div class="map-artist-card-content">
                            <h3 class="map-artist-card-name">
                                <a href="<?php echo esc_url(home_url('/artist-profile/?artist=' . $artist->user_nicename)); ?>">
                                    <?php echo esc_html($artist->display_name); ?>
                                </a>
                            </h3>
                            <div class="map-artist-card-bio">
                                <?php
                                $bio = get_user_meta($artist->ID, 'artist_bio', true);
                                echo wp_trim_words(wp_kses_post($bio), 20, '...');
                                ?>
                            </div>
                            <div class="map-artist-card-social">
                                <?php
                                $social_platforms = array(
                                    'instagram' => get_user_meta($artist->ID, 'artist_instagram', true),
                                    'twitter' => get_user_meta($artist->ID, 'artist_twitter', true),
                                    'linkedin' => get_user_meta($artist->ID, 'artist_linkedin', true),
                                    'youtube' => get_user_meta($artist->ID, 'artist_youtube', true)
                                );

                                foreach ($social_platforms as $platform => $url) {
                                    if (!empty($url)) {
                                        printf(
                                            '<a href="%s" class="map-social-link map-%s" target="_blank" rel="noopener noreferrer">
                                                <span class="dashicons dashicons-%s"></span>
                                            </a>',
                                            esc_url($url),
                                            esc_attr($platform),
                                            esc_attr($platform)
                                        );
                                    }
                                }
                                ?>
                            </div>
                            <a href="<?php echo esc_url(home_url('/artist-profile/?artist=' . $artist->user_nicename)); ?>" class="map-artist-card-link">
                                <?php _e('View Profile', 'modern-artist-profiles'); ?>
                            </a>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
        <?php
        return ob_get_clean();
    }

    /**
     * Get artists with the artist role
     */
    private function get_artists($per_page = 12, $orderby = 'display_name', $order = 'ASC') {
        $args = array(
            'role' => 'artist',
            'number' => $per_page,
            'orderby' => $orderby,
            'order' => $order
        );

        return get_users($args);
    }
}

// Initialize the shortcode
new MAP_Archive_Shortcode(); 