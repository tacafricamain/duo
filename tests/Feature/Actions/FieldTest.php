<?php

declare(strict_types=1);

use Duo\Actions\Action;
use Duo\Forms\Components\Select;
use Duo\Forms\Components\TextInput;
use Duo\Forms\Form;
use Duo\Schemas\Get;
use Duo\Schemas\Set;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
use Workbench\App\Models\Client;
use Workbench\App\Models\Doctor;
use Workbench\App\Models\Tag;
use Workbench\App\Policies\DoctorPolicy;

require_once __DIR__.'/helpers.php';

uses(RefreshDatabase::class);

final class NoNewDoctors extends DoctorPolicy
{
    public function create(mixed $user): bool
    {
        return false;
    }
}

const FORM_VIEW = '<x-duo::form :for="$this->form" />';

/** @param  array<int, mixed>  $fields */
function formWith(array $fields, ?Client $client = null, bool $disabled = false): mixed
{
    return page([], FORM_VIEW, fn (Form $form) => $form->model($client ?? Client::class)->disabled($disabled)->schema($fields), $client);
}

it('puts buttons in a text field, which know its value', function () {
    $page = formWith([
        TextInput::make('name'),
        TextInput::make('code')->actions([
            Action::make('generate')->icon('refresh')->action(fn (?string $state, Get $get, Set $set) => $set('code', "{$get('name')}-{$state}")),
            Action::make('clear')->action(fn (Set $set) => $set('code', null)),
        ]),
    ]);

    // With an icon it is only that. Otherwise it is a quiet button.
    expect(buttons($page, 'generate')[0])->toContain('duo-icon-button')->toContain('aria-label="Generate"')
        ->and(buttons($page, 'clear')[0])->toContain('duo-button is-text');

    press($page->set('data.name', 'DUO')->set('data.code', '7'), 'generate')->assertSet('data.code', 'DUO-7');
    press($page, 'clear')->assertSet('data.code', null);
});

it('leaves the buttons out while a field can\'t be changed', function () {
    $fields = fn (bool $readOnly = false): array => [TextInput::make('code')->readOnly($readOnly)->actions([Action::make('generate')->icon('refresh')->action(fn (Set $set) => $set('code', 'X'))])];
    expect(buttons(formWith($fields()), 'generate'))->toHaveCount(1)
        ->and(buttons(formWith($fields(true)), 'generate'))->toBe([])
        ->and(buttons(formWith($fields(), disabled: true), 'generate'))->toBe([]);

    // Also not for someone who still has the page from before.
    $page = formWith([TextInput::make('code')->readOnly(fn ($livewire): bool => $livewire->title === 'Closed')->actions([Action::make('generate')->icon('refresh')->action(fn (Set $set) => $set('code', 'X'))])]);
    preg_match("/'(form:[^']+)'/", html_entity_decode(buttons($page, 'generate')[0], ENT_QUOTES), $path);
    $page->call('callDuoAction', $path[1])->assertSet('data.code', 'X');
    $page->set('data.code', null)->set('title', 'Closed')->call('callDuoAction', $path[1])->assertSet('data.code', null);
});

it('makes a new option in a dialog and chooses it', function () {
    $page = formWith([Select::make('doctor')->relationship()->createOption([TextInput::make('name')->required()])]);
    press($page, 'createOption');
    expect(html($page))->toContain('New doctor');

    submit($page)->assertHasErrors('duoDialogs.0.name');
    submit($page->set('duoDialogs.0.name', 'Dr Funmi'));
    $doctor = Doctor::query()->sole();
    $page->assertSet('data.doctor', $doctor->id)->assertSeeHtml('selected >Dr Funmi</option>');
    expect(dialogs($page))->toBe([])->and(said($page))->toBe(['Doctor created']);
});

