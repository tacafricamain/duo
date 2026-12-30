<?php

declare(strict_types=1);

namespace Duo\Panels\Commands;

use Closure;
use Composer\InstalledVersions;
use Duo\Panels\Contracts\DuoUser;
use Duo\Panels\Discovery\Manifest;
use Duo\Panels\Panel;
use Duo\Panels\Resources\Guard;
use Duo\Panels\Resources\Resource;
use Illuminate\Console\Command;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\ServiceProvider;
use Throwable;

final class DoctorCommand extends Command
{
    protected $signature = 'duo:doctor
        {--live : Check as if this were the live site}';

    protected $description = 'Check whether Duo is set up well, and say what to do if it isn\'t';

    private int $problems = 0;

    public function handle(Manifest $manifest): int
    {
        $this->components->twoColumnDetail('Duo', (string) InstalledVersions::getPrettyVersion('duo/duo'));
        $this->components->twoColumnDetail('Laravel', app()->version());
        $this->components->twoColumnDetail('Livewire', (string) InstalledVersions::getPrettyVersion('livewire/livewire'));
        $this->components->twoColumnDetail('PHP', PHP_VERSION);
        $this->newLine();

        $this->problems = 0;
        $live = $this->option('live') || app()->isProduction();
        $this->assets();

        // Duo's components and forms work without one.
        if (Panel::all() === []) {
            $this->components->twoColumnDetail('Panels', 'none');
            $this->line('  Only needed for an admin area. Make one with: php artisan duo:install');
        }

        foreach (Panel::all() as $panel) {
            $this->panelIsFine($panel, $live);
        }

        if ($manifest->exists()) {
            $this->check('The saved list of pages is up to date', $manifest->isCurrent(Panel::all()), 'Run: php artisan duo:optimize');
        }

        if ($live) {
            $this->check('Debugging is off', ! config('app.debug'), 'Set APP_DEBUG=false. Otherwise error pages show your code and settings to visitors.');
            $this->check('The saved list of pages is used', $manifest->exists(), 'Run php artisan optimize when you deploy. It makes every page faster.', serious: false);
        }

        $this->newLine();

        if ($this->problems > 0) {
            $this->components->error($this->problems === 1 ? 'There is 1 problem to fix.' : "There are {$this->problems} problems to fix.");

            return self::FAILURE;
        }

        $this->components->info('Duo is set up well.');

        return self::SUCCESS;
    }

    private function assets(): void
    {
        $paths = ServiceProvider::pathsToPublish(null, 'duo-assets');
        $built = array_key_first($paths).'/duo.js';
        $published = reset($paths).'/duo.js';

        if (! is_file($published)) {
            $this->check('Styles and scripts are in public/vendor/duo', false, 'Run: php artisan vendor:publish --tag=duo-assets --force');
        } elseif (is_file($built)) {
            $this->check('Styles and scripts belong to this version', hash_file('xxh128', $built) === hash_file('xxh128', $published), 'Run: php artisan vendor:publish --tag=duo-assets --force');
        }
    }

    private function panelIsFine(Panel $panel, bool $live): void
    {
        $id = $panel->getId();
        $home = $panel->hasRoute('home') || $panel->hasRoute('pages.dashboard') || array_filter($panel->getPages(), fn (string $page): bool => $page::getPath() === '' && $panel->hasRoute($page::getRouteName()));

        $this->check("{$id}: its address belongs to it", (bool) $home, "Another route of your app also uses \"/{$panel->getPath()}\". Remove it, or give the panel another path().");

        $model = $this->attempt(fn (): string => $panel->newUser()::class);

        if (! $this->check("{$id}: its guard \"{$panel->getGuardName()}\" has a user model", $model !== null, 'Look at "guards" and "providers" in config/auth.php.')) {
            return;
        }

        /** @var class-string $model */
        $this->check("{$id}: {$model} says who may enter", is_subclass_of($model, DuoUser::class), 'Implement '.DuoUser::class.' on it. Until then nobody gets in, except on a developer\'s own computer.', serious: $live);
        $this->check("{$id}: people can sign in", $panel->getLoginUrl() !== null, 'Add ->login() to the panel, or a route called "login" to your app.');

        if ($panel->hasEmailVerification()) {
            $this->check("{$id}: {$model} can have its email verified", is_subclass_of($model, MustVerifyEmail::class), 'Implement '.MustVerifyEmail::class.' on it. Without it nobody is asked to.');
        }

        if ($panel->hasPasswordReset()) {
            $table = config("auth.passwords.{$panel->getPasswordBrokerName()}.table");
            $exists = $this->attempt(fn (): bool => $this->attempt(fn () => $panel->passwordBroker()) !== null && ($table === null || Schema::hasTable($table)));
            $this->check("{$id}: passwords can be reset", $exists === true, 'Look at "passwords" in config/auth.php, and run: php artisan migrate');
        }

        foreach ($panel->getResources() as $resource) {
            $this->resourceIsFine("{$id}: ".class_basename($resource), $resource);
        }

        if ($panel->hasDatabaseNotifications()) {
            $table = $this->attempt(fn (): bool => Schema::hasTable('notifications'));
            $this->check("{$id}: there is a table for notifications", $table === true, 'Run: php artisan make:notifications-table, and then: php artisan migrate');
            $this->check("{$id}: {$model} can get notifications", method_exists($model, 'notifications'), 'Add to it: use '.Notifiable::class.';');
        }

        if ($live && ($panel->hasPasswordReset() || $panel->hasEmailVerification() || $panel->hasEmailChangeVerification())) {
            $this->check("{$id}: email really goes out", ! in_array(config('mail.default'), ['log', 'array', null], true), 'Set MAIL_MAILER and its settings. Now emails end up in a log file.');
        }
    }

    /** @param  class-string<Resource>  $resource */
    private function resourceIsFine(string $name, string $resource): void
    {
        $model = $this->attempt(fn (): string => $resource::getModel());
        $table = $model === null ? null : $this->attempt(fn (): bool => Schema::connection((new $model)->getConnectionName())->hasTable((new $model)->getTable()));

        if (! $this->check("{$name}: its model has a table", $table === true, $model === null ? 'Say which model it is about: protected static string $model = Client::class;' : 'Run: php artisan migrate') || $model === null || ! $resource::needsPolicy()) {
            return;
        }

        $missing = Guard::findMissing($model, array_map(fn (string $page): string => $page::getAbility(), array_values($resource::getPages())));

        $this->check("{$name}: a policy says who may do what", $missing === [], $missing === null
            ? "Make one with: php artisan make:policy --model={$model}. Without it, nobody gets in on the live site."
            : get_debug_type(Gate::getPolicyFor($model)).' has no '.implode('(), ', $missing).'(). Duo refuses what a policy says nothing about.');
    }

    private function check(string $what, bool $fine, string $advice, bool $serious = true): bool
    {
        $this->components->twoColumnDetail($what, match (true) {
            $fine => '<fg=green;options=bold>OK</>',
            $serious => '<fg=red;options=bold>PROBLEM</>',
            default => '<fg=yellow;options=bold>TO DO</>',
        });

        if (! $fine) {
            $this->line("  {$advice}");
            $this->problems += $serious ? 1 : 0;
        }

        return $fine;
    }

    /**
     * @template T
     *
     * @param  Closure(): T  $try
     * @return T|null
     */
    private function attempt(Closure $try): mixed
    {
        try {
            return $try();
        } catch (Throwable) {
            return null;
        }
    }
}
