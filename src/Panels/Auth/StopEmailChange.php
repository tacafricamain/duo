<?php

declare(strict_types=1);

namespace Duo\Panels\Auth;

use Duo\Panels\Panel;
use Livewire\Attributes\Locked;

/**
 * For the owner of the old address, who may not be able to sign in anymore. It asks before it does something,
 * because many mail programs open every link in a message to check it.
 */
class StopEmailChange extends AccountPage
{
    #[Locked]
    public string $account = '';

    #[Locked]
    public string $token = '';

    public ?bool $stopped = null;

    public function mount(string $account, string $token): void
    {
        $this->account = $account;
        $this->token = $token;
    }

    protected function getView(): string
    {
        return 'duo::panels.auth.stop-email-change';
    }

    protected function getTitle(): string
    {
        return __('duo::panels.stop_change');
    }

    public function stop(): void
    {
        $this->limit('stop-email-change', 'token', perMinute: 10);
        $this->stopped = EmailChange::stop(Panel::get(), $this->account, $this->token);
    }
}
