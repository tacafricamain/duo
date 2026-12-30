<?php

declare(strict_types=1);

namespace Duo\Tables\Columns;

use Closure;
use Duo\Forms\Components\TextInput;
use Duo\Schemas\Components\Field;
use Illuminate\Database\Eloquent\Model;

/**
 * Text or a number that people can change in the table. It is saved when they leave the cell or press Enter.
 *
 * @method static maxLength(int|Closure $length)
 * @method static minLength(int|Closure $length)
 * @method static minValue(int|float|Closure $value)
 * @method static maxValue(int|float|Closure $value)
 * @method static placeholder(string|Closure|null $placeholder)
 * @method static trim(bool $trims = true)
 */
final class TextInputColumn extends EditableColumn
{
    private string $type = 'text';

    private ?string $inputMode = null;

    public function email(): static
    {
        $this->type = 'email';

        return $this->__call('email', []);
    }

    public function tel(): static
    {
        $this->type = 'tel';

        return $this;
    }

    public function numeric(): static
    {
        $this->inputMode = 'decimal';

        return $this->__call('numeric', []);
    }

    public function integer(): static
    {
        $this->inputMode = 'numeric';

        return $this->__call('integer', []);
    }

    public function isText(): bool
    {
        return true;
    }

    protected function getDefaultAlign(): string
    {
        return $this->inputMode === null ? 'start' : 'end';
    }

    protected function makeField(): Field
    {
        return TextInput::make($this->getName());
    }

    protected function drawControl(mixed $value, Model $record, string $attributes): string
    {
        return "<input class=\"duo-cell-input\" type=\"{$this->type}\"".($this->inputMode === null ? '' : " inputmode=\"{$this->inputMode}\"").' autocomplete="off" enterkeyhint="done" value="'.e($value)."\" {$attributes}>";
    }
}
