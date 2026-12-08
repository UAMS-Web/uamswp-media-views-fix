<?php

/**
 * Keeps the classic media modal's stylesheet on the page in the block editor.
 *
 * On WordPress 7.1.5 the `media-views` stylesheet does not reach the block
 * editor screen, although `wp_enqueue_media()` enqueues it there. Core blocks
 * open the new media-utils modal, which has its own stylesheet, so they look
 * fine; an ACF image, gallery or file field still opens the classic `wp.media`
 * modal, whose scripts and templates print without the CSS. This class enqueues
 * the stylesheet early on block editor screens, registers it again if its
 * registration is missing or broken, and prints it in the footer when something
 * asked for it after the head printed.
 */

declare(strict_types=1);

namespace UAMSWeb\MediaViewsFix;

use _WP_Dependency;
use WP_Screen;
use WP_Styles;

defined('ABSPATH') || exit;

/**
 * Enqueues, registers again and prints the media-views stylesheet where core left it off the page.
 */
final class MediaViewsStyle
{
    /**
     * The style handle core registers for the classic media modal.
     */
    public const HANDLE = 'media-views';

    // A class constant records no line coverage, so no test can cover these mutants; the Integration
    // suite pins the value against core's own registration instead.
    // @pest-mutate-ignore: RemoveArrayItem
    /**
     * The dependencies core registers the handle with (wp_default_styles()).
     *
     * @var list<string>
     */
    public const CORE_DEPS = ['buttons', 'dashicons', 'wp-mediaelement'];

    /**
     * Filters whether the stylesheet is forced on the current admin screen.
     *
     * Receives the default (true on a block editor screen) and the screen. The
     * calls below write the name out, because WordPressCS cannot read a hook
     * name's prefix through a constant.
     */
    public const LOAD_FILTER = 'uamswp_media_views_fix_load';

    /**
     * Fires after the handle was registered again, with the reason and the dependencies used.
     */
    public const REREGISTERED_ACTION = 'uamswp_media_views_fix_reregistered';

    /**
     * Enqueue the stylesheet on the screens it is needed on (admin_enqueue_scripts).
     */
    public static function enqueue(): void
    {
        if (! self::should_load(get_current_screen())) {
            return;
        }

        self::ensure_registered(wp_styles());
        wp_enqueue_style(self::HANDLE);
    }

    /**
     * Print the stylesheet in the footer when the media modal was asked for after the head printed.
     *
     * Runs on admin_print_footer_scripts. Does nothing when the stylesheet
     * already printed, or when neither the style nor the media-views script is
     * in use on the page.
     */
    public static function print_late(): void
    {
        $styles = wp_styles();

        if ($styles->query(self::HANDLE, 'done')) {
            return;
        }

        $wanted = $styles->query(self::HANDLE, 'enqueued')
            || wp_script_is(self::HANDLE, 'enqueued')
            || wp_script_is(self::HANDLE, 'done');

        if (! $wanted) {
            return;
        }

        self::ensure_registered($styles);
        $styles->do_items(self::HANDLE);
    }

    /**
     * Whether the stylesheet is forced on a screen: block editor screens, plus what the filter adds.
     */
    public static function should_load(?WP_Screen $screen): bool
    {
        $load = $screen instanceof WP_Screen && $screen->is_block_editor();

        return (bool) apply_filters('uamswp_media_views_fix_load', $load, $screen);
    }

    /**
     * Register the handle again when it is missing or depends on a handle that is not registered.
     *
     * WP_Dependencies drops a handle whose dependency is not registered, without
     * a message, so a broken registration prints nothing even when enqueued.
     * The new registration keeps only the core dependencies that exist.
     *
     * @return bool True when the handle was registered again, false when it was left as it was.
     */
    public static function ensure_registered(WP_Styles $styles): bool
    {
        $registered = $styles->query(self::HANDLE, 'registered');

        if ($registered instanceof _WP_Dependency) {
            $missing = self::unregistered($styles, $registered->deps);

            if ($missing === []) {
                return false;
            }

            $reason = 'registered with missing dependencies: '.implode(', ', $missing);
            $styles->remove(self::HANDLE);
        } else {
            $reason = 'not registered';
        }

        $deps = array_values(array_filter(
            self::CORE_DEPS,
            static fn (string $handle): bool => $styles->query($handle, 'registered') !== false
        ));
        $suffix = wp_scripts_get_suffix();

        $styles->add(self::HANDLE, '/wp-includes/css/media-views'.$suffix.'.css', $deps);
        $styles->add_data(self::HANDLE, 'rtl', 'replace');
        $styles->add_data(self::HANDLE, 'suffix', $suffix);

        do_action('uamswp_media_views_fix_reregistered', $reason, $deps);

        wp_trigger_error(
            __METHOD__,
            esc_html('The '.self::HANDLE.' style was '.$reason.'; registered again with: '.implode(', ', $deps).'.'),
            E_USER_NOTICE
        );

        return true;
    }

    /**
     * The handles in a list that are not registered, in their original order.
     *
     * @param  array<string>  $handles
     * @return array<string>
     */
    private static function unregistered(WP_Styles $styles, array $handles): array
    {
        return array_filter(
            $handles,
            static fn (string $handle): bool => $styles->query($handle, 'registered') === false
        );
    }
}
