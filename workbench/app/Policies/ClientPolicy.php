<?php

declare(strict_types=1);

namespace Workbench\App\Policies;

use Illuminate\Auth\Access\Response;
use Illuminate\Contracts\Auth\Authenticatable;
use Workbench\App\Models\Client;
use Workbench\App\Models\User;

/** Also lets visitors in, because most of the demo works without signing in. */
class ClientPolicy
{
    public function viewAny(?Authenticatable $user): bool
    {
        return true;
    }

    public function create(?User $user): bool
    {
        return true;
    }

    public function view(?User $user, Client $client): bool
    {
        return true;
    }

    public function update(?User $user, Client $client): bool
    {
        return true;
    }

    public function replicate(?User $user, Client $client): bool
    {
        return true;
    }

    public function delete(?User $user, Client $client): bool
    {
        return true;
    }

    public function restore(?User $user, Client $client): bool
    {
        return true;
    }

    public function forceDelete(?User $user, Client $client): Response
    {
        return $user?->role === 'owner' ? Response::allow() : Response::deny('Only the owner can delete for good.');
    }
}
