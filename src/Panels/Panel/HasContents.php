<?php

declare(strict_types=1);

namespace Duo\Panels\Panel;

use Duo\Panels\Discovery\Discovery;
use Duo\Panels\Discovery\Manifest;
use Duo\Panels\Pages\Page;
use Duo\Panels\Resources\Pages\ResourcePage;
use Duo\Panels\Resources\Resource;
use Duo\Widgets\Widget;
use Illuminate\Support\Str;
use Livewire\Component;

/**
 * The resources, pages and widgets of a panel: listed by hand, or found in a folder.
 *
 * @phpstan-type Contents array{resources: list<class-string<Resource>>, pages: list<class-string<Page>>, widgets: list<class-string<Widget>>, components: list<class-string<Component>>}
 */
trait HasContents
{
    /** @var list<class-string<Resource>> */
    private array $resources = [];

    /** @var list<class-string<Page>> */
    private array $pages = [];

    /** @var list<class-string<Widget>> */
    private array $widgets = [];

    /** @var list<class-string<Component>> */
    private array $components = [];

    /** @var list<array{kind: 'resources'|'pages'|'widgets'|'components', extends: class-string, name: string, in: ?string, for: ?string}> */
    private array $folders = [];

    /** @var Contents|null */
    private ?array $contents = null;

    /** @param  list<class-string<Resource>>  $resources */
    public function resources(array $resources): self
    {
        $this->resources = [...$this->resources, ...$resources];

        return $this;
    }

    /** @param  list<class-string<Page>>  $pages */
    public function pages(array $pages): self
    {
        $this->pages = [...$this->pages, ...$pages];

        return $this;
    }

    /** @param  list<class-string<Widget>>  $widgets */
    public function widgets(array $widgets): self
    {
        $this->widgets = [...$this->widgets, ...$widgets];

        return $this;
    }

    /** @param  list<class-string<Component>>  $components Livewire components that aren't in app/Livewire */
    public function livewireComponents(array $components): self
    {
        $this->components = [...$this->components, ...$components];

        return $this;
    }

    /** Finds resources in app/Duo/Admin/Resources, or in a folder of yours. */
    public function discoverResources(?string $in = null, ?string $for = null): self
    {
        return $this->discover('resources', Resource::class, 'Resources', $in, $for);
    }

    /** Finds pages in app/Duo/Admin/Pages, or in a folder of yours. Clusters may be among them. */
    public function discoverPages(?string $in = null, ?string $for = null): self
    {
        return $this->discover('pages', Page::class, 'Pages', $in, $for);
    }

    /** Finds clusters and the pages in them, in app/Duo/Admin/Clusters. */
    public function discoverClusters(?string $in = null, ?string $for = null): self
    {
        return $this->discover('pages', Page::class, 'Clusters', $in, $for);
    }

    public function discoverWidgets(?string $in = null, ?string $for = null): self
    {
        return $this->discover('widgets', Widget::class, 'Widgets', $in, $for);
    }

    public function discoverLivewireComponents(?string $in = null, ?string $for = null): self
    {
        return $this->discover('components', Component::class, 'Livewire', $in, $for);
    }

    /** @return list<class-string<Resource>> */
    public function getResources(): array
    {
        return $this->contents()['resources'];
    }

    /** @return list<class-string<Page>> */
    public function getPages(): array
    {
        return $this->contents()['pages'];
    }

    /** @return list<class-string<Widget>> */
    public function getWidgets(): array
    {
        return $this->contents()['widgets'];
    }

    /** @return list<class-string<Component>> */
    public function getLivewireComponents(): array
    {
        return $this->contents()['components'];
    }

    /** @return Contents Looks in the folders, also when there is a saved list. */
    public function findContents(): array
    {
        $found = ['resources' => $this->resources, 'pages' => $this->pages, 'widgets' => $this->widgets, 'components' => $this->components];

        $panel = Str::studly($this->id);

        foreach ($this->folders as ['kind' => $kind, 'extends' => $extends, 'name' => $name, 'in' => $in, 'for' => $for]) {
            $in ??= app_path("Duo/{$panel}/{$name}");
            $for ??= app()->getNamespace()."Duo\\{$panel}\\{$name}";
            $found[$kind] = [...$found[$kind], ...Discovery::classes($in, $for, $extends)];
        }

        // Those have their address from their resource, wherever the file is.
        $found['pages'] = array_filter($found['pages'], fn (string $page): bool => ! is_subclass_of($page, ResourcePage::class));

        /** @var Contents */
        return array_map(fn (array $classes): array => array_values(array_unique($classes)), $found);
    }

    /** @internal Whether a new file in this place becomes a resource of this panel. */
    public function findsResourcesIn(string $path): bool
    {
        $clean = fn (string $path): string => str_replace('\\', '/', $path);
        $folder = app_path('Duo/'.Str::studly($this->id).'/Resources');

        return array_any($this->folders, fn (array $entry): bool => $entry['kind'] === 'resources' && str_starts_with($clean($path), rtrim($clean($entry['in'] ?? $folder), '/').'/'));
    }

    /** @return Contents */
    private function contents(): array
    {
        if ($this->contents === null) {
            /** @var Contents|null $saved */
            $saved = app(Manifest::class)->contents($this->id);
            // A list that an older version saved doesn't have all kinds.
            $this->contents = isset($saved['resources']) ? $saved : $this->findContents();
        }

        return $this->contents;
    }

    /**
     * @param  'resources'|'pages'|'widgets'|'components'  $kind
     * @param  class-string  $extends
     */
    private function discover(string $kind, string $extends, string $name, ?string $in, ?string $for): self
    {
        $this->folders[] = compact('kind', 'extends', 'name', 'in', 'for');

        return $this;
    }
}
