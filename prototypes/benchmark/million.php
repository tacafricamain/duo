<?php

declare(strict_types=1);

// Goes through a million records with Duo's table, page by page.
//
//   composer bench:million              prints what it measured
//   composer bench:million -- --check   also fails if it is over the budget, as on GitHub
//
// The database is in memory (about 300 MB), so that nothing is left on the disk.

use Duo\Benchmark\DuoClients;
use Duo\Prototypes\Demo\Client;
use Duo\Prototypes\Testing\WireClient;
use Duo\Tables\PageMode;
use Illuminate\Pagination\Cursor;
use Illuminate\Support\Facades\DB;

const MILLION = 1_000_000;

ini_set('memory_limit', '1G');
$app = (require __DIR__.'/bootstrap.php')(100, ':memory:');

// Copies the hundred that are there until there are a million.
DB::statement(<<<'SQL'
    insert into clients (clinic_id, doctor_id, name, phone, email, city, status, visits, balance, last_visit, created_at, updated_at)
    with recursive copies(copy) as (select 1 union all select copy + 1 from copies where copy < 9999)
    select clinic_id, doctor_id, name || ' ' || copy, phone, email, city, status, visits, balance, last_visit, created_at, updated_at
    from copies cross join (select * from clients where clinic_id = 1)
    SQL);

/** @return array{float, list<string>, int} How long it takes, the records it shows, and how many of the bytes are sent */
$measure = function (PageMode $mode, array $updates) use ($app): array {
    DuoClients::$pages = $mode;
    $times = [];

    for ($round = 0; $round < 7; $round++) {
        $app->forgetScopedInstances();
        $app->make('livewire')->flushState();
        $client = (new WireClient)->open('/duo');
        $app->forgetScopedInstances();
        $app->make('livewire')->flushState();
        $start = hrtime(true);
        $client->send($updates);
        $times[] = (hrtime(true) - $start) / 1e6;

        if ($client->status !== 200) {
            throw new RuntimeException("The table answered {$client->status}.", previous: $client->exception);
        }
    }

    sort($times);

    return [$times[3], $client->rows(), $client->bytes];
};

$mine = Client::query()->where('clinic_id', 1);
$near = (clone $mine)->orderBy('name')->orderBy('id')->offset(990_000)->first() ?? throw new RuntimeException('There are no million records.');
$cursor = (new Cursor(['clients.name' => $near->name, 'clients.id' => $near->getKey()]))->encode();
$after = (clone $mine)->orderBy('name')->orderBy('id')->offset(990_001)->limit(50)->pluck('id')->map(strval(...))->all();

$steps = [
    'Numbered, first page' => [PageMode::Numbered, ['duoTables.table.sort' => 'name'], null],
    'Numbered, last page' => [PageMode::Numbered, ['duoTables.table.sort' => 'name', 'duoTables.table.page' => (string) (MILLION / 50)], null],
    'Simple, first page' => [PageMode::Simple, ['duoTables.table.sort' => 'name'], null],
    'Cursor, first page' => [PageMode::Cursor, ['duoTables.table.sort' => 'name'], null],
    'Cursor, page 19,800' => [PageMode::Cursor, ['duoTables.table.sort' => 'name', 'duoTables.table.page' => $cursor], $after],
];
$found = [];

printf("%s records, 50 rows, 10 columns.\n\n| Page | Time | Size |\n| --- | --- | --- |\n", number_format($mine->count()));

foreach ($steps as $step => [$mode, $updates, $expected]) {
    [$found[$step], $rows, $bytes] = $measure($mode, $updates);

    if (count($rows) !== 50 || ($expected !== null && $rows !== $expected)) {
        throw new RuntimeException("\"{$step}\" shows the wrong records.");
    }

    printf("| %s | %.0f ms | %.0f KB |\n", $step, $found[$step], $bytes / 1024);
}

if (in_array('--check', $argv, true) && $found['Cursor, page 19,800'] > 2 * $found['Cursor, first page']) {
    fwrite(STDERR, "\nA page at the end takes much longer than the first one.\n");
    exit(1);
}
