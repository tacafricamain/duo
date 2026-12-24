<?php

declare(strict_types=1);

namespace Duo\Panels\Auth\Notifications;

use Illuminate\Auth\Notifications\ResetPassword as LaravelsMail;
use SensitiveParameter;

/** Laravel's own email with a link to the panel. ResetPassword::toMailUsing() works for this one too. */
class ResetPassword extends LaravelsMail
{
    public function __construct(#[SensitiveParameter] string $token, public readonly string $url)
    {
        parent::__construct($token);
    }

    /** @param  mixed  $notifiable */
    protected function resetUrl($notifiable): string
    {
        return $this->url;
    }
}
