@use(Duo\Support\Icon)

@props(['href' => null, 'icon' => null, 'disabled' => false])
@if ($href !== null)
    <a href="{{ $href }}" {{ $attributes->class('duo-link') }}>{{ Icon::svg($icon) }} {{ $slot }}</a>
@else
    <button type="button" @disabled($disabled) {{ $attributes->class('duo-link') }}>{{ Icon::svg($icon) }} {{ $slot }}</button>
@endif
