<?php

declare(strict_types=1);

namespace Duo\Panels\Auth\Notifications;

use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/** To the new address: is this really yours? */
class ConfirmNewEmail extends Notification
{
    public function __construct(public readonly string $url) {}

    /** @return list<string> */
    public function via(mixed $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(mixed $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject(__('duo::panels.mail.confirm_subject'))
            ->line(__('duo::panels.mail.confirm_text'))
            ->action(__('duo::panels.mail.confirm_action'), $this->url)
            ->line(__('duo::panels.mail.confirm_not_you'));
    }
}
