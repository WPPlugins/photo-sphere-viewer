<?php

namespace PhotoSphereViewer\Includes;

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Clickable info hotspots placed on a panorama.
 *
 * A hotspot is a marker at a yaw/pitch position that shows a label on hover
 * and opens a panel with a heading, an optional image, text and a link when
 * clicked. This is the single most-requested capability for property and
 * venue tours — "what am I looking at, and where do I click to book it".
 *
 * Pro-only, and gated here rather than at each call site so the widget, the
 * shortcode and any future render path cannot disagree.
 *
 * Output shape consumed by `buildPlugins()` in src/frontend/index.js:
 *
 *   hotspotsPlugin: { markers: [ …PSV MarkersPlugin marker objects… ] }
 *
 * @package photo-sphere-viewer
 */
final class Hotspots {

    /** Marker diameter in pixels. */
    const MARKER_SIZE = 22;

    /**
     * Build the plugin config from a list of hotspot definitions.
     *
     * Every field is optional except a position, so a half-filled repeater row
     * in Elementor still produces a usable marker rather than breaking the
     * viewer.
     *
     * @param array  $hotspots Raw rows: title, text, image, link, link_text, yaw, pitch, style.
     * @param string $context  Passed to ImageResolver for the `psv_use_original_image` filter.
     * @return array|null Plugin config, or null when there is nothing to show.
     */
    public static function build(array $hotspots, $context = 'hotspot'): ?array {
        if (!ProStatus::is_active() || empty($hotspots)) {
            return null;
        }

        $markers = [];

        foreach ($hotspots as $index => $hotspot) {
            $title = isset($hotspot['title']) ? trim((string) $hotspot['title']) : '';
            $text  = isset($hotspot['text']) ? trim((string) $hotspot['text']) : '';
            $image = isset($hotspot['image']) ? $hotspot['image'] : '';
            $link  = isset($hotspot['link']) ? trim((string) $hotspot['link']) : '';

            // A marker with nothing to say is noise on the panorama.
            if ('' === $title && '' === $text && empty($image) && '' === $link) {
                continue;
            }

            $link_text = isset($hotspot['link_text']) && '' !== trim((string) $hotspot['link_text'])
                ? trim((string) $hotspot['link_text'])
                : __('Learn more', 'photo-sphere-viewer');

            $image_url = '';
            if (!empty($image)) {
                $image_url = ImageResolver::resolve($image, false, $context);
            }

            $marker = [
                'id'       => 'psv-hotspot-' . ($index + 1),
                'position' => [
                    'yaw'   => (isset($hotspot['yaw']) ? (float) $hotspot['yaw'] : 0) . 'deg',
                    'pitch' => (isset($hotspot['pitch']) ? (float) $hotspot['pitch'] : 0) . 'deg',
                ],
                'html'     => sprintf(
                    '<span class="psv-hotspot%s"></span>',
                    (isset($hotspot['style']) && 'dark' === $hotspot['style']) ? ' psv-hotspot--dark' : ''
                ),
                'size'     => ['width' => self::MARKER_SIZE, 'height' => self::MARKER_SIZE],
                'anchor'   => 'center center',
            ];

            if ('' !== $title) {
                $marker['tooltip'] = [
                    'content'  => esc_html($title),
                    'position' => 'top center',
                ];
            }

            $panel = self::build_panel($title, $text, $image_url, $link, $link_text);
            if ('' !== $panel) {
                $marker['content'] = $panel;
            }

            $markers[] = $marker;
        }

        if (empty($markers)) {
            return null;
        }

        return ['markers' => $markers];
    }

