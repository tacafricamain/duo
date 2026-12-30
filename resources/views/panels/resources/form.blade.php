{{-- The page for a new record, and the one to change a record. A view of your own from duo:eject gets the same. --}}
<x-duo::page :title="$heading" :$breadcrumbs :$actions>
    <x-duo::form :for="$form" submit="save">
        {{-- A form in steps has buttons of its own, below each step. --}}
        @if (! $form->hasWizard)
            <x-slot:actions><x-duo::form-buttons :label="$saveLabel" :extra="$extraButtons" :cancel="$cancelUrl" /></x-slot:actions>
        @endif
    </x-duo::form>
    @foreach ($tables ?? [] as $table){{ $table }}@endforeach
</x-duo::page>
