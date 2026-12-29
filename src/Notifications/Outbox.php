<?php

declare(strict_types=1);

namespace Duo\Notifications;

use Livewire\Component;
use Livewire\Livewire;

use function Livewire\before;
use function Livewire\store;

/**
 * Messages of this request that the browser doesn't have yet.
 *
 * A Livewire request takes them along with its answer. Otherwise, and before a redirect, they wait in the session
 * until a page shows them. So nobody has to think about which of the two it is.
 */
final class Outbox
{
    public const string SESSION = 'duo.snackbars';

    /** @var list<array<string, mixed>> */
    private array $waiting = [];

    /** An event, and not a Livewire "component hook". See Duo\Schemas\LivewireHooks. */
    public static function register(): void
    {
        before('dehydrate', function (object $component): void {
            if ($component instanceof Component) {
                app(self::class)->sendWith($component);
            }
        });
    }

    public function add(Notification $notification): void
    {
        $this->waiting[] = $notification->toArray();

        if (! Livewire::isLivewireRequest()) {
            $this->keep();
        }
    }

    /** Called when a component is about to answer. */
    public function sendWith(Component $component): void
    {
        if ($this->waiting === [] || ! Livewire::isLivewireRequest()) {
            return;
        }

        if (store($component)->has('redirect')) {
            $this->keep();

            return;
        }

        foreach ($this->waiting as $message) {
            $component->dispatch('duo-snackbar', ...$message);
        }

        $this->waiting = [];
    }

    private function keep(): void
    {
        foreach ($this->waiting as $message) {
            session()->push(self::SESSION, $message);
        }

        $this->waiting = [];
    }

    /**
     * What a page that is drawn now has to show. Includes ->with('duo.snackbar', 'Saved') of a redirect.
     *
     * @return list<string|array<string, mixed>>
     */
    public static function pull(): array
    {
        $flashed = session('duo.snackbar');

        /** @var list<string|array<string, mixed>> */
        return [...($flashed === null ? [] : [$flashed]), ...(array) session()->pull(self::SESSION, [])];
    }
}
