<?php

declare(strict_types=1);

namespace Duo\Panels\Panel;

/** The list of notifications behind the bell, and when it looks for new ones. */
trait HasNotifications
{
    private bool $databaseNotifications = false;

    private ?int $databaseNotificationsPolling = 30;

    private bool $broadcasting = false;

    /** Shows a bell at the top, with what was sent with sendToDatabase(). Needs Laravel's notifications table. */
    public function databaseNotifications(bool $notifications = true): self
    {
        $this->databaseNotifications = $notifications;

        return $this;
    }

    /** @param  int|null  $seconds  How often a page that is open looks for new notifications. Null never does. A page in the background waits until someone looks at it */
    public function databaseNotificationsPolling(?int $seconds): self
    {
        $this->databaseNotificationsPolling = $seconds === null ? null : max(5, $seconds);

        return $this;
    }

    /** Also listens to Laravel's broadcasting, for notifications that arrive at once. Your own script has to set up window.Echo. */
    public function broadcasting(bool $broadcasting = true): self
    {
        $this->broadcasting = $broadcasting;

        return $this;
    }

    public function hasDatabaseNotifications(): bool
    {
        return $this->databaseNotifications;
    }

    public function getDatabaseNotificationsPolling(): ?int
    {
        return $this->databaseNotificationsPolling;
    }

    public function hasBroadcasting(): bool
    {
        return $this->broadcasting;
    }
}
