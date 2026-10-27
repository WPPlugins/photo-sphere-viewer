<?php

namespace PhotoSphereViewer\Includes;

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Block editor support.
 *
 * The block is dynamic: its front-end markup is produced by the same
 * PhotoSphereViewerShortcode::render_shortcode() that serves `[psv]`, so the
 * viewer config and the Free/Pro boundary are defined once. Attributes are
 * mapped onto shortcode attributes here.
 *
 * @package photo-sphere-viewer
 */
class Block {

    /** @var PhotoSphereViewerShortcode */
    private $shortcode;

    public function __construct(PhotoSphereViewerShortcode $shortcode) {
        $this->shortcode = $shortcode;

        add_action('init', [$this, 'register']);
        add_action('enqueue_block_editor_assets', [$this, 'localize_editor_data']);
    }

    /**
     * Register the blocks from their built metadata.
     *
     * Silently does nothing when the plugin has not been built, matching how
     * ViteAssets treats a missing frontend manifest.
     */
    public function register() {
        if (! function_exists('register_block_type')) {
            return;
        }

        $blocks = [
            WidgetSettings::BLOCK_KEY      => ['build/panorama', 'render'],
            WidgetSettings::TOUR_BLOCK_KEY => ['build/tour', 'render_tour'],
        ];

        foreach ($blocks as $key => [$dir, $callback]) {
            // Respect the on/off switch in the dashboard, same as the widgets.
            if (! WidgetSettings::is_widget_enabled($key)) {
                continue;
            }

            $metadata = PSV_PATH . $dir;

            if (! file_exists($metadata . '/block.json')) {
                continue;
            }

            register_block_type($metadata, [
                'render_callback' => [$this, $callback],
            ]);
        }
    }

    /**
     * The editor scripts need to know the Pro state, where to send someone who
     * wants it, and where the viewer bundle lives for the position picker.
     * Admin::enqueue_scripts() only localizes on our own screen.
     */
    public function localize_editor_data() {
        $handles = array_filter(
            ['photo-sphere-viewer-panorama-editor-script', 'photo-sphere-viewer-tour-editor-script'],
            static function ($handle) {
                return wp_script_is($handle, 'registered');
            }
        );

        if (empty($handles)) {
            return;
        }

        require_once PSV_PATH . 'includes/ViteAssets.php';
        $vite = new ViteAssets(rtrim(PSV_PATH, '/'), PSV_URL);

        $data = [
            'isPro'            => ProStatus::is_active(),
            'upgradeUrl'       => Upsell::upgrade_url(),
            'priceFrom'        => Upsell::PRICE_FROM,
            'freeHotspotLimit' => Tiers::FREE_HOTSPOT_LIMIT,
            // Loaded on demand by src/shared/PositionPicker.js.
            'viewerAssets'     => $vite->asset_urls(),
        ];

        foreach ($handles as $handle) {
            wp_localize_script($handle, 'psvAdminData', $data);
        }
    }

    /**
     * Render the block by delegating to the `[psv]` shortcode handler.
     *
     * @param array $attributes Block attributes, already validated against
     *                          block.json's schema by WordPress.
     * @return string
     */
    public function render($attributes) {
        $image = '';
        if (! empty($attributes['imageId'])) {
            $image = (string) (int) $attributes['imageId'];
        } elseif (! empty($attributes['imageUrl'])) {
            $image = $attributes['imageUrl'];
        }

        if ('' === $image) {
            return '';
        }

        $navbar = [];
        if (! empty($attributes['showZoom']))       $navbar[] = 'zoom';
        if (! empty($attributes['showAutorotate'])) $navbar[] = 'autorotate';
        if (! empty($attributes['showCaption']))    $navbar[] = 'caption';
        if (! empty($attributes['showDownload']))   $navbar[] = 'download';
        if (! empty($attributes['showFullscreen'])) $navbar[] = 'fullscreen';

        // Filter with the 'block' context so Tiers::PRO_NAVBAR_ITEMS_BY_CONTEXT
        // can make this surface stricter, rather than relying on the
        // shortcode's own pass, which applies the default boundary.
        $navbar = Tiers::filter_navbar($navbar, 'block');

        $autoplay = ! empty($attributes['autorotateAutoplay'])
            && in_array('autorotate', $navbar, true);

        $atts = [
            'image'               => $image,
            'caption'             => isset($attributes['caption']) ? $attributes['caption'] : '',
            'height'              => isset($attributes['height']) ? (int) $attributes['height'] : 70,
            'navbar'              => empty($attributes['showNavbar']) ? '' : implode(',', $navbar),
            'autorotate_autoplay' => $autoplay ? 'yes' : 'no',
            'use_original'        => ! empty($attributes['useOriginal']) ? 'yes' : 'no',
            // The shortcode takes hotspots as JSON; Hotspots::build() applies
            // the free cap and drops panel photos, so no gate is needed here.
            'hotspots'            => ! empty($attributes['hotspots']) && is_array($attributes['hotspots'])
                ? wp_json_encode($attributes['hotspots'])
                : '',
        ];

        $html = $this->shortcode->render_shortcode($atts);

        $wrapper = function_exists('get_block_wrapper_attributes')
            ? get_block_wrapper_attributes()
            : '';

        return sprintf('<div %1$s>%2$s</div>', $wrapper, $html);
    }

