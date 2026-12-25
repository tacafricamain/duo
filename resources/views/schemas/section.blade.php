<x-duo::section :$title :$description :$icon :$level :$columns :$collapsible :$collapsed :$errors>
    @if ($end !== null)
        <x-slot:actions>{{ $end }}</x-slot:actions>
    @endif
    {{ $inside() }}
</x-duo::section>
