{{-- Shows messages sent with $this->dispatch('duo-snackbar', message: 'Saved'), window.Duo.snackbar('Saved')
     or ->with('duo.snackbar', 'Saved') on a redirect. --}}
<div popover="manual" class="duo-snackbars" role="status" aria-live="polite" data-duo-snackbars data-duo-keep data-duo-close-text="{{ __('duo::ui.close') }}" @if (session('duo.snackbar')) data-duo-message="{{ json_encode(session('duo.snackbar')) }}" @endif wire:ignore></div>
