<?php

declare(strict_types=1);

namespace Duo\Prototypes\Demo;

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

final class Database
{
    public static function create(int $clients = 200): void
    {
        Schema::create('users', function (Blueprint $table): void {
            $table->id();
            $table->unsignedInteger('clinic_id');
            $table->string('name');
            $table->string('role');
            $table->string('password')->default('');
            $table->rememberToken();
        });

        Schema::create('specialities', function (Blueprint $table): void {
            $table->id();
            $table->string('name');
        });

        Schema::create('doctors', function (Blueprint $table): void {
            $table->id();
            $table->unsignedInteger('clinic_id')->index();
            $table->foreignId('speciality_id')->nullable();
            $table->string('name');
        });

        Schema::create('clients', function (Blueprint $table): void {
            $table->id();
            $table->unsignedInteger('clinic_id');
            $table->foreignId('doctor_id')->nullable()->index();
            $table->string('name');
            $table->string('phone')->nullable();
            $table->string('email')->nullable();
            $table->string('city')->nullable();
            $table->string('status');
            $table->unsignedInteger('visits')->default(0);
            $table->integer('balance')->default(0);
            $table->date('last_visit')->nullable();
            $table->timestamps();
            $table->index(['clinic_id', 'name']);
            $table->index(['clinic_id', 'status', 'name']);
        });

        self::seed($clients);
    }

    /** The same data every time, so runs can be compared. Clinic 1 gets the clients; clinic 2 gets three. */
    private static function seed(int $clients): void
    {
        DB::table('users')->insert([
            ['id' => 1, 'clinic_id' => 1, 'name' => 'Ada Admin', 'role' => 'admin'],
            ['id' => 2, 'clinic_id' => 1, 'name' => 'Sam Staff', 'role' => 'staff'],
            ['id' => 3, 'clinic_id' => 1, 'name' => 'Vic Viewer', 'role' => 'viewer'],
            ['id' => 4, 'clinic_id' => 2, 'name' => 'Olu Other', 'role' => 'admin'],
        ]);

        DB::table('specialities')->insert([['name' => 'General practice'], ['name' => 'Dentistry'], ['name' => 'Paediatrics']]);

        DB::table('doctors')->insert(array_map(fn (int $i): array => [
            'clinic_id' => $i > 8 ? 2 : 1,
            'speciality_id' => $i % 3 + 1,
            'name' => 'Dr '.['Bello', 'Okafor', 'Mensah', 'Adeyemi', 'Clark', 'Haddad', 'Nwosu', 'Silva', 'Zed'][$i - 1],
        ], range(1, 9)));

        $first = ['Amara', 'Tunde', 'Grace', 'Ibrahim', 'Ngozi', 'Peter', 'Zainab', 'Chidi', 'Ruth', 'Yusuf', 'Ẹniọlá', 'Kemi', 'Daniel'];
        $last = ['Okoro', 'Bakare', 'Musa', 'Eze', 'Johnson', 'Ojo', 'Danjuma', 'Obi', 'Lawal', 'Akande', "O'Neill"];
        $cities = ['Lagos', 'Abuja', 'Port Harcourt', 'Ibadan', 'Kano', 'Enugu', 'Benin City'];
        $rows = [];

        for ($i = 1; $i <= $clients + 3; $i++) {
            $other = $i > $clients;
            $rows[] = [
                'clinic_id' => $other ? 2 : 1,
                'doctor_id' => $other ? 9 : $i % 8 + 1,
                'name' => ($other ? 'Hidden ' : '').$first[$i % 13].' '.$last[($i * 7) % 11],
                'phone' => '080'.str_pad((string) (($i * 7919) % 100000000), 8, '0', STR_PAD_LEFT),
                'email' => "client{$i}@example.test",
                'city' => $cities[$i % 7],
                'status' => ['active', 'pending', 'archived'][$i % 3],
                'visits' => $i % 23,
                'balance' => ($i * 1375) % 90000,
                'last_visit' => date('Y-m-d', 1750000000 + $i % 400 * 86400),
                'created_at' => date('Y-m-d H:i:s', 1740000000 + $i % 5000 * 3600),
                'updated_at' => date('Y-m-d H:i:s', 1740000000),
            ];

            if (count($rows) === 80) {
                DB::table('clients')->insert($rows);
                $rows = [];
            }
        }

        if ($rows !== []) {
            DB::table('clients')->insert($rows);
        }
    }
}
