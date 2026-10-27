<?php

namespace PhotoSphereViewer\Includes;

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Shapes the settings array that every render path serialises into
 * `data-settings` for the frontend viewer.
 *
 * @package photo-sphere-viewer
 */
final class ViewerConfig {

    /**
     * Drop keys that carry no configuration, keeping explicit `false` values.
     *
     * The render paths previously used a bare array_filter(), which also
     * strips `false`. That silently deleted every disabled boolean — so
     * turning "MouseWheel" or "Mouse Move" off removed the key entirely and
     * the viewer fell back to its own `true` default, leaving the toggle
     * apparently broken.
     *
     * Only `null` (feature not configured) and `''` (nothing entered) are
     * removed here.
     *
     * @param array $data
     * @return array
     */
    public static function pack(array $data): array {
        return array_filter($data, static function ($value) {
            return $value !== null && $value !== '';
        });
    }

    /**
     * Text the viewer renders as HTML: captions, descriptions, scene and
     * gallery names.
     *
     * Photo Sphere Viewer injects these with innerHTML. Shortcode attributes
     * and widget settings come from anyone who can edit a post, including
     * Contributors, who may not post unfiltered HTML — so an `onerror`
     * attribute in a caption was stored XSS. Basic formatting survives.
     *
     * @param mixed $value
     * @return string
     */
    public static function html($value): string {
        return wp_kses_post((string) $value);
    }

    /**
     * A CSS length from a shortcode or widget value.
     *
     * A bare number gets `$unit`; a number that already carries a known unit
     * is kept, so `width="600px"` works instead of becoming `600px%`. Anything
     * else falls back, which also keeps stray CSS out of style attributes.
     *
     * @param mixed  $value
     * @param string $unit     Unit for bare numbers.
     * @param string $fallback Used when the value is not a length.
     * @return string
     */
    public static function css_length($value, string $unit, string $fallback): string {
        $value = trim((string) $value);

        if (is_numeric($value) && (float) $value > 0) {
            return ((float) $value) . $unit;
        }

        if (preg_match('/^\d+(?:\.\d+)?(?:px|%|vh|vw|svh|dvh|em|rem)$/', $value)) {
            return $value;
        }

        return $fallback;
    }

    /**
     * Make a virtual tour safe to start.
     *
     * Scenes without a photo are skipped while building nodes, so a link or a
     * start scene can point at an id that does not exist, and the viewer then
     * throws and shows nothing. Drop dangling links and fall back to the
     * first scene.
     *
     * @param array $nodes     Nodes with `id` and `links[].nodeId`.
     * @param int   $start_num 1-based start scene number.
     * @return array{0: array, 1: string} Nodes and a valid start node id.
     */
    public static function finalize_tour(array $nodes, $start_num): array {
        $ids = array_column($nodes, 'id');

        foreach ($nodes as &$node) {
            $node['links'] = array_values(array_filter($node['links'] ?? [], static function ($link) use ($ids, $node) {
                return in_array($link['nodeId'], $ids, true) && $link['nodeId'] !== $node['id'];
            }));
        }
        unset($node);

        $start_id = 'scene-' . max(1, (int) $start_num);
        if (!in_array($start_id, $ids, true)) {
            $start_id = $ids[0] ?? '';
        }

        return [$nodes, $start_id];
    }

    /**
     * Serialise settings for a `data-settings` attribute.
     *
     * esc_attr() does not re-encode entities that are already there, so a
     * caption typed as `&lt;img onerror=…&gt;` passed html() as harmless text,
     * reached the page unchanged, and the browser decoded it into live markup
     * before the viewer read it. Hex-escaping `<`, `>`, `&` and quotes leaves
     * nothing in the attribute for the browser to decode.
     *
     * @param array $data
     * @return string
     */
    public static function to_json(array $data): string {
        return (string) wp_json_encode($data, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT);
    }

    /** Prefix marking a base64url-encoded JSON shortcode attribute. */
    const B64_PREFIX = 'b64:';

    /**
     * Decode a JSON-valued shortcode attribute (`scenes`, `hotspots`,
     * `gallery`).
     *
     * Accepts raw JSON — what the block passes and what hand-written
     * shortcodes contain — and the bracket-free `b64:` form produced by the
     * shortcode builder and by PhotoSphereViewerShortcode::protect_json_attributes().
     * WordPress ends a shortcode at its first `]`, so raw JSON arrays only
     * survive in post content after that rewrite.
     *
     * @param mixed $value Raw attribute value.
     * @return array|null Decoded array, or null when empty or invalid.
     */
    public static function decode_json_attr($value): ?array {
        if (!is_string($value) || '' === $value) {
            return null;
        }

        if (0 === strpos($value, self::B64_PREFIX)) {
            $value = base64_decode(strtr(substr($value, strlen(self::B64_PREFIX)), '-_', '+/'), true);
            if (false === $value) {
                return null;
            }
        }

        // Block attributes arrive already clean; shortcode attributes written
        // by hand may be slashed. Try as-is first so a literal backslash in
        // the text survives.
        $decoded = json_decode($value, true);

        if (!is_array($decoded)) {
            $decoded = json_decode(wp_unslash($value), true);
        }

        return is_array($decoded) ? $decoded : null;
    }

    /**
     * Encode a JSON string as a bracket-free shortcode attribute value.
     *
     * @param string $json Valid JSON.
     * @return string `b64:` followed by unpadded base64url.
     */
    public static function encode_json_attr(string $json): string {
        return self::B64_PREFIX . rtrim(strtr(base64_encode($json), '+/', '-_'), '=');
    }
}
