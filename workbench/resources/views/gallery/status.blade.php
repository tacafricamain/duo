<x-workbench::gallery title="Status">
    <x-duo::page title="Status" narrow>
        <x-duo::card title="Chips">
            <div class="duo-row">
                <x-duo::chip>Draft</x-duo::chip>
                <x-duo::chip tone="primary">New</x-duo::chip>
                <x-duo::chip tone="success" icon="check">Paid</x-duo::chip>
                <x-duo::chip tone="warning" icon="schedule">Due soon</x-duo::chip>
                <x-duo::chip tone="error" icon="error">Overdue</x-duo::chip>
                <x-duo::chip tone="success" size="sm">Small</x-duo::chip>
                <x-duo::chip href="/">A link</x-duo::chip>
                <x-duo::chip>Lagos<x-slot:remove onclick="this.parentElement.remove()"></x-slot:remove></x-duo::chip>
            </div>
        </x-duo::card>
        <x-duo::card title="Badges, pictures and dates">
            <div class="duo-row">
                <x-duo::badge label="unread messages">12</x-duo::badge>
                <x-duo::badge tone="primary">3</x-duo::badge>
                <x-duo::badge tone="success">On</x-duo::badge>
                <x-duo::avatar name="Ngozi Okafor" size="sm" /><x-duo::avatar name="Ẹniọlá Adéṣínà" /><x-duo::avatar name="Tunde Bakare" size="lg" />
                <x-duo::date-badge date="2026-03-14" />
            </div>
        </x-duo::card>
        <x-duo::card title="Meters">
            <x-duo::meter label="Storage" :value="64" />
            <x-duo::meter label="Sessions used" :value="9" :max="10" text="9 of 10" tone="warning" />
            <x-duo::meter label="Profile complete" :value="100" tone="success" />
        </x-duo::card>
        <x-duo::callout>Clients can book online from Monday.</x-duo::callout>
        <x-duo::callout tone="success" title="Backup finished">Everything was saved at 02:00.</x-duo::callout>
        <x-duo::callout tone="warning" title="Your plan ends soon">Renew before 30 June to keep your data. <a href="/">Renew</a></x-duo::callout>
        <x-duo::callout tone="error" title="The payment failed">The bank refused the card. Try another one.</x-duo::callout>
        <x-duo::banner tone="warning" label="Maintenance">Maintenance tonight from 22:00 to 23:00.<x-slot:actions><x-duo::button variant="text" size="sm">Details</x-duo::button></x-slot:actions></x-duo::banner>
        <x-duo::card title="Loading">
            <div class="duo-row"><x-duo::spinner /><x-duo::spinner size="sm" /></div>
            <x-duo::skeleton circle /><x-duo::skeleton :lines="3" />
        </x-duo::card>
        <div class="duo-grid">
            <x-duo::card><x-duo::empty title="No clients yet">Add your first client to start booking.<x-slot:actions><x-duo::button icon="add">Add client</x-duo::button></x-slot:actions></x-duo::empty></x-duo::card>
            <x-duo::card><x-duo::empty title="Nothing found" picture="search">Try another name or number.</x-duo::empty></x-duo::card>
            <x-duo::card><x-duo::empty title="All done" picture="done">You have no open tasks.</x-duo::empty></x-duo::card>
        </div>
    </x-duo::page>
</x-workbench::gallery>
