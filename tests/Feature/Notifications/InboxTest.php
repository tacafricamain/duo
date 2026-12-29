<?php

declare(strict_types=1);

use Duo\Actions\Action;
use Duo\Notifications\Inbox;
use Duo\Notifications\Notification;
use Duo\Panels\Pages\Dashboard;
use Duo\Panels\Panel;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Notifications\Notification as LaravelNotification;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Livewire\Livewire;
use Workbench\App\Models\User;

require_once __DIR__.'/../Panels/helpers.php';

uses(RefreshDatabase::class);

function notify(User $user, string $title, ?string $at = null): string
{
    Notification::make($title)->sendToDatabase($user);
    $id = $user->notifications()->reorder()->orderByDesc('created_at')->get()->first(fn ($one) => $one->data['message'] === $title)->id;
    $at === null || DB::table('notifications')->where('id', $id)->update(['created_at' => $at]);

    return $id;
}

it('counts what is unread, and only looks up the list once it is open', function () {
    $this->actingAs($ada = user());
    notify($ada, 'First');
    notify($ada, 'Second');
    notify(user(), 'For someone else');

    DB::enableQueryLog();
    $inbox = Livewire::test(Inbox::class);
    expect(DB::getQueryLog())->toHaveCount(1);
    $inbox->assertSee('Notifications, 2 unread')->assertDontSee('First');

    $inbox->call('open')->assertSee('First')->assertSee('Second')->assertDontSee('For someone else');
});

it('groups them by day, newest first', function () {
    $this->travelTo('2026-03-10 15:00');
    $this->actingAs($ada = user());
    notify($ada, 'Long ago', '2025-12-24 09:00');
    notify($ada, 'This year', '2026-02-03 09:00');
    notify($ada, 'The day before', '2026-03-09 23:59');
    notify($ada, 'This morning', '2026-03-10 08:05');

    Livewire::test(Inbox::class)->call('open')->assertSeeInOrder(['Today', 'This morning', '8:05 AM', 'Yesterday', 'The day before', 'Tuesday 3 February', 'This year', 'December 24, 2025', 'Long ago']);
});

it('marks them as read and removes them', function () {
    $this->actingAs($ada = user());
    [$one, $two, $three] = [notify($ada, 'One'), notify($ada, 'Two'), notify($ada, 'Three')];
    $inbox = Livewire::test(Inbox::class)->call('open')->assertSet('unread', 3);

    $inbox->call('toggleRead', $one)->assertSet('unread', 2)->assertSee('Mark as unread');
    $inbox->call('toggleRead', $one)->assertSet('unread', 3)->call('markAsRead', $one)->assertSet('unread', 2);
    $inbox->call('removeRead')->assertDontSee('One')->assertSee('Two')->assertSet('unread', 2);
    $inbox->call('remove', $two)->assertDontSee('Two')->assertSet('unread', 1);
    $inbox->call('markAllAsRead')->assertSet('unread', 0)->assertDontSee('Mark all as read');
    $inbox->call('removeRead')->assertSee('No notifications');
    expect($ada->notifications()->count())->toBe(0);
});

it('never touches those of someone else', function () {
    $this->actingAs(user());
    $theirs = notify($bola = user(), 'Private');
    $inbox = Livewire::test(Inbox::class)->call('open');

    foreach (['toggleRead', 'markAsRead', 'remove'] as $method) {
        $inbox->call($method, $theirs);
    }

    $inbox->call('markAllAsRead')->call('removeRead')->call('follow', $theirs, 0)->assertNoRedirect();
    expect($bola->unreadNotifications()->count())->toBe(1);

    // Nor does the browser get to change what it looks for.
    expect(fn () => $inbox->set('unread', 5))->toThrow(Exception::class);
});

it('is only for who is signed in', function () {
    Livewire::test(Inbox::class)->assertForbidden();
});

