<?php

declare(strict_types=1);

namespace Duo\Prototypes\Colors;

use InvalidArgumentException;

/**
 * A colour in OKLCH: lightness 0..1, chroma, hue in degrees. Converts to and from sRGB hex.
 */
final readonly class Color
{
    public function __construct(
        public float $lightness,
        public float $chroma,
        public float $hue,
    ) {}

    public static function hex(string $hex): self
    {
        if (! preg_match('/^#?([0-9a-f]{6})$/i', $hex, $match)) {
            throw new InvalidArgumentException("[{$hex}] is not a six-digit hex colour.");
        }

        [$l, $a, $b] = self::rgbToOklab(array_map(
            fn (string $pair): float => self::toLinear(hexdec($pair) / 255),
            str_split($match[1], 2),
        ));

        return self::oklab($l, $a, $b);
    }

    public static function oklab(float $l, float $a, float $b): self
    {
        return new self($l, hypot($a, $b), fmod(rad2deg(atan2($b, $a)) + 360, 360));
    }

    /** @return array{float, float, float} */
    public function toOklab(): array
    {
        return [
            $this->lightness,
            $this->chroma * cos(deg2rad($this->hue)),
            $this->chroma * sin(deg2rad($this->hue)),
        ];
    }

    public function withLightness(float $lightness): self
    {
        return new self($lightness, $this->chroma, $this->hue);
    }

    /** The same result as CSS color-mix(in oklab, $this, $other $percent%). */
    public function mix(self $other, float $percent): self
    {
        $p = $percent / 100;
        $from = $this->toOklab();
        $to = $other->toOklab();

        return self::oklab(...array_map(fn (float $x, float $y): float => $x * (1 - $p) + $y * $p, $from, $to));
    }

    /** Hex value. Colours outside sRGB lose chroma until they fit, so lightness and hue are kept. */
    public function toHex(): string
    {
        $low = 0.0;
        $high = $this->chroma;
        $fit = $this;

        if (! $this->inGamut()) {
            for ($i = 0; $i < 24; $i++) {
                $middle = ($low + $high) / 2;
                $fit = new self($this->lightness, $middle, $this->hue);
                $fit->inGamut() ? $low = $middle : $high = $middle;
            }

            $fit = new self($this->lightness, $low, $this->hue);
        }

        return '#'.implode('', array_map(
            fn (float $channel): string => str_pad(dechex((int) round(self::toGamma(max(0.0, min(1.0, $channel))) * 255)), 2, '0', STR_PAD_LEFT),
            $fit->toLinearRgb(),
        ));
    }

    public function inGamut(): bool
    {
        foreach ($this->toLinearRgb() as $channel) {
            if ($channel < -0.0005 || $channel > 1.0005) {
                return false;
            }
        }

        return true;
    }

    /** WCAG contrast ratio between two hex colours. */
    public static function contrast(string $one, string $two): float
    {
        $luminance = function (string $hex): float {
            [$r, $g, $b] = self::hex($hex)->toLinearRgb();

            return 0.2126 * $r + 0.7152 * $g + 0.0722 * $b;
        };

        $values = [$luminance($one), $luminance($two)];

        return (max($values) + 0.05) / (min($values) + 0.05);
    }

    /** Largest difference on any RGB channel, 0..255. */
    public static function distance(string $one, string $two): int
    {
        $channels = fn (string $hex): array => array_map(hexdec(...), str_split(ltrim($hex, '#'), 2));

        return (int) max(0, ...array_map(fn ($x, $y) => abs($x - $y), $channels($one), $channels($two)));
    }

    /** @return array{float, float, float} */
    private function toLinearRgb(): array
    {
        [$l, $a, $b] = $this->toOklab();

        $long = ($l + 0.3963377774 * $a + 0.2158037573 * $b) ** 3;
        $medium = ($l - 0.1055613458 * $a - 0.0638541728 * $b) ** 3;
        $short = ($l - 0.0894841775 * $a - 1.2914855480 * $b) ** 3;

        return [
            4.0767416621 * $long - 3.3077115913 * $medium + 0.2309699292 * $short,
            -1.2684380046 * $long + 2.6097574011 * $medium - 0.3413193965 * $short,
            -0.0041960863 * $long - 0.7034186147 * $medium + 1.7076147010 * $short,
        ];
    }

    /**
     * @param  array<int, float>  $rgb  linear
     * @return array{float, float, float}
     */
    private static function rgbToOklab(array $rgb): array
    {
        [$r, $g, $b] = $rgb;

        $long = (0.4122214708 * $r + 0.5363325363 * $g + 0.0514459929 * $b) ** (1 / 3);
        $medium = (0.2119034982 * $r + 0.6806995451 * $g + 0.1073969566 * $b) ** (1 / 3);
        $short = (0.0883024619 * $r + 0.2817188376 * $g + 0.6299787005 * $b) ** (1 / 3);

        return [
            0.2104542553 * $long + 0.7936177850 * $medium - 0.0040720468 * $short,
            1.9779984951 * $long - 2.4285922050 * $medium + 0.4505937099 * $short,
            0.0259040371 * $long + 0.7827717662 * $medium - 0.8086757660 * $short,
        ];
    }

    private static function toLinear(float $value): float
    {
        return $value <= 0.04045 ? $value / 12.92 : (($value + 0.055) / 1.055) ** 2.4;
    }

    private static function toGamma(float $value): float
    {
        return $value <= 0.0031308 ? $value * 12.92 : 1.055 * $value ** (1 / 2.4) - 0.055;
    }
}
