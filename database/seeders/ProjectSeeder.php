<?php
// database/seeders/ProjectSeeder.php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Faker\Factory as Faker;

class ProjectSeeder extends Seeder
{
    public function run(): void
    {
        $faker  = Faker::create('id_ID');
        $chunk  = [];
        $codes  = [];

        for ($i = 1; $i <= 500; $i++) {
            // Pastikan project_code unik
            do {
                $code = 'PRJ-' . strtoupper($faker->bothify('???-####'));
            } while (in_array($code, $codes));

            $codes[]  = $code;
            $chunk[]  = [
                'project_code' => $code,
               'project_name' => $faker->company() . ' Project',
                'status'       => $faker->randomElement(['active', 'archived']),
                'created_at'   => $faker->dateTimeBetween('-2 years', 'now'),
            ];

            if (count($chunk) === 100) {
                DB::table('projects')->insert($chunk);
                $chunk = [];
            }
        }

        if (!empty($chunk)) {
            DB::table('projects')->insert($chunk);
        }

        $this->command->info('✅ 500 projects seeded.');
    }
}