it('shows more on request, and at most 99+', function () {
    $this->actingAs($ada = user());

    foreach (range(1, 23) as $number) {
        notify($ada, "Message {$number}.", now()->subMinutes($number)->toDateTimeString());
    }

    $inbox = Livewire::test(Inbox::class)->call('open')->assertSee('Message 20.')->assertDontSee('Message 21.')->assertSee('Show more');
    $inbox->call('showMore')->assertSee('Message 23.')->assertDontSee('Show more');

    $row = (array) DB::table('notifications')->first();
    DB::table('notifications')->insert(array_map(fn (int $number): array => [...$row, 'id' => (string) Str::uuid()], range(1, 90)));
    Livewire::test(Inbox::class)->assertSee('Notifications, 99+ unread');
});

it('follows a button, and marks the message as read', function () {
    $this->actingAs($ada = user());
    Notification::make('Export ready')->actions([Action::make('open')->url('/clients'), Action::make('site')->url('https://example.com', newTab: true), Action::make('tell')->dispatch('told', ['who' => 'Ada'])])->sendToDatabase($ada);
    $id = $ada->notifications()->sole()->id;

    Livewire::test(Inbox::class)->call('open')
        ->assertSeeHtml('href="/clients"')->assertSeeHtml('target="_blank"')->assertSeeHtml('data-duo-event="told"')
        ->call('follow', $id, 0)->assertRedirect('/clients')->assertSet('unread', 0);
});

it('draws nothing if nothing is new', function () {
    $this->actingAs($ada = user());
    $inbox = Livewire::test(Inbox::class)->call('check');
    expect($inbox->effects)->not->toHaveKey('html');

    notify($ada, 'New');
    $inbox->call('check');
    expect($inbox->effects)->toHaveKey('html')->and($inbox->html())->toContain('1 unread');
});

it('shows notifications that the app made itself, and escapes them', function () {
    $this->actingAs($ada = user());
    $ada->notify(new class extends LaravelNotification
    {
        public function via(): array
        {
            return ['database'];
        }

        public function databaseType(): string
        {
            return 'duo';
        }

        public function toArray(): array
        {
            return ['message' => '<b>Hi</b>', 'tone' => 'nonsense', 'action' => ['nonsense', ['label' => 'Nothing to do']]];
        }
    });
    DB::table('notifications')->insert([...(array) DB::table('notifications')->first(), 'id' => (string) Str::uuid(), 'type' => 'App\Notifications\Other', 'data' => '{"message":"Not for the bell"}']);

    Livewire::test(Inbox::class)->call('open')->assertSet('unread', 1)->assertSeeHtml('&lt;b&gt;Hi&lt;/b&gt;')->assertDontSee('Not for the bell');
});

it('is at the top of a panel that has them', function () {
    $user = user();
    $this->actingAs($user)->get('/admin')->assertOk()->assertSee('data-duo-poll="30"', false)->assertDontSee('data-duo-echo', false);
    $this->flushSession()->actingAs($user)->get('/staff/shifts')->assertOk()->assertDontSee('duo-inbox');

    panel(fn (Panel $panel): Panel => $panel->id('news')->path('news')->pages([Dashboard::class])->databaseNotifications()->databaseNotificationsPolling(null)->broadcasting());
    $this->flushSession()->actingAs($user)->get('/news')->assertOk()->assertDontSee('data-duo-poll', false)->assertSee('data-duo-echo="Workbench.App.Models.User.'.$user->id.'"', false);

    // Messages without a list.
    panel(fn (Panel $panel): Panel => $panel->id('echo')->path('echo')->pages([Dashboard::class])->broadcasting());
    $this->flushSession()->actingAs($user)->get('/echo')->assertOk()->assertSee('data-duo-echo', false)->assertDontSee('duo-inbox-sheet', false)->assertDontSee('data-duo-poll', false);
});

it('explains what a user model needs', function () {
    $this->actingAs(new class extends Illuminate\Foundation\Auth\User {});
    Livewire::test(Inbox::class);
})->throws(Exception::class, 'use Illuminate\Notifications\Notifiable;');
