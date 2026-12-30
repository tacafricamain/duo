<?php

declare(strict_types=1);

namespace Duo\Actions;

use Duo\Actions\Views\ActionList;
use Duo\Schemas\Concerns\InteractsWithSchemas;
use Livewire\Exceptions\MethodNotFoundException;
use Livewire\Livewire;
use LogicException;
use ReflectionMethod;
use ReflectionNamedType;

/**
 * For a Livewire component with actions. Each is a method that gets one and returns it, and can then be printed:
 *
 *     protected function archive(Action $action): Action     {{ $this->archive }}
 *
 * Their dialogs are added to the end of the component's HTML, so there is nothing else to put in the view.
 */
trait WithActions
{
    use InteractsWithSchemas;

    /** @var array<array-key, mixed> What is filled in in the dialogs that are open, from the lowest one up */
    public array $duoDialogs = [];

    /** @var array<string, Action> */
    protected array $duoActions = [];

    /** @var list<Action|ActionGroup>|null */
    protected ?array $duoActionList = null;

    /** One of the actions of this component: a method, or one of getActions(). */
    public function getAction(string $name): ?Action
    {
        if (isset($this->duoActions[$name])) {
            return $this->duoActions[$name];
        }

        $class = self::getActionMethods()[$name] ?? null;

        if ($class === null) {
            return Finder::find($this->getPlacedActions(), $name);
        }

        $action = $class::make($name)->placeAt(Place::onPage($this));
        $defined = (new ReflectionMethod($this, $name))->invoke($this, $action);

        $defined === $action || throw new LogicException('Duo: '.static::class."::{$name}() has to return the {$name} action it gets.");
        $this->askDuoPage('prepareAction', $action);

        return $this->duoActions[$name] = $action;
    }

    /** The action whose dialog holds these fields: "dialog-0" is the lowest one. */
    public function getOpenAction(string $dialog): ?Action
    {
        return $this->getDuoDialogs()->getAction($dialog);
    }

    /** What getActions() has, for a view. Hidden ones are left out. */
    protected function drawActions(): ActionList
    {
        return new ActionList($this->getPlacedActions());
    }

    /**
     * Calls a method that the component may have:
     *
     *     protected function getActions(): array                              the actions of the page as a whole
     *     protected function prepareAction(Action|ActionGroup $action): void  what an action still lacks
     *
     * They have no default here, because a page that uses this trait again, or WithTables, would get that default instead
     * of what the page it extends says.
     */
    private function askDuoPage(string $method, mixed ...$arguments): mixed
    {
        return method_exists($this, $method) ? $this->{$method}(...$arguments) : null;
    }

    /** @return list<Action|ActionGroup> */
    protected function getPlacedActions(): array
    {
        if ($this->duoActionList === null) {
            $actions = $this->duoActionList = array_values(array_filter((array) $this->askDuoPage('getActions')));

            foreach ($actions as $action) {
                $action->placeAt(Place::onPage($this));
                $this->askDuoPage('prepareAction', $action);
            }
        }

        return $this->duoActionList ?? [];
    }

    /** @return array<string, class-string<Action>> */
    private static function getActionMethods(): array
    {
        /** @var array<class-string, array<string, class-string<Action>>> $known */
        static $known = [];

        if (! isset($known[static::class])) {
            $known[static::class] = [];

            foreach ((new \ReflectionClass(static::class))->getMethods() as $method) {
                $type = ($method->getParameters()[0] ?? null)?->getType();
                $returns = $method->getReturnType();

                if ($method->getNumberOfParameters() === 1 && ! $method->isStatic() && $type instanceof ReflectionNamedType && is_a($type->getName(), Action::class, true)
                    && $returns instanceof ReflectionNamedType && is_a($returns->getName(), Action::class, true)) {
                    property_exists(static::class, $method->getName()) && throw new LogicException('Duo: '.static::class."::{$method->getName()}() can't be an action, because there is a property \${$method->getName()}. Give it another name, such as {$method->getName()}Client().");
                    $known[static::class][$method->getName()] = $type->getName();
                }
            }
        }

        return $known[static::class];
    }

    /** @internal */
    protected function getDuoDialogs(): Dialogs
    {
        $dialogs = $this->duoPlaces['dialogs'] ??= new Dialogs($this);

        return $dialogs instanceof Dialogs ? $dialogs : throw new LogicException('Duo: something else took the place of the dialogs.');
    }

    // --- Livewire's hooks

    public function bootWithActions(): void
    {
        $this->getDuoDialogs();
    }

    /** /clients?action=create opens that dialog together with the page. */
    public function mountWithActions(): void
    {
        $name = request()->query('action');
        $record = request()->query('record');

        if (is_string($name) && $name !== '' && ! Livewire::isLivewireRequest()) {
            $this->getDuoDialogs()->openFromLink($name, is_string($record) && $record !== '' ? $record : null);
        }
    }

    public function callWithActions(string $methodName): void
    {
        // The browser can call every public method, and these are only for PHP.
        if (isset(self::getActionMethods()[$methodName]) || in_array($methodName, ['getAction', 'getOpenAction', 'callWithActions'], true)) {
            throw new MethodNotFoundException($methodName);
        }
    }

    // --- What the browser can ask for

    /** Someone pressed a button. */
    public function callDuoAction(string $path, ?string $signed = null): mixed
    {
        return $this->getDuoDialogs()->press($path, $signed);
    }

    /** Someone pressed the button of a dialog. */
    public function submitDuoDialog(string $id, ?string $button = null): mixed
    {
        return $this->getDuoDialogs()->submit($id, $button);
    }

    /** Someone closed a dialog. The browser did so already. */
    public function closeDuoDialog(string $id): void
    {
        $this->getDuoDialogs()->close($id);
    }

    /** Someone pressed Undo after deleting something. */
    public function undoDuoDelete(string $token): void
    {
        Undo::run($token);
    }
}
