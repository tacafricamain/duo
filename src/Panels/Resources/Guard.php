<?php

declare(strict_types=1);

namespace Duo\Panels\Resources;

use Duo\Actions\Action;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Gate;

/**
 * Asks the policy as a button does. So there is one way in which Duo asks, and a developer who forgot the policy reads
 * which resource wants to know.
 *
 * @internal
 */
final class Guard extends Action
{
    private string $asker = '';

    /** @param  class-string<Resource>  $resource */
    public static function of(string $resource, string $ability): self
    {
        $guard = self::make('guard');
        $guard->asker = class_basename($resource);

        return $guard->about($resource::getModel())->authorize($ability);
    }

    /**
     * What the policy of a model says nothing about, or null if there is no policy at all.
     *
     * @param  class-string<Model>  $model
     * @param  list<string>  $abilities
     * @return list<string>|null
     */
    public static function findMissing(string $model, array $abilities): ?array
    {
        $policy = Gate::getPolicyFor($model);

        if (! is_object($policy)) {
            return null;
        }

        // It answers for anything.
        return method_exists($policy, '__call') ? [] : array_values(array_filter(array_unique($abilities), fn (string $ability): bool => ! method_exists($policy, $ability)));
    }

    public function describe(): string
    {
        return $this->asker;
    }

    protected function describeWayOut(): string
    {
        return "say `protected static bool \$needsPolicy = false;` in {$this->asker} if everyone in the panel may do everything with it";
    }
}
