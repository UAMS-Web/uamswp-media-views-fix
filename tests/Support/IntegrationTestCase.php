<?php

/**
 * Base case for every Integration test.
 */

declare(strict_types=1);

namespace UAMSWeb\MediaViewsFix\Tests\Support;

use WP_UnitTest_Factory;
use WP_UnitTestCase;

/**
 * WordPress' test case, unchanged, on the PHPUnit 9.6 its test suite supports.
 *
 * Loaded by tests/Integration/bootstrap.php once WordPress is up; it cannot be
 * autoloaded earlier, because its parent does not exist until then.
 *
 * The Integration suite runs from its own Composer setup on PHPUnit 9.6, so it
 * needs no adapter: core's expectDeprecated() and checkRequirements() work as
 * shipped. A suite moved onto PHPUnit 10 or later would need one, and that move
 * waits on WordPress core's test suite supporting it.
 */
abstract class IntegrationTestCase extends WP_UnitTestCase
{
    /**
     * The fixture factory, with a named return type for static analysis.
     */
    protected static function factory(): WP_UnitTest_Factory
    {
        return parent::factory();
    }

    /**
     * Forget that an action fired, as if it never had, by removing its count from `$wp_actions`.
     */
    protected static function forgetAction(string $action): void
    {
        $actions = $GLOBALS['wp_actions'] ?? null;

        if (is_array($actions)) {
            unset($actions[$action]);
            $GLOBALS['wp_actions'] = $actions;
        }
    }
}
