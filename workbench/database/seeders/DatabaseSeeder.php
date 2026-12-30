<?php

declare(strict_types=1);

namespace Workbench\Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Workbench\App\Models\Client;
use Workbench\App\Models\Doctor;
use Workbench\App\Models\Program;
use Workbench\App\Models\Tag;
use Workbench\App\Models\User;
use Workbench\App\Models\Visit;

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

        $this->visits();
    }

    /** Always the same ones, so that the browser tests know what to expect. */
    private function visits(): void
    {
        $first = ['Ngozi', 'Tunde', 'Ẹniọlá', 'Amara', 'Yusuf', 'Chidera', 'Halima', 'Marta', 'Daniel', 'Zainab', 'Grace', 'Peter'];
        $last = ['Okafor', 'Bakare', 'Adéṣínà', 'Danladi', 'Kowalska'];
        $needs = ['Wheelchair', 'Interpreter', 'Quiet room', 'Parking'];
        $colours = ['#0b57d0', '#c2410c', '#15803d', '#7e22ce', '#be123c'];

        foreach (range(0, 59) as $index) {
            $name = $first[$index % 12].' '.$last[intdiv($index, 12)];
            Visit::query()->create([
                'client' => $name,
                'doctor_id' => $index % 7 === 6 ? null : $index % 5 + 1,
                'phone' => sprintf('0803 555 %04d', 1200 + $index * 37),
                'email' => Str::slug($name, '.').'@example.com',
                'status' => ['planned', 'arrived', 'done', 'planned', 'missed'][$index % 5],
                'starts_at' => sprintf('2026-03-%02d %02d:%02d', 2 + intdiv($index, 6), 9 + $index % 6, $index % 2 * 30),
                'fee' => $index % 4 * 7500,
                'is_paid' => $index % 3 === 0,
                'room' => $index < 4 ? 'Line' : 'Room '.($index % 3 + 1),
                'colour' => $colours[$index - 10] ?? null,
                'needs' => array_slice($needs, 0, $index % 5),
                'note' => $index % 2 === 0 ? 'Prefers mornings. Comes by bus, so a quarter of an hour late is nothing to worry about.' : null,
                'place' => $index,
            ]);
        }
    }
}
