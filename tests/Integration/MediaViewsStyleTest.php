<?php

/**
 * The media-views stylesheet inside a real WordPress: what the Unit suite's stand-ins cannot see.
 *
 * A class-based PHPUnit 9.6 test, run from tests/Integration's own Composer
 * setup, because WordPress' test suite supports PHPUnit 9 only. CI runs it on
 * WordPress 7.1.5, single site and multisite, and on the plugin's floor, WordPress 6.8.
 *
 * @see includes/MediaViewsStyle.php
 */

declare(strict_types=1);

namespace UAMSWeb\MediaViewsFix\Tests\Integration;

use UAMSWeb\MediaViewsFix\MediaViewsStyle;
use UAMSWeb\MediaViewsFix\Tests\Support\IntegrationTestCase;

/**
 * Runs the stylesheet repair against the real registries and a real block editor screen.
 *
 * @command  composer test:integration -- --filter MediaViewsStyleTest
 */
final class MediaViewsStyleTest extends IntegrationTestCase
{
    /**
     * The reason and dependencies of every registration the plugin made again, in order.
     *
     * @var list<array{0: string, 1: array<mixed>}>
     */
    private array $reregistered = [];

    /**
     * The messages of the notices raised while the test ran.
     *
     * @var list<string>
     */
    private array $notices = [];

    /**
     * Start each test from fresh registries, a block editor post screen and recorders for what the code fires and logs.
     */
    public function set_up(): void
    {
        parent::set_up();

        // Fresh registries with core's defaults, so no test sees another's queue or done list.
        $GLOBALS['wp_styles'] = null;
        $GLOBALS['wp_scripts'] = null;
        wp_styles();
        wp_scripts();

        $this->reregistered = [];
        $this->notices = [];

        add_action(MediaViewsStyle::REREGISTERED_ACTION, function (string $reason, array $deps): void {
            $this->reregistered[] = [$reason, $deps];
        }, 10, 2);

        // Record the notice instead of raising it, which PHPUnit would turn into an error. Since WordPress 7.0 core fires
        // wp_trigger_error_always_run before it reads WP_DEBUG or this filter, so the record holds either way.
        add_filter('wp_trigger_error_trigger_error', '__return_false');
        add_action('wp_trigger_error_always_run', function (string $function, string $message): void {
            $this->notices[] = $message;
        }, 10, 2);
    }

    /**
     * Restore the registries, the screen and the action counts this test changed.
     */
    public function tear_down(): void
    {
        $GLOBALS['wp_styles'] = null;
        $GLOBALS['wp_scripts'] = null;
        set_current_screen('front');

        parent::tear_down();
    }

    /**
     * The stylesheet hooks run at priority 1, before core's own callbacks at the default priority.
     */
    public function test_registers_its_hooks_at_priority_1(): void
    {
        $this->assertSame(1, has_action('admin_enqueue_scripts', [MediaViewsStyle::class, 'enqueue']));
        $this->assertSame(1, has_action('admin_print_footer_scripts', [MediaViewsStyle::class, 'print_late']));
    }

    /**
     * The dependencies the plugin restores match the ones core registers the handle with.
     */
    public function test_core_registers_the_handle_with_the_dependencies_the_plugin_restores(): void
    {
        $registered = wp_styles()->query(MediaViewsStyle::HANDLE, 'registered');

        $this->assertInstanceOf(\_WP_Dependency::class, $registered);
        $this->assertSame(MediaViewsStyle::CORE_DEPS, $registered->deps);
    }

    /**
     * On a block editor screen the stylesheet is enqueued and printed with the head styles.
     */
    public function test_enqueues_and_prints_the_stylesheet_on_a_block_editor_screen(): void
    {
        $this->onBlockEditorScreen();

        MediaViewsStyle::enqueue();

        $this->assertTrue(wp_style_is(MediaViewsStyle::HANDLE, 'enqueued'));
        $this->assertStringContainsString('media-views-css', $this->printQueue());
        $this->assertSame([], $this->reregistered);
        $this->assertSame([], $this->notices);
    }

    /**
     * A screen that is not the block editor gets no stylesheet.
     */
    public function test_leaves_a_screen_that_is_not_a_block_editor_alone(): void
    {
        set_current_screen('dashboard');

        MediaViewsStyle::enqueue();

        $this->assertFalse(wp_style_is(MediaViewsStyle::HANDLE, 'enqueued'));
    }

