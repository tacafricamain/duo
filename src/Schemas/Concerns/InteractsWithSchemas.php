<?php

declare(strict_types=1);

namespace Duo\Schemas\Concerns;

use Duo\Schemas\Components\Field;
use Duo\Schemas\Components\Wizard;
use Duo\Schemas\Contracts\FindsOptions;
use Duo\Schemas\Schema;
use Illuminate\Support\ViewErrorBag;
use Livewire\Attributes\Renderless;
use Livewire\Drawer\Utils;
use Livewire\Exceptions\MethodNotFoundException;
use Livewire\Mechanisms\ExtendBlade\ExtendBlade;
use LogicException;
use ReflectionMethod;
use ReflectionNamedType;

use function Livewire\store;

/**
 * For a Livewire component with schemas. Each is a method that gets one and returns it, and can then be read as a property:
 *
 *     protected function form(Form $form): Form     $this->form
 *
 * Duo\Forms\WithForms is this trait under a friendlier name.
 */
trait InteractsWithSchemas
{
    /** @var array<string, Schema> */
    private array $duoSchemas = [];

    /** @var array<string, array<string, string>> What the page looked like, by schema and token. See Drawing */
    private array $duoDrawn = [];

    /** @var array<string, array<string, mixed>>|null The values before this request changed them, by schema and path */
    private ?array $duoBefore = null;

    private bool $duoOnlyForms = true;

    /** @var list<string>|null HTML that replaces only parts of the page, or null if the whole page is drawn */
    private ?array $duoChanges = null;

    /** @var array<array-key, mixed> */
    private array $duoIslands = [];

    public function getSchema(string $name): ?Schema
    {
        if (isset($this->duoSchemas[$name])) {
            return $this->duoSchemas[$name];
        }

        $class = self::getSchemaMethods()[$name] ?? null;

        if ($class === null) {
            return null;
        }

        // Kept before it is defined, so that the definition itself can ask for it.
        $schema = $this->duoSchemas[$name] = $class::make()->attachTo($this, $name);
        $defined = (new ReflectionMethod($this, $name))->invoke($this, $schema);

        return $defined === $schema ? $schema : throw new LogicException('Duo: '.static::class."::{$name}() has to return the {$name} it gets.");
    }

    /** @return array<string, class-string<Schema>> */
    private static function getSchemaMethods(): array
    {
        /** @var array<class-string, array<string, class-string<Schema>>> $known */
        static $known = [];

        if (! isset($known[static::class])) {
            $known[static::class] = [];

            foreach ((new \ReflectionClass(static::class))->getMethods() as $method) {
                $type = ($method->getParameters()[0] ?? null)?->getType();
                $returns = $method->getReturnType();

                if ($method->getNumberOfParameters() === 1 && ! $method->isStatic() && $type instanceof ReflectionNamedType && is_a($type->getName(), Schema::class, true)
                    && $returns instanceof ReflectionNamedType && is_a($returns->getName(), Schema::class, true)) {
                    $known[static::class][$method->getName()] = $type->getName();
                }
            }
        }

        return $known[static::class];
    }

    /** @return array<string, Schema> */
    private function getSchemas(): array
    {
        foreach (array_keys(self::getSchemaMethods()) as $name) {
            $this->getSchema($name);
        }

        return $this->duoSchemas;
    }

    // --- Livewire's hooks

    /** Runs after your own mount(), so the record is known. Forms that you didn't fill there are filled now. */
    public function mountInteractsWithSchemas(): void
    {
        foreach ($this->getSchemas() as $schema) {
            $schema->fillOnce();
        }
    }

    public function updatingInteractsWithSchemas(string $path): void
    {
        if ($this->duoBefore === null) {
            $this->duoBefore = array_map(fn (Schema $schema): array => $schema->getFieldValues(), $this->getSchemas());
        }

        $this->duoOnlyForms = $this->duoOnlyForms && $this->isInSchema($path);
    }

    /** Livewire calls this once for every change, when all of them have been made. */
    public function updatedInteractsWithSchemas(): void
    {
        $before = $this->duoBefore ?? [];
        $this->duoBefore = [];

        foreach ($before as $name => $values) {
            $this->duoSchemas[$name]->acceptChanges($values);
        }
    }

