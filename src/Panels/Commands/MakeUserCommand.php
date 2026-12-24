<?php

declare(strict_types=1);

namespace Duo\Panels\Commands;

use Duo\Panels\Contracts\DuoUser;
use Illuminate\Console\Command;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rules\Password;

use function Laravel\Prompts\password;
use function Laravel\Prompts\text;

final class MakeUserCommand extends Command
{
    use ChoosesPanel;

    protected $signature = 'make:duo-user
        {--name= : Their name}
        {--email= : Their email address}
        {--password= : Their password. Leave it out to be asked, because a command line is saved in the history of your terminal}
        {--panel= : The id of the panel}';

    protected $description = 'Make a user who can sign in to a Duo panel';

    public function handle(): int
    {
        if (($panel = $this->panel()) === null) {
            return self::FAILURE;
        }

        $user = $panel->newUser();
        $rules = [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:'.$user::class.',email'],
            'password' => ['required', 'string', Password::defaults()],
        ];
        $check = fn (string $field): \Closure => fn (string $value): ?string => Validator::make([$field => $value], [$field => $rules[$field]])->errors()->first($field) ?: null;
        $ask = $this->input->isInteractive();

        $data = [
            'name' => $this->option('name') ?? ($ask ? text('Name', required: true, validate: $check('name')) : null),
            'email' => $this->option('email') ?? ($ask ? text('Email address', required: true, validate: $check('email')) : null),
            'password' => $this->option('password') ?? ($ask ? password('Password', required: true, validate: $check('password')) : null),
        ];

        $errors = Validator::make($data, $rules)->errors();

        if ($errors->isNotEmpty()) {
            $this->components->error('The user wasn\'t made.');
            $this->components->bulletList($errors->all());

            return self::FAILURE;
        }

        $user->forceFill(['name' => $data['name'], 'email' => $data['email'], 'password' => Hash::make((string) $data['password'])]);

        // You know this person, so they don't have to prove their address.
        if ($user instanceof MustVerifyEmail) {
            $user->forceFill(['email_verified_at' => now()]);
        }

        $user->save();
        $this->components->info("{$data['name']} can sign in at ".($panel->getLoginUrl() ?? $panel->getUrl()).'.');

        if ($user instanceof DuoUser && ! $user->canAccessPanel($panel)) {
            $this->components->warn('But canAccessPanel() in '.$user::class.' says that this user may not enter.');
        }

        return self::SUCCESS;
    }
}