    /**
     * The HTML shown in the side panel when a hotspot is clicked.
     *
     * Escaped here rather than in the template, because this string is
     * injected into the DOM by the viewer and never passes back through
     * WordPress's own escaping.
     *
     * @return string Empty when there is nothing beyond the tooltip.
     */
    private static function build_panel($title, $text, $image_url, $link, $link_text): string {
        // esc_url() returns an empty string for disallowed protocols such as
        // javascript:, so an unusable link produces no anchor at all rather
        // than an empty one — and does not, on its own, justify a panel.
        $safe_link = '' !== $link ? esc_url($link) : '';

        // Nothing beyond the title to show: the tooltip already says it, so
        // clicking should do nothing rather than open a panel repeating it.
        if ('' === $text && '' === $image_url && '' === $safe_link) {
            return '';
        }

        $html = '<div class="psv-hotspot-panel">';

        if ('' !== $title) {
            $html .= '<h3>' . esc_html($title) . '</h3>';
        }

        if ('' !== $image_url) {
            $html .= '<img src="' . esc_url($image_url) . '" alt="' . esc_attr($title) . '" />';
        }

        if ('' !== $text) {
            // Paragraph breaks only — hotspot text is a caption, not a post.
            $html .= wpautop(wp_kses($text, [
                'strong' => [],
                'em'     => [],
                'br'     => [],
                'a'      => ['href' => [], 'target' => [], 'rel' => []],
            ]));
        }

        if ('' !== $safe_link) {
            $html .= '<a class="psv-hotspot-link" href="' . $safe_link . '" target="_blank" rel="noopener noreferrer">'
                . esc_html($link_text) . '</a>';
        }

        return $html . '</div>';
    }

    /**
     * Normalise the `hotspots` shortcode attribute (a JSON array) into the
     * row shape build() expects.
     *
     * @param string $json Raw attribute value.
     * @return array
     */
    public static function from_json($json): array {
        if (empty($json)) {
            return [];
        }

        // Block attributes arrive already clean; shortcode attributes written
        // by hand in the editor may be slashed. Try as-is first so a literal
        // backslash in hotspot text survives.
        $decoded = json_decode($json, true);

        if (!is_array($decoded)) {
            $decoded = json_decode(wp_unslash($json), true);
        }

        if (!is_array($decoded)) {
            return [];
        }

        $rows = [];

        foreach ($decoded as $item) {
            if (!is_array($item)) {
                continue;
            }

            $rows[] = [
                'title'     => isset($item['title']) ? $item['title'] : '',
                'text'      => isset($item['text']) ? $item['text'] : '',
                'image'     => isset($item['image']) ? $item['image'] : '',
                'link'      => isset($item['link']) ? $item['link'] : '',
                'link_text' => isset($item['link_text']) ? $item['link_text'] : '',
                'yaw'       => isset($item['yaw']) ? $item['yaw'] : 0,
                'pitch'     => isset($item['pitch']) ? $item['pitch'] : 0,
                'style'     => isset($item['style']) ? $item['style'] : 'light',
            ];
        }

        return $rows;
    }

    /**
     * Normalise an Elementor repeater into the row shape build() expects.
     *
     * @param array $repeater Rows from the `hotspots` control.
     * @return array
     */
    public static function from_repeater($repeater): array {
        if (!is_array($repeater)) {
            return [];
        }

        $rows = [];

        foreach ($repeater as $item) {
            $rows[] = [
                'title'     => isset($item['hotspot_title']) ? $item['hotspot_title'] : '',
                'text'      => isset($item['hotspot_text']) ? $item['hotspot_text'] : '',
                'image'     => isset($item['hotspot_image']) ? $item['hotspot_image'] : '',
                'link'      => isset($item['hotspot_link']['url']) ? $item['hotspot_link']['url'] : '',
                'link_text' => isset($item['hotspot_link_text']) ? $item['hotspot_link_text'] : '',
                'yaw'       => isset($item['hotspot_yaw']) ? $item['hotspot_yaw'] : 0,
                'pitch'     => isset($item['hotspot_pitch']) ? $item['hotspot_pitch'] : 0,
                'style'     => isset($item['hotspot_style']) ? $item['hotspot_style'] : 'light',
            ];
        }

        return $rows;
    }
}
