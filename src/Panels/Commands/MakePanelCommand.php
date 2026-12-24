<?php

declare(strict_types=1);

namespace Duo\Panels\Commands;

use Duo\Panels\Panel;
use Illuminate\Console\Command;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;

use function Laravel\Prompts\text;

final class MakePanelCommand extends Command
{
    use GeneratesFiles;

    protected $signature = 'make:duo-panel
        {id? : Such as "admin". It is also the address}
        {--force : Replace the provider if it exists}';

    protected $description = 'Make a new Duo panel';

    public function handle(): int
    {
        $id = Str::slug(Str::kebab((string) ($this->argument('id') ?? ($this->input->isInteractive() ? text('What is the panel called?', default: 'admin', required: true) : 'admin'))));

        if (preg_match('/^[a-z]/', $id) !== 1) {
            $this->components->error('The name of a panel has to start with a letter.');

            return self::FAILURE;
        }

        $class = Str::studly($id).'PanelProvider';
        $namespace = app()->getNamespace().'Providers\\Duo';

        // Checked before the file exists, because a new panel must not take over from the first one.
        $isFirst = array_diff_key(Panel::all(), [$id => true]) === [];

        if (! $this->generate('panel-provider', app_path("Providers/Duo/{$class}.php"), [
            'namespace' => $namespace,
            'class' => $class,
            'id' => $id,
            'default' => $isFirst ? "\n            ->default()" : '',
        ])) {
            return self::FAILURE;
        }

        if (! ServiceProvider::addProviderToBootstrapFile("{$namespace}\\{$class}")) {
            $this->components->warn("Add {$namespace}\\{$class}::class to your app's service providers.");
        }

        return self::SUCCESS;
    }
}
