<?php
/**
 * Security Management for Artists
 * 
 * Handles security measures, data protection, and access control
 * 
 * @package ModernArtistProfilesPro
 * @copyright 2024 Meacodes.com
 */

namespace ModernArtistProfilesPro;

if (!defined('ABSPATH')) {
    exit;
}

class Security {
    
    public function __construct() {
        add_action('init', array($this, 'init_security_measures'));
        add_action('wp_ajax_mapp_audit_log', array($this, 'log_artist_action'));
        add_filter('wp_headers', array($this, 'add_security_headers'));
        add_action('admin_init', array($this, 'check_security_permissions'));
        add_action('wp_die_handler', array($this, 'custom_error_handler'));
        add_filter('user_has_cap', array($this, 'enhanced_capability_check'), 10, 4);
    }

    /**
     * Initialize security measures
     */
    public function init_security_measures() {
        // Prevent direct access to sensitive files
        $this->prevent_direct_access();
        
        // Add nonce verification for all forms
        $this->add_nonce_verification();
        
        // Sanitize all inputs
        $this->sanitize_inputs();
        
        // Rate limiting for AJAX requests
        $this->implement_rate_limiting();
    }

    /**
     * Prevent direct access to sensitive files
     */
    private function prevent_direct_access() {
        if (!defined('ABSPATH')) {
            http_response_code(403);
            exit('Access Forbidden');
        }
    }

    /**
     * Add nonce verification for forms
     */
    private function add_nonce_verification() {
        // Verify nonce for all AJAX requests
        if (wp_doing_ajax() && isset($_POST['action']) && strpos($_POST['action'], 'mapp_') === 0) {
            if (!isset($_POST['nonce']) || !wp_verify_nonce($_POST['nonce'], 'mapp-admin-nonce')) {
                wp_die(__('Security check failed.', MAPP_TEXT_DOMAIN));
            }
        }
    }

    /**
     * Sanitize all inputs
     */
    private function sanitize_inputs() {
        // Sanitize POST data
        if ($_POST) {
            $_POST = $this->recursive_sanitize($_POST);
        }
        
        // Sanitize GET data
        if ($_GET) {
            $_GET = $this->recursive_sanitize($_GET);
        }
    }

    /**
     * Recursively sanitize arrays
     */
    private function recursive_sanitize($data) {
        if (is_array($data)) {
            foreach ($data as $key => $value) {
                $data[$key] = $this->recursive_sanitize($value);
            }
        } else {
            $data = sanitize_text_field($data);
        }
        
        return $data;
    }

    /**
     * Implement rate limiting
     */
    private function implement_rate_limiting() {
        if (wp_doing_ajax() && isset($_POST['action']) && strpos($_POST['action'], 'mapp_') === 0) {
            $user_id = get_current_user_id();
            $action = $_POST['action'];
            
            if (!$this->check_rate_limit($user_id, $action)) {
                wp_die(__('Rate limit exceeded. Please wait before making another request.', MAPP_TEXT_DOMAIN));
            }
        }
    }

    /**
     * Check rate limit for user action
     */
    private function check_rate_limit($user_id, $action) {
        $transient_key = "mapp_rate_limit_{$user_id}_{$action}";
        $current_count = get_transient($transient_key);
        
        if ($current_count === false) {
            set_transient($transient_key, 1, 60); // 1 minute window
            return true;
        }
        
        if ($current_count >= 10) { // Max 10 requests per minute
            return false;
        }
        
        set_transient($transient_key, $current_count + 1, 60);
        return true;
    }

    /**
     * Add security headers
     */
    public function add_security_headers($headers) {
        $headers['X-Content-Type-Options'] = 'nosniff';
        $headers['X-Frame-Options'] = 'SAMEORIGIN';
        $headers['X-XSS-Protection'] = '1; mode=block';
        $headers['Referrer-Policy'] = 'strict-origin-when-cross-origin';
        
        // Add Content Security Policy
        $csp = "default-src 'self'; script-src 'self' 'unsafe-inline' 'unsafe-eval' https://ajax.googleapis.com; style-src 'self' 'unsafe-inline' https://fonts.googleapis.com; font-src 'self' https://fonts.gstatic.com; img-src 'self' data: https:; connect-src 'self'";
        $headers['Content-Security-Policy'] = $csp;
        
        return $headers;
    }

