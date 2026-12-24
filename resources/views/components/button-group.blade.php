@props(['label'])
<div role="group" aria-label="{{ $label }}" {{ $attributes->class('duo-button-group') }}>{{ $slot }}</div>
