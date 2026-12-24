<?php

declare(strict_types=1);

namespace Duo\Panels\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Str;

use function Laravel\Prompts\text;

final class MakeClusterCommand extends Command
{
    use ChoosesPanel;
    use GeneratesFiles;

    protected $signature = 'make:duo-cluster
        {name? : Such as "Settings"}
        {--panel= : The id of the panel}
        {--force : Replace the file if it exists}';

    protected $description = 'Make a cluster for a Duo panel: pages that belong together';

    public function handle(): int
    {
        if (($panel = $this->panel()) === null) {
            return self::FAILURE;
        }

        $name = (string) ($this->argument('name') ?? text('What is the cluster called?', placeholder: 'Settings', required: true));
        $place = $this->place($panel, 'Pages', $name);

        if ($place === null) {
            return self::FAILURE;
        }
        $done = $this->generate('cluster', $place['path'], [...$place, 'title' => Str::ucfirst(Str::lower(Str::headline($place['class'])))]);

        $this->forgetSavedList();

        return $done ? self::SUCCESS : self::FAILURE;
    }
}
