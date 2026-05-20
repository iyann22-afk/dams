<?php
// database/seeders/UserSeeder.php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Faker\Factory as Faker;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        $faker = Faker::create('id_ID');
        $chunk = [];

        // 1 admin tetap
        DB::table('users')->insert([
            'name'       => 'Administrator',
            'email'      => 'admin@dams.test',
            'password'   => Hash::make('password'),
            'role'       => 'admin',
            'created_at' => now(),
        ]);

        for ($i = 1; $i <= 99; $i++) {
            $chunk[] = [
                'name'       => $faker->name(),
                'email'      => $faker->unique()->safeEmail(),
                'password'   => Hash::make('password'),
                'role'       => $faker->randomElement(['admin', 'staff']),
                'created_at' => $faker->dateTimeBetween('-2 years', 'now'),
            ];

            // Insert per 50 agar memory efisien
            if (count($chunk) === 50) {
                DB::table('users')->insert($chunk);
                $chunk = [];
            }
        }

        if (!empty($chunk)) {
            DB::table('users')->insert($chunk);
        }

        $this->command->info('✅ 100 users seeded.');
    }
}
