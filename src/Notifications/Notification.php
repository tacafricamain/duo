<?php

declare(strict_types=1);

namespace Duo\Notifications;

use Duo\Notifications\Contracts\Button;
use Duo\Support\Symbol;
use Illuminate\Contracts\Support\Arrayable;
use Illuminate\Support\Facades\Notification as Laravel;

/**
 * A message to someone who uses the app:
 *
 *     Notification::make('Client saved')->success()->send();                  at the bottom of the screen, now
 *     Notification::make('Your export is ready')->sendToDatabase($user);      in the list behind the bell, until it is cleared
 *
 * @phpstan-type Buttons list<array{label: string, url?: string, newTab?: bool, event?: string, detail?: array<string, mixed>, undo?: string, component?: string}>
 *
 * @implements Arrayable<string, mixed>
 */
final class Notification implements Arrayable
{
    private ?string $text = null;

    /** @var 'success'|'warning'|'error'|null */
    private ?string $tone = null;

    private ?string $icon = null;

    /** @var list<Button> */
    private array $actions = [];

    private ?int $seconds = null;

    private function __construct(private readonly string $title) {}

    public static function make(string $title): self
    {
        return new self($title);
    }

    /** A line below the title. */
    public function text(?string $text): self
    {
        $this->text = $text;

        return $this;
    }

    public function success(): self
    {
        $this->tone = 'success';

        return $this;
    }

    public function warning(): self
    {
        $this->tone = 'warning';

        return $this;
    }

    public function error(): self
    {
        $this->tone = 'error';

        return $this;
    }

    /** For the list behind the bell. Without one it follows from success(), warning() or error(). */
    public function icon(Symbol|string|null $icon): self
    {
        $this->icon = $icon instanceof Symbol ? $icon->value : $icon;

        return $this;
    }

    /** @param  list<Button>  $actions  Such as Action::make('view')->url('/clients/5'). They can have a url() or a dispatch() */
    public function actions(array $actions): self
    {
        $this->actions = $actions;

        return $this;
    }

    /** How long it stays at the bottom of the screen. Without this: 6 seconds, or 10 if there is a button. */
    public function seconds(int $seconds): self
    {
        $this->seconds = max(1, $seconds);

        return $this;
    }

    /** It stays until someone closes it. */
    public function stays(): self
    {
        $this->seconds = 0;

        return $this;
    }

    // --- Where it goes

    /** Shows it at the bottom of the screen: now, or on the next page after a redirect. */
    public function send(): void
    {
        app(Outbox::class)->add($this);
    }

    /**
     * Puts it in the list behind the bell.
     *
     * @param  object|iterable<object>  $users  Users with Laravel's Notifiable
     * @param  bool  $broadcast  Tells pages that are open at once, if the app uses Laravel's broadcasting
     */
    public function sendToDatabase(object|iterable $users, bool $broadcast = false): void
    {
        Laravel::send($users, new StoredNotification($this->toArray(), $broadcast ? ['database', 'broadcast'] : ['database']));
    }

    /**
     * Shows it at the bottom of the screen on every page that these users have open, through Laravel's broadcasting.
     *
     * @param  object|iterable<object>  $users
     */
    public function broadcast(object|iterable $users): void
    {
        Laravel::send($users, new StoredNotification($this->toArray(), ['broadcast']));
    }

    /** @return array{message: string, text?: string, tone?: string, icon?: string, action?: Buttons, seconds?: int} The same as Duo.snackbar() takes in JavaScript */
    public function toArray(): array
    {
        return ['message' => $this->title, ...array_filter([
            'text' => $this->text,
            'tone' => $this->tone,
            'icon' => $this->icon,
            'action' => array_map(fn (Button $button): array => $button->toButton(), $this->actions),
            'seconds' => $this->seconds,
        ], fn (mixed $value): bool => $value !== null && $value !== [])];
    }
}
