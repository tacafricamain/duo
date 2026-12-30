<?php

declare(strict_types=1);

namespace Duo\Panels\Commands;

use Duo\Forms\Form;
use Duo\Panels\Resources\Resource;
use Duo\Support\WritesFiles;
use Duo\Tables\Columns\Column;
use Duo\Tables\Table;
use Illuminate\Console\Command;
use Livewire\Component;
use Livewire\Livewire;

use function Laravel\Prompts\select;

final class EjectCommand extends Command
{
    use ChoosesPanel;
    use FindsResource;
    use WritesFiles;

    private const array PARTS = ['table' => 'The list', 'form' => 'The pages to add and change a record', 'view' => 'The page to look at a record'];

    protected $signature = 'duo:eject
        {resource? : Such as "ClientResource"}
        {part? : table, form or view}
        {--panel= : The id of the panel}
        {--force : Replace the file if it exists}';

    protected $description = 'Write a screen of a resource as a Blade file of your own, with your columns and fields in it';

    public function handle(): int
    {
        if (($panel = $this->panel()) === null) {
            return self::FAILURE;
        }

        $resource = $this->findResource($panel, $this->argument('resource'));
        $part = $resource === null ? null : $this->findPart($resource);

        if ($resource === null || $part === null) {
            return self::FAILURE;
        }

        $view = $resource::getOwnViewName($panel, $part);
        $values = $part === 'table' ? $this->describeTable($resource) : $this->describeForm($resource, $part);
        $path = resource_path('views/'.str_replace('.', '/', $view).'.blade.php');

        if (! $this->generate("eject-{$part}", $path, [...$values, 'label' => $resource::getLabel(), 'plural' => $resource::getPluralLabel()])) {
            return self::FAILURE;
        }

        $this->components->info('It is in use from now on. Delete the file to get Duo\'s own back.');

        return self::SUCCESS;
    }

    /**
     * @param  class-string<Resource>  $resource
     * @return 'table'|'form'|'view'|null
     */
    private function findPart(string $resource): ?string
    {
        $has = array_filter([
            'table' => $resource::hasPage('list'),
            'form' => $resource::hasPage('create') || $resource::hasPage('edit'),
            'view' => $resource::hasPage('view'),
        ]);
        $part = $this->argument('part') ?? ($this->input->isInteractive() && $has !== [] ? select('Which screen?', array_intersect_key(self::PARTS, $has)) : null);

        if (is_string($part) && isset($has[$part])) {
            /** @var 'table'|'form'|'view' */
            return $part;
        }

        $this->components->error(($part === null ? 'Say which screen. ' : (isset(self::PARTS[$part]) ? class_basename($resource)." has no page for \"{$part}\". " : "There is no screen called \"{$part}\". ")).'You can write: '.(implode(', ', array_keys($has)) ?: 'none').'.');

        return null;
    }

    // --- The list

    /**
     * @param  class-string<Resource>  $resource
     * @return array<string, string>
     */
    private function describeTable(string $resource): array
    {
        /** @var Component $page */
        $page = Livewire::new($resource::page('list'));
        $table = $resource::prepareTable(new Table($page, 'table'), null, []);
        $columns = $table->getAllColumns();
        $main = array_find($columns, fn (Column $column): bool => $column->getRole() === 'primary') ?? array_find($columns, fn (Column $column): bool => $column->isText()) ?? $columns[0] ?? null;
        $lines = [];

        foreach ($columns as $column) {
            if ($column !== $main) {
                $lines[] = '                    <x-duo::detail label="'.e($column->getLabel())."\">{{ \$row->cell('{$column->getName()}') }}</x-duo::detail>\n";
            }
        }

        return [
            'main' => $main === null ? '' : $main->getName(),
            'cells' => $lines === [] ? '' : "                <x-duo::details>\n".implode('', $lines)."                </x-duo::details>\n",
            'tabs' => $table->getTabs() === [] ? '' : <<<'BLADE'
                    <x-duo::tabs :label="$table->label()">
                        @foreach ($table->tabs() as $tab)
                            <x-duo::tab wire:key="tab-{{ $tab->name }}" wire:click="{{ $tab->click }}" :active="$tab->isOpen" :icon="$tab->icon">{{ $tab->label }} @if ($tab->badge !== null)<x-duo::badge :tone="$tab->badgeTone">{{ $tab->badge }}</x-duo::badge>@endif</x-duo::tab>
                        @endforeach
                    </x-duo::tabs>


                BLADE,
            'filterButton' => $table->getFilters() !== [] ? "        <x-duo::icon-button icon=\"filter_list\" :label=\"__('duo::tables.filters')\" :opens=\"\$table->id.'-filters'\" :badge=\"count(\$table->chips()) ?: null\" />\n" : '',
            'filterSheet' => $table->getFilters() !== [] ? <<<'BLADE'

                    <x-duo::sheet :id="$table->id.'-filters'" :title="__('duo::tables.filters')" class="is-filters">
                        {{ $table->filters() }}
                        <x-slot:actions>
                            <x-duo::button variant="text" wire:click="clearDuoFilters('{{ $table->name }}')">{{ __('duo::tables.clear_filters') }}</x-duo::button>
                            <x-duo::button closes>{{ __('duo::ui.close') }}</x-duo::button>
                        </x-slot:actions>
                    </x-duo::sheet>

                BLADE : '',
        ];
    }

    // --- The form

    /**
     * @param  class-string<Resource>  $resource
     * @param  'form'|'view'  $part
     * @return array<string, string>
     */
    private function describeForm(string $resource, string $part): array
    {
        $model = $resource::getModel();
        $form = $resource::form((new Form)->model(new $model)->operation($part === 'view' ? 'view' : 'create'));
        $fields = $form->listFields();
        $indent = $part === 'form' ? '        ' : '    ';
        $buttons = "\n        <x-slot:actions><x-duo::form-buttons :label=\"\$saveLabel\" :extra=\"\$extraButtons\" :cancel=\"\$cancelUrl\" /></x-slot:actions>\n";

        // The steps of a wizard need the HTML around them to open and close.
        if ($fields === [] || $form->hasSteps()) {
            return ['fields' => $indent.($form->hasSteps() ? '{{-- A form in steps is drawn as a whole. --}}'."\n{$indent}" : '')."{{ \$form }}\n", 'buttons' => $form->hasSteps() ? '' : $buttons];
        }

        $lines = [];

        foreach ($fields as $name => $isConditional) {
            $field = "{{ \$form->field('{$name}') }}";
            $lines[] = $indent.'        '.($isConditional ? "@if (\$form->has('{$name}')){$field}@endif" : $field)."\n";
        }

        $names = implode(', ', array_map(fn (string $name): string => "'{$name}'", array_keys($fields)));

        return [
            'fields' => "{$indent}<x-duo::card".($part === 'view' ? ' class="is-view"' : '').">\n{$indent}    <x-duo::fields :columns=\"2\">\n".implode('', $lines)
                ."{$indent}        {{-- Fields that you add to the resource later. --}}\n{$indent}        {{ \$form->except({$names}) }}\n{$indent}    </x-duo::fields>\n{$indent}</x-duo::card>\n",
            'buttons' => $buttons,
        ];
    }
}
