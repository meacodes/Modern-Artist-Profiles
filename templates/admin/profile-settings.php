<?php
/**
 * Artist Profile Settings Template
 * 
 * @package ModernArtistProfilesPro
 * @copyright 2024 Meacodes.com
 */

if (!defined('ABSPATH')) {
    exit;
}
?>

<div class="wrap mapp-profile-settings">
    <h1><?php _e('Profile Settings', MAPP_TEXT_DOMAIN); ?></h1>
    
    <?php if (isset($_GET['updated']) && $_GET['updated'] === 'true') : ?>
        <div class="notice notice-success">
            <p><?php _e('Profile settings updated successfully!', MAPP_TEXT_DOMAIN); ?></p>
        </div>
    <?php endif; ?>

    <form method="post" action="" enctype="multipart/form-data" class="mapp-profile-form">
        <?php wp_nonce_field('mapp_profile_settings', 'mapp_profile_nonce'); ?>
        
        <div class="mapp-profile-sections">
            <!-- Basic Information -->
            <div class="mapp-profile-section">
                <h2><?php _e('Basic Information', MAPP_TEXT_DOMAIN); ?></h2>
                
                <div class="mapp-form-row">
                    <div class="mapp-form-group">
                        <label for="display_name"><?php _e('Display Name', MAPP_TEXT_DOMAIN); ?></label>
                        <input type="text" id="display_name" name="display_name" value="<?php echo esc_attr($profile_data['user_info']->display_name); ?>" class="regular-text" />
                    </div>
                    
                    <div class="mapp-form-group">
                        <label for="user_email"><?php _e('Email Address', MAPP_TEXT_DOMAIN); ?></label>
                        <input type="email" id="user_email" name="user_email" value="<?php echo esc_attr($profile_data['user_info']->user_email); ?>" class="regular-text" />
                    </div>
                </div>

                <div class="mapp-form-group">
                    <label for="artist_bio"><?php _e('Artist Biography', MAPP_TEXT_DOMAIN); ?></label>
                    <textarea id="artist_bio" name="artist_bio" rows="6" class="large-text"><?php echo esc_textarea($profile_data['artist_bio']); ?></textarea>
                    <p class="description"><?php _e('Tell visitors about yourself and your art. This will be displayed on your public profile.', MAPP_TEXT_DOMAIN); ?></p>
                </div>

                <div class="mapp-form-group">
                    <label for="artist_avatar"><?php _e('Profile Picture', MAPP_TEXT_DOMAIN); ?></label>
                    <div class="mapp-avatar-upload">
                        <?php 
                        $avatar_id = $profile_data['artist_avatar'];
                        if ($avatar_id) {
                            $avatar_url = wp_get_attachment_image_url($avatar_id, 'thumbnail');
                            echo '<img src="' . esc_url($avatar_url) . '" alt="Profile Picture" class="mapp-current-avatar" />';
                        }
                        ?>
                        <input type="file" id="artist_avatar" name="artist_avatar" accept="image/*" />
                        <p class="description"><?php _e('Upload a profile picture. Recommended size: 300x300 pixels.', MAPP_TEXT_DOMAIN); ?></p>
                    </div>
                </div>
            </div>

            <!-- Contact Information -->
            <div class="mapp-profile-section">
                <h2><?php _e('Contact Information', MAPP_TEXT_DOMAIN); ?></h2>
                
                <div class="mapp-form-row">
                    <div class="mapp-form-group">
                        <label for="artist_contact_email"><?php _e('Contact Email', MAPP_TEXT_DOMAIN); ?></label>
                        <input type="email" id="artist_contact_email" name="artist_contact_email" value="<?php echo esc_attr($profile_data['artist_contact_email']); ?>" class="regular-text" />
                        <p class="description"><?php _e('Email address for business inquiries (different from your login email).', MAPP_TEXT_DOMAIN); ?></p>
                    </div>
                    
                    <div class="mapp-form-group">
                        <label for="artist_phone"><?php _e('Phone Number', MAPP_TEXT_DOMAIN); ?></label>
                        <input type="tel" id="artist_phone" name="artist_phone" value="<?php echo esc_attr($profile_data['artist_phone']); ?>" class="regular-text" />
                    </div>
                </div>

                <div class="mapp-form-group">
                    <label for="artist_address"><?php _e('Address', MAPP_TEXT_DOMAIN); ?></label>
                    <input type="text" id="artist_address" name="artist_address" value="<?php echo esc_attr($profile_data['artist_address']); ?>" class="regular-text" />
                </div>

                <div class="mapp-form-row">
                    <div class="mapp-form-group">
                        <label for="artist_city"><?php _e('City', MAPP_TEXT_DOMAIN); ?></label>
                        <input type="text" id="artist_city" name="artist_city" value="<?php echo esc_attr($profile_data['artist_city']); ?>" class="regular-text" />
                    </div>
                    
                    <div class="mapp-form-group">
                        <label for="artist_state"><?php _e('State/Province', MAPP_TEXT_DOMAIN); ?></label>
                        <input type="text" id="artist_state" name="artist_state" value="<?php echo esc_attr($profile_data['artist_state']); ?>" class="regular-text" />
                    </div>
                </div>

                <div class="mapp-form-row">
                    <div class="mapp-form-group">
                        <label for="artist_country"><?php _e('Country', MAPP_TEXT_DOMAIN); ?></label>
                        <input type="text" id="artist_country" name="artist_country" value="<?php echo esc_attr($profile_data['artist_country']); ?>" class="regular-text" />
                    </div>
                    
                    <div class="mapp-form-group">
                        <label for="artist_postal_code"><?php _e('Postal Code', MAPP_TEXT_DOMAIN); ?></label>
                        <input type="text" id="artist_postal_code" name="artist_postal_code" value="<?php echo esc_attr($profile_data['artist_postal_code']); ?>" class="regular-text" />
                    </div>
                </div>
            </div>

            <!-- Social Media Links -->
            <div class="mapp-profile-section">
                <h2><?php _e('Social Media & Website', MAPP_TEXT_DOMAIN); ?></h2>
                
                <div class="mapp-form-row">
                    <div class="mapp-form-group">
                        <label for="artist_website"><?php _e('Personal Website', MAPP_TEXT_DOMAIN); ?></label>
                        <input type="url" id="artist_website" name="artist_website" value="<?php echo esc_url($profile_data['artist_website']); ?>" class="regular-text" placeholder="https://yourwebsite.com" />
                    </div>
                    
                    <div class="mapp-form-group">
                        <label for="artist_instagram"><?php _e('Instagram URL', MAPP_TEXT_DOMAIN); ?></label>
                        <input type="url" id="artist_instagram" name="artist_instagram" value="<?php echo esc_url($profile_data['artist_instagram']); ?>" class="regular-text" placeholder="https://instagram.com/yourusername" />
                    </div>
                </div>

                <div class="mapp-form-row">
                    <div class="mapp-form-group">
                        <label for="artist_twitter"><?php _e('Twitter URL', MAPP_TEXT_DOMAIN); ?></label>
                        <input type="url" id="artist_twitter" name="artist_twitter" value="<?php echo esc_url($profile_data['artist_twitter']); ?>" class="regular-text" placeholder="https://twitter.com/yourusername" />
                    </div>
                    
                    <div class="mapp-form-group">
                        <label for="artist_linkedin"><?php _e('LinkedIn URL', MAPP_TEXT_DOMAIN); ?></label>
                        <input type="url" id="artist_linkedin" name="artist_linkedin" value="<?php echo esc_url($profile_data['artist_linkedin']); ?>" class="regular-text" placeholder="https://linkedin.com/in/yourusername" />
                    </div>
                </div>

                <div class="mapp-form-group">
                    <label for="artist_youtube"><?php _e('YouTube URL', MAPP_TEXT_DOMAIN); ?></label>
                    <input type="url" id="artist_youtube" name="artist_youtube" value="<?php echo esc_url($profile_data['artist_youtube']); ?>" class="regular-text" placeholder="https://youtube.com/yourchannel" />
                </div>
            </div>

            <!-- Donation Settings -->
            <div class="mapp-profile-section">
                <h2><?php _e('Donation Settings', MAPP_TEXT_DOMAIN); ?></h2>
                
                <div class="mapp-form-group">
                    <label for="artist_donation_description"><?php _e('Donation Description', MAPP_TEXT_DOMAIN); ?></label>
                    <textarea id="artist_donation_description" name="artist_donation_description" rows="4" class="large-text"><?php echo esc_textarea($profile_data['artist_donation_description']); ?></textarea>
                    <p class="description"><?php _e('Explain why you need donations and how they will help your art. This will be displayed on your donation section.', MAPP_TEXT_DOMAIN); ?></p>
                </div>

                <div class="mapp-form-row">
                    <div class="mapp-form-group">
                        <label for="artist_donation_button_text"><?php _e('Donation Button Text', MAPP_TEXT_DOMAIN); ?></label>
                        <input type="text" id="artist_donation_button_text" name="artist_donation_button_text" value="<?php echo esc_attr($profile_data['artist_donation_button_text']); ?>" class="regular-text" placeholder="Donate with NowPayment" />
                        <p class="description"><?php _e('The text that will appear on your donation button.', MAPP_TEXT_DOMAIN); ?></p>
                    </div>
                    
                    <div class="mapp-form-group">
                        <label for="artist_donation_url"><?php _e('Donation URL', MAPP_TEXT_DOMAIN); ?></label>
                        <input type="url" id="artist_donation_url" name="artist_donation_url" value="<?php echo esc_url($profile_data['artist_donation_url']); ?>" class="regular-text" placeholder="https://your-donation-link.com" />
                        <p class="description"><?php _e('The URL where visitors can donate to support your art.', MAPP_TEXT_DOMAIN); ?></p>
                    </div>
                </div>
            </div>

            <!-- Business Settings -->
            <div class="mapp-profile-section">
                <h2><?php _e('Business Settings', MAPP_TEXT_DOMAIN); ?></h2>
                
                <div class="mapp-form-group">
                    <label for="artist_commission_rate"><?php _e('Commission Rate (%)', MAPP_TEXT_DOMAIN); ?></label>
                    <input type="number" id="artist_commission_rate" name="artist_commission_rate" value="<?php echo esc_attr($profile_data['artist_commission_rate']); ?>" class="small-text" min="0" max="100" step="0.01" />
                    <p class="description"><?php _e('Your commission rate for sales. This is for reference only and should be discussed with the store administrator.', MAPP_TEXT_DOMAIN); ?></p>
                </div>

                <div class="mapp-form-group">
                    <label for="artist_payment_info"><?php _e('Payment Information', MAPP_TEXT_DOMAIN); ?></label>
                    <textarea id="artist_payment_info" name="artist_payment_info" rows="3" class="large-text"><?php echo esc_textarea($profile_data['artist_payment_info']); ?></textarea>
                    <p class="description"><?php _e('Payment details for receiving commissions (PayPal email, bank details, etc.). This information is private and only visible to administrators.', MAPP_TEXT_DOMAIN); ?></p>
                </div>

                <div class="mapp-form-group">
                    <label for="artist_shipping_info"><?php _e('Shipping Information', MAPP_TEXT_DOMAIN); ?></label>
                    <textarea id="artist_shipping_info" name="artist_shipping_info" rows="3" class="large-text"><?php echo esc_textarea($profile_data['artist_shipping_info']); ?></textarea>
                    <p class="description"><?php _e('Shipping preferences and requirements for your products. This information is private and only visible to administrators.', MAPP_TEXT_DOMAIN); ?></p>
                </div>
            </div>
        </div>

        <div class="mapp-form-actions">
            <button type="submit" class="button button-primary button-large">
                <span class="dashicons dashicons-saved"></span>
                <?php _e('Save Profile Settings', MAPP_TEXT_DOMAIN); ?>
            </button>
            
            <a href="<?php echo admin_url('admin.php?page=artist-dashboard'); ?>" class="button button-secondary button-large">
                <span class="dashicons dashicons-arrow-left"></span>
                <?php _e('Back to Dashboard', MAPP_TEXT_DOMAIN); ?>
            </a>
        </div>
    </form>
