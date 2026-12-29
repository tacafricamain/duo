<?php

declare(strict_types=1);

use Duo\Actions\Action;
use Duo\Actions\ActionGroup;
use Duo\Forms\Components\Select;
use Duo\Forms\Components\TextInput;
use Duo\Forms\Form;
use Duo\Schemas\Components\Section;
use Duo\Schemas\Components\Step;
use Duo\Schemas\Components\Text;
use Duo\Schemas\Components\Wizard;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\HtmlString;
use Illuminate\Validation\ValidationException;
use Workbench\App\Models\Client;

require_once __DIR__.'/../Forms/helpers.php';
require_once __DIR__.'/helpers.php';

uses(RefreshDatabase::class);

/** A client, in whose dialog a doctor is chosen, in whose dialog a field of work is. */
function three(): array
{
    return [Action::make('client')->schema([
        TextInput::make('name')->required(),
        Section::make('Doctor')->schema([TextInput::make('doctor')])->end(Action::make('addDoctor')->schema([
            TextInput::make('title')->required(),
            TextInput::make('field'),
        ])->dialogActions([
            Action::make('addField')->schema([TextInput::make('word')->required()->minLength(3)])->action(function (array $data, Action $parent, $set) {
                $set('field', $data['word']);
            }),
        ])->action(fn (array $data, $set) => $set('doctor', "{$data['title']}, {$data['field']}"))),
    ])->action(fn (array $data, TestPage $livewire) => $livewire->title = json_encode($data))];
}

// --- What it looks like

it('is shown with its fields, a text, a view and more buttons', function () {
    $page = press(page([Action::make('note')->dialogTitle('Write a note')->dialogText('Short is fine.')->dialogContent(new HtmlString('<b>Bold</b>'))->schema([TextInput::make('text')])
        ->submitLabel('Keep it')->cancelLabel('Never mind')->extraSubmit('draft', 'As a draft')->dialogActions([Action::make('help')->url('/help')])
        ->dialogSize('lg')->action(fn () => null)]), 'note');
    $html = html($page);

    expect($html)->toContain('aria-label="Write a note"')->toContain('is-lg')->toContain('Short is fine.')->toContain('<b>Bold</b>')->toContain('wire:model="duoDialogs.0.text"')
        ->toContain('Keep it')->toContain('Never mind')->toContain('As a draft')->toContain('href="/help"')
        ->toContain('wire:submit="submitDuoDialog(')->toContain('wire:close="closeDuoDialog(')->toContain('data-duo-shown')
        ->not->toContain('data-duo-dismissible')->not->toContain('alertdialog');
});

it('escapes text that isn\'t HTML', function () {
    expect(html(press(page([Action::make('note')->dialogContent(fn () => '<i>x</i>')]), 'note')))->toContain('&lt;i&gt;x&lt;/i&gt;');
});

it('can open at the side, or only show something', function () {
    $html = html(press(page([Action::make('info')->sheet('start')->schema([Text::make('Hello')])->submitLabel(false)]), 'info'));

    expect($html)->toContain('duo-sheet is-start')->toContain('Hello')->toContain(__('duo::ui.close'))->not->toContain('type="submit"')->not->toContain('wire:submit');
});

it('leaves saving to a wizard', function () {
    $page = press(page([Action::make('steps')->schema([Wizard::make('Steps')->schema([
        Step::make('One')->schema([TextInput::make('a')->required()]),
        Step::make('Two')->schema([TextInput::make('b')]),
    ])])->action(fn (array $data, $livewire) => $livewire->title = json_encode($data))]), 'steps');

    expect(substr_count(html($page), 'type="submit"'))->toBe(1)
        ->and(html($page))->toContain('wire:submit="submitDuoDialog(');

    submit($page->set('duoDialogs.0', ['a' => '1', 'b' => '2']))->assertSee('{"a":"1","b":"2"}');
});

it('starts with the values of the record, of the field or of your own', function () {
    $ada = client('Ada', ['notes' => 'Hi']);
    $fields = [TextInput::make('name')->default('Nobody'), TextInput::make('reason')->default('Because')];

    expect(press(page([Action::make('a')->record($ada)->schema($fields)]), 'a')->get('duoDialogs.0'))->toBe(['name' => 'Ada', 'reason' => 'Because'])
        ->and(press(page([Action::make('a')->schema($fields)]), 'a')->get('duoDialogs.0'))->toBe(['name' => 'Nobody', 'reason' => 'Because'])
        ->and(press(page([Action::make('a')->schema($fields)->fillUsing(fn () => ['name' => 'Own'])]), 'a')->get('duoDialogs.0'))->toBe(['name' => 'Own', 'reason' => 'Because'])
        ->and(press(page([Action::make('a')->schema($fields)->fillUsing(['name' => 'Own'])->beforeFill(fn (array $data) => [...$data, 'reason' => 'Hook'])]), 'a')->get('duoDialogs.0'))->toBe(['name' => 'Own', 'reason' => 'Hook']);
});

