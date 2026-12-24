@props(['label', 'panels' => false])
{{-- With links this is navigation. With panels="true" it switches between <x-duo::tab-panel>s on the page. --}}
@if ($panels)
    <div role="tablist" aria-label="{{ $label }}" data-duo-tabs {{ $attributes->class('duo-tabs') }}>{{ $slot }}</div>
@else
    <nav aria-label="{{ $label }}" {{ $attributes->class('duo-tabs') }}>{{ $slot }}</nav>
@endif