    /**
     * Render the tour block by delegating to the `[psv_tour]` handler.
     *
     * Scenes are stored with stable ids so links survive reordering; the
     * shortcode wants 1-based scene numbers, so they are mapped here.
     *
     * @param array $attributes Block attributes.
     * @return string
     */
    public function render_tour($attributes) {
        $scenes = array_values(array_filter(
            isset($attributes['scenes']) && is_array($attributes['scenes']) ? $attributes['scenes'] : [],
            static function ($scene) {
                return is_array($scene) && (! empty($scene['imageId']) || ! empty($scene['imageUrl']));
            }
        ));

        if (empty($scenes)) {
            return '';
        }

        $number = [];
        foreach ($scenes as $i => $scene) {
            $number[(string) ($scene['id'] ?? '')] = $i + 1;
        }

        $rows = [];
        foreach ($scenes as $scene) {
            $image_id = ! empty($scene['imageId']) ? (int) $scene['imageId'] : 0;

            $links = [];
            $yaws  = [];
            foreach ((array) ($scene['links'] ?? []) as $link) {
                $target = (string) ($link['to'] ?? '');
                if (! isset($number[$target])) {
                    continue; // Target scene was removed or has no photo.
                }
                $links[] = $number[$target];
                $yaws[]  = (float) ($link['yaw'] ?? 0);
            }

            $row = [
                'name'     => (string) ($scene['name'] ?? ''),
                'panorama' => $image_id ? (string) $image_id : (string) $scene['imageUrl'],
                'caption'  => (string) ($scene['caption'] ?? ''),
                'yaw'      => (float) ($scene['yaw'] ?? 0),
                'pitch'    => (float) ($scene['pitch'] ?? 0),
            ];

            // A small thumbnail for the gallery bar instead of the full panorama.
            $thumb = $image_id ? wp_get_attachment_image_url($image_id, 'medium') : '';
            if ($thumb) {
                $row['thumbnail'] = $thumb;
            }

            if ($links) {
                $row['links']     = implode(',', $links);
                $row['link_yaws'] = implode(',', $yaws);
            }

            $rows[] = $row;
        }

        $navbar = [];
        if (! empty($attributes['showZoom']))       $navbar[] = 'zoom';
        if (! empty($attributes['showAutorotate'])) $navbar[] = 'autorotate';
        if (! empty($attributes['showCaption']))    $navbar[] = 'caption';
        if (! empty($attributes['showFullscreen'])) $navbar[] = 'fullscreen';

        $navbar = Tiers::filter_navbar($navbar, 'block');

        $start = (string) ($attributes['startScene'] ?? '');

        $atts = [
            'scenes'              => wp_json_encode($rows),
            'start_scene'         => $number[$start] ?? 1,
            'height'              => isset($attributes['height']) ? (int) $attributes['height'] : 70,
            'navbar'              => empty($attributes['showNavbar']) ? '' : implode(',', $navbar),
            'autorotate_autoplay' => (! empty($attributes['autorotateAutoplay']) && in_array('autorotate', $navbar, true)) ? 'yes' : 'no',
            // Gallery, compass and full resolution are gated inside the shortcode.
            'gallery'             => ! empty($attributes['showGallery']) ? 'yes' : 'no',
            'compass'             => ! empty($attributes['showCompass']) ? 'yes' : 'no',
            'use_original'        => ! empty($attributes['useOriginal']) ? 'yes' : 'no',
        ];

        $html = $this->shortcode->render_tour_shortcode($atts);

        $wrapper = function_exists('get_block_wrapper_attributes')
            ? get_block_wrapper_attributes()
            : '';

        return sprintf('<div %1$s>%2$s</div>', $wrapper, $html);
    }
}
