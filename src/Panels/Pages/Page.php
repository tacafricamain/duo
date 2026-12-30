<?php

declare(strict_types=1);

namespace Duo\Panels\Pages;

use Duo\Actions\WithActions;
use Duo\Panels\Navigation\NavigationItem;
use Duo\Panels\Panel;
use Duo\Support\ReadsSettings;
use Duo\Support\Symbol;
use Duo\Tables\WithTables;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;
use Livewire\Component;
use LogicException;

/**
 * A page of a panel: a Livewire component with an address, a place in the menu and a rule for who may see it.
 *
 * Say what it is like in static properties. All of them are optional, except $view:
 *
 *     protected static string $view = 'duo.admin.pages.reports';
 *     protected static string $title = 'Reports';                  // or taken from the class name
 *     protected static string $slug = 'reports/{year?}';           // or taken from the class name
 *     protected static Symbol $icon = Symbol::BarChart;
 *     protected static string $cluster = Settings::class;
 *     protected static Width $width = Width::Narrow;
 *     protected static string $navigationLabel = 'Reports';
 *     protected static string $navigationGroup = 'Money';
 *     protected static string $navigationParent = 'Orders';
 *     protected static int $navigationSort = 10;
 *     protected static bool $inNavigation = false;
 *
 * For anything that isn't fixed, override the method of the same name. Those that aren't static are protected,
 * because the browser can call every public method of a Livewire component.
 */
abstract class Page extends Component
{
    use AuthorizesPage;
    use ReadsSettings;
    use WithActions;

    /** Whether the signed-in user may open this page. Checked on every request, and for the menu. */
    public static function canAccess(): bool
    {
        return true;
    }

    /** canAccess() of this page and of the cluster it is in. */
    final public static function isAllowed(): bool
    {
        $cluster = static::getCluster();

        return static::canAccess() && ($cluster === null || $cluster::canAccess());
    }

    // --- Address

    public static function getSlug(): string
    {
        return trim((string) static::setting('slug', Str::kebab(class_basename(static::class))), '/');
    }

    /** The slug with the one of its cluster in front. */
    final public static function getPath(): string
    {
        $cluster = static::getCluster();

        return trim(($cluster === null ? '' : $cluster::getSlug().'/').static::getSlug(), '/');
    }

    /** @param  array<string, mixed>  $parameters */
    public static function getUrl(array $parameters = [], bool $absolute = true, string|Panel|null $panel = null): string
    {
        $panel = is_string($panel) ? Panel::get($panel) : $panel ?? self::ownPanel();

        return $panel->route(static::getRouteName(), $parameters, $absolute);
    }

    /** The current panel if this page is in it, or else one that has it. */
    private static function ownPanel(): Panel
    {
        foreach (array_filter([Panel::current(), ...Panel::all()]) as $panel) {
            if (in_array(static::class, $panel->getPages(), true)) {
                return $panel;
            }
        }

        return Panel::get();
    }

    /** Without the part of the panel in front. */
    public static function getRouteName(): string
    {
        $name = trim((string) preg_replace('/\{[^}]*\}/', '', static::getPath()), '/');

        return 'pages.'.($name === '' ? 'dashboard' : str_replace('/', '.', (string) preg_replace('#/+#', '/', $name)));
    }

    /** Override this to add middleware, or a rule for a parameter. */
    public static function routes(Panel $panel): void
    {
        Route::livewire(static::getPath() ?: '/', static::class)->name(static::getRouteName());
    }

    // --- Menu

    public static function getNavigationLabel(): string
    {
        return (string) static::setting('navigationLabel', static::setting('title', Str::ucfirst(Str::lower(Str::headline(class_basename(static::class))))));
    }

    public static function getNavigationIcon(): Symbol|string
    {
        return static::setting('icon', Symbol::Description);
    }

    public static function getNavigationGroup(): ?string
    {
        return static::setting('navigationGroup');
    }

    public static function getNavigationParent(): ?string
    {
        return static::setting('navigationParent');
    }

    public static function getNavigationSort(): int
    {
        return (int) static::setting('navigationSort', 0);
    }

