{{-- A page of a panel that only has tables: Page with WithTables, and no $view. --}}
<x-duo::page :title="$heading" :breadcrumbs="$breadcrumbs ?? null" :$actions>
    @foreach ($tables as $table){{ $table }}@endforeach
</x-duo::page>
