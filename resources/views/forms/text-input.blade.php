<x-duo::input :attributes="$field->attributes" :label="$field->label" :hint="$field->hint" :error="$field->error" :optional="$field->optional" :$type :$icon :$prefix :$suffix :$suggestions :$count :$copyable :$revealable>
    @if ($actions !== [])
        <x-slot:actions>@foreach ($actions as $action){{ $action }}@endforeach</x-slot:actions>
    @endif
</x-duo::input>