</div>

<style>
.mapp-profile-settings {
    margin: 20px 0;
}

.mapp-profile-sections {
    max-width: 1200px;
}

.mapp-profile-section {
    background: #fff;
    padding: 25px;
    border-radius: 8px;
    margin-bottom: 20px;
    box-shadow: 0 2px 4px rgba(0,0,0,0.1);
}

.mapp-profile-section h2 {
    margin-top: 0;
    margin-bottom: 20px;
    padding-bottom: 10px;
    border-bottom: 2px solid #0073aa;
    color: #0073aa;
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
    color: #333;
}

.mapp-form-group input[type="text"],
.mapp-form-group input[type="email"],
.mapp-form-group input[type="url"],
.mapp-form-group input[type="tel"],
.mapp-form-group input[type="number"],
.mapp-form-group textarea {
    width: 100%;
    padding: 8px 12px;
    border: 1px solid #ddd;
    border-radius: 4px;
    font-size: 14px;
}

.mapp-form-group input:focus,
.mapp-form-group textarea:focus {
    border-color: #0073aa;
    box-shadow: 0 0 0 1px #0073aa;
    outline: none;
}

.mapp-form-group .description {
    margin-top: 5px;
    color: #666;
    font-style: italic;
    font-size: 13px;
}

.mapp-avatar-upload {
    display: flex;
    align-items: center;
    gap: 20px;
}

