<?php

namespace PhotoSphereViewer\Includes;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class ViteAssets {
    private $plugin_dir;
    private $plugin_url;
    private $is_dev;

    public function __construct($plugin_dir, $plugin_url) {
        $this->plugin_dir = $plugin_dir;
        $this->plugin_url = $plugin_url;
        $this->is_dev = $this->is_dev_server_running();
    }

    private function is_dev_server_running() {
        // Check if Vite dev server is running
        $context = stream_context_create([
            'http' => [
                'timeout' => 1,
                'ignore_errors' => true
            ]
        ]);

        $result = @file_get_contents('http://localhost:5173', false, $context);
        return $result !== false;
    }

    public function enqueue_assets($handle_prefix = 'vite') {
        if ($this->is_dev) {
            // Development mode - load from Vite dev server
            wp_enqueue_script(
                $handle_prefix . '-vite-client',
                'http://localhost:5173/@vite/client',
                [],
                PSV_VER,
                true
            );

            wp_enqueue_script(
                $handle_prefix . '-main',
                'http://localhost:5173/src/frontend/index.js',
                ['jquery'],
                PSV_VER,
                true
            );

            // Use filter to add module type
            add_filter('script_loader_tag', array($this, 'add_module_type'), 10, 3);
        } else {
            // Production mode - load built assets
            $manifest_path = $this->plugin_dir . '/assets/dist/.vite/manifest.json';

            if (file_exists($manifest_path)) {
                $manifest = json_decode(file_get_contents($manifest_path), true);

                if (isset($manifest['src/frontend/index.js'])) {
                    $main_asset = $manifest['src/frontend/index.js'];

                    wp_register_script(
                        $handle_prefix . '-main',
                        $this->plugin_url . '/assets/dist/' . $main_asset['file'],
                        ['jquery'],
                        PSV_VER,
                        true
                    );

                    // Use filter to add module type
                    add_filter('script_loader_tag', array($this, 'add_module_type'), 10, 3);

                    // Enqueue CSS if exists
                    if (isset($main_asset['css'])) {
                        foreach ($main_asset['css'] as $css_file) {
                            wp_register_style(
                                $handle_prefix . '-style',
                                $this->plugin_url . '/assets/dist/' . $css_file,
                                [],
                                PSV_VER
                            );
                        }
                    }
                }
            }
        }
    }

    public function add_module_type($tag, $handle, $src) {
        // Add type="module" to Vite scripts
        if (strpos($handle, 'vite-') !== false || strpos($handle, 'psv-') !== false) {
            $tag = str_replace( ' src=', ' type="module" src=', $tag );
        }
        return $tag;
    }
}
