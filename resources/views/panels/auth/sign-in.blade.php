<form wire:submit="signIn" class="duo-sign-in-form">
    <x-duo::input :label="__('duo::panels.email')" type="email" wire:model="email" autocomplete="username" required autofocus />
    <x-duo::input :label="__('duo::panels.password')" type="password" :revealable="$panel->hasRevealablePasswords()" wire:model="password" autocomplete="current-password" required />
    <div class="duo-sign-in-row">
        <x-duo::checkbox :label="__('duo::panels.remember')" wire:model="remember" />
        @if ($panel->hasPasswordReset())<x-duo::link :href="$panel->route('auth.password-reset.request')">{{ __('duo::panels.forgot') }}</x-duo::link>@endif
    </div>
    <div class="duo-sign-in-actions">
        @if ($panel->hasRegistration())<x-duo::button variant="text" :href="$panel->route('auth.register')">{{ __('duo::panels.register') }}</x-duo::button>@endif
        <x-duo::button type="submit">{{ __('duo::panels.sign_in') }}</x-duo::button>
    </div>
</form>
