<x-duo::page title="Every action" description="Buttons, dialogs and messages described in PHP, in one Livewire component.">
    <x-slot:actions><x-duo::actions :actions="$rows['top']" /></x-slot:actions>
    <p class="duo-muted" data-testid="last">Clicks: {{ $clicks }}. The last one was {{ $last }}.</p>
    @foreach (['looks' => 'How they look', 'groups' => 'In groups', 'dialogs' => 'With a dialog', 'messages' => 'Messages'] as $row => $title)
        <x-duo::card :$title><x-duo::actions :actions="$rows[$row]" /></x-duo::card>
    @endforeach
    <x-duo::card><x-duo::form :for="$this->form" /></x-duo::card>
</x-duo::page>
