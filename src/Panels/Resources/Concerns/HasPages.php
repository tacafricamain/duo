<?php

declare(strict_types=1);

namespace Duo\Panels\Resources\Concerns;

use Duo\Panels\Navigation\NavigationItem;
use Duo\Panels\Pages\SubNavigationPosition;
use Duo\Panels\Panel;
use Duo\Panels\Resources\Pages\CreateRecord;
use Duo\Panels\Resources\Pages\EditRecord;
use Duo\Panels\Resources\Pages\EditSingleRecord;
use Duo\Panels\Resources\Pages\ListRecords;
use Duo\Panels\Resources\Pages\ResourcePage;
use Duo\Panels\Resources\Resource;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;
use Livewire\Livewire;
use LogicException;

/** The pages of a resource, and their addresses. */
trait HasPages
{
    /**
     * Its pages, by name. These are classes that work for any resource. Add ViewRecord to have a page to look at a record,
     * or put a class of your own in the place of one:
     *
     *     return [...parent::getPages(), 'edit' => Pages\EditClient::class];
     *
     * @return array<string, class-string<ResourcePage>>
     */
    public static function getPages(): array
    {
        return ['list' => ListRecords::class, 'create' => CreateRecord::class, 'edit' => EditRecord::class];
    }

    public static function hasPage(string $page): bool
    {
        return isset(static::getPages()[$page]);
    }

    /** Whether it is about the only record there is, such as the details of the company. */
    protected static function isSingle(): bool
    {
        $pages = static::getPages();

        return is_a((string) reset($pages), EditSingleRecord::class, true);
    }

    /** @return class-string<ResourcePage> */
    private static function getPageClass(string $page): string
    {
        $pages = static::getPages();

        return $pages[$page] ?? throw new LogicException('Duo: '.static::class." has no page \"{$page}\". It has: ".implode(', ', array_keys($pages)).'.');
    }

    /** The name that Livewire knows a page by, for tests: `Livewire::test(ClientResource::page('edit'), ['record' => $client])`. */
    public static function page(string $page): string
    {
        self::getPageClass($page);

        return str_replace('\\', '.', static::class).".{$page}";
    }

    /**
     * The resource and the page that a name of page() is about.
     *
     * @internal
     *
     * @return array{class-string<Resource>, string}|null
     */
    public static function fromPageName(string $name): ?array
    {
        $class = str_replace('.', '\\', Str::beforeLast($name, '.'));

        return is_subclass_of($class, Resource::class) ? [$class, Str::afterLast($name, '.')] : null;
    }

    // --- Address

    public static function getSlug(): string
    {
        $model = class_basename(static::getModel());

        return trim((string) static::setting('slug', Str::kebab(static::isSingle() ? $model : Str::pluralStudly($model))), '/');
    }

    /** With the slug of its cluster in front, or the address of the record it belongs to: "clients/{client}/visits". */
    final public static function getPath(): string
    {
        $parent = static::getParent();
        $cluster = static::getCluster();

        return trim(match (true) {
            $parent !== null => $parent::getPath().'/{'.static::getParentParameter().'}/',
            $cluster !== null => $cluster::getSlug().'/',
            default => '',
        }.static::getSlug(), '/');
    }

    /** @internal */
    final public static function getPathOf(string $page): string
    {
        return trim(static::getPath().'/'.self::getPageClass($page)::getSlug(), '/');
    }

    /** Without the part of the panel in front: "resources.clients.edit". */
    final public static function getRouteName(string $page): string
    {
        $path = trim((string) preg_replace('#/+#', '/', (string) preg_replace('/\{[^}]*\}/', '', static::getPath())), '/');

        return 'resources.'.str_replace('/', '.', $path).".{$page}";
    }

    /**
     * The address of one of its pages. Without a name: of the first one, which is the list.
     *
     * @param  array<string, mixed>  $parameters  ['record' => $client], and more for the address
     */
    public static function getUrl(?string $page = null, array $parameters = [], bool $absolute = true, string|Panel|null $panel = null): string
    {
        $page ??= (string) array_key_first(static::getPages());
        self::getPageClass($page);
        $panel = is_string($panel) ? Panel::get($panel) : $panel ?? self::ownPanel();

        return $panel->route(static::getRouteName($page), $parameters, $absolute);
    }

    /** The current panel if this resource is in it, or else one that has it. */
    private static function ownPanel(): Panel
    {
        foreach (array_filter([Panel::current(), ...Panel::all()]) as $panel) {
            if (in_array(static::class, $panel->getResources(), true)) {
                return $panel;
            }
        }

        return Panel::get();
    }

    /**
     * Makes the pages known to Livewire, which has to find them again for every later request.
     *
     * @internal
     */
    public static function registerPages(): void
    {
        foreach (static::getPages() as $name => $page) {
            preg_match('/^[A-Za-z][\w-]*$/', $name) === 1 || throw new LogicException('Duo: "'.$name.'" can\'t be the name of a page of '.static::class.'. Use letters, digits, _ and -.');
            Livewire::component(static::page($name), $page);
        }
    }

    /** Override this to add middleware, or a rule for a parameter. */
    public static function routes(Panel $panel, string $page): void
    {
        Route::livewire(static::getPathOf($page), static::page($page))->name(static::getRouteName($page));
    }

    // --- As a part of another resource

    /** @return class-string<Resource>|null The resource whose records have these, such as the clients that have visits */
    public static function getParent(): ?string
    {
        return static::setting('parent');
    }

    /** The relationship of the parent that has these: "visits". */
    public static function getRelationship(): string
    {
        return (string) static::setting('relationship', Str::camel(Str::pluralStudly(class_basename(static::getModel()))));
    }

    /** What the parent is called in the address: "client" in clients/{client}/visits. */
    final public static function getParentParameter(): string
    {
        $parent = static::getParent();

        return $parent === null ? '' : Str::snake(class_basename($parent::getModel()));
    }

    /**
     * What is beside every page about one record: names of pages, resources that are a part of this one, and links.
     *
     * @return list<string|class-string<Resource>|NavigationItem>
     */
    public static function getRecordPages(): array
    {
        return [];
    }

    /** Where the links of getRecordPages() are. Null leaves it to the panel. */
    public static function getSubNavigationPosition(): ?SubNavigationPosition
    {
        return static::setting('subNavigationPosition');
    }

    /** Whether the pages about one record have buttons for the one before it and the one after it in the list. */
    public static function browsesRecords(): bool
    {
        return (bool) static::setting('browsesRecords', false);
    }

    /** Whether this user may open a page. */
    public static function canOpen(string $page, ?Model $record = null): bool
    {
        return static::hasPage($page) && static::isOpen() && self::getPageClass($page)::isOpenTo(static::class, $record);
    }
}
