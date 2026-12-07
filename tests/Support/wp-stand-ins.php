<?php

/**
 * Stand-ins for the WordPress core classes the plugin uses, for the Unit suite only.
 *
 * `WP_Styles` keeps a registry, a queue and a done list with the same `query()`
 * answers core gives for 'registered', 'enqueued' and 'done', and records what
 * `do_items()` printed, so a test can read the outcome rather than mock each call.
 * The Integration suite runs the same code against the real classes.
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

        /** @var list<string> */
        public array $printed = [];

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
         * @return list<string>
         */
        public function do_items(string $handle): array
        {
            $this->printed[] = $handle;
            $this->done[] = $handle;

            return $this->done;
        }
    }
}

if (! class_exists('WP_Screen')) {
    class WP_Screen
    {
        public function __construct(private bool $blockEditor = false) {}

        public function is_block_editor(): bool
        {
            return $this->blockEditor;
        }
    }
}
