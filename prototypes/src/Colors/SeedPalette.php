<?php

declare(strict_types=1);

namespace Duo\Prototypes\Colors;

/**
 * Prototype 0.12: one seed colour in, the whole light and dark palette out.
 *
 * Each tinted role is stored as the distance between the reference colour and the
 * reference seed (lightness, share of chroma, hue offset). Any other seed is given the
 * same distances, so its palette has the same tones in its own hue.
 *
 * The design's blue sits next to a lighter sky blue, about 24 degrees away. That suits blue,
 * but the same step turns red's tint pink and green's olive, so it fades out for other hues.
 */
final readonly class SeedPalette
{
    public const string DEFAULT_SEED = '#0b57d0';

    /** The design's own values, from section 5 of the roadmap. */
    public const array REFERENCE = [
        'light' => [
            'surface' => '#f8fafd',
            'sheet' => '#ffffff',
            'hover' => '#f0f4f9',
            'menu' => '#e9eef6',
            'primary' => '#0b57d0',
            'on-primary' => '#ffffff',
            'active' => '#c2e7ff',
            'on-active' => '#001d35',
            'text' => '#1f1f1f',
            'text-muted' => '#444746',
            'outline' => '#747775',
            'hairline' => '#c4c7c5',
            'error' => '#b3261e',
            'success' => '#146c2e',
            'warning' => '#7a5900',
        ],
        'dark' => [
            'surface' => '#1b1b1b',
            'sheet' => '#131314',
            'hover' => '#1e1f20',
            'menu' => '#282a2c',
            'primary' => '#a8c7fa',
            'on-primary' => '#062e6f',
            'active' => '#004a77',
            'on-active' => '#c2e7ff',
            'text' => '#e3e3e3',
            'text-muted' => '#c4c7c5',
            'outline' => '#8e918f',
            'hairline' => '#444746',
            'error' => '#f2b8b5',
            'success' => '#6dd58c',
            'warning' => '#ffdf99',
        ],
    ];

    /** Degrees away from the reference hue at which its offsets no longer apply. */
    private const float HUE_FADE = 60.0;

    /** Roles that keep their value whatever the seed: neutrals and status colours. */
    private const array FIXED = ['sheet', 'text', 'text-muted', 'outline', 'hairline', 'error', 'success', 'warning'];

    /** Pairs that must be readable: foreground, background, lowest WCAG ratio. */
    public const array CONTRAST_PAIRS = [
        ['on-primary', 'primary', 4.5],
        ['primary', 'sheet', 4.5],
        ['primary', 'surface', 4.5],
        ['primary', 'hover', 4.5],
        ['on-active', 'active', 4.5],
        ['text', 'surface', 4.5],
        ['text-muted', 'surface', 4.5],
        ['text-muted', 'hover', 4.5],
        ['text', 'menu', 4.5],
    ];

    /**
     * @param  array<string, string>  $light
     * @param  array<string, string>  $dark
     * @param  bool  $adjusted  the seed was too light for white text, so buttons use a darker version
     */
    private function __construct(
        public array $light,
        public array $dark,
        public bool $adjusted,
    ) {}

    public static function from(string $seed): self
    {
        $color = Color::hex($seed);
        $light = self::mode($color, 'light');
        $dark = self::mode($color, 'dark');

        // The seed itself is the light primary, darkened only as far as readable text needs.
        $primary = strtolower($color->toHex());
        $lightness = $color->lightness;

        while (min(array_map(fn (string $role): float => Color::contrast($primary, $light[$role]), ['on-primary', 'sheet', 'surface', 'hover'])) < 4.5) {
            $lightness -= 0.005;
            $primary = $color->withLightness($lightness)->toHex();
        }

        $light['primary'] = $primary;

        return new self($light, $dark, $lightness !== $color->lightness);
    }

    /** @return array<string, string> */
    private static function mode(Color $seed, string $mode): array
    {
        $origin = Color::hex(self::DEFAULT_SEED);
        $offset = max(0.0, 1 - self::hueGap($seed->hue, $origin->hue) / self::HUE_FADE);
        $palette = [];

        foreach (self::REFERENCE[$mode] as $role => $hex) {
            $target = Color::hex($hex);

            // A pure grey has no hue to move.
            if (in_array($role, self::FIXED, true) || $target->chroma < 0.0005) {
                $palette[$role] = $hex;

                continue;
            }

            $palette[$role] = (new Color(
                $target->lightness,
                // Dull seeds give dull tints. Vivid seeds are not allowed to shout.
                $target->chroma * min(1.0, $seed->chroma / $origin->chroma),
                fmod($seed->hue + ($target->hue - $origin->hue) * $offset + 360, 360),
            ))->toHex();
        }

        return $palette;
    }

    private static function hueGap(float $a, float $b): float
    {
        $gap = abs($a - $b);

        return min($gap, 360 - $gap);
    }

    public function css(): string
    {
        $block = fn (array $colors): string => implode('', array_map(
            fn (string $role, string $hex): string => "--duo-{$role}:{$hex};",
            array_keys($colors),
            $colors,
        ));

        return ":root{color-scheme:light;{$block($this->light)}}html.dark{color-scheme:dark;{$block($this->dark)}}";
    }
}
