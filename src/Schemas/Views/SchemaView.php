<?php

declare(strict_types=1);

namespace Duo\Schemas\Views;

use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Support\HtmlString;
use OutOfBoundsException;

/**
 * A form as a screen may see it: read-only, and without the fields that this user may not see.
 *
 *     {{ $form }}                          everything, with Duo's own look
 *     {{ $form->field('name') }}           one field, with its label and error
 *     $form->field('name')->label          to write your own HTML
 */
final class SchemaView implements Htmlable
{
    /** @var array<string, FieldView>|null */
    private ?array $fields = null;

    /**
     * @param  string  $path  Where its values are, for wire:model
     * @param  bool  $canSubmit  Whether there is anything to save
     * @param  bool  $hasWizard  A wizard has a button to save of its own
     */
    public function __construct(
        public readonly string $name,
        public readonly string $id,
        public readonly string $path,
        public readonly string $operation,
        public readonly bool $canSubmit,
        public readonly bool $hasWizard,
        public readonly bool $warnsAboutUnsavedChanges,
        private readonly ComponentView $root,
    ) {}

    /** @return list<ComponentView> The outermost components */
    public function components(): array
    {
        return $this->root->children;
    }

    /** @return array<string, FieldView> Every field this user may see, by name */
    public function fields(): array
    {
        return $this->fields ??= self::find($this->root);
    }

    public function field(string $name): FieldView
    {
        return $this->fields()[$name] ?? throw new OutOfBoundsException("Duo: there is no field \"{$name}\" here, or this user may not see it. Ask has('{$name}') first if that can happen.");
    }

    public function has(string $name): bool
    {
        return isset($this->fields()[$name]);
    }

    /** @return array<string, string> The first error of each field that has one, by name */
    public function errors(): array
    {
        return array_filter(array_map(fn (FieldView $field): ?string => $field->error, $this->fields()), fn (?string $error): bool => $error !== null);
    }

    public function toHtml(): string
    {
        return $this->root->toHtml();
    }

    public function __toString(): string
    {
        return $this->toHtml();
    }

    /** What is left after you have drawn some fields yourself: `{{ $form->except('name', 'photo') }}`. */
    public function except(string ...$names): HtmlString
    {
        $fields = array_diff_key($this->fields(), array_flip($names));

        return new HtmlString(implode('', array_map(fn (FieldView $field): string => $field->toHtml(), $fields)));
    }

    /**
     * Different whenever anything in it would look different.
     *
     * @internal
     */
    public function fingerprint(): string
    {
        $all = function (ComponentView $component) use (&$all): string {
            return $component->fingerprint().implode('', array_map($all, $component->children));
        };

        return hash('xxh32', $all($this->root));
    }

    /** @internal */
    public function getRoot(): ComponentView
    {
        return $this->root;
    }

    /** @return array<string, FieldView> */
    private static function find(ComponentView $component): array
    {
        $found = [];

        foreach ($component->children as $child) {
            $found += $child instanceof FieldView ? [$child->name => $child] : [];
            $found += self::find($child);
        }

        return $found;
    }
}
