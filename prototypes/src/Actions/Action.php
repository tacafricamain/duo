<?php

declare(strict_types=1);

namespace Duo\Prototypes\Actions;

use Closure;
use Duo\Prototypes\Fields\Field;
use Duo\Prototypes\Fields\FieldView;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use LogicException;

final class Action
{
    private ?string $label = null;

    private ?string $title = null;

    private ?string $submitLabel = null;

    private ?string $text = null;

    private bool $danger = false;

    private bool $needsRecord = false;

    private ?string $ability = null;

    /** @var class-string<Model>|null */
    private ?string $model = null;

    /** @var list<Field> */
    private array $fields = [];

    /** @var (Closure(array<string, mixed>, mixed): mixed)|null */
    private ?Closure $handler = null;

    private ?string $success = null;

    private function __construct(public readonly string $name) {}

    public static function make(string $name): self
    {
        return new self($name);
    }

    public function label(string $label): self
    {
        $this->label = $label;

        return $this;
    }

    public function title(string $title): self
    {
        $this->title = $title;

        return $this;
    }

    public function submitLabel(string $label): self
    {
        $this->submitLabel = $label;

        return $this;
    }

    public function text(string $text): self
    {
        $this->text = $text;

        return $this;
    }

    public function success(string $message): self
    {
        $this->success = $message;

        return $this;
    }

    public function danger(): self
    {
        $this->danger = true;

        return $this;
    }

    /** Policy method checked against the record. */
    public function onRecord(string $ability): self
    {
        $this->ability = $ability;
        $this->needsRecord = true;

        return $this;
    }

    /**
     * Policy method checked against the model class, for creating.
     *
     * @param  class-string<Model>  $model
     */
    public function onModel(string $ability, string $model): self
    {
        $this->ability = $ability;
        $this->model = $model;

        return $this;
    }

    /** @param list<Field> $fields */
    public function fields(array $fields): self
    {
        $this->fields = $fields;

        return $this;
    }

    /**
     * What to do on submit. When the action was opened from a field, the returned value goes into that field.
     *
     * @template TRecord of Model
     *
     * @param  Closure(array<string, mixed>, TRecord|null): mixed  $handler
     */
    public function using(Closure $handler): self
    {
        $this->handler = $handler;

        return $this;
    }

    public function needsRecord(): bool
    {
        return $this->needsRecord;
    }

    /** Strict: an action without a policy is a mistake, not an open door. */
    public function isAllowed(?Model $record): bool
    {
        if ($this->ability === null) {
            throw new LogicException("Action [{$this->name}] has no policy. Call onRecord() or onModel().");
        }

        if ($this->needsRecord) {
            return $record !== null && Gate::allows($this->ability, $record);
        }

        return Gate::allows($this->ability, $this->model);
    }

    /** @return array<string, mixed> */
    public function initialData(?Model $record): array
    {
        $data = [];

        foreach ($this->fields as $field) {
            $value = $record?->getAttribute($field->name);
            $data[$field->name] = is_scalar($value) ? (string) $value : '';
        }

        return $data;
    }

    /** @return list<Field> */
    public function getFields(): array
    {
        return $this->fields;
    }

    public function findField(string $name): ?Field
    {
        foreach ($this->fields as $field) {
            if ($field->name === $name) {
                return $field;
            }
        }

        return null;
    }

    /** @param array<string, mixed> $data */
    public function run(array $data, ?Model $record): mixed
    {
        return $this->handler === null ? null : ($this->handler)($data, $record);
    }

    public function getLabel(): string
    {
        return $this->label ?? Str::of($this->name)->headline()->lower()->ucfirst()->toString();
    }

    public function getSuccess(): ?string
    {
        return $this->success;
    }

    public function view(?string $recordKey, int $depth = 0, ?string $as = null): ActionView
    {
        return new ActionView($as ?? $this->name, $this->getLabel(), $this->danger, $recordKey, $depth);
    }

    /** @param list<FieldView> $fields */
    public function dialog(string $id, int $depth, array $fields, bool $isTop): DialogView
    {
        return new DialogView(
            id: $id,
            depth: $depth,
            title: $this->title ?? $this->getLabel(),
            text: $this->text,
            submitLabel: $this->submitLabel ?? $this->getLabel(),
            danger: $this->danger,
            fields: $fields,
            isTop: $isTop,
        );
    }
}
