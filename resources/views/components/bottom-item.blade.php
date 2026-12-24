@use(Duo\Support\Icon)

@props(['href', 'icon', 'active' => null])
@php
    $active ??= \Duo\Ui\Page::isCurrent($href);
    $name = $icon instanceof \Duo\Support\Symbol ? $icon->value : $icon;
    $solid = $active && \Duo\Support\Symbol::tryFrom("{$name}-fill") ? "{$name}-fill" : $icon;
@endphp
<a href="{{ $href }}" @if ($active) aria-current="page" @endif {{ $attributes->class('duo-bottom-item') }}>{{ Icon::svg($solid) }}<span>{{ $slot }}</span></a>
