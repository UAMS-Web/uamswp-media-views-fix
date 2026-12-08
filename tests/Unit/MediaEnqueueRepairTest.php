<?php

/**
 * UAMSWeb\MediaViewsFix\MediaEnqueueRepair, with WordPress mocked.
 *
 * The Integration suite reproduces the discarded registries with core's own
 * _wp_get_iframed_editor_assets(); this suite pins the decision and the calls.
 *
 * @see includes/MediaEnqueueRepair.php
 *
 * @command  composer test:unit -- tests/Unit/MediaEnqueueRepairTest.php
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

/**
 * How many times the wp_enqueue_media action counts as fired, read from the `$wp_actions` global.
 */
function media_repair_test_fired(): int
{
    $actions = $GLOBALS['wp_actions'] ?? null;
    $count = is_array($actions) ? ($actions[MediaEnqueueRepair::ACTION] ?? null) : null;

    return is_int($count) ? $count : -1;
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

    it('reads an absent count as never fired', function (): void {
        media_repair_test_state(1, ['registered']);
        $GLOBALS['wp_actions'] = ['init' => 1];

        expect(MediaEnqueueRepair::needs_repair())->toBeFalse();

        unset($GLOBALS['wp_actions']);

        expect(MediaEnqueueRepair::needs_repair())->toBeFalse();
    });
});

describe('repair()', function (): void {
    it('runs the repair from the admin_enqueue_scripts callback', function (): void {
        media_repair_test_state(1, ['registered']);
        Functions\when('get_post')->justReturn();
        Functions\when('esc_html')->returnArg();
        Functions\when('wp_trigger_error')->justReturn();
        Functions\expect('wp_enqueue_media')->once()->with([]);

        MediaEnqueueRepair::repair();
    });
});

describe('repair_if_needed()', function (): void {
    it('takes back one count and runs wp_enqueue_media() again', function (): void {
        // A page where the action fired but the media scripts never registered
        media_repair_test_state(1, ['registered']);
        Functions\when('get_post')->justReturn();
        Functions\when('esc_html')->returnArg();

        // Record the action's count at the moment wp_enqueue_media() is called again
        $countAtCall = null;
        Functions\expect('wp_enqueue_media')->once()->with([])->andReturnUsing(
            static function () use (&$countAtCall): void {
                $countAtCall = media_repair_test_fired();
            }
        );
        Actions\expectDone(MediaEnqueueRepair::REPAIRED_ACTION)->once()->with([]);

        // Collect the notice the repair raises
        $notices = [];
        Functions\when('wp_trigger_error')->alias(
            static function (string $function, string $message, int $level) use (&$notices): void {
                $notices[] = [$function, $message, $level];
            }
        );

        // The repair runs, wp_enqueue_media() saw the count taken back, and the notice says what happened
        expect(MediaEnqueueRepair::repair_if_needed())->toBeTrue()
            ->and($countAtCall)->toBe(0)
            ->and($notices)->toBe([[
                MediaEnqueueRepair::class.'::repair_if_needed',
                'wp_enqueue_media() had fired, but none of its scripts were on this page: it ran against the registries collected for the editor iframe. Ran it again.',
                E_USER_NOTICE,
            ]]);
    });

    it('passes the current post', function (): void {
        // A page where the action fired but the media scripts never registered
        media_repair_test_state(1, ['registered']);

        // The current post, with only the ID the plugin reads
        $post = (new ReflectionClass(WP_Post::class))->newInstanceWithoutConstructor();
        $post->ID = 42;
        Functions\when('get_post')->justReturn($post);
        Functions\when('esc_html')->returnArg();
        Functions\when('wp_trigger_error')->justReturn();

        // Both the repeated call and the action it fires carry the post
        Functions\expect('wp_enqueue_media')->once()->with(['post' => 42]);
        Actions\expectDone(MediaEnqueueRepair::REPAIRED_ACTION)->once()->with(['post' => 42]);

        expect(MediaEnqueueRepair::repair_if_needed())->toBeTrue();
    });

    it('leaves the page alone when the media scripts are already enqueued', function (): void {
        media_repair_test_state(1, ['registered', 'enqueued']);
        Functions\expect('wp_enqueue_media')->never();
        Functions\expect('wp_trigger_error')->never();

        expect(MediaEnqueueRepair::repair_if_needed())->toBeFalse()
            ->and(media_repair_test_fired())->toBe(1);
    });

    it('leaves the page alone when wp_enqueue_media never fired', function (): void {
        media_repair_test_state(0, ['registered']);
        Functions\expect('wp_enqueue_media')->never();

        expect(MediaEnqueueRepair::repair_if_needed())->toBeFalse();
    });
});
