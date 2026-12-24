<?php

declare(strict_types=1);

namespace Duo\Tests;

use Illuminate\Foundation\Application;
use Orchestra\Testbench\Concerns\WithWorkbench;
use Orchestra\Testbench\TestCase as Testbench;

/** Boots the demo app described in testbench.yaml. */
abstract class TestCase extends Testbench
{
    use WithWorkbench;

    /** @param  Application  $app */
    protected function defineEnvironment($app): void
    {
        // Has empty files where the compiled assets would be.
        $app->usePublicPath(__DIR__.'/Fixtures/public');
    }
}
