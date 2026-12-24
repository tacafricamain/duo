<?php

declare(strict_types=1);

namespace Duo\Prototypes\Demo;

use Illuminate\Support\ServiceProvider;

/** Settings for looking at the prototypes in a browser. Everything it writes goes to prototypes/storage. */
final class DemoServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $storage = dirname(__DIR__, 2).'/storage';

        foreach (['demo-views', 'demo-sessions'] as $folder) {
            is_dir("{$storage}/{$folder}") || mkdir("{$storage}/{$folder}", recursive: true);
        }

        is_file("{$storage}/demo.key") || file_put_contents("{$storage}/demo.key", 'base64:'.base64_encode(random_bytes(32)));

        config()->set([
            'app.key' => trim((string) file_get_contents("{$storage}/demo.key")),
            'app.debug' => true,
            'cache.default' => 'array',
            'session.driver' => 'file',
            'session.files' => "{$storage}/demo-sessions",
            'view.compiled' => "{$storage}/demo-views",
            'database.default' => 'demo',
            'database.connections.demo' => ['driver' => 'sqlite', 'database' => "{$storage}/demo.sqlite", 'prefix' => ''],
        ]);
        $this->app->instance('env', 'local');
    }

    public function boot(): void
    {
        $file = config('database.connections.demo.database');

        if (! is_file($file)) {
            touch($file);
            Database::create();
        }
    }
}
