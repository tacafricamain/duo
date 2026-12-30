<?php

declare(strict_types=1);

namespace Duo\Schemas;

use Closure;
use Duo\Schemas\Components\Component;
use Duo\Schemas\Components\Field;
use Duo\Schemas\Components\Wizard;
use Duo\Schemas\Concerns\HasChildren;
use Duo\Schemas\Views\ComponentView;
use Duo\Schemas\Views\Drawing;
use Duo\Schemas\Views\SchemaView;
use Duo\Support\Evaluator;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Contracts\Validation\Validator as ValidatorContract;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;
use Illuminate\View\ComponentAttributeBag;
use LogicException;

/**
 * A tree of components, and the values of the fields among them. The form on a page is one, and so is what a dialog holds.
 *
 * A value goes through these steps: a default or the record fills it in, the browser changes it, validate() checks it,
 * and saveTo() puts it in the record. There is a hook at every step.
 */
class Schema implements Htmlable
{
    use HasChildren;

    private string $name = 'schema';

    /** Where the values are, as wire:model would say it. */
    private ?string $statePath = null;

    /** The Livewire component whose property has the values, or a stand-in outside of Livewire. */
    private object $holder;

    private bool $hasLivewire = false;

    /** @var Model|class-string<Model>|Closure|null */
    private Model|string|Closure|null $model = null;

    private ?string $operation = null;

    private bool|Closure $disabled = false;

    private ?string $submitLabel = null;

    /** @var array<string, string> */
    private array $extraSubmits = [];

    private bool $marksOptional = true;

    private bool $redrawsPage = false;

    private bool $makesLive = false;

    private ?bool $warns = null;

    /** @var array<string, list<Closure>> */
    private array $hooks = [];

    /** @var array<array-key, mixed> */
    private array $firstValues = [];

    /** Goes up whenever a value changes, so that answers that depend on values are looked up again. */
    private int $version = 0;

    /** @var array<string, list<Field>>|null */
    private ?array $fields = null;

    private int $fieldsAt = -1;

    private bool $isFilled = false;

    private bool $isChanged = false;

    private ?Drawing $drawing = null;

    private ?SchemaView $drawnView = null;

    final public function __construct()
    {
        $this->holder = new class
        {
            /** @var array<string, mixed> */
            public array $data = [];
        };
    }

    public static function make(): static
    {
        return new static;
    }

    // --- Settings

    /**
     * The record to edit, or the class of the one to make. Fields use it for their values, relationships and unique rules.
     *
     * @param  Model|class-string<Model>|Closure|null  $model
     */
    public function model(Model|string|Closure|null $model): static
    {
        $this->model = $model;

        return $this;
    }

    /** What the schema is for: create, edit, view, or a name of your own. By default it depends on whether the record exists. */
    public function operation(string $operation): static
    {
        $this->operation = $operation;

        return $this;
    }

    /** Where the values are: a public array of the Livewire component. It is "data" unless you say so. An empty path uses the component's own properties. */
    public function statePath(string $path): static
    {
        $this->statePath = $path;

        return $this;
    }

    /** Shows everything, but nothing can be changed. */
    public function disabled(bool|Closure $disabled = true): static
    {
        $this->disabled = $disabled;

        return $this;
    }

    /** Whether fields that aren't required say "(optional)". */
    public function marksOptional(bool $marks = true): static
    {
        $this->marksOptional = $marks;

        return $this;
    }

    /** Makes every field live(), as in a form that is used to search. */
    public function live(bool $live = true): static
    {
        $this->makesLive = $live;

        return $this;
    }

    /** @internal */
    public function isMakingLive(): bool
    {
        return $this->makesLive;
    }

    /** Draws the whole page after every change, for a page that shows values of the form outside of it. */
    public function redrawsPage(bool $redraws = true): static
    {
        $this->redrawsPage = $redraws;

        return $this;
    }

    /**
     * First values that go before those of the record and the defaults of the fields.
     *
     * @param  array<string, mixed>  $values  By the name of the field
     */
    public function startWith(array $values): static
    {
        $this->firstValues = [...$this->firstValues, ...$values];

        return $this;
    }

    /**
     * @internal
     *
     * @return array<array-key, mixed>
     */
    public function getFirstValues(): array
    {
        return $this->firstValues;
    }

