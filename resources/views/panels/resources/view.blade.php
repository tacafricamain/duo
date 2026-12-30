{{-- The page that shows a record. --}}
<x-duo::page :title="$heading" :$breadcrumbs :$actions>
    <div class="duo-form">{{ $form }}</div>
    @foreach ($tables ?? [] as $table){{ $table }}@endforeach
</x-duo::page>
