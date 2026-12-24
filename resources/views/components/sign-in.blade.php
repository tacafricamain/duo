@props(['title', 'brand' => null, 'logo' => null, 'logoDark' => null, 'logoHeight' => '2rem', 'intro' => null, 'color' => null, 'theme' => null, 'dir' => null])
<x-duo::document :$title :$color :$theme :$dir {{ $attributes }}>
    @isset($head)<x-slot:head>{{ $head }}</x-slot:head> @endisset
    <main class="duo-sign-in">
        <div class="duo-sign-in-card">
            <div class="duo-sign-in-intro">
                <p class="duo-muted"><x-duo::logo :$brand :src="$logo" :dark="$logoDark" :height="$logoHeight" /></p>
                <h1>{{ $title }}</h1>
                @if ($intro)<p>{{ $intro }}</p>@endif
                {{ $aside ?? '' }}
            </div>
            <div>{{ $slot }}</div>
        </div>
        {{ $foot ?? '' }}
    </main>
    <x-duo::snackbars />
</x-duo::document>