    /** Asks for confirmation when someone leaves the page with changes that aren't saved. */
    public function warnsAboutUnsavedChanges(bool $warns = true): static
    {
        $this->warns = $warns;

        return $this;
    }

    // --- Hooks. They can ask for the same things as any other closure, and $data where there is some.

    /** @param  Closure  $hook  Return an array to change $data */
    public function beforeFill(Closure $hook): static
    {
        return $this->hook('beforeFill', $hook);
    }

    public function afterFill(Closure $hook): static
    {
        return $this->hook('afterFill', $hook);
    }

    public function beforeValidate(Closure $hook): static
    {
        return $this->hook('beforeValidate', $hook);
    }

    /** @param  Closure  $hook  Return an array to change $data */
    public function afterValidate(Closure $hook): static
    {
        return $this->hook('afterValidate', $hook);
    }

    /** @param  Closure  $hook  Return an array to change $data */
    public function beforeSave(Closure $hook): static
    {
        return $this->hook('beforeSave', $hook);
    }

    public function afterSave(Closure $hook): static
    {
        return $this->hook('afterSave', $hook);
    }

    private function hook(string $moment, Closure $hook): static
    {
        $this->hooks[$moment][] = $hook;

        return $this;
    }

    /**
     * @param  array<array-key, mixed>|null  $data
     * @return array<array-key, mixed>|null
     */
    protected function callHooks(string $moment, ?array $data = null): ?array
    {
        foreach ($this->hooks[$moment] ?? [] as $hook) {
            $changed = $this->evaluate($hook, ['data' => $data]);
            $data = is_array($changed) ? $changed : $data;
        }

        return $data;
    }

    // --- Where it belongs

    /** @internal */
    public function attachTo(object $livewire, string $name): static
    {
        $this->holder = $livewire;
        $this->hasLivewire = true;
        $this->name = $name;

        return $this;
    }

    /** The Livewire component. */
    public function getLivewire(): ?object
    {
        return $this->hasLivewire ? $this->holder : null;
    }

    /** The name of the method that defines it, such as "form". */
    public function getName(): string
    {
        return $this->name;
    }

    public function getSchema(): Schema
    {
        return $this;
    }

    public function getStatePath(): string
    {
        return $this->statePath ?? 'data';
    }

    /** For id="" in HTML. Two components on a page can have the same fields. */
    public function getId(): string
    {
        $livewire = $this->hasLivewire && method_exists($this->holder, 'getId') ? substr((string) $this->holder->getId(), 0, 6) : '';

        return "duo-{$livewire}{$this->name}";
    }

    public function getRecord(): ?Model
    {
        $model = $this->findModel();

        return $model instanceof Model ? $model : null;
    }

    /** @return class-string<Model>|null */
    public function getModel(): ?string
    {
        $model = $this->findModel();

        return $model instanceof Model ? $model::class : $model;
    }

    /** @return Model|class-string<Model>|null */
    private function findModel(): Model|string|null
    {
        // A closure for the model can't ask for the record, so it isn't evaluated like the others.
        return $this->model instanceof Closure ? ($this->model)() : $this->model;
    }

    public function getOperation(): string
    {
        return $this->operation ?? ($this->getRecord()?->exists ? 'edit' : 'create');
    }

    public function isDisabled(): bool
    {
        return (bool) $this->evaluate($this->disabled);
    }

    /**
     * What the buttons at the end say, for a wizard that has them at its last step.
     *
     * @internal
     *
     * @param  array<string, string>  $extra  Labels, by the call to Livewire that they make
     */
    public function submits(string $label, array $extra): static
    {
        $this->submitLabel = $label;
        $this->extraSubmits = $extra;

        return $this;
    }

    /** @internal */
    public function getSubmitLabel(): ?string
    {
        return $this->submitLabel;
    }

    /**
     * @internal
     *
     * @return array<string, string>
     */
    public function getExtraSubmits(): array
    {
        return $this->extraSubmits;
    }

    public function isMarkingOptional(): bool
    {
        return $this->marksOptional;
    }

    public function isRedrawingPage(): bool
    {
        return $this->redrawsPage;
    }

    public function isWarning(): bool
    {
        return ! $this->isDisabled() && ($this->warns ?? app(Defaults::class)->warnsAboutUnsavedChanges);
    }

