<?php

namespace PhotoSphereViewer\Includes;


/**
 * Plugin admin functions.
 *
 * @package photo-sphere-viewer
 */

if (! defined('ABSPATH')) {
    exit;
}

/**
 * Ultimate Cursor Admin class.
 */
class Admin {
    /**
     * photo_sphere_viewer_Admin constructor.
     */
    public function __construct() {
        add_action('admin_init', [$this, 'redirect_to_welcome_screen']);
        add_action('admin_menu', [$this, 'register_admin_menu'], 20);
        add_action('in_admin_header', [$this, 'disable_admin_notices'], PHP_INT_MAX);

        add_filter('admin_body_class', [$this, 'admin_body_class']);
        // Enqueue admin scripts
        add_action('admin_enqueue_scripts', [$this, 'enqueue_scripts']);

        add_filter('plugin_action_links_photo-sphere-viewer/photo-sphere-viewer.php', [$this, 'photo_sphere_viewer_settings_link']);
    }


    /**
     * Hide unrelated plugins' notices on our own screen so the dashboard stays
     * readable — but never hide WordPress's own update and security notices,
     * or Freemius's licence and account messages.
     *
     * This used to call remove_all_actions() on all three notice hooks, which
     * also suppressed core security warnings and the licence prompts the user
     * needs to see.
     */
    public function disable_admin_notices() {
        // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Simple page check, not processing form data
        if (! isset($_GET['page']) || sanitize_text_field(wp_unslash($_GET['page'])) !== 'photo-sphere-viewer') {
            return;
        }

        foreach (['admin_notices', 'all_admin_notices', 'network_admin_notices'] as $hook) {
            $this->remove_third_party_notices($hook);
        }
    }

    /**
     * Strip every callback on a notice hook except core's and ours.
     *
     * @param string $hook Notice hook name.
     */
    private function remove_third_party_notices($hook) {
        global $wp_filter;

        if (empty($wp_filter[$hook]) || ! isset($wp_filter[$hook]->callbacks)) {
            return;
        }

        // WordPress core's own notices, by callback name.
        $core_callbacks = [
            'update_nag',
            'maintenance_nag',
            'site_admin_notice',
            'wp_admin_headers',
            'privacy_policy_guide_notice',
            'wp_page_reload_on_back_button_js',
        ];

        foreach ($wp_filter[$hook]->callbacks as $priority => $callbacks) {
            foreach ($callbacks as $id => $callback) {
                if ($this->is_protected_notice($callback['function'], $core_callbacks)) {
                    continue;
                }

                unset($wp_filter[$hook]->callbacks[$priority][$id]);
            }
        }
    }

    /**
     * Should this notice callback survive?
     *
     * @param mixed $function       Callable registered on the hook.
     * @param array $core_callbacks Names of core notice functions.
     * @return bool
     */
    private function is_protected_notice($function, array $core_callbacks) {
        if (is_string($function)) {
            // Core functions, and Freemius's procedural helpers (fs_*).
            return in_array($function, $core_callbacks, true) || strpos($function, 'fs_') === 0;
        }

        if (is_array($function) && isset($function[0])) {
            $owner = is_object($function[0]) ? get_class($function[0]) : (string) $function[0];

            // Freemius (Freemius, FS_Admin_Notices, …) and our own classes.
            return strpos($owner, 'Freemius') !== false
                || strpos($owner, 'FS_') === 0
                || strpos($owner, 'PhotoSphereViewer') === 0;
        }

        return false;
    }
    public function photo_sphere_viewer_settings_link($links) {
        $settings_link = '<a href="' . esc_url(admin_url('admin.php?page=photo-sphere-viewer')) . '">' . esc_html__('Settings', 'photo-sphere-viewer') . '</a>';
        array_unshift($links, $settings_link);
        return $links;
    }

