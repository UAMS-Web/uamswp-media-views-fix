<?php

/**
 * Wires the plugin into WordPress.
 */

declare(strict_types=1);

namespace UAMSWeb\MediaViewsFix;

defined('ABSPATH') || exit;

final class Plugin
{
    /**
     * Register every hook the plugin uses.
     *
     * Both run at priority 1: the enqueue has to be in place before the admin
     * head prints its styles, and the footer fallback has to print before
     * core's own footer scripts at priority 10.
     */
    public static function boot(): void
    {
        add_action('admin_enqueue_scripts', [MediaViewsStyle::class, 'enqueue'], 1);
        add_action('admin_print_footer_scripts', [MediaViewsStyle::class, 'print_late'], 1);
    }
}
