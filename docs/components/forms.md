# Form components

[All components](../README.md)

These are the parts to write a form with yourself, in Blade. To describe a form in PHP and have it checked and saved, see [forms in PHP](../forms/forms.md).

```blade
<form method="post" action="/clients" class="duo-stack">
    @csrf
    <x-duo::input label="Full name" name="name" :value="$client->name" hint="As it is on the ID card." />
    <x-duo::select label="State" name="state" searchable :options="$states" :value="$client->state" />
    <x-duo::date label="Date of birth" name="born" :value="$client->born" optional />
    <x-duo::button type="submit">Save client</x-duo::button>
</form>
```

If validation fails, the error appears under its field and what was typed is still there. With Livewire, use `wire:model` in place of `name` and `:value`. See [Livewire](../livewire.md#fields).

## Settings that every field has

| Setting | |
|---|---|
| `label` | The text above it |
| `hint` | Small text below it |
| `error` | An error to show. Found by itself through `name` or `wire:model` |
| `optional` | Adds "(optional)" to the label |
| `value` | The current value. Ignored after a failed submit, and with `wire:model` |
| `id` | Only needed if a page has two fields with the same name |
| `class` | Goes on the whole field. `is-full` makes it as wide as all columns |

Anything else, such as `required`, `disabled`, `placeholder`, `autocomplete` or `maxlength`, goes to the input itself.

## Text

### `<x-duo::input>`

```blade
<x-duo::input label="Email" name="email" type="email" icon="mail" placeholder="name@example.com" />
<x-duo::input label="Fee" name="fee" inputmode="decimal" prefix="₦" suffix="per session" />
<x-duo::input label="Password" name="password" type="password" autocomplete="new-password" />
```

| Setting | Default | |
|---|---|---|
| `type` | `text` | Any HTML type. A `password` gets a button to show it, and is never filled in again |
| `icon`, `prefix`, `suffix` | | Before and after the text |
| `revealable` | `true` | `false` leaves out the button that shows a password |
| `copyable` | `false` | Adds a button that copies the text |
| `suggestions` | | An array of texts to choose from while typing. Other text is fine too |
| `count` | | Shows how many letters there are. Give it the most there can be, or `0` to only count |

```blade
<x-duo::input label="Invite link" name="link" value="https://example.com/i/abc" readonly copyable />
<x-duo::input label="Subject" name="subject" maxlength="60" :count="60" />
<x-duo::input label="City" name="city" :suggestions="['Lagos', 'Abuja', 'Kano']" />
```

The `actions` slot is for a button of your own inside the field:

```blade
<x-duo::input label="Code" name="code">
    <x-slot:actions>
        <x-duo::icon-button icon="refresh" label="Make a new code" wire:click="renew" />
    </x-slot:actions>
</x-duo::input>
```

### `<x-duo::textarea>`

For longer text. `rows` is its starting height, 4 by default, and it grows with the text. `count` works as for `input`.

### `<x-duo::search>`

```blade
<x-duo::search placeholder="Search clients" wire:model.live.debounce.300ms="search" />
```

Has a button to clear it. It is named by its `label`, or by its `placeholder`. If a page has two, name them differently. It isn't a form: put one around it if you don't use Livewire.

## Choosing one

What to use depends on how many options there are:

| Options | Use |
|---|---|
| 2 to 4 short ones | `segmented` or `choice-chips` |
| 2 to 6 that need explaining | `radios` |
| More | `select` |
| More than about 15 | `select searchable` |

All of them take `options` as:

- an array: `['basic' => 'Basic', 'plus' => 'Plus']`
- a collection: `Doctor::pluck('name', 'id')`
- an enum: `Plan::class`. If its cases have a `label()` method, that is used

All of them also take `disabled-options`, an array of values that are shown but can't be chosen.

### `<x-duo::select>`

```blade
<x-duo::select label="Plan" name="plan" :options="['basic' => 'Basic', 'plus' => 'Plus']" />
<x-duo::select label="Doctor" name="doctor_id" searchable :options="$doctors" />
<x-duo::select label="Languages" name="languages[]" multiple :options="['en' => 'English', 'yo' => 'Yorùbá']" :value="['en']" />
<x-duo::select label="Place" name="place" :options="['North' => ['kano' => 'Kano'], 'South' => ['lagos' => 'Lagos']]" />
```

| Setting | Default | |
|---|---|---|
| `options` | | An array inside the array is a group |
| `placeholder` | "Choose…" | Shown when nothing is chosen |
| `searchable` | `false` | Adds a search box. Accents don't matter: "jose" finds "José" |
| `multiple` | `false` | More than one. End the `name` with `[]` |

Without `searchable` or `multiple` it is the browser's own select, which phones handle best. All options are in the page, which is fine for a few thousand. For more, use a [select in PHP](../forms/fields.md#from-another-table), which searches on the server. It uses the setting `remote` for that, which isn't meant for your own views.

### `<x-duo::radios>`

```blade
<x-duo::radios label="Contact by" name="contact" inline :options="['phone' => 'Phone', 'email' => 'Email']" value="phone" />
```

`inline` puts them next to each other. `descriptions` is an array of texts below the options, by value:

```blade
<x-duo::radios label="Plan" name="plan" :options="['basic' => 'Basic', 'plus' => 'Plus']" :descriptions="['plus' => 'With text messages']" />
```

### `<x-duo::segmented>`

```blade
<x-duo::segmented label="Meeting" name="meeting" value="online" :options="['online' => 'Online', 'office' => 'In person']" />
```

`icons` is an array of icons by value. With `multiple`, several can be on.

### `<x-duo::choice-chips>`

```blade
<x-duo::choice-chips label="Status" name="status" value="all" :options="['all' => 'All', 'active' => 'Active']" />
<x-duo::choice-chips label="Services" name="services[]" multiple :options="['a' => 'Counselling', 'b' => 'Coaching']" />
```

With `multiple`, several can be on. `icons` and `tones` are arrays by value. A tone only shows once the option is chosen:

```blade
<x-duo::choice-chips label="State" name="state" value="open" :options="['open' => 'Open', 'late' => 'Late']" :tones="['open' => 'success', 'late' => 'error']" :icons="['late' => 'schedule']" />
```

## Yes or no

### `<x-duo::checkbox>` and `<x-duo::switch>`

A checkbox is for something you agree to and then save. A switch is for something that is on or off.

```blade
<x-duo::checkbox label="They accept the terms" name="terms" />
<x-duo::switch label="Text messages" name="sms" hint="Costs ₦4 each." checked />
```

| Setting | Default | |
|---|---|---|
| `checked` | `false` | |
| `value` | `1` | What is sent when it is on. Nothing is sent when it is off, as always in HTML |
| `end` | `false` | Only for `switch`: puts it at the end of the line |

### `<x-duo::checkboxes>`

Several from a list. Has `options`, `inline` and an array as `value`.

```blade
<x-duo::checkboxes label="Working days" name="days[]" inline :options="['mon' => 'Monday', 'tue' => 'Tuesday']" :value="['mon']" />
<x-duo::checkboxes label="Languages" name="languages[]" searchable selects-all :columns="3" :options="['en' => 'English', 'yo' => 'Yorùbá', 'ig' => 'Igbo']" />
```

| Setting | Default | |
|---|---|---|
| `columns` | 1 | On a phone there is always one |
| `searchable` | `false` | A search box above it |
| `selects-all` | `false` | A button that ticks everything, or everything that was found |
| `descriptions` | | An array of texts below the options, by value |

## Dates and times

### `<x-duo::date>`

```blade
<x-duo::date label="Date of birth" name="born" max="2026-12-31" />
<x-duo::date label="Next visit" name="visit" type="datetime-local" step="900" />
<x-duo::date label="Opens at" name="opens" type="time" />
```

| Setting | Default | |
|---|---|---|
| `type` | `date` | `date`, `time` or `datetime-local` |
| `value` | | Text or a date object |
| `min`, `max` | | The first and last date allowed, as `2026-03-14` |
| `step` | 1800 | Seconds between the times in the list |
| `disabled-dates` | | An array of days that can't be chosen in the calendar. Check them on the server as well |
| `locale` | the app's | The language of the calendar |

It is the browser's own date field with a calendar beside it, so people can also type. The order of day and month follows the browser's language, and what your server receives is always `2026-03-14`.

## Numbers on a scale

### `<x-duo::slider>`

```blade
<x-duo::slider label="How are you today?" name="mood" :min="1" :max="10" :value="7" :ends="['Very low', 'Very good']" />
```

`min` is 0, `max` 100 and `step` 1 unless you set them. `ends` are words for both ends.

## Below a form

### `<x-duo::form-buttons>`

The button that saves, and a way out. It goes in the `actions` slot of [`<x-duo::form>`](../forms/forms.md).

```blade
<x-duo::form-buttons label="Save client" :extra="['saveAndNext' => 'Save and add another']" cancel="/clients" />
```

| Setting | |
|---|---|
| `label` | What the button says |
| `extra` | Other buttons: the method that they call, and what they say |
| `cancel` | Where "Cancel" leads. Without it, that link isn't there |

## Arranging fields

### `<x-duo::fields>` and `<x-duo::fieldset>`

`fields` puts them in `columns`, and below each other on a phone. `fieldset` does the same with a `legend` above. For parts of a page with a title, use [section](layout.md#x-duosection).

```blade
<x-duo::fields :columns="2">
    <x-duo::input label="First name" name="first" />
    <x-duo::input label="Last name" name="last" />
    <x-duo::textarea label="Notes" name="notes" class="is-full" />
</x-duo::fields>

<x-duo::fieldset legend="Address" :columns="2">
    <x-duo::input label="Street" name="address[street]" />
    <x-duo::input label="City" name="address[city]" />
</x-duo::fieldset>
```

### `<x-duo::field>`

The label, hint and error around a control of your own:

```blade
<x-duo::field label="Colour" for="colour" hint="Used on invoices." :error="$errors->first('colour')">
    <input type="color" id="colour" name="colour" aria-describedby="colour-hint">
</x-duo::field>
```

`for` is the `id` of your control. Set `group` if there is more than one control inside.
