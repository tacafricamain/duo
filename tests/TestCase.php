<?php

declare(strict_types=1);

namespace Duo\Tests;

use Illuminate\Foundation\Application;
use LogicException;
use Orchestra\Testbench\Concerns\WithWorkbench;
use Orchestra\Testbench\TestCase as Testbench;
use Workbench\App\Models\User;

/** Boots the demo app described in testbench.yaml. */
abstract class TestCase extends Testbench
{
    use WithWorkbench;

    /** @param  Application  $app */
    protected function defineEnvironment($app): void
    {
        // Has empty files where the compiled assets would be.
        $app->usePublicPath(__DIR__.'/Fixtures/public');

        // The panel tests start with empty tables, so a wrong setting could empty someone's own database.
        $config = $app->make('config');
        $database = (string) $config->get('database.connections.'.$config->get('database.default').'.database');
        $database === ':memory:' || str_contains($database, 'test') || throw new LogicException('Tests only run on a database with "test" in its name.');

        // Everything stays in memory, and nothing is shared between tests. The demo app leaves an .env file behind
        // with debugging on, so that is set here too. Otherwise tests could pass here and fail in a clean copy.
        $config->set([
            'app.debug' => false,
            'cache.default' => 'array',
            'session.driver' => 'array',
            'mail.default' => 'array',
            'auth.providers.users.model' => User::class,
        ]);
    }
}
