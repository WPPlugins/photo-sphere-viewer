<?php

namespace PhotoSphereViewer\Includes;

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Single source of truth for the Free / Pro boundary.
 *
 * Every render path — the four Elementor widgets and all five shortcodes —
 * must decide what is gated by asking this class, so the boundary can no
 * longer drift between the widget panel, the shortcode handlers and the
 * comparison table shown on the Upgrade screen.
 *
 * @package photo-sphere-viewer
 */
final class Tiers {

    /**
     * Navbar buttons that require the Pro add-on.
     *
     * Zoom, caption, download, fullscreen and auto-rotation stay free on every
     * surface — they are what a visitor expects from a 360° viewer, and every
     * competing plugin ships them free. Auto-rotation was Pro in 2.3.0; it
     * cost us a review and no sales, so it is free again.
     *
     * Whatever is listed here must be listed everywhere: the value of a gate
     * is set by the loosest surface, and `[psv]` can always be hand-written.
     */
    const PRO_NAVBAR_ITEMS = ['move', 'description', 'gallery'];

    /**
     * How many info hotspots a panorama shows without Pro.
     *
     * Enough to label the rooms of a listing, so free users get a working
     * tour instead of a locked panel. Pro removes the cap and adds a photo to
     * each hotspot's panel.
     */
    const FREE_HOTSPOT_LIMIT = 5;

    /**
     * Features that used to be Pro and are now free, keyed as the admin
     * shortcode builder names them. Localized as `psvAdminData.freeFeatures`
     * so the builder unlocks exactly what the render paths allow.
     */
    const FREE_FEATURES = [
        'autorotate',
        'gyroscope',
        'hotspots',
        'video_autoplay',
        'video_loop',
        'ar_env',
        'ar_skybox',
    ];

    /**
     * Extra Pro-only navbar items for specific render surfaces.
     *
     * Keyed by the context passed to filter_navbar(). A surface listed here is
     * stricter than the default boundary — everything in PRO_NAVBAR_ITEMS plus
     * whatever is listed for that context. Currently empty: every surface
     * shares one boundary.
     *
     * Before adding an entry, note that a stricter surface is only as strong
     * as the loosest one — anything left free in `[psv]` can be reached by
     * writing the shortcode by hand instead of using that surface.
     */
    const PRO_NAVBAR_ITEMS_BY_CONTEXT = [];

    /**
     * Is this navbar item Pro-only?
     *
     * @param string $item    Navbar item slug.
     * @param string $context Render surface, e.g. 'block'. Defaults to the
     *                        boundary shared by widgets and shortcodes.
     */
    public static function is_navbar_item_pro($item, string $context = 'default'): bool {
        if (in_array($item, self::PRO_NAVBAR_ITEMS, true)) {
            return true;
        }

        $extra = self::PRO_NAVBAR_ITEMS_BY_CONTEXT[$context] ?? [];

        return in_array($item, $extra, true);
    }

    /**
     * Every navbar item that is Pro-only on a given surface.
     *
     * @param string $context Render surface.
     * @return string[]
     */
    public static function pro_navbar_items(string $context = 'default'): array {
        return array_merge(
            self::PRO_NAVBAR_ITEMS,
            self::PRO_NAVBAR_ITEMS_BY_CONTEXT[$context] ?? []
        );
    }

    /**
     * Strip Pro-only navbar items unless the Pro add-on is active.
     *
     * @param array  $items   Navbar item slugs, in display order.
     * @param string $context Render surface, e.g. 'block'.
     * @return array Filtered list, re-indexed.
     */
    public static function filter_navbar(array $items, string $context = 'default'): array {
        // Drop blanks from hand-typed attributes like navbar="zoom,,caption".
        $items = array_filter($items, static function ($item) {
            return is_string($item) && $item !== '';
        });

        if (ProStatus::is_active()) {
            return array_values($items);
        }

        return array_values(array_filter($items, function ($item) use ($context) {
            return !self::is_navbar_item_pro($item, $context);
        }));
    }

    /**
     * Should this render path load the un-scaled original upload?
     *
     * Full-resolution loading is a Pro feature on every surface. Free users
     * get WordPress's `-scaled` copy, which is what core would have served
     * anyway — nothing is taken away from them that core provided.
     *
     * @param string $requested 'yes' / 'no' style opt-in from the caller.
     * @return bool
     */
    public static function allow_original_image($requested): bool {
        if (!ProStatus::is_active()) {
            return false;
        }

        if (is_bool($requested)) {
            return $requested;
        }

        return $requested !== 'no' && $requested !== '';
    }

    /**
     * Maximum hotspots rendered per panorama, or null for no limit (Pro).
     */
    public static function hotspot_limit(): ?int {
        return ProStatus::is_active() ? null : self::FREE_HOTSPOT_LIMIT;
    }

    /**
     * May a hotspot's panel show a photo? Pro only — free panels carry the
     * title, text and link.
     */
    public static function allow_hotspot_images(): bool {
        return ProStatus::is_active();
    }

