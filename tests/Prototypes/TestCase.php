<?php

declare(strict_types=1);

namespace Duo\Tests\Prototypes;

use Duo\Prototypes\PrototypeServiceProvider;
use Livewire\LivewireServiceProvider;
use Orchestra\Testbench\TestCase as Testbench;

abstract class TestCase extends Testbench
{
    protected function getPackageProviders($app): array
    {
        return [LivewireServiceProvider::class, PrototypeServiceProvider::class];
    }
}
