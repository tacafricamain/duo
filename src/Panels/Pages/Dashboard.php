<?php

declare(strict_types=1);

namespace Duo\Panels\Pages;

use Duo\Panels\Panel;
use Duo\Support\Symbol;
use Duo\Widgets\Widget;

/** The first page of a panel, with widgets in a grid. Extend it for another title, other widgets or a second dashboard. */
class Dashboard extends Page
{
    protected static string $view = 'duo::panels.pages.dashboard';

    protected static Symbol $icon = Symbol::Home;

    protected static int $navigationSort = -1;

    public static function getSlug(): string
    {
        // A dashboard of your own that isn't called Dashboard gets an address of its own.
        return trim((string) static::setting('slug', class_basename(static::class) === 'Dashboard' ? '' : parent::getSlug()), '/');
    }

    public static function getNavigationLabel(): string
    {
        return (string) static::setting('navigationLabel', static::setting('title', __('duo::panels.dashboard')));
    }

    protected function getTitle(): string
    {
        return (string) static::setting('title', __('duo::panels.dashboard'));
    }

    /** @return list<class-string<Widget>> The panel's widgets, unless you name others */
    protected function getWidgets(): array
    {
        return Panel::get()->getWidgets();
    }

    /** How many widgets fit next to each other on a wide screen. Tablets show two at most, and phones one. */
    protected function getColumns(): int
    {
        return 2;
    }

    protected function getViewData(): array
    {
        $widgets = array_values(array_filter($this->getWidgets(), fn (string $widget): bool => $widget::canView()));
        usort($widgets, fn (string $a, string $b): int => $a::getSort() <=> $b::getSort());

        return ['widgets' => $widgets, 'columns' => max(1, $this->getColumns())];
    }
}
