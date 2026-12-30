<?php

declare(strict_types=1);

namespace Duo\Actions;

use Closure;
use Duo\Actions\Concerns\HasDialog;
use Duo\Actions\Concerns\HasLook;
use Duo\Actions\Concerns\HasPermission;
use Duo\Actions\Concerns\HasRecord;
use Duo\Actions\Concerns\HasSteps;
use Duo\Actions\Views\ActionView;
use Duo\Notifications\Contracts\Button;
use Duo\Schemas\Components\Component;
use Duo\Schemas\Contracts\Part;
use Duo\Support\Evaluator;
use Duo\Ui\Attributes;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;
use InvalidArgumentException;
use LogicException;

/**
 * Something that people can do, and the button for it. It opens an address, runs PHP, or first opens a dialog that
 * asks for confirmation or for what it needs to know.
 *
 * The same class is behind every button of Duo: on a page, in a form, in a dialog, in a table and in a message.
 */
class Action implements Button, Htmlable, Part
{
    use HasDialog;
    use HasLook;
    use HasPermission;
    use HasRecord;
    use HasSteps;

    private ?Place $place = null;

    /** @var array<string, mixed> */
    private array $arguments = [];

    final public function __construct(private readonly string $name)
    {
        if (preg_match('/^[A-Za-z][\w-]*$/', $name) !== 1) {
            throw new InvalidArgumentException($name === ''
                ? 'Duo: an action needs a name: Action::make(\'archive\').'
                : "Duo: \"{$name}\" can't be the name of an action. Use letters, digits, _ and -.");
        }

        $this->setUp();
    }

    /** @param  string|null  $name  An action with a class of its own is named after it: SendInvoice is "sendInvoice" */
    public static function make(?string $name = null): static
    {
        return new static($name ?? Str::camel((string) preg_replace('/Action$/', '', class_basename(static::class))));
    }

    /** Settings that every action of this kind starts with. */
    protected function setUp(): void {}

    // --- Where it is

    /** @internal */
    public function placeAt(Place $place): static
    {
        $this->place = $place;

        return $this;
    }

    /** @internal */
    public function attachTo(Component $component): void
    {
        $this->place = Place::inComponent($component);
    }

    public function getName(): string
    {
        return $this->name;
    }

    protected function getPlace(): ?Place
    {
        return $this->place;
    }

    /** The Livewire component it is on. */
    public function getLivewire(): ?object
    {
        return $this->place?->livewire;
    }

    /** The action whose dialog this one is in. */
    public function getParent(): ?Action
    {
        return $this->place?->parent;
    }

    /**
     * The same action, with something of its own for one button: `{{ $this->move->with(['to' => 'archive']) }}`.
     * Closures get them as $arguments. The browser can't change them.
     *
     * @param  array<string, mixed>  $arguments
     */
    public function with(array $arguments): static
    {
        $copy = clone $this;
        $copy->arguments = [...$this->arguments, ...$arguments];

        return $copy;
    }

    /**
     * Called when someone presses the button, before anything else. Arguments that are added here stay the same until the
     * dialog is sent.
     *
     * @internal
     */
    public function start(): static
    {
        return $this;
    }

    /** @return array<string, mixed> */
    public function getArguments(): array
    {
        return $this->arguments;
    }

    // --- Closures

    /**
     * Runs a closure of this action. It can ask for $record, $data (what was filled in), $arguments, $action, $parent
     * (the action whose dialog the button is in), $result (what action() returned) and $livewire. In a form it can also
     * ask for $get, $set and $state, which are about the form that the button is in.
     *
     * @param  array<string, mixed>  $more
     */
    public function evaluate(mixed $value, array $more = []): mixed
    {
        if (! $value instanceof Closure) {
            return $value;
        }

        [$named, $typed] = $this->place?->getContext() ?? [[], []];
        $self = fn (): Action => $this;
        $record = fn (): ?Model => $this->getRecord();

        return Evaluator::run($value, [
            ...$named,
            'record' => $record,
            'data' => fn (): ?array => $this->getData(),
            'arguments' => fn (): array => $this->arguments,
            'result' => fn (): mixed => $this->getResult(),
            'action' => $self,
            'parent' => fn (): ?Action => $this->getParent(),
            ...array_map(fn (mixed $item): Closure => fn (): mixed => $item, $more),
        ], [static::class => $self, Model::class => $record] + $typed, $this->describe());
    }

