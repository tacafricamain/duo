<?php

declare(strict_types=1);

namespace Duo\Notifications;

use Carbon\CarbonImmutable;
use Illuminate\Notifications\DatabaseNotification;

/** One message in the list, as a screen may see it. */
final class InboxItem
{
    private const array ICONS = ['success' => 'check_circle', 'warning' => 'warning', 'error' => 'error'];

    /**
     * @param  string  $day  "Today", "Yesterday" or a date
     * @param  'success'|'warning'|'error'|null  $tone
     * @param  list<array{label: string, url?: string, newTab?: bool, event?: string, detail?: array<string, mixed>}>  $buttons
     */
    private function __construct(
        public readonly string $id,
        public readonly string $day,
        public readonly string $time,
        public readonly string $title,
        public readonly ?string $text,
        public readonly ?string $tone,
        public readonly string $icon,
        public readonly array $buttons,
        public readonly bool $isRead,
    ) {}

    /** Also understands notifications that an app made itself, so nothing in there is certain. */
    public static function from(DatabaseNotification $notification): self
    {
        $data = (array) $notification->getAttribute('data');
        /** @var CarbonImmutable $at */
        $at = CarbonImmutable::parse($notification->getAttribute('created_at'))->locale(app()->getLocale());
        $tone = in_array($data['tone'] ?? null, ['success', 'warning', 'error'], true) ? $data['tone'] : null;

        return new self(
            id: (string) $notification->getKey(),
            day: match (true) {
                $at->isToday() => __('duo::notifications.today'),
                $at->isYesterday() => __('duo::notifications.yesterday'),
                default => $at->isoFormat($at->isCurrentYear() ? 'dddd D MMMM' : 'LL'),
            },
            time: $at->isoFormat('LT'),
            title: (string) ($data['message'] ?? ''),
            text: isset($data['text']) ? (string) $data['text'] : null,
            tone: $tone,
            icon: (string) ($data['icon'] ?? self::ICONS[$tone] ?? 'notifications'),
            buttons: array_values(array_filter((array) ($data['action'] ?? []), fn (mixed $button): bool => is_array($button) && isset($button['label']))),
            isRead: $notification->getAttribute('read_at') !== null,
        );
    }
}
