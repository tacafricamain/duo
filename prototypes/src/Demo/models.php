<?php

declare(strict_types=1);

// A tiny clinic for the prototypes. All models and policies in one file: this is throwaway code.

namespace Duo\Prototypes\Demo;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Foundation\Auth\User as Authenticatable;

/**
 * @property int $clinic_id
 * @property string $role admin, staff or viewer
 */
final class User extends Authenticatable
{
    protected $guarded = [];

    public $timestamps = false;
}

final class Speciality extends Model
{
    protected $guarded = [];

    public $timestamps = false;
}

final class Doctor extends Model
{
    protected $guarded = [];

    public $timestamps = false;
}

/**
 * @property int $clinic_id
 * @property string $name
 * @property string $status
 */
final class Client extends Model
{
    protected $guarded = [];

    protected $casts = ['created_at' => 'datetime', 'last_visit' => 'date', 'balance' => 'integer'];

    /** @return BelongsTo<Doctor, $this> */
    public function doctor(): BelongsTo
    {
        return $this->belongsTo(Doctor::class);
    }
}

final class ClientPolicy
{
    public function create(User $user): bool
    {
        return $user->role !== 'viewer';
    }

    public function update(User $user, Client $client): bool
    {
        return $user->role !== 'viewer' && $user->clinic_id === $client->clinic_id;
    }

    /** Differs per row: active clients can't be deleted. */
    public function delete(User $user, Client $client): bool
    {
        return $user->role === 'admin' && $client->status !== 'active' && $user->clinic_id === $client->clinic_id;
    }
}

final class DoctorPolicy
{
    public function create(User $user): bool
    {
        return $user->role !== 'viewer';
    }
}

final class SpecialityPolicy
{
    public function create(User $user): bool
    {
        return $user->role === 'admin';
    }
}
