<?php

declare(strict_types=1);

namespace Duo\Tables\Columns;

use Duo\Forms\Components\Checkbox;
use Duo\Schemas\Components\Field;
use Illuminate\Database\Eloquent\Model;

/**
 * A checkbox that people can tick in the table.
 */
final class CheckboxColumn extends EditableColumn
{
    protected function makeField(): Field
    {
        return Checkbox::make($this->getName());
    }

    protected function drawControl(mixed $value, Model $record, string $attributes): string
    {
        return '<input type="checkbox" class="duo-checkbox"'.($value ? ' checked' : '')." {$attributes}>";
    }

    protected function draw(mixed $state, Model $record): string
    {
        return e(self::toText((bool) $state));
    }
}
