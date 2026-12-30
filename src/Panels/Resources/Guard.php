<?php

declare(strict_types=1);

namespace Duo\Panels\Resources;

use Duo\Actions\Action;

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

    public function describe(): string
    {
        return $this->asker;
    }

    protected function describeWayOut(): string
    {
        return "say `protected static bool \$needsPolicy = false;` in {$this->asker} if everyone in the panel may do everything with it";
    }
}
