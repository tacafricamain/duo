<?php

declare(strict_types=1);

namespace Duo\Panels\Panel;

use Closure;
use Duo\Panels\Density;
use Duo\Panels\Hook;
use Duo\Panels\Pages\Width;
use Duo\Support\Appearance;
use Duo\Support\Asset;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Support\HtmlString;

/** Name, logo, colours, fonts, and your own scripts and HTML in between. */
trait HasLook
{
    /** @var string|Closure(): string|null */
    private string|Closure|null $brandName = null;

    /** @var string|Htmlable|Closure(): (string|Htmlable|null)|null */
    private string|Htmlable|Closure|null $logo = null;

    /** @var string|Htmlable|Closure(): (string|Htmlable|null)|null */
    private string|Htmlable|Closure|null $darkLogo = null;

    private string $logoHeight = '2rem';

    /** @var string|Closure(): ?string|null */
    private string|Closure|null $favicon = null;

    /** @var string|Closure(): ?string|null */
    private string|Closure|null $seed = null;

    /** @var array<string, string> */
    private array $tokens = [];

    private ?string $fontUrl = null;

    private Density $density = Density::Comfortable;

    private ?bool $shadows = null;

    private bool $darkMode = true;

    private ?string $defaultTheme = null;

    private bool $themeSwitcher = true;

    private Width $maxContentWidth = Width::Normal;

    /** @var list<Asset|Htmlable> */
    private array $assets = [];

    /** @var array<string, list<array{Closure(): mixed, list<class-string>}>> */
    private array $hooks = [];

    private bool $errorPages = true;

    private ?bool $errorNotifications = null;

    private bool $unsavedChangesAlerts = false;

    private bool $revealablePasswords = true;

    /** @var array<int, string|null> */
    private array $errorMessages = [];

    /** @param  string|Closure(): string|null  $name Shown at the top and in the browser tab. Without it: your app's name */
    public function brandName(string|Closure|null $name): self
    {
        $this->brandName = $name;

        return $this;
    }

    /**
     * @param  string|Htmlable|Closure(): (string|Htmlable|null)|null  $logo  The address of a picture, or HTML such as an SVG
     * @param  string|Htmlable|Closure(): (string|Htmlable|null)|null  $dark  Another one for dark mode
     */
    public function brandLogo(string|Htmlable|Closure|null $logo, string|Htmlable|Closure|null $dark = null, string $height = '2rem'): self
    {
        $this->logo = $logo;
        $this->darkLogo = $dark;
        $this->logoHeight = $height;

        return $this;
    }

    /** @param  string|Closure(): ?string|null  $url */
    public function favicon(string|Closure|null $url): self
    {
        $this->favicon = $url;

        return $this;
    }

    /** @param  string|Closure(): ?string|null  $color Your brand colour, such as #0b57d0. Every other colour follows from it */
    public function seed(string|Closure|null $color): self
    {
        $this->seed = $color;

        return $this;
    }

    /**
     * Replaces single colours that would otherwise follow from the seed.
     *
     * @param  array<string, string|array{string, string}>  $colors  Such as ['error' => '#b00020', 'surface' => ['#fafafa', '#101010']], for light and dark
     */
    public function colors(array $colors): self
    {
        return $this->tokens(array_map(fn (string|array $color): string => is_array($color) ? "light-dark({$color[0]}, {$color[1]})" : $color, $colors));
    }

    /**
     * Sets Duo's CSS variables, without --duo- in front.
     *
     * @param  array<string, string>  $tokens  Such as ['drawer' => '18rem', 'shape-full' => '8px']
     */
    public function tokens(array $tokens): self
    {
        $this->tokens = [...$this->tokens, ...$tokens];

        return $this;
    }

    /** @param  string|null  $url A stylesheet that loads the font, if it isn't on people's devices */
    public function font(string $family, ?string $url = null): self
    {
        $this->fontUrl = $url;

        return $this->tokens(['font' => "'{$family}', 'Duo Fallback', system-ui, sans-serif"]);
    }

    public function density(Density $density): self
    {
        $this->density = $density;

        return $this;
    }

    public function shadows(bool $shadows = true): self
    {
        $this->shadows = $shadows;

        return $this;
    }

    /** Without dark mode the panel is always light, and nobody can switch. */
    public function darkMode(bool $darkMode = true): self
    {
        $this->darkMode = $darkMode;

        return $this;
    }

