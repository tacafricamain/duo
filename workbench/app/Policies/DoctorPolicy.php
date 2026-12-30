<?php

declare(strict_types=1);

namespace Workbench\App\Policies;

use Illuminate\Auth\Access\Response;
use Illuminate\Contracts\Auth\Authenticatable;
use Workbench\App\Models\Doctor;
use Workbench\App\Models\User;

class DoctorPolicy
{
    public function viewAny(?Authenticatable $user): bool
    {
        return true;
    }

    public function view(?User $user, Doctor $doctor): bool
    {
        return true;
    }

    public function create(?User $user): bool
    {
        return true;
    }

    public function update(?User $user, Doctor $doctor): bool
    {
        return true;
    }

    /** Somebody has to look after the patients first. */
    public function delete(?User $user, Doctor $doctor): Response
    {
        return $doctor->clients()->exists() ? Response::deny('This doctor still has patients.') : Response::allow();
    }
}
