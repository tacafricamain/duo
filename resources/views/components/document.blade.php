@use(Duo\Support\Appearance)
@use(Duo\Support\Assets)
@use(Duo\Ui\Page)
@props(['title' => null, 'color' => null, 'theme' => null, 'dir' => null])
@php($look = Appearance::current())
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" dir="{{ $dir ?? Page::direction() }}" data-duo-theme="{{ $theme ?? $look->theme() }}" @if ($look->forced) data-duo-forced @endif @if ($look->shadows()) data-duo-shadows @endif @if ($look->compact) data-duo-compact @endif>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <title>{{ $title ? "{$title} · " : '' }}{{ $look->brand ?? config('app.name') }}</title>
    @if ($look->favicon)<link rel="icon" href="{{ $look->favicon }}">@endif
    {{ Assets::head($color) }}
    {{ $head ?? '' }}
</head>
<body {{ $attributes->class('duo-body') }}>
    {{ $slot }}
</body>
</html>
