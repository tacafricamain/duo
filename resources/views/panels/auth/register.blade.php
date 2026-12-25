<form wire:submit="register" class="duo-sign-in-form">
    <x-duo::input :label="__('duo::panels.name')" wire:model="name" autocomplete="name" required autofocus />
    <x-duo::input :label="__('duo::panels.email')" type="email" wire:model="email" autocomplete="username" required />
    <x-duo::input :label="__('duo::panels.password')" type="password" :revealable="$panel->hasRevealablePasswords()" wire:model="password" autocomplete="new-password" required />
    <div class="duo-sign-in-actions">
        @if ($panel->getLoginUrl() !== null)<x-duo::button variant="text" :href="$panel->getLoginUrl()">{{ __('duo::panels.have_account') }}</x-duo::button>@endif
        <x-duo::button type="submit">{{ __('duo::panels.register') }}</x-duo::button>
    </div>
</form>