    /** Such as the number of open orders. Null shows none. */
    public static function getNavigationBadge(): string|int|null
    {
        return null;
    }

    /** @return 'error'|'success'|'warning'|'primary'|'neutral' */
    public static function getNavigationBadgeTone(): string
    {
        return 'error';
    }

    /** A page that needs something in its address, such as {record}, can't be in the menu. */
    public static function isInNavigation(): bool
    {
        return (bool) static::setting('inNavigation', true) && ! preg_match('/\{[^}?]+\}/', static::getPath());
    }

    /** @return list<NavigationItem> */
    public static function getNavigationItems(): array
    {
        if (! static::isInNavigation()) {
            return [];
        }

        return [
            NavigationItem::make(static::getNavigationLabel(...))
                ->icon(static::getNavigationIcon())
                ->group(static::getNavigationGroup())
                ->parent(static::getNavigationParent())
                ->sort(static::getNavigationSort())
                ->badge(static::getNavigationBadge(...), static::getNavigationBadgeTone())
                ->url(fn (): string => static::getUrl())
                ->visible(fn (): bool => static::isAllowed()),
        ];
    }

    /** @return class-string<Cluster>|null */
    public static function getCluster(): ?string
    {
        return static::setting('cluster');
    }

    // --- What is on it

    /** In the browser tab, and by default also above the page. */
    protected function getTitle(): string
    {
        return (string) static::setting('title', Str::ucfirst(Str::lower(Str::headline(class_basename(static::class)))));
    }

    /** Above the page. Your view receives it as $heading. */
    protected function getHeading(): string
    {
        return $this->getTitle();
    }

    /** @return array<string, string|null> Text => address. Your view receives them as $breadcrumbs */
    protected function getBreadcrumbs(): array
    {
        $cluster = static::getCluster();

        return $cluster === null ? [] : [$cluster::getNavigationLabel() => $cluster::getUrl(), $this->getHeading() => null];
    }

    protected function getWidth(): Width
    {
        return static::setting('width') ?? Panel::get()->getMaxContentWidth();
    }

    /** @return list<NavigationItem|class-string<Page>> Links to related pages, listed beside this one */
    protected function getSubNavigation(): array
    {
        $cluster = static::getCluster();

        return $cluster === null ? [] : $cluster::getPages();
    }

    protected function getSubNavigationPosition(): SubNavigationPosition
    {
        $cluster = static::getCluster();

        return static::setting('subNavigationPosition') ?? ($cluster === null ? null : $cluster::setting('subNavigationPosition')) ?? Panel::get()->getSubNavigationPosition();
    }

    protected function getView(): string
    {
        // A page with tables shows them, unless it has a view of its own.
        return static::setting('view') ?? ($this->hasTables() ? 'duo::panels.tables' : throw new LogicException('Duo: '.static::class.' needs a view. Add: protected static string $view = \'...\';'));
    }

    private function hasTables(): bool
    {
        return in_array(WithTables::class, class_uses_recursive($this), true);
    }

    /** The page around this one. Yours gets the same data as duo::panels.layout. */
    protected function getLayout(): string
    {
        return static::setting('layout', 'duo::panels.layout');
    }

    /** @return array<string, mixed> More for your view, besides your public properties */
    protected function getViewData(): array
    {
        return [];
    }

    public function render(): View
    {
        /** @var view-string $view */
        $view = $this->getView();

        return view($view, [
            // The layout without a menu shows the title itself.
            'heading' => $this->getLayout() === 'duo::panels.focus' ? null : $this->getHeading(),
            'breadcrumbs' => Panel::get()->hasBreadcrumbs() ? $this->getBreadcrumbs() : [],
            'actions' => $this->drawActions(),
            ...($this->hasTables() && method_exists($this, 'getTables') ? ['tables' => $this->getTables()] : []),
            ...$this->getViewData(),
        ])->layout($this->getLayout(), [
            'title' => $this->getTitle(),
            'page' => static::class,
            'width' => $this->getWidth(),
            'subNavigation' => $this->getSubNavigation(),
            'subNavigationPosition' => $this->getSubNavigationPosition(),
        ]);
    }
}
