<?php

declare(strict_types=1);

namespace Duo\Support;

use Illuminate\Support\HtmlString;
use InvalidArgumentException;

final class Icon
{
    /** @var array<string, string>|null */
    private static ?array $core = null;

    /** @var array<string, string> */
    private static array $app = [];

    /**
     * An icon as inline SVG, hidden from screen readers. The button or link around it needs the name.
     *
     * Looks in Duo's own set, then in the app's resources/icons/duo folder (see duo:icon), then in Blade Icons.
     */
    public static function svg(string|Symbol|null $name, string $class = ''): HtmlString
    {
        if ($name === null || $name === '') {
            return new HtmlString;
        }

        $name = $name instanceof Symbol ? $name->value : $name;
        $class = e(trim("duo-icon {$class}"));
        $path = self::path($name);

        if ($path !== null) {
            return new HtmlString("<svg class=\"{$class}\" viewBox=\"0 -960 960 960\" fill=\"currentColor\" aria-hidden=\"true\"><path d=\"{$path}\"/></svg>");
        }

        if (function_exists('svg')) {
            return new HtmlString(svg($name, $class, ['aria-hidden' => 'true'])->toHtml());
        }

        throw new InvalidArgumentException("There is no icon called [{$name}]. Add it with: php artisan duo:icon {$name}");
    }

    private static function path(string $name): ?string
    {
        self::$core ??= require __DIR__.'/../../resources/icons/core.php';

        if (isset(self::$core[$name])) {
            return self::$core[$name];
        }

        if (! isset(self::$app[$name]) && self::isName($name) && is_file($file = self::file($name))) {
            self::$app[$name] = self::read((string) file_get_contents($file))
                ?? throw new InvalidArgumentException("[{$file}] isn't a Material Symbols icon.");
        }

        return self::$app[$name] ?? null;
    }

    /** The drawing inside a Material Symbols file, or null for any other SVG. */
    public static function read(string $svg): ?string
    {
        return preg_match('#^<svg [^<>]*viewBox="0 -960 960 960"[^<>]*><path d="([MmLlHhVvCcSsQqTtAaZz0-9\s,.\-]+)"/></svg>\s*$#', $svg, $match) ? $match[1] : null;
    }

    public static function isName(string $name): bool
    {
        return preg_match('/^[a-z0-9_]+(-fill)?$/', $name) === 1;
    }

    public static function file(string $name): string
    {
        return resource_path("icons/duo/{$name}.svg");
    }
}
