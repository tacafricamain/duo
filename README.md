# Duo

An admin framework for Laravel. Describe your resources, forms and tables in PHP and get a complete panel, then take over any screen with your own Blade file and keep the engine underneath.

> **Early days.** Panels work today, with a menu, a dashboard and everything for signing in. So do tables, forms, buttons, dialogs and notifications described in PHP, and more than 60 Blade components for the screens inside. Resources, which make a list and a form from one class, are next. Names may change before 1.0.

## Use it now

```bash
composer config repositories.duo vcs https://github.com/tacafricamain/duo
composer require "duo/duo:0.0.*"
php artisan duo:install
php artisan make:duo-user
```

Open `/admin` and sign in. Then add a page with `php artisan make:duo-page Clients`, and put this in its view:

```blade
<x-duo::page :title="$heading">
    <x-slot:actions><x-duo::button icon="add">Add client</x-duo::button></x-slot:actions>

    <x-duo::list>
        <x-duo::list-row name="Ngozi Okafor" href="/admin/clients/1">
            Ngozi Okafor
            <x-slot:secondary>0803 555 1200</x-slot:secondary>
            <x-slot:status><x-duo::chip tone="success" size="sm">Active</x-duo::chip></x-slot:status>
        </x-duo::list-row>
    </x-duo::list>
</x-duo::page>
```

That is a finished screen: light and dark, on a phone and with a keyboard, in your brand colour, with no Node or build step.

A table is a list of columns. People can search, sort and filter this one, and on a phone it is a list:

```php
protected function table(Table $table): Table
{
    return $table->query(Client::class)->columns([
        TextColumn::make('name')->avatar()->searchable()->sortable(),
        TextColumn::make('phone')->searchable(),
        TextColumn::make('doctor.name')->sortable(),
        TextColumn::make('balance')->money('NGN'),
        ToggleColumn::make('is_active'),
    ])->filters([
        SelectFilter::make('doctor_id')->relationship(),
    ])->rowActions([EditAction::make()->schema([TextInput::make('name')->required()]), DeleteAction::make()]);
}
```

A form is a list of fields. This one fills itself, checks what people type and saves it:

```php
protected function form(Form $form): Form
{
    return $form->model(Client::class)->schema([
        TextInput::make('name')->required(),
        TextInput::make('email')->email()->unique(),
        ToggleButtons::make('kind')->options(['person' => 'A person', 'company' => 'A company']),
        TextInput::make('company')->visibleWhen('kind', 'company'),
        Select::make('doctor_id')->relationship()->searchable(),
    ]);
}
```

So is a button, with its dialog, its permissions and an undo:

```php
protected function delete(DeleteAction $action): DeleteAction
{
    return $action->model(Client::class);
}
```

In the view, `{{ $this->delete->for($client) }}` draws it.

**[Read the documentation](docs/README.md)**, starting with [what Duo offers today](docs/what-duo-offers.md), [panels](docs/panels/panels.md), [tables](docs/tables/tables.md), [forms](docs/forms/forms.md) and [actions](docs/actions/actions.md). The components also work [without a panel](docs/installation.md#without-a-panel).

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