    /**
     * Runs a closure with what is known at the level of the whole schema.
     *
     * @param  array<string, mixed>  $more
     */
    public function evaluate(mixed $value, array $more = []): mixed
    {
        if (! $value instanceof Closure) {
            return $value;
        }

        [$named, $typed] = $this->getContext();

        return Evaluator::run($value, [...$named, ...array_map(fn (mixed $item): Closure => fn (): mixed => $item, $more)], $typed, "{$this->name}()");
    }

    /**
     * What a closure at this level can ask for: by name, and by type.
     *
     * @internal
     *
     * @return array{array<string, Closure(): mixed>, array<class-string, Closure(): mixed>}
     */
    public function getContext(): array
    {
        $get = fn (): Get => new Get($this, $this->getStatePath());
        $set = fn (): Set => new Set($this, $this->getStatePath());
        $livewire = fn (): ?object => $this->getLivewire();

        return [[
            'get' => $get,
            'set' => $set,
            'state' => fn (): mixed => $this->getRawValue($this->getStatePath()),
            'record' => fn (): ?Model => $this->getRecord(),
            'operation' => fn (): string => $this->getOperation(),
            'schema' => fn (): self => $this,
            'livewire' => $livewire,
        ], [
            Get::class => $get,
            Set::class => $set,
            self::class => fn (): self => $this,
            ...($this->hasLivewire ? [$this->holder::class => $livewire] : []),
            Model::class => fn (): ?Model => $this->getRecord(),
        ]];
    }

    // --- Finding fields

    /**
     * Every field, by its full path. There can be more than one with the same name.
     *
     * @return array<string, list<Field>>
     */
    private function index(): array
    {
        if ($this->fields === null || $this->fieldsAt !== $this->version) {
            $this->fieldsAt = $this->version;
            $this->fields = $this->collect($this->getChildren(), []);
        }

        return $this->fields;
    }

    /**
     * @param  list<Component>  $components
     * @param  array<string, list<Field>>  $found
     * @return array<string, list<Field>>
     */
    private function collect(array $components, array $found): array
    {
        foreach ($components as $component) {
            if ($component instanceof Field) {
                $found[$component->getPath()][] = $component;
            }

            $found = $this->collect($component->getChildren(), $found);
        }

        return $found;
    }

    /** The field with this name. If there is more than one, the one that is shown. */
    public function getField(string $name): ?Field
    {
        return $this->getFieldAt(Path::join($this->getStatePath(), $name));
    }

    /**
     * Every field by its name, also those that this user may not see, and whether something decides if it is there.
     *
     * @internal
     *
     * @return array<string, bool>
     */
    public function listFields(): array
    {
        $found = [];

        foreach ($this->index() as $fields) {
            $found[$fields[0]->getName()] = count($fields) > 1 || $fields[0]->isConditional();
        }

        return $found;
    }

    /** @internal Whether it has a wizard */
    public function hasSteps(): bool
    {
        return $this->hasWizard($this->getChildren());
    }

    /** @internal */
    public function getFieldAt(string $path): ?Field
    {
        $fields = $this->index()[$path] ?? [];

        foreach (count($fields) > 1 ? $fields : [] as $field) {
            if ($field->isShown()) {
                return $field;
            }
        }

        return $fields[0] ?? null;
    }

    /**
     * What is on the screen right now, including fields that can't be changed.
     *
     * @return list<Field>
     */
    public function getShownFields(): array
    {
        return array_values(array_filter(array_merge(...array_values($this->index())), fn (Field $field): bool => $field->isShown()));
    }

    /** @internal */
    public function getComponent(string $token): ?Component
    {
        return self::findIn($this->getChildren(), $token);
    }

    /** @param  list<Component>  $components */
    private static function findIn(array $components, string $token): ?Component
    {
        foreach ($components as $component) {
            if ($found = $component->getToken() === $token ? $component : self::findIn($component->getChildren(), $token)) {
                return $found;
            }
        }

        return null;
    }

    /** Whether a change to one field can change others without a click. */
    public function isLive(): bool
    {
        foreach ($this->index() as $fields) {
            foreach ($fields as $field) {
                if ($field->isLive()) {
                    return true;
                }
            }
        }

        return false;
    }

    // --- Values

    /** @internal */
    public function getVersion(): int
    {
        return $this->version;
    }

    /** Forgets every answer that depends on a value. Duo does this itself, unless you change the property directly. */
    public function flush(): void
    {
        $this->version++;
    }

