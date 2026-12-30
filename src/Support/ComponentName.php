<?php

declare(strict_types=1);

namespace Duo\Support;

/**
 * What tells one Livewire component from another, for signatures and for what is remembered about it.
 *
 * That is its class, except for a class that is many pages at once, such as the list of every resource. Such a class
 * has a method getDuoName(), so that a button of one page doesn't work on another.
 */
final class ComponentName
{
    public static function of(object $livewire): string
    {
        return method_exists($livewire, 'getDuoName') ? (fn (): string => $this->getDuoName())->call($livewire) : $livewire::class;
    }
}
