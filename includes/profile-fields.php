<?php
/**
 * Profile Fields Handler
 * 
 * Extends WordPress user profile with custom fields for artists
 */

if (!defined('ABSPATH')) {
    exit;
}

class MAP_Profile_Fields {
    public function __construct() {
        add_action('show_user_profile', array($this, 'add_custom_profile_fields'));
        add_action('edit_user_profile', array($this, 'add_custom_profile_fields'));
        add_action('personal_options_update', array($this, 'save_custom_profile_fields'));
        add_action('edit_user_profile_update', array($this, 'save_custom_profile_fields'));
    }

    /**
     * Add custom fields to user profile
     */
    public function add_custom_profile_fields($user) {
        // Only show for users with artist role
        if (!in_array('artist', (array) $user->roles)) {
            return;
        }
        ?>
        <h3><?php _e('Artist Profile Information', 'modern-artist-profiles'); ?></h3>
        <table class="form-table">
            <tr>
                <th><label for="artist_bio"><?php _e('Biography', 'modern-artist-profiles'); ?></label></th>
                <td>
                    <textarea name="artist_bio" id="artist_bio" rows="5" class="regular-text"><?php echo esc_textarea(get_user_meta($user->ID, 'artist_bio', true)); ?></textarea>
                    <p class="description"><?php _e('Tell us about yourself and your art.', 'modern-artist-profiles'); ?></p>
                </td>
            </tr>
            <tr>
                <th><label for="artist_instagram"><?php _e('Instagram URL', 'modern-artist-profiles'); ?></label></th>
                <td>
                    <input type="url" name="artist_instagram" id="artist_instagram" value="<?php echo esc_url(get_user_meta($user->ID, 'artist_instagram', true)); ?>" class="regular-text" />
                </td>
            </tr>
            <tr>
                <th><label for="artist_twitter"><?php _e('Twitter URL', 'modern-artist-profiles'); ?></label></th>
                <td>
                    <input type="url" name="artist_twitter" id="artist_twitter" value="<?php echo esc_url(get_user_meta($user->ID, 'artist_twitter', true)); ?>" class="regular-text" />
                </td>
            </tr>
            <tr>
                <th><label for="artist_linkedin"><?php _e('LinkedIn URL', 'modern-artist-profiles'); ?></label></th>
                <td>
                    <input type="url" name="artist_linkedin" id="artist_linkedin" value="<?php echo esc_url(get_user_meta($user->ID, 'artist_linkedin', true)); ?>" class="regular-text" />
                </td>
            </tr>
            <tr>
                <th><label for="artist_website"><?php _e('Personal Website', 'modern-artist-profiles'); ?></label></th>
                <td>
                    <input type="url" name="artist_website" id="artist_website" value="<?php echo esc_url(get_user_meta($user->ID, 'artist_website', true)); ?>" class="regular-text" />
                </td>
            </tr>
            <tr>
                <th><label for="artist_youtube"><?php _e('YouTube URL', 'modern-artist-profiles'); ?></label></th>
                <td>
                    <input type="url" name="artist_youtube" id="artist_youtube" value="<?php echo esc_url(get_user_meta($user->ID, 'artist_youtube', true)); ?>" class="regular-text" />
                </td>
            </tr>
            <tr>
                <th><label for="artist_donation_description"><?php _e('Donation Description', 'modern-artist-profiles'); ?></label></th>
                <td>
                    <textarea name="artist_donation_description" id="artist_donation_description" rows="4" class="regular-text"><?php echo esc_textarea(get_user_meta($user->ID, 'artist_donation_description', true)); ?></textarea>
                    <p class="description"><?php _e('Explain why you need donations and how they will help your art.', 'modern-artist-profiles'); ?></p>
                </td>
            </tr>
            <tr>
                <th><label for="artist_donation_button_text"><?php _e('Donation Button Text', 'modern-artist-profiles'); ?></label></th>
                <td>
                    <input type="text" name="artist_donation_button_text" id="artist_donation_button_text" value="<?php echo esc_attr(get_user_meta($user->ID, 'artist_donation_button_text', true)); ?>" class="regular-text" placeholder="Donate with NowPayment" />
                    <p class="description"><?php _e('The text that will appear on your donation button.', 'modern-artist-profiles'); ?></p>
                </td>
            </tr>
            <tr>
                <th><label for="artist_donation_url"><?php _e('Donation URL', 'modern-artist-profiles'); ?></label></th>
                <td>
                    <input type="url" name="artist_donation_url" id="artist_donation_url" value="<?php echo esc_url(get_user_meta($user->ID, 'artist_donation_url', true)); ?>" class="regular-text" />
                    <p class="description"><?php _e('The URL where visitors can donate to support your art.', 'modern-artist-profiles'); ?></p>
                </td>
            </tr>
        </table>
        <?php
    }

    /**
     * Save custom profile fields
     */
    public function save_custom_profile_fields($user_id) {
        if (!current_user_can('edit_user', $user_id)) {
            return false;
        }

        $fields = array(
            'artist_bio',
            'artist_instagram',
            'artist_twitter',
            'artist_linkedin',
            'artist_website',
            'artist_youtube',
            'artist_donation_description',
            'artist_donation_button_text',
            'artist_donation_url'
        );

        foreach ($fields as $field) {
            if (isset($_POST[$field])) {
                $value = sanitize_text_field($_POST[$field]);
                if ($field === 'artist_bio' || $field === 'artist_donation_description') {
                    $value = wp_kses_post($_POST[$field]);
                } elseif (strpos($field, 'url') !== false || $field === 'artist_website' || $field === 'artist_donation_url') {
                    $value = esc_url_raw($_POST[$field]);
                }
                update_user_meta($user_id, $field, $value);
            }
        }
    }
}

// Initialize the profile fields
new MAP_Profile_Fields(); 