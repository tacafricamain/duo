<?php

declare(strict_types=1);

// Prototype 0.10: the same table in Duo and in Filament, doing the same things.
//
//   composer bench
//
// Requests go through Laravel's HTTP kernel in one process, so the times leave out starting
// PHP and the framework (the same for both). Both run in the same process, turn by turn, so
// a busy moment on the computer hits both. The calls sent are the ones each page's own HTML asks for.

use Composer\InstalledVersions;
use Duo\Benchmark\FilamentClients;
use Duo\Prototypes\Demo\Client;
use Duo\Prototypes\Demo\DefaultClients;
use Duo\Prototypes\Testing\WireClient;
use Illuminate\Support\Facades\DB;

const RECORDS = 5000;
const WARM_UP = 4;
const ROUNDS = 25;

$app = (require __DIR__.'/bootstrap.php')(RECORDS);
$original = Client::query()->findOrFail(1)->getAttributes();

/** @return array<string, array<string, Closure(WireClient): WireClient>> each step continues from the one before */
$steps = [
    'Duo' => [
        'Open the page' => fn (WireClient $c) => $c->open('/'),
        'Sort' => fn (WireClient $c) => $c->send(calls: [['sortBy', ['name']]], island: 'table'),
        'Filter' => fn (WireClient $c) => $c->send(['filters.status' => 'pending'], island: 'table'),
        'Search' => fn (WireClient $c) => $c->send(['search' => 'okoro'], island: 'table'),
        'Open the edit dialog' => fn (WireClient $c) => $c->send(calls: [['openDialog', ['edit', '1', 0]]], island: 'dialogs'),
        'Save the edit dialog' => fn (WireClient $c) => $c->send(['dialogData.0.phone' => (string) random_int(10000, 99999)], [['submitDialog', [0]]], 'dialogs'),
    ],
    'Filament' => [
        'Open the page' => fn (WireClient $c) => $c->open('/filament'),
        'Sort' => fn (WireClient $c) => $c->send(calls: [['sortTable', ['name']]]),
        'Filter' => fn (WireClient $c) => $c->send(['tableFilters.status.value' => 'pending']),
        'Search' => fn (WireClient $c) => $c->send(['tableSearch' => 'okoro']),
        'Open the edit dialog' => fn (WireClient $c) => $c->send(calls: [['mountAction', ['edit', [], ['recordKey' => '1', 'table' => true]]]]),
        'Save the edit dialog' => fn (WireClient $c) => $c->send(['mountedActions.0.data.phone' => (string) random_int(10000, 99999)], [['callMountedAction']]),
    ],
];

// Each request starts clean, as it would in a new PHP process.
$reset = function () use ($app): void {
    $app->forgetScopedInstances();
    $app->make('livewire')->flushState();
    gc_collect_cycles();
};

/** Records drawn, whichever of the two drew them. */
$keys = function (string $html): array {
    preg_match_all('/wire:key="(?:row-|[\w-]+\.table\.records\.)(\d+)"/', $html, $matches);

    return $matches[1];
};

// First: do both really do the same thing? Also counts queries and sizes, which don't vary.
$facts = $shown = [];
$queries = 0;

DB::listen(function ($query) use (&$queries): void {
    // Signing in belongs to the demo, not to the table.
    $queries += str_contains($query->sql, '"users"') ? 0 : 1;
});

foreach ($steps as $side => $list) {
    $client = new WireClient;

    foreach ($list as $step => $send) {
        $reset();
        $phone = Client::query()->whereKey(1)->toBase()->value('phone');
        memory_reset_peak_usage();
        $before = memory_get_usage();
        $queries = 0;
        $send($client);
        $ran = $queries;

        if ($client->status !== 200) {
            throw new RuntimeException("{$side}: \"{$step}\" answered {$client->status}.", previous: $client->exception);
        }

        $html = $client->html.implode('', array_filter($client->effects['partials'] ?? [], is_string(...)));
        $facts[$side][$step] = [
            'queries' => $ran,
            'kb' => $client->bytes / 1024,
            'gzip' => strlen((string) gzencode($client->body, 6)) / 1024,
            'mb' => (memory_get_peak_usage() - $before) / 1048576,
        ];
        $shown[$side][$step] = $keys($html);

        // The form itself has to be in the reply, for all five fields.
        if ($step === 'Open the edit dialog' && preg_match_all('/<(?:input|select)\b[^>]*wire:model/', $html) !== 5) {
            throw new RuntimeException("{$side}: the edit dialog was not drawn.");
        }

        if ($step === 'Save the edit dialog' && Client::query()->whereKey(1)->toBase()->value('phone') === $phone) {
            throw new RuntimeException("{$side}: the edit dialog did not save.");
        }
    }
}

