<div>
    <x-duo::card title="Open orders">
        <x-duo::stat label="To send" :value="$count" icon="shopping_cart" />
        <div class="duo-row"><x-duo::button variant="text" wire:click="refresh">Refresh</x-duo::button></div>
    </x-duo::card>
</div>