    /** For messages to the developer. */
    protected function describe(): string
    {
        return class_basename($this)."::make('{$this->name}')";
    }

    // --- Drawing

    public function toView(): ?ActionView
    {
        if (! $this->isVisible()) {
            return null;
        }

        // Someone who may not use it only sees it with explainRefusal(), so the policy isn't asked again without that.
        $refusal = $this->explainsRefusal ? $this->getRefusal() : null;
        $url = $this->getUrl();
        $isDisabled = $refusal !== null || $this->isDisabled();
        $keys = $this->getShortcuts();

        if ($this->getShape() === 'icon-button' && $this->getIcon() === null) {
            throw new LogicException('Duo: '.$this->describe().' is only an icon, so it needs ->icon(\'...\').');
        }

        return new ActionView(
            name: $this->name,
            label: $this->getLabel(),
            icon: $this->getIcon(),
            iconEnd: $this->getIconEnd(),
            pressedIcon: $this->getPressedIcon(),
            shape: $this->getShape(),
            variant: $this->getVariant(),
            isDanger: $this->isDanger(),
            size: $this->getSize(),
            badge: $this->getBadge(),
            badgeTone: $this->getBadgeTone(),
            tooltip: $refusal ?? $this->getTooltip(),
            url: $url,
            opensNewTab: $this->opensNewTab(),
            isDisabled: $isDisabled,
            isPressed: $this->isPressed(),
            attributes: Attributes::make([
                'wire:key' => "action-{$this->name}",
                ...($isDisabled || $url !== null ? [] : $this->getClick()),
                ...($keys === [] ? [] : ['data-duo-keys' => implode(' ', $keys), 'aria-keyshortcuts' => Shortcut::describe($keys)]),
                ...(array) $this->evaluate($this->getExtraAttributes()),
            ]),
        );
    }

    /** @return array<string, mixed> What happens on a click, for the browser */
    private function getClick(): array
    {
        if ($this->event !== null) {
            return ['data-duo-event' => $this->event, 'data-duo-detail' => (string) json_encode((object) $this->evaluate($this->detail))];
        }

        $place = $this->place;

        if ($place === null || ! method_exists($place->livewire, 'callDuoAction')) {
            throw new LogicException('Duo: '.$this->describe().' runs PHP when it is pressed, and for that '.($place === null
                ? 'it has to be in a Livewire component. For a link, use ->url().'
                : $place->livewire::class.' needs `use '.WithActions::class.';`.'));
        }

        return [
            'wire:click' => 'callDuoAction('.implode(', ', array_map(fn (string $value): string => "'{$value}'", array_filter([$place->pathOf($this->name), $this->getSignedDetails()]))).')',
            'data-duo-action' => true,
            'data-duo-optimistic' => $this->optimistic,
        ];
    }

    /** The record and the arguments of this button, signed so that the browser can't change them. */
    private function getSignedDetails(): ?string
    {
        $key = $this->getKeyOfButton();

        return $this->place === null || ($key === null && $this->arguments === []) ? null : Signature::sign($this->place, $this->name, $key, $this->arguments);
    }

    public function toHtml(): string
    {
        return $this->toView()?->toHtml() ?? '';
    }

    /** An action in a message. The page it was on may be gone when someone presses it, so it can't run PHP. */
    public function toButton(): array
    {
        return ['label' => $this->getLabel(), ...match (true) {
            $this->getUrl() !== null => array_filter(['url' => $this->getUrl(), 'newTab' => $this->opensNewTab()]),
            $this->event !== null => ['event' => $this->event, 'detail' => (array) $this->evaluate($this->detail)],
            default => throw new LogicException('Duo: '.$this->describe().' is in a message, so it can only have ->url() or ->dispatch().'),
        }];
    }
}
