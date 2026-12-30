<?php

declare(strict_types=1);

namespace Duo\Tables\Actions;

use Closure;
use Duo\Actions\Action;
use Duo\Actions\Stop;
use Duo\Notifications\Notification;
use Duo\Support\Format;
use Duo\Tables\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use LogicException;
use ReflectionFunction;

/**
 * Something to do with all records that someone selected in a table:
 *
 *     BulkAction::make('archive')->authorize('update')->each(fn (Client $record) => $record->archive())
 *
 * The policy is asked about each record. Those that this person may not change are left out, and the message says how many.
 */
class BulkAction extends Action
{
    private ?Table $table = null;

    private ?Closure $each = null;

    private int $chunk = 200;

    /** The ability that is asked for each record. */
    private bool|string|Closure $eachAbility = true;

    private int $done = 0;

    private int $refused = 0;

    /** @var Collection<int, Model>|null */
    private ?Collection $records = null;

    /**
     * What happens with each record. They are fetched a few hundred at a time, so there can be any number of them.
     *
     * @param  Closure  $each  Gets the $record. Return false if it didn't work out for this one
     */
    public function each(Closure $each, int $chunk = 200): static
    {
        $this->each = $each;
        $this->chunk = max(1, $chunk);

        return $this;
    }

    /**
     * Who may do this: the name of a method of the policy, which is asked about each record, or a closure that gets the $record.
     * If the policy also has a method for all of them, such as deleteAny() beside delete(), it decides who sees the button.
     */
    public function authorize(bool|string|Closure $ability, Model|string|null $for = null): static
    {
        $this->eachAbility = $ability;

        return is_string($ability) ? parent::authorize(fn (): bool => $this->allowsAny($ability)) : $this;
    }

    private function allowsAny(string $ability): bool
    {
        $model = $this->getModel();
        $policy = $model === null ? null : Gate::getPolicyFor($model);
        $any = Str::camel($ability).'Any';

        return ! $this->getTable()->isAskingPolicy() || ! is_object($policy) || ! method_exists($policy, $any) || Gate::allows($any, $model);
    }

    /** @internal */
    public function forTable(Table $table): static
    {
        $this->table = $table;

        return $this;
    }

    public function getTable(): Table
    {
        return $this->table ?? throw new LogicException('Duo: '.$this->describe().' has to be in the bulkActions() of a table.');
    }

    /** What is selected now stays selected until the dialog is answered, whatever happens to the page in the meantime. */
    public function start(): static
    {
        return $this->with(['selection' => $this->getTable()->getSelection()]);
    }

    /** @return array{all: bool, keys: list<string>, search: string, finds: array<string, string>, filters: array<string, mixed>, tab: string, count: int} */
    private function getSelection(): array
    {
        /** @var array{all: bool, keys: list<string>, search: string, finds: array<string, string>, filters: array<string, mixed>, tab: string, count: int} */
        return $this->getArguments()['selection'] ?? ['all' => false, 'keys' => [], 'search' => '', 'finds' => [], 'filters' => [], 'tab' => '', 'count' => 0];
    }

    /** How many records are selected. */
    public function getCount(): int
    {
        return $this->getSelection()['count'];
    }

    /** What the records are called, for texts. */
    protected function countWords(string $text, ?int $count = null): string
    {
        [$one, $many] = $this->getTable()->getLabels();
        $count ??= $this->getCount();

        return trans_choice("duo::tables.{$text}", $count, ['count' => Format::number($count), 'one' => $one, 'many' => $many, 'label' => $many]);
    }

    public function canRun(): bool
    {
        return parent::canRun() && ! $this->getTable()->isReadOnly();
    }

    /** Closures of this action can also ask for $records, $count and, in each(), for $record. */
    public function evaluate(mixed $value, array $more = []): mixed
    {
        if ($value instanceof Closure) {
            $more['count'] ??= $this->getCount();

            foreach ((new ReflectionFunction($value))->getParameters() as $parameter) {
                if ($parameter->getName() === 'records') {
                    $more['records'] = $this->getRecords();
                }
            }
        }

        return parent::evaluate($value, $more);
    }

    /**
     * All selected records that this person may do it with. For more than a few hundred, use each().
     *
     * @return Collection<int, Model>
     */
    public function getRecords(): Collection
    {
        if ($this->records === null) {
            $all = [];
            $refused = 0;
            $this->getTable()->eachSelected($this->getSelection(), 500, function (Collection $records) use (&$all, &$refused): void {
                foreach ($records as $record) {
                    $this->isAllowedFor($record) ? $all[] = $record : $refused++;
                }
            });
            $this->records = new Collection($all);
            $this->refused = $refused;
        }

        return $this->records;
    }

    private function isAllowedFor(Model $record): bool
    {
        return $this->suits($record) && (is_string($this->eachAbility)
            ? $this->getTable()->allows($this->eachAbility, $record, $this->describe())
            : (bool) $this->for($record)->evaluate($this->eachAbility));
    }

    /** They are beside each other in a coloured bar, and none of them is the main thing to do on the page. */
    protected function getDefaultVariant(): string
    {
        return 'text';
    }

    /** Whether it makes sense for this record. What was deleted already can't be deleted again. */
    protected function suits(Model $record): bool
    {
        return true;
    }

    public function run(?array $data, ?string $button = null): mixed
    {
        $count = $this->getCount();
        $most = $this->getTable()->getSelectionLimit();

        if ($count === 0) {
            throw new Stop(__('duo::tables.nothing_selected'), closes: true);
        }

        if ($most !== null && $count > $most) {
            throw new Stop(__('duo::tables.too_many', ['count' => Format::number($most)]), closes: true);
        }

        $result = parent::run($data, $button);

        if ($this->each === null && $this->records !== null) {
            $this->done = $this->records->count();
        }

        if ($this->done === 0 && $this->refused > 0) {
            throw new Stop($this->countWords('bulk_none'), closes: true);
        }

        $this->getTable()->getLivewire()->dispatch('duo-table-done', table: $this->getTable()->getName());

        return $result;
    }

    protected function work(): mixed
    {
        if ($this->each === null && ! $this->hasWork()) {
            throw new LogicException('Duo: '.$this->describe().' does nothing yet. Add ->each(fn ($record) => ...), or ->action(fn (Collection $records) => ...).');
        }

        $this->getTable()->eachSelected($this->getSelection(), $this->chunk, function (Collection $records): void {
            foreach ($records as $record) {
                if ($this->isAllowedFor($record) && $this->workOn($record) !== false) {
                    $this->done++;
                } else {
                    $this->refused++;
                }
            }
        });

        return $this->done;
    }

    /** Whether it knows what to do without each(). */
    protected function hasWork(): bool
    {
        return false;
    }

    /** @return mixed False if it didn't work out */
    protected function workOn(Model $record): mixed
    {
        return $this->each === null ? null : $this->for($record)->evaluate($this->each);
    }

    // --- Afterwards

    /** "3 clients deleted". */
    protected function describeDone(int $count): string
    {
        return $this->countWords('bulk_done', $count);
    }

    protected function getDefaultSuccessMessage(): string|Notification|null
    {
        return Notification::make($this->describeDone($this->done))->success();
    }

    public function getSuccessMessage(): ?Notification
    {
        $message = parent::getSuccessMessage();

        // Whatever the app says, someone has to know that not all of them were done.
        return $message === null || $this->refused === 0 ? $message : $message->warning()->text(__('duo::tables.bulk_partly', ['count' => Format::number($this->refused)]));
    }
}
