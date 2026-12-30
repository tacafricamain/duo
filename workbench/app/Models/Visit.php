<?php

declare(strict_types=1);

namespace Workbench\App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Workbench\App\VisitStatus;

/**
 * Someone who comes to the invented clinic. The demo pages for tables show these.
 *
 * @property string $client
 * @property VisitStatus $status
 * @property string|null $email
 * @property string|null $phone
 * @property string|null $room
 */
class Visit extends Model
{
    use SoftDeletes;

    protected $guarded = [];

    protected function casts(): array
    {
        return ['status' => VisitStatus::class, 'starts_at' => 'datetime', 'fee' => 'decimal:2', 'is_paid' => 'boolean', 'needs' => 'array'];
    }

    /** @return BelongsTo<Doctor, $this> */
    public function doctor(): BelongsTo
    {
        return $this->belongsTo(Doctor::class);
    }
}
