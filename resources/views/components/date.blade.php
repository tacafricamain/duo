@use(Duo\Support\Icon)

@props(['label' => null, 'hint' => null, 'error' => null, 'optional' => false, 'type' => 'date', 'value' => null, 'locale' => null, 'disabledDates' => []])
@php
    $control = \Duo\Ui\Control::make($attributes, $error, $hint, $errors ?? null);
    $shown = $control->value($value);
    $shown = $shown instanceof DateTimeInterface ? $shown->format(['date' => 'Y-m-d', 'time' => 'H:i'][$type] ?? 'Y-m-d\TH:i') : $shown;
    $texts = ['previous' => __('duo::ui.previous_month'), 'next' => __('duo::ui.next_month'), 'today' => __('duo::ui.today'), 'clear' => __('duo::ui.clear'), 'locale' => str_replace('_', '-', $locale ?? app()->getLocale()), 'off' => $disabledDates];
@endphp
<x-duo::field :$label :$hint :error="$control->error" :for="$control->id" :$optional :class="$attributes->get('class')">
    <div class="duo-control" data-duo-date data-duo-texts="{{ json_encode($texts) }}">
        <input type="{{ $type }}" id="{{ $control->id }}" @if ($shown !== null) value="{{ $shown }}" @endif @if ($control->error) aria-invalid="true" @endif @if ($control->describedBy) aria-describedby="{{ $control->describedBy }}" @endif {{ $control->rest($attributes)->class('duo-input') }}>
        <button type="button" class="duo-icon-button" aria-haspopup="dialog" aria-expanded="false" aria-label="{{ $label === null ? '' : "{$label}: " }}{{ __($type === 'time' ? 'duo::ui.open_times' : 'duo::ui.open_calendar') }}" @disabled($attributes->get('disabled') || $attributes->get('readonly'))>{{ Icon::svg($type === 'time' ? 'schedule' : 'calendar_month') }}</button>
    </div>
</x-duo::field>
