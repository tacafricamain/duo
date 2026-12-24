<?php

declare(strict_types=1);

namespace Duo\Panels\Commands;

use Duo\Panels\Panel;
use Illuminate\Console\Command;

final class InstallCommand extends Command
{
    protected $signature = 'duo:install
        {--panel=admin : The id of your first panel, and its address}
        {--force : Replace the panel provider if it exists}';

    protected $description = 'Set up Duo with your first panel';

    public function handle(): int
    {
        $this->components->task('Copying styles, scripts and fonts to public/vendor/duo', fn (): bool => $this->callSilently('vendor:publish', ['--tag' => 'duo-assets', '--force' => true]) === self::SUCCESS);

        $id = (string) $this->option('panel');

        if (isset(Panel::all()[$id]) && ! $this->option('force')) {
            $this->components->info("The panel \"{$id}\" is there already.");
        } elseif ($this->call('make:duo-panel', ['id' => $id, '--force' => $this->option('force')]) !== self::SUCCESS) {
            return self::FAILURE;
        }

        $this->components->bulletList([
            'Make a user: <comment>php artisan make:duo-user</comment>',
            "Sign in at <comment>/{$id}</comment>",
        ]);

        return self::SUCCESS;
    }
}
