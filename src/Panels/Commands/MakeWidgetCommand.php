<?php

declare(strict_types=1);

namespace Duo\Panels\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Str;

use function Laravel\Prompts\text;

final class MakeWidgetCommand extends Command
{
    use ChoosesPanel;
    use GeneratesFiles;

    protected $signature = 'make:duo-widget
        {name? : Such as "OpenOrders"}
        {--panel= : The id of the panel}
        {--force : Replace the files if they exist}';

    protected $description = 'Make a widget for the dashboard of a Duo panel: a class and a view';

    public function handle(): int
    {
        if (($panel = $this->panel()) === null) {
            return self::FAILURE;
        }

        $name = (string) ($this->argument('name') ?? text('What is the widget called?', placeholder: 'OpenOrders', required: true));
        $place = $this->place($panel, 'Widgets', $name);

        if ($place === null) {
            return self::FAILURE;
        }
        $values = [...$place, 'title' => Str::ucfirst(Str::lower(Str::headline($place['class'])))];
        $done = $this->generate('widget', $place['path'], $values) && $this->generate('widget.blade', $place['viewPath'], $values);

        $this->forgetSavedList();

        return $done ? self::SUCCESS : self::FAILURE;
    }
}
