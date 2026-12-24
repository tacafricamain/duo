<div data-duo-menu>
    <x-duo::icon-button icon="apps" size="lg" :label="__('duo::ui.apps')" />
    <div popover="manual" class="duo-menu duo-apps"><div>{{ $slot }}</div></div>
</div>
