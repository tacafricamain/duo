<?php

declare(strict_types=1);

namespace Duo\Panels\Resources\Pages;

use Duo\Actions\Action;
use Duo\Actions\ActionGroup;
use Duo\Actions\Finder;
use Duo\Actions\Stop;
use Duo\Panels\Navigation\NavigationItem;
use Duo\Panels\Pages\Page;
use Duo\Panels\Pages\SubNavigationPosition;
use Duo\Panels\Panel;
use Duo\Panels\Resources\Resource;
use Duo\Support\Symbol;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;
use Livewire\Attributes\Locked;
use LogicException;

/**
 * A page of a resource. Extend it for one that isn't about one record, and RecordPage for one that is, and add yours to
 * getPages() of the resource.
 *
 * The same class can be a page of many resources. Which one it is for is in the name that Livewire knows it by, and the
 * browser can't change that.
 */
abstract class ResourcePage extends Page
{
    /** @var array<string, string> The keys of the records that it belongs to, by their name in the address. The outermost comes first */
    #[Locked]
    public array $duoParentKeys = [];

    /** The record it belongs to, if the resource is a part of another: the client whose visits these are. */
    protected ?Model $parent = null;

    // --- Its resource

    /** @return class-string<Resource> */
    protected function getResource(): string
    {
        return Resource::fromPageName($this->getName())[0] ?? self::findResource();
    }

    /** What the page is called in getPages() of the resource. */
    protected function getPageName(): string
    {
        return Resource::fromPageName($this->getName())[1] ?? (string) array_search(static::class, self::findResource()::getPages(), true);
    }

    /**
     * The resource that has this class among its pages.
     *
     * @return class-string<Resource>
     */
    private static function findResource(): string
    {
        $found = [];

        foreach (Panel::all() as $panel) {
            foreach ($panel->getResources() as $resource) {
                in_array(static::class, $resource::getPages(), true) && $found[$resource] = true;
            }
        }

        return match (count($found)) {
            1 => array_key_first($found),
            0 => throw new LogicException('Duo: no resource has '.static::class.' among its getPages().'),
            default => throw new LogicException('Duo: '.static::class.' is a page of '.implode(' and ', array_keys($found)).", so it doesn't know which one you mean. Ask the resource: ".class_basename((string) array_key_first($found))."::getUrl('list')."),
        };
    }

    /** Lets a signature and what is remembered be about this page, and not about every page of this class. */
    protected function getDuoName(): string
    {
        return $this->getName();
    }

    // --- Address and permission

    /** What comes after the address of the resource. */
    public static function getSlug(): string
    {
        return trim((string) static::setting('slug', Str::kebab(class_basename(static::class))), '/');
    }

    /** @param  array<string, mixed>  $parameters  ['record' => $client], for a page about one */
    public static function getUrl(array $parameters = [], bool $absolute = true, string|Panel|null $panel = null): string
    {
        $resource = self::findResource();

        return $resource::getUrl((string) array_search(static::class, $resource::getPages(), true), $parameters, $absolute, $panel);
    }

    /** What the policy has to allow. */
    public static function getAbility(): string
    {
        return (string) static::setting('ability', 'viewAny');
    }

    /**
     * Whether this user may open it, besides what canAccess() says.
     *
     * @param  class-string<Resource>  $resource
     */
    public static function isOpenTo(string $resource, ?Model $record): bool
    {
        return static::canAccess() && $resource::can(static::getAbility(), $record);
    }

    protected function authorizePage(): void
    {
        abort_unless($this->getResource()::isOpen(), 403);
        $this->parent = $this->findParent();
        abort_unless($this->isOpenNow(), 403);
    }

    protected function isOpenNow(): bool
    {
        return static::isOpenTo($this->getResource(), null);
    }

    /**
     * Takes what is in the address. This comes before anything else, so your own mount() can use the record.
     * Not public, because the browser can call what is.
     *
     * @internal
     *
     * @param  array<string, mixed>  $given
     * @return list<string> What it took
     */
    protected function takeAddress(array $given): array
    {
        $taken = [];

        foreach ($this->getParentResources() as $name => $resource) {
            $this->duoParentKeys[$name] = self::toKey($given[$name] ?? null) ?? abort(404);
            $taken[] = $name;
        }

        return $taken;
    }

    protected static function toKey(mixed $value): ?string
    {
        $key = $value instanceof Model ? $value->getRouteKey() : $value;

        return is_scalar($key) ? (string) $key : null;
    }

    /** @return array<string, class-string<Resource>> The resources whose records it belongs to, by their name in the address. The outermost comes first */
    private function getParentResources(): array
    {
        $parents = [];

        for ($resource = $this->getResource(); ($parent = $resource::getParent()) !== null; $resource = $parent) {
            $parents = [$resource::getParentParameter() => $parent, ...$parents];
        }

        return $parents;
    }

    private function findParent(): ?Model
    {
        $parent = null;

        foreach ($this->getParentResources() as $name => $resource) {
            $parent = $resource::findRecord($this->duoParentKeys[$name] ?? '', $parent) ?? abort(404);
            abort_unless($resource::can('view', $parent), 403);
        }

        return $parent;
    }

    // --- Links