    /**
     * The load filter turns the stylesheet on for another admin screen.
     */
    public function test_the_filter_adds_another_screen(): void
    {
        set_current_screen('dashboard');
        add_filter(MediaViewsStyle::LOAD_FILTER, static fn (bool $load, ?\WP_Screen $screen): bool => $load || ($screen instanceof \WP_Screen && $screen->id === 'dashboard'), 10, 2);

        MediaViewsStyle::enqueue();

        $this->assertTrue(wp_style_is(MediaViewsStyle::HANDLE, 'enqueued'));
    }

    /**
     * A missing registration is made again, and the repair is recorded.
     */
    public function test_registers_the_handle_again_when_it_is_missing(): void
    {
        wp_deregister_style(MediaViewsStyle::HANDLE);
        $this->onBlockEditorScreen();

        MediaViewsStyle::enqueue();

        $suffix = wp_scripts_get_suffix();
        $this->assertStringContainsString('/wp-includes/css/media-views'.$suffix.'.css', $this->printQueue());
        $this->assertSame([['not registered', MediaViewsStyle::CORE_DEPS]], $this->reregistered);

        if (self::recordsNotices()) {
            $this->assertCount(1, $this->notices);
            $this->assertStringContainsString('not registered', $this->notices[0]);
        }
    }

    /**
     * Control: a dependency core did not register drops the stylesheet until the plugin registers it again.
     */
    public function test_a_missing_dependency_drops_the_stylesheet_until_it_is_registered_again(): void
    {
        // Since WordPress 6.9.1 core reports the unregistered dependency when it drops the handle.
        if (is_wp_version_compatible('6.9.1')) {
            $this->setExpectedIncorrectUsage('WP_Styles::add');
        }

        wp_deregister_style(MediaViewsStyle::HANDLE);
        wp_register_style(MediaViewsStyle::HANDLE, '/wp-includes/css/media-views.css', ['buttons', 'uamswp-not-a-handle']);
        wp_enqueue_style(MediaViewsStyle::HANDLE);

        // The control: core prints nothing for a handle with an unregistered dependency.
        $this->assertStringNotContainsString('media-views', $this->printQueue());

        wp_styles()->done = [];
        $this->assertTrue(MediaViewsStyle::ensure_registered(wp_styles()));

        $this->assertStringContainsString('media-views-css', $this->printQueue());
        $this->assertSame([['registered with missing dependencies: uamswp-not-a-handle', MediaViewsStyle::CORE_DEPS]], $this->reregistered);

        if (self::recordsNotices()) {
            $this->assertCount(1, $this->notices);
        }
    }

    /**
     * A stylesheet enqueued after the head printed is printed in the footer.
     */
    public function test_prints_the_stylesheet_in_the_footer_when_it_was_enqueued_late(): void
    {
        wp_enqueue_style(MediaViewsStyle::HANDLE);

        ob_start();
        MediaViewsStyle::print_late();
        $first = (string) ob_get_clean();

        ob_start();
        MediaViewsStyle::print_late();
        $second = (string) ob_get_clean();

        $this->assertStringContainsString('media-views-css', $first);
        $this->assertSame('', $second);
    }

    /**
     * The footer prints the stylesheet when only the media script was enqueued.
     */
    public function test_prints_the_stylesheet_in_the_footer_when_only_the_media_script_was_enqueued(): void
    {
        wp_enqueue_script(MediaViewsStyle::HANDLE);

        ob_start();
        MediaViewsStyle::print_late();
        $html = (string) ob_get_clean();

        $this->assertStringContainsString('media-views-css', $html);
    }

    /**
     * The footer prints nothing when nothing asked for the media modal.
     */
    public function test_prints_nothing_in_the_footer_when_the_media_modal_is_not_in_use(): void
    {
        ob_start();
        MediaViewsStyle::print_late();
        $html = (string) ob_get_clean();

        $this->assertSame('', $html);
    }

    /**
     * Make the current screen the block editor for a post.
     */
    private function onBlockEditorScreen(): void
    {
        set_current_screen('post');

        $screen = get_current_screen();
        $this->assertInstanceOf(\WP_Screen::class, $screen);
        $screen->is_block_editor(true);
    }

    /**
     * Print every queued style and return the HTML, as the admin head would.
     */
    private function printQueue(): string
    {
        ob_start();
        wp_styles()->do_items();

        return (string) ob_get_clean();
    }
}
