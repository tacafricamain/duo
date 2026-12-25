# A field of your own

[Forms in PHP](forms.md)

```bash
php artisan make:duo-field StarRating
```

This makes two files that work right away:

- `app/Duo/Fields/StarRating.php`: its settings, and what it accepts
- `resources/views/duo/fields/star-rating.blade.php`: what it looks like

Use it like any other. It has labels, conditions, rules, columns and everything else that fields have:

```php
StarRating::make('stars')->most(3)->required()->visibleWhen('has_visited'),
```

## The class

```php
// app/Duo/Fields/StarRating.php
namespace App\Duo\Fields;

use Duo\Schemas\Components\Field;

class StarRating extends Field
{
    protected string $view = 'duo.fields.star-rating';

    private int $most = 5;

    public function most(int $most): static
    {
        $this->most = $most;

        return $this;
    }

    protected function getTypeRules(): array
    {
        return ['integer', 'between:0,'.$this->most];
    }

    protected function props(): array
    {
        return ['most' => $this->most];
    }
}
```

| You can add | |
|---|---|
| `getTypeRules()` | Rules that always count. Write them as if the browser had no limits, because anyone can send anything |
| `props()` | Variables for the view |
| `setUp()` | Settings that every field of this kind starts with |
| `read($value)` | Turns what the browser sent into what PHP should get, such as text into a number |
| `show($value)` | The other way round |
| `accepts($value)` | Whether the browser may send a value of this shape at all. Without it, only text, numbers, `true` and `false`. Return `true` for an array if your field has one |
| `inputAttributes()` | HTML attributes that go on the control |

A setting that may be a closure goes through `$this->evaluate($this->most)` when you use it.

## The view

```blade
{{-- resources/views/duo/fields/star-rating.blade.php --}}
<x-duo::field :label="$field->label" :hint="$field->hint" :error="$field->error" :optional="$field->optional" :for="$field->attributes->get('id')">
    <input type="range" min="0" max="{{ $most }}" {{ $field->attributes }}>
</x-duo::field>
```

`$field->attributes` belongs on the element that has the value. It connects it with Livewire, and has the `id`, the rules that HTML knows, and what a screen reader needs.

If your field isn't one HTML control, read and change the value with `$wire`:

```blade
@foreach (range(1, $most) as $star)
    <button type="button" x-on:click="$wire.set('{{ $field->path }}', {{ $star }}, false)" aria-label="{{ $star }} of {{ $most }}">★</button>
@endforeach
```

If the HTML itself shows the value, add `protected bool $drawsState = true;` to the class. Otherwise the server doesn't know that the field looks different after a change, and leaves it as it is.

## Your own files to start from

Put `field.stub` and `field.blade.stub` in `stubs/duo`, and the command uses those.
