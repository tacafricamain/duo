<form wire:submit="sendAgain" class="duo-sign-in-form">
    @error('email')<x-duo::callout tone="error" role="alert">{{ $message }}</x-duo::callout>@enderror
    <p>{{ __('duo::panels.verify_nothing') }}</p>
    <div class="duo-sign-in-actions">
        <x-duo::button type="submit" variant="tonal">{{ __('duo::panels.verify_again') }}</x-duo::button>
    </div>
</form>
