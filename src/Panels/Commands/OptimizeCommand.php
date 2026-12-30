<?php

declare(strict_types=1);

namespace Duo\Panels\Commands;

use Duo\Panels\Discovery\Manifest;
use Duo\Panels\Panel;
use Illuminate\Console\Command;

final class OptimizeCommand extends Command
{
    protected $signature = 'duo:optimize';

    protected $description = 'Save the list of resources, pages and widgets, so that a live site doesn\'t search for them';

    public function handle(Manifest $manifest): int
    {
        $manifest->save(Panel::all());
        $this->components->info('Duo\'s resources, pages and widgets are saved.');

        return self::SUCCESS;
    }
}
