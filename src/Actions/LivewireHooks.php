<?php

declare(strict_types=1);

namespace Duo\Actions;

use Closure;
use Livewire\Component;
use Livewire\Mechanisms\HandleComponents\ComponentContext;
use LogicException;

use function Livewire\on;

/** Where actions meet Livewire. See Duo\Schemas\LivewireHooks for why these are events. */
final class LivewireHooks
{
    private const string MEMO = 'duoDialogs';

    /** What the browser moves something out of, or leaves out, if it doesn't belong there. A dialog doesn't. */
    private const array CLOSED_TAGS = ['table', 'thead', 'tbody', 'tfoot', 'tr', 'ul', 'ol', 'dl', 'select', 'p', 'button', 'a', 'form'];

    public static function register(): void
    {
        // $this->archive
        on('__get', function (object $component, string $property, Closure $return): void {
            if (self::hasActions($component) && ($action = $component->getAction($property)) !== null) {
                $return($action);
            }
        });

        on('hydrate', function (object $component, array $memo): void {
            $dialogs = $memo[self::MEMO] ?? [];

            if ($dialogs !== [] && self::hasActions($component)) {
                (fn () => $this->getDuoDialogs()->restore($dialogs))->call($component);
            }
        });

        on('render', fn (object $component): ?Closure => self::hasActions($component) ? fn (string $html): string => self::addDialogs($component, $html) : null);

        // After the schemas have finished drawing: that may still close a dialog.
        on('dehydrate', function (object $component, ComponentContext $context): void {
            if (self::hasActions($component)) {
                $context->addMemo(self::MEMO, (fn (): array => $this->getDuoDialogs()->toArray())->call($component));
            }
        });
    }

    /** Puts the dialogs just before the end of the component's own element. */
    private static function addDialogs(Component $component, string $html): string
    {
        $end = strrpos($html, '</');

        if ($end === false) {
            return $html;
        }

        $tag = strtolower((string) preg_replace('/^<\/([\w-]+).*$/s', '$1', substr($html, $end)));

        if (in_array($tag, self::CLOSED_TAGS, true) && ! app()->isProduction()) {
            throw new LogicException('Duo: put a <div> around the view of '.$component::class.". Its outermost element is a <{$tag}>, which can't hold the dialogs of its actions.");
        }

        $dialogs = (fn (): string => $this->duringDrawing($this->getDuoDialogs()->draw(...)))->call($component);

        return substr($html, 0, $end).$dialogs.substr($html, $end);
    }

    /** @phpstan-assert-if-true Component&object{getAction: callable} $component */
    private static function hasActions(object $component): bool
    {
        /** @var array<class-string, bool> $known */
        static $known = [];

        return $known[$component::class] ??= in_array(WithActions::class, class_uses_recursive($component), true);
    }
}
