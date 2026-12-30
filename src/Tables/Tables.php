<?php

declare(strict_types=1);

namespace Duo\Tables;

use Closure;
use Duo\Actions\Action;
use Duo\Actions\Contracts\HoldsActions;
use Duo\Schemas\Contracts\HoldsSchemas;
use Duo\Schemas\Views\Drawing;
use Duo\Support\ComponentName;
use Illuminate\Support\HtmlString;
use Livewire\Component;
use Livewire\Livewire;

/**
 * The tables of one Livewire component: what someone changes in them, and which part of the page that touches.
 *
 * A table has two parts that can be replaced on their own. The inner one has the records and the pages, for when someone
 * searches, sorts or goes to another page. The outer one is the whole table, for when they change a filter.
 */
final class Tables implements HoldsActions, HoldsSchemas
{
    /** A change to one of these only changes the inner part. */
    private const array INNER = ['search', 'finds', 'sort', 'page', 'perPage', 'ready', 'records'];

    /** These don't change what is on the page. */
    private const array SILENT = ['selected', 'drafts'];

    /** What is kept between visits, or is in the address. */
    private const array KEPT = ['search', 'finds', 'sort', 'filters', 'group', 'tab', 'page', 'perPage'];

    /** @var array<string, true> The tables that were drawn in this request */
    private array $drawn = [];

    /** @var array<string, true> Those that a page draws with its own HTML */
    private array $byHand = [];

    public function __construct(private readonly Component $livewire) {}

    public static function of(Component $livewire): self
    {
        $tables = (fn (): mixed => $this->duoPlaces['tables'] ?? null)->call($livewire);

        return $tables instanceof self ? $tables : throw new \LogicException('Duo: '.$livewire::class.' needs `use '.WithTables::class.';` for its tables.');
    }

    /** @return array<string, Table> */
    private function all(): array
    {
        return (fn (): array => $this->getTables())->call($this->livewire);
    }

    private function get(string $name): ?Table
    {
        return $this->all()[$name] ?? null;
    }

    // --- Starting

    /** Fills every table with what is in the address, or with what was there last time. */
    public function start(): void
    {
        foreach ($this->all() as $name => $table) {
            $table->start($this->readUrl($table) ?: ($table->isInSession() ? (array) session($this->sessionKey($name), []) : []));
        }
    }

    private function sessionKey(string $table): string
    {
        return 'duo.tables.'.hash('xxh128', ComponentName::of($this->livewire).":{$table}");
    }

    /** @return array<string, string> What each thing is called in the address */
    private static function namesInUrl(Table $table): array
    {
        $prefix = $table->getUrlPrefix();

        return $prefix === null ? [] : array_combine(self::KEPT, array_map(fn (string $name): string => $prefix.match ($name) {
            'finds' => 'find',
            'perPage' => 'per_page',
            default => $name,
        }, self::KEPT));
    }

    /** @return array<string, mixed> */
    private function readUrl(Table $table): array
    {
        // A component that is loaded later doesn't have the address of the page itself.
        $query = request()->query();

        if (Livewire::isLivewireRequest()) {
            parse_str((string) parse_url((string) request()->header('Referer'), PHP_URL_QUERY), $query);
        }

        $found = [];

        foreach (self::namesInUrl($table) as $name => $as) {
            if (isset($query[$as])) {
                $found[$name] = self::fromUrl($query[$as]);
            }
        }

        return $found;
    }

    private static function fromUrl(mixed $value): mixed
    {
        return match (true) {
            is_array($value) => array_map(self::fromUrl(...), $value),
            $value === 'true' => true,
            $value === 'false' => false,
            default => $value,
        };
    }

    /**
     * For Livewire, which keeps the address up to date in the browser.
     *
     * @return array<string, array{as: string, use: string, alwaysShow: bool, except: mixed}> By property
     */
    public function getUrlEffects(): array
    {
        $effects = [];

        foreach ($this->all() as $table) {
            foreach (self::namesInUrl($table) as $name => $as) {
                $effects[$table->getState()->pathOf($name)] = ['as' => $as, 'use' => 'replace', 'alwaysShow' => false, 'except' => $table->getFirstValue($name)];
            }
        }

        return $effects;
    }

