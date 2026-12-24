<?php

declare(strict_types=1);

namespace Duo\Panels\Commands;

use Duo\Panels\Discovery\Manifest;
use Duo\Panels\Pages\Cluster;
use Duo\Panels\Panel;
use Illuminate\Support\Str;
use InvalidArgumentException;
use PhpToken;

/** Writes the files of the make: commands. */
trait GeneratesFiles
{
    /**
     * Writes a new file from a template. Yours in stubs/duo win over Duo's own.
     *
     * @param  array<string, string>  $values
     */
    private function generate(string $stub, string $path, array $values): bool
    {
        if (is_file($path) && ! $this->option('force')) {
            $this->components->error($this->short($path).' exists already. Add --force to replace it.');

            return false;
        }

        $own = base_path("stubs/duo/{$stub}.stub");
        $text = (string) file_get_contents(is_file($own) ? $own : dirname(__DIR__, 3)."/stubs/{$stub}.stub");

        foreach ($values as $name => $value) {
            $text = str_replace("{{ {$name} }}", $value, $text);
        }

        if (! is_dir(dirname($path))) {
            mkdir(dirname($path), 0755, true);
        }

        file_put_contents($path, $text);
        $this->components->info($this->short($path).' created.');

        return true;
    }

    private function short(string $path): string
    {
        return str_replace('\\', '/', Str::after($path, base_path().DIRECTORY_SEPARATOR));
    }

    /**
     * "Shop/open orders" becomes "Shop\OpenOrders".
     *
     * @throws InvalidArgumentException
     */
    private function className(string $name): string
    {
        $parts = [];

        foreach (array_filter(preg_split('#[/\\\\]+#', $name) ?: []) as $part) {
            $parts[] = $part = (string) preg_replace('/[^A-Za-z0-9_]/', '', Str::studly(Str::ascii($part)));

            // PHP keeps words such as "List" for itself, and the last four are in use in the new file.
            if (preg_match('/^[A-Za-z_]/', $part) !== 1 || PhpToken::tokenize("<?php {$part}")[1]->id !== T_STRING
                || in_array(strtolower($part), ['int', 'float', 'bool', 'string', 'true', 'false', 'null', 'void', 'iterable', 'object', 'mixed', 'never', 'self', 'parent', 'page', 'cluster', 'widget', 'symbol'], true)) {
                throw new InvalidArgumentException("\"{$part}\" can't be the name of a class here. Choose another name.");
            }
        }

        return $parts === [] ? throw new InvalidArgumentException('This needs a name.') : implode('\\', $parts);
    }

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
