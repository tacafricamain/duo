<?php

declare(strict_types=1);

namespace Duo\Panels\Navigation\Concerns;

use Duo\Panels\Navigation\NavigationItem;
use Duo\Panels\Pages\Cluster;
use Duo\Support\Symbol;

/** The place of a page or a resource in the menu. Every part of it is a static property, or a method to override. */
trait IsInMenu
{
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
}
