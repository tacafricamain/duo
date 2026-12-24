@use(Illuminate\Contracts\Support\Htmlable)

@props(['brand' => null, 'src' => null, 'dark' => null, 'height' => '2rem'])
@php($brand ??= config('app.name'))
@if ($src === null)<span {{ $attributes }}>{{ $brand }}</span>@else
    @foreach (array_filter(['light' => $src, 'dark' => $dark]) as $theme => $logo)
        @php($classes = $attributes->class(['duo-logo', "duo-only-{$theme}" => $dark !== null])->merge(['style' => "height: {$height}"]))
        @if ($logo instanceof Htmlable)<span role="img" aria-label="{{ $brand }}" {{ $classes }}>{{ $logo }}</span>@else<img src="{{ $logo }}" alt="{{ $brand }}" {{ $classes }}>@endif
    @endforeach
@endif
