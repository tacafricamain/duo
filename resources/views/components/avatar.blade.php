@props(['name', 'src' => null, 'size' => 'md'])
@php($attributes = $attributes->class(['duo-avatar', "is-{$size}" => $size !== 'md']))
@if ($src)
    <img src="{{ $src }}" alt="" loading="lazy" {{ $attributes }}>
@else
    {{-- Drawn by CSS: like a photo, it isn't text to read, copy or search for. --}}
    <span aria-hidden="true" data-initials="{{ str($name)->squish()->explode(' ')->filter()->take(2)->map(fn ($word) => mb_strtoupper(mb_substr($word, 0, 1)))->implode('') }}" {{ $attributes }}></span>
@endif
