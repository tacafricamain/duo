@props(['title', 'brand' => null, 'logo' => null, 'intro' => null, 'color' => null, 'theme' => null, 'dir' => null])
<x-duo::document :$title :$color :$theme :$dir {{ $attributes }}>
    @isset($head)<x-slot:head>{{ $head }}</x-slot:head> @endisset
    <main class="duo-sign-in">
        <div class="duo-sign-in-card">
            <div class="duo-sign-in-intro">
                @if ($logo)<img src="{{ $logo }}" alt="{{ $brand ?? config('app.name') }}" height="32">@else<p class="duo-muted">{{ $brand ?? config('app.name') }}</p>@endif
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
