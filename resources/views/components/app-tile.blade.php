@use(Duo\Support\Icon)

@props(['href', 'icon'])
<a href="{{ $href }}" {{ $attributes->class('duo-app-tile') }}>{{ Icon::svg($icon) }}<span>{{ $slot }}</span></a>
