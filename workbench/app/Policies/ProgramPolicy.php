<?php

declare(strict_types=1);

namespace Workbench\App\Policies;

use Illuminate\Contracts\Auth\Authenticatable;
use Workbench\App\Models\Program;
use Workbench\App\Models\User;

class ProgramPolicy
{
    public function viewAny(Authenticatable $user): bool
    {
        return true;
    }

    public function create(User $user): bool
    {
        return $user->role === 'admin';
    }

    public function update(User $user, Program $program): bool
    {
        return $user->role === 'admin';
    }

    public function delete(User $user, Program $program): bool
    {
        return $user->role === 'admin';
    }
}
