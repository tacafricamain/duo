<?php

declare(strict_types=1);

namespace Duo\Schemas\Concerns;

use Closure;
use DateTimeInterface;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Exists;
use Illuminate\Validation\Rules\Unique;
use LogicException;
use ReflectionFunction;

/**
 * Laravel's validation rules as methods. Names of other fields are looked up beside this one, as in $get.
 *
 * Every value can be a closure. Rules about files come with the upload field.
 */
trait HasRules
{
    private bool|Closure $required = false;

    /** @var array<array-key, array{rule: mixed, when: bool|Closure}> */
    private array $rules = [];

    /** @var array<string, string|Closure> */
    private array $messages = [];

    private string|Closure|null $validationName = null;

    public function required(bool|Closure $required = true): static
    {
        $this->required = $required;

        return $this;
    }

    /** Required as soon as another field has this value: requiredWhen('type', 'company'). Works like visibleWhen(). */
    public function requiredWhen(string $field, mixed ...$is): static
    {
        return $this->when('required', $field, $is);
    }

    /** The same under Laravel's own name: requiredIf('type', 'company', 'charity'). */
    public function requiredIf(string $field, mixed ...$values): static
    {
        return $this->requiredWhen($field, $values);
    }

    public function requiredUnless(string $field, mixed ...$values): static
    {
        return $this->requiredWhen($field, '!=', $values);
    }

    public function isRequired(): bool
    {
        return $this->remember('required', fn (): bool => (bool) $this->evaluate($this->required) || $this->holds('required'));
    }

    /**
     * Any other rule: text such as "alpha", a rule object, or a closure.
     *
     * A closure with a $fail parameter is a rule of its own, as in Laravel. Any other closure returns the rule to use.
     */
    public function rule(mixed $rule, bool|Closure $when = true): static
    {
        $this->rules[] = ['rule' => $rule, 'when' => $when];

        return $this;
    }

    /** @param  array<array-key, mixed>|string  $rules  A list, or text such as "alpha|max:10" */
    public function rules(array|string $rules, bool|Closure $when = true): static
    {
        foreach (is_string($rules) ? explode('|', $rules) : $rules as $rule) {
            $this->rule($rule, $when);
        }

        return $this;
    }

    /**
     * Your own messages by rule: ['unique' => 'We already know this address.'].
     *
     * @param  array<string, string|Closure>  $messages
     */
    public function validationMessages(array $messages): static
    {
        $this->messages = [...$this->messages, ...$messages];

        return $this;
    }

    /** What messages call this field, if not its label. */
    public function validationName(string|Closure $name): static
    {
        $this->validationName = $name;

        return $this;
    }

    // --- Text

    public function alpha(bool $ascii = false): static
    {
        return $this->keep('alpha', $ascii ? 'alpha:ascii' : 'alpha');
    }

    public function alphaDash(bool $ascii = false): static
    {
        return $this->keep('alpha_dash', $ascii ? 'alpha_dash:ascii' : 'alpha_dash');
    }

    public function alphaNum(bool $ascii = false): static
    {
        return $this->keep('alpha_num', $ascii ? 'alpha_num:ascii' : 'alpha_num');
    }

    public function ascii(): static
    {
        return $this->keep('ascii', 'ascii');
    }

    public function lowercase(): static
    {
        return $this->keep('lowercase', 'lowercase');
    }

    public function uppercase(): static
    {
        return $this->keep('uppercase', 'uppercase');
    }

    /** @param  string|list<string>|Closure  $starts */
    public function startsWith(string|array|Closure $starts): static
    {
        return $this->keep('starts_with', $starts);
    }

    /** @param  string|list<string>|Closure  $starts */
    public function doesntStartWith(string|array|Closure $starts): static
    {
        return $this->keep('doesnt_start_with', $starts);
    }

    /** @param  string|list<string>|Closure  $ends */
    public function endsWith(string|array|Closure $ends): static
    {
        return $this->keep('ends_with', $ends);
    }

