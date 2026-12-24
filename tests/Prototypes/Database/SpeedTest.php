<?php

declare(strict_types=1);

use Duo\Prototypes\Demo\Client;
use Duo\Prototypes\Tables\Column;
use Duo\Prototypes\Tables\Table;
use Duo\Prototypes\Tables\TableState;
use Duo\Prototypes\Testing\WireClient;
use Illuminate\Support\Facades\DB;

// Prototype 0.10: the rules that keep tables fast. Timings are in prototypes/benchmark.

/** @return list<string> */
function queriesDuring(Closure $callback): array
{
    DB::flushQueryLog();
    DB::enableQueryLog();
    $callback();
    DB::disableQueryLog();

    return array_column(DB::getQueryLog(), 'query');
}

it('runs the same number of queries for 10 rows as for 100', function () {
    $count = fn (int $rows) => count(queriesDuring(fn () => Table::make('Clients', fn () => Client::query())
        ->columns([Column::make('name'), Column::make('doctor.name')])->perPage($rows)->view(new TableState)));

    expect($count(10))->toBe(3)->and($count(100))->toBe(3);
});

it('does not touch the table when a dialog opens or closes', function () {
    $client = (new WireClient)->open('/');
    $lists = fn (array $queries) => array_filter($queries, fn ($sql) => str_contains($sql, 'count(*)') || str_contains($sql, 'limit 50'));

    $open = queriesDuring(fn () => $client->send(calls: [['openDialog', ['edit', '1', 0]]], island: 'dialogs'));
    expect($lists($open))->toBe([])->and($client->rows())->toBe([])->and($client->html)->toContain('<dialog');

    $close = queriesDuring(fn () => $client->send(calls: [['closeDialog', [0]]], island: 'dialogs'));
    expect($lists($close))->toBe([])->and($client->rows())->toBe([])->and($client->html)->not->toContain('<dialog');
});

it('draws only the table when searching', function () {
    $client = (new WireClient)->open('/')->send(['search' => 'okoro'], island: 'table');

    expect($client->rows())->toHaveCount(10)
        ->and($client->effects)->not->toHaveKey('html')
        ->and($client->html)->not->toContain('duo-search')->not->toContain('<h1');
});

it('keeps records out of the component state', function () {
    $client = (new WireClient)->open('/');

    expect($client->html)->toContain('client1@example.test');

    preg_match('/wire:snapshot="([^"]+)"/', $client->html, $match);
    expect(html_entity_decode($match[1]))->not->toContain('example.test');
});
