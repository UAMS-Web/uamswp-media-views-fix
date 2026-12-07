<?php

/**
 * The media enqueue repair inside a real WordPress, with core's own registry swap.
 *
 * Each test reproduces the defect the way the block editor screen meets it:
 * wp_enqueue_media() runs from an enqueue_block_assets callback while
 * _wp_get_iframed_editor_assets() has swapped the registries, then core's own
 * call returns early because the action already counts as fired.
 *
 * @see includes/MediaEnqueueRepair.php
 */

declare(strict_types=1);

namespace UAMSWeb\MediaViewsFix\Tests\Integration;

use UAMSWeb\MediaViewsFix\MediaEnqueueRepair;
use UAMSWeb\MediaViewsFix\Tests\Support\IntegrationTestCase;

final class MediaEnqueueRepairTest extends IntegrationTestCase
{
    /** @var list<array<mixed>> */
    private array $repaired = [];

    /** @var list<string> */
    private array $notices = [];

    public function set_up(): void
    {
        parent::set_up();

        $GLOBALS['wp_styles'] = null;
        $GLOBALS['wp_scripts'] = null;
        wp_styles();
        wp_scripts();
        unset($GLOBALS['wp_actions'][MediaEnqueueRepair::ACTION]);

        $this->repaired = [];
        $this->notices = [];

        set_current_screen('post');
        get_current_screen()?->is_block_editor(true);

        add_action(MediaEnqueueRepair::REPAIRED_ACTION, function (array $args): void {
            $this->repaired[] = $args;
        });

        // Record the notice instead of raising it; core fires this action before it reads WP_DEBUG or the filter.
        add_filter('wp_trigger_error_trigger_error', '__return_false');
        add_action('wp_trigger_error_always_run', function (string $function, string $message): void {
            $this->notices[] = $message;
        }, 10, 2);
    }

    public function tear_down(): void
    {
        $GLOBALS['wp_styles'] = null;
        $GLOBALS['wp_scripts'] = null;
        unset($GLOBALS['wp_actions'][MediaEnqueueRepair::ACTION]);
        $GLOBALS['post'] = null;
        set_current_screen('front');

        parent::tear_down();
    }

    public function test_registers_the_repair_at_priority_0(): void
    {
        $this->assertSame(0, has_action('admin_enqueue_scripts', [MediaEnqueueRepair::class, 'repair']));
    }

    public function test_core_loses_the_media_scripts_when_the_first_call_runs_inside_the_iframe_collection(): void
    {
        $this->enqueueMediaInsideTheIframeCollection();

        // Core's own call in edit-form-blocks.php, which returns at its did_action() check.
        wp_enqueue_media();

        $this->assertSame(1, did_action(MediaEnqueueRepair::ACTION));
        $this->assertTrue(wp_script_is(MediaEnqueueRepair::PROBE_SCRIPT, 'registered'));
        $this->assertFalse(wp_script_is(MediaEnqueueRepair::PROBE_SCRIPT, 'enqueued'));
        $this->assertFalse(wp_style_is('media-views', 'enqueued'));
    }

    public function test_runs_wp_enqueue_media_again_against_this_pages_registries(): void
    {
        $this->enqueueMediaInsideTheIframeCollection();
        wp_enqueue_media();

        $this->assertTrue(MediaEnqueueRepair::repair_if_needed());

        $this->assertTrue(wp_script_is(MediaEnqueueRepair::PROBE_SCRIPT, 'enqueued'));
        $this->assertTrue(wp_script_is('media-audiovideo', 'enqueued'));
        $this->assertTrue(wp_style_is('media-views', 'enqueued'));
        $this->assertTrue(wp_style_is('imgareaselect', 'enqueued'));
        $this->assertSame(1, did_action(MediaEnqueueRepair::ACTION));
        $this->assertSame([[]], $this->repaired);
        $this->assertCount(1, $this->notices);
    }

    public function test_passes_the_current_post(): void
    {
        $post = self::factory()->post->create_and_get();

        if (! $post instanceof \WP_Post) {
            $this->fail('The post factory returned an error.');
        }

        $GLOBALS['post'] = $post;

        $this->enqueueMediaInsideTheIframeCollection();

        $this->assertTrue(MediaEnqueueRepair::repair_if_needed());
        $this->assertSame([['post' => $post->ID]], $this->repaired);
    }

    public function test_runs_once(): void
    {
        $this->enqueueMediaInsideTheIframeCollection();

        $this->assertTrue(MediaEnqueueRepair::repair_if_needed());
        $this->assertFalse(MediaEnqueueRepair::repair_if_needed());
        $this->assertCount(1, $this->repaired);
    }

    public function test_leaves_a_normal_call_alone(): void
    {
        wp_enqueue_media();

        $this->assertFalse(MediaEnqueueRepair::repair_if_needed());
        $this->assertSame(1, did_action(MediaEnqueueRepair::ACTION));
        $this->assertSame([], $this->repaired);
        $this->assertSame([], $this->notices);
    }

    public function test_leaves_a_page_without_the_media_modal_alone(): void
    {
        $this->assertFalse(MediaEnqueueRepair::repair_if_needed());
        $this->assertFalse(wp_script_is(MediaEnqueueRepair::PROBE_SCRIPT, 'enqueued'));
        $this->assertSame(0, did_action(MediaEnqueueRepair::ACTION));
    }

    /**
     * Call wp_enqueue_media() from enqueue_block_assets while core collects the editor iframe's assets.
     */
    private function enqueueMediaInsideTheIframeCollection(): void
    {
        $enqueue = static function (): void {
            wp_enqueue_media();
        };

        add_action('enqueue_block_assets', $enqueue);
        _wp_get_iframed_editor_assets();
        remove_action('enqueue_block_assets', $enqueue);
    }
}