    /**
     * Enqueue admin scripts and styles
     *
     * @param string $hook_suffix The current admin page.
     */
    public function enqueue_scripts($hook_suffix) {
        // Only load admin scripts on our admin page
        if ('toplevel_page_photo-sphere-viewer' !== $hook_suffix) {
            return;
        }

        // Enqueue WordPress media uploader
        wp_enqueue_media();

        // The viewer bundle, so the first-run screen can show a real,
        // draggable panorama instead of a screenshot. ViteAssets normally only
        // runs on the front end. Loaded only while the first-run screen can
        // still appear — once the user has saved a shortcode of their own,
        // this page goes back to admin assets alone.
        $show_first_run = ! $this->user_has_shortcodes();

        if ($show_first_run) {
            require_once PSV_PATH . 'includes/ViteAssets.php';
            $vite = new ViteAssets(rtrim(PSV_PATH, '/'), PSV_URL);
            $vite->enqueue_assets('psv');
            wp_enqueue_script('psv-main');
            wp_enqueue_style('psv-style');
        }

        $admin_assets = PSV_PATH . 'build/admin/index.asset.php';
        if (file_exists($admin_assets)) {
            $admin_assets = require $admin_assets;

            wp_enqueue_script(
                'photo-sphere-viewer-admin',
                PSV_URL . 'build/admin/index.js',
                $admin_assets['dependencies'],
                $admin_assets['version'],
                true
            );

            wp_set_script_translations('photo-sphere-viewer-admin', 'photo-sphere-viewer', PSV_PATH . 'languages/');

            wp_enqueue_style(
                'photo-sphere-viewer-admin',
                PSV_URL . 'build/admin/style-index.css',
                ['wp-components'],
                $admin_assets['version']
            );

            wp_localize_script('photo-sphere-viewer-admin', 'psvAdminData', array(
                'ajaxUrl'       => admin_url('admin-ajax.php'),
                'nonce'         => wp_create_nonce('psv_admin_nonce'),
                'version'       => PSV_VER,
                'isPro'         => ProStatus::is_active(),
                'adminUrl'      => admin_url(),
                // In-dashboard Freemius checkout when available — see Upsell.
                'upgradeUrl'    => Upsell::upgrade_url(),
                'priceFrom'     => Upsell::PRICE_FROM,
                // Generated from the same tier map the render paths use, so
                // the comparison table cannot claim a feature is Pro while the
                // code ships it free.
                'features'      => Tiers::feature_matrix(),
                // Builder fields unlocked without Pro, and the hotspot cap.
                'freeFeatures'     => Tiers::FREE_FEATURES,
                'freeHotspotLimit' => Tiers::FREE_HOTSPOT_LIMIT,
                'activatedTime' => (int) get_option('psv_activated_time', 0),
                // Bundled panorama used by the first-run screen. Empty when
                // the viewer bundle was not loaded, so the screen stays hidden.
                'demoPanorama'  => $show_first_run ? PSV_ASSETS_URL . 'img/sphere.jpg' : '',
                'elementorUrl'  => $this->get_elementor_new_page_url(),
                'hasElementor'  => did_action('elementor/loaded') || defined('ELEMENTOR_VERSION'),
                'newPageUrl'    => admin_url('post-new.php?post_type=page'),
            ));
        }
    }


    /**
     * Has the user saved any shortcode of their own yet?
     *
     * Used to decide whether the first-run screen — and the viewer bundle it
     * needs — is still relevant. Cached for the request.
     *
     * @return bool
     */
    private function user_has_shortcodes() {
        global $wpdb;

        $table = $wpdb->prefix . 'psv_shortcodes';

        $count = wp_cache_get('psv_shortcode_count', 'photo_sphere_viewer');

        if (false === $count) {
            // The table is created on `init`; stay quiet if that ever failed
            // rather than filling the debug log from an asset callback.
            $suppress = $wpdb->suppress_errors(true);
            // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- table name is safe, result cached below
            $count = (int) $wpdb->get_var("SELECT COUNT(*) FROM {$table}");
            $wpdb->suppress_errors($suppress);

            wp_cache_set('psv_shortcode_count', $count, 'photo_sphere_viewer', MINUTE_IN_SECONDS);
        }

        return $count > 0;
    }

    /**
     * Where "Build with Elementor" should send the user.
     *
     * Points at Elementor's own new-page flow when Elementor is active, and at
     * the plugin installer when it is not, so the button is never a dead end.
     *
     * @return string
     */
    private function get_elementor_new_page_url() {
        if (did_action('elementor/loaded') || defined('ELEMENTOR_VERSION')) {
            return admin_url('edit.php?post_type=page');
        }

        return admin_url('plugin-install.php?s=elementor&tab=search&type=term');
    }

    /**
     * Redirect to Welcome page after activation.
     */
    public function redirect_to_welcome_screen() {
        // Bail if no activation redirect.
        if (! get_transient('_photo_sphere_viewer_welcome_screen_activation_redirect')) {
            return;
        }

        // Delete the redirect transient.
        delete_transient('_photo_sphere_viewer_welcome_screen_activation_redirect');

        // Bail if activating from network, or bulk.
        // phpcs:ignore WordPress.Security.NonceVerification.Recommended
        if (is_network_admin() || isset($_GET['activate-multi'])) {
            return;
        }

        // Redirect to welcome page.
        wp_safe_redirect(admin_url('admin.php?page=photo-sphere-viewer&is_first_loading=1'));
        exit;
    }

