# Resources

[All documentation](../README.md)

A resource is everything about one of your models in a panel: a list, a page to add a record, one to change it, and one to look at it if you like. It is **one class**. You say which fields and which columns there are, and Duo makes the pages.

- [The pages, and what happens when someone saves](pages.md)
- [Resources inside each other, and pages beside a record](nested.md)
- [A screen as your own Blade file](own-view.md)
- [Testing](../testing.md)

## Your first resource

You need a panel, a model and its table in the database. Then:

```bash
php artisan make:duo-resource Client --generate
```

"Clients" is in the menu now. Open it, and add someone.

`--generate` looks at the table in the database. It writes a field and a column for what people may see, checks that fit (`maxLength(80)`, `unique()`), and filters. It leaves out what your model hides, everything that looks like a secret, and what it doesn't understand, such as JSON. A `hashed` password is a field in the form, and never in the list. It is a start: change it as you like.

The command writes up to three files:

| | |
|---|---|
| `app/Duo/Admin/Resources/ClientResource.php` | The resource |
| `app/Policies/ClientPolicy.php` | Who may do what. Only if the model has no policy yet. **At first everyone in the panel may do everything**, so go through it |
| `tests/Feature/Duo/ClientResourceTest.php` | A test for the list and for each page, in Pest or PHPUnit. Only if the model and your users have a factory |

This is a resource:

```php
// app/Duo/Admin/Resources/ClientResource.php
namespace App\Duo\Admin\Resources;

use App\Models\Client;
use Duo\Actions\DeleteAction;
use Duo\Actions\EditAction;
use Duo\Forms\Components\DatePicker;
use Duo\Forms\Components\Select;
use Duo\Forms\Components\TextInput;
use Duo\Forms\Form;
use Duo\Panels\Resources\Resource;
use Duo\Support\Symbol;
use Duo\Tables\Actions\DeleteBulkAction;
use Duo\Tables\Columns\TextColumn;
use Duo\Tables\Table;

class ClientResource extends Resource
{
    protected static string $model = Client::class;

    protected static Symbol $icon = Symbol::Group;

    public static function form(Form $form): Form
    {
        return $form->columns(2)->schema([
            TextInput::make('name')->required()->maxLength(80),
            TextInput::make('email')->email()->unique(),
            DatePicker::make('born_on')->label('Date of birth'),
            Select::make('doctor_id')->relationship('doctor', 'name')->searchable(),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')->searchable()->sortable(),
                TextColumn::make('email')->searchable(),
                TextColumn::make('doctor.name')->label('Doctor')->sortable(),
            ])
            ->defaultSort('name')
            ->rowActions([EditAction::make(), DeleteAction::make()])
            ->bulkActions([DeleteBulkAction::make()]);
    }
}
```

- `form()` is a [form](../forms/forms.md). The pages to add and to change a record both use it.
- `table()` is a [table](../tables/tables.md). A click on a row opens the record.
- The buttons know what to do. `EditAction` goes to the page to change the record, because there is one. Without that page it opens a dialog with the same fields.

### Other kinds

| Option | What you get |
|---|---|
| `--view` | Also a page to look at a record |
| `--simple` | One page: the list. Adding and changing happens in dialogs |
| `--singular` | One page for the only record there is, such as the details of the company |
| `--separate` | The form and the table in files of their own, for a long resource |
| `--parent=Doctor` | A resource [inside another](nested.md) |
| `--model=`, `--panel=`, `--force` | Another model than the name says, another panel, and replacing files that exist |

If your model uses `SoftDeletes`, the command adds a filter for deleted records, and buttons to restore them and to delete them for good.

### In the panel

A panel from `duo:install` finds everything in `app/Duo/Admin/Resources`. In an older panel, add one line to its provider:

```php
$panel->discoverResources();
```

For another folder, or by hand: [in the panel's settings](../panels/panels.md#resources).

## Who may do what

Duo asks the [policy](https://laravel.com/docs/authorization#creating-policies) of your model. For each page, for each button, and again when someone presses it.

| The policy has | It decides about |
|---|---|
| `viewAny` | The list, and the place in the menu |
| `create` | The page to add one, and the button "New" |
| `view` | The page to look at one |
| `update` | The page to change one |
| `delete`, `restore`, `forceDelete` | Those buttons |

**A policy that says nothing means no.** While you develop, Duo stops and says which method is missing. On the live site it refuses, and writes that in the log. `php artisan duo:doctor` finds these before your users do.

If everyone in the panel may do everything with it, you can do without a policy:

```php
protected static bool $needsPolicy = false;
```

`canAccess()` closes the whole resource, whatever the policy says:

```php
public static function canAccess(): bool
{
    return auth()->user()->is_manager;
}
```

## Which records

`query()` says which records there are for this user. **Everything finds its records here**: the list, the search, every page and every button. A record that is left out can't be reached, also not by typing its address.

```php
public static function query(): Builder
{
    return parent::query()->where('clinic_id', auth()->user()->clinic_id);
}
```

`table()` can only leave out more, with `modifyQuery()`. That is about what someone sees first, and not about what they may see.

For deleted records, `$findsDeleted = true` lets the pages about one record open them. The list has them with a [`TrashedFilter`](../tables/filters.md).

## Settings

All are optional. Write them as `protected static`, as in the example.

| Setting | |
|---|---|
| `$model` | The model. Without it: `App\Models\Client` for a `ClientResource` |
| `$label`, `$pluralLabel` | What people call one of them, and all of them: "patient", "patients". In small letters, because it is also used within sentences |
| `$recordTitle` | The attribute that says which record it is, for titles and messages. Without it: `name`, `full_name`, `title` or `label`, whichever there is |
| `$slug` | The address. Without it: `clients`, or `client` if there is [only one](pages.md#only-one-record) |
| `$needsPolicy` | [See above](#who-may-do-what) |
| `$findsDeleted` | Whether pages about one record also open those that were deleted |
| `$browsesRecords` | Buttons for the [previous and the next record](nested.md#previous-and-next) |
| `$icon`, `$navigationLabel`, `$navigationGroup`, `$navigationParent`, `$navigationSort`, `$inNavigation` | The place in the menu, as for [any page](../panels/navigation.md#pages-in-the-menu) |
| `$cluster` | The [cluster](../panels/pages.md#pages-that-belong-together) it is in |
| `$parent`, `$relationship` | The resource it is [a part of](nested.md) |
| `$subNavigationPosition` | Where the links [beside a record](nested.md#pages-beside-a-record) are |

If a value isn't fixed, use the method with the same name: `getLabel()`, `getSlug()`, `needsPolicy()`, `getNavigationLabel()`.

```php
public static function getRecordTitle(Model $record): string
{
    return "{$record->name} ({$record->number})";
}
```

## Links to a page

```php
ClientResource::getUrl();
ClientResource::getUrl('create');
ClientResource::getUrl('edit', ['record' => $client]);
ClientResource::getUrl(panel: 'staff');
```

The address has the route key of the model. If your model uses [another one](https://laravel.com/docs/routing#customizing-the-default-key-name), such as a slug, Duo does too.

To know whether someone may open a page before you link to it: `ClientResource::canOpen('edit', $client)`.
