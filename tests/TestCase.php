<?php

declare(strict_types=1);

namespace Duo\Tests;

use Orchestra\Testbench\Concerns\WithWorkbench;
use Orchestra\Testbench\TestCase as Testbench;

/** Boots the demo app described in testbench.yaml. */
abstract class TestCase extends Testbench
{
    use WithWorkbench;
}
