<?php

declare(strict_types=1);

namespace Duo\Tables\Columns;

use BackedEnum;
use Closure;
use Duo\Forms\Components\Select;
use Duo\Schemas\Components\Field;
use Duo\Support\Options;
use Illuminate\Contracts\Support\Arrayable;
use Illuminate\Database\Eloquent\Model;

/**
 * A choice from a short list that people can change in the table.
 *
 * @method static disableOptionWhen(Closure $when)
 */
final class SelectColumn extends EditableColumn
{
    /** @var array<array-key, mixed>|Arrayable<array-key, mixed>|string|Closure */
    private array|Arrayable|string|Closure $options = [];

    private bool $needsChoice = false;

    /** @var array<string, string> The same list is often in every row, so its HTML is only made once */
    private array $known = [];

    /** @param  array<array-key, mixed>|Arrayable<array-key, mixed>|class-string<BackedEnum>|Closure  $options  value => label, or an enum. A closure can ask for the $record */
    public function options(array|Arrayable|string|Closure $options): static
    {
        $this->options = $options;

        return $this;
    }

    public function required(bool $required = true): static
    {
        $this->needsChoice = $required;

        return $this->__call('required', [$required]);
    }

    /** @return array<array-key, mixed> */
    private function getOptions(?Model $record): array
    {
        return Options::from($this->evaluate($this->options, $record));
    }

    protected function makeField(): Field
    {
        return Select::make($this->getName())->options(fn (?Model $record): array => $this->getOptions($record));
    }

    public function getPlainText(Model $record): string
    {
        $state = $this->getState($record);
        $value = $state instanceof BackedEnum ? $state->value : $state;
        $label = is_int($value) || is_string($value) ? $this->getOptions($record)[$value] ?? null : null;

        return is_string($label) ? $label : self::toText($state);
    }

    protected function draw(mixed $state, Model $record): string
    {
        return e($this->getPlainText($record));
    }

    protected function drawControl(mixed $value, Model $record, string $attributes): string
    {
        $options = $this->options instanceof Closure ? $this->drawOptions($this->getOptions($record)) : $this->known['all'] ??= $this->drawOptions($this->getOptions($record));
        $chosen = 'value="'.e(is_bool($value) ? (int) $value : $value).'"';

        $at = strpos($options, "{$chosen}>");

        if ($at !== false) {
            $options = substr_replace($options, ' selected', $at + strlen($chosen), 0);
        }

        return "<select class=\"duo-cell-select\" {$attributes}>".($this->needsChoice && $at !== false ? '' : '<option value=""></option>')."{$options}</select>";
    }

    /** @param  array<array-key, mixed>  $options */
    private function drawOptions(array $options): string
    {
        $html = '';

        foreach ($options as $value => $label) {
            $html .= is_array($label) ? '<optgroup label="'.e($value).'">'.$this->drawOptions($label).'</optgroup>' : '<option value="'.e($value).'">'.e($label).'</option>';
        }

        return $html;
    }
}
