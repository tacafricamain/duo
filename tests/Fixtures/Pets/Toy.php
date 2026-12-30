<?php

declare(strict_types=1);

namespace Duo\Tests\Fixtures\Pets;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Toy extends Model
{
    /** @use HasFactory<ToyFactory> */
    use HasFactory;

    protected $guarded = [];

    /** @return BelongsTo<Pet, $this> */
    public function pet(): BelongsTo
    {
        return $this->belongsTo(Pet::class);
    }

    protected static function newFactory(): ToyFactory
    {
        return ToyFactory::new();
    }
}