it('doesn\'t change what the browser made up', function () {
    $page = press(page([Action::make('a')->schema([TextInput::make('fixed')->default('x')->disabled(), TextInput::make('free')])->action(fn (array $data, $livewire) => $livewire->title = json_encode($data))]), 'a');
    $page->set('duoDialogs.0', ['fixed' => 'y', 'free' => 'z', 'more' => '!']);

    expect($page->get('duoDialogs.0'))->toBe(['fixed' => 'x', 'free' => 'z']);
    submit($page)->assertSee('{"free":"z"}');
});

// --- On top of each other

it('keeps the values and the errors of three dialogs apart', function () {
    $page = press(page(three()), 'client')->set('duoDialogs.0.name', 'Ada');
    press($page, 'addDoctor')->set('duoDialogs.1.title', 'Dr Bello');
    press($page, 'addField');

    expect(dialogs($page))->toHaveCount(3)
        ->and($page->get('duoDialogs'))->toBe([['name' => 'Ada', 'doctor' => null], ['title' => 'Dr Bello', 'field' => null], ['word' => null]]);

    submit($page)->assertHasErrors('duoDialogs.2.word')->assertHasNoErrors(['duoDialogs.1.title', 'duoDialogs.0.name']);
    expect(dialogs($page))->toHaveCount(3)->and($page->effects)->not->toHaveKey('html');

    submit($page->set('duoDialogs.2.word', 'Heart'));
    expect(dialogs($page))->toHaveCount(2)->and($page->get('duoDialogs'))->toBe([['name' => 'Ada', 'doctor' => null], ['title' => 'Dr Bello', 'field' => 'Heart']]);

    submit($page);
    expect($page->get('duoDialogs'))->toBe([['name' => 'Ada', 'doctor' => 'Dr Bello, Heart']]);

    submit($page)->assertSee('{"name":"Ada","doctor":"Dr Bello, Heart"}');
    expect(dialogs($page))->toBe([])->and($page->get('duoDialogs'))->toBe([]);
});

it('closes the dialogs on top of the one that is closed', function () {
    $page = press(press(press(page(three()), 'client'), 'addDoctor'), 'addField');
    $page = submit($page)->assertHasErrors('duoDialogs.2.word');
    [$first, $second] = dialogs($page);
    $page->call('closeDuoDialog', $second)->assertHasNoErrors();

    expect(dialogs($page))->toBe([$first])->and($page->effects)->not->toHaveKey('html')->and(html($page))->toContain("closeDuoDialog(&#039;{$first}&#039;)")->not->toContain($second);
});

it('opens and saves once if someone clicks twice', function () {
    $times = new ArrayObject;
    $page = page([Action::make('ask')->requiresConfirmation()->action(fn () => $times->append(1)), Action::make('other')->requiresConfirmation()->action(fn () => null)]);
    $two = fn (string $method, mixed ...$parameters) => array_fill(0, 2, ['method' => $method, 'params' => $parameters, 'path' => '', 'metadata' => []]);

    $page->update(calls: $two('callDuoAction', 'ask'));
    expect(dialogs($page))->toHaveCount(1);

    // Something that is below the dialog can't be pressed either.
    $page->call('callDuoAction', 'other');
    expect(dialogs($page))->toHaveCount(1);

    $id = dialogs($page)[0];
    $page->update(calls: $two('submitDuoDialog', $id));
    $page->call('submitDuoDialog', $id)->call('closeDuoDialog', $id);
    expect($times)->toHaveCount(1)->and(dialogs($page))->toBe([]);
});

it('knows the action whose dialog it is in', function () {
    $page = press(page([Action::make('outer')->schema([TextInput::make('x')->default('from outer')])->dialogActions([
        ActionGroup::make([Action::make('inner')->action(fn (Action $parent, $get, $livewire) => $livewire->title = $parent->getName().$parent->getArguments()['a'].$get('x'))]),
    ])->visible(fn (array $arguments) => $arguments !== [])], '{{ $this->getAction("outer")->with(["a" => 1]) }}'), 'outer');

    press($page, 'inner')->assertSee('outer1from outer');
    expect(dialogs($page))->toHaveCount(1);
});

it('can close the dialogs below it as well', function () {
    $page = press(page([Action::make('outer')->schema([TextInput::make('x')])->dialogActions([Action::make('inner')->requiresConfirmation()->closesParents()->action(fn () => null)])]), 'outer');

    submit(press($page, 'inner'));
    expect(dialogs($page))->toBe([]);
});

