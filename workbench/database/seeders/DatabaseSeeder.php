<?php

declare(strict_types=1);

namespace Workbench\Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Workbench\App\Models\User;

/** Two people for the demo app. They only exist on the computer it runs on. */
class DatabaseSeeder extends Seeder
{
    public const string PASSWORD = 'only-for-the-demo';

    public function run(): void
    {
        foreach (['ada@example.com' => ['Ada Example', 'admin'], 'vera@example.com' => ['Vera Visitor', 'visitor']] as $email => [$name, $role]) {
            User::query()->forceCreate(['name' => $name, 'email' => $email, 'role' => $role, 'password' => Hash::make(self::PASSWORD), 'email_verified_at' => now()]);
        }
    }
}
