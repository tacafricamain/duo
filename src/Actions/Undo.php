<?php

declare(strict_types=1);

namespace Duo\Actions;

use Duo\Notifications\Notification;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletingScope;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

/** The Undo button after something was deleted. It works for ten minutes, for the person who deleted it, on any page with actions. */
final class Undo
{
    private const int MINUTES = 10;

    /** Null if this record can't be restored, or not by this person. */
    public static function for(Model $record): ?string
    {
        return method_exists($record, 'restore') && Gate::allows('restore', $record) ? self::forKeys($record::class, [$record->getKey()]) : null;
    }

    /**
     * For records of one kind that this person may restore. That is asked again before they are.
     *
     * @param  class-string<Model>  $class
     * @param  list<int|string>  $keys
     */
    public static function forKeys(string $class, array $keys): string
    {
        return Crypt::encryptString((string) json_encode([$class, $keys, auth()->id(), now()->addMinutes(self::MINUTES)->getTimestamp()]));
    }

    public static function run(string $token): void
    {
        try {
            [$class, $keys, $user, $until] = json_decode(Crypt::decryptString($token), true, flags: JSON_THROW_ON_ERROR);
        } catch (DecryptException) {
            return;
        }

        if ($user !== auth()->id()) {
            return;
        }

        /** @var class-string<Model> $class */
        $records = $class::query()->withoutGlobalScope(SoftDeletingScope::class)->findMany($keys)->filter(fn (Model $record): bool => method_exists($record, 'trashed') && $record->trashed() && Gate::allows('restore', $record));

        if ($records->isEmpty() || $until < now()->getTimestamp()) {
            Notification::make(__('duo::actions.undo_too_late'))->error()->send();

            return;
        }

        DB::connection((new $class)->getConnectionName())->transaction(fn () => $records->each(fn (Model $record): mixed => method_exists($record, 'restore') ? $record->restore() : null));
        Notification::make(__('duo::actions.undone'))->success()->send();
    }
}
