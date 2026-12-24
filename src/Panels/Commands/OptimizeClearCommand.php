<?php

declare(strict_types=1);

namespace Duo\Panels\Commands;

use Duo\Panels\Discovery\Manifest;
use Illuminate\Console\Command;

final class OptimizeClearCommand extends Command
{
    protected $signature = 'duo:optimize-clear';

    protected $description = 'Remove the saved list of pages and widgets';

    public function handle(Manifest $manifest): int
    {
        $manifest->clear();
        $this->components->info('Duo searches for pages and widgets again.');

        return self::SUCCESS;
    }
}
