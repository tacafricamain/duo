<?php

declare(strict_types=1);

use Duo\Prototypes\Colors\Color;
use Duo\Prototypes\Colors\SeedPalette;

// Prototype 0.12: one seed colour gives the whole palette.

$seeds = [
    'red' => '#c5221f', 'orange' => '#e8710a', 'yellow' => '#fbc02d', 'green' => '#188038', 'teal' => '#00796b',
    'purple' => '#7b1fa2', 'pink' => '#e91e8c', 'brown' => '#6d4c41', 'grey' => '#5f6368',
    'black' => '#000000', 'white' => '#ffffff', 'neon' => '#39ff14', 'default' => SeedPalette::DEFAULT_SEED,
];

it('reproduces the design exactly from the default seed', function () {
    $palette = SeedPalette::from(SeedPalette::DEFAULT_SEED);

    expect($palette->light)->toBe(SeedPalette::REFERENCE['light'])
        ->and($palette->dark)->toBe(SeedPalette::REFERENCE['dark'])
        ->and($palette->adjusted)->toBeFalse();
});

it('keeps text readable for any seed', function (string $seed) {
    $palette = SeedPalette::from($seed);

    foreach ([$palette->light, $palette->dark] as $mode) {
        foreach (SeedPalette::CONTRAST_PAIRS as [$text, $background, $minimum]) {
            expect(Color::contrast($mode[$text], $mode[$background]))->toBeGreaterThanOrEqual($minimum, "{$text} on {$background}");
        }
    }
})->with($seeds);

it('uses the brand colour itself when it is readable, and says when it had to darken it', function () {
    expect(SeedPalette::from('#7b1fa2')->light['primary'])->toBe('#7b1fa2')
        ->and(SeedPalette::from('#7b1fa2')->adjusted)->toBeFalse()
        ->and(SeedPalette::from('#fbc02d')->light['primary'])->not->toBe('#fbc02d')
        ->and(SeedPalette::from('#fbc02d')->adjusted)->toBeTrue();
});

it('tints in the hue of the seed', function (string $seed) {
    foreach (['light', 'dark'] as $mode) {
        $gap = abs(Color::hex(SeedPalette::from($seed)->{$mode}['active'])->hue - Color::hex($seed)->hue);

        expect(min($gap, 360 - $gap))->toBeLessThan(5);
    }
})->with(['#c5221f', '#188038', '#7b1fa2', '#fbc02d', '#e91e8c']);

it('refuses anything that is not a hex colour', function (string $seed) {
    SeedPalette::from($seed);
})->with(['red', '#fff', '#12345g', '#0b57d0;}body{display:none'])->throws(InvalidArgumentException::class);
