<x-workbench::gallery title="Containers">
    <x-duo::page title="Containers" narrow>
        <x-duo::breadcrumbs :items="['Clients' => '/examples/clients', 'Ngozi Okafor' => '/examples/client', 'Edit' => null]" />
        <x-duo::card title="A card" description="With a description and an action."><x-slot:actions><x-duo::button variant="tonal" size="sm">Edit</x-duo::button></x-slot:actions> Anything goes in here.</x-duo::card>
        <div class="duo-grid"><x-duo::card title="Tinted" tinted>No outline.</x-duo::card><x-duo::card title="A link" href="/">The whole card can be clicked.</x-duo::card></div>
        <x-duo::card title="Logo"><x-duo::logo brand="Acme" /> <x-duo::logo brand="Acme" src="/examples/logo.svg" dark="/examples/logo-dark.svg" height="1.5rem" /></x-duo::card>
        <x-duo::card title="Steps"><x-duo::stepper label="Progress" :current="2" :steps="['Details', 'Plan', 'Payment']" /></x-duo::card>
        <x-duo::card title="Tabs">
            <x-duo::tabs label="Client" panels><x-duo::tab panel="summary" active icon="person">Summary</x-duo::tab><x-duo::tab panel="notes">Notes</x-duo::tab><x-duo::tab panel="files">Files</x-duo::tab></x-duo::tabs>
            <x-duo::tab-panel name="summary" active>The summary.</x-duo::tab-panel><x-duo::tab-panel name="notes">The notes.</x-duo::tab-panel><x-duo::tab-panel name="files">The files.</x-duo::tab-panel>
            <x-duo::tabs label="Pages"><x-duo::tab href="/gallery/containers">This page</x-duo::tab><x-duo::tab href="/">Start</x-duo::tab></x-duo::tabs>
        </x-duo::card>
        <x-duo::card title="Details">
            <x-duo::details><x-duo::detail label="Phone">0803 555 1200</x-duo::detail><x-duo::detail label="Address">14 Example Close, Lekki, Lagos</x-duo::detail><x-duo::detail label="Middle name"></x-duo::detail></x-duo::details>
        </x-duo::card>
        <x-duo::card title="Table" flush>
            <x-duo::table label="Invoices">
                <x-slot:head><th>Number</th><th>Client</th><th>Status</th><th class="is-number">Amount</th></x-slot:head>
                @foreach ([['1042', 'Ngozi Okafor', 'success', 'Paid', 25000], ['1043', 'Tunde Bakare', 'warning', 'Due soon', 40000], ['1044', 'Marta Kowalska', 'error', 'Overdue', 125000]] as [$number, $client, $tone, $status, $amount])
                    <tr><td>{{ $number }}</td><td>{{ $client }}</td><td><x-duo::chip :$tone size="sm">{{ $status }}</x-duo::chip></td><td class="is-number">₦{{ number_format($amount) }}</td></tr>
                @endforeach
            </x-duo::table>
        </x-duo::card>
        <div>
            <x-duo::accordion title="Can I change the plan later?" group="faq" open>Yes, at any time.</x-duo::accordion>
            <x-duo::accordion title="Do you give refunds?" group="faq">Within 14 days.</x-duo::accordion>
        </div>
    </x-duo::page>
</x-workbench::gallery>
