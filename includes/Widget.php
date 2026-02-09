<?php

namespace PhotoSphereViewer\Includes;

use Elementor\Controls_Manager;
use Elementor\Widget_Base;
use Elementor\Group_Control_Typography;


class Photo_Sphere_Viewer extends Widget_Base {

    /**
     * Check if pro plugin is activated
     */
    private function is_pro_activated() {
        return defined('PHOTO_SPHERE_VIEWER_PRO_VERSION') || class_exists('PhotoSphereViewerPro\\Plugin');
    }


    public function get_name() {
        return 'photo-sphere-viewer';
    }

    public function get_title() {
        return __('Photo Sphere Viewer', 'photo-sphere-viewer');
    }

    public function get_icon() {
        return 'eicon-google-maps';
    }

    public function get_categories() {
        return ['photo-sphere-viewer'];
    }

    public function get_script_depends() {
        return ['psv-main'];
    }

    public function get_style_depends() {
        return ['psv-style'];
    }

    protected function register_controls() {
        /**
         * !Content Section
         */
        $this->start_controls_section(
            '_content_section',
            [
                'label' => __('Content', 'photo-sphere-viewer'),
                'tab'   => Controls_Manager::TAB_CONTENT,
            ]
        );
        $this->add_control(
            'viewer_width',
            [
                'label'      => __('Width', 'photo-sphere-viewer'),
                'type'       => Controls_Manager::SLIDER,
                'size_units' => ['px', '%', 'vw'],
                'range'      => [
                    'px' => [
                        'min'  => 300,
                        'max'  => 3000,
                        'step' => 5,
                    ],
                    '%'  => [
                        'min' => 0,
                        'max' => 100,
                    ],
                ],
                'default'    => [
                    'unit' => '%',
                    'size' => 100,
                ],
                'selectors'  => [
                    '{{WRAPPER}} .photo-sphere-viewer' => 'width: {{SIZE}}{{UNIT}};',
                ],
            ]
        );
        $this->add_control(
            'viewer_height',
            [
                'label'       => __('Height', 'photo-sphere-viewer'),
                'type'        => Controls_Manager::SLIDER,
                'size_units'  => ['px', '%', 'vh'],
                'default'     => [
                    'unit' => 'vh',
                    'size' => 70,
                ],
                'selectors'   => [
                    '{{WRAPPER}} .photo-sphere-viewer' => 'height: {{SIZE}}{{UNIT}};',
                ],
                'render_type' => 'template',
            ]
        );

        $this->add_control(
            'caption',
            [
                'label'       => __('Caption', 'photo-sphere-viewer'),
                'label_block' => true,
                'type'        => Controls_Manager::TEXT,
                'default'     => __('Bryce Canyon National Park', 'photo-sphere-viewer'),
                'placeholder' => __('Type your title here', 'photo-sphere-viewer'),
                'separator'   => 'before',
            ]
        );

        $this->add_control(
            'image',
            [
                'label'       => __('Image', 'photo-sphere-viewer'),
                'type'        => Controls_Manager::MEDIA,
                'default'     => [
                    'url' => PSV_ASSETS_URL . 'img/bryce-canyon-national-park.jpg',

                ],
                'render_type' => 'template',
            ]
        );
        $this->end_controls_section();
        $this->start_controls_section(
            'settings_controls',
            [
                'label' => __('Controls', 'photo-sphere-viewer'),
                'tab'   => Controls_Manager::TAB_CONTENT,
            ]
        );
        $this->start_controls_tabs(
            'tab_standard'
        );
        $this->start_controls_tab(
            'standard',
            [
                'label' => __('Standard', 'photo-sphere-viewer'),
            ]
        );
        $this->add_control(
            'heading_navbar',
            [
                'label'     => __('N A V B A R', 'photo-sphere-viewer'),
                'type'      => Controls_Manager::HEADING,
                // 'separator' => 'before',
            ]
        );
        $this->add_control(
            'show_navbar',
            [
                'label'        => __('Show Navbar', 'photo-sphere-viewer'),
                'type'         => Controls_Manager::SWITCHER,
                'label_on'     => __('Yes', 'photo-sphere-viewer'),
                'label_off'    => __('No', 'photo-sphere-viewer'),
                'return_value' => 'yes',
                'default'      => 'yes',
            ]
        );

        $this->add_control(
            'show_caption',
            [
                'label'        => __('Show Caption', 'photo-sphere-viewer'),
                'type'         => Controls_Manager::SWITCHER,
                'label_on'     => __('Yes', 'photo-sphere-viewer'),
                'label_off'    => __('No', 'photo-sphere-viewer'),
                'return_value' => 'yes',
                'default'      => 'yes',
                'condition'    => [
                    'show_navbar' => 'yes',
                ],
            ]
        );

        $this->add_control(
            'show_zoom',
            [
                'label'        => __('Show Zoom', 'photo-sphere-viewer'),
                'type'         => Controls_Manager::SWITCHER,
                'label_on'     => __('Yes', 'photo-sphere-viewer'),
                'label_off'    => __('No', 'photo-sphere-viewer'),
                'return_value' => 'yes',
                'default'      => 'yes',
                'condition'    => [
                    'show_navbar' => 'yes',
                ],
            ]
        );
        $this->add_control(
            'show_download',
            [
                'label'        => __('Show Download', 'photo-sphere-viewer'),
                'type'         => Controls_Manager::SWITCHER,
                'label_on'     => __('Yes', 'photo-sphere-viewer'),
                'label_off'    => __('No', 'photo-sphere-viewer'),
                'return_value' => 'yes',
                'default'      => 'yes',
                'condition'    => [
                    'show_navbar' => 'yes',
                ],
            ]
        );
        // Premium Features Section
        $this->add_control(
            'premium_features_heading',
            [
                'label' => __('Premium Features', 'photo-sphere-viewer') . (!$this->is_pro_activated() ? ' 🔒' : ''),
                'type' => Controls_Manager::HEADING,
                'separator' => 'before',
            ]
        );

        // Show upgrade notice for non-pro users
        if (!$this->is_pro_activated()) {
            $this->add_control(
                'premium_upgrade_notice',
                [
                    'type' => Controls_Manager::RAW_HTML,
                    'raw' => '<div style="background: linear-gradient(135deg, #ea6666 0%, #c00cf9 100%); color: white; padding: 15px; border-radius: 8px; margin: 10px 0; text-align: center;"><p style="margin: 0; font-weight: 600;">🚀 ' . __('Unlock Premium Features', 'photo-sphere-viewer') . '</p><p style="margin: 5px 0 0 0; font-size: 13px; opacity: 0.9;">' . __('Get access to advanced navbar controls with the Pro version', 'photo-sphere-viewer') . '</p><a href="' . esc_url(get_admin_url(null, 'admin.php?page=photo-sphere-viewer-pricing')) . '" target="_blank" style="display: inline-block; background: rgba(255,255,255,0.2); color: white; padding: 8px 16px; border-radius: 4px; text-decoration: none; margin-top: 8px; font-size: 12px; font-weight: 600;">' . __('Upgrade Now', 'photo-sphere-viewer') . '</a></div>',
                ]
            );
        }

        $this->add_control(
            'show_move',
            [
                'label'        => __('Show Move', 'photo-sphere-viewer') . (!$this->is_pro_activated() ? ' 🔒' : ''),
                'type'         => Controls_Manager::SWITCHER,
                'label_on'     => __('Yes', 'photo-sphere-viewer'),
                'label_off'    => __('No', 'photo-sphere-viewer'),
                'return_value' => 'yes',
                'default'      => $this->is_pro_activated() ? 'yes' : '',
                'condition'    => [
                    'show_navbar' => 'yes',
                ],
                'description'  => !$this->is_pro_activated() ? __('Available in Pro version', 'photo-sphere-viewer') : '',
            ]
        );

        $this->add_control(
            'show_fullscreen',
            [
                'label'        => __('Show Fullscreen', 'photo-sphere-viewer') . (!$this->is_pro_activated() ? ' 🔒' : ''),
                'type'         => Controls_Manager::SWITCHER,
                'label_on'     => __('Yes', 'photo-sphere-viewer'),
                'label_off'    => __('No', 'photo-sphere-viewer'),
                'return_value' => 'yes',
                'default'      => $this->is_pro_activated() ? 'yes' : '',
                'condition'    => [
                    'show_navbar' => 'yes',
                ],
                'description'  => !$this->is_pro_activated() ? __('Available in Pro version', 'photo-sphere-viewer') : '',
            ]
        );

        $this->add_control(
            'show_autorotate',
            [
                'label'        => __('Show Autorotate', 'photo-sphere-viewer') . (!$this->is_pro_activated() ? ' 🔒' : ''),
                'type'         => Controls_Manager::SWITCHER,
                'label_on'     => __('Yes', 'photo-sphere-viewer'),
                'label_off'    => __('No', 'photo-sphere-viewer'),
                'return_value' => 'yes',
                'default'      => $this->is_pro_activated() ? 'yes' : '',
                'condition'    => [
                    'show_navbar' => 'yes',
                ],
                'description'  => !$this->is_pro_activated() ? __('Available in Pro version', 'photo-sphere-viewer') : '',
            ]
        );

        $this->add_control(
            'show_description',
            [
                'label'        => __('Show Description', 'photo-sphere-viewer') . (!$this->is_pro_activated() ? ' 🔒' : ''),
                'type'         => Controls_Manager::SWITCHER,
                'label_on'     => __('Yes', 'photo-sphere-viewer'),
                'label_off'    => __('No', 'photo-sphere-viewer'),
                'return_value' => 'yes',
                'default'      => $this->is_pro_activated() ? 'yes' : '',
                'condition'    => [
                    'show_navbar' => 'yes',
                ],
                'description'  => !$this->is_pro_activated() ? __('Available in Pro version', 'photo-sphere-viewer') : '',
            ]
        );

        $this->add_control(
            'description_text',
            [
                'label'        => __('Description Text', 'photo-sphere-viewer'),
                'type'         => Controls_Manager::TEXTAREA,
                'rows'         => 10,
                'default'      => '<p><strong>Pellentesque habitant morbi tristique</strong> senectus et netus et malesuada fames ac turpis egestas.
      Vestibulum tortor quam, feugiat vitae, ultricies eget, tempor sit amet, ante. Donec eu libero sit amet quam
      egestas semper. <em>Aenean ultricies mi vitae est.</em> Mauris placerat eleifend leo. Quisque sit amet est et
      sapien ullamcorper pharetra. Vestibulum erat wisi, condimentum sed, <code>commodo vitae</code>, ornare sit amet,
      wisi. Aenean fermentum, elit eget tincidunt condimentum, eros ipsum rutrum orci, sagittis tempus lacus enim ac
      dui. <a href="#">Donec non enim</a> in turpis pulvinar facilisis. Ut felis.</p>',
                'condition'    => [
                    'show_description' => 'yes',
                ],
            ],
        );
        $this->add_control(
            'fisheye',
            [
                'label'        => __('Fisheye', 'photo-sphere-viewer'),
                'type'         => Controls_Manager::SWITCHER,
                'label_on'     => __('Yes', 'photo-sphere-viewer'),
                'label_off'    => __('No', 'photo-sphere-viewer'),
                'return_value' => 'yes',
                'default'      => 'yes',
                'separator'    => 'before',
            ]
        );
        $this->add_control(
            'mousewheel',
            [
                'label'        => __('MouseWheel', 'photo-sphere-viewer'),
                'type'         => Controls_Manager::SWITCHER,
                'label_on'     => __('Yes', 'photo-sphere-viewer'),
                'label_off'    => __('No', 'photo-sphere-viewer'),
                'return_value' => 'yes',
                'default'      => 'yes',
            ]
        );
        $this->add_control(
            'mousewheel_ctrl_key',
            [
                'label'        => __('MouseWheel CTRL Key', 'photo-sphere-viewer'),
                'type'         => Controls_Manager::SWITCHER,
                'label_on'     => __('Yes', 'photo-sphere-viewer'),
                'label_off'    => __('No', 'photo-sphere-viewer'),
                'return_value' => 'yes',
                'default'      => 'yes',
            ]
        );
        $this->add_control(
            'touch_move_two_fingers',
            [
                'label'        => __('Touch Move Two Fingers', 'photo-sphere-viewer'),
                'type'         => Controls_Manager::SWITCHER,
                'label_on'     => __('Yes', 'photo-sphere-viewer'),
                'label_off'    => __('No', 'photo-sphere-viewer'),
                'return_value' => 'yes',
                'default'      => 'yes',
            ]
        );
        $this->add_control(
            'mouse_move',
            [
                'label'        => __('Mouse Move', 'photo-sphere-viewer'),
                'type'         => Controls_Manager::SWITCHER,
                'label_on'     => __('Yes', 'photo-sphere-viewer'),
                'label_off'    => __('No', 'photo-sphere-viewer'),
                'return_value' => 'yes',
                'default'      => 'yes',
            ]
        );
        $this->add_control(
            'capture_cursor',
            [
                'label'        => __('Capture Cursor', 'photo-sphere-viewer'),
                'type'         => Controls_Manager::SWITCHER,
                'label_on'     => __('Yes', 'photo-sphere-viewer'),
                'label_off'    => __('No', 'photo-sphere-viewer'),
                'return_value' => 'yes',
                'default'      => 'no',
            ]
        );

        $this->end_controls_tab();
        $this->start_controls_tab(
            'advanced',
            [
                'label' => __('Advanced', 'photo-sphere-viewer'),
            ]
        );
        $this->add_control(
            'min_fov',
            [
                'label'   => __('MinFov', 'photo-sphere-viewer'),
                'description' => __('Minimal field of view (maximum zoom), between 1 and maxFov.', 'photo-sphere-viewer'),
                'type'    => Controls_Manager::NUMBER,
                'min'     => 1,
                'max'     => 179,
                'step'    => 1,
                'default' => 30,
            ]
        );
        $this->add_control(
            'max_fov',
            [
                'label'   => __('MaxFov', 'photo-sphere-viewer'),
                'description' => __('Maximum field of view (minimum zoom), between minFov and 180.', 'photo-sphere-viewer'),
                'type'    => Controls_Manager::NUMBER,
                'min'     => 1,
                'max'     => 180,
                'step'    => 1,
                'default' => 90,
            ]
        );
        $this->add_control(
            'default_zoom_level',
            [
                'label'   => __('Zoom Level', 'photo-sphere-viewer'),
                'description' => __('Default zoom level, between 1 and maxFov.', 'photo-sphere-viewer'),
                'type'    => Controls_Manager::NUMBER,
                'default' => 30,
            ]
        );
        $this->add_control(
            'default_longitude',
            [
                'label'   => __('Default LongiTude', 'photo-sphere-viewer'),
                'description' => __('Default longitude, between -180 and 180.', 'photo-sphere-viewer'),
                'type'    => Controls_Manager::NUMBER,
                'default' => 0,
            ]
        );
        $this->add_control(
            'default_latitude',
            [
                'label'   => __('Default Latitude', 'photo-sphere-viewer'),
                'description' => __('Default latitude, between -90 and 90.', 'photo-sphere-viewer'),
                'type'    => Controls_Manager::NUMBER,
                'default' => 0,
            ]
        );
        $this->add_control(
            'longitude_range',
            [
                'label'   => __('LongiTude Range', 'photo-sphere-viewer'),
                'description' => __('Longitude range, between -180 and 180.', 'photo-sphere-viewer'),
                'type'    => Controls_Manager::NUMBER,
                'default' => 0,
            ]
        );
        $this->add_control(
            'latitude_range',
            [
                'label'   => __('Latitude Range', 'photo-sphere-viewer'),
                'description' => __('Latitude range, between -90 and 90.', 'photo-sphere-viewer'),
                'type'    => Controls_Manager::NUMBER,
                'default' => 0,
            ]
        );
        $this->add_control(
            'auto_rotate_delay',
            [
                'label'   => __('Auto Rotate Delay', 'photo-sphere-viewer'),
                'description' => __('Auto rotate delay, in milliseconds.', 'photo-sphere-viewer'),
                'type'    => Controls_Manager::NUMBER,
                'min'     => 0,
                'max'     => 7000,
                'step'    => 5,
                'default' => 100,
            ]
        );
        $this->add_control(
            'move_speed',
            [
                'label'   => __('Move Speed', 'photo-sphere-viewer'),
                'description' => __('Move speed, in pixels per second.', 'photo-sphere-viewer'),
                'type'    => Controls_Manager::NUMBER,
                'default' => 1,
            ]
        );
        $this->add_control(
            'mouse_wheel_speed',
            [
                'label'   => __('Mouse Wheel Speed', 'photo-sphere-viewer'),
                'description' => __('Mouse wheel speed, in pixels per second.', 'photo-sphere-viewer'),
                'type'    => Controls_Manager::NUMBER,
                'default' => 1,
            ]
        );

        $this->add_control(
            'zoom_button_increment',
            [
                'label'   => __('Zoom Button Increment', 'photo-sphere-viewer'),
                'description' => __('Zoom button increment, in degrees.', 'photo-sphere-viewer'),
                'type'    => Controls_Manager::NUMBER,
                'default' => 2,
            ]
        );
        $this->end_controls_tab();
        $this->end_controls_tabs();
        $this->end_controls_section();
        $this->start_controls_section(
            /**
             * ! Style Section
             */
            '_style_section',
            [
                'label' => __('Navbar', 'photo-sphere-viewer'),
                'tab'   => Controls_Manager::TAB_STYLE,
            ]
        );
        $this->add_control(
            'navbar_background',
            [
                'label'     => __('Background', 'photo-sphere-viewer'),
                'type'      => Controls_Manager::COLOR,
                'selectors' => [
                    '{{WRAPPER}} .psv-navbar' => 'background: {{VALUE}}',
                ],
            ]
        );
        $this->add_control(
            'title_heading',
            [
                'label'     => __('Title', 'photo-sphere-viewer'),
                'type'      => Controls_Manager::HEADING,
                'separator' => 'before',
            ]
        );
        $this->add_control(
            'title_color',
            [
                'label'     => __('Color', 'photo-sphere-viewer'),
                'type'      => Controls_Manager::COLOR,
                'selectors' => [
                    '{{WRAPPER}} .psv-caption-content' => 'color: {{VALUE}}',
                ],
            ]
        );

        $this->add_group_control(
            Group_Control_Typography::get_type(),
            [
                'name'     => 'title_typography',
                'label'    => __('Typography', 'photo-sphere-viewer'),
                'selector' => '{{WRAPPER}} .psv-caption-content',
            ]
        );
        $this->add_control(
            'title_alignment',
            [
                'label'     => __('Alignment', 'photo-sphere-viewer'),
                'type'      => Controls_Manager::CHOOSE,
                'options'   => [
                    'left'   => [
                        'title' => __('Left', 'photo-sphere-viewer'),
                        'icon'  => 'eicon-h-align-left',
                    ],
                    'center' => [
                        'title' => __('Center', 'photo-sphere-viewer'),
                        'icon'  => 'eicon-h-align-center',
                    ],
                    'right'  => [
                        'title' => __('Right', 'photo-sphere-viewer'),
                        'icon'  => 'eicon-h-align-right',
                    ],
                ],
                'default'   => 'center',
                'toggle'    => true,
                'selectors' => [
                    '{{WRAPPER}} .psv-caption' => 'text-align: {{VALUE}}',
                ],
            ]
        );

        $this->end_controls_section();
    }

