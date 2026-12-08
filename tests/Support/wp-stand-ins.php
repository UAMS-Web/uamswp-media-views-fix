<?php

/**
 * Stand-ins for the WordPress core classes the plugin uses, for the Unit suite only.
 *
 * `WP_Styles` keeps a registry, a queue and a done list with the same `query()`
 * answers core gives for 'registered', 'enqueued' and 'done', so a test can read
 * the outcome rather than mock each call; tests/Support/RecordingStyles.php adds
 * a record of what was printed. `WP_Screen` is final with a private constructor, as in core. PHPStan
 * reads the WordPress stubs instead of this file. The Integration suite runs the
 * same code against the real classes.
 */

declare(strict_types=1);

if (! class_exists('_WP_Dependency')) {
    /**
     * One registered style: the handle, source, dependencies, version and extra data core keeps for it.
     */
    final class _WP_Dependency
    {
        /**
         * The extra data added with add_data(), by key.
         *
         * @var array<string, mixed>
         */
        public array $extra = [];

        /**
         * Hold one registration.
         *
         * @param  string  $handle  The name the style is registered under.
         * @param  string|false  $src  The stylesheet's URL, or false for a handle that groups dependencies.
         * @param  array<string>  $deps  The handles that must print before this one.
         * @param  string|bool|null  $ver  The version added to the URL, or false for none.
         */
        public function __construct(
            public string $handle,
            public string|false $src,
            public array $deps = [],
            public string|bool|null $ver = false,
        ) {}
    }
}

if (! class_exists('WP_Styles')) {
    /**
     * A style registry that answers query() as core's does, from a real registry, queue and done list.
     */
    class WP_Styles
    {
        /**
         * Every registered style, by handle.
         *
         * @var array<string, _WP_Dependency>
         */
        public array $registered = [];

        /**
         * The handles enqueued, in order.
         *
         * @var list<string>
         */
        public array $queue = [];

        /**
         * The handles printed, in order.
         *
         * @var list<string>
         */
        public array $done = [];

        /**
         * @param  array<string>  $deps
         */
        public function add(string $handle, string|false $src, array $deps = [], string|bool|null $ver = false): bool
        {
            if (isset($this->registered[$handle])) {
                return false;
            }

            $this->registered[$handle] = new _WP_Dependency($handle, $src, $deps, $ver);

            return true;
        }

        /**
         * Attach extra data to a registered style; false when the handle is not registered.
         */
        public function add_data(string $handle, string $key, mixed $value): bool
        {
            if (! isset($this->registered[$handle])) {
                return false;
            }

            $this->registered[$handle]->extra[$key] = $value;

            return true;
        }

        /**
         * Drop a style's registration.
         */
        public function remove(string $handle): void
        {
            unset($this->registered[$handle]);
        }

        /**
         * Queue a style to print.
         */
        public function enqueue(string $handle): void
        {
            $this->queue[] = $handle;
        }

        /**
         * Answer whether a style is registered, enqueued or done, as core's query() does.
         *
         * @return bool|_WP_Dependency The registration for 'registered', true or false for the other statuses.
         */
        public function query(string $handle, string $status = 'registered'): bool|_WP_Dependency
        {
            return match ($status) {
                'registered' => $this->registered[$handle] ?? false,
                'enqueued' => in_array($handle, $this->queue, true),
                'done' => in_array($handle, $this->done, true),
                default => false,
            };
        }

        /**
         * Mark the named handles done, as printing them would.
         *
         * @param  string|list<string>|false  $handles
         * @return list<string>
         */
        public function do_items($handles = false, $group = false): array
        {
            foreach ((array) $handles as $handle) {
                $this->done[] = (string) $handle;
            }

            return $this->done;
        }
    }
}

if (! class_exists('WP_Screen')) {
    /**
     * An admin screen, final with a private constructor as in core.
     */
    final class WP_Screen
    {
        /**
         * Whether the screen is the block editor.
         */
        private bool $blockEditor = false;

        /**
         * Closed, as core closes it, so a test cannot build a screen.
         */
        private function __construct() {}

        /**
         * Read the flag, or set it first when given, as core's WP_Screen::is_block_editor() does.
         */
        public function is_block_editor(?bool $set = null): bool
        {
            if ($set !== null) {
                $this->blockEditor = $set;
            }

            return $this->blockEditor;
        }
    }
}

// WP_Post carries only the ID the plugin reads.
if (! class_exists('WP_Post')) {
    /**
     * A post, holding only the ID the plugin reads.
     */
    final class WP_Post
    {
        /**
         * The post's ID.
         */
        public int $ID = 0;
    }
}
