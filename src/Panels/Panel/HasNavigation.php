<?php

declare(strict_types=1);

namespace Duo\Panels\Panel;

use Closure;
use Duo\Panels\Navigation\Builder;
use Duo\Panels\Navigation\Link;
use Duo\Panels\Navigation\LinkGroup;
use Duo\Panels\Navigation\NavigationGroup;
use Duo\Panels\Navigation\NavigationItem;
use Duo\Panels\Navigation\Sidebar;
use Duo\Panels\Pages\Page;
use Duo\Panels\Pages\SubNavigationPosition;
use Duo\Panels\Resources\Resource;

/** The menu, the top bar, the bottom bar on phones, and how pages follow each other. */
trait HasNavigation
{
    /** @var bool|Closure(Builder): mixed */
    private bool|Closure $navigation = true;

    /** @var list<string|NavigationGroup> */
    private array $navigationGroups = [];

    /** @var list<NavigationItem|class-string<Page>|class-string<Resource>> */
    private array $navigationItems = [];

    private bool $collapsibleNavigationGroups = false;

    private bool $topNavigation = false;

    private Sidebar $sidebar = Sidebar::Rail;

    /** @var list<NavigationItem|class-string<Page>|class-string<Resource>> */
    private array $bottomBar = [];

    /** @var list<NavigationItem|class-string<Page>|class-string<Resource>> */
    private array $userMenuItems = [];

    private bool $userMenu = true;

    private bool $breadcrumbs = true;

    private SubNavigationPosition $subNavigationPosition = SubNavigationPosition::Start;

    private bool $spa = true;

    /** @var list<string> */
    private array $spaUrlExceptions = [];

    /**
     * False leaves the menu out. A closure replaces the whole menu by yours.
     *
     * @param  bool|Closure(Builder): mixed  $navigation
     */
    public function navigation(bool|Closure $navigation): self
    {
        $this->navigation = $navigation;

        return $this;
    }

    /** @param  list<string|NavigationGroup>  $groups In the order you want them. Groups you leave out come last */
    public function navigationGroups(array $groups): self
    {
        $this->navigationGroups = [...$this->navigationGroups, ...$groups];

        return $this;
    }

    /** @param  list<NavigationItem|class-string<Page>|class-string<Resource>>  $items Links besides the ones to your pages */
    public function navigationItems(array $items): self
    {
        $this->navigationItems = [...$this->navigationItems, ...$items];

        return $this;
    }

    /** Lets people fold away the groups of the menu. A group can decide for itself. */
    public function collapsibleNavigationGroups(bool $collapsible = true): self
    {
        $this->collapsibleNavigationGroups = $collapsible;

        return $this;
    }

    /** On wide screens the menu is in the top bar instead of beside the page. */
    public function topNavigation(bool $topNavigation = true): self
    {
        $this->topNavigation = $topNavigation;

        return $this;
    }

    /** What the menu button does on wide screens: shrink the menu to icons, hide it, or nothing. */
    public function sidebar(Sidebar $sidebar): self
    {
        $this->sidebar = $sidebar;

        return $this;
    }

    /** @param  list<NavigationItem|class-string<Page>|class-string<Resource>>  $items Three to five links at the bottom of a phone */
    public function bottomBar(array $items): self
    {
        $this->bottomBar = $items;

        return $this;
    }

    public function userMenu(bool $userMenu = true): self
    {
        $this->userMenu = $userMenu;

        return $this;
    }

    /** @param  list<NavigationItem|class-string<Page>|class-string<Resource>>  $items Between "Profile" and "Sign out" */
    public function userMenuItems(array $items): self
    {
        $this->userMenuItems = [...$this->userMenuItems, ...$items];

        return $this;
    }

    public function breadcrumbs(bool $breadcrumbs = true): self
    {
        $this->breadcrumbs = $breadcrumbs;

        return $this;
    }

    /** Where the pages of a cluster are listed. A page can choose its own. */
    public function subNavigationPosition(SubNavigationPosition $position): self
    {
        $this->subNavigationPosition = $position;

        return $this;
    }

    /** Whether links within the panel change the page without reloading it. For one link: data-duo-reload. */
    public function spa(bool $spa = true): self
    {
        $this->spa = $spa;

        return $this;
    }

    /** @param  list<string>  $urls Addresses in the panel that must reload, such as '/admin/reports/*' */
    public function spaUrlExceptions(array $urls): self
    {
        $this->spaUrlExceptions = [...$this->spaUrlExceptions, ...$urls];

        return $this;
    }

    /** @return list<LinkGroup> The menu as this visitor may see it */
    public function getNavigation(): array
    {
        if ($this->navigation === false) {
            return [];
        }

        $builder = new Builder($this->collapsibleNavigationGroups);

        if ($this->navigation instanceof Closure) {
            ($this->navigation)($builder);
        } else {
            // Pages of a cluster are listed on the cluster's own pages.
            $pages = array_filter([...$this->getPages(), ...$this->getResources()], fn (string $page): bool => $page::getCluster() === null);
            $builder->groups($this->navigationGroups)->items([...array_values($pages), ...$this->navigationItems]);
        }

        return $builder->build();
    }

    /** @return list<class-string<Page>|class-string<Resource>> */
    private function getPagesInMenuOrder(): array
    {
        $groups = ['', ...array_map(fn (string|NavigationGroup $group): string => is_string($group) ? $group : $group->label, $this->navigationGroups)];
        $pages = array_values(array_filter([...$this->getPages(), ...$this->getResources()], fn (string $page): bool => $page::isInNavigation()));

        // The same order as Builder::build(). The pages of a cluster come last, because the cluster itself leads to them.
        $place = function (string $page) use ($groups): array {
            $group = array_search($page::getNavigationGroup() ?? '', $groups, true);

            return [$page::getCluster() !== null, $group === false ? count($groups) : $group, $page::getNavigationSort()];
        };
        usort($pages, fn (string $a, string $b): int => $place($a) <=> $place($b));

        return $pages;
    }

    /** @return list<Link> */
    public function getBottomBar(): array
    {
        return Builder::links($this->bottomBar);
    }

    /** @return list<Link> */
    public function getUserMenuItems(): array
    {
        return Builder::links($this->userMenuItems);
    }

    public function hasUserMenu(): bool
    {
        return $this->userMenu;
    }

    public function hasTopNavigation(): bool
    {
        return $this->topNavigation;
    }

    public function getSidebar(): Sidebar
    {
        return $this->sidebar;
    }

    public function hasBreadcrumbs(): bool
    {
        return $this->breadcrumbs;
    }

    public function getSubNavigationPosition(): SubNavigationPosition
    {
        return $this->subNavigationPosition;
    }

    public function isSpa(): bool
    {
        return $this->spa;
    }

    /** @return list<string> */
    public function getSpaUrlExceptions(): array
    {
        return array_map(fn (string $url): string => (string) (parse_url($url, PHP_URL_PATH) ?: $url), $this->spaUrlExceptions);
    }
}
