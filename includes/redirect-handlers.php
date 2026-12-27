<?php
/**
 * Redirect Handlers
 */

if (!defined('ABSPATH')) {
    exit;
}

class MAP_Redirect_Handlers {
    public function __construct() {
        // Only keep logic not related to /artists/{slug}/
        add_filter('author_link', array($this, 'modify_author_link'), 10, 2);
        add_filter('author_template', array($this, 'prevent_author_template'));
    }

    /**
     * Prevent WordPress from using the default author template
     */
    public function prevent_author_template($template) {
        if (is_author()) {
            $author_id = get_query_var('author');
            $user = get_user_by('id', $author_id);
            
            if ($user && in_array('artist', (array) $user->roles)) {
                // Redirect to the custom artist URL (now should point to the static page)
                wp_redirect(home_url('/artist-profile/?artist=' . $user->user_nicename), 301);
                exit;
            }
        }
        return $template;
    }

    /**
     * Modify author links to use custom artist URL
     */
    public function modify_author_link($link, $author_id) {
        $user = get_user_by('id', $author_id);
        if ($user && in_array('artist', (array) $user->roles)) {
            // Point to the static page with query parameter
            return home_url('/artist-profile/?artist=' . $user->user_nicename);
        }
        return $link;
    }
}

// Initialize the redirect handlers
new MAP_Redirect_Handlers(); 