<?php

/**
 * Plugin Name: Photo Sphere Viewer
 * Plugin URI: https://wpxero.com/plugins/photo-sphere-viewer/
 * Description: Photo Sphere Viewer renders 360° panoramas shots with Photo Sphere, the new camera mode of Android 4.2 Jelly Bean and above. It also supports cube panoramas.
 * Version: 2.1.0
 * Author: WPXERO
 * Author URI: https://wpxero.com/
 * Text Domain: photo-sphere-viewer
 * License: GPL3
 * Domain Path: /languages/
 * Elementor requires at least: 3.0.0
 * Elementor tested up to: 3.35.5
 */



namespace PhotoSphereViewer;

use PhotoSphereViewer\Includes;
use Elementor;

if (!defined('ABSPATH')) {
    exit;
}



// Some pre define value for easy use const  as ;
define('PSV_VER', '2.1.0');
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

        // load assets
        add_action('wp_enqueue_scripts', [$this, 'assets_enqueue']);
        add_action('elementor/widgets/register', [$this, 'init_widgets']);
        add_action('elementor/elements/categories_registered', [$this, 'register_new_category']);
        add_action('elementor/editor/after_enqueue_scripts', [$this, 'inject_elementor_promotion_control_data']);
    }

    public function init_admin_page() {
        require_once(dirname(__FILE__) . '/includes/Admin.php');
        new Includes\Admin();
    }

    private function setup_freemius_sdk() {
        if (! function_exists('psv_fs')) {
            // Create a helper function for easy SDK access.
            function psv_fs() {
                global $photo_sphere_viewer_fs;

                if (! isset($photo_sphere_viewer_fs)) {
                    // Activate multisite network integration.
                    if (! defined('WP_FS__PRODUCT_21893_MULTISITE')) {
                        define('WP_FS__PRODUCT_21893_MULTISITE', true);
                    }

                    // Include Freemius SDK.
                    require_once dirname(__FILE__) . '/vendor/freemius/wordpress-sdk/start.php';

                    $photo_sphere_viewer_fs = fs_dynamic_init(array(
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

                return $photo_sphere_viewer_fs;
            }

            // Init Freemius.
            psv_fs();
            // Signal that SDK was initiated.
            do_action('photo_sphere_viewer_fs_loaded');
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
    }

    /**
     * Provide promotion payloads for our custom Promotion_Control IDs so
     * Elementor's native promotion modal renders correctly.
     */
    public function inject_elementor_promotion_control_data() {
        if (!wp_script_is('e-react-promotions', 'enqueued')) {
            return;
        }

        $upgrade_url = esc_url('https://wpxero.com/plugins/photo-sphere-viewer/pricing/');
        $image       = defined('ELEMENTOR_ASSETS_URL') ? esc_url(ELEMENTOR_ASSETS_URL . 'images/go-pro.svg') : '';

        $promotion_payload = [
            'show_move' => [
                'title'        => __('Navigation Move', 'photo-sphere-viewer'),
                'description'  => [__('Enable advanced move controls in navbar with Photo Sphere Viewer Pro.', 'photo-sphere-viewer')],
                'image'        => $image,
                'image_alt'    => __('Upgrade', 'photo-sphere-viewer'),
                'upgrade_text' => __('Upgrade Now', 'photo-sphere-viewer'),
                'upgrade_url'  => $upgrade_url,
            ],
            'show_description' => [
                'title'        => __('Description Panel', 'photo-sphere-viewer'),
                'description'  => [__('Unlock description panel support in navbar with Photo Sphere Viewer Pro.', 'photo-sphere-viewer')],
                'image'        => $image,
                'image_alt'    => __('Upgrade', 'photo-sphere-viewer'),
                'upgrade_text' => __('Upgrade Now', 'photo-sphere-viewer'),
                'upgrade_url'  => $upgrade_url,
            ],
            'show_zoom' => [
                'title'        => __('Zoom Controls', 'photo-sphere-viewer'),
                'description'  => [__('Unlock zoom controls for this viewer with Photo Sphere Viewer Pro.', 'photo-sphere-viewer')],
                'image'        => $image,
                'image_alt'    => __('Upgrade', 'photo-sphere-viewer'),
                'upgrade_text' => __('Upgrade Now', 'photo-sphere-viewer'),
                'upgrade_url'  => $upgrade_url,
            ],
            'show_fullscreen' => [
                'title'        => __('Fullscreen Control', 'photo-sphere-viewer'),
                'description'  => [__('Unlock fullscreen control for this viewer with Photo Sphere Viewer Pro.', 'photo-sphere-viewer')],
                'image'        => $image,
                'image_alt'    => __('Upgrade', 'photo-sphere-viewer'),
                'upgrade_text' => __('Upgrade Now', 'photo-sphere-viewer'),
                'upgrade_url'  => $upgrade_url,
            ],
            'show_autorotate' => [
                'title'        => __('Autorotate Control', 'photo-sphere-viewer'),
                'description'  => [__('Unlock autorotate control in navbar with Photo Sphere Viewer Pro.', 'photo-sphere-viewer')],
                'image'        => $image,
                'image_alt'    => __('Upgrade', 'photo-sphere-viewer'),
                'upgrade_text' => __('Upgrade Now', 'photo-sphere-viewer'),
                'upgrade_url'  => $upgrade_url,
            ],
            'show_download' => [
                'title'        => __('Download Control', 'photo-sphere-viewer'),
                'description'  => [__('Unlock download control in navbar with Photo Sphere Viewer Pro.', 'photo-sphere-viewer')],
                'image'        => $image,
                'image_alt'    => __('Upgrade', 'photo-sphere-viewer'),
                'upgrade_text' => __('Upgrade Now', 'photo-sphere-viewer'),
                'upgrade_url'  => $upgrade_url,
            ],
            'enable_compass' => [
                'title'        => __('Compass Overlay', 'photo-sphere-viewer'),
                'description'  => [__('Unlock compass overlay with Photo Sphere Viewer Pro.', 'photo-sphere-viewer')],
                'image'        => $image,
                'image_alt'    => __('Upgrade', 'photo-sphere-viewer'),
                'upgrade_text' => __('Upgrade Now', 'photo-sphere-viewer'),
                'upgrade_url'  => $upgrade_url,
            ],
            'enable_gyroscope' => [
                'title'        => __('Gyroscope', 'photo-sphere-viewer'),
                'description'  => [__('Unlock gyroscope support on mobile with Photo Sphere Viewer Pro.', 'photo-sphere-viewer')],
                'image'        => $image,
                'image_alt'    => __('Upgrade', 'photo-sphere-viewer'),
                'upgrade_text' => __('Upgrade Now', 'photo-sphere-viewer'),
                'upgrade_url'  => $upgrade_url,
            ],
            'enable_visible_range' => [
                'title'        => __('Restrict Viewing Angle', 'photo-sphere-viewer'),
                'description'  => [__('Unlock visible range limits with Photo Sphere Viewer Pro.', 'photo-sphere-viewer')],
                'image'        => $image,
                'image_alt'    => __('Upgrade', 'photo-sphere-viewer'),
                'upgrade_text' => __('Upgrade Now', 'photo-sphere-viewer'),
                'upgrade_url'  => $upgrade_url,
            ],
            // 'render_mode' => [
            //     'title'        => __('Link Render Mode', 'photo-sphere-viewer'),
            //     'description'  => [__('Unlock marker-based tour links with Photo Sphere Viewer Pro.', 'photo-sphere-viewer')],
            //     'image'        => $image,
            //     'image_alt'    => __('Upgrade', 'photo-sphere-viewer'),
            //     'upgrade_text' => __('Upgrade Now', 'photo-sphere-viewer'),
            //     'upgrade_url'  => $upgrade_url,
            // ],
            'enable_tour_gallery' => [
                'title'        => __('Tour Gallery', 'photo-sphere-viewer'),
                'description'  => [__('Unlock scene gallery navigation with Photo Sphere Viewer Pro.', 'photo-sphere-viewer')],
                'image'        => $image,
                'image_alt'    => __('Upgrade', 'photo-sphere-viewer'),
                'upgrade_text' => __('Upgrade Now', 'photo-sphere-viewer'),
                'upgrade_url'  => $upgrade_url,
            ],
            'enable_tour_compass' => [
                'title'        => __('Tour Compass', 'photo-sphere-viewer'),
                'description'  => [__('Unlock compass support in virtual tours with Photo Sphere Viewer Pro.', 'photo-sphere-viewer')],
                'image'        => $image,
                'image_alt'    => __('Upgrade', 'photo-sphere-viewer'),
                'upgrade_text' => __('Upgrade Now', 'photo-sphere-viewer'),
                'upgrade_url'  => $upgrade_url,
            ],
            'video_autoplay' => [
                'title'        => __('Video Autoplay', 'photo-sphere-viewer'),
                'description'  => [__('Unlock autoplay for 360° videos with Photo Sphere Viewer Pro.', 'photo-sphere-viewer')],
                'image'        => $image,
                'image_alt'    => __('Upgrade', 'photo-sphere-viewer'),
                'upgrade_text' => __('Upgrade Now', 'photo-sphere-viewer'),
                'upgrade_url'  => $upgrade_url,
            ],
            'video_loop' => [
                'title'        => __('Video Loop', 'photo-sphere-viewer'),
                'description'  => [__('Unlock loop playback for 360° videos with Photo Sphere Viewer Pro.', 'photo-sphere-viewer')],
                'image'        => $image,
                'image_alt'    => __('Upgrade', 'photo-sphere-viewer'),
                'upgrade_text' => __('Upgrade Now', 'photo-sphere-viewer'),
                'upgrade_url'  => $upgrade_url,
            ],
            'enable_gallery' => [
                'title'        => __('Gallery', 'photo-sphere-viewer'),
                'description'  => [__('Unlock gallery functionality with Photo Sphere Viewer Pro.', 'photo-sphere-viewer')],
                'image'        => $image,
                'image_alt'    => __('Upgrade', 'photo-sphere-viewer'),
                'upgrade_text' => __('Upgrade Now', 'photo-sphere-viewer'),
                'upgrade_url'  => $upgrade_url,
            ],
        ];

        $inline = 'window.elementorPromotionsData = window.elementorPromotionsData || {};'
            . 'Object.assign(window.elementorPromotionsData, ' . wp_json_encode($promotion_payload) . ');';

        wp_add_inline_script('e-react-promotions', $inline, 'after');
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
        require_once(dirname(__FILE__) . '/includes/VirtualTourWidget.php');
        require_once(dirname(__FILE__) . '/includes/VideoWidget.php');

        $widgets_manager->register(new Includes\Photo_Sphere_Viewer());
        $widgets_manager->register(new Includes\Virtual_Tour_Viewer());
        $widgets_manager->register(new Includes\Video_360_Viewer());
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
