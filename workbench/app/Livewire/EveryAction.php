<?php

declare(strict_types=1);

namespace Workbench\App\Livewire;

use Duo\Actions\Action;
use Duo\Actions\ActionGroup;
use Duo\Actions\Components\Actions;
use Duo\Actions\WithActions;
use Duo\Forms\Components\Select;
use Duo\Forms\Components\TextInput;
use Duo\Forms\Components\Toggle;
use Duo\Forms\Form;
use Duo\Forms\WithForms;
use Duo\Notifications\Notification;
use Duo\Schemas\Components\Section;
use Duo\Schemas\Components\Step;
use Duo\Schemas\Components\Wizard;
use Duo\Schemas\Set;
use Duo\Support\Symbol;
use Illuminate\Contracts\View\View;
use Illuminate\Support\HtmlString;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Url;
use Livewire\Component;

/** Every way a button can look and every kind of dialog. */
#[Layout('workbench::components.live')]
final class EveryAction extends Component
{
    use WithActions;
    use WithForms;

    /** @var array<string, mixed> */
    public array $data = [];

    public int $clicks = 0;

    #[Url]
    public bool $isMuted = false;

    public string $last = 'nothing yet';

    /** @var array<string, list<Action|ActionGroup>> Those of each part of the page */
    protected array $rows = [];

    /** @return array<array-key, Action|ActionGroup|null|false> */
    protected function getActions(): array
    {
        $this->rows = [
            'top' => [$this->say('refresh', 'Refresh')->icon(Symbol::Refresh)->button('outlined')->shortcut('mod+k')],
            'looks' => $this->looks(),
            'groups' => $this->groups(),
            'dialogs' => $this->dialogs(),
            'messages' => $this->messages(),
        ];

        return array_merge(...array_values($this->rows));
    }

    private function say(string $name, string $label): Action
    {
        return Action::make($name)->label($label)->action(function () use ($label): void {
            $this->clicks++;
            $this->last = $label;
        });
    }

    /** @return list<Action|ActionGroup> */
    private function looks(): array
    {
        return [
            $this->say('filled', 'Filled'),
            $this->say('tonal', 'Tonal')->button('tonal')->icon(Symbol::Star),
            $this->say('outlined', 'Outlined')->button('outlined')->badge(3),
            $this->say('text', 'Text')->button('text'),
            $this->say('danger', 'Danger')->danger(),
            $this->say('soft_danger', 'Outlined danger')->button('outlined')->danger(),
            $this->say('icon', 'Icon button')->icon(Symbol::Print)->iconButton(),
            $this->say('counted', 'With a number')->icon(Symbol::Mail)->iconButton()->badge('12'),
            $this->say('link', 'Link')->link(),
            $this->say('chip', 'Chip')->icon(Symbol::Flag)->chip(),
            Action::make('mute')->label('Mute')->icon(Symbol::Notifications)->button('outlined')->pressed(fn (): bool => $this->isMuted)->optimistic()->action(fn () => $this->isMuted = ! $this->isMuted),
            $this->say('refused', 'Not for you')->button('outlined')->authorize(false)->explainRefusal(),
            $this->say('disabled', 'Disabled')->disabled(),
            Action::make('website')->label('Laravel')->url('https://laravel.com', newTab: true)->link()->icon(Symbol::OpenInNew),
        ];
    }

    /** @return list<Action|ActionGroup> */
    private function groups(): array
    {
        return [
            ActionGroup::make([
                $this->say('print', 'Print')->icon(Symbol::Print)->shortcut('p'),
                $this->say('share', 'Share')->icon(Symbol::Share)->badge('New', 'primary'),
                $this->say('remove', 'Remove')->icon(Symbol::Delete)->danger()->requiresConfirmation(),
            ]),
            ActionGroup::make([$this->say('excel', 'Excel'), $this->say('pdf', 'PDF')])->label('Export')->button('tonal'),
            ActionGroup::make([$this->say('day', 'Day')->button('outlined'), $this->say('week', 'Week')->button('outlined'), $this->say('month', 'Month')->button('outlined')])->label('Period')->joined(),
        ];
    }

    /** @return list<Action> */
    private function dialogs(): array
    {
        return array_map(fn (Action $action): Action => $action->button('outlined'), [
            $this->say('confirm', 'Ask first')->requiresConfirmation(),
            $this->say('fields', 'With fields')->schema([TextInput::make('name')->required(), Toggle::make('is_urgent')]),
            $this->say('steps', 'In steps')->schema([
                Wizard::make('Booking')->schema([
                    Step::make('Who')->schema([TextInput::make('name')->required()]),
                    Step::make('When')->schema([Select::make('day')->options(['mon' => 'Monday', 'tue' => 'Tuesday'])->required()]),
                ]),
            ]),
            $this->say('sheet', 'At the side')->sheet()->schema([TextInput::make('name')]),
            $this->say('bottom', 'From below')->sheet('bottom')->schema([TextInput::make('name')]),
            $this->say('full', 'Full screen')->dialogSize('full')->schema([TextInput::make('name')]),
            $this->say('reads', 'Only to read')->dialogContent(new HtmlString('<p>Anything you like, such as a view of your own.</p>'))->submitLabel(false)->cancelLabel('Close'),
            $this->say('first', 'Three deep')->dialogTitle('The first')->submitLabel('Save the first')->schema([TextInput::make('name')->required()])->dialogActions([
                $this->say('second', 'Open the second')->dialogTitle('The second')->submitLabel('Save the second')->schema([TextInput::make('name')->required()])->dialogActions([
                    $this->say('third', 'Open the third')->dialogTitle('The third')->submitLabel('Save the third')->schema([TextInput::make('name')->required()]),
                ]),
            ]),
        ]);
    }

    /** @return list<Action> */
    private function messages(): array
    {
        return array_map(fn (Action $action): Action => $action->button('outlined'), [
            Action::make('saved')->action(fn () => Notification::make('Saved')->success()->send()),
            Action::make('warned')->label('Warning')->action(fn () => Notification::make('Almost full')->text('There is room for 3 more clients.')->warning()->stays()->send()),
            Action::make('two')->label('With two buttons')->action(fn () => Notification::make('Booking moved')->actions([
                Action::make('see')->url('/gallery/overlays'),
                Action::make('tell')->label('Tell them')->dispatch('told', ['who' => 'Ngozi']),
            ])->send()),
            Action::make('later')->label('After a redirect')->action(function (): void {
                Notification::make('You came back')->success()->send();
                $this->redirect('/actions/every');
            }),
            Action::make('broken')->action(fn () => abort(500)),
        ]);
    }

    protected function form(Form $form): Form
    {
        return $form->schema([
            Section::make('In a form')->description('Buttons in a field, at the end of a section and in a row.')
                ->end($this->say('help', 'Help')->icon(Symbol::Help))
                ->schema([
                    TextInput::make('code')->actions([
                        Action::make('generate')->icon(Symbol::Refresh)->action(fn (Set $set) => $set('code', 'DUO-1234')),
                    ]),
                    Select::make('colour')->options(['red' => 'Red', 'blue' => 'Blue'])->actions([Action::make('blue')->label('Take blue')->icon(Symbol::Palette)->action(fn (Set $set) => $set('colour', 'blue'))]),
                    Actions::make([$this->say('one', 'One'), $this->say('other', 'The other')])->align('end'),
                ]),
        ]);
    }

    public function render(): View
    {
        $this->drawActions();

        return view('workbench::actions.every', ['rows' => $this->rows]);
    }
}
