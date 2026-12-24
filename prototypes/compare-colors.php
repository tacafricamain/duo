<?php

// Compares three ways to turn one seed into the palette. Run: php prototypes/compare-colors.php

declare(strict_types=1);

require __DIR__.'/../vendor/autoload.php';

use Duo\Prototypes\Colors\Color;
use Duo\Prototypes\Colors\SeedPalette;

$seeds = [
    'default blue' => '#0b57d0', 'red' => '#c5221f', 'orange' => '#e8710a', 'yellow' => '#fbc02d',
    'green' => '#188038', 'teal' => '#00796b', 'purple' => '#7b1fa2', 'pink' => '#e91e8c',
    'brown' => '#6d4c41', 'grey' => '#5f6368', 'black' => '#000000', 'white' => '#ffffff', 'neon' => '#39ff14',
];

// Way 1: the color-mix() recipe used by an existing panel. Way 2: color-mix() with anchors solved for the default seed.
$recipe = [
    'light' => ['surface' => ['#fdfdfe', 98], 'hover' => ['#f7f9fa', 97], 'active' => ['#e2ffff', 86], 'on-active' => ['#001a2c', 90]],
    'dark' => ['surface' => ['#111214', 96], 'hover' => ['#1b1c1f', 95], 'menu' => ['#26272b', 92], 'primary' => ['#ffffff', 55], 'on-primary' => ['#000000', 75], 'active' => ['#000000', 58], 'on-active' => ['#ffffff', 82]],
];
$mixRecipe = function (string $seed) use ($recipe): array {
    $out = [];
    foreach (['light', 'dark'] as $mode) {
        $out[$mode] = SeedPalette::REFERENCE[$mode];
        foreach ($recipe[$mode] as $role => [$anchor, $percent]) {
            $out[$mode][$role] = Color::hex($seed)->mix(Color::hex($anchor), $percent)->toHex();
        }
    }
    $out['light']['primary'] = $seed;

    return $out;
};
$mixSolved = function (string $seed) use ($recipe): array {
    $out = [];
    $origin = Color::hex(SeedPalette::DEFAULT_SEED)->toOklab();
    foreach (['light', 'dark'] as $mode) {
        $out[$mode] = SeedPalette::REFERENCE[$mode];
        foreach (['surface', 'hover', 'menu', 'active', 'on-active', 'primary', 'on-primary'] as $role) {
            $percent = $recipe[$mode][$role][1] ?? 96;
            $target = Color::hex(SeedPalette::REFERENCE[$mode][$role])->toOklab();
            $anchor = Color::oklab(...array_map(fn ($t, $s) => ($t - $s * (1 - $percent / 100)) / ($percent / 100), $target, $origin));
            $out[$mode][$role] = Color::hex($seed)->mix($anchor, $percent)->toHex();
        }
    }
    $out['light']['primary'] = $seed;

    return $out;
};
$tonal = function (string $seed): array {
    $p = SeedPalette::from($seed);

    return ['light' => $p->light, 'dark' => $p->dark];
};

$hueGap = function (string $hex, string $seed): ?float {
    [$a, $b] = [Color::hex($hex), Color::hex($seed)];
    if ($a->chroma < 0.004 || $b->chroma < 0.02) {
        return null;
    }
    $gap = abs($a->hue - $b->hue);

    return min($gap, 360 - $gap);
};

foreach (['color-mix recipe' => $mixRecipe, 'color-mix solved' => $mixSolved, 'tonal (PHP)' => $tonal] as $name => $make) {
    $default = $make(SeedPalette::DEFAULT_SEED);
    $worst = 0;
    foreach (['light', 'dark'] as $mode) {
        foreach (SeedPalette::REFERENCE[$mode] as $role => $hex) {
            $worst = max($worst, Color::distance($hex, $default[$mode][$role]));
        }
    }
    printf("\n%s\n  default seed: largest difference from the design %d of 255\n", $name, $worst);
    $failed = [];
    foreach ($seeds as $label => $seed) {
        $p = $make($seed);
        foreach (['light', 'dark'] as $mode) {
            foreach (SeedPalette::CONTRAST_PAIRS as [$fg, $bg, $min]) {
                $ratio = Color::contrast($p[$mode][$fg], $p[$mode][$bg]);
                if ($ratio < $min) {
                    $failed[] = sprintf('%s %s %s on %s %.1f', $label, $mode, $fg, $bg, $ratio);
                }
            }
        }
    }
    printf("  unreadable pairs over %d seeds: %d%s\n", count($seeds), count($failed), $failed ? '  e.g. '.implode('; ', array_slice($failed, 0, 5)) : '');
    foreach (['red', 'green', 'purple', 'yellow', 'white'] as $label) {
        $p = $make($seeds[$label]);
        printf("  %-7s active pill %s / %s   hue drift from seed %s   primary %s / %s\n", $label, $p['light']['active'], $p['dark']['active'],
            ($g = $hueGap($p['light']['active'], $seeds[$label])) === null ? 'n/a' : round($g).'°', $p['light']['primary'], $p['dark']['primary']);
    }
}
