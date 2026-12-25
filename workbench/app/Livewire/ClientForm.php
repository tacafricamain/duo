<?php

declare(strict_types=1);

namespace Workbench\App\Livewire;

use Duo\Forms\Components\Checkbox;
use Duo\Forms\Components\CheckboxList;
use Duo\Forms\Components\DatePicker;
use Duo\Forms\Components\DateTimePicker;
use Duo\Forms\Components\Radio;
use Duo\Forms\Components\Select;
use Duo\Forms\Components\Textarea;
use Duo\Forms\Components\TextInput;
use Duo\Forms\Components\Toggle;
use Duo\Forms\Components\ToggleButtons;
use Duo\Forms\Form;
use Duo\Forms\WithForms;
use Duo\Schemas\Components\Fieldset;
use Duo\Schemas\Components\Group;
use Duo\Schemas\Components\Section;
use Duo\Schemas\Components\Tab;
use Duo\Schemas\Components\Tabs;
use Duo\Schemas\Components\Text;
use Duo\Schemas\Get;
use Duo\Schemas\Set;
use Duo\Support\Symbol;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Workbench\App\ClientKind;
use Workbench\App\Models\Client;

/** A long form with tabs, conditions and every kind of relationship, in a plain Livewire component without a panel. */
#[Layout('workbench::components.live')]
final class ClientForm extends Component
{
    use WithForms;

    public Client $client;

    /** @var array<string, mixed> */
    public array $data = [];

    public function mount(?Client $client = null): void
    {
        $this->client = $client ?? new Client;
    }

    protected function form(Form $form): Form
    {
        return $form
            ->model($this->client)
            ->warnsAboutUnsavedChanges()
            ->schema([
                Tabs::make('Client')->persistInUrl()->schema([
                    Tab::make('Person')->icon(Symbol::Person)->columns(2)->schema([
                        ToggleButtons::make('kind')->options(ClientKind::class)->default(ClientKind::Person)->required()->columnSpanFull(),
                        TextInput::make('name')->required()->maxLength(80)->live()->afterStateUpdated(
                            fn (?string $state, Set $set) => $set('settings.nickname', strtok((string) $state, ' ') ?: null)),
                        TextInput::make('settings.nickname'),
                        TextInput::make('company')->visibleWhen('kind', 'company')->requiredWhen('kind', 'company')->hint('As it is on the invoice'),
                        DatePicker::make('born_on')->label('Date of birth')->maxDate('today')->visibleWhen('kind', 'person'),
                        CheckboxList::make('languages')->options(['en' => 'English', 'yo' => 'Yoruba', 'ig' => 'Igbo', 'ha' => 'Hausa', 'pcm' => 'Pidgin', 'fr' => 'French'])
                            ->optionColumns(3)->searchable()->selectAll()->columnSpanFull(),
                        Text::make(fn (Get $get): string => 'We will call them '.($get('settings.nickname') ?? $get('name') ?? 'by their name').'.')->tone('muted')->columnSpanFull(),
                    ]),
                    Tab::make('Contact')->icon(Symbol::Mail)->columns(2)->schema([
                        TextInput::make('email')->email()->unique()->live(onBlur: true, validate: true),
                        TextInput::make('phone')->tel()->mask('9999 999 9999', strip: ' ')->placeholder('0803 555 0100'),
                        Section::make('Address')->icon(Symbol::Home)->relationship('address')->collapsible()->columns(2)->schema([
                            TextInput::make('street'), TextInput::make('city')->required(),
                        ]),
                        Radio::make('wants_mail')->label('Can we send them news?')->yesNo(),
                    ]),
                    Tab::make('Care')->icon(Symbol::Stethoscope)->columns(2)->schema([
                        Select::make('doctor')->relationship('doctor', 'name', fn (Builder $query) => $query->where('is_working', true))->searchable(),
                        DateTimePicker::make('visits_at')->label('First visit')->timezone('Africa/Lagos')->disabledWhen('doctor', ''),
                        CheckboxList::make('programs')->relationship()->pivotData(['added_by' => 'the form']),
                        Select::make('tags')->relationship()->multiple()->searchable()->preload(),
                        Fieldset::make('Money')->columns(2)->schema([
                            TextInput::make('balance')->numeric()->prefix('₦')->minValue(0),
                            Checkbox::make('settings.pays_late')->label('Pays later'),
                        ]),
                    ]),
                    Tab::make('Notes')->icon(Symbol::EditNote)->schema([
                        Textarea::make('notes')->maxLength(200)->characterCount(),
                        Group::make()->relationship('warning', fn (array $state): bool => filled($state['text'] ?? null))->schema([
                            TextInput::make('text')->label('Warning')->hint('Everyone who opens this client sees it first.'),
                        ]),
                        Toggle::make('is_active')->label('Active')->default(true)->atEnd(),
                    ]),
                ]),
            ]);
    }

    public function save(): void
    {
        // The same object: a new client has been saved to the database by now.
        $this->form->save();
        $this->dispatch('duo-snackbar', message: "Saved {$this->client->name}", tone: 'success');
    }

    public function render(): View
    {
        return view('workbench::forms.client');
    }
}
