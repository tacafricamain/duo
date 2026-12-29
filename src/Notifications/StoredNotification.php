<?php

declare(strict_types=1);

namespace Duo\Notifications;

use Illuminate\Notifications\Messages\BroadcastMessage;
use Illuminate\Notifications\Notification as LaravelNotification;

/** Brings a message of Duo to a user through Laravel's own notifications. */
final class StoredNotification extends LaravelNotification
{
    /** What notifications in the bell have as their type. Return it from databaseType() in a notification of your own. */
    public const string TYPE = 'duo';

    /**
     * @param  array<string, mixed>  $message
     * @param  list<string>  $channels
     */
    public function __construct(private readonly array $message, private readonly array $channels) {}

    /** @return list<string> */
    public function via(object $notifiable): array
    {
        return $this->channels;
    }

    /** @return array<string, mixed> */
    public function toArray(object $notifiable): array
    {
        return $this->message;
    }

    public function toBroadcast(object $notifiable): BroadcastMessage
    {
        // If it is in the list too, the page only has to look there again.
        return new BroadcastMessage([...$this->message, 'stored' => in_array('database', $this->channels, true)]);
    }

    public function databaseType(object $notifiable): string
    {
        return self::TYPE;
    }

    public function broadcastType(): string
    {
        return self::TYPE;
    }
}
