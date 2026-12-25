<?php

declare(strict_types=1);

namespace Duo\Forms\Commands;

use Duo\Support\WritesFiles;
use Illuminate\Console\Command;
use Illuminate\Support\Str;
use InvalidArgumentException;

use function Laravel\Prompts\text;

final class MakeFieldCommand extends Command
{
    use WritesFiles;

    protected $signature = 'make:duo-field
        {name? : Such as "StarRating"}
        {--force : Replace the files if they exist}';

    protected $description = 'Make a field of your own for Duo forms: a class and a view';

    public function handle(): int
    {
        $name = (string) ($this->argument('name') ?? text('What is the field called?', placeholder: 'StarRating', required: true));

        try {
            $class = "Duo\\Fields\\{$this->className($name)}";
        } catch (InvalidArgumentException $wrong) {
            $this->components->error($wrong->getMessage());

            return self::FAILURE;
        }

        $view = implode('.', array_map(Str::kebab(...), explode('\\', $class)));

        $done = $this->generate('field', app_path(str_replace('\\', '/', $class).'.php'), [
            'namespace' => $this->laravel->getNamespace().Str::beforeLast($class, '\\'),
            'class' => class_basename($class),
            'view' => $view,
        ]) && $this->generate('field.blade', resource_path('views/'.str_replace('.', '/', $view).'.blade.php'), []);

        return $done ? self::SUCCESS : self::FAILURE;
    }
}
