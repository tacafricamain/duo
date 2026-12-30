<?php

declare(strict_types=1);

namespace Duo\Tables\Columns;

use BackedEnum;
use Closure;
use Duo\Support\Symbol;
use Illuminate\Database\Eloquent\Model;

/** An icon for each value, such as a tick for yes. */
final class IconColumn extends Column
{
    /** @var Symbol|string|array<array-key, Symbol|string>|Closure|null */
    private Symbol|string|array|Closure|null $icon = null;

    /** @var string|array<array-key, string>|Closure|null */
    private string|array|Closure|null $tone = null;

    /** @var array<array-key, string>|Closure|null */
    private array|Closure|null $labels = null;

    /** @param  Symbol|string|array<array-key, Symbol|string>|Closure|null  $icon  For all values, or by value. An enum can have it in an icon() method */
    public function icon(Symbol|string|array|Closure|null $icon): static
    {
        $this->icon = $icon;

        return $this;
    }

    /** @param  string|array<array-key, string>|Closure|null  $tone  primary, success, warning or error, for all values or by value. An enum can have it in a tone() method */
    public function tone(string|array|Closure|null $tone): static
    {
        $this->tone = $tone;

        return $this;
    }

    /** @param  array<array-key, string>|Closure  $labels  What each icon means, by value, for its tooltip and for screen readers */
    public function labels(array|Closure $labels): static
    {
        $this->labels = $labels;

        return $this;
    }

    /** A tick for yes and a cross for no. True and false get these by themselves; this is for other values. */
    public function boolean(Symbol|string $yes = Symbol::CheckCircle, Symbol|string $no = Symbol::Cancel, string $yesTone = 'success', string $noTone = 'error'): static
    {
        $this->icon = fn (mixed $state): Symbol|string => $state ? $yes : $no;
        $this->tone = fn (mixed $state): string => $state ? $yesTone : $noTone;
        $this->labels ??= fn (mixed $state): string => self::toText((bool) $state);

        return $this;
    }

    public function getPlainText(Model $record): string
    {
        return $this->getMeaning($this->getState($record), $record);
    }

    private function getMeaning(mixed $state, Model $record): string
    {
        return self::pick($this->evaluate($this->labels, $record, ['state' => $state]), $state) ?? self::toText($state);
    }

    protected function draw(mixed $state, Model $record): string
    {
        if (is_bool($state) && $this->icon === null) {
            $this->boolean();
        }

        $icon = self::pick($this->evaluate($this->icon, $record, ['state' => $state]), $state) ?? self::askEnum($state, 'icon');
        $tone = self::checkTone(self::pick($this->evaluate($this->tone, $record, ['state' => $state]), $state) ?? self::askEnum($state, 'tone'));
        $meaning = e($this->getMeaning($state, $record));

        // A value without an icon is still worth reading.
        if ($icon === null) {
            return $meaning;
        }

        return '<span class="duo-cell-icon'.($tone === null ? '' : " duo-text-{$tone}")."\" data-duo-tip=\"{$meaning}\">".self::drawIcon($icon)."<span class=\"duo-sr\">{$meaning}</span></span>";
    }

    private static function pick(mixed $setting, mixed $state): ?string
    {
        if (is_array($setting)) {
            $key = $state instanceof BackedEnum ? $state->value : (is_bool($state) ? (int) $state : $state);
            $setting = is_int($key) || is_string($key) ? $setting[$key] ?? null : null;
        }

        return $setting instanceof Symbol ? $setting->value : $setting;
    }
}
