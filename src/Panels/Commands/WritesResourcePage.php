<?php

declare(strict_types=1);

namespace Duo\Panels\Commands;

use Duo\Panels\Panel;
use Duo\Panels\Resources\Pages\CreateRecord;
use Duo\Panels\Resources\Pages\EditRecord;
use Duo\Panels\Resources\Pages\EditSingleRecord;
use Duo\Panels\Resources\Pages\ListRecords;
use Duo\Panels\Resources\Pages\ManageRecords;
use Duo\Panels\Resources\Pages\RecordPage;
use Duo\Panels\Resources\Pages\ResourcePage;
use Duo\Panels\Resources\Pages\ViewRecord;
use Duo\Panels\Resources\Resource;
use Illuminate\Support\Str;

/** make:duo-page --resource=ClientResource: a page of a resource, in the place of one of Duo's or beside them. */
trait WritesResourcePage
{
    use FindsResource;

    /** What each kind extends. Those with a view of their own come last. */
    private const array KINDS = [
        'list' => ListRecords::class,
        'create' => CreateRecord::class,
        'view' => ViewRecord::class,
        'edit' => EditRecord::class,
        'record' => RecordPage::class,
        'other' => ResourcePage::class,
    ];

    private function writeResourcePage(Panel $panel, string $name): bool
    {
        $resource = $this->findResource($panel, (string) $this->option('resource'));

        if ($resource === null) {
            return false;
        }

        // "EditClient" says it already.
        $kind = $this->option('type') ?? array_find(['list', 'create', 'view', 'edit'], fn (string $kind): bool => Str::startsWith(Str::studly($name), Str::studly($kind))) ?? 'record';

        if (! isset(self::KINDS[$kind])) {
            $this->components->error("There is no kind of page called \"{$kind}\". There is: ".implode(', ', array_keys(self::KINDS)).'.');

            return false;
        }

        $base = $this->findBase($resource, $kind);
        $place = $this->place($panel, 'Resources', class_basename($resource)."/Pages/{$name}", $base);

        if ($place === null) {
            return false;
        }

        $hasView = $base === RecordPage::class || $base === ResourcePage::class;
        $done = $this->generate('resource-page', $place['path'], [
            ...$place,
            'imports' => $this->imports([$base]),
            'base' => class_basename($base),
            'body' => $this->describeBody($kind, $place),
        ]) && (! $hasView || $this->generate('resource-page.blade', $place['viewPath'], ['file' => $this->short($place['viewPath'])]));

        if ($done) {
            $page = $hasView ? Str::kebab($place['class']) : $kind;
            // Pages that the resource wrote down itself would be lost.
            $hasPages = (new \ReflectionMethod($resource, 'getPages'))->getDeclaringClass()->getName() !== Resource::class;
            $line = $this->describePage($resource, $page, $place);
            $this->components->info('To use it, add this to '.($hasPages ? 'getPages() of ' : '').class_basename($resource).':');
            // Not as a part of the message, which puts everything in one line.
            $this->line($hasPages ? "        {$line},\n" : "    public static function getPages(): array\n    {\n        return [...parent::getPages(), {$line}];\n    }\n");
        }

        return $done;
    }

    /**
     * What the page of the resource extends now, so that a list with dialogs stays one.
     *
     * @param  class-string<Resource>  $resource
     * @return class-string<ResourcePage>
     */
    private function findBase(string $resource, string $kind): string
    {
        $now = $resource::getPages()[$kind] ?? null;

        return in_array($now, [ManageRecords::class, EditSingleRecord::class], true) ? $now : self::KINDS[$kind];
    }

    /** @param  array{path: string, namespace: string, class: string, view: string, viewPath: string}  $place */
    private function describeBody(string $kind, array $place): string
    {
        $view = "    protected static string \$view = '{$place['view']}';\n\n    // What the policy has to allow.\n";

        return match ($kind) {
            'create', 'edit' => "    /** @param  array<string, mixed>  \$data */\n    protected function beforeSave(array \$data): void\n    {\n        // \$this->fail('Say why, and nothing is saved.');\n    }",
            'list', 'view' => "    protected function getActions(): array\n    {\n        return parent::getActions();\n    }",
            'record' => $view."    protected static string \$ability = 'view';\n\n    protected function getViewData(): array\n    {\n        return []; // What the view gets. The record is \$this->record.\n    }",
            default => $view."    protected static string \$ability = 'viewAny';\n\n    protected function getViewData(): array\n    {\n        return []; // What the view gets.\n    }",
        };
    }

    /**
     * The page as it has to be in getPages(), ready to copy.
     *
     * @param  class-string<Resource>  $resource
     * @param  array{path: string, namespace: string, class: string, view: string, viewPath: string}  $place
     */
    private function describePage(string $resource, string $page, array $place): string
    {
        // In the folder that is named after the resource it can be written short.
        $isNear = $place['namespace'] === "{$resource}\\Pages";

        return "'{$page}' => ".($isNear ? class_basename($resource)."\\Pages\\{$place['class']}" : "\\{$place['namespace']}\\{$place['class']}").'::class';
    }
}
