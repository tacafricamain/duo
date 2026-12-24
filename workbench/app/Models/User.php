<?php

declare(strict_types=1);

namespace Workbench\App\Models;

use Duo\Panels\Contracts\DuoUser;
use Duo\Panels\Panel;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

/**
 * @property string $name
 * @property string $email
 * @property string $role
 */
class User extends Authenticatable implements DuoUser, MustVerifyEmail
{
    use Notifiable;

    protected $guarded = [];

    protected $hidden = ['password', 'remember_token'];

    protected function casts(): array
    {
        return ['email_verified_at' => 'datetime', 'password' => 'hashed'];
    }

    public function canAccessPanel(Panel $panel): bool
    {
        return $this->role !== 'visitor';
    }
}
