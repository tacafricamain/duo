@php($canReveal = \Duo\Panels\Panel::get()->hasRevealablePasswords())
<x-duo::page :title="$heading" :$breadcrumbs :$actions>
    <form wire:submit="save" class="duo-stack">
        <x-duo::section :title="__('duo::panels.about_you')">
            <x-duo::input :label="__('duo::panels.name')" wire:model="name" autocomplete="name" required />
            <x-duo::input :label="__('duo::panels.email')" type="email" wire:model="email" autocomplete="email" required />
        </x-duo::section>
        <x-duo::section :title="__('duo::panels.password')" :description="__('duo::panels.password_hint')">
            <x-duo::input :label="__('duo::panels.new_password')" type="password" :revealable="$canReveal" wire:model="newPassword" autocomplete="new-password" optional />
        </x-duo::section>
        <x-duo::section :title="__('duo::panels.confirm_it_is_you')" :description="__('duo::panels.confirm_it_is_you_hint')">
            <x-duo::input :label="__('duo::panels.current_password')" type="password" :revealable="$canReveal" wire:model="currentPassword" autocomplete="current-password" optional />
        </x-duo::section>
        <div class="duo-row"><x-duo::button type="submit">{{ __('duo::panels.save') }}</x-duo::button></div>
    </form>
</x-duo::page>
