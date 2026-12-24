<?php

declare(strict_types=1);

namespace Duo\Panels;

use Duo\Panels\Contracts\HasAvatar;
use Duo\Panels\Contracts\HasName;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Support\Facades\Auth;

/** What a page shows about the signed-in user. */
final readonly class User
{
    private function __construct(public string $name, public ?string $email, public ?string $avatar) {}

    public static function current(): ?self
    {
        $user = Auth::user();

        return $user === null ? null : self::from($user);
    }

    public static function from(Authenticatable $user): self
    {
        $email = data_get($user, 'email');

        return new self(
            name: (string) ($user instanceof HasName ? $user->panelName() : data_get($user, 'name') ?? $email ?? $user->getAuthIdentifier()),
            email: $email === null ? null : (string) $email,
            avatar: $user instanceof HasAvatar ? $user->panelAvatar() : null,
        );
    }
}
