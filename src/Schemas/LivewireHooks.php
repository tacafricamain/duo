<?php

declare(strict_types=1);

namespace Duo\Schemas;

use Closure;
use Duo\Schemas\Concerns\InteractsWithSchemas;
use Livewire\Component;
use Livewire\Mechanisms\HandleComponents\ComponentContext;

use function Livewire\before;
use function Livewire\on;

/**
 * Where schemas meet Livewire. These are events, and not a Livewire "component hook", because those are only noticed
 * if they are registered before Livewire starts, and nobody controls the order in which packages load.
 */
final class LivewireHooks
{
    private const string MEMO = 'duo';

    public static function register(): void
    {
        // $this->form
        on('__get', function (object $component, string $property, Closure $return): void {
            if (self::hasSchemas($component) && ($schema = $component->getSchema($property)) !== null) {
                $return($schema);
            }
        });

        on('hydrate', function (object $component, array $memo): void {
            $drawn = $memo[self::MEMO] ?? null;

            if ($drawn !== null && self::hasSchemas($component)) {
                (fn () => $this->rememberDrawn($drawn))->call($component);
            }
        });

        before('dehydrate', function (object $component, ComponentContext $context): void {
            if (self::hasSchemas($component)) {
                $drawn = (fn (): array => $this->finishDrawing())->call($component);
                $drawn === [] || $context->addMemo(self::MEMO, $drawn);
            }
        });
    }

    /** @phpstan-assert-if-true Component&object{getSchema: callable} $component */
    private static function hasSchemas(object $component): bool
    {
        /** @var array<class-string, bool> $known */
        static $known = [];

        return $known[$component::class] ??= in_array(InteractsWithSchemas::class, class_uses_recursive($component), true);
    }
}
