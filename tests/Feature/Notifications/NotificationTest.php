<?php

declare(strict_types=1);

use Duo\Actions\Action;
use Duo\Notifications\Notification;
use Duo\Notifications\Outbox;
use Duo\Notifications\StoredNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification as Laravel;
use Illuminate\Support\Facades\Route;
use Livewire\Component;
use Livewire\Livewire;

require_once __DIR__.'/../Panels/helpers.php';

uses(RefreshDatabase::class);

final class Sender extends Component
{
    public static Closure $does;

    public function run(): mixed
    {
        return (self::$does)($this);
    }

    public function render(): string
    {
        return '<div>Sender</div>';
    }
}

/** @return list<array<string, mixed>> */
function sending(Closure $does): array
{
    Sender::$does = $does;
    $page = Livewire::test(Sender::class)->call('run');

    return array_values(array_map(fn (array $event): array => $event['params'], array_filter($page->effects['dispatches'] ?? [], fn (array $event): bool => $event['name'] === 'duo-snackbar')));
}

it('sends a message along with the answer of Livewire', function () {
    expect(sending(function (): void {
        Notification::make('Saved')->success()->send();
        Notification::make('Almost full')->text('3 left')->warning()->icon('group')->stays()->actions([
            Action::make('view')->url('/clients', newTab: true), Action::make('tell')->label('Tell them')->dispatch('told', ['who' => 'Ada']),
        ])->send();
    }))->toBe([
        ['message' => 'Saved', 'tone' => 'success'],
        ['message' => 'Almost full', 'text' => '3 left', 'tone' => 'warning', 'icon' => 'group', 'action' => [
            ['label' => 'View', 'url' => '/clients', 'newTab' => true], ['label' => 'Tell them', 'event' => 'told', 'detail' => ['who' => 'Ada']],
        ], 'seconds' => 0],
    ])->and(session(Outbox::SESSION))->toBeNull();
});

it('keeps a message for the page after a redirect', function () {
    expect(sending(function (Sender $page): void {
        Notification::make('Client saved')->success()->send();
        $page->redirect('/');
    }))->toBe([]);

    $this->get('/')->assertSee('data-duo-messages="[{&quot;message&quot;:&quot;Client saved&quot;,&quot;tone&quot;:&quot;success&quot;}]"', false);
    $this->get('/')->assertDontSee('data-duo-messages');
});

it('works in a controller too, together with the short way', function () {
    Route::middleware('web')->post('/save', function () {
        Notification::make('One')->send();
        Notification::make('Two')->error()->send();

        return redirect('/')->with('duo.snackbar', 'Three');
    });

    $this->post('/save')->assertRedirect('/');
    $page = $this->get('/')->getContent();
    preg_match('/data-duo-messages="([^"]*)"/', $page, $found);
    expect(json_decode(html_entity_decode($found[1]), true))->toBe(['Three', ['message' => 'One'], ['message' => 'Two', 'tone' => 'error']]);
});

it('only takes buttons that work outside of a component', function () {
    expect(fn () => Notification::make('A')->actions([Action::make('go')->action(fn () => null)])->toArray())->toThrow(LogicException::class);
});

it('puts a message in the database with Laravel\'s own notifications', function () {
    [$ada, $bola] = [user(), user()];
    Notification::make('Export ready')->text('42 clients')->success()->sendToDatabase([$ada, $bola]);

    $stored = $ada->notifications()->sole();
    expect($stored->type)->toBe('duo')
        ->and($stored->data)->toEqual(['message' => 'Export ready', 'text' => '42 clients', 'tone' => 'success'])
        ->and($bola->unreadNotifications()->count())->toBe(1);
});

it('broadcasts if you ask for it', function () {
    Laravel::fake();
    $ada = user();
    Notification::make('Both')->sendToDatabase($ada, broadcast: true);
    Notification::make('Only now')->broadcast($ada);

    $found = Laravel::sent($ada, StoredNotification::class)->map(fn (StoredNotification $one): array => [$one->via($ada), $one->toBroadcast($ada)->data, $one->broadcastType()])->all();
    expect($found)->toBe([
        [['database', 'broadcast'], ['message' => 'Both', 'stored' => true], 'duo'],
        [['broadcast'], ['message' => 'Only now', 'stored' => false], 'duo'],
    ]);
});