it('adds a new option to those that were chosen', function () {
    $tag = Tag::query()->create(['name' => 'Old']);
    Gate::policy(Tag::class, DoctorPolicy::class);
    $seen = null;
    $page = formWith([Select::make('tags')->relationship()->multiple()->createOption([TextInput::make('name')->required()])->afterStateUpdated(function (array $state) use (&$seen): void {
        $seen = $state;
    })]);

    press($page->set('data.tags', [$tag->id]), 'createOption');
    submit($page->set('duoDialogs.0.name', 'Fresh'));
    $page->assertSet('data.tags', [$tag->id, $tag->id + 1]);
    expect($seen)->toBe([$tag->id, $tag->id + 1]);
});

it('asks the policy of the related model', function () {
    Gate::policy(Doctor::class, NoNewDoctors::class);
    $doctor = Doctor::query()->create(['name' => 'Dr Musa']);
    $page = formWith([Select::make('doctor')->relationship()->createOption([TextInput::make('name')])->editOption([TextInput::make('name')])], client('Ada', ['doctor_id' => $doctor->id]));
    expect(buttons($page, 'createOption'))->toBe([])->and(buttons($page, 'editOption'))->toHaveCount(1);
});

it('changes the option that is chosen, and shows its new name', function () {
    [$musa, $funmi] = [Doctor::query()->create(['name' => 'Dr Musa']), Doctor::query()->create(['name' => 'Dr Funmi'])];
    $page = formWith([Select::make('doctor')->relationship()->searchable()->editOption([TextInput::make('name')->required()])]);

    // Nothing is chosen, so there is nothing to change.
    expect(buttons($page, 'editOption'))->toBe([]);
    $page->set('data.doctor', $funmi->id);
    press($page, 'editOption')->assertSet('duoDialogs.0.name', 'Dr Funmi');
    submit($page->set('duoDialogs.0.name', 'Prof Funmi'))->assertSet('data.doctor', $funmi->id);
    expect(html($page))->toContain('Prof Funmi')
        ->and($funmi->refresh()->name)->toBe('Prof Funmi')->and($musa->refresh()->name)->toBe('Dr Musa');
});

it('never opens a record that this person can\'t choose', function () {
    $gone = Doctor::query()->create(['name' => 'Dr Gone', 'is_working' => false]);
    $page = formWith([Select::make('doctor')->relationship(modifyQueryUsing: fn ($query) => $query->where('is_working', true))->editOption([TextInput::make('name')])]);
    expect(buttons($page->set('data.doctor', $gone->id), 'editOption'))->toBe([])
        ->and(buttons($page->set('data.doctor', 'nonsense'), 'editOption'))->toBe([]);

    // It can, if that is what the record has.
    $page = formWith([Select::make('doctor')->relationship(modifyQueryUsing: fn ($query) => $query->where('is_working', true))->editOption([TextInput::make('name')])], client('Ada', ['doctor_id' => $gone->id]));
    expect(buttons($page, 'editOption'))->toHaveCount(1);
});

it('makes options without a relationship too', function () {
    $colours = collect(['red' => 'Red']);
    $field = fn (Closure $does): Select => Select::make('colour')->options(fn (): array => $colours->all())->createOption([TextInput::make('name')], $does);

    $page = formWith([$field(fn (Action $action) => $action->label('Add a colour')->action(function (array $data) use ($colours): string {
        $colours['blue'] = $data['name'];

        return 'blue';
    }))]);
    press($page, 'createOption');
    submit($page->set('duoDialogs.0.name', 'Blue'))->assertSet('data.colour', 'blue')->assertSeeHtml('Blue</option>');

    $page = formWith([$field(fn (Action $action) => $action->action(fn () => null))]);
    press($page, 'createOption');
    expect(fn () => submit($page))->toThrow(LogicException::class, 'has to return the new record');
});

it('needs one record to change', function () {
    formWith([Select::make('colour')->options(['red' => 'Red'])->editOption([TextInput::make('name')])]);
})->throws(Exception::class, 'needs a ->relationship() with one record');

it('shows text in a disabled form so that it can be read and copied', function () {
    $html = formWith([TextInput::make('name'), Select::make('colour')->options(['red' => 'Red'])], disabled: true)->html();
    expect($html)->toMatch('/<input[^>]* readonly/')->not->toMatch('/<input[^>]* disabled/')->toMatch('/<select[^>]* disabled/')->not->toContain('type="submit"');
});
