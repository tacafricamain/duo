<?php

declare(strict_types=1);

namespace Duo\Support;

use ReflectionClass;

/**
 * Reads what a class says about itself in static properties, such as `protected static string $title = 'Reports'`.
 *
 * They aren't declared here on purpose. PHP doesn't allow a class to have `public string $title` for a form
 * field when its parent already has a static $title, and Livewire components need such fields all the time.
 */
trait ReadsSettings
{
    protected static function setting(string $name, mixed $default = null): mixed
    {
        return (new ReflectionClass(static::class))->getStaticPropertyValue($name, null) ?? $default;
    }
}
