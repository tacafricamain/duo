<form wire:submit="save" class="duo-sign-in-form">
    {{-- So that a password manager knows whose password this is. --}}
    <input type="email" value="{{ $email }}" autocomplete="username" readonly hidden>
    <x-duo::input :label="__('duo::panels.new_password')" type="password" :revealable="$panel->hasRevealablePasswords()" wire:model="password" autocomplete="new-password" required autofocus />
    <div class="duo-sign-in-actions">
        @if ($panel->hasPasswordReset())<x-duo::button variant="text" :href="$panel->route('auth.password-reset.request')">{{ __('duo::panels.new_link') }}</x-duo::button>@endif
        <x-duo::button type="submit">{{ __('duo::panels.save_password') }}</x-duo::button>
    </div>
</form>
