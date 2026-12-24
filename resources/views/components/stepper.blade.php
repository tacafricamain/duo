@use(Duo\Support\Icon)

@props(['steps', 'current' => 1, 'label' => null])
<ol {{ $attributes->class('duo-steps') }} @if ($label) aria-label="{{ $label }}" @endif>
    @foreach (array_values($steps) as $index => $step)
        <li @class(['duo-step', 'is-done' => $index + 1 < $current]) @if ($index + 1 === (int) $current) aria-current="step" @endif><span>@if ($index + 1 < $current){{ Icon::svg('check') }}<span class="duo-sr">{{ __('duo::ui.step_done') }}</span>@else{{ $index + 1 }}@endif</span>{{ $step }}</li>
    @endforeach
</ol>
