@use(Duo\Support\Icon)
@use(Illuminate\Support\Facades\Vite)

@props(['title' => null, 'brand' => null, 'logo' => null, 'logoDark' => null, 'logoHeight' => '2rem', 'home' => '/', 'sidebar' => 'rail', 'color' => null, 'theme' => null, 'dir' => null])
<x-duo::document :$title :$color :$theme :$dir {{ $attributes->class(['duo-has-bottom-bar' => isset($bottom), 'duo-has-top-nav' => isset($top)])->merge(['data-duo-sidebar' => $sidebar]) }}>
    @isset($head)<x-slot:head>{{ $head }}</x-slot:head> @endisset
    <a href="#duo-main" class="duo-skip">{{ __('duo::ui.skip') }}</a>
    {{ $banner ?? '' }}
    <header class="duo-topbar">
        @isset($nav)<button type="button" class="duo-icon-button is-lg" aria-label="{{ __('duo::ui.menu') }}" aria-controls="duo-nav" aria-expanded="false" data-duo-nav-toggle>{{ Icon::svg('menu') }}</button>@endisset
        <a href="{{ $home }}" class="duo-brand"><x-duo::logo :$brand :src="$logo" :dark="$logoDark" :height="$logoHeight" /></a>
        {{ $start ?? '' }}
        @isset($top)<nav class="duo-top-nav" aria-label="{{ __('duo::ui.menu') }}">{{ $top }}</nav>@endisset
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
            {{-- Folds the groups that someone folded before, without a flash. The same as restoreFolds() in page.ts. --}}
            @if (str_contains((string) $nav, 'duo-nav-fold'))<script @if (Vite::cspNonce()) nonce="{{ Vite::cspNonce() }}" @endif>try{document.querySelectorAll('.duo-nav-fold').forEach(b=>{const v=localStorage.getItem(b.id);v&&b.setAttribute('aria-expanded',v==='open'||!!b.nextElementSibling.querySelector('[aria-current]'))})}catch{}</script>@endif
        @endisset
        <main class="duo-main" id="duo-main" tabindex="-1">{{ $slot }}</main>
    </div>
    @isset($bottom)<nav class="duo-bottom-bar" aria-label="{{ __('duo::ui.menu') }}">{{ $bottom }}</nav>@endisset
    <x-duo::snackbars />
</x-duo::document>
