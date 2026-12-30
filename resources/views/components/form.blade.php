@props(['for', 'submit' => 'save', 'label' => null])
@php($form = $for instanceof \Duo\Schemas\Schema ? $for->view() : $for)
{{-- novalidate: the server checks everything, and a browser can't point at a field in a closed tab. --}}
<form wire:submit="{{ $submit }}" novalidate {{ $attributes->class('duo-form') }}>
    {{-- Livewire leaves a comment for every @if, also for one around the slot of the actions. --}}
    {{ $slot->hasActualContent() ? $slot : $form }}
    @if (isset($actions))
        <div class="duo-form-actions">{{ $actions }}</div>
    @elseif (! $form->hasWizard && $form->canSubmit)
        <div class="duo-form-actions"><x-duo::button type="submit">{{ $label ?? __('duo::forms.save') }}</x-duo::button></div>
    @endif
    @if ($form->warnsAboutUnsavedChanges)
        <div data-duo-leave="{{ json_encode(['id' => $form->id, 'path' => $form->path]) }}">
            <x-duo::dialog :title="__('duo::forms.leave_title')" size="sm">
                <p>{{ __('duo::forms.leave_text') }}</p>
                <x-slot:actions>
                    <x-duo::button variant="text" closes>{{ __('duo::forms.stay') }}</x-duo::button>
                    <x-duo::button data-duo-leave-now>{{ __('duo::forms.leave') }}</x-duo::button>
                </x-slot:actions>
            </x-duo::dialog>
        </div>
    @endif
</form>
