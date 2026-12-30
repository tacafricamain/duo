# The pages of a resource

[Resources](resources.md)

A resource has three pages without saying so: `list`, `create` and `edit`. They work for every model. For another set, write them down:

```php
public static function getPages(): array
{
    return [
        'list' => ListRecords::class,
        'create' => CreateRecord::class,
        'view' => ViewRecord::class,
        'edit' => EditRecord::class,
    ];
}
```

These classes are in `Duo\Panels\Resources\Pages`:

| Class | Address | |
|---|---|---|
| `ListRecords` | `/clients` | The list |
| `CreateRecord` | `/clients/create` | A form for a new record |
| `ViewRecord` | `/clients/5` | The same form, and nothing in it can be changed |
| `EditRecord` | `/clients/5/edit` | The form for one that exists |
| `ManageRecords` | `/clients` | A list with dialogs, in the place of the four above |
| `EditSingleRecord` | `/company` | The form for [the only record](#only-one-record) |

A page that you leave out is gone, with the buttons that lead to it. Without `create` and `edit`, the buttons open dialogs instead, if the policy allows it.

## A page of your own

To change one page, make a class for it:

```bash
php artisan make:duo-page EditClient --resource=Client
```

The name says that it is the page `edit`. For another name, add `--type=edit`. The command shows what to add to the resource:

```php
public static function getPages(): array
{
    return [...parent::getPages(), 'edit' => ClientResource\Pages\EditClient::class];
}
```

### What happens when someone saves

Override one of these. You don't have to call the parent.

```php
// app/Duo/Admin/Resources/ClientResource/Pages/EditClient.php
namespace App\Duo\Admin\Resources\ClientResource\Pages;

use Duo\Panels\Resources\Pages\EditRecord;

class EditClient extends EditRecord
{
    protected function changeData(array $data): array
    {
        return [...$data, 'updated_by' => auth()->id()];
    }

    protected function beforeSave(array $data): void
    {
        if ($this->record->is_archived) {
            $this->fail('This client is archived. Take them out of the archive first.');
        }
    }

    protected function getSavedMessage(): string
    {
        return "{$this->record->name} is saved";
    }
}
```

In this order:

| Method | |
|---|---|
| `getFirstValues()` | Values for the form by the name of the field, before those of the record. For a new one: the date of today, or something from the address |
| `beforeFill()`, `afterFill()` | Around filling the form, when the page opens |
| `beforeValidate()`, `afterValidate()` | Around checking what someone typed |
| `changeData($data)` | Returns what is saved. The place for values that no field has |
| `beforeSave($data)` | Everything is checked, and nothing is saved |
| `saveRecord($record, $data)` | Saves it. Override it to use a class of your app instead |
| `afterSave($data)` | `$this->record` is saved, with its relationships |
| `getSavedMessage()` | The message at the bottom. Null says nothing. It can be a [notification](../notifications/notifications.md) |
| `getRedirectUrl()` | Where to go next. Null stays here |

- **`$this->fail('Why')`** stops it with a message, and `$this->halt()` without one. Nothing is saved.
- `beforeSave()`, `saveRecord()` and `afterSave()` are one database transaction. If one goes wrong, nothing is saved.
- `$this->record` is the record. It isn't public, so nothing of it is in the page unless a field or a view shows it.

### After adding a record

People go to the page that shows it, or else to the list. "Create and start another" stays, and empties the form. To keep some of the values for the next one, or to do without that button:

```php
class CreateClient extends CreateRecord
{
    protected static bool $startsAnother = true;

    protected function getKeptFields(): array
    {
        return ['doctor_id'];
    }
}
```

The panel can choose where people go for all its resources: [`resourceCreatePageRedirect()`](../panels/panels.md#resources).

### Other fields on one page

```php
protected function form(Form $form): Form
{
    return parent::form($form)->columns(1);
}
```

For one field, `visibleOn('create')`, `hiddenOn('view')` and `disabledOn('edit')` in the resource are shorter. The form of a new record is `create`, and the others are `edit` and `view`.

A form [in steps](../forms/layouts.md#steps) works here as well. Its last step has the button that saves.

### Buttons and title

```php
protected function getActions(): array
{
    return [Action::make('print')->url(route('clients.print', $this->record)), ...parent::getActions()];
}

protected function getTitle(): string
{
    return "File of {$this->record->name}";
}
```

`getActions()` are the buttons beside the title. Every page of a resource also has what [any page](../panels/pages.md) has: `$title`, `$width`, `getBreadcrumbs()`, `canAccess()`. The buttons below the form are `getSaveLabel()`, `getExtraButtons()` (labels, by the method they call) and `getCancelUrl()`.

`$ability` says what the policy has to allow for the page: `protected static string $ability = 'archive';`

## A page about one record

For anything else about a record, such as its history:

```bash
php artisan make:duo-page ClientHistory --resource=Client
```

```php
// app/Duo/Admin/Resources/ClientResource/Pages/ClientHistory.php
namespace App\Duo\Admin\Resources\ClientResource\Pages;

use Duo\Panels\Resources\Pages\RecordPage;

class ClientHistory extends RecordPage
{
    protected static string $view = 'duo.admin.resources.client-resource.pages.client-history';

    // What the policy has to allow.
    protected static string $ability = 'view';

    protected function getViewData(): array
    {
        return ['visits' => $this->record->visits()->latest()->limit(50)->get()];
    }
}
```

It is at `/clients/5/client-history`. For another address: `protected static string $slug = '{record}/history';`. The record is found through [`query()`](resources.md#which-records) on every request, so nobody gets to one they may not see.

A page about no record in particular extends `ResourcePage`: add `--type=other` to the command.

## Only one record

For settings, or the details of the company:

```php
public static function getPages(): array
{
    return ['edit' => EditSingleRecord::class];
}
```

It changes the first record of `query()`, or makes it when someone saves for the first time. It is called "Company" in the menu, and is at `/company`. `make:duo-resource Company --singular` writes this.