    /** As the browser has it. */
    public function getRawValue(string $path): mixed
    {
        return $path === '' ? $this->holder : data_get($this->holder, $path);
    }

    /** @internal */
    public function hasValue(string $path): bool
    {
        $missing = new \stdClass;

        return data_get($this->holder, $path, $missing) !== $missing;
    }

    /** As PHP code would like it: 5 instead of "5", and null instead of "". */
    public function value(string $path): mixed
    {
        $value = $this->getRawValue($path);
        $field = $this->getFieldAt($path);

        return $field === null ? $value : $field->read($value);
    }

    public function setValue(string $path, mixed $value): void
    {
        $field = $this->getFieldAt($path);

        $this->setRawValue($path, $field === null ? $value : $field->show($value));
    }

    /** @internal */
    public function setRawValue(string $path, mixed $value): void
    {
        $root = explode('.', $path)[0];

        if (! property_exists($this->holder, $root)) {
            throw new LogicException("Duo: add `public array \${$root} = [];` to ".$this->holder::class.', so that the form has a place for its values.');
        }

        data_set($this->holder, $path, $value);
        $this->isChanged = true;
        $this->flush();
    }

    /**
     * Whether a value changed in this request.
     *
     * @internal
     */
    public function isChanged(): bool
    {
        return $this->isChanged;
    }

    /**
     * Puts the first values in the form: those you give, or those of the record, or else the defaults of the fields.
     *
     * Only fields that this user may see are filled in, because everything here goes to the browser.
     *
     * @param  array<array-key, mixed>|null  $values
     */
    public function fill(?array $values = null): static
    {
        $this->flush();
        $this->isFilled = true;
        $values = $this->callHooks('beforeFill', $values);

        if ($this->getStatePath() !== '') {
            $this->setRawValue($this->getStatePath(), []);
            $this->forgetErrors([$this->getStatePath()]);
        }

        foreach ($this->getChildren() as $child) {
            $child->fill($values);
        }

        $this->callHooks('afterFill');

        return $this;
    }

    /**
     * Fills it unless that has been done. Values that are already in the property count as given.
     *
     * @internal
     */
    public function fillOnce(): void
    {
        if ($this->isFilled) {
            return;
        }

        if ($this->getStatePath() === '') {
            // These are properties of the component, with values of their own.
            $this->isFilled = true;

            return;
        }

        $this->setRawValue($this->getStatePath(), $given = (array) $this->getRawValue($this->getStatePath()));
        $this->fill($given === [] ? null : $given);
    }

    /**
     * What every field has now, by path.
     *
     * @internal
     *
     * @return array<string, mixed>
     */
    public function getFieldValues(): array
    {
        $this->flush();
        $values = [];

        foreach (array_keys($this->index()) as $path) {
            if ($this->hasValue($path)) {
                $values[$path] = $this->getRawValue($path);
            }
        }

        return $values;
    }

    /**
     * Goes through what the browser sent. Only fields that can be changed are changed; everything else goes back to what
     * it was. Then the hooks run, and fields that appeared because of the change get their first value.
     *
     * @internal
     *
     * @param  array<string, mixed>  $before
     */
    public function acceptChanges(array $before): void
    {
        $this->flush();
        $changed = $kept = [];
        $wasChanged = $this->isChanged;

        foreach (array_keys($this->index()) as $path) {
            $field = $this->getFieldAt($path);
            $now = $this->getRawValue($path);
            $was = $before[$path] ?? null;

            if ($field !== null && $now !== $was && $field->isEditable() && $field->accepts($now)) {
                $changed[$path] = $was;
                $kept[$path] = $now;
            } elseif (array_key_exists($path, $before)) {
                $kept[$path] = $was;
            }
        }

        // Names that no field has are dropped, wherever they are.
        if ($this->getStatePath() !== '') {
            $this->setRawValue($this->getStatePath(), []);
        }

        foreach ($kept as $path => $value) {
            $this->setRawValue($path, $value);
        }

        $this->isChanged = $wasChanged || $changed !== [];

        foreach ($changed as $path => $was) {
            $field = $this->getFieldAt($path);
            $field?->callAfterUpdated($was);

            // Someone who corrects a mistake shouldn't have to look at the error until they save.
            if ($field !== null && ($field->isValidatingLive() || $this->getErrors($path) !== [])) {
                $this->checkQuietly($field);
            }
        }

        foreach ($this->getChildren() as $child) {
            $child->fill(null, onlyMissing: true);
        }
    }

