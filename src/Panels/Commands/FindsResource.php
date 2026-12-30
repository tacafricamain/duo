<?php

declare(strict_types=1);

namespace Duo\Panels\Commands;

use Duo\Panels\Panel;
use Duo\Panels\Resources\Resource;
use Illuminate\Support\Str;

use function Laravel\Prompts\select;

/** For commands that are about a resource that exists. */
trait FindsResource
{
    /**
     * By its whole name, by "ClientResource" or by "Client".
     *
     * @return class-string<Resource>|null
     */
    private function findResource(Panel $panel, ?string $asked): ?string
    {
        $resources = [];

        foreach ($panel->getResources() as $resource) {
            $resources[$resource] = class_basename($resource);
        }

        if ($resources === []) {
            $this->components->error('This panel has no resources yet. Make one with: php artisan make:duo-resource');

            return null;
        }

        $asked = trim(str_replace('/', '\\', $asked ?? ($this->input->isInteractive() ? (string) select('Which resource?', $resources) : '')), '\\');
        $found = array_keys(array_filter($resources, fn (string $name, string $class): bool => in_array($asked, [$class, $name, Str::replaceEnd('Resource', '', $name)], true), ARRAY_FILTER_USE_BOTH));

        if (count($found) === 1) {
            return $found[0];
        }

        $this->components->error(count($found) > 1 ? "There are several called \"{$asked}\". Write the whole name: ".implode(', ', $found).'.' : "There is no resource called \"{$asked}\" in this panel. There is: ".implode(', ', $resources).'.');

        return null;
    }
}
