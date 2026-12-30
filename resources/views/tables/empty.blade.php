@php($empty = $table->emptyState())
<x-duo::empty :title="$empty['title']" :picture="$empty['picture']">
    {{ $empty['text'] }}
    @if ($table->isNarrowed())
        <x-slot:actions><x-duo::button variant="tonal" wire:click="clearDuoFilters('{{ $table->name }}')">{{ __('duo::tables.clear_filters') }}</x-duo::button></x-slot:actions>
    @elseif (! $empty['actions']->isEmpty())
        <x-slot:actions>{{ $empty['actions'] }}</x-slot:actions>
    @endif
</x-duo::empty>
