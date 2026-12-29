<x-duo::page :title="$heading" :breadcrumbs="$breadcrumbs ?? null" :$actions>
    <x-duo::search label="Search clients" wire:model.live="search" />
    <x-duo::list>
        @forelse ($clients as $client)
            <x-duo::list-row :name="$client->name" wire:key="client-{{ $client->id }}">
                {{ $client->name }}
                <x-slot:secondary>{{ $client->doctor->name ?? 'No doctor yet' }}</x-slot:secondary>
                <x-slot:end>
                    {{ $this->star->for($client) }}
                    {{ $this->archive->for($client) }}
                    {{ $this->more($client) }}
                </x-slot:end>
            </x-duo::list-row>
        @empty
            <x-duo::empty title="No clients found" picture="search" wire:key="none" />
        @endforelse
    </x-duo::list>
</x-duo::page>
