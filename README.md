# Duo

An admin framework for Laravel. Describe your resources, forms and tables in PHP and get a complete panel, then take over any screen with your own Blade file and keep the engine underneath.

> **Early days.** The design system works today: more than 60 Blade components for admin screens. The panel engine that will build whole screens from PHP is next. Names may change before 1.0.

## Use it now

```bash
composer config repositories.duo vcs https://github.com/tacafricamain/duo
composer require "duo/duo:0.0.*"
```

```blade
<x-duo::shell title="Clients" brand="My app">
    <x-slot:nav>
        <x-duo::nav-group>
            <x-duo::nav-item href="/clients" icon="group">Clients</x-duo::nav-item>
        </x-duo::nav-group>
    </x-slot:nav>

    <x-duo::page title="Clients">
        <x-duo::list>
            <x-duo::list-row name="Ngozi Okafor" href="/clients/1">
                Ngozi Okafor
                <x-slot:secondary>0803 555 1200</x-slot:secondary>
                <x-slot:status><x-duo::chip tone="success" size="sm">Active</x-duo::chip></x-slot:status>
            </x-duo::list-row>
        </x-duo::list>
    </x-duo::page>
</x-duo::shell>
```

That is a finished screen: light and dark, on a phone and with a keyboard, in your brand colour, with no Node or build step.

**[Read the documentation](docs/README.md)**, starting with [what Duo offers today](docs/what-duo-offers.md) and [your first screen](docs/first-screen.md).

## The plan

- Everything Filament does, listed feature by feature in [docs/FILAMENT-PARITY.md](docs/FILAMENT-PARITY.md)
- Take over any generated screen with your own Blade file, and keep the engine
- Free, all of it

[ROADMAP.md](ROADMAP.md) has the phases, the architecture and what the code will look like. The riskiest ideas are already [proven](docs/PROTOTYPE-FINDINGS.md).

## Built with

PHP 8.3+, Laravel 13+, Livewire 4.

## Helping out

[CONTRIBUTING.md](CONTRIBUTING.md) explains how to set it up and which checks to run. Report security problems [privately](SECURITY.md).

## Licence

[MIT](LICENSE). Bundled fonts and icons have [their own licences](THIRD_PARTY_NOTICES.md). Duo is not affiliated with Laravel or Filament.