    private function checkQuietly(Field $field): void
    {
        try {
            $this->check([$field], quietly: true);
        } catch (ValidationException $failure) {
            if ($this->hasLivewire && method_exists($this->holder, 'setErrorBag')) {
                $this->holder->setErrorBag($failure->validator->errors());
            }
        }
    }

    /**
     * The values as they would be saved, without checking them. Fields that are hidden or disabled aren't in it.
     *
     * @return array<string, mixed>
     */
    public function getValues(): array
    {
        $this->flush();
        $data = [];

        foreach ($this->getChildren() as $child) {
            $child->gather($data, $this->getStatePath());
        }

        return $data;
    }

    // --- Checking and saving

    /**
     * Checks every field that is shown, and returns the values to save.
     *
     * @return array<string, mixed>
     *
     * @throws ValidationException
     */
    public function validate(): array
    {
        $this->flush();
        $this->callHooks('beforeValidate');
        $this->flush();
        $this->check($this->getShownFields());

        /** @var array<string, mixed> */
        return $this->callHooks('afterValidate', $this->getValues()) ?? [];
    }

    /**
     * Checks some of the fields: one that just changed, or those in a step of a wizard.
     *
     * @internal
     *
     * @param  list<Field>  $fields
     * @param  bool  $quietly  Doesn't move the focus to the first error
     *
     * @throws ValidationException
     */
    public function check(array $fields, bool $quietly = false): void
    {
        $paths = array_map(fn (Field $field): string => $field->getPath(), $fields);
        $validator = $this->makeValidator($fields);

        try {
            $validator->validate();
        } catch (ValidationException $failure) {
            if (! $quietly) {
                $this->tellBrowser('duo-invalid');
            }

            // Livewire would put only these errors on the page, and forget those of fields that weren't checked now.
            foreach ($this->getErrorsBeside($paths) as $path => $errors) {
                foreach ($errors as $error) {
                    $validator->errors()->add($path, $error);
                }
            }

            throw $failure;
        }

        $this->forgetErrors($paths);
    }

    /**
     * Whether the value of a field is one that it takes. Shows no errors.
     *
     * @internal
     */
    public function accepts(Field $field): bool
    {
        return ! $this->makeValidator([$field])->fails();
    }

    /** @param  list<Field>  $fields */
    private function makeValidator(array $fields): ValidatorContract
    {
        $data = $rules = $messages = $names = [];

        // Rules can compare with any other field, so all of them have to be there.
        foreach (array_keys($this->index()) as $path) {
            data_set($data, $path, $this->value($path));
            $names[$path] = $names["{$path}.*"] = (string) $this->getFieldAt($path)?->getValidationName();
        }

        foreach ($fields as $field) {
            $rules += $field->getRulesByPath();
            $names = [...$names, ...$field->getValidationNames()];
            $messages += $field->getMessagesByPath();
        }

        return Validator::make($data, $rules, $messages, $names);
    }

    /**
     * Puts the values in the record and saves it, together with everything that belongs to it.
     *
     * @template TModel of Model
     *
     * @param  TModel  $record
     * @param  array<string, mixed>  $data  What validate() returned
     * @return TModel
     */
    public function saveTo(Model $record, array $data): Model
    {
        $save = function () use ($record, $data): void {
            $data = $this->callHooks('beforeSave', $data) ?? [];
            $this->saveRecord($record, $data, $this->getChildren(), $this->getStatePath());

            // From here on it is the record of the schema, also if it is new.
            $this->model = $record;
            $this->flush();
            $this->callHooks('afterSave', $data);
        };

        // All or nothing, together with what the app itself does before and after.
        app(Defaults::class)->transactions ? $record->getConnection()->transaction($save) : $save();

        $this->markAsSaved();

        return $record;
    }

    /**
     * @internal
     *
     * @param  array<array-key, mixed>  $data
     * @param  list<Component>  $components  What may have more to save
     * @param  string  $path  Where the values are
     */
    public function saveRecord(Model $record, array $data, array $components, string $path): Model
    {
        foreach ($data as $name => $value) {
            $this->put($record, (string) $name, $value, $path);
        }

        foreach ($components as $component) {
            $component->beforeRecordSaved($record);
        }

        $record->save();

        foreach ($components as $component) {
            $component->afterRecordSaved($record);
        }

        return $record;
    }

