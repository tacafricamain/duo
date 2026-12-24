@use(Duo\Support\Icon)

@props(['title' => null, 'brand' => null, 'logo' => null, 'home' => '/', 'color' => null, 'theme' => null, 'dir' => null])
<x-duo::document :$title :$color :$theme :$dir {{ $attributes->class(['duo-has-bottom-bar' => isset($bottom)]) }}>
    @isset($head)<x-slot:head>{{ $head }}</x-slot:head> @endisset
    <a href="#duo-main" class="duo-skip">{{ __('duo::ui.skip') }}</a>
    {{ $banner ?? '' }}
    <header class="duo-topbar">
        @isset($nav)<button type="button" class="duo-icon-button is-lg" aria-label="{{ __('duo::ui.menu') }}" aria-controls="duo-nav" aria-expanded="false" data-duo-nav-toggle>{{ Icon::svg('menu') }}</button>@endisset
        <a href="{{ $home }}" class="duo-brand">@if ($logo)<img src="{{ $logo }}" alt="{{ $brand ?? config('app.name') }}">@else<span>{{ $brand ?? config('app.name') }}</span>@endif</a>
        <div class="duo-topbar-middle">{{ $search ?? '' }}</div>
        <div class="duo-topbar-end">{{ $end ?? '' }}</div>
    </header>
    <div @class(['duo-frame' => isset($nav)])>
        @isset($nav)
            <div class="duo-nav-scrim" data-duo-nav-close></div>
            <nav class="duo-nav" id="duo-nav" aria-label="{{ __('duo::ui.menu') }}">
                <button type="button" class="duo-icon-button is-lg duo-nav-close" aria-label="{{ __('duo::ui.close') }}" data-duo-nav-close>{{ Icon::svg('close') }}</button>
                {{ $nav }}
            </nav>
        @endisset
        <main class="duo-main" id="duo-main" tabindex="-1">{{ $slot }}</main>
    </div>
    @isset($bottom)<nav class="duo-bottom-bar" aria-label="{{ __('duo::ui.menu') }}">{{ $bottom }}</nav>@endisset
    <x-duo::snackbars />
</x-duo::document>
