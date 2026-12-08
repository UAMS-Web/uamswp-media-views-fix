<?php

/**
 * UAMSWeb\MediaViewsFix\MediaViewsStyle, with WordPress mocked and a stand-in WP_Styles.
 *
 * @see includes/MediaViewsStyle.php
 *
 * @command  composer test:unit -- tests/Unit/MediaViewsStyleTest.php
 */

declare(strict_types=1);

use Brain\Monkey\Actions;
use Brain\Monkey\Filters;
use Brain\Monkey\Functions;
use UAMSWeb\MediaViewsFix\MediaViewsStyle;
use UAMSWeb\MediaViewsFix\Tests\Support\RecordingStyles;

/**
 * A recording style registry with the given handles registered, each with no dependencies.
 */
function media_views_test_styles(string ...$handles): RecordingStyles
{
    $styles = new RecordingStyles;

    foreach ($handles as $handle) {
        $styles->add($handle, '/'.$handle.'.css');
    }

    return $styles;
}

/**
 * A screen whose is_block_editor() answers as given, set the way core sets it.
 *
 * WP_Screen is final and its constructor private, so it is neither mocked nor constructed.
 */
function media_views_test_screen(bool $blockEditor): WP_Screen
{
    $screen = (new ReflectionClass(WP_Screen::class))->newInstanceWithoutConstructor();
    $screen->is_block_editor($blockEditor);

    return $screen;
}

beforeEach(function (): void {
    Functions\when('wp_scripts_get_suffix')->justReturn('.min');
    Functions\when('esc_html')->returnArg();
});

/**
 * Accept the notice a re-registration raises, for tests about something else.
 */
function media_views_test_ignore_notices(): void
{
    Functions\when('wp_trigger_error')->justReturn();
}

describe('should_load()', function (): void {
    it('loads on a block editor screen', function (): void {
        expect(MediaViewsStyle::should_load(media_views_test_screen(true)))->toBeTrue();
    });

    it('does not load on a screen that is not a block editor', function (): void {
        expect(MediaViewsStyle::should_load(media_views_test_screen(false)))->toBeFalse();
    });

    it('does not load when there is no screen', function (): void {
        expect(MediaViewsStyle::should_load(null))->toBeFalse();
    });

    it('passes the default and the screen to the filter and returns its answer as a boolean', function (): void {
        $screen = media_views_test_screen(false);

        Filters\expectApplied('uamswp_media_views_fix_load')->once()->with(false, $screen)->andReturn(1);

        expect(MediaViewsStyle::should_load($screen))->toBeTrue();
    });

    it('lets the filter turn a block editor screen off', function (): void {
        $screen = media_views_test_screen(true);

        Filters\expectApplied('uamswp_media_views_fix_load')->once()->with(true, $screen)->andReturn(false);

        expect(MediaViewsStyle::should_load($screen))->toBeFalse();
    });
});

describe('ensure_registered()', function (): void {
    it('leaves a registration whose dependencies are all registered alone', function (): void {
        // A registration whose dependencies core has all registered
        $styles = media_views_test_styles('buttons', 'dashicons', 'wp-mediaelement');
        $styles->add('media-views', '/original.css', ['buttons', 'dashicons']);
        $original = $styles->registered['media-views'];

        // Nothing should be reported or fired
        $notices = [];
        Functions\when('wp_trigger_error')->alias(static function () use (&$notices): void {
            $notices[] = func_get_args();
        });
        Actions\expectDone('uamswp_media_views_fix_reregistered')->never();

        // The registration is the same object as before
        expect(MediaViewsStyle::ensure_registered($styles))->toBeFalse()
            ->and($styles->registered['media-views'])->toBe($original)
            ->and($notices)->toBe([]);
    });

    it('registers the handle when it is missing, with core source, dependencies and data', function (): void {
        // A registry with core's dependencies and no media-views handle
        $styles = media_views_test_styles('buttons', 'dashicons', 'wp-mediaelement');

        // The repair is announced and noticed once
        Actions\expectDone('uamswp_media_views_fix_reregistered')
            ->once()
            ->with('not registered', ['buttons', 'dashicons', 'wp-mediaelement']);
        $notices = [];
        Functions\when('wp_trigger_error')->alias(static function (string $function, string $message, int $level) use (&$notices): void {
            $notices[] = [$function, $message, $level];
        });

        // The registry changed, and the notice says why
        expect(MediaViewsStyle::ensure_registered($styles))->toBeTrue()
            ->and($notices)->toBe([[
                MediaViewsStyle::class.'::ensure_registered',
                'The media-views style was not registered; registered again with: buttons, dashicons, wp-mediaelement.',
                E_USER_NOTICE,
            ]]);

        // The new registration carries core's source, dependencies and data
        $registered = $styles->registered['media-views'];

        expect($registered->src)->toBe('/wp-includes/css/media-views.min.css')
            ->and($registered->deps)->toBe(['buttons', 'dashicons', 'wp-mediaelement'])
            ->and($registered->ver)->toBeFalse()
            ->and($registered->extra)->toBe(['rtl' => 'replace', 'suffix' => '.min']);
    });

    it('uses the plain file when scripts are not minified', function (): void {
        media_views_test_ignore_notices();
        Functions\when('wp_scripts_get_suffix')->justReturn('');
        $styles = media_views_test_styles('buttons', 'dashicons', 'wp-mediaelement');

        MediaViewsStyle::ensure_registered($styles);

        expect($styles->registered['media-views']->src)->toBe('/wp-includes/css/media-views.css')
            ->and($styles->registered['media-views']->extra['suffix'])->toBe('');
    });

    it('registers again when a dependency is missing, keeping only the core dependencies that exist', function (): void {
        $styles = media_views_test_styles('buttons', 'wp-mediaelement');
        $styles->add('media-views', '/original.css', ['buttons', 'dashicons', 'not-a-handle']);

        Actions\expectDone('uamswp_media_views_fix_reregistered')
            ->once()
            ->with('registered with missing dependencies: dashicons, not-a-handle', ['buttons', 'wp-mediaelement']);
        $notices = [];
        Functions\when('wp_trigger_error')->alias(static function (string $function, string $message, int $level) use (&$notices): void {
            $notices[] = [$function, $message, $level];
        });

        expect(MediaViewsStyle::ensure_registered($styles))->toBeTrue()
            ->and($notices)->toBe([[
                MediaViewsStyle::class.'::ensure_registered',
                'The media-views style was registered with missing dependencies: dashicons, not-a-handle; registered again with: buttons, wp-mediaelement.',
                E_USER_NOTICE,
            ]])
            ->and($styles->registered['media-views']->src)->toBe('/wp-includes/css/media-views.min.css')
            ->and($styles->registered['media-views']->deps)->toBe(['buttons', 'wp-mediaelement']);
    });

    it('registers with no dependencies when none of the core ones exist', function (): void {
        media_views_test_ignore_notices();
        $styles = media_views_test_styles();

        Actions\expectDone('uamswp_media_views_fix_reregistered')->once()->with('not registered', []);

        MediaViewsStyle::ensure_registered($styles);

        expect($styles->registered['media-views']->deps)->toBe([]);
    });
});

