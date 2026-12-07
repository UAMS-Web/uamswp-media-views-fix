<?php

/**
 * UAMSWeb\MediaViewsFix\Plugin, with WordPress mocked.
 *
 * @see includes/Plugin.php
 */

declare(strict_types=1);

use UAMSWeb\MediaViewsFix\MediaEnqueueRepair;
use UAMSWeb\MediaViewsFix\MediaViewsStyle;
use UAMSWeb\MediaViewsFix\Plugin;

use function Brain\Monkey\Actions\expectAdded;

it('repairs the media enqueue at priority 0, then enqueues and prints the stylesheet at priority 1', function (): void {
    expectAdded('admin_enqueue_scripts')->once()->with([MediaEnqueueRepair::class, 'repair'], 0);
    expectAdded('admin_enqueue_scripts')->once()->with([MediaViewsStyle::class, 'enqueue'], 1);
    expectAdded('admin_print_footer_scripts')->once()->with([MediaViewsStyle::class, 'print_late'], 1);

    Plugin::boot();
});
