<?php

/**
 * The plugin's own autoloader, which loads classes without Composer's `vendor/`.
 *
 * Composer's autoloader loads every class in this suite, so these tests call
 * the plugin's registered loader directly, with probe files written under
 * `includes/` that record being included and are removed afterward.
 *
 * @see includes/autoload.php
 *
 * @command  composer test:unit -- tests/Unit/AutoloadTest.php
 */

declare(strict_types=1);

/**
 * Probe files for the autoloader tests: written under includes/, each recording its own inclusion.
 */
final class AutoloadProbes
{
    /**
     * The namespace prefix the plugin's loader answers to.
     */
    public const PREFIX = 'UAMSWeb\\MediaViewsFix\\';

    /**
     * The markers of the probe files that have been included.
     *
     * @var array<string, true>
     */
    public static array $included = [];

    /**
     * The probe files and the folders made for them, in creation order.
     *
     * @var list<string>
     */
    private static array $created = [];

    /**
     * The loader that includes/autoload.php registered.
     */
    public static function loader(): Closure
    {
        $file = realpath(__DIR__.'/../../includes/autoload.php');

        foreach (spl_autoload_functions() as $loader) {
            if ($loader instanceof Closure && (new ReflectionFunction($loader))->getFileName() === $file) {
                return $loader;
            }
        }

        throw new RuntimeException('includes/autoload.php registered no loader.');
    }

    /**
     * Write a probe file at a path under includes/, and return the marker it sets when included.
     */
    public static function write(string $relative): string
    {
        $path = __DIR__.'/../../includes/'.$relative;
        $dir = dirname($path);
        $marker = 'probe-'.bin2hex(random_bytes(6));
        $folders = [];

        for ($parent = $dir; ! is_dir($parent); $parent = dirname($parent)) {
            array_unshift($folders, $parent);
        }

        if ($folders !== []) {
            mkdir($dir, 0777, true);
        }

        file_put_contents($path, "<?php\n\\AutoloadProbes::\$included['{$marker}'] = true;\n");
        self::$created = [...self::$created, ...$folders, $path];

        return $marker;
    }

    /**
     * Remove every probe file and folder written so far.
     */
    public static function clean(): void
    {
        foreach (array_reverse(self::$created) as $path) {
            is_dir($path) ? rmdir($path) : unlink($path);
        }

        self::$created = [];
    }
}

afterEach(function (): void {
    AutoloadProbes::clean();
});

it('registers its loader when the file is included', function (): void {
    expect(AutoloadProbes::loader())->toBeInstanceOf(Closure::class);
});

it('includes the file named by a class in the plugin namespace, under includes and by its sub-namespace', function (): void {
    $dir = 'AutoloadProbe'.bin2hex(random_bytes(4));
    $marker = AutoloadProbes::write($dir.'/Inner.php');

    (AutoloadProbes::loader())(AutoloadProbes::PREFIX.$dir.'\\Inner');

    expect(AutoloadProbes::$included)->toHaveKey($marker);
});

it('does nothing for a class outside the plugin namespace, even when the file the prefix strip would name exists', function (): void {
    $name = 'OutsideProbe'.bin2hex(random_bytes(4));
    $marker = AutoloadProbes::write($name.'.php');

    (AutoloadProbes::loader())(str_repeat('A', strlen(AutoloadProbes::PREFIX)).$name);

    expect(AutoloadProbes::$included)->not->toHaveKey($marker);
});

it('does nothing for a class name that only ends with the plugin namespace', function (): void {
    $name = 'EndsProbe'.bin2hex(random_bytes(4));
    $marker = AutoloadProbes::write($name.'/UAMSWeb/MediaViewsFix/.php');

    (AutoloadProbes::loader())(str_repeat('A', strlen(AutoloadProbes::PREFIX)).$name.'\\'.AutoloadProbes::PREFIX);

    expect(AutoloadProbes::$included)->not->toHaveKey($marker);
});

it('does nothing, and raises no error, when the class has no readable file', function (): void {
    $before = get_included_files();

    (AutoloadProbes::loader())(AutoloadProbes::PREFIX.'Missing'.bin2hex(random_bytes(4)));

    expect(get_included_files())->toBe($before);
});
