@use(Duo\Support\Icon)

@props(['items'])
<nav aria-label="{{ __('duo::ui.breadcrumbs') }}" {{ $attributes }}>
    <ol class="duo-breadcrumbs">
        @foreach ($items as $text => $href)
            <li>@if ($href && ! $loop->last)<a href="{{ $href }}">{{ $text }}</a>@else<span @if ($loop->last) aria-current="page" @endif>{{ $text }}</span>@endif{{ $loop->last ? '' : Icon::svg('chevron_right', 'duo-turns') }}</li>
        @endforeach
    </ol>
</nav>