    /** @param  'light'|'dark'|'system'  $theme Until someone chooses another */
    public function defaultTheme(string $theme): self
    {
        $this->defaultTheme = $theme;

        return $this;
    }

    /** Whether people can choose light or dark in the account menu. */
    public function themeSwitcher(bool $themeSwitcher = true): self
    {
        $this->themeSwitcher = $themeSwitcher;

        return $this;
    }

    /** How wide pages may get. A page can choose its own. */
    public function maxContentWidth(Width $width): self
    {
        $this->maxContentWidth = $width;

        return $this;
    }

    /** @param  list<Asset|Htmlable>  $assets */
    public function assets(array $assets): self
    {
        $this->assets = [...$this->assets, ...$assets];

        return $this;
    }

    /**
     * Puts something of yours at a named place on the page.
     *
     * @param  Closure(): mixed  $content  Returns a view, or text, which is escaped
     * @param  class-string|list<class-string>  $only  Only on these pages, such as Orders::class or SignIn::class, or on all pages of a resource
     */
    public function renderHook(Hook $at, Closure $content, string|array $only = []): self
    {
        $this->hooks[$at->value][] = [$content, (array) $only];

        return $this;
    }

    /** Whether errors such as "page not found" look like the panel. */
    public function errorPages(bool $errorPages = true): self
    {
        $this->errorPages = $errorPages;

        return $this;
    }

    /** Asks before someone leaves a form with changes that aren't saved. A form can decide for itself: warnsAboutUnsavedChanges(). */
    public function unsavedChangesAlerts(bool $alerts = true): self
    {
        $this->unsavedChangesAlerts = $alerts;

        return $this;
    }

    /** Whether password fields have a button to show what was typed, also when signing in. */
    public function revealablePasswords(bool $revealable = true): self
    {
        $this->revealablePasswords = $revealable;

        return $this;
    }

    /** Whether a click that fails shows a message. Without a choice: only when debugging is off, because Laravel's own page tells you more. */
    public function errorNotifications(?bool $errorNotifications = true): self
    {
        $this->errorNotifications = $errorNotifications;

        return $this;
    }

    /** Your own message for an error, such as 503. With null, that error shows nothing. */
    public function errorNotification(int $status, ?string $message): self
    {
        $this->errorMessages[$status] = $message;

        return $this;
    }

    public function getBrandName(): string
    {
        return $this->evaluate($this->brandName) ?? (string) config('app.name');
    }

    public function getLogo(): string|Htmlable|null
    {
        return $this->evaluate($this->logo);
    }

    public function getDarkLogo(): string|Htmlable|null
    {
        return $this->evaluate($this->darkLogo);
    }

    public function getLogoHeight(): string
    {
        return $this->logoHeight;
    }

    public function hasThemeSwitcher(): bool
    {
        return $this->darkMode && $this->themeSwitcher;
    }

    public function getMaxContentWidth(): Width
    {
        return $this->maxContentWidth;
    }

    public function hasRevealablePasswords(): bool
    {
        return $this->revealablePasswords;
    }

    public function hasErrorPages(): bool
    {
        return $this->errorPages;
    }

    /** @return array<int|string, string|null>|null What to say when a click fails, by status. Null leaves it to Livewire */
    public function getErrorMessages(): ?array
    {
        if (! ($this->errorNotifications ?? ! config('app.debug'))) {
            return null;
        }

        /** @var array<int|string, string> $messages */
        $messages = __('duo::panels.failed');

        return array_replace($messages, $this->errorMessages);
    }

    /** @param  class-string|list<class-string>|null  $page */
    public function renderHooks(Hook $at, string|array|null $page = null): HtmlString
    {
        $html = '';

        foreach ($this->hooks[$at->value] ?? [] as [$content, $only]) {
            if ($only === [] || array_intersect((array) $page, $only) !== []) {
                $html .= e($content());
            }
        }

        return new HtmlString($html);
    }

    /** Puts everything about the look of this panel on the page. */
    private function dress(Appearance $look): void
    {
        $look->color = $this->evaluate($this->seed);
        $look->theme = $this->darkMode ? $this->defaultTheme : 'light';
        $look->forced = ! $this->darkMode;
        $look->shadows = $this->shadows;
        $look->compact = $this->density === Density::Compact;
        $look->brand = $this->getBrandName();
        $look->favicon = $this->evaluate($this->favicon);
        $look->setTokens($this->tokens);
        $look->head = $this->fontUrl === null ? $this->assets : [Asset::css($this->fontUrl), ...$this->assets];
    }
}