it('closes a dialog that this person may not have any more', function () {
    $page = page(fn (TestPage $page) => [Action::make('ask')->visible(fn () => $page->title !== 'Hide')->requiresConfirmation()->action(fn () => $page->title = 'Done')]);
    press($page, 'ask');
    submit($page->set('title', 'Hide'))->assertDontSee('Done');

    expect(dialogs($page))->toBe([]);
});

it('closes the dialog of a record that someone else deleted', function () {
    $ada = client('Ada');
    $page = press(page([Action::make('ask')->model(Client::class)->requiresConfirmation()->action(fn (Client $record) => $record->delete())], '{{ $this->getAction("ask")->for(Workbench\App\Models\Client::first() ?? new Workbench\App\Models\Client) }}'), 'ask', 1);
    $ada->forceDelete();
    submit($page);

    expect(dialogs($page))->toBe([])->and(said($page))->toBe([__('duo::actions.gone')]);
});

// --- Only what changed

it('sends only the parts that changed after typing in a live field of a dialog', function () {
    $page = press(page([Action::make('a')->schema([
        Select::make('kind')->options(['x' => 'X', 'y' => 'Y'])->live(),
        TextInput::make('why')->visible(fn ($get) => $get('kind') === 'y'),
        TextInput::make('other'),
    ])], '{{ $this->form }}', fn (Form $form) => $form->schema([TextInput::make('outside')->live()])), 'a');

    type($page, ['duoDialogs.0.kind' => 'y']);
    expect(sent($page))->toHaveCount(1)->and(html($page))->toContain('duoDialogs.0.why')->not->toContain('duoDialogs.0.other');

    type($page, ['duoDialogs.0.kind' => 'x']);
    expect(sent($page))->toBe(['']);

    type($page, ['data.outside' => 'x']);
    expect(sent($page))->toBe([]);
});

it('draws the dialog again if its title depends on a field', function () {
    $page = press(page([Action::make('a')->dialogTitle(fn ($action) => 'Hello '.($action->getSchema()?->getValues()['name'] ?? ''))->schema([TextInput::make('name')->live()])]), 'a');

    type($page, ['duoDialogs.0.name' => 'Ada']);
    expect(html($page))->toContain('Hello Ada')->toContain('<dialog')->and($page->effects)->not->toHaveKey('html');
});

it('also shows what changed in the form of the page', function () {
    $page = page([Action::make('a')->requiresConfirmation()], '{{ $this->form }}', fn (Form $form) => $form->schema([
        TextInput::make('kind')->live(),
        TextInput::make('why')->visible(fn ($get) => $get('kind') === 'y'),
    ]));
    $page->update(calls: [['method' => 'callDuoAction', 'params' => ['a'], 'path' => '', 'metadata' => []]], updates: ['data.kind' => 'y']);

    expect(html($page))->toContain('data.why')->toContain('<dialog')->and($page->effects)->not->toHaveKey('html');
});

it('works in a form that Duo has nothing to remember of', function () {
    $page = page([Action::make('a')->requiresConfirmation()], '{{ $this->form }}', fn (Form $form) => $form->schema([TextInput::make('name')]));
    $page->update(calls: [['method' => 'callDuoAction', 'params' => ['a'], 'path' => '', 'metadata' => []]], updates: ['data.name' => 'Ada']);

    expect($page->effects)->not->toHaveKey('html')->and(dialogs($page))->toHaveCount(1);
});

it('opens a dialog from a button in an island', function () {
    $page = page([Action::make('a')->requiresConfirmation()], '@island{{ $this->rename }}@endisland');
    $page->update(calls: [['method' => 'callDuoAction', 'params' => ['a'], 'path' => '', 'metadata' => []]]);

    expect(html($page))->toContain('<dialog');
});

// --- From one step to the next

it('runs the steps in order', function () {
    $log = new ArrayObject;
    $action = Action::make('a')->schema([TextInput::make('name')->default('ada')])->action(function (array $data) use ($log) {
        $log[] = "action {$data['name']}";

        return 'result';
    })->successMessage(fn (string $result, array $data) => "{$result} {$data['name']}");

    foreach (['beforeFill', 'afterFill', 'beforeValidate', 'before', 'after'] as $moment) {
        $action->{$moment}(fn () => $log->append($moment));
    }

    $action->afterValidate(function (array $data) use ($log): array {
        $log[] = 'afterValidate';

        return ['name' => strtoupper($data['name'])];
    });

    $page = submit(press(page([$action]), 'a'));
    expect($log->getArrayCopy())->toBe(['beforeFill', 'afterFill', 'beforeValidate', 'afterValidate', 'before', 'action ADA', 'after'])
        ->and(said($page))->toBe(['result ADA']);
});

