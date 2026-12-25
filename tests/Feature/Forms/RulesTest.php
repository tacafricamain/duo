<?php

declare(strict_types=1);

use Duo\Forms\Components\Checkbox;
use Duo\Forms\Components\DatePicker;
use Duo\Forms\Components\DateTimePicker;
use Duo\Forms\Components\Select;
use Duo\Forms\Components\Textarea;
use Duo\Forms\Components\TextInput;
use Duo\Forms\Components\TimePicker;
use Duo\Forms\Form;
use Duo\Schemas\Components\Group;
use Duo\Schemas\Concerns\HasRules;
use Duo\Schemas\Get;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\Concerns\ValidatesAttributes;
use Illuminate\Validation\Rules\Unique;
use Workbench\App\ClientKind;
use Workbench\App\Models\Client;
use Workbench\App\Models\Doctor;

require_once __DIR__.'/helpers.php';

uses(RefreshDatabase::class);

/** @return array<string, string> The first error of each field, after a click on Save */
function errorsOf(Closure $describe, array $data): array
{
    $form = form($describe);

    foreach ($data as $name => $value) {
        $form->set("data.{$name}", $value);
    }

    return array_map(fn (array $errors): string => $errors[0], $form->call('check')->errors()->toArray());
}

it('has a method for every rule of Laravel', function () {
    $rules = array_map(fn (string $method): string => lcfirst(substr($method, 8)), array_filter(get_class_methods(ValidatesAttributes::class), fn (string $method): bool => preg_match('/^validate[A-Z]/', $method) === 1 && ! str_ends_with($method, 'Attribute')));

    // These are somewhere else, or make no sense for one field.
    $elsewhere = [
        'email', 'url', 'integer', 'numeric', 'string', 'array', 'list', 'boolean', 'date', // the kind of field decides
        'file', 'image', 'mimes', 'mimetypes', 'extensions', 'dimensions', 'encoding', // with the upload field, in phase 5
        'bail', 'sometimes', 'nullable', 'exclude', 'excludeIf', 'excludeUnless', 'excludeWith', 'excludeWithout', // hidden() and saved() do this
        'present', 'presentIf', 'presentUnless', 'presentWith', 'presentWithAll', 'missing', 'missingIf', 'missingUnless', 'missingWith', 'missingWithAll', // a form always has all of its fields
        'arrayKeys', 'requiredArrayKeys', 'inArrayKeys',
    ];
    $methods = [...get_class_methods(HasRules::class), ...get_class_methods(TextInput::class)];

    expect(array_values(array_diff($rules, $elsewhere, $methods)))->toBe([]);
});

it('checks what is typed, and calls fields by their label', function () {
    $form = fn (Form $form): Form => $form->schema([
        TextInput::make('first_name')->required()->maxLength(5),
        TextInput::make('email')->label('Email')->email(),
        TextInput::make('age')->integer()->minValue(18),
        TextInput::make('website')->url()->label('URL'),
        TextInput::make('code')->regex('/^[A-Z]{2},\d$/')->validationMessages(['regex' => 'Two letters, a comma and a digit.']),
        TextInput::make('password')->password()->minLength(8)->confirmed('again'),
        TextInput::make('again')->password()->saved(false),
        Checkbox::make('terms')->required(),
        Select::make('kind')->options(ClientKind::class)->required(),
    ]);

    expect(errorsOf($form, ['email' => 'x', 'age' => '3', 'website' => 'x', 'code' => 'x', 'password' => 'short', 'kind' => 'robot']))->toBe([
        'data.first_name' => 'The first name field is required.',
        'data.email' => 'The email field must be a valid email address.',
        'data.age' => 'The age field must be at least 18.',
        'data.website' => 'The URL field must be a valid URL.',
        'data.code' => 'Two letters, a comma and a digit.',
        'data.password' => 'The password field must be at least 8 characters.',
        'data.terms' => 'The terms field must be accepted.',
        'data.kind' => 'The selected kind is invalid.',
    ])->and(errorsOf($form, ['first_name' => 'Ada', 'code' => 'AB,1', 'password' => 'long enough', 'again' => 'other', 'terms' => true, 'kind' => 'person']))->toHaveKeys(['data.password'])
        ->and(errorsOf($form, ['first_name' => 'Ada', 'code' => 'AB,1', 'password' => 'long enough', 'again' => 'long enough', 'terms' => true, 'kind' => 'person']))->toBe([]);
});

it('compares with fields beside it, also inside a group', function () {
    $form = fn (Form $form): Form => $form->schema([Group::make()->statePath('visit')->schema([
        DatePicker::make('from'), DatePicker::make('until')->afterOrEqual('from'), TextInput::make('a'), TextInput::make('b')->same('a'), TextInput::make('c')->requiredWith('a'),
    ])]);

    expect(array_keys(errorsOf($form, ['visit.from' => '2026-03-10', 'visit.until' => '2026-03-09', 'visit.a' => '1', 'visit.b' => '2'])))->toBe(['data.visit.until', 'data.visit.b', 'data.visit.c'])
        ->and(errorsOf($form, ['visit.from' => '2026-03-10', 'visit.until' => '2026-03-10']))->toBe([]);
});

