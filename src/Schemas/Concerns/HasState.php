<?php

declare(strict_types=1);

namespace Duo\Schemas\Concerns;

use BackedEnum;
use Closure;
use Illuminate\Contracts\Support\Arrayable;
use Illuminate\Support\Str;
use Stringable;

/**
 * What happens to the value of a field, from the first to the last step:
 *
 *     default()              the value of a new record
 *     formatStateUsing()     changes it on its way to the browser
 *     afterStateFilled()     runs when the form has its first values
 *     afterStateUpdated()    runs when the browser has changed it
 *     (rules)                see HasRules
 *     saveStateUsing()       changes it on its way to the record
 *     saved(false)           leaves it out
 */
trait HasState
{
    private mixed $default = null;

    private ?Closure $formatter = null;

    private ?Closure $saver = null;

    /** @var list<Closure> */
    private array $afterFilled = [];

    /** @var list<Closure> */
    private array $afterUpdated = [];

    private bool|Closure $saved = true;

    private ?string $live = null;

    private bool $validatesLive = false;

    /** The value in a new record. A closure is asked when the form is filled. */
    public function default(mixed $value): static
    {
        $this->default = $value;

        return $this;
    }

    /** @param  Closure  $format  Gets $state as it is in the record, and returns what to show */
    public function formatStateUsing(Closure $format): static
    {
        $this->formatter = $format;

        return $this;
    }

    public function afterStateFilled(Closure $hook): static
    {
        $this->afterFilled[] = $hook;

        return $this;
    }

    /** @param  Closure  $hook  Gets $state, and the value before that as $old. Runs at once if the field is live(), and otherwise with the next click */
    public function afterStateUpdated(Closure $hook): static
    {
        $this->afterUpdated[] = $hook;

        return $this;
    }

    /** @param  Closure  $change  Gets $state as it was typed, and returns what to save */
    public function saveStateUsing(Closure $change): static
    {
        $this->saver = $change;

        return $this;
    }

    /** With false, the field is checked but its value isn't in what you save: for "Repeat the password". */
    public function saved(bool|Closure $saved = true): static
    {
        $this->saved = $saved;

        return $this;
    }

    /**
     * Tells the server about a change at once, so that other parts of the form can depend on it. Only those are drawn again.
     *
     * @param  bool  $onBlur  Not while typing, but when someone leaves the field
     * @param  int  $debounce  How long someone has to stop typing, in milliseconds
     * @param  bool  $validate  Checks this field at once as well
     */
    public function live(bool $onBlur = false, int $debounce = 300, bool $validate = false): static
    {
        $this->live = $onBlur ? 'live.blur' : ($this->isTyped() ? "live.debounce.{$debounce}ms" : 'live');
        $this->validatesLive = $validate;

        return $this;
    }

    public function isLive(): bool
    {
        return $this->getLive() !== null;
    }

    private function getLive(): ?string
    {
        // The whole form can be live too.
        return $this->live ?? ($this->isAttached() && $this->getSchema()->isMakingLive() ? ($this->isTyped() ? 'live.debounce.300ms' : 'live') : null);
    }

    /** @internal */
    public function isValidatingLive(): bool
    {
        return $this->validatesLive;
    }

    /** Whether people type in it, letter by letter. */
    protected function isTyped(): bool
    {
        return false;
    }

    private function getModelAttribute(): string
    {
        $live = $this->getLive();

        return 'wire:model'.($live === null ? '' : ".{$live}");
    }

    // --- For kinds of fields to override

    /** Turns a value of the record into one that the browser understands: text, a number, true or false, or a list of those. */
    public function show(mixed $value): mixed
    {
        return self::simplify($value);
    }

    private static function simplify(mixed $value): mixed
    {
        return match (true) {
            $value instanceof BackedEnum => $value->value,
            $value instanceof Arrayable => self::simplify($value->toArray()),
            is_array($value) => array_map(self::simplify(...), $value),
            $value instanceof Stringable => (string) $value,
            default => $value,
        };
    }

    /** Turns what the browser has into a value for PHP. Text that nobody typed is null. */
    public function read(mixed $value): mixed
    {
        return $value === '' ? null : $value;
    }

    /** Whether the browser could have sent this. A list for a text field, for example, was made up by someone. */
    public function accepts(mixed $value): bool
    {
        return $value === null || is_scalar($value);
    }

    // --- The steps

    /** @param  array<array-key, mixed>|null  $values */
    public function fill(?array $values, bool $onlyMissing = false): void
    {
        $path = $this->getPath();
        $schema = $this->getSchema();

        // What this user may not see doesn't go to the browser, not even as a value that no field shows.
        if (! $this->isVisible() || ($onlyMissing && $schema->hasValue($path))) {
            return;
        }

        $value = $this->findValue($values);

        if ($this->formatter !== null) {
            $value = $this->evaluate($this->formatter, ['state' => $value]);
        }

        $schema->setRawValue($path, $this->show($value));

        foreach ($this->afterFilled as $hook) {
            $this->evaluate($hook);
        }

        parent::fill($values, $onlyMissing);
    }

    /** @param  array<array-key, mixed>|null  $values */
    private function findValue(?array $values): mixed
    {
        $missing = new \stdClass;
        $name = Str::after($this->getPath(), $this->getSchema()->getStatePath().'.');
        $value = data_get($values ?? $this->getSchema()->getFirstValues(), $name, $missing);

        if ($value === $missing && $values === null && $this->getRecord()?->exists) {
            $value = $this->fromRecord();
        }

        return $value === $missing ? $this->evaluate($this->default, ['state' => null]) : $value;
    }

    /** The value in the record. A relationship looks for it somewhere else. */
    protected function fromRecord(): mixed
    {
        $record = $this->getRecord();
        $first = Str::before($this->getName(), '.');

        // "notify" in a form about a client is something that the client knows nothing of.
        return $record?->hasAttribute($first) || $record?->isRelation($first) ? data_get($record, $this->getName()) : $this->evaluate($this->default, ['state' => null]);
    }

    /** @internal */
    public function callAfterUpdated(mixed $old): void
    {
        foreach ($this->afterUpdated as $hook) {
            $this->evaluate($hook, ['old' => $this->read($old)]);
        }
    }

    /** @param  array<array-key, mixed>  $data */
    public function gather(array &$data, string $root): void
    {
        if ($this->isSaved()) {
            $value = $this->getState();

            data_set($data, $root === '' ? $this->getPath() : Str::after($this->getPath(), "{$root}."), $this->saver === null ? $value : $this->evaluate($this->saver));
        }

        parent::gather($data, $root);
    }

    /** Hidden and disabled fields aren't, because their value may be old or made up. */
    protected function isSaved(): bool
    {
        return $this->isShown() && ! $this->isDisabled() && (bool) $this->evaluate($this->saved);
    }
}
