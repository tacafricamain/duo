<?php

declare(strict_types=1);

namespace Duo\Tests\Fixtures\Pets;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Workbench\App\Models\Doctor;

class Pet extends Model
{
    /** @use HasFactory<PetFactory> */
    use HasFactory, SoftDeletes;

    protected $guarded = [];

    protected function casts(): array
    {
        return ['kind' => PetKind::class, 'is_wild' => 'boolean', 'born_on' => 'date', 'settings' => 'array'];
    }

    /** @return BelongsTo<Doctor, $this> */
    public function doctor(): BelongsTo
    {
        return $this->belongsTo(Doctor::class);
    }

    /** @return HasMany<Toy, $this> */
    public function toys(): HasMany
    {
        return $this->hasMany(Toy::class);
    }

    protected static function newFactory(): PetFactory
    {
        return PetFactory::new();
    }
}
