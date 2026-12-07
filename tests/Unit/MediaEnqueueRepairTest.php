<?php

/**
 * UAMSWeb\MediaViewsFix\MediaEnqueueRepair, with WordPress mocked.
 *
 * The Integration suite reproduces the discarded registries with core's own
 * _wp_get_iframed_editor_assets(); this suite pins the decision and the calls.
 *
 * @see includes/MediaEnqueueRepair.php
 */

declare(strict_types=1);

use Brain\Monkey\Actions;
use Brain\Monkey\Functions;
use UAMSWeb\MediaViewsFix\MediaEnqueueRepair;

/**
 * Set the wp_enqueue_media count, and answer wp_script_is() for media-editor from the given statuses.
 *
 * @param  array<mixed>  $statuses  The statuses media-editor has: 'registered', 'enqueued', 'done'.
 */
function media_repair_test_state(int $fired, array $statuses): void
{
    $GLOBALS['wp_actions'] = [MediaEnqueueRepair::ACTION => $fired];

    Functions\when('wp_script_is')->alias(
        static fn (string $handle, string $status = 'enqueued'): bool => $handle === MediaEnqueueRepair::PROBE_SCRIPT
            && in_array($status, $statuses, true)
    );
}

afterEach(function (): void {
    unset($GLOBALS['wp_actions']);
});

describe('needs_repair()', function (): void {
    it('answers for each state of the action and the probe script', function (int $fired, array $statuses, bool $expected): void {
        media_repair_test_state($fired, $statuses);

        expect(MediaEnqueueRepair::needs_repair())->toBe($expected);
    })->with([
        'fired, registered, not enqueued' => [1, ['registered'], true],
        'fired, enqueued' => [1, ['registered', 'enqueued'], false],
        'fired, already printed' => [1, ['registered', 'done'], false],
        'never fired' => [0, ['registered'], false],
        'fired, script not registered' => [1, [], false],
    ]);
});

describe('repair_if_needed()', function (): void {
    it('takes back one count and runs wp_enqueue_media() again', function (): void {
        media_repair_test_state(1, ['registered']);
        Functions\when('get_post')->justReturn();
        Functions\when('esc_html')->returnArg();

        $countAtCall = null;
        Functions\expect('wp_enqueue_media')->once()->with([])->andReturnUsing(
            static function () use (&$countAtCall): void {
                $countAtCall = $GLOBALS['wp_actions'][MediaEnqueueRepair::ACTION];
            }
        );
        Actions\expectDone(MediaEnqueueRepair::REPAIRED_ACTION)->once()->with([]);

        $notices = [];
        Functions\when('wp_trigger_error')->alias(
            static function (string $function, string $message, int $level) use (&$notices): void {
                $notices[] = [$function, $level];
            }
        );

        expect(MediaEnqueueRepair::repair_if_needed())->toBeTrue()
            ->and($countAtCall)->toBe(0)
            ->and($notices)->toBe([[MediaEnqueueRepair::class.'::repair_if_needed', E_USER_NOTICE]]);
    });

    it('leaves the page alone when the media scripts are already enqueued', function (): void {
        media_repair_test_state(1, ['registered', 'enqueued']);
        Functions\expect('wp_enqueue_media')->never();
        Functions\expect('wp_trigger_error')->never();

        expect(MediaEnqueueRepair::repair_if_needed())->toBeFalse()
            ->and($GLOBALS['wp_actions'][MediaEnqueueRepair::ACTION])->toBe(1);
    });

    it('leaves the page alone when wp_enqueue_media never fired', function (): void {
        media_repair_test_state(0, ['registered']);
        Functions\expect('wp_enqueue_media')->never();

        expect(MediaEnqueueRepair::repair_if_needed())->toBeFalse();
    });
});
