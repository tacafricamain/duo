<x-workbench::gallery title="Clients">
    <x-duo::page title="Clients" description="{{ $clients->total() }} people">
        <x-slot:actions><x-duo::button icon="add" opens="add-client">Add client</x-duo::button></x-slot:actions>
        <x-duo::search placeholder="Search by name or phone" />
        <x-duo::choice-chips name="status" value="all" :options="['all' => 'All', 'active' => 'Active', 'forms' => 'Awaiting forms', 'paused' => 'Paused']" aria-label="Status" />
        <x-duo::list>
            @foreach ($clients as $client)
                <x-duo::list-row href="/examples/client" :name="$client['name']">
                    {{ $client['name'] }}
                    <x-slot:secondary>{{ $client['phone'] }} · {{ $client['balance'] }}</x-slot:secondary>
                    <x-slot:status><x-duo::chip :tone="$client['tone']" size="sm">{{ $client['status'] }}</x-duo::chip></x-slot:status>
                    <x-slot:end>
                        <x-duo::menu label="Actions for {{ $client['name'] }}"><x-duo::menu-item icon="edit" opens="add-client">Edit</x-duo::menu-item><x-duo::menu-item icon="call" href="tel:{{ $client['phone'] }}">Call</x-duo::menu-item></x-duo::menu>
                    </x-slot:end>
                </x-duo::list-row>
            @endforeach
        </x-duo::list>
        <x-duo::pagination :pages="$clients" />
    </x-duo::page>
    <x-duo::dialog id="add-client" title="Add client" method="post" action="/gallery/saved">
        <x-duo::input label="Full name" name="full_name" required autocomplete="off" />
        <x-duo::input label="Phone" name="phone" type="tel" prefix="+234" />
        <x-duo::fields :columns="2"><x-duo::date label="Date of birth" name="born" /><x-duo::select label="State" name="state" searchable :options="\Workbench\App\Clients::states()" /></x-duo::fields>
        <x-duo::segmented label="Meets" name="meets" value="online" :options="['online' => 'Online', 'office' => 'In person']" />
        <x-duo::textarea label="Notes" name="notes" optional />
        <x-slot:actions><x-duo::button variant="text" closes>Cancel</x-duo::button><x-duo::button type="submit">Save client</x-duo::button></x-slot:actions>
    </x-duo::dialog>
</x-workbench::gallery>
