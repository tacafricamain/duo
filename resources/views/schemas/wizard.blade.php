@use(Duo\Support\Icon)

{{-- resources/ts/forms/wizard.ts opens and closes the steps. The server always draws the first one, because it doesn't know which is open. --}}
<div class="duo-wizard" data-duo-wizard="{{ json_encode(['schema' => $schemaName, 'token' => $part->token, 'skippable' => $skippable, 'count' => __('duo::forms.step')]) }}">
    <ol class="duo-steps" aria-label="{{ $label }}">
        @foreach ($steps as $step)
            <li class="duo-step" wire:key="{{ $step['token'] }}" @if ($loop->first) aria-current="step" @endif data-duo-step="{{ $step['token'] }}" @if ($step['conditions'] !== []) data-duo-when="{{ json_encode($step['conditions']) }}" @endif @if ($step['hidden']) hidden @endif>
                <button type="button" id="{{ $step['id'] }}-title" @disabled(! $skippable && ! $loop->first)>
                    <span class="duo-step-mark">@if ($step['icon'] !== null){{ Icon::svg($step['icon']) }}@endif{{ Icon::svg('check', 'duo-step-check') }}</span>
                    {{ $step['label'] }}
                    @if ($step['errors'])<span class="duo-mistakes"><span class="duo-sr">({{ trans_choice('duo::forms.errors', $step['errors']) }})</span></span>@endif
                </button>
            </li>
        @endforeach
    </ol>
    {{ $inside() }}
    <div class="duo-wizard-foot">
        <x-duo::button variant="text" data-duo-step-back hidden>{{ __('duo::forms.back') }}</x-duo::button>
        <span role="status" data-duo-step-count></span>
        <x-duo::button data-duo-step-next>{{ __('duo::forms.next') }}</x-duo::button>
        @if ($canSubmit)
            @foreach ($extraSubmits as $call => $text)<x-duo::button variant="tonal" wire:click="{{ $call }}" data-duo-step-submit hidden>{{ $text }}</x-duo::button>@endforeach
            <x-duo::button type="submit" data-duo-step-submit hidden>{{ $submitLabel }}</x-duo::button>
        @endif
    </div>
</div>