foreach (['Open the page', 'Sort', 'Filter', 'Search', 'Save the edit dialog'] as $step) {
    if (count($shown['Duo'][$step]) !== 50 || $shown['Duo'][$step] !== $shown['Filament'][$step]) {
        throw new RuntimeException("The two tables show different records after \"{$step}\": ".count($shown['Duo'][$step]).' and '.count($shown['Filament'][$step]).'.');
    }
}

// Then: time it.
$times = [];

for ($round = -WARM_UP; $round < ROUNDS; $round++) {
    foreach ($round % 2 === 0 ? ['Duo', 'Filament'] : ['Filament', 'Duo'] as $side) {
        $client = new WireClient;

        foreach ($steps[$side] as $step => $send) {
            $reset();
            $start = hrtime(true);
            $send($client);
            $elapsed = (hrtime(true) - $start) / 1e6;

            if ($client->status !== 200) {
                throw new RuntimeException("{$side}: \"{$step}\" answered {$client->status}.", previous: $client->exception);
            }

            if ($round >= 0) {
                $times[$side][$step][] = $elapsed;
            }
        }
    }
}

// Last: does the work grow with the number of rows the way it should?
$growth = [];

foreach (['Duo' => ['/', DefaultClients::class], 'Filament' => ['/filament', FilamentClients::class]] as $side => [$uri, $class]) {
    foreach ([10, 100] as $rows) {
        $class::$perPage = $rows;
        $samples = [];

        for ($i = 0; $i < 12; $i++) {
            $reset();
            $start = hrtime(true);
            (new WireClient)->open($uri);
            $samples[] = (hrtime(true) - $start) / 1e6;
        }

        $reset();
        $queries = 0;
        (new WireClient)->open($uri);

        sort($samples);
        $growth[$side][$rows] = [$queries, $samples[6]];
    }

    $class::$perPage = 50;
}

DB::table('clients')->where('id', 1)->update($original);

$at = function (array $values, float $share): float {
    sort($values);

    return $values[(int) round($share * (count($values) - 1))];
};

printf(
    "PHP %s, Laravel %s, Livewire %s, Filament %s. %s records, 50 rows, 10 columns, %d rounds.\n\n",
    PHP_VERSION, $app->version(), InstalledVersions::getPrettyVersion('livewire/livewire'), InstalledVersions::getPrettyVersion('filament/tables'), number_format(RECORDS), ROUNDS,
);
echo "| Step | Duo, typical | Duo, slow (p90) | Filament, typical | Filament, slow (p90) | Duo size (zipped) | Filament size (zipped) | Queries, Duo / Filament | Memory, Duo / Filament |\n";
echo "| --- | --- | --- | --- | --- | --- | --- | --- | --- |\n";

foreach (array_keys($steps['Duo']) as $step) {
    [$d, $f] = [$facts['Duo'][$step], $facts['Filament'][$step]];
    printf(
        "| %s | %.0f ms | %.0f ms | %.0f ms | %.0f ms | %.0f KB (%.1f) | %.0f KB (%.1f) | %d / %d | %.1f / %.1f MB |\n",
        $step, $at($times['Duo'][$step], 0.5), $at($times['Duo'][$step], 0.9), $at($times['Filament'][$step], 0.5), $at($times['Filament'][$step], 0.9),
        $d['kb'], $d['gzip'], $f['kb'], $f['gzip'], $d['queries'], $f['queries'], $d['mb'], $f['mb'],
    );
}

echo "\n| Opening the page with | Duo | Filament |\n| --- | --- | --- |\n";

foreach ([10, 100] as $rows) {
    printf("| %d rows | %d queries, %.0f ms | %d queries, %.0f ms |\n", $rows, ...$growth['Duo'][$rows], ...$growth['Filament'][$rows]);
}
