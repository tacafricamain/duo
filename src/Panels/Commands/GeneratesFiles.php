<?php

declare(strict_types=1);

namespace Duo\Panels\Commands;

use Duo\Panels\Discovery\Manifest;
use Duo\Panels\Pages\Cluster;
use Duo\Panels\Panel;
use Duo\Support\WritesFiles;
use Illuminate\Support\Str;
use InvalidArgumentException;

/** For the make: commands of a panel. */
trait GeneratesFiles
{
    use WritesFiles;

    /**
     * Where a class of this kind belongs in the panel, and its view.
     *
     * @param  string|null  $taken  A class that the new file uses as well
     * @return array{path: string, namespace: string, class: string, view: string, viewPath: string}|null
     */
    private function place(Panel $panel, string $folder, string $name, ?string $taken = null): ?array
    {
        try {
            $class = $this->className($name);

            if ($taken !== null && class_basename($class) === class_basename($taken)) {
                throw new InvalidArgumentException('It can\'t have the name of its cluster. Choose another name.');
            }
        } catch (InvalidArgumentException $wrong) {
            $this->components->error($wrong->getMessage());

            return null;
        }

        $full = 'Duo\\'.Str::studly($panel->getId())."\\{$folder}\\{$class}";
        $view = implode('.', array_map(Str::kebab(...), explode('\\', "duo\\{$panel->getId()}\\{$folder}\\{$class}")));

        return [
            'path' => app_path(str_replace('\\', '/', $full).'.php'),
            'namespace' => app()->getNamespace().Str::beforeLast($full, '\\'),
            'class' => class_basename($full),
            'view' => $view,
            'viewPath' => resource_path('views/'.str_replace('.', '/', $view).'.blade.php'),
        ];
    }

    /** A saved list from duo:optimize doesn't have the new class. */
    private function forgetSavedList(): void
    {
        if (app(Manifest::class)->exists()) {
            $this->components->warn('Run "php artisan duo:optimize-clear", because a saved list of pages is in use.');
        }
    }

    /** @return list<string> Clusters by their class name without the namespace */
    private function clusters(Panel $panel): array
    {
        return array_values(array_filter($panel->getPages(), fn (string $page): bool => is_subclass_of($page, Cluster::class)));
    }
}
