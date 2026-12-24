@props(['label' => null, 'hint' => null, 'error' => null, 'optional' => false, 'value' => null, 'rows' => 4])
@php($control = \Duo\Ui\Control::make($attributes, $error, $hint, $errors ?? null))
<x-duo::field :$label :$hint :error="$control->error" :for="$control->id" :$optional :class="$attributes->get('class')">
    <div class="duo-control">
        <textarea id="{{ $control->id }}" rows="{{ $rows }}" @if ($control->error) aria-invalid="true" @endif @if ($control->describedBy) aria-describedby="{{ $control->describedBy }}" @endif {{ $attributes->except(['id', 'class'])->class('duo-input') }}>{{ $control->value($value) }}</textarea>
    </div>
</x-duo::field>
