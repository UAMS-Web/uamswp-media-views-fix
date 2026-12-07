<?php

/**
 * A style registry that records the handles it was asked to print.
 */

declare(strict_types=1);

namespace UAMSWeb\MediaViewsFix\Tests\Support;

use WP_Styles;

/**
 * Unit-suite registry: the stand-in WP_Styles, plus the list of handles do_items() printed.
 */
final class RecordingStyles extends WP_Styles
{
    /**
     * Every handle passed to do_items(), in order.
     *
     * @var list<string>
     */
    public array $printed = [];

    /**
     * Record the handles, then hand them to the parent.
     *
     * @param  string|string[]|false  $handles
     * @param  int|false  $group
     * @return string[]
     */
    public function do_items($handles = false, $group = false): array
    {
        foreach ((array) $handles as $handle) {
            $this->printed[] = (string) $handle;
        }

        return parent::do_items($handles, $group);
    }
}