    protected function render() {
        $settings = $this->get_settings_for_display();
        $image    = $settings['image'];
        extract($settings);
        // Initialize empty navbar array and let Pro plugin handle the ordering
        $navbar_enabled = [];

        // Allow Pro plugin to add all navbar features in correct order
        $navbar_enabled = apply_filters('photo_sphere_viewer_navbar_features', $navbar_enabled, $settings, $this);

        // Fallback: if no features were added (Pro plugin not active), add basic features
        if (empty($navbar_enabled)) {
            if (isset($settings['show_zoom']) && $settings['show_zoom']) $navbar_enabled[] = 'zoom';
            if (isset($settings['show_caption']) && $settings['show_caption']) $navbar_enabled[] = 'caption';
            if (isset($settings['show_download']) && $settings['show_download']) $navbar_enabled[] = 'download';
        }

        $navbar_options = implode(',', $navbar_enabled);
        $this->add_render_attribute('viewer', 'class', 'photo-sphere-viewer viewer');
        $id = wp_unique_id('psv-container-');

        $this->add_render_attribute([
            'viewer' => [
                'data-settings' => [
                    wp_json_encode(array_filter([
                        'container'           => sanitize_key($id),
                        'panorama'            => $image['url'],
                        'caption'             => $caption,
                        'description'         => $this->is_pro_activated() ? $description_text : '',
                        'navbar'              => isset($settings['show_navbar']) && $settings['show_navbar'] === 'yes' ? $navbar_options : false,
                        'minFov'              => $min_fov, //1 to 179
                        'maxFov'              => $max_fov, //1 to 179
                        'defaultZoomLvl'      => $default_zoom_level,
                        'defaultLong'         => $default_longitude,
                        'defaultLat'          => $default_latitude,
                        'longitudeRange'      => $longitude_range,
                        'latitudeRange'       => $latitude_range,
                        'autorotateDelay'     => $auto_rotate_delay,
                        'fisheye'             => ('yes' === $fisheye) ? true : false,
                        'mousewheel'          => ('yes' === $mousewheel) ? true : false,
                        'mousewheelCtrlKey'   => ('yes' === $mousewheel_ctrl_key) ? true : false,
                        'touchmoveTwoFingers' => ('yes' === $touch_move_two_fingers) ? true : false,
                        'mousemove'           => ('yes' === $mouse_move) ? true : false,
                        'captureCursor'       => ('yes' === $capture_cursor) ? true : false,
                        // advanced
                        'moveSpeed'           => $move_speed,
                        'mousewheelSpeed'     => $mouse_wheel_speed,
                        'zoomButtonIncrement' => $zoom_button_increment,
                        'canvasBackground'    => '#333',
                    ])),
                ],
            ],
        ]);
        // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Elementor's get_render_attribute_string() escapes internally
        printf('<div id="%1$s" %2$s></div>', esc_attr($id), $this->get_render_attribute_string('viewer'));
    }
}
