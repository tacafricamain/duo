@props(['date'])
@php($date = \Illuminate\Support\Carbon::parse($date)->locale(app()->getLocale()))
<time datetime="{{ $date->toDateString() }}" {{ $attributes->class('duo-date-badge') }}><span>{{ $date->isoFormat('MMM') }}</span><strong>{{ $date->day }}</strong></time>