    /**
     * The complete feature matrix, used by the Upgrade screen's comparison
     * table. Generated here rather than hard-coded in JavaScript so the table
     * cannot claim something is Pro while the code ships it free.
     *
     * @return array<int, array{category: string, items: array<int, array{name: string, free: bool}>}>
     */
    public static function feature_matrix(): array {
        return [
            [
                'category' => __('Panorama viewer', 'photo-sphere-viewer'),
                'items'    => [
                    ['name' => __('360° panorama display, drag, pinch & touch', 'photo-sphere-viewer'), 'free' => true],
                    ['name' => __('Unlimited panoramas — no watermark, no cap', 'photo-sphere-viewer'), 'free' => true],
                    ['name' => __('Zoom, caption, download & fullscreen controls', 'photo-sphere-viewer'), 'free' => true],
                    ['name' => __('Auto-rotation, with speed and start delay', 'photo-sphere-viewer'), 'free' => true],
                    ['name' => __('Field of view, start angle, movement & fisheye', 'photo-sphere-viewer'), 'free' => true],
                    ['name' => __('Navbar, caption & typography styling', 'photo-sphere-viewer'), 'free' => true],
                    ['name' => __('On-screen move buttons', 'photo-sphere-viewer'), 'free' => false],
                    ['name' => __('Description panel over the viewer', 'photo-sphere-viewer'), 'free' => false],
                    ['name' => __('Full-resolution originals — keeps 40MP drone detail WordPress would downscale', 'photo-sphere-viewer'), 'free' => false],
                    ['name' => __('Panorama gallery bar', 'photo-sphere-viewer'), 'free' => false],
                    ['name' => __('Info hotspots — up to 5 per panorama, with a label, text and a link', 'photo-sphere-viewer'), 'free' => true],
                    ['name' => __('Unlimited hotspots, with a photo in each panel', 'photo-sphere-viewer'), 'free' => false],
                ],
            ],
            [
                'category' => __('Virtual tour', 'photo-sphere-viewer'),
                'items'    => [
                    ['name' => __('Unlimited scenes linked by 3D arrow hotspots', 'photo-sphere-viewer'), 'free' => true],
                    ['name' => __('Per-scene starting angle and caption', 'photo-sphere-viewer'), 'free' => true],
                    ['name' => __('Zoom, fullscreen & download controls', 'photo-sphere-viewer'), 'free' => true],
                    ['name' => __('Auto-rotation through each scene', 'photo-sphere-viewer'), 'free' => true],
                    ['name' => __('Scene gallery bar — visitors jump straight to a room', 'photo-sphere-viewer'), 'free' => false],
                    ['name' => __('Compass overlay showing which way the visitor faces', 'photo-sphere-viewer'), 'free' => false],
                ],
            ],
            [
                'category' => __('360° video', 'photo-sphere-viewer'),
                'items'    => [
                    ['name' => __('360° video playback with play, seek & volume', 'photo-sphere-viewer'), 'free' => true],
                    ['name' => __('Zoom, caption, download & fullscreen controls', 'photo-sphere-viewer'), 'free' => true],
                    ['name' => __('Muted autoplay on page load', 'photo-sphere-viewer'), 'free' => true],
                    ['name' => __('Loop playback', 'photo-sphere-viewer'), 'free' => true],
                ],
            ],
            [
                'category' => __('AR 3D viewer', 'photo-sphere-viewer'),
                'items'    => [
                    ['name' => __('.glb / .gltf model embed with mobile AR button', 'photo-sphere-viewer'), 'free' => true],
                    ['name' => __('Poster image, alt text, sizing & alignment', 'photo-sphere-viewer'), 'free' => true],
                    ['name' => __('Auto-rotate and shadow intensity', 'photo-sphere-viewer'), 'free' => true],
                    ['name' => __('HDR environment lighting — products look lit, not flat', 'photo-sphere-viewer'), 'free' => true],
                    ['name' => __('Skybox background image', 'photo-sphere-viewer'), 'free' => true],
                    ['name' => __('Custom camera orbit for a fixed product angle', 'photo-sphere-viewer'), 'free' => false],
                    ['name' => __('Lock zoom and tap-to-rotate gestures', 'photo-sphere-viewer'), 'free' => false],
                ],
            ],
            [
                'category' => __('Viewer plugins', 'photo-sphere-viewer'),
                'items'    => [
                    ['name' => __('Gyroscope — phone viewing follows head movement', 'photo-sphere-viewer'), 'free' => true],
                    ['name' => __('Restricted viewing angle (visible range)', 'photo-sphere-viewer'), 'free' => false],
                ],
            ],
            [
                'category' => __('Building pages', 'photo-sphere-viewer'),
                'items'    => [
                    ['name' => __('Four Elementor widgets, individually switchable', 'photo-sphere-viewer'), 'free' => true],
                    ['name' => __('360° Panorama block for the block editor', 'photo-sphere-viewer'), 'free' => true],
                    ['name' => __('Visual shortcode builder', 'photo-sphere-viewer'), 'free' => true],
                    ['name' => __('Works inside WooCommerce product descriptions', 'photo-sphere-viewer'), 'free' => true],
                ],
            ],
            [
                'category' => __('Support', 'photo-sphere-viewer'),
                'items'    => [
                    ['name' => __('Community support forum', 'photo-sphere-viewer'), 'free' => true],
                    ['name' => __('Priority email support', 'photo-sphere-viewer'), 'free' => false],
                ],
            ],
        ];
    }
}
