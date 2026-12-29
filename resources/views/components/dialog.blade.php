@use(Duo\Support\Icon)

@props(['title', 'id' => null, 'open' => false, 'size' => 'md', 'dismissible' => false])
@php
    // wire:submit or action on the dialog puts a form around its fields and buttons.
    $form = $attributes->whereStartsWith(['wire:submit', 'action', 'method', 'enctype']);
    $rest = $attributes->whereDoesntStartWith(['wire:submit', 'action', 'method', 'enctype']);
@endphp
{{-- The box around it tells the script when the server wants it open. While it is open, updates leave it open. --}}
<div data-duo-host @if ($id) wire:key="{{ $id }}-host" @endif @if ($open) data-duo-shown @endif style="display: contents">
    <dialog @if ($id) id="{{ $id }}" @endif aria-label="{{ $title }}" @if ($dismissible) data-duo-dismissible @endif {{ $rest->class(['duo-dialog', "is-{$size}" => $size !== 'md']) }}>
        @if ($form->isNotEmpty())<form {{ $form }}>@if ($form->has('action') && strtolower($form->get('method', 'get')) !== 'get')@csrf @endif @endif
        <div class="duo-dialog-head">
            <h2 class="duo-dialog-title">{{ $title }}</h2>
            <button type="button" class="duo-icon-button" aria-label="{{ __('duo::ui.close') }}" data-duo-close>{{ Icon::svg('close') }}</button>
        </div>
        <div class="duo-dialog-body">{{ $slot }}</div>
        @isset($actions)<div class="duo-dialog-actions">{{ $actions }}</div>@endisset
        @if ($form->isNotEmpty())</form>@endif
    </dialog>
</div>
