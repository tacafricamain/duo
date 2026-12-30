<?php

declare(strict_types=1);

namespace Duo\Tables;

use Illuminate\Database\Eloquent\Model;
use LogicException;

/** A row that didn't come from a database, so that columns and actions can treat it like any other record. */
final class ArrayRecord extends Model
{
    protected $guarded = [];

    protected $keyType = 'string';

    public $incrementing = false;

    public $timestamps = false;

    /** @param  array<array-key, mixed>  $row */
    public static function from(array $row, string $key, string $name): self
    {
        $record = new self;
        $record->primaryKey = $name;
        $record->setRawAttributes([...$row, $name => $key], true);
        $record->exists = true;

        return $record;
    }

    /** @param  array<string, mixed>  $options */
    public function save(array $options = []): bool
    {
        throw new LogicException('Duo: this record came from an array, so Duo doesn\'t know how to save it. Give the column ->saveUsing(), or the action ->action().');
    }

    public function delete(): bool
    {
        throw new LogicException('Duo: this record came from an array, so Duo doesn\'t know how to delete it. Give the action ->action().');
    }
}
