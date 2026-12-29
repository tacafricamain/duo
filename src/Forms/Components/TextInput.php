<?php

declare(strict_types=1);

namespace Duo\Forms\Components;

use Closure;
use Duo\Forms\Concerns\HasActions;
use Duo\Schemas\Components\Field;
use Duo\Schemas\Defaults;
use Duo\Support\Symbol;

/** One line of text, or a number. */
final class TextInput extends Field
{
    use HasActions;

    protected string $view = 'duo::forms.text-input';

    private string $type = 'text';

    private ?string $inputMode = null;

    private bool $isNumeric = false;

    private ?bool $revealable = null;

    private bool $trims = true;

    private string|Closure|null $prefix = null;

    private string|Closure|null $suffix = null;

    private Symbol|string|Closure|null $icon = null;

    private bool|Closure $copyable = false;

    private string|Closure|null $mask = null;

    /** @var list<string> */
    private array $strips = [];

    /** @var array<array-key, string>|Closure */
    private array|Closure $suggestions = [];

    private string|bool|null $autocomplete = null;

    private ?string $autocapitalize = null;

    private int|Closure|null $maxLength = null;

    private bool $counts = false;

    // --- What kind of text

    public function email(): static
    {
        $this->type = 'email';

        return $this->keep('email', 'email');
    }

    /** @param  bool|null  $revealable  Whether there is a button to show it. Without a choice there is, unless the panel says otherwise */
    public function password(?bool $revealable = null): static
    {
        $this->type = 'password';
        $this->revealable = $revealable;
        // Spaces around a password are part of it.
        $this->trims = false;

        return $this;
    }

    public function tel(): static
    {
        $this->type = 'tel';

        return $this;
    }

    public function url(): static
    {
        $this->type = 'url';

        return $this->keep('url', 'url');
    }

    /** The name of a time zone, such as "Africa/Lagos". */
    public function timezone(): static
    {
        return $this->keep('timezone', 'timezone');
    }

    /** A number, with a decimal point if need be. */
    public function numeric(): static
    {
        // Not type="number": browsers drop what they don't understand, and a turn of the mouse wheel changes the value.
        $this->inputMode = 'decimal';
        $this->isNumeric = true;

        return $this->keep('numeric', 'numeric');
    }

    /** A whole number. */
    public function integer(): static
    {
        $this->numeric();
        $this->inputMode = 'numeric';

        return $this->keep('integer', 'integer');
    }

    /** @param  'none'|'text'|'decimal'|'numeric'|'tel'|'search'|'email'|'url'  $mode  The keyboard that phones show */
    public function inputMode(string $mode): static
    {
        $this->inputMode = $mode;

        return $this;
    }

    // --- Limits

    public function maxLength(int|Closure $length): static
    {
        $this->maxLength = $length;

        return $this->keep('max', $length);
    }

    public function minLength(int|Closure $length): static
    {
        return $this->keep('min', $length);
    }

    public function length(int|Closure $length): static
    {
        $this->maxLength = $length;

        return $this->keep('size', $length);
    }

    public function minValue(int|float|Closure $value): static
    {
        return $this->numeric()->keep('min', $value);
    }

    public function maxValue(int|float|Closure $value): static
    {
        return $this->numeric()->keep('max', $value);
    }

    /** Shows how many letters there are, out of maxLength(). */
    public function characterCount(bool $counts = true): static
    {
        $this->counts = $counts;

        return $this;
    }

    // --- Around the text

    public function prefix(string|Closure|null $prefix): static
    {
        $this->prefix = $prefix;

        return $this;
    }

    public function suffix(string|Closure|null $suffix): static
    {
        $this->suffix = $suffix;

        return $this;
    }

    public function icon(Symbol|string|Closure|null $icon): static
    {
        $this->icon = $icon;

        return $this;
    }

    /** A button that copies the text. */
    public function copyable(bool|Closure $copyable = true): static
    {
        $this->copyable = $copyable;

        return $this;
    }

