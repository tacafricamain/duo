<?php

declare(strict_types=1);

namespace Duo\Tables;

use Closure;
use Duo\Actions\Action;
use Illuminate\Database\Eloquent\Model;

/**
 * Asks the policy as a button does, for things in a table that aren't buttons. So there is one way in which Duo asks, and
 * a developer who forgot the policy reads which column or table wants to know.
 *
 * @internal
 */
final class Guard extends Action
{
    private string $asker = '';

    /** @param  class-string<Model>  $model */
    public static function of(string $asker, string $model, bool|string|Closure $ability): self
    {
        $guard = self::make('guard');
        $guard->asker = $asker;

        return $guard->about($model)->authorize($ability);
    }

    public function describe(): string
    {
        return $this->asker;
    }
}
