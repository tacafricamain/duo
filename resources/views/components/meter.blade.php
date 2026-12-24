@props(['label', 'value', 'min' => 0, 'max' => 100, 'text' => null, 'tone' => null])
@php($part = $max > $min ? max(0, min(1, ($value - $min) / ($max - $min))) : 0)
<div {{ $attributes->class(['duo-meter', "duo-tone-{$tone}" => $tone]) }}>
    <div class="duo-meter-text"><span>{{ $label }}</span><span>{{ $text ?? round($part * 100).'%' }}</span></div>
    <div class="duo-meter-track" role="meter" aria-label="{{ $label }}" aria-valuemin="{{ $min }}" aria-valuemax="{{ $max }}" aria-valuenow="{{ $value }}" aria-valuetext="{{ $text ?? round($part * 100).'%' }}"><div style="--duo-value: {{ round($part * 100, 1) }}%"></div></div>
</div>
