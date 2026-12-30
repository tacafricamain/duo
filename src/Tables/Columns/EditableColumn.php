<?php

declare(strict_types=1);

namespace Duo\Tables\Columns;

use BadMethodCallException;
use Closure;
use DateTimeInterface;
use Duo\Actions\Stop;
use Duo\Forms\Form;
use Duo\Schemas\Components\Field;
use Duo\Tables\Guard;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\ValidationException;
use LogicException;

/**
 * A column that people can change in the table itself. Behind each cell is a normal field of a form, so all rules of that
 * field work here too: TextInputColumn::make('phone')->required()->maxLength(20).
 *
 * The policy is asked whether someone may "update" the record, when the cell is drawn and again when it is saved.
 *
 * The rules of the field, those that make sense in one cell:
 *
 * @method static required(bool|Closure $required = true)
 * @method static rule(mixed $rule, bool|Closure $when = true)
 * @method static rules(array<array-key, mixed>|string $rules, bool|Closure $when = true)
 * @method static validationMessages(array<array-key, mixed> $messages)
 * @method static validationName(string|Closure $name)
 * @method static alpha(bool $ascii = false)
 * @method static alphaDash(bool $ascii = false)
 * @method static alphaNum(bool $ascii = false)
 * @method static ascii()
 * @method static lowercase()
 * @method static uppercase()
 * @method static startsWith(string|array<array-key, mixed>|Closure $starts)
 * @method static doesntStartWith(string|array<array-key, mixed>|Closure $starts)
 * @method static endsWith(string|array<array-key, mixed>|Closure $ends)
 * @method static doesntEndWith(string|array<array-key, mixed>|Closure $ends)
 * @method static regex(string|Closure $pattern)
 * @method static notRegex(string|Closure $pattern)
 * @method static string()
 * @method static activeUrl()
 * @method static hexColor()
 * @method static ip()
 * @method static macAddress()
 * @method static ulid()
 * @method static uuid()
 * @method static min(int|float|Closure $min)
 * @method static max(int|float|Closure $max)
 * @method static between(int|float $min, int|float $max)
 * @method static size(int|float|Closure $size)
 * @method static decimal(int $min, ?int $max = null)
 * @method static digits(int|Closure $digits)
 * @method static digitsBetween(int $min, int $max)
 * @method static minDigits(int|Closure $min)
 * @method static maxDigits(int|Closure $max)
 * @method static multipleOf(int|float|Closure $number)
 * @method static accepted()
 * @method static declined()
 * @method static boolean()
 * @method static in(array<array-key, mixed>|Closure $values)
 * @method static notIn(array<array-key, mixed>|Closure $values)
 * @method static enum(string $enum)
 * @method static date()
 * @method static dateFormat(string $format)
 * @method static dateEquals(string|DateTimeInterface|Closure $date)
 * @method static after(string|DateTimeInterface|Closure $date)
 * @method static afterOrEqual(string|DateTimeInterface|Closure $date)
 * @method static before(string|DateTimeInterface|Closure $date)
 * @method static beforeOrEqual(string|DateTimeInterface|Closure $date)
 * @method static filled()
 * @method static unique(?string $table = null, ?string $column = null, bool $scoped = false, ?Closure $modifyRuleUsing = null)
 * @method static exists(?string $table = null, ?string $column = null, bool $scoped = true, ?Closure $modifyRuleUsing = null)
 */
abstract class EditableColumn extends Column
{
    private bool|string|Closure $ability = 'update';

    private bool|Closure $disabled = false;

    private ?Closure $saves = null;

    /** @var list<Closure> */
    private array $before = [];

    /** @var list<Closure> */
    private array $after = [];

    /** @var list<array{string, array<array-key, mixed>}> */
    private array $fieldSettings = [];

    private ?Field $field = null;

    private ?Guard $guard = null;

    abstract protected function makeField(): Field;

    /**
     * The control in the cell, as HTML.
     *
     * @param  mixed  $value  As the browser understands it
     * @param  string  $attributes  What makes it work
     */
    abstract protected function drawControl(mixed $value, Model $record, string $attributes): string;

    /**
     * Who may change it: the name of a method of the policy, or a closure that returns true or false. Others see the value.
     *
     * @param  bool|string|Closure  $ability  True lets everyone who sees the table
     */
    public function authorize(bool|string|Closure $ability): static
    {
        $this->ability = $ability;

        return $this;
    }

