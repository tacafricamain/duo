# Resources inside each other, and pages beside a record

[Resources](resources.md)

## A resource inside another

A doctor has clients. To see and change those from the page of the doctor:

```bash
php artisan make:duo-resource Client --parent=Doctor --generate
```

```php
class ClientResource extends Resource
{
    protected static string $parent = DoctorResource::class;

    protected static string $relationship = 'clients';
}
```

The list is at `/doctors/3/clients`, and a client at `/doctors/3/clients/5/edit`.

- **Only the clients of that doctor are there.** Changing the numbers in the address doesn't get anyone further.
- A new client belongs to the doctor by itself. The form doesn't need that field.
- Whoever may not `view` the doctor doesn't see the clients either.
- The path at the top of the page leads back: Doctors › Dr Bello › Clients.

`$relationship` is the name of the relationship in the model of the parent. Without it: the plural of the model, as here. It can be a `hasMany`, a `morphMany` or a `belongsToMany`. With `hasManyThrough` you can look, and not add.

It isn't in the menu, because it needs a doctor. [Link to it](#pages-beside-a-record) from there. Inside a page of yours, `$this->parent` is the doctor.

They can go deeper: a resource whose parent has a parent. More than two is hard to follow for the people who use it.

## Pages beside a record

These links are beside every page about one record. On a phone they are above it.

```php
public static function getRecordPages(): array
{
    return ['view', 'edit', 'history', ClientVisitResource::class];
}
```

A name of one of its pages, a resource that is inside this one, or a `NavigationItem` for a link of your own. What someone may not open isn't there.

Where they are: `protected static SubNavigationPosition $subNavigationPosition = SubNavigationPosition::Top;`

## Previous and next

```php
protected static bool $browsesRecords = true;
```

Now the pages about one record have two arrows. They follow the list as this person left it: the same search, filters and order. If the record wasn't in that list, they aren't there.

It covers the records that were on the screen. After the last of those there is no next one until they go on in the list.
