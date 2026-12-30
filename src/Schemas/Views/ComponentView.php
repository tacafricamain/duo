<?php

declare(strict_types=1);

namespace Duo\Schemas\Views;

use BackedEnum;
use Duo\Schemas\Schema;
use Duo\Ui\Columns;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Support\HtmlString;
use Illuminate\View\ComponentAttributeBag;
use OutOfBoundsException;

/**
 * One component, as a screen may see it: read-only, and without anything that this user may not know.
 *
 * Print it to get Duo's own look, `{{ $form->field('name') }}`, or read its properties and write your own HTML.
 */
class ComponentView implements Htmlable
{
    /** @var list<ComponentView> What is inside, without what is hidden from this user */
    public readonly array $children;

    /**
     * @param  string  $type  Such as "section" or "text-input"
     * @param  array<string, mixed>  $props  The settings of this kind of component
     * @param  array<string, ComponentView|null>  $slots
     * @param  array{span: int|string|array<string, int|string>|null, start: int|array<string, int>|null, isWide: bool, grows: bool}  $place
     * @param  array<string, list<array{string, string, string|list<string>|null}>>  $conditions
     * @param  bool  $isHidden  Hidden for now by something like visibleWhen(). The browser may show it later
     * @param  bool  $isDisabledForNow  The same for disabledWhen()
     */
    public function __construct(
        public readonly string $type,
        public readonly string $token,
        public readonly string $id,
        private readonly string $view,
        public readonly array $props,
        private readonly array $slots,
        private readonly array $place,
        private readonly array $conditions,
        public readonly bool $isHidden,
        private readonly bool $isDisabledForNow,
        private readonly ComponentAttributeBag $extra,
        private readonly Schema $schema,
    ) {
        $this->children = array_values(array_filter($slots));
    }

    /** One of the settings, such as $field->get('prefix'). */
    public function get(string $name): mixed
    {
        return array_key_exists($name, $this->props) ? $this->props[$name] : throw new OutOfBoundsException("Duo: a {$this->type} has no \"{$name}\". It has: ".implode(', ', array_keys($this->props)).'.');
    }

    /** What is inside, drawn. */
    public function inside(): HtmlString
    {
        $html = '';

        foreach ($this->slots as $token => $child) {
            // PHP makes a number of a key with only digits, and some tokens have no letters.
            $html .= $child?->toHtml() ?? $this->schema->getDrawing()->wrap((string) $token, '');
        }

        return new HtmlString($html);
    }

    public function toHtml(): string
    {
        return $this->schema->getDrawing()->wrap($this->token, $this->draw());
    }

    /** Without the marks around it. */
    public function draw(): string
    {
        /** @var view-string $name */
        $name = $this->view;
        $html = view($name, $this->variables())->render();
        $around = $this->around();

        if ($around->isEmpty()) {
            return $html;
        }

        // A disabled fieldset disables everything in it, and that is all it is for.
        return isset($this->conditions['disabled']) ? "<fieldset role=\"none\" {$around}>{$html}</fieldset>" : "<div {$around}>{$html}</div>";
    }

    /** @return array<string, mixed> What resources/ts/forms/conditions.ts needs */
    protected function getBrowserRules(): array
    {
        return $this->conditions;
    }

    /** @return array<string, mixed> */
    protected function variables(): array
    {
        return [...$this->props, 'part' => $this, 'inside' => $this->inside(...)];
    }

    /** The element around it, which is only there if it has something to do. */
    private function around(): ComponentAttributeBag
    {
        $around = $this->extra->merge(array_filter([
            'data-duo-when' => $this->conditions === [] ? null : (string) json_encode($this->getBrowserRules()),
            'hidden' => $this->isHidden,
            'disabled' => $this->isDisabledForNow,
        ]));

        ['span' => $span, 'start' => $start, 'isWide' => $isWide, 'grows' => $grows] = $this->place;

        if ($around->isEmpty() && $span === null && $start === null && ! $grows) {
            return $around;
        }

        return $around->merge(Columns::place($span ?? ($isWide && $start === null ? 'full' : 1), $start)->getAttributes(), false)->class(['duo-place', 'is-growing' => $grows]);
    }

    // --- Finding out what changed

    /** @return array<string, ComponentView|null> By token. Null for what is hidden from this user */
    public function getSlots(): array
    {
        return $this->slots;
    }

    /** Different whenever this component, without what is inside it, would look different. */
    public function fingerprint(): string
    {
        return hash('xxh32', (string) json_encode(self::plain([
            $this->view, $this->props, array_keys($this->slots), $this->place, $this->getBrowserRules(), $this->isHidden, $this->isDisabledForNow, $this->extra->getAttributes(), ...$this->look(),
        ]), JSON_INVALID_UTF8_SUBSTITUTE | JSON_PARTIAL_OUTPUT_ON_ERROR));
    }

    /** @return array<array-key, mixed> More that decides what it looks like */
    protected function look(): array
    {
        return [];
    }

    private static function plain(mixed $value): mixed
    {
        return match (true) {
            is_array($value) => array_map(self::plain(...), $value),
            $value instanceof Htmlable => $value->toHtml(),
            $value instanceof BackedEnum => $value->value,
            default => $value,
        };
    }
}