    public function disabled(bool|Closure $disabled = true): static
    {
        $this->disabled = $disabled;

        return $this;
    }

    /** @param  Closure  $save  Saves it in another way. Gets $state, which is the new value, and $record */
    public function saveUsing(Closure $save): static
    {
        $this->saves = $save;

        return $this;
    }

    /** @param  Closure  $hook  Gets $state, which is the new value, and $record */
    public function beforeSave(Closure $hook): static
    {
        $this->before[] = $hook;

        return $this;
    }

    /** @param  Closure  $hook  Gets $state, which is the new value, and $record */
    public function afterSave(Closure $hook): static
    {
        $this->after[] = $hook;

        return $this;
    }

    /**
     * Any other setting is one of the field behind it.
     *
     * @param  array<array-key, mixed>  $arguments
     */
    public function __call(string $method, array $arguments): static
    {
        method_exists($this->makeField(), $method) || throw new BadMethodCallException('Duo: '.$this->describe()." has no {$method}(), and neither has its field.");

        $this->fieldSettings[] = [$method, $arguments];
        $this->field = null;

        return $this;
    }

    private function newField(): Field
    {
        $field = $this->makeField()->label($this->getLabel());

        foreach ($this->fieldSettings as [$method, $arguments]) {
            $field->{$method}(...$arguments);
        }

        return $field;
    }

    /** One that isn't in a form, to know how a value looks. */
    protected function getField(): Field
    {
        return $this->field ??= $this->newField();
    }

    // --- Who

    public function canEdit(Model $record): bool
    {
        if ($this->table === null || $this->table->isReadOnly() || $this->evaluate($this->disabled, $record)) {
            return false;
        }

        // Most tables have several of these columns, and the policy says the same for each.
        return is_string($this->ability) ? $this->table->allows($this->ability, $record, $this->describe()) : $this->getGuard()->for($record)->isAllowed();
    }

    private function getGuard(): Guard
    {
        return $this->guard ??= Guard::of($this->describe(), $this->table?->getModel() ?? Model::class, $this->ability);
    }

    // --- Saving

    /**
     * Checks a value that someone typed, and saves it. Returns what is wrong with it, or null.
     *
     * @internal
     */
    public function save(Model $record, mixed $value): ?string
    {
        str_contains($this->getName(), '.') && throw new LogicException('Duo: '.$this->describe().' is about another record, so it can\'t be changed here. Give the column ->saveUsing() on a name without a dot.');

        $field = $this->newField();
        $form = Form::make()->model($record)->operation('edit')->schema([$field]);
        $form->fill();

        if (! $field->accepts($value)) {
            return __('duo::tables.not_saved');
        }

        $form->setRawValue($field->getPath(), $value);

        try {
            $data = $form->validate();
            $state = $data[$this->getName()] ?? null;

            $record->getConnection()->transaction(function () use ($form, $record, $data, $state): void {
                $this->callHooks($this->before, $record, $state);
                $this->saves === null ? $form->saveTo($record, $data) : $this->evaluate($this->saves, $record, ['state' => $state]);
                $this->callHooks($this->after, $record, $state);
            });
        } catch (ValidationException $failure) {
            return array_values($failure->validator->errors()->all())[0] ?? __('duo::tables.not_saved');
        } catch (Stop $stop) {
            return $stop->getMessage() ?: __('duo::tables.not_saved');
        }

        return null;
    }

    /** @param  list<Closure>  $hooks */
    private function callHooks(array $hooks, Model $record, mixed $state): void
    {
        foreach ($hooks as $hook) {
            $this->evaluate($hook, $record, ['state' => $state]);
        }
    }

    // --- Drawing

    protected function hasControls(): bool
    {
        return true;
    }

    protected function draw(mixed $state, Model $record): string
    {
        return e(self::toText($state));
    }

    public function toCell(Model $record, ?string $link = null, string $linkEnd = '</a>'): string
    {
        if (! $this->canEdit($record)) {
            return parent::toCell($record, $link, $linkEnd);
        }

        $label = e(__('duo::tables.cell', ['column' => $this->getLabel(), 'record' => $this->table?->getRecordTitle($record) ?? '']));
        $control = $this->drawControl($this->getField()->show($this->getState($record)), $record, 'data-duo-cell="'.e($this->getName()).'" aria-label="'.$label.'"');

        return $link === null ? $control : $control.$link.'<span class="duo-sr">'.e($this->getPlainText($record)).'</span>'.$linkEnd;
    }
}
