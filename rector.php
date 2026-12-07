<?php

declare(strict_types=1);

use Rector\Config\RectorConfig;
use Rector\DeadCode\Rector\If_\UnwrapFutureCompatibleIfPhpVersionRector;
use Rector\Php71\Rector\FuncCall\RemoveExtraParametersRector;
use Rector\Php81\Rector\Array_\ArrayToFirstClassCallableRector;
use Rector\ValueObject\PhpVersion;

return RectorConfig::configure()
    ->withPaths([
        __DIR__.'/includes',
        __DIR__.'/tests',
        __DIR__.'/scripts',
        __DIR__.'/uamswp-media-views-fix.php',
    ])
    ->withSkip([
        __DIR__.'/tests/Integration/vendor',
        // The floor guard in the main file is deliberate: it protects a site
        // downgraded underneath an active plugin.
        UnwrapFutureCompatibleIfPhpVersionRector::class => [__DIR__.'/uamswp-media-views-fix.php'],
        // WordPress hooks take `[Class::class, 'method']` callables: remove_action()
        // finds a hook by the callable it was added with, and a first-class
        // callable is a new Closure on every call, so it could never be removed.
        ArrayToFirstClassCallableRector::class,
        // WP_Screen::is_block_editor() takes an optional setter argument in core, which the
        // pinned 6.8 stubs omit; both suites use it to mark a screen as the block editor.
        RemoveExtraParametersRector::class => [__DIR__.'/tests/Integration', __DIR__.'/tests/Unit'],
    ])
    ->withPreparedSets(
        deadCode: true,
        codeQuality: true,
        typeDeclarations: true,
        earlyReturn: true,
    )
    // The supported floor, not the development PHP.
    ->withPhpVersion(PhpVersion::PHP_82)
    ->withPhpSets(php82: true);
