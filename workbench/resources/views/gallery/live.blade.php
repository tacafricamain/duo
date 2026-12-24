<x-duo::page title="Livewire" narrow>
    <x-slot:actions><x-duo::button variant="tonal" icon="refresh" wire:click="refresh">Refresh</x-duo::button></x-slot:actions>
    <p>Updates: <output>{{ $updates }}</output></p>
    <x-duo::card title="Values">
        <x-duo::fields :columns="2">
            <x-duo::select label="State" searchable wire:model.live="state" :options="$states" />
            <x-duo::select label="Languages" multiple wire:model.live="languages" :options="['en' => 'English', 'yo' => 'Yorùbá', 'ig' => 'Igbo']" />
            <x-duo::date label="Date" wire:model.live="date" />
            <x-duo::date label="Visit" type="datetime-local" wire:model.live="visit" />
            <x-duo::segmented label="Meeting" wire:model.live="kind" :options="['online' => 'Online', 'office' => 'In person']" />
            <x-duo::switch label="Reminders" wire:model.live="reminders" />
        </x-duo::fields>
        <p data-testid="values">{{ json_encode([$state, $languages, $date, $visit, $kind, $reminders], JSON_UNESCAPED_UNICODE) }}</p>
        <div><x-duo::button variant="outlined" wire:click="pickLagos">Set from the server</x-duo::button></div>
    </x-duo::card>
    <x-duo::card title="Tabs">
        <x-duo::tabs label="Live tabs" panels><x-duo::tab panel="one" active>One</x-duo::tab><x-duo::tab panel="two">Two</x-duo::tab></x-duo::tabs>
        <x-duo::tab-panel name="one" active>First.</x-duo::tab-panel><x-duo::tab-panel name="two">Second, after {{ $updates }} updates.</x-duo::tab-panel>
    </x-duo::card>
    <x-duo::card title="Rows">
        <x-slot:actions><x-duo::button icon="add" wire:click="edit">Add row</x-duo::button></x-slot:actions>
        <x-duo::list>
            @foreach ($rows as $row)
                <x-duo::list-row wire:key="row-{{ $row }}">Row {{ $row }}<x-slot:end><x-duo::icon-button icon="edit" label="Edit row {{ $row }}" wire:click="edit" /><x-duo::menu label="Actions for row {{ $row }}"><x-duo::menu-item icon="edit" wire:click="edit">Edit</x-duo::menu-item><x-duo::menu-item icon="delete" danger wire:click="$set('deleting', {{ $row }})">Delete</x-duo::menu-item></x-duo::menu></x-slot:end></x-duo::list-row>
            @endforeach
        </x-duo::list>
    </x-duo::card>
    <x-duo::card title="Kept through updates">
        <x-duo::search placeholder="Find a row" wire:model.live="search" />
        <x-duo::accordion title="Details">Open until you close it.</x-duo::accordion>
        <div><x-duo::link href="/examples/clients" wire:navigate>Go without reloading</x-duo::link></div>
    </x-duo::card>
    <x-duo::card title="Pages">
        <x-duo::list>@foreach ($clients as $client)<x-duo::list-row :name="$client['name']">{{ $client['name'] }}</x-duo::list-row>@endforeach</x-duo::list>
        <x-duo::pagination :pages="$clients" />
    </x-duo::card>

    <x-duo::dialog title="Add row" :open="$editing" wire:submit="save" wire:close="$set('editing', false)">
        <x-duo::input label="Name" wire:model="name" />
        <x-slot:actions><x-duo::button variant="text" closes>Cancel</x-duo::button><x-duo::button type="submit">Save row</x-duo::button></x-slot:actions>
    </x-duo::dialog>
    <x-duo::dialog title="Delete row {{ $deleting }}?" size="sm" :open="$deleting !== null" wire:close="$set('deleting', null)">
        <p>This can't be undone.</p>
        <x-slot:actions><x-duo::button variant="text" closes>Cancel</x-duo::button><x-duo::button variant="danger" wire:click="delete">Delete row</x-duo::button></x-slot:actions>
    </x-duo::dialog>
</x-duo::page>