    /** @param  string|list<string>|Closure  $ends */
    public function doesntEndWith(string|array|Closure $ends): static
    {
        return $this->keep('doesnt_end_with', $ends);
    }

    public function regex(string|Closure $pattern): static
    {
        return $this->keep('regex', fn (): string => 'regex:'.$this->evaluate($pattern));
    }

    public function notRegex(string|Closure $pattern): static
    {
        return $this->keep('not_regex', fn (): string => 'not_regex:'.$this->evaluate($pattern));
    }

    public function string(): static
    {
        return $this->keep('string', 'string');
    }

    public function encoding(string $encoding): static
    {
        return $this->keep('encoding', $encoding);
    }

    // --- Particular kinds of text

    public function activeUrl(): static
    {
        return $this->keep('active_url', 'active_url');
    }

    public function hexColor(): static
    {
        return $this->keep('hex_color', 'hex_color');
    }

    public function ip(): static
    {
        return $this->keep('ip', 'ip');
    }

    public function ipv4(): static
    {
        return $this->keep('ipv4', 'ipv4');
    }

    public function ipv6(): static
    {
        return $this->keep('ipv6', 'ipv6');
    }

    public function json(): static
    {
        return $this->keep('json', 'json');
    }

    public function macAddress(): static
    {
        return $this->keep('mac_address', 'mac_address');
    }

    public function base64(): static
    {
        return $this->keep('base64', 'base64');
    }

    public function ulid(): static
    {
        return $this->keep('ulid', 'ulid');
    }

    public function uuid(): static
    {
        return $this->keep('uuid', 'uuid');
    }

    /** The password of the signed-in user. */
    public function currentPassword(?string $guard = null): static
    {
        return $this->keep('current_password', $guard === null ? 'current_password' : "current_password:{$guard}");
    }

    // --- Size. Letters for text, the value for numbers, and how many for a list.

    public function min(int|float|Closure $min): static
    {
        return $this->keep('min', $min);
    }

    public function max(int|float|Closure $max): static
    {
        return $this->keep('max', $max);
    }

    public function between(int|float $min, int|float $max): static
    {
        return $this->keep('between', [$min, $max]);
    }

    public function size(int|float|Closure $size): static
    {
        return $this->keep('size', $size);
    }

    // --- Numbers

    public function numeric(): static
    {
        return $this->keep('numeric', 'numeric');
    }

    public function integer(): static
    {
        return $this->keep('integer', 'integer');
    }

    /** How many digits after the point: 2, or between 0 and 2. */
    public function decimal(int $min, ?int $max = null): static
    {
        return $this->keep('decimal', $max === null ? [$min] : [$min, $max]);
    }

    public function digits(int|Closure $digits): static
    {
        return $this->keep('digits', $digits);
    }

    public function digitsBetween(int $min, int $max): static
    {
        return $this->keep('digits_between', [$min, $max]);
    }

    public function minDigits(int|Closure $min): static
    {
        return $this->keep('min_digits', $min);
    }

    public function maxDigits(int|Closure $max): static
    {
        return $this->keep('max_digits', $max);
    }

    public function multipleOf(int|float|Closure $number): static
    {
        return $this->keep('multiple_of', $number);
    }

    // --- Yes or no, and lists

    public function accepted(): static
    {
        return $this->keep('accepted', 'accepted');
    }

    public function acceptedIf(string $field, mixed ...$values): static
    {
        return $this->keepWithField('accepted_if', $field, $values);
    }

    public function declined(): static
    {
        return $this->keep('declined', 'declined');
    }

    public function declinedIf(string $field, mixed ...$values): static
    {
        return $this->keepWithField('declined_if', $field, $values);
    }

    public function boolean(): static
    {
        return $this->keep('boolean', 'boolean');
    }

    /** @param  list<mixed>|Closure  $values */
    public function in(array|Closure $values): static
    {
        return $this->keep('in', fn (): mixed => Rule::in((array) $this->evaluate($values)));
    }

    /** @param  list<mixed>|Closure  $values */
    public function notIn(array|Closure $values): static
    {
        return $this->keep('not_in', fn (): mixed => Rule::notIn((array) $this->evaluate($values)));
    }