it('stops, and takes back what was saved', function (string $how, bool $closes, array $says) {
    $page = submit(press(page([Action::make('a')->requiresConfirmation()->before(fn () => client('Made before'))->action(fn (Action $action) => match ($how) {
        'halt' => $action->halt(),
        'cancel' => $action->cancel(),
        'fail' => $action->fail('No more room'),
    })->successMessage('Done')]), 'a'));

    expect(dialogs($page))->toHaveCount($closes ? 0 : 1)->and(said($page))->toBe($says)->and(Client::query()->count())->toBe(0);
})->with([['halt', false, []], ['cancel', true, []], ['fail', false, ['No more room']]]);

it('can stop before it opens, and before anything is checked', function () {
    $page = press(page([Action::make('a')->requiresConfirmation()->beforeFill(fn (Action $action) => $action->fail('Closed today'))]), 'a');
    expect(dialogs($page))->toBe([])->and(said($page))->toBe(['Closed today']);

    $page = submit(press(page([Action::make('a')->schema([TextInput::make('x')->required()])->beforeValidate(fn (Action $action) => $action->cancel())]), 'a'));
    expect(dialogs($page))->toBe([])->and($page->errors()->all())->toBe([]);
});

it('keeps what was saved without a transaction', function () {
    submit(press(page([Action::make('a')->requiresConfirmation()->withoutTransaction()->action(function (Action $action) {
        client('Stays');
        $action->halt();
    })]), 'a'));

    expect(Client::query()->count())->toBe(1);
});

it('shows errors that the action finds itself', function () {
    $page = submit(press(page([Action::make('a')->schema([TextInput::make('email')])->action(fn () => throw ValidationException::withMessages(['email' => 'Taken.', 'other' => 'Something else.']))]), 'a'));

    $page->assertHasErrors(['duoDialogs.0.email']);
    expect(dialogs($page))->toHaveCount(1)->and(said($page))->toBe(['Something else.'])->and($page->html())->toContain('Taken.');
});

it('says which button was pressed, and refuses one that doesn\'t exist', function () {
    $make = fn () => press(page([Action::make('a')->schema([TextInput::make('x')])->extraSubmit('draft', 'Draft')->action(fn (?string $button, $livewire) => $livewire->title = $button ?? 'normal')]), 'a');

    submit($make())->assertSee('normal');
    submit($make(), 'draft')->assertSee('draft');
    expect(dialogs(submit($make(), 'made-up')))->toHaveCount(1);
});

it('does nothing for a dialog without a button', function () {
    $times = new ArrayObject;
    submit(press(page([Action::make('a')->schema([TextInput::make('x')])->submitLabel(false)->action(fn () => $times->append(1))]), 'a'));

    expect($times)->toHaveCount(0);
});

it('makes a record the one it is about', function () {
    $page = submit(press(page([Action::make('a')->schema([TextInput::make('name')])->action(fn (array $data) => client($data['name']))
        ->after(fn (Client $record) => $record->forceFill(['notes' => 'after'])->save())->successRedirect(fn (Client $record) => "/clients/{$record->getKey()}")->successMessage('Saved')]), 'a')->set('duoDialogs.0.name', 'Ada'));
    $ada = Client::query()->sole();

    $page->assertRedirect("/clients/{$ada->getKey()}");
    // The message waits for the next page.
    expect($ada->notes)->toBe('after')->and(said($page))->toBe([])->and(session('duo.snackbars'))->toBe([['message' => 'Saved', 'tone' => 'success']]);
});

it('downloads a file', function () {
    page([Action::make('a')->action(fn () => response()->streamDownload(fn () => print 'Hello', 'hello.txt'))])->call('callDuoAction', 'a')->assertFileDownloaded('hello.txt', 'Hello');
    submit(press(page([Action::make('a')->requiresConfirmation()->action(fn () => response()->streamDownload(fn () => print 'Hello', 'hello.txt'))]), 'a'))->assertFileDownloaded('hello.txt', 'Hello');
});

it('saves in the database of the record', function () {
    $levels = new ArrayObject;
    press(page([Action::make('a')->action(fn () => $levels->append(DB::transactionLevel())), Action::make('b')->withoutTransaction()->action(fn () => $levels->append(DB::transactionLevel()))]), 'a');
    press(page([Action::make('b')->withoutTransaction()->action(fn () => $levels->append(DB::transactionLevel()))]), 'b');

    expect($levels[0] - $levels[1])->toBe(1);
});