    /**
     * Register admin menu.
     *
     * Add new Photo Sphere Viewer Settings admin menu.
     */
    public function register_admin_menu() {
        if (! current_user_can('manage_options')) {
            return;
        }

        add_menu_page(
            esc_html__('Photo Sphere Viewer', 'photo-sphere-viewer'),
            esc_html__('Photo Sphere Viewer', 'photo-sphere-viewer'),
            'manage_options',
            'photo-sphere-viewer',
            [$this, 'print_admin_page'],
            'data:image/svg+xml;base64,' . base64_encode('<svg viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg" id="Panorama--Streamline-Solar" height="24" width="24"><path d="M19.2093 12.8396c0 0.7784 -0.6247 1.4093 -1.3953 1.4093 -0.7707 0 -1.3954 -0.6309 -1.3954 -1.4093 0 -0.7783 0.6247 -1.4092 1.3954 -1.4092 0.7706 0 1.3953 0.6309 1.3953 1.4092Z" fill="#000000" stroke-width="1"/><path fill-rule="evenodd" clip-rule="evenodd" d="M18.4475 3.07312c-1.0594 -0.33163 -2.0289 0.51384 -2.0289 1.54693v3.62564c-1.2969 0.25199 -2.8046 0.39777 -4.4186 0.39777 -1.614 0 -3.12174 -0.14578 -4.4186 -0.39777V4.62005c0 -1.03309 -0.96947 -1.87856 -2.02888 -1.54693 -0.98141 0.30721 -1.83062 0.69715 -2.44969 1.16934C2.49454 4.70643 2 5.33865 2 6.13148V18.0787c0 0.2153 0.03738 0.4209 0.10405 0.6147 0.05983 0.174 0.14324 0.3385 0.2444 0.4922 0.32342 0.4914 0.8407 0.8942 1.44015 1.2234 0.6081 0.3341 1.35043 0.6195 2.18407 0.8524C7.64058 21.7273 9.73668 22 12 22c1.9009 0 3.6816 -0.1924 5.1889 -0.5288 1.4929 -0.3332 2.773 -0.82 3.6299 -1.445 0.2084 -0.152 0.4051 -0.3226 0.5761 -0.5116 0.3596 -0.3975 0.6051 -0.8766 0.6051 -1.4359V6.13148c0 -0.79283 -0.4945 -1.42505 -1.1028 -1.88902 -0.6191 -0.47219 -1.4683 -0.86213 -2.4497 -1.16934Zm2.1572 5.15347c-0.0269 0.01757 -0.054 0.03489 -0.0812 0.05196 -0.8221 0.51655 -1.9514 0.93001 -3.2535 1.22708 -1.5245 0.3478 -3.3351 0.54707 -5.27 0.54707 -1.9349 0 -3.74548 -0.19927 -5.27 -0.54707 -1.3021 -0.29707 -2.43136 -0.71053 -3.25355 -1.22708 -0.02716 -0.01707 -0.05421 -0.03439 -0.0811 -0.05196v9.16261l2.83071 -2.6754 1.27627 -1.0789c0.92762 -0.7842 2.31738 -0.7412 3.19207 0.1039l3.0894 2.9848c0.2555 0.2468 0.6715 0.2851 0.9752 0.0789l0.2147 -0.1458c1.0829 -0.7353 2.5436 -0.6524 3.5321 0.207l1.9011 1.6531c0.1557 -0.1877 0.1978 -0.3373 0.1978 -0.4381V8.22659Z" fill="#000000" stroke-width="1"/></svg>'),
            '58.7'
        );

        add_submenu_page(
            'photo-sphere-viewer',
            // Also the browser tab title; it was empty ("‹ Site — WordPress").
            esc_html__('Photo Sphere Viewer', 'photo-sphere-viewer'),
            esc_html__('Dashboard', 'photo-sphere-viewer'),
            'manage_options',
            'photo-sphere-viewer'
        );
    }

    /**
     * Print admin page.
     */
    public function print_admin_page() {
?>
        <div id="photo-sphere-viewer-admin-root"></div>
<?php
    }

    /**
     * Add page class to body.
     *
     * @param string $classes - body classes.
     */
    public function admin_body_class($classes) {
        $screen = get_current_screen();

        if ('toplevel_page_photo-sphere-viewer' !== $screen->id) {
            return $classes;
        }

        $classes .= ' photo-sphere-viewer-admin-page';

        // Sub page.
        $page_name = 'settings';

        // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Simple page check, not processing form data
        if (isset($_GET['sub_page']) && sanitize_text_field(wp_unslash($_GET['sub_page']))) {
            // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Simple page check, not processing form data
            $page_name = esc_attr(sanitize_text_field(wp_unslash($_GET['sub_page'])));
        }

        $classes .= ' photo-sphere-viewer-admin-page-' . $page_name;

        // Is first loading after plugin activation redirect.
        // phpcs:ignore WordPress.Security.NonceVerification
        if (isset($_GET['is_first_loading'])) {
            $classes .= ' photo-sphere-viewer-admin-first-loading';
        }

        return $classes;
    }
}
