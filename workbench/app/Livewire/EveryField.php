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
use Duo\Forms\Components\TimePicker;
use Duo\Forms\Components\Toggle;
use Duo\Forms\Components\ToggleButtons;
use Duo\Forms\Form;
use Duo\Forms\WithForms;
use Duo\Schemas\Components\Callout;
use Duo\Schemas\Components\EmptyState;
use Duo\Schemas\Components\Fieldset;
use Duo\Schemas\Components\Flex;
use Duo\Schemas\Components\FusedGroup;
use Duo\Schemas\Components\Grid;
use Duo\Schemas\Components\Icon;
use Duo\Schemas\Components\Section;
use Duo\Schemas\Components\Text;
use Duo\Schemas\Components\UnorderedList;
use Duo\Support\Symbol;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Workbench\App\ClientKind;

/** Every field and every layout, in every state. */
#[Layout('workbench::components.live')]
final class EveryField extends Component
{
    use WithForms;

    /** @var array<string, mixed> */
    public array $data = [];

    protected function form(Form $form): Form
    {
        $clinics = ['la' => 'Lagos', 'ab' => 'Abuja', 'ph' => 'Port Harcourt'];

        return $form->schema([
            Section::make('Text')->description('One line, several lines, and numbers.')->columns(2)->schema([
                TextInput::make('title')->label('Subject')->required()->maxLength(40)->characterCount()->hint('Shown in the list.'),
                TextInput::make('search')->icon(Symbol::Search)->placeholder('Name or phone number')->datalist(['Ngozi', 'Tunde', 'Amara']),
                TextInput::make('amount')->numeric()->prefix('₦')->suffix('a month')->default(12500),
                TextInput::make('phone')->tel()->mask('9999 999 9999'),
                TextInput::make('link')->label('Link to share')->default('https://example.com/invite/7')->readOnly()->copyable(),
                TextInput::make('password')->password(),
                TextInput::make('off')->label('Can\'t be changed')->default('Closed')->disabled(),
                TextInput::make('website')->url()->prefix('https://'),
                Textarea::make('about')->rows(3)->maxLength(120)->characterCount()->columnSpanFull(),
            ]),
            Section::make('Choices')->icon(Symbol::CheckCircle)->columns(2)->collapsible()->schema([
                Select::make('clinic')->options($clinics)->default('la'),
                Select::make('clinics')->label('More clinics')->options($clinics)->multiple()->searchable()->default(['ab']),
                Radio::make('kind')->options(ClientKind::class)->default('person')->required(),
                CheckboxList::make('days')->options(['mon' => 'Monday', 'tue' => 'Tuesday', 'wed' => 'Wednesday', 'thu' => 'Thursday'])->descriptions(['wed' => 'Until 20:00'])
                    ->optionColumns(2)->disableOptionWhen(fn (string $value): bool => $value === 'thu')->selectAll(),
                ToggleButtons::make('state')->options(['open' => 'Open', 'waiting' => 'Waiting', 'closed' => 'Closed'])->tones(['open' => 'success', 'waiting' => 'warning', 'closed' => 'error'])
                    ->icons(['waiting' => Symbol::Schedule])->default('open'),
                ToggleButtons::make('size')->options(['s' => 'Small', 'm' => 'Medium', 'l' => 'Large'])->grouped()->default('m'),
                Checkbox::make('agrees')->label('They signed the form')->hint('A copy is enough.'),
                Toggle::make('reminds')->label('Send reminders')->default(true),
            ]),
            Section::make('Dates')->columns(3)->schema([
                DatePicker::make('day')->minDate('2026-03-02')->maxDate('2026-04-30')->disabledDates(['2026-03-17', '2026-03-18'])->default('2026-03-14'),
                TimePicker::make('time')->minutesStep(15)->default('09:30'),
                DateTimePicker::make('moment')->default('2026-03-14 09:30'),
            ]),
            Section::make('Layouts')->schema([
                FusedGroup::make('Price')->columns(2)->schema([
                    Select::make('currency')->options(['ngn' => 'NGN', 'eur' => 'EUR'])->default('ngn'),
                    TextInput::make('price')->numeric(),
                ]),
                Fieldset::make('Address')->columns(['default' => 1, 'sm' => 3])->schema([
                    TextInput::make('street')->columnSpan(['default' => 1, 'sm' => 2]), TextInput::make('number'),
                    TextInput::make('city')->columnStart(['default' => 1, 'sm' => 2])->columnSpan(['default' => 1, 'sm' => 2]),
                ]),
                Flex::make()->align('center')->schema([
                    Icon::make(Symbol::Info)->tone('primary'),
                    Text::make('This text takes the room that is left.')->grow(),
                    Toggle::make('flexible')->label('On'),
                ]),
                Callout::make('Prices change on 1 April.')->title('Good to know')->tone('warning'),
                Grid::make(2)->schema([
                    UnorderedList::make(['One thing', 'Another thing']),
                    EmptyState::make('No visits yet')->description('They appear here once there are some.'),
                ]),
            ]),
        ]);
    }

    public function save(): void
    {
        $this->form->validate();
        $this->form->markAsSaved();
        $this->dispatch('duo-snackbar', message: 'Everything is right', tone: 'success');
    }

    public function render(): View
    {
        return view('workbench::forms.fields');
    }
}
