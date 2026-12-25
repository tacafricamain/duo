# Checking what people type

[Forms in PHP](forms.md)

Every rule of Laravel is a method of the field:

```php
TextInput::make('username')->required()->alphaDash()->minLength(3)->maxLength(30)->unique(),
```

The kind of field already checks a lot: an email address looks like one, a choice is on the list, a date is a date. You add what is left.

If something is wrong, `save()` stops and nothing is saved. Each message appears under its field and is read aloud, and the cursor goes to the first one. If that is in a closed tab, section or step, it opens.

Messages use the label of the field: "The date of birth field is required."

## Unique

```php
TextInput::make('email')->email()->unique(),
```

The record that is being edited doesn't count, so you can save it without changing the address. The table and column come from the model and the name of the field. To use others:

```php
TextInput::make('login')->unique(Client::class, 'email', modifyRuleUsing: fn (Unique $rule) => $rule->where('is_active', true)),
```

`unique()` looks at **all** records, like a unique index in your database. If your model has a global scope, for the records of one customer for example, `scoped: true` only looks at those.

`exists()` is the other way round: there has to be such a record. It only finds records that the global scopes let through. `scoped: false` changes that.

## Compared with another field

```php
TextInput::make('password')->password()->minLength(12)->confirmed(),
TextInput::make('password_confirmation')->password()->saved(false),
DatePicker::make('starts_on')->required(),
DatePicker::make('ends_on')->afterOrEqual('starts_on'),
```

Names of fields are looked up beside this one, as with [`$get`](reacting.md#what-a-closure-can-ask-for).

## Your own rules and messages

```php
TextInput::make('code')->rule('starts_with:NG')->validationMessages(['starts_with' => 'Our codes start with NG.']),
TextInput::make('nickname')->rule(fn (string $attribute, mixed $value, Closure $fail) => $value === 'admin' ? $fail('Choose another name.') : null),
TextInput::make('age')->integer()->rule(fn (Get $get) => $get('is_child') ? 'max:17' : 'min:18'),
TextInput::make('tax_number')->rules(['alpha_num', 'size:11'], when: fn (Get $get) => $get('kind') === 'company')->validationName('tax number'),
```

- `rule()` takes anything that Laravel takes: text, a rule object or a class of your own. `rules()` takes several.
- A closure with `$fail` is a rule itself. Any other closure returns the rule to use.
- `validationName()` is what messages call the field, if not by its label.

For a check of the whole form, use the hook [`afterValidate()`](forms.md#before-and-after).

## All rules

Most take what Laravel's rule takes. Values can be closures.

**Filled in or not**
`required` · [`requiredWhen`](reacting.md#decided-in-the-browser) · `requiredIf` · `requiredUnless` · `requiredWith` · `requiredWithAll` · `requiredWithout` · `requiredWithoutAll` · `requiredIfAccepted` · `requiredIfDeclined` · `filled` · `prohibited` · `prohibitedIf` · `prohibitedUnless` · `prohibitedIfAccepted` · `prohibitedIfDeclined` · `prohibits`

**Text**
`string` · `alpha` · `alphaDash` · `alphaNum` · `ascii` · `lowercase` · `uppercase` · `startsWith` · `doesntStartWith` · `endsWith` · `doesntEndWith` · `regex` · `notRegex` · `activeUrl` · `hexColor` · `ip` · `ipv4` · `ipv6` · `macAddress` · `json` · `base64` · `uuid` · `ulid` · `encoding` · `currentPassword`

**Size and numbers**
`min` · `max` · `between` · `size` · `decimal` · `digits` · `digitsBetween` · `minDigits` · `maxDigits` · `multipleOf` · `numeric` · `integer`

For text, `min` and `max` count letters. For numbers they are the number itself, and for lists how many there are.

**Yes or no**
`accepted` · `acceptedIf` · `declined` · `declinedIf` · `boolean`

**One of these**
`in` · `notIn` · `inArray` · `enum` · `contains` · `doesntContain` · `distinct` · `unique` · `exists`

**Dates**
`date` · `dateFormat` · `dateEquals` · `after` · `afterOrEqual` · `before` · `beforeOrEqual`

**Compared with another field**
`same` · `different` · `confirmed` · `gt` · `gte` · `lt` · `lte`

Rules about files come with the upload field.

## What is safe by itself

- The browser can only change fields that are on the page and can be changed. Anything else it sends is ignored.
- A choice that isn't on the list is refused, also if the list depends on who is asking.
- Hidden and disabled fields are never saved.
- What someone typed is always shown as text, never as HTML.

You still decide **who may save**. Check that in your component, with `$this->authorize('update', $this->client)` for example.
