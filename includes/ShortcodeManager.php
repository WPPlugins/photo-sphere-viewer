<?php

namespace PhotoSphereViewer\Includes;

/**
 * Shortcode Manager Class
 *
 * Handles database operations for shortcode management
 */
class ShortcodeManager {

    /**
     * Table name for storing shortcodes
     */
    private $table_name;

    public function __construct() {
        global $wpdb;
        $this->table_name = $wpdb->prefix . 'psv_shortcodes';

        // Create table on activation
        add_action('init', array($this, 'maybe_create_table'));

        // AJAX handlers
        add_action('wp_ajax_psv_get_shortcodes', array($this, 'get_shortcodes'));
        add_action('wp_ajax_psv_save_shortcode', array($this, 'save_shortcode'));
        add_action('wp_ajax_psv_delete_shortcode', array($this, 'delete_shortcode'));
        add_action('wp_ajax_psv_get_media_images', array($this, 'get_media_images'));
    }

    /**
     * Create database table if it doesn't exist
     */
    public function maybe_create_table() {
        global $wpdb;

        $charset_collate = $wpdb->get_charset_collate();

        $sql = "CREATE TABLE IF NOT EXISTS {$this->table_name} (
            id int(11) NOT NULL AUTO_INCREMENT,
            name varchar(255) NOT NULL,
            image_id int(11) NOT NULL,
            image_url varchar(500) NOT NULL,
            settings longtext NOT NULL,
            shortcode text NOT NULL,
            created_at datetime DEFAULT CURRENT_TIMESTAMP,
            updated_at datetime DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY (id)
        ) $charset_collate;";

