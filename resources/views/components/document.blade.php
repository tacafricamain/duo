@use(Duo\Support\Assets)
@use(Duo\Ui\Page)
@props(['title' => null, 'color' => null, 'theme' => null, 'dir' => null])
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" dir="{{ $dir ?? Page::direction() }}" data-duo-theme="{{ $theme ?? config('duo.theme') }}" @if (config('duo.shadows')) data-duo-shadows @endif>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <title>{{ $title ? "{$title} · " : '' }}{{ config('app.name') }}</title>
    {{ Assets::head($color) }}
    {{ $head ?? '' }}
</head>
<body {{ $attributes->class('duo-body') }}>
    {{ $slot }}
</body>
</html>
