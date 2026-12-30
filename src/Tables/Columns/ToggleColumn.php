<?php

declare(strict_types=1);

namespace Duo\Tables\Columns;

use Duo\Forms\Components\Toggle;
use Duo\Schemas\Components\Field;
use Illuminate\Database\Eloquent\Model;

/**
 * A switch that people can turn on and off in the table.
 */
final class ToggleColumn extends EditableColumn
{
    protected function makeField(): Field
    {
        return Toggle::make($this->getName());
    }

    protected function drawControl(mixed $value, Model $record, string $attributes): string
    {
        return '<input type="checkbox" role="switch" class="duo-switch"'.($value ? ' checked' : '')." {$attributes}>";
    }

    protected function draw(mixed $state, Model $record): string
    {
        return e(self::toText((bool) $state));
    }
}