    /** One of the values that are chosen in another field. */
    public function inArray(string $field): static
    {
        return $this->keep('in_array', fn (): string => 'in_array:'.$this->pathOf($field).'.*');
    }

    /** @param  class-string  $enum */
    public function enum(string $enum): static
    {
        return $this->keep('enum', fn (): mixed => Rule::enum($enum));
    }

    public function distinct(): static
    {
        return $this->keep('distinct', 'distinct');
    }

    /** @param  list<string>|Closure  $values */
    public function contains(array|Closure $values): static
    {
        return $this->keep('contains', $values);
    }

    /** @param  list<string>|Closure  $values */
    public function doesntContain(array|Closure $values): static
    {
        return $this->keep('doesnt_contain', $values);
    }

    // --- Dates. A field, or anything strtotime() understands, such as "today".

    public function date(): static
    {
        return $this->keep('date', 'date');
    }

    public function dateFormat(string $format): static
    {
        return $this->keep('date_format', fn (): string => "date_format:{$format}");
    }

    public function dateEquals(string|DateTimeInterface|Closure $date): static
    {
        return $this->keepDate('date_equals', $date);
    }

    public function after(string|DateTimeInterface|Closure $date): static
    {
        return $this->keepDate('after', $date);
    }

    public function afterOrEqual(string|DateTimeInterface|Closure $date): static
    {
        return $this->keepDate('after_or_equal', $date);
    }

    public function before(string|DateTimeInterface|Closure $date): static
    {
        return $this->keepDate('before', $date);
    }

    public function beforeOrEqual(string|DateTimeInterface|Closure $date): static
    {
        return $this->keepDate('before_or_equal', $date);
    }

    // --- Compared with another field

    /** Has to be the same as a second field, called "password_confirmation" for a field "password" unless you name another. */
    public function confirmed(?string $field = null): static
    {
        return $this->keep('confirmed', fn (): string => 'confirmed:'.$this->pathOf($field ?? Str::afterLast($this->getName(), '.').'_confirmation'));
    }

    public function same(string $field): static
    {
        return $this->keepWithField('same', $field);
    }

    public function different(string $field): static
    {
        return $this->keepWithField('different', $field);
    }

    public function gt(string|int|float $field): static
    {
        return $this->keepComparison('gt', $field);
    }

    public function gte(string|int|float $field): static
    {
        return $this->keepComparison('gte', $field);
    }

    public function lt(string|int|float $field): static
    {
        return $this->keepComparison('lt', $field);
    }

    public function lte(string|int|float $field): static
    {
        return $this->keepComparison('lte', $field);
    }

    // --- Filled in or not, depending on others

    /** @param  string|list<string>  $fields  Required if one of these is filled in */
    public function requiredWith(string|array $fields): static
    {
        return $this->keepWithFields('required_with', $fields);
    }

    /** @param  list<string>  $fields */
    public function requiredWithAll(array $fields): static
    {
        return $this->keepWithFields('required_with_all', $fields);
    }

    /** @param  string|list<string>  $fields  Required if one of these is empty */
    public function requiredWithout(string|array $fields): static
    {
        return $this->keepWithFields('required_without', $fields);
    }

    /** @param  list<string>  $fields */
    public function requiredWithoutAll(array $fields): static
    {
        return $this->keepWithFields('required_without_all', $fields);
    }

    public function requiredIfAccepted(string $field): static
    {
        return $this->keepWithField('required_if_accepted', $field);
    }

    public function requiredIfDeclined(string $field): static
    {
        return $this->keepWithField('required_if_declined', $field);
    }

    public function filled(): static
    {
        return $this->keep('filled', 'filled');
    }

    public function prohibited(bool|Closure $when = true): static
    {
        return $this->keep('prohibited', 'prohibited', $when);
    }

    public function prohibitedIf(string $field, mixed ...$values): static
    {
        return $this->keepWithField('prohibited_if', $field, $values);
    }

