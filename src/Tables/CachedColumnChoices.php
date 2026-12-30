<?php

declare(strict_types=1);

namespace Duo\Tables;

use Duo\Tables\Contracts\ColumnChoices;
use Illuminate\Contracts\Auth\Factory as Auth;
use Illuminate\Contracts\Cache\Repository as Cache;
use Illuminate\Contracts\Session\Session;

final class CachedColumnChoices implements ColumnChoices
{
    public function __construct(private readonly Cache $cache, private readonly Session $session, private readonly Auth $auth) {}

    private function keyFor(string $table): string
    {
        return 'duo:columns:'.hash('xxh128', $table);
    }

    private function getUser(): ?string
    {
        $id = $this->auth->guard()->id();

        return $id === null ? null : hash('xxh128', $this->auth->guard()::class.$id);
    }

    public function get(string $table): ?array
    {
        $user = $this->getUser();
        $choice = $user === null ? $this->session->get($this->keyFor($table)) : $this->cache->get("{$this->keyFor($table)}:{$user}");

        // An older version, or another app with the same cache, may have put something else there.
        if (! is_array($choice)) {
            return null;
        }

        $names = fn (string $key): array => array_values(array_filter((array) ($choice[$key] ?? []), is_string(...)));

        return ['known' => $names('known'), 'shown' => $names('shown'), 'order' => $names('order')];
    }

    public function put(string $table, array $choice): void
    {
        $user = $this->getUser();
        $user === null ? $this->session->put($this->keyFor($table), $choice) : $this->cache->forever("{$this->keyFor($table)}:{$user}", $choice);
    }
}
