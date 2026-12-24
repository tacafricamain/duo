@use(Duo\Support\Icon)

@props(['variant' => 'filled', 'size' => 'md', 'icon' => null, 'iconEnd' => null, 'href' => null, 'type' => 'button', 'opens' => null, 'closes' => false, 'disabled' => false, 'busy' => false])
@php($attributes = $attributes->class(['duo-button', "is-{$variant}", "is-{$size}" => $size !== 'md'])->merge(['data-duo-open' => $opens, 'data-duo-close' => $closes, 'aria-busy' => $busy ? 'true' : null]))
@if ($href !== null)
    <a @if (! $disabled) href="{{ $href }}" @else role="link" aria-disabled="true" @endif {{ $attributes }}>{{ Icon::svg($icon) }}{{ $slot }}{{ Icon::svg($iconEnd) }}</a>
@else
    <button type="{{ $type }}" @disabled($disabled) {{ $attributes }}>{{ Icon::svg($icon) }}{{ $slot }}{{ Icon::svg($iconEnd) }}</button>
@endif
