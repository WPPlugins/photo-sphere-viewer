<?php

/**
 * Plugin Name: Photo Sphere Viewer
 * Plugin URI: https://wpxero.com/plugins/photo-sphere-viewer/
 * Description: 360° virtual tours with info hotspots, 360° panoramas, 360° video and AR 3D models — added with a block, Elementor widgets or shortcodes.
 * Version: 2.4.2
 * Author: WPXERO
 * Author URI: https://wpxero.com/
 * Text Domain: photo-sphere-viewer
 * License: GPL3
 * Domain Path: /languages/
 * Elementor requires at least: 3.0.0
 * Elementor tested up to: 4.0.9
 */



namespace PhotoSphereViewer;

use PhotoSphereViewer\Includes;
use Elementor;

if (!defined('ABSPATH')) {
    exit;
}



// Some pre define value for easy use const  as ;
define('PSV_VER', '2.4.2');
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
        // When WordPress activates the plugin it loads this file after
        // plugins_loaded has fired, so hooking it would skip init() for the
        // whole activation request. Freemius then never registered its
        // activation hook and greeted a brand-new install with "Thank you
        // for updating". Boot straight away in that case.
        if (did_action('plugins_loaded')) {
            $this->init();
        } else {
            add_action('plugins_loaded', [$this, 'init']);
        }
    }

    public function init() {
        // Load shared helpers early so every render path can use them.
        require_once(dirname(__FILE__) . '/includes/ProStatus.php');
        require_once(dirname(__FILE__) . '/includes/Tiers.php');
        require_once(dirname(__FILE__) . '/includes/Upsell.php');
        require_once(dirname(__FILE__) . '/includes/ViewerConfig.php');
        require_once(dirname(__FILE__) . '/includes/ImageResolver.php');
        require_once(dirname(__FILE__) . '/includes/Hotspots.php');
        require_once(dirname(__FILE__) . '/includes/ReviewNotice.php');

        $this->init_admin_page();
        $this->setup_freemius_sdk();
        // Widget settings first: Includes\Block asks it whether the block is
        // switched on, so the class has to be loaded before that runs.
        $this->init_widget_settings();
        $this->init_shortcodes();

        // load assets
        add_action('wp_enqueue_scripts', [$this, 'assets_enqueue']);
        add_action('wp_enqueue_scripts', [$this, 'register_ar_scripts']);
        add_action('elementor/widgets/register', [$this, 'init_widgets']);
        add_action('elementor/elements/categories_registered', [$this, 'register_new_category']);
        // Custom widget icons in the Elementor panel
        add_action('elementor/editor/after_enqueue_styles', [$this, 'enqueue_widget_icons_css']);
        add_action('elementor/preview/enqueue_styles', [$this, 'enqueue_widget_icons_css']);

        // Ensure model-viewer gets type="module" when output by WordPress
        add_filter('script_loader_tag', [$this, 'add_ar_script_module_type'], 10, 2);
    }

    public function init_admin_page() {
        require_once(dirname(__FILE__) . '/includes/Admin.php');
        new Includes\Admin();
        new Includes\ReviewNotice();
    }

    private function setup_freemius_sdk() {
        // A zip built without `composer install` has no SDK. Requiring it
        // anyway is a fatal error that takes the whole site down, so run
        // without licensing instead; Upsell and Pro both check psv_fs exists.
        // It is declared in this file's namespace: PhotoSphereViewer\psv_fs().
        if (! file_exists(dirname(__FILE__) . '/vendor/freemius/wordpress-sdk/start.php')) {
            return;
        }

        if (! function_exists(__NAMESPACE__ . '\\psv_fs')) {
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

        // Reorder categories so "Photo Sphere Viewer" appears right after "General".
        try {
            $reflection = new \ReflectionClass($elements_manager);
            if (! $reflection->hasProperty('categories')) {
                return;
            }

            $property = $reflection->getProperty('categories');
            $property->setAccessible(true);

            $categories = $property->getValue($elements_manager);
            if (! is_array($categories) || ! isset($categories['photo-sphere-viewer']) || ! isset($categories['general'])) {
                return;
            }

            $psv_category = $categories['photo-sphere-viewer'];
            unset($categories['photo-sphere-viewer']);

            $reordered = [];
            foreach ($categories as $key => $value) {
                $reordered[$key] = $value;
                if ($key === 'general') {
                    $reordered['photo-sphere-viewer'] = $psv_category;
                }
            }

            $property->setValue($elements_manager, $reordered);
        } catch (\ReflectionException $e) {
            // Fail silently — keep default ordering.
        }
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
     * Enqueue custom widget icon styles in the Elementor editor & preview.
     *
     * Provides our `.psv-widget-icon` mask-image classes used by each
     * widget's get_icon() return value.
     */
    public function enqueue_widget_icons_css() {
        wp_enqueue_style(
            'psv-widget-icons',
            plugin_dir_url(__FILE__) . 'assets/css/widget-icons.css',
            [],
            PSV_VER
        );

        // Styles for the locked-feature rows and upgrade cards rendered by
        // Includes\Upsell inside the widget panel.
        wp_enqueue_style(
            'psv-elementor-pro-lock',
            plugin_dir_url(__FILE__) . 'assets/css/elementor-pro-lock.css',
            [],
            PSV_VER
        );
    }

    /**
     * Initialize shortcodes
     */
    public function init_shortcodes() {
        require_once(dirname(__FILE__) . '/includes/Shortcode.php');
        require_once(dirname(__FILE__) . '/includes/ShortcodeManager.php');
        require_once(dirname(__FILE__) . '/includes/Block.php');

        $shortcode = new Includes\PhotoSphereViewerShortcode();
        new Includes\ShortcodeManager();

        // The block editor block renders through the same shortcode handler.
        new Includes\Block($shortcode);
    }

    /**
     * Initialize widget enable/disable settings manager.
     *
     * Registers AJAX endpoints consumed by the admin React UI so users can
     * toggle individual Elementor widgets on or off from the dashboard.
     */
    public function init_widget_settings() {
        require_once(dirname(__FILE__) . '/includes/WidgetSettings.php');
        new Includes\WidgetSettings();
    }

    /**
     * Register the model-viewer script for the AR 3D Viewer feature.
     * Uses the Google CDN to avoid bundling a large binary into the plugin.
     * Skips registration if another plugin (e.g. AR Viewer) has already done it.
     */
    public function register_ar_scripts() {
        if (!wp_script_is('psv-ar-model-viewer', 'registered')) {
            wp_register_script(
                'psv-ar-model-viewer',
                'https://ajax.googleapis.com/ajax/libs/model-viewer/3.4.0/model-viewer.min.js',
                [],
                '3.4.0',
                true
            );
        }
    }

    /**
     * Add type="module" to the model-viewer script tag so the ES module
     * web component loads correctly in all modern browsers.
     */
    public function add_ar_script_module_type($tag, $handle) {
        if ('psv-ar-model-viewer' === $handle) {
            $tag = str_replace('<script ', '<script type="module" ', $tag);
        }
        return $tag;
    }

    /**
     * ! Widgets Init
     */
    public function init_widgets($widgets_manager) {
        require_once(dirname(__FILE__) . '/includes/Widget.php');
        require_once(dirname(__FILE__) . '/includes/VirtualTourWidget.php');
        require_once(dirname(__FILE__) . '/includes/VideoWidget.php');
        require_once(dirname(__FILE__) . '/includes/ARViewerWidget.php');

        // Register each widget only if the user hasn't disabled it in the dashboard.
        if (Includes\WidgetSettings::is_widget_enabled('photo-sphere-viewer')) {
            $widgets_manager->register(new Includes\Photo_Sphere_Viewer());
        }
        if (Includes\WidgetSettings::is_widget_enabled('psv-virtual-tour')) {
            $widgets_manager->register(new Includes\Virtual_Tour_Viewer());
        }
        if (Includes\WidgetSettings::is_widget_enabled('psv-video-360')) {
            $widgets_manager->register(new Includes\Video_360_Viewer());
        }
        if (Includes\WidgetSettings::is_widget_enabled('psv-ar-3d-viewer')) {
            $widgets_manager->register(new Includes\AR_3D_Viewer());
        }
    }

    public function xero_photo_sphere_viewer_activate() {
        // Record when the plugin was first activated so the admin UI can hold
        // back promotional messaging until the user has had time to get a
        // first result.
        if (! get_option('psv_activated_time')) {
            update_option('psv_activated_time', time());
        }

        // Admin::redirect_to_welcome_screen() reads this transient. Nothing
        // ever set it, so the welcome redirect had never actually run.
        set_transient('_photo_sphere_viewer_welcome_screen_activation_redirect', 1, 60);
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
