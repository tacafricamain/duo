@props(['title', 'description' => null])
{{-- The frame around every gallery page. --}}
<x-duo::shell :$title brand="Duo" home="/" :theme="request('theme')" :dir="request('dir')" :color="request('color')">
    <x-slot:head><style>/* Stands in for an app's own CSS, which must always win over Duo's. */ .app-override { position: static; }</style></x-slot:head>
    <x-slot:search><x-duo::search label="Search the gallery" /></x-slot:search>
    <x-slot:end>
        <x-duo::apps>
            <x-duo::app-tile href="/examples/clients" icon="group">Clients</x-duo::app-tile>
            <x-duo::app-tile href="/examples/client" icon="person">Profile</x-duo::app-tile>
            <x-duo::app-tile href="/examples/focus" icon="edit_note">Focus</x-duo::app-tile>
            <x-duo::app-tile href="/examples/sign-in" icon="login">Sign in</x-duo::app-tile>
        </x-duo::apps>
        <x-duo::account-menu name="Ada Example" email="ada@example.com" role="Administrator" themes>
            <x-duo::menu-item icon="person" href="/examples/client">Your profile</x-duo::menu-item>
            <x-duo::menu-item icon="logout">Sign out</x-duo::menu-item>
        </x-duo::account-menu>
    </x-slot:end>
    <x-slot:nav>
        <x-duo::nav-group>
            <x-duo::nav-item href="/" icon="home">Start</x-duo::nav-item>
        </x-duo::nav-group>
        <x-duo::nav-group label="Components">
            <x-duo::nav-item href="/gallery/buttons" icon="touch_app">Buttons</x-duo::nav-item>
            <x-duo::nav-item href="/gallery/status" icon="info">Status</x-duo::nav-item>
            <x-duo::nav-item href="/gallery/fields" icon="edit">Fields</x-duo::nav-item>
            <x-duo::nav-item href="/gallery/choices" icon="check_circle">Choices</x-duo::nav-item>
            <x-duo::nav-item href="/gallery/pickers" icon="calendar_month">Select and dates</x-duo::nav-item>
            <x-duo::nav-item href="/gallery/containers" icon="dashboard">Containers</x-duo::nav-item>
            <x-duo::nav-item href="/gallery/overlays" icon="chat">Dialogs and menus</x-duo::nav-item>
            <x-duo::nav-item href="/gallery/icons" icon="star">Icons</x-duo::nav-item>
            <x-duo::nav-item href="/gallery/live" icon="sync" badge="4">Livewire</x-duo::nav-item>
        </x-duo::nav-group>
        <x-duo::nav-group label="Forms">
            <x-duo::nav-item href="/forms/fields" icon="edit">Every field</x-duo::nav-item>
            <x-duo::nav-item href="/forms/client" icon="person">Client</x-duo::nav-item>
            <x-duo::nav-item href="/forms/wizard" icon="list">In steps</x-duo::nav-item>
        </x-duo::nav-group>
        <x-duo::nav-group label="Actions">
            <x-duo::nav-item href="/actions/every" icon="touch_app">Every action</x-duo::nav-item>
            <x-duo::nav-item href="/actions/clients" icon="group">On a list</x-duo::nav-item>
        </x-duo::nav-group>
        <x-duo::nav-group label="Tables">
            <x-duo::nav-item href="/tables/every" icon="table_rows">Every table</x-duo::nav-item>
            <x-duo::nav-item href="/tables/visits" icon="calendar_month">Visits</x-duo::nav-item>
        </x-duo::nav-group>
        <x-duo::nav-group label="Example screens">
            <x-duo::nav-item href="/examples/clients" icon="group">Clients</x-duo::nav-item>
            <x-duo::nav-item href="/examples/client" icon="person">Profile</x-duo::nav-item>
            <x-duo::nav-item href="/examples/focus" icon="edit_note">Focus layout</x-duo::nav-item>
            <x-duo::nav-item href="/examples/sign-in" icon="login">Sign in</x-duo::nav-item>
        </x-duo::nav-group>
    </x-slot:nav>
    <x-slot:bottom>
        <x-duo::bottom-item href="/" icon="home">Start</x-duo::bottom-item>
        <x-duo::bottom-item href="/gallery/fields" icon="edit">Fields</x-duo::bottom-item>
        <x-duo::bottom-item href="/gallery/overlays" icon="chat">Dialogs</x-duo::bottom-item>
        <x-duo::bottom-item href="/examples/clients" icon="group">Clients</x-duo::bottom-item>
    </x-slot:bottom>
    {{ $slot }}
</x-duo::shell>
