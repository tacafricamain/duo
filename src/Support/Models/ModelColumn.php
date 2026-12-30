<?php

declare(strict_types=1);

namespace Duo\Support\Models;

/**
 * One column of the table of a model, in the same words for every database.
 *
 * @internal
 */
final readonly class ModelColumn
{
    /**
     * @param  'yesNo'|'enum'|'related'|'date'|'dateTime'|'time'|'integer'|'decimal'|'longText'|'text'|'other'  $kind  Such as JSON for "other"
     * @param  int|null  $length  How many characters fit in it
     * @param  string|null  $enum  For "enum"
     * @param  string|null  $relationship  For "related": the method of the model
     * @param  string|null  $relatedTitle  For "related": what such a record is called
     * @param  bool  $isSecret  A password, a token, or something that the model hides
     */
    public function __construct(
        public string $name,
        public string $kind,
        public ?int $length,
        public bool $isNullable,
        public ?string $default,
        public bool $isUnique,
        public bool $isSecret,
        public ?string $enum = null,
        public ?string $relationship = null,
        public ?string $relatedTitle = null,
    ) {}

    /** Laravel keeps these itself. */
    public function isDateOfRecord(): bool
    {
        return in_array($this->name, ['created_at', 'updated_at', 'deleted_at'], true);
    }

    public function isPicture(): bool
    {
        return $this->kind === 'text' && preg_match('/(^|_)(avatar|photo|picture|image|logo)$/', $this->name) === 1;
    }

    /** What such a record is called. */
    public function isTitle(): bool
    {
        return in_array($this->name, ModelTable::TITLES, true);
    }
}
