# Duo

An admin framework for Laravel. Describe your resources, forms and tables in PHP and get a complete panel, then take over any screen with your own Blade file and keep the engine underneath.

> **Early days.** Panels work today, with a menu, a dashboard and everything for signing in. So do resources, which make a list and pages to add and change a record from one class, tables, forms, buttons, dialogs and notifications described in PHP, and more than 60 Blade components. File uploads, exports and tenants are still to come. Names may change before 1.0.

## Use it now

```bash
composer config repositories.duo vcs https://github.com/tacafricamain/duo
composer require "duo/duo:0.0.*"
php artisan duo:install
php artisan make:duo-user
```

Open `/admin` and sign in. Then, for a model that you have, with its table in the database:

```bash
php artisan make:duo-resource Client --generate
```

There is a list of clients now, and pages to add and to change one. It is one class, made from what is in your database, and yours to change:

```php
class ClientResource extends Resource
{
    protected static string $model = Client::class;

    public static function form(Form $form): Form
    {
        return $form->schema([
            TextInput::make('name')->required(),
            TextInput::make('email')->email()->unique(),
            Select::make('doctor_id')->relationship()->searchable(),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')->avatar()->searchable()->sortable(),
                TextColumn::make('doctor.name')->sortable(),
                TextColumn::make('balance')->money('NGN'),
                ToggleColumn::make('is_active'),
            ])
            ->filters([SelectFilter::make('doctor_id')->relationship()])
            ->rowActions([EditAction::make(), DeleteAction::make()]);
    }
}
```

Your [policies](docs/resources/resources.md#who-may-do-what) decide who sees and does what. On a phone the table is a list. It is light and dark, works with a keyboard, and is in your brand colour, with no Node or build step.

Not how you want a screen to look? Take it over:

```bash
php artisan duo:eject Client table
```

Now it is your own Blade file, and Duo still does the searching, the filters and the permissions.

## Without a resource

Every part works on its own as well, in any Livewire component. A form fills itself, checks what people type and saves it:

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

In the view, `{{ $this->delete->for($client) }}` draws it. For everything else there are more than 60 Blade components, such as `<x-duo::button icon="add">Add client</x-duo::button>`.

**[Read the documentation](docs/README.md)**, starting with [what Duo offers today](docs/what-duo-offers.md), [panels](docs/panels/panels.md), [resources](docs/resources/resources.md), [tables](docs/tables/tables.md), [forms](docs/forms/forms.md) and [actions](docs/actions/actions.md). The components also work [without a panel](docs/installation.md#without-a-panel).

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
