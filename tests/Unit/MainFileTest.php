<?php

/**
 * The main plugin file and the autoloader file, loaded the way WordPress loads them.
 *
 * The Unit bootstrap loads neither the main file, which registers hooks at file scope, nor runs
 * the autoloader's own registration under coverage, so these tests include each file with the
 * WordPress functions mocked and read what it did.
 *
 * @see uamswp-media-views-fix.php
 * @see includes/autoload.php
 *
 * @command  composer test:unit -- tests/Unit/MainFileTest.php
 */

declare(strict_types=1);

use Brain\Monkey\Functions;
use UAMSWeb\MediaViewsFix\MediaEnqueueRepair;
use UAMSWeb\MediaViewsFix\MediaViewsStyle;
use UAMSWeb\MediaViewsFix\Plugin;

use function Brain\Monkey\Actions\expectAdded;

it('reads the version from its own header, defines its path and boots the plugin', function (): void {
    // Core reads the header through get_file_data(); answer with a version no real release carries
    $main = (string) realpath(__DIR__.'/../../uamswp-media-views-fix.php');
    Functions\expect('get_file_data')->once()->with($main, ['Version' => 'Version'])->andReturn(['Version' => '9.9.9']);

    // Booting registers the plugin's four hooks
    expectAdded('init')->once()->with([Plugin::class, 'load_textdomain']);
    expectAdded('admin_enqueue_scripts')->once()->with([MediaEnqueueRepair::class, 'repair'], 0);
    expectAdded('admin_enqueue_scripts')->once()->with([MediaViewsStyle::class, 'enqueue'], 1);
    expectAdded('admin_print_footer_scripts')->once()->with([MediaViewsStyle::class, 'print_late'], 1);

    // Another test may have defined the path constant already, and define() warns when it is repeated
    set_error_handler(static fn (): bool => true, E_WARNING);

    try {
        require $main;
    } finally {
        restore_error_handler();
    }

    expect(UAMSWP_MEDIA_VIEWS_FIX_VERSION)->toBe('9.9.9')
        ->and(defined('UAMSWP_MEDIA_VIEWS_FIX_FILE'))->toBeTrue();
});

it('registers its class loader when the autoloader file is included', function (): void {
    // The bootstrap included this file before coverage started, so include it again to run it under coverage
    $before = count(spl_autoload_functions());

    require __DIR__.'/../../includes/autoload.php';

    expect(count(spl_autoload_functions()))->toBe($before + 1);
});
