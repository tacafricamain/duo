@props(['label' => null])
@php($id = 'duo-nav-'.\Illuminate\Support\Str::slug($label ?? 'main'))
@if ($label)<p class="duo-nav-label" id="{{ $id }}">{{ $label }}</p>@endif
<ul class="duo-nav-list" role="list" @if ($label) aria-labelledby="{{ $id }}" @endif>{{ $slot }}</ul>