.mapp-current-avatar {
    width: 100px;
    height: 100px;
    border-radius: 50%;
    object-fit: cover;
    border: 3px solid #0073aa;
}

.mapp-form-actions {
    background: #fff;
    padding: 20px;
    border-radius: 8px;
    margin-top: 20px;
    text-align: center;
    box-shadow: 0 2px 4px rgba(0,0,0,0.1);
}

.mapp-form-actions .button {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    margin: 0 10px;
    padding: 12px 24px;
    font-size: 16px;
}

@media (max-width: 768px) {
    .mapp-form-row {
        grid-template-columns: 1fr;
        gap: 15px;
    }
    
    .mapp-avatar-upload {
        flex-direction: column;
        align-items: flex-start;
    }
    
    .mapp-form-actions .button {
        display: block;
        margin: 10px 0;
        width: 100%;
        justify-content: center;
    }
}
</style>

<script>
jQuery(document).ready(function($) {
    // Auto-save functionality
    let autoSaveTimer;
    
    $('.mapp-profile-form input, .mapp-profile-form textarea').on('input', function() {
        clearTimeout(autoSaveTimer);
        autoSaveTimer = setTimeout(function() {
            autoSaveProfile();
        }, 2000);
    });
    
    function autoSaveProfile() {
        const formData = new FormData($('.mapp-profile-form')[0]);
        formData.append('action', 'mapp_save_profile');
        formData.append('nonce', mappAdmin.nonce);
        
        $.ajax({
            url: mappAdmin.ajaxurl,
            type: 'POST',
            data: formData,
            processData: false,
            contentType: false,
            success: function(response) {
                if (response.success) {
                    showNotification(response.data, 'success');
                } else {
                    showNotification(response.data, 'error');
                }
            },
            error: function() {
                showNotification(mappAdmin.strings.error, 'error');
            }
        });
    }
    
    function showNotification(message, type) {
        const notification = $('<div class="notice notice-' + type + ' is-dismissible"><p>' + message + '</p></div>');
        $('.mapp-profile-settings h1').after(notification);
        
        setTimeout(function() {
            notification.fadeOut(function() {
                $(this).remove();
            });
        }, 3000);
    }
    
    // Avatar preview
    $('#artist_avatar').on('change', function() {
        const file = this.files[0];
        if (file) {
            const reader = new FileReader();
            reader.onload = function(e) {
                $('.mapp-current-avatar').attr('src', e.target.result);
            };
            reader.readAsDataURL(file);
        }
    });
});
</script> 