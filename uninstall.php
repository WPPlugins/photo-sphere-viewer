<?php
/**
 * Fires the Freemius uninstall event for the free plugin only.
 *
 * We can't rely on the SDK's own register_uninstall_hook() callback here: it
 * bails out whenever the sibling plugin (free <-> pro) is still active, which
 * is the normal state for this parallel-activation setup — so most real
 * uninstalls never reached Freemius.
 *
 * Free and Pro share one Freemius product id (21893) via parallel_activation.
 * If Pro is active in this same request, the Freemius class is already
 * loaded with a live instance for that id — we deliberately skip in that
 * case rather than touch it: we only want the free plugin's own uninstall
 * data, not anything tied to Pro's state.
 *
 * This file lives only in the free plugin (wordpress.org-distributed). The
 * pro plugin is maintained/distributed separately via Freemius directly and
 * is intentionally not touched here.
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
    exit;
}

/**
 * Remove the data this plugin created.
 *
 * Deleting a plugin in WordPress means removing its data, so this drops the
 * saved shortcodes along with the options. Deactivating the plugin leaves
 * everything untouched — only an explicit delete reaches this file.
 */
function photo_sphere_viewer_delete_site_data() {
    global $wpdb;

    $options = array(
        'psv_widget_settings',
        'psv_db_version',
        'psv_activated_time',
        'psv_pro_activated_time',
        'psv_first_viewer_time',
    );

    foreach ( $options as $option ) {
        delete_option( $option );
    }

    delete_transient( 'psv_vite_dev_server_active' );

    // Review-notice answers live in user meta; they are site-agnostic, so
    // deleting them on every pass of a network loop is harmless.
    delete_metadata( 'user', 0, 'psv_review_notice', '', true );

    // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- table name is built from the site prefix
    $wpdb->query( "DROP TABLE IF EXISTS {$wpdb->prefix}psv_shortcodes" );
}

if ( is_multisite() ) {
    $photo_sphere_viewer_sites = get_sites( array( 'fields' => 'ids', 'number' => 0 ) );

    foreach ( $photo_sphere_viewer_sites as $photo_sphere_viewer_site_id ) {
        switch_to_blog( $photo_sphere_viewer_site_id );
        photo_sphere_viewer_delete_site_data();
        restore_current_blog();
    }
} else {
    photo_sphere_viewer_delete_site_data();
}

if ( class_exists( 'Freemius' ) ) {
    // Another plugin (Pro) already booted the SDK in this request — skip.
    return;
}

require_once dirname( __FILE__ ) . '/vendor/freemius/wordpress-sdk/start.php';

if ( ! defined( 'WP_FS__PRODUCT_21893_MULTISITE' ) ) {
    define( 'WP_FS__PRODUCT_21893_MULTISITE', true );
}

define( 'WP_FS__UNINSTALL_MODE', true );

$photo_sphere_viewer_fs = fs_dynamic_init( array(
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
) );

if ( is_object( $photo_sphere_viewer_fs ) && ! $photo_sphere_viewer_fs->is_clone() && $photo_sphere_viewer_fs->is_registered() ) {
    $photo_sphere_viewer_fs->_uninstall_plugin_event();
    $photo_sphere_viewer_fs->do_action( 'after_uninstall' );
}
