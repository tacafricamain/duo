@props(['label', 'extra' => [], 'cancel' => null])
{{-- What is below a form: the button that saves, others that do a bit more, and a way out. --}}
<x-duo::button type="submit">{{ $label }}</x-duo::button>
@foreach ($extra as $method => $text)
    <x-duo::button variant="outlined" wire:click="{{ $method }}">{{ $text }}</x-duo::button>
@endforeach
@if ($cancel !== null)<x-duo::button variant="text" :href="$cancel">{{ __('duo::resources.cancel') }}</x-duo::button>@endif
