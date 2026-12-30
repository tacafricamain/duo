# Testing your panel

[All documentation](README.md)

A page of Duo is a Livewire component, so you test it with [Livewire's own tests](https://livewire.laravel.com/docs/testing). Duo adds methods to those, so that a test says what a person does: fill in, search, press. They do the same requests and the same checks as a browser. **A button that someone can't see can't be pressed in a test either.**

They work with Pest and with PHPUnit, for resources, pages, widgets and any component with a form, a table or actions.

## A resource

`make:duo-resource` writes tests like these. `ClientResource::page('edit')` is the page for Livewire.

```php
// tests/Feature/Duo/ClientResourceTest.php
use App\Duo\Admin\Resources\ClientResource;
use App\Models\Client;
use App\Models\User;
use Livewire\Livewire;

beforeEach(function () {
    $this->actingAs(User::factory()->create());
});

it('lists clients', function () {
    $clients = Client::factory()->count(3)->create();

    $this->get(ClientResource::getUrl())->assertOk();

    Livewire::test(ClientResource::page('list'))->assertSeeRecords($clients);
});

it('adds a client', function () {
    Livewire::test(ClientResource::page('create'))
        ->call('save')
        ->assertHasFormErrors(['name' => 'required'])
        ->fillForm(['name' => 'Ngozi Okafor'])
        ->call('save')
        ->assertHasNoFormErrors()
        ->assertNotified('Client created');

    $this->assertDatabaseHas(Client::class, ['name' => 'Ngozi Okafor']);
});

it('deletes a client', function () {
    $client = Client::factory()->create();

    Livewire::test(ClientResource::page('list'))
        ->callAction('delete', record: $client)
        ->assertDontSeeRecords($client);
});
```

`$this->get()` answers "403" until your user model says [who may enter](panels/users.md#who-may-enter). `Livewire::test()` is about one page, so it doesn't ask that.

A page about one record gets it by its name in the address: `Livewire::test(ClientResource::page('edit'), ['record' => $client])`. For a resource [inside another](resources/nested.md): `['doctor' => $doctor, 'record' => $client]`.

With more than one panel, say which one the test is in: `Panel::get('staff')->use();`

## Forms

| | |
|---|---|
| `fillForm(['name' => 'Ada'])` | Fills in fields. The others keep their value. Dates and enums can be given as they are, and a related record by its key |
| `assertFormSet(['name' => 'Ada'])` | What is in them now |
| `assertHasFormErrors(['name' => 'required'])` | That a field is wrong, and by which rule. `['name']` for any rule, and nothing for any field |
| `assertHasNoFormErrors()` | |
| `assertFieldShown('name')`, `assertFieldHidden('name')`, `assertFieldDisabled('name')` | |

`fillForm()` fails for a field that isn't shown or can't be changed. A second form in the same component: `fillForm([...], form: 'noteForm')`.

## Tables

| | |
|---|---|
| `assertSeeRecords($clients)`, `assertDontSeeRecords($client)` | What is on this page of the table. With `inOrder: true`: exactly these, in this order |
| `assertCountRecords(10)` | How many are on this page |
| `searchTable('ngozi')` | |
| `sortTable('name', descending: true)` | |
| `filterTable('kind', 'company')`, `clearTableFilters()` | |
| `openTableTab('open')`, `openTablePage(2)` | |

For a second table: `searchTable('ngozi', table: 'visits')`.

## Buttons and dialogs

| | |
|---|---|
| `callAction('edit', ['name' => 'Bola'], record: $client)` | Presses a button. If there is a dialog, fills it in and presses its button too |
| `callBulkAction('deleteBulk', $clients)` | For many. `'all'` in place of the records is everything that matches |
| `openAction('edit', record: $client)` | Only opens the dialog |
| `fillDialog([...])`, `submitDialog()`, `closeDialog()` | For the dialog on top |
| `assertHasDialogErrors(['name'])`, `assertDialogOpen()`, `assertNoDialogOpen()` | |
| `assertActionVisible('edit', record: $client)`, `assertActionHidden(...)`, `assertActionDisabled(...)` | What this person can do. The way to test your policies |
| `assertActionHasUrl('edit', $url, record: $client)` | For a button that is a link |

## Messages

`assertNotified('Client created')` and `assertNotNotified()`. Without a text it is about any message.
