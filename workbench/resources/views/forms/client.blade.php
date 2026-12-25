<x-duo::page :title="$client->exists ? $client->name : 'New client'" description="A plain Livewire component with a form. No panel.">
    <x-slot:actions><x-duo::button href="/forms/wizard" variant="outlined" wire:navigate>In steps instead</x-duo::button></x-slot:actions>
    <x-duo::card>
        <x-duo::form :for="$this->form" label="Save client" />
    </x-duo::card>
</x-duo::page>
