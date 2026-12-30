<?php

declare(strict_types=1);

namespace Duo\Tables\Columns;

use Carbon\CarbonImmutable;
use Closure;
use DateTimeInterface;
use Duo\Support\Format;
use Duo\Support\Symbol;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

/** Text, and everything that can be written as text: dates, money, numbers, and lists of those. */
class TextColumn extends Column
{
    private ?Closure $formats = null;

    /** Changes a value that has its own kind, such as a date, into text. */
    private ?Closure $writes = null;

    private string|Closure|null $prefix = null;

    private string|Closure|null $suffix = null;

    private ?int $limit = null;

    private ?int $words = null;

    private ?int $lines = null;

    private bool $isChip = false;

    /** @var string|array<array-key, string>|Closure|null */
    private string|array|Closure|null $tone = null;

    /** @var Symbol|string|array<array-key, Symbol|string>|Closure|null */
    private Symbol|string|array|Closure|null $icon = null;

    private bool $isStrong = false;

    private bool $isMuted = false;

    private bool $isMono = false;

    private bool $isNumber = false;

    private bool $isHtml = false;

    private bool $isMarkdown = false;

    private bool|string|Closure $copies = false;

    private string $separator = ', ';

    private ?string $splitsAt = null;

    private bool $isBulleted = false;

    private ?int $listLimit = null;

    private ?string $timezone = null;

    private bool $isSince = false;

    // --- What kind of text

    /** @param  Closure  $format  Gets $state and $record, and returns the text. HTML has to be an HtmlString */
    public function format(Closure $format): static
    {
        $this->formats = $format;

        return $this;
    }

    /** @param  string  $format  As in PHP's date(). The names of days and months are in the language of the app */
    public function date(string $format = 'j M Y', ?string $timezone = null): static
    {
        $this->timezone = $timezone;
        $this->writes = fn (mixed $state): string => $this->writeDate($state, $format) ?? self::toText($state);

        return $this;
    }

    public function dateTime(string $format = 'j M Y, H:i', ?string $timezone = null): static
    {
        return $this->date($format, $timezone);
    }

    public function time(string $format = 'H:i', ?string $timezone = null): static
    {
        return $this->date($format, $timezone);
    }

    /** "2 days ago". The date itself is in a tooltip. */
    public function since(?string $timezone = null): static
    {
        $this->timezone = $timezone;
        $this->isSince = true;
        $this->writes = fn (mixed $state): string => $this->toDate($state)?->diffForHumans() ?? self::toText($state);

        return $this;
    }

    /** @param  int|null  $decimals  Without it, as many as there are, up to two */
    public function number(?int $decimals = null, ?string $locale = null): static
    {
        $this->isNumber = true;
        $this->writes = fn (mixed $state): string => is_numeric($state) ? Format::number($state, $decimals, $locale) : self::toText($state);

        return $this;
    }

    /**
     * @param  string|Closure  $currency  Three letters, such as "NGN". A closure can get them from the $record
     * @param  int  $divideBy  100 if the amount is kept in cents or kobo
     */
    public function money(string|Closure $currency, int $divideBy = 1, ?string $locale = null, ?int $decimals = null): static
    {
        $this->isNumber = true;
        $this->writes = fn (mixed $state, ?Model $record): string => is_numeric($state) ? Format::money((float) $state / $divideBy, (string) $this->evaluate($currency, $record), $locale, $decimals) : self::toText($state);

        return $this;
    }

    /** Shows HTML from the record as it is. Only for text that you made safe before you saved it. */
    public function html(bool $isHtml = true): static
    {
        $this->isHtml = $isHtml;

        return $this;
    }

    /** Shows Markdown. HTML in it is taken out. */
    public function markdown(bool $isMarkdown = true): static
    {
        $this->isMarkdown = $isMarkdown;

        return $this;
    }

    // --- Around it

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

    /** At most so many characters. The rest is in a tooltip. */
    public function limit(?int $characters = 60): static
    {
        $this->limit = $characters;

        return $this;
    }

    public function words(?int $words = 10): static
    {
        $this->words = $words;

        return $this;
    }

    /** At most so many lines. */
    public function lines(int $lines): static
    {
        $this->lines = $lines;

        return $this->wrap();
    }

    // --- What it looks like

    /** In a small box, for a status. On a phone it is below the two lines of text. */
    public function chip(bool $isChip = true): static
    {
        $this->isChip = $isChip;

        return $this;
    }

    /** @param  string|array<array-key, string>|Closure|null  $tone  primary, success, warning or error, for all values or by value. An enum can have it in a tone() method */
    public function tone(string|array|Closure|null $tone): static
    {
        $this->tone = $tone;

        return $this;
    }