    public function prohibitedUnless(string $field, mixed ...$values): static
    {
        return $this->keepWithField('prohibited_unless', $field, $values);
    }

    public function prohibitedIfAccepted(string $field): static
    {
        return $this->keepWithField('prohibited_if_accepted', $field);
    }

    public function prohibitedIfDeclined(string $field): static
    {
        return $this->keepWithField('prohibited_if_declined', $field);
    }

    /** @param  string|list<string>  $fields  Those have to be empty if this one is filled in */
    public function prohibits(string|array $fields): static
    {
        return $this->keepWithFields('prohibits', $fields);
    }

    // --- The database

    /**
     * No other record may have this value. The one that is being edited doesn't count.
     *
     * @param  string|null  $table  A table or the class of a model. Without it, the model of the form
     * @param  string|null  $column  Without it, the name of the field
     * @param  bool  $scoped  Only looks at records that the global scopes of the model let through, such as those of one
     *                        customer. Leave it off if the column is unique in the database, which knows no scopes
     * @param  Closure|null  $modifyRuleUsing  Gets Laravel's rule as $rule, for ->where(...)
     */
    public function unique(?string $table = null, ?string $column = null, bool $scoped = false, ?Closure $modifyRuleUsing = null): static
    {
        return $this->keep('unique', function () use ($table, $column, $scoped, $modifyRuleUsing): Unique {
            $table = $this->tableFor($table, 'unique');
            $record = $this->getRecord();
            $rule = Rule::unique($table, $column ?? $this->getColumn());

            if ($record?->exists && ($table === $record::class || $table === $record->getTable())) {
                $rule->ignore($record->getKey(), $record->getKeyName());
            }

            return $this->finish($rule, $scoped, $table, $modifyRuleUsing);
        });
    }

    /**
     * There has to be a record with this value.
     *
     * @param  bool  $scoped  Only finds records that the global scopes of the model let through
     * @param  Closure|null  $modifyRuleUsing  Gets Laravel's rule as $rule, for ->where(...)
     */
    public function exists(?string $table = null, ?string $column = null, bool $scoped = true, ?Closure $modifyRuleUsing = null): static
    {
        return $this->keep('exists', function () use ($table, $column, $scoped, $modifyRuleUsing): Exists {
            $table = $this->tableFor($table, 'exists');

            return $this->finish(Rule::exists($table, $column ?? $this->getColumn()), $scoped, $table, $modifyRuleUsing);
        });
    }

    private function getColumn(): string
    {
        return Str::afterLast($this->getName(), '.');
    }

    private function tableFor(?string $table, string $rule): string
    {
        return $table ?? $this->getModel() ?? throw new LogicException('Duo: '.$this->describe()."->{$rule}() doesn't know which table to look in. Name it, or give the form a model().");
    }

    /**
     * @template TRule of Unique|Exists
     *
     * @param  TRule  $rule
     * @return TRule
     */
    private function finish(Unique|Exists $rule, bool $scoped, string $table, ?Closure $modify): Unique|Exists
    {
        if ($scoped && is_subclass_of($table, Model::class)) {
            $key = (new $table)->getKeyName();
            $rule->where(fn (Builder $query) => $query->whereIn($key, $table::query()->select($key)));
        }

        $changed = $modify === null ? null : $this->evaluate($modify, ['rule' => $rule]);

        /** @var TRule */
        return $changed instanceof $rule ? $changed : $rule;
    }

    // --- Keeping them

    /**
     * The same rule twice means the last one, so that a setting can be changed further on.
     *
     * @param  mixed  $rule  The rule, or only its values
     */
    protected function keep(string $name, mixed $rule, bool|Closure $when = true): static
    {
        $this->rules[$name] = ['when' => $when, 'rule' => is_string($rule) && Str::before($rule, ':') === $name ? $rule : function () use ($name, $rule): mixed {
            $value = $this->evaluate($rule);

            return is_object($value) || (is_string($value) && str_starts_with($value, "{$name}:")) ? $value : self::write($name, (array) $value);
        }];

        return $this;
    }

