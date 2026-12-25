<?php

declare(strict_types=1);

namespace Duo\Forms;

use Duo\Schemas\Concerns\InteractsWithSchemas;

/**
 * For a Livewire component with a form:
 *
 *     use WithForms;
 *
 *     public array $data = [];
 *
 *     protected function form(Form $form): Form
 *     {
 *         return $form->model(Client::class)->schema([TextInput::make('name')->required()]);
 *     }
 *
 * After that, {{ $this->form }} draws it and $this->form->save() saves it.
 *
 * @property-read Form $form
 */
trait WithForms
{
    use InteractsWithSchemas;
}
