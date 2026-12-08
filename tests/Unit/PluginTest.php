<?php

/**
 * UAMSWeb\MediaViewsFix\Plugin, with WordPress mocked.
 *
 * @see includes/Plugin.php
 *
 * @command  composer test:unit -- tests/Unit/PluginTest.php
 */

declare(strict_types=1);

use Brain\Monkey\Functions;
use UAMSWeb\MediaViewsFix\MediaEnqueueRepair;
use UAMSWeb\MediaViewsFix\MediaViewsStyle;
use UAMSWeb\MediaViewsFix\Plugin;

use function Brain\Monkey\Actions\expectAdded;

beforeEach(function (): void {
    if (! defined('UAMSWP_MEDIA_VIEWS_FIX_FILE')) {
        define('UAMSWP_MEDIA_VIEWS_FIX_FILE', '/plugins/uamswp-media-views-fix/uamswp-media-views-fix.php');
    }
});

it('loads the translations on init, repairs the media enqueue at priority 0, then enqueues and prints the stylesheet at priority 1', function (): void {
    expectAdded('init')->once()->with([Plugin::class, 'load_textdomain']);
    expectAdded('admin_enqueue_scripts')->once()->with([MediaEnqueueRepair::class, 'repair'], 0);
    expectAdded('admin_enqueue_scripts')->once()->with([MediaViewsStyle::class, 'enqueue'], 1);
    expectAdded('admin_print_footer_scripts')->once()->with([MediaViewsStyle::class, 'print_late'], 1);

    Plugin::boot();
});

it('loads the translations from the languages folder', function (): void {
    Functions\when('plugin_basename')->justReturn('uamswp-media-views-fix/uamswp-media-views-fix.php');
    Functions\expect('load_plugin_textdomain')
        ->once()
        ->with('uamswp-media-views-fix', false, 'uamswp-media-views-fix/languages');

    Plugin::load_textdomain();
});
