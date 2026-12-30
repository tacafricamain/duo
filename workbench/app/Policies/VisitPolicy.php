<?php

declare(strict_types=1);

namespace Workbench\App\Policies;

use Workbench\App\Models\User;
use Workbench\App\Models\Visit;
use Workbench\App\VisitStatus;

/** Also lets visitors in, because most of the demo works without signing in. */
class VisitPolicy
{
    public function create(?User $user): bool
    {
        return true;
    }

    public function view(?User $user, Visit $visit): bool
    {
        return true;
    }

    public function update(?User $user, Visit $visit): bool
    {
        return true;
    }

    public function reorder(?User $user): bool
    {
        return true;
    }

    /** What happened stays in the books. */
    public function delete(?User $user, Visit $visit): bool
    {
        return $visit->status !== VisitStatus::Done;
    }

    public function restore(?User $user, Visit $visit): bool
    {
        return true;
    }
}
