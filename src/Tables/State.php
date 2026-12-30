<?php

declare(strict_types=1);

namespace Duo\Tables;

/**
 * What someone chose in one table: the search, the filters, the page and so on. It is a public array of the Livewire
 * component, so the browser can put anything in it. Everything here is therefore checked when it is read.
 */
final class State
{
    public const string PROPERTY = 'duoTables';

    private const int LONGEST_SEARCH = 200;

    /** One by one. "All" can be more. */
    private const int MOST_SELECTED = 10_000;

    /** What it starts with. Anything else in the array was made up by the browser. */
    private const array NOTHING = [
        'search' => '',
        'finds' => [],
        'sort' => '',
        'filters' => [],
        'drafts' => [],
        'group' => '',
        'tab' => '',
        'page' => 1,
        'perPage' => null,
        'shown' => [],
        'order' => [],
        'reorders' => false,
        'ready' => true,
    ];

    /** @var array<string, true> What the browser changed in this request */
    private array $touched = [];

    public function __construct(private object $livewire, private readonly string $table) {}

    /** For wire:model. */
    public function pathOf(string $name): string
    {
        return self::PROPERTY.".{$this->table}.{$name}";
    }

    public function get(string $name): mixed
    {
        return data_get($this->livewire, $this->pathOf($name)) ?? self::NOTHING[$name] ?? null;
    }

    public function set(string $name, mixed $value): void
    {
        data_set($this->livewire, $this->pathOf($name), $value);
    }

    /**
     * So that all keys are there for the browser to change.
     *
     * @param  array<string, mixed>  $values  Where it differs from nothing
     */
    public function start(array $values): void
    {
        data_set($this->livewire, self::PROPERTY.".{$this->table}", array_intersect_key([...self::NOTHING, ...$values], self::NOTHING));
    }

    /** @return array<string, mixed> */
    public function all(): array
    {
        return (array) data_get($this->livewire, self::PROPERTY.".{$this->table}");
    }

    /** The browser only sends what is selected with the request that needs it. */
    public function forgetSelected(): void
    {
        data_forget($this->livewire, $this->pathOf('selected'));
    }

    // --- Changes

    /** @return bool Whether the path is about this table */
    public function touch(string $path): bool
    {
        $start = self::PROPERTY.".{$this->table}.";

        if (! str_starts_with($path, $start)) {
            return false;
        }

        $this->touched[explode('.', substr($path, strlen($start)))[0]] = true;

        return true;
    }

    /** @return list<string> */
    public function getTouched(): array
    {
        return array_keys($this->touched);
    }

    // --- Reading

    public function getSearch(): string
    {
        return self::text($this->get('search'));
    }

    /** @return array<string, string> What someone typed in the search field of one column, by the name of the column */
    public function getFinds(): array
    {
        $finds = $this->get('finds');

        return is_array($finds) ? array_filter(array_map(self::text(...), $finds), fn (string $text): bool => $text !== '') : [];
    }

    /** @return array{string, 'asc'|'desc'}|null */
    public function getSort(): ?array
    {
        return self::order($this->get('sort'));
    }

    /** @return array{string, 'asc'|'desc'}|null */
    public function getGroup(): ?array
    {
        return self::order($this->get('group'));
    }

    public function getTab(): string
    {
        return self::text($this->get('tab'));
    }

    /** @return int<1, max> */
    public function getPage(): int
    {
        $page = $this->get('page');

        // Higher ones make the database count past the biggest number it knows.
        return is_numeric($page) ? min(10_000_000, max(1, (int) $page)) : 1;
    }

    public function getCursor(): ?string
    {
        $page = $this->get('page');

        return is_string($page) && ! is_numeric($page) && $page !== '' ? $page : null;
    }

    /** @return int|'all'|null */
    public function getPerPage(): int|string|null
    {
        $perPage = $this->get('perPage');

        return $perPage === 'all' ? 'all' : (is_numeric($perPage) ? (int) $perPage : null);
    }

    /** @return array{all: bool, keys: list<string>} With "all", the keys are the exceptions */
    public function getSelected(): array
    {
        $selected = $this->get('selected');
        $keys = is_array($selected) && is_array($selected['keys'] ?? null) ? array_filter($selected['keys'], fn (mixed $key): bool => is_string($key) || is_int($key)) : [];

        return [
            'all' => is_array($selected) && ($selected['all'] ?? false) === true,
            'keys' => array_slice(array_values(array_unique(array_map(strval(...), $keys))), 0, self::MOST_SELECTED),
        ];
    }

    /** @return list<string> Of the columns that can be hidden, those that aren't */
    public function getShown(): array
    {
        return self::names((array) $this->get('shown'));
    }

    /** @return list<string> */
    public function getOrder(): array
    {
        return self::names((array) $this->get('order'));
    }

    public function isReordering(): bool
    {
        return in_array($this->get('reorders'), [1, true], true);
    }

    public function isReady(): bool
    {
        return $this->get('ready') !== false;
    }

    /**
     * "-name" is the name, from high to low.
     *
     * @return array{string, 'asc'|'desc'}|null
     */
    private static function order(mixed $value): ?array
    {
        return is_string($value) && $value !== '' ? [ltrim($value, '-'), str_starts_with($value, '-') ? 'desc' : 'asc'] : null;
    }

    private static function text(mixed $value): string
    {
        return is_scalar($value) ? mb_substr(trim((string) $value), 0, self::LONGEST_SEARCH) : '';
    }

    /**
     * @param  array<array-key, mixed>  $names
     * @return list<string>
     */
    private static function names(array $names): array
    {
        return array_values(array_slice(array_filter($names, is_string(...)), 0, 200));
    }
}
