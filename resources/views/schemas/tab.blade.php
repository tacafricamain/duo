{{-- The keyboard goes straight to the first field. --}}
<x-duo::tab-panel :name="$part->id" :$active tabindex="-1"><x-duo::fields :$columns>{{ $inside() }}</x-duo::fields></x-duo::tab-panel>
