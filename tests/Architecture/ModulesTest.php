<?php

declare(strict_types=1);

/** @var array<string, list<string>> $modules */
$modules = require __DIR__.'/modules.php';
$folders = array_map(basename(...), (array) glob(dirname(__DIR__, 2).'/src/*', GLOB_ONLYDIR));

it('has a rule for every module', function () use ($modules, $folders) {
    expect(array_keys($modules))->toEqualCanonicalizing($folders);
});

it('has no circle between modules', function () use ($modules) {
    // A module may only use modules listed before it, so a circle can't be written down.
    $seen = [];

    foreach ($modules as $module => $allowed) {
        expect(array_diff($allowed, $seen))->toBe([], "{$module} may only use modules listed above it");
        $seen[] = $module;
    }
});

// Pest checks a list given to toUse() one by one. toBeUsedIn() with a list only fails when all of it is
// used, and ignoring() also hides the imports it names, so neither can be used for these rules.

$outside = ['Duo\\Tests', 'Duo\\Prototypes'];
$debugging = ['dd', 'dump', 'var_dump', 'print_r', 'die', 'exit', 'env']; // Larastan catches ray() and others that aren't installed.

foreach ($modules as $module => $allowed) {
    $forbidden = array_diff(array_keys($modules), $allowed, [$module]);

    arch("{$module} stays within its modules")
        ->expect("Duo\\{$module}")
        ->not->toUse([...array_map(fn (string $name): string => "Duo\\{$name}", array_values($forbidden)), ...$outside]);

    arch("{$module} has no debugging left over, and no env() outside config")
        ->expect("Duo\\{$module}")
        ->not->toUse($debugging);
}

arch('the service provider follows the same rules')
    ->expect('Duo\\DuoServiceProvider')
    ->not->toUse([...$outside, ...$debugging]);

arch('strict types everywhere')
    ->expect('Duo')
    ->toUseStrictTypes();
