<?php

declare(strict_types=1);

namespace Duo\Tables;

use Closure;
use Livewire\Component;
use Livewire\Mechanisms\HandleComponents\ComponentContext;

use function Livewire\on;

/** Where tables meet Livewire. See Duo\Schemas\LivewireHooks for why these are events. */
final class LivewireHooks
{
    public static function register(): void
    {
        // $this->table
        on('__get', function (object $component, string $property, Closure $return): void {
            if (self::hasTables($component) && ($table = $component->getTable($property)) !== null) {
                $return($table);
            }
        });

        // As #[Url] does for a property. The rest happens in the browser.
        on('dehydrate', function (object $component, ComponentContext $context): void {
            if ($context->mounting && self::hasTables($component)) {
                foreach ((fn (): array => $this->getDuoTables()->getUrlEffects())->call($component) as $path => $effect) {
                    $context->pushEffect('url', $effect, $path);
                }
            }
        });
    }

    /** @phpstan-assert-if-true Component&object{getTable: callable} $component */
    private static function hasTables(object $component): bool
    {
        /** @var array<class-string, bool> $known */
        static $known = [];

        return $known[$component::class] ??= in_array(WithTables::class, class_uses_recursive($component), true);
    }
}
