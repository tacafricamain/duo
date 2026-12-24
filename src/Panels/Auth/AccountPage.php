<?php

declare(strict_types=1);

namespace Duo\Panels\Auth;

use Duo\Panels\Panel;
use Illuminate\Auth\Events\Lockout;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;
use Livewire\Component;

/** A screen about someone's account, without the menu around it. Extend one to change it, and give your class to the panel. */
abstract class AccountPage extends Component
{
    abstract protected function getView(): string;

    abstract protected function getTitle(): string;

    /** A line below the title. It stays as it is while people use the screen, so put a text that changes in the view. */
    protected function getIntro(): ?string
    {
        return null;
    }

    public function render(): View
    {
        /** @var view-string $view */
        $view = $this->getView();

        return view($view, ['panel' => Panel::get()])
            ->layout('duo::panels.account', ['title' => $this->getTitle(), 'intro' => $this->getIntro(), 'page' => static::class]);
    }

    /**
     * Goes on into the panel after someone has signed in.
     *
     * @param  mixed  $before  Who was signed in until now: the id, or null
     */
    protected function enter(mixed $before, bool $remember = false): void
    {
        $panel = Panel::get();
        $guard = $panel->guard();
        $url = $panel->pullIntendedUrl();

        // Someone without access can sign in as someone else. Nothing of the first person may stay behind, and
        // what the session knows about their password would sign the second one out again.
        if ($before !== null && $before !== $guard->id() && ($user = $guard->user()) !== null) {
            session()->flush();
            $guard->login($user, $remember);
        }

        session()->regenerate();
        $this->redirect($url);
    }

    /**
     * Counts an attempt, and stops when there were too many in a minute.
     *
     * @param  string  $field  Where the message appears
     * @return string The counter's name, for RateLimiter::clear()
     */
    protected function limit(string $action, string $field, int $perMinute, string $who = ''): string
    {
        $key = "duo:{$action}:".hash('xxh128', implode('|', [Panel::get()->getId(), mb_strtolower($who), request()->ip()]));

        if (RateLimiter::hit($key) > $perMinute) {
            event(new Lockout(request()));

            throw ValidationException::withMessages([$field => __('duo::panels.too_many', ['seconds' => max(1, RateLimiter::availableIn($key))])]);
        }

        return $key;
    }
}
