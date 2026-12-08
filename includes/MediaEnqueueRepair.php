<?php

/**
 * Runs wp_enqueue_media() again when its first run went to registries WordPress threw away.
 *
 * On WordPress 7.1.5, _wp_get_iframed_editor_assets() swaps the global script
 * and style registries for new instances while it fires enqueue_block_assets,
 * then restores the originals. A block that renders an ACF field during that
 * action (an ACF Blocks V3 block with a Link field, for example) calls
 * wp_enqueue_media() there: its enqueues land in the instances that are
 * discarded, but the wp_enqueue_media action still counts as fired. Core's own
 * call in wp-admin/edit-form-blocks.php then returns at its did_action() check,
 * and the page never loads media-editor, media-audiovideo, mce-view,
 * image-edit or imgareaselect, so the media modal breaks.
 */

declare(strict_types=1);

namespace UAMSWeb\MediaViewsFix;

use WP_Post;

defined('ABSPATH') || exit;

/**
 * Repairs a wp_enqueue_media() call that WordPress sent to discarded registries, by running it again.
 */
final class MediaEnqueueRepair
{
    /**
     * The action wp_enqueue_media() fires, and counts to decide whether it already ran.
     */
    public const ACTION = 'wp_enqueue_media';

    /**
     * A script wp_enqueue_media() always enqueues: present only when its run reached this page.
     */
    public const PROBE_SCRIPT = 'media-editor';

    /**
     * Fires after wp_enqueue_media() was run again, with the arguments it was given.
     */
    public const REPAIRED_ACTION = 'uamswp_media_views_fix_media_repaired';

    /**
     * The admin_enqueue_scripts callback: an action callback returns nothing, so it wraps repair_if_needed().
     */
    public static function repair(): void
    {
        self::repair_if_needed();
    }

    /**
     * Run wp_enqueue_media() again when it fired but nothing it enqueues is on this page.
     *
     * @return bool True when it ran wp_enqueue_media() again, false when it left the page alone.
     */
    public static function repair_if_needed(): bool
    {
        if (! self::needs_repair()) {
            return false;
        }

        // Take back the count of the run that went to the discarded registries, so the call below is not skipped.
        $GLOBALS['wp_actions'] = [self::ACTION => self::fired() - 1] + self::actions();

        // Pass the post core's own call would have passed, so the modal attaches uploads to it.
        $post = get_post();
        $args = $post instanceof WP_Post ? ['post' => $post->ID] : [];

        wp_enqueue_media($args);

        do_action('uamswp_media_views_fix_media_repaired', $args);
        wp_trigger_error(
            __METHOD__,
            'wp_enqueue_media() had fired, but none of its scripts were on this page: it ran against the registries collected for the editor iframe. Ran it again.',
            E_USER_NOTICE
        );

        return true;
    }

    /**
     * Whether wp_enqueue_media fired while the media scripts are registered but neither enqueued nor printed.
     */
    public static function needs_repair(): bool
    {
        if (self::fired() < 1) {
            return false;
        }

        if (! wp_script_is(self::PROBE_SCRIPT, 'registered')) {
            return false;
        }

        return ! wp_script_is(self::PROBE_SCRIPT, 'enqueued')
            && ! wp_script_is(self::PROBE_SCRIPT, 'done');
    }

    /**
     * How many times wp_enqueue_media has fired: what did_action() reads, from the global it reads.
     *
     * Read here rather than through did_action() because repair() writes the same global.
     */
    private static function fired(): int
    {
        $count = self::actions()[self::ACTION] ?? null;

        // WordPress only ever stores an integer here. Every caller reads a count below 1 the same way,
        // so a lower value for an absent count behaves identically.
        // @pest-mutate-ignore: DecrementInteger
        return is_int($count) ? $count : 0;
    }

    /**
     * The `$wp_actions` global, which WordPress declares as a list of counts, as an array.
     *
     * @return array<array-key, mixed>
     */
    private static function actions(): array
    {
        $actions = $GLOBALS['wp_actions'] ?? null;

        return is_array($actions) ? $actions : [];
    }
}
