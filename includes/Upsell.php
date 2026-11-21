<?php

namespace PhotoSphereViewer\Includes;

use Elementor\Controls_Manager;

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Renders the Pro upsell inside the Elementor panel, and resolves where the
 * "upgrade" links point.
 *
 * Why this exists instead of Elementor's own Promotion_Control:
 * Elementor only registers the `promotion_control` type inside the branch of
 * Promotions\Module that runs when Elementor Pro is absent or unlicensed
 * (see modules/promotions/module.php). On a licensed Elementor Pro site the
 * type is never registered, Controls_Manager::add_control_to_stack() rejects
 * every control using it, and the whole upsell silently disappeared from the
 * panel — for the audience most likely to buy. RAW_HTML is a core control
 * type that is always available, so the upsell renders everywhere.
 *
 * @package photo-sphere-viewer
 */
final class Upsell {

    /**
     * Lowest plan price, shown on the panel CTA so the user does not have to
     * leave WordPress to discover what Pro costs. Update alongside the
     * pricing page.
     *
     * This is the entry price of the cheapest *yearly* plan, which is what
     * "from" means on every CTA. It is not the lifetime price — that one is
     * higher, and putting it here read as though Pro started at the top of
     * the range.
     */
    const PRICE_FROM = '$19.99';

    /** Used only when Freemius is unavailable for some reason. */
    const FALLBACK_URL = 'https://wpxero.com/plugins/photo-sphere-viewer/pricing/';

    /** @var string|null Cached per request. */
    private static $upgrade_url = null;

    /**
     * Where every upgrade CTA should point.
     *
     * Prefers Freemius's in-dashboard pricing page: it supports checkout
     * inside wp-admin and then downloads and activates the Pro plugin
     * automatically, replacing an eight-step flow (external site → checkout →
     * email → zip → manual upload → activate) with three.
     *
     * That page only exists once Freemius has registered its pricing submenu,
     * which does not happen on every install — sending people to it blindly
     * lands them on "Sorry, you are not allowed to access this page". So the
     * Freemius URL is used only after confirming the menu is really there,
     * and the marketing site is used otherwise.
     */
    public static function upgrade_url(): string {
        if (self::$upgrade_url !== null) {
            return self::$upgrade_url;
        }

        self::$upgrade_url = self::freemius_pricing_url() ?: self::FALLBACK_URL;

        return self::$upgrade_url;
    }

    /**
     * Freemius's in-dashboard pricing URL, or null when it is not usable.
     */
    private static function freemius_pricing_url(): ?string {
        // psv_fs() is declared in the PhotoSphereViewer namespace; a bare
        // 'psv_fs' never matched, so the in-dashboard checkout was never used.
        if (! function_exists('PhotoSphereViewer\\psv_fs') || ! is_admin()) {
            return null;
        }

        try {
            $fs = \PhotoSphereViewer\psv_fs();

            if (! is_object($fs) || ! method_exists($fs, 'get_upgrade_url')) {
                return null;
            }

            $url = $fs->get_upgrade_url();

            if (empty($url)) {
                return null;
            }

            // The URL is only worth using if the page it points at is actually
            // registered for this user.
            $page = self::page_slug_from_url($url);

            return ($page !== null && self::is_admin_page_registered($page)) ? $url : null;
        } catch (\Throwable $e) {
            // Never let the upsell fatal a page.
            return null;
        }
    }

    /**
     * Pull the `page` query arg out of an admin URL.
     */
    private static function page_slug_from_url($url): ?string {
        $query = wp_parse_url($url, PHP_URL_QUERY);

        if (empty($query)) {
            return null;
        }

        parse_str($query, $args);

        return isset($args['page']) && '' !== $args['page'] ? (string) $args['page'] : null;
    }

