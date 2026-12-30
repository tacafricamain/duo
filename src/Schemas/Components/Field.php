<?php

declare(strict_types=1);

namespace Duo\Schemas\Components;

use Closure;
use Duo\Schemas\Concerns\HasRules;
use Duo\Schemas\Concerns\HasState;
use Duo\Schemas\Path;
use Duo\Schemas\Views\ComponentView;
use Duo\Schemas\Views\FieldView;
use Illuminate\Support\Str;
use InvalidArgumentException;

/**
 * A component with a value. Extend it to make your own: `php artisan make:duo-field`.
 */
abstract class Field extends Component
{
    use HasRules;
    use HasState;

    private string|Closure|null $label = null;

    private string|Closure|null $hint = null;

    private string|Closure|null $placeholder = null;

    private ?bool $marksOptional = null;

    private bool $autofocus = false;

    /** @var array<string, mixed>|Closure */
    private array|Closure $inputAttributes = [];

    /** Whether its HTML shows the value itself, instead of leaving that to wire:model. */
    protected bool $drawsState = false;

    /** Whether "(optional)" beside the label makes sense for this kind of field. */
    protected bool $canBeOptional = true;

    final public function __construct(private readonly string $name)
    {
        if (preg_match('/^[A-Za-z_][\w-]*(\.[\w-]+)*$/', $name) !== 1) {
            throw new InvalidArgumentException("Duo: \"{$name}\" can't be the name of a field. Use letters, digits and _, with dots for a value inside another: \"address.city\".");
        }

        $this->setUp();
    }

    public static function make(string $name): static
    {
        return new static($name);
    }

    /** Settings that every field of this kind starts with. */
    protected function setUp(): void {}

    /** Without one, the label is made from the name: "first_name" becomes "First name", and "doctor_id" becomes "Doctor". */
    public function label(string|Closure $label): static
    {
        $this->label = $label;

        return $this;
    }

    /** Small text below the field. */
    public function hint(string|Closure|null $hint): static
    {
        $this->hint = $hint;

        return $this;
    }

    public function placeholder(string|Closure|null $placeholder): static
    {
        $this->placeholder = $placeholder;

        return $this;
    }

    /** Whether the label says "(optional)". By default it does if the field isn't required. */
    public function marksOptional(bool $marks = true): static
    {
        $this->marksOptional = $marks;

        return $this;
    }

    /** Puts the cursor in this field when the page opens. */
    public function autofocus(bool $autofocus = true): static
    {
        $this->autofocus = $autofocus;

        return $this;
    }

    /** Shown, but it can't be changed here. Unlike a disabled field it is saved, for a value that PHP fills in. */
    public function readOnly(bool|Closure $readOnly = true): static
    {
        $this->states['readOnly'] = $readOnly;

        return $this;
    }

    /**
     * More HTML attributes for the control itself.
     *
     * @param  array<string, mixed>|Closure  $attributes
     */
    public function extraInputAttributes(array|Closure $attributes): static
    {
        $this->inputAttributes = $attributes;

        return $this;
    }

    // --- Asking

    public function getName(): string
    {
        return $this->name;
    }

    public function getOwnKey(): string
    {
        return parent::getOwnKey() ?? $this->name;
    }

    /** Where its value is: "data.address.city". */
    public function getPath(): string
    {
        return Path::join($this->getContainerPath(), $this->name);
    }

    public function getChildPath(): string
    {
        return $this->getPath();
    }

    public function getState(): mixed
    {
        return $this->read($this->getSchema()->getRawValue($this->getPath()));
    }

    public function getLabel(): string
    {
        return (string) ($this->evaluate($this->label) ?? Str::ucfirst(str_replace(['_', '-'], ' ', Str::snake((string) preg_replace('/_id$/', '', Str::afterLast($this->name, '.'))))));
    }

    public function isReadOnly(): bool
    {
        return $this->state('readOnly');
    }

    /** Whether the browser may change it. Whatever it sends for other fields is ignored. */
    public function isEditable(): bool
    {
        return $this->isVisible() && ! $this->isDisabled() && ! $this->isReadOnly();
    }

    protected function describe(): string
    {
        return class_basename($this)."::make('{$this->name}')";
    }

    /** The value in words, for the summary of a wizard. */
    public function getText(): string
    {
        $value = $this->getState();

        return is_array($value) ? implode(', ', array_filter($value, is_scalar(...))) : (is_scalar($value) ? (string) $value : '');
    }

    /** @internal */
    public function isInSummary(): bool
    {
        return true;
    }

    // --- Drawing

    /**
     * HTML attributes for the control.
     *
     * @return array<string, mixed>
     */
    protected function inputAttributes(): array
    {
        return [];
    }

    public function toView(): ?ComponentView
    {
        if (! $this->isVisible()) {
            return null;
        }

        $required = $this->isRequired();
        $disabled = $this->isDisabled();
        $readOnly = $this->isReadOnly();
        // In a form that is disabled as a whole, text can still be read well and copied.
        $onlyShows = $readOnly || $this->getSchema()->isDisabled();
        $changes = isset($this->conditions['required']);
        $marks = $this->canBeOptional && ! $disabled && ! $readOnly && ($this->marksOptional ?? $this->getSchema()->isMarkingOptional());

        $id = $this->getId();
        $hint = $this->evaluate($this->hint);
        $error = $this->getSchema()->getErrors($this->getPath())[0] ?? null;

        return new FieldView(
            name: $this->name,
            path: $this->getPath(),
            label: $this->getLabel(),
            hint: $hint,
            error: $error,
            required: $required,
            optional: ! $required && $marks,
            disabled: $disabled,
            readOnly: $readOnly,
            rules: array_values(array_filter($this->getRules(), is_string(...))),
            state: $this->getState(),
            drawsState: $this->drawsState,
            canBecomeOptional: $changes && $marks,
            input: [
                ...$this->inputAttributes(),
                $this->getModelAttribute() => $this->getPath(),
                'id' => $id,
                'aria-invalid' => $error === null ? null : 'true',
                'aria-describedby' => trim(($hint === null ? '' : "{$id}-hint").($error === null ? '' : " {$id}-error")) ?: null,
                'placeholder' => $this->evaluate($this->placeholder),
                // Only a field with text in it can be read-only in HTML. The others are disabled, but still saved.
                'disabled' => $onlyShows ? ! $this->isTyped() || ($this->isDisabledForGood() && ! $this->getSchema()->isDisabled()) : $this->isDisabledForGood(),
                'readonly' => $onlyShows && $this->isTyped(),
                'aria-required' => $required ? 'true' : ($changes ? 'false' : null),
                'autofocus' => $this->autofocus && ! $onlyShows,
                ...(array) $this->evaluate($this->inputAttributes),
            ],
            parent: $this->viewArguments(),
        );
    }

    /** Readable, so that a developer who looks at the page finds the field. */
    protected function getId(): string
    {
        return $this->getSchema()->getId().'-'.str_replace('.', '-', $this->getKeyForId());
    }

    private function getKeyForId(): string
    {
        // Two fields with the same name can't have the same id.
        $path = Path::join('', $this->getPath());

        return str_contains($this->getKey(), '~') ? $path.'-'.$this->getToken() : $path;
    }
}
