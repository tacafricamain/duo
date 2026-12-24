<x-workbench::gallery title="Icons">
    <x-duo::page title="Icons" description="The ones that come with Duo. Add others with php artisan duo:icon.">
        <div class="duo-grid" style="--duo-min: 9rem">
            @foreach (\Duo\Support\Symbol::cases() as $symbol)
                <div class="duo-stack" style="justify-items: center; text-align: center"><x-duo::icon :name="$symbol" /><small class="duo-muted" style="overflow-wrap: anywhere">{{ $symbol->value }}</small></div>
            @endforeach
        </div>
    </x-duo::page>
</x-workbench::gallery>
