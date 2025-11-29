<?php

/**
 * Plugin Name: Photo Sphere Viewer
 * Plugin URI: https://wordpress.org/plugins/photo-sphere-viewer/
 * Description: Photo Sphere Viewer renders 360° panoramas shots with Photo Sphere, the new camera mode of Android 4.2 Jelly Bean and above. It also supports cube panoramas.
 * Version: 2.0.0
 * Author: WPXERO
 * Author URI: https://github.com/wpxero/
 * Text Domain: photo-sphere-viewer
 * License: GPL3
 * Domain Path: /languages/
 * Elementor requires at least: 3.0.0
 * Elementor tested up to: 3.32.3
 */



namespace PhotoSphereViewer;

use PhotoSphereViewer\Includes;
use Elementor;

if (!defined('ABSPATH')) {
    exit(__('Direct Access is not allowed', 'photo-sphere-viewer'));
}



// Some pre define value for easy use
define('PSV_VER', '2.0.0');
define('PSV__FILE__', __FILE__);
define('PSV_URL', plugins_url('/', PSV__FILE__));
define('PSV_ASSETS_URL', PSV_URL . 'assets/');
define('PSV_PATH', plugin_dir_path(PSV__FILE__));


final class PhotoSphereViewerPlugin {

    const VERSION                   = PSV_VER;
    const MINIMUM_ELEMENTOR_VERSION = '3.0.0';
    const MINIMUM_PHP_VERSION       = '7.4';

    private static $_instance = null;

    public static function instance() {

        if (is_null(self::$_instance)) {
            self::$_instance = new self();
        }

        return self::$_instance;
    }

    public function __construct() {
        add_action('plugins_loaded', [$this, 'init']);
    }

    public function init() {
        $this->init_admin_page();
        $this->setup_freemius_sdk();
        $this->init_shortcodes();

        load_plugin_textdomain('photo-sphere-viewer', false, plugin_dir_path(__FILE__) . '/languages');

        // load assets
        add_action('wp_enqueue_scripts', [$this, 'assets_enqueue']);
        add_action('elementor/widgets/register', [$this, 'init_widgets']);
        add_action('elementor/elements/categories_registered', [$this, 'register_new_category']);
    }

    public function init_admin_page() {
        require_once(dirname(__FILE__) . '/includes/Admin.php');
        new Includes\Admin();
    }

    private function setup_freemius_sdk() {
        if (! function_exists('psv_fs')) {
            // Create a helper function for easy SDK access.
            function psv_fs() {
                global $psv_fs;

                if (! isset($psv_fs)) {
                    // Activate multisite network integration.
                    if (! defined('WP_FS__PRODUCT_21893_MULTISITE')) {
                        define('WP_FS__PRODUCT_21893_MULTISITE', true);
                    }

                    // Include Freemius SDK.
                    require_once dirname(__FILE__) . '/vendor/freemius/wordpress-sdk/start.php';

                    $psv_fs = fs_dynamic_init(array(
                        'id'                  => '21893',
                        'slug'                => 'photo-sphere-viewer',
                        'premium_slug'        => 'photo-sphere-viewer-pro',
                        'type'                => 'plugin',
                        'public_key'          => 'pk_98a0a11f5f3c65e9220ac306acb0f',
                        'is_premium'          => false,
                        'is_premium_only'     => false,
                        'has_paid_plans'      => true,
                        'is_live'             => true,
                        'is_org_compliant'    => true,
                        'parallel_activation' => array(
                            'enabled'                  => true,
                            'premium_version_basename' => 'photo-sphere-viewer-pro/photo-sphere-viewer-pro.php',
                        ),
                        'menu'                => array(
                            'slug'        => 'photo-sphere-viewer',
                            'first-path'  => 'admin.php?page=photo-sphere-viewer',
                            'support'     => false,
                            'contact'     => false,
                            'pricing'     => true,
                        ),
                    ));
                }

                return $psv_fs;
            }

            // Init Freemius.
            psv_fs();
            // Signal that SDK was initiated.
            do_action('psv_fs_loaded');
        }
    }

    /**
     * !Register Categories
     */
    public function register_new_category($elements_manager) {
        $elements_manager->add_category(
            'photo-sphere-viewer',
            [
                'title' => __('Photo Sphere Viewer', 'photo-sphere-viewer'),
            ]
        );
    }

    /**
     * !enqueue assets
     */
    public function assets_enqueue() {
        // Include Vite assets helper
        require_once(dirname(__FILE__) . '/includes/ViteAssets.php');

        $vite = new Includes\ViteAssets(
            dirname(__FILE__),
            plugin_dir_url(__FILE__)
        );

        $vite->enqueue_assets('psv');
        // wp_enqueue_style('psv-css', PSV_ASSETS_URL . 'dist/frontend/style.css', [], PSV_VER);
    }

    /**
     * Initialize shortcodes
     */
    public function init_shortcodes() {
        require_once(dirname(__FILE__) . '/includes/Shortcode.php');
        require_once(dirname(__FILE__) . '/includes/ShortcodeManager.php');
        new Includes\PhotoSphereViewerShortcode();
        new Includes\ShortcodeManager();
    }

    /**
     * ! Widgets Init
     */
    public function init_widgets($widgets_manager) {
        require_once(dirname(__FILE__) . '/includes/Widget.php');

        $widgets_manager->register(new Includes\Photo_Sphere_Viewer());
    }

    public function xero_photo_sphere_viewer_activate() {
        // Activation code here
    }
    public function xero_photo_sphere_viewer_deactivate() {
        // Deactivation code here

    }
}


PhotoSphereViewerPlugin::instance();
// Include the SDK
// activate and deactivate
register_activation_hook(__FILE__, array(PhotoSphereViewerPlugin::instance(), 'xero_photo_sphere_viewer_activate'));
register_deactivation_hook(__FILE__, array(PhotoSphereViewerPlugin::instance(), 'xero_photo_sphere_viewer_deactivate'));
