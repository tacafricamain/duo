@use(Duo\Support\Icon)

@props(['icon' => null, 'href' => null, 'danger' => false, 'type' => 'button', 'opens' => null, 'disabled' => false])
@php($attributes = $attributes->class(['duo-menu-item', 'is-danger' => $danger])->merge(['role' => 'menuitem', 'tabindex' => '-1', 'data-duo-open' => $opens]))
@if ($href !== null)
    <a href="{{ $href }}" {{ $attributes }}>{{ Icon::svg($icon) }}<span>{{ $slot }}</span></a>
@else
    <button type="{{ $type }}" @disabled($disabled) {{ $attributes }}>{{ Icon::svg($icon) }}<span>{{ $slot }}</span></button>
@endif
