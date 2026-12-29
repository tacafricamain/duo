<?php

declare(strict_types=1);

namespace Duo\Notifications;

use Duo\Schemas\Defaults;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Notifications\DatabaseNotification;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Livewire\Attributes\Locked;
use Livewire\Component;
use LogicException;

/**
 * The bell, and the list behind it: `<livewire:duo-notifications />`. A panel adds it with databaseNotifications().
 *
 * The list is only looked up when someone opens it. Before that there is one small query, for the number on the bell.
 */
final class Inbox extends Component
{
    private const int PAGE = 20;

    /** More than this is "99+", so there is no need to count them all. */
    private const int MOST = 100;

    /** Whether there is a bell. Without it this only listens. */
    #[Locked]
    public bool $list = true;

    #[Locked]
    public ?int $poll = 30;

    #[Locked]
    public bool $broadcasting = false;

    #[Locked]
    public bool $isOpen = false;

    #[Locked]
    public int $shown = self::PAGE;

    /** The number on the bell. */
    #[Locked]
    public int $unread = 0;

    public function mount(): void
    {
        $this->unread = $this->countUnread();
    }

    /** Someone opened the list. */
    public function open(): void
    {
        $this->isOpen = true;
        $this->shown = self::PAGE;
        $this->unread = $this->countUnread();
    }

    /** Looks for something new, while the page is open. */
    public function check(): void
    {
        $unread = $this->countUnread();

        // Then there is nothing to draw.
        if ($unread === $this->unread && ! $this->isOpen) {
            $this->skipRender();
        }

        $this->unread = $unread;
    }

    public function showMore(): void
    {
        $this->shown += self::PAGE;
    }

    public function markAsRead(string $id): void
    {
        $this->query()->whereKey($id)->whereNull('read_at')->update(['read_at' => now()]);
        $this->unread = $this->countUnread();
    }

    /** One button does both, so that it keeps the focus. */
    public function toggleRead(string $id): void
    {
        $isRead = $this->query()->whereKey($id)->whereNotNull('read_at')->exists();
        $this->query()->whereKey($id)->update(['read_at' => $isRead ? null : now()]);
        $this->unread = $this->countUnread();
    }

    public function markAllAsRead(): void
    {
        $this->query()->whereNull('read_at')->update(['read_at' => now()]);
        $this->unread = 0;
    }

    public function remove(string $id): void
    {
        $this->query()->whereKey($id)->delete();
        $this->unread = $this->countUnread();
    }

    /** Only those that were read, so that nothing gets lost that nobody has seen. */
    public function removeRead(): void
    {
        $this->query()->whereNotNull('read_at')->delete();
    }

    /** Goes to the address of a button, and marks the message as read on the way. */
    public function follow(string $id, int $button): void
    {
        $url = data_get($this->query()->whereKey($id)->first()?->getAttribute('data'), "action.{$button}.url");
        $this->markAsRead($id);

        if (is_string($url)) {
            $this->redirect($url, navigate: app(Defaults::class)->navigates);
        }
    }

    private function getUser(): object
    {
        return Auth::user() ?? abort(403);
    }

    /** @return Builder<DatabaseNotification> Those of the person who is signed in, and of nobody else */
    private function query(): Builder
    {
        $user = $this->getUser();

        if (! method_exists($user, 'notifications')) {
            throw new LogicException('Duo: '.$user::class.' can\'t get notifications yet. Add to it: use '.Notifiable::class.';');
        }

        /** @var MorphMany<DatabaseNotification, Model> $notifications */
        $notifications = $user->notifications();

        return $notifications->getQuery()->where('type', StoredNotification::TYPE);
    }

    private function countUnread(): int
    {
        return $this->list ? count($this->query()->reorder()->whereNull('read_at')->limit(self::MOST)->toBase()->get('id')->all()) : 0;
    }

    /** @return Collection<int, DatabaseNotification> One more than is shown, to know whether there are more */
    private function find(): Collection
    {
        return $this->isOpen ? $this->query()->limit($this->shown + 1)->get() : new Collection;
    }

    public function render(): View
    {
        $found = $this->find();

        return view('duo::notifications.inbox', [
            'days' => $found->take($this->shown)->map(fn (DatabaseNotification $notification): InboxItem => InboxItem::from($notification))->groupBy('day'),
            'hasMore' => $found->count() > $this->shown,
            'badge' => match (true) {
                $this->unread === 0 => null,
                $this->unread >= self::MOST => (self::MOST - 1).'+',
                default => (string) $this->unread,
            },
            'channel' => $this->broadcasting ? $this->getChannel() : null,
        ]);
    }

    /** The private channel on which Laravel tells this user about notifications. */
    private function getChannel(): string
    {
        $user = $this->getUser();
        $own = method_exists($user, 'receivesBroadcastNotificationsOn') ? $user->receivesBroadcastNotificationsOn() : null;

        return is_string($own) ? $own : Str::replace('\\', '.', $user::class).'.'.Auth::id();
    }
}