it('takes closures and rules of your own', function () {
    $form = fn (Form $form): Form => $form->schema([
        TextInput::make('limit')->integer()->default('3'),
        TextInput::make('text')->maxLength(fn (Get $get): int => $get('limit'))->rule(function (string $attribute, mixed $value, Closure $fail): void {
            $value === 'bad' && $fail('Not that word.');
        }),
        TextInput::make('later')->rule('required', fn (Get $get): bool => $get('limit') > 5),
    ]);

    expect(errorsOf($form, ['text' => 'four']))->toHaveKeys(['data.text'])->toHaveCount(1)
        ->and(errorsOf($form, ['text' => 'bad']))->toBe(['data.text' => 'Not that word.'])
        ->and(errorsOf($form, ['text' => 'four', 'limit' => '6']))->toHaveKeys(['data.later'])->toHaveCount(1);
});

it('forgets an error when the field is corrected, and keeps the others', function () {
    $form = form(fn (Form $form): Form => $form->schema([TextInput::make('name')->required(), TextInput::make('email')->required()->live()]));

    $form->call('check')->assertHasErrors(['data.name', 'data.email'])->assertDispatched('duo-invalid')
        ->set('data.email', 'x')->assertHasErrors(['data.name'])->assertHasNoErrors(['data.email']);
});

it('is unique, except for the record itself', function () {
    $ada = Client::query()->forceCreate(['name' => 'Ada', 'email' => 'ada@example.com']);
    Client::query()->forceCreate(['name' => 'Grace', 'email' => 'grace@example.com']);
    $form = fn (Client|string $model): Closure => fn (Form $form): Form => $form->model($model)->schema([TextInput::make('email')->unique()]);

    expect(errorsOf($form(Client::class), ['email' => 'ada@example.com']))->toBe(['data.email' => 'The email has already been taken.'])
        ->and(errorsOf($form($ada), ['email' => 'ada@example.com']))->toBe([])
        ->and(errorsOf($form($ada), ['email' => 'grace@example.com']))->toHaveCount(1);

    $changed = fn (Form $form): Form => $form->model(Client::class)->schema([TextInput::make('email')->unique(modifyRuleUsing: fn (Unique $rule): Unique => $rule->where('kind', 'company'))]);
    expect(errorsOf($changed, ['email' => 'ada@example.com']))->toBe([]);
});

it('exists only as far as this user can see', function () {
    $model = new class extends Model
    {
        protected $table = 'doctors';

        protected static function booted(): void
        {
            self::addGlobalScope('mine', fn (Builder $query) => $query->where('field', 'mine'));
        }
    };
    $mine = Doctor::query()->create(['name' => 'A', 'field' => 'mine']);
    $other = Doctor::query()->create(['name' => 'B', 'field' => 'other']);
    $form = fn (Form $form): Form => $form->model($model::class)->schema([TextInput::make('id')->exists()]);

    expect(errorsOf($form, ['id' => $mine->id]))->toBe([])->and(errorsOf($form, ['id' => $other->id]))->toHaveCount(1);
});

it('refuses text that is too long to be an answer', function () {
    expect(errorsOf(fn (Form $form): Form => $form->schema([Textarea::make('about')->maxLength(3)]), ['about' => "a\r\nb"]))->toBe([])
        ->and(errorsOf(fn (Form $form): Form => $form->schema([Textarea::make('about')->maxLength(3)]), ['about' => 'four']))->toHaveCount(1);
});

it('keeps dates between limits, in the right time zone', function () {
    $this->travelTo('2026-03-14 12:00:00');
    config(['app.timezone' => 'UTC']);

    $day = fn (Form $form): Form => $form->schema([DatePicker::make('day')->minDate('today')->maxDate('2026-04-01')->disabledDates(['2026-03-20'])]);
    expect(errorsOf($day, ['day' => '2026-03-13']))->toHaveCount(1)
        ->and(errorsOf($day, ['day' => '2026-03-14']))->toBe([])
        ->and(errorsOf($day, ['day' => '2026-04-02']))->toHaveCount(1)
        ->and(errorsOf($day, ['day' => '2026-03-20']))->toBe(['data.day' => 'The day can\'t be on this day.'])
        ->and(errorsOf($day, ['day' => 'nonsense']))->toHaveCount(1);

    // 09:30 in Lagos is 08:30 in UTC.
    $form = form(fn (Form $form): Form => $form->schema([DateTimePicker::make('at')->timezone('Africa/Lagos')->default('2026-03-14 07:00:00'), TimePicker::make('time')->default('16:45:00')]));
    $form->assertSet('data', ['at' => '2026-03-14T08:00', 'time' => '16:45'])
        ->set('data.at', '2026-03-14T09:30')->set('data.time', '17:00')->call('check')->assertHasNoErrors()
        ->assertSet('saved', ['at' => '2026-03-14 08:30:00', 'time' => '17:00:00']);
});
