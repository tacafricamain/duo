<?php

declare(strict_types=1);

namespace Duo\Actions\Concerns;

use Closure;
use Duo\Support\ComponentName;
use Illuminate\Auth\Access\Response;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use LogicException;
use ReflectionMethod;

/** Who may use it, and when. Asked when the button is drawn, when its dialog opens, and again before anything happens. */
trait HasPermission
{
    private bool|Closure $visible = true;

    private bool|Closure $hidden = false;

    private bool|Closure $disabled = false;

    private bool|string|Closure $ability = true;

    /** @var Model|class-string|null */
    private Model|string|null $abilityFor = null;

    private bool $explainsRefusal = false;

    private bool $asksPolicy = true;

    private ?Closure $suits = null;

    /** @var array{int, int}|null Times, and seconds */
    private ?array $limit = null;

    public function visible(bool|Closure $visible = true): static
    {
        $this->visible = $visible;

        return $this;
    }

    public function hidden(bool|Closure $hidden = true): static
    {
        $this->hidden = $hidden;

        return $this;
    }

    /** Shown, but it does nothing. Say why with tooltip(). */
    public function disabled(bool|Closure $disabled = true): static
    {
        $this->disabled = $disabled;

        return $this;
    }

    /**
     * Who may use it: the name of a method of the policy, such as "update", or a closure that returns true or false.
     * Someone who may not doesn't see the button.
     *
     * @param  bool|string|Closure  $ability  True lets everyone who sees the page
     * @param  Model|class-string|null  $for  Another record or class to ask about than the action's own
     */
    public function authorize(bool|string|Closure $ability, Model|string|null $for = null): static
    {
        $this->ability = $ability;
        $this->abilityFor = $for;

        return $this;
    }

    /**
     * Everyone who sees the page may, whatever the policy says. For a resource with $needsPolicy = false.
     *
     * @internal
     */
    public function withoutPolicy(): static
    {
        $this->asksPolicy = false;

        return $this;
    }

    /**
     * One more reason to leave it out, besides hidden() and visible().
     *
     * @internal
     */
    public function onlyIf(Closure $suits): static
    {
        $this->suits = $suits;

        return $this;
    }

    /** Shows the button to people who may not use it, disabled, with the reason that the policy gives: Response::deny('...'). */
    public function explainRefusal(bool $explains = true): static
    {
        $this->explainsRefusal = $explains;

        return $this;
    }

    /** How often one person can do this. After that they are asked to wait. */
    public function rateLimit(int $times, int $seconds = 60): static
    {
        $this->limit = [$times, $seconds];

        return $this;
    }

    // --- Asking

    /** Whether this person sees the button. */
    public function isVisible(): bool
    {
        return $this->fits() && ($this->suits === null || $this->evaluate($this->suits))
            && $this->evaluate($this->visible) && ! $this->evaluate($this->hidden)
            && ($this->explainsRefusal || $this->isAllowed());
    }

    /** Whether it makes sense now, whatever the settings are. There is nothing to restore, for example, if nothing was deleted. */
    protected function fits(): bool
    {
        return true;
    }

    public function isDisabled(): bool
    {
        return (bool) $this->evaluate($this->disabled);
    }

    public function isAllowed(): bool
    {
        return $this->inspect()->allowed();
    }

    /** Whether it would run if this person pressed it now. */
    public function canRun(): bool
    {
        return ($this->getPlace()?->isReachable() ?? true) && ! $this->lacksRecord() && $this->isVisible() && $this->isAllowed() && ! $this->isDisabled();
    }

    /** Why this person may not use it, or null if they may. */
    public function getRefusal(): ?string
    {
        $answer = $this->inspect();

        return $answer->allowed() ? null : ($answer->message() ?: (string) __('duo::actions.refused'));
    }

    /**
     * Whether something decides who may use it, besides being on the page.
     *
     * @internal
     */
    public function isGuarded(): bool
    {
        return $this->ability !== true;
    }

    private function inspect(): Response
    {
        if (! is_string($this->ability)) {
            $answer = $this->evaluate($this->ability);

            return $answer instanceof Response ? $answer : new Response((bool) $answer);
        }

        if (! $this->asksPolicy) {
            return Response::allow();
        }

        if ($this->lacksRecord()) {
            throw new LogicException('Duo: '.$this->describe()." asks the policy whether someone may \"{$this->ability}\" a record, but it has none. Give it ->record(\$client), or make a button for each record with ->for(\$client).");
        }

        $about = $this->abilityFor ?? $this->getRecord() ?? $this->getModel();
        $answer = Gate::inspect($this->ability, $about ?? []);

        if ($answer->denied() && ! self::isDecided($this->ability, $about)) {
            $this->complainAboutPolicy($this->ability, $about);
        }

        return $answer;
    }

    /**
     * Whether the policy wants to know about which record it is, and there is none.
     *
     * @internal
     */
    public function lacksRecord(): bool
    {
        $class = $this->getModel();

        if (! is_string($this->ability) || $this->abilityFor !== null || $class === null || $this->getRecord() !== null) {
            return false;
        }

        $policy = Gate::getPolicyFor($class);
        $method = Str::camel($this->ability);

        return is_object($policy) && method_exists($policy, $method) && (new ReflectionMethod($policy, $method))->getNumberOfRequiredParameters() > 1;
    }

    /** @param  Model|class-string|null  $about */
    private static function isDecided(string $ability, Model|string|null $about): bool
    {
        $policy = $about === null ? null : Gate::getPolicyFor($about);

        return Gate::has($ability) || ($policy !== null && method_exists($policy, Str::camel($ability)));
    }

    /**
     * Nobody said who may do this. On the live site the answer is no. While developing it is a mistake to hear about.
     *
     * @param  Model|class-string|null  $about
     */
    private function complainAboutPolicy(string $ability, Model|string|null $about): void
    {
        $class = $about instanceof Model ? $about::class : $about;
        $name = $class === null ? '' : class_basename($class);
        $message = 'Duo: '.$this->describe().' asks who may "'.$ability.'"'.($class === null ? '' : " a {$class}").', and nothing answers. '
            .($class === null ? "Add Gate::define('{$ability}', ...)" : "Add a method {$ability}() to the policy (php artisan make:policy {$name}Policy --model={$name})")
            .', or '.$this->describeWayOut().'.';

        if (! app()->isProduction()) {
            throw new LogicException($message);
        }

        Log::warning($message);
    }

    /** What else a developer can do than write a policy. */
    protected function describeWayOut(): string
    {
        return 'say ->authorize(true) if everyone who sees the page may';
    }

    /**
     * Counts one time, and returns how many seconds to wait if that is too often.
     *
     * @internal
     */
    public function countTime(): ?int
    {
        if ($this->limit === null) {
            return null;
        }

        [$times, $seconds] = $this->limit;
        $livewire = $this->getLivewire();
        $key = 'duo-action:'.sha1(implode('|', [$livewire === null ? '' : ComponentName::of($livewire), $this->getName(), (string) (auth()->id() ?? request()->ip())]));

        if (RateLimiter::tooManyAttempts($key, $times)) {
            return RateLimiter::availableIn($key);
        }

        RateLimiter::hit($key, $seconds);

        return null;
    }
}
