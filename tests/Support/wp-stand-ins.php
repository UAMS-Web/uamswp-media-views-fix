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
    final class _WP_Dependency
    {
        /** @var array<string, mixed> */
        public array $extra = [];

        /**
         * @param  array<string>  $deps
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
    class WP_Styles
    {
        /** @var array<string, _WP_Dependency> */
        public array $registered = [];

        /** @var list<string> */
        public array $queue = [];

        /** @var list<string> */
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

        public function add_data(string $handle, string $key, mixed $value): bool
        {
            if (! isset($this->registered[$handle])) {
                return false;
            }

            $this->registered[$handle]->extra[$key] = $value;

            return true;
        }

        public function remove(string $handle): void
        {
            unset($this->registered[$handle]);
        }

        public function enqueue(string $handle): void
        {
            $this->queue[] = $handle;
        }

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
    final class WP_Screen
    {
        private bool $blockEditor = false;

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
    final class WP_Post
    {
        public int $ID = 0;
    }
}