describe('enqueue()', function (): void {
    beforeEach(function (): void {
        media_views_test_ignore_notices();
    });

    it('registers and enqueues the style on a screen that needs it', function (): void {
        $styles = media_views_test_styles('buttons', 'dashicons', 'wp-mediaelement');

        Functions\when('get_current_screen')->justReturn(media_views_test_screen(true));
        Functions\when('wp_styles')->justReturn($styles);
        Functions\expect('wp_enqueue_style')->once()->with('media-views');

        MediaViewsStyle::enqueue();

        expect($styles->query('media-views', 'registered'))->toBeInstanceOf(_WP_Dependency::class);
    });

    it('does nothing on a screen that does not need it', function (): void {
        Functions\when('get_current_screen')->justReturn(media_views_test_screen(false));
        Functions\expect('wp_styles')->never();
        Functions\expect('wp_enqueue_style')->never();

        MediaViewsStyle::enqueue();
    });
});

describe('print_late()', function (): void {
    beforeEach(function (): void {
        media_views_test_ignore_notices();
        Functions\when('wp_script_is')->justReturn(false);
    });

    it('prints nothing when the style already printed', function (): void {
        $styles = media_views_test_styles('media-views');
        $styles->enqueue('media-views');
        $styles->done[] = 'media-views';
        Functions\when('wp_styles')->justReturn($styles);

        MediaViewsStyle::print_late();

        expect($styles->printed)->toBe([]);
    });

    it('prints nothing when neither the style nor the media-views script is in use', function (): void {
        $styles = media_views_test_styles('media-views');
        Functions\when('wp_styles')->justReturn($styles);

        MediaViewsStyle::print_late();

        expect($styles->printed)->toBe([]);
    });

    it('prints the style when it was enqueued after the head printed', function (): void {
        $styles = media_views_test_styles('media-views');
        $styles->enqueue('media-views');
        Functions\when('wp_styles')->justReturn($styles);

        MediaViewsStyle::print_late();

        expect($styles->printed)->toBe(['media-views']);
    });

    it('prints the style when only the media-views script is enqueued', function (): void {
        $styles = media_views_test_styles('media-views');
        Functions\when('wp_styles')->justReturn($styles);
        Functions\when('wp_script_is')->alias(static fn (string $handle, string $status): bool => $handle === 'media-views' && $status === 'enqueued');

        MediaViewsStyle::print_late();

        expect($styles->printed)->toBe(['media-views']);
    });

    it('prints the style when only the media-views script has printed', function (): void {
        $styles = media_views_test_styles('media-views');
        Functions\when('wp_styles')->justReturn($styles);
        Functions\when('wp_script_is')->alias(static fn (string $handle, string $status): bool => $handle === 'media-views' && $status === 'done');

        MediaViewsStyle::print_late();

        expect($styles->printed)->toBe(['media-views']);
    });

    it('registers the style before printing it when its registration is missing', function (): void {
        $styles = media_views_test_styles('buttons', 'dashicons', 'wp-mediaelement');
        $styles->enqueue('media-views');
        Functions\when('wp_styles')->justReturn($styles);

        MediaViewsStyle::print_late();

        expect($styles->query('media-views', 'registered'))->toBeInstanceOf(_WP_Dependency::class)
            ->and($styles->printed)->toBe(['media-views']);
    });
});
