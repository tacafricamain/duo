<?php

declare(strict_types=1);

namespace Duo\Support\Colors;

/**
 * One brand colour in, every colour Duo uses out, for light and dark.
 *
 * Each role is stored as the design's own value for the default blue. For another brand colour, a role keeps
 * its lightness and its share of the colourfulness, and moves by the same angle on the colour wheel. The
 * design's sky-blue tint sits 24 degrees from its blue. That step turns red pink and green olive, so it fades
 * out for other hues. Why this isn't CSS: docs/decisions/0003-palette.md
 */
final readonly class Palette
{
    public const string DEFAULT = '#0b57d0';

    /** Role => [light, dark]. */
    public const array REFERENCE = [
        'surface' => ['#f8fafd', '#1b1b1b'],
        'sheet' => ['#ffffff', '#131314'],
        'hover' => ['#f0f4f9', '#1e1f20'],
        'menu' => ['#e9eef6', '#282a2c'],
        'track' => ['#dde3ea', '#333537'],
        'field' => ['#f0f4f9', '#262c37'],
        'field-hover' => ['#e3eaf3', '#2f3645'],

        'text' => ['#1f1f1f', '#e3e3e3'],
        'text-muted' => ['#444746', '#c4c7c5'],
        'outline' => ['#747775', '#8e918f'],
        'hairline' => ['#c4c7c5', '#444746'],

        'primary' => ['#0b57d0', '#a8c7fa'],
        'on-primary' => ['#ffffff', '#062e6f'],
        'primary-soft' => ['#d3e3fd', '#0842a0'],
        'on-primary-soft' => ['#041e49', '#d3e3fd'],
        'active' => ['#c2e7ff', '#004a77'],
        'on-active' => ['#001d35', '#c2e7ff'],

        'error' => ['#b3261e', '#f2b8b5'],
        'on-error' => ['#ffffff', '#601410'],
        'error-soft' => ['#f9dedc', '#8c1d18'],
        'on-error-soft' => ['#8c1d18', '#f9dedc'],
        'success' => ['#146c2e', '#6dd58c'],
        'success-soft' => ['#c4eed0', '#0f5223'],
        'on-success-soft' => ['#0f5223', '#c4eed0'],
        'warning' => ['#7a5900', '#ffdf99'],
        'warning-soft' => ['#ffdf99', '#5c4300'],
        'on-warning-soft' => ['#5c4300', '#ffdf99'],
    ];

    /** Neutrals and status colours stay the same whatever the brand colour is. */
    private const string FIXED = '/^(sheet|text|outline|hairline)|error|success|warning/';

    /** Text and the backgrounds it is used on. Each pair must reach 4.5:1, the WCAG AA minimum. */
    public const array READABLE = [
        'text' => ['surface', 'sheet', 'hover', 'menu', 'field', 'field-hover'],
        'text-muted' => ['surface', 'sheet', 'hover', 'menu', 'field', 'field-hover'],
        'primary' => ['surface', 'sheet', 'hover', 'menu', 'field'],
        'on-primary' => ['primary'],
        'on-primary-soft' => ['primary-soft'],
        'on-active' => ['active'],
        'error' => ['surface', 'sheet', 'hover', 'field'],
        'on-error' => ['error'],
        'on-error-soft' => ['error-soft'],
        'success' => ['surface', 'sheet', 'hover'],
        'on-success-soft' => ['success-soft'],
        'warning' => ['surface', 'sheet', 'hover'],
        'on-warning-soft' => ['warning-soft'],
    ];

    /** Degrees away from the default hue at which the design's own hue steps no longer apply. */
    private const float HUE_FADE = 60.0;

    /** From this chroma on, a colour looks like a colour and not like a grey. */
    private const float VIVID = 0.1;

    /**
     * @param  array<string, string>  $light
     * @param  array<string, string>  $dark
     * @param  bool  $adjusted  the colour was too light to read text on, so buttons and links use a darker version
     */
    private function __construct(
        public array $light,
        public array $dark,
        public bool $adjusted,
    ) {}

    public static function from(string $hex): self
    {
        $brand = Color::hex($hex);
        $light = self::mode($brand, 0);

        // The brand colour itself, darkened only as far as readable text needs.
        $backgrounds = [$light['on-primary'], ...array_map(fn (string $role): string => $light[$role], self::READABLE['primary'])];
        $primary = $brand->toHex();
        $lightness = $brand->lightness;

        while (min(array_map(fn (string $background): float => Color::contrast($primary, $background), $backgrounds)) < 4.5) {
            $lightness -= 0.005;
            $primary = $brand->withLightness($lightness)->toHex();
        }

        return new self(array_replace($light, ['primary' => $primary]), self::mode($brand, 1), $lightness !== $brand->lightness);
    }

    /** @return array<string, string> */
    private static function mode(Color $brand, int $mode): array
    {
        $default = Color::hex(self::DEFAULT);
        $gap = abs($brand->hue - $default->hue);
        $step = max(0.0, 1 - min($gap, 360 - $gap) / self::HUE_FADE);
        $colors = [];

        foreach (self::REFERENCE as $role => $values) {
            $reference = Color::hex($values[$mode]);

            // A pure grey has no hue to move.
            $colors[$role] = preg_match(self::FIXED, $role) || $reference->chroma < 0.0005 ? $values[$mode] : (new Color(
                $reference->lightness,
                // Greyish brand colours give greyish tints. All others tint as much as the default does.
                $reference->chroma * min(1.0, $brand->chroma / self::VIVID),
                fmod($brand->hue + ($reference->hue - $default->hue) * $step + 360, 360),
            ))->toHex();
        }

        return $colors;
    }

    /** The palette as CSS variables. Each holds its light and dark value. */
    public function css(): string
    {
        $css = '';

        foreach (array_keys(self::REFERENCE) as $role) {
            $css .= "--duo-{$role}:light-dark({$this->light[$role]},{$this->dark[$role]});";
        }

        return ":root{{$css}}";
    }
}
