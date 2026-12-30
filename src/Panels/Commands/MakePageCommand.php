<?php

declare(strict_types=1);

namespace Duo\Panels\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Str;

use function Laravel\Prompts\text;

final class MakePageCommand extends Command
{
    use ChoosesPanel;
    use GeneratesFiles;
    use WritesResourcePage;

    protected $signature = 'make:duo-page
        {name? : Such as "Reports"}
        {--panel= : The id of the panel}
        {--cluster= : The cluster it belongs to, such as "Settings"}
        {--resource= : The resource it is a page of, such as "ClientResource"}
        {--type= : For a page of a resource: list, create, view, edit, record or other. Without it, the name decides}
        {--force : Replace the files if they exist}';

    protected $description = 'Make a page for a Duo panel: a class and a view';

    public function handle(): int
    {
        if (($panel = $this->panel()) === null) {
            return self::FAILURE;
        }

        $name = (string) ($this->argument('name') ?? text('What is the page called?', placeholder: 'Reports', required: true));

        if ($this->option('resource') !== null) {
            return $this->writeResourcePage($panel, $name) ? self::SUCCESS : self::FAILURE;
        }

        $cluster = $this->option('cluster');
        $clusterClass = null;

        if ($cluster !== null) {
            $clusterClass = array_values(array_filter($this->clusters($panel), fn (string $class): bool => class_basename($class) === Str::studly($cluster) || $class === $cluster))[0] ?? null;

            if ($clusterClass === null) {
                $this->components->error("There is no cluster called \"{$cluster}\" in this panel. Make it with: php artisan make:duo-cluster {$cluster}");

                return self::FAILURE;
            }
        }

        $place = $this->place($panel, 'Pages', ($clusterClass === null ? '' : class_basename($clusterClass).'/').$name, $clusterClass);

        if ($place === null) {
            return self::FAILURE;
        }

        $done = $this->generate('page', $place['path'], [
            ...$place,
            'imports' => $clusterClass === null ? '' : "use {$clusterClass};\n",
            'title' => Str::ucfirst(Str::lower(Str::headline($place['class']))),
            'cluster' => $clusterClass === null ? '' : "\n    protected static string \$cluster = ".class_basename($clusterClass)."::class;\n",
        ]) && $this->generate('page.blade', $place['viewPath'], ['file' => $this->short($place['viewPath'])]);

        $this->forgetSavedList();

        return $done ? self::SUCCESS : self::FAILURE;
    }
}