    /**
     * The address of another page of the same resource.
     *
     * @param  array<string, mixed>  $parameters
     */
    protected function getUrlTo(string $page, array $parameters = []): string
    {
        return $this->getResource()::getUrl($page, [...$this->duoParentKeys, ...$parameters]);
    }

    /** The list, or null if there is none or if this user may not see it. */
    protected function getListUrl(): ?string
    {
        return $this->getResource()::canOpen('list') ? $this->getUrlTo('list') : null;
    }

    // --- Actions

    protected function prepareAction(Action|ActionGroup $action): void
    {
        foreach (Finder::flatten([$action]) as $one) {
            $this->getResource()::prepareAction($one, $this->parent, $this->duoParentKeys);
        }
    }

    /** Stops what the page is doing. Nothing is saved. Say why yourself, or use fail(). */
    protected function halt(): never
    {
        throw new Stop;
    }

    /** Stops what the page is doing and says why. Nothing is saved. */
    protected function fail(string $message): never
    {
        throw new Stop($message);
    }

    // --- What is on it

    protected function getTitle(): string
    {
        return (string) static::setting('title', static::getNavigationLabel());
    }

    /** @return array<string, string|null> */
    protected function getBreadcrumbs(): array
    {
        return [...$this->getBreadcrumbsBefore(), $this->getBreadcrumb() => null];
    }

    /** The last of the breadcrumbs: this page. */
    protected function getBreadcrumb(): string
    {
        return $this->getHeading();
    }

    /** @return array<string, string|null> */
    protected function getBreadcrumbsBefore(): array
    {
        $resource = $this->getResource();
        $cluster = $resource::getCluster();
        $crumbs = $cluster === null ? [] : [$cluster::getNavigationLabel() => $cluster::getUrl()];
        $keys = [];
        $parent = null;

        foreach ($this->getParentResources() as $name => $above) {
            $record = $parent = $above::findRecord($this->duoParentKeys[$name], $parent) ?? abort(404);
            $crumbs[Str::ucfirst($above::getPluralLabel())] = $above::canOpen('list') ? $above::getUrl('list', $keys) : null;
            $page = array_find(['view', 'edit'], fn (string $page): bool => $above::canOpen($page, $record));
            $crumbs[$above::getRecordTitle($record)] = $page === null ? null : $above::getUrl($page, [...$keys, 'record' => $record]);
            $keys[$name] = $this->duoParentKeys[$name];
        }

        return $this->getPageName() === 'list' || ! $resource::hasPage('list') ? $crumbs : [...$crumbs, Str::ucfirst($resource::getPluralLabel()) => $this->getListUrl()];
    }

    /** @return list<NavigationItem|class-string<Page>|class-string<Resource>> */
    protected function getSubNavigation(): array
    {
        // Beside the visits of a client are the other pages about that client.
        $parents = $this->getParentResources();
        $parent = array_pop($parents);

        if ($parent !== null && $this->parent !== null) {
            $items = self::linkRecordPages($parent, $this->parent, array_slice($this->duoParentKeys, 0, -1, true));

            if ($items !== []) {
                return $items;
            }
        }

        $cluster = $this->getResource()::getCluster();

        return $cluster === null ? [] : $cluster::getPages();
    }

    /**
     * @param  class-string<Resource>  $resource
     * @param  array<string, string>  $parents
     * @return list<NavigationItem>
     */
    protected static function linkRecordPages(string $resource, Model $record, array $parents): array
    {
        return array_map(fn (string|NavigationItem $page): NavigationItem => match (true) {
            $page instanceof NavigationItem => $page,
            is_subclass_of($page, Resource::class) => NavigationItem::make($page::getNavigationLabel(...))->icon($page::getNavigationIcon())
                ->url(fn (): string => $page::getUrl(null, [...$parents, $page::getParentParameter() => $record]))
                ->visible(fn (): bool => $page::canOpen((string) array_key_first($page::getPages()))),
            default => NavigationItem::make(($class = $resource::getPages()[$page] ?? throw new LogicException("Duo: {$resource}::getRecordPages() has \"{$page}\", which isn't one of its pages, a resource or a NavigationItem."))::getNavigationLabel(...))->icon($class::getNavigationIcon())
                ->url(fn (): string => $resource::getUrl($page, [...$parents, 'record' => $record]))
                ->visible(fn (): bool => $resource::canOpen($page, $record)),
        }, $resource::getRecordPages());
    }

    protected function getSubNavigationPosition(): SubNavigationPosition
    {
        $resource = $this->getResource();
        $cluster = $resource::getCluster();

        return static::setting('subNavigationPosition') ?? $resource::getSubNavigationPosition() ?? ($cluster === null ? null : $cluster::setting('subNavigationPosition')) ?? Panel::get()->getSubNavigationPosition();
    }

    public static function getNavigationIcon(): Symbol|string
    {
        return static::setting('icon', Symbol::Description);
    }

    /** Links to a page of a resource are those of the resource. */
    public static function getNavigationItems(): array
    {
        return self::findResource()::getNavigationItems();
    }

    /** @return list<class-string> */
    protected function getHookNames(): array
    {
        return [static::class, $this->getResource()];
    }
}
