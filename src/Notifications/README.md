# Notifications

Snackbars, database notifications and broadcasting.

- `Notification` is what a developer describes, and `StoredNotification` what Laravel sends.
- `Outbox` has the messages that the browser doesn't have yet, and keeps them during a redirect.
- `Inbox` is the bell and the list behind it.

How to use it: [docs/notifications](../../docs/notifications/notifications.md).

Which modules it may use: [tests/Architecture/modules.php](../../tests/Architecture/modules.php).
