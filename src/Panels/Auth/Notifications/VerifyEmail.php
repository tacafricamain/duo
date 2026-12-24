<?php

declare(strict_types=1);

namespace Duo\Panels\Auth\Notifications;

use Illuminate\Auth\Notifications\VerifyEmail as LaravelsMail;

/** Laravel's own email with a link to the panel. VerifyEmail::toMailUsing() works for this one too. */
class VerifyEmail extends LaravelsMail
{
    public function __construct(public readonly string $url) {}

    /** @param  mixed  $notifiable */
    protected function verificationUrl($notifiable): string
    {
        return $this->url;
    }
}
