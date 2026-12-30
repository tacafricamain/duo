<?php

declare(strict_types=1);

namespace Workbench\App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\MorphOne;
use Illuminate\Database\Eloquent\Relations\MorphToMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Workbench\App\ClientKind;

/**
 * Has no $fillable on purpose: a form only saves its own fields, so it works without.
 *
 * @property string $name
 * @property array<string, mixed>|null $settings
 */
class Client extends Model
{
    use SoftDeletes;

    protected function casts(): array
    {
        return ['kind' => ClientKind::class, 'born_on' => 'date', 'visits_at' => 'datetime', 'is_active' => 'boolean', 'wants_mail' => 'boolean', 'settings' => 'array', 'languages' => 'array'];
    }

    /** @return BelongsTo<Doctor, $this> */
    public function doctor(): BelongsTo
    {
        return $this->belongsTo(Doctor::class);
    }

    /** @return HasOne<Address, $this> */
    public function address(): HasOne
    {
        return $this->hasOne(Address::class);
    }

    /** @return BelongsToMany<Program, $this> */
    public function programs(): BelongsToMany
    {
        return $this->belongsToMany(Program::class)->withPivot('added_by', 'place');
    }

    /** @return MorphToMany<Tag, $this> */
    public function tags(): MorphToMany
    {
        return $this->morphToMany(Tag::class, 'taggable');
    }

    /** @return MorphOne<Warning, $this> */
    public function warning(): MorphOne
    {
        return $this->morphOne(Warning::class, 'about');
    }
}
