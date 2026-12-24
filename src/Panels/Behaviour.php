<?php

declare(strict_types=1);

namespace Duo\Panels;

/** What a panel tells Duo's script, as attributes of the <body>. */
final class Behaviour
{
    /** @return array<string, string> */
    public static function attributes(Panel $panel): array
    {
        $attributes = [];

        if ($panel->isSpa()) {
            $attributes['data-duo-spa'] = $panel->getBasePath();

            if ($panel->getSpaUrlExceptions() !== []) {
                $attributes['data-duo-spa-except'] = json_encode($panel->getSpaUrlExceptions(), JSON_THROW_ON_ERROR);
            }
        }

        if (($messages = $panel->getErrorMessages()) !== null) {
            $attributes['data-duo-errors'] = json_encode($messages, JSON_THROW_ON_ERROR);
        }

        return $attributes;
    }
}