    /**
     * Is an admin page with this slug registered and visible to this user?
     *
     * Reads the menu globals directly: `admin_menu` has already run by the
     * time assets are enqueued, and there is no core API for this.
     */
    private static function is_admin_page_registered($page): bool {
        global $submenu, $menu;

        if (is_array($submenu)) {
            foreach ($submenu as $items) {
                foreach ((array) $items as $item) {
                    if (isset($item[2]) && $item[2] === $page) {
                        return true;
                    }
                }
            }
        }

        if (is_array($menu)) {
            foreach ($menu as $item) {
                if (isset($item[2]) && $item[2] === $page) {
                    return true;
                }
            }
        }

        return false;
    }

    /**
     * A compact locked row for a single Pro control.
     *
     * One short line per feature: the label, a lock, and the outcome the user
     * gets — not the word "Premium". The purchase button is deliberately not
     * repeated per row; each group closes with a single cta() card.
     *
     * @param \Elementor\Widget_Base $widget     Widget to add the control to.
     * @param string                 $control_id Unique control id.
     * @param string                 $label      Feature name.
     * @param string                 $benefit    One sentence on what it does for the visitor.
     * @param array                  $args       Extra control args (e.g. 'condition').
     */
    public static function lock_row($widget, $control_id, $label, $benefit, $args = []) {
        $html = sprintf(
            '<div class="psv-lock-row">
                <div class="psv-lock-row__head">
                    <span class="psv-lock-row__icon" aria-hidden="true">&#128274;</span>
                    <span class="psv-lock-row__label">%1$s</span>
                    <span class="psv-lock-row__badge">%2$s</span>
                </div>
                <div class="psv-lock-row__benefit">%3$s</div>
            </div>',
            esc_html($label),
            esc_html__('Pro', 'photo-sphere-viewer'),
            esc_html($benefit)
        );

        $widget->add_control(
            $control_id,
            array_merge([
                'type'            => Controls_Manager::RAW_HTML,
                'raw'             => $html,
                'content_classes' => 'psv-lock-wrap',
            ], $args)
        );
    }

    /**
     * The single call-to-action card that closes a group of locked rows.
     *
     * @param \Elementor\Widget_Base $widget     Widget to add the control to.
     * @param string                 $control_id Unique control id.
     * @param string                 $heading    What the group unlocks, phrased as an outcome.
     * @param array                  $args       Extra control args.
     */
    public static function cta($widget, $control_id, $heading, $args = []) {
        $html = sprintf(
            '<div class="psv-lock-cta">
                <div class="psv-lock-cta__heading">%1$s</div>
                <a class="psv-lock-cta__button" href="%2$s" target="_blank" rel="noopener noreferrer">%3$s</a>
                <div class="psv-lock-cta__note">%4$s</div>
            </div>',
            esc_html($heading),
            esc_url(self::upgrade_url()),
            sprintf(
                /* translators: %s: lowest plan price, e.g. $19.99 */
                esc_html__('See Pro plans — from %s', 'photo-sphere-viewer'),
                esc_html(self::PRICE_FROM)
            ),
            esc_html__('30-day money-back guarantee', 'photo-sphere-viewer')
        );

        $widget->add_control(
            $control_id,
            array_merge([
                'type'            => Controls_Manager::RAW_HTML,
                'raw'             => $html,
                'content_classes' => 'psv-lock-wrap',
            ], $args)
        );
    }

    /**
     * Convenience: a real control when Pro is active, a locked row when not.
     *
     * Keeps each widget's register_controls() readable — the caller declares
     * the control once and the tier decision happens here.
     *
     * @param \Elementor\Widget_Base $widget
     * @param string                 $control_id
     * @param array                  $pro_args Full control definition used when Pro is active.
     * @param string                 $label    Feature name shown on the locked row.
     * @param string                 $benefit  Outcome sentence shown on the locked row.
     */
    public static function gated_control($widget, $control_id, array $pro_args, $label, $benefit) {
        if (ProStatus::is_active()) {
            $widget->add_control($control_id, $pro_args);
            return;
        }

        $lock_args = [];
        if (isset($pro_args['condition'])) {
            $lock_args['condition'] = $pro_args['condition'];
        }
        if (isset($pro_args['separator'])) {
            $lock_args['separator'] = $pro_args['separator'];
        }

        self::lock_row($widget, $control_id . '_locked', $label, $benefit, $lock_args);
    }
}
