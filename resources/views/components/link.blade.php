@use(Duo\Support\Icon)

@props(['href', 'icon' => null])
<a href="{{ $href }}" {{ $attributes->class('duo-link') }}>{{ Icon::svg($icon) }} {{ $slot }}</a>
