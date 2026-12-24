<?php

declare(strict_types=1);

namespace Duo\Prototypes\Fields;

use Closure;
use Duo\Prototypes\Actions\Action;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

final class Field
{
    /** @var list<mixed> */
    private array $rules = [];

    /** @var (Closure(): array<array-key, string>)|null */
    private ?Closure $options = null;

    private ?Action $createAction = null;

    private function __construct(
        public readonly string $name,
        public readonly string $type,
        public readonly string $label,
    ) {}

    public static function text(string $name, ?string $label = null, string $type = 'text'): self
    {
        return new self($name, $type, $label ?? self::labelFor($name));
    }

    /** @param Closure(): array<array-key, string> $options only run when the field is drawn or validated */
    public static function select(string $name, Closure $options, ?string $label = null): self
    {
        $field = new self($name, 'select', $label ?? self::labelFor($name));
        $field->options = $options;

        return $field;
    }

    /** @param list<mixed> $rules */
    public function rules(array $rules): self
    {
        $this->rules = $rules;

        return $this;
    }

    /** Adds a button that opens another dialog. The value it returns is selected here. */
    public function createWith(Action $action): self
    {
        $this->createAction = $action;

        return $this;
    }

    public function getCreateAction(): ?Action
    {
        return $this->createAction;
    }

    /** @return list<mixed> */
    public function getRules(): array
    {
        return $this->options === null
            ? $this->rules
            : [...$this->rules, Rule::in(array_keys(($this->options)()))];
    }

    public function view(string $path, ?string $error, int $depth): FieldView
    {
        return new FieldView(
            name: $this->name,
            type: $this->type,
            label: $this->label,
            path: $path,
            id: 'duo-'.str_replace('.', '-', $path),
            required: in_array('required', $this->rules, true),
            options: $this->options === null ? [] : ($this->options)(),
            error: $error,
            createAction: $this->createAction?->isAllowed(null)
                ? $this->createAction->view(null, $depth + 1, as: $this->name)
                : null,
        );
    }

    private static function labelFor(string $name): string
    {
        return Str::of($name)->beforeLast('_id')->headline()->lower()->ucfirst()->toString();
    }
}
