<?php

namespace PhotoSphereViewer\Includes;

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Asks for a WordPress.org review once the plugin has proved itself.
 *
 * Ratings decide both search position and whether a visitor installs, and the
 * listing had two. A passive "Rate us" link in the admin footer never got
 * clicked, so this asks once, at a moment when the answer is likely good:
 * a viewer has actually been published, and the plugin has been in use for a
 * week. It also offers the support forum first, so someone who is stuck gets
 * help instead of leaving a one-star review.
 *
 * State:
 *  - option   `psv_first_viewer_time`  When a viewer first rendered on the front end.
 *  - usermeta `psv_review_notice`      'done', or a Unix time to stay quiet until.
 *
 * @package photo-sphere-viewer
 */
final class ReviewNotice {

    const VIEWER_OPTION = 'psv_first_viewer_time';
    const USER_META     = 'psv_review_notice';
    const NONCE         = 'psv_review_notice';

    /** Days the plugin must be active before asking. */
    const MIN_ACTIVE_DAYS = 7;

    /** Days a viewer must have been live before asking. */
    const MIN_VIEWER_DAYS = 3;

    /** Days "Maybe later" stays quiet. */
    const SNOOZE_DAYS = 14;

    const REVIEW_URL  = 'https://wordpress.org/support/plugin/photo-sphere-viewer/reviews/#new-post';
    const SUPPORT_URL = 'https://wordpress.org/support/plugin/photo-sphere-viewer/';

    public function __construct() {
        add_action('admin_notices', [$this, 'render']);
        add_action('wp_ajax_psv_review_notice', [$this, 'handle_ajax']);
    }

    /**
     * Note that a viewer has rendered on the front end.
     *
     * Called from every render path. The option is autoloaded, so after the
     * first write this is a cached read — no query on later page views.
     */
    public static function record_viewer() {
        if (is_admin() || wp_doing_ajax()) {
            return;
        }

        if (!get_option(self::VIEWER_OPTION)) {
            update_option(self::VIEWER_OPTION, time(), true);
        }
    }

    /**
     * Should the current user see the notice right now?
     */
    private function should_show(): bool {
        if (!current_user_can('manage_options')) {
            return false;
        }

        $screen = function_exists('get_current_screen') ? get_current_screen() : null;
        $screens = ['dashboard', 'plugins', 'toplevel_page_photo-sphere-viewer'];
        if (!$screen || !in_array($screen->id, $screens, true)) {
            return false;
        }

        // The activation hook does not run on updates, and this option only
        // exists since 2.3.0, so sites installed earlier have none. Those are
        // the longest-standing installs: treat a missing value as "long ago".
        $activated    = (int) get_option('psv_activated_time', 0);
        $first_viewer = (int) get_option(self::VIEWER_OPTION, 0);

        if (!$first_viewer) {
            return false;
        }

        $now = time();
        if ($now - $activated < self::MIN_ACTIVE_DAYS * DAY_IN_SECONDS
            || $now - $first_viewer < self::MIN_VIEWER_DAYS * DAY_IN_SECONDS) {
            return false;
        }

        $state = get_user_meta(get_current_user_id(), self::USER_META, true);

        if ('done' === $state) {
            return false;
        }

        return !(is_numeric($state) && (int) $state > $now);
    }

    public function render() {
        if (!$this->should_show()) {
            return;
        }

        $nonce = wp_create_nonce(self::NONCE);
        ?>
        <div class="notice notice-info psv-review-notice" data-nonce="<?php echo esc_attr($nonce); ?>">
            <p>
                <strong><?php esc_html_e('Your 360° viewer has been live for a few days — how is it going?', 'photo-sphere-viewer'); ?></strong>
            </p>
            <p>
                <?php esc_html_e('If Photo Sphere Viewer is working well for you, a short review on WordPress.org helps other site owners find it. It takes a minute and makes a real difference to a small plugin.', 'photo-sphere-viewer'); ?>
            </p>
            <p>
                <a href="<?php echo esc_url(self::REVIEW_URL); ?>" class="button button-primary" target="_blank" rel="noopener noreferrer" data-psv-review="done">
                    <?php esc_html_e('Leave a review', 'photo-sphere-viewer'); ?>
                </a>
                <button type="button" class="button" data-psv-review="later">
                    <?php esc_html_e('Maybe later', 'photo-sphere-viewer'); ?>
                </button>
                <button type="button" class="button-link" data-psv-review="done">
                    <?php esc_html_e('I already did', 'photo-sphere-viewer'); ?>
                </button>
                &nbsp;·&nbsp;
                <a href="<?php echo esc_url(self::SUPPORT_URL); ?>" target="_blank" rel="noopener noreferrer">
                    <?php esc_html_e('Something not working? Ask for help', 'photo-sphere-viewer'); ?>
                </a>
            </p>
        </div>
        <script>
        (function () {
            var notice = document.querySelector('.psv-review-notice');
            if (!notice) return;
            notice.addEventListener('click', function (e) {
                var target = e.target.closest('[data-psv-review]');
                if (!target) return;
                var body = new URLSearchParams({
                    action: 'psv_review_notice',
                    state: target.getAttribute('data-psv-review'),
                    nonce: notice.getAttribute('data-nonce')
                });
                fetch(<?php echo wp_json_encode(admin_url('admin-ajax.php')); ?>, {
                    method: 'POST',
                    credentials: 'same-origin',
                    body: body
                });
                notice.remove();
            });
        })();
        </script>
        <?php
    }

    /**
     * Store the user's answer. 'done' hides the notice for good; 'later'
     * snoozes it.
     */
    public function handle_ajax() {
        check_ajax_referer(self::NONCE, 'nonce');

        if (!current_user_can('manage_options')) {
            wp_send_json_error(null, 403);
        }

        $state = isset($_POST['state']) ? sanitize_key(wp_unslash($_POST['state'])) : '';

        if ('done' === $state) {
            update_user_meta(get_current_user_id(), self::USER_META, 'done');
        } elseif ('later' === $state) {
            update_user_meta(get_current_user_id(), self::USER_META, time() + self::SNOOZE_DAYS * DAY_IN_SECONDS);
        } else {
            wp_send_json_error(null, 400);
        }

        wp_send_json_success();
    }
}
