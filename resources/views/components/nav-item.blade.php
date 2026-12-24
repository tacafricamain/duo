@use(Duo\Support\Icon)

@props(['href', 'icon', 'active' => null, 'badge' => null])
@php
    $active ??= \Duo\Ui\Page::isCurrent($href);
    $name = $icon instanceof \Duo\Support\Symbol ? $icon->value : $icon;
    $solid = $active && \Duo\Support\Symbol::tryFrom("{$name}-fill") ? "{$name}-fill" : $icon;
@endphp
<li><a href="{{ $href }}" @if ($active) aria-current="page" @endif {{ $attributes->class('duo-nav-item') }}>{{ Icon::svg($solid) }}<span>{{ $slot }}</span>@if (filled($badge))<x-duo::badge>{{ $badge }}</x-duo::badge>@endif</a></li>
