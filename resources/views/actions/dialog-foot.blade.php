@if ($dialog->actions !== [])<div class="duo-dialog-more">@foreach ($dialog->actions as $action){{ $action }}@endforeach</div>@endif
<x-duo::button variant="text" closes>{{ $dialog->cancelLabel }}</x-duo::button>
@foreach ($dialog->extraSubmits as $call => $label)
    <x-duo::button variant="tonal" wire:key="submit-{{ $loop->index }}" wire:click="{{ $call }}">{{ $label }}</x-duo::button>
@endforeach
@if ($dialog->submitLabel !== null)<x-duo::button type="submit" wire:key="submit" :variant="$dialog->isDanger ? 'danger' : 'filled'">{{ $dialog->submitLabel }}</x-duo::button>@endif
