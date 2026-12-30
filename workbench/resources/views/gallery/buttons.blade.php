<x-workbench::gallery title="Buttons">
    <x-duo::page title="Buttons" narrow>
        <x-duo::card title="Kinds">
            <div class="duo-row">
                <x-duo::button icon="add">Add client</x-duo::button>
                <x-duo::button variant="tonal">Tonal</x-duo::button>
                <x-duo::button variant="outlined">Outlined</x-duo::button>
                <x-duo::button variant="text">Text</x-duo::button>
                <x-duo::button variant="danger" icon="delete">Delete</x-duo::button>
                <x-duo::button href="/" variant="outlined" icon-end="open_in_new">A link</x-duo::button>
            </div>
        </x-duo::card>
        <x-duo::card title="Sizes">
            <div class="duo-row"><x-duo::button size="sm">Small</x-duo::button><x-duo::button>Normal</x-duo::button><x-duo::button size="lg">Large</x-duo::button></div>
        </x-duo::card>
        <x-duo::card title="States">
            <div class="duo-row">
                <x-duo::button disabled>Disabled</x-duo::button>
                <x-duo::button variant="outlined" disabled>Disabled</x-duo::button>
                <x-duo::button href="/" disabled>Disabled link</x-duo::button>
                <x-duo::button busy>Saving</x-duo::button>
                <x-duo::button variant="tonal" busy>Saving</x-duo::button>
            </div>
        </x-duo::card>
        <x-duo::card title="Icon buttons" description="The label is read aloud and shown when you point at the button.">
            <div class="duo-row">
                <x-duo::icon-button icon="edit" label="Edit" />
                <x-duo::icon-button icon="print" label="Print" variant="tonal" />
                <x-duo::icon-button icon="delete" label="Delete" variant="danger" />
                <x-duo::icon-button icon="refresh" label="Refresh" size="sm" />
                <x-duo::icon-button icon="settings" label="Settings" size="lg" href="/" />
                <x-duo::icon-button icon="share" label="Share" disabled />
            </div>
        </x-duo::card>
        <x-duo::card title="Together">
            <x-duo::button-group label="Text size">
                <x-duo::button variant="outlined">Small</x-duo::button><x-duo::button variant="outlined">Medium</x-duo::button><x-duo::button variant="outlined">Large</x-duo::button>
            </x-duo::button-group>
        </x-duo::card>
        <x-duo::card title="Below a form">
            <div class="duo-row"><x-duo::form-buttons label="Save client" :extra="['another' => 'Save and add another']" cancel="/" /></div>
        </x-duo::card>
        <x-duo::card title="Floating">
            <div class="duo-row"><x-duo::fab label="New message" icon="edit" :fixed="false" /><x-duo::fab label="Add client" extended :fixed="false" /></div>
        </x-duo::card>
    </x-duo::page>
    <x-duo::fab label="Add" />
</x-workbench::gallery>
