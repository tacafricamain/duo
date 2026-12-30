<?php

declare(strict_types=1);

namespace Duo\Forms\Commands;

use Duo\Forms\Components\TextInput;
use Duo\Forms\Form;
use Duo\Support\Models\FindsModel;
use Duo\Support\WritesFiles;
use Illuminate\Console\Command;
use Illuminate\Support\Str;
use InvalidArgumentException;

use function Laravel\Prompts\text;

final class MakeFormCommand extends Command
{
    use FindsModel;
    use WritesFiles;

    protected $signature = 'make:duo-form
        {name? : Such as "Client"}
        {--model= : The model it is about, if the name doesn\'t say so}
        {--generate : Write fields for what is in the database}
        {--force : Replace the file if it exists}';

    protected $description = 'Make a class that describes a Duo form, to use on more than one page';

    public function handle(): int
    {
        $name = (string) ($this->argument('name') ?? text('What is the form about?', placeholder: 'Client', required: true));

        try {
            $class = 'Duo\\Forms\\'.$this->className(Str::replaceEnd('Form', '', trim($name))).'Form';
            $guess = $this->option('generate') ? new Guess($this->describeModel($this->findModel(Str::singular(Str::beforeLast(class_basename($class), 'Form'))))) : null;
        } catch (InvalidArgumentException $wrong) {
            $this->components->error($wrong->getMessage());

            return self::FAILURE;
        }

        $done = $this->generate('form', app_path(str_replace('\\', '/', $class).'.php'), [
            'namespace' => $this->laravel->getNamespace().Str::beforeLast($class, '\\'),
            'class' => class_basename($class),
            'imports' => $this->imports([Form::class, ...$guess?->getImports() ?? [TextInput::class]]),
            'fields' => implode("\n                ", $guess?->getFields() ?: ["TextInput::make('name')->required(),"]),
        ]);

        return $done ? self::SUCCESS : self::FAILURE;
    }
}
