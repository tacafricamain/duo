<?php

declare(strict_types=1);

namespace Duo\Ui\Commands;

use Duo\Support\Icon;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Http;

final class IconCommand extends Command
{
    /** The same version as Duo's own icons, so that they match. */
    private const string SOURCE = 'https://cdn.jsdelivr.net/npm/@material-symbols/svg-400@0.51.0/outlined/';

    protected $signature = 'duo:icon {name* : Names from fonts.google.com/icons, such as "pill" or "pill-fill"}';

    protected $description = 'Add Material Symbols icons to this app';

    public function handle(): int
    {
        $failed = false;

        foreach ((array) $this->argument('name') as $name) {
            // Google's site shows names with spaces.
            $name = str_replace(' ', '_', strtolower(trim((string) $name)));
            $svg = Icon::isName($name) ? Http::timeout(15)->get(self::SOURCE."{$name}.svg") : null;

            if (! $svg?->successful() || Icon::read($svg->body()) === null) {
                $this->components->error("There is no icon called \"{$name}\". Look it up at fonts.google.com/icons.");
                $failed = true;

                continue;
            }

            File::ensureDirectoryExists(dirname(Icon::file($name)));
            File::put(Icon::file($name), trim($svg->body())."\n");
            $this->components->info("Added {$name}.");
        }

        return $failed ? self::FAILURE : self::SUCCESS;
    }
}
