@use(Duo\Support\Icon)

@props(['title', 'close', 'closeLabel' => null, 'color' => null, 'theme' => null, 'dir' => null])
<x-duo::document :$title :$color :$theme :$dir {{ $attributes->class('duo-focus') }}>
    @isset($head)<x-slot:head>{{ $head }}</x-slot:head> @endisset
    <header class="duo-focus-bar">
        <x-duo::icon-button icon="close" size="lg" :href="$close" :label="$closeLabel ?? __('duo::ui.close')" />
        <h1>{{ $title }}</h1>
        {{ $actions ?? '' }}
    </header>
    <main class="duo-page is-narrow">{{ $slot }}</main>
    <x-duo::snackbars />
</x-duo::document>
