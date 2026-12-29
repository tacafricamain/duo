@use(Duo\Notifications\Outbox)

{{-- Shows messages: Notification::make('Saved')->send(), $this->dispatch('duo-snackbar', message: 'Saved'), window.Duo.snackbar('Saved')
     or ->with('duo.snackbar', 'Saved') on a redirect. --}}
@php($messages = Outbox::pull())
<div popover="manual" class="duo-snackbars" role="status" aria-live="polite" data-duo-snackbars data-duo-keep data-duo-close-text="{{ __('duo::ui.close') }}" data-duo-failed-text="{{ __('duo::ui.failed') }}" @if ($messages !== []) data-duo-messages="{{ json_encode($messages) }}" @endif wire:ignore></div>