    private function isInSchema(string $path): bool
    {
        foreach ($this->getSchemas() as $schema) {
            $root = $schema->getStatePath();

            if ($root === '' ? $schema->getFieldAt($path) !== null : ($path === $root || str_starts_with($path, "{$root}."))) {
                return true;
            }
        }

        return false;
    }

    /**
     * After a change to a live field, only what looks different is sent. Anything else that is called draws the whole page.
     */
    public function callInteractsWithSchemas(string $methodName): void
    {
        // The browser can call every public method, and these are only for PHP.
        if (isset(self::getSchemaMethods()[$methodName]) || in_array($methodName, ['getSchema', 'callInteractsWithSchemas'], true)) {
            throw new MethodNotFoundException($methodName);
        }

        if ($methodName === '$commit' && $this->duoBefore !== null && $this->duoOnlyForms && $this->shouldSkipRender() === false) {
            $this->duoChanges = $this->findChanges();

            if ($this->duoChanges !== null) {
                $this->skipRender();
                // A form inside an island would otherwise make Livewire draw that whole island.
                [$this->duoIslands, $this->islands] = [$this->islands, []];
            }
        } elseif ($this->duoChanges !== null && $methodName !== '$commit') {
            $this->duoChanges = null;
            $this->islands = $this->duoIslands;
            store($this)->set('skipRender', false);
        }
    }

    /** @return list<string>|null */
    private function findChanges(): ?array
    {
        // Blade needs to know which component it draws for, as when Livewire draws the whole page.
        $blade = app(ExtendBlade::class);
        $blade->startLivewireRendering($this);
        $restore = [
            Utils::shareWithViews('__livewire', $this),
            Utils::shareWithViews('errors', (new ViewErrorBag)->put('default', $this->getErrorBag())),
        ];

        try {
            return $this->drawChanges();
        } finally {
            array_map(fn (callable $undo): mixed => $undo(), $restore);
            $blade->endLivewireRendering();
        }
    }

    /** @return list<string>|null */
    private function drawChanges(): ?array
    {
        $changes = [];

        foreach ($this->getSchemas() as $name => $schema) {
            if ($schema->isRedrawingPage() || ! isset($this->duoDrawn[$name])) {
                return null;
            }

            $view = $schema->view();
            $found = $schema->getDrawing()->changes($view->getRoot(), $this->duoDrawn[$name]);

            if ($found === null) {
                return null;
            }

            $changes = [...$changes, ...$found];
        }

        return $changes;
    }

    /**
     * @internal
     *
     * @param  array<string, array<string, string>>  $drawn
     */
    protected function rememberDrawn(array $drawn): void
    {
        $this->duoDrawn = $drawn;
    }

    /**
     * Called at the end of a request.
     *
     * @internal
     *
     * @return array<string, array<string, string>>
     */
    protected function finishDrawing(): array
    {
        if ($this->duoChanges !== null) {
            $this->renderedIslandFragments = [...$this->renderedIslandFragments, ...$this->duoChanges];
            $this->islands = $this->duoIslands;
        }

        foreach ($this->duoSchemas as $name => $schema) {
            if ($schema->getDrawnView() !== null && $schema->isLive()) {
                $this->duoDrawn[$name] = $schema->getDrawing()->fingerprints($schema->getDrawnView()->getRoot());
            }
        }

        return $this->duoDrawn;
    }

    // --- What the browser can ask for

    /**
     * Options that match what someone types in a select.
     *
     * @return list<array{string, string}>
     */
    #[Renderless]
    public function findDuoOptions(string $schema, string $token, string $search): array
    {
        $field = $this->getSchema($schema)?->getComponent($token);

        if (! $field instanceof Field || ! $field instanceof FindsOptions || ! $field->isEditable()) {
            return [];
        }

        return $field->findOptions(mb_substr($search, 0, 200));
    }

    /** Checks a step of a wizard before the next one opens. */
    public function checkDuoStep(string $schema, string $token, string $step): bool
    {
        $wizard = $this->getSchema($schema)?->getComponent($token);

        return $wizard instanceof Wizard && $wizard->isShown() && $wizard->checkStep($step);
    }
}
