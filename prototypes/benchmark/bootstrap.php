<?php

declare(strict_types=1);

// Boots one Laravel app holding both tables, on the same SQLite file, set up like production.

use BladeUI\Heroicons\BladeHeroiconsServiceProvider;
use BladeUI\Icons\BladeIconsServiceProvider;
use Duo\Benchmark\BenchmarkServiceProvider;
use Duo\DuoServiceProvider;
use Duo\Prototypes\Demo\Database;
use Duo\Prototypes\PrototypeServiceProvider;
use Filament\Actions\ActionsServiceProvider;
use Filament\Forms\FormsServiceProvider;
use Filament\Infolists\InfolistsServiceProvider;
use Filament\Notifications\NotificationsServiceProvider;
use Filament\QueryBuilder\QueryBuilderServiceProvider;
use Filament\Schemas\SchemasServiceProvider;
use Filament\Support\SupportServiceProvider;
use Filament\Tables\TablesServiceProvider;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Kirschbaum\PowerJoins\PowerJoinsServiceProvider;
use Livewire\LivewireServiceProvider;
use Orchestra\Testbench\Foundation\Application;
use RyanChandler\BladeCaptureDirective\BladeCaptureDirectiveServiceProvider;

require __DIR__.'/vendor/autoload.php';

// PHP doesn't cache files that are newer than its own start, so the views below would be compiled for every request.
ini_set('opcache.file_update_protection', '0');

return function (int $clients, ?string $database = null): Illuminate\Foundation\Application {
    $storage = dirname(__DIR__).'/storage';
    is_dir("{$storage}/views") || mkdir("{$storage}/views", recursive: true);
    BenchmarkServiceProvider::$database = $database ?? "{$storage}/bench-{$clients}.sqlite";
    $isNew = ! is_file(BenchmarkServiceProvider::$database);

    if ($isNew && $database === null) {
        touch(BenchmarkServiceProvider::$database);
    }

    $app = Application::create(options: ['extra' => ['dont-discover' => ['*'], 'providers' => [
        BenchmarkServiceProvider::class,
        // In the order Laravel discovers them: alphabetical by package. Filament has to come before
        // Livewire, or its partial redraws are silently off and its dialogs never arrive.
        BladeHeroiconsServiceProvider::class,
        BladeIconsServiceProvider::class,
        ActionsServiceProvider::class,
        FormsServiceProvider::class,
        InfolistsServiceProvider::class,
        NotificationsServiceProvider::class,
        QueryBuilderServiceProvider::class,
        SchemasServiceProvider::class,
        SupportServiceProvider::class,
        TablesServiceProvider::class,
        PowerJoinsServiceProvider::class,
        LivewireServiceProvider::class,
        BladeCaptureDirectiveServiceProvider::class,
        DuoServiceProvider::class,
        PrototypeServiceProvider::class,
    ]]]);

    // Written once and reused. The benchmark undoes its own saves.
    if ($isNew) {
        DB::transaction(fn () => Database::create($clients));
    }

    Artisan::call('view:clear');

    return $app;
};
