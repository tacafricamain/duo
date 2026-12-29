@php
    $id = "duo-dialog-{$dialog->id}";
    $sends = $dialog->submitLabel !== null || ($dialog->form?->hasWizard && $dialog->form->canSubmit);
    $hasFoot = $dialog->submitLabel !== null || $dialog->actions !== [] || ! $sends;
    $attributes = Duo\Ui\Attributes::make([
        'wire:key' => $id,
        'wire:close' => "closeDuoDialog('{$dialog->id}')",
        'wire:submit' => $sends ? "submitDuoDialog('{$dialog->id}')" : null,
        // Screen readers read the question at once, and not only the title.
        'role' => $dialog->isQuestion ? 'alertdialog' : null,
        'aria-describedby' => $dialog->text === null ? null : "{$id}-text",
    ]);
@endphp
@if ($dialog->side === null)
    <x-duo::dialog :title="$dialog->title" :$id open :size="$dialog->size" :dismissible="$dialog->isDismissible" :$attributes>
        @include('duo::actions.dialog-body')
        @if ($hasFoot)
            <x-slot:actions>@include('duo::actions.dialog-foot')</x-slot:actions>
        @endif
    </x-duo::dialog>
@else
    <x-duo::sheet :title="$dialog->title" :$id open :side="$dialog->side" :dismissible="$dialog->isDismissible" :$attributes>
        @include('duo::actions.dialog-body')
        @if ($hasFoot)
            <x-slot:actions>@include('duo::actions.dialog-foot')</x-slot:actions>
        @endif
    </x-duo::sheet>
@endif
