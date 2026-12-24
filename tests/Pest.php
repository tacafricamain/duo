<?php

declare(strict_types=1);

use Duo\Prototypes\Demo\Database;
use Duo\Tests\Prototypes\TestCase as PrototypeTestCase;
use Duo\Tests\TestCase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

pest()->extend(TestCase::class)->in('Feature');
pest()->extend(PrototypeTestCase::class)->in('Prototypes');

pest()->beforeEach(function (): void {
    // SQLite in memory by default. CI points DB_CONNECTION at real servers, whose tables have to go
    // first. The name check is there so that a wrong setting can't empty someone's own database.
    if (DB::getDatabaseName() !== ':memory:') {
        str_contains(DB::getDatabaseName(), 'test') || throw new LogicException('Tests only run on a database with "test" in its name.');
        Schema::dropAllTables();
    }

    Database::create(clients: 120);
})->in('Prototypes/Database');
