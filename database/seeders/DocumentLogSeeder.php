<?php
// database/seeders/DocumentLogSeeder.php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Faker\Factory as Faker;

class DocumentLogSeeder extends Seeder
{
    public function run(): void
    {
        $faker       = Faker::create();
        $userIds     = DB::table('users')->pluck('id')->toArray();
        $docIds      = DB::table('documents')->pluck('id')->toArray();
        $actions     = ['upload', 'download', 'delete', 'rename'];

        $total     = 500_000;
        $chunkSize = 1_000;
        $chunk     = [];

        for ($i = 1; $i <= $total; $i++) {
            $action  = $faker->randomElement($actions);
            $docId   = $faker->randomElement($docIds);
            $actorId = $faker->randomElement($userIds);

            $chunk[] = [
                'document_id' => $docId,
                'action'      => $action,
                'actor_id'    => $actorId,
                'description' => ucfirst($action) . ' action performed by user #' . $actorId,
                'created_at'  => $faker->dateTimeBetween('-1 year', 'now'),
            ];

            if (count($chunk) === $chunkSize) {
                DB::table('document_logs')->insert($chunk);
                $chunk = [];

                if ($i % 50_000 === 0) {
                    $this->command->info("  → {$i}/{$total} logs inserted...");
                }
            }
        }

        if (!empty($chunk)) {
            DB::table('document_logs')->insert($chunk);
        }

        $this->command->info('✅ 500.000 document logs seeded.');
    }
}
