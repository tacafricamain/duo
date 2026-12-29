<?php

declare(strict_types=1);

namespace Workbench\App\Policies;

use Workbench\App\Models\Doctor;
use Workbench\App\Models\User;

class DoctorPolicy
{
    public function create(?User $user): bool
    {
        return true;
    }

    public function update(?User $user, Doctor $doctor): bool
    {
        return true;
    }
}