    /** @param  array<array-key, mixed>  $values */
    private function keepWithField(string $name, string $field, array $values = []): static
    {
        return $this->keep($name, fn (): string => self::write($name, [$this->pathOf($field), ...array_values($values)]));
    }

    /** @param  string|list<string>  $fields */
    private function keepWithFields(string $name, string|array $fields): static
    {
        return $this->keep($name, fn (): string => self::write($name, array_map($this->pathOf(...), (array) $fields)));
    }

    private function keepComparison(string $name, string|int|float $field): static
    {
        return $this->keep($name, fn (): string => self::write($name, [is_string($field) ? $this->pathOf($field) : $field]));
    }

    private function keepDate(string $name, string|DateTimeInterface|Closure $date): static
    {
        return $this->keep($name, function () use ($name, $date): string {
            $date = $this->evaluate($date);

            // "starts_at" is a field if there is one, and "today" is not.
            if (is_string($date) && $this->getSchema()->getFieldAt($this->pathOf($date)) !== null) {
                $date = $this->pathOf($date);
            }

            return self::write($name, [$date]);
        });
    }

    /** @param  array<array-key, mixed>  $values */
    private static function write(string $name, array $values): string
    {
        return "{$name}:".implode(',', array_map(function (mixed $value): string {
            $value = match (true) {
                $value instanceof \BackedEnum => (string) $value->value,
                $value instanceof DateTimeInterface => $value->format('Y-m-d H:i:s'),
                is_bool($value) => $value ? 'true' : 'false',
                default => (string) $value,
            };

            return strpbrk($value, ',"') === false ? $value : '"'.str_replace('"', '""', $value).'"';
        }, $values));
    }

    // --- Using them

    /** @return list<mixed> */
    public function getRules(): array
    {
        $rules = [$this->isRequired() ? $this->getRequiredRule() : 'nullable', ...$this->getTypeRules()];

        foreach ($this->rules as ['rule' => $rule, 'when' => $when]) {
            if ($this->evaluate($when)) {
                $rules[] = $rule instanceof Closure && ! self::isOwnRule($rule) ? $this->evaluate($rule) : $rule;
            }
        }

        return array_values(array_filter($rules, fn (mixed $rule): bool => $rule !== null && $rule !== ''));
    }

    private static function isOwnRule(Closure $rule): bool
    {
        foreach ((new ReflectionFunction($rule))->getParameters() as $parameter) {
            if ($parameter->getName() === 'fail') {
                return true;
            }
        }

        return false;
    }

    protected function getRequiredRule(): string
    {
        return 'required';
    }

    /**
     * Rules that belong to this kind of field, such as "array" for one with several values.
     *
     * @return list<mixed>
     */
    protected function getTypeRules(): array
    {
        return [];
    }

    /**
     * For each value, if there can be more than one.
     *
     * @return list<mixed>
     */
    protected function getItemRules(): array
    {
        return [];
    }

    /** @return array<string, list<mixed>> */
    public function getRulesByPath(): array
    {
        $items = $this->getItemRules();

        return [$this->getPath() => $this->getRules(), ...($items === [] ? [] : [$this->getPath().'.*' => $items])];
    }

    /** @return array<string, string> */
    public function getMessagesByPath(): array
    {
        $messages = [];

        foreach ($this->messages as $rule => $message) {
            $messages["{$this->getPath()}.{$rule}"] = $messages["{$this->getPath()}.*.{$rule}"] = (string) $this->evaluate($message);
        }

        return $messages;
    }

    /** "The first name is required", but "The URL is required". */
    public function getValidationName(): string
    {
        $name = (string) ($this->evaluate($this->validationName) ?? $this->getLabel());

        return preg_match('/^\p{Lu}\p{Lu}/u', $name) === 1 ? $name : Str::lcfirst($name);
    }

    /** @return array<string, string> */
    public function getValidationNames(): array
    {
        return [$this->getPath() => $this->getValidationName(), "{$this->getPath()}.*" => $this->getValidationName()];
    }
}
