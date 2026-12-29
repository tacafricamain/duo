<x-duo::select :attributes="$field->attributes" :label="$field->label" :hint="$field->hint" :error="$field->error" :optional="$field->optional" :placeholder="$field->attributes->get('placeholder')" :$options :$disabledOptions :$multiple :$searchable :$remote :value="$field->state">
    @if ($actions !== [])
        <x-slot:actions>@foreach ($actions as $action){{ $action }}@endforeach</x-slot:actions>
    @endif
</x-duo::select>
