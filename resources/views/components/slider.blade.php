@props(['label' => null, 'hint' => null, 'error' => null, 'value' => null, 'min' => 0, 'max' => 100, 'step' => 1, 'ends' => null])
@php($control = \Duo\Ui\Control::make($attributes, $error, $hint, $errors ?? null))
<x-duo::field :$label :$hint :error="$control->error" :for="$control->id" :class="$attributes->get('class')">
    <input type="range" id="{{ $control->id }}" min="{{ $min }}" max="{{ $max }}" step="{{ $step }}" @if (($shown = $control->value($value)) !== null) value="{{ $shown }}" @endif @if ($control->describedBy) aria-describedby="{{ $control->describedBy }}" @endif {{ $attributes->except(['id', 'class'])->class('duo-slider') }}>
    @if ($ends)<div class="duo-slider-ends" aria-hidden="true"><span>{{ $ends[0] }}</span><span>{{ $ends[1] }}</span></div>@endif
</x-duo::field>