    /** @param  Symbol|string|array<array-key, Symbol|string>|Closure|null  $icon  In front of the text, for all values or by value. An enum can have it in an icon() method */
    public function icon(Symbol|string|array|Closure|null $icon): static
    {
        $this->icon = $icon;

        return $this;
    }

    public function strong(bool $isStrong = true): static
    {
        $this->isStrong = $isStrong;

        return $this;
    }

    public function muted(bool $isMuted = true): static
    {
        $this->isMuted = $isMuted;

        return $this;
    }

    /** All letters as wide as each other, for codes and numbers of accounts. */
    public function mono(bool $isMono = true): static
    {
        $this->isMono = $isMono;

        return $this;
    }

    /** @param  bool|string|Closure  $copies  Adds a button that copies the text, or this other text */
    public function copyable(bool|string|Closure $copies = true): static
    {
        $this->copies = $copies;

        return $this;
    }

    // --- Lists

    /** Between the values, if there are several. */
    public function separator(string $separator): static
    {
        $this->separator = $separator;

        return $this;
    }

    /** Makes a list of text such as "a,b,c". */
    public function splitAt(string $separator = ','): static
    {
        $this->splitsAt = $separator;

        return $this;
    }

    /** Each value on a line of its own. */
    public function bulleted(bool $isBulleted = true): static
    {
        $this->isBulleted = $isBulleted;

        return $this;
    }

    /** At most so many values, and then "+3". */
    public function limitList(?int $values = 3): static
    {
        $this->listLimit = $values;

        return $this;
    }

    // --- Asking

    public function isText(): bool
    {
        return ! $this->isChip && ! $this->isNumber;
    }

    public function getRole(): ?string
    {
        return parent::getRole() ?? ($this->isChip ? 'status' : null);
    }

    protected function getDefaultAlign(): string
    {
        return $this->isNumber ? 'end' : 'start';
    }

    protected function hasControls(): bool
    {
        return $this->copies !== false;
    }

    private function toDate(mixed $state): ?CarbonImmutable
    {
        if (! $state instanceof DateTimeInterface && ! is_string($state) && ! is_int($state)) {
            return null;
        }

        $date = $state instanceof DateTimeInterface ? CarbonImmutable::instance($state) : rescue(fn (): CarbonImmutable => CarbonImmutable::parse($state), report: false);

        return $date === null || $this->timezone === null ? $date : $date->setTimezone($this->timezone);
    }

    private function writeDate(mixed $state, string $format): ?string
    {
        $date = $this->toDate($state);

        return $date === null ? null : Format::date($date, $format);
    }

    // --- Drawing

    /** One value as text. Not escaped, unless it is Htmlable. */
    private function write(mixed $state, ?Model $record): string|Htmlable
    {
        if ($this->formats !== null) {
            $text = $this->evaluate($this->formats, $record, ['state' => $state]);

            return $text instanceof Htmlable ? $text : self::toText($text);
        }

        $text = match (true) {
            $this->writes !== null => ($this->writes)($state, $record),
            $state instanceof DateTimeInterface => (string) $this->writeDate($state, 'j M Y, H:i'),
            default => self::toText($state),
        };

        if ($this->words !== null) {
            $text = Str::words($text, $this->words, '…');
        }

        if ($this->limit !== null) {
            $text = Str::limit($text, $this->limit, '…', preserveWords: true);
        }

        return $text;
    }

    /**
     * The same way as in a cell, for summaries. Null if the column doesn't say how.
     *
     * @internal
     */
    public function writeValue(mixed $value): ?string
    {
        return $this->writes === null || $this->isSince ? null : ($this->writes)($value, null);
    }

    public function getPlainText(Model $record): string
    {
        $state = $this->getItems($this->getState($record)) ?? $this->getState($record);
        $texts = array_map(function (mixed $item) use ($record): string {
            $text = self::isEmpty($item) ? '' : $this->write($item, $record);

            return $text instanceof Htmlable ? trim(strip_tags($text->toHtml())) : $text;
        }, is_array($state) ? $state : [$state]);

        return implode(', ', $texts);
    }

    /** @return list<mixed>|null Null if it is one value */
    private function getItems(mixed $state): ?array
    {
        return match (true) {
            $state instanceof Collection => array_values($state->all()),
            is_array($state) => array_values($state),
            $this->splitsAt !== null && $this->splitsAt !== '' && is_string($state) => array_map(trim(...), explode($this->splitsAt, $state)),
            default => null,
        };
    }

