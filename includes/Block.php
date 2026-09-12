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
     * Register the block from its built metadata.
     *
     * Silently does nothing when the plugin has not been built, matching how
     * ViteAssets treats a missing frontend manifest.
     */
    public function register() {
        if (! function_exists('register_block_type')) {
            return;
        }

        // Respect the on/off switch in the dashboard, same as the widgets.
        if (! WidgetSettings::is_widget_enabled(WidgetSettings::BLOCK_KEY)) {
            return;
        }

        $metadata = PSV_PATH . 'build/panorama';

        if (! file_exists($metadata . '/block.json')) {
            return;
        }

        register_block_type($metadata, [
            'render_callback' => [$this, 'render'],
        ]);
    }

    /**
     * The editor script needs to know the Pro state and where to send someone
     * who wants it. Admin::enqueue_scripts() only localizes on our own screen.
     */
    public function localize_editor_data() {
        if (! wp_script_is('photo-sphere-viewer-panorama-editor-script', 'registered')) {
            return;
        }

        wp_localize_script(
            'photo-sphere-viewer-panorama-editor-script',
            'psvAdminData',
            [
                'isPro'      => ProStatus::is_active(),
                'upgradeUrl' => Upsell::upgrade_url(),
                'priceFrom'  => Upsell::PRICE_FROM,
            ]
        );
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

        // Auto-rotation is Pro on this surface — see Tiers::PRO_NAVBAR_ITEMS_BY_CONTEXT.
        // Filtering here rather than relying on the shortcode's own pass, which
        // applies the default boundary.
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
            // The shortcode takes hotspots as JSON; Hotspots::build() drops
            // them when Pro is not active, so no gate is needed here.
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
}
