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
}
