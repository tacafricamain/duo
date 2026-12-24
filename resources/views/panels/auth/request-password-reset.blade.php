<form wire:submit="send" class="duo-sign-in-form">
    @if ($sent)
        <x-duo::callout tone="success" :title="__('duo::panels.forgot_sent')" role="status">{{ __('duo::panels.forgot_sent_text', ['email' => $email]) }}</x-duo::callout>
        <div class="duo-sign-in-actions">
            @if ($panel->getLoginUrl() !== null)<x-duo::button :href="$panel->getLoginUrl()">{{ __('duo::panels.back_to_sign_in') }}</x-duo::button>@endif
        </div>
    @else
        <p>{{ __('duo::panels.forgot_intro') }}</p>
        <x-duo::input :label="__('duo::panels.email')" type="email" wire:model="email" autocomplete="username" required autofocus />
        <div class="duo-sign-in-actions">
            @if ($panel->getLoginUrl() !== null)<x-duo::button variant="text" :href="$panel->getLoginUrl()">{{ __('duo::panels.back_to_sign_in') }}</x-duo::button>@endif
            <x-duo::button type="submit">{{ __('duo::panels.send_link') }}</x-duo::button>
        </div>
    @endif
</form>