    /**
     * Check security permissions
     */
    public function check_security_permissions() {
        if (!is_admin()) {
            return;
        }

        $user = wp_get_current_user();
        
        if (in_array('artist', (array) $user->roles)) {
            // Verify user can access current page
            if (!$this->can_access_current_page($user)) {
                wp_die(__('Access denied. You do not have permission to view this page.', MAPP_TEXT_DOMAIN));
            }
            
            // Check for suspicious activity
            $this->detect_suspicious_activity($user);
        }
    }

    /**
     * Check if user can access current page
     */
    private function can_access_current_page($user) {
        global $pagenow;
        
        $allowed_pages = array(
            'admin.php' => array('artist-dashboard', 'artist-products', 'artist-orders', 'artist-analytics', 'artist-profile-settings'),
            'post.php' => array(),
            'post-new.php' => array('product'),
            'edit.php' => array('product')
        );
        
        if (isset($allowed_pages[$pagenow])) {
            $page = isset($_GET['page']) ? $_GET['page'] : '';
            $post_type = isset($_GET['post_type']) ? $_GET['post_type'] : '';
            
            if ($pagenow === 'admin.php' && !in_array($page, $allowed_pages[$pagenow])) {
                return false;
            }
            
            if ($pagenow === 'post-new.php' && $post_type !== 'product') {
                return false;
            }
            
            if ($pagenow === 'edit.php' && $post_type !== 'product') {
                return false;
            }
        }
        
        return true;
    }

    /**
     * Detect suspicious activity
     */
    private function detect_suspicious_activity($user) {
        $suspicious_patterns = array(
            'script' => '/<script/i',
            'iframe' => '/<iframe/i',
            'javascript' => '/javascript:/i',
            'data_url' => '/data:/i',
            'vbscript' => '/vbscript:/i'
        );
        
        foreach ($_POST as $key => $value) {
            if (is_string($value)) {
                foreach ($suspicious_patterns as $pattern_name => $pattern) {
                    if (preg_match($pattern, $value)) {
                        $this->log_security_event($user->ID, 'suspicious_input', array(
                            'pattern' => $pattern_name,
                            'field' => $key,
                            'value' => substr($value, 0, 100)
                        ));
                        
                        wp_die(__('Suspicious input detected. Please check your input and try again.', MAPP_TEXT_DOMAIN));
                    }
                }
            }
        }
    }

    /**
     * Enhanced capability check
     */
    public function enhanced_capability_check($allcaps, $caps, $args, $user) {
        if (in_array('artist', (array) $user->roles)) {
            // Additional security checks for artists
            
            // Prevent access to other users' data
            if (isset($args[0]) && $args[0] === 'edit_post') {
                $post_id = $args[2];
                $post = get_post($post_id);
                
                if ($post && $post->post_author != $user->ID) {
                    unset($allcaps['edit_posts']);
                    unset($allcaps['edit_published_posts']);
                    unset($allcaps['delete_posts']);
                    unset($allcaps['delete_published_posts']);
                }
            }
            
            // Prevent access to user management
            if (isset($args[0]) && in_array($args[0], array('edit_users', 'delete_users', 'list_users', 'create_users'))) {
                unset($allcaps[$args[0]]);
            }
            
            // Prevent access to system settings
            if (isset($args[0]) && in_array($args[0], array('manage_options', 'manage_network', 'activate_plugins', 'install_plugins'))) {
                unset($allcaps[$args[0]]);
            }
        }
        
        return $allcaps;
    }

