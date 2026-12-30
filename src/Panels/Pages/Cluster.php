<?php

declare(strict_types=1);

namespace Duo\Panels\Pages;

use Duo\Panels\Navigation\NavigationItem;
use Duo\Panels\Panel;
use Duo\Panels\Resources\Resource;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Livewire\Features\SupportRedirects\Redirector;

/**
 * Pages that belong together, such as settings. They share one place in the menu, the start of their address
 * and a list of links. A page joins with: protected static string $cluster = Settings::class;
 *
 * The cluster itself has no content. Opening it leads to the first page that the visitor may see.
 */
abstract class Cluster extends Page
{
    public function mount(): RedirectResponse|Redirector|null
    {
        foreach (static::getPages() as $page) {
            if ($page::isInNavigation() && $page::isAllowed()) {
                return redirect()->to($page::getUrl());
            }
        }

        abort(404);
    }

    /** @return list<class-string<Page>|class-string<Resource>> In the order of the menu */
    public static function getPages(): array
    {
        $pages = array_values(array_filter([...Panel::get()->getPages(), ...Panel::get()->getResources()], fn (string $page): bool => $page::getCluster() === static::class));
        usort($pages, fn (string $a, string $b): int => $a::getNavigationSort() <=> $b::getNavigationSort());

        return $pages;
    }

    public static function getNavigationItems(): array
    {
        $mayOpen = fn (): bool => static::canAccess() && array_filter(static::getPages(), fn (string $page): bool => $page::isInNavigation() && $page::isAllowed()) !== [];

        return array_map(fn (NavigationItem $item): NavigationItem => $item->visible($mayOpen), parent::getNavigationItems());
    }

    final public static function getCluster(): ?string
    {
        return null;
    }

    public function render(): View
    {
        return view('duo::panels.pages.cluster');
    }
}
