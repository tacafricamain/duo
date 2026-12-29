# Notifications

[All pages](../README.md)

Two kinds, described in the same way: a message at the bottom of the screen that goes away, and a list behind a bell for what someone may have missed.

## A message now

```php
use Duo\Notifications\Notification;

Notification::make('Client saved')->success()->send();
```

Call it anywhere: in a Livewire component, a controller, a listener. If the page is about to redirect, the message waits and appears on the next one. You don't have to think about which it is.

```php
Notification::make('Booking moved')
    ->text('Ngozi gets a text message about it.')
    ->warning()
    ->actions([
        Action::make('view')->url('/bookings/5'),
        Action::make('undo')->dispatch('booking-undo', ['id' => 5]),
    ])
    ->send();
```

| Method | |
|---|---|
| `text('...')` | A line below it |
| `success()`, `warning()`, `error()` | The tone, as a colour and an icon |
| `actions([...])` | Buttons. Each has a `url()` or a `dispatch()`: when someone presses it, the PHP that made it is long gone |
| `seconds(4)` | How long it stays. Without it: 6 seconds, or 10 if there is a button |
| `stays()` | Until someone closes it |
| `icon(...)` | For [the list](#the-list-behind-the-bell). Without it, it follows from the tone |

A Livewire component hears `dispatch('booking-undo', ...)` with `#[On('booking-undo')]`.

Messages stack, appear above open dialogs, and wait while someone points at one. Where they would cover the buttons of a dialog, they move to the top of the screen.

For an [action](../actions/actions.md#afterwards) you rarely need this: `successMessage('Client saved')` does it. To say more, give it a `Notification` in place of the text.

From JavaScript: [`Duo.snackbar(...)`](../livewire.md#messages).

## The list behind the bell

It uses Laravel's own notifications. Your user model needs the `Notifiable` trait, which it has in a new app, and there is one table to make:

```bash
php artisan make:notifications-table
php artisan migrate
```

Then turn it on in your panel:

```php
$panel->databaseNotifications();
```

And send something:

```php
Notification::make('Your export is ready')
    ->success()
    ->actions([Action::make('download')->url($export->url())])
    ->sendToDatabase($user);
```

`sendToDatabase()` takes one user or many. A bell at the top shows how many are unread. Behind it is a list for each day, in which people can mark them as read or unread, and remove them. Following a button marks its notification as read.

The list is only fetched when someone opens it, so it doesn't make your pages slower.

`duo:doctor` tells you if the table or the trait is missing.

### Notifications of your own

A notification class of your app can appear in the list too, for example because it is also an email. Put this in it:

```php
public function via(object $notifiable): array
{
    return ['mail', 'database'];
}

public function toDatabase(object $notifiable): array
{
    return Notification::make('New invoice')->text($this->invoice->number)->toArray();
}

public function databaseType(object $notifiable): string
{
    return StoredNotification::TYPE; // Duo\Notifications\StoredNotification
}
```

Others in the same table stay out of the list.

### Looking for new ones

An open page looks every 30 seconds. While nobody looks at the page, it waits.

```php
$panel->databaseNotificationsPolling(60); // seconds, or null for never
```

## At once, with broadcasting

If your app uses [Laravel's broadcasting](https://laravel.com/docs/broadcasting), notifications can arrive the moment they are sent.

1. Set up Laravel Echo as Laravel describes, so that there is a `window.Echo`. Load that script in your panel, for example with [`assets()`](../panels/panels.md#your-own-css-and-javascript).
2. Turn it on: `$panel->broadcasting()`.

```php
Notification::make('Ngozi has arrived')->broadcast($doctor); // only a message
Notification::make('Ngozi has arrived')->sendToDatabase($doctor, broadcast: true); // a message, and in the list
```

Duo listens on the private channel that Laravel uses for the notifications of a user, `App.Models.User.5`, or what `receivesBroadcastNotificationsOn()` of your model says. Who may listen to it is in your `routes/channels.php`, where a new app has that rule already.

Without broadcasting everything works as well, only up to 30 seconds later.
