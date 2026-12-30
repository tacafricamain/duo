<?php

declare(strict_types=1);

namespace Duo\Actions\Concerns;

use Closure;
use Duo\Actions\Action;
use Duo\Actions\ActionGroup;
use Duo\Actions\Finder;
use Duo\Actions\Place;
use Duo\Actions\Stop;
use Duo\Actions\Views\DialogView;
use Duo\Schemas\Components\Component;
use Duo\Schemas\Schema;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Contracts\View\View;
use Illuminate\Support\HtmlString;
use Illuminate\Validation\ValidationException;
use LogicException;

/** The dialog that opens first. An action has one as soon as there is something to ask or to show. */
trait HasDialog
{
    private bool|Closure $confirms = false;

    /** @var array<array-key, Component|null|false>|Closure|null */
    private array|Closure|null $components = null;

    /** @var (Closure(Schema): Schema)|null */
    private ?Closure $describesSchema = null;

    /** @var class-string<Schema> */
    private string $schemaClass = Schema::class;

    /** @var int|array<string, int> */
    private int|array $columns = 1;

    /** @var array<string, mixed>|Closure|null */
    private array|Closure|null $values = null;

    private string|Closure|null $dialogTitle = null;

    private string|Closure|null $dialogText = null;

    private Htmlable|View|Closure|null $dialogContent = null;

    private ?string $dialogSize = null;

    private ?string $side = null;

    private ?bool $dismissible = null;

    private string|Closure|false|null $submitLabel = null;

    private string|Closure|null $cancelLabel = null;

    /** @var array<string, string|Closure> */
    private array $extraSubmits = [];

    /** @var list<Action|ActionGroup>|Closure */
    private array|Closure $dialogActions = [];

    private ?string $operation = null;

    private bool|Closure $onlyShows = false;

    private ?Schema $schema = null;

    /** Asks "Are you sure?" first. */
    public function requiresConfirmation(bool|Closure $confirms = true): static
    {
        $this->confirms = $confirms;

        return $this;
    }

    /**
     * Fields to fill in first, or anything else a form can have, such as sections or a wizard. Closures get what was filled in as $data.
     * The fields start with the values of the record, if there is one.
     *
     * @param  array<array-key, Component|null|false>|Closure  $components
     */
    public function schema(array|Closure $components): static
    {
        $this->components = $components;

        return $this;
    }

    /**
     * A whole form that something else describes, such as that of a resource, with its columns and hooks.
     *
     * @internal
     *
     * @template T of Schema
     *
     * @param  class-string<T>  $class
     * @param  Closure(T): T  $describe
     */
    public function schemaFrom(string $class, Closure $describe): static
    {
        /** @var Closure(Schema): Schema $describe */
        $this->schemaClass = $class;
        $this->describesSchema = $describe;

        return $this;
    }

    private function hasFields(): bool
    {
        return $this->components !== null || $this->describesSchema !== null;
    }

    /**
     * Whether nobody said yet what happens when someone presses it.
     *
     * @internal
     */
    public function isBlank(): bool
    {
        return ! $this->hasFields() && $this->dialogContent === null && $this->url === null && $this->event === null && $this->work === null;
    }

    /** @param  int|array<string, int>  $columns  Columns for the fields. See the same setting of a form */
    public function columns(int|array $columns): static
    {
        $this->columns = $columns;

        return $this;
    }

    /** @param  array<string, mixed>|Closure  $values  The first values of the fields, instead of those of the record */
    public function fillUsing(array|Closure $values): static
    {
        $this->values = $values;

        return $this;
    }

    public function dialogTitle(string|Closure|null $title): static
    {
        $this->dialogTitle = $title;

        return $this;
    }

    /** A sentence below the title. */
    public function dialogText(string|Closure|null $text): static
    {
        $this->dialogText = $text;

        return $this;
    }

    /** A view, or other HTML, above the fields. */
    public function dialogContent(Htmlable|View|Closure|null $content): static
    {
        $this->dialogContent = $content;

        return $this;
    }

    /** @param  'sm'|'md'|'lg'|'full'  $size  Without this: "sm" for a question, and otherwise "md" */
    public function dialogSize(string $size): static
    {
        $this->dialogSize = $size;

        return $this;
    }

    /** @param  'end'|'start'|'bottom'  $side  Opens at this side of the screen, instead of in the middle */
    public function sheet(string $side = 'end'): static
    {
        $this->side = $side;

        return $this;
    }

    /** Whether a click outside closes it. It does, unless there is something to fill in. */
    public function dismissible(bool $dismissible = true): static
    {
        $this->dismissible = $dismissible;

        return $this;
    }

    /** The text on the button that does it. False leaves that button out, for a dialog that only shows something. */
    public function submitLabel(string|Closure|false $label): static
    {
        $this->submitLabel = $label;

        return $this;
    }

    public function cancelLabel(string|Closure $label): static
    {
        $this->cancelLabel = $label;

        return $this;
    }

    /** One more button that does it, but a little differently: "Save as draft". Closures get its name as $button, which is null for the normal one. */
    public function extraSubmit(string $name, string|Closure $label): static
    {
        $this->extraSubmits[$name] = preg_match('/^[\w-]+$/', $name) === 1 ? $label : throw new LogicException("Duo: \"{$name}\" can't be the name of a button. Use letters, digits, _ and -.");

        return $this;
    }

    /** @param  list<Action|ActionGroup>|Closure  $actions  Other buttons at the bottom of the dialog. Theirs can open dialogs too */
    public function dialogActions(array|Closure $actions): static
    {
        $this->dialogActions = $actions;

        return $this;
    }

    /** What visibleOn() and disabledOn() of the fields compare with, such as "create" or "edit". */
    public function operation(string $operation): static
    {
        $this->operation = $operation;

        return $this;
    }

