<?php

declare(strict_types=1);

namespace Duo\Tables\Columns;

use Closure;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Storage;
use InvalidArgumentException;

/** A small picture, or several. The value is an address, or a path on one of the app's disks. */
final class ImageColumn extends Column
{
    private ?string $disk = null;

    private bool $isPrivate = false;

    private bool $isRound = false;

    private bool $isStacked = false;

    private int $size = 40;

    private ?int $limit = null;

    private string|Closure|null $fallback = null;

    private string|Closure|null $alt = null;

    /** @param  bool  $private  Makes addresses that work for five minutes, for files that not everyone may see */
    public function disk(string $disk, bool $private = false): static
    {
        $this->disk = $disk;
        $this->isPrivate = $private;

        return $this;
    }

    public function round(bool $isRound = true): static
    {
        $this->isRound = $isRound;

        return $this;
    }

    /** Several pictures partly on top of each other. */
    public function stacked(bool $isStacked = true): static
    {
        $this->isStacked = $isStacked;

        return $this;
    }

    /** @param  int  $size  The height in pixels. The width is the same */
    public function size(int $size): static
    {
        $this->size = $size > 0 ? $size : throw new InvalidArgumentException('Duo: the size of a picture has to be more than 0.');

        return $this;
    }

    /** At most so many pictures, and then "+3". */
    public function limit(?int $pictures = 3): static
    {
        $this->limit = $pictures;

        return $this;
    }

    /** The address of a picture for records without one. */
    public function fallback(string|Closure|null $url): static
    {
        $this->fallback = $url;

        return $this;
    }

    /** What the picture shows, for people who can't see it. Leave it out if the text beside it says the same. */
    public function alt(string|Closure|null $alt): static
    {
        $this->alt = $alt;

        return $this;
    }

    public function getState(Model $record): mixed
    {
        $state = parent::getState($record);

        return self::isEmpty($state) ? $this->evaluate($this->fallback, $record) : $state;
    }

    public function getPlainText(Model $record): string
    {
        return (string) $this->evaluate($this->alt, $record);
    }

    protected function draw(mixed $state, Model $record): string
    {
        $all = $state instanceof Collection ? $state->values()->all() : array_values((array) $state);
        $shown = $this->limit === null ? $all : array_slice($all, 0, $this->limit);
        $alt = e($this->getPlainText($record));
        $class = 'duo-picture'.($this->isRound ? ' is-round' : '');
        $html = '';

        foreach ($shown as $picture) {
            $html .= "<img class=\"{$class}\" src=\"".e($this->getUrl((string) $picture))."\" alt=\"{$alt}\" width=\"{$this->size}\" height=\"{$this->size}\" loading=\"lazy\">";
        }

        $more = count($all) - count($shown);

        return count($all) < 2 ? $html : '<span class="duo-pictures'.($this->isStacked ? ' is-stacked' : '')."\">{$html}".($more > 0 ? "<span class=\"duo-muted\">+{$more}</span>" : '').'</span>';
    }

    private function getUrl(string $picture): string
    {
        // A whole address, or a file of the app itself such as "/images/nobody.svg".
        if (preg_match('#^(https?:/)?/|^data:image/#', $picture) === 1) {
            return $picture;
        }

        $disk = Storage::disk($this->disk ?? 'public');

        return $this->isPrivate ? $disk->temporaryUrl($picture, now()->addMinutes(5)) : $disk->url($picture);
    }
}
