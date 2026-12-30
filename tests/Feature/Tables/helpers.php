<?php

declare(strict_types=1);

use Duo\Tables\Table;
use Duo\Tables\WithTables;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;
use Livewire\Component;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;
use Workbench\App\Models\Client;
use Workbench\App\Models\Doctor;

require_once __DIR__.'/../Actions/helpers.php';

/** A Livewire component with a table, which a test describes. */
class TablePage extends Component
{
    use WithTables;

    public string $title = 'Page';

    public ?int $doctor = null;

    /** @var Closure(Table, TablePage): Table */
    public static Closure $describe;

    public static string $blade = '';

    protected function table(Table $table): Table
    {
        return (self::$describe)($table, $this);
    }

    public function render(): string
    {
        return self::$blade !== '' ? self::$blade : '<div><h1>{{ $title }}</h1>{{ $this->table }}</div>';
    }

    public function own(): void
    {
        $this->title = 'Own method';
    }
}

/**
 * @param  Closure(Table, TablePage): Table  $table
 * @param  array<string, mixed>  $query  What is in the address
 */
function table(Closure $table, array $query = [], string $blade = ''): Testable
{
    TablePage::$describe = $table;
    TablePage::$blade = $blade;

    return Livewire::withQueryParams($query)->test(TablePage::class);
}

/** @return list<string> The text of a column, from the top down. By its place, or the main one */
function column(Testable $page, ?int $index = null): array
{
    return array_map(fn (array $row): string => $index === null ? $row['main'] : $row['cells'][$index] ?? '', rows($page));
}

/** @return list<array{key: string, main: string, cells: list<string>}> What the browser got last */
function rows(Testable $page): array
{
    $document = new DOMDocument;
    @$document->loadHTML('<?xml encoding="utf-8">'.html($page));
    $path = new DOMXPath($document);
    $rows = [];

    foreach ($path->query('//tr[@data-duo-key]') ?: [] as $row) {
        $text = fn (?DOMNode $node): string => $node === null ? '' : Str::squish($node->textContent);
        $cells = [];

        foreach ($path->query('./td[not(contains(@class, "duo-cell-start")) and not(contains(@class, "duo-cell-end")) and not(contains(@class, "duo-cell-more"))]|./th', $row) ?: [] as $cell) {
            $cells[] = $text($cell);
        }

        $rows[] = ['key' => $row instanceof DOMElement ? $row->getAttribute('data-duo-key') : '', 'main' => $text($path->query('./th', $row)?->item(0)), 'cells' => $cells];
    }

    return $rows;
}

/** The same, with quotes as the browser reads them. */
function shown(Testable $page): string
{
    return html_entity_decode(html($page), ENT_QUOTES);
}

/** Changes something as the browser does. */
function choose(Testable $page, string $what, mixed $value): Testable
{
    return $page->update(calls: [['method' => '$commit', 'params' => [], 'path' => '']], updates: ["duoTables.table.{$what}" => $value]);
}

/**
 * The key of a record, by its place in the table: 1 is the first. Only SQLite starts at 1 again in every test.
 *
 * @param  class-string<Model>  $model
 */
function keyOf(int $place, string $model = Client::class): string
{
    return (string) ($model::query()->withoutGlobalScopes()->orderBy('id')->skip($place - 1)->value('id') ?? 999_999);
}

/**
 * What a sorted list is: records without a value come first, but on PostgreSQL last. The other way round for descending.
 *
 * @param  list<string>  $empty
 * @param  list<string>  $others
 * @return list<string>
 */
function inOrder(array $empty, array $others, bool $isDescending = false): array
{
    return (Client::resolveConnection()->getDriverName() === 'pgsql') === $isDescending ? [...$empty, ...$others] : [...$others, ...$empty];
}

function doctor(string $name, string $field = 'Family medicine'): Doctor
{
    return tap((new Doctor)->forceFill(['name' => $name, 'field' => $field]))->save();
}

/** Counts what a closure asks the database. */
function queries(Closure $run): int
{
    $count = 0;
    Client::resolveConnection()->listen(function () use (&$count): void {
        $count++;
    });
    $run();
    // Nobody can stop listening, so only what happened until now counts.
    $found = $count;

    return $found;
}

/** Selects the first, third and so on, and presses a button for all of them, as the browser does: both in one request. */
function pressFor(Testable $page, string $name, array|string $places, array $except = []): Testable
{
    preg_match('/<button[^>]*wire:key="action-'.$name.'"[^>]*>/', $page->html(), $button) || throw new LogicException("There is no button \"{$name}\".");
    preg_match('/callDuoAction\(([^"]*)\)"/', $button[0], $found);
    $selected = $places === 'all' ? ['all' => true, 'keys' => array_map(keyOf(...), $except)] : ['all' => false, 'keys' => array_map(keyOf(...), $places)];

    return $page->update(
        calls: [['method' => 'callDuoAction', 'params' => array_map(fn (string $value): string => trim($value, "' "), explode(',', html_entity_decode($found[1], ENT_QUOTES))), 'path' => '']],
        updates: ['duoTables.table.selected' => $selected],
    );
}