    // --- Changes

    public function accepts(string $path): bool
    {
        foreach ($this->all() as $table) {
            if ($table->getState()->touch($path)) {
                $table->forgetRecords();

                return true;
            }
        }

        return false;
    }

    public function getSchemas(): array
    {
        $schemas = [];

        foreach ($this->all() as $table) {
            if ($table->getFilters() !== []) {
                $form = $table->getFilterForm();
                $schemas[$form->getName()] = $form;
            }
        }

        return $schemas;
    }

    public function findAction(string $owner, string $kind, string $name): ?Action
    {
        return $this->get($owner)?->findAction($kind, $name);
    }

    /**
     * Notes that something in a table is different, and draws only that.
     *
     * @param  string  $what  One of the values of the state, or "records"
     */
    public function change(string $table, string $what, ?Closure $change = null): void
    {
        $found = $this->get($table);

        if ($found !== null) {
            $change === null || $change($found);
            $found->forgetRecords();
            $found->getState()->touch($found->getState()->pathOf($what));
        }

        (fn () => $this->drawOnlyChanges())->call($this->livewire);
    }

    /** What has to happen after a change, whatever is drawn. */
    private function settle(Table $table): void
    {
        $touched = $table->getState()->getTouched();

        // Page 7 of something else makes no sense.
        if (! in_array('page', $touched, true) && array_diff($touched, ['page', 'records', 'reorders', 'shown', 'order', 'ready', ...self::SILENT]) !== []) {
            $table->getState()->set('page', 1);
            $table->forgetRecords();
        }

        if (in_array('shown', $touched, true)) {
            $table->saveColumns();
        }
    }

    public function drawChanges(array $known): ?array
    {
        $changes = [];

        foreach ($this->all() as $name => $table) {
            $touched = array_diff($table->getState()->getTouched(), self::SILENT);

            if ($touched === []) {
                continue;
            }

            if (($known["table-{$name}"]['by'] ?? null) !== 'duo') {
                return null;
            }

            $this->settle($table);
            $this->drawn[$name] = true;
            // Nobody knows where a view of your own has the records.
            $changes[] = array_diff($touched, self::INNER) === [] && ! $table->hasCustomView() ? $this->drawInner($table) : $this->drawOuter($table);
        }

        return $changes;
    }

    public function finish(bool $isPageDrawn): array
    {
        $known = [];
        $before = (fn (): array => $this->duoDrawn)->call($this->livewire);

        foreach ($this->all() as $name => $table) {
            $table->getState()->forgetSelected();

            if ($table->isInSession()) {
                session([$this->sessionKey($name) => array_intersect_key($table->getState()->all(), array_flip(self::KEPT))]);
            }

            $by = match (true) {
                isset($this->drawn[$name]) => 'duo',
                isset($this->byHand[$name]) => 'hand',
                $isPageDrawn => 'nobody',
                default => $before["table-{$name}"]['by'] ?? 'nobody',
            };
            $known["table-{$name}"] = ['by' => $by];
        }

        return [[], $known];
    }

    // --- Drawing

    private static function tokenOf(Table $table): string
    {
        return "table-{$table->getName()}";
    }

    public function draw(Table $table): string
    {
        $this->drawn[$table->getName()] = true;
        $this->settle($table);

        return $this->drawOuter($table);
    }

    /** A page that asks for the view of a table draws it itself. */
    public function drawByHand(Table $table): void
    {
        $this->byHand[$table->getName()] = true;
    }

    private function drawOuter(Table $table): string
    {
        $view = $table->makeView();

        return (new Drawing(true))->wrap(self::tokenOf($table), trim(view($table->getCustomView(), ['table' => $view, 'body' => new HtmlString($this->drawInner($table))])->render()));
    }

    private function drawInner(Table $table): string
    {
        return (new Drawing(true))->wrap(self::tokenOf($table).'-body', $table->makeView()->body());
    }
}