    /** Shows the fields, but nothing can be changed. */
    public function readOnly(bool|Closure $readOnly = true): static
    {
        $this->onlyShows = $readOnly;

        return $this;
    }

    // --- Asking

    public function hasDialog(): bool
    {
        return $this->hasFields() || $this->dialogContent !== null || $this->evaluate($this->confirms);
    }

    /** What the dialog holds, while it is open. */
    public function getSchema(): ?Schema
    {
        return $this->schema;
    }

    /**
     * Called when its dialog opens, and again in every request while it is open.
     *
     * @internal
     */
    public function openSchema(object $livewire, string $name, string $path): Schema
    {
        $schema = $this->schemaClass::make()->attachTo($livewire, $name)->statePath($path)->columns($this->columns)
            ->model($this->getRecordToFill() ?? $this->getModel())
            ->disabled($this->isReadOnly());

        // Kept first, so that the fields can ask for it.
        $this->schema = $schema;
        $this->operation === null || $schema->operation($this->operation);
        $this->addHooks($schema);

        return match (true) {
            $this->components !== null => $schema->schema((array) $this->evaluate($this->components)),
            $this->describesSchema !== null => ($this->describesSchema)($schema),
            default => $schema->schema([]),
        };
    }

    /** @return array<string, mixed>|null Null for those of the record */
    protected function getFirstValues(): ?array
    {
        return $this->values === null ? null : (array) $this->evaluate($this->values);
    }

    /**
     * @internal
     *
     * @throws Stop
     */
    public function fillSchema(): void
    {
        $this->schema?->fill($this->getFirstValues());
    }

    /**
     * @internal
     *
     * @return array<string, mixed>
     *
     * @throws Stop
     * @throws ValidationException
     */
    public function validateSchema(): array
    {
        return $this->schema?->validate() ?? [];
    }

    protected function isReadOnly(): bool
    {
        return (bool) $this->evaluate($this->onlyShows);
    }

    protected function getDialogTitle(): string
    {
        return (string) ($this->evaluate($this->dialogTitle) ?? $this->getDefaultDialogTitle());
    }

    protected function getDefaultDialogTitle(): string
    {
        return $this->isQuestion() ? $this->getLabel().'?' : $this->getLabel();
    }

    protected function getDialogText(): ?string
    {
        return $this->evaluate($this->dialogText) ?? ($this->isQuestion() ? $this->getDefaultDialogText() : null);
    }

    protected function getDefaultDialogText(): string
    {
        return __('duo::actions.sure');
    }

    /** Whether the dialog only asks for a yes. */
    private function isQuestion(): bool
    {
        return ! $this->hasFields() && $this->dialogContent === null;
    }

    protected function canSubmit(): bool
    {
        return $this->submitLabel !== false && ! $this->isReadOnly();
    }

    protected function getSubmitLabel(): string
    {
        return (string) ($this->evaluate($this->submitLabel === false ? null : $this->submitLabel) ?? $this->getDefaultSubmitLabel());
    }

    protected function getDefaultSubmitLabel(): string
    {
        return $this->getLabel();
    }

    /** @return array<string, string|Closure> */
    protected function getExtraSubmits(): array
    {
        return $this->extraSubmits;
    }

    /** @internal */
    public function hasSubmit(?string $button): bool
    {
        return $this->canSubmit() && ($button === null || isset($this->getExtraSubmits()[$button]));
    }

    /** @return list<Action|ActionGroup> */
    private function getDialogActions(string $dialog): array
    {
        /** @var list<Action|ActionGroup> $actions */
        $actions = array_values(array_filter((array) $this->evaluate($this->dialogActions)));
        $livewire = $this->getLivewire() ?? throw new LogicException('Duo: '.$this->describe().' has no Livewire component.');

        foreach ($actions as $action) {
            $action->placeAt(Place::inDialog($livewire, $dialog, $this));
        }

        return $actions;
    }

    /** @internal */
    public function getDialogAction(string $dialog, string $name): ?Action
    {
        return Finder::find($this->getDialogActions($dialog), $name);
    }

    /** @internal */
    public function toDialog(string $id, string $name): DialogView
    {
        $canSubmit = $this->canSubmit();
        $label = $canSubmit ? $this->getSubmitLabel() : null;
        $extra = [];

        foreach ($canSubmit ? $this->getExtraSubmits() : [] as $button => $text) {
            $extra["submitDuoDialog('{$id}', '{$button}')"] = (string) $this->evaluate($text);
        }

        $schema = ! $this->hasFields() ? null : $this->schema?->submits((string) $label, $extra)->view();
        $content = $this->evaluate($this->dialogContent);

        return new DialogView(
            id: $id,
            name: $name,
            title: $this->getDialogTitle(),
            text: $this->getDialogText(),
            content: $content === null ? null : new HtmlString($content instanceof View ? $content->render() : e($content)),
            form: $schema,
            actions: array_values(array_filter(array_map(fn (Action|ActionGroup $action): ?Htmlable => $action->toView(), $this->getDialogActions($name)))),
            // A wizard has a button of its own at the last step.
            submitLabel: $schema?->hasWizard ? null : $label,
            extraSubmits: $schema?->hasWizard ? [] : $extra,
            cancelLabel: $this->evaluate($this->cancelLabel) ?? __($canSubmit ? 'duo::ui.cancel' : 'duo::ui.close'),
            isDanger: $this->isDanger(),
            isQuestion: $this->isQuestion(),
            size: $this->dialogSize ?? ($this->isQuestion() ? 'sm' : 'md'),
            side: $this->side,
            isDismissible: $this->dismissible ?? ($schema === null || ! $schema->canSubmit),
        );
    }
}