    /**
     * Log artist action for audit trail
     */
    public function log_artist_action() {
        check_ajax_referer('mapp-admin-nonce', 'nonce');
        
        $user_id = get_current_user_id();
        $action = isset($_POST['action_type']) ? sanitize_text_field($_POST['action_type']) : '';
        $details = isset($_POST['details']) ? $_POST['details'] : array();
        
        if (!current_user_can('read')) {
            wp_send_json_error(__('Permission denied.', MAPP_TEXT_DOMAIN));
        }
        
        $this->log_security_event($user_id, $action, $details);
        
        wp_send_json_success(__('Action logged successfully.', MAPP_TEXT_DOMAIN));
    }

    /**
     * Log security event
     */
    private function log_security_event($user_id, $event_type, $details = array()) {
        $log_entry = array(
            'user_id' => $user_id,
            'event_type' => $event_type,
            'details' => $details,
            'ip_address' => $this->get_client_ip(),
            'user_agent' => isset($_SERVER['HTTP_USER_AGENT']) ? $_SERVER['HTTP_USER_AGENT'] : '',
            'timestamp' => current_time('mysql'),
            'url' => $_SERVER['REQUEST_URI'] ?? ''
        );
        
        // Store in database
        $this->store_security_log($log_entry);
        
        // Also log to file for backup
        $this->write_security_log($log_entry);
    }

    /**
     * Store security log in database
     */
    private function store_security_log($log_entry) {
        global $wpdb;
        
        $table_name = $wpdb->prefix . 'mapp_security_logs';
        
        // Create table if it doesn't exist
        $this->create_security_logs_table();
        
        $wpdb->insert(
            $table_name,
            array(
                'user_id' => $log_entry['user_id'],
                'event_type' => $log_entry['event_type'],
                'details' => json_encode($log_entry['details']),
                'ip_address' => $log_entry['ip_address'],
                'user_agent' => $log_entry['user_agent'],
                'timestamp' => $log_entry['timestamp'],
                'url' => $log_entry['url']
            ),
            array('%d', '%s', '%s', '%s', '%s', '%s', '%s')
        );
    }

