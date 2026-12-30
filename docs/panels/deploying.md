# Commands and going live

[All documentation](../README.md)

## Is everything in order?

```bash
php artisan duo:doctor
```

It checks the styles and scripts, the address of every panel, who may enter, whether a policy says who may do what in each resource, the settings for passwords and email, the table for notifications, and says how to fix what it finds. Add `--live` to check on your own computer as if it were the live site.

## Before your site goes live

1. Your user model says [who may enter](users.md#who-may-enter).
2. `php artisan duo:doctor --live` finds nothing.
3. When you deploy, run `php artisan optimize`.

The last one is Laravel's own command. Duo adds its list of resources, pages and widgets to it, so that the live site doesn't search your folders on every request. After that, new ones only appear when you run it again. On your own computer, `php artisan optimize:clear` brings the search back.

```bash
composer install --no-dev --optimize-autoloader
php artisan migrate --force
php artisan optimize
```

Duo's routes can be cached, and it works with Laravel Octane.

## All commands

| Command | |
|---|---|
| `duo:install` | Copies styles and scripts, and makes the first panel. `--panel=staff` for another name than `admin` |
| `make:duo-panel customers` | Another panel |
| `make:duo-resource Client` | [A list, and pages to add and change a record](../resources/resources.md#your-first-resource). `--generate` writes fields and columns for what is in the database |
| `duo:eject Client table` | [Makes a screen of a resource your own Blade file](../resources/own-view.md): `table`, `form` or `view` |
| `make:duo-page Reports` | A page. `--cluster=Settings` puts it in a cluster, and `--resource=Client` makes it [a page of a resource](../resources/pages.md#a-page-of-your-own) |
| `make:duo-cluster Settings` | A cluster of pages |
| `make:duo-widget OpenOrders` | Something for the dashboard |
| `make:duo-form Client` | [A form](../forms/forms.md#in-a-class-of-its-own) to use in more than one place. `--generate` makes a field for what is in the database |
| `make:duo-field StarRating` | [A field of your own](../forms/custom-fields.md) for forms. It doesn't belong to a panel |
| `make:duo-table Clients` | [A table](../tables/tables.md#in-a-class-of-its-own). `--generate` makes a column for what is in the database |
| `make:duo-column Rating` | [A column of your own](../tables/custom.md) for tables |
| `make:duo-user` | Someone who can sign in |
| `duo:doctor` | Checks the setup |
| `duo:optimize`, `duo:optimize-clear` | Only Duo's part of `optimize` and `optimize:clear` |

With more than one panel, the `make:` commands ask which one you mean, or take `--panel=admin`. They never replace a file unless you add `--force`. `Shop/Orders` as a name puts the file in a folder.

### Your own templates

```bash
php artisan vendor:publish --tag=duo-stubs
```

The `make:` commands use the files in `stubs/duo` from then on.

## Other languages

```bash
php artisan vendor:publish --tag=duo-lang
```

All of Duo's texts are now in `lang/vendor/duo/en`. Copy that folder to the language you need and translate it. Duo follows the language of your app.
