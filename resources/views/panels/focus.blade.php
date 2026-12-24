@use(Duo\Panels\Hook)
@use(Duo\Panels\Panel)

{{-- A page without the menu, for long tasks. Choose it with: protected static string $layout = 'duo::panels.focus'; --}}
@props(['title' => null, 'page' => null, 'width' => null, 'subNavigation' => [], 'subNavigationPosition' => null])
@php($panel = Panel::get())
<x-duo::focus :title="$title ?? $panel->getBrandName()" :close="$panel->getUrl()" {{ $attributes->merge(\Duo\Panels\Behaviour::attributes($panel)) }}>
    <x-slot:head>{{ $panel->renderHooks(Hook::Head, $page) }}</x-slot:head>
    {{ $panel->renderHooks(Hook::ContentStart, $page) }}
    {{ $slot }}
    {{ $panel->renderHooks(Hook::ContentEnd, $page) }}
</x-duo::focus>
