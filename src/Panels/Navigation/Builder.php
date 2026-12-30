<?php

declare(strict_types=1);

namespace Duo\Panels\Navigation;

use Duo\Panels\Pages\Page;
use Duo\Panels\Panel;
use Duo\Panels\Resources\Resource;

/** Turns pages and links into the menu this visitor may see. */
final class Builder
{
    /** @var array<string, NavigationGroup> */
    private array $groups = [];

    /** @var list<NavigationItem> */
    private array $items = [];

    public function __construct(private readonly bool $collapsible = false) {}

    /** @param  list<string|NavigationGroup>  $groups In the order you want them */
    public function groups(array $groups): self
    {
        foreach ($groups as $group) {
            $group = is_string($group) ? NavigationGroup::make($group) : $group;
            $this->groups[$group->label] = $group;
        }

        return $this;
    }

    /** @param  list<NavigationItem|class-string<Page>|class-string<Resource>>  $items */
    public function items(array $items): self
    {
        $this->items = [...$this->items, ...self::expand($items)];

        return $this;
    }

    /** @param  list<NavigationItem|class-string<Page>|class-string<Resource>>  $items */
    public function group(string|NavigationGroup $group, array $items): self
    {
        $this->groups([$group]);

        foreach (self::expand($items) as $item) {
            $this->items[] = $item->group(is_string($group) ? $group : $group->label);
        }

        return $this;
    }

    /** @return list<LinkGroup> */
    public function build(): array
    {
        $items = self::sorted($this->items);
        // What isn't in a group comes first, then the groups in the order given, then the others.
        $labels = ['', ...array_map(strval(...), array_keys($this->groups))];
        $byGroup = array_fill_keys($labels, []);

        foreach ($items as $item) {
            $byGroup[$item->getGroup() ?? ''][] = $item;
        }

        $menu = array_map(self::nest(...), $byGroup);
        $menu = self::mark($menu);
        $groups = [];

        foreach ($menu as $label => $links) {
            if ($links === []) {
                continue;
            }

            $group = $this->groups[$label] ?? null;
            $groups[] = new LinkGroup(
                label: $label === '' ? null : (string) $label,
                links: $links,
                collapsible: $label !== '' && ($group?->isCollapsible() ?? $this->collapsible),
                collapsed: $group?->isCollapsed() ?? false,
            );
        }

        return $groups;
    }

    /**
     * A plain row of links, such as the bottom bar.
     *
     * @param  list<NavigationItem|class-string<Page>|class-string<Resource>>  $items
     * @return list<Link>
     */
    public static function links(array $items): array
    {
        return self::mark([array_map(fn (NavigationItem $item): Link => $item->toLink(), self::visible(self::expand($items)))])[0];
    }

    /**
     * @param  list<NavigationItem|class-string<Page>|class-string<Resource>>  $items
     * @return list<NavigationItem>
     */
    private static function expand(array $items): array
    {
        $expanded = [];

        foreach ($items as $item) {
            array_push($expanded, ...(is_string($item) ? $item::getNavigationItems() : [$item]));
        }

        return $expanded;
    }

    /**
     * @param  list<NavigationItem>  $items
     * @return list<NavigationItem>
     */
    private static function visible(array $items): array
    {
        return array_values(array_filter($items, fn (NavigationItem $item): bool => $item->isVisible()));
    }

    /**
     * @param  list<NavigationItem>  $items
     * @return list<NavigationItem>
     */
    private static function sorted(array $items): array
    {
        $items = self::visible($items);
        usort($items, fn (NavigationItem $a, NavigationItem $b): int => $a->getSort() <=> $b->getSort());

        return $items;
    }

    /**
     * Puts links below their parent. If the parent isn't there, they stand on their own.
     *
     * @param  list<NavigationItem>  $items
     * @return list<Link>
     */
    private static function nest(array $items): array
    {
        $labels = array_map(fn (NavigationItem $item): string => $item->getLabel(), $items);
        $isChild = fn (NavigationItem $item): bool => $item->getParent() !== null && $item->getParent() !== $item->getLabel() && in_array($item->getParent(), $labels, true);
        $links = [];

        foreach ($items as $item) {
            if (! $isChild($item)) {
                $children = array_filter($items, fn (NavigationItem $child): bool => $isChild($child) && $child->getParent() === $item->getLabel());
                $links[] = $item->toLink(array_values(array_map(fn (NavigationItem $child): Link => $child->toLink(), $children)));
            }
        }

        return $links;
    }

    /**
     * Marks where the visitor is. When several addresses fit, the most precise one wins, so that /admin/orders
     * isn't also marked on /admin/orders/open.
     *
     * @template K of array-key
     *
     * @param  array<K, list<Link>>  $menu
     * @return array<K, list<Link>>
     */
    private static function mark(array $menu): array
    {
        $best = 0;

        foreach ($menu as $links) {
            foreach ($links as $link) {
                foreach ([$link, ...$link->children] as $candidate) {
                    $best = max($best, $candidate->active === null ? self::fit($candidate->url) : 0);
                }
            }
        }

        $mark = fn (Link $link): bool => $link->active ?? ($best > 0 && self::fit($link->url) === $best);

        return array_map(fn (array $links): array => array_map(
            fn (Link $link): Link => $link->with($mark($link), array_map(fn (Link $child): Link => $child->with($mark($child), []), $link->children)),
            $links,
        ), $menu);
    }

    /** How precisely an address fits the current one. 0 when it doesn't. */
    private static function fit(string $url): int
    {
        $host = parse_url($url, PHP_URL_HOST);

        if ($url === '#' || ($host !== null && $host !== request()->getHost())) {
            return 0;
        }

        $path = trim((string) parse_url($url, PHP_URL_PATH), '/');
        $here = trim(request()->getBaseUrl().'/'.request()->path(), '/');

        $home = trim((string) Panel::current()?->getBasePath(), '/');

        return match (true) {
            $path === $here => strlen($path) + 2,
            // The first page of a panel isn't above the others.
            $path !== $home && $path !== '' && str_starts_with("{$here}/", "{$path}/") => strlen($path) + 1,
            default => 0,
        };
    }
}