    /** A field called "address.city" is one key in a JSON column. The others in there stay as they are. */
    private function put(Model $record, string $name, mixed $value, string $path): void
    {
        $current = is_array($value) && ! array_is_list($value) ? data_get($record, $name) : null;

        if (is_array($current) && $this->hasFieldsUnder(Path::join($path, $name))) {
            $value = array_replace_recursive($current, $value);
        }

        // Only fields of the form are in here, never what else the browser sent, so $fillable has nothing to guard.
        $record->forceFill([$name => $value]);
    }

    private function hasFieldsUnder(string $path): bool
    {
        foreach (array_keys($this->index()) as $field) {
            if (str_starts_with($field, "{$path}.")) {
                return true;
            }
        }

        return false;
    }

    /** Tells the browser that there is nothing to lose any more. save() does this too. */
    public function markAsSaved(): void
    {
        $this->tellBrowser('duo-saved');
    }

    private function tellBrowser(string $event): void
    {
        if ($this->hasLivewire && method_exists($this->holder, 'dispatch')) {
            $this->holder->dispatch($event, form: $this->getId());
        }
    }

    // --- Errors

    /** @return list<string> */
    public function getErrors(string $path): array
    {
        if (! $this->hasLivewire || ! method_exists($this->holder, 'getErrorBag')) {
            return [];
        }

        $bag = $this->holder->getErrorBag();

        /** @var list<string> */
        return [...$bag->get($path), ...array_merge(...array_values($bag->get("{$path}.*")))];
    }

    /**
     * @param  list<string>  $paths
     * @return array<string, list<string>>
     */
    private function getErrorsBeside(array $paths): array
    {
        if (! $this->hasLivewire || ! method_exists($this->holder, 'getErrorBag')) {
            return [];
        }

        return array_filter($this->holder->getErrorBag()->messages(), fn (string $key): bool => ! self::isIn($key, $paths), ARRAY_FILTER_USE_KEY);
    }

    /** @param  list<string>  $paths */
    private function forgetErrors(array $paths): void
    {
        if ($this->hasLivewire && method_exists($this->holder, 'setErrorBag')) {
            $this->holder->setErrorBag($this->getErrorsBeside($paths));
        }
    }

    /** @param  list<string>  $paths */
    private static function isIn(string $key, array $paths): bool
    {
        foreach ($paths as $path) {
            if ($key === $path || str_starts_with($key, "{$path}.")) {
                return true;
            }
        }

        return false;
    }

    // --- Drawing

    /** What a screen may know about it. Read-only. */
    public function view(): SchemaView
    {
        $this->flush();
        $this->drawing = new Drawing($this->hasLivewire && $this->isLive() && ! $this->redrawsPage);

        $slots = [];

        foreach ($this->getChildren() as $child) {
            $slots[$child->getToken()] = $child->toView();
        }

        return $this->drawnView = new SchemaView($this->name, $this->getId(), $this->getStatePath(), $this->getOperation(), ! $this->isDisabled(), $this->hasWizard($this->getChildren()), $this->isWarning(), new ComponentView(
            type: 'schema',
            token: hash('xxh32', $this->name),
            id: $this->getId(),
            view: 'duo::schemas.schema',
            props: ['columns' => $this->getColumns(), 'onlyShows' => $this->isDisabled()],
            slots: $slots,
            place: ['span' => null, 'start' => null, 'isWide' => false, 'grows' => false],
            conditions: [],
            isHidden: false,
            isDisabledForNow: false,
            extra: new ComponentAttributeBag,
            schema: $this,
        ));
    }

    /** @param  list<Component>  $components */
    private function hasWizard(array $components): bool
    {
        foreach ($components as $component) {
            if ($component->isVisible() && ($component instanceof Wizard || $this->hasWizard($component->getChildren()))) {
                return true;
            }
        }

        return false;
    }

    /** @internal */
    public function getDrawing(): Drawing
    {
        return $this->drawing ??= new Drawing(false);
    }

    /**
     * The view that was made in this request, if there was one.
     *
     * @internal
     */
    public function getDrawnView(): ?SchemaView
    {
        return $this->drawnView;
    }

    public function toHtml(): string
    {
        return $this->view()->toHtml();
    }
}
