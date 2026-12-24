<?php

declare(strict_types=1);

namespace Duo\Panels\Auth;

use Duo\Panels\Panel;
use Illuminate\Contracts\Auth\MustVerifyEmail;

/** Asks someone to open the link in their email, and can send it again. */
class VerifyEmail extends AccountPage
{
    public function mount(): void
    {
        if ($this->user()?->hasVerifiedEmail() ?? true) {
            $this->redirect(Panel::get()->getUrl());
        }
    }

    protected function getView(): string
    {
        return 'duo::panels.auth.verify-email';
    }

    protected function getTitle(): string
    {
        return __('duo::panels.verify');
    }

    protected function getIntro(): ?string
    {
        return __('duo::panels.verify_intro', ['email' => $this->user()?->getEmailForVerification() ?? '']);
    }

    public function sendAgain(): void
    {
        $this->limit('verify-email', 'email', perMinute: 2);

        if (($user = $this->user()) !== null && ! $user->hasVerifiedEmail()) {
            SendVerificationEmail::to($user, Panel::get());
        }

        $this->dispatch('duo-snackbar', message: __('duo::panels.verify_sent'), tone: 'success');
    }

    private function user(): ?MustVerifyEmail
    {
        $user = Panel::get()->guard()->user();

        return $user instanceof MustVerifyEmail ? $user : null;
    }
}
