<x-duo::page :title="$heading" :$breadcrumbs>
    <x-slot:actions><x-duo::button :href="\Workbench\App\Admin\Pages\ReturnedOrders::getUrl()" variant="outlined">Returned</x-duo::button></x-slot:actions>

    <form wire:submit="add" class="duo-row">
        <x-duo::input label="New order" wire:model="title" />
        <x-duo::button type="submit">Add</x-duo::button>
    </form>

    <x-duo::list>
        @foreach ($orders as $order)
            <x-duo::list-row icon="shopping_cart" wire:key="{{ $loop->index }}">{{ $order }}</x-duo::list-row>
        @endforeach
    </x-duo::list>

    <div class="duo-row">
        <x-duo::button variant="text" wire:click="fail(500)">Fail</x-duo::button>
        <x-duo::button variant="text" wire:click="fail(419)">Expire</x-duo::button>
    </div>
</x-duo::page>
