@php($settings = ['attributes' => $field->attributes, 'label' => $field->label, 'hint' => $field->hint, 'error' => $field->error, 'optional' => $field->optional, 'options' => $options, 'disabledOptions' => $disabledOptions, 'icons' => $icons, 'multiple' => $multiple, 'value' => $field->state])
@if ($grouped)
    <x-duo::segmented :attributes="new \Illuminate\View\ComponentAttributeBag($settings)" />
@else
    <x-duo::choice-chips :attributes="new \Illuminate\View\ComponentAttributeBag([...$settings, 'tones' => $tones])" />
@endif
