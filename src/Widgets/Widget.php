<?php

declare(strict_types=1);

namespace Duo\Widgets;

use Duo\Support\ReadsSettings;
use Illuminate\Contracts\View\View;
use Livewire\Component;
use LogicException;

/**
 * Part of a dashboard: a Livewire component that takes one or more columns of the grid.
 *
 *     protected static string $view = 'duo.admin.widgets.open-orders';
 *     protected static int $sort = 10;              // low numbers come first
 *     protected static int|string $span = 2;        // columns on a wide screen, or 'full'
 */
abstract class Widget extends Component
{
    use AuthorizesWidget;
    use ReadsSettings;

    /** Whether the signed-in user may see this widget. Checked on every request. */
    public static function canView(): bool
    {
        return true;
    }

    public static function getSort(): int
    {
        return (int) static::setting('sort', 0);
    }

    /** @return int|'full' */
    public static function getSpan(): int|string
    {
        return static::setting('span', 1);
    }

    protected function getView(): string
    {
        return static::setting('view') ?? throw new LogicException('Duo: '.static::class.' needs a view. Add: protected static string $view = \'...\';');
    }

    /** @return array<string, mixed> More for your view, besides your public properties */
    protected function getViewData(): array
    {
        return [];
    }

    public function render(): View
    {
        /** @var view-string $view */
        $view = $this->getView();

        return view($view, $this->getViewData());
    }
}
