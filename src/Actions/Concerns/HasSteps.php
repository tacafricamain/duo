<?php

declare(strict_types=1);

namespace Duo\Actions\Concerns;

use Closure;
use Duo\Actions\Stop;
use Duo\Notifications\Notification;
use Duo\Schemas\Defaults;
use Duo\Schemas\Schema;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

/**
 * What happens, in this order:
 *
 *     beforeFill() afterFill()            the dialog opens
 *     beforeValidate() afterValidate()    someone presses the button of the dialog
 *     before() action() after()           together in one transaction
 *     successMessage() successRedirect()
 *
 * Any of them can stop it: $action->halt(), $action->cancel() or $action->fail('Why').
 */
trait HasSteps
{
    private ?Closure $work = null;

    /** @var array<string, list<Closure>> */
    private array $hooks = [];

    private ?bool $isTransaction = null;

    private string|Closure|Notification|null $successMessage = null;

    private bool $hasOwnMessage = false;

    private string|Closure|null $successRedirect = null;

    private bool $closesParents = false;

    /** @var array<string, mixed>|null */
    private ?array $data = null;

    private mixed $result = null;

    /** What it does. */
    public function action(Closure $action): static
    {
        $this->work = $action;

        return $this;
    }

    /** @param  Closure  $hook  Return an array to change the first values, which are in $data if you gave any */
    public function beforeFill(Closure $hook): static
    {
        return $this->hook('beforeFill', $hook);
    }

    public function afterFill(Closure $hook): static
    {
        return $this->hook('afterFill', $hook);
    }

    public function beforeValidate(Closure $hook): static
    {
        return $this->hook('beforeValidate', $hook);
    }

    /** @param  Closure  $hook  Gets what was filled in as $data. Return an array to change it */
    public function afterValidate(Closure $hook): static
    {
        return $this->hook('afterValidate', $hook);
    }

    public function before(Closure $hook): static
    {
        return $this->hook('before', $hook);
    }

    public function after(Closure $hook): static
    {
        return $this->hook('after', $hook);
    }

    private function hook(string $moment, Closure $hook): static
    {
        $this->hooks[$moment][] = $hook;

        return $this;
    }

    /** Everything that before(), action() and after() saved is taken back if one of them goes wrong. This is how it is, unless the panel says otherwise. */
    public function databaseTransaction(bool $isTransaction = true): static
    {
        $this->isTransaction = $isTransaction;

        return $this;
    }

    public function withoutTransaction(): static
    {
        $this->isTransaction = false;

        return $this;
    }

    /** What the snackbar says afterwards. A Notification can say more, and have buttons. Null says nothing. */
    public function successMessage(string|Closure|Notification|null $message): static
    {
        $this->successMessage = $message;
        $this->hasOwnMessage = true;

        return $this;
    }

    /** Where to go afterwards. */
    public function successRedirect(string|Closure|null $url): static
    {
        $this->successRedirect = $url;

        return $this;
    }

    /**
     * The same, unless the action says itself where to go.
     *
     * @internal
     */
    public function fallbackRedirect(string|Closure $url): static
    {
        $this->successRedirect ??= $url;

        return $this;
    }

    /** Also closes the dialogs below the one it was in. */
    public function closesParents(bool $closes = true): static
    {
        $this->closesParents = $closes;

        return $this;
    }

    // --- Stopping, from inside a closure

    /** Stops here. The dialog stays open, and nothing is saved. Say why yourself, or use fail(). */
    public function halt(): never
    {
        throw new Stop;
    }

    /** Stops here and closes the dialog. Nothing is saved. */
    public function cancel(): never
    {
        throw new Stop(closes: true);
    }

    /** Stops here and says why. The dialog stays open, and nothing is saved. */
    public function fail(string $message): never
    {
        throw new Stop($message);
    }

    // --- Running

    /**
     * What was filled in. Null as long as nobody pressed the button of the dialog, or if there is nothing to fill in.
     *
     * @return array<string, mixed>|null
     */
    public function getData(): ?array
    {
        return $this->data;
    }

    private function addHooks(Schema $schema): void
    {
        foreach (['beforeFill', 'afterFill', 'beforeValidate', 'afterValidate'] as $moment) {
            foreach ($this->hooks[$moment] ?? [] as $hook) {
                $schema->{$moment}(fn (?array $data): mixed => $this->evaluate($hook, ['data' => $data]));
            }
        }
    }

    /**
     * @internal
     *
     * @param  array<string, mixed>|null  $data
     * @param  string|null  $button  Which of the buttons of the dialog was pressed, if it wasn't the normal one
     */
    public function run(?array $data, ?string $button = null): mixed
    {
        $this->data = $data;

        $work = function () use ($button): mixed {
            foreach ($this->hooks['before'] ?? [] as $hook) {
                $this->evaluate($hook, ['button' => $button]);
            }

            $result = $this->result = $this->work === null ? $this->work() : $this->evaluate($this->work, ['button' => $button]);
            // What was made is what the rest is about.
            $result instanceof Model && $this->getRecord() === null && $this->useRecord($result);

            foreach ($this->hooks['after'] ?? [] as $hook) {
                $this->evaluate($hook, ['button' => $button]);
            }

            return $result;
        };

        return $this->isTransaction ?? app(Defaults::class)->transactions ? DB::connection($this->getConnectionName())->transaction($work) : $work();
    }

    /** What action() returned. */
    public function getResult(): mixed
    {
        return $this->result;
    }

    /** What actions such as EditAction do by themselves, unless they are given an action(). */
    protected function work(): mixed
    {
        return null;
    }

    private function getConnectionName(): ?string
    {
        $model = $this->getModel();

        return $this->getRecord()?->getConnectionName() ?? ($model === null ? null : (new $model)->getConnectionName());
    }

    /** @internal */
    public function getSuccessMessage(): ?Notification
    {
        $message = $this->hasOwnMessage ? $this->evaluate($this->successMessage) : $this->getDefaultSuccessMessage();

        return is_string($message) && $message !== '' ? Notification::make($message)->success() : ($message instanceof Notification ? $message : null);
    }

    protected function getDefaultSuccessMessage(): string|Notification|null
    {
        return null;
    }

    /** @internal */
    public function getSuccessRedirect(): ?string
    {
        return $this->evaluate($this->successRedirect);
    }

    /** @internal */
    public function isClosingParents(): bool
    {
        return $this->closesParents;
    }

    /**
     * Whether the dialog stays open afterwards, to do it once more.
     *
     * @internal
     */
    public function startsAgain(?string $button): bool
    {
        return false;
    }

    /**
     * What the dialog starts with if it opens again.
     *
     * @internal
     *
     * @return array<string, mixed>
     */
    public function getKeptValues(): array
    {
        return [];
    }
}
