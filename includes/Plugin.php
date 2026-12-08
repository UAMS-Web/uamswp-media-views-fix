<?php

/**
 * Wires the plugin into WordPress.
 */

declare(strict_types=1);

namespace UAMSWeb\MediaViewsFix;

defined('ABSPATH') || exit;

/**
 * Boots the plugin: registers its hooks and loads its translations.
 */
final class Plugin
{
    /**
     * Register every hook the plugin uses.
     *
     * The media repair runs at priority 0, ahead of every default-priority
     * callback that expects the media scripts to be enqueued. The stylesheet
     * hooks run at priority 1: the enqueue has to be in place before the admin
     * head prints its styles, and the footer fallback has to print before
     * core's own footer scripts at priority 10.
     */
    public static function boot(): void
    {
        add_action('init', [self::class, 'load_textdomain']);
        add_action('admin_enqueue_scripts', [MediaEnqueueRepair::class, 'repair'], 0);
        add_action('admin_enqueue_scripts', [MediaViewsStyle::class, 'enqueue'], 1);
        add_action('admin_print_footer_scripts', [MediaViewsStyle::class, 'print_late'], 1);
    }

    /**
     * Load the plugin's translations.
     *
     * WordPress loads them on demand for plugins on WordPress.org; a plugin
     * that is not hosted there loads them itself.
     */
    public static function load_textdomain(): void
    {
        load_plugin_textdomain(
            'uamswp-media-views-fix',
            false,
            dirname(plugin_basename(UAMSWP_MEDIA_VIEWS_FIX_FILE)).'/languages'
        );
    }
}
