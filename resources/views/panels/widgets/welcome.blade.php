@php($only = count(\Duo\Panels\Panel::all()) > 1 ? ' --panel='.$panel->getId() : '')
<div>
    <x-duo::card :title="$name ? __('duo::panels.welcome', ['name' => $name]) : __('duo::panels.welcome_nameless')" tinted>
        @if ($steps)
            {{-- Only for the developer, on their own computer. --}}
            <p>This is your panel. What to do next:</p>
            <ul class="duo-steps-list">
                <li>Add a page: <code>php artisan make:duo-page Reports{{ $only }}</code></li>
                <li>Add something to this dashboard: <code>php artisan make:duo-widget OpenOrders{{ $only }}</code></li>
                <li>Change the name, the colour and the menu in your panel provider, in <code>app/Providers/Duo</code></li>
                <li>Before you go live: <code>php artisan duo:doctor</code></li>
            </ul>
        @else
            <p>{{ __('duo::panels.welcome_text', ['panel' => $panel->getBrandName()]) }}</p>
        @endif
    </x-duo::card>
</div>