        require_once(ABSPATH . 'wp-admin/includes/upgrade.php');
        dbDelta($sql);
    }

    /**
     * Get all shortcodes via AJAX
     */
    public function get_shortcodes() {
        // Verify nonce
        if (!wp_verify_nonce($_POST['nonce'], 'psv_admin_nonce')) {
            wp_die('Security check failed');
        }

        global $wpdb;

        $shortcodes = $wpdb->get_results(
            "SELECT * FROM {$this->table_name} ORDER BY created_at DESC",
            ARRAY_A
        );

        // Decode settings for each shortcode
        foreach ($shortcodes as &$shortcode) {
            // Handle escaped JSON data
            $settings_json = $shortcode['settings'];

            // Remove WordPress slashes if present
            if (is_string($settings_json)) {
                $settings_json = wp_unslash($settings_json);
            }

            // Decode JSON
            $decoded_settings = json_decode($settings_json, true);

            // Fallback to empty array if decoding fails
            $shortcode['settings'] = $decoded_settings ?: array();

            // Also clean up the shortcode field
            if (isset($shortcode['shortcode'])) {
                $shortcode['shortcode'] = wp_unslash($shortcode['shortcode']);
            }
        }

        wp_send_json_success($shortcodes);
    }

    /**
     * Save shortcode via AJAX
     */
    public function save_shortcode() {
        // Verify nonce
        if (!wp_verify_nonce($_POST['nonce'], 'psv_admin_nonce')) {
            wp_die('Security check failed');
        }

        global $wpdb;

        $id = isset($_POST['id']) ? intval($_POST['id']) : 0;
        $name = sanitize_text_field($_POST['name']);
        $image_id = intval($_POST['image_id']);
        $image_url = esc_url_raw($_POST['image_url']);

        // Normalise settings so we always encode a clean associative array
        $raw_settings = isset($_POST['settings']) ? $_POST['settings'] : array();

        // If settings came in as a JSON string, decode it first
        if (is_string($raw_settings)) {
            $decoded = json_decode(wp_unslash($raw_settings), true);
            if (is_array($decoded)) {
                $raw_settings = $decoded;
            }
        }

        // Ensure we always encode an array structure for consistent usage in JS
        if (!is_array($raw_settings)) {
            $raw_settings = array();
        }

        $settings = wp_json_encode($raw_settings, JSON_UNESCAPED_SLASHES);
        $shortcode = sanitize_text_field($_POST['shortcode']);

        if ($id > 0) {
            // Update existing shortcode
            $result = $wpdb->update(
                $this->table_name,
                array(
                    'name' => $name,
                    'image_id' => $image_id,
                    'image_url' => $image_url,
                    'settings' => $settings,
                    'shortcode' => $shortcode,
                ),
                array('id' => $id),
                array('%s', '%d', '%s', '%s', '%s'),
                array('%d')
            );
        } else {
            // Insert new shortcode
            $result = $wpdb->insert(
                $this->table_name,
                array(
                    'name' => $name,
                    'image_id' => $image_id,
                    'image_url' => $image_url,
                    'settings' => $settings,
                    'shortcode' => $shortcode,
                ),
                array('%s', '%d', '%s', '%s', '%s')
            );
            $id = $wpdb->insert_id;
        }

        if ($result !== false) {
            wp_send_json_success(array(
                'id' => $id,
                'message' => $id > 0 ? __('Shortcode updated successfully', 'photo-sphere-viewer') : __('Shortcode created successfully', 'photo-sphere-viewer')
            ));
        } else {
            wp_send_json_error(__('Failed to save shortcode', 'photo-sphere-viewer'));
        }
    }

    /**
     * Delete shortcode via AJAX
     */
    public function delete_shortcode() {
        // Verify nonce
        if (!wp_verify_nonce($_POST['nonce'], 'psv_admin_nonce')) {
            wp_die('Security check failed');
        }

        global $wpdb;

        $id = intval($_POST['id']);

        $result = $wpdb->delete(
            $this->table_name,
            array('id' => $id),
            array('%d')
        );

        if ($result !== false) {
            wp_send_json_success(__('Shortcode deleted successfully', 'photo-sphere-viewer'));
        } else {
            wp_send_json_error(__('Failed to delete shortcode', 'photo-sphere-viewer'));
        }
    }

    /**
     * Get media library images via AJAX
     */
    public function get_media_images() {
        // Verify nonce
        if (!wp_verify_nonce($_POST['nonce'], 'psv_admin_nonce')) {
            wp_die('Security check failed');
        }

        $args = array(
            'post_type' => 'attachment',
            'post_mime_type' => 'image',
            'post_status' => 'inherit',
            'posts_per_page' => 50,
            'orderby' => 'date',
            'order' => 'DESC'
        );

        $images = get_posts($args);
        $formatted_images = array();

        foreach ($images as $image) {
            $image_data = wp_get_attachment_image_src($image->ID, 'medium');
            $full_image = wp_get_attachment_image_src($image->ID, 'full');

            if ($image_data) {
                $formatted_images[] = array(
                    'id' => $image->ID,
                    'title' => $image->post_title,
                    'url' => $full_image[0],
                    'thumbnail' => $image_data[0],
                    'filename' => basename($image->guid),
                    'alt' => get_post_meta($image->ID, '_wp_attachment_image_alt', true),
                );
            }
        }

        wp_send_json_success($formatted_images);
    }

    /**
     * Get shortcode by ID
     */
    public function get_shortcode_by_id($id) {
        global $wpdb;

        $shortcode = $wpdb->get_row(
            $wpdb->prepare("SELECT * FROM {$this->table_name} WHERE id = %d", $id),
            ARRAY_A
        );

        if ($shortcode) {
            $shortcode['settings'] = json_decode($shortcode['settings'], true);
        }

        return $shortcode;
    }

    /**
     * Get all shortcodes (for admin display)
     */
    public function get_all_shortcodes() {
        global $wpdb;

        $shortcodes = $wpdb->get_results(
            "SELECT * FROM {$this->table_name} ORDER BY created_at DESC",
            ARRAY_A
        );

        foreach ($shortcodes as &$shortcode) {
            $shortcode['settings'] = json_decode($shortcode['settings'], true);
        }

        return $shortcodes;
    }
}

// Initialize the shortcode manager
new ShortcodeManager();