    /**
     * Create security logs table
     */
    private function create_security_logs_table() {
        global $wpdb;
        
        $table_name = $wpdb->prefix . 'mapp_security_logs';
        
        if ($wpdb->get_var("SHOW TABLES LIKE '$table_name'") != $table_name) {
            $charset_collate = $wpdb->get_charset_collate();
            
            $sql = "CREATE TABLE $table_name (
                id bigint(20) NOT NULL AUTO_INCREMENT,
                user_id bigint(20) NOT NULL,
                event_type varchar(100) NOT NULL,
                details longtext,
                ip_address varchar(45),
                user_agent text,
                timestamp datetime DEFAULT CURRENT_TIMESTAMP,
                url text,
                PRIMARY KEY (id),
                KEY user_id (user_id),
                KEY event_type (event_type),
                KEY timestamp (timestamp)
            ) $charset_collate;";
            
            require_once(ABSPATH . 'wp-admin/includes/upgrade.php');
            dbDelta($sql);
        }
    }

    /**
     * Write security log to file
     */
    private function write_security_log($log_entry) {
        $log_file = WP_CONTENT_DIR . '/mapp-security-logs.txt';
        $log_line = sprintf(
            "[%s] User: %d, Event: %s, IP: %s, URL: %s\n",
            $log_entry['timestamp'],
            $log_entry['user_id'],
            $log_entry['event_type'],
            $log_entry['ip_address'],
            $log_entry['url']
        );
        
        file_put_contents($log_file, $log_line, FILE_APPEND | LOCK_EX);
    }

    /**
     * Get client IP address
     */
    private function get_client_ip() {
        $ip_keys = array('HTTP_CLIENT_IP', 'HTTP_X_FORWARDED_FOR', 'REMOTE_ADDR');
        
        foreach ($ip_keys as $key) {
            if (array_key_exists($key, $_SERVER) === true) {
                foreach (explode(',', $_SERVER[$key]) as $ip) {
                    $ip = trim($ip);
                    if (filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE) !== false) {
                        return $ip;
                    }
                }
            }
        }
        
        return $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
    }

    /**
     * Custom error handler
     */
    public function custom_error_handler() {
        return array($this, 'handle_error');
    }

    /**
     * Handle errors securely
     */
    public function handle_error($message, $title = '', $args = array()) {
        $user = wp_get_current_user();
        
        // Log the error
        if (in_array('artist', (array) $user->roles)) {
            $this->log_security_event($user->ID, 'error_occurred', array(
                'message' => $message,
                'title' => $title,
                'url' => $_SERVER['REQUEST_URI'] ?? ''
            ));
        }
        
        // Don't show sensitive information to artists
        if (in_array('artist', (array) $user->roles)) {
            $message = __('An error occurred. Please contact the administrator.', MAPP_TEXT_DOMAIN);
            $title = __('Error', MAPP_TEXT_DOMAIN);
        }
        
        // Call the default error handler
        _default_wp_die_handler($message, $title, $args);
    }

    /**
     * Get security logs for admin
     */
    public function get_security_logs($user_id = null, $limit = 100) {
        global $wpdb;
        
        $table_name = $wpdb->prefix . 'mapp_security_logs';
        
        $sql = "SELECT * FROM $table_name";
        $args = array();
        
        if ($user_id) {
            $sql .= " WHERE user_id = %d";
            $args[] = $user_id;
        }
        
        $sql .= " ORDER BY timestamp DESC LIMIT %d";
        $args[] = $limit;
        
        return $wpdb->get_results($wpdb->prepare($sql, $args));
    }

    /**
     * Clean old security logs
     */
    public function clean_old_logs($days = 30) {
        global $wpdb;
        
        $table_name = $wpdb->prefix . 'mapp_security_logs';
        
        $sql = "DELETE FROM $table_name WHERE timestamp < DATE_SUB(NOW(), INTERVAL %d DAY)";
        
        return $wpdb->query($wpdb->prepare($sql, $days));
    }

    /**
     * Validate file upload
     */
    public function validate_file_upload($file) {
        $allowed_types = array('image/jpeg', 'image/png', 'image/gif', 'image/webp');
        $max_size = 5 * 1024 * 1024; // 5MB
        
        // Check file type
        if (!in_array($file['type'], $allowed_types)) {
            return new \WP_Error('invalid_file_type', __('Invalid file type. Only images are allowed.', MAPP_TEXT_DOMAIN));
        }
        
        // Check file size
        if ($file['size'] > $max_size) {
            return new \WP_Error('file_too_large', __('File is too large. Maximum size is 5MB.', MAPP_TEXT_DOMAIN));
        }
        
        // Check for malicious content
        $content = file_get_contents($file['tmp_name']);
        if (strpos($content, '<?php') !== false || strpos($content, '<script') !== false) {
            return new \WP_Error('malicious_content', __('File contains malicious content.', MAPP_TEXT_DOMAIN));
        }
        
        return true;
    }

    /**
     * Generate secure token
     */
    public function generate_secure_token($user_id, $purpose = 'general') {
        $token_data = array(
            'user_id' => $user_id,
            'purpose' => $purpose,
            'timestamp' => time(),
            'nonce' => wp_create_nonce('mapp_secure_token_' . $purpose)
        );
        
        return base64_encode(json_encode($token_data));
    }

    /**
     * Verify secure token
     */
    public function verify_secure_token($token, $user_id, $purpose = 'general') {
        $token_data = json_decode(base64_decode($token), true);
        
        if (!$token_data || !isset($token_data['user_id']) || !isset($token_data['purpose'])) {
            return false;
        }
        
        if ($token_data['user_id'] != $user_id || $token_data['purpose'] != $purpose) {
            return false;
        }
        
        if (time() - $token_data['timestamp'] > 3600) { // 1 hour expiry
            return false;
        }
        
        return wp_verify_nonce($token_data['nonce'], 'mapp_secure_token_' . $purpose);
    }
} 