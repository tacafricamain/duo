<x-workbench::gallery title="Ngozi Okafor">
    <x-duo::page>
        <x-duo::breadcrumbs :items="['Clients' => '/examples/clients', 'Ngozi Okafor' => null]" />
        <div class="duo-row" style="gap: 1.25rem">
            <x-duo::avatar name="Ngozi Okafor" size="lg" />
            <div class="duo-stack" style="gap: 0.5rem; flex: 1">
                <x-duo::heading level="1" title="Ngozi Okafor" description="Client since March 2025"><x-duo::button variant="outlined" icon="call" href="tel:08035551200">Call</x-duo::button><x-duo::button icon="event">Book session</x-duo::button></x-duo::heading>
                <div class="duo-row"><x-duo::chip tone="success" size="sm">Active</x-duo::chip><x-duo::chip size="sm">Online</x-duo::chip></div>
            </div>
        </div>
        <x-duo::tabs label="Ngozi Okafor" panels><x-duo::tab panel="overview" active>Overview</x-duo::tab><x-duo::tab panel="sessions">Sessions</x-duo::tab><x-duo::tab panel="invoices">Invoices</x-duo::tab></x-duo::tabs>
        <x-duo::tab-panel name="overview" active>
            <div class="duo-stack">
                <div class="duo-grid" style="--duo-min: 13rem"><x-duo::stat label="Sessions" value="14" icon="event" /><x-duo::stat label="Next session" value="Thu, 14:00" icon="schedule" /><x-duo::stat label="Balance" value="₦25,000" icon="payments" tone="warning" note="Due 30 June" /></div>
                <div class="duo-grid">
                    <x-duo::card title="Contact"><x-duo::details><x-duo::detail label="Phone">0803 555 1200</x-duo::detail><x-duo::detail label="Email">ngozi@example.com</x-duo::detail><x-duo::detail label="Address">14 Example Close, Lekki</x-duo::detail></x-duo::details></x-duo::card>
                    <x-duo::card title="Coming up"><x-duo::list>@foreach (['2026-03-14' => 'Counselling', '2026-03-21' => 'Follow-up'] as $date => $kind)<x-duo::list-row><x-slot:start><x-duo::date-badge :$date /></x-slot:start>{{ $kind }}<x-slot:secondary>14:00, online</x-slot:secondary></x-duo::list-row>@endforeach</x-duo::list></x-duo::card>
                </div>
            </div>
        </x-duo::tab-panel>
        <x-duo::tab-panel name="sessions"><x-duo::empty title="No past sessions">They appear here after the first visit.</x-duo::empty></x-duo::tab-panel>
        <x-duo::tab-panel name="invoices"><x-duo::table label="Invoices"><x-slot:head><th>Number</th><th>Date</th><th class="is-number">Amount</th></x-slot:head><tr><td>1042</td><td>1 June 2026</td><td class="is-number">₦25,000</td></tr></x-duo::table></x-duo::tab-panel>
    </x-duo::page>
</x-workbench::gallery>
