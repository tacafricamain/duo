<x-workbench::gallery title="Dialogs and menus">
    <x-duo::page title="Dialogs and menus" narrow>
        <x-duo::card title="Dialogs">
            <div class="duo-row">
                <x-duo::button opens="new-client">New client</x-duo::button>
                <x-duo::button variant="outlined" opens="question">Delete…</x-duo::button>
                <x-duo::button variant="outlined" opens="long">A long one</x-duo::button>
                <x-duo::button variant="outlined" opens="full">Full screen</x-duo::button>
            </div>
        </x-duo::card>
        <x-duo::card title="Sheets">
            <div class="duo-row">
                <x-duo::button variant="outlined" opens="notifications" icon="notifications">Notifications</x-duo::button>
                <x-duo::button variant="outlined" opens="filters" icon="filter_list">Filters</x-duo::button>
            </div>
        </x-duo::card>
        <x-duo::card title="Menus and tooltips">
            <div class="duo-row">
                <x-duo::menu label="Actions for Ngozi">
                    <x-duo::menu-item icon="edit" opens="new-client">Edit</x-duo::menu-item>
                    <x-duo::menu-item icon="print">Print</x-duo::menu-item>
                    <x-duo::menu-item icon="archive" disabled>Archive</x-duo::menu-item>
                    <hr>
                    <x-duo::menu-item icon="delete" danger opens="question">Delete</x-duo::menu-item>
                </x-duo::menu>
                <x-duo::menu><x-slot:trigger><x-duo::button variant="outlined" icon-end="keyboard_arrow_down">Export</x-duo::button></x-slot:trigger><x-duo::menu-item>Excel</x-duo::menu-item><x-duo::menu-item>PDF</x-duo::menu-item></x-duo::menu>
                <x-duo::tooltip text="Counted every night"><x-duo::button variant="text">Point at me</x-duo::button></x-duo::tooltip>
            </div>
        </x-duo::card>
        <x-duo::card title="Messages">
            <div class="duo-row">
                <x-duo::button variant="outlined" onclick="Duo.snackbar('Copied')">Simple</x-duo::button>
                <x-duo::button variant="outlined" onclick="Duo.snackbar({ message: 'Client deleted', action: { label: 'Undo', run: () => Duo.snackbar({ message: 'Restored', tone: 'success' }) } })">With undo</x-duo::button>
                <form method="post" action="/gallery/saved">@csrf<x-duo::button variant="outlined" type="submit">After a redirect</x-duo::button></form>
            </div>
        </x-duo::card>
    </x-duo::page>

    <x-duo::dialog id="new-client" title="New client" method="post" action="/gallery/saved">
        <x-duo::fields :columns="2">
            <x-duo::input label="First name" name="first" required /><x-duo::input label="Last name" name="last" required />
            <x-duo::select label="State" name="dialog_state" searchable :options="\Workbench\App\Clients::states()" />
            <x-duo::date label="Date of birth" name="dialog_born" />
        </x-duo::fields>
        <x-slot:actions><x-duo::button variant="text" closes>Cancel</x-duo::button><x-duo::button variant="outlined" opens="question">Ask first</x-duo::button><x-duo::button type="submit">Save client</x-duo::button></x-slot:actions>
    </x-duo::dialog>
    <x-duo::dialog id="question" title="Delete this client?" size="sm" dismissible>
        <p>Their notes and invoices go too. You can restore them for 30 days.</p>
        <x-slot:actions><x-duo::button variant="text" closes>Cancel</x-duo::button><x-duo::button variant="danger" closes onclick="Duo.snackbar('Client deleted')">Delete client</x-duo::button></x-slot:actions>
    </x-duo::dialog>
    <x-duo::dialog id="long" title="Terms" size="lg">@for ($part = 1; $part <= 30; $part++)<p>{{ $part }}. A paragraph that makes this dialog long, so that only the middle of it scrolls.</p>@endfor<x-slot:actions><x-duo::button closes>I have read it</x-duo::button></x-slot:actions></x-duo::dialog>
    <x-duo::dialog id="full" title="A full screen" size="full"><p>For things that need all the room.</p></x-duo::dialog>
    <x-duo::sheet id="notifications" title="Notifications"><p class="duo-muted">Today</p><x-duo::list><x-duo::list-row icon="event">Booking confirmed<x-slot:secondary>10 minutes ago</x-slot:secondary></x-duo::list-row></x-duo::list></x-duo::sheet>
    <x-duo::sheet id="filters" title="Filters" side="bottom"><x-duo::choice-chips label="Status" name="filter" :options="['all' => 'All', 'active' => 'Active']" value="all" /><x-slot:actions><x-duo::button closes>Show 42 clients</x-duo::button></x-slot:actions></x-duo::sheet>
</x-workbench::gallery>