    protected function draw(mixed $state, Model $record): string
    {
        $items = $this->getItems($state);
        $prefix = $this->prefix === null ? '' : e($this->evaluate($this->prefix, $record));
        $suffix = $this->suffix === null ? '' : e($this->evaluate($this->suffix, $record));

        if ($items === null) {
            $html = $this->drawItem($state, $record, $prefix, $suffix);
        } else {
            $more = $this->listLimit === null ? 0 : max(0, count($items) - $this->listLimit);
            $drawn = array_map(fn (mixed $item): string => $this->drawItem($item, $record, $prefix, $suffix), $more === 0 ? $items : array_slice($items, 0, $this->listLimit));

            if ($more > 0) {
                $drawn[] = "<span class=\"duo-muted\">+{$more}</span>";
            }

            $html = match (true) {
                $this->isBulleted => '<ul class="duo-cell-list"><li>'.implode('</li><li>', $drawn).'</li></ul>',
                $this->isChip => '<span class="duo-cell-chips">'.implode('', $drawn).'</span>',
                default => implode(e($this->separator), $drawn),
            };
        }

        return $this->addCopy($html, $state, $record);
    }

    private function drawItem(mixed $state, Model $record, string $prefix, string $suffix): string
    {
        $text = $this->write($state, $record);
        $html = match (true) {
            $text instanceof Htmlable => $text->toHtml(),
            $this->isHtml => $text,
            $this->isMarkdown => Str::inlineMarkdown($text, ['html_input' => 'strip', 'allow_unsafe_links' => false]),
            default => e($text),
        };

        $tone = self::checkTone($this->pick($this->tone, 'tone', $state, $record));
        $icon = self::drawIcon($this->pick($this->icon, 'icon', $state, $record));
        $tip = $this->getTip($state, $text);

        if ($this->isChip) {
            return '<span class="duo-chip is-sm'.($tone === null ? '' : " duo-tone-{$tone}").'"'.$tip.">{$icon}{$prefix}{$html}{$suffix}</span>";
        }

        $classes = implode(' ', array_filter([
            $tone === null ? null : "duo-text-{$tone}",
            $this->isStrong ? 'duo-strong' : null,
            $this->isMuted ? 'duo-muted' : null,
            $this->isMono ? 'duo-mono' : null,
            $icon === '' ? null : 'duo-cell-icon',
            $this->lines === null ? null : 'duo-cell-lines',
        ]));
        $style = $this->lines === null ? '' : " style=\"--duo-lines: {$this->lines}\"";
        $html = $icon.$prefix.$html.$suffix;

        return $classes === '' && $tip === '' ? $html : '<span'.($classes === '' ? '' : " class=\"{$classes}\"").$style.$tip.">{$html}</span>";
    }

    /** The whole text if only a part of it is shown, or the date in "2 days ago". */
    private function getTip(mixed $state, string|Htmlable $text): string
    {
        $whole = match (true) {
            $this->formats !== null => null,
            $this->isSince => $this->writeDate($state, 'j M Y, H:i'),
            is_string($text) && ($this->limit !== null || $this->words !== null) && str_ends_with($text, '…') => self::toText($state),
            default => null,
        };

        return $whole === null ? '' : ' data-duo-tip="'.e($whole).'"';
    }

    /**
     * A setting that is the same for all values, or one for each, or what the enum says.
     *
     * @param  Symbol|string|array<array-key, Symbol|string>|Closure|null  $setting
     */
    private function pick(Symbol|string|array|Closure|null $setting, string $method, mixed $state, Model $record): ?string
    {
        if ($setting === null) {
            // Text in a colour of its own is too much, unless someone asks for it.
            return $this->isChip ? self::askEnum($state, $method) : null;
        }

        $found = $setting instanceof Closure ? $this->evaluate($setting, $record, ['state' => $state]) : $setting;

        if (is_array($found)) {
            $key = $state instanceof \BackedEnum ? $state->value : (is_bool($state) ? (int) $state : $state);
            $found = is_int($key) || is_string($key) ? $found[$key] ?? null : null;
        }

        return $found instanceof Symbol ? $found->value : $found;
    }

    private function addCopy(string $html, mixed $state, Model $record): string
    {
        $copies = $this->copies === false ? false : $this->evaluate($this->copies, $record);

        if ($copies === false || $copies === null) {
            return $html;
        }

        $text = is_string($copies) ? $copies : $this->getPlainText($record);

        return '<span class="duo-cell-copy">'.$html.'<button type="button" class="duo-icon-button is-sm" data-duo-copy-text="'.e($text).'" aria-label="'.e(__('duo::tables.copy', ['label' => $this->getLabel()])).'">'.self::drawIcon('content_copy').'</button></span>';
    }
}
