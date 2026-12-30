{{-- The page for a new record, and the one to change a record. A view of your own from duo:eject gets the same. --}}
<x-duo::page :title="$heading" :$breadcrumbs :$actions>
    <x-duo::form :for="$form" submit="save">
        @if (! $form->hasWizard)
            <x-slot:actions><x-duo::form-buttons :label="$saveLabel" :extra="$extraButtons" :cancel="$cancelUrl" /></x-slot:actions>
        @endif
    </x-duo::form>
</x-duo::page>