    // --- Typing

    /**
     * Puts typed text in a pattern: 9 is a digit, a is a letter, and * is either. "(999) 999-9999".
     *
     * @param  string|list<string>  $strip  Characters of the pattern that aren't saved, such as ["(", ")", "-", " "]
     */
    public function mask(string|Closure|null $pattern, string|array $strip = []): static
    {
        $this->mask = $pattern;

        return $this->stripCharacters($strip);
    }

    /** @param  string|list<string>  $characters  Taken out before the text is checked and saved, such as "," in "1,000" */
    public function stripCharacters(string|array $characters): static
    {
        $this->strips = (array) $characters;

        return $this;
    }

    /** @param  array<array-key, string>|Closure  $suggestions  The browser offers these. Any other text is fine too */
    public function datalist(array|Closure $suggestions): static
    {
        $this->suggestions = $suggestions;

        return $this;
    }

    /** @param  string|bool  $autocomplete  What the browser may fill in, such as "email", or false for nothing */
    public function autocomplete(string|bool $autocomplete = true): static
    {
        $this->autocomplete = $autocomplete;

        return $this;
    }

    /** @param  'none'|'sentences'|'words'|'characters'  $kind  What phones write with a capital */
    public function autocapitalize(string $kind = 'words'): static
    {
        $this->autocapitalize = $kind;

        return $this;
    }

    /** Whether spaces before and after the text are taken off. They are, except for passwords. */
    public function trim(bool $trims = true): static
    {
        $this->trims = $trims;

        return $this;
    }

    // ---

    protected function isTyped(): bool
    {
        return true;
    }

    public function show(mixed $value): mixed
    {
        // Passwords never go to the browser. Neither does the hash of one.
        return $this->type === 'password' ? null : parent::show($value);
    }

    public function read(mixed $value): mixed
    {
        // A number from the database in a field for text. It is typed as text, so it is text.
        if (! $this->isNumeric && (is_int($value) || is_float($value))) {
            return (string) $value;
        }

        if (! is_string($value)) {
            return $value;
        }

        $value = str_replace($this->strips, '', $this->trims ? trim($value) : $value);

        if ($value === '') {
            return null;
        }

        // Longer numbers don't fit in what PHP can count with, so they stay text. Databases understand that.
        if ($this->isNumeric && is_numeric($value) && strlen($value) <= 15) {
            return preg_match('/^[+-]?\d+$/', $value) === 1 ? (int) $value : (float) $value;
        }

        return $value;
    }

    /** @internal */
    public function isInSummary(): bool
    {
        return $this->type !== 'password';
    }

    protected function getTypeRules(): array
    {
        return $this->isNumeric ? [] : ['string'];
    }

    protected function inputAttributes(): array
    {
        $isNumber = $this->isNumeric;

        return [
            'inputmode' => $this->inputMode,
            'maxlength' => $isNumber ? null : $this->evaluate($this->maxLength),
            'autocomplete' => is_bool($this->autocomplete) ? ($this->autocomplete ? 'on' : 'off') : ($this->autocomplete ?? ($this->type === 'password' ? 'new-password' : null)),
            'autocapitalize' => $this->autocapitalize,
            'x-mask' => $this->evaluate($this->mask),
        ];
    }

    protected function props(): array
    {
        return [
            'type' => $this->type,
            'prefix' => $this->evaluate($this->prefix),
            'suffix' => $this->evaluate($this->suffix),
            'icon' => $this->evaluate($this->icon),
            'revealable' => $this->revealable ?? app(Defaults::class)->revealsPasswords,
            'copyable' => (bool) $this->evaluate($this->copyable),
            'suggestions' => array_values((array) $this->evaluate($this->suggestions)),
            'count' => $this->counts ? $this->evaluate($this->maxLength) ?? 0 : null,
            'actions' => $this->viewParts(),
        ];
    }
}
