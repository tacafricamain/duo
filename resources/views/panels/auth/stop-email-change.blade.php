<form wire:submit="stop" class="duo-sign-in-form">
    @error('token')<x-duo::callout tone="error" role="alert">{{ $message }}</x-duo::callout>@enderror
    @if ($stopped === null)
        <p>{{ __('duo::panels.stop_change_intro') }}</p>
        <div class="duo-sign-in-actions"><x-duo::button type="submit">{{ __('duo::panels.stop_change') }}</x-duo::button></div>
    @elseif ($stopped)
        <x-duo::callout tone="success" :title="__('duo::panels.change_stopped')" role="status">{{ __('duo::panels.change_stopped_text') }}</x-duo::callout>
    @else
        <x-duo::callout tone="warning" role="status">{{ __('duo::panels.link_expired') }}</x-duo::callout>
    @endif
</form>
