<?php

declare(strict_types=1);

namespace Duo\Support;

use Duo\Support\Colors\Palette;
use Illuminate\Contracts\Support\Htmlable;
use InvalidArgumentException;

/** How the pages of this request look. It starts as config/duo.php says, and a panel puts its own on top. */
final class Appearance
{
    public ?string $color = null;

    public ?string $theme = null;

    /** Ignores the theme that someone chose earlier, elsewhere in the app. */
    public bool $forced = false;

    public ?bool $shadows = null;

    public bool $compact = false;

    /** Shown after the page's name in the browser tab. */
    public ?string $brand = null;

    public ?string $favicon = null;

    /** @var array<string, string> CSS variables, without the --duo- in front */
    private array $tokens = [];

    /** @var list<Htmlable> Goes into the <head>, after Duo's own stylesheet. */
    public array $head = [];

    public static function current(): self
    {
        return app(self::class);
    }

    public function color(): string
    {
        return $this->color ?? (string) config('duo.color', Palette::DEFAULT);
    }

    public function theme(): string
    {
        return $this->theme ?? (string) config('duo.theme', 'system');
    }

    public function shadows(): bool
    {
        return $this->shadows ?? (bool) config('duo.shadows', false);
    }

    /** @param  array<string, string>  $tokens */
    public function setTokens(array $tokens): void
    {
        foreach ($tokens as $name => $value) {
            // The value may come from a customer's own settings, so it must not be able to end the rule or the tag.
            if (! preg_match('/^[a-z0-9-]+$/', $name) || preg_match('/[<>{};\\\\]|\/\*/', $value)) {
                throw new InvalidArgumentException("Duo: \"{$name}: {$value}\" can't be used as a design token.");
            }
        }

        $this->tokens = $tokens;
    }

    public function css(): string
    {
        $css = '';

        foreach ($this->tokens as $name => $value) {
            $css .= "--duo-{$name}:{$value};";
        }

        return $css === '' ? '' : ":root{{$css}}";
    }
}
