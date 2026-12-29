<?php

declare(strict_types=1);

namespace Workbench\Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Workbench\App\Models\Client;
use Workbench\App\Models\Doctor;
use Workbench\App\Models\Program;
use Workbench\App\Models\Tag;
use Workbench\App\Models\User;

/** Invented people for the demo app. They only exist on the computer it runs on. */
class DatabaseSeeder extends Seeder
{
    public const string PASSWORD = 'only-for-the-demo';

    public function run(): void
    {
        foreach (['ada@example.com' => ['Ada Example', 'admin'], 'bola@example.com' => ['Bola Example', 'admin'], 'vera@example.com' => ['Vera Visitor', 'visitor']] as $email => [$name, $role]) {
            User::query()->forceCreate(['name' => $name, 'email' => $email, 'role' => $role, 'password' => Hash::make(self::PASSWORD), 'email_verified_at' => now()]);
        }

        foreach (['Dr Funmi Adeyemi', 'Dr Musa Bello', 'Dr Ifeoma Chukwu', 'Dr Peter Lindqvist', 'Dr Zainab Ibrahim'] as $name) {
            Doctor::query()->create(['name' => $name]);
        }

        Doctor::query()->create(['name' => 'Dr Tolu Gone', 'is_working' => false]);
        array_map(fn (string $name) => Program::query()->create(['name' => $name]), ['Talking', 'Walking', 'Breathing']);
        array_map(fn (string $name) => Tag::query()->create(['name' => $name]), ['New', 'Urgent', 'Children', 'Home visits']);

        $client = (new Client)->forceFill(['name' => 'Ngozi Okafor', 'kind' => 'person', 'doctor_id' => 2, 'email' => 'ngozi@example.com', 'born_on' => '1990-05-02', 'languages' => ['en', 'ig'], 'settings' => ['nickname' => 'Ngozi', 'colour' => 'blue']]);
        $client->save();
        $client->address()->create(['street' => 'Marina 1', 'city' => 'Lagos']);
        $client->programs()->attach(1, ['added_by' => 'the seeder']);
    }
}
