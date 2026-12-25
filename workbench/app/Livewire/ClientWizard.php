<?php

declare(strict_types=1);

namespace Workbench\App\Livewire;

use Duo\Forms\Components\DatePicker;
use Duo\Forms\Components\Select;
use Duo\Forms\Components\TextInput;
use Duo\Forms\Components\ToggleButtons;
use Duo\Forms\Form;
use Duo\Forms\WithForms;
use Duo\Schemas\Components\Callout;
use Duo\Schemas\Components\Step;
use Duo\Schemas\Components\Summary;
use Duo\Schemas\Components\Wizard;
use Duo\Support\Symbol;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Workbench\App\ClientKind;
use Workbench\App\Models\Client;

/** The same client in steps, with a check at the end. */
#[Layout('workbench::components.live')]
final class ClientWizard extends Component
{
    use WithForms;

    /** @var array<string, mixed> */
    public array $data = [];

    protected function form(Form $form): Form
    {
        return $form->model(Client::class)->schema([
            Wizard::make('New client')->submitLabel('Add client')->schema([
                Step::make('Person')->description('Who comes in?')->columns(2)->schema([
                    TextInput::make('name')->required(),
                    ToggleButtons::make('kind')->options(ClientKind::class)->default(ClientKind::Person)->grouped(),
                ]),
                Step::make('Company')->visibleWhen('kind', 'company')->schema([TextInput::make('company')->required()]),
                Step::make('Care')->icon(Symbol::Stethoscope)->columns(2)->schema([
                    Select::make('doctor')->relationship()->required(), DatePicker::make('born_on')->label('Date of birth'),
                ]),
                Step::make('Check')->schema([Callout::make('Read it once more. You can still change it later.'), Summary::make()]),
            ]),
        ]);
    }

    public function save(): void
    {
        $client = $this->form->save();

        $this->redirect("/forms/client/{$client->getKey()}", navigate: true);
    }

    public function render(): View
    {
        return view('workbench::forms.wizard');
    }
}
