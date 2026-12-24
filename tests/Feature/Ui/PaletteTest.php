<?php

declare(strict_types=1);

use Duo\Support\Colors\Color;
use Duo\Support\Colors\Palette;

$seeds = ['#0b57d0', '#146c2e', '#b3261e', '#c2410c', '#7c3aed', '#0f766e', '#db2777', '#facc15', '#38bdf8', '#84cc16', '#111827', '#808080', '#ffffff'];

it('gives the design\'s own colours for the default blue', function () {
    $palette = Palette::from(Palette::DEFAULT);

    expect($palette->light)->toBe(array_map(fn (array $pair) => $pair[0], Palette::REFERENCE))
        ->and($palette->dark)->toBe(array_map(fn (array $pair) => $pair[1], Palette::REFERENCE))
        ->and($palette->adjusted)->toBeFalse();
});

it('ships the default palette in the stylesheet', function () {
    $shipped = preg_replace(['#/\*.*?\*/#s', '/\s+/'], '', (string) file_get_contents(dirname(__DIR__, 3).'/resources/css/palette.css'));

    expect(str_replace(';}', '}', $shipped))->toBe(str_replace([';}', ' '], ['}', ''], Palette::from(Palette::DEFAULT)->css()));
});

it('keeps all text readable for any brand colour', function (string $seed) {
    $palette = Palette::from($seed);

    foreach (['light', 'dark'] as $mode) {
        foreach (Palette::READABLE as $text => $backgrounds) {
            foreach ($backgrounds as $background) {
                expect(Color::contrast($palette->{$mode}[$text], $palette->{$mode}[$background]))
                    ->toBeGreaterThanOrEqual(4.5, "{$mode}: {$text} on {$background}");
            }
        }
    }
})->with($seeds);

it('says when it had to darken a colour', function () {
    expect(Palette::from('#facc15')->adjusted)->toBeTrue()
        ->and(Palette::from('#146c2e')->adjusted)->toBeFalse()
        ->and(Palette::from('#146c2e')->light['primary'])->toBe('#146c2e');
});

it('tints fields as much as the default does, unless the brand colour is a grey', function (string $seed) {
    $chroma = Color::hex(Palette::from($seed)->light['field'])->chroma;

    expect($chroma)->toBeGreaterThan(0.005);
})->with(['#0b57d0', '#146c2e', '#b3261e', '#c2410c', '#7c3aed', '#0f766e', '#facc15']);

it('refuses anything that is not a colour', function (string $value) {
    Palette::from($value);
})->with(['red', '#12', '#12345g', '', '#fff;}body{display:none'])->throws(InvalidArgumentException::class);
