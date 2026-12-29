<?php

declare(strict_types=1);

use Duo\Actions\Action;
use Duo\Actions\ActionGroup;
use Duo\Actions\WithActions;
use Duo\Forms\Form;
use Duo\Forms\WithForms;
use Livewire\Component;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;
use Workbench\App\Models\Client;

/** A Livewire component with a form and some actions, which a test describes. */
class TestPage extends Component
{
    use WithActions;
    use WithForms;

    /** @var array<string, mixed> */
    public array $data = [];

    public ?Client $client = null;

    public string $title = 'Page';

    /** @var Closure(TestPage): array<array-key, Action|ActionGroup|null|false> */
    public static Closure $describe;

    /** @var Closure(Form, TestPage): Form|null */
    public static ?Closure $form = null;

    /** More of the view, as Blade. */
    public static string $blade = '';

    protected function getActions(): array
    {
        return (self::$describe)($this);
    }

    protected function form(Form $form): Form
    {
        return self::$form === null ? $form->schema([]) : (self::$form)($form, $this);
    }

    /** An action as most people will write it. */
    protected function rename(Action $action): Action
    {
        return $action->action(fn () => $this->title = 'Renamed');
    }

    public function render(): string
    {
        return '<div><h1>{{ $title }}</h1><div>{{ $this->list() }}</div>'.self::$blade.'</div>';
    }

    public function list(): mixed
    {
        return $this->drawActions();
    }

    public function own(): void
    {
        $this->title = 'Own method';
    }
}

/**
 * @param  Closure(TestPage): array<array-key, Action|ActionGroup|null|false>|array<array-key, Action|ActionGroup|null|false>  $actions
 * @param  Closure(Form, TestPage): Form|null  $form
 */
function page(Closure|array $actions, string $blade = '', ?Closure $form = null, ?Client $client = null): Testable
{
    TestPage::$describe = is_array($actions) ? fn (): array => $actions : $actions;
    TestPage::$blade = $blade;
    TestPage::$form = $form;

    return Livewire::test(TestPage::class, ['client' => $client]);
}

/** What the browser got last: parts of the page, or all of it. */
function html(Testable $page): string
{
    $parts = $page->effects['islandFragments'] ?? [];

    return $parts === [] ? $page->html() : implode('', $parts);
}

/** @return list<string> The names of the attributes that make a button work, and what they say */
function buttons(Testable $page, string $name): array
{
    // Also what the browser still has from before.
    preg_match_all('/<(?:button|a)\b[^>]*wire:key="action-'.$name.'"[^>]*>/', html($page).$page->html(), $found);

    return array_values(array_unique($found[0]));
}

/** Presses a button as the browser does: with exactly what its HTML says. */
function press(Testable $page, string $name, int $which = 0): Testable
{
    $button = buttons($page, $name)[$which] ?? throw new LogicException("There is no button \"{$name}\".");
    preg_match('/wire:click="callDuoAction\(([^"]*)\)"/', $button, $found) || throw new LogicException("The button \"{$name}\" does nothing: {$button}");

    return $page->call('callDuoAction', ...array_map(fn (string $value): string => trim($value, "' "), explode(',', html_entity_decode($found[1], ENT_QUOTES))));
}

/** @return list<string> The ids of the dialogs that are open, from the lowest up */
function dialogs(Testable $page): array
{
    return array_column($page->snapshot['memo']['duoDialogs'], 0);
}

/** Presses the button of the dialog on top. */
function submit(Testable $page, ?string $button = null): Testable
{
    return $page->call('submitDuoDialog', array_last(dialogs($page)), $button);
}

/** @return list<string> What the snackbars say */
function said(Testable $page): array
{
    return array_values(array_map(fn (array $event): string => $event['params']['message'], array_filter($page->effects['dispatches'] ?? [], fn (array $event): bool => $event['name'] === 'duo-snackbar')));
}

/** @param  array<string, mixed>  $more */
function client(string $name, array $more = []): Client
{
    return tap((new Client)->forceFill(['name' => $name, ...$more]))->save();
}
