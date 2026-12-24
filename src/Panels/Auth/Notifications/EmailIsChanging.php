<?php

declare(strict_types=1);

namespace Duo\Panels\Auth\Notifications;

use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/** To the old address: someone is changing it, or has changed it. */
class EmailIsChanging extends Notification
{
    /** @param  string|null  $stopUrl Null when the address has changed already */
    public function __construct(public readonly string $newEmail, public readonly ?string $stopUrl = null) {}

    /** @return list<string> */
    public function via(mixed $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(mixed $notifiable): MailMessage
    {
        $mail = (new MailMessage)->subject(__('duo::panels.mail.changing_subject'));

        return $this->stopUrl === null
            ? $mail->line(__('duo::panels.mail.changed_text', ['email' => $this->newEmail]))->line(__('duo::panels.mail.changed_not_you'))
            : $mail->line(__('duo::panels.mail.changing_text', ['email' => $this->newEmail]))->line(__('duo::panels.mail.changing_not_you'))->action(__('duo::panels.mail.changing_action'), $this->stopUrl);
    }
}
